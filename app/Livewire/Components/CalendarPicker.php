<?php

namespace App\Livewire\Components;

use App\Models\Booking;
use App\Models\Facility;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\Attributes\On;

class CalendarPicker extends Component
{
    public int $facilityId;
    public string $currentMonth; // Format: '2025-12'
    public ?string $selectedDate = null;
    public ?string $startDate = null;   // For range mode
    public ?string $endDate = null;     // For range mode
    public string $mode = 'single';     // 'single' | 'range'
    public array $availability = [];    // ['2025-12-01' => 'available', ...]
    public int $maxMonthsAhead = 3;

    // Facility data for closed days
    private ?Facility $facility = null;

    public function mount(int $facilityId, string $mode = 'single', ?string $selectedDate = null)
    {
        $this->facilityId = $facilityId;
        $this->mode = $mode;
        $this->selectedDate = $selectedDate;
        $this->currentMonth = now()->format('Y-m');

        $this->loadAvailability();
    }

    public function previousMonth(): void
    {
        $current = Carbon::parse($this->currentMonth . '-01');
        $minMonth = now()->startOfMonth();

        // Don't go before current month
        if ($current->greaterThan($minMonth)) {
            $this->currentMonth = $current->subMonth()->format('Y-m');
            $this->loadAvailability();
        }
    }

    public function nextMonth(): void
    {
        $current = Carbon::parse($this->currentMonth . '-01');
        $maxMonth = now()->addMonths($this->maxMonthsAhead)->startOfMonth();

        // Don't go beyond max months ahead
        if ($current->lessThan($maxMonth)) {
            $this->currentMonth = $current->addMonth()->format('Y-m');
            $this->loadAvailability();
        }
    }

    public function setMonth(string $month): void
    {
        $year = Carbon::parse($this->currentMonth . '-01')->format('Y');
        $this->currentMonth = "{$year}-{$month}";
        $this->loadAvailability();
    }

    public function setYear(string $year): void
    {
        $month = Carbon::parse($this->currentMonth . '-01')->format('m');
        $this->currentMonth = "{$year}-{$month}";

        // Ensure we don't go back in time effectively (though loadAvailability handles display)
        if (Carbon::parse($this->currentMonth)->startOfMonth()->lt(now()->startOfMonth())) {
            $this->currentMonth = now()->format('Y-m');
        }

        $this->loadAvailability();
    }

    public function selectDate(string $date): void
    {
        // Validate date is selectable
        if (!$this->isDateSelectable($date)) {
            return;
        }

        if ($this->mode === 'single') {
            $this->selectedDate = $date;
            $this->dispatch('date-selected', date: $date);
        } else {
            // Range mode
            if (!$this->startDate || ($this->startDate && $this->endDate)) {
                // First click or reset
                $this->startDate = $date;
                $this->endDate = null;
            } elseif ($this->startDate && !$this->endDate) {
                // Second click - set end date
                $start = Carbon::parse($this->startDate);
                $end = Carbon::parse($date);

                if ($end->lessThan($start)) {
                    // Swap if user clicked earlier date
                    $this->endDate = $this->startDate;
                    $this->startDate = $date;
                } else {
                    $this->endDate = $date;
                }

                $this->dispatch(
                    'range-selected',
                    startDate: $this->startDate,
                    endDate: $this->endDate
                );
            }
        }
    }

    public function loadAvailability(): void
    {
        $this->facility = Facility::with('site')->find($this->facilityId);

        if (!$this->facility) {
            return;
        }

        $monthStart = Carbon::parse($this->currentMonth . '-01');
        $monthEnd = $monthStart->copy()->endOfMonth();

        $this->availability = Booking::getMonthlyAvailability(
            $this->facilityId,
            $monthStart,
            $this->facility
        );
    }

    public function getCalendarDays(): array
    {
        $monthStart = Carbon::parse($this->currentMonth . '-01');
        $monthEnd = $monthStart->copy()->endOfMonth();

        $days = [];

        // Add empty slots for days before month starts (for grid alignment)
        $firstDayOfWeek = $monthStart->dayOfWeek; // 0 = Sunday
        for ($i = 0; $i < $firstDayOfWeek; $i++) {
            $days[] = ['date' => null, 'status' => 'empty'];
        }

        // Add actual days
        $current = $monthStart->copy();
        while ($current->lte($monthEnd)) {
            $dateStr = $current->format('Y-m-d');
            $status = $this->getDayStatus($current, $dateStr);

            $days[] = [
                'date' => $dateStr,
                'day' => $current->day,
                'status' => $status,
                'isToday' => $current->isToday(),
                'isSelected' => $this->isDateSelected($dateStr),
                'isInRange' => $this->isDateInRange($dateStr),
            ];

            $current->addDay();
        }

        return $days;
    }

    private function getDayStatus(Carbon $date, string $dateStr): string
    {
        // Past dates
        if ($date->lt(now()->startOfDay())) {
            return 'past';
        }

        // Check if facility is closed on this day
        if ($this->facility) {
            $dayName = strtolower($date->format('l'));
            if (!$this->facility->isAvailableOnDay($dayName)) {
                return 'closed';
            }
        }

        // Check availability from preloaded data
        return $this->availability[$dateStr] ?? 'available';
    }

    private function isDateSelectable(string $date): bool
    {
        $carbon = Carbon::parse($date);

        // Can't select past dates
        if ($carbon->lt(now()->startOfDay())) {
            return false;
        }

        // Can't select if facility is closed
        if ($this->facility) {
            $dayName = strtolower($carbon->format('l'));
            if (!$this->facility->isAvailableOnDay($dayName)) {
                return false;
            }
        }

        return true;
    }

    private function isDateSelected(string $date): bool
    {
        if ($this->mode === 'single') {
            return $this->selectedDate === $date;
        }

        return $this->startDate === $date || $this->endDate === $date;
    }

    private function isDateInRange(string $date): bool
    {
        if ($this->mode !== 'range' || !$this->startDate || !$this->endDate) {
            return false;
        }

        $current = Carbon::parse($date);
        $start = Carbon::parse($this->startDate);
        $end = Carbon::parse($this->endDate);

        return $current->between($start, $end);
    }

    public function getMonthLabel(): string
    {
        return Carbon::parse($this->currentMonth . '-01')->format('F Y');
    }

    public function canGoPrevious(): bool
    {
        $current = Carbon::parse($this->currentMonth . '-01');
        return $current->greaterThan(now()->startOfMonth());
    }

    public function canGoNext(): bool
    {
        $current = Carbon::parse($this->currentMonth . '-01');
        $maxMonth = now()->addMonths($this->maxMonthsAhead)->startOfMonth();
        return $current->lessThan($maxMonth);
    }

    public function getAvailableYears(): array
    {
        $currentYear = (int) now()->format('Y');
        // Show current year and next year (or more based on maxMonthsAhead)
        return range($currentYear, $currentYear + 1);
    }

    public function render()
    {
        return view('livewire.components.calendar-picker', [
            'calendarDays' => $this->getCalendarDays(),
            'monthLabel' => $this->getMonthLabel(),
            'availableYears' => $this->getAvailableYears(),
            'currentYear' => Carbon::parse($this->currentMonth . '-01')->format('Y'),
            'currentMonthNum' => Carbon::parse($this->currentMonth . '-01')->format('m'),
            'canGoPrevious' => $this->canGoPrevious(),
            'canGoNext' => $this->canGoNext(),
        ]);
    }
}
