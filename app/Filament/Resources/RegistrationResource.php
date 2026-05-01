<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Resources\RegistrationResource\Pages;
use App\Models\Registration;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class RegistrationResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = Registration::class;

    protected static ?string $recordTitleAttribute = 'public_id';
    protected static ?string $navigationIcon = 'heroicon-o-user-plus';
    protected static ?string $navigationGroup = 'Modules';
    protected static ?string $navigationLabel = 'Resident Info';
    protected static ?string $pluralModelLabel = 'Resident Info';
    protected static ?string $modelLabel = 'Resident Info';
    protected static ?int $navigationSort = 1;

    /**
     * Include soft-deleted (rejected) registrations in admin queries.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withTrashed();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Registration Details')
                    ->schema([
                        Forms\Components\TextInput::make('public_id')
                            ->label('Registration ID')
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Select::make('user_type')
                            ->options([
                                'owner' => 'Owner',
                                'tenant' => 'Tenant',
                            ])
                            ->required()
                            ->disabled(),

                        Forms\Components\Select::make('status')
                            ->options([
                                'pending' => 'Pending Review',
                                'approved' => 'Approved',
                                'rejected' => 'Rejected',
                                'requires_reupload' => 'Needs Re-upload',
                            ])
                            ->required()
                            ->disabled(),

                        Forms\Components\Select::make('site_id')
                            ->relationship('site', 'name')
                            ->searchable()
                            ->preload()
                            ->disabled(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Personal Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->disabled(),

                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->disabled(),

                        Forms\Components\TextInput::make('phone')
                            ->tel()
                            ->required()
                            ->maxLength(50)
                            ->disabled(),

                        Forms\Components\TextInput::make('unit_number')
                            ->required()
                            ->maxLength(50)
                            ->disabled(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Access Information')
                    ->schema([
                        Forms\Components\TextInput::make('fob_number')
                            ->label('Fob Number')
                            ->maxLength(100)
                            ->disabled(),

                        Forms\Components\TextInput::make('intercom_code')
                            ->label('Intercom Code')
                            ->maxLength(100)
                            ->disabled(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Admin Review')
                    ->schema([
                        Forms\Components\Textarea::make('admin_remarks')
                            ->label('Admin Remarks')
                            ->rows(3)
                            ->disabled(),

                        Forms\Components\TextInput::make('reviewer.name')
                            ->label('Reviewed By')
                            ->disabled(),

                        Forms\Components\DateTimePicker::make('reviewed_at')
                            ->label('Reviewed At')
                            ->disabled(),
                    ])
                    ->columns(3)
                    ->visible(fn($record) => $record && $record->reviewed_at),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('public_id')
                    ->label('ID')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('Registration ID copied')
                    ->weight('bold'),

                // NOTE: Category column hidden for now — uncomment when registration_category is actively used
                // TextColumn::make('registration_category')
                //     ->label('Category')
                //     ->badge()
                //     ->colors([
                //         'success' => 'existing',
                //         'info' => 'new',
                //     ])
                //     ->formatStateUsing(fn(?string $state): string => match ($state) {
                //         'existing' => '🏠 Existing',
                //         'new' => '📦 New',
                //         default => '🏠 Existing',
                //     })
                //     ->sortable(),

                TextColumn::make('user_type')
                    ->label('Type')
                    ->badge()
                    ->colors([
                        'primary' => 'owner',
                        'info' => 'tenant',
                    ])
                    ->formatStateUsing(fn(string $state): string => ucfirst($state)),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('phone')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('site.name')
                    ->label('Site')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unit_number')
                    ->label('Unit')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'approved',
                        'danger' => 'rejected',
                        'info' => 'requires_reupload',
                    ])
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'requires_reupload' => 'Needs Re-upload',
                        default => ucfirst($state),
                    })
                    ->sortable(),

                // NOTE: Docs count column hidden for now — uncomment when document tracking is prioritized
                // TextColumn::make('documents_count')
                //     ->label('Docs')
                //     ->state(function (Registration $record): string {
                //         $count = 0;
                //         if ($record->hasDocument('form_k'))
                //             $count++;
                //         if ($record->hasDocument('insurance'))
                //             $count++;
                //         if ($record->hasDocument('strata_form'))
                //             $count++;
                //         return "{$count}/3";
                //     })
                //     ->badge()
                //     ->color(
                //         fn(Registration $record): string =>
                //         $record->hasDocument('form_k') || $record->hasDocument('insurance') || $record->hasDocument('strata_form')
                //         ? 'success'
                //         : 'gray'
                //     ),

                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->dateTime('M d, Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'requires_reupload' => 'Needs Re-upload',
                    ])
                    ->multiple(),

                SelectFilter::make('registration_category')
                    ->options([
                        'existing' => 'Existing Resident',
                        'new' => 'New Resident',
                    ])
                    ->label('Category'),

                SelectFilter::make('user_type')
                    ->options([
                        'owner' => 'Owner',
                        'tenant' => 'Tenant',
                    ])
                    ->label('Type'),

                SelectFilter::make('site_id')
                    ->relationship('site', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Site'),

                Tables\Filters\Filter::make('has_documents')
                    ->label('Has Documents')
                    ->query(function (Builder $query): Builder {
                        return $query->whereHas('media');
                    }),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('From'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                // Approve Action
                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Registration')
                    ->modalDescription('Are you sure you want to approve this registration?')
                    ->visible(
                        fn(Registration $record): bool =>
                        in_array($record->status, ['pending', 'requires_reupload']) &&
                        Auth::user()->can('registration.approve_registrations')
                    )
                    ->action(function (Registration $record) {
                        try {
                            $record->approve(Auth::user());

                            Notification::make()
                                ->title('Registration Approved')
                                ->body("Registration {$record->public_id} has been approved.")
                                ->success()
                                ->send();

                            // TODO: Send approval email
            
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                // Reject Action
                Tables\Actions\Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->modalHeading('Reject Registration')
                    ->modalWidth('md')
                    ->form([
                        Forms\Components\Textarea::make('remarks')
                            ->label('Rejection Reason')
                            ->placeholder('Please provide a reason for rejection...')
                            ->required()
                            ->rows(3),
                    ])
                    ->visible(
                        fn(Registration $record): bool =>
                        in_array($record->status, ['pending', 'requires_reupload']) &&
                        Auth::user()->can('registration.approve_registrations')
                    )
                    ->action(function (Registration $record, array $data) {
                        try {
                            $record->reject(Auth::user(), $data['remarks']);

                            Notification::make()
                                ->title('Registration Rejected')
                                ->body("Registration {$record->public_id} has been rejected.")
                                ->success()
                                ->send();

                            // TODO: Send rejection email with re-upload instructions
            
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                // Request Re-upload Action
                Tables\Actions\Action::make('request_reupload')
                    ->label('Request Re-upload')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->modalHeading('Request Document Re-upload')
                    ->modalWidth('md')
                    ->form([
                        Forms\Components\Textarea::make('remarks')
                            ->label('Instructions for Re-upload')
                            ->placeholder('Describe which documents need to be re-uploaded and why...')
                            ->required()
                            ->rows(3),
                    ])
                    ->visible(
                        fn(Registration $record): bool =>
                        $record->status === 'pending' &&
                        Auth::user()->can('registration.request_reupload')
                    )
                    ->action(function (Registration $record, array $data) {
                        try {
                            $record->requestReupload(Auth::user(), $data['remarks']);

                            Notification::make()
                                ->title('Re-upload Requested')
                                ->body("User will be notified to re-upload documents for {$record->public_id}.")
                                ->success()
                                ->send();

                            // TODO: Send re-upload request email
            
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn() => Auth::user()->can('registration.approve_registrations')),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s'); // Auto-refresh every 30 seconds
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Registration Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('public_id')
                            ->label('Registration ID')
                            ->size(Infolists\Components\TextEntry\TextEntrySize::Large)
                            ->weight('bold')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('registration_category')
                            ->label('Category')
                            ->badge()
                            ->colors([
                                'success' => 'existing',
                                'info' => 'new',
                            ])
                            ->formatStateUsing(fn(?string $state): string => match ($state) {
                                'existing' => '🏠 Existing Resident',
                                'new' => '📦 New Resident',
                                default => '🏠 Existing Resident',
                            }),

                        Infolists\Components\TextEntry::make('user_type')
                            ->label('Type')
                            ->badge()
                            ->colors([
                                'primary' => 'owner',
                                'info' => 'tenant',
                            ])
                            ->formatStateUsing(fn(string $state): string => ucfirst($state)),

                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->colors([
                                'warning' => 'pending',
                                'success' => 'approved',
                                'danger' => 'rejected',
                                'info' => 'requires_reupload',
                            ])
                            ->formatStateUsing(fn(string $state): string => match ($state) {
                                'pending' => 'Pending Review',
                                'approved' => 'Approved',
                                'rejected' => 'Rejected',
                                'requires_reupload' => 'Needs Re-upload',
                                default => ucfirst($state),
                            }),

                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Submitted')
                            ->dateTime(),
                    ])
                    ->columns(5),

                Infolists\Components\Section::make('Personal Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label('Full Name'),

                        Infolists\Components\TextEntry::make('email')
                            ->label('Email')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('phone')
                            ->label('Phone'),

                        Infolists\Components\TextEntry::make('unit_number')
                            ->label('Unit Number'),
                    ])
                    ->columns(2),

                Infolists\Components\Section::make('Building & Unit Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('site.name')
                            ->label('Building')
                            ->placeholder('Not assigned'),

                        Infolists\Components\TextEntry::make('has_insurance')
                            ->label('Has Insurance')
                            ->badge()
                            ->formatStateUsing(fn($state): string => $state ? 'Yes' : 'No')
                            ->color(fn($state): string => $state ? 'success' : 'gray'),

                        Infolists\Components\TextEntry::make('parking_stalls_display')
                            ->label('Parking Stalls')
                            ->placeholder('None')
                            ->getStateUsing(fn(Registration $record): string => is_array($record->parking_stalls) && count($record->parking_stalls) ? implode(', ', array_filter($record->parking_stalls)) : 'None'),

                        Infolists\Components\TextEntry::make('license_plate')
                            ->label('License Plate')
                            ->placeholder('Not provided'),

                        Infolists\Components\TextEntry::make('move_in_date')
                            ->label('Move-in Date')
                            ->date('M d, Y')
                            ->placeholder('N/A')
                            ->visible(fn(Registration $record): bool => $record->move_in_date !== null),

                        Infolists\Components\TextEntry::make('fob_number')
                            ->label('Fob Number')
                            ->placeholder('Not provided'),

                        Infolists\Components\TextEntry::make('intercom_code')
                            ->label('Intercom Code')
                            ->placeholder('Not provided'),
                    ])
                    ->columns(3),

                // Address (shown if address data exists)
                Infolists\Components\Section::make('Address')
                    ->schema([
                        Infolists\Components\TextEntry::make('address')
                            ->label('Street Address')
                            ->placeholder('Not provided'),

                        Infolists\Components\TextEntry::make('city')
                            ->label('City')
                            ->placeholder('Not provided'),

                        Infolists\Components\TextEntry::make('province')
                            ->label('Province')
                            ->placeholder('Not provided'),

                        Infolists\Components\TextEntry::make('postal_code')
                            ->label('Postal Code')
                            ->placeholder('Not provided'),

                        Infolists\Components\TextEntry::make('country')
                            ->label('Country')
                            ->placeholder('Not provided'),
                    ])
                    ->columns(3)
                    ->visible(fn(Registration $record): bool => !empty($record->address) || !empty($record->city)),

                // New Resident: Access Items
                Infolists\Components\Section::make('Access Items Received')
                    ->schema([
                        Infolists\Components\TextEntry::make('access_items_display')
                            ->label('Items')
                            ->placeholder('None selected')
                            ->getStateUsing(fn(Registration $record): string => is_array($record->access_items) && count($record->access_items) ? implode(', ', array_map(fn($item) => match ($item) {
                                'intercom' => 'Intercom Code',
                                'fob' => 'Key Fob',
                                'mailbox' => 'Mailbox Key',
                                'keys' => 'Unit Keys',
                                default => ucfirst($item),
                            }, $record->access_items)) : 'None'),
                    ])
                    ->visible(fn(Registration $record): bool => $record->isNewResident()),

                // Documents Section
                Infolists\Components\Section::make('Uploaded Documents')
                    ->schema([
                        Infolists\Components\ViewEntry::make('documents')
                            ->view('filament.infolists.registration-documents')
                            ->state(fn(Registration $record) => $record),
                    ]),

                // Admin Review Section (only shown if reviewed)
                Infolists\Components\Section::make('Admin Review')
                    ->schema([
                        Infolists\Components\TextEntry::make('admin_remarks')
                            ->label('Remarks')
                            ->placeholder('No remarks'),

                        Infolists\Components\TextEntry::make('reviewer.name')
                            ->label('Reviewed By'),

                        Infolists\Components\TextEntry::make('reviewed_at')
                            ->label('Reviewed At')
                            ->dateTime(),
                    ])
                    ->columns(3)
                    ->visible(fn(Registration $record): bool => $record->reviewed_at !== null),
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
            'index' => Pages\ListRegistrations::route('/'),
            'view' => Pages\ViewRegistration::route('/{record}'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('registration.view_registrations');
    }

    public static function canViewAny(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('registration.view_registrations');
    }

    public static function canCreate(): bool
    {
        // Registrations are created via kiosk, not admin panel
        return false;
    }

    public static function canEdit($record): bool
    {
        // Registrations are view-only in admin panel
        // Changes happen via actions (approve/reject/request reupload)
        return false;
    }

    public static function canDelete($record): bool
    {
        return Auth::check() && Auth::user()->can('registration.approve_registrations');
    }
}
