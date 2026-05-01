<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantPermission extends Model
{
    protected $connection = 'pgsql'; // Landlord connection
    
    protected $fillable = [
        'tenant_id',
        'master_permission_id',
        'granted_at',
    ];
    
    protected $casts = [
        'granted_at' => 'datetime',
    ];
    
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
    
    public function masterPermission(): BelongsTo
    {
        return $this->belongsTo(MasterPermission::class);
    }
}

