<!DOCTYPE html>
<html lang="en" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Facility Booking' }} - {{ $kioskSite->name ?? 'Kiosk' }}</title>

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

    <style>
        body {
            background: linear-gradient(135deg, #ecfdf5 0%, #f0fdfa 50%, #ecfdf5 100%);
            background-attachment: fixed;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.4s ease-out;
        }

        /* Pulse animation for loading */
        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.5;
            }
        }

        .pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
    </style>

    @livewireStyles
</head>

<body class="h-full antialiased font-sans">
    <!-- Sticky Header -->
    <header class="sticky top-0 z-50 bg-white/80 backdrop-blur-xl border-b border-gray-200/50 shadow-sm">
        <div class="max-w-7xl mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <!-- Left: Site Info -->
                <div class="flex items-center space-x-4">
                    @if(isset($showBack) && $showBack)
                        <button onclick="history.back()" class="p-2 hover:bg-gray-100 rounded-xl transition-colors"
                            aria-label="Go back">
                            <svg class="w-6 h-6 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>
                    @endif

                    <div>
                        <h1 class="text-xl font-bold text-gray-900">{{ $kioskSite->name ?? 'Facility Booking' }}</h1>
                        <p class="text-sm text-gray-600">{{ $kioskDevice->location_label ?? 'Self-Service Kiosk' }}</p>
                    </div>
                </div>

                <!-- Right: Time & Status -->
                <div class="text-right">
                    <div id="current-time" class="text-lg font-semibold text-gray-900"></div>
                    <div class="text-sm text-gray-600">{{ now()->format('l, F j, Y') }}</div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 min-h-[calc(100vh-180px)]">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="bg-white/60 backdrop-blur-md border-t border-gray-200/50 mt-auto">
        <div class="max-w-7xl mx-auto px-6 py-6">
            <div class="flex items-center justify-between text-sm text-gray-600">
                <p>Need assistance? Contact site management</p>
                <p class="flex items-center space-x-2">
                    <span class="relative flex h-2.5 w-2.5">
                        <span
                            class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                    </span>
                    <span>System Online</span>
                </p>
            </div>
        </div>
    </footer>

    <!-- Live Clock Script -->
    <script>
        function updateClock() {
            const now = new Date();
            const hours = now.getHours();
            const minutes = now.getMinutes().toString().padStart(2, '0');
            const ampm = hours >= 12 ? 'PM' : 'AM';
            const displayHours = hours % 12 || 12;

            document.getElementById('current-time').textContent =
                `${displayHours}:${minutes} ${ampm}`;
        }

        updateClock();
        setInterval(updateClock, 1000);
    </script>

    @livewireScripts
</body>

</html>