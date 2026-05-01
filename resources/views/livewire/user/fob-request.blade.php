<div class="max-w-2xl mx-auto py-8 px-4 sm:px-6">
    {{-- No FOB config available --}}
    @if(!$configId)
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
            <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            <h2 class="text-lg font-semibold text-gray-900 mb-1">FOB Requests Not Available</h2>
            <p class="text-gray-500">FOB requests are not configured for this property. Please contact building management.</p>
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
            <p class="text-gray-500 mb-1">Your FOB request has been submitted for review.</p>
            <p class="text-sm text-gray-400 mb-6">Reference: <span class="font-mono font-medium text-gray-700">{{ $publicId }}</span></p>

            @if($paymentRequired && $totalAmount > 0)
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 mb-6">
                    <p class="text-sm text-amber-800">
                        <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                        </svg>
                        Payment of <strong>${{ number_format($totalAmount, 2) }}</strong> is required. You will be redirected to complete payment.
                    </p>
                </div>
            @endif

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
        {{-- FOB Request Form --}}
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">FOB / Key Request</h1>
            <p class="text-gray-500 mt-1">Submit a request for FOB access keys for your unit.</p>
        </div>

        {{-- Over limit warning --}}
        @if($overLimit)
            <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 mb-6">
                <div class="flex items-start">
                    <svg class="w-5 h-5 text-amber-600 mr-3 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                    </svg>
                    <div>
                        <p class="text-sm font-medium text-amber-800">FOB limit exceeded</p>
                        <p class="text-sm text-amber-700 mt-0.5">
                            You currently have <strong>{{ $currentFobCount }}</strong> FOB(s) and the maximum is <strong>{{ $maxPerResident }}</strong>.
                            You may still submit this request, but approval will be at the property manager's discretion.
                        </p>
                    </div>
                </div>
            </div>
        @endif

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

            {{-- FOB Selection --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-semibold text-gray-900 uppercase tracking-wider">FOB Selection</h2>
                    @if($currentFobCount > 0)
                        <span class="text-xs text-gray-500">
                            Current FOBs: <strong class="{{ $currentFobCount >= $maxPerResident ? 'text-amber-600' : 'text-gray-700' }}">{{ $currentFobCount }}/{{ $maxPerResident }}</strong>
                        </span>
                    @endif
                </div>

                <div class="space-y-3">
                    @foreach($items as $index => $item)
                        <div class="flex items-end gap-3 p-3 bg-gray-50 rounded-lg" wire:key="fob-item-{{ $index }}">
                            <div class="flex-1">
                                <label class="block text-xs font-medium text-gray-600 mb-1">FOB Type</label>
                                <select wire:model.live="items.{{ $index }}.fob_type_index" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                    @foreach($fobTypes as $typeIndex => $fobType)
                                        <option value="{{ $typeIndex }}">{{ $fobType['name'] }} — ${{ number_format($fobType['price'], 2) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="w-24">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Qty</label>
                                <input type="number" wire:model.live="items.{{ $index }}.qty" min="1" max="10" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm text-center focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                            <div class="w-24 text-right">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Subtotal</label>
                                <p class="text-sm font-medium text-gray-900 py-2">
                                    @php
                                        $ti = (int)($item['fob_type_index'] ?? 0);
                                        $q = max(0, (int)($item['qty'] ?? 0));
                                        $p = (float)($fobTypes[$ti]['price'] ?? 0);
                                    @endphp
                                    ${{ number_format($p * $q, 2) }}
                                </p>
                            </div>
                            @if(count($items) > 1)
                                <button type="button" wire:click="removeItem({{ $index }})" class="p-2 text-gray-400 hover:text-red-500 transition-colors" title="Remove">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if(count($items) < count($fobTypes))
                    <button type="button" wire:click="addItem" class="mt-3 inline-flex items-center text-sm text-primary-600 hover:text-primary-700 font-medium">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                        </svg>
                        Add Another FOB Type
                    </button>
                @endif
            </div>

            {{-- Strata Bylaw Info --}}
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-5">
                <h3 class="text-sm font-bold text-gray-900 mb-2">Strata Bylaw – Fobs:</h3>
                <ul class="list-disc list-inside text-sm text-gray-700 space-y-1">
                    <li>Regular FOB audits will be conducted, and any unregistered FOBs will be deactivated.</li>
                </ul>
            </div>

            {{-- Acknowledgement --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" wire:model.live="acknowledged"
                           class="mt-0.5 h-5 w-5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 flex-shrink-0">
                    <span class="text-sm text-gray-700 leading-relaxed">
                        <strong>Acknowledgement:</strong> By signing this form, I acknowledge that I have read and understood the Strata Bylaw regarding FOBs. I agree to comply with the terms set by the Strata Council and understand that FOBs are provided to owners, not tenants, unless accompanied by a completed 'Form K'.
                    </span>
                </label>
                @if(!$acknowledged && $submitError && str_contains($submitError, 'acknowledge'))
                    <p class="text-xs text-red-600 mt-2 ml-8">You must check this box to proceed.</p>
                @endif
            </div>

            {{-- Total & Submit --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                @if($paymentRequired && $totalAmount > 0)
                    <div class="flex items-center justify-between mb-4 pb-4 border-b border-gray-100">
                        <span class="text-sm font-medium text-gray-700">Total Amount</span>
                        <span class="text-xl font-bold text-gray-900">${{ number_format($totalAmount, 2) }}</span>
                    </div>
                @endif

                <button type="submit"
                        wire:loading.attr="disabled"
                        class="w-full py-3 px-4 bg-primary-600 text-white rounded-lg font-medium text-sm hover:bg-primary-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center">
                    <span wire:loading.remove wire:target="submit">
                        @if($paymentRequired && $totalAmount > 0)
                            Pay ${{ number_format($totalAmount, 2) }} & Submit Request
                        @else
                            Submit Request
                        @endif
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
