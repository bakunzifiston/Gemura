<?php

namespace App\Services\Recovery;

use Illuminate\Support\Facades\DB;

/**
 * Recognises demo and test accounts/users without storing or changing anything.
 *
 * Demo records come from the demo seeder. Test records match a name/e-mail pattern AND have no business activity (no sales, no
 * ledger entries, no team members, never signed in), so genuine records with placeholder names or e-mails are never flagged.
 * Platform-wide statistics call accountIds()/userIds() to leave these records out.
 */
class TestRecords
{
    /** @var list<string>|null */
    private ?array $accounts = null;

    /** @var list<string>|null */
    private ?array $users = null;

    /** @return list<string> */
    public function accountIds(): array
    {
        return $this->accounts ??= $this->detectAccounts();
    }

    /** @return list<string> */
    public function userIds(): array
    {
        return $this->users ??= $this->detectUsers();
    }

    public function isTestAccount(string $id): bool
    {
        return in_array($id, $this->accountIds(), true);
    }

    public function isTestUser(string $id): bool
    {
        return in_array($id, $this->userIds(), true);
    }

    public function forget(): void
    {
        $this->accounts = $this->users = null;
    }

    /**
     * Why a record is flagged: 'demo' or 'test' (null when it is not).
     */
    public function reasonForAccount(string $id): ?string
    {
        if (! $this->isTestAccount($id)) {
            return null;
        }

        return DB::table('accounts')->where('id', $id)->whereIn('code', config('test_records.demo_account_codes'))->exists() ? 'demo' : 'test';
    }

    /** @return list<string> */
    private function detectAccounts(): array
    {
        $never = config('test_records.never_test_account_ids');
        $active = fn (string $alias) => "exists (select 1 from milk_sales s where {$alias}.id in (s.supplier_account_id, s.customer_account_id))
            or exists (select 1 from accounting_transactions t where t.account_id = {$alias}.id)
            or exists (select 1 from user_accounts ua where ua.account_id = {$alias}.id)";

        $ids = DB::table('accounts as a')
            ->where(function ($q) use ($active) {
                $q->whereIn('a.code', config('test_records.demo_account_codes'))
                    ->orWhere(fn ($t) => $t->whereRaw('a.name ~ ?', [config('test_records.test_account_name_pattern')])->whereRaw("not ({$active('a')})"));
            })
            ->pluck('a.id')->all();

        return array_values(array_diff(array_unique([...$ids, ...config('test_records.always_test_account_ids')]), $never));
    }

    /** @return list<string> */
    private function detectUsers(): array
    {
        $never = config('test_records.never_test_user_ids');
        $ids = DB::table('users as u')
            ->where(function ($q) {
                $q->where('u.email', 'like', config('test_records.demo_user_email_pattern'))
                    ->orWhere(fn ($t) => $t->whereRaw('u.email ~* ?', [config('test_records.test_user_email_pattern')])
                        ->whereNull('u.last_login')
                        ->whereRaw('not exists (select 1 from milk_sales s where s.recorded_by = u.id)')
                        ->whereRaw('not exists (select 1 from accounting_transactions t where t.created_by = u.id)'));
            })
            ->pluck('u.id')->all();

        return array_values(array_diff(array_unique([...$ids, ...config('test_records.always_test_user_ids')]), $never));
    }
}
