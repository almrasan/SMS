<?php

namespace Tests\Feature;

use App\Models\ClassSection;
use App\Models\CourseResult;
use App\Models\Department;
use App\Models\GradeScale;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Services\ReportExporter;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $student = Student::firstOrFail();
        foreach (['CS101' => ['80.00', 'A', '4.00', now()], 'CS102' => ['58.00', 'B-', '2.70', now()], 'CS201' => ['10.00', 'F', '0.00', null]] as $code => [$percent, $grade, $point, $published]) {
            $section = ClassSection::whereRelation('subject', 'code', $code)->with('subject')->firstOrFail();
            $section->enrolments()->create(['student_id' => $student->id]);
            CourseResult::create([
                'student_id' => $student->id, 'class_section_id' => $section->id, 'grade_scale_id' => GradeScale::firstOrFail()->id,
                'credits' => $section->subject->credits, 'percent' => $percent, 'grade' => $grade, 'grade_point' => $point, 'published_at' => $published,
            ]);
            $section->sessions()->create(['held_on' => today(), 'starts_at' => '09:00'])
                ->attendanceRecords()->create(['student_id' => $student->id, 'status' => 'late']);
        }
        $this->as('admin');
    }

    private function as(string $role): static
    {
        return $this->actingAs(User::where('email', "{$role}@example.com")->firstOrFail());
    }

    public function test_every_report_previews_and_exports(): void
    {
        foreach (array_keys(ReportService::REPORTS) as $key) {
            $this->travel(1)->minutes(); // Downloads are limited per minute.
            $report = $this->getJson("/api/v1/admin/reports/$key")->assertOk()->json('data');
            foreach ($report['rows'] as $row) {
                $this->assertCount(count($report['columns']), $row, $key);
            }
            $this->assertStringStartsWith('%PDF', $this->get("/api/v1/admin/reports/$key/export?format=pdf")->assertOk()->getContent());
            $this->assertStringStartsWith('PK', $this->get("/api/v1/admin/reports/$key/export?format=xlsx")->assertOk()->getFile()->getContent());
        }
        $this->assertDatabaseCount('audit_logs', count(ReportService::REPORTS) * 2);
    }

    public function test_reports_are_admin_only(): void
    {
        foreach (['lecturer', 'student'] as $role) {
            $this->as($role)->getJson('/api/v1/admin/reports/students')->assertForbidden();
            $this->getJson('/api/v1/admin/reports/students/export?format=xlsx')->assertForbidden();
        }
    }

    public function test_figures_use_published_results_only(): void
    {
        $this->getJson('/api/v1/admin/reports/results')->assertJsonPath('data.total', 2);
        // (3 x 4.0 + 4 x 2.7) / 7
        $this->getJson('/api/v1/admin/reports/gpa')->assertJsonPath('data.rows.0.4', '3.26')->assertJsonPath('data.rows.0.5', '3.26');
        $this->getJson('/api/v1/admin/reports/performance')->assertJsonPath('data.total', 2)->assertJsonPath('data.rows.0.3', '80.00');
        $this->getJson('/api/v1/admin/reports/attendance')->assertJsonPath('data.rows.0.6', 1);
    }

    public function test_filters_apply_and_are_validated(): void
    {
        $other = Semester::firstOrFail()->replicate()->fill(['name' => 'Semester 2']);
        $other->save();
        $this->getJson("/api/v1/admin/reports/results?semester_id={$other->id}")->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.filters.Semester', $other->academicYear->name.' · Semester 2');
        $this->getJson('/api/v1/admin/reports/students?student_status=graduated')->assertJsonPath('data.total', 0);
        $this->getJson('/api/v1/admin/reports/students?programme_id=999')->assertUnprocessable();
        $this->getJson('/api/v1/admin/reports/audit?from=2026-02-02&to=2026-02-01')->assertUnprocessable();
        $this->getJson('/api/v1/admin/reports/audit?to=2026-02-01')->assertOk();
        $this->getJson('/api/v1/admin/reports/unknown')->assertNotFound();
    }

    public function test_class_subject_department_and_student_filters(): void
    {
        $total = fn (string $query) => $this->getJson("/api/v1/admin/reports/$query")->assertOk()->json('data.total');
        $section = ClassSection::whereRelation('subject', 'code', 'CS101')->firstOrFail();
        $student = Student::firstOrFail();
        $department = $student->activeEnrolment->programme->department;
        $other = Department::create(['faculty_id' => $department->faculty_id, 'code' => 'X', 'name' => 'Other']);

        foreach (['attendance' => 3, 'class-lists' => 3, 'results' => 2] as $report => $all) {
            $this->assertSame($all, $total($report), $report);
            $this->assertSame(1, $total("$report?class_section_id={$section->id}"), $report);
            $this->assertSame(1, $total("$report?subject_id={$section->subject_id}"), $report);
            $this->assertSame($all, $total("$report?department_id={$department->id}"), $report);
            $this->assertSame(0, $total("$report?department_id={$other->id}"), $report);
        }
        foreach (['attendance' => 3, 'results' => 2, 'gpa' => 1] as $report => $all) {
            $this->assertSame($all, $total("$report?student_number={$student->student_number}"));
            $this->assertSame(0, $total("$report?student_number=%25"));
        }
        foreach (['students', 'gpa', 'lecturers'] as $report) {
            $this->assertSame(1, $total("$report?department_id={$department->id}"), $report);
            $this->assertSame(0, $total("$report?department_id={$other->id}"), $report);
        }
        $this->getJson("/api/v1/admin/reports/attendance?class_section_id={$section->id}")
            ->assertJsonPath('data.filters.Class', 'CS101 '.$section->subject->name.' (A)')->assertJsonPath('data.rows.0.9', '100.00');
    }

    public function test_assessment_report_covers_published_classes_only(): void
    {
        $section = ClassSection::whereRelation('subject', 'code', 'CS101')->firstOrFail();
        $exam = $section->assessments()->create(['name' => 'Final exam', 'weight' => 60, 'max_marks' => 80]);
        $exam->marks()->create(['student_id' => Student::firstOrFail()->id, 'marks' => 50]);
        $second = Student::create(['user_id' => User::factory()->create()->id, 'student_number' => 'T-1']);
        $exam->marks()->create(['student_id' => $second->id, 'marks' => 9]);

        $this->getJson('/api/v1/admin/reports/assessments')->assertJsonPath('data.total', 0);
        $section->forceFill(['results_status' => 'published'])->save();
        // 59 / 160, 50 / 80 and 9 / 80
        $row = $this->getJson('/api/v1/admin/reports/assessments')->assertJsonPath('data.total', 1)->json('data.rows.0');
        $this->assertSame(['Final exam', '60.00', '80.00', 2, '36.88', '62.50', '11.25'], array_slice($row, 2));
    }

    public function test_assignment_lecturer_ticket_and_user_reports(): void
    {
        $section = ClassSection::whereRelation('subject', 'code', 'CS101')->firstOrFail();
        $section->assignments()->create(['title' => 'Essay', 'due_at' => now()->addDay()]);
        $row = $this->getJson('/api/v1/admin/reports/assignments')->json('data.rows.0');
        $this->assertSame([1, 0, 1], array_slice($row, 4));

        $row = $this->getJson('/api/v1/admin/reports/lecturers')->json('data.rows.0');
        $this->assertSame([3, 3], array_slice($row, 6));

        $this->as('student')->postJson('/api/v1/tickets', ['subject' => 'Help', 'category' => 'other', 'body' => 'private words'])->assertCreated();
        $this->as('admin')->getJson('/api/v1/admin/reports/tickets?ticket_status=open')->assertJsonPath('data.total', 1)->assertDontSee('private words');
        $this->getJson('/api/v1/admin/reports/tickets?ticket_status=closed')->assertJsonPath('data.total', 0);

        User::where('email', 'student@example.com')->update(['is_active' => false]);
        $this->getJson('/api/v1/admin/reports/users?account_status=inactive')->assertJsonPath('data.total', 1)->assertJsonPath('data.rows.0.2', 'Student');
    }

    public function test_excel_never_contains_formulas_from_names(): void
    {
        User::where('email', 'student@example.com')->update(['name' => '=1+1']);
        $path = $this->get('/api/v1/admin/reports/students/export?format=xlsx')->getFile()->getPathname();
        $zip = new ZipArchive;
        $zip->open($path);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringNotContainsString('<f>', $sheet);
        $this->assertStringContainsString('=1+1', $sheet.$zip->getFromName('xl/sharedStrings.xml'));
    }

    public function test_long_pdf_is_refused_with_advice(): void
    {
        $this->expectExceptionMessage('too long for PDF');
        app(ReportExporter::class)->pdf(['rows' => collect(array_fill(0, 301, []))], new User, 'x');
    }

    public function test_student_downloads_their_own_result_sheet(): void
    {
        $response = $this->as('student')->get('/api/v1/student/results/pdf')->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->as('lecturer')->getJson('/api/v1/student/results/pdf')->assertForbidden();
    }
}
