<?php

namespace App\Services\Farm;

use App\Enums\AnimalGender;
use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\Species;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AnimalService extends DefaultResourceService
{
    protected function beforeSave(Model $model, array $data, bool $creating, User $user): array
    {
        $species = Species::query()->findOrFail($this->value($model, $data, 'species_id'));
        $breed = Breed::query()->findOrFail($this->value($model, $data, 'breed_id'));

        if ($breed->species_id !== $species->getKey()) {
            $this->fail('breed_id', 'breed_species_mismatch');
        }

        $gender = $this->value($model, $data, 'gender');
        $gender = $gender instanceof \BackedEnum ? $gender->value : $gender;

        if (! $creating && ($species->getKey() !== $model->species_id || $gender !== $model->gender->value) && $this->hasRelatives($model)) {
            $this->fail('gender', 'gender_species_locked');
        }

        $birth = Carbon::parse($this->value($model, $data, 'date_of_birth'))->startOfDay();

        if (filled($purchase = $this->value($model, $data, 'purchase_date')) && Carbon::parse($purchase)->startOfDay()->lt($birth)) {
            $this->fail('purchase_date', 'purchase_before_birth');
        }

        foreach (['mother_id' => AnimalGender::Female, 'father_id' => AnimalGender::Male] as $key => $gender) {
            if (blank($parentId = $this->value($model, $data, $key))) {
                continue;
            }

            if ($model->exists && $parentId === $model->getKey()) {
                $this->fail($key, 'parent_is_self');
            }

            $parent = Animal::query()->findOrFail($parentId);

            match (true) {
                $parent->gender !== $gender => $this->fail($key, 'parent_wrong_gender'),
                $parent->species_id !== $species->getKey() => $this->fail($key, 'parent_species_mismatch'),
                $parent->date_of_birth->startOfDay()->gte($birth) => $this->fail($key, 'parent_not_older'),
                default => null,
            };
        }

        if ($creating && blank($data['tag_number'] ?? null)) {
            $data['tag_number'] = $this->generateTag($species);
        }

        return $data;
    }

    protected function deletionBlockers(Model $model): array
    {
        $id = $model->getKey();

        return array_keys(array_filter([
            'animal_has_history' => $model->animalWeights()->exists() || $model->animalHealth()->exists()
                || $model->animalBreedingByAnimal()->exists() || $model->animalBreedingByBullAnimal()->exists()
                || $model->animalCalvingByMother()->exists() || $model->animalCalvingByCalf()->exists(),
            'animal_has_offspring' => Animal::query()->where(fn ($q) => $q->where('mother_id', $id)->orWhere('father_id', $id))->exists(),
            'animal_has_farrowings' => $model->pigFarrowings()->exists(),
        ]));
    }

    protected function afterDelete(Model $model, User $user): void
    {
        if (filled($model->photo_url)) {
            Storage::disk('local')->delete($model->photo_url);
        }
    }

    private function hasRelatives(Model $animal): bool
    {
        return Animal::query()->where(fn ($q) => $q->where('mother_id', $animal->getKey())->orWhere('father_id', $animal->getKey()))->exists()
            || $animal->animalBreedingByAnimal()->exists() || $animal->animalCalvingByMother()->exists();
    }

    /**
     * "<species letters>-<yymm>-<4 digits>", unique within the account (the scope applies to this query).
     */
    private function generateTag(Species $species): string
    {
        $prefix = Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', $species->code) ?: 'ANM', 0, 3));

        for ($i = 0; $i < 30; $i++) {
            $tag = sprintf('%s-%s-%04d', $prefix, now()->format('ym'), random_int(0, 9999));

            if (! Animal::query()->where('tag_number', $tag)->exists()) {
                return $tag;
            }
        }

        $this->fail('tag_number', 'code_generation_failed');
    }

    public static function isTerminal(AnimalStatus $status): bool
    {
        return in_array($status, [AnimalStatus::Sold, AnimalStatus::Dead, AnimalStatus::Culled], true);
    }
}
