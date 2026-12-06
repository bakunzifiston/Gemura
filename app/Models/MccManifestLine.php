<?php

namespace App\Models;

use App\Models\Concerns\ScopedThroughParent;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.mcc_manifest_lines
 */
class MccManifestLine extends Model
{
    use HasUuids;
    use ScopedThroughParent;

    public static function accountParentRelation(): string
    {
        return 'manifest';
    }

    protected $table = 'mcc_manifest_lines';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'manifest_id',
        'farmer_supplier_account_id',
        'declared_litres',
        'container_id',
    ];

    protected function casts(): array
    {
        return [
            'declared_litres' => 'decimal:3',
        ];
    }

    public function farmerSupplierAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'farmer_supplier_account_id', 'id');
    }

    public function manifest(): BelongsTo
    {
        return $this->belongsTo(MccMilkManifest::class, 'manifest_id', 'id');
    }

    public function mccMilkTestResults(): HasMany
    {
        return $this->hasMany(MccMilkTestResult::class, 'manifest_line_id', 'id');
    }

    public function milkSales(): HasMany
    {
        return $this->hasMany(MilkSale::class, 'mcc_manifest_line_id', 'id');
    }
}
