<footer class="relative mt-6 border-t border-slate-300 bg-[#eef1f5]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex items-center justify-between gap-6 flex-wrap lg:flex-nowrap">
            <div class="flex items-center">
                <img src="{{ asset('images/greylinkabode-logo.png') }}" alt="LinkAbode Logo" class="h-7 w-auto">
            </div>

            <div class="hidden md:flex items-center gap-8 text-sm font-semibold text-slate-500">
                <a href="#" class="hover:text-slate-700 transition-colors">Features</a>
                <a href="#" class="hover:text-slate-700 transition-colors">Solutions</a>
                <a href="#" class="hover:text-slate-700 transition-colors">Privacy Policy</a>
                <a href="#" class="hover:text-slate-700 transition-colors">Terms</a>
            </div>

            <p class="text-sm font-semibold text-slate-400 tracking-wide whitespace-nowrap">
                &copy; {{ date('Y') }} PATHWAYTICS TECH INC
            </p>
        </div>
    </div>
</footer>
