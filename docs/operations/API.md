# API status

**There is no public HTTP/JSON API in this release.** The platform is a server-rendered web application; the only JSON endpoints are internal (`GET /platform/accounts` for platform staff with `Accept: application/json`, member role update, support-session start/stop). They use the web session and CSRF protection, not API keys.

## What exists for a future API
The `api_keys` table (kept in the schema as approved) is managed by `App\Services\Api\ApiKeyService`:
- `generate()` creates a key; the secret is shown **once** and only its hash is stored. `api_keys.key` is a non-secret public identifier.
- `verify()` checks a presented key (constant-time hash comparison, expiry, active flag).
- `rotate()` issues a replacement and deactivates the old key; `revoke()` deactivates.
- Console: `php artisan gemura:api-keys:rotate`.
All operations are audited. No route accepts API keys yet; building one needs decisions on scopes, versioning and rate limits (Eloquent API Resources and `/api/v1` are the intended conventions) and is outside the signed-off phases.
