@php
    $data = $getState();
    $bookings = $data['bookings'] ?? collect([]);
    $timezone = $data['timezone'] ?? 'UTC';
    $groupTotal = $data['groupTotal'] ?? 0;
@endphp

<div class="space-y-3">
    @foreach($bookings as $booking)
        <div
            class="rounded-lg border border-gray-200 dark:border-gray-700 p-4 
                {{ $booking->status === 'confirmed' ? 'bg-green-50 dark:bg-green-900/20' : 'bg-gray-50 dark:bg-gray-800' }}">
            <div class="grid grid-cols-4 gap-4">
                {{-- Day Number --}}
                <div>
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                        Day {{ $booking->day_number }}
                    </div>
                    <div class="mt-1 text-lg font-bold text-gray-900 dark:text-white">
                        {{ $booking->start_datetime->timezone($timezone)->format('M d, Y') }}
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $booking->start_datetime->timezone($timezone)->format('l') }}
                    </div>
                </div>

                {{-- Time --}}
                <div>
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                        Time
                    </div>
                    <div class="mt-1 text-base text-gray-900 dark:text-white">
                        {{ $booking->start_datetime->timezone($timezone)->format('g:i A') }}
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        to {{ $booking->end_datetime->timezone($timezone)->format('g:i A') }}
                    </div>
                </div>

                {{-- Duration --}}
                <div>
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                        Duration
                    </div>
                    <div class="mt-1 text-base text-gray-900 dark:text-white">
                        {{ number_format($booking->start_datetime->diffInMinutes($booking->end_datetime) / 60, 1) }} hours
                    </div>
                </div>

                {{-- Amount & Status --}}
                <div class="text-right">
                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                        Amount
                    </div>
                    <div class="mt-1 text-lg font-bold text-gray-900 dark:text-white">
                        ${{ number_format($booking->total_amount, 2) }}
                    </div>
                    <div class="mt-1">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                                @if($booking->status === 'confirmed') bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100
                                @elseif($booking->status === 'pending') bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100
                                @elseif($booking->status === 'cancelled') bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100
                                @else bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300
                                @endif">
                            {{ ucfirst($booking->status) }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Booking Reference --}}
            <div class="mt-2 pt-2 border-t border-gray-200 dark:border-gray-600">
                <span class="text-xs text-gray-500 dark:text-gray-400">
                    Booking ID: {{ $booking->public_id }}
                </span>
            </div>
        </div>
    @endforeach

    {{-- Summary Footer --}}
    <div class="mt-4 pt-4 border-t-2 border-gray-300 dark:border-gray-600">
        <div class="flex justify-between items-center">
            <div>
                <span class="text-base font-medium text-gray-700 dark:text-gray-300">
                    Total for {{ $bookings->count() }} days
                </span>
            </div>
            <div class="text-2xl font-bold text-primary-600 dark:text-primary-400">
                ${{ number_format($groupTotal, 2) }}
            </div>
        </div>
    </div>
</div>