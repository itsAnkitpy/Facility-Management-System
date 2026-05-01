<div class="space-y-4">
    @php
        $registration = $getState();
        $documents = [
            'form_k' => ['label' => 'Form K', 'icon' => 'heroicon-o-document-text'],
            'insurance' => ['label' => 'Insurance Certificate', 'icon' => 'heroicon-o-shield-check'],
            'strata_form' => ['label' => 'Strata Form', 'icon' => 'heroicon-o-document-duplicate'],
        ];
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach($documents as $collection => $info)
            @php
                $media = $registration->getFirstMedia($collection);
            @endphp

            <div
                class="border rounded-lg p-4 {{ $media ? 'bg-success-50 dark:bg-success-900/20 border-success-300 dark:border-success-700' : 'bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700' }}">
                <div class="flex items-center gap-2 mb-2">
                    <x-filament::icon :icon="$info['icon']"
                        class="w-5 h-5 {{ $media ? 'text-success-600 dark:text-success-400' : 'text-gray-400' }}" />
                    <span
                        class="font-medium text-sm {{ $media ? 'text-success-700 dark:text-success-300' : 'text-gray-600 dark:text-gray-400' }}">
                        {{ $info['label'] }}
                    </span>
                </div>

                @if($media)
                    <div class="space-y-2">
                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate" title="{{ $media->file_name }}">
                            {{ $media->file_name }}
                        </p>
                        <p class="text-xs text-gray-400">
                            {{ number_format($media->size / 1024, 1) }} KB
                        </p>
                        <a href="{{ $media->getUrl() }}" target="_blank"
                            class="inline-flex items-center gap-1 text-xs text-primary-600 hover:text-primary-800 dark:text-primary-400">
                            <x-filament::icon icon="heroicon-o-eye" class="w-4 h-4" />
                            View Document
                        </a>
                    </div>
                @else
                    <p class="text-xs text-gray-400 italic">Not uploaded</p>
                @endif
            </div>
        @endforeach
    </div>

    @if(!$registration->hasDocument('form_k') && !$registration->hasDocument('insurance') && !$registration->hasDocument('strata_form'))
        <div class="text-center py-4 text-gray-500 dark:text-gray-400">
            <x-filament::icon icon="heroicon-o-document-minus" class="w-8 h-8 mx-auto mb-2 text-gray-400" />
            <p class="text-sm">No documents have been uploaded yet.</p>
        </div>
    @endif
</div>