<?php

namespace App\Filament\Resources\TenantResource\Pages;

use App\Filament\Resources\TenantResource;
use App\Models\Tenant;
use App\Services\TenantSiteProvisioningService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Section;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class CreateTenantSite extends Page implements HasForms
{
    use InteractsWithRecord, InteractsWithForms;

    protected static string $resource = TenantResource::class;

    protected static ?string $breadcrumb = 'Add Site';

    protected static string $view = 'filament.resources.tenant-resource.pages.create-tenant-site';

    // Form field state
    public ?array $data = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->authorizeAccess();
        $this->form->fill();
    }

    protected function authorizeAccess(): void
    {
        abort_unless(static::canAccess(['record' => $this->getRecord()]), 403);
    }

    public static function canAccess(array $parameters = []): bool
    {
        $user = Auth::user();
        return $user?->is_super_admin === true;
    }

    public function getTitle(): string
    {
        return "Add Site — {$this->getRecord()->name}";
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Site Details')
                    ->description('Define the physical property being managed under this tenant.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Site Name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g. Harbour View Tower')
                            ->helperText('Must be unique within this tenant.'),

                        Select::make('site_type')
                            ->label('Site Type')
                            ->options([
                                'residential' => 'Residential',
                                'commercial'  => 'Commercial',
                                'mixed'       => 'Mixed Use',
                            ])
                            ->default('residential')
                            ->required()
                            ->native(false),

                        Textarea::make('address')
                            ->label('Site Address')
                            ->required()
                            ->maxLength(2000)
                            ->rows(3)
                            ->placeholder('Full mailing address')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Configuration')
                    ->schema([
                        Select::make('timezone')
                            ->label('Timezone')
                            ->options([
                                'America/Vancouver'  => 'Pacific Time (Vancouver, Victoria)',
                                'America/Edmonton'   => 'Mountain Time (Edmonton, Calgary)',
                                'America/Winnipeg'   => 'Central Time (Winnipeg)',
                                'America/Toronto'    => 'Eastern Time (Toronto, Ottawa, Montreal)',
                                'America/Halifax'    => 'Atlantic Time (Halifax)',
                                'America/St_Johns'   => 'Newfoundland Time (St. John\'s)',
                            ])
                            ->default('America/Vancouver')
                            ->required()
                            ->native(false)
                            ->searchable(),

                        TextInput::make('total_units')
                            ->label('Total Units')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(5000)
                            ->nullable()
                            ->placeholder('e.g. 120')
                            ->helperText('Number of residential/commercial units on this site.'),

                        Select::make('status')
                            ->label('Site Status')
                            ->options([
                                'active'   => 'Active',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required()
                            ->native(false),
                    ])
                    ->columns(3),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $tenant = $this->getRecord();

        try {
            app(TenantSiteProvisioningService::class)
                ->createSiteForTenant($tenant, $data, Auth::id());

            Notification::make()
                ->title('Site created')
                ->body("Site \"{$data['name']}\" has been added to {$tenant->name}.")
                ->success()
                ->send();

            // Return to the sites list for this tenant
            $this->redirect(TenantResource::getUrl('sites', ['record' => $tenant]));

        } catch (Throwable $e) {
            Log::warning('Superadmin failed to create site from CreateTenantSite page', [
                'tenant_id'   => $tenant->id,
                'tenant_name' => $tenant->name,
                'site_name'   => $data['name'] ?? null,
                'error'       => $e->getMessage(),
            ]);

            Notification::make()
                ->title('Could not create site')
                ->danger()
                ->body($e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'An unexpected error occurred. Please try again.')
                ->send();
        }
    }

    protected function getFormActions(): array
    {
        return [
            \Filament\Actions\Action::make('save')
                ->label('Create Site')
                ->submit('save')
                ->color('success')
                ->icon('heroicon-o-check-circle'),

            \Filament\Actions\Action::make('cancel')
                ->label('Cancel')
                ->url(TenantResource::getUrl('sites', ['record' => $this->getRecord()]))
                ->color('gray'),
        ];
    }
}
