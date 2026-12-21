<div class="space-y-6 font-sans">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Menaxhimi i PDF Processor (Server Online & Kosto)</h1>
            <p class="text-slate-500 text-sm mt-1">Kontrolloni ditët e aktivizimit, mesazhet e bllokimit dhe të dhënat e biznesit.</p>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    <!-- Status Box & Ditët e Mbetura -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-bold uppercase block">Statusi Aktual</span>
                @if($config->isValidAndActive())
                    <span class="inline-flex items-center text-emerald-700 font-bold text-base mt-1">
                        <span class="w-2.5 h-2.5 bg-emerald-500 rounded-full mr-2 animate-pulse"></span> Active / Online
                    </span>
                @else
                    <span class="inline-flex items-center text-red-700 font-bold text-base mt-1">
                        <span class="w-2.5 h-2.5 bg-red-500 rounded-full mr-2"></span> Skaduar / Bllokuar
                    </span>
                @endif
            </div>
            <button wire:click="$set('is_active', {{ $is_active ? 'false' : 'true' }})"
                    class="px-3.5 py-1.5 text-xs font-semibold rounded-xl border {{ $is_active ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                {{ $is_active ? 'Ndal Tool-in' : 'Nis Tool-in' }}
            </button>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-xs text-slate-400 font-bold uppercase block">Ditët e Mbetura</span>
            <span class="text-2xl font-extrabold text-slate-800 mt-1 block">
                {{ $remainingDays }} {{ $remainingDays === 1 ? 'ditë' : 'ditë' }}
            </span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-2">
            <span class="text-xs text-slate-400 font-bold uppercase block">Shto Kohëzgjatje të Re</span>
            <div class="flex items-center gap-2">
                <button wire:click="addDays(30)" class="flex-1 py-1.5 px-3 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-xs rounded-lg transition-colors">
                    + 30 Ditë
                </button>
                <button wire:click="addDays(90)" class="flex-1 py-1.5 px-3 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-xs rounded-lg transition-colors">
                    + 90 Ditë
                </button>
                <button wire:click="addDays(365)" class="flex-1 py-1.5 px-3 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold text-xs rounded-lg transition-colors">
                    + 1 Vit
                </button>
            </div>
        </div>
    </div>

    <!-- Formular Konfigurimi -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-6">
        <h3 class="text-lg font-bold text-slate-800 border-b border-slate-100 pb-3">Konfigurimet e Bllokimit dhe të Dhënave të Biznesit</h3>

        <form wire:submit.prevent="saveSettings" enctype="multipart/form-data" class="space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Aktivizo Shërbimin?</label>
                    <select wire:model="is_active" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="1">PO — Tool-i është Aktiv</option>
                        <option value="0">JO — Tool-i është i Pezulluar / Bllokuar</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Data e Skadimit (Expires At)</label>
                    <input type="datetime-local" wire:model="expires_at" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Mesazhi kur Pezullohet/Bllokohet (Kur skadon ose çaktivizohet)</label>
                <textarea wire:model="blocked_message" rows="3" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                <p class="text-xs text-slate-400 mt-1">Ky mesazh i shfaqet përdoruesve në UI kur procesori pezullohet sepse kërkon kosto serveri online.</p>
            </div>

            <div class="border-t border-slate-100 pt-5 space-y-4">
                <h4 class="font-bold text-slate-800 text-sm">Logo dhe Tekstet për Zëvendësimin e Header/Footer</h4>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Logo e Header-it (Nënkrijon Header-in e Vjetër të PDF-së)</label>
                    <div class="flex items-center space-x-4">
                        @if($hasLogo)
                            <div class="p-2 border border-slate-200 rounded-xl bg-slate-50">
                                <img src="{{ asset('logo.png') }}" class="h-10 object-contain" alt="Logo Header">
                            </div>
                        @endif
                        <input type="file" wire:model="newLogo" accept="image/*" class="text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Footer Text i Plotë në PDF</label>
                    <input type="text" wire:model="footer_text" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Header Height (mm)</label>
                        <input type="number" wire:model="header_height" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Footer Height (mm)</label>
                        <input type="number" wire:model="footer_height" class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <div class="pt-3">
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm rounded-xl shadow-sm transition-all">
                    Ruaj Konfigurimet
                </button>
            </div>
        </form>
    </div>
</div>
