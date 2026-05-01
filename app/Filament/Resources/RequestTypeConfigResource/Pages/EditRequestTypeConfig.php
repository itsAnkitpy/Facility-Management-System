<?php

namespace App\Filament\Resources\RequestTypeConfigResource\Pages;

use App\Filament\Resources\RequestTypeConfigResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRequestTypeConfig extends EditRecord
{
    protected static string $resource = RequestTypeConfigResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // P1-3: Config deletion removed to protect request history.
            // Use the is_enabled toggle to disable a config instead.
        ];
    }
}
