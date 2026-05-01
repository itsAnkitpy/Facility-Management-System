<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Forms\Components\AvailabilityHoursGrid;
use App\Filament\Resources\FacilityResource\Pages;
use App\Filament\Resources\FacilityResource\RelationManagers;
use App\Models\Facility;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Support\Facades\Auth;

class FacilityResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = Facility::class;

    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-building-office';
    protected static ?string $navigationGroup = 'Organization Setup';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Facility Details')
                    ->schema([
                        Forms\Components\Select::make('site_id')
                            ->relationship(
                                'site',
                                'name',
                                function ($query, $livewire) {
                                    // Group conditions to ensure proper SQL: WHERE (status = 'active' OR id = {id})
                                    $query->where(function ($q) use ($livewire) {
                                        $q->where('status', 'active');
                                        // When editing, include the current record's site even if inactive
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
                            ->helperText('Only active sites are shown. Inactive sites cannot be selected for new facilities.')
                            ->live()
                            ->afterStateUpdated(fn() => null), // Trigger validation update when site changes
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                table: Facility::class,
                                column: 'name',
                                modifyRuleUsing: function (\Illuminate\Validation\Rules\Unique $rule, Forms\Get $get) {
                                    $siteId = $get('site_id');
                                    if ($siteId) {
                                        return $rule->where('site_id', $siteId);
                                    }
                                    return $rule;
                                },
                                ignoreRecord: true
                            )
                            ->validationMessages([
                                'unique' => 'A facility with this name already exists for the selected site. Please choose a different name.',
                            ]),
                        Forms\Components\Select::make('facility_type_id')
                            ->relationship(
                                'facilityType',
                                'name',
                                function ($query, $livewire) {
                                    // Group conditions to ensure proper SQL: WHERE (status = 'active' OR id = {id})
                                    $query->where(function ($q) use ($livewire) {
                                        $q->where('status', 'active');
                                        // When editing, include the current record's facility type even if inactive
                                        if (isset($livewire->record) && $livewire->record && isset($livewire->record->facility_type_id)) {
                                            $q->orWhere('id', $livewire->record->facility_type_id);
                                        }
                                    });
                                    return $query;
                                }
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->label('Facility Type')
                            ->helperText('Only active facility types are shown. Inactive types cannot be selected for new facilities.')
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\Textarea::make('description')
                                    ->rows(2)
                                    ->maxLength(500),
                            ]),
                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->maxLength(1000)
                            ->nullable(),
                        Forms\Components\TextInput::make('capacity')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10000)
                            ->nullable()
                            ->helperText('Maximum number of people/units'),
                        SpatieMediaLibraryFileUpload::make('images')
                            ->collection('images')
                            ->disk(config('media-library.disk_name', 'public'))
                            ->image()
                            ->multiple()
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                null,
                                '16:9',
                                '4:3',
                                '1:1',
                            ])
                            ->maxSize(5120) // 5MB
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->helperText('Upload facility images (max 5MB each). Supported formats: JPEG, PNG, WebP. You can upload multiple images.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Pricing')
                    ->schema([
                        Forms\Components\Select::make('pricing_type')
                            ->options([
                                'fixed' => 'Fixed Price',
                                'variable' => 'Variable (Hourly Rate)',
                            ])
                            ->default('fixed')
                            ->required()
                            ->live(),
                        Forms\Components\TextInput::make('base_price')
                            ->label('Base Price')
                            ->numeric()
                            ->prefix('$')
                            ->minValue(0)
                            ->step(0.01)
                            ->required(fn(Forms\Get $get) => $get('pricing_type') === 'fixed')
                            ->visible(fn(Forms\Get $get) => $get('pricing_type') === 'fixed')
                            ->helperText('Fixed price for the entire booking')
                            ->validationMessages([
                                'required' => 'Base price is required when pricing type is Fixed.',
                            ]),
                        Forms\Components\TextInput::make('hourly_rate')
                            ->label('Hourly Rate')
                            ->numeric()
                            ->prefix('$')
                            ->minValue(0)
                            ->step(0.01)
                            ->required(fn(Forms\Get $get) => $get('pricing_type') === 'variable')
                            ->visible(fn(Forms\Get $get) => $get('pricing_type') === 'variable')
                            ->helperText('Price per hour')
                            ->validationMessages([
                                'required' => 'Hourly rate is required when pricing type is Variable.',
                            ]),
                        Forms\Components\TextInput::make('deposit_amount')
                            ->label('Security Deposit')
                            ->numeric()
                            ->prefix('$')
                            ->minValue(0)
                            ->step(0.01)
                            ->nullable()
                            ->helperText('Refundable security deposit amount'),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Availability & Status')
                    ->schema([
                        AvailabilityHoursGrid::make('availability_hours')
                            ->label('Availability Hours')
                            ->helperText('Set the operating hours for each day of the week. Use "Copy Hours" to quickly apply the same hours to multiple days.')
                            ->columnSpanFull(),
                        Forms\Components\Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ViewColumn::make('images')
                    ->label('Images')
                    ->view('filament.tables.columns.stacked-images')
                    ->sortable(false),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('site.name')
                    ->label('Site')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('facilityType.name')
                    ->label('Type')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('capacity')
                    ->label('Capacity')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('pricing_type')
                    ->label('Pricing')
                    ->badge()
                    ->formatStateUsing(fn($state) => ucfirst($state))
                    ->colors([
                        'primary' => 'fixed',
                        'info' => 'variable',
                    ])
                    ->sortable(),
                TextColumn::make('base_price')
                    ->label('Price')
                    ->money('USD')
                    ->visible(fn($record) => $record && $record->pricing_type === 'fixed')
                    ->sortable(),
                TextColumn::make('hourly_rate')
                    ->label('Rate/Hour')
                    ->money('USD')
                    ->visible(fn($record) => $record && $record->pricing_type === 'variable')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'success' => 'active',
                        'warning' => 'inactive',
                    ])
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('site_id')
                    ->relationship('site', 'name')
                    ->label('Site'),
                Tables\Filters\SelectFilter::make('facility_type_id')
                    ->relationship('facilityType', 'name')
                    ->label('Facility Type'),
                Tables\Filters\SelectFilter::make('pricing_type')
                    ->options([
                        'fixed' => 'Fixed Price',
                        'variable' => 'Variable (Hourly)',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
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
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFacilities::route('/'),
            'create' => Pages\CreateFacility::route('/create'),
            'edit' => Pages\EditFacility::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('common.view_facilities');
    }

    public static function canViewAny(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('common.view_facilities');
    }

    public static function canCreate(): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_facilities');
    }

    public static function canEdit($record): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_facilities');
    }

    public static function canDelete($record): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_facilities');
    }

    public static function canDeleteAny(): bool
    {
        return Auth::check() && Auth::user()->can('facilities.manage');
    }
}
