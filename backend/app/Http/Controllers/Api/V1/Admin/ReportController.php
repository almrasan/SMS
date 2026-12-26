<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SupportTicket;
use App\Services\ReportExporter;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const PREVIEW_ROWS = 50;

    public function __construct(private ReportService $reports) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => collect(ReportService::REPORTS)
            ->filter(fn (array $report) => $request->user()->can($report['permission']))
            ->map(fn (array $report, string $key) => ['key' => $key, 'group' => $report['group'], 'title' => $report['title'], 'filters' => $report['filters']])->values()]);
    }

    public function show(Request $request, string $report): JsonResponse
    {
        $data = $this->run($request, $report);

        return response()->json(['data' => [
            ...$data,
            'filters' => (object) $data['filters'],
            'rows' => $data['rows']->take(self::PREVIEW_ROWS),
            'total' => $data['rows']->count(),
        ]]);
    }

    public function export(Request $request, ReportExporter $exporter, string $report): Response
    {
        $format = $request->validate(['format' => ['required', Rule::in(['pdf', 'xlsx'])]])['format'];
        $data = $this->run($request, $report);
        $filename = $report.'-'.now()->format('Y-m-d');

        $response = $format === 'pdf'
            ? $exporter->pdf($data, $request->user(), $filename)
            : $exporter->excel($data, $request->user(), $filename);
        AuditLog::record('report.exported', $request->user(), null, ['report' => $report, 'format' => $format, 'filters' => $data['filters']]);

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    private function run(Request $request, string $report): array
    {
        abort_unless(array_key_exists($report, ReportService::REPORTS), 404);
        abort_unless($request->user()->can(ReportService::REPORTS[$report]['permission']), 403);

        return $this->reports->run($report, $request->validate([
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'class_section_id' => ['nullable', 'integer', 'exists:class_sections,id'],
            'student_number' => ['nullable', 'string', 'max:30'],
            'ticket_status' => ['nullable', Rule::in(SupportTicket::STATUSES)],
            'account_status' => ['nullable', Rule::in(['active', 'inactive'])],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'student_status' => ['nullable', Rule::in(['active', 'suspended', 'graduated', 'withdrawn'])],
            'admission_status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]));
    }
}
