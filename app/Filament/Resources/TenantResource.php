<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Resources\TenantResource\Pages;
use App\Filament\Resources\TenantResource\RelationManagers;
use App\Models\Tenant;
use App\Models\MasterPermission;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class TenantResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = Tenant::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Super Admin';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Tenant Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('domain')
                            ->helperText('Subdomain tenants will use to log in (e.g. test for test.fmsystem.test).')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('schema')
                            ->helperText('PostgreSQL schema name (e.g. tenant_test). Only alphanumeric, underscores, and hyphens allowed.')
                            ->required()
                            ->maxLength(63)
                            ->unique(ignoreRecord: true)
                            ->regex('/^[a-zA-Z0-9_-]+$/')
                            ->validationMessages([
                                'regex' => 'Schema name can only contain letters, numbers, underscores, and hyphens.',
                            ]),
                        Forms\Components\Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required(),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Admin User')
                    ->description('Manage the admin user for this tenant.')
                    ->schema([
                        Forms\Components\Toggle::make('manage_admin_user')
                            ->label('Manage Admin User')
                            ->default(true)
                            ->live()
                            ->helperText('Enable to create or update the admin user for this tenant.'),
                        Forms\Components\TextInput::make('admin_name')
                            ->label('Admin Name')
                            ->required(fn(Forms\Get $get) => $get('manage_admin_user'))
                            ->maxLength(255)
                            ->visible(fn(Forms\Get $get) => $get('manage_admin_user')),
                        Forms\Components\TextInput::make('admin_email')
                            ->label('Admin Email')
                            ->email()
                            ->required(fn(Forms\Get $get) => $get('manage_admin_user'))
                            ->maxLength(255)
                            ->visible(fn(Forms\Get $get) => $get('manage_admin_user')),
                        Forms\Components\TextInput::make('admin_password')
                            ->label('Admin Password')
                            ->password()
                            ->revealable()
                            ->required(fn(Forms\Get $get, $operation) => $operation === 'create' && $get('manage_admin_user'))
                            ->minLength(8)
                            ->helperText('Leave blank when editing to keep current password. Minimum 8 characters if changing.')
                            ->visible(fn(Forms\Get $get) => $get('manage_admin_user')),
                        Forms\Components\Toggle::make('send_welcome_email')
                            ->label('Send Welcome Email')
                            ->default(true)
                            ->helperText('Send portal login details to admin email.')
                            ->visible(fn(Forms\Get $get, $operation) => $operation === 'create' && $get('manage_admin_user')),
                        Forms\Components\TextInput::make('admin_role_name')
                            ->label('Primary Admin Role Name')
                            ->placeholder('Senior Property Manager')
                            ->helperText('The designation given to this admin user. Leave blank to use the default.')
                            ->maxLength(100)
                            ->visible(fn(Forms\Get $get) => $get('manage_admin_user')),
                    ])
                    ->columns(2)
                    ->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('domain')
                    ->badge()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('schema')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('enabled_modules_list')
                    ->label('Enabled Modules')
                    ->badge()
                    ->color('success')
                    ->getStateUsing(function ($record) {
                        return $record->enabled_modules_list;
                    })
                    ->placeholder('No modules enabled')
                    ->searchable(false)
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'success' => 'active',
                        'warning' => 'inactive',
                    ])
                    ->sortable(),
                TextColumn::make('created_at')
                    ->since()
                    ->toggleable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\Action::make('manage_sites')
                    ->label('Manage Sites')
                    ->icon('heroicon-o-building-office')
                    ->color('success')
                    ->url(fn(Tenant $record): string => static::getUrl('sites', ['record' => $record])),
                Tables\Actions\Action::make('manage_modules')
                    ->label('Manage Access')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->color('primary')
                    ->form(function ($record) {
                        $enabledModules = $record->enabled_modules_list;
                        $formFields = [];

                        foreach (MasterPermission::MODULES as $moduleKey => $moduleName) {
                            $formFields[] = Forms\Components\Checkbox::make("module_{$moduleKey}")
                                ->label($moduleName)
                                ->default(in_array($moduleKey, $enabledModules))
                                ->helperText("Enable {$moduleName} for this tenant");
                        }

                        return $formFields;
                    })
                    ->action(function (Tenant $record, array $data) {
                        try {
                            $enabledModules = [];
                            $disabledModules = [];

                            // Execute changes and track what was done
                            foreach (MasterPermission::MODULES as $moduleKey => $moduleName) {
                                $shouldBeEnabled = $data["module_{$moduleKey}"] ?? false;
                                $isCurrentlyEnabled = $record->hasModule($moduleKey);

                                if ($shouldBeEnabled && !$isCurrentlyEnabled) {
                                    $record->enableModule($moduleKey);
                                    $enabledModules[] = $moduleName;
                                } elseif (!$shouldBeEnabled && $isCurrentlyEnabled) {
                                    $record->disableModule($moduleKey);
                                    $disabledModules[] = $moduleName;
                                }
                            }

                            if (empty($enabledModules) && empty($disabledModules)) {
                                Notification::make()
                                    ->title('No changes made')
                                    ->info()
                                    ->send();
                                return;
                            }

                            $message = [];
                            if (!empty($enabledModules)) {
                                $message[] = '✅ Enabled: ' . implode(', ', $enabledModules);
                            }
                            if (!empty($disabledModules)) {
                                $message[] = '❌ Disabled: ' . implode(', ', $disabledModules);
                            }

                            Notification::make()
                                ->title('Module access updated')
                                ->success()
                                ->body(implode("\n", $message))
                                ->persistent()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error updating modules')
                                ->danger()
                                ->body($e->getMessage())
                                ->send();
                        }
                    })
                    ->modalHeading(fn($record) => "Manage Module Access - {$record->name}")
                    ->modalDescription('Enable or disable modules for this tenant. Changes will take effect immediately.')
                    ->modalSubmitActionLabel('Save Changes')
                    ->modalWidth('md'),

                Tables\Actions\EditAction::make(),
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
            'index'       => Pages\ListTenants::route('/'),
            'create'      => Pages\CreateTenant::route('/create'),
            'edit'        => Pages\EditTenant::route('/{record}/edit'),
            'sites'       => Pages\ManageTenantSites::route('/{record}/sites'),
            'create_site' => Pages\CreateTenantSite::route('/{record}/sites/create'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return !self::isTenantContext()
            && Auth::check()
            && Auth::user()->is_super_admin;
    }

    public static function canViewAny(): bool
    {
        // Only superadmin (not in tenant context) can view tenants
        return !self::isTenantContext()
            && Auth::check()
            && Auth::user()->is_super_admin;
    }

    public static function canCreate(): bool
    {
        return !self::isTenantContext()
            && Auth::check()
            && Auth::user()->is_super_admin;
    }

    public static function canEdit($record): bool
    {
        return !self::isTenantContext()
            && Auth::check()
            && Auth::user()->is_super_admin;
    }

    public static function canDelete($record): bool
    {
        return !self::isTenantContext()
            && Auth::check()
            && Auth::user()->is_super_admin;
    }

}
