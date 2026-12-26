<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ClassSection;
use App\Models\Semester;
use App\Models\Student;
use App\Models\SubjectEnrolment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    public function register(Student $student, int $sectionId): SubjectEnrolment
    {
        return DB::transaction(function () use ($student, $sectionId) {
            // Locks: the student row stops duplicate subjects, the section row stops overbooking.
            $student = Student::lockForUpdate()->findOrFail($student->id);
            $section = ClassSection::lockForUpdate()->findOrFail($sectionId);

            if ($reason = $this->blockedReason($student, $section)) {
                throw ValidationException::withMessages(['class_section_id' => $reason]);
            }

            $enrolment = SubjectEnrolment::updateOrCreate(
                ['student_id' => $student->id, 'class_section_id' => $section->id],
                ['status' => 'registered'],
            );
            AuditLog::record('subject_enrolment.registered', $student->user, $enrolment);

            return $enrolment;
        });
    }

    public function drop(Student $student, int $enrolmentId): void
    {
        $enrolment = $student->subjectEnrolments()->where('status', 'registered')->findOrFail($enrolmentId);
        $section = $enrolment->classSection;

        if (! $this->isOpen($section->semester) || $section->results_status !== 'draft') {
            throw ValidationException::withMessages(['class_section_id' => 'Registration is closed for this semester.']);
        }

        DB::transaction(function () use ($student, $enrolment) {
            $enrolment->update(['status' => 'dropped']);
            AuditLog::record('subject_enrolment.dropped', $student->user, $enrolment);
        });
    }

    /**
     * Why the student cannot register, or null when they can.
     */
    public function blockedReason(Student $student, ClassSection $section): ?string
    {
        $curriculumId = $student->activeEnrolment?->curriculum_id;

        if ($student->status !== 'active' || ! $curriculumId) {
            return 'You do not have an active programme enrolment.';
        }
        if (! $this->isOpen($section->semester) || $section->results_status !== 'draft') {
            return 'Registration is closed for this semester.';
        }
        if (! DB::table('curriculum_subjects')->where('curriculum_id', $curriculumId)->where('subject_id', $section->subject_id)->exists()) {
            return 'This subject is not in your curriculum.';
        }

        $registered = $student->subjectEnrolments()->where('status', 'registered')
            ->whereHas('classSection', fn ($query) => $query
                ->where('subject_id', $section->subject_id)->where('semester_id', $section->semester_id))
            ->exists();
        if ($registered) {
            return 'You are already registered for this subject.';
        }

        $passed = $student->courseResults()->whereNotNull('published_at')->where('grade_point', '>', 0)
            ->join('class_sections', 'class_sections.id', '=', 'course_results.class_section_id')
            ->pluck('class_sections.subject_id');
        $missing = $section->subject->prerequisites()->whereNotIn('subjects.id', $passed)->pluck('code');
        if ($missing->isNotEmpty()) {
            return 'Prerequisite not completed: '.$missing->implode(', ').'.';
        }

        return $section->registrations()->count() >= $section->capacity ? 'This class is full.' : null;
    }

    private function isOpen(Semester $semester): bool
    {
        return today()->betweenIncluded($semester->registration_opens_on, $semester->registration_closes_on);
    }
}
