<?php

namespace App\Services\Farm;

use App\Models\Animal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class AnimalHealthService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $animal = Animal::query()->findOrFail($this->value($model, $data, 'animal_id'));
        $event = Carbon::parse($this->value($model, $data, 'event_date'));

        if ($event->startOfDay()->lt($animal->date_of_birth->startOfDay())) {
            $this->fail('event_date', 'before_birth');
        }

        if (filled($next = $this->value($model, $data, 'next_due_date')) && Carbon::parse($next)->lt($event)) {
            $this->fail('next_due_date', 'next_due_before_event');
        }

        return $data;
    }
}
