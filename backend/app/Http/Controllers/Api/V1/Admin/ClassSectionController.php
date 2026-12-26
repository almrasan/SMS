<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\ClassSection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClassSectionController extends CrudController
{
    protected string $model = ClassSection::class;

    protected array $with = ['semester.academicYear', 'subject', 'lecturer.user:id,name'];

    protected array $search = ['code', 'subject.name', 'subject.code'];

    protected array $filters = ['semester_id', 'results_status'];

    protected string $orderBy = 'id';

    protected string $direction = 'desc';

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'lecturer_id' => ['required', 'integer', 'exists:lecturers,id'],
            'code' => ['required', 'string', 'max:20', Rule::unique('class_sections')->where('semester_id', $request->input('semester_id'))->where('subject_id', $request->input('subject_id'))->ignore($record)],
            'capacity' => ['required', 'integer', 'between:1,1000'],
            'timetable' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function query(): Builder
    {
        return parent::query()->withCount('registrations');
    }

    protected function persist(Model $record, array $data): void
    {
        $record->fill($data);

        if ($record->exists) {
            if ($record->isDirty(['semester_id', 'subject_id']) && $record->enrolments()->exists()) {
                throw ValidationException::withMessages(['subject_id' => 'The subject and semester cannot change after students register.']);
            }
            if ($record->capacity < $record->registrations()->count()) {
                throw ValidationException::withMessages(['capacity' => 'Capacity is below the number of registered students.']);
            }
        }

        $record->save();
    }
}
