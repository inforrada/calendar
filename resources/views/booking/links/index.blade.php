<x-layouts.app title="Enlaces de Reserva">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold">Enlaces de Reserva</h1>
        <div class="flex items-center gap-2">
            <a href="{{ route('booking.availability.edit') }}"
               class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-100">
                Configurar disponibilidad
            </a>
            @can('create', \App\Modules\Booking\Models\BookingLink::class)
                <a href="{{ route('booking-links.create') }}"
                   class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                    Nuevo enlace
                </a>
            @endcan
        </div>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-medium">Título</th>
                    <th class="px-4 py-3 font-medium">Slug / URL</th>
                    <th class="px-4 py-3 font-medium">Calendario</th>
                    <th class="px-4 py-3 font-medium">Comercial (Lead)</th>
                    <th class="px-4 py-3 font-medium">Duración</th>
                    <th class="px-4 py-3 font-medium">Atribución</th>
                    <th class="px-4 py-3 font-medium">Estado</th>
                    <th class="px-4 py-3 font-medium text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($links as $link)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $link->title }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('booking.public.show', $link) }}" target="_blank" class="text-blue-600 hover:underline">
                                /book/{{ $link->slug }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $link->creator?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $link->assignedUsers->pluck('name')->implode(', ') ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $link->duration_minutes }} min</td>
                        <td class="px-4 py-3">{{ $link->attribution_strategy->label() }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs {{ $link->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ $link->is_active ? 'Activo' : 'Inactivo' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @can('update', $link)
                                <a href="{{ route('booking-links.edit', $link) }}" class="text-slate-700 hover:underline">Editar</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                            No hay enlaces de reserva configurados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>

