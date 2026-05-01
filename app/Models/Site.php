<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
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
        'address',
        'site_type',
        'total_units',
        'manager_id',
        'status',
        'timezone',
    ];

    protected $casts = [
        'total_units' => 'integer',
    ];

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * Get all facilities for this site.
     */
    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class);
    }
}

