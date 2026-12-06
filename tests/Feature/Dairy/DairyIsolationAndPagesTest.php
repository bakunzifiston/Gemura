<?php

namespace Tests\Feature\Dairy;

use App\Models\MccCoolingTankProfile;
use App\Models\MccCreditEvent;
use App\Models\MccFacilitySnapshot;
use App\Models\MccManifestLine;
use App\Models\MccOperationalProfile;
use App\Models\MccStaffShift;
use App\Models\MilkProduction;
use App\Models\SupplierCustomer;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

/**
 * Peer isolation: a second MCC with the very same permissions must see none of the first MCC's
 * records, and every dairy page must render (N+1 guard on) with labelled controls.
 */
class DairyIsolationAndPagesTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function slugs(): array
    {
        $s = ['gate-deliveries', 'manifests', 'manifest-lines', 'test-results', 'credit-events', 'staff-shifts', 'operational-profile', 'cooling-tanks', 'facility-status', 'milk-sales', 'supplier-relationships'];

        return array_combine($s, array_map(fn ($x) => [$x], $s));
    }

    /** @return array{0: array<string, mixed>, 1: array<string, string>} */
    private function populated(): array
    {
        $w = $this->mccWorld();
        $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '100');
        $m = $this->manifestFor($d, [[$w['f1'], '40', 'A']], 'accepted');
        $test = $this->testOn($d, 'accepted');
        $credit = $this->unscoped(fn () => MccCreditEvent::create(['mcc_account_id' => $w['mcc']->id, 'farmer_account_id' => $w['f1']->id, 'mcc_gate_delivery_id' => $d->id, 'mcc_milk_manifest_id' => $m->id, 'mcc_milk_test_result_id' => $test->id, 'volume_credited_litres' => '40']));
        $ids = [
            'gate-deliveries' => $d->id, 'manifests' => $m->id, 'manifest-lines' => $this->unscoped(fn () => MccManifestLine::query()->sole()->id),
            'test-results' => $test->id, 'credit-events' => $credit->id,
            'staff-shifts' => $this->unscoped(fn () => MccStaffShift::create(['mcc_account_id' => $w['mcc']->id, 'user_id' => $w['mccUser']->id, 'started_at' => now()->subHour()])->id),
            'operational-profile' => $this->unscoped(fn () => MccOperationalProfile::create(['account_id' => $w['mcc']->id, 'daily_milk_volume_litres' => 100])->id),
            'cooling-tanks' => $this->unscoped(fn () => MccCoolingTankProfile::create(['account_id' => $w['mcc']->id, 'tank_number' => 'T1', 'capacity_litres' => 1000])->id),
            'facility-status' => $this->unscoped(fn () => MccFacilitySnapshot::create(['account_id' => $w['mcc']->id, 'observed_at' => now()->subMinute(), 'power_status' => 'grid'])->id),
            'milk-sales' => $this->saleBetween($w['f1'], $w['mcc'], $w['mccUser'])->id,
            'supplier-relationships' => $this->unscoped(fn () => SupplierCustomer::query()->where('supplier_account_id', $w['f1']->id)->sole()->id),
        ];

        return [$w, $ids];
    }

    #[DataProvider('slugs')]
    public function test_a_second_mcc_with_identical_permissions_cannot_touch_the_first_mccs_records(string $slug): void
    {
        [$w, $ids] = $this->populated();
        [$mcc2, $mcc2User] = $this->dairyParty('Second MCC', array_merge(self::MCC_CODES, ['mcc_manage_own_operations']));
        $id = $ids[$slug];

        $this->inAccount($mcc2User, $mcc2);
        $this->get("/{$slug}/{$id}")->assertNotFound();
        $this->get("/{$slug}/{$id}/edit")->assertNotFound();
        $this->put("/{$slug}/{$id}", ['notes' => 'x'])->assertNotFound();
        $this->delete("/{$slug}/{$id}")->assertNotFound();
        $this->getJson("/{$slug}")->assertOk()->assertJsonCount(0, 'data');
    }

    #[DataProvider('slugs')]
    public function test_the_owner_sees_the_record_and_every_page_renders(string $slug): void
    {
        [$w, $ids] = $this->populated();
        $id = $ids[$slug];
        $resource = collect(config('crud.resources'))->map(fn ($c) => app($c))->first(fn ($r) => $r->slug() === $slug);
        $this->inAccount($w['mccUser'], $w['mcc']);

        $this->get("/{$slug}")->assertOk()->assertSee(__("resources.{$slug}.title"));
        $this->get("/{$slug}/{$id}")->assertOk();
        $this->getJson("/{$slug}/{$id}")->assertOk()->assertJsonPath('id', $id);

        foreach (['create' => "/{$slug}/create", 'edit' => "/{$slug}/{$id}/edit"] as $action => $url) {
            if (in_array($action, $resource->actions(), true)) {
                $html = $this->get($url)->assertOk()->getContent();
                $doc = new DOMDocument;
                @$doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
                $x = new DOMXPath($doc);

                foreach ($x->query('//main//input[not(@type="hidden") and not(@type="checkbox")] | //main//select | //main//textarea') as $control) {
                    $cid = $control->getAttribute('id');
                    $this->assertNotSame('', $cid, "{$url}: control without id");
                    $this->assertGreaterThan(0, $x->query("//label[@for='{$cid}']")->length, "{$url}: #{$cid} has no label");
                }
            } else {
                $this->get($url)->assertNotFound();
            }
        }
    }

    public function test_milk_production_renders_and_isolates(): void
    {
        $w = $this->mccWorld();
        $this->postAs($w['f1User'], $w['f1'], 'milk-production', ['production_date' => '2026-05-01', 'session' => 'morning', 'quantity_litres' => '10']);
        $id = $this->unscoped(fn () => MilkProduction::query()->sole()->id);

        $this->inAccount($w['f1User'], $w['f1'])->get('/milk-production')->assertOk()->assertSee('10');
        $this->get("/milk-production/{$id}")->assertOk();
        $this->get('/milk-production/create')->assertOk();
        $this->inAccount($w['f2User'], $w['f2'])->get("/milk-production/{$id}")->assertNotFound();
    }

    public function test_pages_render_in_kinyarwanda_and_lists_use_constant_queries(): void
    {
        [$w] = $this->populated();
        $this->inAccount($w['mccUser'], $w['mcc'])->get('/locale/rw');
        $this->get('/gate-deliveries')->assertOk()->assertSee('Iyakirwa ku muryango');

        $count = function (string $url): int {
            $n = 0;
            DB::listen(function () use (&$n) {
                $n++;
            });
            $this->get($url)->assertOk();

            return $n;
        };
        $before = collect(['/gate-deliveries', '/manifests', '/milk-sales', '/test-results', '/credit-events'])->mapWithKeys(fn ($u) => [$u => $count($u)]);

        foreach (range(1, 15) as $i) {
            $d = $this->delivery($w['mcc'], $w['op'], $w['mccUser'], '10');
            $this->testOn($d, 'accepted');
            $this->saleBetween($w['f1'], $w['mcc'], $w['mccUser']);
            $this->unscoped(fn () => MccCreditEvent::create(['mcc_account_id' => $w['mcc']->id, 'farmer_account_id' => $w['f1']->id, 'mcc_gate_delivery_id' => $d->id, 'volume_credited_litres' => '1']));
        }

        foreach ($before as $url => $n) {
            $this->assertLessThanOrEqual($n + 1, $count($url), "{$url} must not issue more queries as rows grow");
        }
    }

    public function test_the_whole_dairy_module_is_reachable_only_with_its_permissions(): void
    {
        [$w, $ids] = $this->populated();
        $nobody = $this->memberOf($w['mcc'], ['dashboard.view'], 'nobody');

        $this->inAccount($nobody, $w['mcc']);
        foreach (array_keys($ids) as $slug) {
            $this->get("/{$slug}")->assertForbidden();
        }

        $this->inAccount($w['mccUser'], $w['mcc'])->get('/')->assertOk()
            ->assertSee(route('gate-deliveries.index'), false)->assertSee(route('milk-sales.index'), false)->assertSee(route('manifests.index'), false);
        $this->inAccount($nobody, $w['mcc'])->get('/')->assertDontSee(route('gate-deliveries.index'), false);
    }
}
