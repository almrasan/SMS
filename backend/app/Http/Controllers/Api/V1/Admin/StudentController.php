<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends CrudController
{
    protected string $model = Student::class;

    protected array $with = ['user:id,name,email,is_active', 'activeEnrolment.programme', 'activeEnrolment.curriculum'];

    protected array $search = ['student_number', 'user.name', 'user.email'];

    protected array $filters = ['status'];

    protected string $orderBy = 'id';

    protected string $direction = 'desc';

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'suspended', 'graduated', 'withdrawn'])],
        ];
    }
}
