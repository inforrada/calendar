<?php

declare(strict_types=1);

namespace App\Core\DTOs;

use Carbon\CarbonImmutable;

final readonly class LeadValidatedData
{
    public function __construct(
        public int $leadId,
        public string $leadUlid,
        public int $ownerUserId,
        public int $validatedByUserId,
        public string $contactName,
        public string $email,
        public ?string $companyName,
        public CarbonImmutable $validatedAt,
    ) {}
}

