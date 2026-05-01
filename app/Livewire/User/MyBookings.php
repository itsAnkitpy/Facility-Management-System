<?php

namespace App\Livewire\User;

use Livewire\Component;

class MyBookings extends Component
{
    public function render()
    {
        $tenant = app()->bound('currentTenant') ? app('currentTenant') : null;

        return view('livewire.user.stub', [
            'title' => 'My Bookings',
            'message' => 'Your bookings list coming soon.',
        ])->layout('layouts.user', ['title' => 'My Bookings - ' . $tenant?->name]);
    }
}
