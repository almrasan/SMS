<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Department;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends CrudController
{
    protected string $model = Department::class;

    protected array $with = ['faculty'];

    protected array $search = ['code', 'name'];

    protected array $filters = ['faculty_id'];

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'faculty_id' => ['required', 'integer', 'exists:faculties,id'],
            'code' => ['required', 'string', 'max:20', Rule::unique('departments')->ignore($record)],
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
