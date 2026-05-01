<div>
    @php
        $data = $getState();
        $items = $data['items'] ?? [];
        $residentStatus = $data['resident_status'] ?? null;
        $displayName = $data['display_name'] ?? null;
        $consentToDisclose = $data['consent_to_disclose'] ?? null;
    @endphp

    @if($residentStatus)
        <div class="mb-3">
            <span class="text-sm text-gray-500">Resident Status:</span>
            <span class="ml-1 text-sm font-medium text-gray-900 capitalize">{{ $residentStatus }}</span>
        </div>
    @endif

    {{-- Intercom-specific details --}}
    @if($displayName !== null)
        <div class="space-y-3 mb-4">
            <div class="flex items-center justify-between py-2 px-3 rounded-lg border border-gray-200 dark:border-gray-600">
                <span class="text-sm text-gray-500 dark:text-gray-400">Display Name</span>
                <span class="text-sm font-bold tracking-wide" style="color: #f59e0b;">{{ $displayName }}</span>
            </div>
            @if(isset($data['consent_to_disclose']))
            <div class="flex items-center justify-between py-2 px-3 rounded-lg border border-gray-200 dark:border-gray-600">
                <span class="text-sm text-gray-500 dark:text-gray-400">Consent to Disclose</span>
                <span class="text-sm font-medium {{ $consentToDisclose ? 'text-green-500' : 'text-red-500' }}">
                    {{ $consentToDisclose ? 'Yes' : 'No' }}
                </span>
            </div>
            @endif
        </div>
    @endif

    {{-- FOB items table --}}
    @if(!empty($items))
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-200">
                    <th class="text-left py-2 px-3 font-medium text-gray-600">Item</th>
                    <th class="text-center py-2 px-3 font-medium text-gray-600">Qty</th>
                    <th class="text-right py-2 px-3 font-medium text-gray-600">Unit Price</th>
                    <th class="text-right py-2 px-3 font-medium text-gray-600">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr class="border-b border-gray-100">
                        <td class="py-2 px-3 text-gray-900">{{ $item['fob_type'] ?? $item['name'] ?? 'Item' }}</td>
                        <td class="py-2 px-3 text-center text-gray-700">{{ $item['qty'] ?? 1 }}</td>
                        <td class="py-2 px-3 text-right text-gray-700">${{ number_format($item['unit_price'] ?? 0, 2) }}</td>
                        <td class="py-2 px-3 text-right font-medium text-gray-900">${{ number_format(($item['unit_price'] ?? 0) * ($item['qty'] ?? 1), 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t border-gray-300">
                    <td colspan="3" class="py-2 px-3 text-right font-semibold text-gray-700">Total</td>
                    <td class="py-2 px-3 text-right font-bold text-gray-900">
                        ${{ number_format(collect($items)->sum(fn($i) => ($i['unit_price'] ?? 0) * ($i['qty'] ?? 1)), 2) }}
                    </td>
                </tr>
            </tfoot>
        </table>
    @elseif($displayName === null)
        <p class="text-sm text-gray-500">No items details available.</p>
    @endif
</div>
