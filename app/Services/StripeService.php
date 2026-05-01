<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\ServiceRequest;
use Illuminate\Support\Facades\Auth;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Refund;

class StripeService
{
    public function __construct()
    {
        // Set Stripe API key from config
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    /**
     * Create a Stripe Checkout Session for a booking.
     *
     * @param Booking $booking
     * @param bool|null $isDashboard Explicitly set context (null = auto-detect)
     * @return string Checkout session URL
     * @throws \Stripe\Exception\ApiErrorException
     */
    public function createCheckoutSession(Booking $booking, ?bool $isDashboard = null): string
    {
        // Use passed context or auto-detect from request
        if ($isDashboard === null) {
            $isDashboard = Auth::check() && request()->is('dashboard/*');
        }

        // Context-aware URLs
        $successUrl = $isDashboard
            ? route('user.book.success', $booking->public_id) . '?session_id={CHECKOUT_SESSION_ID}'
            : route('kiosk.booking.success', $booking->public_id) . '?session_id={CHECKOUT_SESSION_ID}';

        $cancelUrl = $isDashboard
            ? route('user.booking.cancel', $booking->public_id)
            : route('kiosk.booking.cancel', $booking->public_id);

        $session = Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'usd', // TODO: Make this configurable
                        'product_data' => [
                            'name' => "Booking {$booking->public_id} - {$booking->facility->name}",
                            'description' => "Site: {$booking->facility->site->name}",
                        ],
                        'unit_amount' => (int) ($booking->total_amount * 100), // Convert to cents
                    ],
                    'quantity' => 1,
                ]
            ],
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'metadata' => [
                'booking_id' => $booking->id,
                'public_id' => $booking->public_id,
                'tenant_id' => app('currentTenant')->id ?? null,
            ],
            'expires_at' => now()->addMinutes(30)->timestamp, // Session expires in 30 minutes
        ]);

        // Store payment intent ID for future reference
        $booking->update(['payment_intent_id' => $session->payment_intent]);

        return $session->url;
    }

    /**
     * Process a refund for a booking.
     *
     * @param Booking $booking
     * @param float $amount Amount to refund (in dollars)
     * @return string Refund ID
     * @throws \Exception
     */
    public function processRefund(Booking $booking, float $amount): string
    {
        if (!$booking->payment_intent_id) {
            throw new \Exception('No payment to refund - booking has no payment intent ID');
        }

        if ($amount > $booking->total_amount) {
            throw new \Exception('Refund amount cannot exceed total booking amount');
        }

        // Create refund via Stripe
        $refund = Refund::create([
            'payment_intent' => $booking->payment_intent_id,
            'amount' => (int) ($amount * 100), // Convert to cents
            'reason' => 'requested_by_customer',
            'metadata' => [
                'booking_id' => $booking->id,
                'public_id' => $booking->public_id,
            ],
        ]);

        return $refund->id;
    }

    /**
     * Create a Stripe Checkout Session for a service request (FOB, etc.).
     *
     * Payment amount is ALWAYS from server-side computation, never from client.
     *
     * @param ServiceRequest $serviceRequest
     * @return string Checkout session URL
     * @throws \Stripe\Exception\ApiErrorException
     */
    public function createServiceRequestCheckout(ServiceRequest $serviceRequest): string
    {
        // Build line items from details
        $lineItems = [];
        $details = $serviceRequest->details ?? [];
        $items = $details['items'] ?? [];

        if (!empty($items)) {
            // Individual line items for each FOB type
            foreach ($items as $item) {
                $lineItems[] = [
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => $item['fob_type'] ?? 'Service Request Item',
                        ],
                        'unit_amount' => (int) (($item['unit_price'] ?? 0) * 100),
                    ],
                    'quantity' => (int) ($item['qty'] ?? 1),
                ];
            }
        } else {
            // Single line item for flat-fee requests (e.g., move-in/out)
            $lineItems[] = [
                'price_data' => [
                    'currency' => 'usd',
                    'product_data' => [
                        'name' => "Service Request {$serviceRequest->public_id}",
                    ],
                    'unit_amount' => (int) ($serviceRequest->payment_amount * 100),
                ],
                'quantity' => 1,
            ];
        }

        $session = Session::create([
            'payment_method_types' => ['card'],
            'line_items' => $lineItems,
            'mode' => 'payment',
            'success_url' => route('user.requests') . '?payment=success&ref=' . $serviceRequest->public_id,
            'cancel_url' => route('user.requests') . '?payment=cancelled&ref=' . $serviceRequest->public_id,
            'metadata' => [
                'service_request_id' => $serviceRequest->id,
                'public_id' => $serviceRequest->public_id,
                'tenant_id' => app('currentTenant')->id ?? null,
            ],
            'expires_at' => now()->addMinutes(30)->timestamp,
        ]);

        // Store session and intent IDs
        $serviceRequest->update([
            'stripe_session_id' => $session->id,
            'stripe_payment_intent_id' => $session->payment_intent,
        ]);

        return $session->url;
    }

    /**
     * Process a full refund for a service request.
     *
     * Phase 1: Full refund only, no partial refunds.
     *
     * @param ServiceRequest $serviceRequest
     * @return string Refund ID
     * @throws \Exception
     */
    public function processServiceRequestRefund(ServiceRequest $serviceRequest): string
    {
        if (!$serviceRequest->stripe_payment_intent_id) {
            throw new \Exception('No payment to refund - service request has no payment intent ID');
        }

        $refund = Refund::create([
            'payment_intent' => $serviceRequest->stripe_payment_intent_id,
            'reason' => 'requested_by_customer',
            'metadata' => [
                'service_request_id' => $serviceRequest->id,
                'public_id' => $serviceRequest->public_id,
            ],
        ]);

        // Update payment status
        $serviceRequest->update([
            'payment_status' => ServiceRequest::PAYMENT_REFUNDED,
        ]);

        return $refund->id;
    }

    /**
     * Verify Stripe webhook signature.
     * This is CRITICAL for security - prevents fake payment confirmations.
     *
     * @param string $payload Raw request body
     * @param string $signature Stripe-Signature header value
     * @return \Stripe\Event Verified Stripe event
     * @throws \Stripe\Exception\SignatureVerificationException
     */
    public function verifyWebhookSignature(string $payload, string $signature): \Stripe\Event
    {
        $webhookSecret = config('services.stripe.webhook_secret');

        return \Stripe\Webhook::constructEvent(
            $payload,
            $signature,
            $webhookSecret
        );
    }
}
