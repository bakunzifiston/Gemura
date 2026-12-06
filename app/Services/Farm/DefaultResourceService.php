<?php

namespace App\Services\Farm;

use App\Crud\Resource;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Create / update / delete with a transaction and an audit entry. Subclasses add
 * the business rules of a resource through the hooks.
 */
class DefaultResourceService
{
    public function __construct(protected readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data  validated input
     */
    public function create(Resource $resource, array $data, User $user): Model
    {
        $data = $this->normalise($resource, $data);

        return DB::transaction(function () use ($resource, $data, $user) {
            $model = new ($resource->model());
            $data = $this->beforeSave($model, $data, true, $user);

            $model->fill($data);

            if (in_array('created_by', $model->getFillable(), true)) {
                $model->setAttribute('created_by', $user->getKey());
            }

            $model->save();
            $this->afterSave($model, $data, true, $user);

            $this->audit->record("{$resource->slug()}.created", $model->getTable(), (string) $model->getKey(), $user, $this->plain($data));

            return $model;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Resource $resource, Model $model, array $data, User $user): Model
    {
        $data = $this->normalise($resource, $data);

        return DB::transaction(function () use ($resource, $model, $data, $user) {
            $data = $this->beforeSave($model, $data, false, $user);
            $before = $this->plain($model->only(array_keys($data)));

            $model->fill($data);
            $dirty = array_keys($model->getDirty());

            if (in_array('updated_by', $model->getFillable(), true)) {
                $model->setAttribute('updated_by', $user->getKey());
            }

            $model->save();
            $this->afterSave($model, $data, false, $user);

            $after = $this->plain($model->only($dirty));
            $this->audit->record("{$resource->slug()}.updated", $model->getTable(), (string) $model->getKey(), $user, [
                'before' => array_intersect_key($before, $after),
                'after' => $after,
            ]);

            return $model;
        });
    }

    /**
     * @throws ResourceDeletionBlocked
     */
    public function delete(Resource $resource, Model $model, User $user): void
    {
        DB::transaction(function () use ($resource, $model, $user) {
            $reasons = $this->deletionBlockers($model);

            if ($reasons !== []) {
                throw new ResourceDeletionBlocked($reasons);
            }

            $snapshot = $this->plain($model->only($model->getFillable()));
            $model->delete();
            $this->afterDelete($model, $user);

            $this->audit->record("{$resource->slug()}.deleted", $model->getTable(), (string) $model->getKey(), $user, $snapshot);
        });
    }

    /**
     * Business-rule validation and normalisation before the model is filled.
     * Throw Illuminate\Validation\ValidationException to reject.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function afterSave(Model $model, array $data, bool $creating, User $user): void {}

    /**
     * JSON fields arrive as text from forms; store them as decoded arrays (empty → null).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalise(Resource $resource, array $data): array
    {
        foreach ($resource->fields() as $field) {
            if ($field->type === 'json' && array_key_exists($field->key, $data) && is_string($data[$field->key])) {
                $data[$field->key] = trim($data[$field->key]) === '' ? null : json_decode($data[$field->key], true);
            }
        }

        return $data;
    }

    protected function afterDelete(Model $model, User $user): void {}

    /**
     * The submitted value, or the stored one when the field was not submitted.
     *
     * @param  array<string, mixed>  $data
     */
    protected function value(Model $model, array $data, string $key): mixed
    {
        return array_key_exists($key, $data) ? $data[$key] : $model->getAttribute($key);
    }

    protected function fail(string $field, string $messageKey): never
    {
        throw ValidationException::withMessages([$field => __("resources.errors.{$messageKey}")]);
    }

    /**
     * @return list<string> reasons (translation keys of resources.php "blocked.*") why the record must not be deleted
     */
    protected function deletionBlockers(Model $model): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function plain(array $data): array
    {
        return array_map(function ($v) {
            return match (true) {
                $v instanceof BackedEnum => $v->value,
                $v instanceof \DateTimeInterface => $v->format('Y-m-d H:i:s'),
                is_array($v) => $this->plain($v),
                default => $v,
            };
        }, $data);
    }
}
