<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AdmissionRecord;
use App\Models\Announcement;
use App\Models\ClassSection;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\FeeStructure;
use App\Models\GradeScale;
use App\Models\Lecturer;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\Subject;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\NumberSequence;
use App\Services\ResultService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Fills a local installation with invented students, classes, attendance, results and fees.
 * It only adds records, and does nothing when it was run before. Run DatabaseSeeder first, then:
 * php artisan db:seed --class=SampleDataSeeder
 */
class SampleDataSeeder extends Seeder
{
    private const STUDENTS = [
        'Nimal Perera', 'Kavindi Silva', 'Tharindu Fernando', 'Sanduni Jayasinghe', 'Kasun Bandara', 'Dilini Wickramasinghe',
        'Mohamed Rizwan', 'Fathima Nusrath', 'Arun Kumar', 'Priya Selvarajah', 'Chamika Rathnayake', 'Ishara Gunawardena',
        'Ruwan Dissanayake', 'Hiruni Senanayake', 'Ahamed Ifthikar', 'Zainab Hameed', 'Vithushan Sivakumar', 'Tharani Nadarajah',
        'Lahiru Madushanka', 'Nethmi Herath', 'Sachin Weerasinghe', 'Pabasara Ekanayake', 'Mohamed Asjad', 'Aysha Farook',
        'Karthik Rajendran', 'Abirami Yogarajah', 'Dinesh Karunaratne', 'Sewwandi Liyanage', 'Pasindu Amarasinghe', 'Oshadi Kumari',
        'Rashad Mansoor', 'Shalini Mahendran', 'Janith Samaraweera', 'Malsha Peiris', 'Supun Abeysekara', 'Dinithi Ranasinghe',
    ];

    private const APPLICANTS = [
        'Akila Hettiarachchi', 'Safna Azeez', 'Gayan Pathirana', 'Mathusha Kandasamy', 'Udara Jayawardena',
        'Imran Saleem', 'Nadeesha Gamage', 'Sutharsan Pillai', 'Thilini Rajapaksha', 'Bilal Marikkar',
    ];

    /** Name, title, department, qualification, institution, year. */
    private const LECTURERS = [
        ['Anura Wijesekara', 'Dr', 'SE', 'PhD in Computer Science', 'University of Colombo', 2014],
        ['Shanthi Ramanathan', 'Ms', 'IT', 'MSc in Information Technology', 'University of Moratuwa', 2017],
        ['Fazil Mohideen', 'Mr', 'IT', 'MSc in Networking', 'University of Peradeniya', 2018],
    ];

    /** Department, code, name, share of the students. */
    private const PROGRAMMES = [
        ['SE', 'BSC-SE', 'BSc in Software Engineering', 13],
        ['IT', 'BSC-IT', 'BSc in Information Technology', 11],
        ['IT', 'BSC-DS', 'BSc in Data Science', 7],
        ['IT', 'HND-NET', 'HND in Computer Networks', 5],
    ];

    /** Code, name, credits, day. Every sample student takes these. */
    private const PAST_CLASSES = [
        ['IT111', 'Introduction to Computing', 3, 'Mon'], ['IT112', 'Mathematics for Computing', 3, 'Tue'],
        ['IT113', 'Web Design', 2, 'Wed'], ['IT114', 'Communication Skills', 2, 'Thu'],
    ];

    /** Code, name, credits, day, results status. Each student takes four of the six. */
    private const CURRENT_CLASSES = [
        ['IT121', 'Object Oriented Programming', 4, 'Mon', 'published'], ['IT122', 'Computer Networks', 3, 'Tue', 'published'],
        ['IT123', 'Operating Systems', 3, 'Wed', 'approved'], ['IT124', 'Statistics', 3, 'Thu', 'submitted'],
        ['IT125', 'Web Application Development', 4, 'Fri', 'draft'], ['IT126', 'Project Management', 2, 'Sat', 'draft'],
    ];

    private string $password;

    private User $admin;

    public function __construct(private NumberSequence $numbers, private ResultService $results) {}

    public function run(): void
    {
        // These accounts share a publicly known password: never create them in production.
        if (! app()->environment('local', 'testing') || User::where('email', 'like', 'sample.%@example.com')->exists()) {
            $this->command?->warn('Sample data was not added: it already exists, or this is not a local installation.');

            return;
        }

        mt_srand(2026); // The same data on every computer.
        $this->password = Hash::make('password');

        DB::transaction(function () {
            $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
            $current = Semester::whereDate('starts_on', '<=', today())->orderByDesc('starts_on')->firstOrFail();
            $past = $this->pastSemester($current);

            $departments = $this->departments();
            $lecturers = $this->lecturers($departments);
            $programmes = $this->programmes($departments);
            $students = $this->students($programmes, $past);
            $this->applications($programmes, $current->academicYear);

            foreach (self::PAST_CLASSES as $index => $class) {
                $this->teach($this->section($past, $departments['IT'], $lecturers[$index % $lecturers->count()], $class), $students, $past->starts_on->copy()->addWeek(), 'published');
            }
            foreach (self::CURRENT_CLASSES as $index => $class) {
                $section = $this->section($current, $departments['IT'], $lecturers[$index % $lecturers->count()], $class);
                // Leaving out two classes each gives every class a different size.
                $group = $students->reject(fn ($student, $position) => in_array($index, [$position % 6, ($position * $position + 2) % 6]))->values();
                $this->teach($section, $group, today()->subWeeks(2)->max($current->starts_on), $class[4]);
                $section->assignments()->create(['title' => "{$class[1]}: assignment 1", 'instructions' => 'Upload one PDF file.', 'due_at' => today()->addDays(7 + $index)->setTime(23, 59)]);
            }

            $this->fees($students, $past, $current);
            $this->communication($students);
        });
    }

    private function user(string $name, string $role, ?Carbon $created = null): User
    {
        $user = new User(['name' => $name, 'email' => 'sample.'.Str::slug($name, '.').'@example.com', 'password' => $this->password]);
        $user->forceFill(['created_at' => $created ?? now()])->save();

        return $user->assignRole($role);
    }

    private function pastSemester(Semester $current): Semester
    {
        $start = $current->starts_on->copy()->subMonths(6);
        $year = AcademicYear::firstOrCreate(
            ['name' => ($start->year - 1).'/'.$start->year],
            ['starts_on' => $start->copy()->subMonths(6), 'ends_on' => $current->starts_on->copy()->subDay()],
        );

        return Semester::firstOrCreate(['academic_year_id' => $year->id, 'name' => 'Semester 2'], [
            'starts_on' => $start, 'ends_on' => $current->starts_on->copy()->subWeeks(2),
            'registration_opens_on' => $start->copy()->subWeeks(2), 'registration_closes_on' => $start->copy()->addWeeks(2),
        ]);
    }

    /**
     * @return Collection<string, Department>
     */
    private function departments(): Collection
    {
        $faculty = Faculty::firstOrCreate(['code' => 'FOC'], ['name' => 'Faculty of Computing']);

        return collect(['SE' => 'Software Engineering', 'IT' => 'Information Technology'])
            ->map(fn ($name, $code) => Department::firstOrCreate(['code' => $code], ['faculty_id' => $faculty->id, 'name' => $name]));
    }

    /**
     * The demo lecturer teaches too, so that portal has something to show.
     *
     * @return Collection<int, Lecturer>
     */
    private function lecturers(Collection $departments): Collection
    {
        $new = collect(self::LECTURERS)->map(function (array $row, int $index) use ($departments) {
            [$name, $title, $department, $qualification, $institution, $year] = $row;
            $lecturer = Lecturer::create([
                'user_id' => $this->user($name, 'lecturer')->id, 'department_id' => $departments[$department]->id,
                'staff_number' => sprintf('LEC-S%02d', $index + 1), 'title' => $title, 'phone' => sprintf('0770000%03d', $index + 1),
            ]);
            $lecturer->qualifications()->create(['title' => $qualification, 'institution' => $institution, 'year' => $year]);

            return $lecturer;
        });

        return Lecturer::whereRelation('user', 'email', 'lecturer@example.com')->get()->concat($new)->values();
    }

    /**
     * @return Collection<int, Programme>
     */
    private function programmes(Collection $departments): Collection
    {
        return collect(self::PROGRAMMES)->map(function (array $row) use ($departments) {
            $programme = Programme::firstOrCreate(['code' => $row[1]], ['department_id' => $departments[$row[0]]->id, 'name' => $row[2], 'duration_semesters' => $row[1] === 'HND-NET' ? 4 : 8]);
            if ($programme->curriculums()->doesntExist()) {
                $programme->curriculums()->create(['version' => (string) now()->year]);
            }

            return $programme;
        });
    }

    /**
     * Each student comes from an approved application, as in the real workflow.
     *
     * @return Collection<int, Student>
     */
    private function students(Collection $programmes, Semester $semester): Collection
    {
        $order = collect(self::PROGRAMMES)->flatMap(fn (array $row, int $index) => array_fill(0, $row[3], $programmes[$index]));
        $new = collect(self::STUDENTS)->map(function (string $name, int $index) use ($order, $semester) {
            $programme = $order[$index];
            // From five months ago until this month, more towards the end.
            $applied = today()->startOfMonth()->subMonths(5 - (int) floor(sqrt($index)))->addDays(mt_rand(0, today()->day - 1));
            $user = $this->user($name, 'student', $applied);
            $application = $this->application($name, $programme, $semester->academicYear, $applied, 'approved');
            $student = Student::create([
                'user_id' => $user->id, 'admission_record_id' => $application->id, 'student_number' => $this->numbers->next('HEI'),
                ...$application->only('date_of_birth', 'phone', 'address'),
            ]);
            $student->programmeEnrolments()->create(['programme_id' => $programme->id, 'curriculum_id' => $programme->curriculums()->value('id'), 'enrolled_on' => $semester->starts_on]);

            return $student;
        });

        return Student::whereRelation('user', 'email', 'student@example.com')->get()->concat($new)->values();
    }

    private function applications(Collection $programmes, AcademicYear $year): void
    {
        foreach (self::APPLICANTS as $index => $name) {
            $this->application($name, $programmes[$index % 4], $year, today()->subDays($index * 3), $index % 5 === 4 ? 'rejected' : 'pending');
        }
    }

    private function application(string $name, Programme $programme, AcademicYear $year, Carbon $applied, string $status): AdmissionRecord
    {
        $record = new AdmissionRecord([
            'programme_id' => $programme->id, 'academic_year_id' => $year->id, 'name' => $name, 'email' => 'sample.'.Str::slug($name, '.').'@example.com',
            'phone' => '0770000'.mt_rand(100, 999), 'date_of_birth' => Carbon::create(mt_rand(2003, 2007), mt_rand(1, 12), mt_rand(1, 28)),
            'address' => ['Colombo', 'Kandy', 'Galle', 'Jaffna', 'Kurunegala', 'Batticaloa'][mt_rand(0, 5)],
        ]);
        $record->forceFill([
            'application_number' => $this->numbers->next('APP'), 'status' => $status, 'created_at' => $applied,
            ...($status === 'pending' ? [] : ['reviewed_by' => $this->admin->id, 'reviewed_at' => $applied]),
            'rejection_reason' => $status === 'rejected' ? 'Entry requirements were not met.' : null,
        ])->save();

        return $record;
    }

    private function section(Semester $semester, Department $department, Lecturer $lecturer, array $class): ClassSection
    {
        $subject = Subject::firstOrCreate(['code' => $class[0]], ['department_id' => $department->id, 'name' => $class[1], 'credits' => $class[2]]);

        return ClassSection::create([
            'semester_id' => $semester->id, 'subject_id' => $subject->id, 'lecturer_id' => $lecturer->id,
            'code' => 'S', 'capacity' => 40, 'timetable' => "{$class[3]} 13:00–15:00, Lab ".mt_rand(1, 4),
        ]);
    }

    /** Registers the students, then adds four sessions of attendance, the marks and, when approved, the results. */
    private function teach(ClassSection $section, Collection $students, Carbon $from, string $status): void
    {
        $section->enrolments()->createMany($students->map(fn (Student $student) => ['student_id' => $student->id]));

        $days = (int) min(28, $from->diffInDays(today()));
        foreach (array_unique([0, intdiv($days, 3), intdiv($days * 2, 3), $days]) as $day) {
            $section->sessions()->create(['held_on' => $from->copy()->addDays($day), 'starts_at' => '13:00'])->attendanceRecords()
                ->createMany($students->map(fn (Student $student) => ['student_id' => $student->id, 'status' => $this->attendance()]));
        }

        if ($status === 'draft') {
            return;
        }
        foreach ([['Coursework', 40, 50], ['Final exam', 60, 100]] as [$name, $weight, $max]) {
            $section->assessments()->create(['name' => $name, 'weight' => $weight, 'max_marks' => $max])->marks()
                ->createMany($students->map(fn (Student $student) => ['student_id' => $student->id, 'marks' => $this->mark($student, $max)]));
        }
        if ($status !== 'submitted') {
            $this->storeResults($section, $status === 'published' ? now() : null);
        }
        $section->forceFill(['results_status' => $status])->save();
    }

    private function attendance(): string
    {
        $roll = mt_rand(1, 100);

        return match (true) {
            $roll <= 80 => 'present', $roll <= 88 => 'late', $roll <= 92 => 'excused', default => 'absent',
        };
    }

    /** Every student has their own level, so good and weak students stay so in every subject. */
    private function mark(Student $student, int $max): int
    {
        $level = 38 + ($student->id * 17) % 48;

        return (int) round(max(0, min(100, $level + mt_rand(-9, 12))) * $max / 100);
    }

    /** The percentage comes from ResultService, so it matches what the system itself calculates. */
    private function storeResults(ClassSection $section, ?Carbon $published): void
    {
        $scale = GradeScale::with('bands')->has('bands')->orderByDesc('is_active')->firstOrFail();
        $bands = $scale->bands->sortByDesc(fn ($band) => (float) $band->min_percent);
        foreach ($this->results->preview($section) as $row) {
            $band = $bands->first(fn ($band) => bccomp($row['percent'], $band->min_percent, 2) >= 0);
            $rows[] = [
                'student_id' => $row['student_id'], 'grade_scale_id' => $scale->id, 'credits' => $section->subject->credits,
                'percent' => $row['percent'], 'grade' => $band->grade, 'grade_point' => $band->grade_point, 'published_at' => $published,
            ];
        }
        $section->courseResults()->createMany($rows ?? []);
    }

    private function fees(Collection $students, Semester $past, Semester $current): void
    {
        $registration = FeeStructure::create(['name' => 'Registration fee', 'category' => 'registration', 'amount' => '7500.00']);
        $tuition = FeeStructure::create(['name' => 'Semester tuition', 'category' => 'tuition', 'amount' => '45000.00']);

        foreach ($students as $index => $student) {
            $this->invoice($student, $registration, $past, 5 - $index % 2);
            $this->invoice($student, $tuition, $past, 4 - $index % 3);
            $this->invoice($student, $tuition, $current, $index % 2);
        }
    }

    private function invoice(Student $student, FeeStructure $fee, Semester $semester, int $monthsAgo): void
    {
        $issued = today()->startOfMonth()->subMonths($monthsAgo)->addDays(mt_rand(0, today()->day - 1));
        // Older invoices are more often paid in full.
        $share = mt_rand(1, 100) <= 45 + $monthsAgo * 10 ? '1' : ['0', '0.4'][mt_rand(0, 1)];
        $paid = bcmul($fee->amount, $share, 2);

        $invoice = new StudentInvoice([
            'invoice_number' => $this->numbers->next('INV'), 'student_id' => $student->id, 'fee_structure_id' => $fee->id, 'semester_id' => $semester->id,
            'description' => $fee->name, 'amount' => $fee->amount, 'due_on' => $issued->copy()->addDays(30),
        ]);
        $invoice->forceFill(['paid_amount' => $paid, 'status' => ['0' => 'unpaid', '0.4' => 'partial', '1' => 'paid'][$share], 'created_at' => $issued])->save();
        if ($share !== '0') {
            $method = ['cash', 'bank-transfer', 'card'][mt_rand(0, 2)];
            $invoice->payments()->create([
                'receipt_number' => $this->numbers->next('RCP'), 'amount' => $paid, 'method' => $method, 'reference' => $method === 'cash' ? null : 'REF-'.mt_rand(10000, 99999),
                'paid_on' => $issued->copy()->addDays(mt_rand(0, 25))->min(today()), 'recorded_by' => $this->admin->id,
            ]);
        }
    }

    private function communication(Collection $students): void
    {
        foreach ([['Library hours extended', 'The library is open until 8 p.m. on weekdays this month.', 'all'], ['Tuition payment reminder', 'Please pay your semester tuition before the due date on your invoice.', 'student']] as [$title, $body, $audience]) {
            Announcement::create(['title' => $title, 'body' => $body, 'audience' => $audience, 'published_at' => now(), 'created_by' => $this->admin->id]);
        }

        foreach ([['Cannot see my timetable', 'classes', 'open'], ['Wrong phone number on my profile', 'account', 'in-progress'], ['Question about my exam mark', 'results', 'closed']] as $index => [$subject, $category, $status]) {
            $user = $students[$index + 1]->user;
            $ticket = SupportTicket::create(['user_id' => $user->id, 'subject' => $subject, 'category' => $category, 'status' => $status]);
            $ticket->messages()->create(['user_id' => $user->id, 'body' => 'Hello, could you please help me with this?']);
            if ($status !== 'open') {
                $ticket->messages()->create(['user_id' => $this->admin->id, 'body' => 'Thank you. We are looking into it.']);
            }
        }
    }
}
