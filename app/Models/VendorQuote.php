<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class VendorQuote extends Model
{
    use HasFactory;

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
        'token',
        'issue_id',
        'vendor_id',
        'amount',
        'notes',
        'status',
        'submitted_at',
        'expires_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'submitted_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_SUBMITTED = 'submitted';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_REJECTED = 'rejected';

    // ==========================================
    // BOOT: Auto-generate token
    // ==========================================

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($quote) {
            if (!$quote->token) {
                $quote->token = Str::random(32);
            }

            // Set default expiry (48 hours)
            if (!$quote->expires_at) {
                $quote->expires_at = now()->addHours(48);
            }

            \Log::info('VendorQuote creating', [
                'issue_id' => $quote->issue_id,
                'vendor_id' => $quote->vendor_id,
            ]);
        });
    }

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeSubmitted($query)
    {
        return $query->where('status', self::STATUS_SUBMITTED);
    }

    public function scopeNotExpired($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
                ->orWhere('expires_at', '>', now());
        });
    }

    // ==========================================
    // STATUS MANAGEMENT
    // ==========================================

    /**
     * Submit a quote (vendor action).
     */
    public function submitQuote(float $amount, ?string $notes = null): void
    {
        $this->update([
            'amount' => $amount,
            'notes' => $notes,
            'status' => self::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);

        \Log::info('VendorQuote submitted', [
            'quote_id' => $this->id,
            'amount' => $amount,
        ]);
    }

    /**
     * Accept this quote (admin action).
     */
    public function accept(): void
    {
        $this->update(['status' => self::STATUS_ACCEPTED]);

        // Also assign the vendor to the issue
        $this->issue->assignToVendor($this->vendor);

        // Send notification email to vendor
        if ($this->vendor && $this->vendor->email) {
            \Mail::to($this->vendor->email)->queue(new \App\Mail\VendorQuoteAcceptedMail($this));
        }

        \Log::info('VendorQuote accepted', ['quote_id' => $this->id]);
    }

    /**
     * Reject this quote (admin action).
     */
    public function reject(): void
    {
        $this->update(['status' => self::STATUS_REJECTED]);
        \Log::info('VendorQuote rejected', ['quote_id' => $this->id]);
    }

    // ==========================================
    // HELPERS
    // ==========================================

    /**
     * Check if quote is expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at && now()->gt($this->expires_at);
    }

    /**
     * Check if quote can be submitted.
     */
    public function canSubmit(): bool
    {
        return $this->status === self::STATUS_PENDING && !$this->isExpired();
    }

    /**
     * Get status badge info.
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_PENDING => ['label' => 'Pending', 'color' => 'warning'],
            self::STATUS_SUBMITTED => ['label' => 'Submitted', 'color' => 'info'],
            self::STATUS_ACCEPTED => ['label' => 'Accepted', 'color' => 'success'],
            self::STATUS_REJECTED => ['label' => 'Rejected', 'color' => 'danger'],
            default => ['label' => ucfirst($this->status), 'color' => 'gray'],
        };
    }
}
