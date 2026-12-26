<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SubjectController extends CrudController
{
    protected string $model = Subject::class;

    protected array $with = ['department', 'prerequisites:id,code,name'];

    protected array $search = ['code', 'name'];

    protected array $filters = ['department_id'];

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:20', Rule::unique('subjects')->ignore($record)],
            'name' => ['required', 'string', 'max:255'],
            'credits' => ['required', 'numeric', 'decimal:0,1', 'between:0,30'],
            'prerequisite_ids' => ['array'],
            'prerequisite_ids.*' => ['integer', 'distinct', 'exists:subjects,id'],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        $record->fill(Arr::except($data, 'prerequisite_ids'))->save();

        if (array_key_exists('prerequisite_ids', $data)) {
            $this->rejectCycles($record->getKey(), $data['prerequisite_ids']);
            $record->prerequisites()->sync($data['prerequisite_ids']);
        }
    }

    /**
     * A subject may not require itself, directly or through other subjects.
     *
     * @param  array<int, int|string>  $ids
     */
    private function rejectCycles(int $subjectId, array $ids): void
    {
        $seen = [];
        $pending = array_map(intval(...), $ids);

        while ($pending !== []) {
            if (in_array($subjectId, $pending, true)) {
                throw ValidationException::withMessages(['prerequisite_ids' => 'A subject cannot depend on itself.']);
            }
            $seen = [...$seen, ...$pending];
            $pending = DB::table('subject_prerequisites')
                ->whereIn('subject_id', $pending)
                ->whereNotIn('prerequisite_id', $seen)
                ->pluck('prerequisite_id')->map(intval(...))->unique()->all();
        }
    }
}
