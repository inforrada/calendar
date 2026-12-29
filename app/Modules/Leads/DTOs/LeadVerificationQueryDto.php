<?php

declare(strict_types=1);

namespace App\Modules\Leads\DTOs;

final readonly class LeadVerificationQueryDto
{
    public function __construct(
        public ?string $companyName = null,
        public ?string $website = null,
        public ?string $email = null,
        public ?string $phone = null,
        public bool $matchCorporateEmailDomain = true,
        public ?int $excludeLeadId = null,
    ) {}
}

