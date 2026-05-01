<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Facility;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BookingService
{
    public function __construct(
        private StripeService $stripe,
        private OtpService $otp
    ) {
    }

    /**
     * Create a new booking with pricing calculation.
     * 
     * Note: OTP verification should be done separately before calling this method
     * (e.g., in VerifyOTP component for kiosk flow).
     *
     * @param array $data
     * @return Booking
     * @throws \Exception
     */
    public function createBooking(array $data): Booking
    {
        // Get facility for pricing calculation
        $facility = Facility::findOrFail($data['facility_id']);

        // Calculate pricing based on facility type
        $pricing = $this->calculatePricing(
            $facility,
            Carbon::parse($data['start_datetime'], $facility->site->timezone),
            Carbon::parse($data['end_datetime'], $facility->site->timezone)
        );

        // Convert datetime to UTC for storage
        $startUtc = Carbon::parse($data['start_datetime'], $facility->site->timezone)->utc();
        $endUtc = Carbon::parse($data['end_datetime'], $facility->site->timezone)->utc();

        // Create booking with lock to prevent race conditions
        $booking = Booking::createWithLock([
            'facility_id' => $facility->id,
            'user_id' => $data['user_id'] ?? null,
            'guest_name' => $data['name'],
            'guest_email' => $data['email'],
            'guest_phone' => $data['phone'],
            'guest_unit_number' => $data['unit_number'] ?? null,
            'start_datetime' => $startUtc,
            'end_datetime' => $endUtc,
            'pricing_type' => $facility->pricing_type,
            'total_amount' => $pricing['total'],
            'deposit_amount' => $pricing['deposit'],
            'extras_notes' => $data['extras_notes'] ?? null,
        ]);

        return $booking;
    }

    /**
     * Create a multi-day booking with potentially different times per day.
     * 
     * All bookings are grouped with a shared UUID and processed as a single transaction.
     * If any day fails validation, the entire group is rolled back.
     *
     * @param array $data
     * @return \Illuminate\Support\Collection<Booking>
     * @throws \Exception
     */
    public function createMultiDayBooking(array $data): \Illuminate\Support\Collection
    {
        // Expected data structure:
        // [
        //   'facility_id' => 1,
        //   'user_id' => null,
        //   'name' => 'John Doe',
        //   'email' => 'user@example.com',
        //   'phone' => '123-456-7890',
        //   'unit_number' => 'A-101',
        //   'days' => [
        //     ['date' => '2025-12-01', 'start' => '09:00', 'end' => '17:00'],
        //     ['date' => '2025-12-02', 'start' => '09:00', 'end' => '17:00'],
        //     ['date' => '2025-12-03', 'start' => '09:00', 'end' => '12:00'],
        //   ]
        // ]

        if (empty($data['days']) || !is_array($data['days'])) {
            throw new \Exception('Multi-day booking requires at least one day configuration.');
        }

        $groupId = \Str::uuid()->toString();
        $bookings = collect();
        $totalAmount = 0;

        DB::transaction(function () use ($data, $groupId, &$bookings, &$totalAmount) {
            // Lock facility to prevent concurrent bookings
            $facility = Facility::lockForUpdate()->findOrFail($data['facility_id']);
            $timezone = $facility->site->timezone ?? config('app.timezone');

            foreach ($data['days'] as $index => $day) {
                // Parse times in facility timezone
                $start = Carbon::parse("{$day['date']} {$day['start']}", $timezone);
                $end = Carbon::parse("{$day['date']} {$day['end']}", $timezone);

                // Validate: end must be after start
                if ($end->lessThanOrEqualTo($start)) {
                    throw new \Exception("Day " . ($index + 1) . ": End time must be after start time.");
                }

                // Validate: facility is open on this day
                $dayName = strtolower($start->format('l'));
                if (!$facility->isAvailableOnDay($dayName)) {
                    throw new \Exception("Day " . ($index + 1) . " ({$start->format('M d, Y')}): Facility is closed on {$start->format('l')}s.");
                }

                // Validate: times are within operating hours
                $dayHours = $facility->getAvailabilityForDay($dayName);
                if ($dayHours) {
                    $openTime = Carbon::parse("{$day['date']} {$dayHours['start']}", $timezone);
                    $closeTime = Carbon::parse("{$day['date']} {$dayHours['end']}", $timezone);

                    if ($start->lessThan($openTime) || $end->greaterThan($closeTime)) {
                        throw new \Exception("Day " . ($index + 1) . ": Booking times must be within operating hours ({$dayHours['start']} - {$dayHours['end']}).");
                    }
                }

                // Check availability for this day
                if (!Booking::isAvailable($facility->id, $start, $end)) {
                    throw new \Exception("Day " . ($index + 1) . " ({$start->format('M d, Y')}): This time slot is not available.");
                }

                // Calculate pricing for this day
                $pricing = $this->calculatePricing($facility, $start, $end);
                $totalAmount += $pricing['total'];

                // Create booking for this day
                $booking = Booking::create([
                    'facility_id' => $facility->id,
                    'user_id' => $data['user_id'] ?? null,
                    'guest_name' => $data['name'],
                    'guest_email' => $data['email'],
                    'guest_phone' => $data['phone'] ?? null,
                    'guest_unit_number' => $data['unit_number'] ?? null,
                    'start_datetime' => $start->utc(),
                    'end_datetime' => $end->utc(),
                    'total_amount' => $pricing['total'],
                    'deposit_amount' => $pricing['deposit'],
                    'pricing_type' => $facility->pricing_type,
                    'booking_group_id' => $groupId,
                    'is_part_of_group' => true,
                    'day_number' => $index + 1,
                    'group_total_amount' => 0, // Will update after calculating total
                ]);

                $bookings->push($booking);
            }

            // Update group_total_amount and group_total_days for all bookings in the group
            Booking::where('booking_group_id', $groupId)
                ->update([
                    'group_total_amount' => $totalAmount,
                    'group_total_days' => count($data['days']),
                ]);
        });

        // Reload bookings to get updated group_total_amount
        return $bookings->map(fn($booking) => $booking->fresh());
    }

    /**
     * Calculate pricing based on facility type and duration.
     *
     * @param Facility $facility
     * @param Carbon $start
     * @param Carbon $end
     * @return array ['total' => float, 'base' => float, 'deposit' => float]
     */
    private function calculatePricing(Facility $facility, Carbon $start, Carbon $end): array
    {
        $deposit = $facility->deposit_amount ?? 0;

        if ($facility->pricing_type === 'fixed') {
            // Fixed pricing: charge base_price regardless of duration
            return [
                'total' => $facility->base_price + $deposit,
                'base' => $facility->base_price,
                'deposit' => $deposit,
            ];
        } else {
            // Variable pricing: calculate hours × hourly_rate
            $hours = $start->diffInHours($end);

            // Minimum 1 hour charge
            if ($hours < 1) {
                $hours = 1;
            }

            $baseAmount = $hours * $facility->hourly_rate;

            return [
                'total' => $baseAmount + $deposit,
                'base' => $baseAmount,
                'deposit' => $deposit,
            ];
        }
    }

    /**
     * Get available time slots for a facility on a specific date.
     *
     * @param int $facilityId
     * @param Carbon $date
     * @return array
     */
    public function getAvailableSlots(int $facilityId, Carbon $date): array
    {
        $facility = Facility::findOrFail($facilityId);
        $dayName = strtolower($date->format('l')); // 'monday', 'tuesday', etc.

        // Check if facility is open on this day
        if (!$facility->isAvailableOnDay($dayName)) {
            return [];
        }

        $dayHours = $facility->getAvailabilityForDay($dayName);
        if (!$dayHours || !isset($dayHours['start']) || !isset($dayHours['end'])) {
            return [];
        }

        // Generate time slots (e.g., every hour)
        $slots = [];
        $startTime = Carbon::parse($dayHours['start']);
        $endTime = Carbon::parse($dayHours['end']);

        $current = $startTime->copy();
        while ($current < $endTime) {
            $slotStart = $date->copy()->setTimeFrom($current);
            $slotEnd = $slotStart->copy()->addHour();

            // Check if slot is available
            if (Booking::isAvailable($facilityId, $slotStart, $slotEnd)) {
                $slots[] = [
                    'start' => $slotStart->format('H:i'),
                    'end' => $slotEnd->format('H:i'),
                    'available' => true,
                ];
            }

            $current->addHour();
        }

        return $slots;
    }
}
