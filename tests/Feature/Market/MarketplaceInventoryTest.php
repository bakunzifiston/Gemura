<?php

namespace Tests\Feature\Market;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\InventorySale;
use App\Models\Order;
use App\Models\PayrollDeduction;
use App\Models\PayrollPayslip;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\BuildsDairyData;
use Tests\TestCase;

class MarketplaceInventoryTest extends TestCase
{
    use BuildsDairyData;
    use RefreshDatabase;

    private const SELLER = ['view_inventory', 'manage_inventory', 'orders.view', 'orders.edit', 'orders.create', 'payroll.create', 'payroll.view', 'payroll.approve', 'view_suppliers', 'view_sales'];

    private const BUYER = ['orders.view', 'orders.create', 'view_inventory', 'payroll.view'];

    private Account $seller;

    private User $sellerUser;

    private Account $buyer;

    private User $buyerUser;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        [$this->seller, $this->sellerUser] = $this->dairyParty('Agro Shop', self::SELLER);
        [$this->buyer, $this->buyerUser] = $this->dairyParty('Farmer Buyer', self::BUYER);
    }

    private function product(?Account $owner = null, array $o = []): Product
    {
        return $this->unscoped(fn () => Product::create(array_merge([
            'account_id' => ($owner ?? $this->seller)->id, 'name' => 'Cattle feed', 'price' => '1000.00', 'stock_quantity' => 10,
            'status' => 'active', 'is_listed_in_marketplace' => true,
        ], $o)));
    }

    private function stock(Product $p): int
    {
        return (int) $this->unscoped(fn () => Product::query()->findOrFail($p->id)->stock_quantity);
    }

    private function order(Product $p, int $qty = 2, ?User $user = null, ?Account $account = null)
    {
        return $this->inAccount($user ?? $this->buyerUser, $account ?? $this->buyer)->post('/marketplace/orders', ['product_id' => $p->id, 'quantity' => $qty, 'shipping_address' => 'KG 11 Ave, Kigali']);
    }

    private function transition(Order $o, string $to, ?User $user = null, ?Account $account = null)
    {
        return $this->inAccount($user ?? $this->sellerUser, $account ?? $this->seller)->post("/orders/{$o->id}/transition", ['to' => $to]);
    }

    private function onlyOrder(): Order
    {
        return $this->unscoped(fn () => Order::query()->latest('created_at')->firstOrFail());
    }

    private function jpeg(): UploadedFile
    {
        $im = imagecreatetruecolor(40, 30);
        imagefill($im, 0, 0, imagecolorallocate($im, 10, 120, 60));
        $path = tempnam(sys_get_temp_dir(), 'png');
        imagepng($im, $path);

        return new UploadedFile($path, 'feed.png', 'image/png', null, true);
    }

    // ------------------------------------------------------------ products & stock

    public function test_a_product_is_created_with_no_stock_and_stock_cannot_be_set_through_the_form(): void
    {
        $this->postAs($this->sellerUser, $this->seller, 'products', ['name' => 'Salt', 'price' => '500', 'status' => 'active', 'stock_quantity' => 999, 'is_listed_in_marketplace' => '1'])->assertSessionHasNoErrors();
        $p = $this->unscoped(fn () => Product::query()->where('name', 'Salt')->sole());

        $this->assertSame(0, (int) $p->stock_quantity);
        $this->assertSame('out_of_stock', $p->status->value, 'no stock = out of stock');
        $this->assertSame($this->seller->id, $p->account_id);
    }

    public function test_listing_needs_a_price_and_an_active_product(): void
    {
        $this->postAs($this->sellerUser, $this->seller, 'products', ['name' => 'Free', 'price' => '0', 'status' => 'active', 'is_listed_in_marketplace' => '1'])->assertSessionHasErrors('is_listed_in_marketplace');
        $this->postAs($this->sellerUser, $this->seller, 'products', ['name' => 'Off', 'price' => '5', 'status' => 'inactive', 'is_listed_in_marketplace' => '1'])->assertSessionHasErrors('is_listed_in_marketplace');
    }

    public function test_stock_changes_only_through_movements_and_never_below_zero(): void
    {
        $p = $this->product(null, ['stock_quantity' => 0, 'status' => 'out_of_stock']);
        $adjust = fn (array $d) => $this->inAccount($this->sellerUser, $this->seller)->post("/products/{$p->id}/stock", $d);

        $adjust(['type' => 'purchase_in', 'quantity' => 8, 'reason' => 'Supplier delivery'])->assertSessionHasNoErrors();
        $this->assertSame(8, $this->stock($p));
        $this->assertSame('active', $this->unscoped(fn () => $p->fresh()->status->value), 'restocking reactivates');

        $adjust(['type' => 'adjustment_out', 'quantity' => 9, 'reason' => 'Damaged'])->assertSessionHasErrors('quantity');
        $this->assertSame(8, $this->stock($p), 'a rejected movement changes nothing');
        $adjust(['type' => 'sale_out', 'quantity' => 1, 'reason' => 'x'])->assertSessionHasErrors('type');
        $adjust(['type' => 'adjustment_out', 'quantity' => 8, 'reason' => 'Spoiled'])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->stock($p));
        $this->assertSame('out_of_stock', $this->unscoped(fn () => $p->fresh()->status->value));
        $this->assertSame(2, $this->unscoped(fn () => InventoryMovement::query()->where('product_id', $p->id)->count()), 'only the two accepted movements exist');
        $this->assertSame(2, AuditLog::query()->where('action', 'inventory.stock_moved')->count());
    }

    public function test_a_product_with_history_cannot_be_deleted_and_another_account_cannot_touch_it(): void
    {
        $p = $this->product();
        [$other, $otherUser] = $this->dairyParty('Rival', self::SELLER);

        $this->inAccount($otherUser, $other)->get("/products/{$p->id}")->assertNotFound();
        $this->inAccount($otherUser, $other)->post("/products/{$p->id}/stock", ['type' => 'adjustment_in', 'quantity' => 5, 'reason' => 'sneaky'])->assertNotFound();
        $this->assertSame(10, $this->stock($p));

        $this->inAccount($this->sellerUser, $this->seller)->post("/products/{$p->id}/stock", ['type' => 'adjustment_in', 'quantity' => 1, 'reason' => 'count'])->assertSessionHasNoErrors();
        $this->inAccount($this->sellerUser, $this->seller)->delete("/products/{$p->id}")->assertSessionHas('error');
        $this->assertNotNull($this->unscoped(fn () => Product::query()->find($p->id)));
    }

    public function test_role_permissions_gate_the_inventory_pages(): void
    {
        $p = $this->product();

        $this->inAccount($this->buyerUser, $this->buyer)->get('/products')->assertOk();
        $this->inAccount($this->buyerUser, $this->buyer)->get("/products/{$p->id}")->assertNotFound();
        $this->postAs($this->buyerUser, $this->buyer, 'products', ['name' => 'X', 'price' => '1', 'status' => 'active'])->assertForbidden();
        $viewer = $this->memberOf($this->seller, ['view_inventory'], 'inv-viewer');
        $this->inAccount($viewer, $this->seller)->get("/products/{$p->id}")->assertOk();
        $this->inAccount($viewer, $this->seller)->post("/products/{$p->id}/stock", ['type' => 'adjustment_in', 'quantity' => 1, 'reason' => 'nope'])->assertForbidden();
    }

    // ------------------------------------------------------------ inventory sales

    public function test_a_sale_takes_stock_out_in_one_movement_and_can_never_oversell(): void
    {
        $p = $this->product();
        $this->relate($this->seller, $this->buyer); // buyer is a supplier of the seller account
        $payload = ['product_id' => $p->id, 'buyer_type' => 'supplier', 'buyer_account_id' => $this->buyer->id, 'quantity' => 4, 'sale_date' => now()->format('Y-m-d H:i:s')];

        $this->postAs($this->sellerUser, $this->seller, 'inventory-sales', $payload)->assertSessionHasNoErrors();
        $sale = $this->unscoped(fn () => InventorySale::query()->sole());
        $this->assertSame(['1000.00', '4000.00', '0.00', 'unpaid'], [$sale->unit_price, $sale->total_amount, $sale->amount_paid, $sale->payment_status->value]);
        $this->assertSame(6, $this->stock($p));
        $move = $this->unscoped(fn () => InventoryMovement::query()->where('reference_id', $sale->id)->sole());
        $this->assertSame(['sale_out', 4], [$move->movement_type->value, $move->quantity]);

        $this->postAs($this->sellerUser, $this->seller, 'inventory-sales', array_merge($payload, ['quantity' => 7]))->assertSessionHasErrors('quantity');
        $this->assertSame(6, $this->stock($p));
        $this->assertSame(1, $this->unscoped(fn () => InventorySale::query()->count()), 'a failed sale leaves no record');
    }

    public function test_sale_buyer_rules_and_foreign_products(): void
    {
        $p = $this->product();
        $base = ['product_id' => $p->id, 'quantity' => 1, 'sale_date' => now()->format('Y-m-d H:i:s')];

        $this->postAs($this->sellerUser, $this->seller, 'inventory-sales', $base + ['buyer_type' => 'supplier', 'buyer_account_id' => $this->buyer->id])->assertSessionHasErrors('buyer_account_id');
        $this->postAs($this->sellerUser, $this->seller, 'inventory-sales', $base + ['buyer_type' => 'other'])->assertSessionHasErrors('buyer_name');
        $this->postAs($this->sellerUser, $this->seller, 'inventory-sales', $base + ['buyer_type' => 'other', 'buyer_name' => 'Walk-in'])->assertSessionHasNoErrors();
        $this->postAs($this->sellerUser, $this->seller, 'inventory-sales', array_merge($base, ['buyer_type' => 'other', 'buyer_name' => 'W', 'sale_date' => now()->addDays(3)->format('Y-m-d H:i:s')]))->assertSessionHasErrors('sale_date');

        [$other, $otherUser] = $this->dairyParty('Rival', self::SELLER);
        $this->postAs($otherUser, $other, 'inventory-sales', $base + ['buyer_type' => 'other', 'buyer_name' => 'W'])->assertSessionHasErrors('product_id');
        $this->assertSame(9, $this->stock($p));
    }

    public function test_sale_payments_are_exact_and_only_the_seller_collects(): void
    {
        $p = $this->product();
        $this->postAs($this->sellerUser, $this->seller, 'inventory-sales', ['product_id' => $p->id, 'buyer_type' => 'other', 'buyer_name' => 'Walk-in', 'quantity' => 3, 'sale_date' => now()->format('Y-m-d H:i:s')]);
        $sale = $this->unscoped(fn () => InventorySale::query()->sole());
        $pay = fn (string $amount, ?User $u = null, ?Account $a = null) => $this->inAccount($u ?? $this->sellerUser, $a ?? $this->seller)->post("/inventory-sales/{$sale->id}/payments", ['amount' => $amount]);

        $pay('1000.50')->assertSessionHasNoErrors();
        $this->assertSame(['partial', '1000.50'], $this->unscoped(fn () => [$sale->fresh()->payment_status->value, $sale->fresh()->amount_paid]));
        $pay('2000')->assertSessionHasErrors('amount');
        $pay('0')->assertSessionHasErrors('amount');
        $pay('1999.50')->assertSessionHasNoErrors();
        $this->assertSame('paid', $this->unscoped(fn () => $sale->fresh()->payment_status->value));
        $pay('0.01')->assertSessionHasErrors('amount');

        $this->inAccount($this->buyerUser, $this->buyer)->post("/inventory-sales/{$sale->id}/payments", ['amount' => '1'])->assertNotFound();
        $this->inAccount($this->sellerUser, $this->seller)->delete("/inventory-sales/{$sale->id}")->assertNotFound(); // no such route: sales are never deleted
    }

    // ------------------------------------------------------------ orders

    public function test_order_placement_snapshots_prices_and_does_not_touch_stock(): void
    {
        $p = $this->product();

        $this->order($p, 3)->assertSessionHasNoErrors();
        $o = $this->onlyOrder();
        $this->assertSame([$this->buyer->id, $this->seller->id, 'pending', '3000.00'], [$o->account_id, $o->seller_id, $o->status->value, $o->total_amount]);
        $this->assertSame(10, $this->stock($p), 'nothing is deducted until the seller accepts');

        $this->unscoped(fn () => $p->forceFill(['price' => '1500.00'])->save());
        $this->assertSame('1000.00', $this->unscoped(fn () => $o->orderItems()->sole()->price), 'the price is snapshotted');
    }

    public function test_order_placement_rules(): void
    {
        $p = $this->product();
        $this->order($p, 11)->assertSessionHasErrors('lines');
        $this->order($p, 0)->assertSessionHasErrors('quantity');
        $this->order($this->product(null, ['is_listed_in_marketplace' => false]))->assertSessionHasErrors('lines');
        $this->order($this->product(null, ['status' => 'inactive']))->assertSessionHasErrors('lines');
        $this->order($p, 1, $this->sellerUser, $this->seller)->assertSessionHasErrors('lines'); // own product
        $this->post('/marketplace/orders', [])->assertRedirect(); // unauthenticated is bounced
        $viewer = $this->memberOf($this->buyer, ['orders.view'], 'order-viewer');
        $this->order($p, 1, $viewer)->assertForbidden();
        $this->assertSame(0, $this->unscoped(fn () => Order::query()->count()));
    }

    public function test_an_order_cannot_mix_sellers(): void
    {
        [$other, $otherUser] = $this->dairyParty('Other Shop', self::SELLER);
        $a = $this->product();
        $b = $this->product($other, ['name' => 'Other']);
        $service = app(\App\Services\Market\OrderService::class);

        $this->actingAs($this->buyerUser)->withSession([\App\Http\Middleware\EnsureActiveAccount::SESSION_KEY => $this->buyer->id]);
        app(\App\Authorization\ActiveAccountContext::class)->runAs($this->buyer->id, function () use ($service, $a, $b) {
            try {
                $service->place([['product_id' => $a->id, 'quantity' => 1], ['product_id' => $b->id, 'quantity' => 1]], 'KG 1 Ave', $this->buyerUser);
                $this->fail('expected a validation error');
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertArrayHasKey('lines', $e->errors());
            }
        });
        $this->assertSame(0, $this->unscoped(fn () => Order::query()->count()));
    }

    public function test_acceptance_creates_the_sale_and_movement_atomically_and_only_once(): void
    {
        $p = $this->product();
        $this->order($p, 4);
        $o = $this->onlyOrder();

        $this->transition($o, 'accept', $this->buyerUser, $this->buyer)->assertForbidden();
        $this->transition($o, 'accept')->assertSessionHasNoErrors();

        $this->assertSame(6, $this->stock($p));
        $sale = $this->unscoped(fn () => InventorySale::query()->where('order_id', $o->id)->sole());
        $this->assertSame([$this->buyer->id, '4000.00', 'unpaid'], [$sale->buyer_account_id, $sale->total_amount, $sale->payment_status->value]);
        $this->assertSame(1, $this->unscoped(fn () => InventoryMovement::query()->where('reference_id', $sale->id)->count()));
        $this->assertSame('processing', $this->onlyOrder()->status->value);

        $this->transition($o, 'accept')->assertSessionHasErrors('status');
        $this->assertSame(6, $this->stock($p), 'a second accept deducts nothing');
        $this->assertSame(1, $this->unscoped(fn () => InventorySale::query()->count()));
    }

    public function test_acceptance_fails_whole_when_stock_ran_out_meanwhile(): void
    {
        $p = $this->product(null, ['stock_quantity' => 5]);
        $this->order($p, 5);
        $this->order($p, 5);
        $orders = $this->unscoped(fn () => Order::query()->orderBy('created_at')->get());

        $this->transition($orders[0], 'accept')->assertSessionHasNoErrors();
        $this->transition($orders[1], 'accept')->assertSessionHasErrors();
        $this->assertSame(0, $this->stock($p));
        $this->assertSame('pending', $this->unscoped(fn () => $orders[1]->fresh()->status->value));
        $this->assertSame(1, $this->unscoped(fn () => InventorySale::query()->count()));
    }

    public function test_fulfilment_follows_the_state_machine_and_only_pending_orders_cancel(): void
    {
        $p = $this->product();
        $this->order($p, 1);
        $o = $this->onlyOrder();

        $this->transition($o, 'ship')->assertSessionHasErrors('status');
        $this->transition($o, 'deliver')->assertSessionHasErrors('status');
        $this->transition($o, 'accept');
        $this->transition($o, 'cancel')->assertSessionHasErrors('status');
        $this->transition($o, 'ship')->assertSessionHasNoErrors();
        $this->transition($o, 'accept')->assertSessionHasErrors('status');
        $this->transition($o, 'deliver')->assertSessionHasNoErrors();
        $this->assertSame('delivered', $this->onlyOrder()->status->value);
        $this->transition($o, 'ship')->assertSessionHasErrors('status');
        $this->transition($o, 'bogus')->assertSessionHasErrors('to');
    }

    public function test_either_party_may_cancel_a_pending_order_and_nobody_else(): void
    {
        $p = $this->product();
        [$stranger, $strangerUser] = $this->dairyParty('Stranger', self::SELLER);

        $this->order($p, 1);
        $this->transition($this->onlyOrder(), 'cancel', $strangerUser, $stranger)->assertNotFound();
        $this->transition($this->onlyOrder(), 'cancel', $this->buyerUser, $this->buyer)->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $this->onlyOrder()->status->value);
        $this->assertSame(10, $this->stock($p));

        $this->order($p, 1);
        $this->transition($this->onlyOrder(), 'cancel')->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $this->onlyOrder()->status->value);
    }

    public function test_orders_are_visible_to_buyer_and_seller_only(): void
    {
        $p = $this->product();
        $this->order($p, 1);
        $o = $this->onlyOrder();
        [$stranger, $strangerUser] = $this->dairyParty('Stranger', self::SELLER);

        $this->inAccount($this->buyerUser, $this->buyer)->get("/orders/{$o->id}")->assertOk();
        $this->inAccount($this->sellerUser, $this->seller)->get("/orders/{$o->id}")->assertOk();
        $this->inAccount($strangerUser, $stranger)->get("/orders/{$o->id}")->assertNotFound();
        $this->inAccount($strangerUser, $stranger)->get('/orders')->assertOk()->assertDontSee($o->id);
        $this->inAccount($this->sellerUser, $this->seller)->put("/orders/{$o->id}", ['status' => 'delivered'])->assertNotFound(); // no generic edit route
    }

    // ------------------------------------------------------------ marketplace read model

    public function test_the_marketplace_shows_only_listed_active_products_with_public_fields(): void
    {
        $this->product(null, ['name' => 'Visible feed', 'stock_quantity' => 7]);
        $this->product(null, ['name' => 'Hidden feed', 'is_listed_in_marketplace' => false]);
        $this->product(null, ['name' => 'Retired feed', 'status' => 'inactive']);
        $this->product(null, ['name' => 'Empty feed', 'status' => 'out_of_stock', 'stock_quantity' => 0]);

        $page = $this->inAccount($this->buyerUser, $this->buyer)->get('/marketplace')->assertOk();
        $page->assertSee('Visible feed')->assertSee('Agro Shop')->assertDontSee('Hidden feed')->assertDontSee('Retired feed')->assertDontSee('Empty feed');
        $this->inAccount($this->buyerUser, $this->buyer)->get('/marketplace?q=visible')->assertSee('Visible feed');
        $this->inAccount($this->buyerUser, $this->buyer)->get('/marketplace?q=%25')->assertDontSee('Visible feed');
        $this->inAccount($this->buyerUser, $this->buyer)->get('/marketplace?sort=drop')->assertSessionHasErrors('sort');
    }

    public function test_marketplace_detail_hides_unlisted_products_and_is_permission_gated(): void
    {
        $listed = $this->product();
        $hidden = $this->product(null, ['is_listed_in_marketplace' => false]);

        $this->inAccount($this->buyerUser, $this->buyer)->get("/marketplace/{$listed->id}")->assertOk()->assertSee('Cattle feed');
        $this->inAccount($this->buyerUser, $this->buyer)->get("/marketplace/{$hidden->id}")->assertNotFound();
        $nobody = $this->memberOf($this->buyer, ['view_inventory'], 'no-orders');
        $this->inAccount($nobody, $this->buyer)->get('/marketplace')->assertForbidden();
    }

    public function test_the_marketplace_search_filters_by_category(): void
    {
        $a = $this->product(null, ['name' => 'Feed A']);
        $this->product(null, ['name' => 'Feed B']);
        $cat = $this->unscoped(fn () => \App\Models\Category::create(['name' => 'Feeds']));
        $this->inAccount($this->sellerUser, $this->seller)->post("/products/{$a->id}/categories", ['category_ids' => [$cat->id]])->assertSessionHasNoErrors();
        $this->inAccount($this->sellerUser, $this->seller)->post("/products/{$a->id}/categories", ['category_ids' => [(string) Str::uuid()]])->assertSessionHasErrors('category_ids');

        $this->inAccount($this->buyerUser, $this->buyer)->get("/marketplace?category={$cat->id}")->assertSee('Feed A')->assertDontSee('Feed B');
    }

    // ------------------------------------------------------------ images

    public function test_product_images_are_reencoded_private_and_served_only_when_authorized(): void
    {
        $p = $this->product();
        $this->inAccount($this->sellerUser, $this->seller)->post("/products/{$p->id}/images", ['image' => $this->jpeg()])->assertSessionHasNoErrors();
        $img = $this->unscoped(fn () => ProductImage::query()->sole());

        $this->assertTrue($img->is_primary);
        $this->assertStringStartsWith("products/{$this->seller->id}/", $img->image_url);
        $this->assertStringStartsWith("\xFF\xD8\xFF", Storage::disk('local')->get($img->image_url));

        $this->inAccount($this->sellerUser, $this->seller)->get("/products/{$p->id}/images/{$img->id}")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->inAccount($this->buyerUser, $this->buyer)->get("/products/{$p->id}/images/{$img->id}")->assertNotFound();
        $this->inAccount($this->buyerUser, $this->buyer)->get("/marketplace/images/{$img->id}")->assertOk();

        $this->unscoped(fn () => $p->forceFill(['is_listed_in_marketplace' => false])->save());
        $this->inAccount($this->buyerUser, $this->buyer)->get("/marketplace/images/{$img->id}")->assertNotFound();

        $this->inAccount($this->sellerUser, $this->seller)->post("/products/{$p->id}/images", ['image' => UploadedFile::fake()->create('x.php', 5, 'text/x-php')])->assertSessionHasErrors('image');
        $this->inAccount($this->buyerUser, $this->buyer)->delete("/products/{$p->id}/images/{$img->id}")->assertNotFound();
        $this->inAccount($this->sellerUser, $this->seller)->delete("/products/{$p->id}/images/{$img->id}")->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($img->image_url);
    }

    // ------------------------------------------------------------ inventory summary

    public function test_the_summary_reports_valuation_low_stock_and_receivables_for_the_active_account_only(): void
    {
        $this->product(null, ['name' => 'Low one', 'stock_quantity' => 2, 'min_stock_level' => 5]);
        $this->product(null, ['name' => 'Fine one', 'stock_quantity' => 10, 'min_stock_level' => 1]);
        [$other, $otherUser] = $this->dairyParty('Rival', self::SELLER);
        $this->product($other, ['name' => 'Rival low', 'stock_quantity' => 0, 'min_stock_level' => 5]);

        $page = $this->inAccount($this->sellerUser, $this->seller)->get('/inventory')->assertOk();
        $page->assertSee('Low one')->assertDontSee('Fine one')->assertDontSee('Rival low')->assertSee('12,000.00'); // 2×1000 + 10×1000
    }

    // ------------------------------------------------------------ payroll inventory_debt

    private function payslipFor(Account $supplier): PayrollPayslip
    {
        $this->relate($this->seller, $supplier);
        $this->saleBetween($supplier, $this->seller, $this->sellerUser, ['quantity' => '100', 'unit_price' => '450', 'sale_at' => now()->subDays(3)]);
        $this->inAccount($this->sellerUser, $this->seller)->post('/payroll-runs/generate', ['period_start' => now()->subDays(10)->format('Y-m-d'), 'period_end' => now()->subDay()->format('Y-m-d'), 'payment_terms_days' => 15])->assertSessionHasNoErrors();

        return $this->unscoped(fn () => PayrollPayslip::query()->where('supplier_account_id', $supplier->id)->firstOrFail());
    }

    public function test_an_inventory_debt_is_deducted_from_a_payslip_and_paid_on_the_sale_atomically(): void
    {
        $slip = $this->payslipFor($this->buyer); // 45000.00 gross
        $p = $this->product();
        $this->postAs($this->sellerUser, $this->seller, 'inventory-sales', ['product_id' => $p->id, 'buyer_type' => 'supplier', 'buyer_account_id' => $this->buyer->id, 'quantity' => 5, 'sale_date' => now()->format('Y-m-d H:i:s')]);
        $sale = $this->unscoped(fn () => InventorySale::query()->sole()); // 5000.00 owed
        $deduct = fn (array $d) => $this->inAccount($this->sellerUser, $this->seller)->post("/payslips/{$slip->id}/deductions", $d);

        $deduct(['inventory_sale_id' => $sale->id, 'amount' => '6000'])->assertSessionHasErrors('amount');
        $deduct(['inventory_sale_id' => $sale->id, 'amount' => '2000.00'])->assertSessionHasNoErrors();

        $slip = $this->unscoped(fn () => $slip->fresh());
        $this->assertSame(['2000.00', '43000.00'], [$slip->total_deductions, $slip->net_amount]);
        $this->assertSame(['partial', '2000.00'], $this->unscoped(fn () => [$sale->fresh()->payment_status->value, $sale->fresh()->amount_paid]));
        $d = $this->unscoped(fn () => PayrollDeduction::query()->where('payslip_id', $slip->id)->sole());
        $this->assertSame(['inventory_debt', $sale->id], [$d->deduction_type, $d->inventory_sale_id]);

        $deduct(['inventory_sale_id' => $sale->id, 'amount' => '100'])->assertSessionHasErrors('inventory_sale_id'); // once per payslip
        $this->assertSame(1, AuditLog::query()->where('action', 'payroll.inventory_deducted')->count());
    }

    public function test_inventory_debt_deduction_guards(): void
    {
        $slip = $this->payslipFor($this->buyer);
        $p = $this->product();
        $this->postAs($this->sellerUser, $this->seller, 'inventory-sales', ['product_id' => $p->id, 'buyer_type' => 'other', 'buyer_name' => 'Walk-in', 'quantity' => 1, 'sale_date' => now()->format('Y-m-d H:i:s')]);
        $walkIn = $this->unscoped(fn () => InventorySale::query()->sole());
        $deduct = fn (array $d, ?User $u = null, ?Account $a = null) => $this->inAccount($u ?? $this->sellerUser, $a ?? $this->seller)->post("/payslips/{$slip->id}/deductions", $d);

        $deduct(['inventory_sale_id' => $walkIn->id, 'amount' => '10'])->assertSessionHasErrors('inventory_sale_id'); // not this supplier's debt
        $deduct(['inventory_sale_id' => (string) Str::uuid(), 'amount' => '10'])->assertSessionHasErrors('inventory_sale_id');
        $deduct(['amount' => '10'])->assertSessionHasErrors(['loan_id']);
        $deduct(['loan_id' => (string) Str::uuid(), 'inventory_sale_id' => $walkIn->id, 'amount' => '10'])->assertSessionHasErrors();
        $deduct(['inventory_sale_id' => $walkIn->id, 'amount' => '10'], $this->buyerUser, $this->buyer)->assertForbidden(); // the supplier cannot deduct from its own payslip
        $this->assertSame(0, $this->unscoped(fn () => PayrollDeduction::query()->where('deduction_type', 'inventory_debt')->count()));
    }
}
