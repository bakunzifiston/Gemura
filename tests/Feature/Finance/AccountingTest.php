<?php

namespace Tests\Feature\Finance;

use App\Authorization\ActiveAccountContext;
use App\Http\Controllers\Finance\LedgerController;
use App\Models\AccountingTransaction;
use App\Models\AccountingTransactionEntry;
use App\Models\AuditLog;
use App\Models\ChartOfAccount;
use App\Services\Finance\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsFinanceData;
use Tests\TestCase;

class AccountingTest extends TestCase
{
    use BuildsFinanceData;
    use RefreshDatabase;

    private array $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = $this->chart();
    }

    private function postJournal($user, $account, array $payload)
    {
        return $this->inAccount($user, $account)->post('/journal', $payload);
    }

    private function sale(string $amount = '100.00'): array
    {
        return $this->journalPayload([[$this->c['cash']->id, $amount, ''], [$this->c['sales']->id, '', $amount]]);
    }

    private function txs()
    {
        return $this->unscoped(fn () => AccountingTransaction::query()->orderBy('created_at')->orderBy('id')->get());
    }

    public function test_a_balanced_journal_is_posted_atomically_in_the_active_account(): void
    {
        [$a, $user] = $this->ledgerParty();

        $this->postJournal($user, $a, $this->sale('1500.50'))->assertSessionHasNoErrors();

        $tx = $this->txs()->sole();
        $this->assertSame([$a->id, '1500.50', $user->id], [$tx->account_id, $tx->total_amount, $tx->created_by]);
        $this->assertMatchesRegularExpression('/^JV-\d{8}-[A-Z0-9]{6}$/', $tx->reference_number);
        $entries = $this->unscoped(fn () => AccountingTransactionEntry::query()->where('transaction_id', $tx->id)->get());
        $this->assertCount(2, $entries);
        $this->assertSame('0.00', bcadd((string) $entries->sum('debit_amount'), bcmul('-1', (string) $entries->sum('credit_amount'), 2), 2));
        $this->assertSame(1, AuditLog::query()->where('action', 'accounting.posted')->count());
    }

    public function test_an_unbalanced_or_malformed_journal_is_rejected_and_leaves_nothing(): void
    {
        [$a, $user] = $this->ledgerParty();
        $cash = $this->c['cash']->id;
        $sales = $this->c['sales']->id;

        $this->postJournal($user, $a, $this->journalPayload([[$cash, '100.00', ''], [$sales, '', '99.99']]))->assertSessionHasErrors('lines');
        $this->postJournal($user, $a, $this->journalPayload([[$cash, '100.00', ''], [$sales, '', '100.01']]))->assertSessionHasErrors('lines');
        $this->postJournal($user, $a, $this->journalPayload([[$cash, '100', '100'], [$sales, '', '']]))->assertSessionHasErrors('lines'); // both sides on one line
        $this->postJournal($user, $a, $this->journalPayload([[$cash, '', ''], [$sales, '', '']]))->assertSessionHasErrors('lines'); // no amounts
        $this->postJournal($user, $a, $this->journalPayload([[$cash, '0', ''], [$sales, '', '0']]))->assertSessionHasErrors('lines');
        $this->postJournal($user, $a, $this->journalPayload([[$cash, '100', '']]))->assertSessionHasErrors('lines');
        $this->postJournal($user, $a, $this->journalPayload([[$cash, '-50', ''], [$sales, '', '-50']]))->assertSessionHasErrors();
        $this->postJournal($user, $a, $this->journalPayload([[$cash, '10.005', ''], [$sales, '', '10.005']]))->assertSessionHasErrors();
        $this->postJournal($user, $a, array_merge($this->sale(), ['lines' => []]))->assertSessionHasErrors('lines');
        $this->assertCount(0, $this->txs());
        $this->assertSame(0, $this->unscoped(fn () => AccountingTransactionEntry::query()->count()));
    }

    public function test_the_arithmetic_is_exact_to_the_cent(): void
    {
        [$a, $user] = $this->ledgerParty();

        // 0.10 + 0.20 must equal 0.30 exactly (floats would not).
        $this->postJournal($user, $a, $this->journalPayload([[$this->c['cash']->id, '0.10', ''], [$this->c['bank']->id, '0.20', ''], [$this->c['sales']->id, '', '0.30']]))->assertSessionHasNoErrors();
        $this->postJournal($user, $a, $this->journalPayload([[$this->c['cash']->id, '9999999999999.99', ''], [$this->c['sales']->id, '', '9999999999999.99']]))->assertSessionHasNoErrors();
        $this->assertSame('0.30', $this->txs()->first()->total_amount);
    }

    public function test_accounts_must_exist_and_be_active_and_other_input_is_validated(): void
    {
        [$a, $user] = $this->ledgerParty();
        $b = $this->makeAccount();
        $foreignFarm = $this->seedLivestock($b)['farm'];

        $this->postJournal($user, $a, $this->journalPayload([[$this->c['closed']->id, '5', ''], [$this->c['sales']->id, '', '5']]))->assertSessionHasErrors(['lines' => __('resources.errors.chart_account_invalid')]);
        $this->postJournal($user, $a, $this->journalPayload([[(string) Str::uuid(), '5', ''], [$this->c['sales']->id, '', '5']]))->assertSessionHasErrors(['lines' => __('resources.errors.chart_account_invalid')]);
        $this->postJournal($user, $a, array_merge($this->sale(), ['transaction_date' => now()->addDays(3)->format('Y-m-d')]))->assertSessionHasErrors('transaction_date');
        $this->postJournal($user, $a, array_merge($this->sale(), ['transaction_date' => 'not-a-date']))->assertSessionHasErrors('transaction_date');
        $this->postJournal($user, $a, array_merge($this->sale(), ['farm_id' => $foreignFarm->id]))->assertSessionHasErrors('farm_id');
        $this->postJournal($user, $a, array_merge($this->sale(), ['dairy_share_pct' => '100.01']))->assertSessionHasErrors('dairy_share_pct');
        $this->postJournal($user, $a, array_merge($this->sale(), ['cost_tags' => 'reversal_of:abc']))->assertSessionHasErrors(['cost_tags' => __('resources.errors.tag_reserved')]);
        $this->assertCount(0, $this->txs());
    }

    public function test_farm_allocation_dairy_share_and_normalised_tags_are_stored(): void
    {
        [$a, $user] = $this->ledgerParty();
        $farm = $this->seedLivestock($a)['farm'];

        $this->postJournal($user, $a, array_merge($this->sale(), ['farm_id' => $farm->id, 'dairy_share_pct' => '62.5', 'cost_tags' => ' Dairy, FEED ,dairy,, ']))->assertSessionHasNoErrors();

        $tx = $this->txs()->sole();
        $this->assertSame([$farm->id, '62.50', ['dairy', 'feed']], [$tx->farm_id, $tx->dairy_share_pct, $tx->cost_tags]);
    }

    public function test_posted_history_cannot_be_edited_or_deleted(): void
    {
        [$a, $user] = $this->ledgerParty();
        $this->postJournal($user, $a, $this->sale());
        $tx = $this->txs()->sole();

        $this->get("/journal/{$tx->id}/edit")->assertNotFound();
        $this->put("/journal/{$tx->id}", ['description' => 'tampered'])->assertNotFound();
        $this->delete("/journal/{$tx->id}")->assertNotFound();
        $this->post('/journal/'.$tx->id)->assertStatus(405);
        $this->assertSame('Test posting', $this->unscoped(fn () => $tx->fresh()->description));
    }

    // ------------------------------------------------------------------ reversal

    public function test_a_reversal_mirrors_the_original_exactly_once_and_leaves_it_untouched(): void
    {
        [$a, $user] = $this->ledgerParty();
        $this->postJournal($user, $a, array_merge($this->sale('250.00'), ['cost_tags' => 'dairy']));
        $orig = $this->txs()->sole();
        $before = $this->unscoped(fn () => DB::table('accounting_transactions')->where('id', $orig->id)->first());

        $this->post("/journal/{$orig->id}/reverse", [])->assertSessionHasErrors('reason');
        $this->post("/journal/{$orig->id}/reverse", ['reason' => 'Posted to the wrong period'])->assertSessionHasNoErrors();

        $rev = $this->txs()->last();
        $this->assertNotSame($orig->id, $rev->id);
        $this->assertSame(['250.00', ['dairy', 'reversal_of:'.$orig->id]], [$rev->total_amount, $rev->cost_tags]);
        $this->assertStringContainsString('Posted to the wrong period', $rev->description);
        $mirror = $this->unscoped(fn () => AccountingTransactionEntry::query()->where('transaction_id', $rev->id)->get()->mapWithKeys(fn ($e) => [$e->account_id => [(string) $e->debit_amount, (string) $e->credit_amount]]));
        $this->assertSame(['0.00', '250.00'], $mirror[$this->c['cash']->id]);
        $this->assertSame(['250.00', '0.00'], $mirror[$this->c['sales']->id]);
        $this->assertEquals($before, $this->unscoped(fn () => DB::table('accounting_transactions')->where('id', $orig->id)->first()), 'the posted original is not modified');

        $this->post("/journal/{$orig->id}/reverse", ['reason' => 'again'])->assertSessionHasErrors(['reason' => __('resources.errors.already_reversed')]);
        $this->post("/journal/{$rev->id}/reverse", ['reason' => 'undo the undo'])->assertSessionHasErrors(['reason' => __('resources.errors.cannot_reverse_a_reversal')]);
        $this->assertCount(2, $this->txs());
        $this->get("/journal/{$orig->id}")->assertOk()->assertSee(__('accounting.was_reversed'));
        $this->get("/journal/{$rev->id}")->assertOk()->assertSee(__('accounting.is_reversal'));

        // Net effect on the books is zero.
        $tb = $this->get('/ledger/trial-balance')->assertOk();
        $tb->assertSee('0.00');
        $this->assertSame(['0.00', '0.00'], $this->unscoped(fn () => [(string) AccountingTransactionEntry::query()->whereHas('transaction')->sum('debit_amount') === (string) AccountingTransactionEntry::query()->sum('credit_amount') ? '0.00' : 'x', '0.00']));
    }

    public function test_reversing_needs_its_own_permission(): void
    {
        [$a] = $this->ledgerParty();
        $poster = $this->memberOf($a, ['accounting.manage'], 'poster'); // manage does NOT imply reverse
        $this->postJournal($poster, $a, $this->sale());
        $tx = $this->txs()->sole();

        $this->post("/journal/{$tx->id}/reverse", ['reason' => 'x'])->assertForbidden();
        $this->get("/journal/{$tx->id}")->assertOk()->assertDontSee(__('accounting.reverse_reason'));
        $this->assertCount(1, $this->txs());
    }

    // ---------------------------------------------------------------- isolation

    public function test_each_accounts_books_are_private_even_with_the_same_permissions(): void
    {
        [$a, $userA] = $this->ledgerParty('Alpha Books');
        [$b, $userB] = $this->ledgerParty('Beta Books');
        $this->postJournal($userA, $a, $this->sale('100.00'));
        $this->postJournal($userB, $b, $this->sale('999.00'));
        $mine = $this->unscoped(fn () => AccountingTransaction::query()->where('account_id', $a->id)->sole());
        $theirs = $this->unscoped(fn () => AccountingTransaction::query()->where('account_id', $b->id)->sole());

        $this->inAccount($userA, $a);
        $this->getJson('/journal')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
        $this->get("/journal/{$theirs->id}")->assertNotFound();
        $this->post("/journal/{$theirs->id}/reverse", ['reason' => 'sabotage'])->assertNotFound();
        $this->get('/ledger/trial-balance')->assertOk()->assertSee('100.00')->assertDontSee('999.00');
        $this->get("/ledger/accounts/{$this->c['cash']->id}")->assertOk()->assertSee($mine->reference_number)->assertDontSee($theirs->reference_number);
        $this->assertCount(2, $this->txs());
    }

    public function test_legacy_rows_without_an_owner_are_invisible_to_every_account(): void
    {
        [$a, $user] = $this->ledgerParty();
        $id = (string) Str::uuid();
        DB::table('accounting_transactions')->insert(['id' => $id, 'transaction_date' => now(), 'total_amount' => 5000, 'reference_number' => 'LEGACY-1']);
        DB::table('accounting_transaction_entries')->insert(['id' => (string) Str::uuid(), 'transaction_id' => $id, 'account_id' => $this->c['cash']->id, 'debit_amount' => 5000, 'credit_amount' => 0]);

        $this->inAccount($user, $a)->getJson('/journal')->assertJsonCount(0, 'data');
        $this->get("/journal/{$id}")->assertNotFound();
        $this->get('/ledger/trial-balance')->assertOk()->assertDontSee('5,000.00');
    }

    public function test_viewing_posting_and_exporting_are_separate_permissions(): void
    {
        [$a, $accountant] = $this->ledgerParty();
        $this->postJournal($accountant, $a, $this->sale());
        $viewer = $this->memberOf($a, ['accounting.view'], 'viewer');
        $none = $this->memberOf($a, ['farms.view'], 'none');

        $this->inAccount($viewer, $a)->get('/journal')->assertOk()->assertDontSee(route('journal.create'), false);
        $this->get('/journal/create')->assertForbidden();
        $this->post('/journal', $this->sale())->assertForbidden();
        $this->get('/ledger/trial-balance')->assertOk()->assertDontSee(route('ledger.export'), false);
        $this->get('/ledger/trial-balance/export')->assertForbidden();
        $this->inAccount($none, $a)->get('/journal')->assertForbidden();
        $this->get('/ledger/trial-balance')->assertForbidden();
        $this->get('/chart-of-accounts')->assertForbidden();
    }

    // ------------------------------------------------------------------- reports

    public function test_trial_balance_balances_filters_by_date_and_the_account_ledger_runs_a_balance(): void
    {
        [$a, $user] = $this->ledgerParty();
        $day = fn (int $ago) => now()->subDays($ago)->format('Y-m-d');
        $this->postJournal($user, $a, array_merge($this->sale('100.00'), ['transaction_date' => $day(10)]));
        $this->postJournal($user, $a, $this->journalPayload([[$this->c['feed']->id, '30.00', ''], [$this->c['cash']->id, '', '30.00']], ['transaction_date' => $day(5)]));
        $this->postJournal($user, $a, array_merge($this->sale('50.25'), ['transaction_date' => $day(1)]));

        $page = $this->get('/ledger/trial-balance')->assertOk()->assertSee(__('accounting.balanced'));
        $report = app(LedgerService::class);
        $ctx = app(ActiveAccountContext::class);
        $ctx->setAccount($a->id);

        $full = $report->trialBalance(null, null);
        $this->assertTrue($full['balanced']);
        $this->assertSame(['150.25', '150.25'], [$full['debits'], $full['credits']], 'cash 120.25 + feed 30.00 Dr; revenue 150.25 Cr');

        $early = $report->trialBalance(null, now()->subDays(6)->endOfDay());
        $this->assertSame(['100.00', '100.00'], [$early['debits'], $early['credits']]);

        $activity = $report->accountActivity($this->c['cash'], now()->subDays(6)->startOfDay(), null);
        $this->assertSame('100.00', $activity['opening']);
        $this->assertSame(['70.00', '120.25'], $activity['entries']->pluck('running')->all());
        $this->assertSame('120.25', $activity['closing']);

        $this->get('/ledger/trial-balance?from=2026-02-31')->assertSessionHasErrors('from');
        $this->get('/ledger/trial-balance?from='.$day(1).'&to='.$day(5))->assertSessionHasErrors('to');
    }

    public function test_csv_export_requires_permission_and_neutralises_formulas(): void
    {
        [$a, $user] = $this->ledgerParty();
        $evil = $this->unscoped(fn () => ChartOfAccount::create(['code' => '7777', 'name' => '=HYPERLINK("http://evil","x")', 'account_type' => 'Expense']));
        $this->postJournal($user, $a, $this->journalPayload([[$evil->id, '10.00', ''], [$this->c['cash']->id, '', '10.00']]));

        $csv = $this->get('/ledger/trial-balance/export')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
        $this->assertStringContainsString('TOTAL', $csv);
        $this->assertSame("'=1+1", app(LedgerController::class)->safeCell('=1+1'));
        $this->assertSame('-12.50', app(LedgerController::class)->safeCell('-12.50'), 'numbers stay numbers');
    }

    public function test_pages_render_with_labelled_controls(): void
    {
        [$a, $user] = $this->ledgerParty();
        $this->postJournal($user, $a, $this->sale());
        $tx = $this->txs()->sole();
        $this->inAccount($user, $a);

        foreach (['/journal', "/journal/{$tx->id}", '/journal/create', '/ledger/trial-balance', "/ledger/accounts/{$this->c['cash']->id}", '/chart-of-accounts'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $doc = new \DOMDocument;
            @$doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
            $x = new \DOMXPath($doc);
            $this->assertSame(1, $x->query('//main//h1')->length, $url);

            foreach ($x->query('//main//input[not(@type="hidden") and not(@type="checkbox")] | //main//select | //main//textarea') as $control) {
                $id = $control->getAttribute('id');
                $this->assertTrue($id !== '' && ($x->query("//label[@for='{$id}']")->length > 0 || str_contains((string) $control->getAttribute(':id'), '-')), "{$url}: unlabeled control {$control->getAttribute('name')}");
            }
        }

        $this->get('/locale/rw');
        $this->get('/journal/create')->assertOk()->assertSee('Andika igikorwa gishya');
        $this->get('/')->assertSee(route('ledger.trial-balance'), false);
    }

    public function test_the_chart_is_read_only_for_accounts(): void
    {
        [$a, $user] = $this->ledgerParty();
        $this->inAccount($user, $a)->get('/chart-of-accounts')->assertOk()->assertSee('Milk sales');
        $this->get('/chart-of-accounts/create')->assertNotFound();
        $this->post('/chart-of-accounts', ['code' => 'X', 'name' => 'X', 'account_type' => 'Asset'])->assertNotFound();
        $this->put('/chart-of-accounts/'.$this->c['cash']->id, ['name' => 'Hacked'])->assertNotFound();
        $this->delete('/chart-of-accounts/'.$this->c['cash']->id)->assertNotFound();
        $this->post('/platform/chart-of-accounts', ['code' => 'X', 'name' => 'X', 'account_type' => 'Asset'])->assertForbidden();
        $this->assertSame('Cash', $this->c['cash']->fresh()->name);
    }
}
