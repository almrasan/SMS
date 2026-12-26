<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\AuditLog;
use App\Models\GradeScale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GradeScaleController extends CrudController
{
    protected string $model = GradeScale::class;

    protected array $with = ['bands'];

    protected array $search = ['name'];

    protected string $orderBy = 'id';

    protected string $direction = 'desc';

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('grade_scales')->ignore($record)],
            'bands' => ['required', 'array', 'min:2', 'max:20'],
            'bands.*.grade' => ['required', 'string', 'max:5', 'distinct'],
            'bands.*.min_percent' => ['required', 'numeric', 'decimal:0,2', 'between:0,100', 'distinct'],
            'bands.*.grade_point' => ['required', 'numeric', 'decimal:0,2', 'between:0,4'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        abort_if($record->approved_at !== null, 409, 'An approved scale is locked. Create a new version instead.');

        if (! collect($data['bands'])->contains(fn (array $band) => (float) $band['min_percent'] === 0.0)) {
            throw ValidationException::withMessages(['bands' => 'One grade must start at 0%.']);
        }

        $record->fill(['name' => $data['name']])->save();
        $record->bands()->delete();
        $record->bands()->createMany($data['bands']);
    }

    public function destroy(Request $request, string $id): Response
    {
        abort_if(GradeScale::findOrFail($id)->approved_at !== null, 409, 'An approved scale cannot be deleted.');

        return parent::destroy($request, $id);
    }

    /**
     * Confirms the institute has approved this scale and uses it for new results.
     */
    public function approve(Request $request, string $id): JsonResource
    {
        $scale = GradeScale::findOrFail($id);

        DB::transaction(function () use ($request, $scale) {
            GradeScale::where('is_active', true)->update(['is_active' => false]);
            $scale->forceFill([
                'is_active' => true,
                'approved_at' => $scale->approved_at ?? now(),
                'approved_by' => $scale->approved_by ?? $request->user()->id,
            ])->save();
            AuditLog::record('grade_scale.approved', $request->user(), $scale);
        });

        return new JsonResource($scale->load('bands'));
    }
}
