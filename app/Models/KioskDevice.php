<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KioskDevice extends Model
{
    /**
     * Get the current connection name for the model.
     * Uses tenant connection when in tenant context.
     */
    public function getConnectionName(): ?string
    {
        if (app()->bound('currentTenant') && app('currentTenant')) {
            return 'tenant';
        }
        return parent::getConnectionName();
    }

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'site_id',
        'location_label',
        'device_fingerprint',
        'registered_by',
        'registered_at',
        'expires_at',
        'last_activity_at',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'registered_at' => 'datetime',
        'expires_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Get the site that owns this kiosk device.
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Get the user who registered this device.
     */
    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    /**
     * Check if the device registration has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at < now();
    }

    /**
     * Check if the device is currently active and not expired.
     */
    public function isValid(): bool
    {
        return $this->is_active && !$this->isExpired();
    }

    /**
     * Deactivate this kiosk device.
     */
    public function deactivate(): void
    {
        $this->update(['is_active' => false]);
    }

    /**
     * Reactivate this kiosk device.
     */
    public function activate(): void
    {
        $this->update(['is_active' => true]);
    }

    /**
     * Update the last activity timestamp.
     */
    public function touchActivity(): void
    {
        $this->update(['last_activity_at' => now()]);
    }

    /**
     * Extend the expiry date by 1 year from now.
     * Used when auto-renewing cookies for active devices.
     */
    public function extendExpiry(): void
    {
        $this->update(['expires_at' => now()->addYear()]);
    }

    /**
     * Scope query to only active devices.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope query to only valid (active and not expired) devices.
     */
    public function scopeValid($query)
    {
        return $query->where('is_active', true)
            ->where('expires_at', '>', now());
    }
}
