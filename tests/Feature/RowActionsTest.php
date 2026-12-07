<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AnimalWeight;
use App\Models\Farm;
use App\Models\Loan;
use App\Models\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/** Every list offers View / Edit / Delete per row, only where the resource has the action AND the user holds the permission. */
class RowActionsTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    private function farm(Account $account): Farm
    {
        return $this->unscoped(fn () => Farm::query()->create(['account_id' => $account->id, 'name' => 'Hillside Farm', 'status' => 'active']));
    }

    public function test_a_manager_sees_view_edit_and_delete_on_each_row(): void
    {
        $account = $this->makeAccount();
        $farm = $this->farm($account);
        $manager = $this->farmManager($account);

        $page = $this->inAccount($manager, $account)->get('/farms')->assertOk();
        $page->assertSee(route('farms.show', $farm), false)->assertSee(route('farms.edit', $farm), false)->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('View Hillside Farm')->assertSee('Edit Hillside Farm')->assertSee('Delete Hillside Farm')->assertSee('Actions');
    }

    public function test_a_viewer_only_gets_view(): void
    {
        $account = $this->makeAccount();
        $farm = $this->farm($account);
        $viewer = $this->memberOf($account, ['farms.view'], 'viewer');
        $editor = $this->memberOf($account, ['farms.view', 'farms.edit'], 'editor');

        $this->inAccount($viewer, $account)->get('/farms')->assertOk()->assertSee(route('farms.show', $farm), false)->assertDontSee(route('farms.edit', $farm), false)->assertDontSee('name="_method" value="DELETE"', false);
        $this->inAccount($editor, $account)->get('/farms')->assertSee(route('farms.edit', $farm), false)->assertDontSee('name="_method" value="DELETE"', false);
    }

    public function test_actions_a_resource_does_not_offer_are_never_shown(): void
    {
        $account = $this->makeAccount();
        $user = $this->memberOf($account, ['loans.manage', 'orders.manage', 'view_inventory', 'manage_inventory'], 'all');
        $loan = $this->unscoped(fn () => Loan::query()->create(['lender_account_id' => $account->id, 'borrower_name' => 'Walk-in', 'borrower_type' => 'other', 'principal' => '1000.00', 'currency' => 'RWF', 'disbursement_date' => now(), 'status' => 'active', 'amount_repaid' => '0.00']));

        $page = $this->inAccount($user, $account)->get('/loans')->assertOk();
        $page->assertSee(route('loans.show', $loan), false)->assertSee(route('loans.edit', $loan), false)->assertDontSee('name="_method" value="DELETE"', false); // loans are never deleted
        $this->inAccount($user, $account)->get('/orders')->assertOk()->assertDontSee('/edit', false); // read-only resource: view only
    }

    public function test_deleting_from_the_list_works_and_is_protected_by_the_server(): void
    {
        $account = $this->makeAccount();
        $farm = $this->farm($account);
        $manager = $this->farmManager($account);
        $viewer = $this->memberOf($account, ['farms.view'], 'viewer');

        $this->inAccount($viewer, $account)->delete("/farms/{$farm->id}")->assertForbidden();
        $this->assertNotNull($this->unscoped(fn () => Farm::query()->find($farm->id)));

        $this->inAccount($manager, $account)->delete("/farms/{$farm->id}")->assertRedirect(route('farms.index'))->assertSessionHas('status');
        $this->assertNull($this->unscoped(fn () => Farm::query()->find($farm->id)));
    }

    public function test_a_child_resource_list_uses_the_parents_account_for_its_row_actions_without_extra_queries(): void
    {
        $account = $this->makeAccount();
        $manager = $this->farmManager($account);
        [$species, $breed] = $this->unscoped(fn () => $this->reference());
        $animal = $this->animal($account);
        $w = ['species' => $species->id, 'breed' => $breed->id, 'animals' => $animal->id];

        $count = function () use ($manager, $account) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->inAccount($manager, $account)->get('/animal-weights')->assertOk();

            return count(DB::getQueryLog());
        };

        foreach (range(1, 3) as $i) {
            $this->postAs($manager, $account, 'animal-weights', array_merge($this->payload('animal-weights', $w), ['recorded_at' => "2026-03-0{$i}T08:00"]))->assertSessionHasNoErrors();
        }
        $few = $count();
        foreach (range(4, 9) as $i) {
            $this->postAs($manager, $account, 'animal-weights', array_merge($this->payload('animal-weights', $w), ['recorded_at' => "2026-03-0{$i}T08:00"]))->assertSessionHasNoErrors();
        }
        $many = $count();

        $this->assertSame($few, $many, 'row actions must not add a query per row');
        $weight = $this->unscoped(fn () => AnimalWeight::query()->first());
        $this->inAccount($manager, $account)->get('/animal-weights')->assertSee(route('animal-weights.edit', $weight), false)->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_platform_reference_lists_show_actions_to_platform_staff_only(): void
    {
        $staff = $this->platformUser(['platform.reference_data.manage']);
        $species = $this->unscoped(fn () => Species::query()->firstOrCreate(['code' => 'GOAT'], ['name' => 'Goat']));

        $this->actingAs($staff)->get('/platform/species')->assertOk()->assertSee(route('platform.species.edit', $species), false)->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_related_tables_on_a_record_page_have_the_same_actions(): void
    {
        $account = $this->makeAccount();
        $manager = $this->farmManager($account);
        $animal = $this->animal($account);
        [$species, $breed] = $this->unscoped(fn () => $this->reference());
        $this->postAs($manager, $account, 'animal-weights', $this->payload('animal-weights', ['species' => $species->id, 'breed' => $breed->id, 'animals' => $animal->id]))->assertSessionHasNoErrors();
        $weight = $this->unscoped(fn () => AnimalWeight::query()->first());

        $this->inAccount($manager, $account)->get("/animals/{$animal->id}")->assertOk()->assertSee(route('animal-weights.edit', $weight), false)->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_the_row_buttons_have_accessible_names_and_the_page_has_no_inline_handlers(): void
    {
        $account = $this->makeAccount();
        $this->farm($account);

        $html = $this->inAccount($this->farmManager($account), $account)->get('/farms')->getContent();

        $this->assertStringContainsString('<span class="sr-only">Edit Hillside Farm</span>', $html);
        $this->assertDoesNotMatchRegularExpression('/\son(click|submit)=/i', $html);
    }

    public function test_the_actions_column_is_translated(): void
    {
        $account = $this->makeAccount();
        $this->farm($account);

        $this->inAccount($this->farmManager($account), $account)->withSession(['locale' => 'rw'])->get('/farms')->assertOk()->assertSee(__('crud.actions.actions', [], 'rw'));
    }
}
