<?php

namespace Tests\Feature\Farm;

use App\Models\Animal;
use App\Models\AnimalWeight;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\BuildsFarmData;
use Tests\TestCase;

/**
 * Gate G9: injection-safe output, rate limits on writes, and constant query counts.
 */
class HardeningTest extends TestCase
{
    use BuildsFarmData;
    use RefreshDatabase;

    public function test_chart_data_is_embedded_safely_and_decodes_to_valid_json_in_both_languages(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $w = $this->createWorld($user, $account);

        foreach (['en', 'rw'] as $locale) {
            $this->inAccount($user, $account)->get("/locale/{$locale}");

            foreach (["/animals/{$w['animals']}", "/poultry/{$w['poultry']}", "/pigs/{$w['pigs']}"] as $url) {
                $html = $this->get($url)->assertOk()->getContent();
                $doc = new DOMDocument;
                @$doc->loadHTML($html);
                $canvas = $doc->getElementsByTagName('canvas')->item(0);

                $this->assertNotNull($canvas, "{$locale} {$url}");
                $config = json_decode($canvas->getAttribute('data-chart'), true);
                $this->assertIsArray($config);
                $this->assertArrayHasKey('data', $config);
            }
        }
    }

    public function test_every_state_changing_account_route_is_rate_limited(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (! array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
                continue;
            }

            $uri = $route->uri();
            $middleware = Route::gatherRouteMiddleware($route);

            if (in_array('account', $middleware, true)) {
                $this->assertNotEmpty(array_filter($middleware, fn ($m) => is_string($m) && str_starts_with($m, 'throttle:')), "{$uri} must be rate limited");
            }
        }
    }

    public function test_writes_are_throttled_per_user(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $this->inAccount($user, $account);

        for ($i = 0; $i < 240; $i++) {
            $this->post('/farms', [])->assertSessionHasErrors();
        }

        $this->post('/farms', [])->assertStatus(429);
    }

    public function test_list_pages_use_a_constant_number_of_queries_regardless_of_row_count(): void
    {
        $account = $this->makeAccount();
        $user = $this->farmManager($account);
        $this->createWorld($user, $account);

        $count = function (string $url) use ($user, $account): int {
            $queries = 0;
            DB::listen(function () use (&$queries) {
                $queries++;
            });
            $this->inAccount($user, $account)->get($url)->assertOk();

            return $queries;
        };

        $small = collect(['/animals', '/animal-weights', '/animal-health', '/poultry', '/flock-records', '/pig-farrowings'])->mapWithKeys(fn ($u) => [$u => $count($u)]);

        foreach (range(1, 20) as $i) {
            $animal = $this->animal($account);
            $this->unscoped(fn () => AnimalWeight::create(['animal_id' => $animal->id, 'weight_kg' => 300, 'recorded_at' => now()]));
        }

        foreach ($small as $url => $before) {
            $this->assertLessThanOrEqual($before + 1, $count($url), "{$url} must not issue more queries as rows grow (N+1)");
        }

        $this->assertSame(21, $this->unscoped(fn () => Animal::query()->count()));
    }
}
