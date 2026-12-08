<?php

namespace Tests\Feature\Recovery;

use App\Models\Account;
use App\Models\AccountingTransaction;
use App\Models\MilkSale;
use App\Models\User;
use App\Services\Recovery\ReviewLists;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

/**
 * The confirmation lists are read-only: they point at records, they never change them.
 */
class ReviewListsTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private Account $mcc;

    private Account $farm;

    private User $user;

    private string $at = '2026-03-10 08:00:00';

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->useStoragePath(sys_get_temp_dir().'/gemura-test-storage-'.bin2hex(random_bytes(4)));
        [$this->mcc, $this->user] = $this->dairyParty('Rwimbogo MCC', ['view_sales']);
        [$this->farm] = $this->dairyParty('Pascal Farm', ['view_sales']);
        $this->relate($this->mcc, $this->farm);
    }

    private function sale(array $o = []): MilkSale
    {
        return $this->saleBetween($this->farm, $this->mcc, $this->user, array_merge(['sale_at' => $this->at, 'quantity' => '40.00', 'unit_price' => '400.00'], $o));
    }

    private function posting(string $litres = '40', string $price = '400', ?string $at = null, ?Account $owner = null): AccountingTransaction
    {
        $tx = $this->unscoped(fn () => AccountingTransaction::query()->create(['account_id' => ($owner ?? $this->mcc)->id, 'transaction_date' => $at ?? $this->at, 'total_amount' => bcmul($litres, $price, 2), 'created_by' => $this->user->id,
            'description' => "Milk collection from Pascal Farm - {$litres}L @ {$price} Frw/L"]));
        DB::table('accounting_transactions')->where('id', $tx->id)->update(['ownership_basis' => 'sale_record']);

        return $tx;
    }

    private function lists(): array
    {
        $lists = app(ReviewLists::class);
        $lists->build();

        return $lists->lists();
    }

    private function counts(): array
    {
        return array_map(fn ($t) => DB::table($t)->count(), ['milk_sales', 'accounting_transactions', 'accounting_transaction_entries', 'users', 'user_accounts', 'audit_logs']);
    }

    public function test_d3_lists_only_the_posting_that_belongs_to_a_cancelled_sale(): void
    {
        $cancelled = $this->sale(['status' => 'cancelled']);
        $posting = $this->posting();

        $ownTwin = $this->sale(['sale_at' => '2026-03-11 08:00:00', 'status' => 'cancelled']);
        $this->sale(['sale_at' => '2026-03-11 08:00:00']); // accepted twin: the single posting belongs to it
        $this->posting(at: '2026-03-11 08:00:00');

        $rows = $this->lists()['d3_cancelled_still_posted'][$this->mcc->id];

        $this->assertCount(1, $rows);
        $this->assertSame([$posting->id, 'Pascal Farm', $cancelled->id], [$rows[0][0], $rows[0][2], $rows[0][6]]);
        $this->assertNotContains($ownTwin->id, array_column($rows, 6));
    }

    public function test_d4_lists_a_paid_cancelled_sale_for_both_parties_and_asks_the_right_question(): void
    {
        $this->sale(['status' => 'cancelled', 'amount_paid' => '16000.00', 'payment_status' => 'paid']);
        $lists = $this->lists()['d4_refund_review'];

        $this->assertCount(1, $lists[$this->mcc->id]);
        $this->assertCount(1, $lists[$this->farm->id]);
        $this->assertSame('buyer (payer)', $lists[$this->mcc->id][0][1]);
        $this->assertStringContainsString('No payment is recorded', $lists[$this->mcc->id][0][10]);
    }

    public function test_d5_lists_impossible_dates_with_an_empty_real_date_column(): void
    {
        $old = $this->sale(['sale_at' => '1901-03-24 21:49:42']);
        $rows = $this->lists()['d5_missing_dates'][$this->mcc->id];

        $this->assertSame($old->id, $rows[0][0]);
        $this->assertSame('', $rows[0][8], 'no date is proposed or guessed');
    }

    public function test_d8_lists_real_duplicates_for_both_parties_but_not_distinct_legacy_records(): void
    {
        $a = $this->sale(['quantity' => '55.00']);
        $b = $this->sale(['quantity' => '55.00']);
        $l1 = $this->sale(['quantity' => '77.00', 'sale_at' => '2026-03-12 08:00:00']);
        $l2 = $this->sale(['quantity' => '77.00', 'sale_at' => '2026-03-12 08:00:00']);
        DB::table('milk_sales')->where('id', $l1->id)->update(['legacy_id' => 1]);
        DB::table('milk_sales')->where('id', $l2->id)->update(['legacy_id' => 2]);

        $lists = $this->lists()['d8_duplicate_sales'];

        $this->assertCount(1, $lists[$this->mcc->id]);
        $this->assertCount(1, $lists[$this->farm->id]);
        $this->assertSame('probable', $lists[$this->mcc->id][0][1]);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], explode(' ', $lists[$this->mcc->id][0][7]));
    }

    public function test_d8_national_ids_are_masked_routed_and_never_merged(): void
    {
        $creator = $this->makeUser();
        DB::table('users')->where('id', $creator->id)->update(['default_account_id' => $this->mcc->id]);
        $one = $this->makeUser(['nid' => '1199880012345678', 'created_by' => $creator->id]);
        $this->makeUser(['nid' => '1199880012345678']);

        $lists = $this->lists()['d8_shared_national_ids'];
        $users = DB::table('users')->count();

        $this->assertCount(1, $lists[$this->mcc->id], 'routed to the account that onboarded the person');
        $this->assertCount(1, $lists['platform']);
        $this->assertSame($one->id, $lists[$this->mcc->id][0][3]);
        $this->assertSame('119…78', $lists[$this->mcc->id][0][1]);
        $this->assertStringNotContainsString('1199880012345678', json_encode($lists));
        $this->assertSame($users, DB::table('users')->count());
    }

    public function test_d9_lists_ledger_gaps_under_the_account_that_keeps_the_ledger(): void
    {
        $this->posting('40', '400'); // proves the MCC keeps a milk ledger (sale for 2026-03-10 below has a posting)
        $this->sale();
        $unposted = $this->sale(['sale_at' => '2026-03-15 09:00:00', 'quantity' => '12.00']);
        $orphan = $this->posting('99', '300', '2026-03-20 10:00:00');

        $lists = $this->lists();

        $this->assertSame($unposted->id, $lists['d9_sales_without_posting'][$this->mcc->id][0][0]);
        $this->assertSame($orphan->id, $lists['d9_postings_without_sale'][$this->mcc->id][0][0]);
    }

    public function test_building_and_writing_the_lists_changes_no_record_and_files_have_blank_decision_columns(): void
    {
        $this->sale(['status' => 'cancelled', 'amount_paid' => '100.00', 'payment_status' => 'paid']);
        $this->sale(['sale_at' => '1901-01-24 21:49:42', 'notes' => '=cmd()']);
        $this->posting();
        $before = $this->counts();
        $snapshot = DB::table('milk_sales')->orderBy('id')->get()->toJson();

        $lists = app(ReviewLists::class);
        $summary = $lists->build();
        $dir = $lists->write();

        $this->assertSame($before, $this->counts());
        $this->assertSame($snapshot, DB::table('milk_sales')->orderBy('id')->get()->toJson());
        $this->assertGreaterThan(0, $summary['d4_refund_review']['rows']);
        $this->assertFileExists($dir.'/INDEX.csv');
        $file = $dir.'/d5_missing_dates/'.$this->mcc->id.'.csv';
        $this->assertStringContainsString('decision,decided_by,decided_on,note', File::get($file));
        $this->assertSame(',,,', substr(trim(explode("\n", File::get($file))[1]), -3), 'the four decision columns are empty');
        File::deleteDirectory($dir);
    }
}
