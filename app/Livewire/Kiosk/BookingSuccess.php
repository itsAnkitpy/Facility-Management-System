<?php

namespace App\Livewire\Kiosk;

use App\Livewire\Concerns\DetectsBookingContext;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\Locked;

class BookingSuccess extends Component
{
    use DetectsBookingContext;

    public $booking;
    public $groupBookings = null; // All bookings in the group (for multi-day)
    public bool $isMultiDay = false;

    // Cache context
    #[Locked]
    public bool $isDashboard = false;

    public function mount($publicId, string $context = 'kiosk')
    {
        // Resolve and cache context from route defaults (fail-fast on invalid)
        $this->isDashboard = $this->resolveContext($context);

        // F3: Ownership-scoped booking lookup in dashboard context
        $query = Booking::where('public_id', $publicId);
        if ($this->isDashboard) {
            $query->ownedByUser(Auth::user());
        }
        $this->booking = $query->first();

        // Redirect home if booking not found (or ownership violation)
        if (!$this->booking) {
            if ($this->isDashboard) {
                \Log::warning('F3: Booking ownership violation in BookingSuccess', [
                    'user_id' => Auth::id(),
                    'attempted_public_id' => $publicId,
                    'ip' => request()->ip(),
                ]);
                return redirect()->route('user.my-bookings')
                    ->with('error', 'Booking not found.');
            }
            return redirect()->route('kiosk.home');
        }

        // Check if this is part of a multi-day booking
        if ($this->booking->is_part_of_group && $this->booking->booking_group_id) {
            $this->isMultiDay = true;
            // F3: Group fetch scoped in dashboard context
            $groupQuery = Booking::where('booking_group_id', $this->booking->booking_group_id)
                ->orderBy('day_number');
            if ($this->isDashboard) {
                $groupQuery->ownedByUser(Auth::user());
            }
            $this->groupBookings = $groupQuery->get();
        }
    }

    public function bookAnother()
    {
        // Clear session
        session()->forget(['kiosk_booking', 'kiosk_verified_email']);

        // Context-aware redirect
        if ($this->isDashboard) {
            return redirect()->route('user.booking');
        }
        return redirect()->route('kiosk.home');
    }

    public function render()
    {
        $layout = $this->isDashboard ? 'layouts.user' : 'layouts.kiosk';

        return view('livewire.kiosk.booking-success', [
            'isDashboard' => $this->isDashboard,
        ])->layout($layout, ['showBack' => false]);
    }
}
