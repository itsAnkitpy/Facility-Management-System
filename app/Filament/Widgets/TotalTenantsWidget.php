<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\DetectsTenantContext;
use App\Models\Tenant;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class TotalTenantsWidget extends BaseWidget
{
    use DetectsTenantContext;

    protected static ?int $sort = 1;

    /**
     * Only visible in Super Admin context (non-tenant).
     */
    public static function canView(): bool
    {
        return !static::isTenantContext()
            && Auth::check()
            && Auth::user()->is_super_admin;
    }

    protected function getStats(): array
    {
        $count = Tenant::count();

        return [
            Stat::make('Total Tenants', $count)
                ->description('Active property accounts')
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('primary')
                ->url('/admin/tenants'),
        ];
    }
}
