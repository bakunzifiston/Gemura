<?php

namespace App\Services\Dairy;

use App\Authorization\ActiveAccountContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The accounts the active account may transact with, derived from active
 * suppliers_customers relationships. Used to scope account pickers and to validate input,
 * so nobody can list or reference accounts they have no relationship with.
 */
class Counterparties
{
    /** @return list<string> accounts that supply milk to the given account */
    public static function suppliersOf(string $accountId): array
    {
        return DB::table('suppliers_customers')->where('customer_account_id', $accountId)->where('relationship_status', 'active')->pluck('supplier_account_id')->all();
    }

    /** @return list<string> accounts that buy milk from the given account */
    public static function customersOf(string $accountId): array
    {
        return DB::table('suppliers_customers')->where('supplier_account_id', $accountId)->where('relationship_status', 'active')->pluck('customer_account_id')->all();
    }

    /** The active account plus all its active suppliers and customers. */
    public static function scopeReachable(Builder $query): void
    {
        $id = app(ActiveAccountContext::class)->requireAccountId();
        $query->whereIn('id', [$id, ...self::suppliersOf($id), ...self::customersOf($id)]);
    }

    public static function scopeSuppliers(Builder $query): void
    {
        $query->whereIn('id', self::suppliersOf(app(ActiveAccountContext::class)->requireAccountId()));
    }

    public static function scopeSelf(Builder $query): void
    {
        $query->whereKey(app(ActiveAccountContext::class)->requireAccountId());
    }

    /** Suppliers of every MCC the active account is involved in (for route operators drafting manifests). */
    public static function scopeSuppliersOfMyMccs(Builder $query): void
    {
        $id = app(ActiveAccountContext::class)->requireAccountId();
        $mccs = DB::table('mcc_gate_deliveries')->where('source_account_id', $id)->orWhere('mcc_account_id', $id)->pluck('mcc_account_id')->unique()->all();
        $query->whereIn('id', DB::table('suppliers_customers')->whereIn('customer_account_id', [$id, ...$mccs])->where('relationship_status', 'active')->pluck('supplier_account_id'));
    }
}
