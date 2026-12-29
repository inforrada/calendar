<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
        ]);

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@calendar.local'],
            [
                'name' => 'Admin Principal',
                'password' => Hash::make('password'),
                'timezone' => 'Europe/Madrid',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
        $admin->syncRoles([RoleEnum::ADMIN->value]);

        $manager = User::query()->firstOrCreate(
            ['email' => 'manager@calendar.local'],
            [
                'name' => 'Manager Comercial',
                'password' => Hash::make('password'),
                'timezone' => 'Europe/Madrid',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
        $manager->syncRoles([RoleEnum::MANAGER->value]);

        foreach ([1, 2] as $index) {
            $comercial = User::query()->firstOrCreate(
                ['email' => "comercial{$index}@calendar.local"],
                [
                    'name' => "Comercial {$index}",
                    'password' => Hash::make('password'),
                    'timezone' => 'Europe/Madrid',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
            $comercial->syncRoles([RoleEnum::COMERCIAL->value]);
        }
    }
}
