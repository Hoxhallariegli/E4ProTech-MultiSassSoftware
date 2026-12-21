<div class="space-y-6 font-sans">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Menaxhimi i Abonimeve PDF Processor ($20/Vit)</h1>
            <p class="text-slate-500 text-sm mt-1">Gjeneroni dhe menaxhoni çelësat e licencave vjetore për përpunuesin e PDF-ve.</p>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    <!-- Formular për Gjenerimin e Çelësit të Ri -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-4">
        <h3 class="text-lg font-bold text-slate-800">Gjenero Çelës të Ri Licencimi (1 Vit Vlefshmëri)</h3>
        <form wire:submit.prevent="generateSubscription" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Emri i Klientit (Opsionale)</label>
                <input type="text" wire:model="name" placeholder="P.sh. Agjencia ABC" class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Email (Opsionale)</label>
                <input type="email" wire:model="email" placeholder="klienti@domain.com" class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 outline-none">
            </div>
            <div>
                <button type="submit" class="w-full px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm rounded-xl shadow-sm transition-all">
                    + Gjenero Licencën $20/Vit
                </button>
            </div>
        </form>

        @if($generatedKey)
            <div class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-xl text-sm flex items-center justify-between">
                <div>
                    <span class="text-xs text-blue-600 font-bold block uppercase">Çelësi i ri i gjeneruar:</span>
                    <span class="font-mono text-base font-bold text-slate-900 select-all">{{ $generatedKey }}</span>
                </div>
                <span class="text-xs text-slate-500 bg-white px-3 py-1.5 rounded-lg border border-slate-200">Skadon pas 1 Viti</span>
            </div>
        @endif
    </div>

    <!-- Tabela e Licencave -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 font-bold text-slate-800 text-base">
            Lista e Çelësave të Licencuar
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100 text-slate-500 text-xs uppercase font-semibold">
                        <th class="p-4">Çelësi i Licencës</th>
                        <th class="p-4">Klienti / Email</th>
                        <th class="p-4">Skadon Më</th>
                        <th class="p-4">Statusi</th>
                        <th class="p-4 text-right">Veprime</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($subscriptions as $sub)
                        <tr class="hover:bg-slate-50/50">
                            <td class="p-4 font-mono font-bold text-slate-900 select-all">{{ $sub->license_key }}</td>
                            <td class="p-4">
                                <div class="font-medium text-slate-800">{{ $sub->name ?: '-' }}</div>
                                <div class="text-xs text-slate-400">{{ $sub->email ?: '-' }}</div>
                            </td>
                            <td class="p-4 text-xs font-medium">{{ $sub->expires_at->format('d/m/Y H:i') }}</td>
                            <td class="p-4">
                                @if($sub->isValid())
                                    <span class="px-2.5 py-1 text-xs font-bold bg-emerald-50 text-emerald-700 rounded-full border border-emerald-200">Aktiv</span>
                                @else
                                    <span class="px-2.5 py-1 text-xs font-bold bg-red-50 text-red-700 rounded-full border border-red-200">Skaduar / Inaktiv</span>
                                @endif
                            </td>
                            <td class="p-4 text-right space-x-2">
                                <button wire:click="toggleStatus({{ $sub->id }})" class="px-3 py-1 text-xs font-semibold border rounded-lg hover:bg-slate-100">
                                    {{ $sub->is_active ? 'Çaktivizo' : 'Aktivizo' }}
                                </button>
                                <button wire:click="deleteSubscription({{ $sub->id }})" wire:confirm="A jeni të sigurt për fshirjen?" class="px-3 py-1 text-xs font-semibold bg-red-50 text-red-600 rounded-lg hover:bg-red-100">
                                    Fshi
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-slate-400">Nuk ka asnjë çelës licencimi të krijuar akoma.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">
            {{ $subscriptions->links() }}
        </div>
    </div>
</div>
