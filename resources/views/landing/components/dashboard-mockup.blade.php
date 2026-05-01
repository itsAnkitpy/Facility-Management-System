<div
    class="relative bg-gradient-to-br from-gray-50 to-white rounded-3xl p-6 shadow-2xl border border-gray-200/80 max-w-2xl mx-auto transform rotate-1 hover:rotate-0 transition-transform duration-500">
    <!-- Dashboard Header -->
    <div class="flex items-center justify-between mb-8">
        <h3 class="text-xl font-bold text-gray-900">Dashboard</h3>
        <div class="flex items-center space-x-4">
            <div class="hidden sm:flex items-center bg-white rounded-full px-4 py-2 shadow-sm border border-gray-200">
                <svg class="w-4 h-4 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <span class="text-sm text-gray-400">Search...</span>
            </div>
            <div
                class="p-2 bg-white rounded-full shadow-sm border border-gray-200 hover:border-sky-300 transition-colors">
                <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
            </div>
            <div class="w-9 h-9 bg-gradient-to-br from-sky-600 to-blue-700 rounded-full shadow-md"></div>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="bg-white rounded-2xl p-6 shadow-md border border-gray-200 mb-6 hover:shadow-lg transition-shadow">
        <div class="flex justify-between items-start mb-4">
            <h4 class="font-semibold text-gray-900">Facility Overview</h4>
            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
            </svg>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div>
                <div class="flex items-center space-x-1 mb-1">
                    <div class="w-2 h-2 rounded-full bg-gray-900"></div>
                    <span class="text-xs text-gray-500 font-medium">Total Units</span>
                </div>
                <p class="text-2xl font-bold text-gray-900">124</p>
            </div>
            <div>
                <div class="flex items-center space-x-1 mb-1">
                    <div class="w-2 h-2 rounded-full bg-blue-500"></div>
                    <span class="text-xs text-gray-500 font-medium">Occupied</span>
                </div>
                <p class="text-2xl font-bold text-blue-600">98</p>
            </div>
            <div>
                <div class="flex items-center space-x-1 mb-1">
                    <div class="w-2 h-2 rounded-full bg-amber-500"></div>
                    <span class="text-xs text-gray-500 font-medium">Maintenance</span>
                </div>
                <p class="text-2xl font-bold text-amber-600">12</p>
            </div>
            <div>
                <div class="flex items-center space-x-1 mb-1">
                    <div class="w-2 h-2 rounded-full bg-gray-300"></div>
                    <span class="text-xs text-gray-500 font-medium">Vacant</span>
                </div>
                <p class="text-2xl font-bold text-gray-600">14</p>
            </div>
        </div>
    </div>

    <!-- Bottom Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <!-- Chart Card -->
        <div class="bg-white rounded-2xl p-6 shadow-md border border-gray-200 hover:shadow-lg transition-shadow">
            <div class="flex justify-between items-start mb-6">
                <div>
                    <h4 class="font-semibold text-gray-900">Occupancy Rate</h4>
                    <p class="text-xs text-gray-500 mt-0.5">Current status</p>
                </div>
                <div class="p-1 bg-gray-50 rounded">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                </div>
            </div>
            <div class="relative flex items-center justify-center py-4">
                <!-- CSS Donut Chart -->
                <div class="w-32 h-32 rounded-full border-8 border-gray-100 relative">
                    <div
                        class="absolute inset-0 rounded-full border-8 border-blue-500 border-t-transparent border-r-transparent transform -rotate-45">
                    </div>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-xs text-gray-500">Total</span>
                        <span class="text-2xl font-bold text-gray-900">79%</span>
                    </div>
                </div>
            </div>
            <div class="flex justify-between text-xs text-gray-400 mt-4">
                <span>Q1: 72%</span>
                <span>Q2: 75%</span>
                <span>Q3: 79%</span>
            </div>
        </div>

        <!-- Activity Card -->
        <div class="bg-white rounded-2xl p-6 shadow-md border border-gray-200 hover:shadow-lg transition-shadow">
            <div class="flex justify-between items-center mb-6">
                <h4 class="font-semibold text-gray-900">Recent Requests</h4>
                <span class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded font-medium">Today</span>
            </div>
            <div class="space-y-4">
                <!-- Item 1 -->
                <div class="flex items-start space-x-3">
                    <div
                        class="w-8 h-8 rounded-full bg-gradient-to-br from-orange-400 to-orange-500 flex items-center justify-center flex-shrink-0 shadow-sm">
                        <span class="text-xs font-bold text-white">MR</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-gray-900 truncate">Maintenance Req</p>
                            <span
                                class="text-[10px] px-1.5 py-0.5 bg-amber-100 text-amber-700 rounded font-medium">Pending</span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5 truncate">Leak in Unit 402</p>
                    </div>
                </div>
                <!-- Item 2 -->
                <div class="flex items-start space-x-3">
                    <div
                        class="w-8 h-8 rounded-full bg-gradient-to-br from-blue-400 to-blue-500 flex items-center justify-center flex-shrink-0 shadow-sm">
                        <span class="text-xs font-bold text-white">BK</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-gray-900 truncate">Amenity Booking</p>
                            <span
                                class="text-[10px] px-1.5 py-0.5 bg-blue-100 text-blue-700 rounded font-medium">Approved</span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5 truncate">Clubhouse - Sat 2pm</p>
                    </div>
                </div>
                <!-- Item 3 -->
                <div class="flex items-start space-x-3">
                    <div
                        class="w-8 h-8 rounded-full bg-gradient-to-br from-purple-400 to-purple-500 flex items-center justify-center flex-shrink-0 shadow-sm">
                        <span class="text-xs font-bold text-white">VP</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-gray-900 truncate">Visitor Pass</p>
                            <span
                                class="text-[10px] px-1.5 py-0.5 bg-gray-100 text-gray-600 rounded font-medium">Active</span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5 truncate">Guest: John Doe</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
