<x-filament-panels::page>
    {{-- Header with View Mode Toggle --}}
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-2">
            {{-- List View Button --}}
            <x-filament::button :color="$this->viewMode === 'list' ? 'primary' : 'gray'"
                wire:click="$set('viewMode', 'list')" icon="heroicon-o-list-bullet" size="sm">
                List View
            </x-filament::button>

            {{-- Calendar View Button --}}
            <x-filament::button :color="$this->viewMode === 'calendar' ? 'primary' : 'gray'"
                wire:click="$set('viewMode', 'calendar')" icon="heroicon-o-calendar" size="sm">
                Calendar View
            </x-filament::button>
        </div>

        {{-- Legend (calendar mode only) --}}
        @if($this->viewMode === 'calendar')
            <div class="flex flex-wrap items-center gap-4 text-sm">
                <div class="flex items-center gap-1">
                    <span class="w-3 h-3 rounded" style="background-color: #059669"></span>
                    <span class="text-gray-600 dark:text-gray-400">Confirmed</span>
                </div>
                <div class="flex items-center gap-1">
                    <span class="w-3 h-3 rounded" style="background-color: #d97706"></span>
                    <span class="text-gray-600 dark:text-gray-400">Pending</span>
                </div>
                <div class="flex items-center gap-1">
                    <span class="w-3 h-3 rounded" style="background-color: #4b5563"></span>
                    <span class="text-gray-600 dark:text-gray-400">Completed</span>
                </div>
            </div>
        @endif
    </div>

    {{-- Content: Table or Calendar --}}
    @if($this->viewMode === 'list')
        {{-- Standard Filament table --}}
        {{ $this->table }}
    @else
        {{-- Calendar Widget --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4">
            @livewire($this->getCalendarWidget())
        </div>
    @endif
</x-filament-panels::page>