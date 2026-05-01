<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Resources\BookingResource\Pages;
use App\Models\Booking;
use App\Services\StripeService;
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

class BookingResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = Booking::class;

    protected static ?string $recordTitleAttribute = 'public_id';
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationGroup = 'Modules';
    protected static ?string $navigationLabel = 'Reservations';
    protected static ?string $pluralModelLabel = 'Reservations';
    protected static ?string $modelLabel = 'Reservation';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Booking Details')
                    ->schema([
                        Forms\Components\Select::make('facility_id')
                            ->relationship('facility', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->disabled(fn($record) => $record !== null), // Can't change facility after creation

                        Forms\Components\TextInput::make('public_id')
                            ->label('Booking ID')
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Select::make('status')
                            ->options([
                                'pending' => 'Pending Payment',
                                'confirmed' => 'Confirmed',
                                'cancelled' => 'Cancelled',
                                'completed' => 'Completed',
                                'payment_failed' => 'Payment Failed',
                                'expired' => 'Expired',
                            ])
                            ->required()
                            ->disabled(fn($record) => $record === null), // Only allow status change on existing records
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Guest Information')
                    ->schema([
                        Forms\Components\TextInput::make('guest_name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('guest_email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('guest_phone')
                            ->label('Phone')
                            ->tel()
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('guest_unit_number')
                            ->label('Unit Number')
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Booking Schedule')
                    ->schema([
                        Forms\Components\DateTimePicker::make('start_datetime')
                            ->label('Start Date & Time')
                            ->required()
                            ->seconds(false)
                            ->timezone(fn($record) => $record?->facility->site->timezone ?? 'UTC')
                            ->displayFormat('Y-m-d H:i')
                            ->native(false),

                        Forms\Components\DateTimePicker::make('end_datetime')
                            ->label('End Date & Time')
                            ->required()
                            ->seconds(false)
                            ->timezone(fn($record) => $record?->facility->site->timezone ?? 'UTC')
                            ->displayFormat('Y-m-d H:i')
                            ->native(false)
                            ->after('start_datetime'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Pricing')
                    ->schema([
                        Forms\Components\Select::make('pricing_type')
                            ->options([
                                'fixed' => 'Fixed Price',
                                'variable' => 'Variable (Hourly)',
                            ])
                            ->required()
                            ->disabled(),

                        Forms\Components\TextInput::make('total_amount')
                            ->label('Total Amount')
                            ->numeric()
                            ->prefix('$')
                            ->required()
                            ->disabled(),

                        Forms\Components\TextInput::make('deposit_amount')
                            ->label('Deposit Amount')
                            ->numeric()
                            ->prefix('$')
                            ->disabled(),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Additional Information')
                    ->schema([
                        Forms\Components\Textarea::make('extras_notes')
                            ->label('Extra Requests / Notes')
                            ->rows(3)
                            ->maxLength(1000),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                // For multi-day bookings, show only the first day (day_number = 1)
                // Single-day bookings have day_number = null, so they'll always show
                $query->where(function ($q) {
                    $q->whereNull('day_number')  // Single-day bookings
                        ->orWhere('day_number', 1);  // First day of multi-day bookings
                })
                    // Eager load relationships to avoid N+1 queries
                    ->with(['facility.site', 'groupBookings']);
            })
            ->columns([
                TextColumn::make('public_id')
                    ->label('ID')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('Booking ID copied')
                    ->weight('bold'),

                // Multi-Day Booking Indicator
                TextColumn::make('group_info')
                    ->label('Type')
                    ->state(function (Booking $record): ?string {
                        if (!$record->is_part_of_group) {
                            return 'Single Day';
                        }

                        // Use stored column instead of N+1 query
                        return "{$record->group_total_days}-Day Booking";
                    })
                    ->badge()
                    ->color(fn(Booking $record): string => $record->is_part_of_group ? 'info' : 'gray')
                    ->icon(fn(Booking $record): ?string => $record->is_part_of_group ? 'heroicon-o-calendar-days' : 'heroicon-o-calendar')
                    ->sortable(false)
                    ->toggleable(),

                TextColumn::make('facility.name')
                    ->label('Facility')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('facility.site.name')
                    ->label('Site')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('guest_display_name')
                    ->label('Resident')
                    ->searchable(['guest_name', 'guest_email'])
                    ->sortable(
                        query: fn(Builder $query, string $direction): Builder =>
                        $query->orderBy('guest_name', $direction)
                    ),

                TextColumn::make('guest_email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->copyable(),

                TextColumn::make('guest_phone')
                    ->label('Phone')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('start_datetime')
                    ->label('Reservation Date')
                    ->state(function (Booking $record): string {
                        $timezone = $record->facility->site->timezone ?? 'UTC';

                        if (!$record->is_part_of_group) {
                            // Single day - show date and time
                            return $record->start_datetime->timezone($timezone)->format('M d, Y H:i');
                        }

                        // Multi-day - use eager-loaded groupBookings relationship
                        $firstDay = $record->groupBookings->first();
                        $lastDay = $record->groupBookings->last();

                        return $firstDay->start_datetime->timezone($timezone)->format('M d') .
                            ' - ' .
                            $lastDay->start_datetime->timezone($timezone)->format('M d, Y');
                    })
                    ->sortable()
                    ->description(function (Booking $record): ?string {
                        if (!$record->is_part_of_group) {
                            return null;
                        }

                        $timezone = $record->facility->site->timezone ?? 'UTC';
                        return 'First day: ' . $record->start_datetime->timezone($timezone)->format('g:i A');
                    }),

                TextColumn::make('end_datetime')
                    ->label('End')
                    ->dateTime('M d, Y H:i')
                    ->sortable()
                    ->timezone(fn($record) => $record->facility->site->timezone ?? 'UTC')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'confirmed',
                        'danger' => ['cancelled', 'payment_failed'],
                        'info' => 'completed',
                        'gray' => 'expired',
                    ])
                    ->sortable(),

                TextColumn::make('refund_status')
                    ->label('Refund')
                    ->badge()
                    ->state(function (Booking $record): ?string {
                        // For multi-day bookings, check all days in the group
                        if ($record->is_part_of_group && $record->booking_group_id) {
                            $pendingCount = \App\Models\Booking::where('booking_group_id', $record->booking_group_id)
                                ->where('refund_status', Booking::REFUND_STATUS_PENDING)
                                ->count();

                            if ($pendingCount > 0) {
                                return "pending ({$pendingCount} days)";
                            }

                            $completedCount = \App\Models\Booking::where('booking_group_id', $record->booking_group_id)
                                ->whereIn('refund_status', [Booking::REFUND_STATUS_APPROVED, Booking::REFUND_STATUS_COMPLETED])
                                ->count();

                            if ($completedCount > 0) {
                                return "completed ({$completedCount} days)";
                            }

                            return null;
                        }

                        return $record->refund_status;
                    })
                    ->colors([
                        'warning' => fn($state) => $state && str_contains($state, 'pending'),
                        'success' => fn($state) => $state && (str_contains($state, 'approved') || str_contains($state, 'completed')),
                        'danger' => 'rejected',
                    ])
                    ->formatStateUsing(fn($state) => $state ? ucfirst($state) : '-')
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->sortable(),

                TextColumn::make('total_amount')
                    ->label('Amount')
                    ->state(function (Booking $record): float {
                        // For multi-day bookings, show the group total
                        if ($record->is_part_of_group && $record->group_total_amount) {
                            return (float) $record->group_total_amount;
                        }
                        return (float) $record->total_amount;
                    })
                    ->money('USD')
                    ->sortable()
                    ->description(function (Booking $record): ?string {
                        if (!$record->is_part_of_group) {
                            return null;
                        }

                        $totalDays = \App\Models\Booking::where('booking_group_id', $record->booking_group_id)->count();
                        return "Total for {$totalDays} days";
                    })
                    ->weight('bold'),

                TextColumn::make('deposit_amount')
                    ->label('Security Deposit')
                    ->money('USD')
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Booked On')
                    ->dateTime('M d, Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'confirmed' => 'Confirmed',
                        'cancelled' => 'Cancelled',
                        'completed' => 'Completed',
                        'payment_failed' => 'Payment Failed',
                        'expired' => 'Expired',
                    ])
                    ->multiple(),

                SelectFilter::make('facility_id')
                    ->relationship('facility', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Facility'),

                SelectFilter::make('site')
                    ->relationship('facility.site', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Site'),

                SelectFilter::make('is_part_of_group')
                    ->label('Booking Type')
                    ->options([
                        '1' => 'Multi-Day Bookings',
                        '0' => 'Single-Day Bookings',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if ($data['value'] === '1') {
                            return $query->where('is_part_of_group', true);
                        } elseif ($data['value'] === '0') {
                            return $query->where('is_part_of_group', false);
                        }
                        return $query;
                    }),

                SelectFilter::make('refund_status')
                    ->label('Refund Status')
                    ->options([
                        'pending' => '⏳ Pending Refunds',
                        'approved' => '✅ Approved',
                        'completed' => '✓ Completed',
                        'rejected' => '❌ Rejected',
                    ])
                    ->placeholder('All Refund States'),

                Tables\Filters\Filter::make('start_date')
                    ->form([
                        Forms\Components\DatePicker::make('start_from')
                            ->label('Start From'),
                        Forms\Components\DatePicker::make('start_until')
                            ->label('Start Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['start_from'],
                                fn(Builder $query, $date): Builder => $query->whereDate('start_datetime', '>=', $date),
                            )
                            ->when(
                                $data['start_until'],
                                fn(Builder $query, $date): Builder => $query->whereDate('start_datetime', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                // View Days action for multi-day bookings
                Tables\Actions\Action::make('view_days')
                    ->label('View Days')
                    ->icon('heroicon-o-calendar-days')
                    ->color('info')
                    ->visible(fn(Booking $record): bool => $record->is_part_of_group)
                    ->modalHeading(fn(Booking $record) => 'Multi-Day Booking Details')
                    ->modalContent(function (Booking $record) {
                        $allDays = \App\Models\Booking::where('booking_group_id', $record->booking_group_id)
                            ->orderBy('day_number')
                            ->get();

                        $timezone = $record->facility->site->timezone ?? 'UTC';

                        return view('filament.modals.multi-day-booking-details', [
                            'bookings' => $allDays,
                            'timezone' => $timezone,
                            'groupTotal' => $record->group_total_amount,
                        ]);
                    })
                    ->modalWidth('3xl')
                    ->modalCancelAction(false)
                    ->modalSubmitAction(false),

                Tables\Actions\Action::make('confirm')
                    ->label('Confirm')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn(Booking $record): bool => $record->status === 'pending')
                    ->action(function (Booking $record) {
                        try {
                            $record->confirm();
                            Notification::make()
                                ->title('Booking Confirmed')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Tables\Actions\Action::make('cancel')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Cancel Booking')
                    ->modalDescription('Are you sure you want to cancel this booking? This action cannot be undone.')
                    ->visible(fn(Booking $record): bool => in_array($record->status, ['pending', 'confirmed']))
                    ->action(function (Booking $record) {
                        try {
                            $record->cancel();
                            Notification::make()
                                ->title('Booking Cancelled')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Tables\Actions\Action::make('refund')
                    ->label(function (Booking $record) {
                        // Check group-level pending status
                        if ($record->is_part_of_group) {
                            $hasPending = \App\Models\Booking::where('booking_group_id', $record->booking_group_id)
                                ->where('refund_status', Booking::REFUND_STATUS_PENDING)
                                ->exists();
                            if ($hasPending)
                                return 'Approve Refund';
                        }
                        return $record->refund_status === Booking::REFUND_STATUS_PENDING ? 'Approve Refund' : 'Refund';
                    })
                    ->icon('heroicon-o-currency-dollar')
                    ->color(function (Booking $record) {
                        if ($record->is_part_of_group) {
                            $hasPending = \App\Models\Booking::where('booking_group_id', $record->booking_group_id)
                                ->where('refund_status', Booking::REFUND_STATUS_PENDING)
                                ->exists();
                            if ($hasPending)
                                return 'success';
                        }
                        return $record->refund_status === Booking::REFUND_STATUS_PENDING ? 'success' : 'warning';
                    })
                    ->modalHeading('Process Refund')
                    ->modalWidth('lg')
                    ->form(function (Booking $record): array {
                        // Check if this is a multi-day booking with pending refunds
                        $pendingBookings = collect();
                        $isGroupRefund = false;

                        if ($record->is_part_of_group && $record->booking_group_id) {
                            $pendingBookings = \App\Models\Booking::where('booking_group_id', $record->booking_group_id)
                                ->where('refund_status', Booking::REFUND_STATUS_PENDING)
                                ->orderBy('day_number')
                                ->get();
                            $isGroupRefund = $pendingBookings->count() > 0;
                        }

                        if ($isGroupRefund && $pendingBookings->count() > 0) {
                            // Multi-day refund with day selection
                            $timezone = $record->facility->site->timezone ?? 'UTC';
                            $options = [];
                            $defaultSelected = [];

                            foreach ($pendingBookings as $booking) {
                                $date = $booking->start_datetime->timezone($timezone)->format('M d, Y');
                                $time = $booking->start_datetime->timezone($timezone)->format('g:i A');
                                $options[$booking->id] = "Day {$booking->day_number}: {$date} at {$time} — \${$booking->refund_amount} ({$booking->public_id})";
                                $defaultSelected[] = $booking->id;
                            }

                            $totalPending = $pendingBookings->sum('refund_amount');

                            return [
                                Forms\Components\Placeholder::make('info')
                                    ->label('')
                                    ->content("Select which days to refund. Total pending: \${$totalPending}"),

                                Forms\Components\CheckboxList::make('selected_days')
                                    ->label('Days to Refund')
                                    ->options($options)
                                    ->default($defaultSelected)
                                    ->required()
                                    ->columns(1)
                                    ->bulkToggleable()
                                    ->live()
                                    ->afterStateUpdated(function ($state, Forms\Set $set) use ($pendingBookings) {
                                        // Recalculate total based on selection
                                        $total = $pendingBookings->whereIn('id', $state ?? [])->sum('refund_amount');
                                        $set('refund_amount', $total);
                                    }),

                                Forms\Components\TextInput::make('refund_amount')
                                    ->label('Total Refund Amount')
                                    ->numeric()
                                    ->prefix('$')
                                    ->required()
                                    ->default($totalPending)
                                    ->disabled()
                                    ->dehydrated(),
                            ];
                        } else {
                            // Single booking refund (or multi-day with no pending refund request)
                            // For multi-day bookings, use group_total_amount
                            $refundAmount = $record->total_amount;
                            if ($record->is_part_of_group && $record->group_total_amount) {
                                $refundAmount = $record->group_total_amount;
                            }

                            return [
                                Forms\Components\Placeholder::make('info')
                                    ->label('')
                                    ->content($record->refund_status === Booking::REFUND_STATUS_PENDING
                                        ? 'User has requested a refund for this cancelled booking.'
                                        : 'This will issue a refund through Stripe.'),

                                Forms\Components\TextInput::make('refund_amount')
                                    ->label('Refund Amount')
                                    ->numeric()
                                    ->prefix('$')
                                    ->required()
                                    ->default($record->refund_amount ?? $refundAmount)
                                    ->maxValue($refundAmount),
                            ];
                        }
                    })
                    ->visible(
                        fn(Booking $record): bool =>
                        $record->payment_intent_id !== null &&
                        Auth::user()->can('reservation.approve_refunds') &&
                        (
                            // Case 1: Confirmed booking (admin-initiated refund)
                            $record->status === Booking::STATUS_CONFIRMED ||
                                // Case 2: This booking has pending refund
                            ($record->status === Booking::STATUS_CANCELLED && $record->refund_status === Booking::REFUND_STATUS_PENDING) ||
                                // Case 3: Multi-day group has any pending refunds
                            ($record->is_part_of_group && \App\Models\Booking::where('booking_group_id', $record->booking_group_id)
                                ->where('refund_status', Booking::REFUND_STATUS_PENDING)
                                ->exists())
                        )
                    )
                    ->action(function (Booking $record, array $data) {
                        try {
                            $stripeService = app(StripeService::class);
                            $refundAmount = $data['refund_amount'];

                            // Check if this is a group refund with selected days
                            $selectedDays = $data['selected_days'] ?? null;
                            $bookingsToRefund = collect();

                            if ($selectedDays && is_array($selectedDays) && count($selectedDays) > 0) {
                                // Get all selected bookings
                                $bookingsToRefund = \App\Models\Booking::whereIn('id', $selectedDays)->get();
                            } else {
                                // Single booking refund
                                $bookingsToRefund = collect([$record]);
                            }

                            // Process refund via Stripe (single transaction for total amount)
                            $refundId = $stripeService->processRefund($record, $refundAmount);

                            // Update all refunded bookings
                            foreach ($bookingsToRefund as $booking) {
                                $booking->update([
                                    'refund_status' => Booking::REFUND_STATUS_COMPLETED,
                                    'refund_id' => $refundId,
                                ]);

                                // Cancel if not already cancelled
                                if ($booking->status !== Booking::STATUS_CANCELLED) {
                                    $booking->update(['status' => Booking::STATUS_CANCELLED]);
                                }
                            }

                            $daysCount = $bookingsToRefund->count();
                            $bookingIds = $bookingsToRefund->pluck('public_id')->join(', ');

                            Notification::make()
                                ->title('Refund Processed')
                                ->body("Refunded \${$refundAmount} for {$daysCount} booking(s)\nBookings: {$bookingIds}\nStripe Refund ID: {$refundId}")
                                ->success()
                                ->send();

                            \Log::info('Admin processed refund', [
                                'booking_ids' => $bookingsToRefund->pluck('id'),
                                'public_ids' => $bookingsToRefund->pluck('public_id'),
                                'refund_id' => $refundId,
                                'amount' => $refundAmount,
                                'admin' => Auth::user()->email,
                            ]);

                            // Send refund confirmation email to guest
                            try {
                                \Illuminate\Support\Facades\Mail::to($record->guest_email)
                                    ->queue(new \App\Mail\RefundApprovedMail(
                                        $record,
                                        $bookingsToRefund,
                                        $refundAmount,
                                        $refundId
                                    ));
                            } catch (\Exception $emailEx) {
                                \Log::warning('Failed to send refund email', [
                                    'booking_id' => $record->id,
                                    'error' => $emailEx->getMessage(),
                                ]);
                            }

                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Refund Failed')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();

                            \Log::error('Admin refund failed', [
                                'booking_id' => $record->id,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }),

                Tables\Actions\Action::make('reject_refund')
                    ->label('Reject Refund')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Refund Request')
                    ->modalDescription('Are you sure you want to reject this refund request? This cannot be undone.')
                    ->visible(
                        fn(Booking $record): bool =>
                        $record->status === Booking::STATUS_CANCELLED &&
                        $record->refund_status === Booking::REFUND_STATUS_PENDING &&
                        Auth::user()->can('reservation.approve_refunds')
                    )
                    ->action(function (Booking $record) {
                        $record->update(['refund_status' => Booking::REFUND_STATUS_REJECTED]);

                        Notification::make()
                            ->title('Refund Rejected')
                            ->body("Refund request for {$record->public_id} has been rejected.")
                            ->success()
                            ->send();

                        \Log::info('Admin rejected refund', [
                            'booking_id' => $record->id,
                            'admin' => Auth::user()->email,
                        ]);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn() => Auth::user()->can('reservation.modify_bookings')),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s'); // Auto-refresh every 30 seconds
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Booking Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('public_id')
                            ->label('Booking ID')
                            ->size(Infolists\Components\TextEntry\TextEntrySize::Large)
                            ->weight('bold')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->colors([
                                'warning' => 'pending',
                                'success' => 'confirmed',
                                'danger' => ['cancelled', 'payment_failed'],
                                'info' => 'completed',
                                'gray' => 'expired',
                            ]),

                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Created')
                            ->dateTime(),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make('Facility Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('facility.name')
                            ->label('Facility'),

                        Infolists\Components\TextEntry::make('facility.site.name')
                            ->label('Site'),

                        Infolists\Components\TextEntry::make('facility.facilityType.name')
                            ->label('Type'),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make('Guest Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('guest_name')
                            ->label('Name'),

                        Infolists\Components\TextEntry::make('guest_email')
                            ->label('Email')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('guest_phone')
                            ->label('Phone'),

                        Infolists\Components\TextEntry::make('guest_unit_number')
                            ->label('Unit Number')
                            ->placeholder('N/A'),
                    ])
                    ->columns(2),

                // Schedule section for single-day bookings
                Infolists\Components\Section::make('Schedule')
                    ->schema([
                        Infolists\Components\TextEntry::make('start_datetime')
                            ->label('Start')
                            ->dateTime('l, F j, Y - g:i A')
                            ->timezone(fn($record) => $record->facility->site->timezone ?? 'UTC'),

                        Infolists\Components\TextEntry::make('end_datetime')
                            ->label('End')
                            ->dateTime('l, F j, Y - g:i A')
                            ->timezone(fn($record) => $record->facility->site->timezone ?? 'UTC'),
                    ])
                    ->columns(2)
                    ->visible(fn(Booking $record): bool => !$record->is_part_of_group),

                // Multi-Day Schedule section for group bookings
                Infolists\Components\Section::make('Multi-Day Schedule')
                    ->description(
                        fn(Booking $record): string =>
                        "This is a multi-day booking. Total: \$" . number_format($record->group_total_amount ?? 0, 2)
                    )
                    ->schema([
                        Infolists\Components\ViewEntry::make('all_days')
                            ->view('filament.infolists.multi-day-schedule')
                            ->state(function (Booking $record): array {
                                if (!$record->is_part_of_group || !$record->booking_group_id) {
                                    return [];
                                }

                                $allDays = \App\Models\Booking::where('booking_group_id', $record->booking_group_id)
                                    ->orderBy('day_number')
                                    ->get();

                                return [
                                    'bookings' => $allDays,
                                    'timezone' => $record->facility->site->timezone ?? 'UTC',
                                    'groupTotal' => $record->group_total_amount,
                                ];
                            }),
                    ])
                    ->visible(fn(Booking $record): bool => $record->is_part_of_group),

                Infolists\Components\Section::make('Pricing Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('pricing_type')
                            ->label('Pricing Type')
                            ->formatStateUsing(fn(string $state): string => ucfirst($state)),

                        Infolists\Components\TextEntry::make('total_amount')
                            ->label(
                                fn(Booking $record): string =>
                                $record->is_part_of_group ? 'Day 1 Amount' : 'Total Amount'
                            )
                            ->money('USD')
                            ->size(Infolists\Components\TextEntry\TextEntrySize::Large)
                            ->weight('bold'),

                        Infolists\Components\TextEntry::make('group_total_amount')
                            ->label('Group Total')
                            ->money('USD')
                            ->size(Infolists\Components\TextEntry\TextEntrySize::Large)
                            ->weight('bold')
                            ->visible(fn(Booking $record): bool => $record->is_part_of_group && $record->group_total_amount > 0),

                        Infolists\Components\TextEntry::make('deposit_amount')
                            ->label('Deposit')
                            ->money('USD')
                            ->placeholder('No deposit'),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make('Payment Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('payment_intent_id')
                            ->label('Payment Intent ID')
                            ->placeholder('No payment yet')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('stripe_payment_status')
                            ->label('Payment Status')
                            ->placeholder('N/A'),
                    ])
                    ->columns(2)
                    ->visible(fn(Booking $record): bool => $record->payment_intent_id !== null),

                Infolists\Components\Section::make('Additional Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('extras_notes')
                            ->label('Extra Requests')
                            ->placeholder('No additional requests')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn(Booking $record): bool => !empty($record->extras_notes)),

                Infolists\Components\Section::make('Facility Photos')
                    ->icon('heroicon-o-camera')
                    ->description('Before & after photos uploaded by the resident')
                    ->schema([
                        Infolists\Components\ViewEntry::make('booking_photos')
                            ->view('filament.infolists.booking-photos'),
                    ])
                    ->collapsible()
                    ->collapsed(function (Booking $record): bool {
                        // For multi-day, check the day-1 anchor (consistent with the view)
                        $target = $record;
                        if ($record->is_part_of_group && $record->booking_group_id) {
                            $anchor = Booking::where('booking_group_id', $record->booking_group_id)
                                ->where('day_number', 1)->first();
                            if ($anchor) $target = $anchor;
                        }
                        return $target->getMedia('booking_photos_before')->isEmpty()
                            && $target->getMedia('booking_photos_after')->isEmpty();
                    }),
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
            'index' => Pages\ListBookings::route('/'),
            'view' => Pages\ViewBooking::route('/{record}'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('reservation.view_bookings');
    }

    public static function canViewAny(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('reservation.view_bookings');
    }

    public static function canCreate(): bool
    {
        // Bookings are created via kiosk, not admin panel
        return false;
    }

    public static function canEdit($record): bool
    {
        // Limited editing - only specific fields via form
        return Auth::check() && Auth::user()->can('reservation.modify_bookings');
    }

    public static function canDelete($record): bool
    {
        return Auth::check() && Auth::user()->can('reservation.modify_bookings');
    }
}
