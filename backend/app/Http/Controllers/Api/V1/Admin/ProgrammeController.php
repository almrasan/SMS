<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Programme;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProgrammeController extends CrudController
{
    protected string $model = Programme::class;

    protected array $with = ['department'];

    protected array $search = ['code', 'name'];

    protected array $filters = ['department_id'];

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:20', Rule::unique('programmes')->ignore($record)],
            'name' => ['required', 'string', 'max:255'],
            'duration_semesters' => ['required', 'integer', 'between:1,20'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
