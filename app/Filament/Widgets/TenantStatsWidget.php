<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\DetectsTenantContext;
use App\Models\Booking;
use App\Models\Issue;
use App\Models\Registration;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class TenantStatsWidget extends BaseWidget
{
    use DetectsTenantContext;

    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        // Only show in tenant context with at least one relevant permission
        if (!static::isTenantContext() || !Auth::check()) {
            return false;
        }

        $user = Auth::user();
        return $user->can('reporting.view_sla_tracker') ||
            $user->can('reporting.view_reports') ||
            $user->can('registration.view_registrations') ||
            $user->can('reservation.approve_refunds') ||
            $user->can('reservation.view_bookings');
    }

    protected function getStats(): array
    {
        $user = Auth::user();
        $stats = [];

        // SLA Breaches
        if ($user->can('reporting.view_sla_tracker')) {
            $slaCount = Issue::where('sla_breached', true)
                ->whereNotIn('status', [Issue::STATUS_RESOLVED, Issue::STATUS_CLOSED])
                ->count();

            $stats[] = Stat::make('SLA Breaches', $slaCount)
                ->description('Unresolved issues past SLA')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($slaCount > 0 ? 'danger' : 'success')
                ->url('/admin/issues?tableFilters[sla_breached][value]=1');
        }

        // Open Issues
        if ($user->can('reporting.view_reports')) {
            $issueCount = Issue::whereNotIn('status', [Issue::STATUS_RESOLVED, Issue::STATUS_CLOSED])
                ->count();

            $stats[] = Stat::make('Open Issues', $issueCount)
                ->description('Awaiting resolution')
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('info')
                ->url('/admin/issues');
        }

        // Pending Registrations
        if ($user->can('registration.view_registrations')) {
            $regCount = Registration::where('status', 'pending')->count();

            $stats[] = Stat::make('Pending Registrations', $regCount)
                ->description('Awaiting approval')
                ->descriptionIcon('heroicon-m-user-plus')
                ->color($regCount > 0 ? 'warning' : 'gray')
                ->url('/admin/registrations?tableFilters[status][value]=pending');
        }

        // Pending Refunds
        if ($user->can('reservation.approve_refunds')) {
            $refundCount = Booking::where('refund_status', Booking::REFUND_STATUS_PENDING)->count();

            $stats[] = Stat::make('Pending Refunds', $refundCount)
                ->description('Awaiting approval')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($refundCount > 0 ? 'warning' : 'gray')
                ->url('/admin/bookings?tableFilters[refund_status][value]=pending');
        }

        // Today's Bookings
        if ($user->can('reservation.view_bookings')) {
            $todayCount = Booking::whereDate('start_datetime', today())
                ->where('status', Booking::STATUS_CONFIRMED)
                ->count();

            $stats[] = Stat::make("Today's Bookings", $todayCount)
                ->description('Confirmed bookings today')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('primary')
                ->url('/admin/bookings');
        }

        return $stats;
    }
}
