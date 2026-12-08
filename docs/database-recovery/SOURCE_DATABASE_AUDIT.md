# Source database audit

## The file
- `gemura_db_prod_20260523-205341.sql`, a plain-text `pg_dump` of PostgreSQL 16.12, about 16 MB, 82,803 lines, SHA-256 `fa736596df4a21853a027b4c3fd8ecd8adc5f2922ef26bef5396b38eec654c37`.
- It was never opened for writing. A read-only copy was restored into a scratch database (`gemura_recovery_src`) with `psql`; the restore produced **0 errors** and **80 tables** (79 application tables plus the old Prisma bookkeeping table `_prisma_migrations`, 56 rows, which only records the old application's migrations and is not imported).
- It contains `COPY` data blocks, no `INSERT`s, 17 enum types, and only foreign-key constraints with `ON UPDATE CASCADE`, apart from two (`animals.farm_id`, `locations.parent_id`).

## How it was inspected
Every table was counted exactly (`select count(*)`), every column was compared with the application database through `information_schema`, and the business data was profiled with SQL: date ranges, status breakdowns, duplicates, orphans, ledger balance, payroll, loan and stock arithmetic.

## Schema comparison with the application
- 833 columns in the backup, 829 in the application. The only differences: the application has `accounting_transactions.account_id` (the declared additive enhancement ENH-1) and, since the hardening round, `accounting_transactions.ownership_basis` (ENH-2, pending your approval), and Laravel's `migrations` table replaces `_prisma_migrations`. Every other table, column, type and nullability is identical, so no information in the backup lacks a place in the application.
- Referential integrity inside the backup is clean: it is enforced by foreign keys, and the restore loaded without a violation.

## Structure of the data
- **Tenancy.** Every business record hangs off an `accounts` row. People are `users`; `user_accounts` says which user acts in which account and in which role. All 1,444 accounts are of type `tenant`; there is no platform (`admin`) account, so the backup carries no platform administrator.
- **Roles.** 17 roles and 25 permissions with 177 grants. The permissions are the older coarse codes (`view_sales`, `create_collections`, …). The application keeps these and adds finer codes on top.
- **Money.** All amounts are `numeric(15,2)`; sale totals are `quantity × unit_price` (not stored).
- **Ledger.** The ledger has no tenant column. Each transaction records only its creator (`created_by`), and every creator has a default account. That is how ENH-1 was filled.
- **Modules present with history:** milk sales, milk production, accounting, payroll, loans, inventory, marketplace products, MCC profiles, livestock, community feed.
- **Modules present in the schema but empty:** gate deliveries, manifests, milk tests, credit events, orders, order items, audit logs, supplier transfers, regional supervisor districts, user referrals and rewards. They were created for later features.

See `DATABASE_CONTENT_SUMMARY.md` for counts per table and `DATA_QUALITY_REPORT.md` for the findings.
