<?php

namespace App\Services\Farm;

use App\Enums\FarmProductionMode;
use App\Models\Animal;
use App\Models\Casts\PgTextArray;
use App\Models\Farm;
use App\Models\PigBatch;
use App\Models\PigFarrowing;
use App\Models\PoultryFlock;
use App\Models\Species;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FarmService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        if (blank($this->value($model, $data, 'code'))) {
            $data['code'] = $this->generateCode();
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        return array_keys(array_filter([
            'farm_has_animals' => Animal::query()->where('farm_id', $model->getKey())->exists(),
            'farm_has_flocks' => PoultryFlock::query()->where('farm_id', $model->getKey())->exists(),
            'farm_has_batches' => PigBatch::query()->where('farm_id', $model->getKey())->exists(),
            'farm_has_farrowings' => PigFarrowing::query()->where('farm_id', $model->getKey())->exists(),
        ]));
    }

    /**
     * Sets the production modes a farm pursues for one species (replaces earlier modes).
     *
     * @param  list<FarmProductionMode>  $modes
     */
    public function setFocus(Farm $farm, string $speciesId, array $modes, User $user): void
    {
        if ($modes === [] || ! Species::query()->whereKey($speciesId)->exists()) {
            throw ValidationException::withMessages(['modes' => __('resources.errors.focus_invalid')]);
        }

        $values = array_values(array_unique(array_map(fn (FarmProductionMode $m) => $m->value, $modes)));

        DB::transaction(function () use ($farm, $speciesId, $values, $user) {
            DB::table('farm_species_focus')->updateOrInsert(
                ['farm_id' => $farm->getKey(), 'species_id' => $speciesId],
                ['modes' => PgTextArray::format($values)],
            );

            $this->audit->record('farms.focus_set', 'farms', (string) $farm->getKey(), $user, ['species_id' => $speciesId, 'modes' => $values]);
        });
    }

    public function removeFocus(Farm $farm, string $speciesId, User $user): void
    {
        DB::transaction(function () use ($farm, $speciesId, $user) {
            DB::table('farm_species_focus')->where('farm_id', $farm->getKey())->where('species_id', $speciesId)->delete();
            $this->audit->record('farms.focus_removed', 'farms', (string) $farm->getKey(), $user, ['species_id' => $speciesId]);
        });
    }

    private function generateCode(): string
    {
        for ($i = 0; $i < 20; $i++) {
            $code = 'FRM-'.Str::upper(Str::random(6));

            // Farm codes are unique across ALL accounts (DB constraint), so look past the account scope.
            if (! DB::table('farms')->where('code', $code)->exists()) {
                return $code;
            }
        }

        $this->fail('code', 'code_generation_failed');
    }
}
