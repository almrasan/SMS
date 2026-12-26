<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicYearController extends CrudController
{
    protected string $model = AcademicYear::class;

    protected array $search = ['name'];

    protected string $orderBy = 'starts_on';

    protected string $direction = 'desc';

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('academic_years')->ignore($record)],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after:starts_on'],
        ];
    }
}
