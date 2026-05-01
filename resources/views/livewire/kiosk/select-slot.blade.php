<div class="fade-in">
    <!-- Facility Header -->
    <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-lg border border-gray-100 p-8 mb-8">
        <div class="flex items-center space-x-6">
            <!-- Facility Image -->
            <div class="flex-shrink-0">
                <div class="w-24 h-24 rounded-2xl overflow-hidden bg-gradient-to-br from-emerald-100 to-teal-100">
                    @if($facility->getFirstMediaUrl('images'))
                        <img src="{{ $facility->getFirstMediaUrl('images') }}" alt="{{ $facility->name }}"
                            class="w-full h-full object-cover" />
                    @else
                        <div class="w-full h-full flex items-center justify-center">
                            <svg class="w-12 h-12 text-primary-600/30" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Facility Info -->
            <div class="flex-grow">
                <h2 class="text-3xl font-bold text-gray-900 mb-2">{{ $facility->name }}</h2>
                <div class="flex items-center space-x-6 text-gray-600">
                    <span class="flex items-center">
                        <svg class="w-5 h-5 mr-2 text-primary-600" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        Up to {{ $facility->capacity }} people
                    </span>
                    @if($facility->price_per_hour)
                        <span class="text-2xl font-bold text-primary-600">
                            ₹{{ number_format($facility->price_per_hour) }}/hour
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
        {{-- Left Column: Calendar --}}
        <div class="lg:col-span-2">
            <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-lg border border-gray-100 p-6 h-full">
                <h3 class="text-xl font-bold text-gray-900 mb-6">Select Date</h3>
                <livewire:components.calendar-picker 
                    :facility-id="$facility->id" 
                    mode="single"
                    :selected-date="$selectedDate"
                />
            </div>
        </div>

        {{-- Right Column: Time Selection --}}
        <div class="lg:col-span-1">
             <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-lg border border-gray-100 p-6 sticky top-6">
                <h3 class="text-xl font-bold text-gray-900 mb-6">Select Time</h3>
                
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Start Time</label>
                        <div class="relative">
                            <select wire:model.live="customStartTime" 
                                class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-lg appearance-none
                                    focus:border-primary-500 focus:ring-2 focus:ring-primary-100 transition-all">
                                <option value="">Select start</option>
                                @php
                                    $dayHours = $facility->getAvailabilityForDay(strtolower(\Carbon\Carbon::parse($selectedDate)->format('l')));
                                    if ($dayHours) {
                                        $start = \Carbon\Carbon::parse($dayHours['start']);
                                        $end = \Carbon\Carbon::parse($dayHours['end']);
                                        $current = $start->copy();
                                        
                                        while ($current < $end) {
                                            $time24 = $current->format('H:i');
                                            $time12 = $current->format('g:i A');
                                            echo "<option value='{$time24}'>{$time12}</option>";
                                            $current->addMinutes(30);
                                        }
                                    }
                                @endphp
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-500">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>
                    </div>
                
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">End Time</label>
                        <div class="relative">
                            <select wire:model.live="customEndTime"
                                class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-lg appearance-none
                                    focus:border-primary-500 focus:ring-2 focus:ring-primary-100 transition-all">
                                <option value="">Select end</option>
                                @php
                                    if ($dayHours) {
                                        $start = \Carbon\Carbon::parse($dayHours['start']);
                                        $end = \Carbon\Carbon::parse($dayHours['end']);
                                        $current = $start->copy();
                                        
                                        while ($current <= $end) {
                                            $time24 = $current->format('H:i');
                                            $time12 = $current->format('g:i A');
                                            echo "<option value='{$time24}'>{$time12}</option>";
                                            $current->addMinutes(30);
                                        }
                                    }
                                @endphp
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-500">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    @if($customStartTime && $customEndTime)
                        <div class="pt-6 border-t border-gray-100 animate-in fade-in">
                            {{-- Price & Summary --}}
                            @php
                                $start = \Carbon\Carbon::parse($selectedDate . ' ' . $customStartTime);
                                $end = \Carbon\Carbon::parse($selectedDate . ' ' . $customEndTime);
                                $duration = $start->diffInMinutes($end) / 60;
                                $bookingFees = 0;
                                $securityAmount = (float) ($facility->deposit_amount ?? 0);

                                if ($facility->pricing_type === 'variable') {
                                    $hourlyRate = $facility->hourly_rate ?? $facility->price_per_hour ?? 0;
                                    $bookingFees = $duration * $hourlyRate;
                                } else {
                                    $bookingFees = $facility->base_price ?? 0;
                                }

                                $totalAmount = $bookingFees + $securityAmount;
                            @endphp
                            
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-gray-600">Duration</span>
                                <span class="font-medium text-gray-900">{{ number_format($duration, 1) }} hours</span>
                            </div>
                            
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-gray-600">Booking Fees</span>
                                <div class="text-right">
                                    <span class="text-lg font-semibold text-gray-900">
                                        ₹{{ number_format($bookingFees, 2) }}
                                    </span>
                                    @if($facility->pricing_type === 'variable')
                                        <div class="text-xs text-gray-400">Variable Rate</div>
                                    @endif
                                </div>
                            </div>

                            <div class="flex justify-between items-center mb-4">
                                <span class="text-gray-600">Security</span>
                                <span class="font-semibold text-gray-900">₹{{ number_format($securityAmount, 2) }}</span>
                            </div>

                            <div class="h-px bg-gray-200 mb-4"></div>

                            <div class="flex justify-between items-center mb-6">
                                <span class="font-semibold text-gray-800">Total Amount</span>
                                <span class="text-2xl font-bold text-primary-600">
                                    ₹{{ number_format($totalAmount, 2) }}
                                </span>
                            </div>
                            
                            <button wire:click="proceed" 
                                class="w-full py-4 bg-primary-600 hover:bg-primary-700 text-white text-lg font-bold rounded-xl shadow-lg shadow-primary-200 transition-all transform hover:-translate-y-0.5 active:translate-y-0">
                                Proceed to Book
                            </button>
                        </div>
                    @else
                         <div class="pt-6 border-t border-gray-100 text-center text-gray-400 text-sm py-2">
                            Select start and end times to proceed
                         </div>
                    @endif
                    
                    {{-- Error Display --}}
                    @error('time')
                        <div class="bg-red-50 border-2 border-red-200 rounded-xl p-3 flex items-start text-sm">
                            <svg class="w-5 h-5 text-red-600 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <p class="text-red-800 font-medium">{{ $message }}</p>
                        </div>
                    @enderror
                </div>
            </div>
        </div>
    </div>

    {{-- Availability Timeline --}}
    @if(count($timeRanges) > 0)
        <div class="mb-8">
            <h4 class="text-lg font-bold text-gray-900 mb-3">Availability Timeline</h4>
            <div class="space-y-2">
                @foreach($timeRanges as $range)
                    <div class="flex items-center gap-4 p-4 rounded-xl
                        {{ $range['status'] === 'available' 
                            ? 'bg-green-50 border-2 border-green-200' 
                            : 'bg-gray-100 border-2 border-gray-300' }}">
                        <div class="flex items-center gap-2">
                            @if($range['status'] === 'available')
                                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span class="font-semibold text-green-700">Available</span>
                            @else
                                <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                <span class="font-semibold text-gray-600">Booked</span>
                            @endif
                        </div>
                        <div class="flex1 text-lg font-bold {{ $range['status'] === 'available' ? 'text-gray-900' : 'text-gray-500' }}">
                            {{ \Carbon\Carbon::parse($range['start'])->format('g:i A') }} 
                            - 
                            {{ \Carbon\Carbon::parse($range['end'])->format('g:i A') }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
