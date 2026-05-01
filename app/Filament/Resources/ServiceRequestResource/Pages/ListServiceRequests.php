<?php

namespace App\Filament\Resources\ServiceRequestResource\Pages;

use App\Filament\Resources\ServiceRequestResource;
use App\Models\ServiceRequest;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListServiceRequests extends ListRecords
{
    protected static string $resource = ServiceRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(ServiceRequest::count())
                ->badgeColor('gray'),

            'fob' => Tab::make('FOB / Key')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('type', ServiceRequest::TYPE_FOB))
                ->badge(ServiceRequest::where('type', ServiceRequest::TYPE_FOB)->count())
                ->badgeColor('primary'),

            'intercom' => Tab::make('Intercom')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('type', ServiceRequest::TYPE_INTERCOM))
                ->badge(ServiceRequest::where('type', ServiceRequest::TYPE_INTERCOM)->count())
                ->badgeColor('info'),

            'move_in' => Tab::make('Move-In/Out')
                ->modifyQueryUsing(fn(Builder $query) => $query->whereIn('type', [
                    ServiceRequest::TYPE_MOVE_IN,
                    ServiceRequest::TYPE_MOVE_OUT,
                ]))
                ->badge(ServiceRequest::whereIn('type', [
                    ServiceRequest::TYPE_MOVE_IN,
                    ServiceRequest::TYPE_MOVE_OUT,
                ])->count())
                ->badgeColor('warning'),
        ];
    }
}
