{{-- Review Step for NEW Residents --}}
<div class="max-w-xl mx-auto">
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-teal-100 rounded-full mb-4">
            <svg class="w-8 h-8 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Review Your Information</h2>
        <p class="text-gray-600">Please confirm your details before submitting</p>
    </div>

    {{-- Personal Info --}}
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden mb-4">
        <div class="p-4 bg-gray-50 border-b border-gray-200">
            <h3 class="font-semibold text-gray-900">Personal Information</h3>
        </div>
        <div class="p-4 space-y-3">
            <div class="flex justify-between">
                <span class="text-gray-600">Type</span>
                <span class="font-medium text-gray-900 capitalize">{{ $userType }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-600">Name</span>
                <span class="font-medium text-gray-900">{{ $name }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-600">Email</span>
                <span class="font-medium text-gray-900">{{ $email }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-600">Phone</span>
                <span class="font-medium text-gray-900">{{ $phone }}</span>
            </div>
        </div>
    </div>

    {{-- Current Address & Unit --}}
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden mb-4">
        <div class="p-4 bg-gray-50 border-b border-gray-200">
            <h3 class="font-semibold text-gray-900">Current Address & New Unit</h3>
        </div>
        <div class="p-4">
            <p class="text-gray-900">
                {{ $streetNumber }} {{ $address }}, Unit {{ $unitNumber }}
            </p>
            <p class="text-gray-600">{{ $city }}, {{ $province }} {{ $postalCode }}</p>
            <p class="text-gray-600">{{ $country }}</p>
        </div>
    </div>

    {{-- Building & Move-in --}}
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden mb-4">
        <div class="p-4 bg-gray-50 border-b border-gray-200">
            <h3 class="font-semibold text-gray-900">Building & Move-in</h3>
        </div>
        <div class="p-4 space-y-3">
            <div class="flex justify-between">
                <span class="text-gray-600">Building</span>
                <span class="font-medium text-gray-900">
                    {{ $sites->firstWhere('id', $selectedSiteId)?->name ?? 'Unknown' }}
                </span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-600">Move-in Date</span>
                <span class="font-medium text-gray-900">{{ \Carbon\Carbon::parse($moveInDate)->format('M d, Y') }}</span>
            </div>
            @if(count(array_filter($parkingStalls)))
                <div class="flex justify-between">
                    <span class="text-gray-600">Parking Stalls</span>
                    <span class="font-medium text-gray-900">{{ implode(', ', array_filter($parkingStalls)) }}</span>
                </div>
            @endif
            @if($licensePlate)
                <div class="flex justify-between">
                    <span class="text-gray-600">License Plate</span>
                    <span class="font-medium text-gray-900">{{ $licensePlate }}</span>
                </div>
            @endif
        </div>
    </div>

    {{-- Access Items --}}
    @if(count($accessItems))
        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden mb-4">
            <div class="p-4 bg-gray-50 border-b border-gray-200">
                <h3 class="font-semibold text-gray-900">Access Items Received</h3>
            </div>
            <div class="p-4 flex flex-wrap gap-2">
                @foreach($accessItems as $item)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-teal-100 text-teal-800">
                        @switch($item)
                            @case('intercom') Intercom @break
                            @case('fob') Key Fob @break
                            @case('mailbox') Mailbox Key @break
                            @case('keys') Unit Keys @break
                        @endswitch
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Documents Summary --}}
    @php
        $hasDocuments = $formK || $insurance || $strataForm || $accessIntercom || $accessFob || $accessMailbox || $accessKeys;
    @endphp
    
    @if($hasDocuments)
        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden mb-4">
            <div class="p-4 bg-gray-50 border-b border-gray-200">
                <h3 class="font-semibold text-gray-900">Uploaded Documents</h3>
            </div>
            <div class="p-4 space-y-2">
                @if($formK)
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm text-gray-700">Form K</span>
                    </div>
                @endif
                @if($insurance)
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm text-gray-700">Insurance</span>
                    </div>
                @endif
                @if($strataForm)
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm text-gray-700">Strata Form</span>
                    </div>
                @endif
                @if($accessIntercom)
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm text-gray-700">Intercom Photo</span>
                    </div>
                @endif
                @if($accessFob)
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm text-gray-700">Fob Photo</span>
                    </div>
                @endif
                @if($accessMailbox)
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm text-gray-700">Mailbox Key Photo</span>
                    </div>
                @endif
                @if($accessKeys)
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm text-gray-700">Unit Keys Photo</span>
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="bg-gray-50 rounded-2xl border border-gray-200 p-4 mb-4">
            <p class="text-gray-500 text-sm text-center">No documents uploaded - you can add them later</p>
        </div>
    @endif

    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6">
        <div class="flex items-start space-x-3">
            <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <p class="text-sm text-amber-800">
                    <strong>Note:</strong> Your move-in registration will be reviewed by the property management. You'll receive an email once approved.
                </p>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-between">
        <button wire:click="goBack"
            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
            ← Back
        </button>
        <button wire:click="submitRegistration"
            class="px-8 py-3 bg-gradient-to-r from-teal-500 to-emerald-500 text-white font-semibold rounded-xl hover:from-teal-600 hover:to-emerald-600 transition-all shadow-lg shadow-teal-500/25">
            Submit Registration
        </button>
    </div>
</div>
