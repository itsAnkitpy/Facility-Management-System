<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class IssueCategory extends Model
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
        'name',
        'type',
        'priority',
        'sla_hours',
        'is_active',
        'site_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sla_hours' => 'integer',
    ];

    // Type constants
    const TYPE_OUTSIDE = 'outside';
    const TYPE_INSIDE = 'inside';

    // Priority constants
    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeOutside($query)
    {
        return $query->where('type', self::TYPE_OUTSIDE);
    }

    public function scopeInside($query)
    {
        return $query->where('type', self::TYPE_INSIDE);
    }

    // ==========================================
    // HELPERS
    // ==========================================

    /**
     * Calculate SLA deadline from now.
     */
    public function getSlaDeadline(): Carbon
    {
        return now()->addHours($this->sla_hours);
    }

    /**
     * Get priority badge info for display.
     */
    public function getPriorityBadgeAttribute(): array
    {
        return match ($this->priority) {
            self::PRIORITY_HIGH => ['label' => 'High', 'color' => 'danger'],
            self::PRIORITY_MEDIUM => ['label' => 'Medium', 'color' => 'warning'],
            self::PRIORITY_LOW => ['label' => 'Low', 'color' => 'gray'],
            default => ['label' => ucfirst($this->priority), 'color' => 'gray'],
        };
    }

    /**
     * Get type label.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_OUTSIDE => 'Outside Unit',
            self::TYPE_INSIDE => 'Inside Unit',
            default => ucfirst($this->type),
        };
    }
}
