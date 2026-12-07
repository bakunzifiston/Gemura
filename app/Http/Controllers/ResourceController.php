<?php

namespace App\Http\Controllers;

use App\Crud\Presenter;
use App\Crud\Resource;
use App\Services\Farm\ResourceDeletionBlocked;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * One controller for every resource declared in config/crud.php. Authorization is a
 * policy check on the model; isolation comes from the model's global scope.
 */
class ResourceController extends Controller
{
    public function __construct(private readonly Presenter $presenter) {}

    public function index(Request $request): View|JsonResponse
    {
        $resource = $this->resource($request);
        $model = $resource->model();
        Gate::authorize('viewAny', $model);

        $query = $resource->customizeQuery($model::query())->with($resource->with());
        $this->search($query, $resource, (string) $request->query('q', ''));
        $this->filter($query, $resource, (array) $request->query('filter', []));

        [$column, $direction] = $this->sort($resource, $request);
        $rows = $query->orderBy($column, $direction)->orderBy((new $model)->getKeyName())->paginate(25)->withQueryString();
        $this->eagerLoadForPolicy($rows->getCollection(), $model);

        if ($request->expectsJson()) {
            $keys = ['id', ...array_map(fn ($f) => $f->key, $resource->indexFields())];

            return response()->json($rows->through(fn (Model $m) => $m->only($keys)));
        }

        return view('crud.index', [
            'resource' => $resource, 'rows' => $rows, 'presenter' => $this->presenter,
            'q' => (string) $request->query('q', ''), 'filters' => (array) $request->query('filter', []),
            'canCreate' => in_array('create', $resource->actions(), true) && Gate::allows('create', $model),
        ]);
    }

    public function create(Request $request): View
    {
        $resource = $this->resource($request);
        abort_unless(in_array('create', $resource->actions(), true), 404);
        Gate::authorize('create', $resource->model());

        $prefill = $this->prefill($resource, $request);

        return view('crud.form', ['resource' => $resource, 'record' => null, 'presenter' => $this->presenter, 'prefill' => $prefill]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $resource = $this->resource($request);
        abort_unless(in_array('create', $resource->actions(), true), 404);
        Gate::authorize('create', $resource->model());

        $data = $this->validated($request, $resource, null);
        $record = $resource->service()->create($resource, $data, $request->user());

        if ($request->expectsJson()) {
            return response()->json($record->only(['id', ...array_keys($data)]), 201);
        }

        return redirect()->route($resource->routeName('show'), $record->getKey())->with('status', __('crud.messages.created'));
    }

    public function show(Request $request, string $record): View|JsonResponse
    {
        $resource = $this->resource($request);
        $model = $this->find($resource, $record);
        Gate::authorize('view', $model);

        if ($request->expectsJson()) {
            return response()->json($model->only(['id', ...array_map(fn ($f) => $f->key, $resource->fields())]));
        }

        return view('crud.show', [
            'resource' => $resource, 'record' => $model, 'presenter' => $this->presenter,
            'related' => $this->related($resource, $model),
            'extra' => $resource->showData($model),
            'canEdit' => in_array('edit', $resource->actions(), true) && Gate::allows('update', $model),
            'canDelete' => in_array('delete', $resource->actions(), true) && Gate::allows('delete', $model),
        ]);
    }

    public function edit(Request $request, string $record): View
    {
        $resource = $this->resource($request);
        abort_unless(in_array('edit', $resource->actions(), true), 404);
        $model = $this->find($resource, $record);
        Gate::authorize('update', $model);

        return view('crud.form', ['resource' => $resource, 'record' => $model, 'presenter' => $this->presenter, 'prefill' => []]);
    }

    public function update(Request $request, string $record): RedirectResponse|JsonResponse
    {
        $resource = $this->resource($request);
        abort_unless(in_array('edit', $resource->actions(), true), 404);
        $model = $this->find($resource, $record);
        Gate::authorize('update', $model);

        $data = $this->validated($request, $resource, $model);
        $resource->service()->update($resource, $model, $data, $request->user());

        if ($request->expectsJson()) {
            return response()->json($model->only(['id', ...array_keys($data)]));
        }

        return redirect()->route($resource->routeName('show'), $model->getKey())->with('status', __('crud.messages.updated'));
    }

    public function destroy(Request $request, string $record): RedirectResponse|JsonResponse
    {
        $resource = $this->resource($request);
        abort_unless(in_array('delete', $resource->actions(), true), 404);
        $model = $this->find($resource, $record);
        Gate::authorize('delete', $model);

        try {
            $resource->service()->delete($resource, $model, $request->user());
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first();

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : redirect()->back()->with('error', $message);
        } catch (ResourceDeletionBlocked $e) {
            $message = __('crud.messages.delete_blocked').' '.collect($e->reasons)->map(fn ($r) => __("resources.blocked.{$r}"))->implode(' ');

            return $request->expectsJson()
                ? response()->json(['message' => $message, 'reasons' => $e->reasons], 422)
                : redirect()->back()->with('error', $message);
        }

        return $request->expectsJson()
            ? response()->json(null, 204)
            : redirect()->route($resource->routeName('index'))->with('status', __('crud.messages.deleted'));
    }

    private function resource(Request $request): Resource
    {
        return app($request->route()->defaults['_resource']);
    }

    /** Unknown or foreign ids are "not found": the model's scope removes other accounts' rows. */
    private function find(Resource $resource, string $id): Model
    {
        abort_unless(Str::isUuid($id), 404);

        return $resource->model()::query()->with($resource->with())->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Resource $resource, ?Model $record): array
    {
        $validator = Validator::make($request->all(), $resource->rules($record), [], $this->attributeNames($resource));

        return $validator->validate();
    }

    /**
     * @return array<string, string>
     */
    private function attributeNames(Resource $resource): array
    {
        return collect($resource->fields())->mapWithKeys(fn ($f) => [$f->key => mb_strtolower($this->presenter->label($resource, $f))])->all();
    }

    private function search($query, Resource $resource, string $term): void
    {
        $term = trim($term);

        if ($term === '' || $resource->searchable() === []) {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
        $query->where(function ($q) use ($resource, $like) {
            foreach ($resource->searchable() as $column) {
                $q->orWhere($column, 'ilike', $like);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filter($query, Resource $resource, array $filters): void
    {
        foreach ($resource->fields() as $field) {
            $value = $filters[$field->key] ?? null;

            if (! $field->filterable || ! is_string($value) || $value === '') {
                continue;
            }

            $valid = match ($field->type) {
                'enum' => $field->config['enum']::tryFrom($value) !== null,
                'choice' => in_array($value, $field->config['values'], true),
                'relation' => Str::isUuid($value),
                default => false,
            };

            if ($valid) {
                $query->where($field->key, $value);
            }
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function sort(Resource $resource, Request $request): array
    {
        $allowed = collect($resource->indexFields())->reject(fn ($f) => in_array($f->type, ['relation', 'computed', 'enum_array'], true))->pluck('key')->all();
        $column = $request->query('sort');
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        if (is_string($column) && in_array($column, $allowed, true)) {
            return [$column, $direction];
        }

        return $resource->orderBy();
    }

    /**
     * @return array<string, string>
     */
    private function prefill(Resource $resource, Request $request): array
    {
        $values = [];

        foreach ($resource->fields() as $field) {
            $value = $request->query($field->key);

            if ($field->isRelation() && is_string($value) && Str::isUuid($value)) {
                $values[$field->key] = $value;
            }
        }

        return $values;
    }

    /**
     * @return list<array{resource: resource, foreign_key: string, rows: Collection, can_create: bool}>
     */
    private function related(Resource $resource, Model $record): array
    {
        $sections = [];

        foreach ($resource->related() as [$class, $foreignKey, $limit]) {
            $limit ??= 10;
            $child = app($class);

            if (Gate::denies('viewAny', $child->model())) {
                continue;
            }

            $sections[] = [
                'resource' => $child,
                'foreign_key' => $foreignKey,
                'rows' => $this->eagerLoadForPolicy($child->customizeQuery($child->model()::query())->with($child->with())->where($child->model()::query()->getModel()->qualifyColumn($foreignKey), $record->getKey())
                    ->orderBy(...$child->orderBy())->limit($limit)->get(), $child->model()),
                'can_create' => in_array('create', $child->actions(), true) && Gate::allows('create', $child->model()),
            ];
        }

        return $sections;
    }

    /**
     * Loads what the row action checks (edit/delete) need, once for the whole list.
     *
     * @template T of \Illuminate\Database\Eloquent\Collection
     *
     * @param  T  $rows
     * @return T
     */
    private function eagerLoadForPolicy($rows, string $model)
    {
        $policy = Gate::getPolicyFor($model);
        $relations = $policy !== null && method_exists($policy, 'eagerRelations') ? $policy->eagerRelations() : [];

        if ($relations !== [] && $rows->isNotEmpty()) {
            $rows->loadMissing($relations);
        }

        return $rows;
    }
}
