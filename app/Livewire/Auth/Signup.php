<?php

namespace App\Livewire\Auth;

use App\Models\Registration;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Web App Signup Component
 * Phase 3: Creates User + Registration together (dual-create pattern)
 *
 * Single-form flow: all fields on one page → Submit → Login → Dashboard
 */
class Signup extends Component
{
    use WithFileUploads;

    // Form data
    public string $userType = '';
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $password = '';
    public string $passwordConfirmation = '';
    public string $unitNumber = '';
    public ?bool $hasInsurance = null;
    public ?string $selectedSiteId = null;

    // Address fields (auto-filled by Google Places Autocomplete)
    public string $address = '';
    public string $city = '';
    public string $province = '';
    public string $country = '';
    public string $postalCode = '';

    // Context
    public $sites = [];
    public $tenant;
    public string $errorMessage = '';
    public bool $isSubmitting = false;

    protected function rules()
    {
        return [
            'userType' => 'required|in:owner,tenant',
            'name' => 'required|min:2|max:255',
            'email' => 'required|email|max:255|unique:tenant.users,email',
            'phone' => 'required|min:10|max:20',
            'password' => 'required|min:8',
            'passwordConfirmation' => 'required|same:password',
            'unitNumber' => 'required|max:50',
            'selectedSiteId' => 'required|exists:tenant.sites,id',
            'hasInsurance' => 'required|boolean',
            'address' => 'nullable|max:255',
            'city' => 'nullable|max:100',
            'province' => 'nullable|max:100',
            'country' => 'nullable|max:100',
            'postalCode' => 'nullable|max:20',
        ];
    }

    protected $messages = [
        'userType.required' => 'Please select if you are an Owner or Tenant.',
        'name.required' => 'Please enter your full name.',
        'email.required' => 'Please enter your email address.',
        'email.email' => 'Please enter a valid email address.',
        'email.unique' => 'An account with this email already exists. Please login instead.',
        'phone.required' => 'Please enter your phone number.',
        'password.required' => 'Please create a password.',
        'password.min' => 'Password must be at least 8 characters.',
        'passwordConfirmation.required' => 'Please confirm your password.',
        'passwordConfirmation.same' => 'Passwords do not match.',
        'unitNumber.required' => 'Please enter your unit number.',
        'hasInsurance.required' => 'Please indicate whether you have insurance.',
        'selectedSiteId.required' => 'Please select a building.',
    ];

    public function mount()
    {
        if (!app()->bound('currentTenant') || !app('currentTenant')) {
            abort(404, 'Tenant context required');
        }

        $this->tenant = app('currentTenant');
        $this->sites = Site::select('id', 'name', 'address')->orderBy('name')->get();

        // If only one site, auto-select it
        if ($this->sites->count() === 1) {
            $this->selectedSiteId = (string) $this->sites->first()->id;
        }
    }

    /**
     * Select user type (Owner/Tenant toggle)
     */
    public function selectType(string $type)
    {
        $this->userType = $type;
    }


    /**
     * Submit signup — validate all fields + create User + Registration
     */
    public function submitSignup()
    {
        if ($this->isSubmitting)
            return;
        $this->isSubmitting = true;
        $this->errorMessage = '';

        $this->validate();

        try {
            DB::transaction(function () {
                // 1. Create User (no Spatie roles = resident)
                $user = User::create([
                    'name' => $this->name,
                    'email' => $this->email,
                    'phone' => $this->phone,
                    'password' => Hash::make($this->password),
                    'user_type' => $this->userType,
                    'site_id' => $this->selectedSiteId,
                    'unit_number' => $this->unitNumber,
                    'status' => 'pending',  // Pending until admin approves
                ]);

                // 2. Create linked Registration for admin review
                $registration = Registration::create([
                    'user_id' => $user->id,
                    'registration_category' => 'existing',  // Web signup = existing flow
                    'user_type' => $this->userType,
                    'name' => $this->name,
                    'email' => $this->email,
                    'phone' => $this->phone,
                    'site_id' => $this->selectedSiteId,
                    'unit_number' => $this->unitNumber,
                    'has_insurance' => $this->hasInsurance,
                    'address' => $this->address ?: null,
                    'city' => $this->city ?: null,
                    'province' => $this->province ?: null,
                    'country' => $this->country ?: null,
                    'postal_code' => $this->postalCode ?: null,
                    'status' => Registration::STATUS_PENDING,
                ]);

                \Log::info('Phase 3 Signup: User + Registration created', [
                    'user_id' => $user->id,
                    'registration_id' => $registration->id,
                    'public_id' => $registration->public_id,
                ]);

                // 3. Send confirmation email
                try {
                    \Mail::to($this->email)->send(new \App\Mail\RegistrationSubmittedMail($registration));
                } catch (\Exception $e) {
                    \Log::warning('Signup email failed', ['error' => $e->getMessage()]);
                }

                // 4. Log the user in immediately
                Auth::login($user);
            });

            // 5. Redirect to dashboard
            return redirect()->route('user.dashboard')
                ->with('success', 'Account created! Your registration is pending approval.');

        } catch (\Illuminate\Database\QueryException $e) {
            if (str_contains($e->getMessage(), 'users_email_unique') || str_contains($e->getMessage(), 'Duplicate')) {
                $this->errorMessage = 'An account with this email already exists. Please login instead.';
            } else {
                $this->errorMessage = 'An error occurred. Please try again.';
            }
            \Log::error('Signup failed', [
                'error' => $e->getMessage(),
                'email' => $this->email,
            ]);
        } catch (\Exception $e) {
            $this->errorMessage = 'An error occurred. Please try again.';
            \Log::error('Signup failed', [
                'error' => $e->getMessage(),
                'email' => $this->email,
            ]);
        }

        $this->isSubmitting = false;
    }

    public function render()
    {
        return view('livewire.auth.signup')
            ->layout('layouts.user', ['title' => 'Sign Up - ' . $this->tenant?->name]);
    }
}
