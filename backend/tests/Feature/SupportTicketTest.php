<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $role): static
    {
        return $this->actingAs(User::where('email', "{$role}@example.com")->firstOrFail());
    }

    private function open(string $role = 'student', string $subject = 'Cannot register'): int
    {
        return $this->as($role)->postJson('/api/v1/tickets', ['subject' => $subject, 'category' => 'registration', 'body' => 'Please help'])
            ->assertCreated()->assertJsonPath('data.status', 'open')->assertJsonPath('data.messages.0.body', 'Please help')->json('data.id');
    }

    public function test_conversation_between_student_and_admin(): void
    {
        $id = $this->open();

        $this->as('admin')->getJson('/api/v1/admin/tickets')->assertOk()->assertJsonPath('data.0.user.name', 'Demo Student');
        $this->postJson("/api/v1/admin/tickets/$id/messages", ['body' => 'Try again now'])->assertCreated()
            ->assertJsonPath('data.messages.1.from_requester', false)->assertJsonPath('data.status', 'open');
        $this->putJson("/api/v1/admin/tickets/$id/status", ['status' => 'in-progress'])->assertOk()->assertJsonPath('data.status', 'in-progress');
        $this->assertDatabaseHas('audit_logs', ['action' => 'support_ticket.status_changed', 'auditable_id' => $id]);

        // A reply keeps "in progress" but opens a closed ticket.
        $this->as('student')->postJson("/api/v1/tickets/$id/messages", ['body' => 'Same problem'])->assertCreated()->assertJsonPath('data.status', 'in-progress');
        $this->as('admin')->putJson("/api/v1/admin/tickets/$id/status", ['status' => 'closed'])->assertOk();
        $this->as('student')->postJson("/api/v1/tickets/$id/messages", ['body' => 'Still broken'])->assertJsonPath('data.status', 'open')
            ->assertJsonCount(4, 'data.messages')->assertJsonPath('data.messages.3.from_requester', true);
    }

    public function test_input_is_checked(): void
    {
        $this->as('student')->postJson('/api/v1/tickets', ['category' => 'unknown'])->assertJsonValidationErrors(['subject', 'category', 'body']);
        $id = $this->open();
        $this->postJson("/api/v1/tickets/$id/messages", ['body' => ''])->assertJsonValidationErrors('body');
        $this->as('admin')->putJson("/api/v1/admin/tickets/$id/status", ['status' => 'deleted'])->assertJsonValidationErrors('status');
    }

    public function test_people_see_only_their_own_tickets(): void
    {
        $id = $this->open('student');
        $this->open('lecturer', 'Wrong class list');

        $this->getJson('/api/v1/tickets')->assertJsonCount(1, 'data')->assertJsonPath('data.0.subject', 'Wrong class list');
        $this->getJson("/api/v1/tickets/$id")->assertNotFound();
        $this->postJson("/api/v1/tickets/$id/messages", ['body' => 'x'])->assertNotFound();

        foreach (['student', 'lecturer', 'registrar', 'academic-officer', 'finance-officer'] as $role) {
            $this->as($role)->getJson("/api/v1/admin/tickets/$id")->assertForbidden();
            $this->postJson("/api/v1/admin/tickets/$id/messages", ['body' => 'x'])->assertForbidden();
            $this->putJson("/api/v1/admin/tickets/$id/status", ['status' => 'closed'])->assertForbidden();
        }
        $this->as('registrar')->getJson('/api/v1/tickets')->assertForbidden();
        $this->assertSame(1, SupportTicket::findOrFail($id)->messages()->count());
    }

    public function test_admin_searches_and_filters_with_latest_activity_first(): void
    {
        $first = $this->open('student');
        $this->travel(1)->minutes();
        $second = $this->open('lecturer', 'Wrong class list');
        $this->travel(1)->minutes();
        $this->as('student')->postJson("/api/v1/tickets/$first/messages", ['body' => 'More'])->assertCreated();

        $this->as('super-admin');
        $this->assertSame([$first, $second], $this->getJson('/api/v1/admin/tickets')->json('data.*.id'));
        $this->assertSame([$second], $this->getJson('/api/v1/admin/tickets?search=Demo Lecturer')->json('data.*.id'));
        $this->putJson("/api/v1/admin/tickets/$second/status", ['status' => 'closed'])->assertOk();
        $this->assertSame([$first], $this->getJson('/api/v1/admin/tickets?status=open')->json('data.*.id'));
        $this->getJson('/api/v1/admin/dashboard')->assertJsonPath('data.open_tickets', 1);
    }
}
