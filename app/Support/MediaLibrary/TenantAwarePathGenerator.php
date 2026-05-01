<?php

namespace App\Support\MediaLibrary;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

class TenantAwarePathGenerator implements PathGenerator
{
    /**
     * Get the path for the given media, relative to the root storage path.
     * 
     * Structure: tenants/{tenant_id}/{module}/{media_id}/
     * 
     * Examples:
     * - Facility images: tenants/4/facilities/123/
     * - Booking images: tenants/4/bookings/456/
     * - Issue images: tenants/4/issues/789/
     */
    public function getPath(Media $media): string
    {
        $tenantId = $this->getTenantId();
        $moduleName = $this->getModuleName($media);
        
        return "tenants/{$tenantId}/{$moduleName}/{$media->id}/";
    }

    /**
     * Get the path for conversions of the given media, relative to the root storage path.
     */
    public function getPathForConversions(Media $media): string
    {
        return $this->getPath($media) . 'conversions/';
    }

    /**
     * Get the path for responsive images of the given media, relative to the root storage path.
     */
    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->getPath($media) . 'responsive-images/';
    }

    /**
     * Get the current tenant ID.
     */
    protected function getTenantId(): int
    {
        if (app()->bound('currentTenant') && app('currentTenant')) {
            return app('currentTenant')->id;
        }

        // Fallback to 0 if no tenant context (shouldn't happen in normal operation)
        return 0;
    }

    /**
     * Get the module name based on the model type.
     * Maps model class names to module folder names.
     */
    protected function getModuleName(Media $media): string
    {
        $modelType = $media->model_type;
        
        // Map model types to module names
        $moduleMap = [
            'App\Models\Facility' => 'facilities',
            'App\Models\Booking' => 'bookings',
            'App\Models\Issue' => 'issues',
            'App\Models\Registration' => 'registrations',
            'App\Models\Vendor' => 'vendors',
            'App\Models\Site' => 'sites',
            // Add more mappings as you add new models
        ];

        // Extract module name from model type
        // App\Models\Facility -> facilities
        if (isset($moduleMap[$modelType])) {
            return $moduleMap[$modelType];
        }

        // Fallback: convert model class to snake_case plural
        // App\Models\SomeModel -> some_models
        $className = class_basename($modelType);
        return str($className)->snake()->plural()->toString();
    }
}

