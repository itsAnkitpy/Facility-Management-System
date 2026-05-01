{{-- Admin view: Before & After booking photos --}}
@php
    $record = $getRecord();

    // For multi-day, load photos from the day-1 anchor row
    $photoTarget = $record;
    if ($record->is_part_of_group && $record->booking_group_id) {
        $anchor = \App\Models\Booking::where('booking_group_id', $record->booking_group_id)
            ->where('day_number', 1)
            ->first();
        if ($anchor) {
            $photoTarget = $anchor;
        }
    }

    $beforePhotos = $photoTarget->getMedia('booking_photos_before');
    $afterPhotos = $photoTarget->getMedia('booking_photos_after');
    $hasAny = $beforePhotos->count() > 0 || $afterPhotos->count() > 0;
@endphp

@if($hasAny)
<div class="grid md:grid-cols-2 gap-6">
    {{-- Before Photos --}}
    <div>
        <h4 class="text-sm font-semibold text-gray-600 mb-3 flex items-center gap-2">
            <span class="w-6 h-6 bg-blue-100 text-blue-700 rounded flex items-center justify-center text-xs font-bold">B</span>
            Before Photos
            <span class="text-xs text-gray-400">({{ $beforePhotos->count() }})</span>
        </h4>
        @if($beforePhotos->count() > 0)
            <div class="grid grid-cols-3 gap-2">
                @foreach($beforePhotos as $media)
                    <div class="relative group">
                        <a href="{{ $media->getUrl() }}" target="_blank">
                            <img 
                                src="{{ $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl() }}" 
                                alt="Before photo" 
                                class="w-full h-24 object-cover rounded-lg border border-gray-200 hover:border-blue-400 transition-colors cursor-pointer"
                                loading="lazy"
                            >
                        </a>
                        <div class="text-[10px] text-gray-400 mt-0.5 text-center">
                            {{ $media->created_at->format('M d, g:i A') }}
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-400 italic">No before photos uploaded.</p>
        @endif
    </div>

    {{-- After Photos --}}
    <div>
        <h4 class="text-sm font-semibold text-gray-600 mb-3 flex items-center gap-2">
            <span class="w-6 h-6 bg-amber-100 text-amber-700 rounded flex items-center justify-center text-xs font-bold">A</span>
            After Photos
            <span class="text-xs text-gray-400">({{ $afterPhotos->count() }})</span>
        </h4>
        @if($afterPhotos->count() > 0)
            <div class="grid grid-cols-3 gap-2">
                @foreach($afterPhotos as $media)
                    <div class="relative group">
                        <a href="{{ $media->getUrl() }}" target="_blank">
                            <img 
                                src="{{ $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl() }}" 
                                alt="After photo" 
                                class="w-full h-24 object-cover rounded-lg border border-gray-200 hover:border-amber-400 transition-colors cursor-pointer"
                                loading="lazy"
                            >
                        </a>
                        <div class="text-[10px] text-gray-400 mt-0.5 text-center">
                            {{ $media->created_at->format('M d, g:i A') }}
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-400 italic">No after photos uploaded.</p>
        @endif
    </div>
</div>
@else
<p class="text-sm text-gray-400 italic text-center py-4">No facility photos have been uploaded for this booking.</p>
@endif
