<div class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 py-8 px-4">
    <div class="max-w-2xl mx-auto">
        <div class="bg-slate-800/50 backdrop-blur-sm rounded-2xl shadow-xl border border-slate-700/50 p-8">

            @if($submitted)
                <!-- Already Submitted -->
                <div class="text-center">
                    <div class="w-20 h-20 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-10 h-10 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <h1 class="text-2xl font-bold text-white mb-2">Quote Submitted</h1>
                    <p class="text-gray-400 mb-6">
                        @if($errorMessage)
                            {{ $errorMessage }}
                        @else
                            Thank you! Your quote has been submitted successfully.
                            <br>The property manager will review and contact you if selected.
                        @endif
                    </p>

                    @if($quote && $quote->amount)
                        <div class="bg-slate-700/50 rounded-lg p-4 mb-6">
                            <p class="text-gray-400 text-sm">Your Quote</p>
                            <p class="text-3xl font-bold text-green-400">${{ number_format($quote->amount, 2) }}</p>
                        </div>
                    @endif
                </div>

            @else
                <!-- Quote Form -->
                <div class="text-center mb-8">
                    <div class="text-5xl mb-4">💰</div>
                    <h1 class="text-2xl font-bold text-white mb-2">Submit Your Quote</h1>
                    <p class="text-gray-400">You've been requested to provide a quote for a service</p>
                </div>

                @if($errorMessage)
                    <div class="mb-6 p-4 bg-red-900/30 border border-red-700 rounded-lg text-red-200">
                        {{ $errorMessage }}
                    </div>
                @endif

                <!-- Issue Summary -->
                <div class="bg-slate-700/50 rounded-lg p-6 mb-8">
                    <h3 class="text-lg font-semibold text-white mb-4">Issue Details</h3>
                    <dl class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-gray-400">Request ID</dt>
                            <dd class="text-white font-medium">{{ $issue->public_id }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Category</dt>
                            <dd class="text-white">{{ $issue->category?->name ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Type</dt>
                            <dd class="text-white">{{ $issue->type === 'outside' ? 'Outside Unit' : 'Inside Unit' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Location</dt>
                            <dd class="text-white">Unit {{ $issue->unit_number }}</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-gray-400">Description</dt>
                            <dd class="text-white">{{ $issue->description }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Vendor Info -->
                <div class="bg-blue-900/20 border border-blue-700/50 rounded-lg p-4 mb-8">
                    <p class="text-blue-300 text-sm">
                        📋 Submitting as: <strong>{{ $vendor->company_name ?? $vendor->name }}</strong>
                    </p>
                </div>

                <!-- Quote Form -->
                <form wire:submit.prevent="submitQuote" class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Quote Amount (USD) *</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-xl">$</span>
                            <input type="number" wire:model="amount" step="0.01" min="0" placeholder="0.00"
                                class="w-full pl-10 pr-4 py-4 bg-slate-700 border border-slate-600 rounded-lg text-white text-2xl placeholder-gray-500 focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                        </div>
                        @error('amount') <span class="text-red-400 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Notes / Details (Optional)</label>
                        <textarea wire:model="notes" rows="4"
                            placeholder="Include any details about the quote, such as materials, timeline, or conditions..."
                            class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white placeholder-gray-500 focus:ring-2 focus:ring-orange-500 focus:border-transparent resize-none"></textarea>
                        @error('notes') <span class="text-red-400 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="p-4 bg-yellow-900/30 border border-yellow-700 rounded-lg">
                        <p class="text-yellow-200 text-sm">
                            ⚠️ This quote request expires 48 hours after it was sent.
                            <br>Created: {{ $quote->created_at->format('M d, Y H:i') }}
                        </p>
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:loading.class="opacity-50 cursor-not-allowed"
                        class="w-full py-4 bg-orange-600 hover:bg-orange-700 text-white font-semibold rounded-lg transition-colors flex items-center justify-center gap-2">
                        <span wire:loading.remove>Submit Quote</span>
                        <span wire:loading>
                            <svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                                </circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            Submitting...
                        </span>
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>