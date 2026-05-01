{{-- Review Step for EXISTING Residents --}}
<div class="max-w-xl mx-auto">
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-emerald-100 rounded-full mb-4">
            <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Review Your Information</h2>
        <p class="text-gray-600">Please confirm your details before submitting</p>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden mb-6">
        <div class="p-4 bg-gray-50 border-b border-gray-200">
            <h3 class="font-semibold text-gray-900">Registration Details</h3>
        </div>
        <div class="p-6 space-y-4">
            <div class="flex justify-between items-center py-2 border-b border-gray-100">
                <span class="text-gray-600">Type</span>
                <span class="font-medium text-gray-900 capitalize">{{ $userType }}</span>
            </div>
            <div class="flex justify-between items-center py-2 border-b border-gray-100">
                <span class="text-gray-600">Name</span>
                <span class="font-medium text-gray-900">{{ $name }}</span>
            </div>
            <div class="flex justify-between items-center py-2 border-b border-gray-100">
                <span class="text-gray-600">Email</span>
                <span class="font-medium text-gray-900">{{ $email }}</span>
            </div>
            <div class="flex justify-between items-center py-2 border-b border-gray-100">
                <span class="text-gray-600">Phone</span>
                <span class="font-medium text-gray-900">{{ $phone }}</span>
            </div>
            <div class="flex justify-between items-center py-2 border-b border-gray-100">
                <span class="text-gray-600">Unit Number</span>
                <span class="font-medium text-gray-900">{{ $unitNumber }}</span>
            </div>
            @if($fobNumber)
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <span class="text-gray-600">Fob Number</span>
                    <span class="font-medium text-gray-900">{{ $fobNumber }}</span>
                </div>
            @endif
            @if($intercomCode)
                <div class="flex justify-between items-center py-2">
                    <span class="text-gray-600">Intercom Code</span>
                    <span class="font-medium text-gray-900">{{ $intercomCode }}</span>
                </div>
            @endif
        </div>
    </div>

    {{-- Documents Summary --}}
    @if($formK || $insurance || $strataForm)
        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden mb-6">
            <div class="p-4 bg-gray-50 border-b border-gray-200">
                <h3 class="font-semibold text-gray-900">Uploaded Documents</h3>
            </div>
            <div class="p-6 space-y-3">
                @if($formK)
                    <div class="flex items-center space-x-3">
                        <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="text-gray-700">Form K: {{ $formK->getClientOriginalName() }}</span>
                    </div>
                @endif
                @if($insurance)
                    <div class="flex items-center space-x-3">
                        <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="text-gray-700">Insurance: {{ $insurance->getClientOriginalName() }}</span>
                    </div>
                @endif
                @if($strataForm)
                    <div class="flex items-center space-x-3">
                        <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="text-gray-700">Strata Form: {{ $strataForm->getClientOriginalName() }}</span>
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="bg-gray-50 rounded-2xl border border-gray-200 p-4 mb-6">
            <p class="text-gray-500 text-sm text-center">No documents uploaded - you can add them later</p>
        </div>
    @endif

    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6">
        <div class="flex items-start space-x-3">
            <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <p class="text-sm text-amber-800">
                    <strong>Note:</strong> Your registration will be reviewed by the property management. You'll receive
                    an email once approved.
                </p>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-between">
        <button wire:click="goBack" class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
            ← Back
        </button>
        <button wire:click="submitRegistration"
            class="px-8 py-3 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-semibold rounded-xl hover:from-emerald-600 hover:to-teal-600 transition-all shadow-lg shadow-emerald-500/25">
            Submit Registration
        </button>
    </div>
</div>