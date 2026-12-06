<?php

namespace App\Services\Farm;

use App\Models\Animal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class AnimalWeightService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $animal = Animal::query()->findOrFail($this->value($model, $data, 'animal_id'));
        $at = Carbon::parse($this->value($model, $data, 'recorded_at'));

        if ($at->startOfDay()->lt($animal->date_of_birth->startOfDay())) {
            $this->fail('recorded_at', 'before_birth');
        }

        if ($at->gt(now()->addDay())) {
            $this->fail('recorded_at', 'date_in_future');
        }

        return $data;
    }
}
