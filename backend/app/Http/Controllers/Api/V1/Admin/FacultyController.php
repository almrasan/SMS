<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Faculty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FacultyController extends CrudController
{
    protected string $model = Faculty::class;

    protected array $search = ['code', 'name'];

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('faculties')->ignore($record)],
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
