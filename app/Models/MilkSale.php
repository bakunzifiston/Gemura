<?php

namespace App\Models;

use App\Enums\MilkSaleStatus;
use App\Models\Concerns\BelongsToParties;
use App\Services\Finance\Money;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Table: public.milk_sales
 */
class MilkSale extends Model
{
    /** SQL expression of a sale's total (same rule as lineTotal()): quantity x price rounded half-up to 2 decimals. */
    public const TOTAL_SQL = 'round(milk_sales.quantity * milk_sales.unit_price, 2)';

    /**
     * SQL expression: the first reason a sale needs human review, or NULL. Nothing is stored or changed; the flags are derived from the
     * data so they stay honest. Priority: implausible date, same account on both sides, payment on a cancelled/rejected sale,
     * probable and possible duplicates, LEGACY walk-in (the verified GAHENGERI "System" convention, see config/legacy_walk_in.php),
     * any other placeholder counterparty, no supplier relationship.
     *
     * A "duplicate" is another live sale with the same supplier, customer, time and litres. Two sales that both carry DIFFERENT legacy
     * ids come from different records of the old system (its import stamped many deliveries with one timestamp) and are not flagged.
     * `legacy_walk_in` is informational and is NOT counted as needing attention (see attentionSql()).
     */
    private const REVIEW_TEMPLATE = <<<'SQL'
case
  when milk_sales.sale_at < timestamp '2000-01-01' then 'date_implausible'
  when milk_sales.supplier_account_id = milk_sales.customer_account_id then 'same_party'
  when milk_sales.status in ('cancelled', 'rejected') and milk_sales.amount_paid > 0 then 'paid_not_accepted'
  when exists (select 1 from milk_sales d where d.id <> milk_sales.id and d.status <> 'deleted' and d.supplier_account_id = milk_sales.supplier_account_id and d.customer_account_id = milk_sales.customer_account_id
        and d.sale_at = milk_sales.sale_at and d.quantity = milk_sales.quantity and d.recorded_by is not distinct from milk_sales.recorded_by
        and (milk_sales.legacy_id is null or d.legacy_id is null) and abs(extract(epoch from (d.created_at - milk_sales.created_at))) <= 300) then 'duplicate_probable'
  when exists (select 1 from milk_sales d where d.id <> milk_sales.id and d.status <> 'deleted' and d.supplier_account_id = milk_sales.supplier_account_id and d.customer_account_id = milk_sales.customer_account_id
        and d.sale_at = milk_sales.sale_at and d.quantity = milk_sales.quantity
        and (milk_sales.legacy_id is null or d.legacy_id is null or d.legacy_id = milk_sales.legacy_id)) then 'duplicate_possible'
  when milk_sales.legacy_id is not null and milk_sales.status = 'accepted'
        and (milk_sales.supplier_account_id in (%WALK_IN%) or milk_sales.customer_account_id in (%WALK_IN%))
        and exists (select 1 from accounts p where p.id in (milk_sales.supplier_account_id, milk_sales.customer_account_id) and p.name = %PLACEHOLDER% and not exists (select 1 from user_accounts m where m.account_id = p.id)) then 'legacy_walk_in'
  when exists (select 1 from accounts p where p.id in (milk_sales.supplier_account_id, milk_sales.customer_account_id) and p.name = %PLACEHOLDER% and not exists (select 1 from user_accounts m where m.account_id = p.id)) then 'placeholder_party'
  when not exists (select 1 from suppliers_customers r where r.supplier_account_id = milk_sales.supplier_account_id and r.customer_account_id = milk_sales.customer_account_id) then 'no_relationship'
end
SQL;

    /** The review expression with the verified walk-in accounts of config/legacy_walk_in.php filled in (ids are validated as UUIDs). */
    public static function reviewSql(): string
    {
        $ids = array_values(array_filter(array_keys((array) config('legacy_walk_in.accounts')), fn ($id) => preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i', (string) $id) === 1));
        $list = $ids === [] ? "'00000000-0000-0000-0000-000000000000'" : implode(', ', array_map(fn ($id) => "'".strtolower($id)."'", $ids));
        $name = "'".str_replace("'", "''", (string) config('legacy_walk_in.placeholder_name'))."'";

        return str_replace(['%WALK_IN%', '%PLACEHOLDER%'], [$list, $name], self::REVIEW_TEMPLATE);
    }

    /** Sales that need a person's attention: flagged, and not just a legacy walk-in record. The badge and the review list both use this. */
    public static function attentionSql(): string
    {
        return 'coalesce(('.self::reviewSql()."), '') not in ('', 'legacy_walk_in')";
    }

    /** Sales recognised as the verified legacy walk-in convention (shown as "Legacy", kept inspectable). */
    public static function legacySql(): string
    {
        return 'coalesce(('.self::reviewSql()."), '') = 'legacy_walk_in'";
    }

    /** The total of a sale: quantity x unit price, rounded half-up to two decimals. Every screen, payment and payroll uses this. */
    public static function lineTotal(string|float $quantity, string|float $unitPrice): string
    {
        return Money::round(bcmul((string) $quantity, (string) $unitPrice, 4));
    }

    use BelongsToParties;
    use HasUuids;

    public static function accountColumns(): array
    {
        return ['supplier_account_id', 'customer_account_id'];
    }

    protected $table = 'milk_sales';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'legacy_id',
        'supplier_account_id',
        'customer_account_id',
        'quantity',
        'unit_price',
        'status',
        'sale_at',
        'notes',
        'recorded_by',
        'created_by',
        'updated_by',
        'amount_paid',
        'payment_status',
        'payment_history',
        'animal_id',
        'milk_production_id',
        'mcc_gate_delivery_id',
        'mcc_manifest_line_id',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'status' => MilkSaleStatus::class,
            'sale_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'amount_paid' => 'decimal:2',
            'payment_history' => 'array',
        ];
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'animal_id', 'id');
    }

    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'customer_account_id', 'id');
    }

    public function mccGateDelivery(): BelongsTo
    {
        return $this->belongsTo(MccGateDelivery::class, 'mcc_gate_delivery_id', 'id');
    }

    public function mccManifestLine(): BelongsTo
    {
        return $this->belongsTo(MccManifestLine::class, 'mcc_manifest_line_id', 'id');
    }

    public function milkProduction(): BelongsTo
    {
        return $this->belongsTo(MilkProduction::class, 'milk_production_id', 'id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by', 'id');
    }

    public function supplierAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'supplier_account_id', 'id');
    }

    public function supplierTransfers(): HasMany
    {
        return $this->hasMany(SupplierTransfer::class, 'milk_sale_id', 'id');
    }
}
