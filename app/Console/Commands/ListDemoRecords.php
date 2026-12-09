<?php

namespace App\Console\Commands;

use App\Services\Recovery\TestRecords;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ListDemoRecords extends Command
{
    protected $signature = 'gemura:demo:list {--dry-run : Print only, write no file}';

    protected $description = 'List the demo and test accounts and users that must be excluded from production. Read-only: nothing is changed or deleted';

    public function handle(TestRecords $tests): int
    {
        $accounts = DB::table('accounts as a')->whereIn('a.id', $tests->accountIds() ?: ['00000000-0000-0000-0000-000000000000'])->orderBy('a.code')
            ->selectRaw('a.id, a.code, a.name, a.type, a.status,
                (select count(*) from milk_sales s where s.supplier_account_id = a.id or s.customer_account_id = a.id) as sales,
                (select count(*) from accounting_transactions t where t.account_id = a.id) as ledger,
                (select count(*) from user_accounts ua where ua.account_id = a.id) as members')->get();
        $users = DB::table('users')->whereIn('id', $tests->userIds() ?: ['00000000-0000-0000-0000-000000000000'])->orderBy('email')->get(['id', 'email', 'status']);

        $this->table(['account code', 'name', 'status', 'why', 'sales', 'ledger', 'members'], $accounts->map(fn ($a) => [$a->code, $a->name, $a->status, $tests->reasonForAccount($a->id) ?? '-', $a->sales, $a->ledger, $a->members])->all());
        $this->info($accounts->count().' account(s) and '.$users->count().' user(s) are demo or test records.');

        if (! $this->option('dry-run')) {
            $dir = storage_path('app/private/recovery');
            File::ensureDirectoryExists($dir);
            $path = $dir.'/demo_records_'.now()->format('Ymd_His').'.csv';
            $rows = [['kind', 'id', 'code_or_email', 'name', 'status', 'why', 'sales', 'ledger', 'members']];
            foreach ($accounts as $a) {
                $rows[] = ['account', $a->id, $a->code, $a->name, $a->status, $tests->reasonForAccount($a->id) ?? '', $a->sales, $a->ledger, $a->members];
            }
            foreach ($users as $u) {
                $rows[] = ['user', $u->id, $u->email, '', $u->status, '', '', '', ''];
            }
            $handle = fopen($path, 'w');
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
            $this->info('Written to '.$path.'. Contains e-mail addresses: keep it private. Nothing was changed or deleted.');
        }

        return self::SUCCESS;
    }
}
