<div class="fade-in max-w-2xl mx-auto">
    <!-- Header -->
    <div class="text-center mb-12">
        <div
            class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-emerald-100 to-teal-100 rounded-full mb-6">
            @if($otpChannel === 'sms')
                <svg class="w-10 h-10 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
            @else
                <svg class="w-10 h-10 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            @endif
        </div>
        <h2 class="text-4xl font-bold text-gray-900 mb-4">
            Verify Your <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-600 to-teal-600">
                {{ $otpChannel === 'sms' ? 'Phone' : 'Email' }}
            </span>
        </h2>
        <p class="text-xl text-gray-600">
            We'll send you a verification code to confirm your booking
        </p>
    </div>

    <!-- OTP Form Card -->
    <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-lg border border-gray-100 p-8">

        <!-- Error Display -->
        @if($error)
            <div class="bg-red-50 border-2 border-red-200 rounded-xl p-4 mb-6 flex items-start">
                <svg class="w-6 h-6 text-red-600 mr-3 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-red-800 font-medium">{{ $error }}</div>
            </div>
        @endif

        <!-- SMS Error with Email Fallback -->
        @if($smsError)
            <div class="bg-red-50 border-2 border-red-200 rounded-xl p-4 mb-4">
                <p class="text-red-700 text-sm font-medium">{{ $smsError }}</p>
            </div>
        @endif

        @if($showEmailFallback)
            <div class="bg-amber-50 border-2 border-amber-200 rounded-xl p-4 mb-6">
                <div class="flex items-start gap-3">
                    <span class="text-2xl">📱</span>
                    <div>
                        <p class="text-amber-800 font-medium">SMS not available for this number</p>
                        <button wire:click="switchToEmail"
                            class="text-blue-600 text-sm underline hover:text-blue-800 mt-1 font-medium">
                            Switch to email verification →
                        </button>
                    </div>
                </div>
            </div>
        @endif

        @if(!$otpSent)
            <!-- Channel Selection Toggle -->
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-900 mb-3">Verification Method</label>
                <div class="flex gap-4">
                    <label class="flex-1 cursor-pointer">
                        <input type="radio" wire:model.live="otpChannel" value="email" class="sr-only peer">
                        <div
                            class="p-4 border-2 rounded-xl transition-all peer-checked:border-emerald-500 peer-checked:bg-emerald-50 border-gray-200 hover:border-gray-300">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-full bg-gray-100 peer-checked:bg-emerald-100 flex items-center justify-center">
                                    <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900">Email</p>
                                    <p class="text-sm text-gray-500">Send code to email</p>
                                </div>
                            </div>
                        </div>
                    </label>
                    <label class="flex-1 cursor-pointer">
                        <input type="radio" wire:model.live="otpChannel" value="sms" class="sr-only peer">
                        <div
                            class="p-4 border-2 rounded-xl transition-all peer-checked:border-emerald-500 peer-checked:bg-emerald-50 border-gray-200 hover:border-gray-300">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-full bg-gray-100 peer-checked:bg-emerald-100 flex items-center justify-center">
                                    <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900">SMS</p>
                                    <p class="text-sm text-gray-500">Send code to phone</p>
                                </div>
                            </div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Email Input (always required for confirmations) -->
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-900 mb-3">
                    Email Address
                    <span class="font-normal text-gray-500 ml-1">(for booking confirmation)</span>
                </label>
                <input type="email" wire:model="email" placeholder="your.email@example.com"
                    class="w-full px-6 py-4 bg-white border-2 border-gray-200 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100 rounded-xl outline-none transition-all text-lg" />
                @error('email')
                    <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                @enderror
            </div>

            <!-- Phone Input (only for SMS channel) -->
            @if($otpChannel === 'sms')
                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-900 mb-3">
                        Phone Number
                        <span class="font-normal text-gray-500 ml-1">(for verification code)</span>
                    </label>
                    <input type="tel" wire:model="phoneNumber" placeholder="+1 416 555 1234"
                        class="w-full px-6 py-4 bg-white border-2 border-gray-200 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100 rounded-xl outline-none transition-all text-lg" />
                    <p class="text-gray-500 text-sm mt-2">Include country code (e.g., +1 for Canada/US)</p>
                    @error('phoneNumber')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <!-- Send OTP Button -->
            <button wire:click="sendOTP" wire:loading.attr="disabled"
                class="w-full bg-gradient-to-r from-primary-600 to-primary-700 hover:from-primary-500 hover:to-primary-600 text-white font-bold py-4 px-6 rounded-xl shadow-lg shadow-primary-600/30 hover:shadow-primary-500/50 transition-all disabled:opacity-50">
                <span wire:loading.remove>Send Verification Code</span>
                <span wire:loading>Sending...</span>
            </button>
        @else
            <!-- OTP Sent State -->
            <div class="mb-6">
                <div class="flex items-center justify-between mb-3">
                    <label class="block text-sm font-bold text-gray-900">Verification Code</label>
                    <span class="text-sm text-emerald-600 font-medium">
                        Sent to {{ $otpChannel === 'sms' ? $phoneNumber : $email }}
                    </span>
                </div>
                <input type="text" wire:model="otp" maxlength="6" placeholder="000000" inputmode="numeric"
                    class="w-full px-6 py-4 bg-white border-2 border-gray-200 focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100 rounded-xl outline-none transition-all text-center text-3xl font-bold tracking-widest" />
                @error('otp')
                    <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                @enderror
            </div>

            <!-- Verify Button -->
            <button wire:click="verifyOTP" wire:loading.attr="disabled"
                class="w-full bg-gradient-to-r from-primary-600 to-primary-700 hover:from-primary-500 hover:to-primary-600 text-white font-bold py-4 px-6 rounded-xl shadow-lg shadow-primary-600/30 hover:shadow-primary-500/50 transition-all disabled:opacity-50 mb-4">
                <span wire:loading.remove>Verify & Continue</span>
                <span wire:loading>Verifying...</span>
            </button>

            <!-- Resend OTP -->
            <div class="text-center">
                <p class="text-gray-600 text-sm">
                    Didn't receive the code?
                    @if($cooldown > 0)
                        <span class="text-gray-400">Resend in {{ $cooldown }}s</span>
                    @else
                        <button wire:click="resend"
                            class="text-primary-600 font-semibold hover:text-primary-700 transition-colors">
                            Resend Code
                        </button>
                    @endif
                </p>
            </div>
        @endif
    </div>

    <!-- Info Box -->
    <div class="mt-8 bg-blue-50/50 border border-blue-200/50 rounded-2xl p-6">
        <div class="flex items-start">
            <svg class="w-6 h-6 text-blue-600 mr-3 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="text-blue-800 text-sm">
                @if($otpChannel === 'sms')
                    <p class="font-semibold mb-1">SMS verification</p>
                    <p class="text-blue-700">A 6-digit code will be sent to your phone. Standard message rates may apply.
                    </p>
                @else
                    <p class="font-semibold mb-1">Email verification required</p>
                    <p class="text-blue-700">A 6-digit code will be sent to your email address. Please check your inbox and
                        spam folder.</p>
                @endif
            </div>
        </div>
    </div>
</div>

@script
<script>
    let countdown = $wire.entangle('cooldown');

    setInterval(() => {
        if (countdown > 0) {
            countdown--;
        }
    }, 1000);
</script>
@endscript