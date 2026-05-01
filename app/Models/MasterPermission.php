<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterPermission extends Model
{
    /**
     * Master permissions are stored in landlord database (public schema)
     * and serve as templates that get mirrored to tenant schemas when
     * modules are enabled.
     */
    protected $connection = 'pgsql'; // Landlord connection

    protected $fillable = [
        'module',
        'permission',
        'description',
    ];

    /**
     * Available modules in the system.
     * These are hardcoded as per PRD requirements.
     */
    public const MODULES = [
        'reservation' => 'Reservation Module',
        'reporting' => 'Reporting Module',
        'registration' => 'Registration Module',
        'communication' => 'Communication Module',
        'common' => 'Common Features',
    ];

    /**
     * Get tenant permissions that reference this master permission.
     */
    public function tenantPermissions(): HasMany
    {
        return $this->hasMany(TenantPermission::class);
    }

    /**
     * Get module display name.
     */
    public function getModuleDisplayNameAttribute(): string
    {
        return self::MODULES[$this->module] ?? ucfirst($this->module);
    }

    /**
     * Derive a human-readable label from a permission key.
     *
     * Examples:
     *   'reservation.view_bookings' → 'View Bookings'
     *   'common.manage_facility_types' → 'Manage Facility Types'
     *
     * Falls back to the raw key if format is unexpected.
     */
    public static function deriveLabel(string $permissionKey): string
    {
        $parts = explode('.', $permissionKey, 2);
        $action = $parts[1] ?? $parts[0];

        return str($action)->replace('_', ' ')->title()->toString();
    }

    /**
     * Common verb prefixes used in permission action names.
     */
    private const VERB_PREFIXES = [
        'view', 'create', 'edit', 'delete', 'manage',
        'approve', 'modify', 'cancel', 'assign',
        'escalate', 'close', 'send', 'request',
    ];

    /**
     * Override map for permissions where derived subgroup is awkward.
     * Key = full permission key, Value = desired subgroup name.
     */
    private const SUBGROUP_OVERRIDES = [
        'registration.request_reupload' => 'Documents',
        'reporting.send_mass_communication' => 'Communication',
        'reporting.view_sla_tracker' => 'SLA Tracker',
    ];

    /**
     * Derive the sub-group (entity/subject) from a permission key.
     *
     * Examples:
     *   'common.view_users' → 'Users'
     *   'common.manage_facility_types' → 'Facility Types'
     *   'reservation.approve_refunds' → 'Refunds'
     *   'registration.request_reupload' → 'Documents' (override)
     */
    public static function deriveSubGroup(string $permissionKey): string
    {
        if (isset(self::SUBGROUP_OVERRIDES[$permissionKey])) {
            return self::SUBGROUP_OVERRIDES[$permissionKey];
        }

        $parts = explode('.', $permissionKey, 2);
        $action = $parts[1] ?? $parts[0];

        // Strip the verb prefix to isolate the subject noun
        $pattern = '/^(' . implode('|', self::VERB_PREFIXES) . ')_/';
        $subject = preg_replace($pattern, '', $action);

        return str($subject)->replace('_', ' ')->title()->toString();
    }

    /**
     * Override map for permissions where derived action verb alone is too vague.
     * Key = full permission key, Value = desired action label.
     */
    private const ACTION_OVERRIDES = [
        'registration.request_reupload' => 'Request Reupload',
    ];

    /**
     * Derive just the action verb from a permission key.
     *
     * Examples:
     *   'common.view_users' → 'View'
     *   'common.manage_facility_types' → 'Manage'
     *   'reservation.cancel_bookings' → 'Cancel'
     *   'registration.request_reupload' → 'Request Reupload' (override)
     */
    public static function deriveAction(string $permissionKey): string
    {
        if (isset(self::ACTION_OVERRIDES[$permissionKey])) {
            return self::ACTION_OVERRIDES[$permissionKey];
        }

        $parts = explode('.', $permissionKey, 2);
        $action = $parts[1] ?? $parts[0];

        foreach (self::VERB_PREFIXES as $verb) {
            if (str_starts_with($action, $verb . '_')) {
                return str($verb)->title()->toString();
            }
        }

        return static::deriveLabel($permissionKey);
    }

    /**
     * Accessor for derived display label on a model instance.
     */
    public function getDisplayLabelAttribute(): string
    {
        return static::deriveLabel($this->permission);
    }
}

