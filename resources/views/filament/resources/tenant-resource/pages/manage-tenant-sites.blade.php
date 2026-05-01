<x-filament-panels::page>
    {{-- Tenant Info Header --}}
    <div style="border-radius: 12px; border: 1px solid rgba(255,255,255,0.08); background: rgba(255,255,255,0.03); padding: 20px; margin-bottom: 24px; display: flex; align-items: center; gap: 16px;">
        <div style="width: 48px; height: 48px; border-radius: 10px; background: rgba(59,130,246,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="rgba(96,165,250,0.9)" style="width:24px;height:24px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
            </svg>
        </div>
        <div style="flex: 1;">
            <div style="font-size: 16px; font-weight: 600; color: #f1f5f9;">
                {{ $this->getRecord()->name }}
            </div>
            <div style="margin-top: 4px; font-size: 13px; color: #94a3b8; display: flex; align-items: center; gap: 8px;">
                <span>🌐 {{ $this->getRecord()->domain }}</span>
                <span style="color: #475569;">•</span>
                <span>🗄️ {{ $this->getRecord()->schema }}</span>
            </div>
        </div>
        @php $tenantActive = $this->getRecord()->status === 'active'; @endphp
        <span style="padding: 4px 12px; border-radius: 9999px; font-size: 12px; font-weight: 500;
            {{ $tenantActive
                ? 'background: rgba(34,197,94,0.1); color: #4ade80; border: 1px solid rgba(34,197,94,0.2);'
                : 'background: rgba(251,191,36,0.1); color: #fbbf24; border: 1px solid rgba(251,191,36,0.2);' }}">
            {{ ucfirst($this->getRecord()->status) }}
        </span>
    </div>

    {{-- Sites Count --}}
    <div style="margin-bottom: 16px; font-size: 14px; font-weight: 500; color: #94a3b8;">
        {{ count($this->sites) }} {{ Str::plural('site', count($this->sites)) }} registered
    </div>

    {{-- Sites Table --}}
    @if (count($this->sites) > 0)
        <div style="border-radius: 12px; border: 1px solid rgba(255,255,255,0.08); overflow: hidden; background: rgba(255,255,255,0.02);">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: rgba(255,255,255,0.04); border-bottom: 1px solid rgba(255,255,255,0.06);">
                        <th style="padding: 12px 16px; text-align: left; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Site</th>
                        <th style="padding: 12px 16px; text-align: left; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Type</th>
                        <th style="padding: 12px 16px; text-align: left; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Timezone</th>
                        <th style="padding: 12px 16px; text-align: center; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Units</th>
                        <th style="padding: 12px 16px; text-align: center; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Status</th>
                        <th style="padding: 12px 16px; text-align: right; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Updated</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->sites as $idx => $site)
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.04); transition: background 0.15s;"
                            onmouseover="this.style.background='rgba(255,255,255,0.03)'"
                            onmouseout="this.style.background='transparent'">
                            {{-- Site Name + Address --}}
                            <td style="padding: 14px 16px;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(99,102,241,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="rgba(129,140,248,0.8)" style="width:18px;height:18px;">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <div style="font-size: 14px; font-weight: 600; color: #f1f5f9;">
                                            {{ $site['name'] }}
                                        </div>
                                        <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                                            {{ $site['address'] }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Type --}}
                            <td style="padding: 14px 16px;">
                                <span style="font-size: 13px; color: #cbd5e1; padding: 3px 10px; border-radius: 6px; background: rgba(255,255,255,0.05);">
                                    {{ ucfirst((string) $site['site_type']) }}
                                </span>
                            </td>

                            {{-- Timezone --}}
                            <td style="padding: 14px 16px; font-size: 13px; color: #94a3b8;">
                                {{ str_replace('America/', '', $site['timezone']) }}
                            </td>

                            {{-- Units --}}
                            <td style="padding: 14px 16px; text-align: center; font-size: 14px; font-weight: 500; color: #e2e8f0;">
                                {{ $site['total_units'] ?? '—' }}
                            </td>

                            {{-- Status --}}
                            <td style="padding: 14px 16px; text-align: center;">
                                @php $isActive = ($site['status'] ?? null) === 'active'; @endphp
                                <span style="display: inline-block; padding: 3px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500;
                                    {{ $isActive
                                        ? 'background: rgba(34,197,94,0.1); color: #4ade80; border: 1px solid rgba(34,197,94,0.2);'
                                        : 'background: rgba(251,191,36,0.1); color: #fbbf24; border: 1px solid rgba(251,191,36,0.2);' }}">
                                    {{ ucfirst((string) $site['status']) }}
                                </span>
                            </td>

                            {{-- Updated --}}
                            <td style="padding: 14px 16px; text-align: right; font-size: 12px; color: #64748b;">
                                {{ $site['updated_at'] ? \Illuminate\Support\Carbon::parse($site['updated_at'])->diffForHumans() : '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        {{-- Empty State --}}
        <div style="border-radius: 12px; border: 2px dashed rgba(255,255,255,0.1); padding: 60px 20px; text-align: center; background: rgba(255,255,255,0.01);">
            <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(255,255,255,0.05); display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#64748b" style="width:28px;height:28px;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                </svg>
            </div>
            <div style="margin-top: 16px; font-size: 15px; font-weight: 600; color: #e2e8f0;">No sites yet</div>
            <div style="margin-top: 6px; font-size: 13px; color: #64748b;">
                Get started by clicking <span style="font-weight: 500; color: #60a5fa;">Add Site</span> above.
            </div>
        </div>
    @endif
</x-filament-panels::page>
