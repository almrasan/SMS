<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\ClassSection;
use App\Models\CourseResult;
use App\Models\Faculty;
use App\Models\GradeScale;
use App\Models\Lecturer;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcademicWorkflowTest extends TestCase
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

    private function section(string $subject): ClassSection
    {
        return ClassSection::whereRelation('subject', 'code', $subject)->firstOrFail();
    }

    private function register(string $subject): void
    {
        $this->as('student')->postJson('/api/v1/student/registrations', ['class_section_id' => $this->section($subject)->id])->assertCreated();
    }

    /** Registers the demo student, enters marks out of 100 and submits. */
    private function submitResults(string $subject, float $marks): ClassSection
    {
        $this->register($subject);
        $section = $this->section($subject);
        $url = "/api/v1/lecturer/classes/{$section->id}";
        $id = $this->as('lecturer')->postJson("$url/assessments", ['name' => 'Exam', 'weight' => 100, 'max_marks' => 100])->assertCreated()->json('data.id');
        $this->putJson("$url/assessments/$id/marks", ['marks' => [['student_id' => Student::firstOrFail()->id, 'marks' => $marks]]])->assertOk();
        $this->postJson("$url/results/submit")->assertOk();

        return $section;
    }

    public function test_every_admin_list_loads_and_is_admin_only(): void
    {
        foreach (['faculties', 'departments', 'programmes', 'subjects', 'curriculums', 'curriculum-subjects', 'academic-years', 'semesters', 'lecturers', 'students', 'admissions', 'class-sections', 'grade-scales', 'announcements', 'users', 'audit-logs'] as $resource) {
            $this->as('admin')->getJson("/api/v1/admin/$resource?search=a")->assertOk()->assertJsonStructure(['data', 'meta' => ['total']]);
            $this->as('lecturer')->getJson("/api/v1/admin/$resource")->assertForbidden();
            $this->as('student')->getJson("/api/v1/admin/$resource")->assertForbidden();
        }
    }

    public function test_crud_validates_and_protects_records_in_use(): void
    {
        $this->as('admin');
        $id = $this->postJson('/api/v1/admin/faculties', ['code' => 'BUS', 'name' => 'Business'])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/admin/faculties', ['code' => 'BUS', 'name' => 'Again'])->assertJsonValidationErrors('code');
        $this->putJson("/api/v1/admin/faculties/$id", ['code' => 'BUS', 'name' => 'Business School'])->assertOk()->assertJsonPath('data.name', 'Business School');
        $this->deleteJson("/api/v1/admin/faculties/$id")->assertNoContent();
        $this->deleteJson('/api/v1/admin/faculties/'.Faculty::firstOrFail()->id)->assertConflict();
        $this->assertDatabaseHas('audit_logs', ['action' => 'faculty.deleted']);
    }

    public function test_dates_are_returned_unshifted(): void
    {
        $this->as('admin')->postJson('/api/v1/admin/academic-years', ['name' => '2030/2031', 'starts_on' => '2030-01-01', 'ends_on' => '2030-12-31'])
            ->assertCreated()->assertJsonPath('data.starts_on', '2030-01-01');
    }

    public function test_prerequisites_cannot_form_a_cycle(): void
    {
        $first = Subject::where('code', 'CS101')->firstOrFail();
        $this->as('admin')->putJson("/api/v1/admin/subjects/{$first->id}", [
            'department_id' => $first->department_id, 'code' => 'CS101', 'name' => 'X', 'credits' => 3,
            'prerequisite_ids' => [Subject::where('code', 'CS201')->value('id')],
        ])->assertJsonValidationErrors('prerequisite_ids');
    }

    public function test_approving_an_admission_creates_one_student(): void
    {
        $admission = $this->as('admin')->postJson('/api/v1/admin/admissions', [
            'programme_id' => Programme::firstOrFail()->id, 'academic_year_id' => AcademicYear::firstOrFail()->id,
            'name' => 'Nimal Perera', 'email' => 'nimal@example.com', 'date_of_birth' => '2005-04-01',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/v1/admin/admissions/$admission/approve")->assertSuccessful()
            ->assertJsonPath('data.student_number', 'HEI-'.now()->year.'-00002');
        $this->postJson("/api/v1/admin/admissions/$admission/approve")->assertConflict();

        $user = User::where('email', 'nimal@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('student'));
        $this->assertSame(1, $user->student->programmeEnrolments()->count());
    }

    public function test_registration_rules(): void
    {
        $post = fn (string $subject) => $this->as('student')->postJson('/api/v1/student/registrations', ['class_section_id' => $this->section($subject)->id]);

        $post('CS201')->assertJsonValidationErrors(['class_section_id' => 'Prerequisite not completed: CS101']);
        $this->register('CS101');
        $post('CS101')->assertJsonValidationErrors(['class_section_id' => 'already registered']);

        $other = Student::create(['user_id' => User::factory()->create()->id, 'student_number' => 'T-1']);
        $section = $this->section('CS102');
        $section->update(['capacity' => 1]);
        $section->enrolments()->create(['student_id' => $other->id]);
        $post('CS102')->assertJsonValidationErrors(['class_section_id' => 'full']);

        Semester::query()->update(['registration_closes_on' => today()->subDay()]);
        $section->update(['capacity' => 5]);
        $post('CS102')->assertJsonValidationErrors(['class_section_id' => 'closed']);
        $this->deleteJson('/api/v1/student/registrations/'.Student::firstOrFail()->subjectEnrolments()->value('id'))->assertUnprocessable();
    }

    public function test_student_can_drop_and_register_again(): void
    {
        $this->register('CS101');
        $this->deleteJson('/api/v1/student/registrations/'.Student::firstOrFail()->subjectEnrolments()->value('id'))->assertNoContent();
        $this->getJson('/api/v1/student/registrations')->assertJsonCount(0, 'data');
        $this->register('CS101');
        $this->getJson('/api/v1/student/registrations')->assertJsonCount(1, 'data');
    }

    public function test_lecturer_cannot_reach_another_lecturers_class(): void
    {
        $user = User::factory()->create();
        $user->assignRole('lecturer');
        Lecturer::create(['user_id' => $user->id, 'department_id' => 1, 'staff_number' => 'LEC-2']);
        $url = '/api/v1/lecturer/classes/'.$this->section('CS101')->id;

        $this->actingAs($user);
        $this->getJson('/api/v1/lecturer/classes')->assertJsonCount(0, 'data');
        $this->getJson($url)->assertNotFound();
        $this->postJson("$url/sessions", ['held_on' => '2026-12-01', 'starts_at' => '09:00'])->assertNotFound();
        $this->postJson("$url/results/submit")->assertNotFound();
    }

    public function test_attendance_is_recorded_once_per_student_and_corrections_are_audited(): void
    {
        $this->register('CS101');
        $url = '/api/v1/lecturer/classes/'.$this->section('CS101')->id;
        $student = Student::firstOrFail()->id;
        $payload = ['held_on' => today()->toDateString(), 'starts_at' => '09:00'];
        $session = $this->as('lecturer')->postJson("$url/sessions", $payload)->assertCreated()->json('data.id');
        $this->postJson("$url/sessions", $payload)->assertJsonValidationErrors('starts_at');

        foreach (['absent', 'present'] as $status) {
            $this->putJson("$url/sessions/$session/attendance", ['records' => [['student_id' => $student, 'status' => $status]]])->assertOk();
        }
        $this->putJson("$url/sessions/$session/attendance", ['records' => [['student_id' => 999, 'status' => 'present']]])->assertUnprocessable();

        $this->assertDatabaseCount('attendance_records', 1);
        $this->assertSame(2, AuditLog::where('action', 'attendance.saved')->count());
        $this->as('student')->getJson('/api/v1/student/attendance')->assertJsonPath('data.0.present', 1)->assertJsonPath('data.0.absent', 0);
    }

    public function test_results_need_complete_marks_and_an_approved_scale_and_stay_hidden_until_published(): void
    {
        $this->register('CS101');
        $url = '/api/v1/lecturer/classes/'.$this->section('CS101')->id;
        $id = $this->as('lecturer')->postJson("$url/assessments", ['name' => 'Coursework', 'weight' => 40, 'max_marks' => 30])->json('data.id');
        $this->postJson("$url/results/submit")->assertJsonValidationErrors(['results' => '100%']);
        $this->postJson("$url/assessments", ['name' => 'Too big', 'weight' => 61, 'max_marks' => 10])->assertJsonValidationErrors('weight');
        $exam = $this->postJson("$url/assessments", ['name' => 'Exam', 'weight' => 60, 'max_marks' => 100])->json('data.id');
        $this->postJson("$url/results/submit")->assertJsonValidationErrors(['results' => 'missing']);

        $student = Student::firstOrFail()->id;
        $this->putJson("$url/assessments/$id/marks", ['marks' => [['student_id' => $student, 'marks' => 31]]])->assertUnprocessable();
        $this->putJson("$url/assessments/$id/marks", ['marks' => [['student_id' => $student, 'marks' => 20]]])->assertOk();
        $this->putJson("$url/assessments/$exam/marks", ['marks' => [['student_id' => $student, 'marks' => 70]]])->assertOk();
        $this->postJson("$url/results/submit")->assertOk();
        $this->putJson("$url/assessments/$exam/marks", ['marks' => [['student_id' => $student, 'marks' => 99]]])->assertConflict();

        $admin = '/api/v1/admin/class-sections/'.$this->section('CS101')->id.'/results';
        $this->as('admin')->postJson("$admin/publish")->assertConflict();
        $this->postJson("$admin/approve")->assertJsonValidationErrors('results');
        $this->postJson('/api/v1/admin/grade-scales/'.GradeScale::firstOrFail()->id.'/approve')->assertOk();
        // 20/30 x 40 + 70/100 x 60 = 68.67
        $this->postJson("$admin/approve")->assertOk()->assertJsonPath('data.0.percent', '68.67')->assertJsonPath('data.0.grade', 'B+');

        $this->as('student')->getJson('/api/v1/student/results')->assertJsonPath('data.cgpa', null)->assertJsonCount(0, 'data.semesters');
        $this->as('admin')->postJson("$admin/publish")->assertOk();
        $this->as('student')->getJson('/api/v1/student/results')->assertJsonPath('data.cgpa', '3.30')->assertJsonPath('data.semesters.0.results.0.grade', 'B+');
    }

    public function test_gpa_is_credit_weighted_and_boundaries_are_inclusive(): void
    {
        $this->as('admin')->postJson('/api/v1/admin/grade-scales/'.GradeScale::firstOrFail()->id.'/approve')->assertOk();
        foreach (['CS101' => 75, 'CS102' => 59.99] as $subject => $marks) {
            $section = $this->submitResults($subject, $marks);
            $this->as('admin')->postJson("/api/v1/admin/class-sections/{$section->id}/results/approve")->assertOk();
            $this->postJson("/api/v1/admin/class-sections/{$section->id}/results/publish")->assertOk();
        }

        $this->assertSame(['A', 'B-'], CourseResult::orderBy('id')->pluck('grade')->all());
        // (3 x 4.0 + 4 x 2.7) / 7 = 3.257
        $this->as('student')->getJson('/api/v1/student/results')->assertJsonPath('data.cgpa', '3.26');
    }

    public function test_admin_can_return_results_for_correction(): void
    {
        $section = $this->submitResults('CS101', 50);
        $this->as('admin')->postJson("/api/v1/admin/class-sections/{$section->id}/results/return", ['reason' => 'Check marks'])->assertOk();
        $this->as('lecturer')->getJson("/api/v1/lecturer/classes/{$section->id}")
            ->assertJsonPath('data.results_status', 'draft')->assertJsonPath('data.results_note', 'Check marks');
    }

    public function test_approved_grade_scale_is_locked(): void
    {
        $url = '/api/v1/admin/grade-scales/'.GradeScale::firstOrFail()->id;
        $this->as('admin')->postJson("$url/approve")->assertOk();
        $this->deleteJson($url)->assertConflict();
        $bands = [['grade' => 'P', 'min_percent' => 50, 'grade_point' => 4], ['grade' => 'F', 'min_percent' => 0, 'grade_point' => 0]];
        $this->putJson($url, ['name' => 'Changed', 'bands' => $bands])->assertConflict();
    }

    public function test_issued_password_works_and_admin_cannot_lock_themselves_out(): void
    {
        $student = User::where('email', 'student@example.com')->firstOrFail();
        $password = $this->as('admin')->postJson("/api/v1/admin/users/{$student->id}/reset-password")->assertOk()->json('data.password');
        $this->assertTrue(Hash::check($password, $student->refresh()->password));

        $admin = User::where('email', 'admin@example.com')->value('id');
        $this->putJson("/api/v1/admin/users/$admin/status", ['is_active' => false])->assertConflict();
    }

    public function test_announcements_reach_only_their_audience(): void
    {
        $this->as('student')->getJson('/api/v1/announcements')->assertJsonCount(1, 'data');
        $this->as('lecturer')->getJson('/api/v1/announcements')->assertJsonCount(0, 'data');
    }
}
