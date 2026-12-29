<x-layouts.app title="Verificar Existencia de Lead">
    <div class="max-w-3xl space-y-6">
        <div class="bg-white border border-slate-200 rounded-xl p-6">
            <h1 class="text-xl font-semibold mb-2">Verificador de Duplicados</h1>
            <p class="text-sm text-slate-600 mb-6">
                Comprueba antes de registrar o reclamar un cliente potencial si ya existe por empresa, web, email o teléfono.
            </p>

            <form method="GET" action="{{ route('leads.verify') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Empresa</label>
                    <input name="company_name" type="text" value="{{ $filters['company_name'] ?? '' }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Sitio web</label>
                    <input name="website" type="text" value="{{ $filters['website'] ?? '' }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Correo electrónico</label>
                    <input name="email" type="text" value="{{ $filters['email'] ?? '' }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Teléfono</label>
                    <input name="phone" type="text" value="{{ $filters['phone'] ?? '' }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                        Verificar duplicados
                    </button>
                </div>
            </form>
        </div>

        @if ($hasQuery)
            <div class="bg-white border border-slate-200 rounded-xl p-6">
                <h2 class="text-lg font-semibold mb-4">Resultados ({{ count($matches) }})</h2>
                @if (count($matches) === 0)
                    <p class="text-sm text-emerald-700">No se encontraron coincidencias. Puedes registrar este lead.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($matches as $match)
                            <div class="border border-slate-200 rounded-lg p-4 text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold">{{ $match->companyName ?? 'Empresa sin especificar' }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-xs bg-amber-100 text-amber-800">
                                        {{ $match->status->label() }}
                                    </span>
                                </div>
                                <p class="mt-1 text-slate-600">
                                    Propietario: <strong>{{ $match->ownerName }}</strong> ·
                                    Coincidencia: {{ implode(', ', $match->matchedBy) }}
                                </p>
                                @if ($match->canViewFullDetails)
                                    <div class="mt-2 pt-2 border-t border-slate-100 text-xs text-slate-600 space-y-1">
                                        <div>Contacto: {{ $match->contactName }} ({{ $match->email }}) {{ $match->phone }}</div>
                                        @if ($match->privateNotes)
                                            <div>Notas: {{ $match->privateNotes }}</div>
                                        @endif
                                    </div>
                                @else
                                    <p class="mt-2 text-xs text-slate-500">
                                        Este registro pertenece a otro comercial. Los datos sensibles de gestión permanecen ocultos.
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-layouts.app>

