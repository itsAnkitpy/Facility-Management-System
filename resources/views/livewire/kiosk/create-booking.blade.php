<div class="min-h-screen pb-32">
    {{-- Error Alert --}}
    @if($error)
        <div class="mx-auto max-w-4xl px-6 pt-6">
            <div class="rounded-2xl bg-red-50 border-2 border-red-200 p-6">
                <p class="text-red-700 font-semibold text-lg">{{ $error }}</p>
            </div>
        </div>
    @endif

    {{-- Main Content --}}
    <div class="mx-auto max-w-4xl px-6 py-8 space-y-8">
        {{-- Page Title --}}
        <div class="text-center">
            <h1 class="text-5xl font-bold text-gray-800 mb-3">
                Complete Your <span
                    class="text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-primary-500">Booking</span>
            </h1>
            <p class="text-gray-600 text-xl">Just a few more details to confirm your reservation</p>
        </div>

        {{-- Booking Summary Card --}}
        <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-2xl border border-primary-100 overflow-hidden">
            <div class="bg-gradient-to-r from-primary-600 via-primary-700 to-primary-600 p-6">
                <h2 class="text-white text-2xl font-bold flex items-center gap-3">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Booking Summary
                </h2>
            </div>

            <div class="p-8 space-y-6">
                {{-- Facility Info --}}
                <div class="flex items-start gap-6">
                    @if($facility->getFirstMediaUrl('images'))
                        <img src="{{ $facility->getFirstMediaUrl('images') }}" alt="{{ $facility->name }}"
                            class="w-32 h-32 rounded-2xl object-cover shadow-lg">
                    @else
                        <div
                            class="w-32 h-32 rounded-2xl bg-gradient-to-br from-primary-100 to-primary-50 flex items-center justify-center shadow-lg">
                            <svg class="w-16 h-16 text-primary-600" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
                            </svg>
                        </div>
                    @endif

                    <div class="flex-1">
                        <h3 class="text-3xl font-bold text-gray-800 mb-2">{{ $facility->name }}</h3>
                        @if($facility->description)
                            <p class="text-gray-600">{{ Str::limit($facility->description, 100) }}</p>
                        @endif
                    </div>
                </div>

                <div class="h-px bg-gradient-to-r from-transparent via-gray-200 to-transparent"></div>

                {{-- Date & Time --}}
                @if($bookingType === 'multiple')
                    {{-- Multi-day booking display --}}
                    <div class="bg-primary-50 rounded-2xl p-6">
                        <div class="flex items-center gap-3 mb-2">
                            <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span class="text-gray-600 font-semibold">Multi-Day Booking</span>
                        </div>
                        <p class="text-2xl font-bold text-gray-800 mb-4">{{ $pricing['days'] }} Days</p>
                        
                        <div class="space-y-2">
                            @foreach($multiDayBooking['days'] as $index => $day)
                                <div class="text-sm bg-white rounded-lg p-3">
                                    <div class="font-semibold text-gray-800">Day {{ $index + 1 }}: {{ \Carbon\Carbon::parse($day['date'])->format('M d, Y') }}</div>
                                    <div class="text-gray-600">
                                        {{ \Carbon\Carbon::createFromFormat('H:i', $day['start'])->format('g:i A') }} - 
                                        {{ \Carbon\Carbon::createFromFormat('H:i', $day['end'])->format('g:i A') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        
                        <p class="text-gray-500 mt-3">Total: {{ number_format($pricing['hours'], 1) }} {{ Str::plural('hour', $pricing['hours']) }}</p>
                    </div>
                @else
                    {{-- Single-day booking display --}}
                    <div class="grid grid-cols-2 gap-6">
                        <div class="bg-primary-50 rounded-2xl p-6">
                            <div class="flex items-center gap-3 mb-2">
                                <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-gray-600 font-semibold">Date</span>
                            </div>
                            <p class="text-2xl font-bold text-gray-800">
                                {{ \Carbon\Carbon::parse($selectedDate)->format('M d, Y') }}</p>
                            <p class="text-gray-500 mt-1">{{ \Carbon\Carbon::parse($selectedDate)->format('l') }}</p>
                        </div>

                        <div class="bg-primary-50 rounded-2xl p-6">
                            <div class="flex items-center gap-3 mb-2">
                                <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span class="text-gray-600 font-semibold">Time</span>
                            </div>
                            <p class="text-2xl font-bold text-gray-800">
                                {{ \Carbon\Carbon::parse($selectedTime['start'])->format('g:i A') }} -
                                {{ \Carbon\Carbon::parse($selectedTime['end'])->format('g:i A') }}
                            </p>
                            <p class="text-gray-500 mt-1">{{ $pricing['hours'] }}
                                {{ Str::plural('hour', $pricing['hours']) }}</p>
                        </div>
                    </div>
                @endif

                <div class="h-px bg-gradient-to-r from-transparent via-gray-200 to-transparent"></div>

                {{-- Pricing Breakdown --}}
                <div class="bg-gray-50 rounded-2xl p-6 space-y-3">
                    <div class="flex justify-between items-center text-lg">
                        <span class="text-gray-600">
                            @if($facility->pricing_type === 'fixed')
                                Booking Fees
                            @else
                                Booking Fees ({{ $pricing['hours'] }} × ${{ number_format($facility->hourly_rate ?? $facility->price_per_hour ?? 0, 2) }})
                            @endif
                        </span>
                        <span class="font-semibold text-gray-800">${{ number_format($pricing['base'], 2) }}</span>
                    </div>

                    <div class="flex justify-between items-center text-lg">
                        <span class="text-gray-600">Security</span>
                        <span class="font-semibold text-gray-800">${{ number_format($pricing['deposit'], 2) }}</span>
                    </div>

                    <div class="h-px bg-gray-200"></div>

                    <div class="flex justify-between items-center text-2xl pt-2">
                        <span class="font-bold text-gray-800">Total Amount</span>
                        <span
                            class="font-bold text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-primary-500">
                            ${{ number_format($pricing['total'], 2) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- User Details Form --}}
        <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-2xl border border-primary-100 p-8">
            <h2 class="text-3xl font-bold text-gray-800 mb-6 flex items-center gap-3">
                <svg class="w-8 h-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                Your Information
            </h2>

            <form wire:submit.prevent="submit" class="space-y-6">
                {{-- Email (readonly) --}}
                <div>
                    <label class="block text-gray-700 font-semibold mb-3 text-lg">Email Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-6 flex items-center pointer-events-none">
                            <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <input type="email" value="{{ $verifiedEmail }}" readonly
                            class="w-full pl-16 pr-6 py-5 text-xl bg-primary-50 border-2 border-primary-200 rounded-2xl text-gray-700 font-semibold cursor-not-allowed">
                        <div class="absolute inset-y-0 right-0 pr-6 flex items-center">
                            <span
                                class="inline-flex items-center gap-2 px-4 py-2 bg-primary-600 text-white rounded-xl text-sm font-bold">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                Verified
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Name --}}
                <div>
                    <label class="block text-gray-700 font-semibold mb-3 text-lg">Full Name *</label>
                    <input type="text" wire:model="name" placeholder="Enter your full name"
                        class="w-full px-6 py-5 text-xl border-2 border-gray-200 rounded-2xl focus:border-primary-500 focus:ring-4 focus:ring-primary-100 transition-all @error('name') border-red-500 @enderror">
                    @error('name')
                        <p class="mt-2 text-red-600 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Phone --}}
                <div>
                    <label class="block text-gray-700 font-semibold mb-3 text-lg">Phone Number *</label>
                    <input type="tel" wire:model="phone" placeholder="+1 (555) 123-4567"
                        class="w-full px-6 py-5 text-xl border-2 border-gray-200 rounded-2xl focus:border-primary-500 focus:ring-4 focus:ring-primary-100 transition-all @error('phone') border-red-500 @enderror">
                    @error('phone')
                        <p class="mt-2 text-red-600 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Unit Number --}}
                <div>
                    <label class="block text-gray-700 font-semibold mb-3 text-lg">Unit Number (Optional)</label>
                    <input type="text" wire:model="unitNumber" placeholder="e.g., A-101"
                        class="w-full px-6 py-5 text-xl border-2 border-gray-200 rounded-2xl focus:border-primary-500 focus:ring-4 focus:ring-primary-100 transition-all">
                </div>

                {{-- Terms & Conditions --}}
                <div class="bg-gray-50 rounded-2xl p-6">
                    <label class="flex items-start gap-4 cursor-pointer group">
                        <input type="checkbox" wire:model="termsAccepted"
                            class="w-7 h-7 mt-1 text-primary-600 border-2 border-gray-300 rounded-lg focus:ring-4 focus:ring-primary-100 transition-all @error('termsAccepted') border-red-500 @enderror">
                        <span
                            class="flex-1 text-gray-700 text-lg leading-relaxed group-hover:text-gray-900 transition-colors">
                            I agree to the <a href="#" class="text-primary-600 font-semibold hover:underline">booking
                                terms and conditions</a> and understand that this reservation is subject to availability
                            confirmation.
                        </span>
                    </label>
                    @error('termsAccepted')
                        <p class="mt-3 text-red-600 font-semibold">{{ $message }}</p>
                    @enderror
                </div>
            </form>
        </div>
    </div>

    {{-- Fixed Bottom CTA --}}
    <div class="fixed bottom-0 left-0 right-0 bg-white/95 backdrop-blur-xl border-t-2 border-primary-100 shadow-2xl">
        <div class="mx-auto max-w-4xl px-6 py-6">
            <button wire:click="submit" wire:loading.attr="disabled"
                class="w-full bg-gradient-to-r from-primary-600 via-primary-700 to-primary-600 text-white text-2xl font-bold py-6 rounded-2xl shadow-xl hover:shadow-2xl hover:-translate-y-1 transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-3">
                <span wire:loading.remove wire:target="submit">
                    <svg class="w-8 h-8 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                    Proceed to Payment
                </span>
                <span wire:loading wire:target="submit">
                    <svg class="animate-spin w-8 h-8 inline" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                        </circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                        </path>
                    </svg>
                    Processing...
                </span>
            </button>

            <p class="text-center text-gray-500 mt-4 text-sm">
                💳 Secure payment powered by Stripe • Your card information is never stored
            </p>
        </div>
    </div>
</div>
