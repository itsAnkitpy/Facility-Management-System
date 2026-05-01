<?php

namespace App\Filament\Resources\CommunicationResource\Pages;

use App\Filament\Resources\CommunicationResource;
use App\Jobs\SendMassCommunicationJob;
use App\Models\Communication;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateCommunication extends CreateRecord
{
    protected static string $resource = CommunicationResource::class;

    protected static ?string $title = 'Send Communication';

    /**
     * Mutate form data before creating the record.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['sent_by'] = Auth::id();
        $data['status'] = Communication::STATUS_SENDING;
        $data['sent_at'] = now();

        return $data;
    }

    /**
     * After creating the record, dispatch jobs to send emails.
     */
    protected function afterCreate(): void
    {
        $communication = $this->record;
        $recipients = $communication->getRecipients();

        // Update recipient count
        $communication->update(['recipient_count' => count($recipients)]);

        if (empty($recipients)) {
            $communication->update(['status' => Communication::STATUS_SENT]);

            Notification::make()
                ->title('No Recipients')
                ->body('There are no recipients matching your selection.')
                ->warning()
                ->send();
            return;
        }

        // Dispatch job for each recipient
        foreach ($recipients as $email => $name) {
            SendMassCommunicationJob::dispatch($communication, $email, $name ?: 'Resident');
        }

        // Mark as sent (actual send happens async via queue)
        $communication->update(['status' => Communication::STATUS_SENT]);

        Notification::make()
            ->title('Communication Queued')
            ->body("Sending to " . count($recipients) . " recipient(s). Emails are being processed in the background.")
            ->success()
            ->send();
    }

    /**
     * Redirect to the list page after creating.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
