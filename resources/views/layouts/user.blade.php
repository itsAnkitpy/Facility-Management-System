<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Dashboard' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/faviconlogo.png') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet" />

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#0f6ecd',
                            700: '#0d5fb5',
                            800: '#17438b',
                            900: '#0f172a',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .fade-in { animation: fadeIn 0.3s ease-out; }

        /* Sidebar transition */
        .sidebar-transition {
            transition: transform 0.25s ease-in-out;
        }

        /* Backdrop fade */
        .backdrop-transition {
            transition: opacity 0.25s ease-in-out;
        }

        /* Dropdown transition */
        .dropdown-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.2s ease-out;
        }
        .dropdown-content.open {
            max-height: 300px;
        }

        /* Active nav indicator */
        .nav-active {
            background-color: #eff6ff;
            color: #0f6ecd;
            font-weight: 600;
        }
        .nav-active svg {
            color: #0f6ecd;
        }

        /* Scrollbar styling */
        .sidebar-scroll::-webkit-scrollbar {
            width: 4px;
        }
        .sidebar-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar-scroll::-webkit-scrollbar-thumb {
            background: #d1d5db;
            border-radius: 4px;
        }
    </style>

    @livewireStyles
</head>

@php
    $tenant = app()->bound('currentTenant') ? app('currentTenant') : null;
    $currentRoute = request()->route()?->getName() ?? '';
    $canAccess = auth()->check() && auth()->user()->status === 'active';
@endphp

<body class="h-full antialiased font-sans bg-gray-50">

@auth
    {{-- ============================================================ --}}
    {{-- AUTHENTICATED LAYOUT: Sidebar + Top Navbar + Content          --}}
    {{-- ============================================================ --}}

    <div class="flex h-full" x-data="{ sidebarOpen: false, profileOpen: false, reservationOpen: {{ in_array($currentRoute, ['user.booking', 'user.my-bookings', 'user.book.facility', 'user.book.facility.single', 'user.book.verify', 'user.book.create', 'user.book.success', 'user.booking.cancel']) ? 'true' : 'false' }}, reportingOpen: {{ in_array($currentRoute, ['user.issues', 'user.issues.report']) ? 'true' : 'false' }}, requestsOpen: {{ in_array($currentRoute, ['user.requests', 'user.requests.fob']) ? 'true' : 'false' }} }">

        {{-- Mobile backdrop --}}
        <div x-show="sidebarOpen"
             x-transition:enter="backdrop-transition" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="backdrop-transition" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false"
             class="fixed inset-0 z-40 bg-gray-900/50 lg:hidden"
             style="display: none;">
        </div>

        {{-- =================== SIDEBAR =================== --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-gray-200 sidebar-transition lg:translate-x-0 lg:static lg:z-auto flex flex-col">

            {{-- Branding --}}
            <div class="flex items-center justify-between h-20 px-5 border-b border-gray-100 flex-shrink-0">
                <a href="{{ route('user.dashboard') }}" class="flex items-center space-x-2 min-w-0">
                    <img src="{{ asset('images/faviconlogo.png') }}" alt="LinkAbode Icon" class="h-10 w-10 flex-shrink-0">
                    <img src="{{ asset('images/bluelinkabode-logo.png') }}" alt="LinkAbode" class="h-9 w-auto">
                </a>
                {{-- Mobile close --}}
                <button @click="sidebarOpen = false" class="p-1.5 rounded-lg hover:bg-gray-100 lg:hidden">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto sidebar-scroll">

                {{-- Dashboard --}}
                <a href="{{ route('user.dashboard') }}"
                   class="flex items-center px-3 py-3 rounded-lg text-base transition-colors
                          {{ $currentRoute === 'user.dashboard' ? 'nav-active' : 'text-gray-700 hover:bg-gray-50' }}">
                    <svg class="w-6 h-6 mr-3 {{ $currentRoute === 'user.dashboard' ? '' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    Dashboard
                </a>

                {{-- Reservation (dropdown) --}}
                <div>
                    <button @click="reservationOpen = !reservationOpen"
                            class="flex items-center justify-between w-full px-3 py-3 rounded-lg text-base transition-colors
                                   {{ in_array($currentRoute, ['user.booking', 'user.my-bookings', 'user.book.facility', 'user.book.facility.single', 'user.book.verify', 'user.book.create', 'user.book.success', 'user.booking.cancel']) ? 'nav-active' : 'text-gray-700 hover:bg-gray-50' }}">
                        <span class="flex items-center">
                            <svg class="w-6 h-6 mr-3 {{ in_array($currentRoute, ['user.booking', 'user.my-bookings', 'user.book.facility', 'user.book.facility.single', 'user.book.verify', 'user.book.create', 'user.book.success', 'user.booking.cancel']) ? '' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            Reservation
                        </span>
                        <svg :class="reservationOpen ? 'rotate-180' : ''" class="w-4 h-4 text-gray-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div :class="reservationOpen ? 'open' : ''" class="dropdown-content">
                        <div class="mt-1 ml-5 pl-3 border-l-2 border-gray-100 space-y-1">
                            @if($canAccess)
                                <a href="{{ route('user.booking') }}"
                                   class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors
                                          {{ $currentRoute === 'user.booking' ? 'text-primary-700 bg-primary-50 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                    Book Amenity
                                </a>
                                <a href="{{ route('user.my-bookings') }}"
                                   class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors
                                          {{ $currentRoute === 'user.my-bookings' ? 'text-primary-700 bg-primary-50 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                    My Bookings
                                </a>
                            @else
                                <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                    Book Amenity
                                </span>
                                <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                    My Bookings
                                </span>
                            @endif
                        </div>
                    </div>
                </div>



                {{-- Reporting (dropdown) --}}
                <div>
                    <button @click="reportingOpen = !reportingOpen"
                            class="flex items-center justify-between w-full px-3 py-3 rounded-lg text-base transition-colors
                                   {{ in_array($currentRoute, ['user.issues', 'user.issues.report']) ? 'nav-active' : 'text-gray-700 hover:bg-gray-50' }}">
                        <span class="flex items-center">
                            <svg class="w-6 h-6 mr-3 {{ in_array($currentRoute, ['user.issues', 'user.issues.report']) ? '' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            Reporting
                        </span>
                        <svg :class="reportingOpen ? 'rotate-180' : ''" class="w-4 h-4 text-gray-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div :class="reportingOpen ? 'open' : ''" class="dropdown-content">
                        <div class="mt-1 ml-5 pl-3 border-l-2 border-gray-100 space-y-1">
                            @if($canAccess)
                                <a href="{{ route('user.issues.report') }}"
                                   class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors
                                          {{ $currentRoute === 'user.issues.report' ? 'text-primary-700 bg-primary-50 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                    Report Issue
                                </a>
                                <a href="{{ route('user.issues') }}"
                                   class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors
                                          {{ $currentRoute === 'user.issues' ? 'text-primary-700 bg-primary-50 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                    My Requests
                                </a>
                            @else
                                <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                    Report Issue
                                </span>
                                <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                    My Requests
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Requests (dropdown) --}}
                <div>
                    <button @click="requestsOpen = !requestsOpen"
                            class="flex items-center justify-between w-full px-3 py-3 rounded-lg text-base transition-colors
                                   {{ in_array($currentRoute, ['user.requests', 'user.requests.fob']) ? 'nav-active' : 'text-gray-700 hover:bg-gray-50' }}">
                        <span class="flex items-center">
                            <svg class="w-6 h-6 mr-3 {{ in_array($currentRoute, ['user.requests', 'user.requests.fob']) ? '' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                            </svg>
                            Requests
                        </span>
                        <svg :class="requestsOpen ? 'rotate-180' : ''" class="w-4 h-4 text-gray-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div :class="requestsOpen ? 'open' : ''" class="dropdown-content">
                        <div class="mt-1 ml-5 pl-3 border-l-2 border-gray-100 space-y-1">
                            @if($canAccess)
                                <a href="{{ route('user.requests.fob') }}"
                                   class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors
                                          {{ $currentRoute === 'user.requests.fob' ? 'text-primary-700 bg-primary-50 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                    FOB / Key Request
                                </a>
                                <a href="{{ route('user.requests.intercom') }}"
                                   class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors
                                          {{ $currentRoute === 'user.requests.intercom' ? 'text-primary-700 bg-primary-50 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                    Intercom / Enterphone
                                </a>
                                <a href="{{ route('user.requests') }}"
                                   class="flex items-center px-3 py-2 rounded-lg text-sm transition-colors
                                          {{ $currentRoute === 'user.requests' ? 'text-primary-700 bg-primary-50 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                    My Requests
                                </a>
                            @else
                                <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                    FOB / Key Request
                                </span>
                                <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                    Intercom / Enterphone
                                </span>
                                <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-not-allowed">
                                    <svg class="w-3.5 h-3.5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                    My Requests
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Quote (Coming Soon) --}}
                <div x-data="{ open: false }">
                    <button @click="open = !open"
                            class="flex items-center justify-between w-full px-3 py-3 rounded-lg text-base text-gray-400 cursor-default">
                        <span class="flex items-center">
                            <svg class="w-6 h-6 mr-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Quote
                        </span>
                        <div class="flex items-center space-x-1.5">
                            <span class="text-[10px] font-medium uppercase tracking-wider bg-gray-100 text-gray-500 px-1.5 py-0.5 rounded">Soon</span>
                            <svg :class="open ? 'rotate-180' : ''" class="w-4 h-4 text-gray-300 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    </button>
                    <div :class="open ? 'open' : ''" class="dropdown-content">
                        <div class="mt-1 ml-5 pl-3 border-l-2 border-gray-100 space-y-1">
                            <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-default">Insurance</span>
                            <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-default">Internet</span>
                            <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-default">Plumber</span>
                            <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-default">Electrician</span>
                            <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-default">Handyman</span>
                        </div>
                    </div>
                </div>

                {{-- Request (Coming Soon) --}}
                <div x-data="{ open: false }">
                    <button @click="open = !open"
                            class="flex items-center justify-between w-full px-3 py-3 rounded-lg text-base text-gray-400 cursor-default">
                        <span class="flex items-center">
                            <svg class="w-6 h-6 mr-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                            </svg>
                            Request
                        </span>
                        <div class="flex items-center space-x-1.5">
                            <span class="text-[10px] font-medium uppercase tracking-wider bg-gray-100 text-gray-500 px-1.5 py-0.5 rounded">Soon</span>
                            <svg :class="open ? 'rotate-180' : ''" class="w-4 h-4 text-gray-300 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    </button>
                    <div :class="open ? 'open' : ''" class="dropdown-content">
                        <div class="mt-1 ml-5 pl-3 border-l-2 border-gray-100 space-y-1">
                            <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-default">Intercom</span>
                            <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-default">Fob</span>
                            <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-default">Repair</span>
                            <span class="flex items-center px-3 py-2 rounded-lg text-sm text-gray-400 cursor-default">Information</span>
                        </div>
                    </div>
                </div>

            </nav>

            {{-- Sidebar footer --}}
            <div class="px-4 py-3 border-t border-gray-100 flex-shrink-0">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="text-xs font-bold text-primary-700">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-gray-900 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-gray-500 truncate">{{ ucfirst(auth()->user()->user_type ?? 'Resident') }} · Unit {{ auth()->user()->unit_number }}</p>
                    </div>
                </div>
            </div>
        </aside>

        {{-- =================== MAIN AREA =================== --}}
        <div class="flex-1 flex flex-col min-w-0 lg:ml-0">

            {{-- Top Navbar --}}
            <header class="sticky top-0 z-30 h-16 bg-white border-b border-gray-200 flex items-center justify-between px-4 sm:px-6 flex-shrink-0">
                {{-- Left: Hamburger (mobile) + Page context --}}
                <div class="flex items-center space-x-3">
                    <button @click="sidebarOpen = true" class="p-2 rounded-lg hover:bg-gray-100 lg:hidden">
                        <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    @isset($header)
                        {{ $header }}
                    @endisset
                </div>

                {{-- Right: Profile dropdown --}}
                <div class="relative" x-data="{ profileOpen: false }">
                    <button @click="profileOpen = !profileOpen" class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                        <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center">
                            <span class="text-xs font-bold text-primary-700">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                        </div>
                        <svg class="w-4 h-4 text-gray-400 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    {{-- Dropdown --}}
                    <div x-show="profileOpen" @click.away="profileOpen = false"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-gray-200 py-1 z-50"
                         style="display: none;">

                        {{-- User info --}}
                        <div class="px-4 py-3 border-b border-gray-100">
                            <p class="text-sm font-semibold text-gray-900">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ auth()->user()->email }}</p>
                        </div>

                        {{-- Links --}}
                        <div class="py-1">
                            <a href="{{ route('user.profile') }}" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <svg class="w-4 h-4 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                Profile
                            </a>
                            <a href="{{ route('user.registration') }}" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <svg class="w-4 h-4 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                Registration
                            </a>
                        </div>

                        {{-- Sign out --}}
                        <div class="border-t border-gray-100 py-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <svg class="w-4 h-4 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Content --}}
            <main class="flex-1 overflow-y-auto">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 py-6">
                    {{-- Flash Messages --}}
                    @if(session('success'))
                        <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-xl flex items-center space-x-3">
                            <svg class="w-5 h-5 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <p class="text-sm text-green-700">{{ session('success') }}</p>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-xl flex items-center space-x-3">
                            <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <p class="text-sm text-red-700">{{ session('error') }}</p>
                        </div>
                    @endif

                    {{ $slot }}
                </div>

                {{-- Footer --}}
                <footer class="border-t border-gray-100 mt-auto">
                    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4">
                        <div class="flex items-center justify-between text-xs text-gray-400">
                            <p>&copy; {{ date('Y') }} {{ $tenant?->name ?? 'Facility Management' }}</p>
                            <p class="flex items-center space-x-1.5">
                                <span class="relative flex h-1.5 w-1.5">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-primary-500"></span>
                                </span>
                                <span>Online</span>
                            </p>
                        </div>
                    </div>
                </footer>
            </main>
        </div>
    </div>

@else
    {{-- ============================================================ --}}
    {{-- GUEST LAYOUT: Clean centered layout (signup page)             --}}
    {{-- ============================================================ --}}

    <header class="sticky top-0 z-50 bg-white/80 backdrop-blur-xl border-b border-gray-200/50 shadow-sm">
        <div class="max-w-4xl mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <a href="{{ url('/') }}" class="flex items-center space-x-3">
                    <img src="{{ asset('images/bluelinkabode-logo.png') }}" alt="LinkAbode Logo" class="h-11 w-auto">
                    {{-- <h1 class="text-lg font-bold text-gray-900">{{ $tenant?->name ?? 'Resident Portal' }}</h1> --}}
                </a>
                <div class="flex items-center space-x-4">
                    <a href="{{ route('signup') }}"
                       class="px-4 py-2 bg-white text-primary-600 text-sm font-medium rounded-lg border border-primary-200 hover:bg-primary-50 transition-colors">
                        Sign Up
                    </a>
                    <a href="{{ url('/resident/login') }}"
                       class="px-4 py-2 bg-primary-600 text-white text-sm font-medium rounded-lg hover:bg-primary-700 transition-colors">
                        Resident Login
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 min-h-[calc(100vh-180px)]" style="background: linear-gradient(135deg, #eff6ff 0%, #f0f9ff 50%, #eff6ff 100%); background-attachment: fixed;">
        @if(session('success'))
            <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl">
                <p class="text-green-700">{{ session('success') }}</p>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl">
                <p class="text-red-700">{{ session('error') }}</p>
            </div>
        @endif
        {{ $slot }}
    </main>

    <footer class="bg-white/60 backdrop-blur-md border-t border-gray-200/50">
        <div class="max-w-4xl mx-auto px-6 py-6">
            <div class="flex items-center justify-between text-sm text-gray-600">
                <p>&copy; {{ date('Y') }} {{ 'Pathwaytics Tech Inc' }}</p>
                <p class="flex items-center space-x-2">
                    <!-- <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span> -->
                </p>
            </div>
        </div>
    </footer>
@endauth

    @livewireScripts
    @stack('scripts')
</body>

</html>
