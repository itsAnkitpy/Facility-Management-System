<div class="fade-in">
    {{-- Step Progress Indicator (5 steps) --}}
    <div class="mb-8">
        <div class="flex items-center justify-center space-x-1 sm:space-x-2">
            @foreach([1 => 'Find', 2 => 'Verify', 3 => 'Edit', 4 => 'Docs', 5 => 'Submit'] as $num => $label)
                <div class="flex items-center">
                    <div class="flex flex-col items-center">
                        <div
                            class="w-8 h-8 sm:w-10 sm:h-10 rounded-full flex items-center justify-center text-xs sm:text-sm font-semibold transition-all duration-300
                                        {{ $step > $num ? 'bg-emerald-500 text-white' : ($step === $num ? 'bg-emerald-500 text-white ring-4 ring-emerald-200' : 'bg-gray-200 text-gray-500') }}">
                            @if($step > $num)
                                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            @else
                                {{ $num }}
                            @endif
                        </div>
                        <span
                            class="text-xs mt-1 hidden sm:block {{ $step >= $num ? 'text-emerald-600 font-medium' : 'text-gray-400' }}">{{ $label }}</span>
                    </div>
                    @if($num < 5)
                        <div class="w-6 sm:w-10 h-0.5 mx-0.5 sm:mx-1 {{ $step > $num ? 'bg-emerald-500' : 'bg-gray-200' }}">
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Error Message --}}
    @if($errorMessage)
        <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 flex items-center space-x-2">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ $errorMessage }}</span>
        </div>
    @endif

    {{-- Step 1: Find Registration --}}
    @if($step === 1)
        <div class="max-w-md mx-auto text-center">
            <div
                class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-emerald-400 to-teal-500 rounded-full mb-6">
                <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            <h2 class="text-2xl font-bold text-gray-900 mb-2">Update Registration</h2>
            <p class="text-gray-600 mb-8">Enter your registration ID to update your information or documents</p>

            <form wire:submit.prevent="findRegistration" class="space-y-6">
                <div>
                    <label for="registrationId" class="block text-sm font-medium text-gray-700 mb-2">Registration ID</label>
                    <input type="text" id="registrationId" wire:model="registrationId"
                        class="w-full px-4 py-4 text-center text-xl font-mono uppercase tracking-wider border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                        placeholder="REG-0001" autofocus>
                </div>

                <button type="submit"
                    class="w-full px-8 py-3 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-semibold rounded-xl hover:from-emerald-600 hover:to-teal-600 transition-all shadow-lg shadow-emerald-500/25">
                    Find My Registration
                </button>
            </form>

            <p class="mt-6 text-sm text-gray-500">
                Your registration ID was sent to your email when you registered
            </p>
        </div>
    @endif

    {{-- Step 2: Verify OTP --}}
    @if($step === 2)
        <div class="max-w-md mx-auto text-center">
            {{-- Show admin remarks if any --}}
            @if($adminRemarks)
                <div class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-xl text-left">
                    <div class="flex items-start space-x-3">
                        <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <div>
                            <h4 class="font-semibold text-amber-800">Admin Feedback:</h4>
                            <p class="text-sm text-amber-700 mt-1">{{ $adminRemarks }}</p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Dynamic Icon based on channel --}}
            <div
                class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-emerald-400 to-teal-500 rounded-full mb-6">
                @if($otpChannel === 'sms')
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                @else
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                @endif
            </div>

            <h2 class="text-2xl font-bold text-gray-900 mb-2">Verify Your Identity</h2>
            <p class="text-gray-600 mb-2">Registration: <span
                    class="font-mono font-semibold">{{ $registration?->public_id }}</span></p>

            @if(!$otpSent)
                <p class="text-gray-600 mb-6">How would you like to receive your verification code?</p>

                {{-- Channel Selection Cards --}}
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <button wire:click="$set('otpChannel', 'email')" type="button"
                        class="p-4 rounded-xl border-2 transition-all text-left
                                    {{ $otpChannel === 'email' ? 'border-emerald-500 bg-emerald-50' : 'border-gray-200 bg-white hover:border-gray-300' }}">
                        <div class="flex items-center space-x-3">
                            <div
                                class="w-10 h-10 rounded-full flex items-center justify-center {{ $otpChannel === 'email' ? 'bg-emerald-500 text-white' : 'bg-gray-100 text-gray-500' }}">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900">Email</p>
                                <p class="text-xs text-gray-500 truncate max-w-[100px]">{{ $email }}</p>
                            </div>
                        </div>
                    </button>

                    <button wire:click="$set('otpChannel', 'sms')" type="button"
                        class="p-4 rounded-xl border-2 transition-all text-left
                                    {{ $otpChannel === 'sms' ? 'border-emerald-500 bg-emerald-50' : 'border-gray-200 bg-white hover:border-gray-300' }}">
                        <div class="flex items-center space-x-3">
                            <div
                                class="w-10 h-10 rounded-full flex items-center justify-center {{ $otpChannel === 'sms' ? 'bg-emerald-500 text-white' : 'bg-gray-100 text-gray-500' }}">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900">SMS</p>
                                <p class="text-xs text-gray-500 truncate max-w-[100px]">{{ $registrationPhone }}</p>
                            </div>
                        </div>
                    </button>
                </div>

                {{-- SMS Error Message --}}
                @if($smsError)
                    <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">
                        {{ $smsError }}
                    </div>
                @endif

                {{-- Email Fallback Suggestion --}}
                @if($showEmailFallback)
                    <div class="mb-4 p-3 bg-amber-50 border border-amber-200 rounded-xl">
                        <div class="flex items-start space-x-2">
                            <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div>
                                <p class="text-amber-800 text-sm font-medium">SMS not available</p>
                                <button wire:click="switchToEmail"
                                    class="text-emerald-600 text-sm underline hover:text-emerald-800 mt-1">
                                    Switch to email verification →
                                </button>
                            </div>
                        </div>
                    </div>
                @endif

                <button wire:click="sendOtp"
                    class="w-full px-8 py-3 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-semibold rounded-xl hover:from-emerald-600 hover:to-teal-600 transition-all shadow-lg shadow-emerald-500/25">
                    <span wire:loading.remove wire:target="sendOtp">Send Verification Code</span>
                    <span wire:loading wire:target="sendOtp">Sending...</span>
                </button>
            @else
                <p class="text-gray-600 mb-6">Enter the 6-digit code sent to <span
                        class="font-medium text-emerald-600">{{ $otpChannel === 'sms' ? $registrationPhone : $email }}</span>
                </p>

                @if(session('otpResent'))
                    <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-700 text-sm">
                        {{ session('otpResent') }}
                    </div>
                @endif

                <form wire:submit.prevent="verifyOtp" class="space-y-6">
                    <div>
                        <input type="text" wire:model="otpCode" maxlength="6"
                            class="w-full px-4 py-4 text-center text-2xl font-mono tracking-widest border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                            placeholder="000000" autofocus>
                        @error('otpCode') <span class="text-red-500 text-sm mt-2 block">{{ $message }}</span> @enderror
                    </div>

                    <button type="submit"
                        class="w-full px-8 py-3 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-semibold rounded-xl hover:from-emerald-600 hover:to-teal-600 transition-all shadow-lg shadow-emerald-500/25">
                        <span wire:loading.remove wire:target="verifyOtp">Verify Code</span>
                        <span wire:loading wire:target="verifyOtp">Verifying...</span>
                    </button>
                </form>

                <div class="mt-6">
                    <p class="text-gray-500 text-sm">
                        Didn't receive the code?
                        <button wire:click="resendOtp" class="text-emerald-600 hover:text-emerald-700 font-medium">
                            Resend Code
                        </button>
                        @if($otpChannel === 'sms')
                            <span class="mx-1">or</span>
                            <button wire:click="switchToEmail" class="text-emerald-600 hover:text-emerald-700 font-medium">
                                Try Email
                            </button>
                        @endif
                    </p>
                </div>
            @endif

            <div class="mt-4">
                <button wire:click="goBack" class="text-gray-500 hover:text-gray-700 text-sm">
                    ← Use different registration ID
                </button>
            </div>
        </div>
    @endif

    {{-- Step 3: Edit Information --}}
    @if($step === 3)
        <div class="max-w-xl mx-auto">
            <div class="text-center mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Update Your Information</h2>
                <p class="text-gray-600">Edit the fields below. Email and registration type cannot be changed.</p>
            </div>

            <form wire:submit.prevent="submitInfo" class="space-y-6">
                {{-- Read-only fields --}}
                <div class="bg-gray-50 rounded-xl p-4 space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Registration ID</span>
                        <span class="font-mono font-medium">{{ $registration->public_id }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Type</span>
                        <span class="font-medium capitalize">{{ $registration->user_type }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Email</span>
                        <span class="font-medium">{{ $registration->email }}</span>
                    </div>
                </div>

                {{-- Editable fields --}}
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                    <input type="text" id="name" wire:model="name"
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                        placeholder="Enter your full name">
                    @error('name') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone Number *</label>
                    <input type="tel" id="phone" wire:model="phone"
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                        placeholder="+1 (555) 123-4567">
                    @error('phone') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="unitNumber" class="block text-sm font-medium text-gray-700 mb-2">Unit Number *</label>
                    <input type="text" id="unitNumber" wire:model="unitNumber"
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                        placeholder="e.g. 302, A-15">
                    @error('unitNumber') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="fobNumber" class="block text-sm font-medium text-gray-700 mb-2">Fob Number</label>
                    <input type="text" id="fobNumber" wire:model="fobNumber"
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                        placeholder="Enter your fob number (optional)">
                </div>

                <div>
                    <label for="intercomCode" class="block text-sm font-medium text-gray-700 mb-2">Intercom Code</label>
                    <input type="text" id="intercomCode" wire:model="intercomCode"
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                        placeholder="Enter your intercom code (optional)">
                </div>

                <div class="flex items-center justify-between pt-4">
                    <button type="button" wire:click="goBack"
                        class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                        ← Back
                    </button>
                    <button type="submit"
                        class="px-8 py-3 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-semibold rounded-xl hover:from-emerald-600 hover:to-teal-600 transition-all shadow-lg shadow-emerald-500/25">
                        Continue →
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Step 4: Update Documents --}}
    @if($step === 4)
        <div class="max-w-xl mx-auto">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-emerald-100 rounded-full mb-4">
                    <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Update Documents</h2>
                <p class="text-gray-600">Upload new documents to replace existing ones (optional)</p>
            </div>

            <div class="space-y-6">
                {{-- Form K --}}
                <div class="bg-white border border-gray-200 rounded-xl p-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Form K
                        @if($existingFormK)
                            <span class="text-emerald-600 text-xs ml-2">✓ Current: {{ $existingFormK }}</span>
                        @endif
                    </label>
                    @if($formK)
                        <div class="flex items-center justify-between p-3 bg-emerald-50 border border-emerald-200 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $formK->getClientOriginalName() }}</p>
                                    <p class="text-xs text-gray-500">New file (will replace existing)</p>
                                </div>
                            </div>
                            <button type="button" wire:click="removeDocument('formK')" class="text-red-500 hover:text-red-700">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    @else
                        <label
                            class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-emerald-400 hover:bg-emerald-50/50 transition-all">
                            <input type="file" wire:model="formK" class="hidden" accept=".pdf,.jpg,.jpeg,.png">
                            <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            <span
                                class="text-sm text-gray-500">{{ $existingFormK ? 'Click to replace' : 'Click to upload' }}</span>
                        </label>
                    @endif
                </div>

                {{-- Insurance --}}
                <div class="bg-white border border-gray-200 rounded-xl p-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Insurance Certificate
                        @if($existingInsurance)
                            <span class="text-emerald-600 text-xs ml-2">✓ Current: {{ $existingInsurance }}</span>
                        @endif
                    </label>
                    @if($insurance)
                        <div class="flex items-center justify-between p-3 bg-emerald-50 border border-emerald-200 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $insurance->getClientOriginalName() }}</p>
                                    <p class="text-xs text-gray-500">New file (will replace existing)</p>
                                </div>
                            </div>
                            <button type="button" wire:click="removeDocument('insurance')"
                                class="text-red-500 hover:text-red-700">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    @else
                        <label
                            class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-emerald-400 hover:bg-emerald-50/50 transition-all">
                            <input type="file" wire:model="insurance" class="hidden" accept=".pdf,.jpg,.jpeg,.png">
                            <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            <span
                                class="text-sm text-gray-500">{{ $existingInsurance ? 'Click to replace' : 'Click to upload' }}</span>
                        </label>
                    @endif
                </div>

                {{-- Strata Form --}}
                <div class="bg-white border border-gray-200 rounded-xl p-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Strata Form
                        @if($existingStrataForm)
                            <span class="text-emerald-600 text-xs ml-2">✓ Current: {{ $existingStrataForm }}</span>
                        @endif
                    </label>
                    @if($strataForm)
                        <div class="flex items-center justify-between p-3 bg-emerald-50 border border-emerald-200 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $strataForm->getClientOriginalName() }}</p>
                                    <p class="text-xs text-gray-500">New file (will replace existing)</p>
                                </div>
                            </div>
                            <button type="button" wire:click="removeDocument('strataForm')"
                                class="text-red-500 hover:text-red-700">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    @else
                        <label
                            class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-emerald-400 hover:bg-emerald-50/50 transition-all">
                            <input type="file" wire:model="strataForm" class="hidden" accept=".pdf,.jpg,.jpeg,.png">
                            <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            <span
                                class="text-sm text-gray-500">{{ $existingStrataForm ? 'Click to replace' : 'Click to upload' }}</span>
                        </label>
                    @endif
                </div>
            </div>

            <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mt-6">
                <div class="flex items-start space-x-3">
                    <svg class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <p class="text-sm text-blue-800">
                            <strong>Note:</strong> Only upload new files if you want to replace existing documents.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between pt-6">
                <button type="button" wire:click="goBack"
                    class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                    ← Back
                </button>
                <button type="button" wire:click="submitDocuments"
                    class="px-8 py-3 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-semibold rounded-xl hover:from-emerald-600 hover:to-teal-600 transition-all shadow-lg shadow-emerald-500/25">
                    Continue →
                </button>
            </div>
        </div>
    @endif

    {{-- Step 5: Review & Submit --}}
    @if($step === 5)
        <div class="max-w-xl mx-auto">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-emerald-100 rounded-full mb-4">
                    <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Review Changes</h2>
                <p class="text-gray-600">Confirm your updated information before submitting</p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden mb-6">
                <div class="p-4 bg-gray-50 border-b border-gray-200">
                    <h3 class="font-semibold text-gray-900">Updated Information</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div class="flex justify-between items-center py-2 border-b border-gray-100">
                        <span class="text-gray-600">Registration ID</span>
                        <span class="font-mono font-medium text-gray-900">{{ $registration->public_id }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-gray-100">
                        <span class="text-gray-600">Type</span>
                        <span class="font-medium text-gray-900 capitalize">{{ $registration->user_type }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-gray-100">
                        <span class="text-gray-600">Name</span>
                        <span class="font-medium text-gray-900">{{ $name }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-gray-100">
                        <span class="text-gray-600">Email</span>
                        <span class="font-medium text-gray-900">{{ $registration->email }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-gray-100">
                        <span class="text-gray-600">Phone</span>
                        <span class="font-medium text-gray-900">{{ $phone }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-b border-gray-100">
                        <span class="text-gray-600">Unit Number</span>
                        <span class="font-medium text-gray-900">{{ $unitNumber }}</span>
                    </div>
                    @if($fobNumber)
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-gray-600">Fob Number</span>
                            <span class="font-medium text-gray-900">{{ $fobNumber }}</span>
                        </div>
                    @endif
                    @if($intercomCode)
                        <div class="flex justify-between items-center py-2">
                            <span class="text-gray-600">Intercom Code</span>
                            <span class="font-medium text-gray-900">{{ $intercomCode }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Document Changes Summary --}}
            <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden mb-6">
                <div class="p-4 bg-gray-50 border-b border-gray-200">
                    <h3 class="font-semibold text-gray-900">Documents</h3>
                </div>
                <div class="p-6 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Form K</span>
                        @if($formK)
                            <span class="text-emerald-600 text-sm font-medium">📄 New:
                                {{ $formK->getClientOriginalName() }}</span>
                        @elseif($existingFormK)
                            <span class="text-gray-500 text-sm">{{ $existingFormK }} (unchanged)</span>
                        @else
                            <span class="text-gray-400 text-sm">Not uploaded</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Insurance</span>
                        @if($insurance)
                            <span class="text-emerald-600 text-sm font-medium">📄 New:
                                {{ $insurance->getClientOriginalName() }}</span>
                        @elseif($existingInsurance)
                            <span class="text-gray-500 text-sm">{{ $existingInsurance }} (unchanged)</span>
                        @else
                            <span class="text-gray-400 text-sm">Not uploaded</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Strata Form</span>
                        @if($strataForm)
                            <span class="text-emerald-600 text-sm font-medium">📄 New:
                                {{ $strataForm->getClientOriginalName() }}</span>
                        @elseif($existingStrataForm)
                            <span class="text-gray-500 text-sm">{{ $existingStrataForm }} (unchanged)</span>
                        @else
                            <span class="text-gray-400 text-sm">Not uploaded</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6">
                <div class="flex items-start space-x-3">
                    <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <p class="text-sm text-amber-800">
                            <strong>Note:</strong> Your registration will be re-submitted for admin review.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between">
                <button wire:click="goBack"
                    class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                    ← Back
                </button>
                <button wire:click="submitUpdate"
                    class="px-8 py-3 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-semibold rounded-xl hover:from-emerald-600 hover:to-teal-600 transition-all shadow-lg shadow-emerald-500/25">
                    Submit Update
                </button>
            </div>
        </div>
    @endif
</div>