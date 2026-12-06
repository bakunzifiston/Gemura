# Gemura Management Platform — Implementation Status

Last updated: 2026-12-06 · Laravel 13.45 · PHP 8.4 · PostgreSQL 17.10 (dev) · source schema from PG 16.12

## Phase status

| Phase | Status | Detail |
|---|---|---|
| Database analysis | Done | `docs/database/` (6 documents + enhancement plan) |
| 1 Foundation: schema, models, authentication | **Signed off** | below |
| 2 Authorization architecture + farm operations | **Signed off** | `docs/architecture/`, `docs/modules/FARM_OPERATIONS.md` |
| 3 Dairy operations | **Signed off** | `docs/modules/DAIRY_OPERATIONS.md` |
| 4 Finance (ledger, loans, wallets, payroll) | **Signed off** | `docs/modules/FINANCE_OPERATIONS.md` |
| 5A Marketplace & inventory | **Signed off** | `docs/modules/MARKETPLACE_OPERATIONS.md` |
| 5B Community | **Signed off** | `docs/modules/COMMUNITY_OPERATIONS.md` |
| 6A Administration | **Signed off** | `docs/modules/ADMINISTRATION.md` |
| 6B Dashboards, reports, exports | **Signed off** | `docs/modules/REPORTING_AND_ANALYTICS.md` |
| 7 QA, security review, performance, final documentation | **Signed off** | `docs/operations/` |

**UI/UX modernisation (2026-12-06):** shared design system (`resources/css/app.css` tokens + component classes, `resources/views/components/ui/*`), new layout with icon sidebar and user menu, permission-driven role dashboards (`App\Services\Reports\DashboardService`), restyled CRUD/forms/tables/status badges, chart house style. No routes, controllers, permissions or data rules changed.

Gate ledger with evidence per phase: `docs/process/PHASE_GATES.md`. Operations documents: `README.md` → `docs/operations/` (installation, deployment, backup/restore, troubleshooting, security review, API status, testing).

## Release readiness — what is still needed from you
1. **Browser verification** of layout, keyboard and screen-reader behaviour (every phase's residual risk G5); no real-browser check was possible in this environment.
2. **Native-speaker review** of the Kinyarwanda texts.
3. **Decisions** listed in the module docs (U12 supervision access, U15 pig movements, U16 transfers workflow, U17 role grants for vets/casual labour, U19–U24 finance, U25–U29 marketplace, U30–U34 community, U35–U37 administration, U38–U41 reporting). Highlights: classified cash-flow statement needs chart tags (schema enhancement); server-side PDF needs a dependency decision; wallet ledger / joint wallets; legacy ledger rows without an owner.
4. **Production data import** (separate, approved task; excludes `api_keys.key`, `users.token`, reset tokens) and a first-run bootstrap of the platform administrator.
5. An external **penetration test** is recommended (see `docs/operations/SECURITY_REVIEW.md`).

## Phase 1 — what exists

* **Migrations** (`database/migrations/`): 42 enum types, 79 tables in 12 module files, 2 trigger functions + 2 triggers, then all 154 foreign keys, 308 indexes (390 including keys) created separately. Names, types, defaults, `timestamp(3)`, arrays, jsonb and ON UPDATE/ON DELETE rules are preserved.
* **Models** (`app/Models/`, 79) with UUID keys, casts (PHP backed enums in `app/Enums/`, jsonb, `text[]` and `enum[]` casts in `app/Models/Casts/`), `belongsTo` for every FK and inverse `hasMany`. `platform_role_permissions` and `farm_species_focus` are pivots (composite keys).
* **Schema verification**: `php artisan gemura:schema-snapshot` introspects any PostgreSQL schema; `database/reference/schema_manifest.json` was produced from a schema-only restore of the original dump. The test suite requires the Laravel-built schema to be identical to it.
* **Authentication**: sign in by phone (several formats) or e-mail, only `active` users, legacy `$2b$` hashes accepted and never rewritten, throttling, session regeneration, logout, password reset on the existing `password_resets` table (SHA-256 digest of token stored, single use, 60 min), login history in `users.last_login*` and `audit_logs`, EN/RW auth screens.
* **API keys**: `ApiKeyService` (generate once, store SHA-256 only, verify, rotate, revoke) and `php artisan gemura:api-keys:rotate {id}`.

## Phase 2 — authorization architecture

Documents: `docs/architecture/ROLE_AND_PERMISSION_MODEL.md` (includes the `user_accounts.platform_role_id` investigation), `ACCOUNT_ISOLATION.md`, `AUTHORIZATION_FLOW.md`.

Implemented in `app/Authorization`, `app/Policies`, `app/Models/{Concerns,Scopes}`, `app/Http/Middleware/EnsureActiveAccount.php`, `config/permissions.php`:
* `PermissionService` (membership validity + effective permissions, request-scoped memo), `PermissionCatalog` (scopes, aliases, `manage` inheritance), `ActiveAccountContext` (fail-closed default).
* Isolation: global scopes on `Farm`, `Animal`, `PoultryFlock`, `PigBatch`, `PigFarrowing`; child tables scoped through their parent; policies re-check permission **and** same account; `ExistsInActiveAccount` validation rule.
* Platform layer: `can:platform.*` gates, account directory, explicit audited read-only **support access**.
* `RoleAssignmentService` with anti-escalation rules + `POST /account/members/{member}/role`.
* Account selection/switching, default account at login.
* Read-only `/farms`, `/animals`, `/poultry`, `/pigs` endpoints that exist solely as the authorization slice under test.
* `PermissionCatalogSeeder` adds 33 canonical codes to `platform_permissions` (inserts only, grants nothing).
* Bug fixes found by the new tests: model class `PigBatche` → `PigBatch`; the account middleware now runs before route-model binding.

### Phase 2 decisions applied (2026-12-06)
* `<module>.manage` → view/create/edit/delete only; `export`, `approve`, `members.assign_roles` are explicit; financial modules exclude delete.
* `gemura:platform:bootstrap-admin` (one-time, console only) creates the `PLATFORM` admin-type account and the first administrator with the new `platform_admin` role (platform codes only).
* `gemura:memberships:backfill` (dry run by default, idempotent, report + audit) for valid active assignments only.
* `config/role_permissions.php` + `RolePermissionGrantSeeder`: explicit least-privilege grants, additive; `DatabaseSeeder` now runs the catalogue and grant seeders.
* Support sessions are time-limited (default 30 min, 5–60), reason mandatory, read-only, audited incl. expiry.

## Phase gates
Process and ledger: `docs/process/PHASE_GATES.md`. All phases are signed off, with one recorded residual risk carried since Phase 2: no visual/responsive verification in a real browser. The project's only schema enhancement is ENH-1 (additive nullable `accounting_transactions.account_id`), guarded by a machine-checked declaration.

## Tests

`php artisan test` → **526 passed** (Phase 1 + authorization: 147; Phase 2 farm operations: 163; Phase 3 dairy operations: 81; Phase 4 finance: 56; Phase 5A marketplace & inventory: 23; Phase 5B community: 22; Phase 6A administration: 14; Phase 6B reporting: 14; Phase 7 guards: 3).

## Differences from the original PostgreSQL schema

None in structure (identical normalised snapshot). Differences in environment: PostgreSQL 17 instead of 16; no `_prisma_migrations`; Laravel's own `migrations` table exists in addition. Session, cache and queue use file/sync drivers so no extra tables were created.

## Technical decisions

* No Laravel `sessions`/`cache`/`jobs` tables (would be tables outside the ERD).
* `users.token` is treated as a legacy credential: hidden, never used (so "remember me" is off).
* `api_keys.key` is kept (NOT NULL, unique) but holds only a non-secret public id.
* Mass assignment: secrets (`password_hash`, `token`, `key`, `key_hash`) are excluded from `$fillable`; other columns are fillable for now and will be tightened per module with Form Requests.
* `api_keys.key` stays in the schema (decision 2026-12-06); it holds only a non-secret public id.
* Laravel Boost 2.11 installed as a **dev-only** dependency (`require-dev`; compatible with Laravel 13.45 / PHP 8.4). `boost:install --guidelines` regenerated `CLAUDE.md`/`AGENTS.md` and added `boost.json`. MCP server and skills were not installed.
* Kinyarwanda: full validation, passwords and pagination files added; auth strings reviewed and aligned with common Rwandan terminology ("ijambo ry'ibanga", "imeyili", "telefoni"). `LocalizationTest` fails if any English key or placeholder is missing in Kinyarwanda.

## Known limitations / outstanding decisions

1. Kinyarwanda was written without a native-speaker proofreader; a review pass is still advisable before release (validation messages use the neutral form "Umwanya wa :attribute …" to avoid noun-class agreement errors).
2. Who/what consumes `api_keys.key` in the original application is unknown; the column is kept regardless.
3. Meaning of `users.token`, `users.referred_by`/`onboarded_by` (integers, not FKs) is undocumented.
4. Account-level vs platform role semantics (`user_accounts.role/permissions/platform_role_id` vs `account_memberships`) must be decided before the permission service.
5. E-mail is not unique, so e-mail sign-in is refused when two active users share an address (phone sign-in always works).
6. Phone matching tries the common Rwandan forms (`250…`, `0…`, `+250…`, 9-digit); other formats must match exactly.
7. No production data has been imported; an importer (excluding `api_keys.key`, `users.token`, existing reset tokens) is a separate, not-yet-built task.
