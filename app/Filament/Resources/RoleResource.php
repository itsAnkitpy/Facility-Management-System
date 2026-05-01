<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RoleResource\Pages;
use App\Filament\Resources\RoleResource\RelationManagers;
use App\Filament\Concerns\DetectsTenantContext;
use App\Models\Role;
use App\Models\Permission;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class RoleResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = Role::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'Designation';

    protected static ?string $pluralModelLabel = 'Designations';

    protected static ?string $navigationGroup = 'Team Management';

    protected static ?int $navigationSort = 1;

    /**
     * Access map: feature area → permission keys for each access level.
     * This is the single source of truth for the simplified permission UI.
     *
     * type = 'toggle' → on/off (no read/write distinction)
     * type = 'radio'  → no_access / read_only / full_access
     */
    public const ACCESS_MAP = [
        'common' => [
            'label' => 'Common Features',
            'features' => [
                'dashboard' => [
                    'label' => 'Dashboard',
                    'type' => 'toggle',
                    'permissions' => ['common.view_dashboard'],
                ],
                'users' => [
                    'label' => 'Users',
                    'type' => 'radio',
                    'read_only' => ['common.view_users'],
                    'full_access' => ['common.view_users', 'common.create_users', 'common.edit_users', 'common.delete_users'],
                    'hints' => [
                        'read_only' => 'View user profiles',
                        'full_access' => 'View, Create, Edit & Delete users',
                    ],
                ],
                'designation' => [
                    'label' => 'Designation',
                    'type' => 'radio',
                    'read_only' => ['common.view_roles'],
                    'full_access' => ['common.view_roles', 'common.manage_roles'],
                    'hints' => [
                        'read_only' => 'View roles & assignments',
                        'full_access' => 'View & Manage roles',
                    ],
                ],
                'facilities' => [
                    'label' => 'Facilities',
                    'type' => 'radio',
                    'read_only' => ['common.view_facilities'],
                    'full_access' => ['common.view_facilities', 'common.manage_facilities', 'common.manage_facility_types'],
                    'hints' => [
                        'read_only' => 'View facilities',
                        'full_access' => 'View & Manage facilities and types',
                    ],
                ],
                'sites' => [
                    'label' => 'Sites',
                    'type' => 'radio',
                    'read_only' => ['common.view_sites'],
                    'full_access' => ['common.view_sites', 'common.manage_sites'],
                    'hints' => [
                        'read_only' => 'View sites',
                        'full_access' => 'View & Manage sites',
                    ],
                ],
                'vendors' => [
                    'label' => 'Vendors',
                    'type' => 'radio',
                    'read_only' => ['common.view_vendors'],
                    'full_access' => ['common.view_vendors', 'common.manage_vendors'],
                    'hints' => [
                        'read_only' => 'View vendor list',
                        'full_access' => 'View & Manage vendors',
                    ],
                ],
            ],
        ],
        'reservation' => [
            'label' => 'Reservation Module',
            'features' => [
                'bookings' => [
                    'label' => 'Bookings',
                    'type' => 'radio',
                    'read_only' => ['reservation.view_bookings', 'reservation.view_calendar'],
                    'full_access' => ['reservation.view_bookings', 'reservation.create_bookings', 'reservation.modify_bookings', 'reservation.cancel_bookings', 'reservation.view_calendar', 'reservation.approve_refunds'],
                    'hints' => [
                        'read_only' => 'View bookings & calendar',
                        'full_access' => 'View, Create, Modify, Cancel bookings & Approve refunds',
                    ],
                ],
            ],
        ],
        'reporting' => [
            'label' => 'Reporting Module',
            'features' => [
                'issues' => [
                    'label' => 'Issues',
                    'type' => 'radio',
                    'read_only' => ['reporting.view_reports', 'reporting.view_sla_tracker'],
                    'full_access' => ['reporting.view_reports', 'reporting.create_reports', 'reporting.escalate_issues', 'reporting.close_issues', 'reporting.assign_vendors', 'reporting.view_sla_tracker'],
                    'hints' => [
                        'read_only' => 'View issues & SLA stats',
                        'full_access' => 'View, Create, Escalate, Close issues & Assign vendors',
                    ],
                ],
            ],
        ],
        'communication' => [
            'label' => 'Communication Module',
            'features' => [
                'communications' => [
                    'label' => 'Communications',
                    'type' => 'radio',
                    'read_only' => ['communication.view_communications'],
                    'full_access' => ['communication.view_communications', 'communication.send_communications', 'reporting.send_mass_communication'],
                    'hints' => [
                        'read_only' => 'View communication history',
                        'full_access' => 'View, Send communications & Mass alerts',
                    ],
                ],
            ],
        ],
        'registration' => [
            'label' => 'Registration Module',
            'features' => [
                'registrations' => [
                    'label' => 'Registrations',
                    'type' => 'radio',
                    'read_only' => ['registration.view_registrations'],
                    'full_access' => ['registration.view_registrations', 'registration.approve_registrations', 'registration.manage_documents', 'registration.request_reupload'],
                    'hints' => [
                        'read_only' => 'View registrations',
                        'full_access' => 'View, Approve, Manage documents & Request re-upload',
                    ],
                ],
            ],
        ],
    ];

    /**
     * Only visible to users with roles.view permission
     */
    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canAccess(): bool
    {
        return static::isTenantContext();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Role Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Role Name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g., Facility Manager')
                            ->unique(ignoreRecord: true)
                            ->helperText('Unique name for this role'),

                        Forms\Components\Textarea::make('description')
                            ->label('Description')
                            ->rows(2)
                            ->helperText('Optional: Describe what this role is for')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                ...static::buildAccessSections(),
            ]);
    }

    /**
     * Build simplified access level sections using Radio/Toggle components.
     * Each feature area shows: No Access / Read Only / Full Access
     * with helper text describing what each level includes.
     */
    private static function buildAccessSections(): array
    {
        // Build a lookup: permission_name → id (from tenant's permissions table)
        $permLookup = Permission::pluck('id', 'name')->toArray();

        $sections = [];

        foreach (static::ACCESS_MAP as $moduleKey => $module) {
            $components = [];

            foreach ($module['features'] as $featureKey => $feature) {
                $fieldName = "access_{$featureKey}";

                if ($feature['type'] === 'toggle') {
                    // Simple on/off toggle (e.g., Dashboard)
                    $components[] = Forms\Components\Toggle::make($fieldName)
                        ->label($feature['label'])
                        ->helperText('Enable access to the admin dashboard')
                        ->afterStateHydrated(function ($component, $state, $record) use ($feature, $permLookup) {
                            if (! $record) return;
                            $rolePermNames = $record->permissions()->pluck('name')->toArray();
                            $hasAll = empty(array_diff($feature['permissions'], $rolePermNames));
                            $component->state($hasAll);
                        })
                        ->dehydrated(true);
                } else {
                    // Radio: No Access / Read Only / Full Access
                    $components[] = Forms\Components\Radio::make($fieldName)
                        ->label($feature['label'])
                        ->options([
                            'no_access' => 'No Access',
                            'read_only' => 'Read Only',
                            'full_access' => 'Full Access',
                        ])
                        ->descriptions([
                            'no_access' => 'No permissions for this feature',
                            'read_only' => $feature['hints']['read_only'] ?? '',
                            'full_access' => $feature['hints']['full_access'] ?? '',
                        ])
                        ->default('no_access')
                        ->inline()
                        ->afterStateHydrated(function ($component, $state, $record) use ($feature, $permLookup) {
                            if (! $record) return;
                            $rolePermNames = $record->permissions()->pluck('name')->toArray();

                            // Check full_access first (it's a superset of read_only)
                            $hasFullAccess = empty(array_diff($feature['full_access'], $rolePermNames));
                            if ($hasFullAccess) {
                                $component->state('full_access');
                                return;
                            }

                            $hasReadOnly = empty(array_diff($feature['read_only'], $rolePermNames));
                            if ($hasReadOnly) {
                                $component->state('read_only');
                                return;
                            }

                            $component->state('no_access');
                        })
                        ->dehydrated(true);
                }
            }

            $sections[] = Forms\Components\Section::make($module['label'])
                ->description(count($module['features']) . ' feature' . (count($module['features']) !== 1 ? ' areas' : ' area'))
                ->collapsible()
                ->schema($components);
        }

        return $sections;
    }

    /**
     * Resolve permission IDs from access level selections.
     * Used by CreateRole and EditRole pages.
     */
    public static function resolvePermissionIds(array $data): array
    {
        $permLookup = Permission::pluck('id', 'name')->toArray();
        $permissionIds = [];

        foreach (static::ACCESS_MAP as $moduleKey => $module) {
            foreach ($module['features'] as $featureKey => $feature) {
                $fieldName = "access_{$featureKey}";
                $value = $data[$fieldName] ?? null;

                $keys = [];
                if ($feature['type'] === 'toggle') {
                    $keys = $value ? $feature['permissions'] : [];
                } else {
                    $keys = match ($value) {
                        'full_access' => $feature['full_access'],
                        'read_only' => $feature['read_only'],
                        default => [],
                    };
                }

                foreach ($keys as $permName) {
                    if (isset($permLookup[$permName])) {
                        $permissionIds[] = $permLookup[$permName];
                    }
                }
            }
        }

        return array_unique($permissionIds);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Designation Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('permissions_count')
                    ->label('Permissions')
                    ->counts('permissions')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('users_count')
                    ->label('Users')
                    ->counts('users')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\Action::make('view_permissions')
                    ->label('View Permissions')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(fn($record) => "Permissions for {$record->name}")
                    ->modalContent(fn($record) => view('filament.tables.columns.role-permissions', [
                        'permissions' => $record->permissions()->pluck('name')->toArray(),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalDescription('Are you sure you want to delete this role? Users with this role will lose their permissions.'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return static::isTenantContext()
            && Auth::check()
            && Auth::user()->can('common.view_roles');
    }

    public static function canCreate(): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_roles');
    }

    public static function canEdit($record): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_roles');
    }

    public static function canDelete($record): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_roles');
    }

    public static function canDeleteAny(): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_roles');
    }
}
