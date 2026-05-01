<div class="fade-in">
    <!-- Welcome Section -->
    <div class="text-center mb-12">
        <h2 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">
            Book a <span
                class="text-transparent bg-clip-text bg-gradient-to-r from-primary-600 via-primary-500 to-primary-600">Facility</span>
        </h2>
        <p class="text-xl text-gray-600 max-w-2xl mx-auto">
            Select from our available amenities and reserve your slot instantly
        </p>
    </div>

    {{-- Action Cards - Only show in kiosk context --}}
    @unless($isDashboard)
        <div class="max-w-4xl mx-auto mb-12">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Book a Facility Card --}}
                <div class="bg-gradient-to-br from-primary-500 to-primary-700 rounded-2xl p-6 text-white shadow-xl">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 bg-white/20 rounded-xl flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold">Book a Facility</h3>
                            <p class="text-primary-100 text-sm">Browse and reserve amenities below</p>
                        </div>
                    </div>
                </div>

                {{-- Track Booking Card --}}
                <a href="{{ $trackRoute }}"
                    class="group bg-white border-2 border-gray-200 hover:border-primary-300 rounded-2xl p-6 shadow-lg hover:shadow-xl transition-all">
                    <div class="flex items-center gap-4">
                        <div
                            class="w-14 h-14 bg-primary-100 group-hover:bg-primary-200 rounded-xl flex items-center justify-center transition-colors">
                            <svg class="w-7 h-7 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-800 group-hover:text-primary-600 transition-colors">
                                Track Booking
                            </h3>
                            <p class="text-gray-600 text-sm">View or cancel existing reservations</p>
                        </div>
                        <svg class="w-5 h-5 text-gray-400 group-hover:text-primary-500 group-hover:translate-x-1 transition-all ml-auto"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </div>
                </a>

                {{-- Resident Registration Card --}}
                <a href="{{ $newResidentRoute }}"
                    class="group bg-white border-2 border-gray-200 hover:border-primary-300 rounded-2xl p-6 shadow-lg hover:shadow-xl transition-all">
                    <div class="flex items-center gap-4">
                        <div
                            class="w-14 h-14 bg-primary-100 group-hover:bg-primary-200 rounded-xl flex items-center justify-center transition-colors">
                            <svg class="w-7 h-7 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-800 group-hover:text-primary-600 transition-colors">New
                                Resident</h3>
                            <p class="text-gray-600 text-sm">Register as owner or tenant</p>
                        </div>
                        <svg class="w-5 h-5 text-gray-400 group-hover:text-primary-500 group-hover:translate-x-1 transition-all ml-auto"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </div>
                </a>

                {{-- Update Registration Card --}}
                <a href="{{ $updateRegistrationRoute }}"
                    class="group bg-white border-2 border-gray-200 hover:border-amber-300 rounded-2xl p-6 shadow-lg hover:shadow-xl transition-all">
                    <div class="flex items-center gap-4">
                        <div
                            class="w-14 h-14 bg-amber-100 group-hover:bg-amber-200 rounded-xl flex items-center justify-center transition-colors">
                            <svg class="w-7 h-7 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-800 group-hover:text-amber-600 transition-colors">Update
                                Registration</h3>
                            <p class="text-gray-600 text-sm">Modify info or re-upload documents</p>
                        </div>
                        <svg class="w-5 h-5 text-gray-400 group-hover:text-amber-500 group-hover:translate-x-1 transition-all ml-auto"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </div>
                </a>

                {{-- Report Issue Card --}}
                <a href="{{ $reportIssueRoute }}"
                    class="group bg-white border-2 border-gray-200 hover:border-rose-300 rounded-2xl p-6 shadow-lg hover:shadow-xl transition-all">
                    <div class="flex items-center gap-4">
                        <div
                            class="w-14 h-14 bg-rose-100 group-hover:bg-rose-200 rounded-xl flex items-center justify-center transition-colors">
                            <svg class="w-7 h-7 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-800 group-hover:text-rose-600 transition-colors">Report
                                Issue</h3>
                            <p class="text-gray-600 text-sm">Submit maintenance or complaint issues</p>
                        </div>
                        <svg class="w-5 h-5 text-gray-400 group-hover:text-rose-500 group-hover:translate-x-1 transition-all ml-auto"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </div>
                </a>

                {{-- Track Request Card --}}
                <a href="{{ $trackIssueRoute }}"
                    class="group bg-white border-2 border-gray-200 hover:border-sky-300 rounded-2xl p-6 shadow-lg hover:shadow-xl transition-all">
                    <div class="flex items-center gap-4">
                        <div
                            class="w-14 h-14 bg-sky-100 group-hover:bg-sky-200 rounded-xl flex items-center justify-center transition-colors">
                            <svg class="w-7 h-7 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-4l-4 4v-4z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-800 group-hover:text-sky-600 transition-colors">Track
                                Request</h3>
                            <p class="text-gray-600 text-sm">Check status updates for submitted issues</p>
                        </div>
                        <svg class="w-5 h-5 text-gray-400 group-hover:text-sky-500 group-hover:translate-x-1 transition-all ml-auto"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </div>
                </a>
            </div>
        </div>
    @endunless


    {{-- Search Bar - Only show in kiosk context (dashboard users have few facilities) --}}
    @unless($isDashboard)
        <div class="max-w-2xl mx-auto mb-12">
            <div class="relative">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search facilities..."
                    class="w-full px-6 py-4 pl-14 bg-white/70 backdrop-blur-xl rounded-2xl border-2 border-gray-200 focus:border-primary-400 focus:ring-4 focus:ring-primary-100 outline-none transition-all text-lg shadow-lg" />
                <svg class="absolute left-5 top-1/2 -translate-y-1/2 w-6 h-6 text-gray-400" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
        </div>
    @endunless


    <!-- Facilities Grid -->
    @if($facilities->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($facilities as $facility)
                <div wire:key="facility-{{ $facility->id }}" wire:click="selectFacility({{ $facility->id }})"
                    class="group cursor-pointer bg-white/70 backdrop-blur-xl rounded-3xl overflow-hidden shadow-[0_8px_30px_rgb(0,0,0,0.06)] hover:shadow-[0_20px_60px_rgb(0,0,0,0.15)] transition-all duration-500 border border-gray-100 hover:border-primary-200 hover:-translate-y-2">
                    <!-- Facility Image -->
                    <div class="relative h-56 overflow-hidden bg-gradient-to-br from-emerald-100 to-teal-100">
                        @if($facility->getFirstMediaUrl('images'))
                            <img src="{{ $facility->getFirstMediaUrl('images') }}" alt="{{ $facility->name }}"
                                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" />
                        @else
                            <div class="w-full h-full flex items-center justify-center">
                                <svg class="w-24 h-24 text-primary-600/30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                            </div>
                        @endif

                        <!-- Availability Badge -->
                        <div class="absolute top-4 right-4">
                            <span
                                class="inline-flex items-center px-4 py-2 bg-white/90 backdrop-blur-md rounded-full text-sm font-semibold text-primary-700 shadow-lg border border-primary-200/50">
                                <span class="relative flex h-2 w-2 mr-2">
                                    <span
                                        class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary-500 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-primary-600"></span>
                                </span>
                                Available
                            </span>
                        </div>
                    </div>

                    <!-- Facility Info -->
                    <div class="p-6">
                        <h3 class="text-2xl font-bold text-gray-900 mb-2 group-hover:text-primary-600 transition-colors">
                            {{ $facility->name }}
                        </h3>

                        @if($facility->description)
                            <p class="text-gray-600 mb-4 line-clamp-2">
                                {{ $facility->description }}
                            </p>
                        @endif

                        <!-- Details -->
                        <div class="flex items-center justify-between text-sm text-gray-600 mb-4">
                            <div class="flex items-center">
                                <svg class="w-5 h-5 mr-2 text-primary-600" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                Up to {{ $facility->capacity }} people
                            </div>

                            @if($facility->price_per_hour)
                                <div class="font-bold text-primary-600">
                                    ₹{{ number_format($facility->price_per_hour) }}/hr
                                </div>
                            @endif
                        </div>

                        <!-- Book Button -->
                        <button
                            class="w-full bg-gradient-to-r from-primary-600 to-primary-700 hover:from-primary-500 hover:to-primary-600 text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-primary-600/30 hover:shadow-primary-500/50 transition-all duration-300 transform group-hover:scale-105">
                            Book Now
                            <svg class="inline-block w-5 h-5 ml-2 group-hover:translate-x-1 transition-transform" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <!-- Empty State -->
        <div class="text-center py-20">
            <div class="inline-flex items-center justify-center w-24 h-24 bg-gray-100 rounded-full mb-6">
                <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">No Facilities Found</h3>
            <p class="text-gray-600">
                @if($search)
                    No facilities match "{{ $search }}". Try a different search term.
                @else
                    There are no facilities available at this location.
                @endif
            </p>
        </div>
    @endif
</div>
