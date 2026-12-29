<?php

declare(strict_types=1);

namespace App\Modules\Booking\DTOs;

use Carbon\CarbonImmutable;

final readonly class CreateBookingData
{
    /**
     * @param  array<string, mixed>  $customAnswers
     * @param  array<string, mixed>  $utmParams
     */
    public function __construct(
        public CarbonImmutable $startsAt,
        public string $inviteeName,
        public string $inviteeEmail,
        public ?string $inviteePhone = null,
        public ?string $inviteeCompany = null,
        public ?string $inviteeWebsite = null,
        public string $inviteeTimezone = 'Europe/Madrid',
        public array $customAnswers = [],
        public array $utmParams = [],
    ) {}
}

