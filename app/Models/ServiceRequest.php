<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class ServiceRequest extends Model
{
    use HasFactory;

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

    // ==========================================
    // TYPE CONSTANTS
    // ==========================================

    const TYPE_FOB = 'fob';
    const TYPE_INTERCOM = 'intercom';
    const TYPE_MOVE_IN = 'move_in';
    const TYPE_MOVE_OUT = 'move_out';

    // ==========================================
    // STATUS CONSTANTS
    // ==========================================

    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    // ==========================================
    // PAYMENT STATUS CONSTANTS
    // ==========================================

    const PAYMENT_PENDING = 'pending';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_REFUNDED = 'refunded';

    protected $fillable = [
        'public_id',
        'user_id',
        'site_id',
        'config_id',
        'type',
        'status',
        'details',
        'admin_remarks',
        'reviewed_by',
        'reviewed_at',
        'payment_amount',
        'payment_status',
        'stripe_session_id',
        'stripe_payment_intent_id',
    ];

    protected $casts = [
        'details' => 'array',
        'payment_amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    // ==========================================
    // BOOT
    // ==========================================

    /**
     * Boot the model.
     *
     * - Auto-generate public_id (SR-0001 format)
     * - Enforce type invariant: service_requests.type MUST match config.type
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($request) {
            // Auto-generate public_id
            if (!$request->public_id) {
                $request->public_id = self::generatePublicId();
            }

            // Enforce type invariant: denormalized type must match config
            if ($request->config_id) {
                $config = RequestTypeConfig::find($request->config_id);
                if ($config && $request->type !== $config->type) {
                    $request->type = $config->type;
                }
            }
        });
    }

    /**
     * Generate unique public ID (SR-0001, SR-0002, etc.)
     * Uses transaction with lock to prevent duplicate IDs.
     */
    private static function generatePublicId(): string
    {
        return DB::transaction(function () {
            $lastRequest = self::orderByDesc('id')->lockForUpdate()->first();

            if (!$lastRequest || !$lastRequest->public_id) {
                $number = 1;
            } else {
                preg_match('/SR-(\d+)/', $lastRequest->public_id, $matches);
                $number = ((int) ($matches[1] ?? 0)) + 1;
            }

            return sprintf('SR-%04d', $number);
        });
    }

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    /**
     * Get the user who submitted this request.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the site this request belongs to.
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Get the config that defines pricing/rules for this request.
     */
    public function config(): BelongsTo
    {
        return $this->belongsTo(RequestTypeConfig::class, 'config_id');
    }

    /**
     * Get the admin who reviewed this request.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    /**
     * Scope requests to those owned by a specific user.
     *
     * Used in dashboard context to enforce ownership.
     * Pass null in admin context (no scoping).
     */
    public function scopeOwnedByUser($query, ?User $user)
    {
        if ($user) {
            return $query->where('user_id', $user->id);
        }
        return $query;
    }

    /**
     * Scope to a specific request type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    // ==========================================
    // STATUS MANAGEMENT
    // ==========================================

    /**
     * Approve this request.
     *
     * @throws \Exception if request is not pending
     */
    public function approve(User $admin): void
    {
        if ($this->status !== self::STATUS_PENDING) {
            throw new \Exception("Cannot approve request in {$this->status} status");
        }

        $this->update([
            'status' => self::STATUS_APPROVED,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Reject this request with remarks.
     *
     * @throws \Exception if request is not pending
     */
    public function reject(User $admin, string $remarks): void
    {
        if ($this->status !== self::STATUS_PENDING) {
            throw new \Exception("Cannot reject request in {$this->status} status");
        }

        $this->update([
            'status' => self::STATUS_REJECTED,
            'admin_remarks' => $remarks,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    /**
     * Check if this request requires payment.
     */
    public function requiresPayment(): bool
    {
        return $this->payment_amount !== null && $this->payment_amount > 0;
    }

    /**
     * Check if payment has been completed.
     */
    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }

    /**
     * Check if request is still pending.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Get status badge info for display.
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_PENDING => ['label' => 'Pending', 'color' => 'warning'],
            self::STATUS_APPROVED => ['label' => 'Approved', 'color' => 'success'],
            self::STATUS_REJECTED => ['label' => 'Rejected', 'color' => 'danger'],
            default => ['label' => ucfirst($this->status), 'color' => 'gray'],
        };
    }

    /**
     * Get payment status badge info for display.
     */
    public function getPaymentStatusBadgeAttribute(): ?array
    {
        if (!$this->requiresPayment()) {
            return null;
        }

        return match ($this->payment_status) {
            self::PAYMENT_PENDING => ['label' => 'Payment Pending', 'color' => 'warning'],
            self::PAYMENT_PAID => ['label' => 'Paid', 'color' => 'success'],
            self::PAYMENT_REFUNDED => ['label' => 'Refunded', 'color' => 'info'],
            default => ['label' => ucfirst($this->payment_status ?? 'unknown'), 'color' => 'gray'],
        };
    }

    /**
     * Get the type label for display.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_FOB => 'FOB / Key',
            self::TYPE_INTERCOM => 'Intercom',
            self::TYPE_MOVE_IN => 'Move-In',
            self::TYPE_MOVE_OUT => 'Move-Out',
            default => ucfirst(str_replace('_', ' ', $this->type)),
        };
    }
}
