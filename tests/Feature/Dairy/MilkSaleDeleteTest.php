<?php

namespace Tests\Feature\Dairy;

use App\Models\AuditLog;
use App\Models\MilkSale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

/**
 * "Delete" in the sales list marks a sale deleted (hidden, kept, audited). Only pending, rejected or cancelled sales qualify.
 */
class MilkSaleDeleteTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private array $w;

    protected function setUp(): void
    {
        parent::setUp();
        [$mcc, $user] = $this->dairyParty('Delete MCC', ['mcc_view_operations', 'view_sales', 'create_sales', 'update_sales', 'view_suppliers']);
        [$farm, $farmUser] = $this->dairyParty('Delete Farm', ['view_sales', 'create_sales', 'update_sales']);
        [$other, $otherUser] = $this->dairyParty('Other MCC', ['view_sales', 'update_sales']);
        $this->relate($mcc, $farm);
        $this->w = compact('mcc', 'user', 'farm', 'farmUser', 'other', 'otherUser');
    }

    private function sale(string $status, string $qty): MilkSale
    {
        return $this->saleBetween($this->w['farm'], $this->w['mcc'], $this->w['user'], ['status' => $status, 'quantity' => $qty]);
    }

    private function saleStatus(MilkSale $sale): string
    {
        return (string) DB::table('milk_sales')->where('id', $sale->id)->value('status');
    }

    public function test_the_list_offers_delete_only_for_sales_that_can_be_deleted(): void
    {
        $pending = $this->sale('pending', '11.00');
        $cancelled = $this->sale('cancelled', '12.00');
        $accepted = $this->sale('accepted', '13.00');

        $html = $this->inAccount($this->w['user'], $this->w['mcc'])->get('/milk-sales?direction=bought')->assertOk()->getContent();

        $this->assertStringContainsString(route('milk-sales.transition', $pending), $html);
        $this->assertStringContainsString(route('milk-sales.transition', $cancelled), $html);
        $this->assertStringNotContainsString(route('milk-sales.transition', $accepted), $html, 'an accepted sale cannot be deleted');
        $this->assertSame(2, substr_count($html, 'name="to" value="deleted"'));
        $this->assertStringContainsString(__('dairy.sale.delete_body'), $html);
    }

    public function test_deleting_hides_the_sale_but_keeps_the_record_and_audits_it(): void
    {
        $pending = $this->sale('pending', '14.00');

        $this->inAccount($this->w['user'], $this->w['mcc'])->post(route('milk-sales.transition', $pending), ['to' => 'deleted', 'reason' => __('dairy.sale.deleted_from_list')])->assertSessionHasNoErrors();

        $this->assertSame('deleted', $this->saleStatus($pending));
        $this->assertSame(1, DB::table('milk_sales')->where('id', $pending->id)->count(), 'the record is kept');
        $this->assertSame(1, $this->unscoped(fn () => AuditLog::query()->where('action', 'milk-sales.status_changed')->where('entity_id', $pending->id)->count()));
        $this->inAccount($this->w['user'], $this->w['mcc'])->getJson('/milk-sales?direction=bought')->assertJsonCount(0, 'data');
    }

    public function test_an_accepted_or_paid_sale_cannot_be_deleted_and_a_stranger_cannot_touch_any(): void
    {
        $accepted = $this->sale('accepted', '15.00');
        $pending = $this->sale('pending', '16.00');

        $this->inAccount($this->w['user'], $this->w['mcc'])->post(route('milk-sales.transition', $accepted), ['to' => 'deleted'])->assertSessionHasErrors();
        $this->assertSame('accepted', $this->saleStatus($accepted));

        $this->inAccount($this->w['otherUser'], $this->w['other'])->post(route('milk-sales.transition', $pending), ['to' => 'deleted'])->assertNotFound();
        $this->assertSame('pending', $this->saleStatus($pending));
    }

    public function test_the_supplier_side_can_delete_a_pending_sale_too_and_a_viewer_sees_no_delete(): void
    {
        $pending = $this->sale('pending', '17.00');
        $viewer = $this->memberOf($this->w['mcc'], ['view_sales', 'mcc_view_operations'], 'viewer');

        $this->inAccount($this->w['farmUser'], $this->w['farm'])->get('/milk-sales')->assertOk()->assertSee(route('milk-sales.transition', $pending), false);
        $this->inAccount($viewer, $this->w['mcc'])->get('/milk-sales?direction=bought')->assertOk()->assertDontSee(route('milk-sales.transition', $pending), false);
        $this->inAccount($this->w['farmUser'], $this->w['farm'])->post(route('milk-sales.transition', $pending), ['to' => 'deleted'])->assertSessionHasNoErrors();
        $this->assertSame('deleted', $this->saleStatus($pending));
    }

    public function test_an_accepted_sale_shows_a_greyed_out_delete_with_the_reason_and_no_working_button(): void
    {
        $accepted = $this->sale('accepted', '18.00');
        $viewer = $this->memberOf($this->w['mcc'], ['view_sales', 'mcc_view_operations'], 'viewer2');

        $html = $this->inAccount($this->w['user'], $this->w['mcc'])->get('/milk-sales?direction=bought')->assertOk()->getContent();
        $this->assertStringContainsString('cursor-not-allowed', $html);
        $this->assertStringContainsString(e(__('dairy.sale.delete_blocked')), $html);
        $this->assertStringNotContainsString(route('milk-sales.transition', $accepted), $html, 'no working delete for an accepted sale');

        $this->inAccount($viewer, $this->w['mcc'])->get('/milk-sales?direction=bought')->assertOk()->assertDontSee('cursor-not-allowed');
    }
}
