<div class="flex h-full items-center gap-2">
    <img src="{{ asset('images/faviconlogo.png') }}" alt="LinkAbode Icon" class="h-8 w-auto rounded-lg">
    @if(!request()->routeIs('filament.admin.auth.login'))
        <img src="{{ asset('images/bluelinkabode-logo.png') }}" alt="LinkAbode" class="h-10 w-auto">
    @endif
</div>
