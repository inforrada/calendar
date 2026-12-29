<?php

declare(strict_types=1);

namespace App\Policies;

use App\Core\Enums\RoleEnum;
use App\Models\User;

final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([RoleEnum::ADMIN->value, RoleEnum::MANAGER->value]);
    }

    public function view(User $user, User $target): bool
    {
        return $user->id === $target->id
            || $user->hasAnyRole([RoleEnum::ADMIN->value, RoleEnum::MANAGER->value]);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(RoleEnum::ADMIN->value);
    }

    public function update(User $user, User $target): bool
    {
        return $user->id === $target->id || $user->hasRole(RoleEnum::ADMIN->value);
    }

    public function delete(User $user, User $target): bool
    {
        return $user->hasRole(RoleEnum::ADMIN->value) && $user->id !== $target->id;
    }
}

