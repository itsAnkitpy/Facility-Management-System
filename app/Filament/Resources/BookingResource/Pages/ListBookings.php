<?php

namespace App\Filament\Resources\BookingResource\Pages;

use App\Filament\Resources\BookingResource;
use App\Filament\Widgets\BookingCalendarWidget;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Livewire\Attributes\Url;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    /**
     * Custom view for tab toggle between table and calendar.
     */
    protected static string $view = 'filament.resources.booking-resource.pages.list-bookings';

    /**
     * Current view mode: 'list' or 'calendar'
     * Persisted in URL for bookmarkability.
     */
    #[Url]
    public string $viewMode = 'list';

    protected function getHeaderActions(): array
    {
        return [
            // No create action - bookings are created via kiosk only
        ];
    }

    /**
     * Get the calendar widget class for rendering in calendar mode.
     */
    public function getCalendarWidget(): string
    {
        return BookingCalendarWidget::class;
    }
}
