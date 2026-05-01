<div class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 py-8 px-4">
    <div class="max-w-2xl mx-auto">
        <div class="bg-slate-800/50 backdrop-blur-sm rounded-2xl shadow-xl border border-slate-700/50 p-8 text-center">
            <!-- Success Icon -->
            <div class="w-24 h-24 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg class="w-14 h-14 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>

            <h1 class="text-3xl font-bold text-white mb-2">Report Submitted!</h1>
            <p class="text-gray-400 mb-8">Your issue has been logged and will be reviewed shortly.</p>

            <!-- Request ID -->
            <div class="bg-slate-700/50 rounded-xl p-6 mb-8">
                <p class="text-gray-400 text-sm mb-2">Your Request ID</p>
                <p class="text-4xl font-bold text-red-400 tracking-wide">{{ $publicId }}</p>
                <p class="text-gray-500 text-sm mt-2">Save this ID to track your request</p>
            </div>

            @if($issue)
                <!-- Issue Summary -->
                <div class="bg-slate-700/30 rounded-lg p-4 mb-8 text-left">
                    <h3 class="text-white font-semibold mb-3">Report Summary</h3>
                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <dt class="text-gray-400">Type</dt>
                            <dd class="text-white">{{ $issue->type === 'outside' ? 'Outside Unit' : 'Inside Unit' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Category</dt>
                            <dd class="text-white">{{ $issue->category?->name ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Status</dt>
                            <dd class="text-yellow-400">Open</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Expected Resolution</dt>
                            <dd class="text-white">{{ $issue->category?->sla_hours ?? 24 }} hours</dd>
                        </div>
                    </dl>
                </div>
            @endif

            <!-- What's Next -->
            <div class="text-left mb-8">
                <h3 class="text-white font-semibold mb-4">What happens next?</h3>
                <div class="space-y-3">
                    <div class="flex items-start gap-3">
                        <div
                            class="w-6 h-6 bg-red-500/20 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-red-400 text-xs font-bold">1</span>
                        </div>
                        <p class="text-gray-300 text-sm">Our team will review your report and assign a priority.</p>
                    </div>
                    <div class="flex items-start gap-3">
                        <div
                            class="w-6 h-6 bg-red-500/20 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-red-400 text-xs font-bold">2</span>
                        </div>
                        <p class="text-gray-300 text-sm">A caretaker or vendor will be assigned to resolve the issue.
                        </p>
                    </div>
                    <div class="flex items-start gap-3">
                        <div
                            class="w-6 h-6 bg-red-500/20 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-red-400 text-xs font-bold">3</span>
                        </div>
                        <p class="text-gray-300 text-sm">You'll receive an email when the issue is resolved.</p>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row gap-4">
                <a href="{{ route('kiosk.issue.track') }}"
                    class="flex-1 py-3 px-6 bg-slate-700 hover:bg-slate-600 text-white font-semibold rounded-lg transition-colors text-center">
                    Track My Request
                </a>
                <a href="{{ route('kiosk.home') }}"
                    class="flex-1 py-3 px-6 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors text-center">
                    Back to Home
                </a>
            </div>
        </div>
    </div>
</div>