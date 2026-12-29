<x-layouts.app title="Horario de Disponibilidad">
    <div class="max-w-4xl space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold">Horario de Disponibilidad y Google Calendar</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Configura tu horario semanal base, excepciones para días concretos y sincronización con Google Calendar.
                </p>
            </div>
            <a href="{{ route('booking-links.index') }}"
               class="px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-100">
                Ver enlaces
            </a>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @error('google')
            <div class="rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900">
                {{ $message }}
            </div>
        @enderror

        @if ($canManageOthers)
            <form method="GET" action="{{ route('booking.availability.edit') }}"
                  class="bg-white border border-slate-200 rounded-xl p-4 flex items-end gap-3">
                <div class="flex-1">
                    <label for="user_id" class="block text-sm font-medium text-slate-700">Comercial / Usuario</label>
                    <select id="user_id" name="user_id"
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected($user->id === $targetUser->id)>
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                        class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium hover:bg-slate-100">
                    Cargar horario
                </button>
            </form>
        @endif

        {{-- 1. Google Calendar Connection --}}
        <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Integración con Google Calendar</h2>
                    <p class="text-xs text-slate-500">
                        Bloquea automáticamente tus eventos ocupados (freeBusy) y sincroniza nuevas reservas.
                    </p>
                </div>
                @if ($googleAccount)
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                        Conectado · {{ $googleAccount->google_email }}
                    </span>
                @else
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                        No conectado
                    </span>
                @endif
            </div>

            @if (! $isOwnSchedule)
                <p class="text-xs text-slate-500">
                    Cada usuario debe conectar su propia cuenta de Google Calendar iniciando sesión con su cuenta.
                </p>
            @elseif ($googleAccount)
                <div class="flex flex-wrap items-end justify-between gap-4 pt-2 border-t border-slate-100">
                    <form method="POST" action="{{ route('booking.google.calendar.update') }}" class="flex items-end gap-2 flex-1 min-w-[260px]">
                        @csrf
                        @method('PUT')
                        <div class="flex-1">
                            <label for="calendar_id" class="block text-xs font-medium text-slate-700">
                                ID del Calendario de Google (por defecto <code>primary</code>)
                            </label>
                            <input id="calendar_id" name="calendar_id" type="text"
                                   value="{{ old('calendar_id', $googleAccount->calendar_id) }}" required
                                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        </div>
                        <button type="submit"
                                class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm font-medium hover:bg-slate-100">
                            Guardar calendario
                        </button>
                    </form>

                    <form method="POST" action="{{ route('booking.google.disconnect') }}">
                        @csrf
                        <button type="submit"
                                class="px-3 py-1.5 rounded-lg border border-red-300 text-red-700 text-sm hover:bg-red-50">
                            Desconectar Google
                        </button>
                    </form>
                </div>
            @else
                <div class="pt-2 border-t border-slate-100 space-y-3">
                    @if (! $googleConfigured)
                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 text-xs text-slate-600 space-y-1">
                            <p class="font-medium text-slate-800">Configuración pendiente en <code>.env</code>:</p>
                            <p>Añade <code>GOOGLE_CALENDAR_CLIENT_ID</code> y <code>GOOGLE_CALENDAR_CLIENT_SECRET</code> de Google Cloud Console y registra como Redirect URI autorizado:</p>
                            <p><code class="text-slate-900">{{ $googleRedirectUri }}</code></p>
                        </div>
                    @endif

                    <a href="{{ route('booking.google.connect') }}"
                       class="inline-flex items-center px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                        Conectar con Google Calendar
                    </a>
                </div>
            @endif
        </div>

        {{-- 2. Weekly Availability Rules --}}
        <form method="POST" action="{{ route('booking.availability.update') }}"
              class="bg-white border border-slate-200 rounded-xl p-6 space-y-5">
            @csrf
            @method('PUT')

            @if ($canManageOthers)
                <input type="hidden" name="target_user_id" value="{{ $targetUser->id }}">
            @endif

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Horario Semanal Base — {{ $targetUser->name }}</h2>
                    <div class="text-xs text-slate-500">{{ $targetUser->email }}</div>
                </div>
                <div>
                    <label for="timezone" class="block text-xs font-medium text-slate-600">Zona horaria</label>
                    <select id="timezone" name="timezone"
                            class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        @foreach (['Europe/Madrid', 'Atlantic/Canary', 'UTC', 'America/Mexico_City', 'America/Bogota', 'America/Argentina/Buenos_Aires'] as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', $targetUser->timezone) === $tz)>
                                {{ $tz }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($days as $dayNumber => $dayLabel)
                    @php
                        $rule = $existingRules->get($dayNumber);
                        $enabled = old("days.{$dayNumber}.enabled", $rule ? ($rule->is_active ? '1' : '0') : ($dayNumber <= 5 ? '1' : '0'));
                        $start = old("days.{$dayNumber}.start_time", $rule ? substr((string) $rule->start_time, 0, 5) : '09:00');
                        $end = old("days.{$dayNumber}.end_time", $rule ? substr((string) $rule->end_time, 0, 5) : '18:00');
                    @endphp
                    <div class="py-3 flex flex-wrap items-center justify-between gap-4">
                        <label class="flex items-center gap-3 w-36 text-sm font-medium text-slate-800">
                            <input type="checkbox"
                                   name="days[{{ $dayNumber }}][enabled]"
                                   value="1"
                                   @checked((bool) $enabled)
                                   class="rounded border-slate-300">
                            <span>{{ $dayLabel }}</span>
                        </label>

                        <div class="flex items-center gap-2 text-sm">
                            <input type="time"
                                   name="days[{{ $dayNumber }}][start_time]"
                                   value="{{ $start }}"
                                   class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                            <span class="text-slate-400">a</span>
                            <input type="time"
                                   name="days[{{ $dayNumber }}][end_time]"
                                   value="{{ $end }}"
                                   class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>

                        @error("days.{$dayNumber}.end_time")
                            <p class="w-full text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div class="pt-2 flex justify-end">
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                    Guardar horario semanal
                </button>
            </div>
        </form>

        {{-- 3. Date-Specific Exceptional Schedules / Blocked Days --}}
        <div class="bg-white border border-slate-200 rounded-xl p-6 space-y-5">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Horarios Excepcionales por Fecha</h2>
                <p class="text-xs text-slate-500">
                    Sobrescribe el horario semanal para días concretos (festivos, vacaciones o franjas especiales).
                </p>
            </div>

            <form method="POST" action="{{ route('booking.availability.overrides.store') }}"
                  class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                @csrf
                @if ($canManageOthers)
                    <input type="hidden" name="target_user_id" value="{{ $targetUser->id }}">
                @endif

                <div class="md:col-span-2">
                    <label for="override_date" class="block text-xs font-medium text-slate-700">Fecha</label>
                    <input id="override_date" name="date" type="date" value="{{ old('date') }}" required
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label for="override_mode" class="block text-xs font-medium text-slate-700">Tipo de excepción</label>
                    <select id="override_mode" name="mode"
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        <option value="custom" @selected(old('mode', 'custom') === 'custom')>Horario especial</option>
                        <option value="unavailable" @selected(old('mode') === 'unavailable')>Día no disponible (bloqueado)</option>
                    </select>
                </div>

                <div>
                    <label for="override_start" class="block text-xs font-medium text-slate-700">Inicio</label>
                    <input id="override_start" name="start_time" type="time" value="{{ old('start_time', '10:00') }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                </div>

                <div>
                    <label for="override_end" class="block text-xs font-medium text-slate-700">Fin</label>
                    <input id="override_end" name="end_time" type="time" value="{{ old('end_time', '14:00') }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                </div>

                <div class="md:col-span-4">
                    <label for="override_reason" class="block text-xs font-medium text-slate-700">Motivo (opcional)</label>
                    <input id="override_reason" name="reason" type="text" value="{{ old('reason') }}"
                           placeholder="Ej. Festivo local, jornada intensiva, feria..."
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>

                <div class="md:col-span-2">
                    <button type="submit"
                            class="w-full px-4 py-1.5 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                        Añadir excepción
                    </button>
                </div>

                @if ($errors->hasAny(['date', 'mode', 'start_time', 'end_time']))
                    <div class="md:col-span-6 text-xs text-red-600">
                        {{ $errors->first('date') ?: $errors->first('start_time') ?: $errors->first('end_time') }}
                    </div>
                @endif
            </form>

            <div class="border-t border-slate-100 pt-4">
                @if ($overrides->isEmpty())
                    <p class="text-sm text-slate-500">No hay horarios excepcionales configurados.</p>
                @else
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-slate-600">
                            <tr>
                                <th class="px-3 py-2 font-medium">Fecha</th>
                                <th class="px-3 py-2 font-medium">Disponibilidad</th>
                                <th class="px-3 py-2 font-medium">Motivo</th>
                                <th class="px-3 py-2 font-medium text-right">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($overrides as $override)
                                <tr>
                                    <td class="px-3 py-2 font-medium text-slate-900">{{ $override->date->format('d/m/Y') }}</td>
                                    <td class="px-3 py-2">
                                        @if ($override->is_unavailable)
                                            <span class="px-2 py-0.5 rounded-full text-xs bg-red-100 text-red-800">
                                                Día bloqueado
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-xs bg-blue-100 text-blue-800">
                                                {{ substr((string) $override->start_time, 0, 5) }} - {{ substr((string) $override->end_time, 0, 5) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-slate-600">{{ $override->reason ?? '—' }}</td>
                                    <td class="px-3 py-2 text-right">
                                        <form method="POST" action="{{ route('booking.availability.overrides.destroy', $override) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-red-600 hover:underline">
                                                Eliminar
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
