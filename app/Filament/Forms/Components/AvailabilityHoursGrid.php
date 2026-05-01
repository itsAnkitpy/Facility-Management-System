<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Field;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;

class AvailabilityHoursGrid extends Field
{
    protected string $view = 'filament.forms.components.availability-hours-grid';

    protected array $days = [
        'monday' => 'Monday',
        'tuesday' => 'Tuesday',
        'wednesday' => 'Wednesday',
        'thursday' => 'Thursday',
        'friday' => 'Friday',
        'saturday' => 'Saturday',
        'sunday' => 'Sunday',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // Initialize default state for all days
        $this->afterStateHydrated(function (AvailabilityHoursGrid $component, $state) {
            $defaultState = [];
            foreach ($this->days as $key => $label) {
                if (isset($state[$key]) && is_array($state[$key])) {
                    $defaultState[$key] = $state[$key];
                } else {
                    $defaultState[$key] = [
                        'start' => '09:00',
                        'end' => '22:00',
                        'closed' => false,
                    ];
                }
            }
            $component->state($defaultState);
        });

        // Clean and validate state before saving
        $this->dehydrateStateUsing(function ($state) {
            if (!is_array($state)) {
                return null;
            }

            $cleaned = [];
            foreach ($this->days as $key => $label) {
                if (isset($state[$key]) && is_array($state[$key])) {
                    $dayData = $state[$key];

                    // ALWAYS store start/end times for consistency (kiosk needs time boundaries)
                    $start = $dayData['start'] ?? '09:00';
                    $end = $dayData['end'] ?? '22:00';
                    $closed = isset($dayData['closed']) && $dayData['closed'] === true;

                    // Validate times ONLY if not closed
                    if (!$closed && (empty($start) || empty($end))) {
                        continue; // Skip incomplete open days
                    }

                    // Store complete data structure for all days
                    $cleaned[$key] = [
                        'start' => $start,
                        'end' => $end,
                        'closed' => $closed,
                    ];
                }
            }

            return !empty($cleaned) ? $cleaned : null;
        });

        // Add validation rules
        $this->rules([
            function ($get) {
                $state = $get($this->getName());
                if (!is_array($state)) {
                    return null;
                }

                foreach ($this->days as $key => $label) {
                    if (isset($state[$key]) && is_array($state[$key])) {
                        $dayData = $state[$key];

                        // If not closed, validate times
                        if (!isset($dayData['closed']) || !$dayData['closed']) {
                            if (empty($dayData['start']) || empty($dayData['end'])) {
                                return "Availability hours for {$label} must have both start and end times, or be marked as closed.";
                            }

                            // Validate time format and logic
                            if (
                                !preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $dayData['start']) ||
                                !preg_match('/^([0-1][0-9]|2[0-3]):[0-5][0-9]$/', $dayData['end'])
                            ) {
                                return "Invalid time format for {$label}. Please use HH:MM format (e.g., 09:00).";
                            }

                            // Validate start < end
                            $startTimestamp = strtotime($dayData['start']);
                            $endTimestamp = strtotime($dayData['end']);

                            // Check if strtotime() succeeded (returns false on failure)
                            if ($startTimestamp === false || $endTimestamp === false) {
                                return "Invalid time values for {$label}. Unable to parse start or end time.";
                            }

                            if ($startTimestamp >= $endTimestamp) {
                                return "Start time must be before end time for {$label}.";
                            }
                        }
                    }
                }

                return null;
            },
        ]);
    }

    public function getDays(): array
    {
        return $this->days;
    }

    public static function make(string $name): static
    {
        $static = app(static::class, ['name' => $name]);
        $static->configure();

        return $static;
    }
}

