<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Student;
use App\Services\PrivateFileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Always works from the signed-in student's own record and registered classes.
 */
class AssignmentController extends Controller
{
    public function __construct(private PrivateFileService $files) {}

    public function index(Request $request): JsonResponse
    {
        $student = $this->student($request);
        $assignments = $this->assignments($student)
            ->with(['classSection.subject', 'submissions' => fn ($query) => $query->where('student_id', $student->id)])
            ->latest('due_at')->get();

        return response()->json(['data' => $assignments->map(fn (Assignment $assignment) => [
            ...$assignment->only('id', 'title', 'instructions'),
            'due_at' => $assignment->due_at->format('Y-m-d\TH:i'),
            'is_open' => $assignment->isOpen(),
            'class' => "{$assignment->classSection->subject->code} – {$assignment->classSection->subject->name} ({$assignment->classSection->code})",
            'submission' => $assignment->submissions->first(),
        ])]);
    }

    /** Hands in a file, or replaces the one handed in before. */
    public function submit(Request $request, int $assignment): JsonResponse
    {
        $student = $this->student($request);
        $assignment = $this->assignments($student)->findOrFail($assignment);
        abort_unless($assignment->isOpen(), 409, 'The due date has passed, so work can no longer be submitted.');

        $file = $request->validate([
            'file' => PrivateFileService::rules(['pdf', 'docx', 'pptx', 'xlsx', 'jpg', 'jpeg', 'png', 'zip'], 20),
        ])['file'];
        $folder = "assignment-submissions/{$assignment->id}";
        $submission = $assignment->submissions()->where('student_id', $student->id)->first();

        try {
            $submission = $submission
                ? $this->files->replace($submission, $folder, $file, $request->user())
                : $this->files->store($assignment->submissions(), $folder, $file, ['student_id' => $student->id], $request->user());
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Your work is already being submitted. Refresh the page.');
        }

        return response()->json(['data' => $submission], 201);
    }

    public function download(Request $request, int $assignment): StreamedResponse
    {
        $student = $this->student($request);

        return $this->files->download(
            $this->assignments($student)->findOrFail($assignment)->submissions()->where('student_id', $student->id)->firstOrFail(),
        );
    }

    private function assignments(Student $student): Builder
    {
        return Assignment::whereHas('classSection.registrations', fn ($query) => $query->where('student_id', $student->id));
    }

    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(404, 'No student record is linked to this account.');
    }
}
