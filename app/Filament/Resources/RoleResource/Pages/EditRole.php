<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * Strip virtual access_* fields before saving role to DB.
     * Only real columns (name, description, guard_name) are kept.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->permissionIds = RoleResource::resolvePermissionIds($data);

        return array_filter($data, fn($key) => !str_starts_with($key, 'access_'), ARRAY_FILTER_USE_KEY);
    }

    /**
     * After saving the role, sync the resolved permission IDs.
     */
    protected function afterSave(): void
    {
        $this->record->permissions()->sync($this->permissionIds);
    }

    /**
     * Temporary storage for permission IDs between mutate and afterSave.
     */
    private array $permissionIds = [];
}
