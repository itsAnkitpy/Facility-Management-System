<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Resources\FacilityTypeResource\Pages;
use App\Filament\Resources\FacilityTypeResource\RelationManagers;
use App\Models\FacilityType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class FacilityTypeResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = FacilityType::class;

    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationGroup = 'Organization Setup';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Facility Type Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Name of the facility type (e.g., Hall, Guest Room, Parking)'),
                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->maxLength(500)
                            ->nullable()
                            ->helperText('Brief description of this facility type'),
                        Forms\Components\TextInput::make('icon')
                            ->maxLength(255)
                            ->nullable()
                            ->helperText('Heroicon class name (e.g., heroicon-o-building-office)'),
                        Forms\Components\Toggle::make('is_default')
                            ->label('Default Type')
                            ->helperText('Default types cannot be deleted. They are seeded automatically.')
                            ->default(false)
                            ->disabled(fn($record) => $record?->is_default ?? false)
                            ->dehydrated(fn($record) => !($record?->is_default ?? false)),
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
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->limit(50)
                    ->toggleable(),
                TextColumn::make('is_default')
                    ->label('Default')
                    ->badge()
                    ->formatStateUsing(fn($state) => $state ? 'Yes' : 'No')
                    ->colors([
                        'success' => true,
                        'gray' => false,
                    ])
                    ->sortable(),
                TextColumn::make('facilities_count')
                    ->label('Facilities')
                    ->counts('facilities')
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
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ]),
                Tables\Filters\TernaryFilter::make('is_default')
                    ->label('Default Types')
                    ->placeholder('All types')
                    ->trueLabel('Default types only')
                    ->falseLabel('Custom types only'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn($record) => $record->canBeDeleted())
                    ->requiresConfirmation()
                    ->modalHeading('Delete Facility Type')
                    ->modalDescription(fn($record) => "Are you sure you want to delete '{$record->name}'? This action cannot be undone.")
                    ->modalSubmitActionLabel('Delete')
                    ->action(function ($record) {
                        if (!$record->canBeDeleted()) {
                            \Filament\Notifications\Notification::make()
                                ->danger()
                                ->title('Cannot Delete Facility Type')
                                ->body($record->getDeletionRestrictionReason())
                                ->send();
                            return;
                        }
                        $record->delete();
                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title('Facility Type Deleted')
                            ->body("'{$record->name}' has been deleted successfully.")
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->deselectRecordsAfterCompletion()
                        ->requiresConfirmation()
                        ->modalHeading('Delete Selected Facility Types')
                        ->modalDescription('Are you sure you want to delete the selected facility types? This action cannot be undone.')
                        ->modalSubmitActionLabel('Delete')
                        ->action(function ($records) {
                            $deleted = [];
                            $skipped = [];

                            foreach ($records as $record) {
                                if ($record->canBeDeleted()) {
                                    $record->delete();
                                    $deleted[] = $record->name;
                                } else {
                                    $skipped[] = [
                                        'name' => $record->name,
                                        'reason' => $record->getDeletionRestrictionReason(),
                                    ];
                                }
                            }

                            $deletedCount = count($deleted);
                            $skippedCount = count($skipped);

                            if ($deletedCount > 0 && $skippedCount === 0) {
                                \Filament\Notifications\Notification::make()
                                    ->success()
                                    ->title('Facility Types Deleted')
                                    ->body("Successfully deleted {$deletedCount} " . ($deletedCount === 1 ? 'facility type' : 'facility types') . ".")
                                    ->send();
                            } elseif ($deletedCount > 0 && $skippedCount > 0) {
                                $skippedNames = collect($skipped)->pluck('name')->join(', ');
                                \Filament\Notifications\Notification::make()
                                    ->warning()
                                    ->title('Partial Deletion')
                                    ->body("Deleted {$deletedCount} " . ($deletedCount === 1 ? 'facility type' : 'facility types') . ". " .
                                        "Skipped {$skippedCount} " . ($skippedCount === 1 ? 'type' : 'types') . ": {$skippedNames}")
                                    ->send();
                            } else {
                                $reasons = collect($skipped)->pluck('reason')->unique()->join(' ');
                                \Filament\Notifications\Notification::make()
                                    ->danger()
                                    ->title('Cannot Delete Facility Types')
                                    ->body("None of the selected facility types can be deleted. {$reasons}")
                                    ->send();
                            }
                        }),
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
            'index' => Pages\ListFacilityTypes::route('/'),
            'create' => Pages\CreateFacilityType::route('/create'),
            'edit' => Pages\EditFacilityType::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('common.manage_facility_types');
    }

    public static function canViewAny(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('common.manage_facility_types');
    }

    public static function canCreate(): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_facility_types');
    }

    public static function canEdit($record): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_facility_types');
    }

    public static function canDelete($record): bool
    {
        return Auth::check() && Auth::user()->can('common.manage_facility_types');
    }

    public static function canDeleteAny(): bool
    {
        return Auth::check() && Auth::user()->can('facility_types.manage');
    }
}
