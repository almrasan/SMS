<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = User::where('email', 'student@example.com')->firstOrFail();
        Notification::fake();
    }

    private function requestToken(): string
    {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $this->user->email])->assertOk();
        $token = '';
        Notification::assertSentTo($this->user, ResetPassword::class, function (ResetPassword $mail) use (&$token) {
            $token = $mail->token;
            $this->assertStringStartsWith(config('app.frontend_url').'/reset-password?', $mail->toMail($this->user)->actionUrl);

            return true;
        });

        return $token;
    }

    /**
     * @return array<string, string>
     */
    private function payload(string $token, string $password = 'Brand0New'): array
    {
        return ['token' => $token, 'email' => $this->user->email, 'password' => $password, 'password_confirmation' => $password];
    }

    public function test_link_changes_the_password_once(): void
    {
        $token = $this->requestToken();
        $this->postJson('/api/v1/auth/reset-password', $this->payload($token, 'short'))->assertJsonValidationErrors('password');
        $this->postJson('/api/v1/auth/reset-password', $this->payload($token))->assertOk();
        $this->assertTrue(Hash::check('Brand0New', $this->user->refresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.password_reset', 'user_id' => $this->user->id]);

        $this->postJson('/api/v1/auth/reset-password', $this->payload($token, 'Another1Pass'))->assertJsonValidationErrors('token');
    }

    public function test_unknown_and_inactive_accounts_get_the_same_answer_but_no_email(): void
    {
        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'admin@example.com'])->assertOk()->json();
        $this->user->forceFill(['is_active' => false])->save();

        foreach (['nobody@example.com', $this->user->email] as $email) {
            $this->assertSame($known, $this->postJson('/api/v1/auth/forgot-password', ['email' => $email])->assertOk()->json());
        }
        Notification::assertCount(1);
    }

    public function test_expired_link_is_refused(): void
    {
        $token = $this->requestToken();
        $this->travel(61)->minutes();
        $this->postJson('/api/v1/auth/reset-password', $this->payload($token))->assertJsonValidationErrors('token');
    }

    public function test_changing_the_password_another_way_cancels_the_link(): void
    {
        $token = $this->requestToken();
        $this->user->update(['password' => 'Changed1Elsewhere']);
        $this->postJson('/api/v1/auth/reset-password', $this->payload($token))->assertJsonValidationErrors('token');
    }

    public function test_reset_ends_existing_sessions(): void
    {
        $this->app['db']->table('sessions')->insert(['id' => 'old', 'user_id' => $this->user->id, 'payload' => '', 'last_activity' => time()]);
        $this->postJson('/api/v1/auth/reset-password', $this->payload($this->requestToken()))->assertOk();
        $this->assertDatabaseMissing('sessions', ['id' => 'old']);
    }

    public function test_requests_are_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => "a$i@example.com"])->assertOk();
        }
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'b@example.com'])->assertTooManyRequests();
    }
}
