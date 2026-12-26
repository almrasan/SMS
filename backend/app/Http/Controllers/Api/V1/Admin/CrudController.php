<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Shared list/create/update/delete behaviour. Subclasses declare the model and its rules.
 */
abstract class CrudController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;

    /** @var array<int, string> */
    protected array $with = [];

    /** @var array<int, string> Columns, or relation.column */
    protected array $search = ['name'];

    /** @var array<int, string> */
    protected array $filters = [];

    protected string $orderBy = 'id';

    protected string $direction = 'asc';

    /**
     * @return array<string, mixed>
     */
    abstract protected function rules(Request $request, ?Model $record): array;

    protected function query(): Builder
    {
        return $this->model::query()->with($this->with);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function persist(Model $record, array $data): void
    {
        $record->fill($data)->save();
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['integer', 'between:1,500'],
        ]);
        $query = $this->query();

        if ($request->filled('search')) {
            $term = '%'.addcslashes($request->string('search'), '%_\\').'%';
            $query->where(function (Builder $query) use ($term) {
                foreach ($this->search as $column) {
                    if (str_contains($column, '.')) {
                        [$relation, $field] = explode('.', $column);
                        $query->orWhereRelation($relation, $field, 'like', $term);
                    } else {
                        $query->orWhere($column, 'like', $term);
                    }
                }
            });
        }

        foreach ($this->filters as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->string($filter)->toString());
            }
        }

        return JsonResource::collection(
            $query->orderBy($this->orderBy, $this->direction)->paginate($request->integer('per_page', 15)),
        );
    }

    public function show(string $id): JsonResource
    {
        return new JsonResource($this->query()->findOrFail($id));
    }

    public function store(Request $request): JsonResource
    {
        return $this->save($request, new $this->model);
    }

    public function update(Request $request, string $id): JsonResource
    {
        return $this->save($request, $this->model::query()->findOrFail($id));
    }

    public function destroy(Request $request, string $id): Response
    {
        $record = $this->model::query()->findOrFail($id);

        try {
            DB::transaction(function () use ($request, $record) {
                AuditLog::record($this->action('deleted'), $request->user(), $record, $record->attributesToArray());
                $record->delete();
            });
        } catch (QueryException $exception) {
            // SQLSTATE 23000: other records still reference this one.
            abort_if($exception->getCode() === '23000', 409, 'This record is in use and cannot be deleted.');
            throw $exception;
        }

        return response()->noContent();
    }

    private function save(Request $request, Model $record): JsonResource
    {
        $data = $request->validate($this->rules($request, $record->exists ? $record : null));
        $action = $this->action($record->exists ? 'updated' : 'created');

        DB::transaction(function () use ($request, $record, $data, $action) {
            $this->persist($record, $data);
            AuditLog::record($action, $request->user(), $record, $data);
        });

        // Reload with relations; the flag makes Laravel answer 201 for new records.
        $saved = $this->query()->findOrFail($record->getKey());
        $saved->wasRecentlyCreated = $record->wasRecentlyCreated;

        return new JsonResource($saved);
    }

    private function action(string $verb): string
    {
        return str(class_basename($this->model))->snake().'.'.$verb;
    }
}
