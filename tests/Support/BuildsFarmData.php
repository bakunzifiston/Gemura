<?php

namespace Tests\Support;

use App\Models\Account;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\Species;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Valid payloads and ready-made worlds for the farm modules (synthetic data only).
 */
trait BuildsFarmData
{
    use BuildsAuthorizationData;

    /** Slugs of account-owned resources in dependency order (parents first). */
    protected const ACCOUNT_SLUGS = [
        'farms', 'animals', 'animal-weights', 'animal-health', 'animal-breeding', 'animal-calving',
        'poultry', 'flock-records', 'flock-movements', 'pigs', 'pig-weights', 'pig-farrowings',
    ];

    protected const MODULE_OF = [
        'farms' => 'farms', 'animals' => 'animals', 'animal-weights' => 'animals', 'animal-health' => 'animals',
        'animal-breeding' => 'animals', 'animal-calving' => 'animals', 'poultry' => 'poultry', 'flock-records' => 'poultry',
        'flock-movements' => 'poultry', 'pigs' => 'pigs', 'pig-weights' => 'pigs', 'pig-farrowings' => 'pigs',
    ];

    protected function reference(): array
    {
        $species = Species::query()->firstOrCreate(['code' => 'CATTLE'], ['name' => 'Cattle']);
        $breed = Breed::query()->firstOrCreate(['code' => 'FRIESIAN'], ['name' => 'Friesian', 'species_id' => $species->id]);

        return [$species, $breed];
    }

    /**
     * A user who may do everything in the four livestock modules of the account.
     */
    protected function farmManager(Account $account): User
    {
        return $this->memberOf($account, ['farms.manage', 'animals.manage', 'poultry.manage', 'pigs.manage', 'farms.export', 'animals.export'], 'farm-manager');
    }

    /**
     * Ids of the parents a payload may reference.
     *
     * @return array<string, string>
     */
    protected function ids(string $accountId, ?User $creator = null): array
    {
        return [];
    }

    /**
     * Valid payload for each account resource. $w holds ids created earlier in the same world.
     *
     * @param  array<string, string>  $w
     * @return array<string, mixed>
     */
    protected function payload(string $slug, array $w = []): array
    {
        return match ($slug) {
            'farms' => ['name' => 'Hillside Farm', 'status' => 'active', 'location' => 'Nyagatare'],
            'animals' => ['species_id' => $w['species'] ?? null, 'breed_id' => $w['breed'] ?? null, 'gender' => 'female', 'date_of_birth' => '2022-01-01', 'source' => 'purchased', 'status' => 'active', 'name' => 'Daisy'],
            'animal-weights' => ['animal_id' => $w['animals'] ?? null, 'weight_kg' => '400.50', 'recorded_at' => '2026-03-01T08:00'],
            'animal-health' => ['animal_id' => $w['animals'] ?? null, 'event_type' => 'vaccination', 'event_date' => '2026-03-01T08:00', 'description' => 'Annual vaccination', 'next_due_date' => '2027-03-01T08:00'],
            'animal-breeding' => ['animal_id' => $w['animals'] ?? null, 'breeding_date' => '2026-01-10', 'method' => 'artificial_insemination', 'semen_code' => 'SC-001'],
            'animal-calving' => ['mother_id' => $w['animals'] ?? null, 'calving_date' => '2026-02-01', 'outcome' => 'live'],
            'poultry' => ['name' => 'Layers A', 'started_at' => '2026-01-01', 'opening_head_count' => 100, 'status' => 'active'],
            'flock-records' => ['flock_id' => $w['poultry'] ?? null, 'record_date' => '2026-01-05', 'eggs_collected' => 80, 'mortality_count' => 1],
            'flock-movements' => ['flock_id' => $w['poultry'] ?? null, 'movement_date' => '2026-01-06', 'type' => 'sale', 'quantity' => 10],
            'pigs' => ['name' => 'Batch 1', 'started_at' => '2026-01-01', 'opening_head_count' => 20, 'status' => 'active'],
            'pig-weights' => ['batch_id' => $w['pigs'] ?? null, 'weighed_date' => '2026-01-15', 'avg_weight_kg' => '45.00', 'animals_weighed' => 10],
            'pig-farrowings' => ['farrowing_date' => '2026-01-20', 'live_born' => 10, 'stillborn' => 1, 'mummified' => 0],
            'species' => ['code' => 'goat', 'name' => 'Goat', 'sort_order' => 5],
            'breeds' => ['species_id' => $w['species'] ?? null, 'code' => 'alpine', 'name' => 'Alpine'],
        };
    }

    /**
     * Creates one record of every account resource through the HTTP layer, as the given user.
     *
     * @return array<string, string> slug => id (plus 'species' and 'breed')
     */
    protected function createWorld(User $user, Account $account): array
    {
        [$species, $breed] = $this->unscoped(fn () => $this->reference());
        $w = ['species' => $species->id, 'breed' => $breed->id];

        foreach (self::ACCOUNT_SLUGS as $slug) {
            $response = $this->inAccount($user, $account)->post("/{$slug}", $this->payload($slug, $w));
            $response->assertSessionHasNoErrors();
            $response->assertRedirect();
            $w[$slug] = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
        }

        return $w;
    }

    protected function platformUser(array $codes = ['platform.reference_data.manage']): User
    {
        $platform = $this->makeAccount(['type' => 'admin', 'name' => 'Platform '.Str::random(4)]);
        $user = $this->makeUser();
        $this->enroll($user, $platform, $this->makeRole('platform-admin', $codes));

        return $user;
    }

    /**
     * Creates an animal directly (bypassing the UI); adult female cattle unless overridden.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function animal(Account $account, array $overrides = []): Animal
    {
        return $this->unscoped(function () use ($account, $overrides) {
            [$species, $breed] = $this->reference();

            return Animal::create(array_merge([
                'account_id' => $account->id, 'species_id' => $species->id, 'breed_id' => $breed->id,
                'tag_number' => 'T-'.Str::upper(Str::random(6)),
                'gender' => 'female', 'source' => 'purchased', 'date_of_birth' => '2022-01-01', 'status' => 'active',
            ], $overrides));
        });
    }

    protected function postAs(User $user, Account $account, string $slug, array $payload, array $headers = [])
    {
        return $this->inAccount($user, $account)->post("/{$slug}", $payload, $headers);
    }
}
