<div class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 py-8 px-4">
    <div class="max-w-2xl mx-auto">
        <div class="bg-slate-800/50 backdrop-blur-sm rounded-2xl shadow-xl border border-slate-700/50 p-8">

            @if($completed)
                <!-- Success -->
                <div class="text-center">
                    <div class="w-20 h-20 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-10 h-10 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <h1 class="text-2xl font-bold text-white mb-2">Done!</h1>
                    <p class="text-gray-400">{{ $successMessage }}</p>
                </div>

            @elseif(!$otpVerified)
                <!-- OTP Verification -->
                <div class="text-center mb-8">
                    <div class="text-5xl mb-4">{{ $showChannelSelection ? '📲' : ($otpChannel === 'sms' ? '📱' : '📧') }}</div>
                    <h1 class="text-2xl font-bold text-white mb-2">Verify Your Identity</h1>
                    <p class="text-gray-400">
                        To review quotes for request <span class="text-red-400 font-bold">{{ $issue->public_id }}</span>,
                        please verify your identity.
                    </p>
                </div>

                @if($errorMessage)
                    <div class="mb-6 p-4 bg-red-900/30 border border-red-700 rounded-lg text-red-200">
                        {{ $errorMessage }}
                    </div>
                @endif
                
                @if(session('otpResent'))
                    <div class="mb-6 p-3 bg-green-900/30 border border-green-700 rounded-lg text-green-200 text-center">
                        {{ session('otpResent') }}
                    </div>
                @endif

                @if($showChannelSelection)
                    <!-- Channel Selection -->
                    <div class="mb-6">
                        <p class="text-gray-300 text-sm mb-4 text-center">How would you like to receive your verification code?</p>
                        
                        <div class="grid grid-cols-2 gap-4 mb-6">
                            <button type="button" wire:click="$set('otpChannel', 'email')"
                                class="p-4 rounded-lg border-2 transition-all text-left
                                    {{ $otpChannel === 'email' ? 'border-red-500 bg-red-900/20' : 'border-slate-600 bg-slate-700 hover:border-slate-500' }}">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 rounded-full flex items-center justify-center {{ $otpChannel === 'email' ? 'bg-red-500 text-white' : 'bg-slate-600 text-gray-400' }}">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-white">Email</p>
                                        <p class="text-xs text-gray-400 truncate max-w-[100px]">{{ $issue->email }}</p>
                                    </div>
                                </div>
                            </button>
                            
                            <button type="button" wire:click="$set('otpChannel', 'sms')"
                                class="p-4 rounded-lg border-2 transition-all text-left
                                    {{ $otpChannel === 'sms' ? 'border-red-500 bg-red-900/20' : 'border-slate-600 bg-slate-700 hover:border-slate-500' }}">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 rounded-full flex items-center justify-center {{ $otpChannel === 'sms' ? 'bg-red-500 text-white' : 'bg-slate-600 text-gray-400' }}">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-white">SMS</p>
                                        <p class="text-xs text-gray-400 truncate max-w-[100px]">{{ $issue->phone ?: 'No phone' }}</p>
                                    </div>
                                </div>
                            </button>
                        </div>
                        
                        <!-- SMS Error -->
                        @if($smsError)
                            <div class="p-3 bg-red-900/30 border border-red-700 rounded-lg text-red-200 text-sm mb-4">
                                {{ $smsError }}
                            </div>
                        @endif
                        
                        <!-- Email Fallback -->
                        @if($showEmailFallback)
                            <div class="p-3 bg-yellow-900/30 border border-yellow-700 rounded-lg mb-4">
                                <div class="flex items-start space-x-2">
                                    <span class="text-yellow-500">⚠️</span>
                                    <div>
                                        <p class="text-yellow-200 text-sm font-medium">SMS not available</p>
                                        <button type="button" wire:click="switchToEmail" 
                                            class="text-red-400 text-sm underline hover:text-red-300 mt-1">
                                            Switch to email verification →
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <button wire:click="confirmChannelAndSendOtp" wire:loading.attr="disabled"
                            class="w-full py-4 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors">
                            <span wire:loading.remove wire:target="confirmChannelAndSendOtp">Send Verification Code</span>
                            <span wire:loading wire:target="confirmChannelAndSendOtp">Sending...</span>
                        </button>
                    </div>
                @else
                    <!-- OTP Input -->
                    <div class="mb-6">
                        <p class="text-gray-300 text-sm mb-4 text-center">
                            Enter the code sent to <strong class="text-white">{{ $otpChannel === 'sms' ? $issue->phone : $issue->email }}</strong>
                        </p>
                    </div>
                    
                    <form wire:submit.prevent="verifyOtp" class="space-y-6">
                        <div class="text-center">
                            <label class="block text-sm font-medium text-gray-300 mb-4">Enter 6-digit Code</label>
                            <input type="text" wire:model="otpCode" maxlength="6" placeholder="000000"
                                class="w-48 text-center text-3xl tracking-[0.5em] px-4 py-4 bg-slate-700 border border-slate-600 rounded-lg text-white focus:ring-2 focus:ring-red-500 focus:border-transparent mx-auto">
                        </div>

                        <button type="submit"
                            class="w-full py-4 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors">
                            <span wire:loading.remove wire:target="verifyOtp">Verify & View Quotes</span>
                            <span wire:loading wire:target="verifyOtp">Verifying...</span>
                        </button>
                        
                        <div class="text-center space-y-2">
                            <button type="button" wire:click="resendOtp" class="text-gray-400 hover:text-white text-sm underline">
                                Resend Code
                            </button>
                            @if($otpChannel === 'sms')
                                <div>
                                    <button type="button" wire:click="switchToEmail" class="text-red-400 hover:text-red-300 text-sm">
                                        Try email instead
                                    </button>
                                </div>
                            @endif
                        </div>
                    </form>
                @endif

            @else
                <!-- Quotes Review -->
                <div class="text-center mb-8">
                    <h1 class="text-2xl font-bold text-white mb-2">Review Quotes</h1>
                    <p class="text-gray-400">
                        Request: <span class="text-red-400 font-bold">{{ $issue->public_id }}</span>
                    </p>
                </div>

                @if($errorMessage)
                    <div class="mb-6 p-4 bg-red-900/30 border border-red-700 rounded-lg text-red-200">
                        {{ $errorMessage }}
                    </div>
                @endif

                <!-- Issue Summary -->
                <div class="bg-slate-700/30 rounded-lg p-4 mb-6">
                    <h3 class="text-white font-semibold mb-2">Issue Details</h3>
                    <p class="text-gray-300 text-sm">{{ $issue->description }}</p>
                </div>

                <!-- Quotes List -->
                @if($quotes->count() > 0)
                    <div class="space-y-4 mb-8">
                        @foreach($quotes as $quote)
                            <div class="bg-slate-700/50 rounded-lg p-6 border border-slate-600">
                                <div class="flex items-center justify-between mb-4">
                                    <div>
                                        <h3 class="text-white font-semibold">
                                            {{ $quote->vendor->company_name ?? $quote->vendor->name }}</h3>
                                        <p class="text-gray-400 text-sm">{{ $quote->vendor->service_category }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-2xl font-bold text-green-400">${{ number_format($quote->amount, 2) }}</p>
                                    </div>
                                </div>

                                @if($quote->notes)
                                    <p class="text-gray-300 text-sm mb-4 p-3 bg-slate-800/50 rounded">{{ $quote->notes }}</p>
                                @endif

                                <button wire:click="acceptQuote({{ $quote->id }})"
                                    class="w-full py-3 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg transition-colors">
                                    Accept This Quote
                                </button>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-8 text-gray-400">
                        <p>No quotes have been submitted yet.</p>
                    </div>
                @endif

                <!-- Resolved Externally -->
                <div class="border-t border-slate-700 pt-6">
                    <p class="text-gray-400 text-sm mb-4 text-center">
                        Already fixed the issue yourself or hired someone else?
                    </p>
                    <button wire:click="markResolvedExternally"
                        class="w-full py-3 bg-slate-700 hover:bg-slate-600 text-white font-semibold rounded-lg transition-colors">
                        Mark as Resolved Externally
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>