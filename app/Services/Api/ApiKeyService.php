<?php

namespace App\Services\Api;

use App\Models\ApiKey;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Secure API key lifecycle on top of the existing `api_keys` table.
 *
 * A key looks like  gmr_<8-char public id>.<40-char secret>.
 *
 *  - `api_keys.key`      stores only the public id ("gmr_ab12cd34"). The column is
 *                        NOT NULL + UNIQUE in the source schema, but never holds a secret.
 *  - `api_keys.key_hash` stores SHA-256 of the full key (high-entropy token, so a fast
 *                        hash is appropriate and allows indexed lookup).
 *  - The full key is returned exactly once, at creation / rotation, and cannot be recovered.
 */
class ApiKeyService
{
    public const PREFIX = 'gmr_';

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  list<string>  $scopes
     * @return array{0: ApiKey, 1: string} the stored record and the one-time plain key
     */
    public function generate(?string $accountId, ?User $creator, string $name, array $scopes = [], ?int $rateLimit = null, ?CarbonInterface $expiresAt = null, ?string $description = null): array
    {
        return DB::transaction(function () use ($accountId, $creator, $name, $scopes, $rateLimit, $expiresAt, $description) {
            $publicId = self::PREFIX.Str::lower(Str::random(8));
            $plain = $publicId.'.'.Str::random(40);

            $key = (new ApiKey)->forceFill([
                'key' => $publicId,
                'key_hash' => self::digest($plain),
                'name' => $name,
                'description' => $description,
                'account_id' => $accountId,
                'created_by_user_id' => $creator?->getKey(),
                'scopes' => array_values(array_unique($scopes)),
                'expires_at' => $expiresAt,
                'is_active' => true,
            ]);

            if ($rateLimit !== null) {
                $key->rate_limit = $rateLimit;
            }

            $key->save();
            $this->audit->record('api_key_created', 'api_key', (string) $key->getKey(), $creator, ['name' => $name, 'scopes' => $key->scopes]);

            return [$key->refresh(), $plain];
        });
    }

    /**
     * Returns the active, unexpired key matching the presented value, or null.
     * Usage counters are updated on success.
     */
    public function verify(string $presented): ?ApiKey
    {
        $presented = trim($presented);

        if (! preg_match('/^'.self::PREFIX.'[a-z0-9]{8}\.[A-Za-z0-9]{40}$/', $presented)) {
            return null;
        }

        $publicId = explode('.', $presented, 2)[0];
        $key = ApiKey::query()->where('key', $publicId)->first();

        if ($key === null || $key->key_hash === null || ! hash_equals($key->key_hash, self::digest($presented))) {
            return null;
        }

        if (! $key->is_active || ($key->expires_at !== null && $key->expires_at->isPast())) {
            return null;
        }

        ApiKey::query()->whereKey($key->getKey())->update([
            'last_used_at' => now(),
            'request_count' => DB::raw('request_count + 1'),
        ]);

        return $key->refresh();
    }

    /**
     * Rotation / reissue: creates a replacement with the same settings and
     * deactivates the old key in one transaction. Also the path for legacy
     * integrations whose plaintext keys were deliberately not carried over.
     *
     * @return array{0: ApiKey, 1: string}
     */
    public function rotate(ApiKey $old, ?User $actor = null): array
    {
        return DB::transaction(function () use ($old, $actor) {
            [$new, $plain] = $this->generate(
                $old->account_id,
                $actor ?? $old->createdByUser,
                (string) ($old->name ?? 'API key'),
                $old->scopes ?? [],
                $old->rate_limit,
                $old->expires_at,
                $old->description,
            );

            $old->forceFill(['is_active' => false])->save();
            $this->audit->record('api_key_rotated', 'api_key', (string) $old->getKey(), $actor, ['replaced_by' => $new->getKey()]);

            return [$new, $plain];
        });
    }

    public function revoke(ApiKey $key, ?User $actor = null): void
    {
        $key->forceFill(['is_active' => false])->save();
        $this->audit->record('api_key_revoked', 'api_key', (string) $key->getKey(), $actor);
    }

    public static function digest(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
