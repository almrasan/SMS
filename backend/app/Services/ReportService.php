<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AdmissionRecord;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\ClassSection;
use App\Models\CourseResult;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\SubjectEnrolment;
use Closure;
use Illuminate\Support\Collection;

/**
 * Each report returns plain rows, so the screen, PDF and Excel versions always match.
 */
class ReportService
{
    public const REPORTS = [
        'students' => ['title' => 'Student list', 'permission' => 'manage-admissions', 'filters' => ['programme_id', 'academic_year_id', 'student_status']],
        'admissions' => ['title' => 'Admission applications', 'permission' => 'manage-admissions', 'filters' => ['programme_id', 'academic_year_id', 'admission_status']],
        'class-lists' => ['title' => 'Course registration and class lists', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'programme_id']],
        'attendance' => ['title' => 'Attendance summary', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'programme_id']],
        'performance' => ['title' => 'Class performance', 'permission' => 'manage-academics', 'filters' => ['semester_id']],
        'results' => ['title' => 'Published results', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'programme_id']],
        'gpa' => ['title' => 'GPA and CGPA', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'programme_id']],
        'audit' => ['title' => 'Audit activity', 'permission' => 'view-audit-log', 'filters' => ['from', 'to']],
    ];

    public function __construct(private ResultService $results) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, filters: array<string, string>, columns: array<int, string>, rows: Collection<int, array<int, string|int>>}
     */
    public function run(string $key, array $filters): array
    {
        $filters = array_filter(
            array_intersect_key($filters, array_flip(self::REPORTS[$key]['filters'])),
            fn ($value) => $value !== null && $value !== '',
        );
        [$columns, $rows] = match ($key) {
            'students' => $this->students($filters),
            'admissions' => $this->admissions($filters),
            'class-lists' => $this->classLists($filters),
            'attendance' => $this->attendance($filters),
            'performance' => $this->performance($filters),
            'results' => $this->published($filters),
            'gpa' => $this->gpa($filters),
            'audit' => $this->audit($filters),
        };

        return [
            'title' => self::REPORTS[$key]['title'],
            'filters' => $this->describe($filters),
            'columns' => $columns,
            'rows' => $rows->values(),
        ];
    }

    private function students(array $filters): array
    {
        $rows = Student::with('user', 'activeEnrolment.programme.department')
            ->when($filters['student_status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['programme_id'] ?? null, fn ($query, $id) => $query->whereRelation('activeEnrolment', 'programme_id', $id))
            ->when($filters['academic_year_id'] ?? null, fn ($query, $id) => $query
                ->whereIn('admission_record_id', AdmissionRecord::where('academic_year_id', $id)->select('id')))
            ->orderBy('student_number')->get()
            ->map(fn (Student $student) => [
                $student->student_number, $student->user->name, $student->user->email,
                $student->activeEnrolment?->programme->name ?? '', $student->activeEnrolment?->programme->department->name ?? '',
                ucfirst($student->status),
            ]);

        return [['Student no.', 'Name', 'Email', 'Programme', 'Department', 'Status'], $rows];
    }

    private function admissions(array $filters): array
    {
        $rows = AdmissionRecord::with('programme', 'academicYear')
            ->when($filters['admission_status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['programme_id'] ?? null, fn ($query, $id) => $query->where('programme_id', $id))
            ->when($filters['academic_year_id'] ?? null, fn ($query, $id) => $query->where('academic_year_id', $id))
            ->orderBy('application_number')->get()
            ->map(fn (AdmissionRecord $record) => [
                $record->application_number, $record->name, $record->email, $record->programme->name, $record->academicYear->name,
                $record->created_at->format('Y-m-d'), ucfirst($record->status ?? 'pending'),
            ]);

        return [['Application no.', 'Name', 'Email', 'Programme', 'Intake', 'Received', 'Status'], $rows];
    }

    private function classLists(array $filters): array
    {
        $rows = SubjectEnrolment::with('student.user', 'classSection.subject', 'classSection.semester.academicYear', 'classSection.lecturer.user')
            ->where('status', 'registered')->tap($this->scope($filters))->get()
            ->map(fn (SubjectEnrolment $enrolment) => [
                $this->semester($enrolment->classSection), $this->className($enrolment->classSection), $enrolment->classSection->lecturer->user->name,
                $enrolment->student->student_number, $enrolment->student->user->name,
            ])->sort();

        return [['Semester', 'Class', 'Lecturer', 'Student no.', 'Student'], $rows];
    }

    private function attendance(array $filters): array
    {
        $rows = AttendanceRecord::with('student.user', 'classSession.classSection.subject', 'classSession.classSection.semester.academicYear')
            ->tap($this->scope($filters, 'classSession.classSection'))->get()
            ->groupBy(fn (AttendanceRecord $record) => $record->classSession->class_section_id.'-'.$record->student_id)
            ->map(function (Collection $group) {
                $section = $group[0]->classSession->classSection;
                $count = $group->countBy('status');

                return [
                    $this->semester($section), $this->className($section), $group[0]->student->student_number, $group[0]->student->user->name,
                    $group->count(), $count['present'] ?? 0, $count['late'] ?? 0, $count['excused'] ?? 0, $count['absent'] ?? 0,
                ];
            })->sort();

        return [['Semester', 'Class', 'Student no.', 'Student', 'Sessions', 'Present', 'Late', 'Excused', 'Absent'], $rows];
    }

    private function performance(array $filters): array
    {
        $rows = $this->publishedResults($filters)->groupBy('class_section_id')->map(function (Collection $group) {
            $section = $group[0]->classSection;
            $total = $group->reduce(fn ($sum, $result) => bcadd($sum, $result->percent, 2), '0');

            return [
                $this->semester($section), $this->className($section), $group->count(),
                bcadd(bcdiv($total, (string) $group->count(), 6), '0.005', 2),
                $group->sortByDesc(fn ($result) => (float) $result->percent)->first()->percent,
                $group->sortBy(fn ($result) => (float) $result->percent)->first()->percent,
                $group->filter(fn ($result) => (float) $result->grade_point > 0)->count(),
            ];
        })->sort();

        return [['Semester', 'Class', 'Students', 'Average %', 'Highest %', 'Lowest %', 'With grade points'], $rows];
    }

    private function published(array $filters): array
    {
        $rows = $this->publishedResults($filters)->map(fn (CourseResult $result) => [
            $this->semester($result->classSection), $this->className($result->classSection),
            $result->student->student_number, $result->student->user->name,
            $result->credits, $result->percent, $result->grade, $result->grade_point,
        ])->sort();

        return [['Semester', 'Class', 'Student no.', 'Student', 'Credits', 'Mark %', 'Grade', 'Points'], $rows];
    }

    /** One row per student and semester. CGPA always covers every published semester. */
    private function gpa(array $filters): array
    {
        $semesterId = $filters['semester_id'] ?? null;
        unset($filters['semester_id']);

        $rows = $this->publishedResults($filters)->groupBy('student_id')->flatMap(function (Collection $all) use ($semesterId) {
            $cgpa = $this->results->gpa($all) ?? '';

            return $all->groupBy('classSection.semester_id')
                ->filter(fn ($group, $id) => ! $semesterId || (int) $id === (int) $semesterId)
                ->map(fn (Collection $group) => [
                    $group[0]->student->student_number, $group[0]->student->user->name, $this->semester($group[0]->classSection),
                    $group->reduce(fn ($sum, $result) => bcadd($sum, $result->credits, 1), '0'),
                    $this->results->gpa($group) ?? '', $cgpa,
                ])->values();
        })->sort();

        return [['Student no.', 'Student', 'Semester', 'Credits', 'Semester GPA', 'CGPA'], $rows];
    }

    private function audit(array $filters): array
    {
        $rows = AuditLog::with('user')
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->orderBy('id')->get()
            ->map(fn (AuditLog $log) => [
                $log->created_at->format('Y-m-d H:i:s'), $log->user?->name ?? 'System', $log->action,
                $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '', $log->ip_address ?? '',
            ]);

        return [['When', 'User', 'Action', 'Record', 'IP address'], $rows];
    }

    /**
     * @return Collection<int, CourseResult>
     */
    private function publishedResults(array $filters): Collection
    {
        return CourseResult::with('student.user', 'classSection.subject', 'classSection.semester.academicYear')
            ->whereNotNull('published_at')->tap($this->scope($filters))->get();
    }

    private function scope(array $filters, string $section = 'classSection'): Closure
    {
        return fn ($query) => $query
            ->when($filters['semester_id'] ?? null, fn ($query, $id) => $query->whereRelation($section, 'semester_id', $id))
            ->when($filters['programme_id'] ?? null, fn ($query, $id) => $query->whereRelation('student.activeEnrolment', 'programme_id', $id));
    }

    private function semester(ClassSection $section): string
    {
        return $section->semester->academicYear->name.' · '.$section->semester->name;
    }

    private function className(ClassSection $section): string
    {
        return "{$section->subject->code} {$section->subject->name} ({$section->code})";
    }

    /**
     * Filter values as people read them, for the report heading.
     *
     * @return array<string, string>
     */
    private function describe(array $filters): array
    {
        $described = [];
        foreach ($filters as $name => $value) {
            [$label, $text] = match ($name) {
                'programme_id' => ['Programme', Programme::findOrFail($value)->name],
                'academic_year_id' => ['Intake', AcademicYear::findOrFail($value)->name],
                'semester_id' => ['Semester', (function () use ($value) {
                    $semester = Semester::with('academicYear')->findOrFail($value);

                    return $semester->academicYear->name.' · '.$semester->name;
                })()],
                'from' => ['From', $value],
                'to' => ['To', $value],
                default => ['Status', ucfirst($value)],
            };
            $described[$label] = $text;
        }

        return $described;
    }
}
