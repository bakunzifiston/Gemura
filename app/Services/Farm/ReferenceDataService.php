<?php

namespace App\Services\Farm;

use App\Models\Breed;
use App\Models\Species;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Species and breeds are global reference data (platform-managed). Records in use by any
 * account are protected; the checks look past account scoping on purpose.
 */
class ReferenceDataService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        if (isset($data['code'])) {
            $data['code'] = mb_strtoupper(trim($data['code']));
        }

        if ($model instanceof Breed && filled($name = $data['name'] ?? $model->name)
            && Breed::query()->where('species_id', $data['species_id'] ?? $model->species_id)->whereRaw('lower(trim(name)) = ?', [mb_strtolower(trim((string) $name))])
                ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists()) {
            $this->fail('name', 'breed_duplicate_name');
        }

        if ($model instanceof Breed && ! $creating && isset($data['species_id']) && $data['species_id'] !== $model->species_id && $this->breedInUse($model)) {
            $this->fail('species_id', 'breed_in_use');
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        return match (true) {
            $model instanceof Species => array_keys(array_filter([
                'species_has_breeds' => DB::table('breeds')->where('species_id', $model->getKey())->exists(),
                'species_in_use' => DB::table('animals')->where('species_id', $model->getKey())->exists(),
            ])),
            $model instanceof Breed => array_keys(array_filter(['breed_in_use' => $this->breedInUse($model)])),
            default => [],
        };
    }

    private function breedInUse(Model $breed): bool
    {
        return DB::table('animals')->where('breed_id', $breed->getKey())->exists()
            || DB::table('poultry_flocks')->where('breed_id', $breed->getKey())->exists()
            || DB::table('pig_batches')->where('breed_id', $breed->getKey())->exists();
    }
}
