<div class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 py-8 px-4">
    <div class="max-w-2xl mx-auto">
        <div class="bg-slate-800/50 backdrop-blur-sm rounded-2xl shadow-xl border border-slate-700/50 p-8">

            {{-- ============================================ --}}
            {{-- DASHBOARD MODE: My Requests List / Detail    --}}
            {{-- ============================================ --}}
            @if($isDashboard)

                {{-- Flash: Issue just created --}}
                @if(session('issue_created'))
                    <div class="mb-6 p-4 bg-green-900/30 border border-green-700 rounded-lg text-green-200">
                        ✅ Your issue <strong>{{ session('issue_public_id') }}</strong> has been submitted successfully. You can track it below.
                    </div>
                @endif

                {{-- Flash: Escalation success --}}
                @if(session('escalation_success'))
                    <div class="mb-6 p-4 bg-green-900/30 border border-green-700 rounded-lg text-green-200">
                        ✅ {{ session('escalation_success') }}
                    </div>
                @endif

                @if($selectedIssue)
                    {{-- ===== DETAIL VIEW ===== --}}
                    <div class="mb-6">
                        <button wire:click="backToList" class="text-gray-400 hover:text-white flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                            </svg>
                            Back to My Requests
                        </button>
                    </div>

                    <div class="space-y-6">
                        {{-- Header --}}
                        <div class="flex items-center justify-between p-4 bg-slate-700/50 rounded-lg">
                            <div>
                                <p class="text-gray-400 text-sm">Request ID</p>
                                <p class="text-2xl font-bold text-red-400">{{ $selectedIssue->public_id }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-gray-400 text-sm">Status</p>
                                @php $badge = $selectedIssue->status_badge; @endphp
                                <span class="inline-flex px-3 py-1 rounded-full text-white text-sm font-medium
                                    {{ match($badge['color']) { 'info' => 'bg-blue-500', 'warning' => 'bg-yellow-500', 'primary' => 'bg-purple-500', 'danger' => 'bg-red-500', 'success' => 'bg-green-500', default => 'bg-gray-500' } }}">
                                    {{ $badge['label'] }}
                                </span>
                            </div>
                        </div>

                        {{-- Issue Info --}}
                        <div class="bg-slate-700/30 rounded-lg p-4">
                            <h3 class="text-white font-semibold mb-3">Issue Details</h3>
                            <dl class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <dt class="text-gray-400">Type</dt>
                                    <dd class="text-white">{{ $selectedIssue->type === 'outside' ? 'Outside Unit' : 'Inside Unit' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-gray-400">Category</dt>
                                    <dd class="text-white">{{ $selectedIssue->category?->name ?? 'N/A' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-gray-400">Reported</dt>
                                    <dd class="text-white">{{ $selectedIssue->created_at->format('M d, Y H:i') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-gray-400">Priority</dt>
                                    <dd class="text-white">
                                        {{ $selectedIssue->category?->priority === 'high' ? '🔴' : ($selectedIssue->category?->priority === 'medium' ? '🟡' : '🟢') }}
                                        {{ ucfirst($selectedIssue->category?->priority ?? 'N/A') }}
                                    </dd>
                                </div>
                                <div class="col-span-2">
                                    <dt class="text-gray-400">Description</dt>
                                    <dd class="text-white">{{ $selectedIssue->description }}</dd>
                                </div>
                            </dl>
                        </div>

                        {{-- SLA Status --}}
                        <div class="p-4 rounded-lg {{ $selectedIssue->sla_breached ? 'bg-red-900/30 border border-red-700' : 'bg-blue-900/30 border border-blue-700' }}">
                            @if($selectedIssue->sla_breached)
                                <p class="text-red-200">
                                    ⚠️ <strong>SLA Exceeded</strong> - Our team has been notified and is prioritizing this issue.
                                </p>
                            @elseif(in_array($selectedIssue->status, ['resolved', 'closed']))
                                <p class="text-green-200">✅ This issue has been resolved.</p>
                            @else
                                <p class="text-blue-200">
                                    ⏱️ Expected resolution within <strong>{{ $selectedIssue->category?->sla_hours ?? 24 }} hours</strong> of submission.
                                </p>
                            @endif
                        </div>

                        {{-- Assignment Info --}}
                        @if($selectedIssue->assigned_to_name)
                            <div class="bg-slate-700/30 rounded-lg p-4">
                                <h3 class="text-white font-semibold mb-2">Assigned To</h3>
                                <p class="text-gray-300">
                                    {{ $selectedIssue->assigned_to_name }}
                                    <span class="text-gray-500">({{ ucfirst($selectedIssue->assigned_to_type) }})</span>
                                </p>
                            </div>
                        @endif

                        {{-- Resolution --}}
                        @if($selectedIssue->resolved_at)
                            <div class="bg-green-900/20 border border-green-700 rounded-lg p-4">
                                <h3 class="text-green-400 font-semibold mb-2">Resolution</h3>
                                <p class="text-gray-300">{{ $selectedIssue->resolution_notes ?: 'Issue has been resolved.' }}</p>
                                <p class="text-gray-500 text-sm mt-2">
                                    Resolved by {{ $selectedIssue->resolvedByUser?->name ?? 'Staff' }}
                                    on {{ $selectedIssue->resolved_at->format('M d, Y H:i') }}
                                </p>
                            </div>
                        @endif

                        {{-- Already Escalated Notice --}}
                        @if($selectedIssue->status === 'escalated')
                            <div class="p-4 bg-orange-900/30 border border-orange-600 rounded-lg text-orange-200">
                                🚨 <strong>Issue Escalated</strong> - This issue has been escalated to senior management for priority resolution.
                            </div>
                        @endif

                        {{-- Escalate Button --}}
                        @if($this->canEscalate())
                            <button wire:click="initiateEscalation"
                                    class="w-full py-3 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                Escalate This Issue
                            </button>
                        @endif
                    </div>

                @else
                    {{-- ===== LIST VIEW ===== --}}
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h1 class="text-2xl font-bold text-white">My Requests</h1>
                            <p class="text-gray-400 text-sm">Track the status of your reported issues</p>
                        </div>
                        <button wire:click="reportNew"
                                class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors text-sm">
                            + Report New
                        </button>
                    </div>

                    @if($userIssues && $userIssues->count() > 0)
                        <div class="space-y-3">
                            @foreach($userIssues as $userIssue)
                                <button wire:click="selectIssue({{ $userIssue->id }})"
                                        class="w-full text-left p-4 bg-slate-700/50 hover:bg-slate-700 rounded-lg border border-slate-600 hover:border-slate-500 transition-all">
                                    <div class="flex items-center justify-between">
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-3 mb-1">
                                                <span class="text-red-400 font-semibold text-sm">{{ $userIssue->public_id }}</span>
                                                @php $badge = $userIssue->status_badge; @endphp
                                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium text-white
                                                    {{ match($badge['color']) { 'info' => 'bg-blue-500', 'warning' => 'bg-yellow-500', 'primary' => 'bg-purple-500', 'danger' => 'bg-red-500', 'success' => 'bg-green-500', default => 'bg-gray-500' } }}">
                                                    {{ $badge['label'] }}
                                                </span>
                                                @if($userIssue->sla_breached)
                                                    <span class="text-red-400 text-xs">⚠️ SLA</span>
                                                @endif
                                            </div>
                                            <p class="text-white text-sm truncate">{{ $userIssue->category?->name ?? 'Uncategorized' }}</p>
                                            <p class="text-gray-500 text-xs mt-1">
                                                {{ $userIssue->type === 'outside' ? '🏢 Outside' : '🏠 Inside' }} •
                                                {{ $userIssue->created_at->format('M d, Y') }}
                                            </p>
                                        </div>
                                        <svg class="w-5 h-5 text-gray-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                        </svg>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-12">
                            <div class="text-5xl mb-4">📋</div>
                            <h3 class="text-lg font-semibold text-white mb-2">No requests yet</h3>
                            <p class="text-gray-400 mb-6">You haven't reported any issues yet.</p>
                            <button wire:click="reportNew"
                                    class="px-6 py-3 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors">
                                Report an Issue
                            </button>
                        </div>
                    @endif
                @endif

            {{-- ============================================ --}}
            {{-- KIOSK MODE: Search by Request ID              --}}
            {{-- ============================================ --}}
            @else

                <div class="text-center mb-8">
                    <div class="text-5xl mb-4">🔍</div>
                    <h1 class="text-2xl font-bold text-white mb-2">Track Your Request</h1>
                    <p class="text-gray-400">Enter your Request ID to check the status</p>
                </div>

                {{-- Search Form --}}
                <form wire:submit.prevent="search" class="mb-8">
                    <div class="flex gap-3">
                        <input type="text"
                               wire:model="requestId"
                               placeholder="REQ-0001 or just 0001"
                               class="flex-1 px-4 py-4 bg-slate-700 border border-slate-600 rounded-lg text-white text-lg placeholder-gray-500 focus:ring-2 focus:ring-red-500 focus:border-transparent text-center tracking-wide uppercase">
                        <button type="submit"
                                class="px-8 py-4 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors">
                            Search
                        </button>
                    </div>
                    @error('requestId') <span class="text-red-400 text-sm mt-2 block text-center">{{ $message }}</span> @enderror
                </form>

                {{-- Error Message --}}
                @if($errorMessage)
                    <div class="p-4 bg-red-900/30 border border-red-700 rounded-lg text-red-200 text-center mb-6">
                        {{ $errorMessage }}
                    </div>
                @endif

                {{-- Issue Details --}}
                @if($issue)
                    <div class="space-y-6">
                        {{-- Header --}}
                        <div class="flex items-center justify-between p-4 bg-slate-700/50 rounded-lg">
                            <div>
                                <p class="text-gray-400 text-sm">Request ID</p>
                                <p class="text-2xl font-bold text-red-400">{{ $issue->public_id }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-gray-400 text-sm">Status</p>
                                @php
                                    $statusColors = [
                                        'open' => 'bg-blue-500',
                                        'assigned' => 'bg-yellow-500',
                                        'in_progress' => 'bg-purple-500',
                                        'escalated' => 'bg-red-500',
                                        'resolved' => 'bg-green-500',
                                        'closed' => 'bg-gray-500',
                                    ];
                                    $statusLabels = [
                                        'open' => 'Open',
                                        'assigned' => 'Assigned',
                                        'in_progress' => 'In Progress',
                                        'escalated' => 'Escalated',
                                        'resolved' => 'Resolved',
                                        'closed' => 'Closed',
                                    ];
                                @endphp
                                <span class="inline-flex px-3 py-1 rounded-full text-white text-sm font-medium {{ $statusColors[$issue->status] ?? 'bg-gray-500' }}">
                                    {{ $statusLabels[$issue->status] ?? ucfirst($issue->status) }}
                                </span>
                            </div>
                        </div>

                        {{-- Issue Info --}}
                        <div class="bg-slate-700/30 rounded-lg p-4">
                            <h3 class="text-white font-semibold mb-3">Issue Details</h3>
                            <dl class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <dt class="text-gray-400">Type</dt>
                                    <dd class="text-white">{{ $issue->type === 'outside' ? 'Outside Unit' : 'Inside Unit' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-gray-400">Category</dt>
                                    <dd class="text-white">{{ $issue->category?->name ?? 'N/A' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-gray-400">Reported</dt>
                                    <dd class="text-white">{{ $issue->created_at->format('M d, Y H:i') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-gray-400">Priority</dt>
                                    <dd class="text-white">
                                        {{ $issue->category?->priority === 'high' ? '🔴' : ($issue->category?->priority === 'medium' ? '🟡' : '🟢') }}
                                        {{ ucfirst($issue->category?->priority ?? 'N/A') }}
                                    </dd>
                                </div>
                                <div class="col-span-2">
                                    <dt class="text-gray-400">Description</dt>
                                    <dd class="text-white">{{ $issue->description }}</dd>
                                </div>
                            </dl>
                        </div>

                        {{-- SLA Status --}}
                        <div class="p-4 rounded-lg {{ $issue->sla_breached ? 'bg-red-900/30 border border-red-700' : 'bg-blue-900/30 border border-blue-700' }}">
                            @if($issue->sla_breached)
                                <p class="text-red-200">
                                    ⚠️ <strong>SLA Exceeded</strong> - Our team has been notified and is prioritizing this issue.
                                </p>
                            @elseif(in_array($issue->status, ['resolved', 'closed']))
                                <p class="text-green-200">
                                    ✅ This issue has been resolved.
                                </p>
                            @else
                                <p class="text-blue-200">
                                    ⏱️ Expected resolution within <strong>{{ $issue->category?->sla_hours ?? 24 }} hours</strong> of submission.
                                </p>
                            @endif
                        </div>

                        {{-- Assignment Info --}}
                        @if($issue->assigned_to_name)
                            <div class="bg-slate-700/30 rounded-lg p-4">
                                <h3 class="text-white font-semibold mb-2">Assigned To</h3>
                                <p class="text-gray-300">
                                    {{ $issue->assigned_to_name }}
                                    <span class="text-gray-500">({{ ucfirst($issue->assigned_to_type) }})</span>
                                </p>
                            </div>
                        @endif

                        {{-- Resolution (if resolved) --}}
                        @if($issue->resolved_at)
                            <div class="bg-green-900/20 border border-green-700 rounded-lg p-4">
                                <h3 class="text-green-400 font-semibold mb-2">Resolution</h3>
                                <p class="text-gray-300">{{ $issue->resolution_notes ?: 'Issue has been resolved.' }}</p>
                                <p class="text-gray-500 text-sm mt-2">
                                    Resolved by {{ $issue->resolvedByUser?->name ?? 'Staff' }}
                                    on {{ $issue->resolved_at->format('M d, Y H:i') }}
                                </p>
                            </div>
                        @endif

                        {{-- Success Message --}}
                        @if(session('escalation_success'))
                            <div class="p-4 bg-green-900/30 border border-green-700 rounded-lg text-green-200">
                                ✅ {{ session('escalation_success') }}
                            </div>
                        @endif

                        {{-- Escalate Button --}}
                        @if($this->canEscalate())
                            <button wire:click="initiateEscalation"
                                    class="w-full py-3 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                Escalate This Issue
                            </button>
                        @endif

                        {{-- Already Escalated Notice --}}
                        @if($issue->status === 'escalated')
                            <div class="p-4 bg-orange-900/30 border border-orange-600 rounded-lg text-orange-200">
                                🚨 <strong>Issue Escalated</strong> - This issue has been escalated to senior management for priority resolution.
                            </div>
                        @endif

                        {{-- Search Again --}}
                        <button wire:click="clear"
                                class="w-full py-3 bg-slate-700 hover:bg-slate-600 text-white font-semibold rounded-lg transition-colors">
                            Search Another Request
                        </button>
                    </div>
                @elseif($searched && !$errorMessage)
                    <div class="text-center text-gray-400 py-8">
                        <div class="text-4xl mb-4">📋</div>
                        <p>No request found. Please check the ID and try again.</p>
                    </div>
                @endif

                {{-- Back to Home --}}
                <div class="mt-8 text-center">
                    <a href="{{ route('kiosk.home') }}" class="text-gray-400 hover:text-white">
                        ← Back to Home
                    </a>
                </div>
            @endif

        </div>
    </div>

    {{-- ============================================ --}}
    {{-- SHARED MODALS (work for both contexts)       --}}
    {{-- ============================================ --}}

    @php $activeIssue = $selectedIssue ?? $issue; @endphp

    {{-- Escalation Warning Modal --}}
    @if($showEscalateWarning)
        <div class="fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4">
            <div class="bg-slate-800 rounded-xl p-6 max-w-md w-full border border-slate-600">
                <div class="text-center mb-6">
                    <div class="text-5xl mb-4">⚠️</div>
                    <h3 class="text-xl font-bold text-white mb-2">Escalate This Issue?</h3>
                </div>

                <div class="bg-slate-700/50 rounded-lg p-4 mb-6">
                    <h4 class="text-white font-semibold mb-3">What happens when you escalate:</h4>
                    <ul class="space-y-2 text-gray-300 text-sm">
                        <li class="flex items-start gap-2">
                            <span class="text-orange-400">•</span>
                            Senior management will be notified immediately
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="text-orange-400">•</span>
                            Your issue will be marked as high priority
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="text-orange-400">•</span>
                            A review of the delay will be initiated
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="text-orange-400">•</span>
                            You'll receive updates on the escalation progress
                        </li>
                    </ul>
                </div>

                <p class="text-gray-400 text-sm mb-6">
                    @if($activeIssue?->type === 'inside')
                        You'll need to verify your identity with a code sent to your email or phone.
                    @else
                        Click "Proceed" to escalate this issue immediately.
                    @endif
                </p>

                <div class="flex gap-3">
                    <button wire:click="cancelEscalation"
                            class="flex-1 py-3 bg-slate-600 hover:bg-slate-500 text-white font-semibold rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button wire:click="proceedWithEscalation"
                            class="flex-1 py-3 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors">
                        Proceed
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Channel Selection Modal (inside-unit OTP — both contexts) --}}
    @if($showChannelSelection)
        <div class="fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4">
            <div class="bg-slate-800 rounded-xl p-6 max-w-md w-full border border-slate-600">
                <div class="text-center mb-6">
                    <div class="text-5xl mb-4">📲</div>
                    <h3 class="text-xl font-bold text-white mb-2">Verify Your Identity</h3>
                    <p class="text-gray-400">How would you like to receive your verification code?</p>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-6">
                    <button wire:click="$set('otpChannel', 'email')" type="button"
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
                                <p class="text-xs text-gray-400 truncate max-w-[100px]">{{ $activeIssue?->email }}</p>
                            </div>
                        </div>
                    </button>

                    <button wire:click="$set('otpChannel', 'sms')" type="button"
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
                                <p class="text-xs text-gray-400 truncate max-w-[100px]">{{ $activeIssue?->phone ?: 'No phone' }}</p>
                            </div>
                        </div>
                    </button>
                </div>

                @if($smsError)
                    <div class="p-3 bg-red-900/30 border border-red-700 rounded-lg text-red-200 text-sm mb-4">
                        {{ $smsError }}
                    </div>
                @endif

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

                <div class="flex gap-3">
                    <button wire:click="cancelEscalation"
                            class="flex-1 py-3 bg-slate-600 hover:bg-slate-500 text-white font-semibold rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button wire:click="confirmChannelAndSendOtp"
                            class="flex-1 py-3 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors">
                        <span wire:loading.remove wire:target="confirmChannelAndSendOtp">Send Code</span>
                        <span wire:loading wire:target="confirmChannelAndSendOtp">Sending...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- OTP Verification Modal (inside-unit OTP — both contexts) --}}
    @if($showOtpVerification)
        <div class="fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4">
            <div class="bg-slate-800 rounded-xl p-6 max-w-md w-full border border-slate-600">
                <div class="text-center mb-6">
                    <div class="text-5xl mb-4">{{ $otpChannel === 'sms' ? '📱' : '📧' }}</div>
                    <h3 class="text-xl font-bold text-white mb-2">Enter Verification Code</h3>
                    <p class="text-gray-400">
                        @if($otpSent)
                            Enter the 6-digit code sent to <strong class="text-white">{{ $otpChannel === 'sms' ? $activeIssue?->phone : $activeIssue?->email }}</strong>
                        @else
                            Sending verification code...
                        @endif
                    </p>
                </div>

                @if(session('otpResent'))
                    <div class="p-3 bg-green-900/30 border border-green-700 rounded-lg text-green-200 text-sm mb-4 text-center">
                        {{ session('otpResent') }}
                    </div>
                @endif

                @if($otpError)
                    <div class="p-3 bg-red-900/30 border border-red-700 rounded-lg text-red-200 text-sm mb-4">
                        {{ $otpError }}
                    </div>
                @endif

                <form wire:submit.prevent="verifyOtpAndEscalate">
                    <input type="text"
                           wire:model="otpCode"
                           maxlength="6"
                           placeholder="000000"
                           class="w-full px-4 py-4 bg-slate-700 border border-slate-600 rounded-lg text-white text-2xl text-center tracking-[0.5em] font-mono placeholder-gray-500 focus:ring-2 focus:ring-red-500 focus:border-transparent mb-4"
                           autofocus>
                    @error('otpCode') <span class="text-red-400 text-sm block mb-4">{{ $message }}</span> @enderror

                    <div class="flex gap-3 mb-4">
                        <button type="button"
                                wire:click="cancelEscalation"
                                class="flex-1 py-3 bg-slate-600 hover:bg-slate-500 text-white font-semibold rounded-lg transition-colors">
                            Cancel
                        </button>
                        <button type="submit"
                                class="flex-1 py-3 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors">
                            <span wire:loading.remove wire:target="verifyOtpAndEscalate">Verify & Escalate</span>
                            <span wire:loading wire:target="verifyOtpAndEscalate">Verifying...</span>
                        </button>
                    </div>
                </form>

                <div class="text-center space-y-2">
                    <button wire:click="resendOtp" class="text-gray-400 hover:text-white text-sm underline">
                        Resend Code
                    </button>
                    @if($otpChannel === 'sms')
                        <div>
                            <button wire:click="switchToEmail" class="text-red-400 hover:text-red-300 text-sm">
                                Try email instead
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
