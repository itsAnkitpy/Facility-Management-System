<div class="fade-in">
    {{-- CATEGORY SELECTION (First screen - before any steps) --}}
    @if(!$registrationCategory)
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-emerald-400 to-teal-500 rounded-full mb-4">
                <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">Resident Registration</h2>
            <p class="text-gray-600">Welcome to {{ $siteName }}! Please select your registration type.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-2xl mx-auto">
            {{-- Existing Resident --}}
            <button wire:click="selectCategory('existing')"
                class="group p-8 bg-white rounded-2xl border-2 border-gray-200 hover:border-emerald-400 hover:shadow-lg transition-all duration-300">
                <div class="flex flex-col items-center text-center">
                    <div class="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mb-4 group-hover:bg-emerald-200 transition-colors">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Existing Resident</h3>
                    <p class="text-sm text-gray-500">I already live here and want to register my information</p>
                </div>
            </button>

            {{-- New Resident --}}
            <button wire:click="selectCategory('new')"
                class="group p-8 bg-white rounded-2xl border-2 border-gray-200 hover:border-teal-400 hover:shadow-lg transition-all duration-300">
                <div class="flex flex-col items-center text-center">
                    <div class="w-16 h-16 bg-teal-100 rounded-full flex items-center justify-center mb-4 group-hover:bg-teal-200 transition-colors">
                        <svg class="w-8 h-8 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">New Resident</h3>
                    <p class="text-sm text-gray-500">I'm moving in soon and want to register</p>
                </div>
            </button>
        </div>
    @else
        {{-- Step Progress Indicator --}}
        <div class="mb-8">
            <div class="flex items-center justify-center space-x-1 sm:space-x-2">
                @foreach($this->getStepLabels() as $num => $label)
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
                            <span class="text-xs mt-1 hidden sm:block {{ $step >= $num ? 'text-emerald-600 font-medium' : 'text-gray-400' }}">{{ $label }}</span>
                        </div>
                        @if($num < $this->getTotalSteps())
                            <div class="w-4 sm:w-8 h-0.5 mx-0.5 sm:mx-1 {{ $step > $num ? 'bg-emerald-500' : 'bg-gray-200' }}"></div>
                        @endif
                    </div>
                @endforeach
            </div>
            {{-- Category Badge --}}
            <div class="text-center mt-4">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium {{ $this->isNewResident() ? 'bg-teal-100 text-teal-800' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ $this->isNewResident() ? '📦 New Resident' : '🏠 Existing Resident' }}
                </span>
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

        {{-- STEP 1: Select User Type (Both) --}}
        @if($step === 1)
            <div class="text-center mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-2">What's your role?</h2>
                <p class="text-gray-600">Are you registering as an owner or tenant?</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-2xl mx-auto">
                <button wire:click="selectType('owner')"
                    class="group p-8 bg-white rounded-2xl border-2 border-gray-200 hover:border-emerald-400 hover:shadow-lg transition-all duration-300">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mb-4 group-hover:bg-emerald-200 transition-colors">
                            <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 mb-2">Owner</h3>
                        <p class="text-sm text-gray-500">I own a unit in this property</p>
                    </div>
                </button>

                <button wire:click="selectType('tenant')"
                    class="group p-8 bg-white rounded-2xl border-2 border-gray-200 hover:border-teal-400 hover:shadow-lg transition-all duration-300">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-16 h-16 bg-teal-100 rounded-full flex items-center justify-center mb-4 group-hover:bg-teal-200 transition-colors">
                            <svg class="w-8 h-8 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 mb-2">Tenant</h3>
                        <p class="text-sm text-gray-500">I'm renting a unit in this property</p>
                    </div>
                </button>
            </div>

            <div class="text-center mt-6">
                <button wire:click="goBackToCategory" class="text-gray-500 hover:text-gray-700 text-sm">
                    ← Change registration type
                </button>
            </div>
        @endif

        {{-- STEP 2: Personal Information (Both) --}}
        @if($step === 2)
            <div class="max-w-xl mx-auto">
                <div class="text-center mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Personal Information</h2>
                    <p class="text-gray-600">Please enter your contact details</p>
                </div>

                <form wire:submit.prevent="submitInfo" class="space-y-6">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                        <input type="text" id="name" wire:model="name"
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                            placeholder="Enter your full name">
                        @error('name') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                        <input type="email" id="email" wire:model="email"
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                            placeholder="your.email@example.com">
                        @error('email') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone Number *</label>
                        <input type="tel" id="phone" wire:model="phone"
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                            placeholder="+1 (555) 123-4567">
                        @error('phone') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    {{-- Unit Number (only for existing residents) --}}
                    @if($this->isExistingResident())
                        <div>
                            <label for="unitNumber" class="block text-sm font-medium text-gray-700 mb-2">Unit Number *</label>
                            <input type="text" id="unitNumber" wire:model="unitNumber"
                                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                                placeholder="e.g. 302, A-15">
                            @error('unitNumber') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                        </div>
                    @endif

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

        {{-- STEP 3: OTP Verification (Both) --}}
        @if($step === 3)
            <div class="max-w-md mx-auto text-center">
                {{-- Dynamic Icon based on selected channel --}}
                <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-emerald-400 to-teal-500 rounded-full mb-6">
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

                {{-- Before OTP is sent: let user choose channel --}}
                @if(!$otpSent)
                    <p class="text-gray-600 mb-6">How would you like to receive your verification code?</p>

                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <button wire:click="$set('otpChannel', 'email')" type="button"
                            class="p-4 rounded-xl border-2 transition-all text-left {{ $otpChannel === 'email' ? 'border-emerald-500 bg-emerald-50' : 'border-gray-200 bg-white hover:border-gray-300' }}">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center {{ $otpChannel === 'email' ? 'bg-emerald-500 text-white' : 'bg-gray-100 text-gray-500' }}">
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
                            class="p-4 rounded-xl border-2 transition-all text-left {{ $otpChannel === 'sms' ? 'border-emerald-500 bg-emerald-50' : 'border-gray-200 bg-white hover:border-gray-300' }}">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center {{ $otpChannel === 'sms' ? 'bg-emerald-500 text-white' : 'bg-gray-100 text-gray-500' }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900">SMS</p>
                                    <p class="text-xs text-gray-500 truncate max-w-[100px]">{{ $phone }}</p>
                                </div>
                            </div>
                        </button>
                    </div>

                    @if($smsError)
                        <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">
                            {{ $smsError }}
                        </div>
                    @endif

                    @if($showEmailFallback)
                        <div class="mb-4 p-3 bg-amber-50 border border-amber-200 rounded-xl">
                            <div class="flex items-start space-x-2">
                                <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <div>
                                    <p class="text-amber-800 text-sm font-medium">SMS not available</p>
                                    <button wire:click="switchToEmail" class="text-emerald-600 text-sm underline hover:text-emerald-800 mt-1">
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

                    <div class="mt-4">
                        <button wire:click="goBack" class="text-gray-500 hover:text-gray-700 text-sm">
                            ← Back to personal information
                        </button>
                    </div>
                @else
                    <p class="text-gray-600 mb-8">
                        We've sent a 6-digit code to
                        <span class="font-medium text-emerald-600">{{ $otpChannel === 'sms' ? $phone : $email }}</span>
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

                    <div class="mt-4">
                        <button wire:click="goBack" class="text-gray-500 hover:text-gray-700 text-sm">
                            ← Change {{ $otpChannel === 'sms' ? 'phone number' : 'email address' }}
                        </button>
                    </div>
                @endif
            </div>
        @endif

        {{-- STEP 4 (EXISTING): Access Information --}}
        @if($step === 4 && $this->isExistingResident())
            <div class="max-w-xl mx-auto">
                <div class="text-center mb-8">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-emerald-100 rounded-full mb-4">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Access Information</h2>
                    <p class="text-gray-600">This information is optional and can be added later</p>
                </div>

                <form wire:submit.prevent="submitAccessInfo" class="space-y-6">
                    <div>
                        <label for="fobNumber" class="block text-sm font-medium text-gray-700 mb-2">Fob Number</label>
                        <input type="text" id="fobNumber" wire:model="fobNumber"
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                            placeholder="Enter your fob number">
                        @error('fobNumber') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="intercomCode" class="block text-sm font-medium text-gray-700 mb-2">Intercom Code</label>
                        <input type="text" id="intercomCode" wire:model="intercomCode"
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
                            placeholder="Enter your intercom code">
                        @error('intercomCode') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex items-center justify-between pt-4">
                        <button type="button" wire:click="skipAccessInfo"
                            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                            Skip for now
                        </button>
                        <button type="submit"
                            class="px-8 py-3 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-semibold rounded-xl hover:from-emerald-600 hover:to-teal-600 transition-all shadow-lg shadow-emerald-500/25">
                            Continue →
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- STEP 4 (NEW): Address --}}
        @if($step === 4 && $this->isNewResident())
            <div class="max-w-xl mx-auto">
                <div class="text-center mb-8">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-teal-100 rounded-full mb-4">
                        <svg class="w-8 h-8 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Your Current Address</h2>
                    <p class="text-gray-600">Where are you moving from?</p>
                </div>

                <form wire:submit.prevent="submitAddress" class="space-y-6">
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label for="streetNumber" class="block text-sm font-medium text-gray-700 mb-2">Street # *</label>
                            <input type="text" id="streetNumber" wire:model="streetNumber"
                                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-all"
                                placeholder="123">
                            @error('streetNumber') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-span-2">
                            <label for="address" class="block text-sm font-medium text-gray-700 mb-2">Street Name *</label>
                            <input type="text" id="address" wire:model="address"
                                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-all"
                                placeholder="Main Street">
                            @error('address') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="unitNumberNew" class="block text-sm font-medium text-gray-700 mb-2">Unit/Apartment # (you're moving into) *</label>
                        <input type="text" id="unitNumberNew" wire:model="unitNumber"
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-all"
                            placeholder="e.g. 4B, 201">
                        @error('unitNumber') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="city" class="block text-sm font-medium text-gray-700 mb-2">City *</label>
                            <input type="text" id="city" wire:model="city"
                                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-all"
                                placeholder="Toronto">
                            @error('city') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="province" class="block text-sm font-medium text-gray-700 mb-2">Province *</label>
                            <select id="province" wire:model="province"
                                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-all">
                                <option value="">Select province</option>
                                @foreach($provinces as $code => $name)
                                    <option value="{{ $code }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            @error('province') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="postalCode" class="block text-sm font-medium text-gray-700 mb-2">Postal Code *</label>
                            <input type="text" id="postalCode" wire:model="postalCode"
                                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-all"
                                placeholder="M5V 1A1">
                            @error('postalCode') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="country" class="block text-sm font-medium text-gray-700 mb-2">Country</label>
                            <input type="text" id="country" wire:model="country"
                                class="w-full px-4 py-3 border border-gray-300 rounded-xl bg-gray-50 transition-all"
                                value="Canada">
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-4">
                        <button type="button" wire:click="goBack"
                            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                            ← Back
                        </button>
                        <button type="submit"
                            class="px-8 py-3 bg-gradient-to-r from-teal-500 to-emerald-500 text-white font-semibold rounded-xl hover:from-teal-600 hover:to-emerald-600 transition-all shadow-lg shadow-teal-500/25">
                            Continue →
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- STEP 5 (NEW): Building & Move-in --}}
        @if($step === 5 && $this->isNewResident())
            <div class="max-w-xl mx-auto">
                <div class="text-center mb-8">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-teal-100 rounded-full mb-4">
                        <svg class="w-8 h-8 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Building & Move-in Details</h2>
                    <p class="text-gray-600">Select your new building and move-in information</p>
                </div>

                <form wire:submit.prevent="submitBuilding" class="space-y-6">
                    <div>
                        <label for="selectedSiteId" class="block text-sm font-medium text-gray-700 mb-2">Building Name *</label>
                        <select id="selectedSiteId" wire:model="selectedSiteId"
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-all">
                            <option value="">Select building</option>
                            @foreach($sites as $site)
                                <option value="{{ $site->id }}">{{ $site->name }}</option>
                            @endforeach
                        </select>
                        @error('selectedSiteId') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="moveInDate" class="block text-sm font-medium text-gray-700 mb-2">Move-in Date *</label>
                        <input type="date" id="moveInDate" wire:model="moveInDate"
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-all"
                            min="{{ date('Y-m-d') }}">
                        @error('moveInDate') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    {{-- Parking Stalls with Add/Remove --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Parking Stall(s)</label>
                        <div class="space-y-2">
                            @foreach($parkingStalls as $index => $stall)
                                <div class="flex gap-2">
                                    <input type="text" wire:model="parkingStalls.{{ $index }}"
                                        class="flex-1 px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-all"
                                        placeholder="Stall number">
                                    <button type="button" wire:click="removeParkingStall({{ $index }})"
                                        class="px-4 py-3 text-red-500 hover:text-red-700 hover:bg-red-50 rounded-xl transition-colors">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" wire:click="addParkingStall"
                            class="mt-2 text-teal-600 hover:text-teal-700 text-sm font-medium flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Add Parking Stall
                        </button>
                    </div>

                    <div>
                        <label for="licensePlate" class="block text-sm font-medium text-gray-700 mb-2">License Plate Number</label>
                        <input type="text" id="licensePlate" wire:model="licensePlate"
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-all"
                            placeholder="e.g. ABC 123">
                    </div>

                    <div class="flex items-center justify-between pt-4">
                        <button type="button" wire:click="goBack"
                            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
                            ← Back
                        </button>
                        <button type="submit"
                            class="px-8 py-3 bg-gradient-to-r from-teal-500 to-emerald-500 text-white font-semibold rounded-xl hover:from-teal-600 hover:to-emerald-600 transition-all shadow-lg shadow-teal-500/25">
                            Continue →
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- STEP 5 (EXISTING): Documents --}}
        @if($step === 5 && $this->isExistingResident())
            @include('livewire.kiosk.partials.registration-documents-existing')
        @endif

        {{-- STEP 6 (NEW): Documents & Access Items --}}
        @if($step === 6 && $this->isNewResident())
            @include('livewire.kiosk.partials.registration-documents-new')
        @endif

        {{-- STEP 6 (EXISTING): Review --}}
        @if($step === 6 && $this->isExistingResident())
            @include('livewire.kiosk.partials.registration-review-existing')
        @endif

        {{-- STEP 7 (NEW): Review --}}
        @if($step === 7 && $this->isNewResident())
            @include('livewire.kiosk.partials.registration-review-new')
        @endif
    @endif
</div>
