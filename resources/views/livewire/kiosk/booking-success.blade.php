<div class="min-h-screen flex items-center justify-center px-6 py-12">
    <div class="max-w-3xl w-full">
        {{-- Success Animation Card --}}
        <div
            class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-2xl border border-primary-100 p-12 text-center space-y-8">
            {{-- Success Icon --}}
            <div class="flex justify-center">
                <div class="relative">
                    <div class="absolute inset-0 bg-primary-500 rounded-full blur-2xl opacity-30 animate-pulse"></div>
                    <div
                        class="relative w-32 h-32 bg-gradient-to-br from-primary-500 to-primary-700 rounded-full flex items-center justify-center shadow-2xl">
                        <svg class="w-20 h-20 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Success Message --}}
            <div class="space-y-4">
                <h1 class="text-5xl font-bold text-gray-800">
                    Booking <span
                        class="text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-primary-500">Confirmed!</span>
                </h1>
                <p class="text-2xl text-gray-600">Your reservation has been successfully processed</p>
            </div>

            {{-- Booking Reference(s) --}}
            <div class="bg-gradient-to-r from-primary-50 to-blue-50 rounded-2xl p-8 border-2 border-primary-200">
                @if($isMultiDay && $groupBookings)
                    <p class="text-gray-600 font-semibold mb-3 text-lg">Booking References ({{ $groupBookings->count() }}-Day Booking)</p>
                    <div class="flex flex-wrap justify-center gap-3">
                        @foreach($groupBookings as $groupBooking)
                            <span class="px-4 py-2 bg-white rounded-lg shadow-sm border border-primary-200 text-xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-primary-500">
                                {{ $groupBooking->public_id }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="text-gray-600 font-semibold mb-2 text-lg">Booking Reference</p>
                    <p class="text-4xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-primary-500 tracking-wider">
                        {{ $booking->public_id }}
                    </p>
                @endif
            </div>

            {{-- Booking Details --}}
            <div class="bg-gray-50 rounded-2xl p-8 text-left space-y-6">
                @php
                    if ($isMultiDay && $groupBookings) {
                        $securityAmount = (float) $groupBookings->sum('deposit_amount');
                        $totalAmountPaid = (float) $groupBookings->sum('total_amount');
                    } else {
                        $securityAmount = (float) ($booking->deposit_amount ?? 0);
                        $totalAmountPaid = (float) $booking->total_amount;
                    }

                    $bookingFees = max($totalAmountPaid - $securityAmount, 0);
                @endphp

                <h3 class="text-2xl font-bold text-gray-800 flex items-center gap-3">
                    <svg class="w-7 h-7 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Booking Details
                </h3>

                {{-- Common Info --}}
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <p class="text-gray-500 font-semibold mb-1">Facility</p>
                        <p class="text-xl font-bold text-gray-800">{{ $booking->facility->name }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 font-semibold mb-1">Location</p>
                        <p class="text-xl font-bold text-gray-800">{{ $booking->facility->site->name }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 font-semibold mb-1">Guest Name</p>
                        <p class="text-xl font-bold text-gray-800">{{ $booking->guest_name }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 font-semibold mb-1">Unit Number</p>
                        <p class="text-xl font-bold text-gray-800">{{ $booking->guest_unit_number ?: '-' }}</p>
                    </div>
                </div>

                {{-- Multi-Day Schedule --}}
                @if($isMultiDay && $groupBookings)
                    <div class="h-px bg-gray-200"></div>
                    <div>
                        <h4 class="text-lg font-bold text-gray-800 mb-4">📅 Your Booking Schedule</h4>
                        <div class="space-y-3">
                            @foreach($groupBookings as $index => $dayBooking)
                                <div class="flex items-center justify-between bg-white p-4 rounded-xl border border-gray-200">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 bg-primary-100 rounded-full flex items-center justify-center text-primary-700 font-bold">
                                            {{ $index + 1 }}
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800">{{ $dayBooking->local_start_time->format('l, M d, Y') }}</p>
                                            <p class="text-gray-600">
                                                {{ $dayBooking->local_start_time->format('g:i A') }} - {{ $dayBooking->local_end_time->format('g:i A') }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm text-gray-500">{{ $dayBooking->public_id }}</p>
                                        <p class="font-semibold text-primary-600">${{ number_format($dayBooking->total_amount, 2) }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    {{-- Single Day Info --}}
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <p class="text-gray-500 font-semibold mb-1">Date</p>
                            <p class="text-xl font-bold text-gray-800">{{ $booking->local_start_time->format('M d, Y') }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500 font-semibold mb-1">Time</p>
                            <p class="text-xl font-bold text-gray-800">
                                {{ $booking->local_start_time->format('g:i A') }} -
                                {{ $booking->local_end_time->format('g:i A') }}
                            </p>
                        </div>
                    </div>
                @endif

                {{-- Pricing Summary --}}
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <h4 class="text-lg font-bold text-gray-800 mb-4">Pricing Summary</h4>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">Booking Fees</span>
                            <span class="font-semibold text-gray-800">${{ number_format($bookingFees, 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">Security</span>
                            <span class="font-semibold text-gray-800">${{ number_format($securityAmount, 2) }}</span>
                        </div>
                        <div class="h-px bg-gray-200 my-2"></div>
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-gray-800">Total Amount Paid</span>
                            <span class="text-xl font-bold text-primary-600">${{ number_format($totalAmountPaid, 2) }}</span>
                        </div>
                    </div>
                </div>

                <div class="h-px bg-gray-200"></div>

                <div class="bg-blue-50 border-2 border-blue-200 rounded-xl p-4 flex items-start gap-3">
                    <svg class="w-6 h-6 text-blue-600 flex-shrink-0 mt-1" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="flex-1">
                        <p class="font-semibold text-blue-800 mb-1">Confirmation Email Sent</p>
                        <p class="text-blue-700">A confirmation email has been sent to
                            <strong>{{ $booking->guest_email }}</strong> with all booking details.</p>
                    </div>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex gap-4">
                <button onclick="window.print()"
                    class="flex-1 bg-white border-2 border-primary-600 text-primary-600 font-bold py-5 rounded-2xl hover:bg-primary-50 transition-all text-xl flex items-center justify-center gap-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Print Receipt
                </button>

                <button wire:click="bookAnother"
                    class="flex-1 bg-gradient-to-r from-primary-600 via-primary-700 to-primary-600 text-white font-bold py-5 rounded-2xl shadow-xl hover:shadow-2xl hover:-translate-y-1 transition-all text-xl flex items-center justify-center gap-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Book Another Facility
                </button>
            </div>
        </div>
    </div>
</div>
