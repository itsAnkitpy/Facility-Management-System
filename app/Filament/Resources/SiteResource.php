<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Resources\SiteResource\Pages;
use App\Filament\Resources\SiteResource\RelationManagers;
use App\Models\Site;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class SiteResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = Site::class;

    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-building-office';
    protected static ?string $navigationGroup = 'Organization Setup';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('address')
                            ->required()
                            ->maxLength(2000),
                        Forms\Components\Select::make('site_type')
                            ->options([
                                'residential' => 'Residential',
                                'commercial' => 'Commercial',
                                'mixed' => 'Mixed Use',
                            ])
                            ->default('residential')
                            ->required(),
                        Forms\Components\TextInput::make('total_units')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(5000)
                            ->nullable(),
                        Forms\Components\Select::make('manager_id')
                            ->relationship('manager', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Unassigned')
                            ->label('Site Manager'),
                        Forms\Components\Select::make('timezone')
                            ->options([
                                'America/Vancouver' => 'Pacific Time (Vancouver, Victoria)',
                                'America/Edmonton' => 'Mountain Time (Edmonton, Calgary)',
                                'America/Winnipeg' => 'Central Time (Winnipeg)',
                                'America/Toronto' => 'Eastern Time (Toronto, Ottawa, Montreal)',
                                'America/Halifax' => 'Atlantic Time (Halifax)',
                                'America/St_Johns' => 'Newfoundland Time (St. John\'s)',
                            ])
                            ->default('America/Vancouver')
                            ->required()
                            ->label('Timezone')
                            ->helperText('Select the timezone for this site. This is used for booking times.')
                            ->searchable(),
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
                TextColumn::make('name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('site_type')
                    ->badge()
                    ->label('Type'),
                TextColumn::make('total_units')
                    ->label('Units')
                    ->toggleable(),
                TextColumn::make('manager.name')
                    ->label('Manager')
                    ->toggleable(),
                TextColumn::make('timezone')
                    ->label('Timezone')
                    ->toggleable()
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'success' => 'active',
                        'warning' => 'inactive',
                    ])
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->since()
                    ->label('Updated')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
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
            'index' => Pages\ListSites::route('/'),
            'create' => Pages\CreateSite::route('/create'),
            'edit' => Pages\EditSite::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('common.view_sites');
    }

    public static function canViewAny(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('common.view_sites');
    }

    public static function canCreate(): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_sites');
    }

    public static function canEdit($record): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_sites');
    }

    public static function canDelete($record): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_sites');
    }

    public static function canDeleteAny(): bool
    {
        return Auth::check() && Auth::user()->can('sites.manage');
    }
}
