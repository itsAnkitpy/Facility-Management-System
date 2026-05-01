<nav class="relative bg-white/90 backdrop-blur-sm border-b border-slate-200 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center space-x-3">
                <img src="{{ asset('images/faviconlogo.png') }}" alt="LinkAbode Icon" class="h-12 w-12 rounded-xl shadow-sm">
                <img src="{{ asset('images/bluelinkabode-logo.png') }}" alt="LinkAbode Logo" class="h-11 w-auto">
                {{-- <span class="text-xl font-semibold text-gray-900">{{ config('app.name', 'FMS') }}</span> --}}
            </div>
            <div class="flex items-center space-x-4">
                @if(isset($tenant) && $tenant)
                    <div
                        class="hidden sm:flex items-center space-x-2 px-3 py-1.5 bg-sky-50 rounded-full text-sky-700 text-sm font-medium border border-sky-100">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span>{{ $tenant->name }}</span>
                    </div>
                @endif
                @if(isset($tenant) && $tenant && !($staffMode ?? false))
                    <a href="{{ url('/resident/login') }}"
                        class="text-sm font-semibold text-[#0f172a] hover:text-[#0f6ecd] transition-colors duration-200">
                        Login
                    </a>
                    <a href="{{ url('/signup') }}"
                        class="px-6 py-2.5 bg-[#0f172a] hover:bg-[#0b1220] text-white text-sm font-medium rounded-full shadow-sm hover:shadow transition-colors duration-200">
                        Sign Up
                    </a>
                @elseif(isset($tenant) && $tenant && ($staffMode ?? false))
                    <a href="{{ url('/admin/login') }}"
                        class="text-sm font-semibold text-[#0f172a] hover:text-[#0f6ecd] transition-colors duration-200">
                        Login
                    </a>
                @else
                    <a href="{{ url('/admin/login') }}"
                        class="text-sm font-semibold text-[#0f172a] hover:text-[#0f6ecd] transition-colors duration-200">
                        Login
                    </a>
                @endif
            </div>
        </div>
    </div>
</nav>
