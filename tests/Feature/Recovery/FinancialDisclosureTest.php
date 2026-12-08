<?php

namespace Tests\Feature\Recovery;

use App\Models\AccountingTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsFinanceData;
use Tests\TestCase;

/**
 * Provisional (inferred-owner) ledger figures are disclosed on every output that carries them, including downloaded files, and a
 * reversal of such a transaction does not look verified.
 */
class FinancialDisclosureTest extends TestCase
{
    use BuildsFinanceData;
    use RefreshDatabase;

    private array $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = $this->chart();
    }

    /** a recovered-style transaction with two balanced entries and the given ownership basis */
    private function recovered($account, $user, ?string $basis, string $amount = '500.00'): AccountingTransaction
    {
        $this->inAccount($user, $account)->post('/journal', $this->journalPayload([[$this->c['cash']->id, $amount, ''], [$this->c['sales']->id, '', $amount]]))->assertSessionHasNoErrors();
        $tx = $this->unscoped(fn () => AccountingTransaction::query()->latest('created_at')->latest('id')->firstOrFail());
        $this->unscoped(fn () => DB::table('accounting_transactions')->where('id', $tx->id)->update(['ownership_basis' => $basis, 'reference_number' => null]));

        return $tx->fresh();
    }

    public function test_downloaded_statements_carry_the_provisional_note_only_when_it_applies(): void
    {
        [$account, $user] = $this->ledgerParty();
        $this->recovered($account, $user, 'sale_record');
        $this->recovered($account, $user, null);

        foreach (['/ledger/trial-balance/export', '/reports/income-statement/export/csv', '/reports/balance-sheet/export/csv'] as $url) {
            $this->assertDoesNotMatchRegularExpression('/inferred/i', $this->inAccount($user, $account)->get($url)->assertOk()->streamedContent(), $url);
        }

        $this->recovered($account, $user, 'creator_default', '300.00');
        $this->recovered($account, $user, 'creator_sole_account', '200.00');

        $trial = $this->inAccount($user, $account)->get('/ledger/trial-balance/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('NOTE', $trial);
        $this->assertStringContainsString('2 recovered transaction(s) (500.00 RWF in total)', $trial);
        $this->assertStringContainsString('inferred', $this->inAccount($user, $account)->get('/reports/income-statement/export/csv')->streamedContent());
        $this->assertStringContainsString('inferred', $this->inAccount($user, $account)->get('/reports/balance-sheet/export/csv')->streamedContent());
    }

    public function test_the_reversal_of_an_inferred_transaction_is_itself_provisional(): void
    {
        [$account, $user] = $this->ledgerParty();
        $inferred = $this->recovered($account, $user, 'creator_default');
        $confirmed = $this->recovered($account, $user, 'sale_record', '70.00');

        $this->inAccount($user, $account)->post("/journal/{$inferred->id}/reverse", ['reason' => 'wrong account'])->assertSessionHasNoErrors();
        $reversal = $this->unscoped(fn () => AccountingTransaction::query()->whereRaw('? = any(cost_tags)', ['reversal_of:'.$inferred->id])->firstOrFail());

        $this->assertSame('creator_default', $reversal->ownership_basis);
        $this->assertStringContainsString('#'.substr($inferred->id, 0, 8), $reversal->description, 'a transaction without a reference is named by its short id');

        $this->inAccount($user, $account)->post("/journal/{$confirmed->id}/reverse", ['reason' => 'wrong account'])->assertSessionHasNoErrors();
        $other = $this->unscoped(fn () => AccountingTransaction::query()->whereRaw('? = any(cost_tags)', ['reversal_of:'.$confirmed->id])->firstOrFail());
        $this->assertNull($other->ownership_basis, 'a reversal of a confirmed transaction is recorded by the account itself');
    }

    public function test_the_books_still_balance_after_a_reversal_and_the_original_stays_visible(): void
    {
        [$account, $user] = $this->ledgerParty();
        $tx = $this->recovered($account, $user, 'creator_default');

        $this->inAccount($user, $account)->post("/journal/{$tx->id}/reverse", ['reason' => 'x'])->assertSessionHasNoErrors();

        $this->inAccount($user, $account)->get('/ledger/trial-balance')->assertOk()->assertSee('2 recovered transaction(s)');
        $this->inAccount($user, $account)->get("/journal/{$tx->id}")->assertOk();
        $this->assertSame(1, $this->unscoped(fn () => AccountingTransaction::query()->whereKey($tx->id)->count()), 'nothing is deleted');
    }
}
