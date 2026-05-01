<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Registration extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes;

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

    protected $fillable = [
        'user_id',
        'public_id',
        'user_type',
        'registration_category',
        'name',
        'email',
        'phone',
        'unit_number',
        'has_insurance',
        'fob_number',
        'intercom_code',
        // Address fields (new residents)
        'street_number',
        'address',
        'city',
        'province',
        'country',
        'postal_code',
        // Move-in fields (new residents)
        'move_in_date',
        'parking_stalls',
        'license_plate',
        'access_items',
        // Status fields
        'status',
        'admin_remarks',
        'reviewed_by',
        'reviewed_at',
        'site_id',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'move_in_date' => 'date',
        'parking_stalls' => 'array',
        'access_items' => 'array',
        'has_insurance' => 'boolean',
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_REQUIRES_REUPLOAD = 'requires_reupload';

    // User type constants
    const TYPE_OWNER = 'owner';
    const TYPE_TENANT = 'tenant';

    // Registration category constants
    const CATEGORY_EXISTING = 'existing';  // Digital onboarding
    const CATEGORY_NEW = 'new';            // Move-in registration

    // Access item constants
    const ACCESS_INTERCOM = 'intercom';
    const ACCESS_FOB = 'fob';
    const ACCESS_MAILBOX = 'mailbox';
    const ACCESS_KEYS = 'keys';

    /**
     * Boot the model and add auto-generation of public_id.
     * Also syncs changes to linked User record.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($registration) {
            if (!$registration->public_id) {
                $registration->public_id = self::generatePublicId();
            }
        });

        // Phase 3: Sync changes to linked user
        static::updating(function ($registration) {
            if ($registration->user_id && $registration->isDirty(['name', 'email', 'phone'])) {
                $registration->user?->update([
                    'name' => $registration->name,
                    'email' => $registration->email,
                    'phone' => $registration->phone,
                ]);
            }
        });
    }

    /**
     * Generate unique public ID (REG-0001, REG-0002, etc.)
     * Uses transaction with lock to prevent duplicate IDs.
     */
    private static function generatePublicId(): string
    {
        return DB::transaction(function () {
            $lastRegistration = self::orderByDesc('id')->lockForUpdate()->first();

            if (!$lastRegistration || !$lastRegistration->public_id) {
                $number = 1;
            } else {
                preg_match('/REG-(\d+)/', $lastRegistration->public_id, $matches);
                $number = ((int) ($matches[1] ?? 0)) + 1;
            }

            return sprintf('REG-%04d', $number);
        });
    }

    /**
     * Register media collections for document uploads.
     * Each collection represents a document type that can be uploaded.
     */
    public function registerMediaCollections(): void
    {
        // Form K document
        $this->addMediaCollection('form_k')
            ->singleFile()
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);

        // Insurance certificate
        $this->addMediaCollection('insurance')
            ->singleFile()
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);

        // Strata form
        $this->addMediaCollection('strata_form')
            ->singleFile()
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);

        // Access item documents (for new residents)
        $this->addMediaCollection('access_intercom')
            ->singleFile()
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('access_fob')
            ->singleFile()
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('access_mailbox')
            ->singleFile()
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('access_keys')
            ->singleFile()
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
    }

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    /**
     * Get the user account linked to this registration.
     * Phase 3: Web App Pivot - dual-create pattern
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the site this registration belongs to.
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Get the admin who reviewed this registration.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // ==========================================
    // STATUS MANAGEMENT METHODS
    // ==========================================

    /**
     * Approve this registration.
     * Also activates the associated user account.
     */
    public function approve(User $admin): void
    {
        if ($this->status !== self::STATUS_PENDING && $this->status !== self::STATUS_REQUIRES_REUPLOAD) {
            throw new \Exception("Cannot approve registration in {$this->status} status");
        }

        $this->update([
            'status' => self::STATUS_APPROVED,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        // Phase 3: Sync user status - activate the user account
        if ($this->user) {
            $this->user->update(['status' => 'active']);
        }

        // Send approval email
        \Mail::to($this->email)->queue(new \App\Mail\RegistrationApprovedMail($this));
    }

    /**
     * Reject this registration with remarks.
     * Also marks the associated user account as rejected.
     */
    public function reject(User $admin, string $remarks): void
    {
        if ($this->status !== self::STATUS_PENDING && $this->status !== self::STATUS_REQUIRES_REUPLOAD) {
            throw new \Exception("Cannot reject registration in {$this->status} status");
        }

        $this->update([
            'status' => self::STATUS_REJECTED,
            'admin_remarks' => $remarks,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        // Phase 3: Sync user status - mark user as rejected
        if ($this->user) {
            $this->user->update(['status' => 'rejected']);
        }

        // Send rejection email with remarks
        \Mail::to($this->email)->queue(new \App\Mail\RegistrationRejectedMail($this));

        // Soft delete the registration record
        $this->delete();
    }

    /**
     * Request document re-upload for this registration.
     * Also marks the associated user account as requiring reupload.
     */
    public function requestReupload(User $admin, string $remarks): void
    {
        if ($this->status !== self::STATUS_PENDING) {
            throw new \Exception("Cannot request reupload for registration in {$this->status} status");
        }

        $this->update([
            'status' => self::STATUS_REQUIRES_REUPLOAD,
            'admin_remarks' => $remarks,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        // Phase 3: Sync user status - mark user as requiring reupload
        if ($this->user) {
            $this->user->update(['status' => 'requires_reupload']);
        }

        // Send re-upload request email with admin's instructions
        \Mail::to($this->email)->queue(new \App\Mail\RegistrationReuploadMail($this));
    }

    /**
     * Mark registration as pending again after re-upload.
     */
    public function markAsResubmitted(): void
    {
        if ($this->status !== self::STATUS_REQUIRES_REUPLOAD) {
            throw new \Exception("Can only resubmit registration that requires reupload");
        }

        $this->update([
            'status' => self::STATUS_PENDING,
            'admin_remarks' => null, // Clear old remarks
        ]);
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    /**
     * Check if registration can be edited.
     */
    public function canBeEdited(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_REQUIRES_REUPLOAD]);
    }

    /**
     * Check if registration is approved.
     */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Check if registration needs document re-upload.
     */
    public function needsReupload(): bool
    {
        return $this->status === self::STATUS_REQUIRES_REUPLOAD;
    }

    /**
     * Get user type display label.
     */
    public function getUserTypeLabelAttribute(): string
    {
        return match ($this->user_type) {
            self::TYPE_OWNER => 'Owner',
            self::TYPE_TENANT => 'Tenant',
            default => ucfirst($this->user_type),
        };
    }

    /**
     * Get status display label with badge color.
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_PENDING => ['label' => 'Pending', 'color' => 'warning'],
            self::STATUS_APPROVED => ['label' => 'Approved', 'color' => 'success'],
            self::STATUS_REJECTED => ['label' => 'Rejected', 'color' => 'danger'],
            self::STATUS_REQUIRES_REUPLOAD => ['label' => 'Needs Re-upload', 'color' => 'info'],
            default => ['label' => ucfirst($this->status), 'color' => 'gray'],
        };
    }

    /**
     * Check if a document has been uploaded for a collection.
     */
    public function hasDocument(string $collection): bool
    {
        return $this->getFirstMedia($collection) !== null;
    }

    /**
     * Get all uploaded document collections with their status.
     */
    public function getDocumentSummary(): array
    {
        $collections = ['form_k', 'insurance', 'strata_form'];
        $summary = [];

        foreach ($collections as $collection) {
            $media = $this->getFirstMedia($collection);
            $summary[$collection] = [
                'uploaded' => $media !== null,
                'name' => $media?->file_name,
                'url' => $media?->getUrl(),
            ];
        }

        return $summary;
    }

    /**
     * Check if this is a new resident (move-in) registration.
     */
    public function isNewResident(): bool
    {
        return $this->registration_category === self::CATEGORY_NEW;
    }

    /**
     * Check if this is an existing resident (onboarding) registration.
     */
    public function isExistingResident(): bool
    {
        return $this->registration_category === self::CATEGORY_EXISTING;
    }

    /**
     * Check if registration has a specific access item.
     */
    public function hasAccessItem(string $item): bool
    {
        return in_array($item, $this->access_items ?? []);
    }

    /**
     * Get registration category display label.
     */
    public function getCategoryLabelAttribute(): string
    {
        return match ($this->registration_category) {
            self::CATEGORY_EXISTING => 'Existing Resident',
            self::CATEGORY_NEW => 'New Resident',
            default => ucfirst($this->registration_category ?? 'existing'),
        };
    }

    /**
     * Get formatted address string.
     */
    public function getFullAddressAttribute(): ?string
    {
        if (!$this->isNewResident()) {
            return null;
        }

        $parts = array_filter([
            $this->street_number,
            $this->address,
            $this->unit_number ? "Unit {$this->unit_number}" : null,
        ]);

        $line1 = implode(' ', $parts);
        $line2 = implode(', ', array_filter([
            $this->city,
            $this->province,
            $this->postal_code,
        ]));

        return trim("{$line1}\n{$line2}\n{$this->country}");
    }
}

