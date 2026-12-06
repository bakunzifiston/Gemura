<?php

namespace Tests\Feature\Auth;

use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Services\Api\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsGemuraData;
use Tests\TestCase;

class ApiKeyServiceTest extends TestCase
{
    use BuildsGemuraData;
    use RefreshDatabase;

    private ApiKeyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ApiKeyService::class);
    }

    public function test_generated_key_is_shown_once_and_only_its_hash_is_stored(): void
    {
        $account = $this->makeAccount();
        [$key, $plain] = $this->service->generate($account->id, $this->makeUser(), 'ERP', ['milk:read'], 500);

        $this->assertMatchesRegularExpression('/^gmr_[a-z0-9]{8}\.[A-Za-z0-9]{40}$/', $plain);

        $row = DB::table('api_keys')->where('id', $key->id)->first();
        $this->assertSame(hash('sha256', $plain), $row->key_hash);
        $this->assertStringNotContainsString(explode('.', $plain)[1], json_encode($row), 'the secret part is stored nowhere');
        $this->assertSame(explode('.', $plain)[0], $row->key, 'api_keys.key holds only the public id');
        $this->assertSame(500, $row->rate_limit);
        $this->assertSame(['milk:read'], $key->scopes);
        $this->assertArrayNotHasKey('key_hash', $key->toArray());
    }

    public function test_verification_accepts_the_valid_key_and_tracks_usage(): void
    {
        [$key, $plain] = $this->service->generate(null, null, 'ERP');

        $this->assertTrue($this->service->verify($plain)->is($key));
        $this->service->verify($plain);

        $key->refresh();
        $this->assertSame(2, $key->request_count);
        $this->assertNotNull($key->last_used_at);
    }

    public function test_verification_rejects_tampered_unknown_disabled_and_expired_keys(): void
    {
        [$key, $plain] = $this->service->generate(null, null, 'ERP');
        [$id] = explode('.', $plain);

        $this->assertNull($this->service->verify($id.'.'.str_repeat('a', 40)));
        $this->assertNull($this->service->verify('gmr_zzzzzzzz.'.str_repeat('a', 40)));
        $this->assertNull($this->service->verify('garbage'));
        $this->assertNull($this->service->verify(''));
        $this->assertNull($this->service->verify($id), 'public id alone is not a credential');

        $key->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->assertNull($this->service->verify($plain));

        $key->forceFill(['expires_at' => null, 'is_active' => false])->save();
        $this->assertNull($this->service->verify($plain));
    }

    public function test_legacy_key_rows_without_a_hash_can_never_authenticate(): void
    {
        (new ApiKey)->forceFill(['key' => 'gmr_legacy01', 'key_hash' => null])->save();

        $this->assertNull($this->service->verify('gmr_legacy01.'.str_repeat('a', 40)));
    }

    public function test_rotation_issues_a_replacement_and_deactivates_the_old_key(): void
    {
        $account = $this->makeAccount();
        [$old, $oldPlain] = $this->service->generate($account->id, null, 'ERP', ['a', 'b'], 250);

        [$new, $newPlain] = $this->service->rotate($old);

        $this->assertNotSame($oldPlain, $newPlain);
        $this->assertNull($this->service->verify($oldPlain));
        $this->assertTrue($this->service->verify($newPlain)->is($new));
        $this->assertSame(['a', 'b'], $new->scopes);
        $this->assertSame(250, $new->rate_limit);
        $this->assertSame($account->id, $new->account_id);
        $this->assertFalse($old->refresh()->is_active);
    }

    public function test_rotate_command_prints_the_new_key_once_and_audit_log_never_contains_secrets(): void
    {
        [$old] = $this->service->generate(null, null, 'ERP');

        $this->artisan('gemura:api-keys:rotate', ['id' => $old->id])
            ->expectsOutputToContain('deactivated')
            ->assertSuccessful();

        $this->artisan('gemura:api-keys:rotate', ['id' => 'no-such-id'])->assertFailed();

        foreach (AuditLog::all() as $log) {
            $this->assertStringNotContainsString('gmr_', json_encode($log->changes) ?: '');
        }
        $this->assertSame(1, AuditLog::query()->where('action', 'api_key_rotated')->count());
    }
}
