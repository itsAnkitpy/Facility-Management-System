<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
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

    protected $fillable = [
        'name',
        'email',
        'phone',
        'company_name',
        'service_category',
        'address',
        'status',
        'site_id',
    ];

    // Service categories that vendors can provide
    const CATEGORIES = [
        'plumbing' => 'Plumbing',
        'electrical' => 'Electrical',
        'hvac' => 'HVAC / Heating & Cooling',
        'cleaning' => 'Cleaning & Housekeeping',
        'security' => 'Security',
        'landscaping' => 'Landscaping',
        'pest_control' => 'Pest Control',
        'appliance' => 'Appliance Repair',
        'locksmith' => 'Locksmith',
        'general' => 'General Maintenance',
    ];

    // Status constants
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    /**
     * Get the site this vendor is associated with.
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Get all quotes submitted by this vendor.
     */
    public function quotes(): HasMany
    {
        return $this->hasMany(VendorQuote::class);
    }

    /**
     * Get all issues assigned to this vendor.
     */
    public function assignedIssues(): HasMany
    {
        return $this->hasMany(Issue::class, 'assigned_to_id')
            ->where('assigned_to_type', 'vendor');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    /**
     * Scope to only active vendors.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope to filter by service category.
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('service_category', $category);
    }

    // ==========================================
    // HELPERS
    // ==========================================

    /**
     * Check if vendor is active.
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Get the category label.
     */
    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->service_category] ?? ucfirst($this->service_category);
    }
}
