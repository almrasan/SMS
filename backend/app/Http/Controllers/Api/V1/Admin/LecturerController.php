<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Lecturer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LecturerController extends CrudController
{
    protected string $model = Lecturer::class;

    protected array $with = ['user:id,name,email,is_active', 'department'];

    protected array $search = ['staff_number', 'user.name', 'user.email'];

    protected array $filters = ['department_id'];

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($record?->user_id)],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'staff_number' => ['required', 'string', 'max:30', Rule::unique('lecturers')->ignore($record)],
            'title' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * New accounts get an unknown random password; an administrator issues one from the Users page.
     */
    protected function persist(Model $record, array $data): void
    {
        $user = $record->exists ? $record->user : new User(['password' => Str::password(32)]);
        $user->fill(Arr::only($data, ['name', 'email']))->save();
        $user->assignRole('lecturer');

        $record->fill([...Arr::except($data, ['name', 'email']), 'user_id' => $user->id])->save();
    }
}
