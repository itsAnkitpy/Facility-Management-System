<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\ServiceRequest;
use App\Models\Tenant;
use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class StripeWebhookController extends Controller
{
    private StripeService $stripeService;

    public function __construct(StripeService $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    /**
     * Handle incoming Stripe webhook events.
     * 
     * This endpoint receives events from Stripe for:
     * - checkout.session.completed: Payment successful
     * - checkout.session.expired: Payment session expired
     */
    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');

        try {
            // Verify webhook signature (CRITICAL for security)
            $event = $this->stripeService->verifyWebhookSignature($payload, $sigHeader);
        } catch (SignatureVerificationException $e) {
            Log::warning('Stripe webhook signature verification failed', [
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);
            return response()->json(['error' => 'Invalid signature'], 400);
        } catch (\Exception $e) {
            Log::error('Stripe webhook error', [
                'error' => $e->getMessage(),
            ]);
            return response()->json(['error' => 'Webhook error'], 400);
        }

        // Log the event for debugging
        Log::info('Stripe webhook received', [
            'event_id' => $event->id,
            'type' => $event->type,
        ]);

        // Handle the event based on type
        try {
            switch ($event->type) {
                case 'checkout.session.completed':
                    $session = $event->data->object;
                    if (isset($session->metadata->service_request_id)) {
                        $this->handleServiceRequestCompleted($event);
                    } else {
                        $this->handleCheckoutCompleted($event);
                    }
                    break;

                case 'checkout.session.expired':
                    $session = $event->data->object;
                    if (isset($session->metadata->service_request_id)) {
                        $this->handleServiceRequestExpired($event);
                    } else {
                        $this->handleCheckoutExpired($event);
                    }
                    break;

                default:
                    Log::info('Unhandled Stripe webhook event type', [
                        'type' => $event->type,
                    ]);
            }
        } catch (\Exception $e) {
            Log::error('Error processing Stripe webhook', [
                'event_id' => $event->id,
                'type' => $event->type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Return 500 so Stripe retries
            return response()->json(['error' => 'Processing error'], 500);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Handle successful payment completion.
     * 
     * Flow:
     * 1. Extract booking info from metadata
     * 2. Set tenant context
     * 3. Find booking
     * 4. Check idempotency (prevent duplicate processing)
     * 5. Update booking status to confirmed
     * 6. Event fires → Email sent
     */
    private function handleCheckoutCompleted($event)
    {
        $session = $event->data->object;

        // Extract metadata
        $bookingId = $session->metadata->booking_id ?? null;
        $tenantId = $session->metadata->tenant_id ?? null;

        if (!$bookingId || !$tenantId) {
            Log::error('Stripe webhook missing metadata', [
                'session_id' => $session->id,
                'metadata' => $session->metadata,
            ]);
            return;
        }

        // Set tenant context
        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            Log::error('Tenant not found in webhook', [
                'tenant_id' => $tenantId,
                'session_id' => $session->id,
            ]);
            return;
        }

        $tenant->makeCurrent();

        try {
            // Find booking
            $booking = Booking::find($bookingId);

            if (!$booking) {
                Log::error('Booking not found in webhook', [
                    'booking_id' => $bookingId,
                    'session_id' => $session->id,
                ]);
                return;
            }

            // Idempotency check: Skip if already processed this event
            if ($booking->stripe_event_id === $event->id) {
                Log::info('Stripe webhook already processed (idempotency)', [
                    'booking_id' => $booking->id,
                    'event_id' => $event->id,
                ]);
                return;
            }

            // Check if this is part of a multi-day booking group
            $bookingsToConfirm = collect([$booking]);

            if ($booking->is_part_of_group && $booking->booking_group_id) {
                // Get ALL bookings in this group
                $bookingsToConfirm = Booking::where('booking_group_id', $booking->booking_group_id)
                    ->where('status', Booking::STATUS_PENDING)
                    ->get();

                Log::info('Multi-day booking detected in webhook', [
                    'group_id' => $booking->booking_group_id,
                    'total_bookings' => $bookingsToConfirm->count(),
                ]);
            }

            // Confirm all bookings in the group
            $index = 0;
            foreach ($bookingsToConfirm as $bookingToConfirm) {
                // Use unique stripe_event_id for each booking in the group
                // Primary booking gets the original event ID, others get suffixed versions
                $eventIdForBooking = $index === 0
                    ? $event->id
                    : $event->id . '_group_' . $index;

                // Update booking with payment details
                $bookingToConfirm->update([
                    'payment_intent_id' => $session->payment_intent,
                    'stripe_payment_status' => $session->payment_status,
                    'stripe_event_id' => $eventIdForBooking, // Unique per booking
                ]);

                // Confirm the booking (triggers BookingConfirmed event → sends email)
                $bookingToConfirm->confirm();

                Log::info('Booking confirmed via Stripe webhook', [
                    'booking_id' => $bookingToConfirm->id,
                    'public_id' => $bookingToConfirm->public_id,
                    'event_id' => $event->id,
                    'is_grouped' => $bookingToConfirm->is_part_of_group,
                    'group_index' => $index,
                ]);

                $index++;
            }

        } finally {
            $tenant->forgetCurrent();
        }
    }

    /**
     * Handle payment session expiration.
     * 
     * When user doesn't complete payment within time limit (usually 24 hours),
     * mark booking as expired.
     */
    private function handleCheckoutExpired($event)
    {
        $session = $event->data->object;

        // Extract metadata
        $bookingId = $session->metadata->booking_id ?? null;
        $tenantId = $session->metadata->tenant_id ?? null;

        if (!$bookingId || !$tenantId) {
            Log::warning('Stripe expired session missing metadata', [
                'session_id' => $session->id,
            ]);
            return;
        }

        // Set tenant context
        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            Log::error('Tenant not found for expired session', [
                'tenant_id' => $tenantId,
            ]);
            return;
        }

        $tenant->makeCurrent();

        try {
            $booking = Booking::find($bookingId);

            if (!$booking) {
                Log::warning('Booking not found for expired session', [
                    'booking_id' => $bookingId,
                ]);
                return;
            }

            // Only expire if still pending
            if ($booking->status === Booking::STATUS_PENDING) {
                $booking->update([
                    'status' => Booking::STATUS_EXPIRED,
                    'stripe_event_id' => $event->id,
                ]);

                Log::info('Booking expired due to payment timeout', [
                    'booking_id' => $booking->id,
                    'public_id' => $booking->public_id,
                ]);
            }

        } finally {
            $tenant->forgetCurrent();
        }
    }

    /**
     * Handle successful payment for a service request.
     *
     * Flow:
     * 1. Extract service_request_id from metadata
     * 2. Set tenant context
     * 3. Update payment_status to paid
     * 4. Store payment intent ID
     */
    private function handleServiceRequestCompleted($event)
    {
        $session = $event->data->object;

        $serviceRequestId = $session->metadata->service_request_id ?? null;
        $tenantId = $session->metadata->tenant_id ?? null;

        if (!$serviceRequestId || !$tenantId) {
            Log::error('Stripe service request webhook missing metadata', [
                'session_id' => $session->id,
                'metadata' => $session->metadata,
            ]);
            return;
        }

        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            Log::error('Tenant not found in service request webhook', [
                'tenant_id' => $tenantId,
            ]);
            return;
        }

        $tenant->makeCurrent();

        try {
            $serviceRequest = ServiceRequest::find($serviceRequestId);

            if (!$serviceRequest) {
                Log::error('Service request not found in webhook', [
                    'service_request_id' => $serviceRequestId,
                    'session_id' => $session->id,
                ]);
                return;
            }

            // Idempotency: skip if already paid
            if ($serviceRequest->payment_status === ServiceRequest::PAYMENT_PAID) {
                Log::info('Service request payment already processed (idempotency)', [
                    'service_request_id' => $serviceRequest->id,
                    'public_id' => $serviceRequest->public_id,
                ]);
                return;
            }

            $serviceRequest->update([
                'payment_status' => ServiceRequest::PAYMENT_PAID,
                'stripe_payment_intent_id' => $session->payment_intent,
                'stripe_session_id' => $session->id,
            ]);

            Log::info('Service request payment confirmed via Stripe', [
                'service_request_id' => $serviceRequest->id,
                'public_id' => $serviceRequest->public_id,
                'amount' => $serviceRequest->payment_amount,
                'event_id' => $event->id,
            ]);

        } finally {
            $tenant->forgetCurrent();
        }
    }

    /**
     * Handle expired checkout session for a service request.
     *
     * Per PRD: abandoned checkouts leave the request in pending status.
     * The resident can retry payment later (session ID will be overwritten).
     */
    private function handleServiceRequestExpired($event)
    {
        $session = $event->data->object;

        $serviceRequestId = $session->metadata->service_request_id ?? null;
        $tenantId = $session->metadata->tenant_id ?? null;

        if (!$serviceRequestId || !$tenantId) {
            return;
        }

        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            return;
        }

        $tenant->makeCurrent();

        try {
            $serviceRequest = ServiceRequest::find($serviceRequestId);

            if ($serviceRequest) {
                Log::info('Service request checkout session expired', [
                    'service_request_id' => $serviceRequest->id,
                    'public_id' => $serviceRequest->public_id,
                ]);
                // Per PRD: leave status as pending, don't auto-expire.
                // Resident can retry payment, session_id will be overwritten.
            }

        } finally {
            $tenant->forgetCurrent();
        }
    }
}
