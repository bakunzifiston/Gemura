<?php

namespace App\Services\Farm;

use App\Enums\AnimalGender;
use App\Models\Animal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PigFarrowingService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $date = Carbon::parse($this->value($model, $data, 'farrowing_date'))->startOfDay();

        if ($date->gt(now()->endOfDay())) {
            $this->fail('farrowing_date', 'date_out_of_range');
        }

        if (filled($sowId = $this->value($model, $data, 'sow_animal_id'))) {
            $sow = Animal::query()->findOrFail($sowId);

            if ($sow->gender !== AnimalGender::Female) {
                $this->fail('sow_animal_id', 'breeding_requires_female');
            }

            if ($date->lte($sow->date_of_birth->startOfDay())) {
                $this->fail('farrowing_date', 'date_out_of_range');
            }
        }

        foreach (['live_born', 'stillborn', 'mummified'] as $key) {
            if ($creating || array_key_exists($key, $data)) {
                $data[$key] = (int) ($data[$key] ?? 0);
            }
        }

        return $data;
    }
}
