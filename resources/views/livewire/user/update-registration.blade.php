<div class="fade-in py-6">
    <div class="max-w-2xl mx-auto">

        {{-- Back to Dashboard --}}
        <a href="{{ route('user.dashboard') }}"
           class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 mb-6 transition-colors">
            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Dashboard
        </a>

        {{-- Error Message --}}
        @if($errorMessage)
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl flex items-center space-x-3">
                <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <p class="text-sm text-red-700">{{ $errorMessage }}</p>
            </div>
        @endif

        {{-- REJECTED STATE --}}
        @if($isRejected)
            <div class="bg-white rounded-2xl shadow-xl border border-red-200 overflow-hidden">
                <div class="p-8 text-center">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h2 class="text-xl font-bold text-gray-900 mb-2">Registration Rejected</h2>
                    <p class="text-gray-500 mb-4">Your registration has been rejected by the property management team.</p>

                    @if($rejectionRemarks)
                        <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-left mt-4">
                            <h3 class="text-sm font-semibold text-red-800 mb-2">Reason for Rejection</h3>
                            <p class="text-sm text-red-700 whitespace-pre-wrap">{{ $rejectionRemarks }}</p>
                        </div>
                    @endif

                    <p class="text-sm text-gray-400 mt-6">
                        If you believe this was a mistake, please contact the property management office.
                    </p>
                </div>
            </div>

        {{-- EDIT FORM --}}
        @elseif($registration)
            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
                <div class="p-8">
                    <h2 class="text-2xl font-bold text-gray-900">Update Registration</h2>
                    <p class="text-gray-500 mt-1">Edit your details below.</p>

                    <form wire:submit.prevent="saveChanges" class="mt-8 space-y-8">

                        {{-- Section: Personal Info --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Personal Information</label>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                {{-- Name --}}
                                <div>
                                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                                    <input wire:model="name" type="text" id="name"
                                        class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                {{-- Email --}}
                                <div>
                                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                                    <input wire:model="email" type="email" id="email"
                                        class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                {{-- Phone --}}
                                <div>
                                    <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                                    <input wire:model="phone" type="text" id="phone"
                                        class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                                    @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Section: Building Details --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Building Details</label>

                            {{-- Building Name (read-only) --}}
                            @if($buildingName)
                                <div class="mb-4 p-3 bg-gray-50 rounded-xl border border-gray-200">
                                    <span class="text-xs text-gray-500">Building</span>
                                    <p class="text-sm font-medium text-gray-900">{{ $buildingName }}</p>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                {{-- Unit Number --}}
                                <div>
                                    <label for="unitNumber" class="block text-sm font-medium text-gray-700 mb-1">Unit Number</label>
                                    <input wire:model="unitNumber" type="text" id="unitNumber"
                                        class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                                    @error('unitNumber') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                {{-- Intercom Code --}}
                                <div>
                                    <label for="intercomCode" class="block text-sm font-medium text-gray-700 mb-1">Intercom Code</label>
                                    <input wire:model="intercomCode" type="text" id="intercomCode" placeholder="Optional"
                                        class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                                </div>
                            </div>

                            {{-- Insurance --}}
                            <div class="mt-4 p-4 bg-gray-50 rounded-xl border border-gray-200">
                                <p class="text-sm font-medium text-gray-700 mb-3">Do you have insurance?</p>
                                <div class="flex space-x-3">
                                    <button type="button" wire:click="$set('hasInsurance', true)"
                                        class="flex-1 py-2.5 px-4 rounded-lg border-2 text-sm font-medium transition-all
                                               {{ $hasInsurance === true ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-gray-200 text-gray-600 hover:border-gray-300' }}">
                                        Yes
                                    </button>
                                    <button type="button" wire:click="$set('hasInsurance', false)"
                                        class="flex-1 py-2.5 px-4 rounded-lg border-2 text-sm font-medium transition-all
                                               {{ $hasInsurance === false ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-gray-200 text-gray-600 hover:border-gray-300' }}">
                                        No
                                    </button>
                                </div>
                            </div>

                            {{-- License Plate --}}
                            <div class="mt-4">
                                <label for="licensePlate" class="block text-sm font-medium text-gray-700 mb-1">License Plate</label>
                                <input wire:model="licensePlate" type="text" id="licensePlate" placeholder="Optional"
                                    class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                            </div>

                            {{-- Parking Stalls --}}
                            <div class="mt-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Parking Stalls</label>
                                <div class="space-y-2">
                                    @foreach($parkingStalls as $index => $stall)
                                        <div class="flex items-center space-x-2">
                                            <input wire:model="parkingStalls.{{ $index }}" type="text"
                                                placeholder="Stall #{{ $index + 1 }}"
                                                class="flex-1 px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors text-sm">
                                            <button type="button" wire:click="removeParkingStall({{ $index }})"
                                                class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition-colors">
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                                </svg>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                                <button type="button" wire:click="addParkingStall"
                                    class="mt-2 text-sm text-primary-600 hover:text-primary-700 font-medium flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/>
                                    </svg>
                                    Add Parking Stall
                                </button>
                            </div>
                        </div>

                        {{-- Section: Address --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Address</label>

                            <div class="space-y-4">
                                <div>
                                    <label for="address" class="block text-sm font-medium text-gray-700 mb-1">Street Address</label>
                                    <input wire:model="address" type="text" id="address"
                                        class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                                    <div>
                                        <label for="city" class="block text-sm font-medium text-gray-700 mb-1">City</label>
                                        <input wire:model="city" type="text" id="city"
                                            class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                                    </div>
                                    <div>
                                        <label for="province" class="block text-sm font-medium text-gray-700 mb-1">Province</label>
                                        <input wire:model="province" type="text" id="province"
                                            class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                                    </div>
                                    <div>
                                        <label for="country" class="block text-sm font-medium text-gray-700 mb-1">Country</label>
                                        <input wire:model="country" type="text" id="country"
                                            class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                                    </div>
                                    <div>
                                        <label for="postalCode" class="block text-sm font-medium text-gray-700 mb-1">Postal Code</label>
                                        <input wire:model="postalCode" type="text" id="postalCode"
                                            class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Section: Documents --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Documents</label>
                            <p class="text-sm text-gray-500 mb-4">Upload new files to replace existing documents. Leave empty to keep current files.</p>

                            <div class="space-y-4">
                                {{-- Form K --}}
                                <div class="p-4 bg-gray-50 rounded-xl border border-gray-200">
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="text-sm font-medium text-gray-700">Form K</label>
                                        @if($existingFormK)
                                            <span class="text-xs text-gray-500 flex items-center">
                                                <svg class="w-3.5 h-3.5 mr-1 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                                </svg>
                                                {{ $existingFormK }}
                                            </span>
                                        @endif
                                    </div>
                                    <input wire:model="formK" type="file" accept=".pdf,.jpg,.jpeg,.png"
                                        class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 cursor-pointer">
                                    @error('formK') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                {{-- Insurance --}}
                                <div class="p-4 bg-gray-50 rounded-xl border border-gray-200">
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="text-sm font-medium text-gray-700">Insurance Certificate</label>
                                        @if($existingInsurance)
                                            <span class="text-xs text-gray-500 flex items-center">
                                                <svg class="w-3.5 h-3.5 mr-1 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                                </svg>
                                                {{ $existingInsurance }}
                                            </span>
                                        @endif
                                    </div>
                                    <input wire:model="insurance" type="file" accept=".pdf,.jpg,.jpeg,.png"
                                        class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 cursor-pointer">
                                    @error('insurance') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                {{-- Strata Form --}}
                                <div class="p-4 bg-gray-50 rounded-xl border border-gray-200">
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="text-sm font-medium text-gray-700">Strata Form</label>
                                        @if($existingStrataForm)
                                            <span class="text-xs text-gray-500 flex items-center">
                                                <svg class="w-3.5 h-3.5 mr-1 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                                </svg>
                                                {{ $existingStrataForm }}
                                            </span>
                                        @endif
                                    </div>
                                    <input wire:model="strataForm" type="file" accept=".pdf,.jpg,.jpeg,.png"
                                        class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 cursor-pointer">
                                    @error('strataForm') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Submit --}}
                        <div class="flex items-center justify-between pt-4 border-t border-gray-100">
                            <a href="{{ route('user.dashboard') }}" class="text-sm text-gray-500 hover:text-gray-700 transition-colors">Cancel</a>

                            <button type="submit"
                                wire:loading.attr="disabled"
                                wire:loading.class="opacity-50 cursor-not-allowed"
                                class="px-8 py-3 bg-primary-600 text-white font-semibold rounded-xl hover:bg-primary-700 focus:ring-4 focus:ring-primary-200 transition-all">
                                <span wire:loading.remove wire:target="saveChanges">Save Changes</span>
                                <span wire:loading wire:target="saveChanges" class="flex items-center">
                                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Saving...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
