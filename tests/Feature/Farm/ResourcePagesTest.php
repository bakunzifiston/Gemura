<?php

namespace Tests\Feature\Farm;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * Gate G5/G8: every page of every resource renders, validates and persists.
 * The N+1 guard (preventLazyLoading) is active, so any lazy load fails these tests.
 */
class ResourcePagesTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function accountSlugs(): array
    {
        return array_combine(self::ACCOUNT_SLUGS, array_map(fn ($s) => [$s], self::ACCOUNT_SLUGS));
    }

    #[DataProvider('accountSlugs')]
    public function test_full_crud_cycle_through_the_user_interface(string $slug): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $w = $this->createWorld($user, $account);

        $this->inAccount($user, $account);

        $index = $this->get("/{$slug}")->assertOk();
        $index->assertSee(__("resources.{$slug}.title"));
        $this->assertStringNotContainsString('Nothing here yet', $index->getContent(), 'the created record is listed');

        $this->get("/{$slug}/create")->assertOk()->assertSee(__('crud.actions.save'));
        $this->get("/{$slug}/{$w[$slug]}")->assertOk();
        $this->get("/{$slug}/{$w[$slug]}/edit")->assertOk();

        $this->put("/{$slug}/{$w[$slug]}", $this->payload($slug, $w))->assertSessionHasNoErrors()->assertRedirect("/{$slug}/{$w[$slug]}");

        $this->assertSame(1, AuditLog::query()->where('action', "{$slug}.created")->count());
        $this->assertSame(1, AuditLog::query()->where('action', "{$slug}.updated")->count());
    }

    #[DataProvider('accountSlugs')]
    public function test_json_clients_get_paginated_lists_and_single_records(string $slug): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $w = $this->createWorld($user, $account);

        $this->inAccount($user, $account)->getJson("/{$slug}")->assertOk()->assertJsonPath('data.0.id', $w[$slug])->assertJsonStructure(['data', 'current_page', 'total']);
        $this->getJson("/{$slug}/{$w[$slug]}")->assertOk()->assertJsonPath('id', $w[$slug]);
    }

    #[DataProvider('accountSlugs')]
    public function test_invalid_input_is_rejected_with_field_errors_and_nothing_is_saved(string $slug): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $this->inAccount($user, $account);

        $response = $this->post("/{$slug}", ['unexpected' => 'x']);

        $response->assertSessionHasErrors();
        $this->assertSame(0, AuditLog::query()->where('action', "{$slug}.created")->count());
        $this->post("/{$slug}", ['unexpected' => 'x'], ['Accept' => 'application/json'])->assertUnprocessable();
    }

    public function test_unknown_and_malformed_ids_are_not_found(): void
    {
        $account = $this->makeAccount();
        $this->inAccount($this->farmManager($account), $account);

        foreach (self::ACCOUNT_SLUGS as $slug) {
            $this->get("/{$slug}/00000000-0000-0000-0000-000000000000")->assertNotFound();
            $this->get("/{$slug}/not-a-uuid")->assertNotFound();
        }
    }

    public function test_search_and_filters_narrow_the_list_and_ignore_hostile_input(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $this->inAccount($user, $account);
        $this->post('/farms', ['name' => 'Alpha Farm', 'status' => 'active'])->assertRedirect();
        $this->post('/farms', ['name' => 'Beta Farm', 'status' => 'inactive'])->assertRedirect();

        $this->getJson('/farms?q=alpha')->assertJsonCount(1, 'data');
        $this->getJson('/farms?filter[status]=inactive')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Beta Farm');
        $this->getJson('/farms?filter[status]=bogus')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/farms?q=%25')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/farms?q=' OR 1=1 --")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/farms?sort=name&dir=asc')->assertOk()->assertJsonPath('data.0.name', 'Alpha Farm');
        $this->getJson('/farms?sort=password;drop')->assertOk();
    }

    public function test_html_escapes_user_supplied_text(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $this->inAccount($user, $account)->post('/farms', ['name' => '<script>alert(1)</script>', 'status' => 'active'])->assertRedirect();

        $this->get('/farms')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_empty_state_and_pagination_render(): void
    {
        $account = $this->makeAccount();
        $this->inAccount($this->farmManager($account), $account)->get('/farms')->assertSee('Nothing here yet');

        foreach (range(1, 30) as $i) {
            $this->post('/farms', ['name' => "Farm {$i}", 'status' => 'active']);
        }

        $this->get('/farms')->assertOk()->assertSee('Next');
        $this->getJson('/farms?page=2')->assertJsonCount(5, 'data');
    }

    public function test_pages_render_in_kinyarwanda(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $this->inAccount($user, $account)->get('/locale/rw');

        $this->get('/farms')->assertOk()->assertSee('Inzuri')->assertDontSee('Nothing here yet');
        $this->get('/farms/create')->assertOk()->assertSee('Izina');
    }

    public function test_overview_shows_only_the_modules_the_user_may_see(): void
    {
        $account = $this->makeAccount();
        $this->seedLivestock($account);
        $user = $this->memberOf($account, ['farms.view', 'poultry.view']);

        $this->inAccount($user, $account)->get('/')->assertOk()
            ->assertSee(__('home.kpi.farms'))->assertSee(__('home.kpi.poultry'))
            ->assertDontSee(__('home.kpi.animals'))->assertDontSee(__('home.kpi.pigs'));
    }

    public function test_overview_without_an_active_account_explains_what_to_do(): void
    {
        $this->actingAs($this->makeUser())->get('/')->assertOk()->assertSee(__('home.no_modules'));
    }
}
