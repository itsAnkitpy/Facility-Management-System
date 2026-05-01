{{-- Documents Step for EXISTING Residents --}}
<div class="max-w-xl mx-auto">
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-emerald-100 rounded-full mb-4">
            <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Upload Documents</h2>
        <p class="text-gray-600">Upload your documents (optional - can be added later)</p>
    </div>

    <div class="space-y-6">
        {{-- Form K Upload --}}
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Form K</label>
            @if($formK)
                <div class="flex items-center justify-between p-3 bg-emerald-50 border border-emerald-200 rounded-lg">
                    <div class="flex items-center space-x-3">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $formK->getClientOriginalName() }}</p>
                            <p class="text-xs text-gray-500">{{ number_format($formK->getSize() / 1024, 1) }} KB</p>
                        </div>
                    </div>
                    <button type="button" wire:click="removeDocument('formK')" class="text-red-500 hover:text-red-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @else
                <label
                    class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-emerald-400 hover:bg-emerald-50/50 transition-all">
                    <input type="file" wire:model="formK" class="hidden" accept=".pdf,.jpg,.jpeg,.png">
                    <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    <span class="text-sm text-gray-500">Click to upload Form K</span>
                </label>
            @endif
            @error('formK') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
        </div>

        {{-- Insurance Upload --}}
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Insurance Certificate</label>
            @if($insurance)
                <div class="flex items-center justify-between p-3 bg-emerald-50 border border-emerald-200 rounded-lg">
                    <div class="flex items-center space-x-3">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $insurance->getClientOriginalName() }}</p>
                            <p class="text-xs text-gray-500">{{ number_format($insurance->getSize() / 1024, 1) }} KB</p>
                        </div>
                    </div>
                    <button type="button" wire:click="removeDocument('insurance')" class="text-red-500 hover:text-red-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @else
                <label
                    class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-emerald-400 hover:bg-emerald-50/50 transition-all">
                    <input type="file" wire:model="insurance" class="hidden" accept=".pdf,.jpg,.jpeg,.png">
                    <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    <span class="text-sm text-gray-500">Click to upload Insurance</span>
                </label>
            @endif
            @error('insurance') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
        </div>

        {{-- Strata Form Upload --}}
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Strata Form</label>
            @if($strataForm)
                <div class="flex items-center justify-between p-3 bg-emerald-50 border border-emerald-200 rounded-lg">
                    <div class="flex items-center space-x-3">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $strataForm->getClientOriginalName() }}</p>
                            <p class="text-xs text-gray-500">{{ number_format($strataForm->getSize() / 1024, 1) }} KB</p>
                        </div>
                    </div>
                    <button type="button" wire:click="removeDocument('strataForm')" class="text-red-500 hover:text-red-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @else
                <label
                    class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-emerald-400 hover:bg-emerald-50/50 transition-all">
                    <input type="file" wire:model="strataForm" class="hidden" accept=".pdf,.jpg,.jpeg,.png">
                    <svg class="w-8 h-8 text-gray-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    <span class="text-sm text-gray-500">Click to upload Strata Form</span>
                </label>
            @endif
            @error('strataForm') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
        </div>
    </div>

    <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mt-6">
        <div class="flex items-start space-x-3">
            <svg class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <p class="text-sm text-blue-800">
                    <strong>Tip:</strong> Accepted formats: PDF, JPG, PNG. Max size: 10MB per file.
                </p>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-between pt-6">
        <button type="button" wire:click="skipDocuments"
            class="px-6 py-3 text-gray-600 hover:text-gray-800 font-medium transition-colors">
            Skip for now
        </button>
        <button type="button" wire:click="submitDocuments"
            class="px-8 py-3 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-semibold rounded-xl hover:from-emerald-600 hover:to-teal-600 transition-all shadow-lg shadow-emerald-500/25">
            Continue →
        </button>
    </div>
</div>