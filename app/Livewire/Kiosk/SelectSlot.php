<?php

namespace App\Livewire\Kiosk;

use App\Livewire\Concerns\DetectsBookingContext;
use App\Models\Facility;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Locked;

class SelectSlot extends Component
{
    use DetectsBookingContext;

    public $facility;
    public $selectedDate;

    // Time picker properties
    public $customStartTime = null;
    public $customEndTime = null;
    public $timeRanges = []; // Show booked ranges for transparency

    // Cache context
    #[Locked]
    public bool $isDashboard = false;

    public function mount($facility, string $context = 'kiosk')
    {
        $this->isDashboard = $this->resolveContext($context);

        // F4: Context-aware facility resolution (dashboard enforces site scope)
        $this->facility = $this->resolveFacility($facility);

        if (!$this->facility) {
            if ($this->isDashboard) {
                \Log::warning('F4: Facility scope violation in SelectSlot', [
                    'user_id' => Auth::id(),
                    'attempted_facility_id' => $facility,
                    'ip' => request()->ip(),
                ]);
                return redirect()->route('user.booking')
                    ->with('error', 'Facility not found.');
            }
            abort(404);
        }

        // Default to today
        $this->selectDate(now()->format('Y-m-d'));
    }

    /**
     * Listen for date selection from CalendarPicker component
     */
    #[On('date-selected')]
    public function handleDateSelected(string $date): void
    {
        $this->selectDate($date);
    }

    public function selectDate($date)
    {
        $this->selectedDate = $date;
        $this->customStartTime = null;
        $this->customEndTime = null;
        $this->loadTimeRanges();
    }

    public function loadTimeRanges()
    {
        $date = Carbon::parse($this->selectedDate);
        $dayName = strtolower($date->format('l'));

        // Check if facility is open on this day
        if (!$this->facility->isAvailableOnDay($dayName)) {
            $this->timeRanges = [];
            return;
        }

        $dayHours = $this->facility->getAvailabilityForDay($dayName);
        if (!$dayHours || !isset($dayHours['start']) || !isset($dayHours['end'])) {
            $this->timeRanges = [];
            return;
        }

        // Get timezone for this facility
        $timezone = $this->facility->site->timezone ?? config('app.timezone');

        // Parse facility operating hours on the selected date for proper comparison
        $selectedDateCarbon = Carbon::parse($this->selectedDate, $timezone);
        $startTime = Carbon::parse($this->selectedDate . ' ' . $dayHours['start'], $timezone);
        $endTime = Carbon::parse($this->selectedDate . ' ' . $dayHours['end'], $timezone);

        // Get all bookings for this day in facility's timezone
        // Query for bookings that overlap with this day in the facility's timezone
        $dayStart = $selectedDateCarbon->copy()->startOfDay();
        $dayEnd = $selectedDateCarbon->copy()->endOfDay();

        // Get all bookings that might overlap with this day
        // We cast a wide net in the query, then filter precisely in PHP
        $bookings = Booking::where('facility_id', $this->facility->id)
            ->whereNotIn('status', [Booking::STATUS_CANCELLED, Booking::STATUS_EXPIRED])
            ->where(function ($query) use ($dayStart, $dayEnd) {
                $query->whereBetween('start_datetime', [$dayStart, $dayEnd])
                    ->orWhereBetween('end_datetime', [$dayStart, $dayEnd])
                    ->orWhere(function ($q) use ($dayStart, $dayEnd) {
                        $q->where('start_datetime', '<=', $dayStart)
                            ->where('end_datetime', '>=', $dayEnd);
                    });
            })
            ->orderBy('start_datetime')
            ->get(['start_datetime', 'end_datetime']);

        // Filter bookings to only those that actually occur on the selected date in facility timezone
        $bookings = $bookings->filter(function ($booking) use ($selectedDateCarbon, $timezone) {
            $bookingStart = Carbon::parse($booking->start_datetime)->setTimezone($timezone);
            $bookingEnd = Carbon::parse($booking->end_datetime)->setTimezone($timezone);

            // Check if booking start date matches selected date
            return $bookingStart->isSameDay($selectedDateCarbon);
        });

        // Build time ranges (available + booked)
        // All times are now Carbon objects on the same date for proper comparison
        $ranges = [];

        if ($bookings->isEmpty()) {
            // Fully available
            $ranges[] = [
                'start' => $startTime->format('H:i'),
                'end' => $endTime->format('H:i'),
                'status' => 'available',
            ];
        } else {
            // Current pointer starts at facility opening time
            $current = $startTime->copy();

            foreach ($bookings as $booking) {
                // Convert booking times to facility timezone on the selected date
                $bookingStartUTC = Carbon::parse($booking->start_datetime);
                $bookingEndUTC = Carbon::parse($booking->end_datetime);

                $bookingStart = $bookingStartUTC->copy()->setTimezone($timezone);
                $bookingEnd = $bookingEndUTC->copy()->setTimezone($timezone);

                // Available range before this booking?
                if ($current->lessThan($bookingStart)) {
                    $ranges[] = [
                        'start' => $current->format('H:i'),
                        'end' => $bookingStart->format('H:i'),
                        'status' => 'available',
                    ];
                }

                // Booked range
                $ranges[] = [
                    'start' => $bookingStart->format('H:i'),
                    'end' => $bookingEnd->format('H:i'),
                    'status' => 'booked',
                ];

                // Move current pointer to end of this booking
                $current = $bookingEnd->copy();
            }

            // Available range after last booking?
            if ($current->lessThan($endTime)) {
                $ranges[] = [
                    'start' => $current->format('H:i'),
                    'end' => $endTime->format('H:i'),
                    'status' => 'available',
                ];
            }
        }

        $this->timeRanges = $ranges;
    }

    public function updatedCustomStartTime()
    {
        $this->validateTimeSelection();
    }

    public function updatedCustomEndTime()
    {
        $this->validateTimeSelection();
    }

    private function validateTimeSelection()
    {
        if (!$this->customStartTime || !$this->customEndTime) {
            $this->resetErrorBag('time');
            return;
        }

        $date = Carbon::parse($this->selectedDate, $this->facility->site->timezone ?? 'UTC');
        $start = Carbon::parse("{$date->format('Y-m-d')} {$this->customStartTime}", $this->facility->site->timezone ?? 'UTC');
        $end = Carbon::parse("{$date->format('Y-m-d')} {$this->customEndTime}", $this->facility->site->timezone ?? 'UTC');

        // Validation 1: End after start
        if ($end <= $start) {
            $this->addError('time', 'End time must be after start time');
            return;
        }

        // Validation 2: Within operating hours
        $dayHours = $this->facility->getAvailabilityForDay(strtolower($date->format('l')));
        if ($this->customStartTime < $dayHours['start'] || $this->customEndTime > $dayHours['end']) {
            $this->addError('time', "Outside operating hours ({$dayHours['start']} - {$dayHours['end']})");
            return;
        }

        // Validation 3: No overlap with existing bookings
        if (!Booking::isAvailable($this->facility->id, $start, $end)) {
            $this->addError('time', 'Selected time overlaps with an existing booking');
            return;
        }

        // Clear errors if valid
        $this->resetErrorBag('time');
    }

    public function proceed()
    {
        $this->validateTimeSelection();

        if ($this->getErrorBag()->has('time')) {
            return;
        }

        if (!$this->customStartTime || !$this->customEndTime) {
            $this->addError('time', 'Please select both start and end times');
            return;
        }

        // Early availability check - prevent user from going through OTP if slot is already taken
        $timezone = $this->facility->site->timezone ?? config('app.timezone');
        $start = Carbon::parse("{$this->selectedDate} {$this->customStartTime}", $timezone);
        $end = Carbon::parse("{$this->selectedDate} {$this->customEndTime}", $timezone);

        $isAvailable = Booking::isAvailable($this->facility->id, $start, $end);

        if (!$isAvailable) {
            $this->addError('time', 'This time slot is no longer available. Please select a different time.');

            // Refresh the timeline to show updated availability
            $this->loadTimeRanges();

            return;
        }

        // Store in session (same format as before!)
        session([
            'kiosk_booking' => [
                'facility_id' => $this->facility->id,
                'date' => $this->selectedDate,
                'start_time' => $this->customStartTime,
                'end_time' => $this->customEndTime,
            ]
        ]);

        // Context-aware routing
        if ($this->isDashboard) {
            return redirect()->route('user.book.verify');
        }
        return redirect()->route('kiosk.verify-otp');
    }

    public function render()
    {
        $layout = $this->isDashboard ? 'layouts.user' : 'layouts.kiosk';

        return view('livewire.kiosk.select-slot')
            ->layout($layout, ['showBack' => true]);
    }
}
