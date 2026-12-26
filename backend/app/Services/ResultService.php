<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ClassSection;
use App\Models\CourseResult;
use App\Models\GradeScale;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Result workflow (draft, submitted, approved, published) and GPA. All arithmetic uses bcmath decimals.
 */
class ResultService
{
    public function submit(ClassSection $section, User $actor): void
    {
        $this->transition($section, $actor, 'draft', 'submitted', function (ClassSection $section) {
            $section->results_note = null;
            $assessments = $section->assessments()->with('marks')->get();
            $students = $section->registrations()->pluck('student_id');

            if (bccomp((string) $assessments->reduce(fn ($sum, $a) => bcadd($sum, $a->weight, 2), '0'), '100', 2) !== 0) {
                $this->fail('Assessment weights must add up to 100%.');
            }
            if ($students->isEmpty()) {
                $this->fail('This class has no registered students.');
            }
            foreach ($assessments as $assessment) {
                if ($students->diff($assessment->marks->pluck('student_id'))->isNotEmpty()) {
                    $this->fail("Marks are missing for {$assessment->name}.");
                }
            }
        });
    }

    public function returnToLecturer(ClassSection $section, User $actor, string $reason): void
    {
        $this->transition($section, $actor, 'submitted', 'draft', fn (ClassSection $section) => $section->results_note = $reason);
    }

    public function approve(ClassSection $section, User $actor): void
    {
        $this->transition($section, $actor, 'submitted', 'approved', function (ClassSection $section) {
            $scale = GradeScale::with('bands')->where('is_active', true)->whereNotNull('approved_at')->first();
            if (! $scale) {
                $this->fail('Approve a grade scale before approving results.');
            }
            foreach ($this->calculate($section, $scale) as $row) {
                $section->courseResults()->create([
                    'student_id' => $row['student_id'],
                    'grade_scale_id' => $scale->id,
                    'credits' => $section->subject->credits,
                    'percent' => $row['percent'],
                    'grade' => $row['grade'],
                    'grade_point' => $row['grade_point'],
                ]);
            }
        });
    }

    public function publish(ClassSection $section, User $actor): void
    {
        $this->transition($section, $actor, 'approved', 'published',
            fn (ClassSection $section) => $section->courseResults()->update(['published_at' => now()]));
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function preview(ClassSection $section): Collection
    {
        $stored = $section->courseResults()->with('student.user')->get();
        if ($stored->isNotEmpty()) {
            return $stored->map(fn ($result) => [
                'student_id' => $result->student_id,
                'student_number' => $result->student->student_number,
                'name' => $result->student->user->name,
                'percent' => $result->percent,
                'grade' => $result->grade,
                'grade_point' => $result->grade_point,
            ]);
        }

        return $this->calculate($section, GradeScale::with('bands')->where('is_active', true)->first());
    }

    /**
     * Published results by semester. Every published attempt counts, as the report proposes.
     *
     * @return array{cgpa: ?string, credits: string, semesters: Collection<int, array<string, mixed>>}
     */
    public function transcript(Student $student): array
    {
        $results = $student->courseResults()->whereNotNull('published_at')
            ->with('classSection.subject', 'classSection.semester.academicYear')->get();

        return [
            'cgpa' => $this->gpa($results),
            'credits' => (string) $results->reduce(fn ($sum, $result) => bcadd($sum, $result->credits, 1), '0'),
            'semesters' => $results->sortBy('classSection.semester.starts_on')
                ->groupBy('classSection.semester_id')->values()
                ->map(fn (Collection $group) => [
                    'name' => $group[0]->classSection->semester->academicYear->name.' · '.$group[0]->classSection->semester->name,
                    'gpa' => $this->gpa($group),
                    'results' => $group->map(fn ($result) => [
                        'id' => $result->id,
                        'code' => $result->classSection->subject->code,
                        'subject' => $result->classSection->subject->name,
                        'credits' => $result->credits,
                        'percent' => $result->percent,
                        'grade' => $result->grade,
                        'grade_point' => $result->grade_point,
                    ])->values(),
                ]),
        ];
    }

    /**
     * @param  Collection<int, CourseResult>  $results
     */
    public function gpa(Collection $results): ?string
    {
        $credits = $results->reduce(fn ($sum, $result) => bcadd($sum, $result->credits, 1), '0');
        if (bccomp($credits, '0', 1) === 0) {
            return null;
        }
        $points = $results->reduce(fn ($sum, $result) => bcadd($sum, bcmul($result->credits, $result->grade_point, 3), 3), '0');

        return $this->round(bcdiv($points, $credits, 8));
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function calculate(ClassSection $section, ?GradeScale $scale): Collection
    {
        $assessments = $section->assessments()->with('marks')->get();

        return $section->registrations()->with('student.user')->get()->map(function ($enrolment) use ($assessments, $scale) {
            $total = '0';
            foreach ($assessments as $assessment) {
                $marks = $assessment->marks->firstWhere('student_id', $enrolment->student_id)?->marks ?? '0';
                $total = bcadd($total, bcdiv(bcmul($marks, $assessment->weight, 4), $assessment->max_marks, 8), 8);
            }
            $percent = $this->round($total);
            $band = $scale?->bands->first(fn ($band) => bccomp($percent, $band->min_percent, 2) >= 0);

            return [
                'student_id' => $enrolment->student_id,
                'student_number' => $enrolment->student->student_number,
                'name' => $enrolment->student->user->name,
                'percent' => $percent,
                'grade' => $band?->grade,
                'grade_point' => $band?->grade_point,
            ];
        });
    }

    /** Half-up to two decimals, for non-negative values. */
    private function round(string $value): string
    {
        return bcadd($value, '0.005', 2);
    }

    private function transition(ClassSection $section, User $actor, string $from, string $to, callable $prepare): void
    {
        DB::transaction(function () use ($section, $actor, $from, $to, $prepare) {
            $locked = ClassSection::lockForUpdate()->findOrFail($section->id);
            abort_if($locked->results_status !== $from, 409, "Results are {$locked->results_status}, not {$from}.");

            $prepare($locked);
            $locked->results_status = $to;
            $locked->save();
            AuditLog::record("results.{$to}", $actor, $locked, array_filter(['from' => $from, 'note' => $locked->results_note]));
            $this->notify($locked, $actor, $to);
        });
    }

    private function notify(ClassSection $section, User $actor, string $status): void
    {
        $class = "{$section->subject->code} ({$section->code})";
        if ($status === 'submitted') {
            Notifier::staff('manage-academics', $actor, "Results waiting for approval: $class", '/admin/results');

            return;
        }
        $change = ['draft' => 'returned for correction', 'approved' => 'approved', 'published' => 'published'][$status];
        Notifier::user($section->lecturer->user, "Results $change: $class", "/lecturer/classes/{$section->id}");
        if ($status === 'published') {
            Notifier::students($section, "Results published: {$section->subject->code}", '/student/results');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['results' => $message]);
    }
}
