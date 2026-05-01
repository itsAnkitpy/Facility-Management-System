<?php

namespace App\Livewire\User;

use App\Models\ServiceRequest;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * My Requests — Resident Dashboard
 *
 * Unified list of all service requests submitted by the authenticated user.
 * Ownership-scoped: user only sees their own requests.
 */
class MyRequests extends Component
{
    public $requests = [];
    public $tenant;

    public function mount()
    {
        $user = Auth::user();
        $this->tenant = app()->bound('currentTenant') ? app('currentTenant') : null;

        $this->requests = ServiceRequest::ownedByUser($user)
            ->orderByDesc('created_at')
            ->get();
    }

    public function render()
    {
        return view('livewire.user.my-requests')
            ->layout('layouts.user', ['title' => 'My Requests - ' . $this->tenant?->name]);
    }
}
