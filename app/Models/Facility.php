<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Facility extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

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
     * Boot the model and add validation rules.
     */
    protected static function boot()
    {
        parent::boot();

        // Validate pricing fields, name uniqueness, and availability hours before saving
        static::saving(function ($facility) {
            $facility->validatePricingFields();
            $facility->validateNameUniqueness();
            $facility->validateAvailabilityHours();
        });
    }

    /**
     * Validate pricing fields based on pricing type.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function validatePricingFields(): void
    {
        $pricingType = $this->pricing_type;

        if ($pricingType === 'fixed') {
            if (empty($this->base_price) && $this->base_price !== '0') {
                $validator = Validator::make(
                    ['base_price' => null],
                    ['base_price' => 'required'],
                    ['base_price.required' => 'Base price is required when pricing type is Fixed.']
                );
                throw new \Illuminate\Validation\ValidationException($validator);
            }
        } elseif ($pricingType === 'variable') {
            if (empty($this->hourly_rate) && $this->hourly_rate !== '0') {
                $validator = Validator::make(
                    ['hourly_rate' => null],
                    ['hourly_rate' => 'required'],
                    ['hourly_rate.required' => 'Hourly rate is required when pricing type is Variable.']
                );
                throw new \Illuminate\Validation\ValidationException($validator);
            }
        }
    }

    /**
     * Validate that facility name is unique within the same site.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function validateNameUniqueness(): void
    {
        if (empty($this->name) || empty($this->site_id)) {
            return; // Let other validations handle required fields
        }

        $query = static::where('site_id', $this->site_id)
            ->where('name', $this->name);

        // When updating, exclude the current record
        if ($this->exists) {
            $query->where('id', '!=', $this->id);
        }

        if ($query->exists()) {
            $validator = Validator::make(
                ['name' => $this->name],
                ['name' => 'unique:facilities,name,NULL,id,site_id,' . $this->site_id],
                ['name.unique' => 'A facility with this name already exists for the selected site. Please choose a different name.']
            );
            throw new \Illuminate\Validation\ValidationException($validator);
        }
    }

    /**
     * Validate availability hours JSON format.
     *
     * @throws \Exception
     */
    protected function validateAvailabilityHours(): void
    {
        // Null is allowed (facility operates 24/7)
        if (!$this->availability_hours) {
            return;
        }

        // Must be an array
        if (!is_array($this->availability_hours)) {
            throw new \Exception('Availability hours must be a valid array.');
        }

        $validDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        foreach ($this->availability_hours as $day => $hours) {
            // Validate day name
            if (!in_array($day, $validDays)) {
                throw new \Exception("Invalid day name: '{$day}'. Must be one of: " . implode(', ', $validDays));
            }

            // Validate structure
            if (!is_array($hours)) {
                throw new \Exception("Invalid format for '{$day}'. Must be an array with 'start', 'end', and 'closed' keys.");
            }

            // If marked as closed, still expect start/end for data consistency
            if (isset($hours['closed']) && $hours['closed'] === true) {
                // Validate that closed days still have start/end times
                if (!isset($hours['start']) || !isset($hours['end'])) {
                    throw new \Exception("'{$day}' is marked as closed but must still have default 'start' and 'end' times for data consistency.");
                }

                // Validate time format even for closed days
                if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $hours['start'])) {
                    throw new \Exception("Invalid start time format for '{$day}'. Must be HH:MM (e.g., '09:00', '14:30').");
                }
                if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $hours['end'])) {
                    throw new \Exception("Invalid end time format for '{$day}'. Must be HH:MM (e.g., '17:00', '22:00').");
                }

                // Skip time logic validation for closed days
                continue;
            }

            // If not closed, must have start and end times
            if (!isset($hours['start']) || !isset($hours['end'])) {
                throw new \Exception("'{$day}' must have 'start' and 'end' times, or be marked as 'closed' => true.");
            }

            // Validate time format (HH:MM)
            if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $hours['start'])) {
                throw new \Exception("Invalid start time format for '{$day}'. Must be HH:MM (e.g., '09:00', '14:30').");
            }

            if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $hours['end'])) {
                throw new \Exception("Invalid end time format for '{$day}'. Must be HH:MM (e.g., '17:00', '22:00').");
            }
        }
    }

    protected $fillable = [
        'name',
        'facility_type_id',
        'site_id',
        'capacity',
        'pricing_type',
        'base_price',
        'hourly_rate',
        'deposit_amount',
        'availability_hours',
        'description',
        'status',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'base_price' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'availability_hours' => 'array', // JSON cast
    ];

    /**
     * Get the facility type that owns this facility.
     */
    public function facilityType(): BelongsTo
    {
        return $this->belongsTo(FacilityType::class);
    }

    /**
     * Get the site that owns this facility.
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Get all bookings for this facility.
     * Note: Booking model will be created in the Booking module implementation.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Register media collections for facility images.
     * Collections are multiple by default.
     * Disk and path are configured via Filament component and model methods.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
        // Collections are multiple by default - no need to call singleFile()
    }

    /**
     * Register media conversions for facility images.
     * Creates optimized thumbnails for table display.
     */
    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(100)
            ->height(100)
            ->sharpen(10)
            ->quality(85)
            ->performOnCollections('images');
    }

    /**
     * Get availability hours for a specific day of the week.
     *
     * @param string $dayName Lowercase day name (e.g., 'monday', 'tuesday')
     * @return array|null Returns array with 'start', 'end', 'closed' or null if not set
     */
    public function getAvailabilityForDay(string $dayName): ?array
    {
        $dayName = strtolower($dayName);
        $hours = $this->availability_hours;

        if (!is_array($hours) || !isset($hours[$dayName])) {
            return null;
        }

        return $hours[$dayName];
    }

    /**
     * Check if facility is available on a specific day.
     *
     * @param string $dayName Lowercase day name (e.g., 'monday')
     * @return bool
     */
    public function isAvailableOnDay(string $dayName): bool
    {
        $dayData = $this->getAvailabilityForDay($dayName);

        if (!$dayData) {
            return false; // No availability set for this day
        }

        return !($dayData['closed'] ?? false);
    }

    /**
     * Check if facility is available at a specific time on a given day.
     *
     * @param string $dayName Lowercase day name (e.g., 'monday')
     * @param string $time Time in HH:MM format (e.g., '14:30')
     * @return bool
     */
    public function isAvailableAtTime(string $dayName, string $time): bool
    {
        if (!$this->isAvailableOnDay($dayName)) {
            return false;
        }

        $dayData = $this->getAvailabilityForDay($dayName);
        if (!$dayData || !isset($dayData['start']) || !isset($dayData['end'])) {
            return false;
        }

        $requestTime = strtotime($time);
        $startTime = strtotime($dayData['start']);
        $endTime = strtotime($dayData['end']);

        // Validate that all strtotime() calls succeeded (returns false on failure)
        if ($requestTime === false || $startTime === false || $endTime === false) {
            return false; // Invalid time format, consider unavailable
        }

        return $requestTime >= $startTime && $requestTime <= $endTime;
    }

    /**
     * Get formatted availability hours for display.
     *
     * @return array Array of formatted strings for each day
     */
    public function getFormattedAvailabilityHours(): array
    {
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $dayLabels = [
            'monday' => 'Monday',
            'tuesday' => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday',
        ];

        $formatted = [];
        foreach ($days as $day) {
            $dayData = $this->getAvailabilityForDay($day);
            if ($dayData && isset($dayData['closed']) && $dayData['closed']) {
                $formatted[$dayLabels[$day]] = 'Closed';
            } elseif ($dayData && isset($dayData['start']) && isset($dayData['end'])) {
                $formatted[$dayLabels[$day]] = $dayData['start'] . ' - ' . $dayData['end'];
            } else {
                $formatted[$dayLabels[$day]] = 'Not set';
            }
        }

        return $formatted;
    }

    /**
     * Check if facility has any availability hours configured.
     *
     * @return bool
     */
    public function hasAvailabilityHours(): bool
    {
        $hours = $this->availability_hours;
        return is_array($hours) && !empty($hours);
    }
}
