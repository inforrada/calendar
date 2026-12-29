<?php

declare(strict_types=1);

namespace App\Modules\Booking\Jobs;

use App\Modules\Booking\Contracts\GoogleCalendarClientInterface;
use App\Modules\Booking\Models\Appointment;
use App\Modules\Booking\Models\GoogleAccount;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SyncAppointmentToGoogleCalendarJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $appointmentId,
    ) {}

    public function handle(GoogleCalendarClientInterface $googleCalendar): void
    {
        $appointment = Appointment::query()
            ->with('bookingLink')
            ->find($this->appointmentId);

        if ($appointment === null || $appointment->google_event_id !== null) {
            return;
        }

        $calendarOwnerId = $appointment->calendar_owner_id ?? $appointment->assigned_user_id;

        $googleAccount = GoogleAccount::query()
            ->where('user_id', $calendarOwnerId)
            ->where('is_active', true)
            ->first();

        if ($googleAccount === null) {
            return;
        }

        $eventId = $googleCalendar->createEvent($googleAccount, $appointment);

        $appointment->update(['google_event_id' => $eventId]);
    }
}

