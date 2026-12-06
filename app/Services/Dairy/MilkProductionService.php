<?php

namespace App\Services\Dairy;

use App\Enums\AnimalGender;
use App\Models\Animal;
use App\Models\MilkProduction;
use App\Models\MilkSale;
use App\Models\User;
use App\Services\Farm\DefaultResourceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class MilkProductionService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $date = Carbon::parse($this->value($model, $data, 'production_date'))->startOfDay();

        if (filled($animalId = $this->value($model, $data, 'animal_id'))) {
            $animal = Animal::query()->findOrFail($animalId);

            if ($animal->gender !== AnimalGender::Female) {
                $this->fail('animal_id', 'milk_requires_female');
            }

            if ($date->lt($animal->date_of_birth->startOfDay())) {
                $this->fail('production_date', 'before_birth');
            }

            if (filled($farmId = $this->value($model, $data, 'farm_id')) && $animal->farm_id !== null && $animal->farm_id !== $farmId) {
                $this->fail('farm_id', 'animal_other_farm');
            }

            $duplicate = MilkProduction::query()->where('animal_id', $animalId)->whereDate('production_date', $date)
                ->where('session', $this->value($model, $data, 'session'))
                ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists();

            if ($duplicate) {
                $this->fail('session', 'duplicate_record');
            }
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        return array_keys(array_filter(['production_has_sales' => MilkSale::query()->where('milk_production_id', $model->getKey())->exists()]));
    }
}
