<div class="min-h-screen px-6 py-12">
    <div class="max-w-2xl mx-auto">
        {{-- Header --}}
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-gray-800 mb-2">
                @if($step === 'success')
                    ✅ Cancellation <span class="text-emerald-600">Complete</span>
                @else
                    Cancel <span class="text-red-600">Booking</span>
                @endif
            </h1>
            @if($step !== 'success')
                <p class="text-gray-600">{{ $isMultiDay ? 'Select days to cancel' : 'Confirm your cancellation' }}</p>
            @endif
        </div>

        {{-- Error Message --}}
        @if($error)
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 flex items-center gap-3">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ $error }}
            </div>
        @endif

        {{-- Step 1: Select Days to Cancel --}}
        @if($step === 'select')
            <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-gray-100 p-8 space-y-6">
                {{-- Booking Info Header --}}
                <div class="flex items-center justify-between pb-4 border-b border-gray-200">
                    <div>
                        <p class="text-sm text-gray-500">Booking Reference</p>
                        <p class="text-lg font-bold font-mono text-gray-800">{{ $booking->public_id }}</p>
                    </div>
                    <span class="px-3 py-1 bg-emerald-100 text-emerald-700 rounded-full text-sm font-semibold">
                        {{ ucfirst($booking->status) }}
                    </span>
                </div>

                {{-- Guest & Facility Info --}}
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-500">Guest</p>
                        <p class="font-semibold text-gray-800">{{ $booking->guest_name }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Facility</p>
                        <p class="font-semibold text-gray-800">{{ $booking->facility->name }}</p>
                    </div>
                </div>

                {{-- Multi-Day Selection --}}
                @if($isMultiDay && $groupBookings)
                    <div class="border-t border-gray-200 pt-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-bold text-gray-800">Select Days to Cancel</h3>
                            <button wire:click="selectAllDays" class="text-sm text-emerald-600 hover:text-emerald-700 font-semibold">
                                Select All
                            </button>
                        </div>
                        
                        <div class="space-y-3">
                            @foreach($groupBookings as $index => $dayBooking)
                                @php
                                    $canCancel = $this->canCancelBooking($dayBooking);
                                    $isSelected = in_array($dayBooking->id, $selectedDays);
                                    $hoursLeft = $this->getHoursUntilDeadline($dayBooking);
                                @endphp
                                
                                <div class="relative">
                                    <label 
                                        class="flex items-center p-4 rounded-xl border-2 cursor-pointer transition-all
                                            {{ $isSelected ? 'border-red-300 bg-red-50' : 'border-gray-200 bg-white' }}
                                            {{ !$canCancel ? 'opacity-50 cursor-not-allowed' : 'hover:border-gray-300' }}"
                                    >
                                        <input 
                                            type="checkbox" 
                                            wire:click="toggleDay({{ $dayBooking->id }})"
                                            {{ $isSelected ? 'checked' : '' }}
                                            {{ !$canCancel ? 'disabled' : '' }}
                                            class="w-5 h-5 text-red-600 border-gray-300 rounded focus:ring-red-500"
                                        />
                                        <div class="ml-4 flex-1">
                                            <div class="flex items-center gap-2">
                                                <span class="w-7 h-7 bg-gray-100 rounded-full flex items-center justify-center text-sm font-bold text-gray-600">
                                                    {{ $index + 1 }}
                                                </span>
                                                <span class="font-semibold text-gray-800">
                                                    {{ $dayBooking->local_start_time->format('l, M d') }}
                                                </span>
                                            </div>
                                            <p class="text-sm text-gray-600 ml-9">
                                                {{ $dayBooking->local_start_time->format('g:i A') }} - {{ $dayBooking->local_end_time->format('g:i A') }}
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <p class="font-mono text-xs text-gray-500">{{ $dayBooking->public_id }}</p>
                                            <p class="font-bold {{ $isSelected ? 'text-red-600' : 'text-gray-800' }}">${{ number_format($dayBooking->total_amount, 2) }}</p>
                                        </div>
                                    </label>
                                    
                                    @if(!$canCancel)
                                        <div class="absolute top-1/2 right-4 -translate-y-1/2 px-2 py-1 bg-amber-100 text-amber-700 text-xs rounded font-semibold">
                                            Within 24h
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    {{-- Single Day Display --}}
                    <div class="border-t border-gray-200 pt-6">
                        <div class="bg-red-50 border border-red-200 rounded-xl p-4">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="font-semibold text-gray-800">{{ $booking->local_start_time->format('l, M d, Y') }}</p>
                                    <p class="text-gray-600">{{ $booking->local_start_time->format('g:i A') }} - {{ $booking->local_end_time->format('g:i A') }}</p>
                                </div>
                                <p class="text-xl font-bold text-red-600">${{ number_format($booking->total_amount, 2) }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Refund Summary --}}
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-amber-800">Refund Amount</p>
                            <p class="text-sm text-amber-700">Subject to admin approval</p>
                        </div>
                        <p class="text-2xl font-bold text-amber-700">${{ number_format($refundAmount, 2) }}</p>
                    </div>
                </div>

                {{-- 24-Hour Notice --}}
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-sm">
                    <p class="font-semibold text-blue-800 mb-1">⏰ Cancellation Policy</p>
                    <p class="text-blue-700">Bookings can only be cancelled at least 24 hours before the scheduled start time.</p>
                </div>

                {{-- Action Buttons --}}
                <div class="flex gap-4 pt-4">
                    <button 
                        wire:click="goToTrack"
                        class="flex-1 bg-gray-100 text-gray-700 font-bold py-4 rounded-2xl hover:bg-gray-200 transition-all"
                    >
                        ← Back
                    </button>
                    <button 
                        wire:click="proceedToVerify"
                        class="flex-1 bg-red-600 text-white font-bold py-4 rounded-2xl hover:bg-red-700 transition-all"
                        {{ empty($selectedDays) && $isMultiDay ? 'disabled' : '' }}
                    >
                        Continue
                    </button>
                </div>
            </div>
        @endif

        {{-- Step 2: OTP Verification --}}
        @if($step === 'verify')
            <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-gray-100 p-8 space-y-6">
                <div class="text-center">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        @if($otpChannel === 'sms')
                            <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                        @else
                            <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        @endif
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800 mb-2">Verify Your Identity</h2>
                    
                    @if(!$otpSent)
                        <p class="text-gray-600">Choose how you'd like to receive your verification code</p>
                    @else
                        <p class="text-gray-600">
                            We've sent a 6-digit code to<br>
                            <span class="font-semibold">
                                {{ $otpChannel === 'sms' ? substr($phoneNumber, 0, -4) . '****' : $maskedEmail }}
                            </span>
                        </p>
                    @endif
                </div>

                {{-- SMS Error with Email Fallback --}}
                @if($smsError)
                    <div class="bg-red-50 border-2 border-red-200 rounded-xl p-4">
                        <p class="text-red-700 text-sm font-medium">{{ $smsError }}</p>
                    </div>
                @endif

                @if($showEmailFallback)
                    <div class="bg-amber-50 border-2 border-amber-200 rounded-xl p-4">
                        <div class="flex items-start gap-3">
                            <span class="text-2xl">📱</span>
                            <div>
                                <p class="text-amber-800 font-medium">SMS not available for this number</p>
                                <button 
                                    wire:click="switchToEmail" 
                                    class="text-blue-600 text-sm underline hover:text-blue-800 mt-1 font-medium"
                                >
                                    Switch to email verification →
                                </button>
                            </div>
                        </div>
                    </div>
                @endif

                @if(!$otpSent)
                    {{-- Channel Selection --}}
                    <div class="flex gap-4">
                        <button 
                            wire:click="switchChannel('email')"
                            class="flex-1 p-4 border-2 rounded-xl transition-all {{ $otpChannel === 'email' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300' }}"
                        >
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full {{ $otpChannel === 'email' ? 'bg-blue-100' : 'bg-gray-100' }} flex items-center justify-center">
                                    <svg class="w-5 h-5 {{ $otpChannel === 'email' ? 'text-blue-600' : 'text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div class="text-left">
                                    <p class="font-semibold text-gray-900">Email</p>
                                    <p class="text-xs text-gray-500">{{ $maskedEmail }}</p>
                                </div>
                            </div>
                        </button>
                        <button 
                            wire:click="switchChannel('sms')"
                            class="flex-1 p-4 border-2 rounded-xl transition-all {{ $otpChannel === 'sms' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300' }}"
                        >
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full {{ $otpChannel === 'sms' ? 'bg-blue-100' : 'bg-gray-100' }} flex items-center justify-center">
                                    <svg class="w-5 h-5 {{ $otpChannel === 'sms' ? 'text-blue-600' : 'text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div class="text-left">
                                    <p class="font-semibold text-gray-900">SMS</p>
                                    <p class="text-xs text-gray-500">
                                        @if($phoneNumber)
                                            {{ substr($phoneNumber, 0, -4) }}****
                                        @else
                                            Enter phone number
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </button>
                    </div>

                    {{-- Phone Number Input (for SMS) --}}
                    @if($otpChannel === 'sms')
                        <div>
                            <label class="block text-sm font-bold text-gray-900 mb-2">
                                Phone Number
                                @if($booking->guest_phone)
                                    <span class="font-normal text-gray-500 ml-1">(pre-filled from booking)</span>
                                @endif
                            </label>
                            <input 
                                type="tel" 
                                wire:model="phoneNumber"
                                placeholder="+1 416 555 1234"
                                class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 outline-none transition-all"
                            />
                            <p class="text-gray-500 text-xs mt-1">Include country code (e.g., +1 for Canada/US)</p>
                        </div>
                    @endif

                    {{-- Send OTP Button --}}
                    <button 
                        wire:click="sendOtp"
                        wire:loading.attr="disabled"
                        class="w-full bg-blue-600 text-white font-bold py-4 rounded-2xl hover:bg-blue-700 transition-all disabled:opacity-50"
                    >
                        <span wire:loading.remove>Send Verification Code</span>
                        <span wire:loading>Sending...</span>
                    </button>
                @else
                    {{-- OTP Input --}}
                    <div class="max-w-xs mx-auto">
                        <input 
                            type="text" 
                            wire:model="otpCode"
                            wire:keydown.enter="verifyOtp"
                            maxlength="6"
                            placeholder="000000"
                            inputmode="numeric"
                            class="w-full text-center text-3xl font-mono font-bold tracking-[0.5em] py-4 border-2 border-gray-300 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 outline-none"
                        />
                    </div>

                    <p class="text-center text-sm text-gray-500">
                        Didn't receive the code? 
                        <button wire:click="resendOtp" class="text-blue-600 font-semibold hover:underline">Resend</button>
                        @if($otpChannel === 'sms')
                            <span class="mx-1">or</span>
                            <button wire:click="switchToEmail" class="text-blue-600 font-semibold hover:underline">Try Email</button>
                        @endif
                    </p>
                @endif

                {{-- Action Buttons --}}
                <div class="flex gap-4 pt-4">
                    <button 
                        wire:click="goBack"
                        class="flex-1 bg-gray-100 text-gray-700 font-bold py-4 rounded-2xl hover:bg-gray-200 transition-all"
                    >
                        ← Back
                    </button>
                    @if($otpSent)
                        <button 
                            wire:click="verifyOtp"
                            class="flex-1 bg-blue-600 text-white font-bold py-4 rounded-2xl hover:bg-blue-700 transition-all"
                        >
                            Verify Code
                        </button>
                    @endif
                </div>
            </div>
        @endif

        {{-- Step 3: Confirm Cancellation --}}
        @if($step === 'confirm')
            <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-gray-100 p-8 space-y-6">
                <div class="text-center">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800 mb-2">Confirm Cancellation</h2>
                    <p class="text-gray-600">This action cannot be undone</p>
                </div>

                {{-- Summary --}}
                <div class="bg-red-50 border border-red-200 rounded-xl p-6">
                    <div class="text-center space-y-2">
                        <p class="text-gray-600">You are about to cancel:</p>
                        <p class="text-2xl font-bold text-red-600">
                            @if($isMultiDay)
                                {{ count($selectedDays) }} booking(s)
                            @else
                                {{ $booking->public_id }}
                            @endif
                        </p>
                        <p class="text-lg text-gray-700">
                            Refund Amount: <span class="font-bold">${{ number_format($refundAmount, 2) }}</span>
                        </p>
                    </div>
                </div>

                {{-- Warning --}}
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm">
                    <p class="text-amber-800">
                        ⚠️ Your refund will be reviewed by an administrator. You will receive an email once it's processed.
                    </p>
                </div>

                {{-- Action Buttons --}}
                <div class="flex gap-4 pt-4">
                    <button 
                        wire:click="goBack"
                        class="flex-1 bg-gray-100 text-gray-700 font-bold py-4 rounded-2xl hover:bg-gray-200 transition-all"
                    >
                        ← Go Back
                    </button>
                    <button 
                        wire:click="confirmCancellation"
                        class="flex-1 bg-red-600 text-white font-bold py-4 rounded-2xl hover:bg-red-700 transition-all"
                    >
                        ⚠️ Confirm Cancel
                    </button>
                </div>
            </div>
        @endif

        {{-- Step 4: Success --}}
        @if($step === 'success')
            <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-emerald-100 p-8 text-center space-y-6">
                <div class="w-20 h-20 bg-emerald-100 rounded-full flex items-center justify-center mx-auto">
                    <svg class="w-10 h-10 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                
                <div>
                    <h2 class="text-2xl font-bold text-gray-800 mb-2">Cancellation Successful</h2>
                    <p class="text-gray-600">{{ $successMessage }}</p>
                </div>

                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                    <p class="text-blue-800">
                        📧 A confirmation email has been sent to your registered email address.
                    </p>
                </div>

                <div class="flex gap-4 pt-4">
                    <button 
                        wire:click="goToTrack"
                        class="flex-1 bg-gray-100 text-gray-700 font-bold py-4 rounded-2xl hover:bg-gray-200 transition-all"
                    >
                        Track Another
                    </button>
                    <button 
                        wire:click="goHome"
                        class="flex-1 bg-emerald-600 text-white font-bold py-4 rounded-2xl hover:bg-emerald-700 transition-all"
                    >
                        Done
                    </button>
                </div>
            </div>
        @endif

        {{-- Error State --}}
        @if($step === 'error')
            <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-red-100 p-8 text-center space-y-6">
                <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mx-auto">
                    <svg class="w-10 h-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                
                <div>
                    <h2 class="text-2xl font-bold text-gray-800 mb-2">Cannot Cancel Booking</h2>
                    <p class="text-gray-600">{{ $error }}</p>
                </div>

                @if($booking)
                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 text-left">
                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-500">Booking ID</p>
                                <p class="font-bold font-mono text-gray-800">{{ $booking->public_id }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Status</p>
                                <p class="font-semibold text-gray-800">{{ ucfirst($booking->status) }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Scheduled Start</p>
                                <p class="font-semibold text-gray-800">{{ $booking->local_start_time->format('M d, Y g:i A') }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Facility</p>
                                <p class="font-semibold text-gray-800">{{ $booking->facility->name }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                    <p class="text-blue-800 text-sm">
                        💡 <strong>Need help?</strong> Contact our support team for assistance with bookings that are within 24 hours of the start time.
                    </p>
                </div>

                <div class="flex gap-4 pt-4">
                    <button 
                        wire:click="goToTrack"
                        class="flex-1 bg-gray-100 text-gray-700 font-bold py-4 rounded-2xl hover:bg-gray-200 transition-all"
                    >
                        ← Back to Track
                    </button>
                    <button 
                        wire:click="goHome"
                        class="flex-1 bg-emerald-600 text-white font-bold py-4 rounded-2xl hover:bg-emerald-700 transition-all"
                    >
                        Home
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>