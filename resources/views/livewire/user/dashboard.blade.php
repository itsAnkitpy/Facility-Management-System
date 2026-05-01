<div class="fade-in space-y-6 md:space-y-8">
    {{-- Welcome Header with Status --}}
    <div class="bg-white rounded-2xl border border-gray-100 p-6 md:p-8 shadow-sm relative overflow-hidden">
        {{-- Decorative abstract background blob --}}
        <div class="absolute -right-20 -top-20 w-64 h-64 bg-gradient-to-br from-primary-100 to-primary-50 rounded-full opacity-40 blur-3xl pointer-events-none"></div>
        <div class="absolute right-20 -bottom-20 w-48 h-48 bg-gradient-to-br from-blue-100 to-purple-50 rounded-full opacity-30 blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-5">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-900 tracking-tight">Welcome back, {{ $user->name }}!</h1>
                <div class="flex items-center gap-2 mt-2">
                    <span class="text-gray-500 font-medium">{{ ucfirst($user->user_type ?? 'Resident') }}</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-gray-300"></span>
                    <span class="text-gray-500 font-medium">Unit {{ $user->unit_number }}</span>
                </div>
            </div>
            
            <div class="inline-flex items-center px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm
                bg-{{ $statusInfo['color'] }}-50 text-{{ $statusInfo['color'] }}-700 border border-{{ $statusInfo['color'] }}-100 md:self-center self-start">
                <span class="relative flex h-2.5 w-2.5 mr-2.5">
                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-{{ $statusInfo['color'] }}-400 opacity-75"></span>
                  <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-{{ $statusInfo['color'] }}-500"></span>
                </span>
                {{ $statusInfo['title'] }}
            </div>
        </div>
    </div>

    {{-- Status Banner (non-active users only) --}}
    @if(!$canAccess)
        <div class="bg-gradient-to-r from-{{ $statusInfo['color'] }}-50 to-white border border-{{ $statusInfo['color'] }}-200 rounded-2xl p-6 shadow-sm overflow-hidden relative">
            <div class="absolute top-0 left-0 w-1 h-full bg-{{ $statusInfo['color'] }}-500"></div>
            
            <div class="flex flex-col md:flex-row md:items-center gap-5">
                <div class="w-12 h-12 bg-{{ $statusInfo['color'] }}-100 rounded-xl flex items-center justify-center flex-shrink-0 text-{{ $statusInfo['color'] }}-600">
                    @if($statusInfo['icon'] === 'clock')
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    @elseif($statusInfo['icon'] === 'x-circle')
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    @elseif($statusInfo['icon'] === 'upload')
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                    @else
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    @endif
                </div>
                
                <div class="flex-1">
                    <h3 class="text-base font-semibold text-gray-900">{{ $statusInfo['title'] }}</h3>
                    <p class="text-sm text-gray-600 mt-1">{{ $statusInfo['message'] }}</p>
                </div>

                @if($user->status === 'requires_reupload')
                    <div class="flex-shrink-0 pt-2 md:pt-0">
                        <a href="{{ route('user.registration') }}"
                           class="inline-flex items-center justify-center w-full md:w-auto px-5 py-2.5 bg-{{ $statusInfo['color'] }}-600 text-white text-sm font-medium rounded-xl shadow-sm shadow-{{ $statusInfo['color'] }}-200 hover:bg-{{ $statusInfo['color'] }}-700 hover:shadow transform hover:-translate-y-0.5 transition-all duration-200">
                            Update Registration
                            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Quick Access Section --}}
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest">Quick Access</h2>
            <div class="h-px bg-gray-200 flex-1 ml-4 hidden sm:block"></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            {{-- Book Amenity --}}
            @if($canAccess)
                <a href="{{ route('user.booking') }}"
                   class="group relative bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-xl hover:border-primary-100 hover:-translate-y-1 transition-all duration-300 overflow-hidden flex flex-col">
                    <div class="absolute inset-0 bg-gradient-to-br from-primary-50/0 to-primary-50/0 group-hover:from-primary-50/40 group-hover:to-transparent transition-colors duration-300 pointer-events-none"></div>
                    
                    <div class="relative z-10 flex items-start justify-between mb-6">
                        <div class="w-12 h-12 bg-gray-50 group-hover:bg-primary-50 group-hover:scale-110 rounded-xl flex items-center justify-center transition-all duration-300">
                            <svg class="w-6 h-6 text-gray-500 group-hover:text-primary-600 transition-colors duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-gray-50 group-hover:bg-primary-50 flex items-center justify-center transition-colors duration-300">
                            <svg class="w-4 h-4 text-gray-400 group-hover:text-primary-600 transition-colors duration-300 transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>
                    </div>
                    
                    <div class="relative z-10 mt-auto">
                        <h3 class="text-base font-bold text-gray-900 group-hover:text-primary-900 transition-colors duration-300">Book Amenity</h3>
                        <p class="text-sm text-gray-500 mt-1.5 leading-relaxed">Reserve common areas and facilities available in your property</p>
                    </div>
                </a>
            @else
                <div class="bg-gray-50 rounded-2xl border border-gray-100 p-6 opacity-60 cursor-not-allowed flex flex-col grayscale-[50%]">
                    <div class="flex items-start justify-between mb-6">
                        <div class="w-12 h-12 bg-white rounded-xl shadow-sm flex items-center justify-center">
                            <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-white shadow-sm flex items-center justify-center">
                            <svg class="w-4 h-4 text-gray-300" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-auto">
                        <h3 class="text-base font-bold text-gray-700">Book Amenity</h3>
                        <p class="text-sm text-gray-500 mt-1.5 leading-relaxed">Reserve common areas and facilities available in your property</p>
                    </div>
                </div>
            @endif

            {{-- My Bookings --}}
            @if($canAccess)
                <a href="{{ route('user.my-bookings') }}"
                   class="group relative bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-xl hover:border-primary-100 hover:-translate-y-1 transition-all duration-300 overflow-hidden flex flex-col">
                    <div class="absolute inset-0 bg-gradient-to-br from-primary-50/0 to-primary-50/0 group-hover:from-primary-50/40 group-hover:to-transparent transition-colors duration-300 pointer-events-none"></div>
                    
                    <div class="relative z-10 flex items-start justify-between mb-6">
                        <div class="w-12 h-12 bg-gray-50 group-hover:bg-primary-50 group-hover:scale-110 rounded-xl flex items-center justify-center transition-all duration-300">
                            <svg class="w-6 h-6 text-gray-500 group-hover:text-primary-600 transition-colors duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                            </svg>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-gray-50 group-hover:bg-primary-50 flex items-center justify-center transition-colors duration-300">
                            <svg class="w-4 h-4 text-gray-400 group-hover:text-primary-600 transition-colors duration-300 transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>
                    </div>
                    
                    <div class="relative z-10 mt-auto">
                        <h3 class="text-base font-bold text-gray-900 group-hover:text-primary-900 transition-colors duration-300">My Bookings</h3>
                        <p class="text-sm text-gray-500 mt-1.5 leading-relaxed">View, manage, or cancel your upcoming amenity reservations</p>
                    </div>
                </a>
            @else
                <div class="bg-gray-50 rounded-2xl border border-gray-100 p-6 opacity-60 cursor-not-allowed flex flex-col grayscale-[50%]">
                    <div class="flex items-start justify-between mb-6">
                        <div class="w-12 h-12 bg-white rounded-xl shadow-sm flex items-center justify-center">
                            <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                            </svg>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-white shadow-sm flex items-center justify-center">
                            <svg class="w-4 h-4 text-gray-300" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-auto">
                        <h3 class="text-base font-bold text-gray-700">My Bookings</h3>
                        <p class="text-sm text-gray-500 mt-1.5 leading-relaxed">View, manage, or cancel your upcoming amenity reservations</p>
                    </div>
                </div>
            @endif

            {{-- Update Registration --}}
            <a href="{{ route('user.registration') }}"
               class="group relative bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-xl hover:border-purple-100 hover:-translate-y-1 transition-all duration-300 overflow-hidden flex flex-col">
                <div class="absolute inset-0 bg-gradient-to-br from-purple-50/0 to-purple-50/0 group-hover:from-purple-50/40 group-hover:to-transparent transition-colors duration-300 pointer-events-none"></div>
                
                <div class="relative z-10 flex items-start justify-between mb-6">
                    <div class="w-12 h-12 bg-gray-50 group-hover:bg-purple-50 group-hover:scale-110 rounded-xl flex items-center justify-center transition-all duration-300">
                        <svg class="w-6 h-6 text-gray-500 group-hover:text-purple-600 transition-colors duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div class="w-8 h-8 rounded-full bg-gray-50 group-hover:bg-purple-50 flex items-center justify-center transition-colors duration-300">
                        <svg class="w-4 h-4 text-gray-400 group-hover:text-purple-600 transition-colors duration-300 transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </div>
                </div>
                
                <div class="relative z-10 mt-auto">
                    <h3 class="text-base font-bold text-gray-900 group-hover:text-purple-900 transition-colors duration-300">Registration</h3>
                    <p class="text-sm text-gray-500 mt-1.5 leading-relaxed">Update basic information or provide required documents</p>
                </div>
            </a>

            {{-- Report Issue --}}
            @if($canAccess)
                <a href="{{ route('user.issues.report') }}"
                   class="group relative bg-white rounded-2xl border border-gray-100 p-6 shadow-sm hover:shadow-xl hover:border-amber-100 hover:-translate-y-1 transition-all duration-300 overflow-hidden flex flex-col">
                    <div class="absolute inset-0 bg-gradient-to-br from-amber-50/0 to-amber-50/0 group-hover:from-amber-50/40 group-hover:to-transparent transition-colors duration-300 pointer-events-none"></div>
                    
                    <div class="relative z-10 flex items-start justify-between mb-6">
                        <div class="w-12 h-12 bg-gray-50 group-hover:bg-amber-50 group-hover:scale-110 rounded-xl flex items-center justify-center transition-all duration-300">
                            <svg class="w-6 h-6 text-gray-500 group-hover:text-amber-600 transition-colors duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-gray-50 group-hover:bg-amber-50 flex items-center justify-center transition-colors duration-300">
                            <svg class="w-4 h-4 text-gray-400 group-hover:text-amber-600 transition-colors duration-300 transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>
                    </div>
                    
                    <div class="relative z-10 mt-auto">
                        <h3 class="text-base font-bold text-gray-900 group-hover:text-amber-900 transition-colors duration-300">Report Issue</h3>
                        <p class="text-sm text-gray-500 mt-1.5 leading-relaxed">Submit maintenance requests or report facility problems</p>
                    </div>
                </a>
            @else
                <div class="bg-gray-50 rounded-2xl border border-gray-100 p-6 opacity-60 cursor-not-allowed flex flex-col grayscale-[50%]">
                    <div class="flex items-start justify-between mb-6">
                        <div class="w-12 h-12 bg-white rounded-xl shadow-sm flex items-center justify-center">
                            <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-white shadow-sm flex items-center justify-center">
                            <svg class="w-4 h-4 text-gray-300" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-auto">
                         <h3 class="text-base font-bold text-gray-700">Report Issue</h3>
                        <p class="text-sm text-gray-500 mt-1.5 leading-relaxed">Submit maintenance requests or report facility problems</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
