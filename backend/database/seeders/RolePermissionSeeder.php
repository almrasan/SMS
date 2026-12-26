<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            ...User::STAFF_ROLES,
            'lecturer' => ['access-lecturer-portal'],
            'student' => ['access-student-portal'],
        ];

        foreach ($roles as $name => $permissions) {
            Role::findOrCreate($name, 'web')->syncPermissions(
                array_map(fn (string $permission) => Permission::findOrCreate($permission, 'web'), $permissions),
            );
        }
    }
}
