@extends('landing.layout')

@section('title', $tenant->name . ' - Staff Portal')
@section('meta_description', 'Admin access portal for ' . $tenant->name . ' staff and management')

@section('content')
    <section class="relative min-h-[80vh] flex items-center justify-center px-4 sm:px-6 lg:px-8 overflow-hidden">
        {{-- Background decorations --}}
        <div class="absolute -top-40 -right-40 w-[500px] h-[500px] bg-gradient-to-br from-slate-400/20 to-blue-400/15 rounded-full blur-[120px]"></div>
        <div class="absolute -bottom-40 -left-40 w-[500px] h-[500px] bg-gradient-to-tr from-blue-400/20 to-slate-400/15 rounded-full blur-[120px]"></div>

        <div class="relative z-10 max-w-lg w-full text-center">
            {{-- Tenant badge --}}
            <div class="inline-flex items-center space-x-2.5 px-5 py-2 bg-white/80 backdrop-blur-md rounded-full text-slate-700 text-sm font-semibold border border-slate-200/60 shadow-lg mb-8">
                <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                <span>{{ $tenant->name }}</span>
            </div>

            {{-- Heading --}}
            <h1 class="text-4xl sm:text-5xl font-extrabold leading-tight tracking-tight mb-4">
                <span class="text-[#1f364d]">Connecting Residents.</span><br>
                <span class="text-[#2ab8a2]">Simplifying Living.</span>
            </h1>

            <p class="text-lg text-gray-600 leading-relaxed mb-10 max-w-md mx-auto">
                Internal access for {{ $tenant->name }} administrators and management team.
            </p>

            {{-- Admin Login CTA --}}
            <a href="{{ url('/admin/login') }}"
                class="group relative inline-flex items-center justify-center px-10 py-3.5 bg-[#1f364d] hover:bg-[#1a2d40] text-white font-bold text-lg rounded-full shadow-lg shadow-[#1f364d]/20 hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                Get Started
            </a>

            {{-- Secondary link --}}
            <p class="text-sm text-gray-500 mt-8">
                Are you a resident?
                <a href="{{ url('/') }}" class="text-blue-600 hover:text-blue-700 font-medium">Go to Resident Portal →</a>
            </p>
        </div>
    </section>
@endsection
