<?php

namespace App\Livewire\Kiosk;

use App\Models\Registration;
use Livewire\Component;

class ResidentRegistrationSuccess extends Component
{
    public $registrationId;
    public $registration;

    public function mount($id)
    {
        $this->registrationId = $id;
        $this->registration = Registration::where('public_id', $id)->first();

        if (!$this->registration) {
            return redirect()->route('kiosk.home');
        }
    }

    public function goHome()
    {
        return redirect()->route('kiosk.home');
    }

    public function render()
    {
        return view('livewire.kiosk.resident-registration-success')
            ->layout('layouts.kiosk', ['title' => 'Registration Submitted']);
    }
}
