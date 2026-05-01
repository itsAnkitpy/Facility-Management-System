@php
    $days = $getDays();
    $state = $getState() ?? [];
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div x-data="{
            days: @js($days),
            state: @js($state),
            copyFromDay: null,
            
            init() {
                // Ensure state is an object
                if (!this.state || typeof this.state !== 'object') {
                    this.state = {};
                }
                
                // Ensure state is initialized for all days
                const dayKeys = Object.keys(this.days);
                dayKeys.forEach(dayKey => {
                    if (!this.state[dayKey]) {
                        this.state[dayKey] = {
                            start: '09:00',
                            end: '22:00',
                            closed: false
                        };
                    }
                });
                this.updateField();
            },
            
            updateField() {
                // Create a deep copy to ensure Livewire detects the change
                const stateCopy = {};
                Object.keys(this.state).forEach(key => {
                    stateCopy[key] = {
                        start: this.state[key].start || '',
                        end: this.state[key].end || '',
                        closed: this.state[key].closed || false
                    };
                });
                @this.set('{{ $getStatePath() }}', stateCopy);
            },
            
            toggleClosed(dayKey) {
                if (!this.state[dayKey]) {
                    this.state[dayKey] = { closed: false, start: '09:00', end: '22:00' };
                }
                const currentClosed = this.state[dayKey].closed || false;
                this.state[dayKey].closed = !currentClosed;
                
                // KEEP times even when closed (they're just disabled, not cleared)
                // This ensures data consistency and allows quick reopening
                if (!this.state[dayKey].start) {
                    this.state[dayKey].start = '09:00';
                }
                if (!this.state[dayKey].end) {
                    this.state[dayKey].end = '22:00';
                }
                
                this.updateField();
            },
            
            copyHours() {
                if (!this.copyFromDay || !this.state[this.copyFromDay]) return;
                const sourceDay = this.state[this.copyFromDay];
                if (sourceDay.closed) return;
                
                Object.keys(this.days).forEach(dayKey => {
                    if (dayKey !== this.copyFromDay) {
                        if (!this.state[dayKey] || !this.state[dayKey].closed) {
                            this.state[dayKey] = {
                                start: sourceDay.start || '09:00',
                                end: sourceDay.end || '22:00',
                                closed: false
                            };
                        }
                    }
                });
                this.updateField();
                this.copyFromDay = null;
            }
        }" class="space-y-4">
        <div class="rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 p-4">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Set availability hours for each day
                </h3>
                <div class="flex items-center gap-2">
                    <select x-model="copyFromDay"
                        class="text-xs rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Copy from...</option>
                        @foreach($days as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="button" @click="copyHours()" :disabled="!copyFromDay"
                        class="text-xs px-3 py-1.5 rounded-md bg-primary-600 text-white hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        Copy Hours
                    </button>
                </div>
            </div>

            <div class="space-y-3">
                @foreach($days as $key => $label)
                    <div
                        class="flex items-center gap-4 p-3 rounded-md bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700">
                        <div class="w-28 text-sm font-medium text-gray-700 dark:text-gray-300">{{ $label }}</div>

                        <div class="flex-1 flex items-center gap-3" x-show="!state['{{ $key }}']?.closed">
                            <div class="flex items-center gap-2">
                                <label class="text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap">From</label>
                                <input type="time" x-model="state['{{ $key }}'].start" @change="updateField()"
                                    :disabled="state['{{ $key }}']?.closed"
                                    class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 disabled:opacity-50" />
                            </div>
                            <span class="text-gray-400 text-sm">to</span>
                            <div class="flex items-center gap-2">
                                <label class="text-xs text-gray-600 dark:text-gray-400 whitespace-nowrap">To</label>
                                <input type="time" x-model="state['{{ $key }}'].end" @change="updateField()"
                                    :disabled="state['{{ $key }}']?.closed"
                                    class="rounded-md border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 disabled:opacity-50" />
                            </div>
                        </div>

                        <div class="flex items-center gap-2" x-show="state['{{ $key }}']?.closed">
                            <span class="text-sm text-gray-500 dark:text-gray-400 italic">Closed</span>
                        </div>

                        <div class="flex items-center gap-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" :checked="state['{{ $key }}']?.closed || false"
                                    @change="toggleClosed('{{ $key }}')"
                                    class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:bg-gray-800 dark:border-gray-700" />
                                <span class="text-xs text-gray-600 dark:text-gray-400">Closed</span>
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-dynamic-component>