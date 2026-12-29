<?php

declare(strict_types=1);

namespace App\Core\Contracts;

use App\Core\DTOs\LeadValidatedData;

interface LeadValidationCheckerInterface
{
    public function isLeadValidated(int $leadId): bool;

    public function getValidatedLeadSnapshot(int $leadId): ?LeadValidatedData;
}

