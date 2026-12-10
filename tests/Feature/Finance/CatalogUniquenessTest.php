<?php

namespace Tests\Feature\Finance;

use App\Models\Breed;
use App\Models\Category;
use App\Models\ChartOfAccount;
use App\Models\InventoryItem;
use App\Models\InventoryItemCategory;
use App\Models\MilkRejectionReason;
use App\Models\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BuildsFinanceData;
use Tests\TestCase;

/** The shared catalogues treat "Feeds" and "FEEDS" as the same record, and a category that is in use cannot be deleted. */
class CatalogUniquenessTest extends TestCase
{
    use BuildsFinanceData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->platformUser(['platform.reference_data.manage', 'platform.chart_of_accounts.manage']));
    }

    public function test_names_and_codes_are_unique_whatever_the_case_in_every_catalogue(): void
    {
        Category::query()->create(['name' => 'Animal Feed']);
        $icat = InventoryItemCategory::query()->create(['name' => 'Feeds', 'sort_order' => 1]);
        $other = InventoryItemCategory::query()->create(['name' => 'Tools', 'sort_order' => 2]);
        InventoryItem::query()->create(['name' => 'Maize bran', 'code' => 'MB1', 'category_id' => $icat->id, 'sort_order' => 1, 'is_active' => true]);
        MilkRejectionReason::query()->create(['name' => 'Antibiotics', 'sort_order' => 1, 'is_active' => true]);
        ChartOfAccount::query()->create(['code' => 'CASH-1', 'name' => 'Cash', 'account_type' => 'Asset', 'is_active' => true]);
        $species = Species::query()->create(['code' => 'goat', 'name' => 'Goats', 'sort_order' => 1]);
        $cattle = Species::query()->create(['code' => 'cattle', 'name' => 'Cattle', 'sort_order' => 2]);
        Breed::query()->create(['species_id' => $species->id, 'code' => 'boer', 'name' => 'Boer']);

        $this->post('/platform/categories', ['name' => ' animal FEED '])->assertSessionHasErrors('name');
        $this->post('/platform/inventory-categories', ['name' => 'FEEDS', 'sort_order' => 2])->assertSessionHasErrors('name');
        $this->post('/platform/inventory-items', ['name' => 'Other', 'code' => 'mb1', 'category_id' => $icat->id, 'is_active' => 1])->assertSessionHasErrors('code');
        $this->post('/platform/inventory-items', ['name' => 'MAIZE BRAN', 'code' => 'MB2', 'category_id' => $icat->id, 'is_active' => 1])->assertSessionHasErrors('name');
        $this->post('/platform/rejection-reasons', ['name' => 'ANTIBIOTICS', 'sort_order' => 2, 'is_active' => 1])->assertSessionHasErrors('name');
        $this->post('/platform/chart-of-accounts', ['code' => 'cash-1', 'name' => 'Other cash', 'account_type' => 'Asset', 'is_active' => 1])->assertSessionHasErrors('code');
        $this->post('/platform/breeds', ['species_id' => $species->id, 'code' => 'BOER', 'name' => 'Another'])->assertSessionHasErrors('code');
        $this->post('/platform/breeds', ['species_id' => $species->id, 'code' => 'boer2', 'name' => 'boer'])->assertSessionHasErrors('name');

        $this->assertSame([1, 2, 1, 1, 1, 1, 1], [Category::query()->count(), InventoryItemCategory::query()->count(), InventoryItem::query()->count(), MilkRejectionReason::query()->count(), ChartOfAccount::query()->count(), Breed::query()->count(), 1]);

        // Legitimate cases still work: the same item name in another category, the same breed name in another species, an unchanged edit.
        $this->post('/platform/inventory-items', ['name' => 'Maize bran', 'code' => 'T1', 'category_id' => $other->id, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post('/platform/breeds', ['species_id' => $cattle->id, 'code' => 'boer-cattle', 'name' => 'Boer'])->assertSessionHasNoErrors();
        $item = InventoryItem::query()->where('code', 'MB1')->sole();
        $this->put("/platform/inventory-items/{$item->id}", ['name' => 'Maize bran', 'code' => 'MB1', 'category_id' => $icat->id, 'is_active' => 1, 'sort_order' => 3])->assertSessionHasNoErrors();
        $this->assertSame(3, $item->fresh()->sort_order);
    }

    public function test_a_product_category_in_use_cannot_be_deleted(): void
    {
        $used = Category::query()->create(['name' => 'Used']);
        $free = Category::query()->create(['name' => 'Free']);
        $author = $this->makeUser();
        DB::table('feed_posts')->insert(['id' => $postId = (string) Str::uuid(), 'user_id' => $author->id, 'content' => 'x', 'status' => 'active', 'updated_at' => now()]);
        DB::table('feed_post_categories')->insert(['id' => (string) Str::uuid(), 'post_id' => $postId, 'category_id' => $used->id, 'created_at' => now()]);

        $this->deleteJson("/platform/categories/{$used->id}")->assertUnprocessable()->assertJsonPath('reasons.0', 'category_in_use');
        $this->assertSame(1, DB::table('feed_post_categories')->where('post_id', $postId)->count(), 'the post keeps its category');

        $this->deleteJson("/platform/categories/{$free->id}")->assertNoContent();
        $this->assertNull(Category::query()->find($free->id));
    }
}
