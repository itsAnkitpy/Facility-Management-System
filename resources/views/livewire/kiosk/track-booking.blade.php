<div class="min-h-screen px-6 py-12">
    <div class="max-w-3xl mx-auto">
        {{-- Header - Different for dashboard vs kiosk --}}
        <div class="text-center mb-12">
            @if($isDashboard)
                <h1 class="text-4xl md:text-5xl font-bold text-gray-800 mb-4">
                    My <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-primary-500">Bookings</span>
                </h1>
                <p class="text-xl text-gray-600">View and manage your facility reservations</p>
            @else
                <h1 class="text-4xl md:text-5xl font-bold text-gray-800 mb-4">
                    Track Your <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-primary-500">Booking</span>
                </h1>
                <p class="text-xl text-gray-600">Enter your booking ID to view details</p>
            @endif
        </div>

        @if($isDashboard)
            {{-- DASHBOARD MODE --}}
            @if($selectedBooking)
                {{-- Selected Booking Details --}}
                @include('livewire.kiosk.partials.booking-details', [
                    'booking' => $selectedBooking,
                    'groupBookings' => $selectedGroupBookings,
                    'isMultiDay' => $selectedIsMultiDay,
                    'isDashboard' => true,
                ])
                
                {{-- Back to list button --}}
                <div class="text-center mt-8">
                    <button 
                        wire:click="backToList"
                        class="text-primary-600 font-semibold hover:text-primary-700 transition-colors"
                    >
                        ← Back to My Bookings
                    </button>
                </div>
            @else
                {{-- Bookings List --}}
                @if($userBookings && $userBookings->count() > 0)
                    <div class="space-y-4">
                        @foreach($userBookings as $userBooking)
                            @php
                                $statusColors = [
                                    'confirmed' => 'bg-primary-100 text-primary-700 border-primary-200',
                                    'pending' => 'bg-amber-100 text-amber-700 border-amber-200',
                                    'cancelled' => 'bg-red-100 text-red-700 border-red-200',
                                ];
                                $isUpcoming = $userBooking->start_datetime->isFuture();
                                $isPast = $userBooking->start_datetime->isPast();
                            @endphp
                            <div 
                                wire:click="selectBooking({{ $userBooking->id }})"
                                class="bg-white/70 backdrop-blur-xl rounded-2xl shadow-lg border border-gray-100 p-6 cursor-pointer hover:shadow-xl hover:border-primary-200 transition-all {{ $isPast ? 'opacity-60' : '' }}"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-4">
                                        {{-- Facility Icon --}}
                                        <div class="w-14 h-14 bg-primary-100 rounded-xl flex items-center justify-center">
                                            @if($userBooking->facility->getFirstMediaUrl('featured_image'))
                                                <img src="{{ $userBooking->facility->getFirstMediaUrl('featured_image', 'thumb') }}" 
                                                     alt="{{ $userBooking->facility->name }}"
                                                     class="w-full h-full object-cover rounded-xl">
                                            @else
                                                <svg class="w-7 h-7 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                                </svg>
                                            @endif
                                        </div>
                                        
                                        {{-- Booking Info --}}
                                        <div>
                                            <h3 class="font-bold text-gray-800 text-lg">{{ $userBooking->facility->name }}</h3>
                                            <p class="text-gray-600">
                                                {{ $userBooking->local_start_time->format('D, M d, Y') }} • 
                                                {{ $userBooking->local_start_time->format('g:i A') }} - {{ $userBooking->local_end_time->format('g:i A') }}
                                            </p>
                                            <p class="text-sm text-gray-500 font-mono">{{ $userBooking->public_id }}</p>
                                        </div>
                                    </div>
                                    
                                    {{-- Status & Arrow --}}
                                    <div class="flex items-center gap-4">
                                        <span class="px-3 py-1 rounded-full text-sm font-semibold border {{ $statusColors[$userBooking->status] ?? 'bg-gray-100 text-gray-700' }}">
                                            {{ ucfirst($userBooking->status) }}
                                        </span>
                                        @if($userBooking->is_part_of_group)
                                            <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded-full font-semibold">
                                                Multi-Day
                                            </span>
                                        @endif
                                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    {{-- No Bookings --}}
                    <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-gray-100 p-12 text-center">
                        <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                            <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">No Bookings Yet</h3>
                        <p class="text-gray-600 mb-6">You haven't made any facility bookings.</p>
                        <a href="{{ route('user.booking') }}" 
                           class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-primary-600 to-primary-700 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transition-all">
                            Book a Facility
                            <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                @endif

                {{-- Back to Dashboard --}}
                <div class="text-center mt-8">
                    <button 
                        wire:click="goToDashboard"
                        class="text-primary-600 font-semibold hover:text-primary-700 transition-colors"
                    >
                        ← Back to Dashboard
                    </button>
                </div>
            @endif
        @else
            {{-- KIOSK MODE - Original behavior --}}
            {{-- Search Box --}}
            <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-gray-100 p-8 mb-8">
                <div class="flex gap-4">
                    <div class="flex-1 relative">
                        <input 
                            type="text" 
                            wire:model="bookingId"
                            wire:keydown.enter="search"
                            placeholder="Enter Booking ID (e.g., BK-0007)"
                            class="w-full px-6 py-4 pl-14 bg-gray-50 rounded-2xl border-2 border-gray-200 focus:border-primary-400 focus:ring-4 focus:ring-primary-100 outline-none transition-all text-lg font-mono uppercase"
                        />
                        <svg class="absolute left-5 top-1/2 -translate-y-1/2 w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <button 
                        wire:click="search"
                        class="px-8 py-4 bg-gradient-to-r from-primary-600 to-primary-700 text-white font-bold rounded-2xl shadow-lg hover:shadow-xl transition-all"
                    >
                        Search
                    </button>
                </div>

                @if($error)
                    <div class="mt-4 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 flex items-center gap-3">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        {{ $error }}
                    </div>
                @endif
            </div>

            {{-- Booking Details (Kiosk) --}}
            @if($booking)
                @include('livewire.kiosk.partials.booking-details', [
                    'booking' => $booking,
                    'groupBookings' => $groupBookings,
                    'isMultiDay' => $isMultiDay,
                    'isDashboard' => false,
                ])
            @elseif($searched && !$error)
                {{-- Loading state handled by wire:loading --}}
            @elseif(!$searched)
                {{-- Initial State - Tips --}}
                <div class="bg-blue-50 border border-blue-200 rounded-2xl p-6">
                    <h3 class="font-semibold text-blue-800 mb-3 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Where to find your Booking ID?
                    </h3>
                    <ul class="text-blue-700 space-y-2 ml-7">
                        <li>• Check your confirmation email</li>
                        <li>• It starts with <span class="font-mono font-bold">BK-</span> followed by numbers</li>
                        <li>• For multi-day bookings, you can enter any day's ID</li>
                    </ul>
                </div>
            @endif

            {{-- Back to Home --}}
            <div class="text-center mt-8">
                <button 
                    wire:click="bookAnother"
                    class="text-primary-600 font-semibold hover:text-primary-700 transition-colors"
                >
                    ← Back to Facilities
                </button>
            </div>
        @endif
    </div>
</div>

