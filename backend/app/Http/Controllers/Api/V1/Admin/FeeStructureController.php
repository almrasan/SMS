<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\FeeStructure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeeStructureController extends CrudController
{
    protected string $model = FeeStructure::class;

    protected array $with = ['programme'];

    protected array $filters = ['programme_id', 'category'];

    protected string $orderBy = 'name';

    protected function rules(Request $request, ?Model $record): array
    {
        return [
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(FeeStructure::CATEGORIES)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
