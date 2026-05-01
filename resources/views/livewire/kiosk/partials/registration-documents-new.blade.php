{{-- Documents & Access Items Step for NEW Residents --}}
<div class="max-w-xl mx-auto">
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-teal-100 rounded-full mb-4">
            <svg class="w-8 h-8 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Documents & Access Items</h2>
        <p class="text-gray-600">All items are optional - you can skip and add later</p>
    </div>

    {{-- Access Items Checkboxes --}}
    <div class="bg-teal-50 border border-teal-200 rounded-xl p-6 mb-6">
        <h3 class="font-semibold text-teal-800 mb-4">Which access items have you received?</h3>
        <div class="grid grid-cols-2 gap-3">
            @foreach([
                'intercom' => ['icon' => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z', 'label' => 'Intercom Code'],
                'fob' => ['icon' => 'M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z', 'label' => 'Key Fob'],
                'mailbox' => ['icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 'label' => 'Mailbox Key'],
                'keys' => ['icon' => 'M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z', 'label' => 'Unit Keys'],
            ] as $item => $config)
                <button type="button" wire:click="toggleAccessItem('{{ $item }}')"
                    class="flex items-center p-3 rounded-xl border-2 transition-all {{ in_array($item, $accessItems) ? 'border-teal-500 bg-teal-100' : 'border-gray-200 bg-white hover:border-teal-300' }}">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center mr-3 {{ in_array($item, $accessItems) ? 'bg-teal-500 text-white' : 'bg-gray-100 text-gray-500' }}">
                        @if(in_array($item, $accessItems))
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        @else
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $config['icon'] }}" />
                            </svg>
                        @endif
                    </div>
                    <span class="text-sm font-medium {{ in_array($item, $accessItems) ? 'text-teal-800' : 'text-gray-700' }}">{{ $config['label'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Access Item Uploads (shown only if selected) --}}
    @if(count($accessItems) > 0)
        <div class="space-y-4 mb-6">
            <h3 class="font-semibold text-gray-800">Upload photos of access items (optional)</h3>
            
            @if(in_array('intercom', $accessItems))
                <div class="bg-white border border-gray-200 rounded-xl p-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Intercom Code Photo</label>
                    @if($accessIntercom)
                        <div class="flex items-center justify-between p-3 bg-teal-50 border border-teal-200 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <svg class="w-6 h-6 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span class="text-sm text-gray-700">{{ $accessIntercom->getClientOriginalName() }}</span>
                            </div>
                            <button type="button" wire:click="removeDocument('accessIntercom')" class="text-red-500 hover:text-red-700">✕</button>
                        </div>
                    @else
                        <label class="flex items-center justify-center w-full h-16 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-teal-400 transition-all">
                            <input type="file" wire:model="accessIntercom" class="hidden" accept=".jpg,.jpeg,.png">
                            <span class="text-sm text-gray-500">Click to upload</span>
                        </label>
                    @endif
                </div>
            @endif

            @if(in_array('fob', $accessItems))
                <div class="bg-white border border-gray-200 rounded-xl p-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Key Fob Photo</label>
                    @if($accessFob)
                        <div class="flex items-center justify-between p-3 bg-teal-50 border border-teal-200 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <svg class="w-6 h-6 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span class="text-sm text-gray-700">{{ $accessFob->getClientOriginalName() }}</span>
                            </div>
                            <button type="button" wire:click="removeDocument('accessFob')" class="text-red-500 hover:text-red-700">✕</button>
                        </div>
                    @else
                        <label class="flex items-center justify-center w-full h-16 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-teal-400 transition-all">
                            <input type="file" wire:model="accessFob" class="hidden" accept=".jpg,.jpeg,.png">
                            <span class="text-sm text-gray-500">Click to upload</span>
                        </label>
                    @endif
                </div>
            @endif

            @if(in_array('mailbox', $accessItems))
                <div class="bg-white border border-gray-200 rounded-xl p-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mailbox Key Photo</label>
                    @if($accessMailbox)
                        <div class="flex items-center justify-between p-3 bg-teal-50 border border-teal-200 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <svg class="w-6 h-6 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span class="text-sm text-gray-700">{{ $accessMailbox->getClientOriginalName() }}</span>
                            </div>
                            <button type="button" wire:click="removeDocument('accessMailbox')" class="text-red-500 hover:text-red-700">✕</button>
                        </div>
                    @else
                        <label class="flex items-center justify-center w-full h-16 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-teal-400 transition-all">
                            <input type="file" wire:model="accessMailbox" class="hidden" accept=".jpg,.jpeg,.png">
                            <span class="text-sm text-gray-500">Click to upload</span>
                        </label>
                    @endif
                </div>
            @endif

            @if(in_array('keys', $accessItems))
                <div class="bg-white border border-gray-200 rounded-xl p-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Unit Keys Photo</label>
                    @if($accessKeys)
                        <div class="flex items-center justify-between p-3 bg-teal-50 border border-teal-200 rounded-lg">
                            <div class="flex items-center space-x-3">
                                <svg class="w-6 h-6 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span class="text-sm text-gray-700">{{ $accessKeys->getClientOriginalName() }}</span>
                            </div>
                            <button type="button" wire:click="removeDocument('accessKeys')" class="text-red-500 hover:text-red-700">✕</button>
                        </div>
                    @else
                        <label class="flex items-center justify-center w-full h-16 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-teal-400 transition-all">
                            <input type="file" wire:model="accessKeys" class="hidden" accept=".jpg,.jpeg,.png">
                            <span class="text-sm text-gray-500">Click to upload</span>
                        </label>
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- Standard Documents --}}
    <div class="space-y-4 mb-6">
        <h3 class="font-semibold text-gray-800">Standard Documents (optional)</h3>
        
        {{-- Form K --}}
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Form K</label>
            @if($formK)
                <div class="flex items-center justify-between p-3 bg-emerald-50 border border-emerald-200 rounded-lg">
                    <div class="flex items-center space-x-3">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm text-gray-700">{{ $formK->getClientOriginalName() }}</span>
                    </div>
                    <button type="button" wire:click="removeDocument('formK')" class="text-red-500 hover:text-red-700">✕</button>
                </div>
            @else
                <label class="flex items-center justify-center w-full h-16 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-emerald-400 transition-all">
                    <input type="file" wire:model="formK" class="hidden" accept=".pdf,.jpg,.jpeg,.png">
                    <span class="text-sm text-gray-500">Click to upload</span>
                </label>
            @endif
        </div>

        {{-- Insurance --}}
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Insurance Certificate</label>
            @if($insurance)
                <div class="flex items-center justify-between p-3 bg-emerald-50 border border-emerald-200 rounded-lg">
                    <div class="flex items-center space-x-3">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm text-gray-700">{{ $insurance->getClientOriginalName() }}</span>
                    </div>
                    <button type="button" wire:click="removeDocument('insurance')" class="text-red-500 hover:text-red-700">✕</button>
                </div>
            @else
                <label class="flex items-center justify-center w-full h-16 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-emerald-400 transition-all">
                    <input type="file" wire:model="insurance" class="hidden" accept=".pdf,.jpg,.jpeg,.png">
                    <span class="text-sm text-gray-500">Click to upload</span>
                </label>
            @endif
        </div>

        {{-- Strata Form --}}
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Strata Form</label>
            @if($strataForm)
                <div class="flex items-center justify-between p-3 bg-emerald-50 border border-emerald-200 rounded-lg">
                    <div class="flex items-center space-x-3">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm text-gray-700">{{ $strataForm->getClientOriginalName() }}</span>
                    </div>
                    <button type="button" wire:click="removeDocument('strataForm')" class="text-red-500 hover:text-red-700">✕</button>
                </div>
            @else
                <label class="flex items-center justify-center w-full h-16 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-emerald-400 transition-all">
                    <input type="file" wire:model="strataForm" class="hidden" accept=".pdf,.jpg,.jpeg,.png">
                    <span class="text-sm text-gray-500">Click to upload</span>
                </label>
            @endif
        </div>
    </div>

    <div class="flex items-center justify-between pt-4">
        <button type="button" wire:click="skipDocuments"
            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
            Skip for now
        </button>
        <button type="button" wire:click="submitDocuments"
            class="px-8 py-3 bg-gradient-to-r from-teal-500 to-emerald-500 text-white font-semibold rounded-xl hover:from-teal-600 hover:to-emerald-600 transition-all shadow-lg shadow-teal-500/25">
            Continue →
        </button>
    </div>
</div>
