<div class="max-w-5xl mx-auto p-6">
    {{-- Facility Info Header --}}
    <div class="mb-6 p-6 bg-white/70 backdrop-blur-xl rounded-2xl shadow-lg border border-gray-100">
        <div class="flex items-center gap-6">
            {{-- Facility Image --}}
            <div class="flex-shrink-0">
                <div
                    class="w-24 h-24 rounded-2xl overflow-hidden bg-gradient-to-br from-emerald-100 to-teal-100 shadow-md">
                    @if($facility->getFirstMediaUrl('images'))
                        <img src="{{ $facility->getFirstMediaUrl('images') }}" alt="{{ $facility->name }}"
                            class="w-full h-full object-cover" />
                    @else
                        <div class="w-full h-full flex items-center justify-center">
                            <svg class="w-12 h-12 text-emerald-600/30" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                    @endif
                </div>
            </div>
            {{-- Facility Info --}}
            <div class="flex-1">
                <h2 class="text-2xl font-bold text-gray-800 mb-1">{{ $facility->name }}</h2>
                <p class="text-gray-600 flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    {{ $facility->site->name }}
                </p>
                @if($facility->hourly_rate)
                    <p class="text-lg font-bold text-emerald-600 mt-1">${{ number_format($facility->hourly_rate, 2) }}/hour
                    </p>
                @elseif($facility->base_price)
                    <p class="text-lg font-bold text-emerald-600 mt-1">${{ number_format($facility->base_price, 2) }}/day
                    </p>
                @endif
            </div>
        </div>
    </div>

    {{-- Booking Type Selector --}}
    <div class="mb-8">
        <label class="block text-lg font-semibold text-gray-700 mb-3">Select Booking Type</label>
        <div class="flex gap-4">
            <button type="button" wire:click="$set('bookingType', 'single')"
                class="flex-1 px-6 py-4 rounded-lg font-semibold transition-all duration-200
                    {{ $bookingType === 'single'
    ? 'bg-primary-600 text-white shadow-lg'
    : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                <div class="text-center">
                    <div class="text-xl">📅</div>
                    <div class="mt-1">Single Day</div>
                </div>
            </button>
            <button type="button" wire:click="$set('bookingType', 'multiple')" class="flex-1 px-6 py-4 rounded-lg font-semibold transition-all duration-200
                    {{ $bookingType === 'multiple'
    ? 'bg-primary-600 text-white shadow-lg'
    : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                <div class="text-center">
                    <div class="text-xl">📆</div>
                    <div class="mt-1">Multiple Days</div>
                </div>
            </button>
        </div>
    </div>

    @if($bookingType === 'multiple')
        {{-- Date Range Picker using CalendarPicker --}}
        <div class="mb-8 p-6 bg-white rounded-lg shadow">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Select Date Range</h3>
            <p class="text-sm text-gray-600 mb-4">Click to select start date, then click again to select end date.</p>

            <livewire:components.calendar-picker :facility-id="$facility->id" mode="range" :start-date="$startDate"
                :end-date="$endDate" />

            {{-- Show selected range --}}
            @if($startDate && $endDate)
                <div class="mt-4 p-4 bg-primary-50 border border-primary-200 rounded-lg">
                    <div class="flex items-center justify-between text-primary-800">
                        <span class="font-medium">Selected Range:</span>
                        <span class="font-bold">
                            {{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }}
                            →
                            {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}
                        </span>
                    </div>
                </div>
            @endif

            @error('dateRange')
                <div class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 mt-0.5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                clip-rule="evenodd" />
                        </svg>
                        <div>{{ $message }}</div>
                    </div>
                </div>
            @enderror
        </div>

        {{-- Day Configuration Cards --}}
        @if(!empty($days))
            <div class="mb-8">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Configure Times for Each Day</h3>
                <div class="space-y-4">
                    @foreach($days as $index => $day)
                        <div class="p-6 bg-white border-2 border-gray-200 rounded-lg hover:border-primary-300 transition-colors"
                            wire:key="day-{{ $index }}">

                            <div class="flex items-center justify-between mb-4">
                                <h4 class="text-lg font-semibold text-gray-800">
                                    Day {{ $index + 1 }}
                                </h4>
                                <span class="text-sm text-gray-600">{{ $day['display_date'] }}</span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Start Time</label>
                                    <select wire:model.live="days.{{ $index }}.start"
                                        class="w-full border border-gray-300 rounded-lg p-3 focus:ring-2 focus:ring-primary-500">
                                        @for($h = 0; $h < 24; $h++)
                                            @for($m = 0; $m < 60; $m += 30)
                                                @php
                                                    $time = sprintf('%02d:%02d', $h, $m);
                                                    $display = \Carbon\Carbon::createFromTime($h, $m)->format('g:i A');
                                                @endphp
                                                <option value="{{ $time }}">{{ $display }}</option>
                                            @endfor
                                        @endfor
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">End Time</label>
                                    <select wire:model.live="days.{{ $index }}.end"
                                        class="w-full border border-gray-300 rounded-lg p-3 focus:ring-2 focus:ring-primary-500">
                                        @for($h = 0; $h < 24; $h++)
                                            @for($m = 0; $m < 60; $m += 30)
                                                @php
                                                    $time = sprintf('%02d:%02d', $h, $m);
                                                    $display = \Carbon\Carbon::createFromTime($h, $m)->format('g:i A');
                                                @endphp
                                                <option value="{{ $time }}">{{ $display }}</option>
                                            @endfor
                                        @endfor
                                    </select>
                                </div>
                            </div>

                            @error("days.{$index}")
                                <div class="mt-3 p-3 bg-red-50 border border-red-200 rounded text-red-700 text-sm">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Total Price Summary --}}
            <div class="mb-8 p-6 bg-gradient-to-r from-primary-50 to-blue-50 border-2 border-primary-200 rounded-lg">
                @php
                    $securityAmount = (float) ($facility->deposit_amount ?? 0);
                    $bookingFees = max($totalPrice - $securityAmount, 0);
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div class="text-center">
                        <div class="text-sm text-gray-600 mb-1">Total Days</div>
                        <div class="text-2xl font-bold text-primary-700">{{ count($days) }}</div>
                    </div>
                    <div class="text-center">
                        <div class="text-sm text-gray-600 mb-1">Total Hours</div>
                        <div class="text-2xl font-bold text-primary-700">{{ number_format($totalDuration, 1) }}</div>
                    </div>
                </div>

                <div class="h-px bg-primary-200 mb-4"></div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="text-center">
                        <div class="text-sm text-gray-600 mb-1">Booking Fees</div>
                        <div class="text-2xl font-bold text-primary-700">${{ number_format($bookingFees, 2) }}</div>
                    </div>
                    <div class="text-center">
                        <div class="text-sm text-gray-600 mb-1">Security</div>
                        <div class="text-2xl font-bold text-primary-700">${{ number_format($securityAmount, 2) }}</div>
                    </div>
                    <div class="text-center">
                        <div class="text-sm text-gray-600 mb-1">Total Amount</div>
                        <div class="text-3xl font-bold text-primary-700">${{ number_format($totalPrice, 2) }}</div>
                    </div>
                </div>
            </div>
        @endif

        @error('general')
            <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700">
                {{ $message }}
            </div>
        @enderror
    @endif

    {{-- Continue Button --}}
    <button wire:click="proceed"
        class="w-full bg-primary-600 text-white py-4 rounded-lg font-semibold text-lg hover:bg-primary-700 active:bg-primary-800 transition-colors shadow-lg">
        Continue to Booking
    </button>
</div>
