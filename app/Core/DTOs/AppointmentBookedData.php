<?php

declare(strict_types=1);

namespace App\Core\DTOs;

use Carbon\CarbonImmutable;

final readonly class AppointmentBookedData
{
    /**
     * @param  array<string, mixed>  $customAnswers
     * @param  array<string, mixed>  $attributionMetadata
     */
    public function __construct(
        public int $appointmentId,
        public string $appointmentUlid,
        public int $bookingLinkId,
        public string $bookingLinkSlug,
        public int $assignedUserId,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public string $inviteeName,
        public string $inviteeEmail,
        public ?string $inviteePhone,
        public ?string $inviteeCompany,
        public ?string $inviteeWebsite,
        public string $inviteeTimezone,
        public array $customAnswers = [],
        public array $attributionMetadata = [],
    ) {}
}

