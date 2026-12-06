<?php

namespace Tests\Feature\Finance;

use App\Models\Charge;
use App\Models\ChargeSupplier;
use App\Models\PayrollSupplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsFinanceData;
use Tests\TestCase;

class ChargesAndTermsTest extends TestCase
{
    use BuildsFinanceData;
    use RefreshDatabase;

    private function world(): array
    {
        [$mcc, $user] = $this->dairyParty('Charge MCC', ['payroll.manage', 'payroll.delete']);
        [$f1] = $this->dairyParty('Supplier One', ['payroll.view']);
        [$f2, $f2User] = $this->dairyParty('Supplier Two', ['payroll.view', 'payroll.create']);
        [$other, $otherUser] = $this->dairyParty('Other MCC', ['payroll.manage']);
        $this->relate($mcc, $f1);

        return compact('mcc', 'user', 'f1', 'f2', 'f2User', 'other', 'otherUser');
    }

    private function newCharge(array $w, array $extra = [])
    {
        return $this->postAs($w['user'], $w['mcc'], 'charges', array_merge(['name' => 'Cooling fee', 'kind' => 'recurring', 'recurrence' => 'per_payroll', 'amount_type' => 'fixed', 'amount' => '25', 'apply_to_all_suppliers' => '1', 'is_active' => '1'], $extra));
    }

    public function test_charge_rules(): void
    {
        $w = $this->world();

        $this->newCharge($w)->assertSessionHasNoErrors();
        $c = $this->unscoped(fn () => Charge::query()->sole());
        $this->assertSame($w['mcc']->id, $c->customer_account_id);

        $this->newCharge($w, ['recurrence' => null])->assertSessionHasErrors(['recurrence' => __('resources.errors.recurrence_required')]);
        $this->newCharge($w, ['amount_type' => 'percentage', 'amount' => '100.01'])->assertSessionHasErrors(['amount' => __('resources.errors.percentage_over_100')]);
        $this->newCharge($w, ['amount_type' => 'percentage', 'amount' => '100'])->assertSessionHasNoErrors();
        $this->newCharge($w, ['amount' => '0'])->assertSessionHasErrors('amount');
        $this->newCharge($w, ['amount' => '1.005'])->assertSessionHasErrors('amount');
        $this->newCharge($w, ['kind' => 'weekly'])->assertSessionHasErrors('kind');
        $this->newCharge($w, ['amount_type' => 'pct'])->assertSessionHasErrors('amount_type');
        $this->newCharge($w, ['effective_from' => '2026-05-01T00:00', 'effective_to' => '2026-04-01T00:00'])->assertSessionHasErrors(['effective_to' => __('resources.errors.end_before_start')]);
        $this->newCharge($w, ['kind' => 'one_time', 'recurrence' => 'monthly'])->assertSessionHasNoErrors();
        $this->assertNull($this->unscoped(fn () => Charge::query()->where('kind', 'one_time')->sole()->recurrence), 'a one-time charge has no recurrence');
        $this->assertSame(3, $this->unscoped(fn () => Charge::query()->count()));
    }

    public function test_the_supplier_list_exists_only_for_targeted_charges_and_relationships(): void
    {
        $w = $this->world();
        $this->newCharge($w, ['apply_to_all_suppliers' => '0']);
        $targeted = $this->unscoped(fn () => Charge::query()->sole());
        $this->newCharge($w, ['name' => 'For everyone']);
        $everyone = $this->unscoped(fn () => Charge::query()->where('name', 'For everyone')->sole());

        $link = fn ($charge, $supplier) => $this->inAccount($w['user'], $w['mcc'])->post('/charge-suppliers', ['charge_id' => $charge->id, 'supplier_account_id' => $supplier->id]);

        $link($targeted, $w['f1'])->assertSessionHasNoErrors();
        $link($targeted, $w['f1'])->assertSessionHasErrors(['supplier_account_id' => __('resources.errors.duplicate_record')]);
        $link($targeted, $w['f2'])->assertSessionHasErrors('supplier_account_id'); // no relationship: not selectable
        $link($everyone, $w['f1'])->assertSessionHasErrors(['charge_id' => __('resources.errors.charge_applies_to_all')]);
        $this->assertSame(1, $this->unscoped(fn () => ChargeSupplier::query()->count()));

        $row = $this->unscoped(fn () => ChargeSupplier::query()->sole());
        $this->delete("/charge-suppliers/{$row->id}")->assertRedirect();
        $this->assertSame(0, $this->unscoped(fn () => ChargeSupplier::query()->count()));
    }

    public function test_charges_belong_to_the_buyer_and_are_protected_once_used(): void
    {
        $w = $this->world();
        $this->newCharge($w);
        $charge = $this->unscoped(fn () => Charge::query()->sole());

        $this->inAccount($w['otherUser'], $w['other'])->getJson('/charges')->assertJsonCount(0, 'data');
        $this->get("/charges/{$charge->id}")->assertNotFound();
        $this->put("/charges/{$charge->id}", ['name' => 'Hijack'])->assertNotFound();
        $this->inAccount($w['f2User'], $w['f2'])->getJson('/charges')->assertJsonCount(0, 'data');

        $this->inAccount($w['user'], $w['mcc'])->delete("/charges/{$charge->id}")->assertRedirect('/charges');
        $this->newCharge($w);
        $charge = $this->unscoped(fn () => Charge::query()->sole());
        DB::table('charge_applications')->insert(['id' => (string) Str::uuid(), 'charge_id' => $charge->id, 'supplier_account_id' => $w['f1']->id, 'payslip_id' => $this->payslipFor($w, $charge), 'amount' => 5, 'applied_at' => now()]);
        $this->deleteJson("/charges/{$charge->id}")->assertUnprocessable()->assertJsonPath('reasons.0', 'charge_in_use');
        $this->put("/charges/{$charge->id}", ['name' => 'Cooling fee (renamed)', 'kind' => 'recurring', 'recurrence' => 'per_payroll', 'amount_type' => 'fixed', 'amount' => '30', 'is_active' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($this->unscoped(fn () => $charge->fresh()->is_active));
    }

    private function payslipFor(array $w, Charge $charge): string
    {
        $run = (string) Str::uuid();
        $slip = (string) Str::uuid();
        DB::table('payroll_runs')->insert(['id' => $run, 'account_id' => $w['mcc']->id, 'run_date' => now(), 'status' => 'completed', 'total_amount' => 0, 'updated_at' => now()]);
        DB::table('payroll_payslips')->insert(['id' => $slip, 'run_id' => $run, 'supplier_account_id' => $w['f1']->id, 'period_start' => now(), 'period_end' => now(), 'gross_amount' => 0, 'total_deductions' => 0, 'net_amount' => 0, 'status' => 'generated', 'updated_at' => now()]);

        return $slip;
    }

    public function test_supplier_payment_terms(): void
    {
        $w = $this->world();
        $post = fn (array $p) => $this->postAs($w['user'], $w['mcc'], 'payroll-suppliers', array_merge(['supplier_account_id' => $w['f1']->id, 'payment_terms_days' => 30, 'is_active' => '1'], $p));

        $post(['supplier_account_id' => $w['f2']->id])->assertSessionHasErrors('supplier_account_id'); // not a supplier of this buyer
        $post(['payment_terms_days' => -1])->assertSessionHasErrors('payment_terms_days');
        $post(['payment_terms_days' => 366])->assertSessionHasErrors('payment_terms_days');
        $post([])->assertSessionHasNoErrors();
        $post([])->assertSessionHasErrors(['supplier_account_id' => __('resources.errors.duplicate_record')]);

        $row = $this->unscoped(fn () => PayrollSupplier::query()->sole());
        $this->put("/payroll-suppliers/{$row->id}", ['supplier_account_id' => $w['f2']->id, 'payment_terms_days' => 45, 'is_active' => '1'])->assertSessionHasNoErrors();
        $fresh = $this->unscoped(fn () => $row->fresh());
        $this->assertSame([$w['f1']->id, 45], [$fresh->supplier_account_id, $fresh->payment_terms_days], 'the supplier cannot be changed');

        $this->inAccount($w['otherUser'], $w['other'])->getJson('/payroll-suppliers')->assertJsonCount(0, 'data');
        $this->get("/payroll-suppliers/{$row->id}")->assertNotFound();
        $this->inAccount($w['user'], $w['mcc'])->getJson('/payroll-suppliers')->assertJsonCount(1, 'data');
    }
}
