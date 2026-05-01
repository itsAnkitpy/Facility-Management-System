<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        @php
            $host = request()->getHost();
            $baseHost = config('app.url') ? parse_url(config('app.url'), PHP_URL_HOST) : null;
            $isTenant = false;
            $tenantName = null;
            
            if ($baseHost && $host !== $baseHost && !in_array($host, ['localhost', '127.0.0.1'], true)) {
                if (str_ends_with($host, '.'.$baseHost)) {
                    $isTenant = true;
                    $tenantDomain = str_before($host, '.'.$baseHost);
                    try {
                        $tenant = \App\Models\Tenant::where('domain', $tenantDomain)->first();
                        $tenantName = $tenant?->name;
                    } catch (\Exception $e) {
                        // Silent fail
                    }
                }
            }
            
            $loginUrl = url('/admin');
        @endphp

        <title>{{ $isTenant && $tenantName ? $tenantName . ' - ' : '' }}{{ config('app.name', 'Facility Management System') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet" />

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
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
                                    50: '#ecfdf5',
                                    100: '#d1fae5',
                                    200: '#a7f3d0',
                                    300: '#6ee7b7',
                                    400: '#34d399',
                                    500: '#10b981',
                                    600: '#059669',
                                    700: '#047857',
                                    800: '#065f46',
                                    900: '#064e3b',
                                }
                            }
                        }
                    }
                }
            </script>
        @endif

        <style>
            body {
                background: linear-gradient(135deg, #f0fdf4 0%, #fefce8 50%, #f0fdf4 100%);
                background-size: 200% 200%;
            }
            
            @keyframes subtleFloat {
                0%, 100% { transform: translateY(0px); }
                50% { transform: translateY(-10px); }
            }
            
            .subtle-float {
                animation: subtleFloat 8s ease-in-out infinite;
            }
        </style>
    </head>
    <body class="antialiased font-sans min-h-screen">
        <!-- Subtle Background Pattern -->
        <div class="fixed inset-0 opacity-30 pointer-events-none overflow-hidden">
            <div class="absolute top-20 right-20 w-64 h-64 bg-emerald-200/40 rounded-full blur-3xl subtle-float"></div>
            <div class="absolute bottom-20 left-20 w-64 h-64 bg-teal-200/40 rounded-full blur-3xl subtle-float" style="animation-delay: 2s;"></div>
        </div>

        <!-- Navigation -->
        <nav class="relative bg-white/80 backdrop-blur-sm border-b border-gray-200 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-16">
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-lg flex items-center justify-center shadow-sm">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </div>
                        <span class="text-xl font-semibold text-gray-900">{{ config('app.name', 'FMS') }}</span>
                    </div>
                    <div class="flex items-center space-x-4">
                        @if($isTenant && $tenantName)
                            <div class="hidden sm:flex items-center space-x-2 px-3 py-1.5 bg-emerald-50 rounded-full text-emerald-700 text-sm font-medium border border-emerald-100">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                                <span>{{ $tenantName }}</span>
                            </div>
                        @endif
                        <a href="{{ $loginUrl }}" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-medium rounded-lg shadow-sm hover:shadow transition-colors duration-200">
                            Login
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <section class="relative pt-20 pb-16 px-4 sm:px-6 lg:px-8">
            <div class="max-w-7xl mx-auto">
                <div class="text-center space-y-8">
                    @if($isTenant && $tenantName)
                        <div class="inline-flex items-center space-x-2 px-4 py-2 bg-emerald-50 rounded-full text-emerald-700 text-sm font-medium border border-emerald-100">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            <span>{{ $tenantName }}</span>
                        </div>
                    @endif

                    <h1 class="text-5xl sm:text-6xl lg:text-7xl font-bold text-gray-900 leading-tight">
                        Facility Management
                        <span class="block mt-2 text-emerald-600">System</span>
                    </h1>
                    
                    <p class="max-w-2xl mx-auto text-xl text-gray-600 leading-relaxed">
                        Streamline operations for residential complexes with a comprehensive digital platform for reservations, maintenance, and communication.
                    </p>

                    <div class="flex flex-col sm:flex-row gap-4 justify-center items-center pt-6">
                        <a href="{{ $loginUrl }}" class="px-8 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg shadow-md hover:shadow-lg transition-all duration-200">
                            Access Admin Portal
                        </a>
                        @if(!$isTenant)
                            <a href="#features" class="px-8 py-3 bg-white hover:bg-gray-50 text-gray-900 font-semibold rounded-lg border-2 border-gray-200 hover:border-emerald-200 shadow-sm hover:shadow transition-all duration-200">
                                Learn More
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        @if(!$isTenant)
        <section id="features" class="relative py-16 px-4 sm:px-6 lg:px-8">
            <div class="max-w-7xl mx-auto">
                <div class="text-center mb-12">
                    <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">
                        Powerful Features for
                        <span class="text-emerald-600">Modern Facilities</span>
                    </h2>
                    <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                        Everything you need to manage residential complexes efficiently
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Feature Card 1 -->
                    <div class="bg-white rounded-xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200 border border-gray-100">
                        <div class="w-12 h-12 bg-emerald-100 rounded-lg flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 mb-2">Reservation Management</h3>
                        <p class="text-gray-600 leading-relaxed">
                            Book amenities, parking, elevators, and guest rooms with real-time availability tracking and secure payment processing.
                        </p>
                    </div>

                    <!-- Feature Card 2 -->
                    <div class="bg-white rounded-xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200 border border-gray-100">
                        <div class="w-12 h-12 bg-emerald-100 rounded-lg flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 mb-2">Issue Reporting</h3>
                        <p class="text-gray-600 leading-relaxed">
                            Submit maintenance requests with SLA tracking, automated escalation workflows, and intelligent vendor management.
                        </p>
                    </div>

                    <!-- Feature Card 3 -->
                    <div class="bg-white rounded-xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200 border border-gray-100">
                        <div class="w-12 h-12 bg-emerald-100 rounded-lg flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 mb-2">Multi-Tenant Architecture</h3>
                        <p class="text-gray-600 leading-relaxed">
                            Isolated environments for property management companies with centralized super admin oversight and control.
                        </p>
                    </div>
                </div>
        </div>
        </section>
        @endif

        <!-- Footer -->
        <footer class="relative border-t border-gray-200 bg-white/50 backdrop-blur-sm mt-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <div class="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0">
                    <div class="flex items-center space-x-2">
                        <div class="w-6 h-6 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded flex items-center justify-center">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-900">{{ config('app.name', 'Facility Management System') }}</span>
                    </div>
                    <p class="text-sm text-gray-600">
                        &copy; {{ date('Y') }} All rights reserved.
                    </p>
                </div>
            </div>
        </footer>

        <script>
            // Smooth scroll for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });
        </script>
    </body>
</html>