<?php

namespace Database\Seeders;

use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::all() as $name) {
            Permission::findOrCreate($name);
        }

        foreach (Roles::all() as $name) {
            $role = Role::findOrCreate($name);
            $role->syncPermissions(Permissions::forRole($name));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
