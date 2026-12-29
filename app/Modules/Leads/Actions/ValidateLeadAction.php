<?php

declare(strict_types=1);

namespace App\Modules\Leads\Actions;

use App\Core\Enums\LeadStatusEnum;
use App\Models\User;
use App\Modules\Leads\Events\LeadValidated;
use App\Modules\Leads\Models\Lead;
use Illuminate\Auth\Access\AuthorizationException;

final class ValidateLeadAction
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $admin, Lead $lead): Lead
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Solo un administrador puede validar un lead.');
        }

        if ($lead->status === LeadStatusEnum::VALIDATED) {
            return $lead;
        }

        $lead->update([
            'status' => LeadStatusEnum::VALIDATED,
            'validated_by' => $admin->id,
            'validated_at' => now(),
            'rejection_reason' => null,
        ]);

        $lead->refresh();

        LeadValidated::dispatch($lead->toValidatedEventData());

        return $lead;
    }
}

