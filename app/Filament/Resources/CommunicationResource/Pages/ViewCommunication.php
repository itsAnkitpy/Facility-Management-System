<?php

namespace App\Filament\Resources\CommunicationResource\Pages;

use App\Filament\Resources\CommunicationResource;
use App\Models\Communication;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\SpatieMediaLibraryImageEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewCommunication extends ViewRecord
{
    protected static string $resource = CommunicationResource::class;

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('Message Details')
                    ->schema([
                        TextEntry::make('subject')
                            ->label('Subject'),

                        TextEntry::make('category')
                            ->badge()
                            ->formatStateUsing(fn($state) => match ($state) {
                                'hazard' => '🚨 Hazard Alert',
                                'maintenance' => '🔧 Maintenance Notice',
                                'announcement' => '📢 Announcement',
                                default => ucfirst($state ?? 'Unknown'),
                            })
                            ->color(fn($state) => match ($state) {
                                'hazard' => 'danger',
                                'maintenance' => 'warning',
                                'announcement' => 'info',
                                default => 'gray',
                            }),

                        TextEntry::make('body')
                            ->label('Message Body')
                            ->markdown()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Delivery Information')
                    ->schema([
                        TextEntry::make('recipient_type')
                            ->label('Sent To')
                            ->formatStateUsing(
                                fn($state) =>
                                Communication::getRecipientTypeOptions()[$state] ?? ucfirst(str_replace('_', ' ', $state))
                            ),

                        TextEntry::make('recipient_count')
                            ->label('Total Recipients')
                            ->badge()
                            ->color('gray'),

                        TextEntry::make('sent_count')
                            ->label('Successfully Sent')
                            ->badge()
                            ->color('success'),

                        TextEntry::make('failed_count')
                            ->label('Failed')
                            ->badge()
                            ->color('danger'),

                        TextEntry::make('status')
                            ->badge()
                            ->color(fn($state) => match ($state) {
                                'draft' => 'gray',
                                'sending' => 'warning',
                                'sent' => 'success',
                                'failed' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn($state) => ucfirst($state)),

                        TextEntry::make('sender.name')
                            ->label('Sent By'),

                        TextEntry::make('sent_at')
                            ->label('Sent At')
                            ->dateTime('F j, Y \a\t g:i A'),
                    ])
                    ->columns(4),

                Section::make('Attachments')
                    ->schema([
                        TextEntry::make('attachments_count')
                            ->label('Files Attached')
                            ->getStateUsing(fn($record) => $record->getMedia('attachments')->count())
                            ->suffix(' file(s)'),
                    ])
                    ->visible(fn($record) => $record->getMedia('attachments')->count() > 0),
            ]);
    }
}
