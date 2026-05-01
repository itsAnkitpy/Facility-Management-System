<div class="space-y-3">
    @if(empty($permissions))
        <p class="text-sm text-gray-500 dark:text-gray-400">No permissions assigned to this role.</p>
    @else
        @php
            $accessMap = \App\Filament\Resources\RoleResource::ACCESS_MAP;
            $permNames = $permissions; // array of permission name strings

            // Determine access level per feature area
            $featureAccess = [];
            foreach ($accessMap as $moduleKey => $module) {
                foreach ($module['features'] as $featureKey => $feature) {
                    if ($feature['type'] === 'toggle') {
                        $hasAll = empty(array_diff($feature['permissions'], $permNames));
                        if ($hasAll) {
                            $featureAccess[$moduleKey][] = [
                                'label' => $feature['label'],
                                'level' => 'enabled',
                                'color' => 'info',
                            ];
                        }
                    } else {
                        $hasFullAccess = empty(array_diff($feature['full_access'], $permNames));
                        $hasReadOnly = empty(array_diff($feature['read_only'], $permNames));

                        if ($hasFullAccess) {
                            $featureAccess[$moduleKey][] = [
                                'label' => $feature['label'],
                                'level' => 'Full Access',
                                'color' => 'success',
                            ];
                        } elseif ($hasReadOnly) {
                            $featureAccess[$moduleKey][] = [
                                'label' => $feature['label'],
                                'level' => 'Read Only',
                                'color' => 'warning',
                            ];
                        }
                    }
                }
            }
        @endphp

        @forelse($featureAccess as $moduleKey => $features)
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">
                    {{ $accessMap[$moduleKey]['label'] }}
                </h4>
                <div class="flex flex-wrap gap-2">
                    @foreach($features as $f)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium
                            @if($f['color'] === 'success') bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200
                            @elseif($f['color'] === 'warning') bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200
                            @else bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200
                            @endif">
                            {{ $f['label'] }}
                            <span class="opacity-70">· {{ $f['level'] }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500 dark:text-gray-400">No permissions assigned to this role.</p>
        @endforelse
    @endif
</div>
