<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\LecturerQualification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class LecturerQualificationController extends CrudController
{
    protected string $model = LecturerQualification::class;

    protected array $search = ['title', 'institution'];

    protected array $filters = ['lecturer_id'];

    protected string $orderBy = 'year';

    protected string $direction = 'desc';

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'lecturer_id' => ['required', 'integer', 'exists:lecturers,id'],
            'title' => ['required', 'string', 'max:255'],
            'institution' => ['required', 'string', 'max:255'],
            'year' => ['required', 'integer', 'between:1950,'.now()->year],
        ];
    }
}
