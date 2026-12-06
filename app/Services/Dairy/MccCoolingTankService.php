<?php

namespace App\Services\Dairy;

use App\Models\MccCoolingTankProfile;
use App\Models\User;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;

class MccCoolingTankService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $duplicate = MccCoolingTankProfile::query()->where('tank_number', $this->value($model, $data, 'tank_number'))
            ->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists();

        if ($duplicate) {
            $this->fail('tank_number', 'duplicate_record');
        }

        return $data;
    }
}
