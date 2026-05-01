@php
    $images = $getRecord()->getMedia('images');
    $imageCount = $images->count();
    $maxVisible = 3; // Maximum number of images to show before showing count badge
    $overlapOffset = 20; // Pixels to overlap each image
    $imageSize = 50; // Fixed size for all images (width and height in pixels)
    
    // Calculate how many images to actually display (exact count, not max)
    $imagesToShow = min($imageCount, $maxVisible);
    
    // Calculate container width: (number of images - 1) * overlap + image size
    // For 2 images: (2-1) * 20 + 50 = 70px
    // For 3 images: (3-1) * 20 + 50 = 90px
    $containerWidth = $imageCount > 1 
        ? (($imagesToShow - 1) * $overlapOffset + $imageSize)
        : $imageSize;
@endphp

<div class="flex items-center justify-center relative flex-shrink-0" style="width: {{ $containerWidth }}px; height: {{ $imageSize }}px; min-width: {{ $imageSize }}px;">
    @if($imageCount === 0)
        {{-- No images - show placeholder --}}
        <div 
            class="rounded-full border-2 border-gray-300 dark:border-gray-700 overflow-hidden flex-shrink-0 bg-gray-200 dark:bg-gray-700 flex items-center justify-center"
            style="width: {{ $imageSize }}px; height: {{ $imageSize }}px;"
            title="No image"
        >
            <svg class="w-6 h-6 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
        </div>
    @elseif($imageCount === 1)
        {{-- Single image --}}
        @php
            $firstImage = $images->first();
            // Use thumbnail if available, otherwise use original
            $imageUrl = $firstImage->hasGeneratedConversion('thumb') 
                ? $firstImage->getUrl('thumb') 
                : $firstImage->getUrl();
        @endphp
        <div 
            class="rounded-full border-2 border-white dark:border-gray-800 overflow-hidden shadow-sm flex-shrink-0"
            style="width: {{ $imageSize }}px; height: {{ $imageSize }}px;"
        >
            <img 
                src="{{ $imageUrl }}" 
                alt="{{ $firstImage->name }}"
                class="w-full h-full object-cover object-center"
                loading="lazy"
            />
        </div>
    @else
        {{-- Multiple images - stacked with overlap --}}
        @foreach($images->take($imagesToShow) as $index => $image)
            @php
                // Use thumbnail if available, otherwise use original
                $imageUrl = $image->hasGeneratedConversion('thumb') 
                    ? $image->getUrl('thumb') 
                    : $image->getUrl();
            @endphp
            <div 
                class="rounded-full border-2 border-white dark:border-gray-800 overflow-hidden shadow-sm flex-shrink-0"
                style="
                    position: absolute;
                    left: {{ $index * $overlapOffset }}px;
                    width: {{ $imageSize }}px;
                    height: {{ $imageSize }}px;
                    z-index: {{ $imagesToShow - $index }};
                "
            >
                <img 
                    src="{{ $imageUrl }}" 
                    alt="{{ $image->name }}"
                    class="w-full h-full object-cover object-center"
                    style="min-width: {{ $imageSize }}px; min-height: {{ $imageSize }}px;"
                    loading="lazy"
                />
            </div>
        @endforeach
        
        {{-- Count badge - positioned to overlap the rightmost visible image --}}
        <div 
            class="rounded-full bg-gray-900/95 dark:bg-gray-700/95 text-white text-xs font-semibold flex items-center justify-center border-2 border-white dark:border-gray-800 shadow-lg flex-shrink-0 pointer-events-none"
            style="
                position: absolute;
                left: {{ ($imagesToShow - 1) * $overlapOffset }}px;
                width: {{ $imageSize }}px;
                height: {{ $imageSize }}px;
                z-index: {{ $imagesToShow + 10 }};
            "
            title="{{ $imageCount }} {{ $imageCount === 1 ? 'image' : 'images' }}"
        >
            {{ $imageCount > $maxVisible ? '+' . ($imageCount - $maxVisible) : $imageCount }}
        </div>
    @endif
</div>

