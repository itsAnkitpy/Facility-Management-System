@extends('landing.layout')

@php
    $isStaffMode = $staffMode ?? false;
    $isTenantContext = isset($tenant) && $tenant;
    $landingTitle = $isStaffMode && $isTenantContext
        ? ($tenant->name . ' - Staff Portal')
        : ('Multi-Tenant Facility Management Platform - ' . config('app.name'));
    $metaDescription = $isStaffMode && $isTenantContext
        ? ('Admin access portal for ' . $tenant->name . ' staff and management')
        : 'Comprehensive multi-tenant facility management platform for property management companies';
@endphp

@section('title', $landingTitle)
@section('meta_description', $metaDescription)

@section('content')
    <section class="relative pt-10 pb-8 lg:pt-14 lg:pb-12 px-4 sm:px-6 lg:px-8 overflow-hidden">
        <div class="absolute -top-24 right-0 w-[460px] h-[460px] bg-sky-300/25 rounded-full blur-[110px]"></div>
        <div class="absolute -bottom-24 left-0 w-[420px] h-[420px] bg-blue-300/20 rounded-full blur-[110px]"></div>

        <div class="max-w-7xl mx-auto relative">
            <div class="lg:grid lg:grid-cols-12 lg:gap-14 items-center">
                <div class="lg:col-span-5 text-center lg:text-left mb-12 lg:mb-0">
                    <!-- <div class="inline-flex items-center space-x-2 px-4 py-2 bg-blue-50 border border-blue-100 rounded-full text-blue-700 text-sm font-semibold mb-7">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span>Powered by Pathwaytics Tech Inc</span>
                    </div> -->

                    <h1 class="text-5xl sm:text-6xl lg:text-7xl font-extrabold leading-[1.02] tracking-tight mb-6">
                        <span class="text-[#0f172a]">Connecting</span><br>
                        <span class="text-[#0f172a]">Residents.</span><br>
                        <span class="text-[#0f6ecd]">Simplifying Living.</span>
                    </h1>

                    <p class="text-lg text-slate-600 leading-relaxed mb-9 max-w-xl mx-auto lg:mx-0">
                        Reserve amenities, request maintenance, connect with trusted service providers, get quotes,
                        report and resolve issues - all with complete visibility in one powerful platform.
                    </p>

                    <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                        <a href="{{ url('/admin/login') }}"
                            class="inline-flex items-center justify-center px-8 py-3.5 bg-[#0f172a] hover:bg-[#111c34] text-white font-semibold rounded-full shadow-md transition-colors">
                            Login
                        </a>
                    </div>

                    @if($isStaffMode)
                        <p class="text-sm text-slate-500 mt-5">
                            Are you a resident?
                            <a href="{{ url('/') }}" class="text-sky-700 hover:text-sky-800 font-medium">Go to resident portal</a>
                        </p>
                    @endif

                    <div class="flex flex-wrap gap-6 text-sm text-slate-600 mt-10 justify-center lg:justify-start">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 inline-flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <span>99.9% Uptime</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 inline-flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 .757-.895 1.228-1.553.816l-3.106-1.941A1 1 0 017 9h10a1 1 0 01.659 1.756l-3.106 2.59C13.895 13.843 13 13.372 13 12.615V11z" />
                                </svg>
                            </span>
                            <span>Enterprise Security</span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div class="relative max-w-3xl mx-auto">
                        <div class="absolute -inset-5 bg-gradient-to-r from-sky-200/50 to-blue-200/40 blur-2xl rounded-[2rem]"></div>
                        <div class="relative">
                            @include('landing.components.dashboard-mockup')
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
