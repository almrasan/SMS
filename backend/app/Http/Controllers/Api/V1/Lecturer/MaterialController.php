<?php

namespace App\Http\Controllers\Api\V1\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\ClassSection;
use App\Services\Notifier;
use App\Services\PrivateFileService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialController extends Controller
{
    public function __construct(private PrivateFileService $files) {}

    public function index(Request $request, int $class): AnonymousResourceCollection
    {
        return JsonResource::collection($this->materials($request, $class)->latest('id')->get());
    }

    public function store(Request $request, int $class): JsonResource
    {
        $materials = $this->materials($request, $class);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file' => PrivateFileService::rules(['pdf', 'docx', 'pptx', 'xlsx', 'jpg', 'jpeg', 'png'], 20),
        ]);

        $material = $this->files->store($materials, "learning-materials/$class", $data['file'], ['title' => $data['title']], $request->user());
        $section = ClassSection::with('subject')->findOrFail($class);
        Notifier::students($section, "New material in {$section->subject->code}: {$material->title}", '/student/materials');

        return new JsonResource($material);
    }

    public function download(Request $request, int $class, int $material): StreamedResponse
    {
        return $this->files->download($this->materials($request, $class)->findOrFail($material));
    }

    public function destroy(Request $request, int $class, int $material): Response
    {
        $this->files->delete($this->materials($request, $class)->findOrFail($material), $request->user());

        return response()->noContent();
    }

    /** Only the lecturer's own classes; any other class returns 404. */
    private function materials(Request $request, int $class): HasMany
    {
        return ClassSection::where('lecturer_id', $request->user()->lecturer?->id)->findOrFail($class)->materials();
    }
}
