<div class="calendar-picker">
    {{-- Month Navigation --}}
    {{-- Month Navigation --}}
    <div class="flex items-center justify-between mb-6 px-1">
        <div class="flex items-center space-x-3">
            {{-- Month Dropdown --}}
            <div class="relative group">
                <select wire:change="setMonth($event.target.value)"
                    class="appearance-none bg-white border border-gray-200 text-gray-900 text-lg font-bold rounded-xl pl-4 pr-10 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent cursor-pointer hover:bg-gray-50 transition-colors pr-8">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ sprintf('%02d', $m) }}" @if($currentMonthNum == $m) selected @endif>
                            {{ \Carbon\Carbon::create()->month($m)->format('F') }}
                        </option>
                    @endforeach
                </select>
                <div
                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-500 group-hover:text-primary-600 transition-colors">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>
            </div>

            {{-- Year Dropdown --}}
            <div class="relative group">
                <select wire:change="setYear($event.target.value)"
                    class="appearance-none bg-white border border-gray-200 text-gray-900 text-lg font-bold rounded-xl pl-4 pr-10 py-2 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent cursor-pointer hover:bg-gray-50 transition-colors pr-8">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" @if($currentYear == $y) selected @endif>
                            {{ $y }}
                        </option>
                    @endforeach
                </select>
                <div
                    class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-500 group-hover:text-primary-600 transition-colors">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="flex space-x-1">
            <button wire:click="previousMonth" @if(!$canGoPrevious) disabled @endif
                class="p-2 rounded-xl hover:bg-gray-100 text-gray-600 disabled:opacity-30 disabled:cursor-not-allowed transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </button>
            <button wire:click="nextMonth" @if(!$canGoNext) disabled @endif
                class="p-2 rounded-xl hover:bg-gray-100 text-gray-600 disabled:opacity-30 disabled:cursor-not-allowed transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Weekday Headers --}}
    <div class="grid grid-cols-7 gap-1 mb-2">
        @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $day)
            <div class="text-center text-xs font-medium text-gray-500 py-2">
                {{ $day }}
            </div>
        @endforeach
    </div>

    {{-- Calendar Grid --}}
    <div class="grid grid-cols-7 gap-1">
        @foreach($calendarDays as $day)
            @if($day['status'] === 'empty')
                <div class="aspect-square"></div>
            @else
                <button wire:click="selectDate('{{ $day['date'] }}')" @if(in_array($day['status'], ['past', 'closed', 'fully_booked'])) disabled @endif class="aspect-square rounded-lg text-sm font-medium transition-all duration-200 relative
                                        {{-- Base styles --}}
                                        flex items-center justify-center

                                        {{-- Today indicator --}}
                                        @if($day['isToday'])
                                            ring-2 ring-primary-400 ring-offset-1
                                        @endif

                                        {{-- Selected state --}}
                                        @if($day['isSelected'])
                                                bg-primary-600 text-white shadow-md

                                            {{-- In range (for multi-day selection) --}}
                                        @elseif($day['isInRange'])
                                                bg-primary-100 text-primary-800

                                            {{-- Past dates --}}
                                        @elseif($day['status'] === 'past')
                                                bg-gray-100 text-gray-400 cursor-not-allowed

                                            {{-- Facility closed --}}
                                        @elseif($day['status'] === 'closed')
                                                bg-gray-200 text-gray-400 cursor-not-allowed line-through

                                            {{-- Fully booked --}}
                                        @elseif($day['status'] === 'fully_booked')
                                                bg-red-100 text-red-400 cursor-not-allowed

                                            {{-- Partial availability --}}
                                        @elseif($day['status'] === 'partial')
                                                bg-amber-50 text-amber-800 hover:bg-amber-100

                                            {{-- Available --}}
                                        @else
                                            bg-white text-gray-700 hover:bg-primary-50 hover:text-primary-700 border border-gray-200
                                        @endif
                                    " aria-label="{{ $day['date'] }}">
                    {{ $day['day'] }}

                    {{-- Partial availability indicator --}}
                    @if($day['status'] === 'partial')
                        <span class="absolute bottom-1 left-1/2 -translate-x-1/2 w-1 h-1 bg-amber-500 rounded-full"></span>
                    @endif
                </button>
            @endif
        @endforeach
    </div>

    {{-- Legend --}}
    <div class="mt-4 flex flex-wrap gap-4 text-xs text-gray-600 justify-center">
        <div class="flex items-center gap-1">
            <span class="w-3 h-3 rounded bg-primary-600"></span>
            <span>Selected</span>
        </div>
        <div class="flex items-center gap-1">
            <span class="w-3 h-3 rounded bg-gray-200"></span>
            <span>Closed</span>
        </div>
        <div class="flex items-center gap-1">
            <span class="w-3 h-3 rounded bg-red-100"></span>
            <span>Fully Booked</span>
        </div>
        <div class="flex items-center gap-1">
            <span class="w-3 h-3 rounded bg-amber-50 border border-amber-200"></span>
            <span>Limited Slots</span>
        </div>
    </div>
</div>