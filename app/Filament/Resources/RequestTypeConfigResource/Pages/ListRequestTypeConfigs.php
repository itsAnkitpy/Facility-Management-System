<?php

namespace App\Filament\Resources\RequestTypeConfigResource\Pages;

use App\Filament\Resources\RequestTypeConfigResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRequestTypeConfigs extends ListRecords
{
    protected static string $resource = RequestTypeConfigResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
