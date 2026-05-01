{{-- Booking Photos Section (Dashboard only) --}}
@if($isDashboard)
<div class="mt-8">
    <div class="bg-white/70 backdrop-blur-xl rounded-2xl shadow-lg border border-gray-100 p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2">
            <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            Facility Photos
        </h3>

        {{-- Flash Messages --}}
        @if($photoMessage)
            <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-700 text-sm flex items-center gap-2">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ $photoMessage }}
            </div>
        @endif
        @if($photoError)
            <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm flex items-center gap-2">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ $photoError }}
            </div>
        @endif

        <div class="grid md:grid-cols-2 gap-6">
            {{-- BEFORE PHOTOS --}}
            <div class="border border-gray-200 rounded-xl p-5">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="font-semibold text-gray-700 flex items-center gap-2">
                        <span class="w-8 h-8 bg-blue-100 text-blue-700 rounded-lg flex items-center justify-center text-sm font-bold">B</span>
                        Before Photos
                    </h4>
                    <span class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded-full">
                        {{ $this->beforePhotos->count() }}/5
                    </span>
                </div>

                {{-- Existing Photos Grid --}}
                @if($this->beforePhotos->count() > 0)
                    <div class="grid grid-cols-3 gap-2 mb-4">
                        @foreach($this->beforePhotos as $media)
                            <div class="relative group">
                                <img 
                                    src="{{ $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl() }}" 
                                    alt="Before photo" 
                                    class="w-full h-24 object-cover rounded-lg border border-gray-200"
                                    loading="lazy"
                                >
                                <div class="absolute bottom-0 left-0 right-0 bg-black/50 text-white text-[10px] px-1 py-0.5 rounded-b-lg truncate">
                                    {{ $media->created_at->format('M d, g:i A') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Upload Zone --}}
                @if($this->canUploadBefore() && $this->beforePhotos->count() < 5)
                    <form wire:submit.prevent="uploadBeforePhotos">
                        <div class="border-2 border-dashed border-blue-200 hover:border-blue-400 rounded-xl p-4 text-center transition-colors bg-blue-50/50">
                            <input 
                                type="file" 
                                wire:model="newBeforePhotos" 
                                multiple 
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-sm text-gray-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-100 file:text-blue-700 hover:file:bg-blue-200 cursor-pointer"
                            >
                            <p class="text-xs text-gray-500 mt-2">JPG, PNG or WebP • Max 10MB each</p>
                        </div>

                        {{-- Upload Preview --}}
                        @if(count($newBeforePhotos) > 0)
                            <div class="mt-3 flex items-center justify-between">
                                <span class="text-sm text-gray-600">{{ count($newBeforePhotos) }} file(s) selected</span>
                                <button 
                                    type="submit"
                                    class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition-colors"
                                    wire:loading.attr="disabled"
                                    wire:loading.class="opacity-50"
                                >
                                    <span wire:loading.remove wire:target="uploadBeforePhotos">Upload</span>
                                    <span wire:loading wire:target="uploadBeforePhotos">Uploading...</span>
                                </button>
                            </div>
                        @endif
                    </form>

                    {{-- Upload loading indicator --}}
                    <div wire:loading wire:target="newBeforePhotos" class="mt-2 text-sm text-gray-500 flex items-center gap-2">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        Processing files...
                    </div>
                @elseif(!$this->canUploadBefore())
                    <div class="p-3 bg-gray-50 rounded-lg text-sm text-gray-500 text-center">
                        @if($booking->status !== 'confirmed')
                            Upload not available — booking is not confirmed.
                        @elseif(now()->gte($booking->start_datetime))
                            Upload closed — booking has started.
                        @else
                            Upload not available.
                        @endif
                    </div>
                @else
                    <div class="p-3 bg-gray-50 rounded-lg text-sm text-gray-500 text-center">
                        Maximum photos reached (5/5).
                    </div>
                @endif
            </div>

            {{-- AFTER PHOTOS --}}
            <div class="border border-gray-200 rounded-xl p-5">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="font-semibold text-gray-700 flex items-center gap-2">
                        <span class="w-8 h-8 bg-amber-100 text-amber-700 rounded-lg flex items-center justify-center text-sm font-bold">A</span>
                        After Photos
                    </h4>
                    <span class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded-full">
                        {{ $this->afterPhotos->count() }}/5
                    </span>
                </div>

                {{-- Existing Photos Grid --}}
                @if($this->afterPhotos->count() > 0)
                    <div class="grid grid-cols-3 gap-2 mb-4">
                        @foreach($this->afterPhotos as $media)
                            <div class="relative group">
                                <img 
                                    src="{{ $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl() }}" 
                                    alt="After photo" 
                                    class="w-full h-24 object-cover rounded-lg border border-gray-200"
                                    loading="lazy"
                                >
                                <div class="absolute bottom-0 left-0 right-0 bg-black/50 text-white text-[10px] px-1 py-0.5 rounded-b-lg truncate">
                                    {{ $media->created_at->format('M d, g:i A') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Upload Zone --}}
                @php
                    $afterUploadEndTime = $this->getAfterUploadEndTime();
                @endphp
                @if($this->canUploadAfter() && $this->afterPhotos->count() < 5)
                    <form wire:submit.prevent="uploadAfterPhotos">
                        <div class="border-2 border-dashed border-amber-200 hover:border-amber-400 rounded-xl p-4 text-center transition-colors bg-amber-50/50">
                            <input 
                                type="file" 
                                wire:model="newAfterPhotos" 
                                multiple 
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-sm text-gray-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-amber-100 file:text-amber-700 hover:file:bg-amber-200 cursor-pointer"
                            >
                            <p class="text-xs text-gray-500 mt-2">JPG, PNG or WebP • Max 10MB each</p>
                        </div>

                        {{-- Upload Preview --}}
                        @if(count($newAfterPhotos) > 0)
                            <div class="mt-3 flex items-center justify-between">
                                <span class="text-sm text-gray-600">{{ count($newAfterPhotos) }} file(s) selected</span>
                                <button 
                                    type="submit"
                                    class="px-4 py-2 bg-amber-600 text-white text-sm font-semibold rounded-lg hover:bg-amber-700 transition-colors"
                                    wire:loading.attr="disabled"
                                    wire:loading.class="opacity-50"
                                >
                                    <span wire:loading.remove wire:target="uploadAfterPhotos">Upload</span>
                                    <span wire:loading wire:target="uploadAfterPhotos">Uploading...</span>
                                </button>
                            </div>
                        @endif
                    </form>

                    {{-- Upload loading indicator --}}
                    <div wire:loading wire:target="newAfterPhotos" class="mt-2 text-sm text-gray-500 flex items-center gap-2">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        Processing files...
                    </div>
                @elseif(!$this->canUploadAfter())
                    <div class="p-3 bg-gray-50 rounded-lg text-sm text-gray-500 text-center">
                        @if($booking->status !== 'confirmed')
                            Upload not available — booking is not confirmed.
                        @elseif($afterUploadEndTime && now()->lt($afterUploadEndTime))
                            Upload opens after the booking ends.
                        @else
                            Upload not available.
                        @endif
                    </div>
                @else
                    <div class="p-3 bg-gray-50 rounded-lg text-sm text-gray-500 text-center">
                        Maximum photos reached (5/5).
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endif
