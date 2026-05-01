<div class="p-4">
    <div class="space-y-4">
        @foreach($bookings as $booking)
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <div class="text-sm font-semibold text-gray-600 dark:text-gray-400 mb-1">
                            Day {{ $booking->day_number }}
                        </div>
                        <div class="text-lg font-bold text-gray-900 dark:text-white">
                            {{ $booking->start_datetime->timezone($timezone)->format('M d, Y') }}
                        </div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            {{ $booking->start_datetime->timezone($timezone)->format('l') }}
                        </div>
                    </div>

                    <div>
                        <div class="text-sm font-semibold text-gray-600 dark:text-gray-400 mb-1">
                            Time
                        </div>
                        <div class="text-base text-gray-900 dark:text-white">
                            {{ $booking->start_datetime->timezone($timezone)->format('g:i A') }} -
                            {{ $booking->end_datetime->timezone($timezone)->format('g:i A') }}
                        </div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            {{ number_format($booking->start_datetime->diffInHours($booking->end_datetime), 1) }} hours
                        </div>
                    </div>

                    <div>
                        <div class="text-sm font-semibold text-gray-600 dark:text-gray-400 mb-1">
                            Amount
                        </div>
                        <div class="text-base text-gray-900 dark:text-white">
                            ${{ number_format($booking->total_amount, 2) }}
                        </div>
                        <div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    @if($booking->status === 'confirmed') bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100
                                    @elseif($booking->status === 'pending') bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100
                                    @else bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300
                                    @endif">
                                {{ ucfirst($booking->status) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="mt-6 pt-4 border-t border-gray-200 dark:border-gray-700">
            <div class="flex justify-between items-center">
                <div class="text-lg font-semibold text-gray-700 dark:text-gray-300">
                    Total for {{ $bookings->count() }} days:
                </div>
                <div class="text-2xl font-bold text-gray-900 dark:text-white">
                    ${{ number_format($groupTotal, 2) }}
                </div>
            </div>
        </div>
    </div>
</div>