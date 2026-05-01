<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MasterPermissionResource\Pages;
use App\Filament\Resources\MasterPermissionResource\RelationManagers;
use App\Models\MasterPermission;
use App\Filament\Concerns\DetectsTenantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class MasterPermissionResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = MasterPermission::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationLabel = 'System Permissions';

    protected static ?string $navigationGroup = 'System Admin';

    protected static ?int $navigationSort = 1;

    /**
     * Only visible to Super Admin (non-tenant context)
     */
    public static function shouldRegisterNavigation(): bool
    {
        return !static::isTenantContext()
            && Auth::check()
            && Auth::user()->is_super_admin;
    }

    public static function canAccess(): bool
    {
        return !static::isTenantContext()
            && Auth::check()
            && Auth::user()->is_super_admin;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Permission Details')
                    ->schema([
                        Forms\Components\Select::make('module')
                            ->label('Module')
                            ->options(MasterPermission::MODULES)
                            ->required()
                            ->native(false)
                            ->reactive()
                            ->helperText('Select which module this permission belongs to'),

                        Forms\Components\TextInput::make('permission')
                            ->label('Technical Key')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('e.g., reservation.view_bookings')
                            ->helperText('System identifier used in code. Format: module.action_name. Do not change once in use.')
                            ->unique(ignoreRecord: true)
                            ->rules([
                                'regex:/^[a-z0-9_]+\.[a-z0-9_]+$/',
                            ])
                            ->rule(static function (Forms\Get $get) {
                                return static function (string $attribute, $value, $fail) use ($get) {
                                    $module = $get('module');
                                    if ($module && is_string($value) && !str_starts_with($value, $module . '.')) {
                                        $fail("Technical key must start with \"{$module}.\" to match the selected module.");
                                    }
                                };
                            }),

                        Forms\Components\Textarea::make('description')
                            ->label('Description')
                            ->rows(3)
                            ->helperText('Describe what this permission allows users to do')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('module')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'reservation' => 'info',
                        'reporting' => 'success',
                        'registration' => 'warning',
                        'common' => 'gray',
                        default => 'primary',
                    })
                    ->formatStateUsing(fn($record) => $record->module_display_name)
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('display_label')
                    ->label('Label')
                    ->state(fn ($record) => MasterPermission::deriveLabel($record->permission))
                    ->searchable(query: fn (Builder $query, string $search): Builder =>
                        $query->where('permission', 'ilike', '%' . str_replace(' ', '_', strtolower($search)) . '%')
                    ),

                Tables\Columns\TextColumn::make('subgroup')
                    ->label('Subgroup')
                    ->state(fn ($record) => MasterPermission::deriveSubGroup($record->permission))
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('description')
                    ->limit(50)
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('permission')
                    ->label('Technical Key')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('Key copied')
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->color('gray'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('module', 'asc')
            ->filters([
                Tables\Filters\SelectFilter::make('module')
                    ->options(MasterPermission::MODULES)
                    ->native(false),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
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
            'index' => Pages\ListMasterPermissions::route('/'),
            'create' => Pages\CreateMasterPermission::route('/create'),
            'edit' => Pages\EditMasterPermission::route('/{record}/edit'),
        ];
    }
}
