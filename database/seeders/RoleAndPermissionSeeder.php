<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'users.manage',
            'booking_links.manage',
            'booking_links.view',
            'leads.create',
            'leads.verify',
            'leads.view_own',
            'leads.view_all',
            'leads.validate',
            'leads.reassign',
            'funnel.manage_own',
            'funnel.configure_pipelines',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $admin = Role::findOrCreate(RoleEnum::ADMIN->value, 'web');
        $admin->syncPermissions($permissions);

        $manager = Role::findOrCreate(RoleEnum::MANAGER->value, 'web');
        $manager->syncPermissions([
            'booking_links.manage',
            'booking_links.view',
            'leads.create',
            'leads.verify',
            'leads.view_own',
            'leads.view_all',
            'funnel.manage_own',
            'funnel.configure_pipelines',
        ]);

        $comercial = Role::findOrCreate(RoleEnum::COMERCIAL->value, 'web');
        $comercial->syncPermissions([
            'booking_links.view',
            'leads.create',
            'leads.verify',
            'leads.view_own',
            'funnel.manage_own',
        ]);
    }
}

