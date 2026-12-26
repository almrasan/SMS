<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Staff roles share the admin portal; each permission opens one area of it.
     * After a change here, run: php artisan db:seed --class=RolePermissionSeeder
     */
    public const STAFF_ROLES = [
        'super-admin' => ['access-admin-portal', 'manage-staff', 'manage-users', 'view-audit-log', 'manage-announcements', 'manage-tickets', 'manage-admissions', 'manage-academics', 'manage-fees'],
        'admin' => ['access-admin-portal', 'manage-staff', 'manage-users', 'view-audit-log', 'manage-announcements', 'manage-tickets', 'manage-admissions', 'manage-academics', 'manage-fees'],
        'registrar' => ['access-admin-portal', 'manage-admissions'],
        'academic-officer' => ['access-admin-portal', 'manage-academics'],
        'finance-officer' => ['access-admin-portal', 'manage-fees'],
    ];

    protected $attributes = ['is_active' => true];

    protected static function booted(): void
    {
        // Any password change cancels reset links that were already emailed.
        static::updated(function (User $user) {
            if ($user->wasChanged('password')) {
                Password::deleteToken($user);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(array_keys(self::STAFF_ROLES));
    }

    public function lecturer(): HasOne
    {
        return $this->hasOne(Lecturer::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }
}
