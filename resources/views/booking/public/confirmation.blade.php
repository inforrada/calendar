<x-layouts.guest title="Confirmación de Cita">
    <h1 class="text-xl font-semibold">
        {{ $appointment->status === \App\Modules\Booking\Enums\AppointmentStatusEnum::CANCELLED ? 'Cita cancelada' : 'Cita confirmada' }}
    </h1>

    @if (session('status'))
        <p class="mt-3 text-sm text-emerald-700">{{ session('status') }}</p>
    @endif

    <dl class="mt-4 space-y-2 text-sm">
        <div>
            <dt class="text-slate-500">Reunión</dt>
            <dd class="font-medium">{{ $appointment->bookingLink->title }}</dd>
        </div>
        <div>
            <dt class="text-slate-500">Fecha y hora ({{ $appointment->invitee_timezone }})</dt>
            <dd class="font-medium">
                {{ $appointment->starts_at->setTimezone($appointment->invitee_timezone)->format('d/m/Y H:i') }}
                -
                {{ $appointment->ends_at->setTimezone($appointment->invitee_timezone)->format('H:i') }}
            </dd>
        </div>
        <div>
            <dt class="text-slate-500">Comercial asignado</dt>
            <dd class="font-medium">{{ $appointment->assignedUser->name }}</dd>
        </div>
    </dl>

    @if ($appointment->status === \App\Modules\Booking\Enums\AppointmentStatusEnum::CONFIRMED)
        <form method="POST" action="{{ route('appointments.cancel', $appointment) }}" class="mt-6">
            @csrf
            <button type="submit" class="w-full py-2 px-4 rounded-lg border border-red-300 text-red-700 text-sm hover:bg-red-50">
                Cancelar cita
            </button>
        </form>
    @endif
</x-layouts.guest>

