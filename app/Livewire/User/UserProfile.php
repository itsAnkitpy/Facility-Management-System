<?php

namespace App\Livewire\User;

use Livewire\Component;

class UserProfile extends Component
{
    public function render()
    {
        $tenant = app()->bound('currentTenant') ? app('currentTenant') : null;

        return view('livewire.user.stub', [
            'title' => 'Profile',
            'message' => 'Profile management coming soon.',
        ])->layout('layouts.user', ['title' => 'Profile - ' . $tenant?->name]);
    }
}
