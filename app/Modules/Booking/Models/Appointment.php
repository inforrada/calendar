<?php

declare(strict_types=1);

namespace App\Modules\Booking\Models;

use App\Core\DTOs\AppointmentBookedData;
use App\Core\Traits\HasPublicUlid;
use App\Models\User;
use App\Modules\Booking\Enums\AppointmentStatusEnum;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ulid',
    'booking_link_id',
    'calendar_owner_id',
    'assigned_user_id',
    'status',
    'starts_at',
    'ends_at',
    'invitee_name',
    'invitee_email',
    'invitee_phone',
    'invitee_company',
    'invitee_website',
    'invitee_timezone',
    'custom_answers',
    'attribution_metadata',
    'google_event_id',
    'cancellation_reason',
    'cancelled_at',
])]
class Appointment extends Model
{
    use HasPublicUlid;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AppointmentStatusEnum::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'custom_answers' => 'array',
            'attribution_metadata' => 'array',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<BookingLink, $this>
     */
    public function bookingLink(): BelongsTo
    {
        return $this->belongsTo(BookingLink::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function calendarOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calendar_owner_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function toBookedEventData(): AppointmentBookedData
    {
        return new AppointmentBookedData(
            appointmentId: (int) $this->id,
            appointmentUlid: (string) $this->ulid,
            bookingLinkId: (int) $this->booking_link_id,
            bookingLinkSlug: (string) $this->bookingLink->slug,
            assignedUserId: (int) $this->assigned_user_id,
            startsAt: CarbonImmutable::parse($this->starts_at)->utc(),
            endsAt: CarbonImmutable::parse($this->ends_at)->utc(),
            inviteeName: (string) $this->invitee_name,
            inviteeEmail: (string) $this->invitee_email,
            inviteePhone: $this->invitee_phone,
            inviteeCompany: $this->invitee_company,
            inviteeWebsite: $this->invitee_website,
            inviteeTimezone: (string) $this->invitee_timezone,
            customAnswers: $this->custom_answers ?? [],
            attributionMetadata: $this->attribution_metadata ?? [],
        );
    }
}

