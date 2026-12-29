<x-layouts.guest :title="$bookingLink->title">
    <h1 class="text-xl font-semibold">{{ $bookingLink->title }}</h1>
    @if ($bookingLink->description)
        <p class="mt-1 text-sm text-slate-600">{{ $bookingLink->description }}</p>
    @endif
    <p class="mt-2 text-xs text-slate-500">Duración: {{ $bookingLink->duration_minutes }} minutos · Zona horaria: {{ $timezone }}</p>

    <form method="GET" action="{{ route('booking.public.show', $bookingLink) }}" class="mt-4 flex gap-2">
        <input type="date" name="date" value="{{ $selectedDate }}"
               class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button type="submit" class="px-3 py-2 rounded-lg border border-slate-300 text-sm hover:bg-slate-100">
            Ver horarios
        </button>
    </form>

    <form method="POST" action="{{ route('booking.public.store', $bookingLink) }}" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="invitee_timezone" value="{{ $timezone }}">
        @foreach ($utmParams as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Horarios disponibles ({{ $selectedDate }})</label>
            @if (count($slots) === 0)
                <p class="text-sm text-slate-500">No hay horarios disponibles para esta fecha.</p>
            @else
                <div class="grid grid-cols-2 gap-2">
                    @foreach ($slots as $slot)
                        @php($display = $slot->toDisplayArray($timezone))
                        <label class="flex items-center gap-2 border border-slate-300 rounded-lg px-3 py-2 text-sm cursor-pointer">
                            <input type="radio" name="starts_at" value="{{ $display['starts_at'] }}" required>
                            <span>{{ $display['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            @endif
            @error('starts_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Nombre completo</label>
            <input name="invitee_name" type="text" value="{{ old('invitee_name') }}" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Correo electrónico</label>
            <input name="invitee_email" type="email" value="{{ old('invitee_email') }}" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Teléfono</label>
            <input name="invitee_phone" type="text" value="{{ old('invitee_phone') }}"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Empresa</label>
            <input name="invitee_company" type="text" value="{{ old('invitee_company') }}"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Sitio web</label>
            <input name="invitee_website" type="text" value="{{ old('invitee_website') }}"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <button type="submit" class="w-full py-2 px-4 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
            Confirmar reserva
        </button>
    </form>
</x-layouts.guest>

