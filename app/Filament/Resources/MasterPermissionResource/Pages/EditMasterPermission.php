<?php

namespace App\Filament\Resources\MasterPermissionResource\Pages;

use App\Filament\Resources\MasterPermissionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMasterPermission extends EditRecord
{
    protected static string $resource = MasterPermissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
