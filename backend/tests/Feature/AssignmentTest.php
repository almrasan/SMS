<?php

namespace Tests\Feature;

use App\Models\AssignmentSubmission;
use App\Models\ClassSection;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AssignmentTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";

    private ClassSection $section;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(now()->startOfMinute());
        $this->section = ClassSection::whereRelation('subject', 'code', 'CS101')->firstOrFail();
        $this->section->enrolments()->create(['student_id' => Student::firstOrFail()->id]);
        $this->url = "/api/v1/lecturer/classes/{$this->section->id}/assignments";
    }

    private function as(string $role): static
    {
        return $this->actingAs(User::where('email', "{$role}@example.com")->firstOrFail());
    }

    /**
     * @return array<string, string>
     */
    private function data(int $hours = 1): array
    {
        return ['title' => 'Essay', 'instructions' => 'Two pages', 'due_at' => now()->addHours($hours)->format('Y-m-d\TH:i')];
    }

    private function assignment(): int
    {
        return $this->as('lecturer')->postJson($this->url, $this->data())->assertCreated()->json('data.id');
    }

    /** A real file, so its content is checked and not only its name. */
    private function submit(int $id, string $name = 'work.pdf', string $content = self::PDF): TestResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'sms');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $this->post("/api/v1/student/assignments/$id/submission", ['file' => new UploadedFile($path, $name, test: true)], ['Accept' => 'application/json']);
    }

    /** A signed-in student who has a record but is not in the class. */
    private function otherStudent(): static
    {
        $user = User::factory()->create();
        $user->assignRole('student');
        Student::create(['user_id' => $user->id, 'student_number' => 'T-1']);

        return $this->actingAs($user);
    }

    public function test_lecturer_manages_assignments(): void
    {
        $this->as('lecturer')->postJson($this->url, $this->data(-1))->assertJsonValidationErrors(['due_at' => 'The due date must be in the future.']);
        $id = $this->assignment();
        $this->getJson($this->url)->assertOk()->assertJsonPath('data.0.due_at', $this->data()['due_at'])->assertJsonPath('data.0.submissions', []);
        $this->putJson("$this->url/$id", ['title' => 'Report'] + $this->data(5))->assertOk()->assertJsonPath('data.due_at', $this->data(5)['due_at']);
        $this->deleteJson("$this->url/$id")->assertNoContent();
        foreach (['created', 'updated', 'deleted'] as $verb) {
            $this->assertDatabaseHas('audit_logs', ['action' => "assignment.$verb", 'auditable_id' => $id]);
        }
    }

    public function test_student_submits_and_replaces_until_the_due_date(): void
    {
        $id = $this->assignment();
        $this->as('student')->getJson('/api/v1/student/assignments')->assertJsonPath('data.0.is_open', true)->assertJsonPath('data.0.submission', null);

        $this->submit($id)->assertCreated()->assertJsonMissingPath('data.path');
        $old = AssignmentSubmission::firstOrFail()->path;
        $this->travelTo(now()->addHour()); // Exactly the due time still counts.
        $this->submit($id, 'final.pdf')->assertCreated();
        $this->assertDatabaseCount('assignment_submissions', 1);
        $submission = AssignmentSubmission::firstOrFail();
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($submission->path);
        $this->assertTrue($submission->updated_at->equalTo(now()));

        $this->travelTo(now()->addMinute());
        $this->submit($id, 'late.pdf')->assertConflict();
        $this->getJson('/api/v1/student/assignments')->assertJsonPath('data.0.is_open', false)
            ->assertJsonPath('data.0.submission.original_name', 'final.pdf')->assertJsonMissingPath('data.0.submission.path');
        $this->get("/api/v1/student/assignments/$id/submission/download")->assertOk()->assertDownload('final.pdf');

        // More time opens it again.
        $this->as('lecturer')->putJson("$this->url/$id", $this->data())->assertOk();
        $this->as('student')->submit($id)->assertCreated();
    }

    public function test_wrong_file_keeps_the_earlier_submission(): void
    {
        $id = $this->assignment();
        $this->as('student')->submit($id)->assertCreated();
        $this->submit($id, 'fake.pdf', '<?php echo 1;')->assertJsonValidationErrors('file');
        $this->submit($id, 'run.exe')->assertJsonValidationErrors('file');
        $this->submit($id, 'large.pdf', self::PDF.str_repeat(' ', 20481 * 1024))->assertJsonValidationErrors('file');
        Storage::disk('local')->assertExists(AssignmentSubmission::firstOrFail()->path);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_lecturer_downloads_work_and_cannot_delete_an_answered_assignment(): void
    {
        $id = $this->assignment();
        $this->as('student')->submit($id)->assertCreated();

        $submission = $this->as('lecturer')->getJson($this->url)->assertJsonCount(1, 'data.0.submissions')
            ->assertJsonMissingPath('data.0.submissions.0.path')->json('data.0.submissions.0.id');
        $this->get("$this->url/$id/submissions/$submission/download")->assertOk()->assertDownload('work.pdf');
        $this->deleteJson("$this->url/$id")->assertConflict();
        $this->assertDatabaseCount('assignment_submissions', 1);
    }

    public function test_other_people_are_blocked(): void
    {
        $id = $this->assignment();
        $this->as('student')->submit($id)->assertCreated();
        $submission = AssignmentSubmission::firstOrFail()->id;
        $download = "$this->url/$id/submissions/$submission/download";

        $this->otherStudent()->getJson('/api/v1/student/assignments')->assertOk()->assertJsonCount(0, 'data');
        $this->submit($id)->assertNotFound();
        $this->getJson("/api/v1/student/assignments/$id/submission/download")->assertNotFound();

        // A classmate sees the assignment but not somebody else's work.
        $this->section->enrolments()->create(['student_id' => Student::where('student_number', 'T-1')->value('id')]);
        $this->getJson('/api/v1/student/assignments')->assertJsonCount(1, 'data')->assertJsonPath('data.0.submission', null);
        $this->getJson("/api/v1/student/assignments/$id/submission/download")->assertNotFound();

        $user = User::factory()->create();
        $user->assignRole('lecturer');
        Lecturer::create(['user_id' => $user->id, 'department_id' => Lecturer::firstOrFail()->department_id, 'staff_number' => 'T-1']);
        $this->actingAs($user)->getJson($this->url)->assertNotFound();
        $this->putJson("$this->url/$id", $this->data())->assertNotFound();
        $this->deleteJson("$this->url/$id")->assertNotFound();
        $this->getJson($download)->assertNotFound();

        foreach (['student', 'admin'] as $role) {
            $this->as($role)->getJson($this->url)->assertForbidden();
            $this->getJson($download)->assertForbidden();
        }
    }
}
