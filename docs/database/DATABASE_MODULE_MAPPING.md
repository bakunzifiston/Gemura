# Database Module Mapping

Sources: `Gemura ERD.svg` and the schema section of `gemura_db_prod_20260523-205341.sql` (PostgreSQL 16.12 dump). Only schema was analysed; no row data is reproduced in these documents (only per-table row counts).

Modules follow the grouping in the project brief, validated against actual foreign keys. The three SQL-only tables were assigned by their columns and FKs; those assignments are **inferred** and flagged.


## 1 Identity, access & organisation

**Tables (8):** `account_memberships`, `accounts`, `platform_permissions`, `platform_role_permissions`, `platform_roles`, `suppliers_customers`, `user_accounts`, `users`

Depends on: 9 Geography & supervision (2)

Used by: 10 Farms & cattle (3), 11 Poultry (1), 12 Pigs (2), 2 Milk collection & MCC (24), 3 Marketplace & products (2), 4 Wallet, social & engagement (17), 6 Payroll & supplier payments (6), 7 Inventory (3), 8 Loans (2), 9 Geography & supervision (1)

Rows in dump: 5606

## 2 Milk collection & MCC

**Tables (15):** `mcc_cooling_tank_profiles`, `mcc_credit_events`, `mcc_facility_snapshots`, `mcc_gate_deliveries`, `mcc_manifest_lines`, `mcc_milk_manifests`, `mcc_milk_test_results`, `mcc_onboarding_submissions`, `mcc_operational_profiles`, `mcc_staff_shifts`, `milk_productions`, `milk_rejection_reasons`, `milk_sales`, `supplier_milk_onboardings`, `supplier_transfers`

Depends on: 1 Identity, access & organisation (24), 10 Farms & cattle (3)

Used by: none

Rows in dump: 15408

## 3 Marketplace & products

**Tables (6):** `categories`, `order_items`, `orders`, `product_categories`, `product_images`, `products`

Depends on: 1 Identity, access & organisation (2), 7 Inventory (1)

Used by: 4 Wallet, social & engagement (1), 7 Inventory (3)

Rows in dump: 124

## 4 Wallet, social & engagement

**Tables (15):** `api_keys`, `feed_comments`, `feed_interactions`, `feed_post_categories`, `feed_posts`, `feed_stories`, `notifications`, `password_resets`, `user_bookmarks`, `user_onboardings`, `user_points`, `user_referrals`, `user_relationships`, `user_rewards`, `wallets`

Depends on: 1 Identity, access & organisation (17), 3 Marketplace & products (1)

Used by: none

Rows in dump: 1418

## 5 Accounting & audit

**Tables (4):** `accounting_transaction_entries`, `accounting_transactions`, `audit_logs`, `chart_of_accounts`

Depends on: none

Used by: none

Rows in dump: 30958

## 6 Payroll & supplier payments

**Tables (8):** `charge_applications`, `charge_suppliers`, `charges`, `payroll_deductions`, `payroll_payslips`, `payroll_periods`, `payroll_runs`, `payroll_suppliers`

Depends on: 1 Identity, access & organisation (6), 7 Inventory (1), 8 Loans (1)

Used by: none

Rows in dump: 4593

## 7 Inventory

**Tables (4):** `inventory_item_categories`, `inventory_items`, `inventory_movements`, `inventory_sales`

Depends on: 1 Identity, access & organisation (3), 3 Marketplace & products (3)

Used by: 3 Marketplace & products (1), 6 Payroll & supplier payments (1)

Rows in dump: 148

## 8 Loans

**Tables (2):** `loan_repayments`, `loans`

Depends on: 1 Identity, access & organisation (2)

Used by: 6 Payroll & supplier payments (1)

Rows in dump: 157

## 9 Geography & supervision

**Tables (2):** `locations`, `regional_supervisor_districts`

Depends on: 1 Identity, access & organisation (1)

Used by: 1 Identity, access & organisation (2), 10 Farms & cattle (1)

Rows in dump: 17437

## 10 Farms & cattle

**Tables (9):** `animal_breeding`, `animal_calving`, `animal_health`, `animal_weights`, `animals`, `breeds`, `farm_species_focus`, `farms`, `species`

Depends on: 1 Identity, access & organisation (3), 9 Geography & supervision (1)

Used by: 11 Poultry (2), 12 Pigs (4), 2 Milk collection & MCC (3)

Rows in dump: 164

## 11 Poultry

**Tables (3):** `flock_daily_records`, `flock_movements`, `poultry_flocks`

Depends on: 1 Identity, access & organisation (1), 10 Farms & cattle (2)

Used by: none

Rows in dump: 3

## 12 Pigs

**Tables (3):** `pig_batch_weights`, `pig_batches`, `pig_farrowings`

Depends on: 1 Identity, access & organisation (2), 10 Farms & cattle (4)

Used by: none

Rows in dump: 3

## X Tooling (not business data)

**Tables (1):** `_prisma_migrations`

Depends on: none

Used by: none

Rows in dump: 56

## Cross-module dependency matrix (FK counts, row depends on column)

| |1|2|3|4|5|6|7|8|9|10|11|12|
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| **1** |||||||||2||||
| **2** |24|||||||||3|||
| **3** |2||||||1||||||
| **4** |17||1||||||||||
| **5** |||||||||||||
| **6** |6||||||1|1|||||
| **7** |3||3||||||||||
| **8** |2||||||||||||
| **9** |1||||||||||||
| **10** |3||||||||1||||
| **11** |1|||||||||2|||
| **12** |2|||||||||4|||

## Tables whose module is inferred

* `supplier_transfers` – supplier → MCC liter transfer with accept/reject and link to `milk_sales`; placed in Milk collection.
* `supplier_milk_onboardings` – JSONB onboarding payload per user + MCC account; placed in Milk collection.
* `_prisma_migrations` – Prisma ORM migration history; tooling only.
* `categories` is grouped with Marketplace per the brief but has **no FK relations** (see DATABASE_ANALYSIS.md).
