<?php

namespace Tests\Feature;

use App\Models\ClassSection;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SampleDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_data_is_consistent_and_added_only_once(): void
    {
        $this->travelTo('2026-10-31 10:00');
        $this->seed(DatabaseSeeder::class);
        $before = DB::table('users')->orderBy('id')->get();
        $this->seed(SampleDataSeeder::class);

        $this->assertEquals($before, DB::table('users')->orderBy('id')->limit($before->count())->get(), 'Existing accounts were changed.');
        $this->assertSame(37, Student::count());

        foreach (StudentInvoice::with('payments')->get() as $invoice) {
            $this->assertSame($invoice->paid_amount, bcadd('0', (string) $invoice->payments->sum('amount'), 2));
            $this->assertTrue($invoice->payments->every(fn ($payment) => $payment->paid_on->lte(today())));
        }
        foreach (ClassSection::withCount('registrations', 'courseResults')->where('code', 'S')->get() as $section) {
            $this->assertLessThanOrEqual($section->capacity, $section->registrations_count);
            $this->assertSame(in_array($section->results_status, ['approved', 'published']) ? $section->registrations_count : 0, $section->course_results_count);
        }

        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail());
        foreach (array_diff(array_keys(ReportService::REPORTS), ['audit']) as $report) {
            $this->assertGreaterThan(0, $this->getJson("/api/v1/admin/reports/$report")->assertOk()->json('data.total'), $report);
        }
        $charts = $this->getJson('/api/v1/admin/dashboard/charts')->json('data');
        foreach (['applications_by_month' => 'applications', 'fees_by_month' => 'invoiced', 'grades' => 'students'] as $chart => $value) {
            $this->assertNotContains(0, array_map('intval', array_column($charts[$chart], $value)), $chart);
        }

        $counts = fn () => array_map(fn ($table) => DB::table($table)->count(), ['users', 'students', 'payments', 'attendance_records', 'fee_structures']);
        $first = $counts();
        $this->seed(SampleDataSeeder::class);
        $this->assertSame($first, $counts());
    }

    public function test_it_never_runs_in_production(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->app->detectEnvironment(fn () => 'production');
        app(SampleDataSeeder::class)->run();
        $this->assertSame(1, Student::count());
    }
}
