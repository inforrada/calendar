<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('logoimagen.png') }}">
    <title>{{ isset($title) ? $title.' · '.config('app.name', 'INFORRADA') : config('app.name', 'INFORRADA') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col items-center justify-center p-6">
    <div class="w-full max-w-md space-y-5">
        <div class="flex flex-col items-center gap-2.5">
            <img src="{{ asset('logoimagen.png') }}" alt="INFORRADA" class="h-14 w-14 object-contain">
            <img src="{{ asset('logo.png') }}" alt="INFORRADA" class="h-7 w-auto object-contain">
        </div>

        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="h-1 w-full brand-accent-bar"></div>
            <div class="p-8">
                {{ $slot }}
            </div>
        </div>

        <p class="text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} INFORRADA
        </p>
    </div>
    @livewireScripts
</body>
</html>
