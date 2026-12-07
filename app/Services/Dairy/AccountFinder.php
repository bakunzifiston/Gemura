<?php

namespace App\Services\Dairy;

use App\Auth\GemuraUserProvider;
use App\Models\Account;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Finds an account the active account wants to trade with. Deliberately narrow so the account list cannot be browsed:
 * only an EXACT account code, or the EXACT e-mail address / phone number of one of its active members, matches.
 * Platform (admin) accounts, inactive accounts and the active account itself are never returned.
 */
class AccountFinder
{
    public const MAX_RESULTS = 10;

    /**
     * @return Collection<int, object{id: string, name: string, code: ?string, type: string, supplies_me: bool, buys_from_me: bool}>
     */
    public function find(string $term, string $activeAccountId): Collection
    {
        $term = trim($term);

        if (mb_strlen($term) < 3) {
            return collect();
        }

        $byCode = DB::table('accounts')->whereRaw('lower(code) = ?', [mb_strtolower($term)])->pluck('id');

        $phones = GemuraUserProvider::phoneCandidates($term);
        $users = DB::table('users')->where('status', 'active')->where(function ($q) use ($term, $phones) {
            $q->whereRaw('lower(email) = ?', [mb_strtolower($term)]);

            if ($phones !== []) {
                $q->orWhereIn('phone', $phones);
            }
        })->pluck('id');

        $byMember = $users->isEmpty() ? collect() : DB::table('user_accounts as ua')
            ->join('account_memberships as am', fn ($j) => $j->on('am.user_id', '=', 'ua.user_id')->on('am.account_id', '=', 'ua.account_id'))
            ->whereIn('ua.user_id', $users)->where('ua.status', 'active')->where('am.status', 'active')->pluck('ua.account_id');

        $ids = $byCode->merge($byMember)->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $suppliers = Counterparties::suppliersOf($activeAccountId);
        $customers = Counterparties::customersOf($activeAccountId);
        $linked = DB::table('suppliers_customers')->where(fn ($q) => $q->where('customer_account_id', $activeAccountId)->orWhere('supplier_account_id', $activeAccountId))
            ->get(['supplier_account_id', 'customer_account_id']);

        return Account::query()->whereIn('id', $ids)->where('status', 'active')->where('type', '!=', 'admin')->where('id', '!=', $activeAccountId)
            ->orderBy('name')->limit(self::MAX_RESULTS)->get(['id', 'name', 'code', 'type'])
            ->map(function ($a) use ($linked, $activeAccountId, $suppliers, $customers) {
                $a->supplies_me = $linked->contains(fn ($l) => $l->supplier_account_id === $a->id && $l->customer_account_id === $activeAccountId);
                $a->buys_from_me = $linked->contains(fn ($l) => $l->customer_account_id === $a->id && $l->supplier_account_id === $activeAccountId);
                $a->active_supplier = in_array($a->id, $suppliers, true);
                $a->active_customer = in_array($a->id, $customers, true);

                return $a;
            })->values();
    }
}
