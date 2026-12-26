<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StudentDocumentTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";

    private Student $student;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->student = Student::firstOrFail();
        $this->url = "/api/v1/admin/students/{$this->student->id}/documents";
    }

    private function as(string $role): static
    {
        return $this->actingAs(User::where('email', "{$role}@example.com")->firstOrFail());
    }

    /** A real file: Laravel's fake uploads guess the type from the name, which would hide wrong content. */
    private function file(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'sms');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, test: true);
    }

    private function upload(?UploadedFile $file = null, string $type = 'national-id'): TestResponse
    {
        return $this->as('registrar')->post($this->url, [
            'type' => $type, 'file' => $file ?? $this->file('my id.pdf', self::PDF),
        ], ['Accept' => 'application/json']);
    }

    public function test_registrar_uploads_downloads_and_deletes(): void
    {
        $id = $this->upload()->assertCreated()->assertJsonPath('data.original_name', 'my id.pdf')
            ->assertJsonMissingPath('data.path')->json('data.id');
        $path = StudentDocument::findOrFail($id)->path;
        Storage::disk('local')->assertExists($path);
        $this->assertStringNotContainsString('my id', $path);

        $this->getJson($this->url)->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.path');
        $response = $this->get("$this->url/$id/download")->assertOk()->assertDownload('my id.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame(self::PDF, $response->streamedContent());

        $this->deleteJson("$this->url/$id")->assertNoContent();
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('student_documents', 0);
        foreach (['uploaded', 'downloaded', 'deleted'] as $verb) {
            $this->assertDatabaseHas('audit_logs', ['action' => "student_document.$verb", 'auditable_id' => $id]);
        }
    }

    public function test_file_type_and_size_are_checked(): void
    {
        $this->upload($this->file('page.html', '<html><script>1</script></html>'))->assertJsonValidationErrors('file');
        // Right name with the wrong content, then the reverse.
        $this->upload($this->file('fake.pdf', '<?php echo 1;'))->assertJsonValidationErrors('file');
        $this->upload($this->file('real.php', self::PDF))->assertJsonValidationErrors('file');
        $this->upload($this->file('large.pdf', self::PDF.str_repeat(' ', 5121 * 1024)))->assertJsonValidationErrors('file');
        $this->upload(type: 'unknown')->assertJsonValidationErrors('type');

        $this->assertDatabaseCount('student_documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_permitted_people_reach_a_document(): void
    {
        $id = $this->upload()->json('data.id');

        foreach (['academic-officer', 'finance-officer', 'lecturer', 'student'] as $role) {
            $this->as($role)->getJson($this->url)->assertForbidden();
            $this->postJson($this->url)->assertForbidden();
            $this->getJson("$this->url/$id/download")->assertForbidden();
            $this->deleteJson("$this->url/$id")->assertForbidden();
        }

        // The owner can read it, another student cannot.
        $this->as('student')->getJson('/api/v1/student/documents')->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.path');
        $this->get("/api/v1/student/documents/$id/download")->assertOk();

        $user = User::factory()->create();
        $user->assignRole('student');
        $other = Student::create(['user_id' => $user->id, 'student_number' => 'T-1']);
        $this->actingAs($user)->getJson('/api/v1/student/documents')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/student/documents/$id/download")->assertNotFound();

        $this->as('registrar')->getJson("/api/v1/admin/students/{$other->id}/documents/$id/download")->assertNotFound();
        $this->deleteJson("/api/v1/admin/students/{$other->id}/documents/$id")->assertNotFound();
    }

    public function test_signed_out_visitors_get_nothing(): void
    {
        $this->getJson($this->url)->assertUnauthorized();
        $this->getJson('/api/v1/student/documents')->assertUnauthorized();
    }
}
