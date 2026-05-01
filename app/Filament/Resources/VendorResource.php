<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Resources\VendorResource\Pages;
use App\Models\Vendor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\Auth;

class VendorResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = Vendor::class;

    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?string $navigationGroup = 'Reporting';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Vendor Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Contact Name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('company_name')
                            ->label('Company Name')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('phone')
                            ->tel()
                            ->maxLength(50),

                        Forms\Components\Select::make('service_category')
                            ->label('Service Category')
                            ->options(Vendor::CATEGORIES)
                            ->required()
                            ->searchable(),

                        Forms\Components\Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required(),

                        Forms\Components\Textarea::make('address')
                            ->label('Address')
                            ->rows(2)
                            ->columnSpanFull(),

                        Forms\Components\Select::make('site_id')
                            ->relationship('site', 'name')
                            ->label('Assigned Site')
                            ->placeholder('All Sites')
                            ->searchable()
                            ->preload()
                            ->helperText('Leave empty if vendor serves all sites'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Contact')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('company_name')
                    ->label('Company')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-o-envelope'),

                TextColumn::make('phone')
                    ->searchable()
                    ->icon('heroicon-o-phone')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('service_category')
                    ->label('Category')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => Vendor::CATEGORIES[$state] ?? ucfirst($state))
                    ->color('info')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'success' => 'active',
                        'danger' => 'inactive',
                    ])
                    ->formatStateUsing(fn(string $state): string => ucfirst($state)),

                TextColumn::make('site.name')
                    ->label('Site')
                    ->placeholder('All Sites')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('assigned_issues_count')
                    ->label('Assigned')
                    ->counts('assignedIssues')
                    ->badge()
                    ->color('warning'),

                TextColumn::make('created_at')
                    ->label('Added')
                    ->date('M d, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('service_category')
                    ->label('Category')
                    ->options(Vendor::CATEGORIES),

                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ]),

                SelectFilter::make('site_id')
                    ->relationship('site', 'name')
                    ->label('Site')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name', 'asc');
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
            'index' => Pages\ListVendors::route('/'),
            'create' => Pages\CreateVendor::route('/create'),
            'edit' => Pages\EditVendor::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('common.view_vendors');
    }

    public static function canViewAny(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('common.view_vendors');
    }

    public static function canCreate(): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_vendors');
    }

    public static function canEdit($record): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_vendors');
    }

    public static function canDelete($record): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_vendors');
    }
}
