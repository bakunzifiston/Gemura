<?php

namespace Tests\Feature\Recovery;

use App\Models\Account;
use App\Models\AccountingTransaction;
use App\Models\MilkSale;
use App\Services\Recovery\TestRecords;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsDairyData;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * Questionable historical records are kept exactly as recorded and only FLAGGED; ledger owners that are merely inferred are never
 * presented as verified; test and demo records stay out of platform statistics.
 */
class HistoricalRecordsTest extends TestCase
{
    use BuildsDairyData;
    use BuildsFarmData;
    use RefreshDatabase;

    private function flag(MilkSale $sale): ?string
    {
        return $this->unscoped(fn () => MilkSale::query()->whereKey($sale->id)->selectRaw(MilkSale::reviewSql().' as review')->value('review'));
    }

    private function mark(MilkSale $sale, array $attributes): void
    {
        $this->unscoped(fn () => DB::table('milk_sales')->where('id', $sale->id)->update($attributes));
    }

    public function test_each_kind_of_questionable_sale_gets_its_flag_and_a_normal_sale_none(): void
    {
        [$mcc, $user] = $this->dairyParty('MCC', ['view_sales', 'create_sales']);
        [$farm] = $this->dairyParty('Farm', ['view_sales']);
        $this->relate($mcc, $farm);

        $clean = $this->saleBetween($farm, $mcc, $user);
        $old = $this->saleBetween($farm, $mcc, $user, ['sale_at' => '1901-03-04 10:00:00', 'quantity' => '11.00']);
        $self = $this->saleBetween($mcc, $mcc, $user, ['quantity' => '12.00']);
        $paidButCancelled = $this->saleBetween($farm, $mcc, $user, ['status' => 'cancelled', 'amount_paid' => '4500.00', 'payment_status' => 'paid', 'quantity' => '13.00']);
        $stranger = $this->makeAccount(['name' => 'Stranger']);
        $noRelationship = $this->saleBetween($stranger, $mcc, $user, ['quantity' => '14.00']);
        $system = $this->makeAccount(['name' => 'System']);
        $placeholder = $this->saleBetween($system, $mcc, $user, ['quantity' => '15.00']);

        $this->assertNull($this->flag($clean));
        $this->assertSame(['date_implausible', 'same_party', 'paid_not_accepted', 'no_relationship', 'placeholder_party'], array_map(fn ($s) => $this->flag($s), [$old, $self, $paidButCancelled, $noRelationship, $placeholder]));
        $this->assertSame('11.00', $this->unscoped(fn () => $old->fresh()->quantity), 'the record itself is untouched');
    }

    public function test_real_duplicates_are_flagged_but_legacy_records_with_their_own_ids_are_not(): void
    {
        [$mcc, $user] = $this->dairyParty('MCC', ['view_sales']);
        [$farm] = $this->dairyParty('Farm', ['view_sales']);
        $this->relate($mcc, $farm);
        $at = now()->subDays(3)->startOfMinute();

        $a = $this->saleBetween($farm, $mcc, $user, ['sale_at' => $at, 'quantity' => '40.00']);
        $b = $this->saleBetween($farm, $mcc, $user, ['sale_at' => $at, 'quantity' => '40.00']);
        $legacy1 = $this->saleBetween($farm, $mcc, $user, ['sale_at' => $at->copy()->subDay(), 'quantity' => '77.00']);
        $legacy2 = $this->saleBetween($farm, $mcc, $user, ['sale_at' => $at->copy()->subDay(), 'quantity' => '77.00']);
        $this->mark($legacy1, ['legacy_id' => 1001]);
        $this->mark($legacy2, ['legacy_id' => 1002]);
        $later = $this->saleBetween($farm, $mcc, $user, ['sale_at' => $at->copy()->subDays(2), 'quantity' => '66.00']);
        $twin = $this->saleBetween($farm, $mcc, $user, ['sale_at' => $at->copy()->subDays(2), 'quantity' => '66.00']);
        $this->mark($twin, ['created_at' => now()->addDays(2)]);

        $this->assertSame(['duplicate_probable', 'duplicate_probable'], [$this->flag($a), $this->flag($b)], 'same parties, time and litres, entered within minutes by the same person');
        $this->assertSame([null, null], [$this->flag($legacy1), $this->flag($legacy2)], 'distinct legacy ids = distinct records of the old system');
        $this->assertSame(['duplicate_possible', 'duplicate_possible'], [$this->flag($later), $this->flag($twin)], 'entered days apart: possible, not probable');
    }

    public function test_the_sales_list_can_show_only_flagged_sales_and_the_dashboard_points_to_them(): void
    {
        [$mcc, $user] = $this->dairyParty('MCC', ['view_sales', 'create_sales', 'view_collections']);
        [$farm] = $this->dairyParty('Farm', ['view_sales']);
        $this->relate($mcc, $farm);
        $this->saleBetween($farm, $mcc, $user, ['quantity' => '21.00']);
        $this->saleBetween($farm, $mcc, $user, ['sale_at' => '1901-01-02 00:00:00', 'quantity' => '22.00']);

        $all = $this->inAccount($user, $mcc)->get('/milk-sales')->assertOk()->assertSee('Needs review · 1');
        $this->assertStringContainsString('Impossible date', $all->getContent());

        $only = $this->inAccount($user, $mcc)->get('/milk-sales?review=1')->assertOk()->getContent();
        $this->assertStringContainsString('22.00', $only);
        $this->assertStringNotContainsString('21.00', $only);

        $this->inAccount($user, $mcc)->get('/')->assertOk()->assertSee('1 milk sale(s) look unusual');
    }

    public function test_inferred_ledger_owners_are_called_provisional_and_confirmed_ones_are_not(): void
    {
        [$account, $user] = $this->dairyParty('Books', ['accounting.view', 'accounting.manage']);
        $post = fn (?string $basis, string $amount) => $this->unscoped(fn () => AccountingTransaction::query()->create(['account_id' => $account->id, 'transaction_date' => now()->subDay(), 'total_amount' => $amount, 'created_by' => $user->id])->forceFill(['ownership_basis' => $basis])->save());

        $post('sale_record', '100.00');
        $post(null, '200.00');
        $this->inAccount($user, $account)->get('/ledger/trial-balance')->assertOk()->assertDontSee('inferred from the user who created them');

        $post('creator_sole_account', '300.00');
        $post('creator_default', '400.00');
        $this->inAccount($user, $account)->get('/ledger/trial-balance')->assertOk()->assertSee('2 recovered transaction(s) (700.00 RWF in total)', false);
    }

    public function test_test_records_are_recognised_by_pattern_and_the_absence_of_activity_never_by_pattern_alone(): void
    {
        [$mcc, $user] = $this->dairyParty('MCC', ['view_sales']);
        $demo = $this->makeAccount(['name' => 'Demo Dairy Farm', 'code' => 'DEMO-FARM']);
        $emptyTest = $this->makeAccount(['name' => 'Test Farmer User Account']);
        $busyTest = $this->makeAccount(['name' => 'Test Collective']);
        $this->saleBetween($busyTest, $mcc, $user);
        $real = $this->makeAccount(['name' => 'Latest Dairy']);

        $demoUser = $this->makeUser(['email' => 'farmer@demo.test']);
        $idleTester = $this->makeUser(['email' => 'test@orora.rw']);
        $placeholderEmail = $this->makeUser(['email' => 'supplier8@example.com']);
        $testerWithHistory = $this->makeUser(['email' => 'test@busy.rw']);
        $this->unscoped(fn () => DB::table('users')->where('id', $testerWithHistory->id)->update(['last_login' => now()]));

        $registry = app(TestRecords::class);

        $this->assertEqualsCanonicalizing([$demo->id, $emptyTest->id], array_values(array_intersect($registry->accountIds(), [$demo->id, $emptyTest->id, $busyTest->id, $real->id])));
        $this->assertSame('demo', $registry->reasonForAccount($demo->id));
        $this->assertSame('test', $registry->reasonForAccount($emptyTest->id));
        $this->assertNull($registry->reasonForAccount($busyTest->id), 'a "Test…" name with real sales is a real account');
        $this->assertEqualsCanonicalizing([$demoUser->id, $idleTester->id], array_values(array_intersect($registry->userIds(), [$demoUser->id, $idleTester->id, $placeholderEmail->id, $testerWithHistory->id])));
    }

    public function test_platform_statistics_leave_test_and_demo_accounts_out(): void
    {
        $admin = $this->platformUser(['platform.accounts.view']);
        $this->makeAccount(['name' => 'Real One']);
        $this->makeAccount(['name' => 'Test Placeholder']);
        $this->makeAccount(['name' => 'Demo Dairy Farm', 'code' => 'DEMO-FARM']);
        $real = $this->unscoped(fn () => Account::query()->where('status', 'active')->whereNotIn('id', app(TestRecords::class)->accountIds())->count());
        $all = $this->unscoped(fn () => Account::query()->where('status', 'active')->count());
        $this->assertSame($all - 2, $real);

        $platform = $this->unscoped(fn () => Account::query()->where('type', 'admin')->firstOrFail());
        $html = $this->inAccount($admin, $platform)->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/Active accounts.{0,400}?>'.$real.'</s', $html);
        $this->assertStringNotContainsString('Demo Dairy Farm', $html);
        $this->assertStringNotContainsString('Test Placeholder', $html);
        $this->assertNotNull(Str::of($html));
    }
}
