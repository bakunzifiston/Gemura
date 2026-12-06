<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.milk_productions
 */
class MilkProduction extends Model
{
    use BelongsToAccount;
    use HasUuids;

    protected $table = 'milk_productions';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'account_id',
        'farm_id',
        'animal_id',
        'production_date',
        'quantity_litres',
        'notes',
        'created_by',
        'session',
    ];

    protected function casts(): array
    {
        return [
            'production_date' => 'date',
            'quantity_litres' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'animal_id', 'id');
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class, 'farm_id', 'id');
    }

    public function milkSales(): HasMany
    {
        return $this->hasMany(MilkSale::class, 'milk_production_id', 'id');
    }
}
