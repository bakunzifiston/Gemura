<?php

namespace App\Services\Recovery;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only readiness checks for a production migration, and the evidence lists behind the access findings. Nothing is changed.
 */
class RecoveryReadiness
{
    private const PHONE_NORMALISED = "case when regexp_replace(u.phone, '\\D', '', 'g') ~ '^250[0-9]{9}$' then regexp_replace(u.phone, '\\D', '', 'g')
        when regexp_replace(u.phone, '\\D', '', 'g') ~ '^0[0-9]{9}$' then '250' || substr(regexp_replace(u.phone, '\\D', '', 'g'), 2)
        when regexp_replace(u.phone, '\\D', '', 'g') ~ '^[0-9]{9}$' then '250' || regexp_replace(u.phone, '\\D', '', 'g') end";

    public function __construct(private readonly TestRecords $tests) {}

    /**
     * @return list<array{check: string, status: string, detail: string}> status is pass, warn or fail
     */
    public function checks(): array
    {
        $out = [];
        $add = function (string $check, string $status, string $detail) use (&$out) {
            $out[] = ['check' => $check, 'status' => $status, 'detail' => $detail];
        };

        $demoUsers = array_values(array_intersect($this->tests->userIds(), DB::table('users')->where('email', 'like', config('test_records.demo_user_email_pattern'))->pluck('id')->all()));
        $realAdmins = DB::table('user_accounts as ua')->join('accounts as a', 'a.id', '=', 'ua.account_id')->join('users as u', 'u.id', '=', 'ua.user_id')
            ->where('a.type', 'admin')->where('ua.status', 'active')->where('u.status', 'active')->where('u.email', 'not like', config('test_records.demo_user_email_pattern'))->count();
        $add('A real (non-demo) platform administrator exists', $realAdmins > 0 ? 'pass' : 'fail', $realAdmins.' found. Create one with gemura:platform:bootstrap-admin; never assign it from a rule.');

        $demoAccounts = DB::table('accounts')->whereIn('code', config('test_records.demo_account_codes'))->count();
        $add('No demo accounts or users', ($demoAccounts + count($demoUsers)) === 0 ? 'pass' : 'fail', "{$demoAccounts} demo account(s), ".count($demoUsers).' demo user(s).');

        $add('ENH-2 column present', Schema::hasColumn('accounting_transactions', 'ownership_basis') ? 'pass' : 'fail', 'accounting_transactions.ownership_basis');

        $tenantAdmins = DB::table('user_accounts as ua')->join('platform_roles as r', 'r.id', '=', 'ua.platform_role_id')->join('accounts as a', 'a.id', '=', 'ua.account_id')->where('r.slug', 'system_admin')->where('a.type', 'tenant')->count();
        $add('No system_admin inside tenant accounts', $tenantAdmins === 0 ? 'pass' : 'fail', "{$tenantAdmins} assignment(s). Run gemura:recovery:roles.");

        $dbZone = (string) DB::selectOne('show timezone')->TimeZone;
        $appZone = (string) config('app.timezone');
        $same = (new \DateTimeZone($dbZone))->getOffset(new \DateTime('now', new \DateTimeZone('UTC'))) === (new \DateTimeZone($appZone))->getOffset(new \DateTime('now', new \DateTimeZone('UTC')));
        $add('Database and application use the same timezone', $same ? 'pass' : 'fail', "database {$dbZone}, application {$appZone}. Both should be Africa/Kigali (owner decision, 10 December 2026).");

        $collisions = $this->phoneCollisions();
        $add('Phone numbers shared across users (sign-in resolves by password, never by guess)', $collisions === [] ? 'pass' : 'warn', count($collisions).' shared number(s). Users in a pair with the same password cannot sign in by phone until one changes it.');

        $roleless = $this->rolelessMemberships();
        $add('Memberships without a role', $roleless === [] ? 'pass' : 'warn', count($roleless).' membership(s) give no access; the account owner completes them from the members page.');

        $ownerless = $this->accountsWithoutManager();
        $add('Accounts with active members but no admin/manager', $ownerless === [] ? 'pass' : 'warn', count($ownerless).' account(s) (nearly all single-member personal accounts; the MCCs among them are listed in Platform > Data health). Business decision: farm-owner role, and who manages an onboarded MCC.');

        return $out;
    }

    /** @return list<object{norm: string, users: int, user_ids: string, phones: string}> */
    public function phoneCollisions(): array
    {
        return DB::select('select norm, count(*)::int as users, string_agg(id::text, \',\' order by id) as user_ids, string_agg(phone, \',\' order by id) as phones from (
            select u.id, u.phone, '.self::PHONE_NORMALISED.' as norm from users u where u.phone is not null and u.status = \'active\') n
            where norm is not null group by norm having count(*) > 1 order by 2 desc, 1');
    }

    /** @return list<object{account_id: string, user_id: string}> active memberships that have no user_accounts row */
    public function rolelessMemberships(): array
    {
        return DB::select("select am.account_id, am.user_id from account_memberships am where am.status = 'active'
            and not exists (select 1 from user_accounts ua where ua.user_id = am.user_id and ua.account_id = am.account_id) order by am.account_id, am.user_id");
    }

    /** @return list<object{account_id: string}> */
    public function accountsWithoutManager(): array
    {
        return DB::select("select a.id as account_id from accounts a where a.type = 'tenant' and a.status = 'active'
            and exists (select 1 from user_accounts ua where ua.account_id = a.id and ua.status = 'active')
            and not exists (select 1 from user_accounts ua join platform_roles r on r.id = ua.platform_role_id where ua.account_id = a.id and ua.status = 'active' and r.slug in ('admin', 'manager', 'system_admin'))
            order by a.id");
    }

    /**
     * Writes the evidence lists (ids only) to storage/app/private/recovery/ and returns their paths.
     *
     * @return array<string, string>
     */
    public function writeEvidence(): array
    {
        $dir = storage_path('app/private/recovery');
        File::ensureDirectoryExists($dir);
        $stamp = now()->format('Ymd_His');
        $files = [];

        $rows = DB::select('select n.norm, n.id as user_id, n.status, n.form, n.last_login is not null as ever_signed_in,
            (select count(*) from milk_sales s where s.recorded_by = n.id) as sales_recorded,
            (select count(*) from user_accounts ua where ua.user_id = n.id and ua.status = \'active\') as active_assignments from (
            select u.id, u.status, u.last_login, case when u.phone ~ \'^250\' then \'canonical\' when u.phone ~ \'^0\' then \'0-prefixed\' else \'9-digit\' end as form, '.self::PHONE_NORMALISED.' as norm
            from users u where u.phone is not null and u.status = \'active\') n
            where n.norm in (select norm from (select '.str_replace('u.phone', 'u2.phone', str_replace('u.', 'u2.', self::PHONE_NORMALISED)).' as norm from users u2 where u2.phone is not null and u2.status = \'active\') z where norm is not null group by norm having count(*) > 1)
            order by n.norm, n.id');
        $files['phone_collisions'] = $this->csv("{$dir}/phase1_phone_collisions_{$stamp}.csv", ['normalised_number_hash', 'user_id', 'status', 'stored_form', 'ever_signed_in', 'sales_recorded', 'active_assignments'],
            array_map(fn ($r) => [md5($r->norm), $r->user_id, $r->status, $r->form, $r->ever_signed_in ? 'yes' : 'no', $r->sales_recorded, $r->active_assignments], $rows));

        $files['roleless_memberships'] = $this->csv("{$dir}/phase1_roleless_memberships_{$stamp}.csv", ['account_id', 'user_id'], array_map(fn ($r) => [$r->account_id, $r->user_id], $this->rolelessMemberships()));
        $files['accounts_without_manager'] = $this->csv("{$dir}/phase1_accounts_without_manager_{$stamp}.csv", ['account_id'], array_map(fn ($r) => [$r->account_id], $this->accountsWithoutManager()));

        return $files;
    }

    /** @param  list<string>  $header  @param  list<list<mixed>>  $rows */
    private function csv(string $path, array $header, array $rows): string
    {
        File::put($path, implode("\n", [implode(',', $header), ...array_map(fn ($r) => implode(',', $r), $rows)])."\n");

        return $path;
    }
}
