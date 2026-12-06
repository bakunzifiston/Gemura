<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table: public.pig_farrowings
 */
class PigFarrowing extends Model
{
    use BelongsToAccount;
    use HasUuids;

    protected $table = 'pig_farrowings';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'account_id',
        'farm_id',
        'pig_batch_id',
        'sow_animal_id',
        'farrowing_date',
        'live_born',
        'stillborn',
        'mummified',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'farrowing_date' => 'date',
            'live_born' => 'integer',
            'stillborn' => 'integer',
            'mummified' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class, 'farm_id', 'id');
    }

    public function pigBatch(): BelongsTo
    {
        return $this->belongsTo(PigBatch::class, 'pig_batch_id', 'id');
    }

    public function sowAnimal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'sow_animal_id', 'id');
    }
}
