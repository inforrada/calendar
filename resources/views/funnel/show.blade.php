<x-layouts.app :title="$deal->title">
    <div class="max-w-6xl space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('funnel.index') }}" class="text-xs text-slate-500 hover:underline">← Volver al Funnel</a>
                <h1 class="mt-1 text-2xl font-semibold">{{ $deal->title }}</h1>
                <p class="text-sm text-slate-600">
                    {{ $deal->contact_name }} ({{ $deal->contact_email }})
                    @if ($deal->company_name) · {{ $deal->company_name }} @endif
                </p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-900 text-white">
                {{ $deal->stage->name }} ({{ $deal->stage->win_probability }}%)
            </span>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Left: Deal Info & Stage --}}
            <div class="space-y-4">
                <form method="POST" action="{{ route('funnel.deals.update', $deal) }}"
                      class="bg-white border border-slate-200 rounded-xl p-5 space-y-3">
                    @csrf
                    @method('PUT')
                    <h2 class="text-sm font-semibold text-slate-900">Datos de la Oportunidad</h2>

                    <div>
                        <label class="block text-xs font-medium text-slate-700">Título</label>
                        <input name="title" type="text" value="{{ old('title', $deal->title) }}" required
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700">Importe ({{ $deal->currency }})</label>
                        <input name="amount" type="number" step="0.01" min="0" value="{{ old('amount', $deal->amount) }}" required
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700">Cierre previsto</label>
                        <input name="expected_close_date" type="date"
                               value="{{ old('expected_close_date', $deal->expected_close_date?->format('Y-m-d')) }}"
                               class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    </div>

                    <button type="submit" class="w-full py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                        Guardar cambios
                    </button>
                </form>

                <form method="POST" action="{{ route('funnel.deals.move', $deal) }}"
                      class="bg-white border border-slate-200 rounded-xl p-5 space-y-3">
                    @csrf
                    <h2 class="text-sm font-semibold text-slate-900">Mover Etapa</h2>
                    <select name="stage_id" class="block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        @foreach ($deal->pipeline->stages as $stage)
                            <option value="{{ $stage->id }}" @selected($stage->id === $deal->stage_id)>
                                {{ $stage->name }} ({{ $stage->win_probability }}%)
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="w-full py-2 rounded-lg border border-slate-300 text-sm font-medium hover:bg-slate-100">
                        Actualizar etapa
                    </button>
                </form>
            </div>

            {{-- Right: Performed Activity + Planned Reminder + Timeline + Audit --}}
            <div class="lg:col-span-2 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- 1. Actividad realizada --}}
                    <form method="POST" action="{{ route('funnel.deals.activities.store', $deal) }}"
                          class="bg-white border border-slate-200 rounded-xl p-5 space-y-3">
                        @csrf
                        <input type="hidden" name="is_planned" value="0">
                        <h2 class="text-sm font-semibold text-slate-900">Registrar Actividad Realizada</h2>

                        <div>
                            <label class="block text-xs font-medium text-slate-700">Canal</label>
                            <select name="type" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                                @foreach ($channels as $channel)
                                    <option value="{{ $channel->value }}">{{ $channel->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700">Resumen (máx. 200 caracteres)</label>
                            <textarea name="subject" rows="3" maxlength="200" required
                                      placeholder="Ej. Llamada de seguimiento, envío de presupuesto..."
                                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm"></textarea>
                        </div>

                        <button type="submit" class="w-full px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                            Guardar actividad
                        </button>
                    </form>

                    {{-- 2. Recordatorio de siguiente acción comercial planificada --}}
                    <form method="POST" action="{{ route('funnel.deals.activities.store', $deal) }}"
                          class="bg-white border border-amber-200 rounded-xl p-5 space-y-3">
                        @csrf
                        <input type="hidden" name="is_planned" value="1">
                        <h2 class="text-sm font-semibold text-slate-900">Recordatorio de Siguiente Acción</h2>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Canal</label>
                                <select name="type" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                                    @foreach ($channels as $channel)
                                        <option value="{{ $channel->value }}">{{ $channel->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Fecha prevista</label>
                                <input name="due_at" type="date" required value="{{ now()->addDay()->format('Y-m-d') }}"
                                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700">Acción planificada (máx. 200 caracteres)</label>
                            <textarea name="subject" rows="3" maxlength="200" required
                                      placeholder="Ej. Enviar propuesta ajustada y confirmar reunión de cierre..."
                                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm"></textarea>
                        </div>

                        <button type="submit" class="w-full px-4 py-2 rounded-lg bg-[#e11d2e] text-white text-sm font-medium hover:opacity-90">
                            Programar recordatorio
                        </button>
                    </form>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-3">
                    <h2 class="text-sm font-semibold text-slate-900">Actividades y Recordatorios ({{ $deal->activities->count() }})</h2>
                    @forelse ($deal->activities as $activity)
                        <div class="border-l-2 {{ $activity->is_planned && $activity->completed_at === null ? 'border-[#e11d2e]' : 'border-slate-300' }} pl-3 py-1.5 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-xs font-medium {{ $activity->is_planned ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-800' }}">
                                        {{ $activity->type->label() }}
                                    </span>
                                    <span class="font-medium text-slate-900">{{ $activity->subject }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs text-slate-500">
                                    @if ($activity->is_planned && $activity->due_at)
                                        <span>Fecha: <strong>{{ $activity->due_at->format('d/m/Y') }}</strong></span>
                                    @else
                                        <span>{{ $activity->created_at->format('d/m/Y H:i') }}</span>
                                    @endif

                                    @if ($activity->is_planned && $activity->completed_at === null)
                                        <form method="POST" action="{{ route('funnel.activities.complete', $activity) }}">
                                            @csrf
                                            <button type="submit" class="px-2 py-0.5 rounded bg-emerald-600 text-white hover:bg-emerald-700">
                                                Completar
                                            </button>
                                        </form>
                                    @elseif ($activity->is_planned)
                                        <span class="text-emerald-700 font-medium">Completada</span>
                                    @endif
                                </div>
                            </div>
                            @if ($activity->body)
                                <p class="mt-1 text-xs text-slate-600">{{ $activity->body }}</p>
                            @endif
                            <div class="mt-1 text-xs text-slate-400">
                                Por {{ $activity->user?->name }}
                                @if ($activity->stage) · Etapa: {{ $activity->stage->name }} @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Sin actividades registradas todavía.</p>
                    @endforelse
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-2">
                    <h2 class="text-sm font-semibold text-slate-900">Historial de Auditoría</h2>
                    @foreach ($deal->auditLogs as $log)
                        <div class="text-xs text-slate-600 flex items-center justify-between border-b border-slate-100 pb-1.5">
                            <span>
                                <strong>{{ $log->action }}</strong>
                                @if (! empty($log->new_values['stage_name']))
                                    → {{ $log->new_values['stage_name'] }}
                                @endif
                                ({{ $log->user?->name ?? 'Sistema' }})
                            </span>
                            <span class="text-slate-400">{{ $log->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
