<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\DetectsTenantContext;
use App\Filament\Resources\CommunicationResource\Pages;
use App\Models\Communication;
use App\Models\Registration;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class CommunicationResource extends Resource
{
    use DetectsTenantContext;

    protected static ?string $model = Communication::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationLabel = 'Mass Communication';
    protected static ?string $navigationGroup = 'Communication';
    protected static ?int $navigationSort = 1;
    protected static ?string $modelLabel = 'Communication';
    protected static ?string $pluralModelLabel = 'Communications';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Message')
                    ->schema([
                        Forms\Components\Select::make('category')
                            ->label('Category')
                            ->options(Communication::getCategoryOptions())
                            ->required()
                            ->native(false),

                        Forms\Components\TextInput::make('subject')
                            ->label('Subject')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('body')
                            ->label('Message Body')
                            ->required()
                            ->rows(10)
                            ->helperText('Plain text message. Line breaks will be preserved.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Recipients')
                    ->schema([
                        Forms\Components\Select::make('recipient_type')
                            ->label('Send To')
                            ->options(Communication::getRecipientTypeOptions())
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText(function ($state) {
                                if (!$state) {
                                    return 'Select recipient type to see count';
                                }

                                $count = self::getRecipientCount($state);
                                return "Will send to approximately {$count} recipient(s)";
                            }),
                    ]),

                Forms\Components\Section::make('Attachments')
                    ->schema([
                        Forms\Components\SpatieMediaLibraryFileUpload::make('attachments')
                            ->collection('attachments')
                            ->multiple()
                            ->maxFiles(5)
                            ->maxSize(10240) // 10MB
                            ->acceptedFileTypes(['image/*', 'application/pdf', '.doc', '.docx'])
                            ->helperText('Max 5 files, 10MB each. Images, PDF, Word docs.')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('subject')
                    ->searchable()
                    ->limit(40)
                    ->sortable(),

                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn($state) => match ($state) {
                        'hazard' => '🚨 Hazard',
                        'maintenance' => '🔧 Maintenance',
                        'announcement' => '📢 Announcement',
                        default => ucfirst($state ?? 'Unknown'),
                    })
                    ->color(fn($state) => match ($state) {
                        'hazard' => 'danger',
                        'maintenance' => 'warning',
                        'announcement' => 'info',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('recipient_type')
                    ->label('Sent To')
                    ->formatStateUsing(
                        fn($state) =>
                        Communication::getRecipientTypeOptions()[$state] ?? ucfirst(str_replace('_', ' ', $state))
                    ),

                Tables\Columns\TextColumn::make('recipient_count')
                    ->label('Recipients')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('sent_count')
                    ->label('Sent')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('failed_count')
                    ->label('Failed')
                    ->badge()
                    ->color('danger')
                    ->visible(fn($record) => $record?->failed_count > 0),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'draft' => 'gray',
                        'sending' => 'warning',
                        'sent' => 'success',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn($state) => ucfirst($state)),

                Tables\Columns\TextColumn::make('sender.name')
                    ->label('Sent By')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('sent_at')
                    ->label('Sent At')
                    ->dateTime('M d, Y H:i')
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options(Communication::getCategoryOptions()),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'sending' => 'Sending',
                        'sent' => 'Sent',
                        'failed' => 'Failed',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                // No bulk actions for now
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCommunications::route('/'),
            'create' => Pages\CreateCommunication::route('/create'),
            'view' => Pages\ViewCommunication::route('/{record}'),
        ];
    }

    /**
     * Get recipient count for preview.
     */
    public static function getRecipientCount(string $type): int
    {
        return match ($type) {
            'all_residents' => Registration::where('status', 'approved')
                ->whereNotNull('email')->count(),
            'all_staff' => User::whereNotNull('email')
                ->whereNotNull('email_verified_at')->count(),
            'everyone' => Registration::where('status', 'approved')
                ->whereNotNull('email')->count() +
            User::whereNotNull('email')
                ->whereNotNull('email_verified_at')->count(),
            default => 0,
        };
    }

    // Navigation & Authorization

    public static function shouldRegisterNavigation(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('communication.send_communications');
    }

    public static function canViewAny(): bool
    {
        return self::isTenantContext()
            && Auth::check()
            && Auth::user()->can('communication.view_communications');
    }

    public static function canCreate(): bool
    {
        return Auth::check() && Auth::user()->can('communication.send_communications');
    }

    public static function canView($record): bool
    {
        return Auth::check() && Auth::user()->can('communication.view_communications');
    }
}
