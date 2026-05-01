{{-- Booking Details Partial - shared between kiosk and dashboard modes --}}
<div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-gray-100 p-8 space-y-6">
    {{-- Status Badge --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            @php
                $statusColors = [
                    'confirmed' => 'bg-primary-100 text-primary-700 border-primary-200',
                    'pending' => 'bg-amber-100 text-amber-700 border-amber-200',
                    'cancelled' => 'bg-red-100 text-red-700 border-red-200',
                ];
                $statusIcons = [
                    'confirmed' => '✓',
                    'pending' => '⏳',
                    'cancelled' => '✕',
                ];
            @endphp
            <span
                class="px-4 py-2 rounded-full font-semibold border {{ $statusColors[$booking->status] ?? 'bg-gray-100 text-gray-700' }}">
                {{ $statusIcons[$booking->status] ?? '' }} {{ ucfirst($booking->status) }}
            </span>
            @if($isMultiDay)
                <span class="px-4 py-2 bg-blue-100 text-blue-700 border border-blue-200 rounded-full font-semibold">
                    📅 {{ $groupBookings->count() }}-Day Booking
                </span>
            @endif
        </div>
    </div>

    {{-- Booking IDs --}}
    <div class="bg-gradient-to-r from-primary-50 to-blue-50 rounded-2xl p-6 border border-primary-100">
        <p class="text-sm text-gray-600 font-semibold mb-3">Booking Reference(s)</p>
        @if($isMultiDay && $groupBookings)
            <div class="flex flex-wrap gap-2">
                @foreach($groupBookings as $groupBooking)
                    <span
                        class="px-4 py-2 bg-white rounded-lg shadow-sm border border-primary-200 font-mono font-bold text-primary-700">
                        {{ $groupBooking->public_id }}
                    </span>
                @endforeach
            </div>
        @else
            <p class="text-2xl font-mono font-bold text-primary-700">{{ $booking->public_id }}</p>
        @endif
    </div>

    {{-- Common Info --}}
    <div class="grid grid-cols-2 gap-6">
        <div>
            <p class="text-gray-500 font-semibold mb-1 text-sm">Facility</p>
            <p class="text-lg font-bold text-gray-800">{{ $booking->facility->name }}</p>
        </div>
        <div>
            <p class="text-gray-500 font-semibold mb-1 text-sm">Location</p>
            <p class="text-lg font-bold text-gray-800">{{ $booking->facility->site->name }}</p>
        </div>
        <div>
            <p class="text-gray-500 font-semibold mb-1 text-sm">Guest Name</p>
            <p class="text-lg font-bold text-gray-800">{{ $booking->guest_name }}</p>
        </div>
        <div>
            <p class="text-gray-500 font-semibold mb-1 text-sm">Email</p>
            <p class="text-lg font-bold text-gray-800">{{ $booking->guest_email }}</p>
        </div>
    </div>

    {{-- Schedule Section --}}
    <div class="border-t border-gray-200 pt-6">
        <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            Booking Schedule
        </h3>

        @if($isMultiDay && $groupBookings)
            <div class="space-y-3">
                @foreach($groupBookings as $index => $dayBooking)
                    <div class="flex items-center justify-between bg-gray-50 p-4 rounded-xl border border-gray-200">
                        <div class="flex items-center gap-4">
                            <div
                                class="w-10 h-10 bg-primary-100 rounded-full flex items-center justify-center text-primary-700 font-bold">
                                {{ $index + 1 }}
                            </div>
                            <div>
                                <p class="font-bold text-gray-800">{{ $dayBooking->local_start_time->format('l, M d, Y') }}</p>
                                <p class="text-gray-600 text-sm">
                                    {{ $dayBooking->local_start_time->format('g:i A') }} -
                                    {{ $dayBooking->local_end_time->format('g:i A') }}
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-gray-500 font-mono">{{ $dayBooking->public_id }}</p>
                            <p class="font-semibold text-primary-600">${{ number_format($dayBooking->total_amount, 2) }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-gray-50 p-6 rounded-xl border border-gray-200">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-gray-500 text-sm mb-1">Date</p>
                        <p class="font-bold text-gray-800">{{ $booking->local_start_time->format('l, M d, Y') }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm mb-1">Time</p>
                        <p class="font-bold text-gray-800">
                            {{ $booking->local_start_time->format('g:i A') }} -
                            {{ $booking->local_end_time->format('g:i A') }}
                        </p>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Total Amount --}}
    <div class="bg-primary-50 rounded-xl p-4 flex items-center justify-between border border-primary-200">
        <span class="font-semibold text-gray-700">Total Amount Paid</span>
        @if($isMultiDay && $groupBookings)
            <span
                class="text-2xl font-bold text-primary-600">${{ number_format($groupBookings->sum('total_amount'), 2) }}</span>
        @else
            <span class="text-2xl font-bold text-primary-600">${{ number_format($booking->total_amount, 2) }}</span>
        @endif
    </div>

    {{-- Action Buttons --}}
    <div class="flex flex-col gap-4 pt-4">
        @if($booking->status === 'cancelled')
            {{-- Already cancelled - no cancel button --}}
        @elseif($this->canCancel($booking))
            <button wire:click="cancelBooking('{{ $booking->public_id }}')"
                class="flex-1 bg-red-100 border-2 border-red-300 text-red-700 font-bold py-4 rounded-2xl hover:bg-red-200 transition-all flex items-center justify-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                Cancel Booking
            </button>
        @else
            {{-- Cannot cancel - show disabled button with reason --}}
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4">
                <div class="flex items-center gap-3">
                    <svg class="w-6 h-6 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div>
                        <p class="font-semibold text-amber-800">Cannot Cancel Online</p>
                        <p class="text-amber-700 text-sm">{{ $this->getCancelDisabledReason($booking) }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="flex gap-4">
            <button onclick="window.print()"
                class="flex-1 bg-white border-2 border-primary-300 text-primary-700 font-bold py-4 rounded-2xl hover:bg-primary-50 transition-all flex items-center justify-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Print
            </button>

            @if($isDashboard)
                <button wire:click="backToList"
                    class="flex-1 bg-gray-100 border-2 border-gray-300 text-gray-700 font-bold py-4 rounded-2xl hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Back to List
                </button>
            @else
                <button wire:click="clearSearch"
                    class="flex-1 bg-gray-100 border-2 border-gray-300 text-gray-700 font-bold py-4 rounded-2xl hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    Search Another
                </button>
            @endif
        </div>
    </div>
</div>

{{-- Booking Photos (dashboard only) --}}
@include('livewire.kiosk.partials.booking-photos', [
    'booking' => $booking,
    'isDashboard' => $isDashboard,
])