<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Resources\RequestTypeConfigResource\Pages;
use App\Models\RequestTypeConfig;
use App\Models\ServiceRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class RequestTypeConfigResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = RequestTypeConfig::class;

    protected static ?string $recordTitleAttribute = 'type';
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Modules';
    protected static ?string $navigationParentItem = 'Requests';
    protected static ?string $navigationLabel = 'Request Settings';
    protected static ?string $modelLabel = 'Request Type Settings';
    protected static ?string $pluralModelLabel = 'Request Type Settings';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Request Type')
                    ->schema([
                        Forms\Components\Select::make('site_id')
                            ->relationship(
                                'site',
                                'name',
                                function ($query, $livewire) {
                                    $query->where(function ($q) use ($livewire) {
                                        $q->where('status', 'active');
                                        if (isset($livewire->record) && $livewire->record && isset($livewire->record->site_id)) {
                                            $q->orWhere('id', $livewire->record->site_id);
                                        }
                                    });
                                    return $query;
                                }
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->label('Site')
                            ->helperText('Which property this config applies to.'),
                        Forms\Components\Select::make('type')
                            ->options([
                                ServiceRequest::TYPE_FOB => 'FOB / Key',
                                ServiceRequest::TYPE_INTERCOM => 'Intercom / Enterphone',
                                ServiceRequest::TYPE_MOVE_IN => 'Move-In',
                                ServiceRequest::TYPE_MOVE_OUT => 'Move-Out',
                            ])
                            ->required()
                            ->label('Request Type')
                            ->helperText('Each site can have one config per type.')
                            ->live(),
                        Forms\Components\Toggle::make('is_enabled')
                            ->label('Enabled')
                            ->helperText('When disabled, residents cannot submit this request type.')
                            ->default(true),
                    ])
                    ->columns(2),

                // FOB-specific settings (visible only when type = fob)
                Forms\Components\Section::make('FOB Pricing & Limits')
                    ->schema([
                        Forms\Components\Repeater::make('settings.fob_types')
                            ->label('FOB Types')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->label('FOB Type Name')
                                    ->placeholder('e.g. Round FOB (building access only)')
                                    ->maxLength(100),
                                Forms\Components\TextInput::make('price')
                                    ->required()
                                    ->numeric()
                                    ->prefix('$')
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->label('Price per FOB'),
                            ])
                            ->columns(2)
                            ->minItems(1)
                            ->maxItems(5)
                            ->defaultItems(1)
                            ->addActionLabel('Add FOB Type')
                            ->helperText('Define available FOB types and their pricing. Residents will choose from these options.'),
                        Forms\Components\TextInput::make('settings.max_per_resident')
                            ->label('Max FOBs per Resident')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(50)
                            ->default(4)
                            ->required()
                            ->helperText('Maximum total FOBs a resident can have. Submissions over this limit will show a warning but still be allowed — admin makes the final call.'),
                        Forms\Components\Toggle::make('settings.payment_required')
                            ->label('Payment Required')
                            ->default(true)
                            ->helperText('If enabled, residents must pay via Stripe before the request is submitted to admin.'),
                    ])
                    ->visible(fn(Forms\Get $get) => $get('type') === ServiceRequest::TYPE_FOB)
                    ->columns(2),

                // Intercom-specific settings (visible only when type = intercom)
                Forms\Components\Section::make('Intercom Settings')
                    ->schema([
                        Forms\Components\Toggle::make('settings.payment_required')
                            ->label('Payment Required')
                            ->default(false)
                            ->helperText('Intercom requests typically do not require payment.'),
                    ])
                    ->visible(fn(Forms\Get $get) => $get('type') === ServiceRequest::TYPE_INTERCOM)
                    ->columns(2),

                // Move-in/out settings
                Forms\Components\Section::make('Move Settings')
                    ->schema([
                        Forms\Components\TextInput::make('settings.flat_fee')
                            ->label('Move Fee')
                            ->numeric()
                            ->prefix('$')
                            ->minValue(0)
                            ->step(0.01)
                            ->default(300)
                            ->helperText('Flat fee for move-in/out elevator booking.'),
                        Forms\Components\Toggle::make('settings.payment_required')
                            ->label('Payment Required')
                            ->default(true),
                    ])
                    ->visible(fn(Forms\Get $get) => in_array($get('type'), [
                        ServiceRequest::TYPE_MOVE_IN,
                        ServiceRequest::TYPE_MOVE_OUT,
                    ]))
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('site.name')
                    ->label('Site')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn($state) => match ($state) {
                        ServiceRequest::TYPE_FOB => 'FOB / Key',
                        ServiceRequest::TYPE_INTERCOM => 'Intercom',
                        ServiceRequest::TYPE_MOVE_IN => 'Move-In',
                        ServiceRequest::TYPE_MOVE_OUT => 'Move-Out',
                        default => ucfirst(str_replace('_', ' ', $state)),
                    })
                    ->colors([
                        'primary' => ServiceRequest::TYPE_FOB,
                        'info' => ServiceRequest::TYPE_INTERCOM,
                        'warning' => ServiceRequest::TYPE_MOVE_IN,
                        'danger' => ServiceRequest::TYPE_MOVE_OUT,
                    ])
                    ->sortable(),
                IconColumn::make('is_enabled')
                    ->label('Enabled')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('settings')
                    ->label('Pricing Summary')
                    ->formatStateUsing(function ($state, $record) {
                        if ($record->type === ServiceRequest::TYPE_FOB && is_array($state)) {
                            $types = $state['fob_types'] ?? [];
                            $parts = array_map(fn($t) => ($t['name'] ?? 'FOB') . ': $' . number_format($t['price'] ?? 0, 2), $types);
                            $max = $state['max_per_resident'] ?? '—';
                            return implode(', ', $parts) . " (max: {$max})";
                        }
                        if (in_array($record->type, [ServiceRequest::TYPE_MOVE_IN, ServiceRequest::TYPE_MOVE_OUT]) && is_array($state)) {
                            return '$' . number_format($state['flat_fee'] ?? 0, 2) . ' flat fee';
                        }
                        return 'No payment';
                    })
                    ->wrap(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('site_id')
                    ->relationship('site', 'name')
                    ->label('Site'),
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        ServiceRequest::TYPE_FOB => 'FOB / Key',
                        ServiceRequest::TYPE_INTERCOM => 'Intercom',
                        ServiceRequest::TYPE_MOVE_IN => 'Move-In',
                        ServiceRequest::TYPE_MOVE_OUT => 'Move-Out',
                    ]),
            ])
            ->actions([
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
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRequestTypeConfigs::route('/'),
            'create' => Pages\CreateRequestTypeConfig::route('/create'),
            'edit' => Pages\EditRequestTypeConfig::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::isTenantContext() && Auth::check();
    }

    public static function canViewAny(): bool
    {
        return self::isTenantContext() && Auth::check();
    }

    public static function canCreate(): bool
    {
        return Auth::check();
    }

    public static function canEdit($record): bool
    {
        return Auth::check();
    }

    public static function canDelete($record): bool
    {
        return Auth::check();
    }
}
