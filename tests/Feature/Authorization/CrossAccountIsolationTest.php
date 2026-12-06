<?php

namespace Tests\Feature\Authorization;

use App\Authorization\ActiveAccountContext;
use App\Models\Account;
use App\Models\Animal;
use App\Models\AnimalWeight;
use App\Models\AuditLog;
use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\BelongsToParties;
use App\Models\Concerns\ScopedThroughParent;
use App\Models\Farm;
use App\Models\FlockDailyRecord;
use App\Models\PigBatch;
use App\Models\PigBatchWeight;
use App\Models\PoultryFlock;
use App\Models\User;
use App\Rules\ExistsInActiveAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use LogicException;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

class CrossAccountIsolationTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    private const ALL = ['farms.manage', 'animals.manage', 'poultry.manage', 'pigs.manage'];

    /** @return array{0: Account, 1: Account, 2: User, 3: array, 4: array} */
    private function twoAccounts(): array
    {
        $a = $this->makeAccount();
        $b = $this->makeAccount();
        $user = $this->memberOf($a, self::ALL);

        return [$a, $b, $user, $this->seedLivestock($a), $this->seedLivestock($b)];
    }

    public function test_records_of_another_account_are_not_found_by_id_for_farm_animal_poultry_and_pigs(): void
    {
        [$a, , $user, , $theirs] = $this->twoAccounts();

        $this->inAccount($user, $a);
        $this->getJson("/farms/{$theirs['farm']->id}")->assertNotFound();
        $this->getJson("/animals/{$theirs['animal']->id}")->assertNotFound();
        $this->getJson("/poultry/{$theirs['flock']->id}")->assertNotFound();
        $this->getJson("/pigs/{$theirs['batch']->id}")->assertNotFound();
    }

    public function test_listings_never_include_other_accounts_records(): void
    {
        [$a, , $user, $mine, $theirs] = $this->twoAccounts();

        $this->inAccount($user, $a);
        foreach (['farms' => 'farm', 'animals' => 'animal', 'poultry' => 'flock', 'pigs' => 'batch'] as $path => $key) {
            $response = $this->getJson("/{$path}")->assertOk();
            $ids = collect($response->json('data'))->pluck('id')->all();
            $this->assertSame([$mine[$key]->id], $ids, $path);
            $this->assertNotContains($theirs[$key]->id, $ids, $path);
        }
    }

    public function test_guessing_ids_or_malformed_ids_reveal_nothing(): void
    {
        [$a, , $user] = $this->twoAccounts();

        $this->inAccount($user, $a);
        $this->getJson('/farms/00000000-0000-0000-0000-000000000000')->assertNotFound();
        $this->getJson('/farms/not-a-uuid')->assertNotFound();
        $this->getJson("/farms/1' OR '1'='1")->assertNotFound();
    }

    public function test_child_records_are_isolated_through_their_parent(): void
    {
        [$a, $b, , $mine, $theirs] = $this->twoAccounts();
        $this->unscoped(function () use ($theirs) {
            FlockDailyRecord::create(['flock_id' => $theirs['flock']->id, 'record_date' => '2026-02-01']);
            PigBatchWeight::create(['batch_id' => $theirs['batch']->id, 'avg_weight_kg' => 40, 'weighed_date' => '2026-02-01']);
        });

        app(ActiveAccountContext::class)->runAs($a->id, function () use ($mine, $theirs) {
            $this->assertSame([$mine['weight']->id], AnimalWeight::query()->pluck('id')->all());
            $this->assertNull(AnimalWeight::query()->find($theirs['weight']->id));
            $this->assertSame(0, FlockDailyRecord::query()->count());
            $this->assertSame(0, PigBatchWeight::query()->count());
        });

        app(ActiveAccountContext::class)->runAs($b->id, function () use ($theirs) {
            $this->assertSame(1, FlockDailyRecord::query()->count());
            $this->assertSame(1, PigBatchWeight::query()->count());
            $this->assertNotNull(AnimalWeight::query()->find($theirs['weight']->id));
        });
    }

    public function test_without_an_active_account_every_scoped_query_is_empty(): void
    {
        [, , , $mine] = $this->twoAccounts();

        $this->assertSame(0, Farm::query()->count());
        $this->assertSame(0, Animal::query()->count());
        $this->assertSame(0, PoultryFlock::query()->count());
        $this->assertSame(0, PigBatch::query()->count());
        $this->assertSame(0, AnimalWeight::query()->count());
        $this->assertNull(Farm::query()->find($mine['farm']->id));
    }

    public function test_policy_independently_denies_a_foreign_record_even_if_the_scope_were_bypassed(): void
    {
        [$a, , $user, , $theirs] = $this->twoAccounts();
        $foreign = $this->unscoped(fn () => Farm::query()->findOrFail($theirs['farm']->id));

        app(ActiveAccountContext::class)->setAccount($a->id);

        $this->assertTrue(Gate::forUser($user)->denies('view', $foreign));
        $this->assertTrue(Gate::forUser($user)->denies('update', $foreign));
        $this->assertTrue(Gate::forUser($user)->denies('delete', $foreign));
        $this->assertGreaterThanOrEqual(3, AuditLog::query()->where('action', 'cross_account_denied')->count());
    }

    public function test_records_cannot_be_created_for_another_account(): void
    {
        [$a, $b, $user] = $this->twoAccounts();
        app(ActiveAccountContext::class)->setAccount($a->id);

        $own = Farm::create(['name' => 'Auto-owned', 'code' => 'AUTO1']);
        $this->assertSame($a->id, $own->account_id, 'account_id is taken from the context');

        $this->expectException(LogicException::class);
        Farm::create(['account_id' => $b->id, 'name' => 'Smuggled', 'code' => 'EVIL1']);
    }

    public function test_records_cannot_be_created_through_the_scope_in_support_mode(): void
    {
        [$a] = $this->twoAccounts();
        app(ActiveAccountContext::class)->setSupport($a->id);

        $this->expectException(LogicException::class);
        Farm::create(['name' => 'Nope', 'code' => 'NOPE1']);
    }

    public function test_validation_rule_rejects_ids_of_other_accounts_like_unknown_ids(): void
    {
        [$a, , , $mine, $theirs] = $this->twoAccounts();

        app(ActiveAccountContext::class)->runAs($a->id, function () use ($mine, $theirs) {
            $check = fn (string $id) => Validator::make(['farm_id' => $id], ['farm_id' => [new ExistsInActiveAccount(Farm::class)]])->passes();

            $this->assertTrue($check($mine['farm']->id));
            $this->assertFalse($check($theirs['farm']->id));
            $this->assertFalse($check('00000000-0000-0000-0000-000000000000'));
            $this->assertFalse($check('x'));
        });
    }

    public function test_a_user_in_two_accounts_sees_only_the_active_one_after_switching(): void
    {
        [$a, $b, $user, $mine, $theirs] = $this->twoAccounts();
        $this->enroll($user, $b, $this->makeRole('second', self::ALL));

        $this->inAccount($user, $a)->getJson("/farms/{$theirs['farm']->id}")->assertNotFound();
        $this->post('/account/switch', ['account_id' => $b->id]);
        $this->getJson("/farms/{$theirs['farm']->id}")->assertOk();
        $this->getJson("/farms/{$mine['farm']->id}")->assertNotFound();
    }

    public function test_every_table_referencing_an_account_is_scoped_or_on_the_reviewed_allow_list(): void
    {
        // Tables of later modules stay on this list until their phase adds the scope trait.
        $pending = [
            'account_memberships', 'api_keys', 'inventory_items',
            'regional_supervisor_districts', 'user_accounts', 'mcc_onboarding_submissions',
            // Community content is platform-wide by design (personal tables carry OwnedByUserScope).
            'feed_posts', 'feed_stories',
            // Columns that name the OTHER party of an already-scoped record, not a tenant of their own.
            'accounts', 'users', 'locations',
        ];

        $scoped = [];
        foreach (glob(app_path('Models/*.php')) as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');
            $model = new $class; // booting the model registers its global scopes
            if ($model->getGlobalScopes() !== [] || array_intersect([BelongsToAccount::class, BelongsToParties::class, ScopedThroughParent::class], class_uses_recursive($class))) {
                $scoped[] = (new $class)->getTable();
            }
        }

        $referencing = DB::table('information_schema.columns')
            ->where('table_schema', 'public')->where('column_name', 'like', '%account_id')->pluck('table_name')->unique()->all();

        $unreviewed = array_values(array_diff($referencing, $scoped, $pending));

        $this->assertSame([], $unreviewed, 'These tables reference an account but are neither scoped nor on the reviewed allow-list.');
        $this->assertEqualsCanonicalizing([], array_values(array_intersect($scoped, $pending)), 'a scoped table must not stay on the pending list');
    }
}
