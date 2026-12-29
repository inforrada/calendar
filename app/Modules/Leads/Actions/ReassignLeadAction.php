<?php

declare(strict_types=1);

namespace App\Modules\Leads\Actions;

use App\Models\User;
use App\Modules\Leads\Models\Lead;
use Illuminate\Auth\Access\AuthorizationException;

final class ReassignLeadAction
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $admin, Lead $lead, User $newOwner): Lead
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Solo un administrador puede reasignar la propiedad de un lead.');
        }

        $lead->update([
            'owner_user_id' => $newOwner->id,
        ]);

        return $lead->refresh();
    }
}

