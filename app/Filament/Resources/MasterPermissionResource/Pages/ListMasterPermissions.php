<?php

namespace App\Filament\Resources\MasterPermissionResource\Pages;

use App\Filament\Resources\MasterPermissionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMasterPermissions extends ListRecords
{
    protected static string $resource = MasterPermissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
