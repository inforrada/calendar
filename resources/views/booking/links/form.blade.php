<x-layouts.app :title="$bookingLink ? 'Editar enlace de reserva' : 'Nuevo enlace de reserva'">
    <div class="max-w-2xl bg-white border border-slate-200 rounded-xl p-6">
        <h1 class="text-xl font-semibold mb-6">
            {{ $bookingLink ? 'Editar enlace de reserva' : 'Nuevo enlace de reserva' }}
        </h1>

        <form method="POST"
              action="{{ $bookingLink ? route('booking-links.update', $bookingLink) : route('booking-links.store') }}"
              class="space-y-4">
            @csrf
            @if ($bookingLink)
                @method('PUT')
            @endif

            <div>
                <label class="block text-sm font-medium text-slate-700">Título</label>
                <input name="title" type="text" value="{{ old('title', $bookingLink?->title) }}" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Slug único (ej. demo-producto-a)</label>
                <input name="slug" type="text" value="{{ old('slug', $bookingLink?->slug) }}" required
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('slug') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Duración (min)</label>
                    <input name="duration_minutes" type="number" min="10" max="240"
                           value="{{ old('duration_minutes', $bookingLink?->duration_minutes ?? 30) }}" required
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Buffer antes (min)</label>
                    <input name="buffer_before_minutes" type="number" min="0" max="120"
                           value="{{ old('buffer_before_minutes', $bookingLink?->buffer_before_minutes ?? 0) }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Buffer después (min)</label>
                    <input name="buffer_after_minutes" type="number" min="0" max="120"
                           value="{{ old('buffer_after_minutes', $bookingLink?->buffer_after_minutes ?? 0) }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Estrategia de atribución</label>
                <select name="attribution_strategy" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($strategies as $strategy)
                        <option value="{{ $strategy->value }}"
                                @selected(old('attribution_strategy', $bookingLink?->attribution_strategy?->value ?? 'fixed') === $strategy->value)>
                            {{ $strategy->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="rounded-lg bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-600">
                <strong>Calendario y disponibilidad:</strong> este enlace utiliza el horario y Google Calendar de
                <strong>{{ $bookingLink?->creator?->name ?? auth()->user()->name }}</strong> (creador del enlace).
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700">Comercial asignado al Lead</label>
                <p class="text-xs text-slate-500 mt-0.5">Usuario al que se atribuirá automáticamente el lead generado al reservar.</p>
                <select name="assigned_users[0][user_id]" required
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($commercials as $commercial)
                        <option value="{{ $commercial->id }}"
                                @selected($bookingLink?->assignedUsers->first()?->id === $commercial->id)>
                            {{ $commercial->name }} ({{ $commercial->email }})
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                Guardar enlace
            </button>
        </form>
    </div>
</x-layouts.app>

