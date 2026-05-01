<x-filament-panels::page>
    {{-- Tenant Context Header --}}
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
        <a href="{{ \App\Filament\Resources\TenantResource::getUrl('sites', ['record' => $this->getRecord()]) }}"
           style="font-size: 13px; color: #60a5fa; display: flex; align-items: center; gap-4px; text-decoration: none; opacity: 0.85; transition: opacity 0.15s;"
           onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.85'">
            ← Back to Sites
        </a>
    </div>

    {{-- Form --}}
    <form wire:submit="save">
        {{ $this->form }}

        <div style="margin-top: 24px; display: flex; gap: 12px; justify-content: flex-end;">
            <a href="{{ \App\Filament\Resources\TenantResource::getUrl('sites', ['record' => $this->getRecord()]) }}"
               style="display: inline-flex; align-items: center; gap: 6px; padding: 9px 18px; border-radius: 8px; background: rgba(255,255,255,0.06); color: #94a3b8; font-size: 14px; font-weight: 500; text-decoration: none; border: 1px solid rgba(255,255,255,0.08); transition: background 0.15s;"
               onmouseover="this.style.background='rgba(255,255,255,0.1)'"
               onmouseout="this.style.background='rgba(255,255,255,0.06)'">
                Cancel
            </a>
            <button type="submit"
                    style="display: inline-flex; align-items: center; gap: 6px; padding: 9px 18px; border-radius: 8px; background: #16a34a; color: #ffffff; font-size: 14px; font-weight: 500; border: none; cursor: pointer; transition: background 0.15s;"
                    onmouseover="this.style.background='#15803d'"
                    onmouseout="this.style.background='#16a34a'">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:16px;height:16px;">
                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                </svg>
                Create Site
            </button>
        </div>
    </form>

    <x-filament-actions::modals />
</x-filament-panels::page>
