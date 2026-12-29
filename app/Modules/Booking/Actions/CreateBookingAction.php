<?php

declare(strict_types=1);

namespace App\Modules\Booking\Actions;

use App\Modules\Booking\DTOs\CreateBookingData;
use App\Modules\Booking\Enums\AppointmentStatusEnum;
use App\Modules\Booking\Events\AppointmentBooked;
use App\Modules\Booking\Exceptions\SlotUnavailableException;
use App\Modules\Booking\Jobs\SyncAppointmentToGoogleCalendarJob;
use App\Modules\Booking\Models\Appointment;
use App\Modules\Booking\Models\BookingLink;
use App\Modules\Booking\Services\AttributionService;
use App\Modules\Booking\Services\AvailabilityService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class CreateBookingAction
{
    public function __construct(
        private readonly AttributionService $attributionService,
        private readonly AvailabilityService $availabilityService,
    ) {}

    public function execute(BookingLink $bookingLink, CreateBookingData $data): Appointment
    {
        if (! $bookingLink->is_active) {
            throw SlotUnavailableException::alreadyBooked();
        }

        $startsAtUtc = $data->startsAt->utc();
        $endsAtUtc = $startsAtUtc->addMinutes($bookingLink->duration_minutes);
        $linkLockKey = sprintf('booking:link:%d:slot:%d', $bookingLink->id, $startsAtUtc->timestamp);

        try {
            /** @var Appointment $appointment */
            $appointment = Cache::lock($linkLockKey, 10)->block(3, function () use ($bookingLink, $data, $startsAtUtc, $endsAtUtc): Appointment {
                $assignedUser = $this->attributionService->resolveCommercialForSlot(
                    bookingLink: $bookingLink,
                    startsAtUtc: $startsAtUtc,
                    endsAtUtc: $endsAtUtc,
                );

                $calendarOwner = $bookingLink->creator ?? $assignedUser;
                $calendarLockKey = sprintf('booking:calendar:%d:slot:%d', $calendarOwner->id, $startsAtUtc->timestamp);

                return Cache::lock($calendarLockKey, 10)->block(3, function () use ($bookingLink, $calendarOwner, $assignedUser, $data, $startsAtUtc, $endsAtUtc): Appointment {
                    if (! $this->availabilityService->isUserAvailableForSlot($calendarOwner, $bookingLink, $startsAtUtc, $endsAtUtc)) {
                        throw SlotUnavailableException::alreadyBooked();
                    }

                    return DB::transaction(function () use ($bookingLink, $calendarOwner, $assignedUser, $data, $startsAtUtc, $endsAtUtc): Appointment {
                        $metadata = $this->attributionService->buildAttributionMetadata(
                            bookingLink: $bookingLink,
                            assignedUser: $assignedUser,
                            utmParams: $data->utmParams,
                            calendarOwner: $calendarOwner,
                        );

                        $appointment = Appointment::query()->create([
                            'booking_link_id' => $bookingLink->id,
                            'calendar_owner_id' => $calendarOwner->id,
                            'assigned_user_id' => $assignedUser->id,
                            'status' => AppointmentStatusEnum::CONFIRMED,
                            'starts_at' => $startsAtUtc,
                            'ends_at' => $endsAtUtc,
                            'invitee_name' => $data->inviteeName,
                            'invitee_email' => mb_strtolower(trim($data->inviteeEmail)),
                            'invitee_phone' => $data->inviteePhone,
                            'invitee_company' => $data->inviteeCompany,
                            'invitee_website' => $data->inviteeWebsite,
                            'invitee_timezone' => $data->inviteeTimezone,
                            'custom_answers' => $data->customAnswers,
                            'attribution_metadata' => $metadata,
                        ]);

                        $bookingLink->update([
                            'last_assigned_user_id' => $assignedUser->id,
                        ]);

                        return $appointment->load('bookingLink');
                    });
                });
            });
        } catch (LockTimeoutException) {
            throw SlotUnavailableException::lockTimeout();
        }

        SyncAppointmentToGoogleCalendarJob::dispatch($appointment->id);
        AppointmentBooked::dispatch($appointment->toBookedEventData());

        return $appointment;
    }
}

