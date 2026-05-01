<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Resources\IssueResource\Pages;
use App\Models\Issue;
use App\Models\User;
use App\Models\Vendor;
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

class IssueResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = Issue::class;

    protected static ?string $recordTitleAttribute = 'public_id';
    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';
    protected static ?string $navigationGroup = 'Reporting';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        // Issues are created via Kiosk, this form is for viewing/minimal editing
        return $form
            ->schema([
                Forms\Components\Section::make('Issue Details')
                    ->schema([
                        Forms\Components\TextInput::make('public_id')
                            ->label('Request ID')
                            ->disabled(),

                        Forms\Components\Select::make('status')
                            ->options([
                                Issue::STATUS_OPEN => 'Open',
                                Issue::STATUS_ASSIGNED => 'Assigned',
                                Issue::STATUS_IN_PROGRESS => 'In Progress',
                                Issue::STATUS_ESCALATED => 'Escalated',
                                Issue::STATUS_RESOLVED => 'Resolved',
                                Issue::STATUS_CLOSED => 'Closed',
                            ])
                            ->disabled(),

                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->disabled(),
                    ])
                    ->columns(2),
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
                    ->weight('bold'),

                TextColumn::make('category.name')
                    ->label('Category')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->badge()
                    ->colors([
                        'info' => 'outside',
                        'warning' => 'inside',
                    ])
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'outside' => 'Outside',
                        'inside' => 'Inside',
                        default => ucfirst($state),
                    }),

                TextColumn::make('name')
                    ->label('Reporter')
                    ->searchable()
                    ->description(fn(Issue $record): string => $record->unit_number),

                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'info' => Issue::STATUS_OPEN,
                        'warning' => Issue::STATUS_ASSIGNED,
                        'primary' => Issue::STATUS_IN_PROGRESS,
                        'danger' => Issue::STATUS_ESCALATED,
                        'success' => Issue::STATUS_RESOLVED,
                        'gray' => Issue::STATUS_CLOSED,
                    ])
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        Issue::STATUS_OPEN => 'Open',
                        Issue::STATUS_ASSIGNED => 'Assigned',
                        Issue::STATUS_IN_PROGRESS => 'In Progress',
                        Issue::STATUS_ESCALATED => 'Escalated',
                        Issue::STATUS_RESOLVED => 'Resolved',
                        Issue::STATUS_CLOSED => 'Closed',
                        default => ucfirst($state),
                    })
                    ->sortable(),

                TextColumn::make('category.priority')
                    ->label('Priority')
                    ->badge()
                    ->colors([
                        'success' => 'low',
                        'warning' => 'medium',
                        'danger' => 'high',
                    ])
                    ->formatStateUsing(fn(?string $state): string => ucfirst($state ?? 'N/A')),

                TextColumn::make('sla_status')
                    ->label('SLA')
                    ->state(function (Issue $record): string {
                        $status = $record->sla_status;
                        return $status['label'];
                    })
                    ->badge()
                    ->color(fn(Issue $record): string => $record->sla_status['color']),

                TextColumn::make('assigned_to_name')
                    ->label('Assigned To')
                    ->placeholder('Unassigned')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Reported')
                    ->dateTime('M d, H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        Issue::STATUS_OPEN => 'Open',
                        Issue::STATUS_ASSIGNED => 'Assigned',
                        Issue::STATUS_IN_PROGRESS => 'In Progress',
                        Issue::STATUS_ESCALATED => 'Escalated',
                        Issue::STATUS_RESOLVED => 'Resolved',
                        Issue::STATUS_CLOSED => 'Closed',
                    ])
                    ->multiple(),

                SelectFilter::make('type')
                    ->options([
                        'outside' => 'Outside Unit',
                        'inside' => 'Inside Unit',
                    ]),

                SelectFilter::make('issue_category_id')
                    ->relationship('category', 'name')
                    ->label('Category')
                    ->searchable()
                    ->preload(),

                Tables\Filters\Filter::make('sla_breached')
                    ->label('SLA Breached')
                    ->query(fn(Builder $query): Builder => $query->where('sla_breached', true)),

                Tables\Filters\Filter::make('unassigned')
                    ->label('Unassigned')
                    ->query(fn(Builder $query): Builder => $query->whereNull('assigned_to_id')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                // Assign to Caretaker
                Tables\Actions\Action::make('assign_caretaker')
                    ->label('Assign Caretaker')
                    ->icon('heroicon-o-user')
                    ->color('info')
                    ->form([
                        Forms\Components\Select::make('caretaker_id')
                            ->label('Select Caretaker')
                            ->options(fn() => User::all()->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->visible(
                        fn(Issue $record): bool =>
                        in_array($record->status, [Issue::STATUS_OPEN, Issue::STATUS_ESCALATED]) &&
                        Auth::user()->can('reporting.assign_vendors')
                    )
                    ->action(function (Issue $record, array $data) {
                        $caretaker = User::find($data['caretaker_id']);
                        $record->assignToCaretaker($caretaker);

                        Notification::make()
                            ->title('Issue Assigned')
                            ->body("Issue {$record->public_id} assigned to {$caretaker->name}")
                            ->success()
                            ->send();
                    }),

                // Request Vendor Quotes
                Tables\Actions\Action::make('request_quotes')
                    ->label('Request Quotes')
                    ->icon('heroicon-o-currency-dollar')
                    ->color('warning')
                    ->form([
                        Forms\Components\Select::make('vendor_ids')
                            ->label('Select Vendors')
                            ->options(fn() => Vendor::active()->pluck('name', 'id'))
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->maxItems(5)
                            ->helperText('Select up to 5 vendors to request quotes'),
                    ])
                    ->visible(
                        fn(Issue $record): bool =>
                        in_array($record->status, [Issue::STATUS_OPEN, Issue::STATUS_ESCALATED]) &&
                        Auth::user()->can('reporting.assign_vendors')
                    )
                    ->action(function (Issue $record, array $data) {
                        $count = 0;
                        foreach ($data['vendor_ids'] as $vendorId) {
                            $quote = $record->quotes()->create([
                                'vendor_id' => $vendorId,
                            ]);

                            // Send email to vendor
                            $vendor = Vendor::find($vendorId);
                            if ($vendor && $vendor->email) {
                                \Mail::to($vendor->email)->queue(new \App\Mail\VendorQuoteRequestMail($quote));
                            }
                            $count++;
                        }

                        Notification::make()
                            ->title('Quote Requests Sent')
                            ->body("Sent quote requests to {$count} vendor(s)")
                            ->success()
                            ->send();
                    }),

                // Share Quotes with User
                Tables\Actions\Action::make('share_quotes')
                    ->label('Share Quotes')
                    ->icon('heroicon-o-share')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Share Quotes with Reporter')
                    ->modalDescription('This will send an email to the reporter with all submitted quotes for review.')
                    ->visible(
                        fn(Issue $record): bool =>
                        $record->quotes()->where('status', 'submitted')->count() > 0 &&
                        $record->quotes()->where('status', 'accepted')->count() === 0 &&
                        Auth::user()->can('reporting.assign_vendors')
                    )
                    ->action(function (Issue $record) {
                        // Generate user review token if not exists
                        if (!$record->user_review_token) {
                            $record->generateUserReviewToken();
                        }

                        // Send email to user
                        \Mail::to($record->email)->queue(new \App\Mail\ShareQuotesWithUserMail($record->fresh()));

                        Notification::make()
                            ->title('Quotes Shared')
                            ->body("Email sent to {$record->email} with quote details")
                            ->success()
                            ->send();
                    }),

                // Accept Quote (Admin selects vendor directly when council is responsible)
                Tables\Actions\Action::make('accept_quote')
                    ->label('Accept Quote')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->form([
                        Forms\Components\Select::make('quote_id')
                            ->label('Select Quote')
                            ->options(
                                fn(Issue $record) => $record->quotes()
                                    ->where('status', 'submitted')
                                    ->with('vendor')
                                    ->get()
                                    ->mapWithKeys(fn($q) => [$q->id => "{$q->vendor->name} - \${$q->amount}"])
                            )
                            ->required()
                            ->helperText('Select a vendor quote to accept'),
                    ])
                    ->visible(
                        fn(Issue $record): bool =>
                        $record->quotes()->where('status', 'submitted')->count() > 0 &&
                        $record->quotes()->where('status', 'accepted')->count() === 0 &&
                        Auth::user()->can('reporting.assign_vendors')
                    )
                    ->action(function (Issue $record, array $data) {
                        $quote = $record->quotes()->find($data['quote_id']);

                        if ($quote) {
                            $quote->accept();
                            $record->assignToVendor($quote->vendor);

                            Notification::make()
                                ->title('Quote Accepted')
                                ->body("Vendor {$quote->vendor->name} has been assigned")
                                ->success()
                                ->send();
                        }
                    }),

                // Mark Resolved
                Tables\Actions\Action::make('resolve')
                    ->label('Resolve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->form([
                        Forms\Components\Textarea::make('resolution_notes')
                            ->label('Resolution Notes')
                            ->placeholder('Describe how the issue was resolved...')
                            ->rows(3),
                    ])
                    ->visible(
                        fn(Issue $record): bool =>
                        in_array($record->status, [Issue::STATUS_ASSIGNED, Issue::STATUS_IN_PROGRESS, Issue::STATUS_ESCALATED]) &&
                        Auth::user()->can('reporting.close_issues')
                    )
                    ->action(function (Issue $record, array $data) {
                        $record->markResolved(Auth::user(), $data['resolution_notes']);

                        Notification::make()
                            ->title('Issue Resolved')
                            ->body("Issue {$record->public_id} has been resolved")
                            ->success()
                            ->send();
                    }),

                // Close Issue
                Tables\Actions\Action::make('close')
                    ->label('Close')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(
                        fn(Issue $record): bool =>
                        $record->status === Issue::STATUS_RESOLVED &&
                        Auth::user()->can('reporting.close_issues')
                    )
                    ->action(function (Issue $record) {
                        $record->close();

                        Notification::make()
                            ->title('Issue Closed')
                            ->body("Issue {$record->public_id} has been closed")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // Bulk close resolved issues
                    Tables\Actions\BulkAction::make('bulk_close')
                        ->label('Close Selected')
                        ->icon('heroicon-o-x-mark')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $count = 0;
                            foreach ($records as $record) {
                                if ($record->status === Issue::STATUS_RESOLVED) {
                                    $record->close();
                                    $count++;
                                }
                            }

                            Notification::make()
                                ->title('Issues Closed')
                                ->body("Closed {$count} issue(s)")
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Issue Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('public_id')
                            ->label('Request ID')
                            ->size(Infolists\Components\TextEntry\TextEntrySize::Large)
                            ->weight('bold')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('category.name')
                            ->label('Category'),

                        Infolists\Components\TextEntry::make('type')
                            ->badge()
                            ->colors([
                                'info' => 'outside',
                                'warning' => 'inside',
                            ])
                            ->formatStateUsing(fn(string $state): string => match ($state) {
                                'outside' => 'Outside Unit',
                                'inside' => 'Inside Unit',
                                default => ucfirst($state),
                            }),

                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->colors([
                                'info' => Issue::STATUS_OPEN,
                                'warning' => Issue::STATUS_ASSIGNED,
                                'primary' => Issue::STATUS_IN_PROGRESS,
                                'danger' => Issue::STATUS_ESCALATED,
                                'success' => Issue::STATUS_RESOLVED,
                                'gray' => Issue::STATUS_CLOSED,
                            ]),
                    ])
                    ->columns(4),

                Infolists\Components\Section::make('Description')
                    ->schema([
                        Infolists\Components\TextEntry::make('description')
                            ->hiddenLabel()
                            ->columnSpanFull(),
                    ]),

                Infolists\Components\Section::make('Reporter Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('name')
                            ->label('Name'),
                        Infolists\Components\TextEntry::make('email')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('phone'),
                        Infolists\Components\TextEntry::make('unit_number')
                            ->label('Unit'),
                    ])
                    ->columns(4),

                Infolists\Components\Section::make('SLA & Assignment')
                    ->schema([
                        Infolists\Components\TextEntry::make('category.priority')
                            ->label('Priority')
                            ->badge()
                            ->colors([
                                'success' => 'low',
                                'warning' => 'medium',
                                'danger' => 'high',
                            ]),

                        Infolists\Components\TextEntry::make('sla_due_at')
                            ->label('SLA Deadline')
                            ->dateTime(),

                        Infolists\Components\TextEntry::make('sla_status')
                            ->label('SLA Status')
                            ->state(fn(Issue $record): string => $record->sla_status['label'])
                            ->badge()
                            ->color(fn(Issue $record): string => $record->sla_status['color']),

                        Infolists\Components\TextEntry::make('assigned_to_name')
                            ->label('Assigned To')
                            ->placeholder('Unassigned'),
                    ])
                    ->columns(4),

                // Quotes section
                Infolists\Components\Section::make('Vendor Quotes')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('quotes')
                            ->schema([
                                Infolists\Components\TextEntry::make('vendor.name')
                                    ->label('Vendor'),
                                Infolists\Components\TextEntry::make('amount')
                                    ->money('usd')
                                    ->placeholder('Pending'),
                                Infolists\Components\TextEntry::make('status')
                                    ->badge()
                                    ->colors([
                                        'warning' => 'pending',
                                        'info' => 'submitted',
                                        'success' => 'accepted',
                                        'danger' => 'rejected',
                                    ]),
                                Infolists\Components\TextEntry::make('notes')
                                    ->placeholder('—'),
                            ])
                            ->columns(4),
                    ])
                    ->visible(fn(Issue $record): bool => $record->quotes()->count() > 0),

                // Resolution section
                Infolists\Components\Section::make('Resolution')
                    ->schema([
                        Infolists\Components\TextEntry::make('resolution_notes')
                            ->label('Notes')
                            ->placeholder('No resolution notes'),
                        Infolists\Components\TextEntry::make('resolvedByUser.name')
                            ->label('Resolved By'),
                        Infolists\Components\TextEntry::make('resolved_at')
                            ->label('Resolved At')
                            ->dateTime(),
                    ])
                    ->columns(3)
                    ->visible(fn(Issue $record): bool => $record->resolved_at !== null),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIssues::route('/'),
            'view' => Pages\ViewIssue::route('/{record}'),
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
        // Issues are created via Kiosk
        return false;
    }

    public static function canEdit($record): bool
    {
        // Use actions instead of edit
        return false;
    }

    public static function canDelete($record): bool
    {
        return Auth::check() && Auth::user()->can('reporting.close_issues');
    }

    public static function getNavigationBadge(): ?string
    {
        if (!self::isTenantContext()) {
            return null;
        }

        $count = Issue::where('status', Issue::STATUS_OPEN)->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
