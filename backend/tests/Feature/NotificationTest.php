<?php

namespace Tests\Feature;

use App\Models\ClassSection;
use App\Models\GradeScale;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\User;
use App\Services\ResultService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@example.com")->firstOrFail();
    }

    /**
     * @return array<int, string>
     */
    private function titles(string $role): array
    {
        return $this->user($role)->notifications()->get()->pluck('data.title')->sort()->values()->all();
    }

    public function test_class_work_and_results_reach_the_right_people(): void
    {
        $section = ClassSection::whereRelation('subject', 'code', 'CS101')->firstOrFail();
        $student = Student::firstOrFail();
        $section->enrolments()->create(['student_id' => $student->id]);
        $url = "/api/v1/lecturer/classes/{$section->id}/assignments";
        $data = ['title' => 'Essay', 'due_at' => now()->addDay()->format('Y-m-d\TH:i')];

        $id = $this->actingAs($this->user('lecturer'))->postJson($url, $data)->assertCreated()->json('data.id');
        $this->putJson("$url/$id", ['title' => 'Essay 1'] + $data)->assertOk(); // A new title alone is not news.
        $this->putJson("$url/$id", ['due_at' => now()->addDays(2)->format('Y-m-d\TH:i')] + $data)->assertOk();
        $this->assertSame(['Due date changed in CS101: Essay', 'New assignment in CS101: Essay'], $this->titles('student'));

        $section->assessments()->create(['name' => 'Exam', 'weight' => 100, 'max_marks' => 100])->marks()->create(['student_id' => $student->id, 'marks' => 80]);
        GradeScale::firstOrFail()->forceFill(['is_active' => true, 'approved_at' => now()])->save();
        $results = app(ResultService::class);
        $results->submit($section, $this->user('lecturer'));
        $results->returnToLecturer($section, $this->user('admin'), 'Check');
        $results->submit($section, $this->user('lecturer'));
        $results->approve($section, $this->user('admin'));
        $this->assertCount(2, $this->titles('student'));
        $results->publish($section, $this->user('admin'));

        $this->assertContains('Results published: CS101', $this->titles('student'));
        $this->assertSame(['Results approved: CS101 (A)', 'Results published: CS101 (A)', 'Results returned for correction: CS101 (A)'], $this->titles('lecturer'));
        $this->assertCount(2, $this->titles('academic-officer'));
        $this->assertSame([], $this->titles('registrar'));
        $this->assertSame([], $this->titles('finance-officer'));
    }

    public function test_ticket_notifications_skip_the_author_and_inactive_accounts(): void
    {
        $this->user('super-admin')->forceFill(['is_active' => false])->save();
        $id = $this->actingAs($this->user('lecturer'))->postJson('/api/v1/tickets', ['subject' => 'Help', 'category' => 'other', 'body' => 'x'])->json('data.id');
        $this->actingAs($this->user('admin'))->postJson("/api/v1/admin/tickets/$id/messages", ['body' => 'y'])->assertCreated();

        $this->assertSame(['New ticket: Help'], $this->titles('admin'));
        $this->assertSame([], $this->titles('super-admin'));
        $this->assertSame("/lecturer/support/$id", $this->user('lecturer')->notifications()->sole()->data['url']);
    }

    public function test_people_read_only_their_own(): void
    {
        $this->actingAs($this->user('student'))->postJson('/api/v1/tickets', ['subject' => 'One', 'category' => 'other', 'body' => 'x'])->assertCreated();
        $this->postJson('/api/v1/tickets', ['subject' => 'Two', 'category' => 'other', 'body' => 'x'])->assertCreated();
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('unread', 0);

        $id = $this->actingAs($this->user('admin'))->getJson('/api/v1/notifications')->assertJsonPath('unread', 2)->assertJsonCount(2, 'data')->json('data.0.id');
        $this->actingAs($this->user('student'))->postJson('/api/v1/notifications/read', ['id' => $id])->assertNoContent();
        $this->actingAs($this->user('admin'))->getJson('/api/v1/notifications')->assertJsonPath('unread', 2);
        $this->postJson('/api/v1/notifications/read', ['id' => $id])->assertNoContent();
        $this->getJson('/api/v1/notifications')->assertJsonPath('unread', 1);
        $this->postJson('/api/v1/notifications/read')->assertNoContent();
        $this->getJson('/api/v1/notifications')->assertJsonPath('unread', 0);
        $this->assertSame(2, $this->user('super-admin')->unreadNotifications()->count());
    }

    public function test_lecturer_qualifications(): void
    {
        $data = ['lecturer_id' => Lecturer::firstOrFail()->id, 'title' => 'MSc', 'institution' => 'Colombo', 'year' => 2015];
        $this->actingAs($this->user('admin'))->postJson('/api/v1/admin/lecturer-qualifications', $data)->assertCreated();
        $this->postJson('/api/v1/admin/lecturer-qualifications', ['year' => 2999] + $data)->assertJsonValidationErrors('year');
        $this->actingAs($this->user('academic-officer'))->getJson("/api/v1/admin/lecturer-qualifications?lecturer_id={$data['lecturer_id']}")->assertJsonCount(1, 'data');
        $this->postJson('/api/v1/admin/lecturer-qualifications', $data)->assertForbidden();
    }
}
