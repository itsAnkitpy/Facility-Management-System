<?php

namespace App\Livewire\User;

use Livewire\Component;

class UserIssues extends Component
{
    public function render()
    {
        $tenant = app()->bound('currentTenant') ? app('currentTenant') : null;

        return view('livewire.user.stub', [
            'title' => 'Report Issue',
            'message' => 'Issue reporting coming soon.',
        ])->layout('layouts.user', ['title' => 'Report Issue - ' . $tenant?->name]);
    }
}
