<div class="max-w-2xl mx-auto py-8 px-4 sm:px-6">
    {{-- No intercom config available --}}
    @if(!$configId)
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
            <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
            </svg>
            <h2 class="text-lg font-semibold text-gray-900 mb-1">Intercom Requests Not Available</h2>
            <p class="text-gray-500">Intercom requests are not configured for this property. Please contact building management.</p>
        </div>
    @elseif($submitted)
        {{-- Success state --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-gray-900 mb-2">Request Submitted!</h2>
            <p class="text-gray-500 mb-1">Your intercom request has been submitted for review.</p>
            <p class="text-sm text-gray-400 mb-6">Reference: <span class="font-mono font-medium text-gray-700">{{ $publicId }}</span></p>

            <div class="flex justify-center gap-3">
                <a href="{{ route('user.requests') }}" class="inline-flex items-center px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700 transition-colors">
                    View My Requests
                </a>
                <a href="{{ route('user.dashboard') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200 transition-colors">
                    Back to Dashboard
                </a>
            </div>
        </div>
    @else
        {{-- Intercom Request Form --}}
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Intercom / Enterphone Request</h1>
            <p class="text-gray-500 mt-1">Submit a request to update your intercom directory listing.</p>
        </div>

        @if($submitError)
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <p class="text-sm text-red-800">{{ $submitError }}</p>
            </div>
        @endif

        <form wire:submit="submit" class="space-y-6">
            {{-- Resident Info (read-only) --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-sm font-semibold text-gray-900 uppercase tracking-wider mb-4">Your Information</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Name</label>
                        <p class="text-sm text-gray-900 bg-gray-50 px-3 py-2 rounded-lg">{{ $name ?: '—' }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Email</label>
                        <p class="text-sm text-gray-900 bg-gray-50 px-3 py-2 rounded-lg">{{ $email ?: '—' }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Phone</label>
                        <p class="text-sm text-gray-900 bg-gray-50 px-3 py-2 rounded-lg">{{ $phone ?: '—' }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Unit Number</label>
                        <p class="text-sm text-gray-900 bg-gray-50 px-3 py-2 rounded-lg">{{ $unitNumber ?: '—' }}</p>
                    </div>
                    @if($userType)
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                        <p class="text-sm text-gray-900 bg-gray-50 px-3 py-2 rounded-lg capitalize">{{ $userType }}</p>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Intercom Details --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h2 class="text-sm font-semibold text-gray-900 uppercase tracking-wider mb-4">Intercom Details</h2>

                <div class="space-y-5">
                    {{-- Display Name --}}
                    <div>
                        <label for="displayName" class="block text-sm font-medium text-gray-700 mb-1">
                            Display Name on Intercom
                        </label>
                        <input type="text" id="displayName" wire:model.live="displayName"
                               maxlength="30"
                               placeholder="e.g. SMITH"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm uppercase focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        <p class="text-xs text-gray-500 mt-1">
                            This name will appear on the building's intercom/enterphone directory. Maximum 30 characters.
                        </p>
                </div>
            </div>

            {{-- Consent to Disclose Information --}}
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-5">
                <h3 class="text-sm font-bold text-gray-900 mb-3">Consent to Disclose Information (Required)</h3>
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" wire:model.live="consentToDisclose"
                           class="mt-0.5 h-5 w-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 flex-shrink-0">
                    <span class="text-sm text-gray-700 leading-relaxed">
                        By checking this box, I agree that my contact information may be shared with staff and contractors for use related to this request for service.
                    </span>
                </label>
            </div>

            {{-- Disclaimer and Liability --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-sm font-bold text-gray-900 mb-3">Disclaimer and Liability</h3>
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" wire:model.live="acknowledged"
                           class="mt-0.5 h-5 w-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 flex-shrink-0">
                    <span class="text-sm text-gray-700 leading-relaxed">
                        By checking this box, I acknowledge that the Strata Corporation and Property Management are not liable for any issues or damages that may arise from the use or misuse of the Enterphone system. I also understand that the Strata Corporation and Property Management reserve the right to modify or revoke Enterphone access as deemed necessary.
                    </span>
                </label>
                @if(!$acknowledged && $submitError && str_contains($submitError, 'acknowledge'))
                    <p class="text-xs text-red-600 mt-2 ml-8">You must check this box to proceed.</p>
                @endif
            </div>

            {{-- Submit --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <button type="submit"
                        wire:loading.attr="disabled"
                        class="w-full py-3 px-4 bg-primary-600 text-white rounded-lg font-medium text-sm hover:bg-primary-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center">
                    <span wire:loading.remove wire:target="submit">
                        Submit Intercom Request
                    </span>
                    <span wire:loading wire:target="submit" class="flex items-center">
                        <svg class="animate-spin w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Submitting...
                    </span>
                </button>
            </div>
        </form>
    @endif

</div>
