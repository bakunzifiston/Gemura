<?php

namespace Tests\Feature\Dairy;

use App\Models\AuditLog;
use App\Models\MccCreditEvent;
use App\Models\MccGateDelivery;
use App\Models\MccManifestLine;
use App\Models\MilkSale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class CreditAndTraceabilityTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private function credit(array $w, $delivery)
    {
        return $this->inAccount($w['mccUser'], $w['mcc'])->post("/gate-deliveries/{$delivery->id}/credit");
    }

    private function credits(): Collection
    {
        return $this->unscoped(fn () => MccCreditEvent::query()->orderBy('volume_credited_litres')->get());
    }

    public function test_a_direct_delivery_with_an_accepted_test_credits_the_whole_volume_to_the_source(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '80.250', 'direct');
        $test = $this->testOn($d, 'accepted');

        $this->credit($w, $d)->assertSessionHasNoErrors();

        $event = $this->credits()->sole();
        $this->assertSame([$w['f1']->id, '80.250', $d->id, $w['mcc']->id, $test->id, null], [$event->farmer_account_id, $event->volume_credited_litres, $event->mcc_gate_delivery_id, $event->mcc_account_id, $event->mcc_milk_test_result_id, $event->mcc_milk_manifest_id]);
        $this->assertSame(1, AuditLog::query()->where('action', 'credit-events.created')->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'gate-deliveries.credited')->count());
    }

    public function test_crediting_needs_a_decided_accepted_test(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '50', 'direct');

        $this->credit($w, $d)->assertSessionHasErrors(['credit' => __('resources.errors.test_pending')]);
        $this->testOn($d, 'pending');
        $this->credit($w, $d)->assertSessionHasErrors(['credit' => __('resources.errors.test_pending')]);
        $this->testOn($d, 'rejected', null, 'Sour');
        $this->credit($w, $d)->assertSessionHasErrors(['credit' => __('resources.errors.nothing_to_credit')]);
        $this->assertCount(0, $this->credits());
    }

    public function test_a_delivery_is_credited_only_once(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '50', 'direct');
        $this->testOn($d, 'accepted');

        $this->credit($w, $d)->assertSessionHasNoErrors();
        $this->credit($w, $d)->assertSessionHasErrors(['credit' => __('resources.errors.already_credited')]);
        $this->credit($w, $d)->assertSessionHasErrors('credit');

        $this->assertCount(1, $this->credits());
        $this->assertSame(1, AuditLog::query()->where('action', 'gate-deliveries.credited')->count());
    }

    public function test_a_route_operator_delivery_credits_each_farmer_for_their_accepted_lines(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $m = $this->manifestFor($d, [[$w['f1'], '30', 'A'], [$w['f1'], '20', 'B'], [$w['f2'], '45', 'C']], 'accepted');
        $lines = $this->unscoped(fn () => MccManifestLine::query()->orderBy('container_id')->get()->keyBy('container_id'));
        $this->testOn($d, 'accepted'); // delivery-level result covers every line without its own
        $this->testOn($d, 'rejected', $lines['C'], 'Antibiotic residue'); // farmer two's container failed

        $this->credit($w, $d)->assertSessionHasNoErrors();

        $event = $this->credits()->sole();
        $this->assertSame([$w['f1']->id, '50.000', $m->id], [$event->farmer_account_id, $event->volume_credited_litres, $event->mcc_milk_manifest_id], 'f1: 30 + 20; f2 rejected, nothing credited');
    }

    public function test_every_line_needs_a_decided_test_before_crediting_and_a_failure_leaves_nothing_behind(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $this->manifestFor($d, [[$w['f1'], '50', 'A'], [$w['f2'], '50', 'B']], 'accepted');
        $lineA = $this->unscoped(fn () => MccManifestLine::query()->where('container_id', 'A')->sole());
        $this->testOn($d, 'accepted', $lineA); // B has no result at all

        $this->credit($w, $d)->assertSessionHasErrors(['credit' => __('resources.errors.test_pending')]);
        $this->assertCount(0, $this->credits(), 'all or nothing');
        $this->assertSame(0, AuditLog::query()->where('action', 'credit-events.created')->count());
    }

    public function test_the_manifest_must_be_accepted_and_credits_cannot_exceed_the_gate_volume(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $m = $this->manifestFor($d, [[$w['f1'], '50']], 'submitted');
        $this->testOn($d, 'accepted');

        $this->credit($w, $d)->assertSessionHasErrors(['credit' => __('resources.errors.manifest_not_accepted')]);

        $this->unscoped(fn () => $m->update(['status' => 'accepted']));
        $this->unscoped(fn () => MccManifestLine::query()->update(['declared_litres' => '102.001'])); // beyond the 2 % tolerance
        $this->credit($w, $d)->assertSessionHasErrors(['credit' => __('resources.errors.declared_exceeds_gate')]);

        $this->unscoped(fn () => MccManifestLine::query()->update(['declared_litres' => '102.000']));
        $this->credit($w, $d)->assertSessionHasNoErrors();
        $this->assertSame('102.000', $this->credits()->sole()->volume_credited_litres);
    }

    public function test_a_delivery_without_a_manifest_cannot_be_credited_as_umucunda(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $this->testOn($d, 'accepted');

        $this->credit($w, $d)->assertSessionHasErrors(['credit' => __('resources.errors.manifest_not_accepted')]);
    }

    public function test_only_the_mcc_with_permission_credits_and_credits_are_immutable(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '50', 'direct');
        $this->testOn($d, 'accepted');

        $this->inAccount($w['f1User'], $w['f1'])->post("/gate-deliveries/{$d->id}/credit")->assertForbidden();
        $this->inAccount($w['outsiderUser'], $w['outsider'])->post("/gate-deliveries/{$d->id}/credit")->assertNotFound();
        $viewer = $this->memberOf($w['mcc'], ['view_collections'], 'viewer');
        $this->inAccount($viewer, $w['mcc'])->post("/gate-deliveries/{$d->id}/credit")->assertForbidden();
        $this->assertCount(0, $this->credits());

        $this->credit($w, $d);
        $id = $this->credits()->sole()->id;
        $this->get("/credit-events/{$id}")->assertOk();
        $this->get('/credit-events/create')->assertNotFound();
        $this->get("/credit-events/{$id}/edit")->assertNotFound();
        $this->put("/credit-events/{$id}", ['volume_credited_litres' => '1'])->assertNotFound();
        $this->delete("/credit-events/{$id}")->assertNotFound();
        $this->post('/credit-events', [])->assertNotFound();
    }

    public function test_farmers_see_only_their_own_credits(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $this->manifestFor($d, [[$w['f1'], '40', 'A'], [$w['f2'], '40', 'B']], 'accepted');
        $this->testOn($d, 'accepted');
        $this->credit($w, $d)->assertSessionHasNoErrors();

        $viewer1 = $this->memberOf($w['f1'], ['view_collections'], 'v1');
        $this->inAccount($viewer1, $w['f1'])->getJson('/credit-events')->assertJsonCount(1, 'data')->assertJsonPath('data.0.volume_credited_litres', '40.000');
        $viewer2 = $this->memberOf($w['f2'], ['view_collections'], 'v2');
        $this->inAccount($viewer2, $w['f2'])->getJson('/credit-events')->assertJsonCount(1, 'data');
        $this->inAccount($w['mccUser'], $w['mcc'])->getJson('/credit-events')->assertJsonCount(2, 'data');
        $outsider = $this->memberOf($w['outsider'], ['view_collections'], 'v3');
        $this->inAccount($outsider, $w['outsider'])->getJson('/credit-events')->assertJsonCount(0, 'data');
    }

    // ------------------------------------------------- sales ↔ credits link

    private function creditedDirect(array $w, string $litres = '60'): MccGateDelivery
    {
        $d = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], $litres, 'direct');
        $this->testOn($d, 'accepted');
        $this->credit($w, $d)->assertSessionHasNoErrors();

        return $d;
    }

    private function linkedSale(array $w, array $extra)
    {
        return $this->inAccount($w['f1User'], $w['f1'])->post('/milk-sales', array_merge([
            'supplier_account_id' => $w['f1']->id, 'customer_account_id' => $w['mcc']->id, 'quantity' => '10', 'sale_at' => now()->subMinutes(10)->format('Y-m-d\TH:i'),
        ], $extra));
    }

    public function test_a_sale_linked_to_a_delivery_cannot_exceed_the_milk_credited_and_not_yet_sold(): void
    {
        $w = $this->mccWorld();
        $d = $this->creditedDirect($w, '60');

        $this->linkedSale($w, ['mcc_gate_delivery_id' => $d->id, 'quantity' => '61'])->assertSessionHasErrors(['quantity' => __('resources.errors.exceeds_credited')]);
        $this->linkedSale($w, ['mcc_gate_delivery_id' => $d->id, 'quantity' => '40'])->assertSessionHasNoErrors();
        $this->unscoped(fn () => $this->assertSame(1, MilkSale::query()->count()));
        // The delivery link is unique in the database as well: a second sale on the same delivery is refused.
        $this->linkedSale($w, ['mcc_gate_delivery_id' => $d->id, 'quantity' => '20'])->assertSessionHasErrors(['mcc_gate_delivery_id' => __('resources.errors.link_already_used')]);
    }

    public function test_a_sale_that_stops_counting_releases_its_delivery_link(): void
    {
        $w = $this->mccWorld();
        $d = $this->creditedDirect($w, '60');
        $this->linkedSale($w, ['mcc_gate_delivery_id' => $d->id, 'quantity' => '40'])->assertSessionHasNoErrors();
        $sale = $this->unscoped(fn () => MilkSale::query()->sole());

        $this->inAccount($w['mccUser'], $w['mcc'])->post("/milk-sales/{$sale->id}/transition", ['to' => 'rejected', 'reason' => 'Wrong quantity'])->assertSessionHasNoErrors();

        $this->assertNull($this->unscoped(fn () => $sale->fresh()->mcc_gate_delivery_id));
        $log = AuditLog::query()->where('action', 'milk-sales.status_changed')->sole();
        $this->assertSame($d->id, $log->changes['released_links']['mcc_gate_delivery_id'], 'the original link stays in the audit trail');
        $this->linkedSale($w, ['mcc_gate_delivery_id' => $d->id, 'quantity' => '60'])->assertSessionHasNoErrors();
    }

    public function test_sale_links_must_match_the_parties_and_an_existing_credit(): void
    {
        $w = $this->mccWorld();
        $credited = $this->creditedDirect($w);
        $uncredited = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '30', 'direct');
        $others = $this->delivery($w['mcc'], $w['f2'], $w['mccUser'], '30', 'direct');
        $this->testOn($others, 'accepted');
        $this->credit($w, $others);

        $this->linkedSale($w, ['mcc_gate_delivery_id' => $uncredited->id])->assertSessionHasErrors(['mcc_gate_delivery_id' => __('resources.errors.not_credited')]);
        $this->linkedSale($w, ['mcc_gate_delivery_id' => $others->id])->assertSessionHasErrors('mcc_gate_delivery_id'); // not visible to farmer one: invalid
        $line = $this->unscoped(function () use ($w) {
            $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '50');
            $this->manifestFor($d, [[$w['f2'], '20', 'X']], 'accepted');

            return MccManifestLine::query()->where('container_id', 'X')->sole();
        });
        $this->linkedSale($w, ['mcc_manifest_line_id' => $line->id])->assertSessionHasErrors('mcc_manifest_line_id');
        $this->linkedSale($w, ['mcc_gate_delivery_id' => $credited->id, 'mcc_manifest_line_id' => $line->id])->assertSessionHasErrors('mcc_manifest_line_id');
    }

    public function test_a_sale_linked_to_a_manifest_line_is_capped_by_the_declared_litres(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $this->manifestFor($d, [[$w['f1'], '30', 'A']], 'accepted');
        $this->testOn($d, 'accepted');
        $this->credit($w, $d)->assertSessionHasNoErrors();
        $line = $this->unscoped(fn () => MccManifestLine::query()->sole());

        // The MCC (customer) records the purchase against the manifest line; the farmer is not a party of the manifest.
        $byMcc = fn (string $qty) => $this->inAccount($w['mccUser'], $w['mcc'])->post('/milk-sales', [
            'supplier_account_id' => $w['f1']->id, 'customer_account_id' => $w['mcc']->id, 'quantity' => $qty,
            'sale_at' => now()->subMinutes(10)->format('Y-m-d\TH:i'), 'mcc_manifest_line_id' => $line->id,
        ]);

        $this->linkedSale($w, ['mcc_manifest_line_id' => $line->id])->assertSessionHasErrors('mcc_manifest_line_id');
        $byMcc('30.01')->assertSessionHasErrors(['quantity' => __('resources.errors.exceeds_credited')]);
        $byMcc('30')->assertSessionHasNoErrors();
        $this->assertSame($line->id, $this->unscoped(fn () => MilkSale::query()->sole()->mcc_manifest_line_id));
    }
}
