<?php

declare(strict_types=1);

namespace App\Modules\Booking\Policies;

use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Modules\Booking\Models\BookingLink;

final class BookingLinkPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('booking_links.view');
    }

    public function view(User $user, BookingLink $bookingLink): bool
    {
        if ($user->hasAnyRole([RoleEnum::ADMIN->value, RoleEnum::MANAGER->value])) {
            return true;
        }

        return $bookingLink->assignedUsers()->where('users.id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('booking_links.manage');
    }

    public function update(User $user, BookingLink $bookingLink): bool
    {
        return $user->can('booking_links.manage');
    }

    public function delete(User $user, BookingLink $bookingLink): bool
    {
        return $user->can('booking_links.manage');
    }
}

