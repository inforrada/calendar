<x-layouts.app title="Panel de Administración">
    @php
        $pendingLeadsCount = \App\Modules\Leads\Models\Lead::query()
            ->where('status', \App\Core\Enums\LeadStatusEnum::PENDING_VALIDATION)
            ->count();
        $bookingLinksCount = \App\Modules\Booking\Models\BookingLink::query()->count();
        $users = \App\Models\User::query()->with('roles')->orderBy('name')->get();
    @endphp

    <div class="space-y-6">
        <div class="bg-white border border-slate-200 rounded-xl p-6">
            <h1 class="text-2xl font-semibold">Panel de Administración</h1>
            <p class="mt-1 text-sm text-slate-600">
                Control global de validación de leads, enlaces de reserva y usuarios del equipo.
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="{{ route('admin.leads.index') }}"
               class="block bg-white border border-slate-200 rounded-xl p-5 hover:border-slate-400 transition">
                <div class="text-sm font-medium text-slate-500">Validación de Leads</div>
                <div class="mt-2 text-2xl font-semibold text-slate-900">{{ $pendingLeadsCount }} pendientes</div>
                <div class="mt-3 text-sm font-medium text-blue-600">Ir a validar leads →</div>
            </a>

            <a href="{{ route('booking-links.index') }}"
               class="block bg-white border border-slate-200 rounded-xl p-5 hover:border-slate-400 transition">
                <div class="text-sm font-medium text-slate-500">Enlaces de Reserva</div>
                <div class="mt-2 text-2xl font-semibold text-slate-900">{{ $bookingLinksCount }} enlaces</div>
                <div class="mt-3 text-sm font-medium text-blue-600">Gestionar enlaces →</div>
            </a>

            <a href="{{ route('leads.verify') }}"
               class="block bg-white border border-slate-200 rounded-xl p-5 hover:border-slate-400 transition">
                <div class="text-sm font-medium text-slate-500">Deduplicación</div>
                <div class="mt-2 text-2xl font-semibold text-slate-900">Buscador cruzado</div>
                <div class="mt-3 text-sm font-medium text-blue-600">Verificar duplicados →</div>
            </a>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-semibold">Usuarios y Roles</h2>
                <a href="{{ route('admin.users.create') }}"
                   class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">
                    + Nuevo usuario
                </a>
            </div>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nombre</th>
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Rol</th>
                        <th class="px-4 py-3 font-medium">Estado</th>
                        <th class="px-4 py-3 font-medium text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $user)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $user->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                            <td class="px-4 py-3">{{ $user->getRoleNames()->implode(', ') ?: 'sin rol' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $user->is_active ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.users.edit', $user) }}"
                                       class="px-3 py-1 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                        Editar
                                    </a>
                                    @if (auth()->id() !== $user->id)
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                              onsubmit="return confirm('¿Seguro que deseas eliminar al usuario {{ addslashes($user->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1 rounded-lg border border-red-300 text-xs font-medium text-red-700 hover:bg-red-50">
                                                Eliminar
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
