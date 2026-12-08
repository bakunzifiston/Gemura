# Schema Enhancement Plan (proposals only — nothing here is implemented)

Phase 1 reproduces the production PostgreSQL schema exactly (verified by `SchemaCompatibilityTest`). The items below are **proposed** improvements. Each needs your approval, and several need a data check against production before they are safe.

| # | Proposal | Why | Risk / prerequisite |
|--:|---|---|---|
| 1 | Add `CHECK` constraints for business invariants: non-negative stock and head counts, `debit_amount >= 0 AND credit_amount >= 0`, repayment amount > 0, farrowing counts >= 0 | The database enforces none today; rules live only in application code | Existing data may violate them. Run read-only violation counts on a copy first. Add as `NOT VALID`, then `VALIDATE`. |
| 2 | Add FK `accounting_transactions.farm_id → farms.id` | ERD draws it, SQL lacks it | Business meaning unverified; check for orphans. Decide `SET NULL` vs `RESTRICT`. |
| 3 | Decide on `audit_logs.user_id` FK | ERD draws it, SQL lacks it | Recommended to stay FK-less (preserves history if a user is removed). |
| 4 | Drop plaintext `api_keys.key` (or turn it into an explicit `key_prefix`) | Phase 1 stores only a non-secret public id there, so the column name is misleading | Find every consumer of `api_keys.key` in the original application first. Unique index `api_keys_key_key` and index `api_keys_key_idx` depend on it. |
| 5 | Retire or rename `users.token` | Legacy credential-like column, unused by Laravel, hidden from serialisation | Confirm with the previous system owners what reads it. |
| 6 | Add `users.remember_token` (or keep "remember me" disabled) | Laravel's remember-me needs a column | Currently disabled; no schema change needed unless required. |
| 7 | Login history table (`user_login_events`) | Phase 1 uses `users.last_login*` and `audit_logs` (only the latest login is kept in `users`) | New table, not in ERD |
| 8 | Wallet transaction ledger table | Brief requires traceable wallet changes; `wallets` has only a balance | New table, not in ERD |
| 9 | `deleted_at` soft-delete columns on selected tables | Brief mentions soft deletion | Changes source schema; decide per table |
| 10 | Laravel infrastructure tables (`sessions`, `cache`, `jobs`, `failed_jobs`) | Only needed if you want database-backed sessions/queues. Phase 1 uses file sessions/cache and a sync queue, so none were added | New tables outside the 79 |
| 11 | Replace `users.email` non-unique index with a partial unique index (`WHERE email IS NOT NULL`) | Email login is ambiguous when duplicated | Existing duplicate emails must be resolved first |
| 12 | `updated_at DEFAULT CURRENT_TIMESTAMP` (or triggers) on tables lacking it | Prisma set `updated_at` client-side; non-Laravel writers would fail | Optional hardening |
| 13 | **IMPLEMENTED as ENH-1:** nullable `account_id` on `accounting_transactions` (additive; FK RESTRICT; index). Inventory/payroll-period tables stay shared reference data | Tenant link for the ledger | Declared in `database/reference/schema_enhancements.json`; legacy rows stay unowned until an approved assignment step |
| 14 | **IMPLEMENTED in development as ENH-2 (needs approval before production):** nullable `ownership_basis varchar(30)` on `accounting_transactions` | Records whether a ledger owner is confirmed from another record or only inferred, so reports never present an inferred owner as verified | Additive and nullable; migration `2026_01_02_000200_...`; declared in `schema_enhancements.json` |
