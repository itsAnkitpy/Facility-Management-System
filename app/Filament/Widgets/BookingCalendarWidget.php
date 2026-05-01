<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BookingResource;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Model;
use Saade\FilamentFullCalendar\Data\EventData;
use Saade\FilamentFullCalendar\Widgets\FullCalendarWidget;

/**
 * Calendar widget for displaying bookings in a visual calendar format.
 * Used on the ListBookings page via tab toggle.
 */
class BookingCalendarWidget extends FullCalendarWidget
{
    // Disable auto-discovery - this widget is only used on the ListBookings page
    protected static bool $isDiscovered = false;

    public Model|string|null $model = Booking::class;

    /**
     * Fetch booking events for the calendar view.
     * Called automatically when calendar navigates to new date range.
     */
    public function fetchEvents(array $fetchInfo): array
    {
        return Booking::query()
            ->where('start_datetime', '>=', $fetchInfo['start'])
            ->where('end_datetime', '<=', $fetchInfo['end'])
            ->whereNotIn('status', [Booking::STATUS_CANCELLED, Booking::STATUS_EXPIRED])
            ->with(['facility.site'])
            ->get()
            ->map(function (Booking $booking) {
                // Use the facility's site timezone for correct display
                // Bookings are stored in UTC, but should display in facility's local time
                $siteTimezone = $booking->facility?->site?->timezone ?? config('app.timezone');

                $start = $booking->start_datetime->copy()->setTimezone($siteTimezone);
                $end = $booking->end_datetime->copy()->setTimezone($siteTimezone);

                return [
                    'id' => $booking->public_id,
                    'title' => $this->formatTitle($booking),
                    // Format as ISO with timezone offset for correct FullCalendar rendering
                    'start' => $start->toIso8601String(),
                    'end' => $end->toIso8601String(),
                    'backgroundColor' => $this->getStatusColor($booking->status),
                    'borderColor' => $this->getStatusBorderColor($booking->status),
                    'textColor' => '#ffffff',
                    'url' => BookingResource::getUrl('view', ['record' => $booking]),
                    'extendedProps' => [
                        'facility' => $booking->facility?->name ?? 'Unknown',
                        'guest' => $booking->guest_name,
                        'email' => $booking->guest_email,
                        'status' => ucfirst($booking->status),
                        'amount' => '$' . number_format($booking->total_amount / 100, 2),
                    ],
                ];
            })
            ->toArray();
    }

    /**
     * Format event title: "BK-XXXX • Guest Name" (shorter, cleaner)
     */
    private function formatTitle(Booking $booking): string
    {
        // Truncate guest name if too long
        $guestName = strlen($booking->guest_name) > 12
            ? substr($booking->guest_name, 0, 10) . '...'
            : $booking->guest_name;

        return "{$booking->public_id} • {$guestName}";
    }

    /**
     * Get status-based background color.
     */
    private function getStatusColor(string $status): string
    {
        return match ($status) {
            Booking::STATUS_CONFIRMED => '#059669',  // emerald-600 (darker for contrast)
            Booking::STATUS_PENDING => '#d97706',    // amber-600
            Booking::STATUS_COMPLETED => '#4b5563', // gray-600
            default => '#2563eb',                    // blue-600
        };
    }

    /**
     * Get slightly darker border for depth.
     */
    private function getStatusBorderColor(string $status): string
    {
        return match ($status) {
            Booking::STATUS_CONFIRMED => '#047857',  // emerald-700
            Booking::STATUS_PENDING => '#b45309',    // amber-700
            Booking::STATUS_COMPLETED => '#374151', // gray-700
            default => '#1d4ed8',                    // blue-700
        };
    }
}
