<?php

namespace App\Services\Dairy;

use App\Models\MccOperationalProfile;
use App\Models\User;
use App\Services\Farm\DefaultResourceService;
use Illuminate\Database\Eloquent\Model;

/** One profile per account (unique index); created once, then edited. */
class MccOperationalProfileService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        if ($creating) {
            if (MccOperationalProfile::query()->exists()) {
                $this->fail('daily_milk_volume_litres', 'profile_exists');
            }

            $data['captured_at'] = now();
        }

        if (array_key_exists('max_milk_one_day_litres', $data) && array_key_exists('daily_milk_volume_litres', $data)
            && filled($data['max_milk_one_day_litres']) && filled($data['daily_milk_volume_litres'])
            && bccomp((string) $data['max_milk_one_day_litres'], (string) $data['daily_milk_volume_litres'], 3) < 0) {
            $this->fail('max_milk_one_day_litres', 'max_below_average');
        }

        return $data;
    }
}
