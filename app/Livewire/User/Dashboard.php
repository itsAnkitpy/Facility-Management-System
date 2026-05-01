<?php

namespace App\Livewire\User;

use App\Models\Registration;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * User Dashboard Component
 * Phase 3: Web App Pivot
 * 
 * Main dashboard for logged-in residents. Shows:
 * - Account status (pending/active/rejected)
 * - Quick actions (if active)
 * - Registration status
 */
class Dashboard extends Component
{
    public $user;
    public $registration;
    public $tenant;

    public function mount()
    {
        $this->user = Auth::user();
        // Use withTrashed so rejected users (soft-deleted registration) still see rejection banner
        $this->registration = Registration::withTrashed()
            ->where('user_id', $this->user->id)
            ->first();
        $this->tenant = app()->bound('currentTenant') ? app('currentTenant') : null;
    }

    /**
     * Check if user can access full features
     */
    public function canAccessFeatures(): bool
    {
        return $this->user->status === 'active';
    }

    /**
     * Get status display info
     */
    public function getStatusInfo(): array
    {
        return match ($this->user->status) {
            'pending' => [
                'color' => 'amber',
                'icon' => 'clock',
                'title' => 'Pending Approval',
                'message' => 'Your account is being reviewed by building management. You\'ll be notified once approved.',
            ],
            'active' => [
                'color' => 'green',
                'icon' => 'check-circle',
                'title' => 'Account Active',
                'message' => 'Your account is fully active. You can access all features.',
            ],
            'rejected' => [
                'color' => 'red',
                'icon' => 'x-circle',
                'title' => 'Application Rejected',
                'message' => $this->registration?->admin_remarks ?? 'Please contact building management for details.',
            ],
            'requires_reupload' => [
                'color' => 'blue',
                'icon' => 'upload',
                'title' => 'Additional Info Needed',
                'message' => $this->registration?->admin_remarks ?? 'Please update your registration with the requested information.',
            ],
            'inactive' => [
                'color' => 'gray',
                'icon' => 'ban',
                'title' => 'Account Inactive',
                'message' => 'Your account has been deactivated. Please contact management.',
            ],
            default => [
                'color' => 'gray',
                'icon' => 'question-mark-circle',
                'title' => 'Unknown Status',
                'message' => 'Please contact building management.',
            ],
        };
    }

    public function render()
    {
        return view('livewire.user.dashboard', [
            'statusInfo' => $this->getStatusInfo(),
            'canAccess' => $this->canAccessFeatures(),
        ])->layout('layouts.user', ['title' => 'Dashboard - ' . $this->tenant?->name]);
    }
}
