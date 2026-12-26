<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\CurriculumSubject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CurriculumSubjectController extends CrudController
{
    protected string $model = CurriculumSubject::class;

    protected array $with = ['subject', 'curriculum.programme'];

    protected array $search = ['subject.name', 'subject.code'];

    protected array $filters = ['curriculum_id'];

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'curriculum_id' => ['required', 'integer', 'exists:programme_curriculums,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id', Rule::unique('curriculum_subjects')->where('curriculum_id', $request->input('curriculum_id'))->ignore($record)],
            'semester_number' => ['required', 'integer', 'between:1,20'],
            'is_core' => ['required', 'boolean'],
        ];
    }
}
