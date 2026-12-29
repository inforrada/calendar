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
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    <div class="h-1 w-full brand-accent-bar"></div>
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 shrink-0" title="INFORRADA — Inicio">
                    <img src="{{ asset('logoimagen.png') }}" alt="INFORRADA" class="h-8 w-8 object-contain sm:hidden">
                    <img src="{{ asset('logo.png') }}" alt="INFORRADA" class="hidden sm:block h-7 w-auto object-contain">
                </a>

                <nav class="flex items-center gap-2 text-sm">
                    {{-- Calendario --}}
                    @php($calendarActive = request()->routeIs('booking-links.*', 'booking.availability.*'))
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button"
                                @click="open = !open"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition {{ $calendarActive ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                            <span>Calendario</span>
                            <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             class="absolute left-0 mt-1.5 w-48 bg-white border border-slate-200 rounded-xl shadow-lg py-1.5 z-40">
                            <a href="{{ route('booking-links.index') }}"
                               class="block px-4 py-2 text-sm {{ request()->routeIs('booking-links.*') ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                                Enlaces
                            </a>
                            <a href="{{ route('booking.availability.edit') }}"
                               class="block px-4 py-2 text-sm {{ request()->routeIs('booking.availability.*') ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                                Disponibilidad
                            </a>
                        </div>
                    </div>

                    {{-- Clientes --}}
                    @php($clientsActive = request()->routeIs('leads.*', 'funnel.*'))
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button"
                                @click="open = !open"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition {{ $clientsActive ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                            <span>Clientes</span>
                            <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             class="absolute left-0 mt-1.5 w-48 bg-white border border-slate-200 rounded-xl shadow-lg py-1.5 z-40">
                            <a href="{{ route('leads.index') }}"
                               class="block px-4 py-2 text-sm {{ request()->routeIs('leads.index', 'leads.create') ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                                Leads
                            </a>
                            <a href="{{ route('leads.verify') }}"
                               class="block px-4 py-2 text-sm {{ request()->routeIs('leads.verify') ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                                Verificador
                            </a>
                            <a href="{{ route('funnel.index') }}"
                               class="block px-4 py-2 text-sm {{ request()->routeIs('funnel.*') ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                                Funnel
                            </a>
                        </div>
                    </div>

                    {{-- Configuración --}}
                    @php($settingsActive = request()->routeIs('admin.*', 'profile.*'))
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button"
                                @click="open = !open"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition {{ $settingsActive ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                            <span>Configuración</span>
                            <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             class="absolute left-0 mt-1.5 w-52 bg-white border border-slate-200 rounded-xl shadow-lg py-1.5 z-40">
                            @if (auth()->user()?->isAdmin())
                                <a href="{{ route('admin.dashboard') }}"
                                   class="block px-4 py-2 text-sm {{ request()->routeIs('admin.dashboard', 'admin.users.*') ? 'bg-red-50 text-[#e11d2e] font-medium' : 'text-slate-700 hover:bg-red-50/50 hover:text-[#e11d2e]' }}">
                                    Admin
                                </a>
                                <a href="{{ route('admin.leads.index') }}"
                                   class="block px-4 py-2 text-sm {{ request()->routeIs('admin.leads.*') ? 'bg-red-50 text-[#e11d2e] font-medium' : 'text-slate-700 hover:bg-red-50/50 hover:text-[#e11d2e]' }}">
                                    Validación
                                </a>
                                <div class="my-1 border-t border-slate-100"></div>
                            @endif
                            <a href="{{ route('profile.edit') }}"
                               class="block px-4 py-2 text-sm {{ request()->routeIs('profile.*') ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                                Perfil de usuario
                            </a>
                        </div>
                    </div>
                </nav>
            </div>

            <div class="flex items-center gap-3 text-sm shrink-0">
                <a href="{{ route('profile.edit') }}" class="hidden md:inline text-slate-600 hover:text-slate-900">
                    {{ auth()->user()->name }}
                    <span class="text-xs text-slate-400">({{ auth()->user()->getRoleNames()->implode(', ') }})</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-medium">
                        Salir
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-white mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-between text-xs text-slate-500">
            <div class="flex items-center gap-2">
                <img src="{{ asset('logoimagen.png') }}" alt="INFORRADA" class="h-5 w-5 object-contain">
                <span class="font-medium text-slate-700">INFORRADA</span>
                <span>· Plataforma de Reservas y CRM Comercial</span>
            </div>
            <span>&copy; {{ date('Y') }}</span>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
