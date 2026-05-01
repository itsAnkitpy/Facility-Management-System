<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantModule extends Model
{
    /**
     * Tracks which modules are enabled for each tenant.
     * Stored in landlord database.
     */
    protected $connection = 'pgsql'; // Landlord connection
    
    protected $fillable = [
        'tenant_id',
        'module',
        'enabled_at',
    ];
    
    protected $casts = [
        'enabled_at' => 'datetime',
    ];
    
    /**
     * Get the tenant that owns this module access.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}

