<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacilityType extends Model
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

    /**
     * Boot the model and add deletion protection.
     */
    protected static function boot()
    {
        parent::boot();

        // Prevent deletion if it's a default type or has facilities
        static::deleting(function ($facilityType) {
            $facilityType->preventDeletionIfRestricted();
        });
    }

    /**
     * Prevent deletion if the facility type is default or has facilities.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    protected function preventDeletionIfRestricted(): void
    {
        if ($this->is_default) {
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException(
                "Cannot delete default facility type '{$this->name}'. Default types are system-protected and cannot be removed."
            );
        }

        $facilitiesCount = $this->facilities()->count();

        if ($facilitiesCount > 0) {
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException(
                "Cannot delete facility type '{$this->name}' because it has {$facilitiesCount} " .
                ($facilitiesCount === 1 ? 'facility' : 'facilities') . " linked to it. " .
                "Please remove or reassign all facilities before deleting this type."
            );
        }
    }

    /**
     * Check if the facility type can be deleted.
     *
     * @return bool
     */
    public function canBeDeleted(): bool
    {
        return !$this->is_default && $this->facilities()->count() === 0;
    }

    /**
     * Get the reason why the facility type cannot be deleted.
     *
     * @return string|null
     */
    public function getDeletionRestrictionReason(): ?string
    {
        if ($this->is_default) {
            return "This is a default facility type and cannot be deleted.";
        }

        $facilitiesCount = $this->facilities()->count();
        if ($facilitiesCount > 0) {
            return "This facility type has {$facilitiesCount} " .
                   ($facilitiesCount === 1 ? 'facility' : 'facilities') .
                   " linked to it. Remove or reassign them first.";
        }

        return null;
    }

    protected $fillable = [
        'name',
        'description',
        'icon',
        'is_default',
        'status',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    /**
     * Get all facilities of this type.
     */
    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class);
    }
}
