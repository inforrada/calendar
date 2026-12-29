<x-layouts.app title="Dashboard">
    <div class="space-y-6">
        <div class="bg-white border border-slate-200 rounded-xl p-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <img src="{{ asset('logoimagen.png') }}" alt="INFORRADA" class="h-12 w-12 object-contain shrink-0">
                <div>
                    <h1 class="text-2xl font-semibold">Bienvenido, {{ auth()->user()->name }}</h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Rol activo: <strong>{{ auth()->user()->getRoleNames()->implode(', ') }}</strong>
                        · {{ $isAdminView ? 'Viendo acciones comerciales de todo el equipo' : 'Viendo tus acciones comerciales planificadas' }}
                    </p>
                </div>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        {{-- 1. Quick Navigation Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <a href="{{ route('booking-links.index') }}"
               class="block bg-white border border-slate-200 rounded-xl p-4 hover:border-slate-400 transition">
                <div class="font-semibold text-sm text-slate-900">Enlaces de Reserva</div>
                <p class="mt-1 text-xs text-slate-600">Crear y gestionar enlaces públicos.</p>
            </a>

            <a href="{{ route('booking.availability.edit') }}"
               class="block bg-white border border-slate-200 rounded-xl p-4 hover:border-slate-400 transition">
                <div class="font-semibold text-sm text-slate-900">Disponibilidad</div>
                <p class="mt-1 text-xs text-slate-600">Horario semanal, excepciones y Google.</p>
            </a>

            <a href="{{ route('leads.index') }}"
               class="block bg-white border border-slate-200 rounded-xl p-4 hover:border-slate-400 transition">
                <div class="font-semibold text-sm text-slate-900">Leads</div>
                <p class="mt-1 text-xs text-slate-600">Prospectos y duplicados.</p>
            </a>

            <a href="{{ route('funnel.index') }}"
               class="block bg-white border border-slate-200 rounded-xl p-4 hover:border-slate-400 transition">
                <div class="font-semibold text-sm text-slate-900">Funnel de Ventas</div>
                <p class="mt-1 text-xs text-slate-600">Kanban y seguimiento comercial.</p>
            </a>

            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}"
                   class="block bg-slate-900 text-white rounded-xl p-4 hover:bg-slate-800 transition border-t-2 border-t-[#e11d2e]">
                    <div class="font-semibold text-sm">Administración</div>
                    <p class="mt-1 text-xs text-slate-300">Validación de leads y equipo.</p>
                </a>
            @endif
        </div>

        {{-- 2. Calendar of Planned Commercial Actions (3 Sections) --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
            @php
                $sections = [
                    [
                        'title' => 'Hoy',
                        'subtitle' => 'Acciones previstas para hoy o vencidas',
                        'badgeClass' => 'bg-red-100 text-[#e11d2e]',
                        'items' => $todayActions,
                    ],
                    [
                        'title' => 'Próximos 3 días',
                        'subtitle' => 'Planificadas entre mañana y los próximos 3 días',
                        'badgeClass' => 'bg-amber-100 text-amber-900',
                        'items' => $nextThreeDaysActions,
                    ],
                    [
                        'title' => 'Futuras',
                        'subtitle' => 'Más allá de los próximos 3 días',
                        'badgeClass' => 'bg-slate-100 text-slate-700',
                        'items' => $futureActions,
                    ],
                ];
            @endphp

            @foreach ($sections as $section)
                <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">{{ $section['title'] }}</h2>
                            <p class="text-xs text-slate-500">{{ $section['subtitle'] }}</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $section['badgeClass'] }}">
                            {{ $section['items']->count() }}
                        </span>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse ($section['items'] as $action)
                            @php
                                $localDue = $action->due_at->setTimezone($timezone);
                                $isOverdue = $localDue->lt($todayStart);
                            @endphp
                            <div class="p-4 space-y-2 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-800">
                                        {{ $action->type->label() }}
                                    </span>
                                    <span class="text-xs {{ $isOverdue ? 'text-[#e11d2e] font-semibold' : 'text-slate-500' }}">
                                        {{ $localDue->format('d/m/Y') }}
                                        @if ($isOverdue) (Vencida) @endif
                                    </span>
                                </div>

                                <p class="text-slate-800 text-sm">{{ $action->subject }}</p>

                                <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                                    <div>
                                        <a href="{{ route('funnel.deals.show', $action->deal) }}" class="font-medium text-blue-600 hover:underline">
                                            {{ $action->deal->title }}
                                        </a>
                                        @if ($isAdminView)
                                            <span class="block text-slate-400">Comercial: {{ $action->deal->owner?->name ?? $action->user?->name }}</span>
                                        @endif
                                    </div>
                                    <form method="POST" action="{{ route('funnel.activities.complete', $action) }}">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1 rounded-lg border border-emerald-300 text-emerald-700 hover:bg-emerald-50 text-xs font-medium">
                                            Completar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-xs text-slate-400">
                                No hay acciones planificadas en este tramo.
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.app>
