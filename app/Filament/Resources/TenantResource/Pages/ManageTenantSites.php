<?php

namespace App\Filament\Resources\TenantResource\Pages;

use App\Filament\Resources\TenantResource;
use App\Services\TenantSiteProvisioningService;
use Filament\Actions;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;

class ManageTenantSites extends Page
{
    use InteractsWithRecord;

    protected static string $resource = TenantResource::class;

    protected static ?string $breadcrumb = 'Manage Sites';

    protected static ?string $title = 'Manage Sites';

    protected static string $view = 'filament.resources.tenant-resource.pages.manage-tenant-sites';

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $sites = [];

    public function mount(int | string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->authorizeAccess();
        $this->loadSites();
    }

    protected function authorizeAccess(): void
    {
        abort_unless(static::canAccess(['record' => $this->getRecord()]), 403);
    }

    public function getTitle(): string
    {
        return "Manage Sites - {$this->getRecord()->name}";
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('add_site')
                ->label('Add Site')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->url(fn (): string => TenantResource::getUrl('create_site', ['record' => $this->getRecord()])),
        ];
    }

    protected function loadSites(): void
    {
        $sites = app(TenantSiteProvisioningService::class)
            ->listSitesForTenant($this->getRecord());

        $this->sites = is_array($sites) ? $sites : [];
    }
}
