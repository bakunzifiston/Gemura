<?php

namespace App\Services\Farm;

use App\Enums\AnimalGender;
use App\Enums\BreedingMethod;
use App\Models\Animal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class AnimalBreedingService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $animal = Animal::query()->with('species')->findOrFail($this->value($model, $data, 'animal_id'));

        if ($animal->gender !== AnimalGender::Female) {
            $this->fail('animal_id', 'breeding_requires_female');
        }

        if (AnimalService::isTerminal($animal->status)) {
            $this->fail('animal_id', 'animal_not_active');
        }

        $breeding = Carbon::parse($this->value($model, $data, 'breeding_date'))->startOfDay();

        if ($breeding->lt($animal->date_of_birth->startOfDay()) || $breeding->gt(now()->endOfDay())) {
            $this->fail('breeding_date', 'date_out_of_range');
        }

        if (filled($heat = $this->value($model, $data, 'heat_date')) && Carbon::parse($heat)->startOfDay()->gt($breeding)) {
            $this->fail('heat_date', 'heat_after_breeding');
        }

        if (filled($bullId = $this->value($model, $data, 'bull_animal_id'))) {
            $bull = Animal::query()->findOrFail($bullId);

            match (true) {
                $bull->getKey() === $animal->getKey() => $this->fail('bull_animal_id', 'bull_is_self'),
                $bull->gender !== AnimalGender::Male => $this->fail('bull_animal_id', 'bull_must_be_male'),
                $bull->species_id !== $animal->species_id => $this->fail('bull_animal_id', 'parent_species_mismatch'),
                default => null,
            };
        }

        $method = $this->value($model, $data, 'method');
        $method = $method instanceof BreedingMethod ? $method : BreedingMethod::from($method);

        if ($method === BreedingMethod::Natural && blank($this->value($model, $data, 'bull_animal_id')) && blank($this->value($model, $data, 'bull_name'))) {
            $this->fail('bull_name', 'natural_requires_bull');
        }

        if ($method === BreedingMethod::ArtificialInsemination && blank($this->value($model, $data, 'semen_code'))) {
            $this->fail('semen_code', 'ai_requires_semen');
        }

        $expected = $this->value($model, $data, 'expected_calving_date');

        if (blank($expected)) {
            $days = config('livestock.gestation_days.'.strtolower((string) $animal->species?->code));
            $data['expected_calving_date'] = $days ? $breeding->copy()->addDays((int) $days)->format('Y-m-d') : null;
        } elseif (Carbon::parse($expected)->startOfDay()->lt($breeding)) {
            $this->fail('expected_calving_date', 'expected_before_breeding');
        }

        return $data;
    }
}
