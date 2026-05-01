<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\DetectsTenantContext;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class QuickLinksWidget extends Widget
{
    use DetectsTenantContext;

    protected static string $view = 'filament.widgets.quick-links-widget';

    protected static ?int $sort = 10;

    /**
     * Only show this widget if no stat widgets are visible to the user.
     * Acts as a fallback for users with limited permissions.
     */
    public static function canView(): bool
    {
        if (!static::isTenantContext() || !Auth::check()) {
            return false;
        }

        $user = Auth::user();

        // If user can see any stat widget, don't show quick links
        if (
            $user->can('reporting.view_sla_tracker') ||
            $user->can('reporting.view_reports') ||
            $user->can('registration.view_registrations') ||
            $user->can('reservation.approve_refunds') ||
            $user->can('reservation.view_bookings')
        ) {
            return false;
        }

        // Show quick links for users with limited permissions
        return true;
    }

    /**
     * Get accessible resources for the current user.
     */
    public function getAccessibleLinks(): array
    {
        $links = [];
        $user = Auth::user();

        if ($user->can('common.view_facilities')) {
            $links[] = ['label' => 'Manage Facilities', 'url' => '/admin/facilities', 'icon' => 'heroicon-o-building-office'];
        }

        if ($user->can('common.manage_facility_types')) {
            $links[] = ['label' => 'Facility Types', 'url' => '/admin/facility-types', 'icon' => 'heroicon-o-tag'];
        }

        if ($user->can('common.view_sites')) {
            $links[] = ['label' => 'Manage Sites', 'url' => '/admin/sites', 'icon' => 'heroicon-o-map-pin'];
        }

        if ($user->can('common.view_vendors')) {
            $links[] = ['label' => 'Manage Vendors', 'url' => '/admin/vendors', 'icon' => 'heroicon-o-wrench-screwdriver'];
        }

        if ($user->can('common.view_users')) {
            $links[] = ['label' => 'Manage Users', 'url' => '/admin/users', 'icon' => 'heroicon-o-users'];
        }

        return $links;
    }
}
