<?php

declare(strict_types=1);

namespace App\Core\Providers;

use App\Core\Enums\RoleEnum;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bindings de contratos transversales entre módulos (app/Core/Contracts)
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);

        Gate::before(static function (User $user, string $ability): ?bool {
            return $user->hasRole(RoleEnum::ADMIN->value) ? true : null;
        });
    }
}

