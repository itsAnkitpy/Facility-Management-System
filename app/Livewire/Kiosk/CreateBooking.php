<?php

namespace App\Livewire\Kiosk;

use App\Livewire\Concerns\DetectsBookingContext;
use App\Models\Facility;
use App\Models\Registration;
use App\Services\BookingService;
use App\Services\StripeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Attributes\Locked;

class CreateBooking extends Component
{
    use DetectsBookingContext;

    public $facility;
    public $selectedDate;
    public $selectedTime;
    public $verifiedEmail;

    public $name = '';
    public $phone = '';
    public $unitNumber = '';
    public $termsAccepted = false;

    public $pricing = [];
    public $error = '';
    public $idempotencyKey; // Prevent duplicate bookings from double-clicks

    // Multi-day booking support
    public $bookingType = 'single'; // 'single' or 'multiple'
    public $multiDayBooking = null; // Stores days configuration for multi-day bookings

    // Cache context
    #[Locked]
    public bool $isDashboard = false;

    protected $rules = [
        'name' => 'required|string|min:3|max:255',
        'phone' => 'required|string|min:10|max:20',
        'unitNumber' => 'nullable|string|max:50',
        'termsAccepted' => 'accepted',
    ];

    public function mount(string $context = 'kiosk')
    {
        // Resolve and cache context from route defaults (fail-fast on invalid)
        $this->isDashboard = $this->resolveContext($context);

        // Check booking type
        $this->bookingType = session('kiosk_booking_type', 'single');

        // Get email - from auth user in dashboard context, otherwise from session
        if ($this->isDashboard) {
            $user = Auth::user();
            $this->verifiedEmail = $user->email;

            // Auto-fill user details from registration
            $this->autoFillUserDetails($user);
        } else {
            $this->verifiedEmail = session('kiosk_verified_email');
        }

        // Redirect if no verified email
        if (!$this->verifiedEmail) {
            $homeRoute = $this->isDashboard ? 'user.booking' : 'kiosk.home';
            return redirect()->route($homeRoute);
        }

        if ($this->bookingType === 'multiple') {
            // Multi-day booking flow
            $this->multiDayBooking = session('kiosk_multiday_booking');

            if (!$this->multiDayBooking) {
                $homeRoute = $this->isDashboard ? 'user.booking' : 'kiosk.home';
                return redirect()->route($homeRoute);
            }

            // F4: Context-aware facility resolution (defense-in-depth for session values)
            $this->facility = $this->resolveFacility($this->multiDayBooking['facility_id']);

            if (!$this->facility) {
                if ($this->isDashboard) {
                    \Log::warning('F4: Facility scope violation in CreateBooking (multi-day)', [
                        'user_id' => Auth::id(),
                        'attempted_facility_id' => $this->multiDayBooking['facility_id'],
                        'ip' => request()->ip(),
                    ]);
                }
                $homeRoute = $this->isDashboard ? 'user.booking' : 'kiosk.home';
                return redirect()->route($homeRoute)
                    ->with('error', 'Facility not found.');
            }

            // Calculate multi-day pricing
            $this->calculateMultiDayPricing();

        } else {
            // Single-day booking flow (existing logic)
            $bookingData = session('kiosk_booking');

            if (!$bookingData) {
                $homeRoute = $this->isDashboard ? 'user.booking' : 'kiosk.home';
                return redirect()->route($homeRoute);
            }

            // F4: Context-aware facility resolution (defense-in-depth for session values)
            $this->facility = $this->resolveFacility($bookingData['facility_id']);

            if (!$this->facility) {
                if ($this->isDashboard) {
                    \Log::warning('F4: Facility scope violation in CreateBooking (single-day)', [
                        'user_id' => Auth::id(),
                        'attempted_facility_id' => $bookingData['facility_id'],
                        'ip' => request()->ip(),
                    ]);
                }
                $homeRoute = $this->isDashboard ? 'user.booking' : 'kiosk.home';
                return redirect()->route($homeRoute)
                    ->with('error', 'Facility not found.');
            }

            $this->selectedDate = $bookingData['date'];
            $this->selectedTime = [
                'start' => $bookingData['start_time'],
                'end' => $bookingData['end_time'],
            ];

            // Calculate pricing
            $this->calculatePricing();
        }

        // Generate or retrieve idempotency key for this booking session
        $this->idempotencyKey = session('booking_idempotency_key') ?? Str::uuid()->toString();
        session(['booking_idempotency_key' => $this->idempotencyKey]);
    }

    /**
     * Auto-fill user details from their registration in dashboard context
     */
    private function autoFillUserDetails($user): void
    {
        // Get user's approved registration
        $registration = Registration::where('email', $user->email)
            ->where('status', 'approved')
            ->first();

        if ($registration) {
            $this->name = $registration->name ?? '';
            $this->phone = $registration->phone ?? '';
            $this->unitNumber = $registration->unit_number ?? '';
        } else {
            // Fall back to user data
            $this->name = $user->name ?? '';
        }
    }

    public function calculatePricing()
    {
        // Get facility's timezone to parse user input correctly
        $timezone = $this->facility->site->timezone ?? config('app.timezone');

        // Create datetime objects in facility's timezone
        $start = Carbon::parse("{$this->selectedDate} {$this->selectedTime['start']}", $timezone);
        $end = Carbon::parse("{$this->selectedDate} {$this->selectedTime['end']}", $timezone);

        // Calculate using BookingService pricing logic
        $hours = $start->diffInHours($end);
        if ($hours < 1)
            $hours = 1;

        $deposit = $this->facility->deposit_amount ?? 0;

        if ($this->facility->pricing_type === 'fixed') {
            $this->pricing = [
                'base' => $this->facility->base_price,
                'deposit' => $deposit,
                'total' => $this->facility->base_price + $deposit,
                'hours' => $hours,
            ];
        } else {
            $baseAmount = $hours * $this->facility->hourly_rate;
            $this->pricing = [
                'base' => $baseAmount,
                'deposit' => $deposit,
                'total' => $baseAmount + $deposit,
                'hours' => $hours,
            ];
        }
    }

    public function calculateMultiDayPricing()
    {
        $totalPrice = 0;
        $totalHours = 0;
        $timezone = $this->facility->site->timezone ?? config('app.timezone');

        foreach ($this->multiDayBooking['days'] as $day) {
            $start = Carbon::parse("{$day['date']} {$day['start']}", $timezone);
            $end = Carbon::parse("{$day['date']} {$day['end']}", $timezone);

            $hours = abs($end->diffInMinutes($start)) / 60;
            $totalHours += $hours;

            // Note: Facility uses 'variable' for hourly pricing, 'fixed' for fixed pricing
            if ($this->facility->pricing_type === 'variable') {
                $hourlyRate = $this->facility->hourly_rate ?? $this->facility->price_per_hour ?? 0;
                $totalPrice += $hours * $hourlyRate;
            } else {
                $totalPrice += $this->facility->base_price ?? 0;
            }
        }

        // Add deposit only once for entire group
        $deposit = $this->facility->deposit_amount ?? 0;

        $this->pricing = [
            'base' => $totalPrice,
            'deposit' => $deposit,
            'total' => $totalPrice + $deposit,
            'hours' => $totalHours,
            'days' => count($this->multiDayBooking['days']),
        ];
    }

    public function submit()
    {
        $this->validate();

        // F4: Defense-in-depth — re-validate facility ownership before payment.
        // $this->facility is a public (non-locked) property; re-resolve to block
        // any post-mount tampering of the facility ID.
        $revalidatedFacility = $this->resolveFacility($this->facility?->id);
        if (!$revalidatedFacility) {
            if ($this->isDashboard) {
                \Log::warning('F4: Facility scope violation in CreateBooking submit', [
                    'user_id' => Auth::id(),
                    'attempted_facility_id' => $this->facility?->id,
                    'ip' => request()->ip(),
                ]);
            }
            $homeRoute = $this->isDashboard ? 'user.booking' : 'kiosk.home';
            return redirect()->route($homeRoute)
                ->with('error', 'Facility not found.');
        }

        try {
            \Log::info('CreateBooking: Starting booking creation', [
                'facility_id' => $this->facility->id,
                'email' => $this->verifiedEmail,
                'booking_type' => $this->bookingType,
            ]);

            $bookingService = app(BookingService::class);
            $stripeService = app(StripeService::class);

            if ($this->bookingType === 'multiple') {
                // Multi-day booking
                $payload = [
                    'facility_id' => $this->facility->id,
                    'name' => $this->name,
                    'email' => $this->verifiedEmail,
                    'phone' => $this->phone,
                    'unit_number' => $this->unitNumber,
                    'days' => $this->multiDayBooking['days'],
                ];

                // F3: Persist ownership for dashboard bookings
                if ($this->isDashboard) {
                    $payload['user_id'] = Auth::id();
                }

                $bookings = $bookingService->createMultiDayBooking($payload);

                \Log::info('CreateBooking: Multi-day booking created', [
                    'booking_count' => $bookings->count(),
                    'group_id' => $bookings->first()->booking_group_id,
                ]);

                // Create Stripe session with context
                $checkoutUrl = $stripeService->createCheckoutSession($bookings->first(), $this->isDashboard);

            } else {
                // Single-day booking
                $startDatetime = "{$this->selectedDate} {$this->selectedTime['start']}";
                $endDatetime = "{$this->selectedDate} {$this->selectedTime['end']}";

                $payload = [
                    'facility_id' => $this->facility->id,
                    'name' => $this->name,
                    'email' => $this->verifiedEmail,
                    'phone' => $this->phone,
                    'unit_number' => $this->unitNumber,
                    'start_datetime' => $startDatetime,
                    'end_datetime' => $endDatetime,
                    'idempotency_key' => $this->idempotencyKey,
                ];

                // F3: Persist ownership for dashboard bookings
                if ($this->isDashboard) {
                    $payload['user_id'] = Auth::id();
                }

                $booking = $bookingService->createBooking($payload);

                \Log::info('CreateBooking: Single booking created', [
                    'booking_id' => $booking->id,
                    'public_id' => $booking->public_id,
                ]);

                // Create Stripe session with context
                $checkoutUrl = $stripeService->createCheckoutSession($booking, $this->isDashboard);
            }

            \Log::info('CreateBooking: Stripe session created', [
                'checkout_url' => $checkoutUrl,
            ]);

            // Clear session data
            session()->forget(['booking_idempotency_key', 'kiosk_booking_type', 'kiosk_multiday_booking']);

            // Redirect to Stripe
            return redirect($checkoutUrl);

        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            \Log::error('CreateBooking: Booking creation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    public function render()
    {
        $layout = $this->isDashboard ? 'layouts.user' : 'layouts.kiosk';

        return view('livewire.kiosk.create-booking')
            ->layout($layout, ['showBack' => true]);
    }
}
