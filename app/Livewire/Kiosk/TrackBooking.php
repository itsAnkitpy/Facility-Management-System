<?php

namespace App\Livewire\Kiosk;

use App\Livewire\Concerns\DetectsBookingContext;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;

class TrackBooking extends Component
{
    use DetectsBookingContext, WithFileUploads;

    // Kiosk mode - search by ID
    public string $bookingId = '';
    public ?Booking $booking = null;
    public $groupBookings = null;
    public bool $isMultiDay = false;
    public bool $searched = false;
    public string $error = '';

    // Dashboard mode - list user's bookings
    public $userBookings = null;
    public ?Booking $selectedBooking = null;
    public $selectedGroupBookings = null;
    public bool $selectedIsMultiDay = false;

    // Photo uploads (dashboard mode only)
    public $newBeforePhotos = [];
    public $newAfterPhotos = [];
    public string $photoMessage = '';
    public string $photoError = '';
    private ?Booking $photoTargetBooking = null; // Cached to avoid per-render queries

    // Cache the context to persist across Livewire updates
    #[Locked]
    public bool $isDashboard = false;

    public function mount(string $context = 'kiosk')
    {
        // Resolve and cache context from route defaults (fail-fast on invalid)
        $this->isDashboard = $this->resolveContext($context);

        // Dashboard context: auto-fetch user's bookings
        if ($this->isDashboard) {
            $this->loadUserBookings();
        }
    }

    /**
     * Load all bookings for the authenticated user
     */
    private function loadUserBookings()
    {
        $user = Auth::user();

        // F3: Use ownership scope instead of email-based matching
        $this->userBookings = Booking::ownedByUser($user)
            ->where(function ($query) {
                // Either not part of a group, or is the first day of the group
                $query->whereNull('booking_group_id')
                    ->orWhere('day_number', 1);
            })
            ->orderBy('start_datetime', 'desc')
            ->with('facility')
            ->get();
    }

    /**
     * Select a booking to view details (dashboard mode)
     */
    public function selectBooking($bookingId)
    {
        // Reset photo cache and transient upload state when switching records.
        $this->photoTargetBooking = null;
        $this->reset(['newBeforePhotos', 'newAfterPhotos', 'photoMessage', 'photoError']);

        // F3: Ownership-scoped lookup (bookingId is internal primary key from Blade template)
        if ($this->isDashboard) {
            $this->selectedBooking = Booking::where('id', $bookingId)
                ->ownedByUser(Auth::user())
                ->first();
        } else {
            $this->selectedBooking = Booking::find($bookingId);
        }

        if (!$this->selectedBooking) {
            if ($this->isDashboard) {
                \Log::warning('F3: Booking ownership violation in selectBooking', [
                    'user_id' => Auth::id(),
                    'attempted_booking_id' => $bookingId,
                    'ip' => request()->ip(),
                ]);
                return redirect()->route('user.my-bookings')
                    ->with('error', 'Booking not found.');
            }
            return;
        }

        // Check for multi-day
        if ($this->selectedBooking->is_part_of_group && $this->selectedBooking->booking_group_id) {
            $this->selectedIsMultiDay = true;
            // F3: Group fetch also scoped in dashboard context
            $groupQuery = Booking::where('booking_group_id', $this->selectedBooking->booking_group_id)
                ->orderBy('day_number');
            if ($this->isDashboard) {
                $groupQuery->ownedByUser(Auth::user());
            }
            $this->selectedGroupBookings = $groupQuery->get();
        } else {
            $this->selectedIsMultiDay = false;
            $this->selectedGroupBookings = null;
        }
    }

    /**
     * Go back to booking list (dashboard mode)
     */
    public function backToList()
    {
        $this->photoTargetBooking = null;
        $this->reset(['selectedBooking', 'selectedGroupBookings', 'selectedIsMultiDay', 'newBeforePhotos', 'newAfterPhotos', 'photoMessage', 'photoError']);
    }

    // Kiosk mode: search by booking ID
    public function search()
    {
        $this->reset(['booking', 'groupBookings', 'isMultiDay', 'error']);
        $this->searched = true;

        // Clean and normalize input
        $searchId = strtoupper(trim($this->bookingId));

        if (empty($searchId)) {
            $this->error = 'Please enter a booking ID';
            return;
        }

        // Find booking by public ID
        $this->booking = Booking::where('public_id', $searchId)->first();

        if (!$this->booking) {
            $this->error = 'Booking not found. Please check the ID and try again.';
            return;
        }

        // Check if this is part of a multi-day booking
        if ($this->booking->is_part_of_group && $this->booking->booking_group_id) {
            $this->isMultiDay = true;
            $this->groupBookings = Booking::where('booking_group_id', $this->booking->booking_group_id)
                ->orderBy('day_number')
                ->get();

            // Set the primary booking to the first day for consistent display
            $this->booking = $this->groupBookings->first();
        }
    }

    public function clearSearch()
    {
        $this->reset(['bookingId', 'booking', 'groupBookings', 'isMultiDay', 'searched', 'error']);
    }

    /**
     * Check if the booking can be cancelled.
     * Works for both kiosk mode ($this->booking) and dashboard mode ($this->selectedBooking)
     */
    public function canCancel(?Booking $bookingToCheck = null): bool
    {
        $booking = $bookingToCheck ?? $this->selectedBooking ?? $this->booking;
        $groupBookings = $this->selectedGroupBookings ?? $this->groupBookings;
        $isMultiDay = $this->selectedIsMultiDay || $this->isMultiDay;

        if (!$booking) {
            return false;
        }

        // Must be confirmed
        if ($booking->status !== Booking::STATUS_CONFIRMED) {
            return false;
        }

        // For multi-day, check if ANY day is cancellable (24h before start)
        if ($isMultiDay && $groupBookings) {
            foreach ($groupBookings as $dayBooking) {
                if (
                    $dayBooking->status === Booking::STATUS_CONFIRMED &&
                    $dayBooking->start_datetime->gt(now()->addHours(24))
                ) {
                    return true;
                }
            }
            return false;
        }

        // Must be at least 24 hours before start
        return $booking->start_datetime->gt(now()->addHours(24));
    }

    /**
     * Get the reason why booking cannot be cancelled (for UI display).
     */
    public function getCancelDisabledReason(?Booking $bookingToCheck = null): ?string
    {
        $booking = $bookingToCheck ?? $this->selectedBooking ?? $this->booking;

        if (!$booking) {
            return null;
        }

        if ($booking->status === Booking::STATUS_CANCELLED) {
            return 'This booking has already been cancelled.';
        }

        if ($booking->status !== Booking::STATUS_CONFIRMED) {
            return 'Only confirmed bookings can be cancelled.';
        }

        // Check 24-hour window
        $startTime = $booking->start_datetime;
        if ($startTime->lte(now()->addHours(24))) {
            $hoursUntilStart = now()->diffInHours($startTime, false);
            if ($hoursUntilStart <= 0) {
                return 'This booking has already started or passed.';
            }
            return "Cancellations must be made at least 24 hours before the booking. Your booking starts in {$hoursUntilStart} hours.";
        }

        return null;
    }

    public function cancelBooking(?string $publicId = null)
    {
        // F3: Ownership-scoped booking lookup in dashboard context
        if ($publicId) {
            $query = Booking::where('public_id', $publicId);
            if ($this->isDashboard) {
                $query->ownedByUser(Auth::user());
            }
            $booking = $query->first();
        } else {
            $booking = $this->selectedBooking ?? $this->booking;
        }

        if (!$booking || !$this->canCancel($booking)) {
            if ($this->isDashboard && !$booking) {
                \Log::warning('F3: Booking ownership violation in cancelBooking', [
                    'user_id' => Auth::id(),
                    'attempted_public_id' => $publicId,
                    'ip' => request()->ip(),
                ]);
                return redirect()->route('user.my-bookings')
                    ->with('error', 'Booking not found.');
            }
            $this->error = 'This booking cannot be cancelled.';
            return;
        }

        // Use stored isDashboard property (not isDashboardContext() which fails during Livewire AJAX)
        $cancelRoute = $this->isDashboard
            ? route('user.booking.cancel', ['publicId' => $booking->public_id])
            : route('kiosk.booking.cancel', ['publicId' => $booking->public_id]);

        return redirect($cancelRoute);
    }

    public function bookAnother()
    {
        // Use stored property (isDashboardContext() fails in Livewire AJAX requests)
        if ($this->isDashboard) {
            return redirect()->route('user.booking');
        }
        return redirect()->route('kiosk.home');
    }

    public function goToDashboard()
    {
        return redirect()->route('user.dashboard');
    }

    public function render()
    {
        // Use cached context, determine layout
        $layout = $this->isDashboard ? 'layouts.user' : 'layouts.kiosk';

        return view('livewire.kiosk.track-booking', [
            'isDashboard' => $this->isDashboard,
        ])->layout($layout, ['showBack' => true]);
    }

    // ──────────────────────────────────────────────────
    // Photo Upload Methods (Dashboard only)
    // ──────────────────────────────────────────────────

    /**
     * Resolve the booking row that should hold photos.
     * For multi-day groups, always use the day-1 anchor.
     * Caches result to avoid repeated queries during render.
     */
    private function resolvePhotoTargetBooking(bool $forceRefresh = false): ?Booking
    {
        if (!$this->isDashboard || !$this->selectedBooking) {
            return null;
        }

        // Return cached if available
        if ($this->photoTargetBooking && !$forceRefresh) {
            return $this->photoTargetBooking;
        }

        // Re-verify ownership (IDOR protection)
        $target = $this->selectedBooking;

        // For multi-day, use day-1 anchor
        if ($target->is_part_of_group && $target->booking_group_id) {
            $target = Booking::where('booking_group_id', $target->booking_group_id)
                ->where('day_number', 1)
                ->ownedByUser(Auth::user())
                ->with('media')
                ->first();
        } else {
            // Re-verify ownership for single booking
            $target = Booking::where('id', $target->id)
                ->ownedByUser(Auth::user())
                ->with('media')
                ->first();
        }

        $this->photoTargetBooking = $target;
        return $target;
    }

    /**
     * Check if "before" photos can be uploaded for the selected booking.
     * Rule: status = confirmed AND now() < start_datetime
     */
    public function canUploadBefore(): bool
    {
        $target = $this->resolvePhotoTargetBooking();
        if (!$target) return false;

        return $target->status === Booking::STATUS_CONFIRMED
            && now()->lt($target->start_datetime);
    }

    /**
     * Check if "after" photos can be uploaded for the selected booking.
     * Rule: status = confirmed AND now() >= end_datetime (last day for multi-day)
     */
    public function canUploadAfter(): bool
    {
        $target = $this->resolvePhotoTargetBooking();
        if (!$target) return false;

        $endTime = $this->getAfterUploadEndTime();

        return $target->status === Booking::STATUS_CONFIRMED
            && now()->gte($endTime);
    }

    /**
     * Get the end_datetime used for after-upload timing.
     * For multi-day, returns the LAST day's end_datetime.
     */
    public function getAfterUploadEndTime()
    {
        $target = $this->resolvePhotoTargetBooking();
        if (!$target) return null;

        if ($target->is_part_of_group && $target->booking_group_id) {
            $lastDay = Booking::where('booking_group_id', $target->booking_group_id)
                ->orderBy('day_number', 'desc')
                ->first();
            if ($lastDay) {
                return $lastDay->end_datetime;
            }
        }

        return $target->end_datetime;
    }

    /**
     * Get existing before photos for the target booking.
     */
    public function getBeforePhotosProperty()
    {
        $target = $this->resolvePhotoTargetBooking();
        if (!$target) return collect();

        return $target->getMedia('booking_photos_before');
    }

    /**
     * Get existing after photos for the target booking.
     */
    public function getAfterPhotosProperty()
    {
        $target = $this->resolvePhotoTargetBooking();
        if (!$target) return collect();

        return $target->getMedia('booking_photos_after');
    }

    /**
     * Upload before photos.
     */
    public function uploadBeforePhotos()
    {
        $this->photoMessage = '';
        $this->photoError = '';

        // Security: dashboard + auth
        if (!$this->isDashboard || !Auth::check()) {
            $this->photoError = 'Unauthorized.';
            return;
        }

        $target = $this->resolvePhotoTargetBooking();
        if (!$target) {
            $this->photoError = 'Booking not found.';
            return;
        }

        // Timing check
        if (!$this->canUploadBefore()) {
            $this->photoError = 'Before photos can only be uploaded before the booking starts.';
            return;
        }

        // Validate files
        try {
            $this->validate([
                'newBeforePhotos' => 'required|array|min:1',
                'newBeforePhotos.*' => 'image|mimes:jpeg,jpg,png,webp|max:10240',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->photoError = collect($e->errors())->flatten()->first() ?? 'Invalid file(s). Please check format and size.';
            return;
        }

        // Count cap: existing + new <= 5
        $existingCount = $target->getMedia('booking_photos_before')->count();
        $newCount = count($this->newBeforePhotos);
        if ($existingCount + $newCount > 5) {
            $remaining = 5 - $existingCount;
            $this->photoError = $remaining <= 0
                ? 'Maximum 5 before photos already uploaded.'
                : "You can upload {$remaining} more before photo(s).";
            return;
        }

        // Save each file
        foreach ($this->newBeforePhotos as $photo) {
            $target->addMedia($photo->getRealPath())
                ->usingFileName($photo->hashName())
                ->toMediaCollection('booking_photos_before');
        }

        $this->newBeforePhotos = [];
        $this->photoTargetBooking = null; // Bust cache
        $this->selectedBooking = $this->selectedBooking->fresh();
        $this->photoMessage = 'Before photo(s) uploaded successfully!';
    }

    /**
     * Upload after photos.
     */
    public function uploadAfterPhotos()
    {
        $this->photoMessage = '';
        $this->photoError = '';

        // Security: dashboard + auth
        if (!$this->isDashboard || !Auth::check()) {
            $this->photoError = 'Unauthorized.';
            return;
        }

        $target = $this->resolvePhotoTargetBooking();
        if (!$target) {
            $this->photoError = 'Booking not found.';
            return;
        }

        // Timing check
        if (!$this->canUploadAfter()) {
            $this->photoError = 'After photos can only be uploaded after the booking ends.';
            return;
        }

        // Validate files
        try {
            $this->validate([
                'newAfterPhotos' => 'required|array|min:1',
                'newAfterPhotos.*' => 'image|mimes:jpeg,jpg,png,webp|max:10240',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->photoError = collect($e->errors())->flatten()->first() ?? 'Invalid file(s). Please check format and size.';
            return;
        }

        // Count cap: existing + new <= 5
        $existingCount = $target->getMedia('booking_photos_after')->count();
        $newCount = count($this->newAfterPhotos);
        if ($existingCount + $newCount > 5) {
            $remaining = 5 - $existingCount;
            $this->photoError = $remaining <= 0
                ? 'Maximum 5 after photos already uploaded.'
                : "You can upload {$remaining} more after photo(s).";
            return;
        }

        // Save each file
        foreach ($this->newAfterPhotos as $photo) {
            $target->addMedia($photo->getRealPath())
                ->usingFileName($photo->hashName())
                ->toMediaCollection('booking_photos_after');
        }

        $this->newAfterPhotos = [];
        $this->photoTargetBooking = null; // Bust cache
        $this->selectedBooking = $this->selectedBooking->fresh();
        $this->photoMessage = 'After photo(s) uploaded successfully!';
    }
}
