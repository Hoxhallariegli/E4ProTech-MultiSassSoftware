<div class="min-h-screen bg-slate-50 py-12 px-4 sm:px-6 lg:px-8 font-sans">
    <div class="max-w-3xl mx-auto space-y-8">

        <!-- Banner i Kokes -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="bg-gradient-to-r from-slate-900 to-indigo-950 p-6 text-white flex items-center space-x-4">
                <div class="p-3 bg-white/10 rounded-xl backdrop-blur-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">PDF Header & Footer Processor</h1>
                    <p class="text-slate-300 text-sm mt-0.5">Modifikoni dhe përditësoni dokumentet tuaja PDF me lehtësi</p>
                </div>
            </div>

            <div class="p-6 space-y-6">

                <!-- Njoftimi i Bllokimit (Kosto Online Server) -->
                @if($isBlocked)
                    <div class="p-6 bg-red-50 border-l-4 border-red-500 rounded-xl text-red-900 shadow-sm space-y-3">
                        <div class="flex items-start space-x-3">
                            <svg class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <div>
                                <h3 class="font-bold text-base text-red-950">Shërbimi është përkohësisht i pezulluar</h3>
                                <p class="text-red-800 text-sm mt-1 leading-relaxed">
                                    {{ $blockedMessage }}
                                </p>
                            </div>
                        </div>
                    </div>
                @else
                    <!-- Zona e Upload -->
                    <form wire:submit.prevent="processPdfs" class="space-y-6">
                        <div class="border-2 border-dashed border-slate-300 hover:border-indigo-500 rounded-2xl p-10 text-center transition-all bg-slate-50/50 hover:bg-indigo-50/30 group cursor-pointer relative">
                            <svg class="w-14 h-14 mx-auto text-slate-400 group-hover:text-indigo-600 transition-colors mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                            </svg>

                            <label class="block text-slate-700 font-semibold mb-1 cursor-pointer text-base">
                                Tërhiqni skedarët këtu ose <span class="text-indigo-600 underline">shfletoni</span>
                            </label>
                            <p class="text-xs text-slate-500 mb-4">Pranohen skedarë PDF deri në 20MB secili</p>

                            <input type="file" wire:model="pdfs" multiple accept="application/pdf"
                                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">

                            @error('pdfs')
                                <span class="text-red-500 text-sm font-medium mt-2 block bg-red-50 p-2.5 rounded-lg border border-red-200">{{ $message }}</span>
                            @enderror
                            @error('pdfs.*')
                                <span class="text-red-500 text-sm font-medium mt-2 block bg-red-50 p-2.5 rounded-lg border border-red-200">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Indicator gjatë procesimit -->
                        <div wire:loading wire:target="pdfs, processPdfs"
                             class="fixed inset-0 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm z-[9999]">
                            <div class="bg-white rounded-2xl p-6 shadow-2xl flex flex-col items-center space-y-4 max-w-xs text-center border border-slate-100">
                                <div class="w-12 h-12 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
                                <div>
                                    <h3 class="font-bold text-slate-800 text-base">Po procesohen PDF-të</h3>
                                    <p class="text-slate-500 text-xs mt-1">Ju lutem prisni pak sekonda...</p>
                                </div>
                            </div>
                        </div>
                    </form>
                @endif

                <!-- Zona e Shkarkimit -->
                @if (count($downloadUrls) > 0)
                    <div wire:loading.remove wire:target="pdfs, processPdfs" class="mt-6 bg-emerald-50/80 border border-emerald-200 rounded-2xl p-6 space-y-4">
                        <div class="flex items-center space-x-2 text-emerald-900 font-bold text-lg">
                            <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <h2>Skedarët e procesuar me sukses:</h2>
                        </div>

                        <div class="grid gap-3">
                            @foreach ($downloadUrls as $download)
                                <div class="flex items-center justify-between bg-white rounded-xl p-4 shadow-sm border border-emerald-100 hover:border-emerald-300 transition-all">
                                    <div class="flex items-center space-x-3 overflow-hidden">
                                        <div class="p-2 bg-red-50 text-red-600 rounded-lg">
                                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"/>
                                            </svg>
                                        </div>
                                        <span class="text-slate-800 font-medium text-sm truncate">{{ $download['name'] }}</span>
                                    </div>
                                    <a href="{{ $download['url'] }}" target="_blank"
                                       class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-all transform hover:scale-105">
                                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                        </svg>
                                        Shkarko PDF
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

    </div>
</div>
