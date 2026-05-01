<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Quick Links
        </x-slot>

        <x-slot name="description">
            Navigate to available resources
        </x-slot>

        <div class="grid gap-3">
            @forelse($this->getAccessibleLinks() as $link)
                <a href="{{ $link['url'] }}"
                    class="flex items-center gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <x-filament::icon :icon="$link['icon']" class="w-5 h-5 text-primary-500" />
                    <span class="font-medium text-gray-700 dark:text-gray-200">
                        {{ $link['label'] }}
                    </span>
                </a>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    No resources available. Contact your administrator for access.
                </p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>