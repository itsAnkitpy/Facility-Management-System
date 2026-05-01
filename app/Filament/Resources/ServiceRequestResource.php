<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Resources\ServiceRequestResource\Pages;
use App\Models\ServiceRequest;
use App\Services\StripeService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ServiceRequestResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = ServiceRequest::class;

    protected static ?string $recordTitleAttribute = 'public_id';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationGroup = 'Modules';
    protected static ?string $navigationParentItem = 'Requests';
    protected static ?string $navigationLabel = 'All Requests';

    protected static ?string $pluralModelLabel = 'All Requests';
    // protected static ?string $modelLabel = 'All Requests';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        // Admin doesn't create service requests — residents do.
        // This form is used only for the "view" infolist fallback.
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->with(['user', 'site', 'config']);
            })
            ->columns([
                TextColumn::make('public_id')
                    ->label('ID')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('Request ID copied')
                    ->weight('bold'),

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

                TextColumn::make('user.name')
                    ->label('Resident')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('resident_info')
                    ->label('Unit / Contact')
                    ->state(function (ServiceRequest $record): string {
                        $profile = $record->details['submitted_profile'] ?? [];
                        $unit = $profile['unit_number'] ?? '—';
                        $phone = $profile['phone'] ?? '';
                        return "Unit {$unit}" . ($phone ? " · {$phone}" : '');
                    })
                    ->toggleable(),

                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => ServiceRequest::STATUS_PENDING,
                        'success' => ServiceRequest::STATUS_APPROVED,
                        'danger' => ServiceRequest::STATUS_REJECTED,
                    ])
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),

                TextColumn::make('reviewed_at')
                    ->label('Reviewed')
                    ->dateTime('M d, Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        ServiceRequest::TYPE_FOB => 'FOB / Key',
                        ServiceRequest::TYPE_INTERCOM => 'Intercom',
                        ServiceRequest::TYPE_MOVE_IN => 'Move-In',
                        ServiceRequest::TYPE_MOVE_OUT => 'Move-Out',
                    ])
                    ->multiple()
                    ->label('Request Type'),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        ServiceRequest::STATUS_PENDING => 'Pending',
                        ServiceRequest::STATUS_APPROVED => 'Approved',
                        ServiceRequest::STATUS_REJECTED => 'Rejected',
                    ])
                    ->multiple(),

                Tables\Filters\SelectFilter::make('payment_status')
                    ->options([
                        ServiceRequest::PAYMENT_PENDING => 'Pending',
                        ServiceRequest::PAYMENT_PAID => 'Paid',
                        ServiceRequest::PAYMENT_REFUNDED => 'Refunded',
                    ]),

                Tables\Filters\SelectFilter::make('site_id')
                    ->relationship('site', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Site'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                // APPROVE action
                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Request')
                    ->modalDescription(function (ServiceRequest $record): string {
                        $profile = $record->details['submitted_profile'] ?? [];
                        $name = $profile['name'] ?? 'Resident';
                        $unit = $profile['unit_number'] ?? '—';
                        return "Approve {$record->type_label} request from {$name} (Unit {$unit})?";
                    })
                    ->visible(fn(ServiceRequest $record): bool =>
                        $record->status === ServiceRequest::STATUS_PENDING &&
                        ($record->payment_status === null || $record->payment_status === ServiceRequest::PAYMENT_PAID)
                    )
                    ->action(function (ServiceRequest $record) {
                        try {
                            $record->approve(Auth::user());

                            Notification::make()
                                ->title('Request Approved')
                                ->body("Request {$record->public_id} has been approved.")
                                ->success()
                                ->send();

                            \Log::info('Admin approved service request', [
                                'service_request_id' => $record->id,
                                'public_id' => $record->public_id,
                                'admin' => Auth::user()->email,
                            ]);
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                // REJECT action (with remarks + auto-refund)
                Tables\Actions\Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->modalHeading('Reject Request')
                    ->modalDescription(function (ServiceRequest $record): string {
                        $willRefund = $record->isPaid();
                        $msg = "This will reject the request.";
                        if ($willRefund) {
                            $msg .= " A full refund of \${$record->payment_amount} will be issued via Stripe.";
                        }
                        return $msg;
                    })
                    ->form([
                        Forms\Components\Textarea::make('admin_remarks')
                            ->label('Reason for Rejection')
                            ->required()
                            ->rows(3)
                            ->maxLength(500)
                            ->placeholder('Explain why this request is being rejected...'),
                    ])
                    ->visible(fn(ServiceRequest $record): bool =>
                        $record->status === ServiceRequest::STATUS_PENDING
                    )
                    ->action(function (ServiceRequest $record, array $data) {
                        try {
                            // Process refund if paid
                            if ($record->isPaid()) {
                                $stripeService = app(StripeService::class);
                                $refundId = $stripeService->processServiceRequestRefund($record);

                                \Log::info('Admin rejected + refunded service request', [
                                    'service_request_id' => $record->id,
                                    'refund_id' => $refundId,
                                    'amount' => $record->payment_amount,
                                ]);
                            }

                            $record->reject(Auth::user(), $data['admin_remarks']);

                            Notification::make()
                                ->title('Request Rejected')
                                ->body(
                                    "Request {$record->public_id} has been rejected." .
                                    ($record->payment_status === ServiceRequest::PAYMENT_REFUNDED
                                        ? " Refund of \${$record->payment_amount} issued."
                                        : '')
                                )
                                ->success()
                                ->send();

                            \Log::info('Admin rejected service request', [
                                'service_request_id' => $record->id,
                                'public_id' => $record->public_id,
                                'admin' => Auth::user()->email,
                                'remarks' => $data['admin_remarks'],
                            ]);
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();

                            \Log::error('Admin reject failed', [
                                'service_request_id' => $record->id,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }),
            ])
            ->bulkActions([])
            ->defaultSort('created_at', 'desc')
            ->poll('30s');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Request Overview')
                    ->schema([
                        Infolists\Components\TextEntry::make('public_id')
                            ->label('Request ID')
                            ->size(Infolists\Components\TextEntry\TextEntrySize::Large)
                            ->weight('bold')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('type')
                            ->badge()
                            ->formatStateUsing(fn($state) => match ($state) {
                                ServiceRequest::TYPE_FOB => 'FOB / Key',
                                ServiceRequest::TYPE_INTERCOM => 'Intercom',
                                ServiceRequest::TYPE_MOVE_IN => 'Move-In',
                                ServiceRequest::TYPE_MOVE_OUT => 'Move-Out',
                                default => ucfirst($state),
                            }),

                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->colors([
                                'warning' => ServiceRequest::STATUS_PENDING,
                                'success' => ServiceRequest::STATUS_APPROVED,
                                'danger' => ServiceRequest::STATUS_REJECTED,
                            ]),

                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Submitted')
                            ->dateTime(),
                    ])
                    ->columns(4),

                Infolists\Components\Section::make('Resident Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('submitted_name')
                            ->label('Name')
                            ->state(fn(ServiceRequest $r) => $r->details['submitted_profile']['name'] ?? '—'),

                        Infolists\Components\TextEntry::make('submitted_email')
                            ->label('Email')
                            ->state(fn(ServiceRequest $r) => $r->details['submitted_profile']['email'] ?? '—')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('submitted_phone')
                            ->label('Phone')
                            ->state(fn(ServiceRequest $r) => $r->details['submitted_profile']['phone'] ?? '—'),

                        Infolists\Components\TextEntry::make('submitted_unit')
                            ->label('Unit Number')
                            ->state(fn(ServiceRequest $r) => $r->details['submitted_profile']['unit_number'] ?? '—'),
                    ])
                    ->columns(2),

                Infolists\Components\Section::make('Request Details')
                    ->schema([
                        Infolists\Components\ViewEntry::make('items_detail')
                            ->view('filament.infolists.service-request-items')
                            ->state(fn(ServiceRequest $r) => $r->details ?? []),
                    ]),

                Infolists\Components\Section::make('Payment')
                    ->schema([
                        Infolists\Components\TextEntry::make('payment_amount')
                            ->label('Amount')
                            ->money('USD')
                            ->placeholder('No payment'),

                        Infolists\Components\TextEntry::make('payment_status')
                            ->label('Status')
                            ->badge()
                            ->colors([
                                'warning' => ServiceRequest::PAYMENT_PENDING,
                                'success' => ServiceRequest::PAYMENT_PAID,
                                'info' => ServiceRequest::PAYMENT_REFUNDED,
                            ]),

                        Infolists\Components\TextEntry::make('stripe_session_id')
                            ->label('Stripe Session')
                            ->placeholder('—')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('stripe_payment_intent_id')
                            ->label('Payment Intent')
                            ->placeholder('—')
                            ->copyable(),
                    ])
                    ->columns(2)
                    ->visible(fn(ServiceRequest $r) => $r->payment_amount !== null),

                Infolists\Components\Section::make('Admin Review')
                    ->schema([
                        Infolists\Components\TextEntry::make('reviewer.name')
                            ->label('Reviewed By')
                            ->placeholder('Not reviewed yet'),

                        Infolists\Components\TextEntry::make('reviewed_at')
                            ->label('Reviewed At')
                            ->dateTime()
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('admin_remarks')
                            ->label('Remarks')
                            ->placeholder('No remarks')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->visible(fn(ServiceRequest $r) => $r->reviewed_at !== null),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServiceRequests::route('/'),
            'view' => Pages\ViewServiceRequest::route('/{record}'),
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
        return false; // Residents create via dashboard, not admin panel
    }

    public static function canEdit($record): bool
    {
        return false; // Admin uses actions, not edit form
    }

    public static function canDelete($record): bool
    {
        return Auth::check();
    }
}
