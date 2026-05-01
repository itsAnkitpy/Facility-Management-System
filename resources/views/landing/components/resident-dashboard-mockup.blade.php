<div class="relative bg-gradient-to-br from-gray-50 to-white rounded-3xl p-6 shadow-2xl border border-gray-200/80 max-w-2xl mx-auto transform -rotate-1 hover:rotate-0 transition-transform duration-500">
    <div class="flex items-center justify-between mb-6">
        <h3 class="text-2xl font-bold text-slate-900">Dashboard</h3>
        <div class="flex items-center space-x-3">
            <div class="hidden sm:flex items-center bg-white rounded-full px-4 py-2 shadow-sm border border-gray-200 min-w-[170px]">
                <svg class="w-4 h-4 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <span class="text-sm text-gray-400">Search...</span>
            </div>
            <div class="w-9 h-9 rounded-full bg-slate-100 border border-gray-200 flex items-center justify-center">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1" />
                </svg>
            </div>
            <div class="w-9 h-9 rounded-full bg-[#0f6ecd] text-white flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A9 9 0 1118.364 4.56M15 11a3 3 0 11-6 0 3 3 0 016 0zM12 14a6 6 0 00-6 6h12a6 6 0 00-6-6z" />
                </svg>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-md border border-gray-200 mb-5">
        <div class="flex items-center justify-between mb-4">
            <h4 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Book Amenity</h4>
            <span class="text-xs text-slate-400 font-semibold">Available Today</span>
        </div>
        <div class="grid grid-cols-3 gap-3">
            <div class="rounded-2xl border border-sky-100 bg-sky-50/70 p-4 text-center">
                <svg class="w-6 h-6 text-[#0f6ecd] mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M12 5v14" />
                </svg>
                <p class="text-xs font-semibold text-slate-700">Gym</p>
            </div>
            <div class="rounded-2xl border border-sky-100 bg-sky-50/70 p-4 text-center">
                <svg class="w-6 h-6 text-[#0f6ecd] mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 14h18M5 10h14M7 18h10" />
                </svg>
                <p class="text-xs font-semibold text-slate-700">Pool</p>
            </div>
            <div class="rounded-2xl border border-sky-100 bg-sky-50/70 p-4 text-center">
                <svg class="w-6 h-6 text-[#0f6ecd] mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h8M8 11h8M8 15h5m-8 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <p class="text-xs font-semibold text-slate-700">Clubhouse</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div class="bg-white rounded-2xl p-5 shadow-md border border-gray-200">
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-xl font-semibold text-slate-800">Reporting</h4>
                <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-400 inline-flex items-center justify-center text-xs font-semibold">%</span>
            </div>
            <p class="text-xs uppercase tracking-wide text-slate-400 mb-3">Community Health</p>
            <div class="mb-4">
                <div class="flex items-center justify-between text-xs text-slate-500 mb-1.5">
                    <span>Facility Status</span>
                    <span class="text-[#0f6ecd] font-semibold">94% Functional</span>
                </div>
                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-[#0f6ecd] rounded-full" style="width: 94%"></div>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2 text-center mb-4">
                <div class="rounded-xl bg-slate-50 py-2">
                    <p class="text-[10px] uppercase text-slate-400">Active Issues</p>
                    <p class="text-xl font-bold text-slate-900">03</p>
                </div>
                <div class="rounded-xl bg-slate-50 py-2">
                    <p class="text-[10px] uppercase text-slate-400">Resolved</p>
                    <p class="text-xl font-bold text-slate-900">28</p>
                </div>
            </div>
            <button class="w-full rounded-xl bg-[#0f172a] hover:bg-[#111c34] text-white text-sm font-semibold py-2.5 transition-colors">
                New Report
            </button>
        </div>

        <div class="bg-white rounded-2xl p-5 shadow-md border border-gray-200">
            <div class="flex items-center justify-between mb-4">
                <h4 class="text-xl font-semibold text-slate-800">Recent Activity</h4>
                <span class="text-xs text-slate-500 bg-slate-100 px-2 py-1 rounded-md font-medium">Today</span>
            </div>
            <div class="space-y-4">
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 rounded-full bg-blue-100 text-[#0f6ecd] inline-flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-800 truncate">Update Booking</p>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-blue-50 text-[#0f6ecd] font-medium">Tennis</span>
                        </div>
                        <p class="text-xs text-slate-500">Changed to Friday 4pm</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 rounded-full bg-amber-100 text-amber-600 inline-flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" />
                        </svg>
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-800 truncate">Report Issue</p>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-medium">Gym</span>
                        </div>
                        <p class="text-xs text-slate-500">Treadmill #4 malfunction</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 rounded-full bg-slate-100 text-slate-600 inline-flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8h2a2 2 0 012 2v9a2 2 0 01-2 2h-2m-6 0h6m-6 0a2 2 0 01-2-2v-9a2 2 0 012-2m0 0V6a2 2 0 012-2h2a2 2 0 012 2v2m-6 0h6" />
                        </svg>
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-800 truncate">Visitor Pass</p>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-medium">Guest</span>
                        </div>
                        <p class="text-xs text-slate-500">Access granted (1h ago)</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
