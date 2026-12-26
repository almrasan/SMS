<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ClassSection;
use App\Models\CourseResult;
use App\Models\FeeStructure;
use App\Models\GradeScale;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardChartTest extends TestCase
{
    use RefreshDatabase;

    private const PEOPLE = ['students_by_programme', 'applications_by_month'];

    private const TEACHING = ['teaching_semester', 'attendance', 'grades', 'results_progress', 'fullest_classes'];

    protected function setUp(): void
    {
        parent::setUp();
        // The last day of a long month: month arithmetic must not skip shorter ones.
        $this->travelTo('2026-10-31 10:00');
        $this->seed(DatabaseSeeder::class);
    }

    private function charts(string $role = 'admin'): TestResponse
    {
        return $this->actingAs(User::where('email', "{$role}@example.com")->firstOrFail())->getJson('/api/v1/admin/dashboard/charts');
    }

    /**
     * @param  array<int, string>  $charts
     */
    #[DataProvider('access')]
    public function test_each_role_gets_only_its_own_charts(string $role, array $charts): void
    {
        $this->assertSame($charts, array_keys($this->charts($role)->assertOk()->json('data')));
    }

    /**
     * @return array<string, array{string, array<int, string>}>
     */
    public static function access(): array
    {
        return [
            'admin' => ['admin', [...self::PEOPLE, ...self::TEACHING, 'fees_by_month', 'recent_activity']],
            'registrar' => ['registrar', self::PEOPLE],
            'academic officer' => ['academic-officer', self::TEACHING],
            'finance officer' => ['finance-officer', ['fees_by_month']],
        ];
    }

    public function test_portal_users_are_refused(): void
    {
        $this->charts('lecturer')->assertForbidden();
        $this->charts('student')->assertForbidden();
    }

    public function test_teaching_figures(): void
    {
        $student = Student::firstOrFail();
        foreach (['CS101' => ['A', '4.00', now()], 'CS102' => ['F', '0.00', null]] as $code => [$grade, $point, $published]) {
            $section = ClassSection::whereRelation('subject', 'code', $code)->with('subject')->firstOrFail();
            $section->enrolments()->create(['student_id' => $student->id]);
            CourseResult::create([
                'student_id' => $student->id, 'class_section_id' => $section->id, 'grade_scale_id' => GradeScale::firstOrFail()->id,
                'credits' => 3, 'percent' => 50, 'grade' => $grade, 'grade_point' => $point, 'published_at' => $published,
            ]);
            $section->sessions()->create(['held_on' => today(), 'starts_at' => '09:00'])
                ->attendanceRecords()->create(['student_id' => $student->id, 'status' => $published ? 'present' : 'absent']);
        }
        $section->forceFill(['results_status' => 'submitted'])->save();

        $data = $this->charts()->json('data');
        $this->assertSame([1, 0, 0, 1], array_column($data['attendance'], 'value'));
        $this->assertSame([['label' => 'A', 'students' => 1]], $data['grades']);
        $this->assertSame([2, 1, 0, 0], array_column($data['results_progress'], 'value'));
        $this->assertSame([1, 1, 0], array_column($data['fullest_classes'], 'value'));
        $this->assertSame([['label' => 'BSc in Software Engineering', 'value' => 1]], $data['students_by_programme']);

        // Nothing fails before the first semester starts.
        Semester::query()->update(['starts_on' => '2027-01-01']);
        $this->charts()->assertOk()->assertJsonPath('data.teaching_semester', null)->assertJsonPath('data.fullest_classes', []);
    }

    public function test_fees_by_month_leave_out_cancelled_invoices_and_reversed_payments(): void
    {
        $fee = FeeStructure::create(['name' => 'Tuition', 'category' => 'tuition', 'amount' => '100.10', 'programme_id' => Programme::firstOrFail()->id]);
        $invoice = fn (string $number) => StudentInvoice::create([
            'invoice_number' => $number, 'student_id' => Student::firstOrFail()->id, 'fee_structure_id' => $fee->id,
            'semester_id' => Semester::firstOrFail()->id, 'description' => 'Tuition', 'amount' => '100.10', 'due_on' => today(),
        ]);
        $first = $invoice('A');
        $invoice('B')->forceFill(['status' => 'cancelled'])->save();
        $pay = fn (string $receipt, string $date) => $first->payments()->create([
            'receipt_number' => $receipt, 'amount' => '20.05', 'method' => 'cash', 'paid_on' => $date, 'recorded_by' => User::firstOrFail()->id,
        ]);
        $pay('1', '2026-09-30');
        $pay('2', '2026-10-01');
        $pay('3', '2026-10-31');
        $pay('4', '2026-10-31')->forceFill(['reversed_at' => now()])->save();

        $months = $this->charts()->json('data.fees_by_month');
        $this->assertSame(['May 2026', 'Jun 2026', 'Jul 2026', 'Aug 2026', 'Sep 2026', 'Oct 2026'], array_column($months, 'label'));
        $this->assertSame(['20.05', '40.10'], array_column(array_slice($months, 4), 'collected'));
        $this->assertSame(['0.00', '100.10'], array_column(array_slice($months, 4), 'invoiced'));
    }

    public function test_recent_activity_leaves_out_sign_ins(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        AuditLog::record('user.password_reset', $admin, $admin);
        AuditLog::record('auth.login', $admin, $admin);
        $this->charts()->assertJsonCount(1, 'data.recent_activity')->assertJsonPath('data.recent_activity.0.action', 'User password reset');
    }
}
