<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StaffRoleTest extends TestCase
{
    use RefreshDatabase;

    private const LISTS = [
        'faculties', 'departments', 'programmes', 'subjects', 'curriculums', 'curriculum-subjects', 'academic-years', 'semesters',
        'lecturers', 'students', 'admissions', 'class-sections', 'grade-scales', 'announcements', 'users', 'audit-logs', 'tickets',
        'fee-structures', 'invoices', 'lecturer-qualifications',
    ];

    private const REPORTS = [
        'students', 'admissions', 'class-lists', 'attendance', 'assignments', 'lecturers', 'assessments', 'performance', 'results', 'gpa',
        'fees', 'outstanding', 'payments', 'tickets', 'users', 'audit',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@example.com")->firstOrFail();
    }

    private function as(string $role): static
    {
        return $this->actingAs($this->user($role));
    }

    /**
     * @param  array<int, string>  $lists
     * @param  array<int, string>  $reports
     * @param  array<int, string>  $figures
     */
    #[DataProvider('access')]
    public function test_each_role_opens_only_its_own_areas(string $role, array $lists, array $reports, array $figures): void
    {
        $this->as($role);
        foreach (self::LISTS as $list) {
            $this->assertSame(in_array($list, $lists) ? 200 : 403, $this->getJson("/api/v1/admin/$list")->status(), "$role: $list");
        }

        $this->assertSame($reports, $this->getJson('/api/v1/admin/reports')->assertOk()->json('data.*.key'));
        foreach (self::REPORTS as $report) {
            $status = in_array($report, $reports) ? 200 : 403;
            $this->assertSame($status, $this->getJson("/api/v1/admin/reports/$report")->status(), "$role: $report report");
            if ($status === 403) {
                $this->getJson("/api/v1/admin/reports/$report/export?format=xlsx")->assertForbidden();
            }
        }

        $this->assertSame(['semester', ...$figures], array_keys($this->getJson('/api/v1/admin/dashboard')->assertOk()->json('data')));
    }

    /**
     * @return array<string, array{string, array<int, string>, array<int, string>, array<int, string>}>
     */
    public static function access(): array
    {
        $people = ['pending_admissions', 'students'];
        $academic = ['submitted_results', 'lecturers', 'programmes'];

        return [
            'super admin' => ['super-admin', self::LISTS, self::REPORTS, [...$people, ...$academic, 'open_tickets', 'outstanding_fees', 'overdue_invoices']],
            'admin' => ['admin', self::LISTS, self::REPORTS, [...$people, ...$academic, 'open_tickets', 'outstanding_fees', 'overdue_invoices']],
            'registrar' => ['registrar', ['departments', 'programmes', 'academic-years', 'students', 'admissions'], ['students', 'admissions'], $people],
            'academic officer' => [
                'academic-officer',
                ['faculties', 'departments', 'programmes', 'subjects', 'curriculums', 'curriculum-subjects', 'academic-years', 'semesters', 'lecturers', 'lecturer-qualifications', 'class-sections', 'grade-scales'],
                ['class-lists', 'attendance', 'assignments', 'lecturers', 'assessments', 'performance', 'results', 'gpa'],
                $academic,
            ],
            'finance officer' => ['finance-officer', ['programmes', 'semesters', 'fee-structures', 'invoices'], ['fees', 'outstanding', 'payments'], ['outstanding_fees', 'overdue_invoices']],
        ];
    }

    public function test_changes_outside_a_role_are_blocked(): void
    {
        // 403 comes before validation, so empty requests are enough. 422 proves access.
        $this->as('registrar')->postJson('/api/v1/admin/admissions')->assertUnprocessable();
        foreach (['departments', 'programmes', 'academic-years', 'lecturers', 'users', 'announcements', 'grade-scales/1/approve', 'class-sections/1/results/approve', 'class-sections/1/results/publish'] as $url) {
            $this->postJson("/api/v1/admin/$url")->assertForbidden();
        }
        $this->deleteJson('/api/v1/admin/programmes/1')->assertForbidden();

        $this->as('academic-officer')->postJson('/api/v1/admin/programmes')->assertUnprocessable();
        foreach (['admissions', 'admissions/1/approve', 'admissions/1/reject', 'lecturers', 'users', 'announcements'] as $url) {
            $this->postJson("/api/v1/admin/$url")->assertForbidden();
        }
        $this->putJson('/api/v1/admin/students/1')->assertForbidden();
        $this->putJson('/api/v1/admin/lecturers/1')->assertForbidden();
    }

    public function test_super_admin_creates_staff_and_changes_their_role(): void
    {
        $data = ['name' => 'Kamala Silva', 'email' => 'kamala@example.com', 'role' => 'registrar'];
        $id = $this->as('super-admin')->postJson('/api/v1/admin/users', $data)->assertCreated()
            ->assertJsonPath('data.roles.0.name', 'registrar')->assertJsonMissingPath('data.password')->json('data.id');
        $this->postJson('/api/v1/admin/users', $data)->assertJsonValidationErrors('email');
        $this->postJson('/api/v1/admin/users', ['role' => 'student'] + $data)->assertJsonValidationErrors('role');

        $this->putJson("/api/v1/admin/users/$id", ['role' => 'academic-officer'] + $data)->assertOk();
        $this->assertSame(['academic-officer'], User::findOrFail($id)->getRoleNames()->all());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created', 'auditable_id' => $id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.updated', 'auditable_id' => $id]);

        // Not their own role, and not a lecturer's or student's account.
        $this->putJson('/api/v1/admin/users/'.$this->user('super-admin')->id, $data)->assertConflict();
        $this->putJson('/api/v1/admin/users/'.$this->user('student')->id, $data)->assertConflict();
    }

    public function test_admin_manages_staff_but_not_super_admins(): void
    {
        $data = ['name' => 'Kamala Silva', 'email' => 'kamala@example.com', 'role' => 'admin'];
        $id = $this->as('admin')->postJson('/api/v1/admin/users', $data)->assertCreated()->json('data.id');
        $this->putJson("/api/v1/admin/users/$id", ['role' => 'registrar'] + $data)->assertOk();
        $this->postJson("/api/v1/admin/users/$id/reset-password")->assertOk();
        $this->putJson("/api/v1/admin/users/$id/status", ['is_active' => false])->assertOk();

        // No way to become, create or take over a super admin.
        $this->postJson('/api/v1/admin/users', ['email' => 'b@example.com', 'role' => 'super-admin'] + $data)->assertJsonValidationErrors('role');
        $this->putJson("/api/v1/admin/users/$id", ['role' => 'super-admin'] + $data)->assertJsonValidationErrors('role');
        $this->putJson('/api/v1/admin/users/'.$this->user('admin')->id, ['role' => 'super-admin'] + $data)->assertConflict();
        $super = $this->user('super-admin')->id;
        $this->putJson("/api/v1/admin/users/$super", ['email' => 'b@example.com'] + $data)->assertForbidden();
        $this->putJson("/api/v1/admin/users/$super/status", ['is_active' => false])->assertForbidden();
        $this->postJson("/api/v1/admin/users/$super/reset-password")->assertForbidden();

        $this->as('super-admin')->postJson('/api/v1/admin/users/'.$this->user('admin')->id.'/reset-password')->assertOk();
    }

    public function test_other_staff_cannot_manage_accounts(): void
    {
        $id = $this->user('lecturer')->id;
        foreach (['registrar', 'academic-officer', 'finance-officer'] as $role) {
            $this->as($role)->postJson('/api/v1/admin/users')->assertForbidden();
            $this->putJson("/api/v1/admin/users/$id")->assertForbidden();
            $this->putJson("/api/v1/admin/users/$id/status")->assertForbidden();
            $this->postJson("/api/v1/admin/users/$id/reset-password")->assertForbidden();
        }
    }
}
