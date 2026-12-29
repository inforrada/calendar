<x-layouts.app title="Funnel de Ventas">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold">{{ $pipeline->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                Registra actividades realizadas y recordatorios de siguiente acción directamente en cada etapa.
            </p>
        </div>
        <a href="{{ route('leads.index') }}"
           class="px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-100">
            Ver Leads
        </a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 items-start">
        @foreach ($pipeline->stages as $stage)
            @php
                $stageDeals = $dealsByStage->get($stage->id, collect());
                $stageTotal = $stageDeals->sum('amount');
            @endphp
            <div class="bg-slate-100 border border-slate-200 rounded-xl p-3 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">{{ $stage->name }}</h2>
                        <div class="text-xs text-slate-500">{{ $stage->win_probability }}% prob. · {{ number_format((float) $stageTotal, 0, ',', '.') }} €</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-white border border-slate-200 text-slate-700">
                        {{ $stageDeals->count() }}
                    </span>
                </div>

                <div class="space-y-2.5">
                    @forelse ($stageDeals as $deal)
                        @php
                            $nextReminder = $deal->activities
                                ->where('is_planned', true)
                                ->whereNull('completed_at')
                                ->sortBy('due_at')
                                ->first();
                        @endphp
                        <div class="bg-white border border-slate-200 rounded-lg p-3 shadow-xs space-y-2 text-xs">
                            <a href="{{ route('funnel.deals.show', $deal) }}"
                               class="block font-semibold text-slate-900 hover:text-blue-600">
                                {{ $deal->title }}
                            </a>
                            <div class="text-slate-600">
                                {{ $deal->company_name ?? $deal->contact_name }}
                            </div>
                            <div class="flex items-center justify-between text-slate-500">
                                <span>{{ number_format((float) $deal->amount, 2, ',', '.') }} {{ $deal->currency }}</span>
                                <span>{{ $deal->owner?->name }}</span>
                            </div>

                            @if ($nextReminder)
                                <div class="rounded bg-amber-50 border border-amber-200 px-2 py-1 text-[11px] text-amber-900">
                                    <strong>Próx. ({{ $nextReminder->type->label() }}):</strong>
                                    {{ $nextReminder->due_at?->format('d/m') }} — {{ \Illuminate\Support\Str::limit($nextReminder->subject, 45) }}
                                </div>
                            @endif

                            {{-- Move stage --}}
                            <form method="POST" action="{{ route('funnel.deals.move', $deal) }}" class="pt-2 border-t border-slate-100 flex gap-1">
                                @csrf
                                <select name="stage_id" class="flex-1 rounded border border-slate-300 px-1.5 py-1 text-xs">
                                    @foreach ($pipeline->stages as $optionStage)
                                        <option value="{{ $optionStage->id }}" @selected($optionStage->id === $stage->id)>
                                            {{ $optionStage->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-2 py-1 rounded bg-slate-900 text-white text-xs hover:bg-slate-800">
                                    Mover
                                </button>
                            </form>

                            {{-- Quick Activity Performed --}}
                            <details class="pt-1 border-t border-slate-100">
                                <summary class="cursor-pointer text-[11px] font-medium text-slate-700 hover:text-slate-900">
                                    + Actividad realizada
                                </summary>
                                <form method="POST" action="{{ route('funnel.deals.activities.store', $deal) }}" class="mt-2 space-y-1.5">
                                    @csrf
                                    <input type="hidden" name="is_planned" value="0">
                                    <select name="type" required class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                        @foreach ($channels as $channel)
                                            <option value="{{ $channel->value }}">{{ $channel->label() }}</option>
                                        @endforeach
                                    </select>
                                    <textarea name="subject" rows="2" maxlength="200" required
                                              placeholder="Resumen de la actividad (máx. 200 caracteres)..."
                                              class="w-full rounded border border-slate-300 px-2 py-1 text-xs"></textarea>
                                    <button type="submit" class="w-full py-1 rounded bg-slate-800 text-white text-xs hover:bg-slate-700">
                                        Guardar actividad
                                    </button>
                                </form>
                            </details>

                            {{-- Quick Planned Next Action Reminder --}}
                            <details class="pt-1 border-t border-slate-100">
                                <summary class="cursor-pointer text-[11px] font-medium text-[#d96b0c] hover:text-[#e11d2e]">
                                    + Recordatorio siguiente acción
                                </summary>
                                <form method="POST" action="{{ route('funnel.deals.activities.store', $deal) }}" class="mt-2 space-y-1.5">
                                    @csrf
                                    <input type="hidden" name="is_planned" value="1">
                                    <select name="type" required class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                        @foreach ($channels as $channel)
                                            <option value="{{ $channel->value }}">{{ $channel->label() }}</option>
                                        @endforeach
                                    </select>
                                    <input type="date" name="due_at" required value="{{ now()->addDay()->format('Y-m-d') }}"
                                           class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                    <textarea name="subject" rows="2" maxlength="200" required
                                              placeholder="Siguiente acción comercial (máx. 200 caracteres)..."
                                              class="w-full rounded border border-slate-300 px-2 py-1 text-xs"></textarea>
                                    <button type="submit" class="w-full py-1 rounded bg-[#e11d2e] text-white text-xs hover:opacity-90">
                                        Programar recordatorio
                                    </button>
                                </form>
                            </details>
                        </div>
                    @empty
                        <div class="text-xs text-slate-400 text-center py-4">Sin oportunidades</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.app>
