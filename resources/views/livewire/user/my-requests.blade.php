<div class="max-w-4xl mx-auto py-8 px-4 sm:px-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">My Requests</h1>
            <p class="text-gray-500 mt-1">Track the status of your service requests.</p>
        </div>
        <a href="{{ route('user.requests.fob') }}" class="inline-flex items-center px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700 transition-colors">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
            </svg>
            New FOB Request
        </a>
    </div>

    @if($requests->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
            <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
            <h3 class="text-lg font-semibold text-gray-900 mb-1">No requests yet</h3>
            <p class="text-gray-500 mb-4">Submit your first service request to get started.</p>
            <a href="{{ route('user.requests.fob') }}" class="inline-flex items-center px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700 transition-colors">
                Request FOB / Key
            </a>
        </div>
    @else
        <div class="space-y-3">
            @foreach($requests as $request)
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            {{-- Type icon --}}
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center
                                {{ $request->type === 'fob' ? 'bg-blue-50 text-blue-600' :
                                   ($request->type === 'intercom' ? 'bg-purple-50 text-purple-600' : 'bg-amber-50 text-amber-600') }}">
                                @if($request->type === 'fob')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                    </svg>
                                @elseif($request->type === 'intercom')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                @else
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                    </svg>
                                @endif
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-gray-900">{{ $request->type_label }}</span>
                                    <span class="text-xs text-gray-400 font-mono">{{ $request->public_id }}</span>
                                </div>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Submitted {{ $request->created_at->diffForHumans() }}
                                    @if($request->type === 'fob' && isset($request->details['items']))
                                        · {{ collect($request->details['items'])->sum('qty') }} FOB(s)
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            {{-- Payment badge --}}
                            @if($request->requiresPayment())
                                @php $payBadge = $request->payment_status_badge; @endphp
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium
                                    {{ $payBadge['color'] === 'warning' ? 'bg-amber-50 text-amber-700' :
                                       ($payBadge['color'] === 'success' ? 'bg-green-50 text-green-700' :
                                       ($payBadge['color'] === 'info' ? 'bg-blue-50 text-blue-700' : 'bg-gray-50 text-gray-700')) }}">
                                    {{ $payBadge['label'] }}
                                </span>
                            @endif

                            {{-- Status badge --}}
                            @php $badge = $request->status_badge; @endphp
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium
                                {{ $badge['color'] === 'warning' ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' :
                                   ($badge['color'] === 'success' ? 'bg-green-50 text-green-700 ring-1 ring-green-200' :
                                   ($badge['color'] === 'danger' ? 'bg-red-50 text-red-700 ring-1 ring-red-200' : 'bg-gray-50 text-gray-700 ring-1 ring-gray-200')) }}">
                                {{ $badge['label'] }}
                            </span>
                        </div>
                    </div>

                    {{-- Admin remarks (if rejected) --}}
                    @if($request->status === 'rejected' && $request->admin_remarks)
                        <div class="mt-3 bg-red-50 rounded-lg p-3">
                            <p class="text-sm text-red-800"><strong>Reason:</strong> {{ $request->admin_remarks }}</p>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
