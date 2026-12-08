# Migration execution report

Executed on 8 December 2026 against the **development** database `gemura_dev`. Nothing was deployed and no production system was touched.

## Safety steps
1. The original SQL file was copied read-only; it was never modified.
2. The existing application database was backed up first: `storage/app/private/backups/gemura_dev_pre_recovery_20261208_105923.dump` (custom format, restorable with `pg_restore`; the folder is git-ignored).
3. The backup was restored into a separate scratch database, `gemura_recovery_src`, and the import read from there.

## What was built
- `app/Services/Recovery/ProductionRecoveryService.php` and the command `php artisan gemura:recovery:import` (`--dry-run`, `--verify`, `--report=`). A read-only database connection `recovery_source` was added to `config/database.php` (`RECOVERY_SOURCE_DATABASE`, default `gemura_recovery_src`).
- How it works: tables are processed in foreign-key order; rows are copied in batches of up to 500 **with their original ids**; one transaction covers everything; rows that already exist (same primary key) are skipped, so repeating the import adds nothing; a record that clashes with an existing one on another unique key (such as a chart-of-accounts code) would be reused and its references redirected (none occurred); a backup column the application lacks stops the import before anything is written; every foreign key is checked before commit, and any violation rolls everything back.
- `tests/Feature/Recovery/ProductionRecoveryTest.php`: 7 tests on a miniature backup in a throw-away schema (original ids, ENH-1 filling, idempotency, dry run, unique-key clash, unknown column, role re-keying, rollback on a broken reference).

## What was done, in order
1. **Dry run** on the real data: 75,988 rows would be inserted, 31 already present, 0 violations; rolled back.
2. **Roles and permissions.** Nine roles and 22 permissions already existed in the development database under the same slug/code (`admin`, `manager`, `supplier`, …) with different ids. They were **re-keyed to the production ids** (their foreign keys cascade), so the production grants and user assignments line up. 8 production roles (`umucunda_a`, `umucunda_b`, `casual_laborer`, `leadership`, `operator`, `regional_supervisor`, `regulator`, `collector`) and 3 permissions (`manage_users`, `view_users`, `view_regional_accounts`) were added. The demo roles were kept.
3. **Import** (committed): **75,988 rows inserted**, 31 already present (the roles/permissions above), 0 remapped, 0 unresolved. 76,019 source rows in total, from the 63 application tables that hold data; the other 16 application tables are empty in the backup.
4. **ENH-1.** All 10,162 ledger transactions got `account_id` = the default account of the user who created them (all 10,162 creators had one). 66 accounts own ledger transactions.
5. **Second run** of the import: 0 inserted, 76,019 already present: it is repeatable.
6. **Memberships.** The existing `gemura:memberships:backfill --apply` created **1,329** `account_memberships` (it skipped 10 assignments: 5 inactive, 5 already present), so recovered users can sign in to their accounts. Total memberships: 1,374.
7. **Role grants.** The existing seeder `RolePermissionGrantSeeder` (additive) added the application's fine-grained permission codes to the production roles, e.g. `system_admin` now holds 49 grants, `manager` 28, `supplier` 9.
8. **Verification** (`--verify`): every source row is present and **every numeric column's total matches** (see the reconciliation report).
9. **Application smoke test** on a clone of the migrated database (`gemura_recovered_test`, since dropped): see the reconciliation report.

## Row counts per table
See `DATABASE_CONTENT_SUMMARY.md` (backup / app before / app after). The only differences between "rows in backup" and "rows added" are: roles (+8 of 17, the other 9 re-keyed), permissions (+3 of 25), `account_memberships` (+1,329 by the backfill in addition to the 40 imported) and `audit_logs` (+5, the application's own audit entries for the import, backfill and seeding).

## Re-running
```
createdb gemura_recovery_src && psql gemura_recovery_src -f gemura_db_prod_20260523-205341.sql
php artisan gemura:recovery:import --dry-run      # rolls back, shows what would happen
php artisan gemura:recovery:import                # imports; safe to repeat
php artisan gemura:recovery:import --verify       # compares counts and numeric totals with the source
php artisan gemura:memberships:backfill --apply   # lets recovered users sign in
php artisan db:seed --class=RolePermissionGrantSeeder
```
For a real production database run the same steps there only after you approve (the connection user needs the privilege to set `session_replication_role`, which the import uses while loading).

---

# Hardening round (8 December 2026, development database)

## A. Ledger ownership (ENH-1 revisited, ENH-2 added)
Migration `2026_01_02_000200_add_ownership_basis_to_accounting_transactions` adds the nullable column `accounting_transactions.ownership_basis` (declared as ENH-2 in `database/reference/schema_enhancements.json`; additive, no data lost; the schema compatibility test still passes). `LedgerOwnershipResolver` confirms the owner from the sale/payroll/loan/inventory record each transaction describes; the importer now fills `account_id` and `ownership_basis` that way, and `gemura:recovery:import --ownership` re-derives them for rows imported earlier (done: 10,162 rows labelled, 492 owners corrected, CSV log written, repeat run changed 0). Result and numbers: `DATA_RECONCILIATION_REPORT.md` §8.

## B. Roles (`gemura:recovery:roles`)
`RoleAssignmentPlanner` reviews every `system_admin` assignment inside a **tenant** account (roles in `admin`-type accounts are platform roles and are never touched). First match wins: recorded ledger entries / payroll runs / loans → `admin`; the account has other active members → `admin`; recorded sales, production, products, animals or farms → `manager`; otherwise the role of the person's kind (customer, supplier/farmer → `supplier`, vet, collector, agent; an MCC owner → `manager`). `system_admin` is never granted. Dry run by default; `--apply` writes the change, the old/new role and the evidence to `storage/app/private/recovery/role_assignment_*.json` and the audit log; `--rollback=<file>` restores.

Executed: 362 assignments → admin 54 (48 finance activity, 6 team owners), manager 47 (19 operations activity, 28 MCC owners without recorded activity), supplier 257, customer 2, veterinary officer 2. Afterwards `user_accounts.role` equals the role slug on every row; no `system_admin` is left in a tenant account; the platform administrator keeps `platform_admin`.

## C. Test and demo records (`config/test_records.php`, `TestRecords`)
Computed, never stored or deleted. Demo seeder accounts/users and "Test…" accounts / `test@…` users **with no activity** are flagged (11 accounts, 4 users). The platform dashboard (accounts, users, new-user chart, recent accounts) leaves them out; business dashboards and reports are per account and were never affected.

## D. Historical sales (`MilkSale::REVIEW_SQL`)
Computed flags (impossible date, same account, paid but not accepted, probable/possible duplicate, placeholder account, no relationship): a *Review* column, a **Needs review** filter and a dashboard alert. Records are untouched. Details: `DATA_QUALITY_REPORT.md` §2.

## E. Importer review (`ProductionRecoveryService`)
| Topic | Before | Now |
|---|---|---|
| Transaction safety | one transaction; FK check before commit | plus **reconciliation inside the transaction** (every source row present, every numeric total equal) before commit; `lock_timeout` 15 s |
| `session_replication_role` | `SET LOCAL` (reverts at the end of the transaction) | unchanged, plus an explicit `SET ... = DEFAULT` in a `finally`; tested after success **and** after a failed import |
| Privilege | failed late if the role could not set it | checked first (superuser required) with a clear message |
| Environment | none | refuses a production environment without `--allow-production` **and** maintenance mode (`php artisan down`) |
| Triggers | silent | lists insert-time triggers that are skipped (none exist today; the two existing triggers are BEFORE UPDATE `updated_at` triggers) |
| Failure handling | rolled back, exception | also logged (`Log::error`), nothing partial can remain |
| Auditability | one audit row | audit row + Laravel log + JSON report (`--report=`) + CSV for ownership + JSON for roles |
| Duplicate prevention | PK check + unique-key reuse | unchanged (tested: repeat run inserts 0; unique clash reuses the existing record and redirects references) |

### What bypassing triggers and constraints means (security and integrity)
The import runs with `session_replication_role = replica`. In PostgreSQL that **switches off all triggers for the session, including the internal triggers that enforce foreign keys and run `ON UPDATE/DELETE CASCADE`**; it does **not** relax `NOT NULL`, `CHECK`, `UNIQUE` or primary-key rules, which stay enforced.
- *Integrity risk*: a row could be loaded that points at a record that does not exist. Mitigation: the importer re-checks **every** foreign key of the whole database inside the same transaction (a join per constraint) and rolls back on any orphan; tests cover a deliberately broken reference.
- *Cascades are off*: they would otherwise fire while rows are re-keyed or replaced. That is why roles and permissions are re-keyed **before** the setting is switched on, while cascades still work.
- *Business triggers do not run*: a future insert-time trigger (an audit or derived-value trigger) would be silently skipped. Today there is none; the importer reports any it finds.
- *Privilege risk*: only a superuser may set the parameter, and a superuser also bypasses every other restriction. Use a one-off maintenance connection for the import, never the application's runtime database user, and remove it afterwards.
- *Scope*: `SET LOCAL` limits the setting to that one transaction on that one session; other sessions are unaffected. Because of that, **writes by the running application during the import could race** with it: in production the application must be in maintenance mode (enforced).
- *Audit*: nothing is hidden: the run is in the audit trail, the application log and the JSON report.

## F. Tests (23 in `tests/Feature/Recovery/`, 16 of them new this round)
`ProductionRecoveryTest` (11: original ids, ownership confirmed/inferred, refresh repeatable, idempotency, dry run, unique-key clash, unknown column, role re-keying, rollback on a broken reference, role setting restored, production guard), `RecoveredAccessTest` (6: role mapping by activity, platform admins untouched, dry run and rollback, resulting permissions, account isolation), `HistoricalRecordsTest` (6: every flag, duplicates vs legacy ids, list filter and dashboard alert, provisional ledger notice, test-record detection, platform statistics). Whole suite: **683 passing**.
