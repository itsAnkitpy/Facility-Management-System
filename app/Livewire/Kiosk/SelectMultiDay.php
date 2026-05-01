<?php

namespace App\Livewire\Kiosk;

use App\Livewire\Concerns\DetectsBookingContext;
use App\Models\Booking;
use App\Models\Facility;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Locked;

class SelectMultiDay extends Component
{
    use DetectsBookingContext;

    public $facility;
    public $bookingType = 'single'; // 'single' or 'multiple'
    public $startDate;
    public $endDate;
    public $days = []; // ['date' => '2025-12-01', 'start' => '09:00', 'end' => '17:00', 'display_date' => '...']
    public $totalPrice = 0;
    public $totalDuration = 0; // in hours

    // Cache context
    #[Locked]
    public bool $isDashboard = false;

    public function mount($facility, string $context = 'kiosk')
    {
        // Resolve and cache context from route defaults (fail-fast on invalid)
        $this->isDashboard = $this->resolveContext($context);

        // F4: Context-aware facility resolution (dashboard enforces site scope)
        $this->facility = $this->resolveFacility($facility);

        if (!$this->facility) {
            if ($this->isDashboard) {
                \Log::warning('F4: Facility scope violation in SelectMultiDay', [
                    'user_id' => Auth::id(),
                    'attempted_facility_id' => $facility,
                    'ip' => request()->ip(),
                ]);
                return redirect()->route('user.booking')
                    ->with('error', 'Facility not found.');
            }
            abort(404);
        }

        // Store facility in session for subsequent steps
        session(['kiosk_facility_id' => $this->facility->id]);

        // Default to single-day booking
        $this->bookingType = 'single';
    }

    public function updatedBookingType()
    {
        // Reset when switching between single/multi
        $this->reset(['startDate', 'endDate', 'days', 'totalPrice', 'totalDuration']);
    }

    public function updatedStartDate()
    {
        $this->validateDateRange();
    }

    public function updatedEndDate()
    {
        $this->validateDateRange();

        if (!$this->getErrorBag()->has('dateRange')) {
            $this->generateDayConfigurations();
        }
    }

    public function updatedDays()
    {
        $this->calculateTotalPrice();
    }

    /**
     * Listen for range selection from CalendarPicker component
     */
    #[On('range-selected')]
    public function handleRangeSelected(string $startDate, string $endDate): void
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;

        $this->validateDateRange();

        if (!$this->getErrorBag()->has('dateRange')) {
            $this->generateDayConfigurations();
        }
    }

    private function validateDateRange()
    {
        if (!$this->startDate || !$this->endDate) {
            return;
        }

        $timezone = $this->facility->site->timezone ?? config('app.timezone');
        $start = Carbon::parse($this->startDate, $timezone);
        $end = Carbon::parse($this->endDate, $timezone);

        // Validation 1: End must be after or equal to start
        if ($end->lessThan($start)) {
            $this->addError('dateRange', 'End date must be after or equal to start date.');
            return;
        }

        // Validation 2: Check for closed days in range
        $current = $start->copy();
        while ($current->lessThanOrEqualTo($end)) {
            $dayName = strtolower($current->format('l'));

            if (!$this->facility->isAvailableOnDay($dayName)) {
                $this->addError('dateRange', "Facility is closed on {$current->format('l, M d, Y')}. Please select different dates.");
                return;
            }

            $current->addDay();
        }

        $this->resetErrorBag('dateRange');
    }

    private function generateDayConfigurations()
    {
        $this->days = [];
        $timezone = $this->facility->site->timezone ?? config('app.timezone');

        $start = Carbon::parse($this->startDate, $timezone);
        $end = Carbon::parse($this->endDate, $timezone);

        $current = $start->copy();
        while ($current->lessThanOrEqualTo($end)) {
            $dayName = strtolower($current->format('l'));
            $dayHours = $this->facility->getAvailabilityForDay($dayName);

            $this->days[] = [
                'date' => $current->format('Y-m-d'),
                'display_date' => $current->format('l, M d, Y'),
                'start' => $dayHours['start'] ?? '09:00',
                'end' => $dayHours['end'] ?? '17:00',
            ];

            $current->addDay();
        }

        $this->calculateTotalPrice();
    }

    private function calculateTotalPrice()
    {
        $this->totalPrice = 0;
        $this->totalDuration = 0;

        if (empty($this->days)) {
            return;
        }

        $timezone = $this->facility->site->timezone ?? config('app.timezone');

        foreach ($this->days as $day) {
            if (empty($day['start']) || empty($day['end'])) {
                continue;
            }

            $start = Carbon::parse("{$day['date']} {$day['start']}", $timezone);
            $end = Carbon::parse("{$day['date']} {$day['end']}", $timezone);

            $hours = abs($end->diffInMinutes($start)) / 60;
            $this->totalDuration += $hours;

            // Note: Facility uses 'variable' for hourly pricing, 'fixed' for fixed pricing
            if ($this->facility->pricing_type === 'variable') {
                // Use hourly_rate or price_per_hour (fallback for different field names)
                $hourlyRate = $this->facility->hourly_rate ?? $this->facility->price_per_hour ?? 0;
                $this->totalPrice += $hours * $hourlyRate;
            } else {
                // Fixed pricing per day
                $this->totalPrice += $this->facility->base_price ?? 0;
            }
        }

        // Add deposit (only once for the entire group)
        if ($this->facility->deposit_amount) {
            $this->totalPrice += $this->facility->deposit_amount;
        }
    }

    public function proceed()
    {
        if ($this->bookingType === 'single') {
            // Context-aware redirect to single-day SelectSlot
            $route = $this->isDashboard ? 'user.book.facility.single' : 'kiosk.select-slot-single';
            return redirect()->route($route, ['facility' => $this->facility->id]);
        }

        // Validate all days
        $this->resetErrorBag();

        if (empty($this->days)) {
            $this->addError('general', 'Please select a date range.');
            return;
        }

        $timezone = $this->facility->site->timezone ?? config('app.timezone');

        foreach ($this->days as $index => $day) {
            // Validate times are set
            if (empty($day['start']) || empty($day['end'])) {
                $this->addError("days.{$index}", 'Please select start and end times');
                continue;
            }

            $start = Carbon::parse("{$day['date']} {$day['start']}", $timezone);
            $end = Carbon::parse("{$day['date']} {$day['end']}", $timezone);

            // Validate: end after start
            if ($end->lessThanOrEqualTo($start)) {
                $this->addError("days.{$index}", 'End time must be after start time');
                continue;
            }

            // Validate: within operating hours
            $dayName = strtolower($start->format('l'));
            $dayHours = $this->facility->getAvailabilityForDay($dayName);

            if ($dayHours) {
                $openTime = Carbon::parse("{$day['date']} {$dayHours['start']}", $timezone);
                $closeTime = Carbon::parse("{$day['date']} {$dayHours['end']}", $timezone);

                if ($start->lessThan($openTime) || $end->greaterThan($closeTime)) {
                    $this->addError("days.{$index}", "Times must be within {$dayHours['start']} - {$dayHours['end']}");
                    continue;
                }
            }

            // Check availability
            if (!Booking::isAvailable($this->facility->id, $start, $end)) {
                $this->addError("days.{$index}", "Day " . ($index + 1) . " has conflicting bookings");
                continue;
            }
        }

        // If any errors, stop
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        // Store in session for next steps
        session([
            'kiosk_booking_type' => 'multiple',
            'kiosk_multiday_booking' => [
                'facility_id' => $this->facility->id,
                'days' => $this->days,
            ]
        ]);

        // Context-aware redirect
        $verifyRoute = $this->isDashboard ? 'user.book.verify' : 'kiosk.verify-otp';
        return redirect()->route($verifyRoute);
    }

    public function render()
    {
        $layout = $this->isDashboard ? 'layouts.user' : 'layouts.kiosk';

        return view('livewire.kiosk.select-multi-day')
            ->layout($layout, ['showBack' => true]);
    }
}
