<?php

namespace Tests\Feature\Recovery;

use App\Services\Recovery\ProductionRecoveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * The production import, exercised on a tiny "backup" kept in its own schema of the test database.
 */
class ProductionRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private const SCHEMA = 'recovery_fixture';

    /** the tables a miniature backup needs */
    private const TABLES = ['accounts', 'users', 'chart_of_accounts', 'accounting_transactions', 'platform_roles', 'platform_permissions', 'platform_role_permissions', 'user_accounts', 'milk_sales', 'payroll_payslips', 'payroll_runs', 'loans', 'loan_repayments', 'inventory_sales', 'products'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->useStoragePath(sys_get_temp_dir().'/gemura-test-storage-'.bin2hex(random_bytes(4))); // files these tests write never touch the real storage folder

        config(['database.connections.recovery_source.database' => config('database.connections.pgsql.database'), 'database.connections.recovery_source.search_path' => self::SCHEMA,
            'database.connections.recovery_source.host' => config('database.connections.pgsql.host'), 'database.connections.recovery_source.port' => config('database.connections.pgsql.port'),
            'database.connections.recovery_source.username' => config('database.connections.pgsql.username'), 'database.connections.recovery_source.password' => config('database.connections.pgsql.password')]);
        DB::purge('recovery_source');

        $source = DB::connection('recovery_source');
        $source->statement('drop schema if exists '.self::SCHEMA.' cascade');
        $source->statement('create schema '.self::SCHEMA);

        foreach (self::TABLES as $table) {
            $source->statement('create table '.self::SCHEMA.".{$table} (like public.{$table} including defaults)");
        }

        $source->statement('alter table '.self::SCHEMA.'.accounting_transactions drop column account_id'); // ENH-1 does not exist in the backup
    }

    protected function tearDown(): void
    {
        DB::connection('recovery_source')->statement('drop schema if exists '.self::SCHEMA.' cascade');
        parent::tearDown();
    }

    private function source(string $table, array $row): string
    {
        $row += ['id' => (string) Str::uuid()];

        if (DB::connection('recovery_source')->getSchemaBuilder()->hasColumn($table, 'updated_at')) {
            $row += ['updated_at' => now()];
        }

        DB::connection('recovery_source')->table($table)->insert($row);

        return $row['id'];
    }

    private function backup(): array
    {
        $account = $this->source('accounts', ['name' => 'Gahengeri']);
        $user = $this->source('users', ['name' => 'Jean', 'first_name' => 'Jean', 'last_name' => 'M', 'password_hash' => '$2b$10$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ012345', 'default_account_id' => $account, 'phone' => '250788000001']);
        $coa = $this->source('chart_of_accounts', ['code' => 'RIA-1', 'name' => 'Cash', 'account_type' => 'asset']);
        $tx = $this->source('accounting_transactions', ['transaction_date' => '2026-03-01 10:00:00', 'total_amount' => '1500.50', 'created_by' => $user, 'reference_number' => 'REF-1']);

        return compact('account', 'user', 'coa', 'tx');
    }

    private function service(): ProductionRecoveryService
    {
        return app(ProductionRecoveryService::class, ['sourceConnection' => 'recovery_source']);
    }

    public function test_rows_arrive_with_their_original_ids_and_the_ledger_owner_is_filled_in(): void
    {
        $ids = $this->backup();

        $result = $this->service()->import();

        $this->assertSame(4, $result['totals']['inserted']);
        $this->assertSame('creator_default', DB::table('accounting_transactions')->where('id', $ids['tx'])->value('ownership_basis'), 'the creator belongs to no active account assignment here');
        $this->assertSame('Gahengeri', DB::table('accounts')->where('id', $ids['account'])->value('name'));
        $this->assertSame('1500.50', DB::table('accounting_transactions')->where('id', $ids['tx'])->value('total_amount'));
        $this->assertSame($ids['account'], DB::table('accounting_transactions')->where('id', $ids['tx'])->value('account_id'), 'ENH-1: the creator\'s account owns the transaction');
        $this->assertTrue($this->service()->verify()['ok']);
    }

    public function test_importing_twice_creates_nothing_new(): void
    {
        $this->backup();
        $this->service()->import();

        $again = $this->service()->import();

        $this->assertSame(0, $again['totals']['inserted']);
        $this->assertSame(4, $again['totals']['already_present']);
        $this->assertSame(1, DB::table('users')->where('phone', '250788000001')->count());
    }

    public function test_a_dry_run_changes_nothing(): void
    {
        $this->backup();

        $result = $this->service()->import(dryRun: true);

        $this->assertTrue($result['dry_run']);
        $this->assertSame(0, DB::table('accounts')->count());
    }

    public function test_a_record_that_clashes_on_another_unique_key_is_reused_and_references_are_redirected(): void
    {
        $existing = (string) Str::uuid();
        DB::table('chart_of_accounts')->insert(['id' => $existing, 'code' => 'RIA-1', 'name' => 'Existing cash', 'account_type' => 'asset', 'updated_at' => now()]);
        $ids = $this->backup();
        $this->source('accounting_transactions', ['transaction_date' => '2026-03-02 10:00:00', 'total_amount' => '10.00', 'created_by' => $ids['user'], 'reference_number' => 'REF-2']);

        $result = $this->service()->import();

        $this->assertSame(1, $result['tables']['chart_of_accounts']['remapped']);
        $this->assertSame(1, DB::table('chart_of_accounts')->where('code', 'RIA-1')->count());
        $this->assertTrue($this->service()->verify()['ok']);
    }

    public function test_an_unknown_column_in_the_backup_stops_the_import_before_anything_is_written(): void
    {
        $this->backup();
        DB::connection('recovery_source')->statement('alter table '.self::SCHEMA.'.accounts add column mystery text');

        try {
            $this->service()->import();
            $this->fail('the import should have been refused');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('mystery', $e->getMessage());
        }

        $this->assertSame(0, DB::table('users')->count());
    }

    public function test_existing_roles_and_permissions_take_over_the_production_ids_and_keep_their_grants(): void
    {
        $roleId = (string) Str::uuid();
        $permId = (string) Str::uuid();
        DB::table('platform_roles')->insert(['id' => $roleId, 'slug' => 'manager', 'name' => 'Manager', 'updated_at' => now()]);
        DB::table('platform_permissions')->insert(['id' => $permId, 'code' => 'view_sales', 'name' => 'View sales', 'updated_at' => now()]);
        DB::table('platform_role_permissions')->insert(['platform_role_id' => $roleId, 'platform_permission_id' => $permId]);

        $prodRole = $this->source('platform_roles', ['slug' => 'manager', 'name' => 'Manager']);
        $prodPerm = $this->source('platform_permissions', ['code' => 'view_sales', 'name' => 'View sales']);
        DB::connection('recovery_source')->table('platform_role_permissions')->insert(['platform_role_id' => $prodRole, 'platform_permission_id' => $prodPerm]);

        $this->service()->import();

        $this->assertSame($prodRole, DB::table('platform_roles')->where('slug', 'manager')->value('id'));
        $this->assertSame(1, DB::table('platform_role_permissions')->where('platform_role_id', $prodRole)->where('platform_permission_id', $prodPerm)->count());
        $this->assertSame(1, DB::table('platform_roles')->where('slug', 'manager')->count());
    }

    public function test_a_broken_reference_rolls_everything_back(): void
    {
        $this->backup();
        $this->source('user_accounts', ['user_id' => (string) Str::uuid(), 'account_id' => (string) Str::uuid(), 'role' => 'supplier', 'status' => 'active']);

        try {
            $this->service()->import();
            $this->fail('orphan rows must stop the import');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Foreign-key violations', $e->getMessage());
        }

        $this->assertSame(0, DB::table('accounts')->count());
    }

    public function test_ledger_ownership_is_confirmed_from_the_sale_it_describes_and_only_inferred_otherwise(): void
    {
        $ids = $this->backup();
        $buyer = $this->source('accounts', ['name' => 'Rwimbogo MCC']);
        $farmer = $this->source('accounts', ['name' => 'Pascal']);
        DB::connection('recovery_source')->table('user_accounts')->insert(['id' => (string) Str::uuid(), 'user_id' => $ids['user'], 'account_id' => $ids['account'], 'role' => 'manager', 'status' => 'active']);
        $this->source('milk_sales', ['supplier_account_id' => $farmer, 'customer_account_id' => $buyer, 'quantity' => '40.00', 'unit_price' => '400.00', 'sale_at' => '2026-03-05 08:00:00', 'recorded_by' => $ids['user']]);
        $confirmed = $this->source('accounting_transactions', ['transaction_date' => '2026-03-05 08:00:00', 'total_amount' => '16000.00', 'created_by' => $ids['user'], 'description' => 'Milk collection from Pascal - 40.00L @ 400.00 Frw/L']);

        $this->service()->import();

        $row = DB::table('accounting_transactions')->where('id', $confirmed)->first();
        $this->assertSame([$buyer, 'sale_record'], [$row->account_id, $row->ownership_basis], 'the buyer owns a milk collection, not the creator\'s default account');
        $other = DB::table('accounting_transactions')->where('id', $ids['tx'])->first();
        $this->assertSame([$ids['account'], 'creator_sole_account'], [$other->account_id, $other->ownership_basis], 'no record confirms it: inferred, and labelled so');
    }

    public function test_the_ownership_refresh_corrects_earlier_guesses_and_is_repeatable(): void
    {
        $ids = $this->backup();
        $buyer = $this->source('accounts', ['name' => 'Rwimbogo MCC']);
        $farmer = $this->source('accounts', ['name' => 'Pascal']);
        $this->source('milk_sales', ['supplier_account_id' => $farmer, 'customer_account_id' => $buyer, 'quantity' => '10.00', 'unit_price' => '300.00', 'sale_at' => '2026-03-06 08:00:00', 'recorded_by' => $ids['user']]);
        $tx = $this->source('accounting_transactions', ['transaction_date' => '2026-03-06 08:00:00', 'total_amount' => '3000.00', 'created_by' => $ids['user'], 'description' => 'Milk collection from Pascal - 10.00L @ 300.00 Frw/L']);
        $this->service()->import();
        DB::table('accounting_transactions')->where('id', $tx)->update(['account_id' => $ids['account'], 'ownership_basis' => null]); // an earlier guess

        $first = $this->service()->refreshLedgerOwnership();
        $second = $this->service()->refreshLedgerOwnership();

        $this->assertSame(1, $first['owner_changed']);
        $this->assertSame($buyer, DB::table('accounting_transactions')->where('id', $tx)->value('account_id'));
        $this->assertSame(0, $second['changed']);
        $this->assertFileExists($first['log']);
    }

    public function test_the_relaxed_database_role_never_outlives_the_import(): void
    {
        $this->backup();
        $this->service()->import();
        $this->assertSame('origin', DB::selectOne('show session_replication_role')->session_replication_role);

        $this->source('user_accounts', ['user_id' => (string) Str::uuid(), 'account_id' => (string) Str::uuid(), 'role' => 'x', 'status' => 'active']);
        try {
            $this->service()->import();
        } catch (RuntimeException) {
        }

        $this->assertSame('origin', DB::selectOne('show session_replication_role')->session_replication_role, 'also after a failed, rolled-back import');
    }

    public function test_a_production_environment_needs_an_explicit_flag_and_maintenance_mode(): void
    {
        $this->backup();
        $this->app['env'] = 'production';

        try {
            $this->service()->import();
            $this->fail('production must be refused without the flag');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('--allow-production', $e->getMessage());
        }

        try {
            $this->service()->import(allowProduction: true);
            $this->fail('production must be refused while the application is up');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('maintenance', $e->getMessage());
        }

        $this->assertSame(0, DB::table('accounts')->count());
    }
}
