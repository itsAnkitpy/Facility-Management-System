<?php

namespace App\Livewire\User;

use Livewire\Component;

class UserBooking extends Component
{
    public function render()
    {
        $tenant = app()->bound('currentTenant') ? app('currentTenant') : null;

        return view('livewire.user.stub', [
            'title' => 'Book Amenity',
            'message' => 'Booking functionality coming soon.',
        ])->layout('layouts.user', ['title' => 'Book Amenity - ' . $tenant?->name]);
    }
}
