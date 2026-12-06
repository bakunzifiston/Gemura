<?php

namespace Tests\Feature\Dairy;

use App\Models\AuditLog;
use App\Models\MccGateDelivery;
use App\Models\MccManifestLine;
use App\Models\MccMilkManifest;
use App\Models\MccMilkTestResult;
use App\Models\MilkRejectionReason;
use App\Models\SupplierCustomer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class GateDeliveryAndManifestTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private function postDelivery(array $w, array $payload = [])
    {
        return $this->postAs($w['mccUser'], $w['mcc'], 'gate-deliveries', array_merge([
            'source_account_id' => $w['op']->id, 'source_type' => 'umucunda_a', 'gate_volume_litres' => '250.500', 'arrived_at' => now()->subMinutes(30)->format('Y-m-d\TH:i'),
        ], $payload));
    }

    // -------------------------------------------------------------- deliveries

    public function test_the_mcc_records_a_delivery_from_one_of_its_suppliers(): void
    {
        $w = $this->mccWorld();

        $this->postDelivery($w)->assertSessionHasNoErrors();

        $d = $this->unscoped(fn () => MccGateDelivery::query()->sole());
        $this->assertSame([$w['mcc']->id, $w['op']->id, $w['mccUser']->id, '250.500'], [$d->mcc_account_id, $d->source_account_id, $d->recorded_by_user_id, $d->gate_volume_litres]);
        $this->assertSame(1, AuditLog::query()->where('action', 'gate-deliveries.created')->count());
    }

    public function test_delivery_validation(): void
    {
        $w = $this->mccWorld();

        $this->postDelivery($w, ['source_account_id' => $w['outsider']->id])->assertSessionHasErrors('source_account_id');
        $this->postDelivery($w, ['source_account_id' => $w['mcc']->id])->assertSessionHasErrors('source_account_id');
        $this->postDelivery($w, ['gate_volume_litres' => '0'])->assertSessionHasErrors('gate_volume_litres');
        $this->postDelivery($w, ['gate_volume_litres' => '-5'])->assertSessionHasErrors('gate_volume_litres');
        $this->postDelivery($w, ['gate_volume_litres' => '10.1234'])->assertSessionHasErrors('gate_volume_litres');
        $this->postDelivery($w, ['arrived_at' => now()->addHour()->format('Y-m-d\TH:i')])->assertSessionHasErrors('arrived_at');
        $this->postDelivery($w, ['source_type' => 'courier'])->assertSessionHasErrors('source_type');
        $this->assertSame(0, $this->unscoped(fn () => MccGateDelivery::query()->count()));

        $this->unscoped(fn () => SupplierCustomer::query()->where('supplier_account_id', $w['op']->id)->update(['relationship_status' => 'inactive']));
        $this->postDelivery($w)->assertSessionHasErrors('source_account_id');
    }

    public function test_the_source_sees_its_delivery_but_only_the_mcc_corrects_it_and_nothing_is_deleted(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser']);
        $editor = $this->memberOf($w['op'], ['mcc_view_own_operations', 'update_collections'], 'editor');
        $payload = ['source_account_id' => $w['op']->id, 'source_type' => 'umucunda_a', 'gate_volume_litres' => '90', 'arrived_at' => now()->subHour()->format('Y-m-d\TH:i')];

        $this->inAccount($w['opUser'], $w['op'])->getJson('/gate-deliveries')->assertJsonCount(1, 'data');
        $this->get("/gate-deliveries/{$d->id}")->assertOk();
        $this->put("/gate-deliveries/{$d->id}", $payload)->assertForbidden();
        $this->inAccount($editor, $w['op'])->put("/gate-deliveries/{$d->id}", $payload)->assertSessionHasErrors('source_account_id'); // the source cannot even pick itself as a supplier of the MCC

        $this->inAccount($w['mccUser'], $w['mcc'])->put("/gate-deliveries/{$d->id}", $payload)->assertSessionHasNoErrors();
        $this->assertSame('90.000', $this->unscoped(fn () => $d->fresh()->gate_volume_litres));
        $this->delete("/gate-deliveries/{$d->id}")->assertNotFound();
    }

    public function test_an_outsider_cannot_see_a_delivery(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser']);

        $this->inAccount($w['outsiderUser'], $w['outsider'])->get("/gate-deliveries/{$d->id}")->assertNotFound();
        $this->getJson('/gate-deliveries')->assertOk()->assertJsonCount(0, 'data'); // own-operations view: nothing of theirs
        $noOps = $this->memberOf($w['outsider'], ['view_sales'], 'no-ops');
        $this->inAccount($noOps, $w['outsider'])->get('/gate-deliveries')->assertForbidden();
        $this->inAccount($w['f1User'], $w['f1'])->getJson('/gate-deliveries')->assertJsonCount(0, 'data');
    }

    public function test_volume_and_source_are_frozen_once_something_depends_on_the_delivery(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser']);
        $payload = ['source_account_id' => $w['op']->id, 'source_type' => 'umucunda_a', 'gate_volume_litres' => '55', 'arrived_at' => now()->subHour()->format('Y-m-d\TH:i')];
        $this->manifestFor($d, [[$w['f1'], '50']]);

        $this->inAccount($w['mccUser'], $w['mcc'])->put("/gate-deliveries/{$d->id}", $payload)->assertSessionHasErrors(['gate_volume_litres' => __('resources.errors.delivery_locked')]);
        $this->put("/gate-deliveries/{$d->id}", array_merge($payload, ['gate_volume_litres' => '100']))->assertSessionHasNoErrors();
        $this->put("/gate-deliveries/{$d->id}", array_merge($payload, ['gate_volume_litres' => '100', 'notes' => 'Corrected note']))->assertSessionHasNoErrors();
    }

    // --------------------------------------------------------------- manifests

    private function postManifest(array $w, string $deliveryId, array $extra = [], string $who = 'opUser', string $account = 'op')
    {
        return $this->postAs($w[$who], $w[$account], 'manifests', array_merge(['gate_delivery_id' => $deliveryId], $extra));
    }

    public function test_the_route_operator_drafts_a_manifest_with_a_unique_reference(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser']);

        $this->postManifest($w, $d->id, ['route_metadata' => '{"route":"Nyagatare-Gatsibo","vehicle":"RAB 123 A"}', 'gps_metadata' => '{"lat":-1.29,"lng":30.32}'])->assertSessionHasNoErrors();

        $m = $this->unscoped(fn () => MccMilkManifest::query()->sole());
        $this->assertMatchesRegularExpression('/^MF-\d{8}-[A-Z0-9]{6}$/', $m->manifest_ref);
        $this->assertSame(['draft', $w['mcc']->id, $w['op']->id], [$m->status->value, $m->mcc_account_id, $m->umucunda_supplier_account_id]);
        $this->assertSame('RAB 123 A', $m->route_metadata['vehicle']);
        $this->assertEquals(-1.29, $m->gps_metadata['lat']);

        $this->postManifest($w, $d->id)->assertSessionHasErrors(['gate_delivery_id' => __('resources.errors.manifest_exists')]);
    }

    public function test_manifest_creation_rules(): void
    {
        $w = $this->mccWorld();
        $direct = $this->delivery($w['mcc'], $w['f1'], $w['mccUser'], '40', 'direct');
        $other = $this->delivery($w['mcc'], $w['f2'], $w['mccUser'], '40', 'umucunda_b');
        $mine = $this->delivery($w['mcc'], $w['op'], $w['mccUser']);

        $this->postManifest($w, $direct->id, [], 'mccUser', 'mcc')->assertSessionHasErrors(['gate_delivery_id' => __('resources.errors.manifest_umucunda_only')]);
        $this->postManifest($w, $other->id)->assertSessionHasErrors('gate_delivery_id'); // not the operator's delivery: invisible
        $this->postManifest($w, $mine->id, ['route_metadata' => '[1,2]'])->assertSessionHasErrors('route_metadata');
        $this->postManifest($w, $mine->id, ['route_metadata' => '"text"'])->assertSessionHasErrors('route_metadata');
        $this->postManifest($w, $mine->id, ['gps_metadata' => '{broken'])->assertSessionHasErrors('gps_metadata');
        $this->postManifest($w, $mine->id, ['route_metadata' => str_repeat('x', 6000)])->assertSessionHasErrors('route_metadata');
        $this->postManifest($w, (string) Str::uuid())->assertSessionHasErrors('gate_delivery_id');
        $this->postManifest($w, $mine->id, [], 'f1User', 'f1')->assertSessionHasErrors('gate_delivery_id'); // not a party
        $this->assertSame(0, $this->unscoped(fn () => MccMilkManifest::query()->count()));

        // The MCC may draft it on behalf of the operator.
        $this->postManifest($w, $mine->id, [], 'mccUser', 'mcc')->assertSessionHasNoErrors();
    }

    public function test_lines_enforce_farmers_containers_and_the_volume_tolerance(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100.000');
        $m = $this->manifestFor($d, []);
        $line = fn (array $p) => $this->postAs($w['opUser'], $w['op'], 'manifest-lines', array_merge(['manifest_id' => $m->id, 'farmer_supplier_account_id' => $w['f1']->id, 'container_id' => 'C1', 'declared_litres' => '40'], $p));

        $line([])->assertSessionHasNoErrors();
        $line(['container_id' => 'C1', 'declared_litres' => '10'])->assertSessionHasErrors(['container_id' => __('resources.errors.duplicate_record')]);
        $line(['container_id' => 'C2', 'farmer_supplier_account_id' => $w['outsider']->id])->assertSessionHasErrors('farmer_supplier_account_id');
        $line(['container_id' => 'C2', 'declared_litres' => '0'])->assertSessionHasErrors('declared_litres');
        $line(['container_id' => 'C2', 'declared_litres' => '-1'])->assertSessionHasErrors('declared_litres');

        // Gate volume 100 L, tolerance 2 %: the manifest may declare up to 102.000 L in total.
        $line(['container_id' => 'C2', 'farmer_supplier_account_id' => $w['f2']->id, 'declared_litres' => '62.001'])->assertSessionHasErrors(['declared_litres' => __('resources.errors.declared_exceeds_gate')]);
        $line(['container_id' => 'C2', 'farmer_supplier_account_id' => $w['f2']->id, 'declared_litres' => '62.000'])->assertSessionHasNoErrors();
        $line(['container_id' => 'C3', 'declared_litres' => '0.001'])->assertSessionHasErrors('declared_litres');
        $this->assertSame('102.000', $this->unscoped(fn () => (string) MccManifestLine::query()->sum('declared_litres')));
    }

    public function test_submission_accept_reject_and_reopen_follow_the_workflow(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser']);
        $m = $this->manifestFor($d, []);
        $op = fn () => $this->inAccount($w['opUser'], $w['op']);
        $mcc = fn () => $this->inAccount($w['mccUser'], $w['mcc']);
        $status = fn () => $this->unscoped(fn () => $m->fresh()->status->value);

        $op()->post("/manifests/{$m->id}/submit")->assertSessionHasErrors(['status' => __('resources.errors.manifest_no_lines')]);
        $this->manifestLine($m, $w['f1'], '60');
        $this->manifestLine($m, $w['f2'], '40');

        $op()->post("/manifests/{$m->id}/accept")->assertForbidden();
        $mcc()->post("/manifests/{$m->id}/accept")->assertSessionHasErrors(['status' => __('resources.errors.transition_not_allowed')]);
        $op()->post("/manifests/{$m->id}/submit")->assertSessionHasNoErrors();
        $this->assertSame('submitted', $status());
        $this->assertNotNull($this->unscoped(fn () => $m->fresh()->submitted_at));
        $op()->post("/manifests/{$m->id}/submit")->assertSessionHasErrors('status');

        // Submitted manifests are frozen, including their lines.
        $op()->put("/manifests/{$m->id}", ['route_metadata' => '{"a":1}'])->assertSessionHasErrors('route_metadata');
        $lineId = $this->unscoped(fn () => MccManifestLine::query()->first()->id);
        $op()->put("/manifest-lines/{$lineId}", ['farmer_supplier_account_id' => $w['f1']->id, 'declared_litres' => '1'])->assertSessionHasErrors('manifest_id');
        $op()->delete("/manifest-lines/{$lineId}")->assertRedirect()->assertSessionHas('error');
        $op()->delete("/manifests/{$m->id}")->assertRedirect()->assertSessionHas('error');

        $mcc()->post("/manifests/{$m->id}/reject", [])->assertSessionHasErrors('reason');
        $mcc()->post("/manifests/{$m->id}/reject", ['reason' => 'Volumes do not add up'])->assertSessionHasNoErrors();
        $row = $this->unscoped(fn () => $m->fresh());
        $this->assertSame(['rejected', 'Volumes do not add up'], [$row->status->value, $row->rejection_reason]);
        $this->assertNotNull($row->rejected_at);
        $mcc()->post("/manifests/{$m->id}/accept")->assertSessionHasErrors('status');

        $mcc()->post("/manifests/{$m->id}/reopen")->assertSessionHasNoErrors();
        $this->assertSame('draft', $status());
        $this->assertSame('Volumes do not add up', $this->unscoped(fn () => $m->fresh()->rejection_reason), 'history stays visible until resubmission');
        $op()->post("/manifests/{$m->id}/submit")->assertSessionHasNoErrors();
        $mcc()->post("/manifests/{$m->id}/accept")->assertSessionHasNoErrors();
        $this->assertSame('accepted', $status());
        $this->assertNotNull($this->unscoped(fn () => $m->fresh()->accepted_at));

        $trail = AuditLog::query()->where('entity_id', $m->id)->orderBy('id')->pluck('action')->all();
        $this->assertSame(['manifests.submitted', 'manifests.rejected', 'manifests.draft', 'manifests.submitted', 'manifests.accepted'], $trail);
        $mcc()->post("/manifests/{$m->id}/reopen")->assertSessionHasErrors('status');
    }

    private function manifestLine($manifest, $farmer, string $litres, ?string $container = null)
    {
        return $this->unscoped(fn () => MccManifestLine::create(['manifest_id' => $manifest->id, 'farmer_supplier_account_id' => $farmer->id, 'declared_litres' => $litres, 'container_id' => $container ?? 'C'.random_int(100, 999)]));
    }

    public function test_submission_rejects_over_declaration_and_lapsed_suppliers(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $m = $this->manifestFor($d, []);
        $this->manifestLine($m, $w['f1'], '103');

        $this->inAccount($w['opUser'], $w['op'])->post("/manifests/{$m->id}/submit")->assertSessionHasErrors(['status' => __('resources.errors.declared_exceeds_gate')]);

        $this->unscoped(fn () => MccManifestLine::query()->update(['declared_litres' => '50']));
        $this->unscoped(fn () => SupplierCustomer::query()->where('supplier_account_id', $w['f1']->id)->update(['relationship_status' => 'inactive']));
        $this->post("/manifests/{$m->id}/submit")->assertSessionHasErrors(['status' => __('resources.errors.line_farmer_invalid')]);
        $this->assertSame('draft', $this->unscoped(fn () => $m->fresh()->status->value));
    }

    public function test_manifest_actions_are_restricted_to_the_right_party_and_permission(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser']);
        $m = $this->manifestFor($d, [[$w['f1'], '50']], 'submitted');
        $acceptor = $this->memberOf($w['op'], ['mcc_accept_manifests', 'mcc_view_own_operations'], 'acceptor');

        $this->inAccount($acceptor, $w['op'])->post("/manifests/{$m->id}/accept")->assertSessionHasErrors(['status' => __('resources.errors.owner_only')]);
        $this->inAccount($w['outsiderUser'], $w['outsider'])->post("/manifests/{$m->id}/accept")->assertNotFound();
        $this->get("/manifests/{$m->id}")->assertNotFound();

        $viewer = $this->memberOf($w['mcc'], ['mcc_view_operations'], 'viewer');
        $this->inAccount($viewer, $w['mcc'])->get("/manifests/{$m->id}")->assertOk()->assertDontSee(route('manifests.accept', $m), false);
        $this->post("/manifests/{$m->id}/accept")->assertForbidden();
        $this->post('/manifests', ['gate_delivery_id' => $d->id])->assertForbidden();
        $this->assertSame('submitted', $this->unscoped(fn () => $m->fresh()->status->value));
    }

    public function test_only_draft_manifests_can_be_deleted_and_lines_follow(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser']);
        $m = $this->manifestFor($d, [[$w['f1'], '30']]);

        $this->inAccount($w['opUser'], $w['op'])->delete("/manifests/{$m->id}")->assertRedirect('/manifests');
        $this->assertSame(0, $this->unscoped(fn () => MccMilkManifest::query()->count() + MccManifestLine::query()->count()));
    }

    // ------------------------------------------------------------------- tests

    public function test_quality_tests_are_created_pending_and_decided_exactly_once(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser']);
        $m = $this->manifestFor($d, [[$w['f1'], '50']]);
        $lineId = $this->unscoped(fn () => MccManifestLine::query()->sole()->id);
        $this->unscoped(fn () => MilkRejectionReason::create(['name' => 'Antibiotic residue', 'is_active' => true]));
        $mcc = fn () => $this->inAccount($w['mccUser'], $w['mcc']);

        $mcc()->post('/test-results', ['mcc_gate_delivery_id' => $d->id, 'manifest_line_id' => $lineId, 'detail' => '{"temperature_c": 4.5, "fat_pct": 3.8, "antibiotic_positive": false}'])->assertSessionHasNoErrors();
        $t = $this->unscoped(fn () => MccMilkTestResult::query()->sole());
        $this->assertSame('pending', $t->outcome->value);
        $this->assertSame(4.5, $t->detail['temperature_c']);

        $mcc()->post('/test-results', ['mcc_gate_delivery_id' => $d->id, 'detail' => '{"unknown_key": 1}'])->assertSessionHasErrors('detail');
        $mcc()->post('/test-results', ['mcc_gate_delivery_id' => $d->id, 'detail' => '{"fat_pct": "high"}'])->assertSessionHasErrors('detail');
        $other = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '10');
        $mcc()->post('/test-results', ['mcc_gate_delivery_id' => $other->id, 'manifest_line_id' => $lineId])->assertSessionHasErrors('manifest_line_id');

        $mcc()->post("/test-results/{$t->id}/decide", ['outcome' => 'pending'])->assertSessionHasErrors('outcome');
        $mcc()->post("/test-results/{$t->id}/decide", ['outcome' => 'rejected'])->assertSessionHasErrors('rejection_cause');
        $mcc()->post("/test-results/{$t->id}/decide", ['outcome' => 'rejected', 'rejection_cause' => 'Made-up cause'])->assertSessionHasErrors('rejection_cause');
        $mcc()->post("/test-results/{$t->id}/decide", ['outcome' => 'rejected', 'rejection_cause' => 'Antibiotic residue'])->assertSessionHasNoErrors();

        $d2 = $this->unscoped(fn () => $t->fresh());
        $this->assertSame(['rejected', 'Antibiotic residue', $w['mccUser']->id], [$d2->outcome->value, $d2->rejection_cause, $d2->tested_by_user_id]);
        $this->assertNotNull($d2->tested_at);

        // Evidence: no second decision, no edit, no delete.
        $mcc()->post("/test-results/{$t->id}/decide", ['outcome' => 'accepted'])->assertSessionHasErrors('outcome');
        $mcc()->put("/test-results/{$t->id}", ['detail' => '{"fat_pct": 1}'])->assertSessionHasErrors('detail');
        $mcc()->delete("/test-results/{$t->id}")->assertRedirect()->assertSessionHas('error');
        $this->assertNotNull($this->unscoped(fn () => MccMilkTestResult::query()->find($t->id)));
    }

    public function test_only_the_receiving_mcc_tests_the_milk(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser']);
        $tester = $this->memberOf($w['op'], ['mcc_view_own_operations', 'mcc_manage_operations'], 'tester');

        $this->inAccount($tester, $w['op'])->post('/test-results', ['mcc_gate_delivery_id' => $d->id])->assertSessionHasErrors(['mcc_gate_delivery_id' => __('resources.errors.owner_only')]);
        $t = $this->testOn($d, 'pending');
        $this->post("/test-results/{$t->id}/decide", ['outcome' => 'accepted'])->assertSessionHasErrors(['outcome' => __('resources.errors.owner_only')]);
        $this->assertSame('pending', $this->unscoped(fn () => $t->fresh()->outcome->value));
        $this->inAccount($w['outsiderUser'], $w['outsider'])->get("/test-results/{$t->id}")->assertNotFound();
    }

    public function test_a_rejected_cause_is_free_text_when_no_reasons_are_configured(): void
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser']);
        $t = $this->testOn($d, 'pending');

        $this->inAccount($w['mccUser'], $w['mcc'])->post("/test-results/{$t->id}/decide", ['outcome' => 'rejected', 'rejection_cause' => 'xy'])->assertSessionHasErrors('rejection_cause');
        $this->post("/test-results/{$t->id}/decide", ['outcome' => 'rejected', 'rejection_cause' => 'Sour milk'])->assertSessionHasNoErrors();
    }
}
