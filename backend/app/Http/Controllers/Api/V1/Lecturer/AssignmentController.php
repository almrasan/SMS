<?php

namespace App\Http\Controllers\Api\V1\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AuditLog;
use App\Models\ClassSection;
use App\Services\Notifier;
use App\Services\PrivateFileService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssignmentController extends Controller
{
    public function index(Request $request, int $class): AnonymousResourceCollection
    {
        return JsonResource::collection($this->assignments($request, $class)->with('submissions')->latest('due_at')->get());
    }

    public function store(Request $request, int $class): JsonResource
    {
        return $this->save($request, $this->assignments($request, $class)->make(), ['after:now']);
    }

    /** The due date may move either way, for example to give more time. */
    public function update(Request $request, int $class, int $assignment): JsonResource
    {
        return $this->save($request, $this->assignments($request, $class)->findOrFail($assignment));
    }

    public function destroy(Request $request, int $class, int $assignment): Response
    {
        $assignment = $this->assignments($request, $class)->findOrFail($assignment);

        DB::transaction(function () use ($request, $assignment) {
            Assignment::lockForUpdate()->findOrFail($assignment->id);
            abort_if($assignment->submissions()->exists(), 409, 'Students have submitted work, so this assignment cannot be deleted.');
            AuditLog::record('assignment.deleted', $request->user(), $assignment, $assignment->attributesToArray());
            $assignment->delete();
        });

        return response()->noContent();
    }

    public function download(Request $request, PrivateFileService $files, int $class, int $assignment, int $submission): StreamedResponse
    {
        return $files->download(
            $this->assignments($request, $class)->findOrFail($assignment)->submissions()->findOrFail($submission),
        );
    }

    /**
     * @param  array<int, string>  $dueRules
     */
    private function save(Request $request, Assignment $assignment, array $dueRules = []): JsonResource
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'due_at' => ['required', 'date_format:Y-m-d\TH:i', ...$dueRules],
        ], ['due_at.after' => 'The due date must be in the future.'], ['due_at' => 'due date']);
        $action = $assignment->exists ? 'assignment.updated' : 'assignment.created';

        DB::transaction(function () use ($request, $assignment, $data, $action) {
            $assignment->fill($data)->save();
            AuditLog::record($action, $request->user(), $assignment, $data);

            $section = $assignment->classSection()->with('subject')->firstOrFail();
            if ($assignment->wasRecentlyCreated) {
                Notifier::students($section, "New assignment in {$section->subject->code}: {$assignment->title}", '/student/assignments');
            } elseif ($assignment->wasChanged('due_at')) {
                Notifier::students($section, "Due date changed in {$section->subject->code}: {$assignment->title}", '/student/assignments');
            }
        });

        return new JsonResource($assignment);
    }

    /** Only the lecturer's own classes; any other class returns 404. */
    private function assignments(Request $request, int $class): HasMany
    {
        return ClassSection::where('lecturer_id', $request->user()->lecturer?->id)->findOrFail($class)->assignments();
    }
}
