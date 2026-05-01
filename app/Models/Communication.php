<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Communication extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'subject',
        'body',
        'category',
        'recipient_type',
        'recipient_count',
        'custom_recipients',
        'sent_by',
        'sent_at',
        'status',
        'sent_count',
        'failed_count',
    ];

    protected $casts = [
        'custom_recipients' => 'array',
        'sent_at' => 'datetime',
    ];

    // Categories
    const CATEGORY_HAZARD = 'hazard';
    const CATEGORY_MAINTENANCE = 'maintenance';
    const CATEGORY_ANNOUNCEMENT = 'announcement';

    // Recipient types
    const RECIPIENTS_ALL_RESIDENTS = 'all_residents';
    const RECIPIENTS_ALL_STAFF = 'all_staff';
    const RECIPIENTS_EVERYONE = 'everyone';
    const RECIPIENTS_CUSTOM = 'custom';

    // Status
    const STATUS_DRAFT = 'draft';
    const STATUS_SENDING = 'sending';
    const STATUS_SENT = 'sent';
    const STATUS_FAILED = 'failed';

    /**
     * Get the database connection for the model.
     * Use tenant connection when a tenant is current, otherwise use default.
     */
    public function getConnectionName(): ?string
    {
        if (app()->bound('currentTenant') && app('currentTenant')) {
            return 'tenant';
        }
        return parent::getConnectionName();
    }

    /**
     * Get the user who sent this communication.
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /**
     * Register media collections for attachments.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments')
            ->useDisk('public');
    }

    /**
     * Get all recipients based on recipient_type.
     * Returns array of ['email' => 'name'] pairs.
     */
    public function getRecipients(): array
    {
        $recipients = [];

        switch ($this->recipient_type) {
            case self::RECIPIENTS_ALL_RESIDENTS:
                $recipients = Registration::where('status', 'approved')
                    ->whereNotNull('email')
                    ->pluck('name', 'email')
                    ->toArray();
                break;

            case self::RECIPIENTS_ALL_STAFF:
                $recipients = User::whereNotNull('email')
                    ->whereNotNull('email_verified_at')
                    ->pluck('name', 'email')
                    ->toArray();
                break;

            case self::RECIPIENTS_EVERYONE:
                $residents = Registration::where('status', 'approved')
                    ->whereNotNull('email')
                    ->pluck('name', 'email')
                    ->toArray();
                $staff = User::whereNotNull('email')
                    ->whereNotNull('email_verified_at')
                    ->pluck('name', 'email')
                    ->toArray();
                $recipients = array_merge($residents, $staff);
                break;

            case self::RECIPIENTS_CUSTOM:
                $recipients = $this->custom_recipients ?? [];
                break;
        }

        return $recipients;
    }

    /**
     * Get category options for dropdown.
     */
    public static function getCategoryOptions(): array
    {
        return [
            self::CATEGORY_HAZARD => '🚨 Hazard Alert',
            self::CATEGORY_MAINTENANCE => '🔧 Maintenance Notice',
            self::CATEGORY_ANNOUNCEMENT => '📢 Announcement',
        ];
    }

    /**
     * Get recipient type options for dropdown.
     */
    public static function getRecipientTypeOptions(): array
    {
        return [
            self::RECIPIENTS_ALL_RESIDENTS => 'All Residents',
            self::RECIPIENTS_ALL_STAFF => 'All Staff',
            self::RECIPIENTS_EVERYONE => 'Everyone',
        ];
    }

    /**
     * Get status badge color for Filament.
     */
    public function getStatusColor(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'gray',
            self::STATUS_SENDING => 'warning',
            self::STATUS_SENT => 'success',
            self::STATUS_FAILED => 'danger',
            default => 'gray',
        };
    }

    /**
     * Get category badge color for Filament.
     */
    public function getCategoryColor(): string
    {
        return match ($this->category) {
            self::CATEGORY_HAZARD => 'danger',
            self::CATEGORY_MAINTENANCE => 'warning',
            self::CATEGORY_ANNOUNCEMENT => 'info',
            default => 'gray',
        };
    }
}
