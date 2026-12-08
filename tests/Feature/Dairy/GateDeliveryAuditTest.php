<?php

namespace Tests\Feature\Dairy;

use App\Authorization\ActiveAccountContext;
use App\Models\MccCreditEvent;
use App\Models\MccGateDelivery;
use App\Models\MccMilkTestResult;
use App\Models\Notification;
use App\Models\SupplierCustomer;
use App\Services\Dairy\CreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

/** An end-to-end audit of the gate delivery workflow: record -> (manifest) -> quality test -> credit -> purchase. */
class GateDeliveryAuditTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private function checklist(array $w, MccGateDelivery $d): array
    {
        return app(ActiveAccountContext::class)->runAs($w['mcc']->id, fn () => app(CreditService::class)->checklist($d->fresh()));
    }

    private function state(array $checklist, string $key): string
    {
        return collect($checklist['steps'])->firstWhere('key', $key)['state'];
    }

    private function notifications($user): int
    {
        return $this->unscoped(fn () => Notification::withoutGlobalScopes()->where('user_id', $user->id)->count());
    }

    public function test_the_mcc_records_a_delivery_and_the_source_is_told(): void
    {
        $w = $this->mccWorld();

        $this->inAccount($w['mccUser'], $w['mcc'])->post('/gate-deliveries', ['arrived_at' => now()->subHour()->format('Y-m-d\TH:i'), 'source_account_id' => $w['f1']->id, 'source_type' => 'direct', 'gate_volume_litres' => '120.500'])->assertSessionHasNoErrors();

        $d = $this->unscoped(fn () => MccGateDelivery::query()->sole());
        $this->assertSame([$w['mcc']->id, '120.500', $w['mccUser']->id], [$d->mcc_account_id, $d->gate_volume_litres, $d->recorded_by_user_id]);
        $this->assertSame(1, $this->notifications($w['f1User']), 'the source is told its delivery was recorded');
        $this->assertSame(0, $this->notifications($w['mccUser']), 'the recorder is not');
    }

    public function test_a_direct_delivery_walks_the_checklist_until_it_is_ready_and_then_credits(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '80', 'direct');

        $c = $this->checklist($w, $d);
        $this->assertSame(['done', 'todo', 'todo'], [$this->state($c, 'recorded'), $this->state($c, 'tests'), $this->state($c, 'credit')]);
        $this->assertFalse($c['ready']);
        $this->inAccount($w['mccUser'], $w['mcc'])->get("/gate-deliveries/{$d->id}")->assertOk()->assertSee('No quality test yet')->assertSee('Complete the steps above first.');

        $test = $this->testOn($d, 'pending');
        $this->assertSame('todo', $this->state($this->checklist($w, $d), 'tests'));
        $test->forceFill(['outcome' => 'accepted'])->save();

        $c = $this->checklist($w, $d);
        $this->assertTrue($c['ready']);
        $page = $this->inAccount($w['mccUser'], $w['mcc'])->get("/gate-deliveries/{$d->id}")->assertOk()->assertSee('you can credit now');
        $this->assertStringNotContainsString('disabled', substr($page->getContent(), (int) strpos($page->getContent(), 'Credit delivery') - 200, 220));

        $this->inAccount($w['mccUser'], $w['mcc'])->post("/gate-deliveries/{$d->id}/credit")->assertSessionHasNoErrors();
        $this->assertSame('80.000', $this->unscoped(fn () => MccCreditEvent::query()->sole()->volume_credited_litres));
        $this->assertSame(1, $this->notifications($w['f1User']), 'the farmer is told about the credit');
        $this->assertTrue($this->checklist($w, $d)['credited']);
    }

    public function test_a_rejected_test_blocks_crediting_and_says_why(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '80', 'direct');
        $this->testOn($d, 'rejected', null, 'Antibiotic residue');

        $c = $this->checklist($w, $d);
        $this->assertSame('blocked', $this->state($c, 'tests'));
        $this->assertFalse($c['ready']);
        $this->inAccount($w['mccUser'], $w['mcc'])->get("/gate-deliveries/{$d->id}")->assertSee('The milk was rejected');
        $this->inAccount($w['mccUser'], $w['mcc'])->post("/gate-deliveries/{$d->id}/credit")->assertSessionHasErrors('credit');
        $this->assertSame(0, $this->unscoped(fn () => MccCreditEvent::query()->count()));
    }

    public function test_a_route_operator_delivery_needs_an_accepted_manifest_and_decided_lines(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');

        $this->assertSame('todo', $this->state($this->checklist($w, $d), 'manifest'));
        $m = $this->manifestFor($d, [[$w['f1'], '40', 'A'], [$w['f2'], '50', 'B']], 'submitted');
        $this->inAccount($w['mccUser'], $w['mcc'])->get("/gate-deliveries/{$d->id}")->assertSee('waits for your acceptance');
        $m->forceFill(['status' => 'accepted'])->save();
        $this->assertSame('todo', $this->state($this->checklist($w, $d), 'tests'), 'lines have no decided test yet');

        $this->testOn($d, 'accepted'); // delivery-level result covers every line
        $c = $this->checklist($w, $d);
        $this->assertTrue($c['ready']);
        $this->inAccount($w['mccUser'], $w['mcc'])->post("/gate-deliveries/{$d->id}/credit")->assertSessionHasNoErrors();
        $this->assertSame(2, $this->unscoped(fn () => MccCreditEvent::query()->count()));
        $this->assertSame(1, $this->notifications($w['f1User']));
        $this->assertSame(1, $this->notifications($w['f2User']));
    }

    public function test_a_rejected_manifest_blocks_the_checklist(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $this->manifestFor($d, [[$w['f1'], '40', 'A']], 'rejected');

        $this->assertSame('blocked', $this->state($this->checklist($w, $d), 'manifest'));
    }

    public function test_the_credited_page_offers_a_prefilled_purchase_for_each_farmer(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '80.125', 'direct');
        $this->testOn($d, 'accepted');
        $this->inAccount($w['mccUser'], $w['mcc'])->post("/gate-deliveries/{$d->id}/credit")->assertSessionHasNoErrors();

        $link = route('milk-sales.new', ['direction' => 'bought', 'other_account_id' => $w['f1']->id, 'quantity' => '80.13', 'mcc_gate_delivery_id' => $d->id]);
        $this->inAccount($w['mccUser'], $w['mcc'])->get("/gate-deliveries/{$d->id}")->assertSee('Record purchase')->assertSee(str_replace('&', '&amp;', $link), false);

        $form = $this->inAccount($w['mccUser'], $w['mcc'])->get(parse_url($link, PHP_URL_PATH).'?'.parse_url($link, PHP_URL_QUERY))->assertOk();
        $form->assertSee('value="80.13"', false)->assertSee('value="'.$w['f1']->id.'" selected', false)->assertSee('name="mcc_gate_delivery_id" value="'.$d->id.'"', false);
    }

    public function test_the_list_shows_the_other_account_and_whether_the_delivery_is_credited(): void
    {
        $w = $this->mccWorld();
        $credited = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '50', 'direct');
        $this->testOn($credited, 'accepted');
        $this->inAccount($w['mccUser'], $w['mcc'])->post("/gate-deliveries/{$credited->id}/credit");
        $this->delivery($w['mcc'], $w['f2'], $w['mccUser'], '60', 'direct');

        $html = $this->inAccount($w['mccUser'], $w['mcc'])->get('/gate-deliveries')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/Farmer One.*?badge[^>]*>\s*Credited\s*</s', $html);
        $this->assertMatchesRegularExpression('/Farmer Two.*?badge[^>]*>\s*Not credited\s*</s', $html);

        $farmer = $this->inAccount($w['f1User'], $w['f1'])->get('/gate-deliveries')->assertOk()->assertSee('Nyagatare MCC')->assertDontSee('Farmer Two')->getContent();
        $this->assertStringContainsString('Credited', $farmer);
    }

    public function test_the_mcc_dashboard_alerts_on_uncredited_deliveries(): void
    {
        $w = $this->mccWorld();
        $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '50', 'direct');

        $this->inAccount($w['mccUser'], $w['mcc'])->get('/')->assertOk()->assertSee('1 delivery(ies) not credited to the farmers yet');
    }

    public function test_a_note_can_be_corrected_and_an_inactive_supplier_cannot_be_used_for_a_new_delivery(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '50', 'direct');
        $payload = ['arrived_at' => now()->subHour()->format('Y-m-d\\TH:i'), 'source_account_id' => $w['f1']->id, 'source_type' => 'direct', 'gate_volume_litres' => '50'];

        $this->inAccount($w['mccUser'], $w['mcc'])->put("/gate-deliveries/{$d->id}", $payload + ['notes' => 'Corrected note'])->assertSessionHasNoErrors();
        $this->assertSame('Corrected note', $this->unscoped(fn () => $d->fresh()->notes));

        $this->unscoped(fn () => SupplierCustomer::query()->where('supplier_account_id', $w['f1']->id)->update(['relationship_status' => 'inactive']));
        $this->inAccount($w['mccUser'], $w['mcc'])->post('/gate-deliveries', $payload)->assertSessionHasErrors('source_account_id');
    }

    public function test_only_the_mcc_and_the_source_see_a_delivery_and_a_third_party_never(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '50', 'direct');

        $this->inAccount($w['f1User'], $w['f1'])->get("/gate-deliveries/{$d->id}")->assertOk();
        $this->inAccount($w['f2User'], $w['f2'])->get("/gate-deliveries/{$d->id}")->assertNotFound();
        $this->inAccount($w['f1User'], $w['f1'])->post("/gate-deliveries/{$d->id}/credit")->assertForbidden();
        $this->assertNotNull(MccMilkTestResult::query()->getModel());
    }

    public function test_the_page_renders_in_kinyarwanda(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '50', 'direct');

        $this->inAccount($w['mccUser'], $w['mcc'])->withSession(['locale' => 'rw'])->get("/gate-deliveries/{$d->id}")->assertOk()->assertSee(__('dairy.credit.step_tests', [], 'rw'));
    }
}
