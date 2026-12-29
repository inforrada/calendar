<?php

declare(strict_types=1);

namespace App\Modules\Leads\Services;

use App\Core\Contracts\LeadValidationCheckerInterface;
use App\Core\DTOs\LeadValidatedData;
use App\Core\Enums\LeadStatusEnum;
use App\Modules\Leads\Models\Lead;

final class LeadValidationChecker implements LeadValidationCheckerInterface
{
    public function isLeadValidated(int $leadId): bool
    {
        return Lead::query()
            ->where('id', $leadId)
            ->where('status', LeadStatusEnum::VALIDATED->value)
            ->exists();
    }

    public function getValidatedLeadSnapshot(int $leadId): ?LeadValidatedData
    {
        $lead = Lead::query()
            ->where('id', $leadId)
            ->where('status', LeadStatusEnum::VALIDATED->value)
            ->first();

        return $lead?->toValidatedEventData();
    }
}

