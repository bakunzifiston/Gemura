<?php

namespace App\Services\Farm;

use App\Enums\AnimalGender;
use App\Enums\CalvingOutcome;
use App\Models\Animal;
use App\Models\AnimalCalving;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class AnimalCalvingService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $mother = Animal::query()->findOrFail($this->value($model, $data, 'mother_id'));

        if ($mother->gender !== AnimalGender::Female) {
            $this->fail('mother_id', 'breeding_requires_female');
        }

        $date = Carbon::parse($this->value($model, $data, 'calving_date'))->startOfDay();

        if ($date->lte($mother->date_of_birth->startOfDay()) || $date->gt(now()->endOfDay())) {
            $this->fail('calving_date', 'date_out_of_range');
        }

        $outcome = $this->value($model, $data, 'outcome');
        $outcome = $outcome instanceof CalvingOutcome ? $outcome : CalvingOutcome::from($outcome);

        if (filled($calfId = $this->value($model, $data, 'calf_id'))) {
            if ($outcome !== CalvingOutcome::Live) {
                $this->fail('calf_id', 'calf_requires_live');
            }

            $calf = Animal::query()->findOrFail($calfId);

            match (true) {
                $calf->getKey() === $mother->getKey() => $this->fail('calf_id', 'calf_is_mother'),
                $calf->species_id !== $mother->species_id => $this->fail('calf_id', 'parent_species_mismatch'),
                $calf->mother_id !== null && $calf->mother_id !== $mother->getKey() => $this->fail('calf_id', 'calf_has_other_mother'),
                AnimalCalving::query()->where('calf_id', $calfId)->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists() => $this->fail('calf_id', 'calf_already_linked'),
                default => null,
            };
        }

        return $data;
    }

    /** The calf becomes the mother's offspring ("maintain animal relationships"). */
    protected function afterSave(Model $model, array $data, bool $creating, User $user): void
    {
        if ($model->calf_id !== null) {
            Animal::query()->whereKey($model->calf_id)->whereNull('mother_id')->update(['mother_id' => $model->mother_id]);
        }
    }
}
