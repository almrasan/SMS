<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        // Sanctum only starts a session for requests from the frontend's origin.
        config(['sanctum.stateful' => ['localhost:5173']]);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_unauthenticated_requests_return_401(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();
    }

    public function test_user_can_log_in_and_out(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'lecturer@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.roles', ['lecturer'])
            ->assertJsonPath('data.permissions', ['access-lecturer-portal'])
            ->assertJsonMissingPath('data.password');

        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.email', 'lecturer@example.com');
        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.logout']);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'admin@example.com', 'password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest('web');
    }

    public function test_inactive_account_cannot_sign_in_or_keep_using_a_session(): void
    {
        $user = User::where('email', 'admin@example.com')->firstOrFail();
        $user->forceFill(['is_active' => false])->save();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable();
        $this->actingAs($user)->getJson('/api/v1/auth/me')->assertForbidden();
    }

    public function test_login_is_throttled(): void
    {
        $credentials = ['email' => 'admin@example.com', 'password' => 'wrong'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', $credentials)->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/login', $credentials)->assertTooManyRequests();
    }

    #[DataProvider('adminAccess')]
    public function test_only_admins_can_open_the_admin_dashboard(string $role, int $status): void
    {
        $user = User::where('email', "{$role}@example.com")->firstOrFail();

        $this->actingAs($user)->getJson('/api/v1/admin/dashboard')->assertStatus($status);
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function adminAccess(): array
    {
        return ['admin' => ['admin', 200], 'lecturer' => ['lecturer', 403], 'student' => ['student', 403]];
    }
}
