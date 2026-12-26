<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\ClassSection;
use App\Models\LearningMaterial;
use App\Models\Student;
use App\Services\PrivateFileService;
use App\Services\RegistrationService;
use App\Services\ResultService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Always works from the signed-in student's own record; no student id is accepted from the client.
 */
class StudentPortalController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        $student = $this->student($request)->load('activeEnrolment.programme.department', 'activeEnrolment.curriculum');

        return response()->json(['data' => [
            'name' => $request->user()->name,
            'email' => $request->user()->email,
            'student_number' => $student->student_number,
            'date_of_birth' => $student->date_of_birth?->toDateString(),
            'phone' => $student->phone,
            'address' => $student->address,
            'status' => $student->status,
            'programme' => $student->activeEnrolment?->programme->name,
            'department' => $student->activeEnrolment?->programme->department->name,
            'curriculum' => $student->activeEnrolment?->curriculum->version,
        ]]);
    }

    public function documents(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->student($request)->documents()->latest('id')->get()]);
    }

    public function downloadDocument(Request $request, PrivateFileService $files, int $document): StreamedResponse
    {
        return $files->download($this->student($request)->documents()->findOrFail($document), $request->user());
    }

    public function materials(Request $request): JsonResponse
    {
        $sections = $this->classes($request)
            ->with(['subject', 'semester.academicYear', 'lecturer.user', 'materials' => fn ($query) => $query->latest('id')])->latest('id')->get();

        return response()->json(['data' => $sections->map(fn (ClassSection $section) => [
            'id' => $section->id, ...$this->describe($section), 'materials' => $section->materials,
        ])]);
    }

    public function downloadMaterial(Request $request, PrivateFileService $files, int $material): StreamedResponse
    {
        return $files->download(
            LearningMaterial::whereIn('class_section_id', $this->classes($request)->select('id'))->findOrFail($material),
        );
    }

    public function registrations(Request $request): JsonResponse
    {
        $enrolments = $this->student($request)->subjectEnrolments()->where('status', 'registered')
            ->with('classSection.subject', 'classSection.semester.academicYear', 'classSection.lecturer.user')->latest('id')->get();

        return response()->json(['data' => $enrolments->map(fn ($enrolment) => [
            'id' => $enrolment->id, ...$this->describe($enrolment->classSection),
        ])]);
    }

    public function availableClasses(Request $request, RegistrationService $registrations): JsonResponse
    {
        $student = $this->student($request);
        $sections = ClassSection::with('subject', 'semester.academicYear', 'lecturer.user')
            ->withCount('registrations')
            ->whereHas('semester', fn ($query) => $query
                ->whereDate('registration_opens_on', '<=', today())->whereDate('registration_closes_on', '>=', today()))
            ->whereIn('subject_id', fn ($query) => $query->select('subject_id')->from('curriculum_subjects')
                ->where('curriculum_id', $student->activeEnrolment?->curriculum_id))
            ->get();

        return response()->json(['data' => $sections->map(fn (ClassSection $section) => [
            'id' => $section->id,
            ...$this->describe($section),
            'places_left' => max(0, $section->capacity - $section->registrations_count),
            'blocked_reason' => $registrations->blockedReason($student, $section),
        ])]);
    }

    public function register(Request $request, RegistrationService $registrations): JsonResponse
    {
        $data = $request->validate(['class_section_id' => ['required', 'integer', 'exists:class_sections,id']]);
        $enrolment = $registrations->register($this->student($request), (int) $data['class_section_id']);

        return response()->json(['data' => ['id' => $enrolment->id]], 201);
    }

    public function drop(Request $request, RegistrationService $registrations, int $enrolment): Response
    {
        $registrations->drop($this->student($request), $enrolment);

        return response()->noContent();
    }

    public function attendance(Request $request): JsonResponse
    {
        $records = AttendanceRecord::where('student_id', $this->student($request)->id)
            ->with('classSession.classSection.subject')->get()->groupBy('classSession.class_section_id');

        return response()->json(['data' => $records->map(fn ($group, $id) => [
            'id' => $id,
            'subject' => $group[0]->classSession->classSection->subject->name,
            'code' => $group[0]->classSession->classSection->subject->code,
            'sessions' => $group->count(),
            ...collect(['present', 'late', 'excused', 'absent'])->mapWithKeys(fn ($status) => [$status => $group->where('status', $status)->count()]),
        ])->values()]);
    }

    public function results(Request $request, ResultService $results): JsonResponse
    {
        return response()->json(['data' => $results->transcript($this->student($request))]);
    }

    public function resultSheet(Request $request, ResultService $results): Response
    {
        $student = $this->student($request)->load('user', 'activeEnrolment.programme');

        return Pdf::loadView('reports.result-sheet', ['student' => $student, 'transcript' => $results->transcript($student)])
            ->setOption('isFontSubsettingEnabled', true)
            ->download("results-{$student->student_number}.pdf");
    }

    /** Classes the student is registered for now; dropped classes are left out. */
    private function classes(Request $request): Builder
    {
        return ClassSection::whereRelation('registrations', 'student_id', $this->student($request)->id);
    }

    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(404, 'No student record is linked to this account.');
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(ClassSection $section): array
    {
        return [
            'code' => $section->subject->code,
            'subject' => $section->subject->name,
            'credits' => $section->subject->credits,
            'section' => $section->code,
            'semester' => $section->semester->academicYear->name.' · '.$section->semester->name,
            'lecturer' => $section->lecturer->user->name,
            'timetable' => $section->timetable,
        ];
    }
}
