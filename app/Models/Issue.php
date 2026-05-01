<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Issue extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    /**
     * Get the database connection for the model.
     */
    public function getConnectionName(): ?string
    {
        if (app()->bound('currentTenant') && app('currentTenant')) {
            return 'tenant';
        }
        return parent::getConnectionName();
    }

    protected $fillable = [
        'public_id',
        'name',
        'email',
        'phone',
        'unit_number',
        'issue_category_id',
        'type',
        'description',
        'occurred_at',
        'status',
        'assigned_to_type',
        'assigned_to_id',
        'assigned_at',
        'responsibility',
        'sla_due_at',
        'sla_breached',
        'escalated_at',
        'resolution_notes',
        'resolved_at',
        'resolved_by',
        'site_id',
        'user_id',
        'user_review_token',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'assigned_at' => 'datetime',
        'sla_due_at' => 'datetime',
        'sla_breached' => 'boolean',
        'escalated_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    // Status constants
    const STATUS_OPEN = 'open';
    const STATUS_ASSIGNED = 'assigned';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_ESCALATED = 'escalated';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_CLOSED = 'closed';

    // Type constants
    const TYPE_OUTSIDE = 'outside';
    const TYPE_INSIDE = 'inside';

    // Responsibility constants
    const RESPONSIBILITY_USER = 'user';
    const RESPONSIBILITY_COUNCIL = 'council';

    // ==========================================
    // BOOT: Auto-generate public_id
    // ==========================================

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($issue) {
            if (!$issue->public_id) {
                $issue->public_id = self::generatePublicId();
            }

            // Set SLA deadline based on category
            if ($issue->issue_category_id && !$issue->sla_due_at) {
                $category = IssueCategory::find($issue->issue_category_id);
                if ($category) {
                    $issue->sla_due_at = $category->getSlaDeadline();
                }
            }

            \Log::info('Issue creating', ['public_id' => $issue->public_id]);
        });

        static::created(function ($issue) {
            // Send confirmation email to reporter
            try {
                \Mail::to($issue->email)->queue(new \App\Mail\IssueSubmittedMail($issue));
                \Log::info('Issue submitted email sent', ['issue_id' => $issue->public_id]);
            } catch (\Exception $e) {
                \Log::error('Failed to send issue submitted email', [
                    'issue_id' => $issue->public_id,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    /**
     * Generate unique public ID (REQ-0001, REQ-0002, etc.)
     */
    private static function generatePublicId(): string
    {
        return DB::transaction(function () {
            $lastIssue = self::orderByDesc('id')->lockForUpdate()->first();

            if (!$lastIssue || !$lastIssue->public_id) {
                $number = 1;
            } else {
                preg_match('/REQ-(\d+)/', $lastIssue->public_id, $matches);
                $number = ((int) ($matches[1] ?? 0)) + 1;
            }

            return sprintf('REQ-%04d', $number);
        });
    }

    // ==========================================
    // MEDIA COLLECTIONS
    // ==========================================

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments')
            ->acceptsMimeTypes([
                'image/jpeg',
                'image/png',
                'image/webp',
                'video/mp4',
                'video/quicktime',
                'application/pdf'
            ]);
    }

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function category(): BelongsTo
    {
        return $this->belongsTo(IssueCategory::class, 'issue_category_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Get the user who reported this issue (nullable for kiosk/guest issues).
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resolvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(VendorQuote::class);
    }

    /**
     * Get the assigned caretaker (if assigned_to_type = caretaker).
     */
    public function assignedCaretaker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    /**
     * Get the assigned vendor (if assigned_to_type = vendor).
     */
    public function assignedVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'assigned_to_id');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    /**
     * Scope issues to those owned by a specific user.
     *
     * Used in dashboard context to enforce ownership on list/detail/escalate.
     * Kiosk context passes null (no scoping — guest/device flow).
     *
     * During transition: includes legacy fallback for issues where user_id
     * is null but email matches. Remove fallback after backfill + validation.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param User|null $user  Pass Auth::user() in dashboard context, null in kiosk
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOwnedByUser($query, ?User $user)
    {
        if (!$user) {
            return $query; // Kiosk context — no ownership scoping
        }

        return $query->where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
              // Legacy fallback: issues created before user_id was persisted.
              // TODO: Remove after backfill command is run and validated.
              ->orWhere(function ($q2) use ($user) {
                  $q2->whereNull('user_id')
                     ->whereRaw('LOWER(email) = ?', [strtolower($user->email)]);
              });
        });
    }

    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    public function scopeUnresolved($query)
    {
        return $query->whereNotIn('status', [self::STATUS_RESOLVED, self::STATUS_CLOSED]);
    }

    public function scopeSlaBreach($query)
    {
        return $query->where('sla_breached', true);
    }

    public function scopePendingSlaBreach($query)
    {
        return $query->unresolved()
            ->where('sla_breached', false)
            ->where('sla_due_at', '<', now());
    }

    // ==========================================
    // STATUS MANAGEMENT
    // ==========================================

    /**
     * Assign issue to a caretaker.
     */
    public function assignToCaretaker(User $caretaker): void
    {
        $this->update([
            'assigned_to_type' => 'caretaker',
            'assigned_to_id' => $caretaker->id,
            'assigned_at' => now(),
            'status' => self::STATUS_ASSIGNED,
        ]);

        \Log::info('Issue assigned to caretaker', [
            'issue_id' => $this->public_id,
            'caretaker_id' => $caretaker->id,
        ]);
    }

    /**
     * Assign issue to a vendor.
     */
    public function assignToVendor(Vendor $vendor): void
    {
        $this->update([
            'assigned_to_type' => 'vendor',
            'assigned_to_id' => $vendor->id,
            'assigned_at' => now(),
            'status' => self::STATUS_ASSIGNED,
        ]);

        \Log::info('Issue assigned to vendor', [
            'issue_id' => $this->public_id,
            'vendor_id' => $vendor->id,
        ]);
    }

    /**
     * Escalate the issue (after SLA breach).
     */
    public function escalate(): void
    {
        $this->update([
            'status' => self::STATUS_ESCALATED,
            'escalated_at' => now(),
        ]);

        \Log::info('Issue escalated', ['issue_id' => $this->public_id]);
    }

    /**
     * Mark issue as resolved.
     */
    public function markResolved(User $resolvedBy, ?string $notes = null): void
    {
        $this->update([
            'status' => self::STATUS_RESOLVED,
            'resolved_at' => now(),
            'resolved_by' => $resolvedBy->id,
            'resolution_notes' => $notes,
        ]);

        // Send resolution email to reporter
        try {
            \Mail::to($this->email)->queue(new \App\Mail\IssueResolvedMail($this->fresh()));
            \Log::info('Issue resolved email sent', ['issue_id' => $this->public_id]);
        } catch (\Exception $e) {
            \Log::error('Failed to send issue resolved email', [
                'issue_id' => $this->public_id,
                'error' => $e->getMessage(),
            ]);
        }

        \Log::info('Issue resolved', [
            'issue_id' => $this->public_id,
            'resolved_by' => $resolvedBy->id,
        ]);
    }

    /**
     * Close the issue.
     */
    public function close(): void
    {
        $this->update(['status' => self::STATUS_CLOSED]);
        \Log::info('Issue closed', ['issue_id' => $this->public_id]);
    }

    /**
     * Generate and save user review token for quote approval.
     */
    public function generateUserReviewToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->update(['user_review_token' => $token]);
        \Log::info('User review token generated', ['issue_id' => $this->public_id]);
        return $token;
    }

    // ==========================================
    // SLA HELPERS
    // ==========================================

    /**
     * Check and mark SLA breach.
     */
    public function checkSlaBreach(): bool
    {
        if (!$this->sla_breached && $this->sla_due_at && now()->gt($this->sla_due_at)) {
            $this->update(['sla_breached' => true]);
            \Log::warning('Issue SLA breached', ['issue_id' => $this->public_id]);
            return true;
        }
        return false;
    }

    /**
     * Get SLA status for display.
     */
    public function getSlaStatusAttribute(): array
    {
        if ($this->sla_breached) {
            return ['label' => 'Breached', 'color' => 'danger'];
        }

        if (!$this->sla_due_at) {
            return ['label' => 'N/A', 'color' => 'gray'];
        }

        $hoursRemaining = now()->diffInHours($this->sla_due_at, false);

        if ($hoursRemaining < 0) {
            return ['label' => 'Overdue', 'color' => 'danger'];
        } elseif ($hoursRemaining <= 2) {
            return ['label' => 'Due Soon', 'color' => 'warning'];
        } else {
            return ['label' => $hoursRemaining . 'h left', 'color' => 'success'];
        }
    }

    // ==========================================
    // DISPLAY HELPERS
    // ==========================================

    /**
     * Get status badge info.
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_OPEN => ['label' => 'Open', 'color' => 'info'],
            self::STATUS_ASSIGNED => ['label' => 'Assigned', 'color' => 'warning'],
            self::STATUS_IN_PROGRESS => ['label' => 'In Progress', 'color' => 'primary'],
            self::STATUS_ESCALATED => ['label' => 'Escalated', 'color' => 'danger'],
            self::STATUS_RESOLVED => ['label' => 'Resolved', 'color' => 'success'],
            self::STATUS_CLOSED => ['label' => 'Closed', 'color' => 'gray'],
            default => ['label' => ucfirst($this->status), 'color' => 'gray'],
        };
    }

    /**
     * Get the assigned entity name.
     */
    public function getAssignedToNameAttribute(): ?string
    {
        if (!$this->assigned_to_type || !$this->assigned_to_id) {
            return null;
        }

        if ($this->assigned_to_type === 'caretaker') {
            return $this->assignedCaretaker?->name;
        }

        if ($this->assigned_to_type === 'vendor') {
            return $this->assignedVendor?->name;
        }

        return null;
    }
}
