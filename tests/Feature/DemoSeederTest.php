<?php

namespace Tests\Feature;

use App\Authorization\PermissionService;
use App\Models\Breed;
use App\Models\Species;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\BuildsAuthorizationData;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use BuildsAuthorizationData;
    use RefreshDatabase;

    public function test_it_refuses_to_run_outside_the_local_environment(): void
    {
        $this->expectExceptionMessage('local environment');

        (new DemoSeeder)->run();
    }

    public function test_demo_users_can_sign_in_and_see_working_pages_and_it_is_idempotent(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        (new DemoSeeder)->run();
        (new DemoSeeder)->run();

        $this->assertSame(3, User::query()->count());
        $farmer = User::query()->where('email', 'farmer@demo.test')->firstOrFail();
        $this->assertTrue(Hash::check(DemoSeeder::PASSWORD, $farmer->password_hash), 'the documented demo password works');

        $account = $farmer->defaultAccount ?? app(PermissionService::class)->accessibleAccounts($farmer)->first();
        foreach (['/', '/farms', '/animals', '/milk-production', '/milk-sales', '/dashboard', '/reports/milk-production', '/marketplace', '/community'] as $url) {
            $this->inAccount($farmer, $account)->get($url)->assertOk();
        }

        $admin = User::query()->where('email', 'admin@demo.test')->firstOrFail();
        $this->actingAs($admin)->get('/platform/users')->assertOk()->assertSee('farmer@demo.test');
    }

    public function test_it_reuses_the_existing_cattle_species_whatever_the_case_of_its_code(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $real = Species::query()->create(['code' => 'cattle', 'name' => 'Cattle', 'sort_order' => 10]);

        (new DemoSeeder)->run();

        $this->assertSame(1, Species::query()->count(), 'no second Cattle');
        $this->assertSame($real->id, Breed::query()->where('code', 'FRIESIAN')->value('species_id'));
    }
}
