<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Announcement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends CrudController
{
    protected string $model = Announcement::class;

    protected array $search = ['title'];

    protected string $orderBy = 'published_at';

    protected string $direction = 'desc';

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'audience' => ['required', Rule::in(['all', 'lecturer', 'student'])],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        if (! $record->exists) {
            $data += ['published_at' => now(), 'created_by' => request()->user()->id];
        }

        parent::persist($record, $data);
    }
}
