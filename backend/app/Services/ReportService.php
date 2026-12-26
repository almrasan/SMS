<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AdmissionRecord;
use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\ClassSection;
use App\Models\CourseResult;
use App\Models\Department;
use App\Models\Lecturer;
use App\Models\Payment;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\Subject;
use App\Models\SubjectEnrolment;
use App\Models\SupportTicket;
use App\Models\User;
use Closure;
use Illuminate\Support\Collection;

/**
 * Each report returns plain rows, so the screen, PDF and Excel versions always match.
 */
class ReportService
{
    public const REPORTS = [
        'students' => ['group' => 'Students', 'title' => 'Student list', 'permission' => 'manage-admissions', 'filters' => ['department_id', 'programme_id', 'academic_year_id', 'student_status']],
        'admissions' => ['group' => 'Students', 'title' => 'Admission applications', 'permission' => 'manage-admissions', 'filters' => ['department_id', 'programme_id', 'academic_year_id', 'admission_status']],
        'class-lists' => ['group' => 'Teaching', 'title' => 'Course registration and class lists', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'department_id', 'programme_id', 'subject_id', 'class_section_id']],
        'attendance' => ['group' => 'Teaching', 'title' => 'Attendance summary', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'department_id', 'programme_id', 'subject_id', 'class_section_id', 'student_number']],
        'assignments' => ['group' => 'Teaching', 'title' => 'Assignment submissions', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'subject_id', 'class_section_id']],
        'lecturers' => ['group' => 'Teaching', 'title' => 'Lecturers and classes', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'department_id']],
        'assessments' => ['group' => 'Results', 'title' => 'Assessment and exam performance', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'subject_id', 'class_section_id']],
        'performance' => ['group' => 'Results', 'title' => 'Class performance', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'subject_id']],
        'results' => ['group' => 'Results', 'title' => 'Published results', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'department_id', 'programme_id', 'subject_id', 'class_section_id', 'student_number']],
        'gpa' => ['group' => 'Results', 'title' => 'GPA and CGPA', 'permission' => 'manage-academics', 'filters' => ['semester_id', 'department_id', 'programme_id', 'student_number']],
        'fees' => ['group' => 'Fees', 'title' => 'Fee invoices and balances', 'permission' => 'manage-fees', 'filters' => ['semester_id', 'programme_id', 'student_number']],
        'outstanding' => ['group' => 'Fees', 'title' => 'Outstanding balances by student', 'permission' => 'manage-fees', 'filters' => ['semester_id', 'programme_id']],
        'payments' => ['group' => 'Fees', 'title' => 'Payment history', 'permission' => 'manage-fees', 'filters' => ['from', 'to']],
        'tickets' => ['group' => 'Administration', 'title' => 'Support tickets', 'permission' => 'manage-tickets', 'filters' => ['ticket_status', 'from', 'to']],
        'users' => ['group' => 'Administration', 'title' => 'User accounts', 'permission' => 'manage-users', 'filters' => ['account_status']],
        'audit' => ['group' => 'Administration', 'title' => 'Audit activity', 'permission' => 'view-audit-log', 'filters' => ['from', 'to']],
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
            'assignments' => $this->assignments($filters),
            'lecturers' => $this->lecturers($filters),
            'assessments' => $this->assessments($filters),
            'performance' => $this->performance($filters),
            'results' => $this->published($filters),
            'gpa' => $this->gpa($filters),
            'fees' => $this->fees($filters),
            'outstanding' => $this->outstanding($filters),
            'payments' => $this->payments($filters),
            'tickets' => $this->tickets($filters),
            'users' => $this->users($filters),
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
            ->when($filters['department_id'] ?? null, fn ($query, $id) => $query->whereRelation('activeEnrolment.programme', 'department_id', $id))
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
            ->when($filters['department_id'] ?? null, fn ($query, $id) => $query->whereRelation('programme', 'department_id', $id))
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
                    $this->percent((string) (($count['present'] ?? 0) + ($count['late'] ?? 0)), (string) $group->count()),
                ];
            })->sort();

        return [['Semester', 'Class', 'Student no.', 'Student', 'Sessions', 'Present', 'Late', 'Excused', 'Absent', 'Present or late %'], $rows];
    }

    private function assignments(array $filters): array
    {
        $rows = Assignment::with('classSection.subject', 'classSection.semester.academicYear', 'classSection.registrations', 'submissions')
            ->tap($this->scope($filters))->get()
            ->map(function (Assignment $assignment) {
                $registered = $assignment->classSection->registrations->pluck('student_id');
                $submitted = $registered->intersect($assignment->submissions->pluck('student_id'))->count();

                return [
                    $this->semester($assignment->classSection), $this->className($assignment->classSection), $assignment->title,
                    $assignment->due_at->format('Y-m-d H:i'), $registered->count(), $submitted, $registered->count() - $submitted,
                ];
            })->sort();

        return [['Semester', 'Class', 'Assignment', 'Due', 'Students', 'Submitted', 'Not submitted'], $rows];
    }

    /** Lecturers without a class are listed too. */
    private function lecturers(array $filters): array
    {
        $rows = Lecturer::with(['user', 'department', 'qualifications', 'classSections' => fn ($query) => $query->with('subject')->withCount('registrations')
            ->when($filters['semester_id'] ?? null, fn ($query, $id) => $query->where('semester_id', $id))])
            ->when($filters['department_id'] ?? null, fn ($query, $id) => $query->where('department_id', $id))
            ->orderBy('staff_number')->get()
            ->map(fn (Lecturer $lecturer) => [
                $lecturer->staff_number, $lecturer->user->name, $lecturer->user->email, $lecturer->department->name,
                $lecturer->qualifications->pluck('title')->implode(', '),
                $lecturer->classSections->map(fn ($section) => "{$section->subject->code} ({$section->code})")->sort()->implode(', '),
                $lecturer->classSections->count(), (int) $lecturer->classSections->sum('registrations_count'),
            ]);

        return [['Staff no.', 'Name', 'Email', 'Department', 'Qualifications', 'Classes', 'No. of classes', 'Student places taken'], $rows];
    }

    /** Published classes only, so unapproved marks never appear in a report. */
    private function assessments(array $filters): array
    {
        $rows = Assessment::with('marks', 'classSection.subject', 'classSection.semester.academicYear')
            ->whereRelation('classSection', 'results_status', 'published')->has('marks')
            ->tap($this->scope($filters))->get()
            ->map(function (Assessment $assessment) {
                $marks = $assessment->marks->pluck('marks')->sort(fn ($a, $b) => bccomp($a, $b, 2))->values();
                $total = $marks->reduce(fn ($sum, $mark) => bcadd($sum, $mark, 2), '0');

                return [
                    $this->semester($assessment->classSection), $this->className($assessment->classSection), $assessment->name,
                    $assessment->weight, $assessment->max_marks, $marks->count(),
                    $this->percent($total, bcmul($assessment->max_marks, (string) $marks->count(), 2)),
                    $this->percent($marks->last(), $assessment->max_marks), $this->percent($marks->first(), $assessment->max_marks),
                ];
            })->sort();

        return [['Semester', 'Class', 'Assessment', 'Weight %', 'Out of', 'Students', 'Average %', 'Highest %', 'Lowest %'], $rows];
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

    private function fees(array $filters): array
    {
        $rows = StudentInvoice::with('student.user', 'semester.academicYear')
            ->when($filters['semester_id'] ?? null, fn ($query, $id) => $query->where('semester_id', $id))
            ->tap($this->studentScope($filters))
            ->orderBy('invoice_number')->get()
            ->map(fn (StudentInvoice $invoice) => [
                $invoice->invoice_number, $invoice->student->student_number, $invoice->student->user->name, $invoice->description,
                $invoice->semester->academicYear->name.' · '.$invoice->semester->name, $invoice->due_on->format('Y-m-d'),
                $invoice->amount, $invoice->paid_amount, $invoice->balance, $invoice->is_overdue ? 'Overdue' : ucfirst($invoice->status),
            ]);

        return [['Invoice', 'Student no.', 'Student', 'Fee', 'Semester', 'Due', 'Amount (LKR)', 'Paid', 'Balance', 'Status'], $rows];
    }

    /** One row per student who owes money, largest balance first. */
    private function outstanding(array $filters): array
    {
        $sum = fn (Collection $invoices, string $column) => $invoices->reduce(fn ($total, $invoice) => bcadd($total, $invoice->$column, 2), '0.00');
        $rows = StudentInvoice::owing()->with('student.user', 'student.activeEnrolment.programme')
            ->when($filters['semester_id'] ?? null, fn ($query, $id) => $query->where('semester_id', $id))
            ->tap($this->studentScope($filters))->get()
            ->groupBy('student_id')->map(fn (Collection $invoices) => [
                $invoices[0]->student->student_number, $invoices[0]->student->user->name, $invoices[0]->student->activeEnrolment?->programme->name ?? '',
                $invoices->count(), $sum($invoices, 'amount'), $sum($invoices, 'paid_amount'), $sum($invoices, 'balance'),
                $sum($invoices->filter->is_overdue, 'balance'), $invoices->min('due_on')->format('Y-m-d'),
            ])->sort(fn ($a, $b) => bccomp($b[6], $a[6], 2) ?: $a[0] <=> $b[0]);

        return [['Student no.', 'Student', 'Programme', 'Open invoices', 'Invoiced (LKR)', 'Paid', 'Balance', 'Overdue', 'Earliest due'], $rows];
    }

    private function payments(array $filters): array
    {
        $rows = Payment::with('invoice.student.user')
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('paid_on', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('paid_on', '<=', $date))
            ->orderBy('receipt_number')->get()
            ->map(fn (Payment $payment) => [
                $payment->receipt_number, $payment->paid_on->format('Y-m-d'), $payment->invoice->invoice_number,
                $payment->invoice->student->student_number, $payment->invoice->student->user->name,
                ucfirst(str_replace('-', ' ', $payment->method)), $payment->reference ?? '', $payment->amount, $payment->reversed_at ? 'Reversed' : 'Received',
            ]);

        return [['Receipt', 'Date', 'Invoice', 'Student no.', 'Student', 'Method', 'Reference', 'Amount (LKR)', 'Status'], $rows];
    }

    /** Message text stays in the ticket: it can be confidential. */
    private function tickets(array $filters): array
    {
        $rows = SupportTicket::with('user')->withCount('messages')
            ->when($filters['ticket_status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->orderBy('id')->get()
            ->map(fn (SupportTicket $ticket) => [
                $ticket->id, $ticket->created_at->format('Y-m-d'), $ticket->user->name, ucfirst($ticket->category), $ticket->subject,
                $ticket->messages_count, $ticket->updated_at->format('Y-m-d'), $this->words($ticket->status),
            ]);

        return [['Ticket', 'Opened', 'From', 'Category', 'Subject', 'Messages', 'Last change', 'Status'], $rows];
    }

    private function users(array $filters): array
    {
        $rows = User::with('roles')
            ->when($filters['account_status'] ?? null, fn ($query, $status) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')->orderBy('id')->get()
            ->map(fn (User $user) => [
                $user->name, $user->email, $user->roles->map(fn ($role) => $this->words($role->name))->implode(', '),
                $user->created_at->format('Y-m-d'), $user->is_active ? 'Active' : 'Inactive',
            ]);

        return [['Name', 'Email', 'Role', 'Created', 'Status'], $rows];
    }

    private function words(string $value): string
    {
        return ucfirst(str_replace('-', ' ', $value));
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
            ->when($filters['subject_id'] ?? null, fn ($query, $id) => $query->whereRelation($section, 'subject_id', $id))
            ->when($filters['class_section_id'] ?? null, fn ($query, $id) => $query->whereRelation($section, 'class_sections.id', $id))
            ->tap($this->studentScope($filters));
    }

    private function studentScope(array $filters): Closure
    {
        return fn ($query) => $query
            ->when($filters['programme_id'] ?? null, fn ($query, $id) => $query->whereRelation('student.activeEnrolment', 'programme_id', $id))
            ->when($filters['department_id'] ?? null, fn ($query, $id) => $query->whereRelation('student.activeEnrolment.programme', 'department_id', $id))
            ->when($filters['student_number'] ?? null, fn ($query, $number) => $query
                ->whereRelation('student', 'student_number', 'like', addcslashes($number, '%_\\').'%'));
    }

    /** Rounded half up to two decimals. */
    private function percent(string $part, string $whole): string
    {
        return bcadd(bcdiv(bcmul($part, '100', 6), $whole, 6), '0.005', 2);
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
                'department_id' => ['Department', Department::findOrFail($value)->name],
                'subject_id' => ['Subject', Subject::findOrFail($value)->name],
                'class_section_id' => ['Class', $this->className(ClassSection::with('subject')->findOrFail($value))],
                'student_number' => ['Student no.', $value],
                'academic_year_id' => ['Intake', AcademicYear::findOrFail($value)->name],
                'semester_id' => ['Semester', (function () use ($value) {
                    $semester = Semester::with('academicYear')->findOrFail($value);

                    return $semester->academicYear->name.' · '.$semester->name;
                })()],
                'from' => ['From', $value],
                'to' => ['To', $value],
                default => ['Status', $this->words($value)],
            };
            $described[$label] = $text;
        }

        return $described;
    }
}
