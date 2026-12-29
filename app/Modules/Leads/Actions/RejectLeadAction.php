<?php

declare(strict_types=1);

namespace App\Modules\Leads\Actions;

use App\Core\Enums\LeadStatusEnum;
use App\Models\User;
use App\Modules\Leads\Models\Lead;
use Illuminate\Auth\Access\AuthorizationException;

final class RejectLeadAction
{
    /**
     * @throws AuthorizationException
     */
    public function execute(
        User $admin,
        Lead $lead,
        LeadStatusEnum $targetStatus = LeadStatusEnum::REJECTED,
        ?string $reason = null,
    ): Lead {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Solo un administrador puede rechazar o marcar como duplicado un lead.');
        }

        if (! in_array($targetStatus, [LeadStatusEnum::REJECTED, LeadStatusEnum::DUPLICATE], true)) {
            $targetStatus = LeadStatusEnum::REJECTED;
        }

        $lead->update([
            'status' => $targetStatus,
            'validated_by' => $admin->id,
            'validated_at' => now(),
            'rejection_reason' => $reason,
        ]);

        return $lead->refresh();
    }
}

