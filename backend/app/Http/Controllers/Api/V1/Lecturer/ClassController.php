<?php

namespace App\Http\Controllers\Api\V1\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AuditLog;
use App\Models\ClassSection;
use App\Services\ResultService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Every query starts from the lecturer's own classes, so other classes return 404.
 */
class ClassController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return JsonResource::collection($this->classes($request)->latest('id')->get());
    }

    public function show(Request $request, int $class): JsonResponse
    {
        $section = $this->classes($request)
            ->with(['registrations.student.user', 'assessments.marks', 'sessions' => fn ($query) => $query->orderByDesc('held_on')->orderByDesc('starts_at'), 'sessions.attendanceRecords'])
            ->findOrFail($class);

        $data = $section->toArray();
        $data['students'] = $section->registrations->map(fn ($enrolment) => [
            'id' => $enrolment->student_id,
            'student_number' => $enrolment->student->student_number,
            'name' => $enrolment->student->user->name,
        ])->sortBy('student_number')->values();
        unset($data['registrations']);

        return response()->json(['data' => $data]);
    }

    public function storeSession(Request $request, int $class): JsonResource
    {
        $section = $this->classes($request)->findOrFail($class);
        $data = $request->validate([
            'held_on' => ['required', 'date_format:Y-m-d'],
            'starts_at' => ['required', 'date_format:H:i', Rule::unique('class_sessions')
                ->where('class_section_id', $section->id)->where(fn ($query) => $query->whereDate('held_on', $request->input('held_on')))],
            'topic' => ['nullable', 'string', 'max:255'],
        ]);

        return new JsonResource($section->sessions()->create($data));
    }

    public function saveAttendance(Request $request, int $class, int $session): JsonResponse
    {
        $section = $this->classes($request)->findOrFail($class);
        $session = $section->sessions()->findOrFail($session);
        $data = $request->validate([
            'records' => ['required', 'array'],
            'records.*.student_id' => ['required', 'integer', 'distinct', Rule::in($section->registrations()->pluck('student_id'))],
            'records.*.status' => ['required', Rule::in(['present', 'absent', 'late', 'excused'])],
        ]);

        DB::transaction(function () use ($request, $session, $data) {
            $before = $session->attendanceRecords()->pluck('status', 'student_id');
            $changes = [];
            foreach ($data['records'] as $record) {
                $old = $before[$record['student_id']] ?? null;
                if ($old === $record['status']) {
                    continue;
                }
                $session->attendanceRecords()->updateOrCreate(['student_id' => $record['student_id']], ['status' => $record['status']]);
                $changes[] = ['student_id' => $record['student_id'], 'from' => $old, 'to' => $record['status']];
            }
            if ($changes) {
                AuditLog::record('attendance.saved', $request->user(), $session, ['changes' => $changes]);
            }
        });

        return $this->show($request, $class);
    }

    public function storeAssessment(Request $request, int $class): JsonResource
    {
        $section = $this->classes($request)->findOrFail($class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('assessments')->where('class_section_id', $section->id)],
            'weight' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100'],
            'max_marks' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:1000'],
        ]);

        return DB::transaction(function () use ($request, $section, $data) {
            $this->lockDraft($section);
            $used = $section->assessments()->get()->reduce(fn ($sum, $assessment) => bcadd($sum, $assessment->weight, 2), '0');
            if (bccomp(bcadd($used, (string) $data['weight'], 2), '100', 2) > 0) {
                throw ValidationException::withMessages(['weight' => 'Weights cannot exceed 100% in total; '.bcsub('100', $used, 2).'% is left.']);
            }
            $assessment = $section->assessments()->create($data);
            AuditLog::record('assessment.created', $request->user(), $assessment, $data);

            return new JsonResource($assessment);
        });
    }

    public function destroyAssessment(Request $request, int $class, int $assessment): JsonResponse
    {
        $section = $this->classes($request)->findOrFail($class);
        $assessment = $section->assessments()->with('marks')->findOrFail($assessment);

        DB::transaction(function () use ($request, $section, $assessment) {
            $this->lockDraft($section);
            AuditLog::record('assessment.deleted', $request->user(), $assessment, $assessment->toArray());
            $assessment->delete();
        });

        return $this->show($request, $class);
    }

    public function saveMarks(Request $request, int $class, int $assessment): JsonResponse
    {
        $section = $this->classes($request)->findOrFail($class);
        /** @var Assessment $assessment */
        $assessment = $section->assessments()->findOrFail($assessment);
        $data = $request->validate([
            'marks' => ['required', 'array'],
            'marks.*.student_id' => ['required', 'integer', 'distinct', Rule::in($section->registrations()->pluck('student_id'))],
            'marks.*.marks' => ['present', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.$assessment->max_marks],
        ]);

        DB::transaction(function () use ($request, $section, $assessment, $data) {
            $this->lockDraft($section);
            $before = $assessment->marks()->pluck('marks', 'student_id');
            $changes = [];
            foreach ($data['marks'] as $row) {
                $old = $before[$row['student_id']] ?? null;
                $new = $row['marks'] === null ? null : bcadd((string) $row['marks'], '0', 2);
                if ($old === $new) {
                    continue;
                }
                if ($new === null) {
                    $assessment->marks()->where('student_id', $row['student_id'])->delete();
                } else {
                    $assessment->marks()->updateOrCreate(['student_id' => $row['student_id']], ['marks' => $new]);
                }
                $changes[] = ['student_id' => $row['student_id'], 'from' => $old, 'to' => $new];
            }
            if ($changes) {
                AuditLog::record('marks.saved', $request->user(), $assessment, ['changes' => $changes]);
            }
        });

        return $this->show($request, $class);
    }

    public function submitResults(Request $request, ResultService $results, int $class): JsonResponse
    {
        $results->submit($this->classes($request)->findOrFail($class), $request->user());

        return $this->show($request, $class);
    }

    private function classes(Request $request): Builder
    {
        return ClassSection::query()
            ->where('lecturer_id', $request->user()->lecturer?->id)
            ->with(['subject', 'semester.academicYear'])->withCount('registrations');
    }

    private function lockDraft(ClassSection $section): void
    {
        $status = ClassSection::lockForUpdate()->findOrFail($section->id)->results_status;
        abort_if($status !== 'draft', 409, 'Results have been submitted, so marks are locked.');
    }
}
