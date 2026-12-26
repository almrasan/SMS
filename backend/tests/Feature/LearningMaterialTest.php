<?php

namespace Tests\Feature;

use App\Models\ClassSection;
use App\Models\LearningMaterial;
use App\Models\Lecturer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

class LearningMaterialTest extends TestCase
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
        $this->section = ClassSection::whereRelation('subject', 'code', 'CS101')->firstOrFail();
        $this->url = "/api/v1/lecturer/classes/{$this->section->id}/materials";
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

    private function office(string $part): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sms');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        foreach (['[Content_Types].xml', '_rels/.rels', $part] as $name) {
            $zip->addFromString($name, '<?xml version="1.0"?><x/>');
        }
        $zip->close();
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    private function upload(?UploadedFile $file = null): TestResponse
    {
        return $this->as('lecturer')->post($this->url, [
            'title' => 'Week 1', 'file' => $file ?? $this->file('week1.pdf', self::PDF),
        ], ['Accept' => 'application/json']);
    }

    public function test_lecturer_uploads_and_deletes(): void
    {
        $id = $this->upload()->assertCreated()->assertJsonPath('data.title', 'Week 1')->assertJsonMissingPath('data.path')->json('data.id');
        $path = LearningMaterial::findOrFail($id)->path;
        Storage::disk('local')->assertExists($path);
        $this->getJson($this->url)->assertOk()->assertJsonCount(1, 'data');
        $this->get("$this->url/$id/download")->assertOk()->assertDownload('week1.pdf');

        $this->deleteJson("$this->url/$id")->assertNoContent();
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'learning_material.uploaded', 'auditable_id' => $id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'learning_material.deleted', 'auditable_id' => $id]);
    }

    public function test_office_files_are_accepted_and_other_types_refused(): void
    {
        foreach (['notes.docx' => 'word/document.xml', 'slides.pptx' => 'ppt/presentation.xml', 'data.xlsx' => 'xl/workbook.xml'] as $name => $part) {
            $this->upload($this->file($name, $this->office($part)))->assertCreated();
        }
        $this->upload($this->file('page.html', '<html></html>'))->assertJsonValidationErrors('file');
        $this->upload($this->file('fake.docx', '<?php echo 1;'))->assertJsonValidationErrors('file');
        $this->upload($this->file('large.pdf', self::PDF.str_repeat(' ', 20481 * 1024)))->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('learning_materials', 3);
    }

    public function test_only_registered_students_can_download(): void
    {
        $id = $this->upload()->json('data.id');
        $download = "/api/v1/student/materials/$id/download";

        $this->as('student')->getJson('/api/v1/student/materials')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($download)->assertNotFound();

        $enrolment = $this->postJson('/api/v1/student/registrations', ['class_section_id' => $this->section->id])->assertCreated()->json('data.id');
        $this->getJson('/api/v1/student/materials')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.materials.0.title', 'Week 1')->assertJsonMissingPath('data.0.materials.0.path');
        $this->get($download)->assertOk()->assertDownload('week1.pdf');

        $this->deleteJson("/api/v1/student/registrations/$enrolment")->assertNoContent();
        $this->getJson('/api/v1/student/materials')->assertJsonCount(0, 'data');
        $this->getJson($download)->assertNotFound();
    }

    public function test_other_lecturers_and_roles_are_blocked(): void
    {
        $id = $this->upload()->json('data.id');

        $user = User::factory()->create();
        $user->assignRole('lecturer');
        Lecturer::create(['user_id' => $user->id, 'department_id' => Lecturer::firstOrFail()->department_id, 'staff_number' => 'T-1']);
        $this->actingAs($user);
        $this->getJson($this->url)->assertNotFound();
        $this->postJson($this->url)->assertNotFound();
        $this->getJson("$this->url/$id/download")->assertNotFound();
        $this->deleteJson("$this->url/$id")->assertNotFound();

        foreach (['student', 'admin'] as $role) {
            $this->as($role)->getJson($this->url)->assertForbidden();
            $this->postJson($this->url)->assertForbidden();
            $this->deleteJson("$this->url/$id")->assertForbidden();
        }
    }
}
