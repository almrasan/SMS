<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SemesterController extends CrudController
{
    protected string $model = Semester::class;

    protected array $with = ['academicYear'];

    protected array $search = ['name', 'academicYear.name'];

    protected array $filters = ['academic_year_id'];

    protected string $orderBy = 'starts_on';

    protected string $direction = 'desc';

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name' => ['required', 'string', 'max:50', Rule::unique('semesters')->where('academic_year_id', $request->input('academic_year_id'))->ignore($record)],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after:starts_on'],
            'registration_opens_on' => ['required', 'date_format:Y-m-d'],
            'registration_closes_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:registration_opens_on', 'before_or_equal:ends_on'],
        ];
    }
}
