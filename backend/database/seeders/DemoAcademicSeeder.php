<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\ClassSection;
use App\Models\Curriculum;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\GradeScale;
use App\Models\Lecturer;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\NumberSequence;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * A small sample institute for local use and tests. Does nothing once any faculty exists.
 */
class DemoAcademicSeeder extends Seeder
{
    public function run(): void
    {
        if (Faculty::exists()) {
            return;
        }

        DB::transaction(function () {
            $faculty = Faculty::create(['code' => 'FOC', 'name' => 'Faculty of Computing']);
            $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'SE', 'name' => 'Software Engineering']);
            $programme = Programme::create(['department_id' => $department->id, 'code' => 'BSC-SE', 'name' => 'BSc in Software Engineering', 'duration_semesters' => 8]);
            $curriculum = Curriculum::create(['programme_id' => $programme->id, 'version' => (string) now()->year]);

            $subjects = collect([['CS101', 'Programming Fundamentals', 3, 1], ['CS102', 'Database Systems', 4, 1], ['CS201', 'Data Structures', 3, 2]])
                ->map(function (array $row) use ($department, $curriculum) {
                    $subject = Subject::create(['department_id' => $department->id, 'code' => $row[0], 'name' => $row[1], 'credits' => $row[2]]);
                    $curriculum->curriculumSubjects()->create(['subject_id' => $subject->id, 'semester_number' => $row[3]]);

                    return $subject;
                });
            $subjects[2]->prerequisites()->attach($subjects[0]);

            $start = today()->subWeeks(2);
            $year = AcademicYear::create(['name' => $start->year.'/'.($start->year + 1), 'starts_on' => $start, 'ends_on' => $start->copy()->addMonths(11)]);
            $semester = Semester::create([
                'academic_year_id' => $year->id, 'name' => 'Semester 1',
                'starts_on' => $start, 'ends_on' => $start->copy()->addMonths(5),
                'registration_opens_on' => $start, 'registration_closes_on' => today()->addMonth(),
            ]);

            $lecturer = Lecturer::create([
                'user_id' => User::where('email', 'lecturer@example.com')->value('id'),
                'department_id' => $department->id, 'staff_number' => 'LEC-001', 'title' => 'Dr',
            ]);
            $student = Student::create([
                'user_id' => User::where('email', 'student@example.com')->value('id'),
                'student_number' => app(NumberSequence::class)->next('HEI'),
            ]);
            $student->programmeEnrolments()->create(['programme_id' => $programme->id, 'curriculum_id' => $curriculum->id, 'enrolled_on' => $start]);

            foreach ($subjects as $index => $subject) {
                ClassSection::create([
                    'semester_id' => $semester->id, 'subject_id' => $subject->id, 'lecturer_id' => $lecturer->id,
                    'code' => 'A', 'capacity' => 40, 'timetable' => ['Mon', 'Wed', 'Fri'][$index].' 09:00–11:00, Room '.($index + 1),
                ]);
            }

            // Percentages are samples. The institute must approve a scale before it can be used.
            $scale = GradeScale::create(['name' => 'Sample scale (not approved)']);
            foreach ([['A', 75, 4], ['A-', 70, 3.7], ['B+', 65, 3.3], ['B', 60, 3], ['B-', 55, 2.7], ['C+', 50, 2.3], ['C', 45, 2], ['C-', 40, 1.7], ['D', 35, 1], ['F', 0, 0]] as [$grade, $minimum, $point]) {
                $scale->bands()->create(['grade' => $grade, 'min_percent' => $minimum, 'grade_point' => $point]);
            }

            Announcement::create([
                'title' => 'Course registration is open', 'body' => 'Register for your Semester 1 subjects from the Registration page.',
                'audience' => 'student', 'published_at' => now(), 'created_by' => User::where('email', 'admin@example.com')->value('id'),
            ]);
        });
    }
}
