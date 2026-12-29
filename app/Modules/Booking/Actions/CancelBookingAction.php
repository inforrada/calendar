<?php

declare(strict_types=1);

namespace App\Modules\Booking\Actions;

use App\Modules\Booking\Contracts\GoogleCalendarClientInterface;
use App\Modules\Booking\Enums\AppointmentStatusEnum;
use App\Modules\Booking\Models\Appointment;
use App\Modules\Booking\Models\GoogleAccount;

final class CancelBookingAction
{
    public function __construct(
        private readonly GoogleCalendarClientInterface $googleCalendar,
    ) {}

    public function execute(Appointment $appointment, ?string $reason = null): Appointment
    {
        if ($appointment->status === AppointmentStatusEnum::CANCELLED) {
            return $appointment;
        }

        $appointment->update([
            'status' => AppointmentStatusEnum::CANCELLED,
            'cancellation_reason' => $reason,
            'cancelled_at' => now(),
        ]);

        if ($appointment->google_event_id !== null) {
            $calendarOwnerId = $appointment->calendar_owner_id ?? $appointment->assigned_user_id;

            $googleAccount = GoogleAccount::query()
                ->where('user_id', $calendarOwnerId)
                ->where('is_active', true)
                ->first();

            if ($googleAccount !== null) {
                $this->googleCalendar->cancelEvent($googleAccount, $appointment->google_event_id);
            }
        }

        return $appointment->refresh();
    }
}

