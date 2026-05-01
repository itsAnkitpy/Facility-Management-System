<div class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 py-8 px-4">
    <div class="max-w-3xl mx-auto">
        <!-- Step Progress Indicator -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                @php
                    $steps = [
                        1 => 'Type',
                        2 => 'Details',
                        3 => 'Info',
                        4 => 'Submit'
                    ];
                @endphp

                @foreach($steps as $stepNum => $stepName)
                    <div class="flex items-center {{ $stepNum < count($steps) ? 'flex-1' : '' }}">
                        <div class="flex flex-col items-center">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold
                                    {{ $step >= $stepNum ? 'bg-red-500 text-white' : 'bg-gray-700 text-gray-400' }}
                                    transition-all duration-300">
                                @if($step > $stepNum)
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7"></path>
                                    </svg>
                                @else
                                    {{ $stepNum }}
                                @endif
                            </div>
                            <span
                                class="text-xs mt-2 {{ $step >= $stepNum ? 'text-gray-300' : 'text-gray-500' }}">{{ $stepName }}</span>
                        </div>
                        @if($stepNum < count($steps))
                            <div
                                class="flex-1 h-1 mx-2 {{ $step > $stepNum ? 'bg-red-500' : 'bg-gray-700' }} transition-all duration-300">
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Main Card -->
        <div class="bg-slate-800/50 backdrop-blur-sm rounded-2xl shadow-xl border border-slate-700/50 p-8">

            <!-- Error Message -->
            @if($errorMessage)
                <div class="mb-6 p-4 bg-red-900/30 border border-red-700 rounded-lg text-red-200">
                    {{ $errorMessage }}
                </div>
            @endif

            <!-- STEP 1: Select Type -->
            @if($step === 1)
                <div class="text-center mb-8">
                    <h2 class="text-2xl font-bold text-white mb-2">What type of issue are you reporting?</h2>
                    <p class="text-gray-400">Select the category that best describes your issue</p>
                </div>

                <div class="grid md:grid-cols-2 gap-6">
                    <!-- Outside Unit -->
                    <button wire:click="selectType('outside')"
                        class="group p-6 bg-slate-700/50 rounded-xl border-2 border-slate-600 hover:border-blue-500 hover:bg-blue-900/20 transition-all duration-300">
                        <div class="text-5xl mb-4">🏢</div>
                        <h3 class="text-xl font-semibold text-white mb-2">Outside Unit</h3>
                        <p class="text-gray-400 text-sm">
                            Building premises, common areas, amenities
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="px-2 py-1 bg-blue-900/30 text-blue-300 text-xs rounded">Elevator</span>
                            <span class="px-2 py-1 bg-blue-900/30 text-blue-300 text-xs rounded">Parking</span>
                            <span class="px-2 py-1 bg-blue-900/30 text-blue-300 text-xs rounded">Lighting</span>
                        </div>
                        <p class="mt-4 text-green-400 text-sm">✓ No verification needed</p>
                    </button>

                    <!-- Inside Unit -->
                    <button wire:click="selectType('inside')"
                        class="group p-6 bg-slate-700/50 rounded-xl border-2 border-slate-600 hover:border-orange-500 hover:bg-orange-900/20 transition-all duration-300">
                        <div class="text-5xl mb-4">🏠</div>
                        <h3 class="text-xl font-semibold text-white mb-2">Inside Unit</h3>
                        <p class="text-gray-400 text-sm">
                            Private apartment issues, unit-specific problems
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="px-2 py-1 bg-orange-900/30 text-orange-300 text-xs rounded">Plumbing</span>
                            <span class="px-2 py-1 bg-orange-900/30 text-orange-300 text-xs rounded">Electrical</span>
                            <span class="px-2 py-1 bg-orange-900/30 text-orange-300 text-xs rounded">Appliance</span>
                        </div>
                        <p class="mt-4 text-yellow-400 text-sm">⚡ Email verification required</p>
                    </button>
                </div>
            @endif

            <!-- STEP 2: Details -->
            @if($step === 2)
                <div class="mb-6">
                    <button wire:click="goBack" class="text-gray-400 hover:text-white flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7">
                            </path>
                        </svg>
                        Back
                    </button>
                </div>

                <h2 class="text-2xl font-bold text-white mb-6">
                    {{ $issueType === 'outside' ? '🏢' : '🏠' }}
                    Describe the {{ $issueType === 'outside' ? 'Outside Unit' : 'Inside Unit' }} Issue
                </h2>

                <form wire:submit.prevent="submitDetails" class="space-y-6">
                    <!-- Category -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Issue Category *</label>
                        <select wire:model="categoryId"
                            class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white focus:ring-2 focus:ring-red-500 focus:border-transparent">
                            <option value="">Select a category...</option>
                            @foreach($categories as $category)
                                <option value="{{ $category['id'] }}">
                                    {{ $category['name'] }}
                                    ({{ $category['priority'] === 'high' ? '🔴' : ($category['priority'] === 'medium' ? '🟡' : '🟢') }}
                                    {{ ucfirst($category['priority']) }} Priority)
                                </option>
                            @endforeach
                        </select>
                        @error('categoryId') <span class="text-red-400 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <!-- Description -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Describe the Issue *</label>
                        <textarea wire:model="description" rows="5"
                            placeholder="Please describe the issue in detail. Include location, what happened, and any other relevant information..."
                            class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white placeholder-gray-500 focus:ring-2 focus:ring-red-500 focus:border-transparent resize-none"></textarea>
                        @error('description') <span class="text-red-400 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <!-- Date/Time -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">When did this occur? (Optional)</label>
                        <input type="datetime-local" wire:model="occurredAt"
                            class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        @error('occurredAt') <span class="text-red-400 text-sm mt-1">{{ $message }}</span> @enderror
                    </div>

                    <!-- File Upload -->
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-2">Attach Photos/Videos (Optional)</label>
                        <input type="file" wire:model="attachments" multiple accept="image/*,video/*,.pdf"
                            class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:bg-red-600 file:text-white file:cursor-pointer">

                        @if(count($attachments) > 0)
                            <div class="mt-3 space-y-2">
                                @foreach($attachments as $index => $file)
                                    <div class="flex items-center justify-between bg-slate-700/50 px-3 py-2 rounded">
                                        <span class="text-gray-300 text-sm">{{ $file->getClientOriginalName() }}</span>
                                        <button type="button" wire:click="removeAttachment({{ $index }})"
                                            class="text-red-400 hover:text-red-300">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M6 18L18 6M6 6l12 12"></path>
                                            </svg>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <button type="submit"
                        class="w-full py-4 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors">
                        Continue
                    </button>
                </form>
            @endif

            <!-- STEP 3: Personal Info + OTP -->
            @if($step === 3)
                <div class="mb-6">
                    <button wire:click="goBack" class="text-gray-400 hover:text-white flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7">
                            </path>
                        </svg>
                        Back
                    </button>
                </div>

                <h2 class="text-2xl font-bold text-white mb-6">Your Contact Information</h2>

                @if(!$otpSent || $issueType === 'outside')
                    <!-- Contact Form -->
                    <form wire:submit.prevent="{{ $issueType === 'outside' ? 'submitInfo' : 'sendOtp' }}" class="space-y-6">
                        <div class="grid md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Full Name *</label>
                                <input type="text" wire:model="name" placeholder="John Doe"
                                    class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white placeholder-gray-500 focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                @error('name') <span class="text-red-400 text-sm">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Unit Number *</label>
                                <input type="text" wire:model="unitNumber" placeholder="e.g., 302"
                                    class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white placeholder-gray-500 focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                @error('unitNumber') <span class="text-red-400 text-sm">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Email Address *</label>
                                <input type="email" wire:model="email" placeholder="john@example.com"
                                    class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white placeholder-gray-500 focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                @error('email') <span class="text-red-400 text-sm">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Phone Number{{ $issueType === 'inside' && $otpChannel === 'sms' ? ' *' : '' }}</label>
                                <input type="tel" wire:model="phone" placeholder="+1 555-1234"
                                    class="w-full px-4 py-3 bg-slate-700 border border-slate-600 rounded-lg text-white placeholder-gray-500 focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                @error('phone') <span class="text-red-400 text-sm">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        @if($issueType === 'inside')
                            {{-- OTP Channel Selection --}}
                            <div class="p-4 bg-slate-700/50 border border-slate-600 rounded-lg">
                                <p class="text-gray-300 text-sm mb-4">How would you like to receive your verification code?</p>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <button type="button" wire:click="$set('otpChannel', 'email')"
                                        class="p-4 rounded-lg border-2 transition-all text-left
                                            {{ $otpChannel === 'email' ? 'border-red-500 bg-red-900/20' : 'border-slate-600 bg-slate-800 hover:border-slate-500' }}">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 rounded-full flex items-center justify-center {{ $otpChannel === 'email' ? 'bg-red-500 text-white' : 'bg-slate-600 text-gray-400' }}">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-white">Email</p>
                                                <p class="text-xs text-gray-400 truncate max-w-[120px]">{{ $email ?: 'Enter email' }}</p>
                                            </div>
                                        </div>
                                    </button>
                                    
                                    <button type="button" wire:click="$set('otpChannel', 'sms')"
                                        class="p-4 rounded-lg border-2 transition-all text-left
                                            {{ $otpChannel === 'sms' ? 'border-red-500 bg-red-900/20' : 'border-slate-600 bg-slate-800 hover:border-slate-500' }}">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 rounded-full flex items-center justify-center {{ $otpChannel === 'sms' ? 'bg-red-500 text-white' : 'bg-slate-600 text-gray-400' }}">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                                </svg>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-white">SMS</p>
                                                <p class="text-xs text-gray-400 truncate max-w-[120px]">{{ $phone ?: 'Enter phone' }}</p>
                                            </div>
                                        </div>
                                    </button>
                                </div>
                            </div>
                            
                            {{-- SMS Error --}}
                            @if($smsError)
                                <div class="p-3 bg-red-900/30 border border-red-700 rounded-lg text-red-200 text-sm">
                                    {{ $smsError }}
                                </div>
                            @endif
                            
                            {{-- Email Fallback Suggestion --}}
                            @if($showEmailFallback)
                                <div class="p-3 bg-yellow-900/30 border border-yellow-700 rounded-lg">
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
                        @endif

                        <button type="submit"
                            class="w-full py-4 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors">
                            <span wire:loading.remove wire:target="sendOtp,submitInfo">
                                {{ $issueType === 'outside' ? 'Continue to Review' : 'Send Verification Code' }}
                            </span>
                            <span wire:loading wire:target="sendOtp,submitInfo">Sending...</span>
                        </button>
                    </form>

                @else
                    <!-- OTP Verification -->
                    <div class="text-center mb-6">
                        <div class="text-5xl mb-4">{{ $otpChannel === 'sms' ? '📱' : '📧' }}</div>
                        <p class="text-gray-300">
                            We've sent a 6-digit code to <span class="text-white font-semibold">{{ $otpChannel === 'sms' ? $phone : $email }}</span>
                        </p>
                    </div>

                    @if(session()->has('otpResent'))
                        <div class="mb-4 p-3 bg-green-900/30 border border-green-700 rounded-lg text-green-200 text-center">
                            {{ session('otpResent') }}
                        </div>
                    @endif

                    <form wire:submit.prevent="verifyOtp" class="space-y-6">
                        <div class="text-center">
                            <label class="block text-sm font-medium text-gray-300 mb-4">Enter Verification Code</label>
                            <input type="text" wire:model="otpCode" maxlength="6" placeholder="000000"
                                class="w-48 text-center text-3xl tracking-[0.5em] px-4 py-4 bg-slate-700 border border-slate-600 rounded-lg text-white focus:ring-2 focus:ring-red-500 focus:border-transparent mx-auto">
                            @error('otpCode') <span class="text-red-400 text-sm block mt-2">{{ $message }}</span> @enderror
                        </div>

                        <button type="submit"
                            class="w-full py-4 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors">
                            <span wire:loading.remove wire:target="verifyOtp">Verify & Continue</span>
                            <span wire:loading wire:target="verifyOtp">Verifying...</span>
                        </button>

                        <div class="text-center space-y-2">
                            <button type="button" wire:click="resendOtp" class="text-gray-400 hover:text-white text-sm">
                                Didn't receive the code? <span class="underline">Resend</span>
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
            @endif

            <!-- STEP 4: Review & Submit -->
            @if($step === 4)
                <div class="mb-6">
                    <button wire:click="goBack" class="text-gray-400 hover:text-white flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7">
                            </path>
                        </svg>
                        Back
                    </button>
                </div>

                <h2 class="text-2xl font-bold text-white mb-6">Review Your Report</h2>

                <div class="space-y-6">
                    <!-- Issue Summary -->
                    <div class="bg-slate-700/50 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-white mb-4 flex items-center gap-2">
                            {{ $issueType === 'outside' ? '🏢' : '🏠' }}
                            Issue Details
                        </h3>
                        <dl class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <dt class="text-gray-400">Type</dt>
                                <dd class="text-white font-medium">
                                    {{ $issueType === 'outside' ? 'Outside Unit' : 'Inside Unit' }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-400">Category</dt>
                                <dd class="text-white font-medium">{{ $selectedCategory?->name ?? 'N/A' }}</dd>
                            </div>
                            <div class="col-span-2">
                                <dt class="text-gray-400">Description</dt>
                                <dd class="text-white">{{ $description }}</dd>
                            </div>
                            @if($occurredAt)
                                <div>
                                    <dt class="text-gray-400">Occurred At</dt>
                                    <dd class="text-white">{{ \Carbon\Carbon::parse($occurredAt)->format('M d, Y H:i') }}</dd>
                                </div>
                            @endif
                            @if(count($attachments) > 0)
                                <div>
                                    <dt class="text-gray-400">Attachments</dt>
                                    <dd class="text-white">{{ count($attachments) }} file(s)</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <!-- Contact Summary -->
                    <div class="bg-slate-700/50 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-white mb-4">👤 Contact Information</h3>
                        <dl class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <dt class="text-gray-400">Name</dt>
                                <dd class="text-white font-medium">{{ $name }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-400">Unit</dt>
                                <dd class="text-white font-medium">{{ $unitNumber }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-400">Email</dt>
                                <dd class="text-white">{{ $email }}</dd>
                            </div>
                            @if($phone)
                                <div>
                                    <dt class="text-gray-400">Phone</dt>
                                    <dd class="text-white">{{ $phone }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <!-- SLA Info -->
                    @if($selectedCategory)
                        <div class="p-4 bg-blue-900/30 border border-blue-700 rounded-lg">
                            <p class="text-blue-200 text-sm">
                                ⏱️ Expected resolution time: <strong>{{ $selectedCategory->sla_hours }} hours</strong> based on
                                category priority.
                            </p>
                        </div>
                    @endif

                    <button wire:click="submitIssue" wire:loading.attr="disabled"
                        wire:loading.class="opacity-50 cursor-not-allowed"
                        class="w-full py-4 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors flex items-center justify-center gap-2">
                        <span wire:loading.remove>Submit Report</span>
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
                </div>
            @endif
        </div>
    </div>
</div>