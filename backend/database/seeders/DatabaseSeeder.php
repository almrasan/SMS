<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        // Demo accounts have a publicly known password: never create them in production.
        if (! app()->environment('local', 'testing')) {
            return;
        }

        foreach ([...array_keys(User::STAFF_ROLES), 'lecturer', 'student'] as $role) {
            User::firstOrCreate(
                ['email' => "{$role}@example.com"],
                ['name' => 'Demo '.Str::headline($role), 'password' => 'password'],
            )->syncRoles($role);
        }

        $this->call(DemoAcademicSeeder::class);
    }
}
