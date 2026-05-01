<?php

namespace App\Filament\Resources\IssueResource\Pages;

use App\Filament\Resources\IssueResource;
use App\Models\Issue;
use App\Models\User;
use App\Models\Vendor;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

class ViewIssue extends ViewRecord
{
    protected static string $resource = IssueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Assign to Caretaker
            Actions\Action::make('assign_caretaker')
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
                    fn(): bool =>
                    in_array($this->record->status, [Issue::STATUS_OPEN, Issue::STATUS_ESCALATED]) &&
                    Auth::user()->can('reporting.assign_vendors')
                )
                ->action(function (array $data) {
                    $caretaker = User::find($data['caretaker_id']);
                    $this->record->assignToCaretaker($caretaker);

                    Notification::make()
                        ->title('Issue Assigned')
                        ->body("Issue assigned to {$caretaker->name}")
                        ->success()
                        ->send();
                }),

            // Request Vendor Quotes
            Actions\Action::make('request_quotes')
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
                        ->maxItems(5),
                ])
                ->visible(
                    fn(): bool =>
                    in_array($this->record->status, [Issue::STATUS_OPEN, Issue::STATUS_ESCALATED]) &&
                    Auth::user()->can('reporting.assign_vendors')
                )
                ->action(function (array $data) {
                    $count = 0;
                    foreach ($data['vendor_ids'] as $vendorId) {
                        $quote = $this->record->quotes()->create([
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

            // Accept Quote (Admin selects vendor directly when council is responsible)
            Actions\Action::make('accept_quote')
                ->label('Accept Quote')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->form([
                    Forms\Components\Select::make('quote_id')
                        ->label('Select Quote')
                        ->options(
                            fn() => $this->record->quotes()
                                ->where('status', 'submitted')
                                ->with('vendor')
                                ->get()
                                ->mapWithKeys(fn($q) => [$q->id => "{$q->vendor->name} - \${$q->amount}"])
                        )
                        ->required()
                        ->helperText('Select a vendor quote to accept and assign the vendor to this issue'),
                ])
                ->visible(
                    fn(): bool =>
                    $this->record->quotes()->where('status', 'submitted')->count() > 0 &&
                    $this->record->quotes()->where('status', 'accepted')->count() === 0 &&
                    Auth::user()->can('reporting.assign_vendors')
                )
                ->action(function (array $data) {
                    $quote = $this->record->quotes()->find($data['quote_id']);

                    if ($quote) {
                        $quote->accept();
                        $this->record->assignToVendor($quote->vendor);

                        Notification::make()
                            ->title('Quote Accepted')
                            ->body("Vendor {$quote->vendor->name} has been assigned to this issue")
                            ->success()
                            ->send();
                    }
                }),

            // Share Quotes with User
            Actions\Action::make('share_quotes')
                ->label('Share Quotes')
                ->icon('heroicon-o-share')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Share Quotes with Reporter')
                ->modalDescription('This will send an email to the reporter with all submitted quotes for review.')
                ->visible(
                    fn(): bool =>
                    $this->record->quotes()->where('status', 'submitted')->count() > 0 &&
                    $this->record->quotes()->where('status', 'accepted')->count() === 0 &&
                    Auth::user()->can('reporting.assign_vendors')
                )
                ->action(function () {
                    // Generate user review token if not exists
                    if (!$this->record->user_review_token) {
                        $this->record->generateUserReviewToken();
                    }

                    // Send email to user
                    \Mail::to($this->record->email)->queue(new \App\Mail\ShareQuotesWithUserMail($this->record->fresh()));

                    Notification::make()
                        ->title('Quotes Shared')
                        ->body("Email sent to {$this->record->email} with quote details")
                        ->success()
                        ->send();
                }),

            // Mark Resolved
            Actions\Action::make('resolve')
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
                    fn(): bool =>
                    in_array($this->record->status, [Issue::STATUS_ASSIGNED, Issue::STATUS_IN_PROGRESS, Issue::STATUS_ESCALATED]) &&
                    Auth::user()->can('reporting.close_issues')
                )
                ->action(function (array $data) {
                    $this->record->markResolved(Auth::user(), $data['resolution_notes']);

                    Notification::make()
                        ->title('Issue Resolved')
                        ->body("Issue has been resolved")
                        ->success()
                        ->send();
                }),

            // Close Issue
            Actions\Action::make('close')
                ->label('Close')
                ->icon('heroicon-o-x-mark')
                ->color('gray')
                ->requiresConfirmation()
                ->visible(
                    fn(): bool =>
                    $this->record->status === Issue::STATUS_RESOLVED &&
                    Auth::user()->can('reporting.close_issues')
                )
                ->action(function () {
                    $this->record->close();

                    Notification::make()
                        ->title('Issue Closed')
                        ->success()
                        ->send();
                }),

            Actions\DeleteAction::make()
                ->visible(fn() => Auth::user()->can('reporting.close_issues')),
        ];
    }
}
