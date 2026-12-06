<?php

namespace App\Models;

use App\Enums\AnimalGender;
use App\Enums\AnimalSource;
use App\Enums\AnimalStatus;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.animals
 */
class Animal extends Model
{
    use BelongsToAccount;
    use HasUuids;

    protected $table = 'animals';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'account_id',
        'tag_number',
        'name',
        'gender',
        'date_of_birth',
        'source',
        'purchase_date',
        'purchase_price',
        'mother_id',
        'father_id',
        'status',
        'photo_url',
        'notes',
        'created_by',
        'farm_id',
        'breed_id',
        'species_id',
    ];

    protected function casts(): array
    {
        return [
            'gender' => AnimalGender::class,
            'date_of_birth' => 'datetime',
            'source' => AnimalSource::class,
            'purchase_date' => 'datetime',
            'purchase_price' => 'decimal:2',
            'status' => AnimalStatus::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    public function breed(): BelongsTo
    {
        return $this->belongsTo(Breed::class, 'breed_id', 'id');
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class, 'farm_id', 'id');
    }

    public function father(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'father_id', 'id');
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'mother_id', 'id');
    }

    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class, 'species_id', 'id');
    }

    public function animalBreedingByAnimal(): HasMany
    {
        return $this->hasMany(AnimalBreeding::class, 'animal_id', 'id');
    }

    public function animalBreedingByBullAnimal(): HasMany
    {
        return $this->hasMany(AnimalBreeding::class, 'bull_animal_id', 'id');
    }

    public function animalCalvingByCalf(): HasMany
    {
        return $this->hasMany(AnimalCalving::class, 'calf_id', 'id');
    }

    public function animalCalvingByMother(): HasMany
    {
        return $this->hasMany(AnimalCalving::class, 'mother_id', 'id');
    }

    public function animalHealth(): HasMany
    {
        return $this->hasMany(AnimalHealth::class, 'animal_id', 'id');
    }

    public function animalWeights(): HasMany
    {
        return $this->hasMany(AnimalWeight::class, 'animal_id', 'id');
    }

    public function animalsByFather(): HasMany
    {
        return $this->hasMany(Animal::class, 'father_id', 'id');
    }

    public function animalsByMother(): HasMany
    {
        return $this->hasMany(Animal::class, 'mother_id', 'id');
    }

    public function milkProductions(): HasMany
    {
        return $this->hasMany(MilkProduction::class, 'animal_id', 'id');
    }

    public function milkSales(): HasMany
    {
        return $this->hasMany(MilkSale::class, 'animal_id', 'id');
    }

    public function pigFarrowings(): HasMany
    {
        return $this->hasMany(PigFarrowing::class, 'sow_animal_id', 'id');
    }
}
