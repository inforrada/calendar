<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Policies;

use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\SalesFunnel\Models\Deal;

final class DealPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('funnel.manage_own')
            || $user->hasAnyRole([RoleEnum::ADMIN->value, RoleEnum::MANAGER->value]);
    }

    public function view(User $user, Deal $deal): bool
    {
        return (int) $deal->owner_user_id === (int) $user->id
            || $user->hasAnyRole([RoleEnum::ADMIN->value, RoleEnum::MANAGER->value]);
    }

    public function create(User $user): bool
    {
        return $user->can('funnel.manage_own');
    }

    public function update(User $user, Deal $deal): bool
    {
        return (int) $deal->owner_user_id === (int) $user->id
            || $user->hasAnyRole([RoleEnum::ADMIN->value, RoleEnum::MANAGER->value]);
    }
}

