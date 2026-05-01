<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Resources\IssueCategoryResource\Pages;
use App\Models\IssueCategory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\Auth;

class IssueCategoryResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = IssueCategory::class;

    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationGroup = 'Reporting';
    protected static ?int $navigationSort = 11;
    protected static ?string $navigationLabel = 'Issue Categories';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Category Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Category Name')
                            ->placeholder('e.g., Elevator Disruption, Water Leak')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Radio::make('type')
                            ->label('Issue Type')
                            ->options([
                                'outside' => 'Outside Unit (Building/Common Areas)',
                                'inside' => 'Inside Unit (Private Apartment)',
                            ])
                            ->required()
                            ->inline()
                            ->helperText('Outside Unit issues don\'t require OTP verification'),

                        Forms\Components\Select::make('priority')
                            ->options([
                                'low' => '🟢 Low',
                                'medium' => '🟡 Medium',
                                'high' => '🔴 High',
                            ])
                            ->default('medium')
                            ->required(),

                        Forms\Components\TextInput::make('sla_hours')
                            ->label('SLA (Hours)')
                            ->numeric()
                            ->default(24)
                            ->required()
                            ->minValue(1)
                            ->maxValue(168) // 1 week max
                            ->helperText('Time limit to resolve issues in this category'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive categories won\'t appear in kiosk'),

                        Forms\Components\Select::make('site_id')
                            ->relationship('site', 'name')
                            ->label('Site')
                            ->placeholder('All Sites')
                            ->searchable()
                            ->preload()
                            ->helperText('Leave empty to apply to all sites'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('type')
                    ->badge()
                    ->colors([
                        'info' => 'outside',
                        'warning' => 'inside',
                    ])
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'outside' => 'Outside Unit',
                        'inside' => 'Inside Unit',
                        default => ucfirst($state),
                    })
                    ->sortable(),

                TextColumn::make('priority')
                    ->badge()
                    ->colors([
                        'success' => 'low',
                        'warning' => 'medium',
                        'danger' => 'high',
                    ])
                    ->formatStateUsing(fn(string $state): string => ucfirst($state))
                    ->sortable(),

                TextColumn::make('sla_hours')
                    ->label('SLA')
                    ->formatStateUsing(fn(int $state): string => $state . 'h')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('site.name')
                    ->label('Site')
                    ->placeholder('All Sites')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('issues_count')
                    ->label('Issues')
                    ->counts('issues')
                    ->badge()
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'outside' => 'Outside Unit',
                        'inside' => 'Inside Unit',
                    ]),

                SelectFilter::make('priority')
                    ->options([
                        'low' => 'Low',
                        'medium' => 'Medium',
                        'high' => 'High',
                    ]),

                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        '1' => 'Active',
                        '0' => 'Inactive',
                    ]),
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
            'index' => Pages\ListIssueCategories::route('/'),
            'create' => Pages\CreateIssueCategory::route('/create'),
            'edit' => Pages\EditIssueCategory::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('reporting.view_reports');
    }

    public static function canViewAny(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('reporting.view_reports');
    }

    public static function canCreate(): bool
    {
        return Auth::check() && Auth::user()->can('reporting.close_issues');
    }

    public static function canEdit($record): bool
    {
        return Auth::check() && Auth::user()->can('reporting.close_issues');
    }

    public static function canDelete($record): bool
    {
        // Only allow delete if no issues exist for this category
        return Auth::check()
            && Auth::user()->can('reporting.close_issues')
            && $record->issues()->count() === 0;
    }
}
