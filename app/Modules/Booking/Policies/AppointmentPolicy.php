<?php

declare(strict_types=1);

namespace App\Modules\Booking\Policies;

use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Booking\Models\Appointment;

final class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $appointment->assigned_user_id === $user->id
            || $user->hasAnyRole([RoleEnum::ADMIN->value, RoleEnum::MANAGER->value]);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $appointment->assigned_user_id === $user->id
            || $user->hasAnyRole([RoleEnum::ADMIN->value, RoleEnum::MANAGER->value]);
    }
}

