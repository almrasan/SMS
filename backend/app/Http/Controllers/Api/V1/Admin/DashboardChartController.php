<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionRecord;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\ClassSection;
use App\Models\CourseResult;
use App\Models\Payment;
use App\Models\ProgrammeEnrolment;
use App\Models\Semester;
use App\Models\StudentInvoice;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Totals for the dashboard charts. Each person gets the charts of their own areas only.
 */
class DashboardChartController extends Controller
{
    private const MONTHS = 6;

    private const PROGRAMMES = 7;

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            ...($user->can('manage-admissions') ? [
                'students_by_programme' => $this->studentsByProgramme(),
                'applications_by_month' => $this->months(fn (CarbonInterface $from, CarbonInterface $to) => [
                    'applications' => $this->during(AdmissionRecord::query(), 'created_at', $from, $to)->count(),
                ]),
            ] : []),
            ...($user->can('manage-academics') ? $this->teaching() : []),
            ...($user->can('manage-fees') ? [
                'fees_by_month' => $this->months(fn (CarbonInterface $from, CarbonInterface $to) => [
                    'invoiced' => $this->money($this->during(StudentInvoice::where('status', '!=', 'cancelled'), 'created_at', $from, $to)),
                    'collected' => $this->money($this->during(Payment::whereNull('reversed_at'), 'paid_on', $from, $to)),
                ]),
            ] : []),
            ...($user->can('view-audit-log') ? [
                'recent_activity' => AuditLog::with('user:id,name')->where('action', 'not like', 'auth.%')->latest('id')->limit(4)->get()
                    ->map(fn (AuditLog $log) => [
                        'id' => $log->id, 'action' => ucfirst(str_replace(['.', '_'], ' ', $log->action)),
                        'user' => $log->user?->name ?? 'System', 'created_at' => $log->created_at,
                    ]),
            ] : []),
        ]]);
    }

    /** The largest programmes; the rest are added together. */
    private function studentsByProgramme(): Collection
    {
        $rows = ProgrammeEnrolment::with('programme')->where('status', 'active')->whereRelation('student', 'status', 'active')
            ->selectRaw('programme_id, count(*) as total')->groupBy('programme_id')->orderByDesc('total')->orderBy('programme_id')->get()
            ->map(fn (ProgrammeEnrolment $row) => ['label' => $row->programme->name, 'value' => (int) $row->total]);
        $rest = $rows->skip(self::PROGRAMMES)->sum('value');

        return $rows->take(self::PROGRAMMES)->when($rest, fn (Collection $top) => $top->push(['label' => 'Other programmes', 'value' => $rest]));
    }

    /**
     * For the running semester, or the last one between semesters.
     *
     * @return array<string, mixed>
     */
    private function teaching(): array
    {
        $semester = Semester::with('academicYear')->whereDate('starts_on', '<=', today())->orderByDesc('starts_on')->first();
        $id = $semester?->id;
        $attendance = AttendanceRecord::whereRelation('classSession.classSection', 'semester_id', $id)
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $results = ClassSection::where('semester_id', $id)
            ->selectRaw('results_status, count(*) as total')->groupBy('results_status')->pluck('total', 'results_status');
        $fill = fn (array $names, Collection $totals) => array_map(fn ($name) => ['label' => ucfirst($name), 'value' => (int) ($totals[$name] ?? 0)], $names);

        return [
            'teaching_semester' => $semester ? "{$semester->academicYear->name} · {$semester->name}" : null,
            'attendance' => $fill(['present', 'late', 'excused', 'absent'], $attendance),
            // Published only, like every other place that shows results.
            'grades' => CourseResult::whereNotNull('published_at')->whereRelation('classSection', 'semester_id', $id)
                ->selectRaw('grade, max(grade_point) as point, count(*) as total')->groupBy('grade')->orderByDesc('point')->orderBy('grade')->get()
                ->map(fn (CourseResult $row) => ['label' => $row->grade, 'students' => (int) $row->total]),
            'results_progress' => $fill(['draft', 'submitted', 'approved', 'published'], $results),
            'fullest_classes' => ClassSection::with('subject')->withCount('registrations')->where('semester_id', $id)
                ->orderByDesc('registrations_count')->orderBy('id')->limit(6)->get()
                ->map(fn (ClassSection $section) => [
                    'label' => "{$section->subject->code} {$section->subject->name} ({$section->code})",
                    'value' => $section->registrations_count, 'max' => $section->capacity,
                ]),
        ];
    }

    /** One entry per calendar month, oldest first, including months where nothing happened. */
    private function months(callable $totals): array
    {
        return array_map(function (int $ago) use ($totals) {
            $from = today()->startOfMonth()->subMonths($ago);

            return ['label' => $from->format('M Y'), ...$totals($from, $from->copy()->addMonth())];
        }, range(self::MONTHS - 1, 0));
    }

    private function during(Builder $query, string $column, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query->whereDate($column, '>=', $from)->whereDate($column, '<', $to);
    }

    private function money(Builder $query): string
    {
        return number_format((float) $query->sum('amount'), 2, '.', '');
    }
}
