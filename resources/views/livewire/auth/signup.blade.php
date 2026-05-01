<div class="fade-in flex items-center justify-center min-h-[calc(100vh-180px)] py-8">
    <div class="w-full max-w-xl">
        <div class="mb-5 flex justify-center">
            <a href="{{ url('/') }}" class="inline-flex items-center justify-center">
                <img src="{{ asset('images/faviconlogo.png') }}" alt="LinkAbode Icon" class="h-[100px] w-auto">
            </a>
        </div>

        {{-- Error Message --}}
        @if($errorMessage)
            <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-xl flex items-center space-x-3">
                <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <p class="text-sm text-red-700">{{ $errorMessage }}</p>
            </div>
        @endif

        {{-- Signup Card --}}
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
            <div class="p-8">
                <h2 class="text-2xl font-bold text-gray-900">Create Your Account</h2>
                <p class="text-gray-500 mt-1">Register as a resident to get started</p>

                <form wire:submit.prevent="submitSignup" class="mt-8 space-y-6">

                    {{-- Section: Account Type --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Account Type</label>
                        <select wire:model.live="userType"
                            class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                            <option value="">Select account type</option>
                            <option value="owner">Owner — I own a unit</option>
                            <option value="tenant">Tenant — I'm renting a unit</option>
                        </select>
                        @error('userType') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror

                        {{-- Insurance Question (shown after type selection) --}}
                        @if($userType)
                            <div class="mt-4 p-4 bg-gray-50 rounded-xl border border-gray-200">
                                <p class="text-sm font-medium text-gray-700 mb-3">
                                    @if($userType === 'tenant')
                                        Do you have tenant insurance?
                                    @else
                                        Do you have home insurance?
                                    @endif
                                </p>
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
                                @error('hasInsurance') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>

                    {{-- Section: Personal Info --}}
                    <div class="space-y-4">
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider">Personal Information</label>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                            <input type="text" wire:model="name"
                                class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                                placeholder="John Doe">
                            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                                <input type="email" wire:model="email"
                                    class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                                    placeholder="you@example.com">
                                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none">
                                        <span class="text-base leading-none mr-1">🇨🇦</span>
                                        <span class="text-sm text-gray-500 font-medium">+1</span>
                                    </div>
                                    <input type="tel" wire:model="phone"
                                        class="w-full pl-[4.5rem] pr-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                                        placeholder="(604) 555-0123">
                                </div>
                                @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div x-data="{ show: false }">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                                <div class="relative">
                                    <input :type="show ? 'text' : 'password'" wire:model="password"
                                        class="w-full px-4 py-3 pr-12 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                                        placeholder="Min 8 characters">
                                    <button type="button" @click="show = !show"
                                        class="absolute inset-y-0 right-0 flex items-center pr-4 text-gray-400 hover:text-gray-600">
                                        <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div x-data="{ show: false }">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                                <div class="relative">
                                    <input :type="show ? 'text' : 'password'" wire:model="passwordConfirmation"
                                        class="w-full px-4 py-3 pr-12 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                                        placeholder="Confirm password">
                                    <button type="button" @click="show = !show"
                                        class="absolute inset-y-0 right-0 flex items-center pr-4 text-gray-400 hover:text-gray-600">
                                        <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('passwordConfirmation') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Section: Address (Google Places Autocomplete) --}}
                    <div class="space-y-4">
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider">Address</label>

                        {{-- Address Search Input --}}
                        <div x-data="addressAutocomplete()" x-init="initAutocomplete()">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Start typing your address
                                    <span class="text-gray-400 font-normal">(auto-suggests)</span>
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none">
                                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                        </svg>
                                    </div>
                                    <input type="text" x-ref="addressInput" id="address-autocomplete-input"
                                        class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                                        placeholder="e.g., 123 Main Street, Vancouver">
                                </div>
                            </div>

                            {{-- Auto-filled address fields (shown after selection) --}}
                            <template x-if="$wire.address">
                                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 mb-1">Street Address</label>
                                        <div class="flex items-center px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 text-gray-700 text-sm">
                                            <svg class="w-4 h-4 text-green-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                            </svg>
                                            <span x-text="$wire.address"></span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 mb-1">City</label>
                                        <div class="flex items-center px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 text-gray-700 text-sm">
                                            <svg class="w-4 h-4 text-green-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                            </svg>
                                            <span x-text="$wire.city"></span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 mb-1">Province</label>
                                        <div class="flex items-center px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 text-gray-700 text-sm">
                                            <svg class="w-4 h-4 text-green-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                            </svg>
                                            <span x-text="$wire.province"></span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 mb-1">Postal Code</label>
                                        <div class="flex items-center px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 text-gray-700 text-sm">
                                            <svg class="w-4 h-4 text-green-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                            </svg>
                                            <span x-text="$wire.postalCode"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Section: Building Details --}}
                    <div class="space-y-4">
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider">Building Details</label>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @if($sites->count() > 1)
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Building</label>
                                    <select wire:model="selectedSiteId"
                                        class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors">
                                        <option value="">Select building</option>
                                        @foreach($sites as $site)
                                            <option value="{{ $site->id }}">{{ $site->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('selectedSiteId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            @else
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Building</label>
                                    <input type="hidden" wire:model="selectedSiteId">
                                    <div class="px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-gray-700">
                                        {{ $sites->first()?->name ?? 'Default Building' }}
                                    </div>
                                </div>
                            @endif

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Number</label>
                                <input type="text" wire:model="unitNumber"
                                    class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors"
                                    placeholder="e.g., 302, 1A">
                                @error('unitNumber') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                    {{-- Info Notice --}}
                    <div class="flex items-start space-x-3 p-4 bg-amber-50 border border-amber-100 rounded-xl">
                        <svg class="w-5 h-5 text-amber-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                        </svg>
                        <p class="text-sm text-amber-800">Your account will need approval from building management before you can access all features.</p>
                    </div>

                    {{-- Submit --}}
                    <button type="submit" wire:loading.attr="disabled"
                        class="w-full py-3.5 px-6 bg-primary-600 text-white font-semibold rounded-xl hover:bg-primary-700 focus:ring-4 focus:ring-primary-200 transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center">
                        <span wire:loading.remove wire:target="submitSignup">Create Account</span>
                        <span wire:loading wire:target="submitSignup" class="flex items-center">
                            <svg class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Creating Account...
                        </span>
                    </button>
                </form>

                {{-- Login Link --}}
                <p class="text-center text-sm text-gray-500 mt-6">
                    Already have an account?
                    <a href="{{ url('/resident/login') }}" class="text-primary-600 hover:text-primary-700 font-medium">Login</a>
                </p>
            </div>
        </div>
    </div>
</div>

{{-- Google Maps JavaScript API for Places Autocomplete --}}
@push('scripts')
<script>
    // Wait for Google Maps to load, then define the Alpine component
    function addressAutocomplete() {
        return {
            initAutocomplete() {
                // Wait for google.maps to be available
                const checkGoogle = setInterval(() => {
                    if (typeof google !== 'undefined' && google.maps && google.maps.places) {
                        clearInterval(checkGoogle);
                        this.setupAutocomplete();
                    }
                }, 100);
            },
            setupAutocomplete() {
                const input = this.$refs.addressInput;
                const autocomplete = new google.maps.places.Autocomplete(input, {
                    types: ['address'],
                    componentRestrictions: { country: 'ca' },
                    fields: ['address_components', 'formatted_address'],
                });

                // Prevent form submission on Enter in autocomplete
                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') e.preventDefault();
                });

                autocomplete.addListener('place_changed', () => {
                    const place = autocomplete.getPlace();
                    if (!place.address_components) return;

                    let streetNumber = '';
                    let route = '';
                    let city = '';
                    let province = '';
                    let country = '';
                    let postalCode = '';

                    for (const component of place.address_components) {
                        const type = component.types[0];
                        switch (type) {
                            case 'street_number':
                                streetNumber = component.long_name;
                                break;
                            case 'route':
                                route = component.long_name;
                                break;
                            case 'locality':
                                city = component.long_name;
                                break;
                            case 'administrative_area_level_1':
                                province = component.long_name;
                                break;
                            case 'country':
                                country = component.long_name;
                                break;
                            case 'postal_code':
                                postalCode = component.long_name;
                                break;
                        }
                    }

                    // Build full street address
                    const fullAddress = streetNumber ? `${streetNumber} ${route}` : route;

                    // Push to Livewire
                    this.$wire.set('address', fullAddress);
                    this.$wire.set('city', city);
                    this.$wire.set('province', province);
                    this.$wire.set('country', country);
                    this.$wire.set('postalCode', postalCode);
                });
            }
        };
    }
</script>
<script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.api_key') }}&libraries=places" async defer></script>
@endpush
