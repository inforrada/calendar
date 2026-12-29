<x-layouts.app title="Leads">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-semibold">Clientes Potenciales (Leads)</h1>
        <div class="flex gap-2">
            <a href="{{ route('leads.verify') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm hover:bg-slate-100">
                Verificar existencia
            </a>
            <a href="{{ route('leads.create') }}" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                Nuevo Lead
            </a>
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
                    <th class="px-4 py-3 font-medium">Contacto</th>
                    <th class="px-4 py-3 font-medium">Empresa / Web</th>
                    <th class="px-4 py-3 font-medium">Origen</th>
                    <th class="px-4 py-3 font-medium">Comercial</th>
                    <th class="px-4 py-3 font-medium">Estado</th>
                    <th class="px-4 py-3 font-medium text-right">Funnel</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($leads as $lead)
                    @php($dealUlid = $dealUlidsByLeadId[$lead->id] ?? null)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900">{{ $lead->contact_name }}</div>
                            <div class="text-xs text-slate-500">{{ $lead->email }} {{ $lead->phone ? '· '.$lead->phone : '' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $lead->company_name ?? '—' }}</div>
                            @if ($lead->normalized_domain)
                                <div class="text-xs text-slate-500">{{ $lead->normalized_domain }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 uppercase text-xs text-slate-600">{{ $lead->source }}</td>
                        <td class="px-4 py-3">{{ $lead->owner?->name }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs {{ $lead->isValidated() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $lead->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($dealUlid)
                                <a href="{{ route('funnel.deals.show', $dealUlid) }}"
                                   class="inline-flex items-center px-3 py-1 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    Ver en Funnel →
                                </a>
                            @elseif ($lead->isValidated())
                                <form method="POST" action="{{ route('funnel.deals.store') }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="lead_id" value="{{ $lead->id }}">
                                    <button type="submit"
                                            class="px-3 py-1 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">
                                        Incorporar al Funnel
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Requiere validación admin</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">No hay leads registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
