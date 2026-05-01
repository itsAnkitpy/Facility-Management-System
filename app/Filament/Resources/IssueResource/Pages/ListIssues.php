<?php

namespace App\Filament\Resources\IssueResource\Pages;

use App\Filament\Resources\IssueResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Issue;

class ListIssues extends ListRecords
{
    protected static string $resource = IssueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Issues are created via Kiosk
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),

            'open' => Tab::make('Open')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', Issue::STATUS_OPEN))
                ->badge(Issue::where('status', Issue::STATUS_OPEN)->count())
                ->badgeColor('info'),

            'assigned' => Tab::make('Assigned')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', Issue::STATUS_ASSIGNED))
                ->badge(Issue::where('status', Issue::STATUS_ASSIGNED)->count())
                ->badgeColor('warning'),

            'escalated' => Tab::make('Escalated')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', Issue::STATUS_ESCALATED))
                ->badge(Issue::where('status', Issue::STATUS_ESCALATED)->count())
                ->badgeColor('danger'),

            'resolved' => Tab::make('Resolved')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', Issue::STATUS_RESOLVED)),
        ];
    }
}
