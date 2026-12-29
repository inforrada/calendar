<x-layouts.app title="Validación de Leads (Admin)">
    <h1 class="text-2xl font-semibold mb-6">Panel de Validación de Leads</h1>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-medium">Lead</th>
                    <th class="px-4 py-3 font-medium">Propietario</th>
                    <th class="px-4 py-3 font-medium">Estado</th>
                    <th class="px-4 py-3 font-medium text-right">Acciones Admin</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($leads as $lead)
                    @php($dealUlid = $dealUlidsByLeadId[$lead->id] ?? null)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $lead->contact_name }} — {{ $lead->company_name ?? 'Sin empresa' }}</div>
                            <div class="text-xs text-slate-500">{{ $lead->email }} · {{ $lead->normalized_phone }} · {{ $lead->normalized_domain }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $lead->owner?->name }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs {{ $lead->isValidated() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $lead->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                @if (! $lead->isValidated())
                                    <form method="POST" action="{{ route('admin.leads.validate', $lead) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded bg-emerald-600 text-white text-xs hover:bg-emerald-700">
                                            Validar y pasar al Funnel
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.leads.reject', $lead) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="px-3 py-1 rounded border border-red-300 text-red-700 text-xs hover:bg-red-50">
                                            Rechazar
                                        </button>
                                    </form>
                                @elseif ($dealUlid)
                                    <a href="{{ route('funnel.deals.show', $dealUlid) }}"
                                       class="px-3 py-1 rounded border border-slate-300 text-slate-700 text-xs hover:bg-slate-100">
                                        Ver en Funnel →
                                    </a>
                                @else
                                    <form method="POST" action="{{ route('funnel.deals.store') }}">
                                        @csrf
                                        <input type="hidden" name="lead_id" value="{{ $lead->id }}">
                                        <button type="submit" class="px-3 py-1 rounded bg-slate-900 text-white text-xs hover:bg-slate-800">
                                            Incorporar al Funnel
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">No hay leads para validar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
