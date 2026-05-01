<?php

namespace App\Filament\Resources\FacilityTypeResource\Pages;

use App\Filament\Resources\FacilityTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFacilityType extends EditRecord
{
    protected static string $resource = FacilityTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(fn () => $this->record->canBeDeleted())
                ->requiresConfirmation()
                ->modalHeading('Delete Facility Type')
                ->modalDescription(fn () => "Are you sure you want to delete '{$this->record->name}'? This action cannot be undone.")
                ->modalSubmitActionLabel('Delete')
                ->action(function () {
                    if (!$this->record->canBeDeleted()) {
                        \Filament\Notifications\Notification::make()
                            ->danger()
                            ->title('Cannot Delete Facility Type')
                            ->body($this->record->getDeletionRestrictionReason())
                            ->send();
                        return;
                    }
                    $name = $this->record->name;
                    $this->record->delete();
                    \Filament\Notifications\Notification::make()
                        ->success()
                        ->title('Facility Type Deleted')
                        ->body("'{$name}' has been deleted successfully.")
                        ->send();
                    return redirect($this->getResource()::getUrl('index'));
                }),
        ];
    }
}
