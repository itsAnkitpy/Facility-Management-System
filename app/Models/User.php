<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\HasTenantRoles;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasTenantRoles;

    /**
     * Guard name for Spatie Permission
     */
    protected $guard_name = 'web';

    /**
     * Get the guard name for Spatie Permission
     */
    public function getDefaultGuardName(): string
    {
        return 'web';
    }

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

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'user_type',
        'site_id',
        'unit_number',
        'status',
        'email_verified_at',
        'is_super_admin',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
        ];
    }

    /**
     * Determine if the user can access the Filament admin panel.
     * Required by FilamentUser interface for production environments.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // Super admins can always access (central domain)
        if ($this->is_super_admin) {
            return true;
        }

        // Tenant users: must have internal roles (staff/admin) to access Filament panel
        // Resident-only users are blocked — they use /resident/login → /dashboard
        if (app()->bound('currentTenant') && app('currentTenant')) {
            return $this->isStaff();
        }

        return false;
    }

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    /**
     * Get the registration associated with this user.
     */
    public function registration(): HasOne
    {
        return $this->hasOne(Registration::class);
    }

    /**
     * Get the site this user belongs to.
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    // ==========================================
    // ROLE HELPER METHODS (using Spatie Permission)
    // ==========================================

    /**
     * Check if user is a resident (no Spatie roles assigned).
     * Residents have no roles and user_type set (owner/tenant).
     */
    public function isResident(): bool
    {
        return $this->getRoleNames()->isEmpty();
    }

    /**
     * Check if user is staff (has any Spatie role assigned).
     */
    public function isStaff(): bool
    {
        return $this->getRoleNames()->isNotEmpty();
    }

    /**
     * Check if user can access feature modules (booking, issues, etc.).
     * Only active users can access modules.
     */
    public function canAccessModules(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if user account is pending approval.
     */
    public function isPending(): bool
    {
        return in_array($this->status, ['pending', 'requires_reupload', 'rejected']);
    }
}
