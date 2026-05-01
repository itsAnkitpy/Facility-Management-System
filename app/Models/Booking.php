<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Events\BookingConfirmed;
use App\Events\BookingCancelled;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Booking extends Model implements HasMedia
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

    protected $fillable = [
        'public_id',
        'facility_id',
        'user_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'guest_unit_number',
        'start_datetime',
        'end_datetime',
        'status',
        'pricing_type',
        'total_amount',
        'deposit_amount',
        'payment_intent_id',
        'stripe_payment_status',
        'stripe_event_id',
        'idempotency_key', // Prevent duplicate bookings from double-clicks
        'extras_notes',
        // Multi-day booking support
        'booking_group_id',
        'is_part_of_group',
        'group_total_amount',
        'group_total_days',
        'day_number',
        // Refund/cancellation tracking
        'refund_status',
        'refund_amount',
        'refund_id',
        'cancelled_at',
        'cancellation_reason',
        // Instruction reminder email
        'instruction_email_sent_at',
    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
        'total_amount' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'cancelled_at' => 'datetime',
        'instruction_email_sent_at' => 'datetime',
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_COMPLETED = 'completed';
    const STATUS_PAYMENT_FAILED = 'payment_failed';
    const STATUS_EXPIRED = 'expired';

    // Refund status constants
    const REFUND_STATUS_PENDING = 'pending';
    const REFUND_STATUS_APPROVED = 'approved';
    const REFUND_STATUS_COMPLETED = 'completed';
    const REFUND_STATUS_REJECTED = 'rejected';

    /**
     * Boot the model and add auto-generation of public_id.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($booking) {
            $booking->public_id = self::generatePublicId();
        });
    }

    /**
     * Generate unique public ID (BK-0001, BK-0002, etc.)
     * Uses transaction with lock to prevent duplicate IDs.
     */
    private static function generatePublicId(): string
    {
        return DB::transaction(function () {
            $lastBooking = self::orderByDesc('id')->lockForUpdate()->first();

            if (!$lastBooking || !$lastBooking->public_id) {
                $number = 1;
            } else {
                preg_match('/BK-(\d+)/', $lastBooking->public_id, $matches);
                $number = ((int) $matches[1] ?? 0) + 1;
            }

            return sprintf('BK-%04d', $number);
        });
    }

    /**
     * Get the facility that owns this booking.
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    /**
     * Get the user that owns this booking (nullable for guest bookings).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * F3: Scope bookings to those owned by a specific user.
     *
     * Used in dashboard context to enforce ownership on list/detail/cancel/success.
     * Kiosk context passes null (no scoping — guest/device flow).
     *
     * During transition: includes legacy fallback for bookings where user_id
     * is null but guest_email matches. Remove fallback after backfill + validation.
     */
    public function scopeOwnedByUser($query, ?User $user)
    {
        if (!$user) {
            return $query; // Kiosk context — no ownership scoping
        }

        return $query->where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhere(function ($q2) use ($user) {
                    $q2->whereNull('user_id')
                        ->whereRaw('LOWER(guest_email) = ?', [strtolower($user->email)]);
                });
        });
    }

    /**
     * Get all bookings in the same group (for multi-day bookings).
     * Used for eager loading to avoid N+1 queries.
     */
    public function groupBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'booking_group_id', 'booking_group_id')
            ->orderBy('day_number');
    }


    /**
     * Check if a facility is available for a given time slot.
     * Uses proper interval overlap detection: two intervals overlap if start1 < end2 AND start2 < end1
     * Does not use locking - call within a transaction for concurrency safety.
     *
     * @param int $facilityId
     * @param \Carbon\Carbon $start
     * @param \Carbon\Carbon $end
     * @return bool
     */
    public static function isAvailable($facilityId, $start, $end): bool
    {
        // Check for ANY overlap using proper interval overlap formula:
        // Two intervals [start1, end1] and [start2, end2] overlap if:
        // start1 < end2 AND start2 < end1

        return !self::where('facility_id', $facilityId)
            ->whereNotIn('status', [self::STATUS_CANCELLED, self::STATUS_EXPIRED])
            ->where(function ($query) use ($start, $end) {
                // Existing booking's start < new booking's end
                $query->where('start_datetime', '<', $end)
                    // AND existing booking's end > new booking's start
                    ->where('end_datetime', '>', $start);
            })
            ->exists();
    }

    /**
     * Create booking with pessimistic lock to prevent race conditions.
     * This is the recommended way to create bookings to avoid double-booking.
     *
     * @param array $data
     * @return self
     * @throws \Exception
     */
    public static function createWithLock(array $data): self
    {
        return DB::transaction(function () use ($data) {
            // Lock the facility row to prevent concurrent bookings
            $facility = Facility::where('id', $data['facility_id'])
                ->lockForUpdate()
                ->first();

            if (!$facility) {
                throw new \Exception('Facility not found');
            }

            // Check availability inside transaction
            if (!self::isAvailable($data['facility_id'], $data['start_datetime'], $data['end_datetime'])) {
                throw new \Exception('Time slot no longer available');
            }

            // Create booking
            return self::create($data);
        });
    }

    /**
     * Confirm a pending booking.
     * Typically called after successful payment.
     *
     * @return void
     * @throws \Exception
     */
    public function confirm()
    {
        if ($this->status !== self::STATUS_PENDING) {
            throw new \Exception("Cannot confirm booking in {$this->status} status");
        }

        $this->update(['status' => self::STATUS_CONFIRMED]);
        event(new BookingConfirmed($this));
    }

    /**
     * Cancel a booking.
     *
     * @return void
     * @throws \Exception
     */
    public function cancel()
    {
        if (!in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED])) {
            throw new \Exception("Cannot cancel booking in {$this->status} status");
        }

        $this->update(['status' => self::STATUS_CANCELLED]);
        event(new BookingCancelled($this));
    }

    /**
     * Get start time in site's local timezone.
     */
    public function getLocalStartTimeAttribute()
    {
        return $this->start_datetime->setTimezone($this->facility->site->timezone);
    }

    /**
     * Get end time in site's local timezone.
     */
    public function getLocalEndTimeAttribute()
    {
        return $this->end_datetime->setTimezone($this->facility->site->timezone);
    }

    /**
     * Get display name (from user or guest)
     */
    public function getGuestDisplayNameAttribute()
    {
        return $this->user ? $this->user->name : $this->guest_name;
    }

    /**
     * Get display email (from user or guest)
     */
    public function getGuestDisplayEmailAttribute()
    {
        return $this->user ? $this->user->email : $this->guest_email;
    }

    /**
     * Get the site this booking belongs to (via facility)
     */
    public function getSiteAttribute()
    {
        return $this->facility->site;
    }

    /**
     * Get monthly availability summary for calendar display.
     * Returns an array of dates with their availability status.
     * 
     * @param int $facilityId
     * @param \Carbon\Carbon $monthStart
     * @param Facility|null $facility
     * @return array ['2025-12-01' => 'available', '2025-12-02' => 'partial', ...]
     */
    public static function getMonthlyAvailability(int $facilityId, Carbon $monthStart, ?Facility $facility = null): array
    {
        $monthEnd = $monthStart->copy()->endOfMonth();
        $timezone = $facility?->site?->timezone ?? config('app.timezone');

        // Get all bookings for this month in one query
        $bookings = self::where('facility_id', $facilityId)
            ->whereNotIn('status', [self::STATUS_CANCELLED, self::STATUS_EXPIRED])
            ->where(function ($query) use ($monthStart, $monthEnd) {
                $query->whereBetween('start_datetime', [$monthStart->startOfDay(), $monthEnd->endOfDay()])
                    ->orWhereBetween('end_datetime', [$monthStart->startOfDay(), $monthEnd->endOfDay()]);
            })
            ->get(['start_datetime', 'end_datetime']);

        // Build availability map
        $availability = [];
        $current = $monthStart->copy();

        while ($current->lte($monthEnd)) {
            $dateStr = $current->format('Y-m-d');

            // Create day boundaries in site's timezone for correct comparison
            $dayStart = Carbon::parse($dateStr, $timezone)->startOfDay();
            $dayEnd = Carbon::parse($dateStr, $timezone)->endOfDay();

            // Count bookings on this day
            $dayBookings = $bookings->filter(function ($booking) use ($dayStart, $dayEnd, $timezone) {
                // Convert booking times to site timezone
                $bookingStart = Carbon::parse($booking->start_datetime)->setTimezone($timezone);
                $bookingEnd = Carbon::parse($booking->end_datetime)->setTimezone($timezone);

                // Check if booking overlaps with this day (both in site timezone now)
                return $bookingStart->lt($dayEnd) && $bookingEnd->gt($dayStart);
            });

            // Determine availability status
            if ($dayBookings->isEmpty()) {
                $availability[$dateStr] = 'available';
            } else {
                // Check if fully booked (for simplicity, consider > 3 bookings as fully booked)
                // In production, you'd compare against facility operating hours
                if ($dayBookings->count() >= 3) {
                    $availability[$dateStr] = 'fully_booked';
                } else {
                    $availability[$dateStr] = 'partial';
                }
            }

            $current->addDay();
        }

        return $availability;
    }

    /**
     * Register media collections for booking before/after photos.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('booking_photos_before')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('booking_photos_after')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Register media conversions for booking photos.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(400)
            ->height(400)
            ->sharpen(10)
            ->quality(85)
            ->performOnCollections('booking_photos_before', 'booking_photos_after');
    }
}
