<?php

declare(strict_types=1);

namespace App\Modules\Leads\Actions;

use App\Models\User;
use App\Modules\Leads\DTOs\LeadMatchDto;
use App\Modules\Leads\DTOs\LeadVerificationQueryDto;
use App\Modules\Leads\Services\LeadVerificationService;

final class VerifyLeadExistenceAction
{
    public function __construct(
        private readonly LeadVerificationService $verificationService,
    ) {}

    /**
     * @return list<LeadMatchDto>
     */
    public function execute(User $actor, LeadVerificationQueryDto $query): array
    {
        return $this->verificationService->verify($actor, $query);
    }
}

