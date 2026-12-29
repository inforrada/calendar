<?php

declare(strict_types=1);

namespace App\Modules\Leads\Policies;

use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Leads\Models\Lead;

final class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('leads.view_own') || $user->can('leads.view_all');
    }

    public function view(User $user, Lead $lead): bool
    {
        return (int) $lead->owner_user_id === (int) $user->id
            || $user->hasAnyRole([RoleEnum::ADMIN->value, RoleEnum::MANAGER->value]);
    }

    public function create(User $user): bool
    {
        return $user->can('leads.create');
    }

    public function update(User $user, Lead $lead): bool
    {
        return (int) $lead->owner_user_id === (int) $user->id
            || $user->hasRole(RoleEnum::ADMIN->value);
    }

    public function validate(User $user, Lead $lead): bool
    {
        return $user->hasRole(RoleEnum::ADMIN->value);
    }

    public function reassign(User $user, Lead $lead): bool
    {
        return $user->hasRole(RoleEnum::ADMIN->value);
    }
}

