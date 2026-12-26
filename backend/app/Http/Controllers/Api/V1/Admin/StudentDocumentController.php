<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Services\StudentDocumentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentDocumentController extends Controller
{
    public function __construct(private StudentDocumentService $documents) {}

    public function index(Student $student): AnonymousResourceCollection
    {
        return JsonResource::collection($student->documents()->latest('id')->get());
    }

    public function store(Request $request, Student $student): JsonResource
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(StudentDocument::TYPES)],
            // mimes checks the content, extensions the name; both must be allowed.
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        return new JsonResource($this->documents->store($student, $data['file'], $data['type'], $request->user()));
    }

    public function download(Request $request, Student $student, StudentDocument $document): StreamedResponse
    {
        return $this->documents->download($document, $request->user());
    }

    public function destroy(Request $request, Student $student, StudentDocument $document): Response
    {
        $this->documents->delete($document, $request->user());

        return response()->noContent();
    }
}
