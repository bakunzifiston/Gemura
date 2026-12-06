# Database Migration Plan (Laravel on PostgreSQL)

Sources: `Gemura ERD.svg` and the schema section of `gemura_db_prod_20260523-205341.sql` (PostgreSQL 16.12 dump). Only schema was analysed; no row data is reproduced in these documents (only per-table row counts).

This is a **plan only**; nothing has been created or run. The project is currently a stock Laravel 13 skeleton configured for SQLite, with the default `users` / `cache` / `jobs` migrations, which **conflict** with the Gemura `users` table.

## 1. Principles
* SQL dump is authoritative for types, nullability, defaults and constraints; ERD is used for the diagram only.
* Keep existing names, UUID keys, enums and `timestamp(3)`. No renames, no dropped columns.
* The original database is never touched; Laravel builds a **new** database (`gemura_laravel`) and data, if imported, goes through a separate reviewed script.
* Needed deviations are listed in §6 and require approval.

## 2. Prerequisites / decisions
1. Switch `.env` from SQLite to PostgreSQL 16 and install `pdo_pgsql`.
2. Remove or rewrite Laravel's default `users` migration (Gemura `users` has no `name`, `remember_token`, `email_verified_at`). Laravel's `cache`, `jobs`, `sessions` tables are infrastructure and are **not** part of the 80 tables (use separate, clearly named migrations if kept).
3. Resolve ambiguities in DATABASE_ANALYSIS.md §5, esp. the plaintext `api_keys.key`, the 3 SQL-only tables, and whether authentication will use `users.password_hash` (custom `getAuthPassword()`) – recommended.

## 3. Technique
* One migration per table (or per module for small tables) using `Schema::create` with `$table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'))`, `timestamp(..., 3)`, `decimal(p,s)`.
* Enums created first by raw `CREATE TYPE`, columns added with raw `ALTER TABLE … ADD COLUMN` (or `DB::statement`) because the schema builder cannot reference custom types. The same applies to `text[]` and enum arrays.
* Composite and partial indexes, unique indexes and triggers via `DB::statement`.
* Foreign keys added in a **separate later migration set** after all tables exist (needed because of cycles).
* Models: `HasUuids` trait with `$incrementing=false`, explicit `$keyType`, `$table`, `$timestamps` handling (`updated_at` has no default in DB), casts for jsonb/arrays/enums (PHP backed enums).

## 4. Order
Layer = longest FK path from a table with no outgoing FKs. Tables inside a cycle must have their cyclic FKs deferred to the FK phase.

| Layer | Tables |
|--:|---|
| 0 | _prisma_migrations; accounting_transactions; audit_logs; categories; chart_of_accounts; inventory_item_categories; locations; milk_rejection_reasons; payroll_periods; platform_permissions; platform_roles; species |
| 1 | accounting_transaction_entries; accounts + users; breeds; inventory_items; platform_role_permissions |
| 2 | account_memberships; api_keys; charges; farms; feed_posts; feed_stories; loans; mcc_cooling_tank_profiles; mcc_facility_snapshots; mcc_gate_deliveries; mcc_onboarding_submissions; mcc_operational_profiles; mcc_staff_shifts; notifications; orders; password_resets; payroll_runs; payroll_suppliers; products; regional_supervisor_districts; supplier_milk_onboardings; suppliers_customers; user_accounts; user_onboardings; user_points; user_referrals; user_relationships; user_rewards; wallets |
| 3 | animals; charge_suppliers; farm_species_focus; feed_comments; feed_interactions; feed_post_categories; inventory_movements; inventory_sales; loan_repayments; mcc_milk_manifests; order_items; payroll_payslips; pig_batches; poultry_flocks; product_categories; product_images; user_bookmarks |
| 4 | animal_breeding; animal_calving; animal_health; animal_weights; charge_applications; flock_daily_records; flock_movements; mcc_manifest_lines; milk_productions; payroll_deductions; pig_batch_weights; pig_farrowings |
| 5 | mcc_milk_test_results; milk_sales |
| 6 | mcc_credit_events; supplier_transfers |

**Cycles that need deferred FKs:**

* accounts, users

**Self references (add FK after table creation):** accounts, animals, chart_of_accounts, feed_comments, locations, users.

## 5. Suggested migration batches
1. `000_enums` – 42 `CREATE TYPE`.
2. `010_functions_triggers` – 2 functions, 2 triggers (after their tables).
3. Tables by module in the order of DATABASE_MODULE_MAPPING.md, without FKs: identity → geography → farms/species → milk/MCC → marketplace → social/wallets → accounting → payroll → inventory → loans → poultry/pigs.
4. `900_foreign_keys` – all 154 FKs with the original ON UPDATE/ON DELETE rules (mostly `ON UPDATE CASCADE`).
5. `910_indexes` – 308 indexes (names preserved).
6. `920_verification` (test, not migration) – compares `information_schema` of the Laravel DB with the SQL-derived inventory (tables, columns, types, nullability, defaults, FKs, indexes).

## 6. Potential deviations (all need sign-off)
* Add DB-level CHECK constraints for business rules (balanced journals, non-negative stock/head counts, repayment ≤ balance). Schema today has none; enforcement will otherwise live in services/transactions.
* Add the missing FK on `accounting_transactions.farm_id` (data check first).
* Add tables for Laravel infrastructure (sessions, cache, jobs, failed_jobs, password reset handled by `password_resets`).
* Add login history and wallet transaction ledger tables if the brief's features are required – not in the ERD, so **not** created without approval.
* Drop plaintext `api_keys.key` on import.

## 7. Data import (optional, separate)
Import in layer order with FK checks deferred; exclude `_prisma_migrations`; scrub or regenerate secrets; never load production data into the dev/test database or repository. Row counts total {sum(rc.values())}.

## 8. Risks
* Laravel `timestamp()` defaults to precision 0 → must pass 3.
* `updated_at NOT NULL` without default: bulk inserts need explicit values.
* Mixed-case enum names require quoting everywhere.
* Eloquent cannot natively read PG arrays/enum arrays without custom casts.
* Tables of 10k–20k rows (`accounting_transaction_entries`, `locations`) need chunked import.

## 9. Next step (after your review)
Confirm §2 decisions and §6 deviations, then Phase 1 of the build brief: PostgreSQL setup, enums, migrations in the order above, models, and the schema-verification test.

---

## 10. Decisions received after review (2026-12-06)

| Decision | Outcome |
|---|---|
| Database engine | PostgreSQL. PG 16 is not installed locally; **PG 17.10 (Homebrew, port 5434)** is used with the dedicated databases `gemura_dev`, `gemura_test`, `gemura_reference`. Production runs 16.12; no 17-only features are used. |
| Authentication | Uses `users.password_hash`; all 1,376 existing hashes are bcrypt cost 10 (`$2b$` ×1,067, `$2y$` ×309). |
| Extra business tables | `supplier_transfers` and `supplier_milk_onboardings` are included. `_prisma_migrations` is excluded. Total: **79 tables**. |
| Schema changes | None. No CHECK constraints, no new FK. Proposals are in `SCHEMA_ENHANCEMENT_PLAN.md`. |
| Plaintext API keys | Not imported or retained. Secure generation/verification/rotation implemented. |
