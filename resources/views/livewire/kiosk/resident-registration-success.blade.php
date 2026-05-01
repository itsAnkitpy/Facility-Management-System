<div class="fade-in">
    <div class="max-w-lg mx-auto text-center py-12">
        {{-- Success Icon --}}
        <div
            class="inline-flex items-center justify-center w-24 h-24 bg-gradient-to-br from-emerald-400 to-teal-500 rounded-full mb-8">
            <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <h1 class="text-3xl font-bold text-gray-900 mb-4">Registration Submitted!</h1>

        <p class="text-lg text-gray-600 mb-8">
            Your registration has been submitted for review. You will receive an email once it's approved.
        </p>

        {{-- Registration ID Card --}}
        <div class="bg-white rounded-2xl border border-gray-200 p-6 mb-8 shadow-sm">
            <p class="text-sm text-gray-500 mb-2">Your Registration ID</p>
            <p class="text-3xl font-bold text-emerald-600 font-mono tracking-wider">{{ $registrationId }}</p>
            <p class="text-xs text-gray-400 mt-2">Save this ID for future reference</p>
        </div>

        @if($registration)
            <div class="bg-gray-50 rounded-xl p-4 mb-8 text-left">
                <h3 class="font-semibold text-gray-900 mb-3">Registration Summary</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Name:</span>
                        <span class="font-medium text-gray-900">{{ $registration->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Email:</span>
                        <span class="font-medium text-gray-900">{{ $registration->email }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Unit:</span>
                        <span class="font-medium text-gray-900">{{ $registration->unit_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Type:</span>
                        <span class="font-medium text-gray-900 capitalize">{{ $registration->user_type }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Status:</span>
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                            Pending Review
                        </span>
                    </div>
                </div>
            </div>
        @endif

        {{-- What Happens Next --}}
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 mb-8 text-left">
            <h3 class="font-semibold text-emerald-900 mb-3">What Happens Next?</h3>
            <ul class="space-y-2 text-sm text-emerald-800">
                <li class="flex items-start space-x-2">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Property management will review your registration</span>
                </li>
                <li class="flex items-start space-x-2">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                    <span>You'll receive an email once approved</span>
                </li>
                <li class="flex items-start space-x-2">
                    <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>You can then book facilities using this kiosk</span>
                </li>
            </ul>
        </div>

        {{-- Action Button --}}
        <button wire:click="goHome"
            class="px-8 py-4 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-semibold rounded-xl hover:from-emerald-600 hover:to-teal-600 transition-all shadow-lg shadow-emerald-500/25">
            Return to Home
        </button>
    </div>
</div>