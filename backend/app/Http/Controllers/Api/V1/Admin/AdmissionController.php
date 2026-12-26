<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\AdmissionRecord;
use App\Services\AdmissionService;
use App\Services\NumberSequence;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;

class AdmissionController extends CrudController
{
    protected string $model = AdmissionRecord::class;

    protected array $with = ['programme', 'academicYear'];

    protected array $search = ['application_number', 'name', 'email'];

    protected array $filters = ['status', 'programme_id'];

    protected string $orderBy = 'id';

    protected string $direction = 'desc';

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'programme_id' => ['required', 'integer', 'exists:programmes,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before:today'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        abort_if($record->exists && $record->status !== 'pending', 409, 'Only pending applications can be changed.');

        if (! $record->exists) {
            $record->application_number = app(NumberSequence::class)->next('APP');
        }

        parent::persist($record, $data);
    }

    public function destroy(Request $request, string $id): Response
    {
        abort_if(AdmissionRecord::findOrFail($id)->status !== 'pending', 409, 'Reviewed applications are kept as history.');

        return parent::destroy($request, $id);
    }

    public function approve(Request $request, AdmissionService $service, string $id): JsonResource
    {
        return new JsonResource($service->approve((int) $id, $request->user()));
    }

    public function reject(Request $request, AdmissionService $service, string $id): JsonResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        return new JsonResource($service->reject((int) $id, $request->user(), $data['reason']));
    }
}
