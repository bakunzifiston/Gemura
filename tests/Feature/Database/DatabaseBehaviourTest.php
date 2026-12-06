<?php

namespace Tests\Feature\Database;

use App\Enums\AnimalGender;
use App\Enums\FarmProductionMode;
use App\Enums\UserStatus;
use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\ChartOfAccount;
use App\Models\Farm;
use App\Models\FarmSpeciesFocus;
use App\Models\Species;
use App\Models\Wallet;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsGemuraData;
use Tests\TestCase;

/**
 * PostgreSQL-specific behaviour that must survive the move to Laravel:
 * uuid defaults, enums, arrays, jsonb, precision, triggers, constraints.
 */
class DatabaseBehaviourTest extends TestCase
{
    use BuildsGemuraData;
    use RefreshDatabase;

    public function test_uuid_primary_keys_are_generated_by_the_application_and_by_the_database_default(): void
    {
        $account = $this->makeAccount();
        $this->assertTrue(Str::isUuid($account->id));

        // poultry_flocks.id has DEFAULT gen_random_uuid(); insert without an id.
        DB::table('poultry_flocks')->insert([
            'account_id' => $account->id, 'name' => 'Flock A', 'opening_head_count' => 10,
            'current_head_count' => 10, 'started_at' => '2026-01-01', 'updated_at' => now(),
        ]);

        $this->assertTrue(Str::isUuid(DB::table('poultry_flocks')->value('id')));
    }

    public function test_enum_columns_cast_to_php_enums_and_reject_unknown_values(): void
    {
        $user = $this->makeUser();
        $this->assertSame(UserStatus::Active, $user->status);

        $this->expectException(QueryException::class);
        DB::table('users')->where('id', $user->id)->update(['status' => 'not_a_status']);
    }

    public function test_text_array_column_round_trips_awkward_values_and_defaults_to_empty(): void
    {
        $key = (new ApiKey)->forceFill(['key' => 'gk_'.Str::random(8)]);
        $key->save();
        $key->refresh();
        $this->assertSame([], $key->scopes);

        $scopes = ['milk:read', 'with,comma', 'with "quote"', 'back\\slash', ''];
        $key->update(['scopes' => $scopes]);

        $this->assertSame($scopes, $key->refresh()->scopes);
    }

    public function test_enum_array_column_round_trips_as_php_enums(): void
    {
        $account = $this->makeAccount();
        $farm = Farm::create(['account_id' => $account->id, 'name' => 'Farm', 'code' => 'F-'.Str::random(5)]);
        $species = Species::create(['code' => 'CATTLE', 'name' => 'Cattle']);
        $modes = array_slice(FarmProductionMode::cases(), 0, 2);

        FarmSpeciesFocus::create(['farm_id' => $farm->id, 'species_id' => $species->id, 'modes' => $modes]);

        $stored = FarmSpeciesFocus::query()->where('farm_id', $farm->id)->first();
        $this->assertSame($modes, $stored->modes);
        $this->assertSame(
            '{'.implode(',', array_map(fn ($m) => $m->value, $modes)).'}',
            DB::table('farm_species_focus')->where('farm_id', $farm->id)->value('modes'),
        );
    }

    public function test_jsonb_numeric_and_millisecond_timestamp_precision(): void
    {
        $log = AuditLog::create([
            'entity_type' => 'test', 'entity_id' => '1', 'action' => 'x',
            'changes' => ['a' => ['b' => 1], 'list' => [1, 2]],
        ]);
        $this->assertSame(['a' => ['b' => 1], 'list' => [1, 2]], $log->refresh()->changes);

        $account = $this->makeAccount();
        $wallet = Wallet::create(['account_id' => $account->id])->refresh();
        $this->assertSame('0.00', $wallet->balance);

        DB::table('accounts')->where('id', $account->id)->update(['created_at' => '2026-01-01 10:00:00.123456']);
        $this->assertSame('2026-01-01 10:00:00.123', substr((string) DB::table('accounts')->where('id', $account->id)->value('created_at'), 0, 23));
    }

    public function test_updated_at_triggers_exist_and_fire_on_update(): void
    {
        $account = $this->makeAccount();
        DB::table('payroll_suppliers')->insert([
            'id' => (string) Str::uuid(), 'supplier_account_id' => $account->id, 'updated_at' => '2000-01-01 00:00:00',
        ]);

        DB::table('payroll_suppliers')->where('supplier_account_id', $account->id)->update(['updated_at' => '2000-01-01 00:00:00']);

        $this->assertGreaterThan('2020-01-01', (string) DB::table('payroll_suppliers')->where('supplier_account_id', $account->id)->value('updated_at'));
    }

    public function test_unique_indexes_are_enforced(): void
    {
        $this->makeAccount(['code' => 'DUP-1']);

        $this->expectException(QueryException::class);
        $this->makeAccount(['code' => 'DUP-1']);
    }

    public function test_user_phone_is_unique_but_email_is_not(): void
    {
        $this->makeUser(['phone' => '250700000001', 'email' => 'same@example.test']);
        $this->makeUser(['phone' => '250700000002', 'email' => 'same@example.test']);

        $this->expectException(QueryException::class);
        $this->makeUser(['phone' => '250700000001']);
    }

    public function test_foreign_key_actions_cascade_set_null_and_restrict_as_in_the_source_schema(): void
    {
        $account = $this->makeAccount();
        $wallet = Wallet::create(['account_id' => $account->id]);
        $user = $this->makeUser(['default_account_id' => $account->id]);

        $account->delete();

        $this->assertNull(Wallet::find($wallet->id), 'wallets.account_id is ON DELETE CASCADE');
        $this->assertNull($user->refresh()->default_account_id, 'users.default_account_id is ON DELETE SET NULL');

        $chart = ChartOfAccount::create(['code' => '1000', 'name' => 'Cash', 'account_type' => 'asset']);
        $tx = (string) Str::uuid();
        DB::table('accounting_transactions')->insert(['id' => $tx, 'transaction_date' => now(), 'total_amount' => 10]);
        DB::table('accounting_transaction_entries')->insert(['id' => (string) Str::uuid(), 'transaction_id' => $tx, 'account_id' => $chart->id]);

        $this->expectException(QueryException::class);
        $chart->delete(); // accounting_transaction_entries.account_id is ON DELETE RESTRICT
    }

    public function test_accounting_transactions_farm_id_deliberately_has_no_foreign_key(): void
    {
        // Documented in DATABASE_ANALYSIS.md: the source schema has an index but no FK here.
        DB::table('accounting_transactions')->insert([
            'id' => (string) Str::uuid(), 'transaction_date' => now(), 'total_amount' => 1, 'farm_id' => (string) Str::uuid(),
        ]);

        $this->assertSame(1, DB::table('accounting_transactions')->count());
    }

    public function test_schema_has_no_check_constraints_as_in_the_source(): void
    {
        $this->assertSame(0, DB::table('pg_constraint')->where('contype', 'c')->whereIn('conrelid', fn ($q) => $q->select('oid')->from('pg_class')->whereIn('relnamespace', fn ($n) => $n->select('oid')->from('pg_namespace')->where('nspname', 'public')))->count());
    }

    public function test_self_referencing_relationships_work(): void
    {
        $parent = $this->makeAccount();
        $child = $this->makeAccount(['parent_id' => $parent->id]);

        $this->assertTrue($child->parent->is($parent));
        $this->assertTrue($parent->children->first()->is($child));
    }

    public function test_sensitive_columns_are_hidden_from_serialisation(): void
    {
        $user = $this->makeUser(['token' => 'legacy-token']);
        $key = (new ApiKey)->forceFill(['key' => 'k', 'key_hash' => 'h']);
        $key->save();

        $this->assertArrayNotHasKey('password_hash', $user->toArray());
        $this->assertArrayNotHasKey('token', $user->toArray());
        $this->assertArrayNotHasKey('key', $key->toArray());
        $this->assertArrayNotHasKey('key_hash', $key->toArray());
        $this->assertSame(AnimalGender::Male->value, 'male');
    }
}
