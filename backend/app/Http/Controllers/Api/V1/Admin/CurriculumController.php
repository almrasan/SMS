<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Curriculum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CurriculumController extends CrudController
{
    protected string $model = Curriculum::class;

    protected array $with = ['programme'];

    protected array $search = ['version', 'programme.name'];

    protected array $filters = ['programme_id'];

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'programme_id' => ['required', 'integer', 'exists:programmes,id'],
            'version' => ['required', 'string', 'max:50', Rule::unique('programme_curriculums')->where('programme_id', $request->input('programme_id'))->ignore($record)],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
