<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'PDF Header & Footer Processor' }}</title>

    <!-- Fonts & Vite Assets -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased h-full text-slate-900 bg-slate-50">
    <div class="min-h-screen flex flex-col justify-between">
        <!-- Main Body Content -->
        <main class="flex-1">
            {{ $slot }}
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-400">
            <div class="max-w-4xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>&copy; {{ date('Y') }} PDF Processor. Të gjitha të drejtat e rezervuara.</span>
                <span class="text-slate-500 font-medium">Ueb-tool i pavarur për përpunimin e dokumenteve PDF</span>
            </div>
        </footer>
    </div>

    @livewireScripts
</body>
</html>
