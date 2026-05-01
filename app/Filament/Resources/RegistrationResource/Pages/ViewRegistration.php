<?php

namespace App\Filament\Resources\RegistrationResource\Pages;

use App\Filament\Resources\RegistrationResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

class ViewRegistration extends ViewRecord
{
    protected static string $resource = RegistrationResource::class;

    protected function getHeaderActions(): array
    {
        $actions = [];

        // Approve action (if pending or requires_reupload)
        if (
            in_array($this->record->status, ['pending', 'requires_reupload'])
            && Auth::user()->can('registration.approve_registrations')
        ) {
            $actions[] = Actions\Action::make('approve')
                ->label('Approve')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->approve(Auth::user());
                    $this->refreshFormData(['status', 'reviewed_by', 'reviewed_at']);

                    \Filament\Notifications\Notification::make()
                        ->title('Registration Approved')
                        ->success()
                        ->send();
                });
        }

        // Reject action (if pending or requires_reupload)
        if (
            in_array($this->record->status, ['pending', 'requires_reupload'])
            && Auth::user()->can('registration.approve_registrations')
        ) {
            $actions[] = Actions\Action::make('reject')
                ->label('Reject')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->form([
                    \Filament\Forms\Components\Textarea::make('remarks')
                        ->label('Rejection Reason')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data) {
                    $this->record->reject(Auth::user(), $data['remarks']);
                    $this->refreshFormData(['status', 'admin_remarks', 'reviewed_by', 'reviewed_at']);

                    \Filament\Notifications\Notification::make()
                        ->title('Registration Rejected')
                        ->success()
                        ->send();
                });
        }

        // Request Re-upload action (if pending)
        if (
            $this->record->status === 'pending'
            && Auth::user()->can('registration.request_reupload')
        ) {
            $actions[] = Actions\Action::make('request_reupload')
                ->label('Request Re-upload')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->form([
                    \Filament\Forms\Components\Textarea::make('remarks')
                        ->label('Instructions for Re-upload')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data) {
                    $this->record->requestReupload(Auth::user(), $data['remarks']);
                    $this->refreshFormData(['status', 'admin_remarks', 'reviewed_by', 'reviewed_at']);

                    \Filament\Notifications\Notification::make()
                        ->title('Re-upload Requested')
                        ->success()
                        ->send();
                });
        }

        return $actions;
    }
}
