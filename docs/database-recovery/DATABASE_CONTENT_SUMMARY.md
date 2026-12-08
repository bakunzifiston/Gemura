# Database content summary

What the production backup `gemura_db_prod_20260523-205341.sql` (PostgreSQL 16.12, dumped 23 May 2026) contains, table by table. Counts were taken by restoring the backup into a scratch database and counting every table. The last column is the number of rows in the application database after the import (which also holds the earlier demo data).

| Table | What it holds | Rows in backup | Rows in app before | Rows in app after |
|---|---|---:|---:|---:|
| `accounting_transaction_entries` | Double-entry ledger lines (debit/credit per chart account) | 20,324 | 48 | 20372 |
| `locations` | Rwanda administrative divisions (country → province → district → sector → cell → village) | 17,437 | 0 | 17437 |
| `milk_sales` | Milk sales between a supplier account and a customer account | 14,801 | 4 | 14805 |
| `accounting_transactions` | Ledger transaction headers (date, reference, total) | 10,162 | 24 | 10186 |
| `payroll_payslips` | One payslip per supplier per payroll run (gross, deductions, net) | 3,408 | 0 | 3408 |
| `accounts` | Business accounts (every farmer, MCC, customer is an account) | 1,444 | 5 | 1449 |
| `users` | People who can log in | 1,376 | 5 | 1381 |
| `user_accounts` | Which user belongs to which account, with which role | 1,334 | 5 | 1339 |
| `wallets` | One wallet per account (balances) | 1,330 | 0 | 1330 |
| `suppliers_customers` | Supplier ↔ customer relationships with the agreed price per litre | 1,193 | 3 | 1196 |
| `payroll_suppliers` | Suppliers set up for payroll | 536 | 0 | 536 |
| `chart_of_accounts` | Shared chart of accounts (codes, names, types) | 472 | 7 | 479 |
| `milk_productions` | Daily milk production records of farms | 464 | 90 | 554 |
| `payroll_deductions` | Deductions applied to payslips | 372 | 0 | 372 |
| `payroll_runs` | Payroll runs (period, status, total) | 217 | 0 | 217 |
| `platform_role_permissions` | Which permission each role holds | 177 | 132 | 309 |
| `products` | Marketplace/inventory products of accounts | 84 | 3 | 87 |
| `loan_repayments` | Repayments of loans | 81 | 0 | 81 |
| `loans` | Loans (principal, repaid amount, status) | 76 | 0 | 76 |
| `_prisma_migrations` | Bookkeeping of the old (Prisma) application — not copied | 56 | – | – |
| `inventory_movements` | Stock movements (sale out, adjustments) | 55 | 0 | 55 |
| `mcc_cooling_tank_profiles` | Cooling tanks of milk collection centres | 54 | 0 | 54 |
| `animal_weights` | Animal weight records | 49 | 0 | 49 |
| `inventory_sales` | Sales of inventory products | 49 | 0 | 49 |
| `mcc_onboarding_submissions` | Requests to register a milk collection centre | 46 | 0 | 46 |
| `inventory_items` | Catalogue of inventory items | 41 | 0 | 41 |
| `account_memberships` | Active membership of a user in an account | 40 | 5 | 1374 |
| `product_categories` | Product categories | 37 | 0 | 37 |
| `charges` | Charges (fees) defined by accounts | 30 | 0 | 30 |
| `animal_health` | Animal health events | 28 | 0 | 28 |
| `breeds` | Animal breeds | 28 | 1 | 29 |
| `animals` | Animals (cattle etc.) | 25 | 3 | 28 |
| `charge_suppliers` | Charges assigned to suppliers | 25 | 0 | 25 |
| `platform_permissions` | Permission catalogue | 25 | 95 | 98 |
| `feed_posts` | Community feed posts | 24 | 2 | 26 |
| `password_resets` | Password-reset tokens | 22 | 0 | 22 |
| `mcc_facility_snapshots` | Facility snapshots of an MCC | 18 | 0 | 18 |
| `mcc_operational_profiles` | Operating profile of an MCC | 18 | 0 | 18 |
| `platform_roles` | Roles (manager, supplier, …) | 17 | 12 | 20 |
| `feed_interactions` | Likes/reactions on feed posts | 15 | 0 | 15 |
| `farms` | Farms | 13 | 1 | 14 |
| `feed_comments` | Comments on feed posts | 10 | 0 | 10 |
| `farm_species_focus` | Species a farm focuses on | 9 | 0 | 9 |
| `user_bookmarks` | Bookmarked posts | 9 | 0 | 9 |
| `animal_breeding` | Breeding events | 5 | 0 | 5 |
| `milk_rejection_reasons` | Reasons for rejecting milk | 5 | 0 | 5 |
| `api_keys` | API keys | 4 | 0 | 4 |
| `charge_applications` |  | 4 | 0 | 4 |
| `species` | Animal species | 4 | 1 | 5 |
| `animal_calving` | Calving events | 3 | 0 | 3 |
| `categories` | General categories | 3 | 0 | 3 |
| `inventory_item_categories` | Inventory item categories | 3 | 0 | 3 |
| `mcc_staff_shifts` | MCC staff shifts | 2 | 0 | 2 |
| `feed_stories` | Community stories | 1 | 0 | 1 |
| `flock_daily_records` | Poultry daily records | 1 | 0 | 1 |
| `flock_movements` | Poultry flock movements | 1 | 0 | 1 |
| `notifications` | Notifications | 1 | 0 | 1 |
| `payroll_periods` | Payroll periods | 1 | 0 | 1 |
| `pig_batch_weights` | Pig batch weights | 1 | 0 | 1 |
| `pig_batches` | Pig batches | 1 | 0 | 1 |
| `pig_farrowings` | Pig farrowing events | 1 | 0 | 1 |
| `poultry_flocks` | Poultry flocks | 1 | 0 | 1 |
| `user_onboardings` | Onboarding progress | 1 | 0 | 1 |
| `user_points` | Reward points | 1 | 0 | 1 |
| `audit_logs` |  | 0 | 31 | 36 |
| `feed_post_categories` |  | 0 | 0 | 0 |
| `mcc_credit_events` |  | 0 | 0 | 0 |
| `mcc_gate_deliveries` |  | 0 | 13 | 13 |
| `mcc_manifest_lines` |  | 0 | 0 | 0 |
| `mcc_milk_manifests` |  | 0 | 0 | 0 |
| `mcc_milk_test_results` |  | 0 | 0 | 0 |
| `order_items` |  | 0 | 2 | 2 |
| `orders` |  | 0 | 2 | 2 |
| `product_images` |  | 0 | 0 | 0 |
| `regional_supervisor_districts` |  | 0 | 0 | 0 |
| `supplier_milk_onboardings` |  | 0 | 0 | 0 |
| `supplier_transfers` |  | 0 | 0 | 0 |
| `user_referrals` |  | 0 | 0 | 0 |
| `user_relationships` |  | 0 | 0 | 0 |
| `user_rewards` |  | 0 | 0 | 0 |

**80 tables in the backup, 64 with data, 16 empty:** `audit_logs`, `feed_post_categories`, `mcc_credit_events`, `mcc_gate_deliveries`, `mcc_manifest_lines`, `mcc_milk_manifests`, `mcc_milk_test_results`, `order_items`, `orders`, `product_images`, `regional_supervisor_districts`, `supplier_milk_onboardings`, `supplier_transfers`, `user_referrals`, `user_relationships`, `user_rewards`.

## What the data says, by business area

| Area | What exists |
|---|---|
| People and accounts | 1,376 users and 1,444 accounts. 1,145 supplier (farmer) users, 126 customers, 78 MCC users (58 self-registered, 20 added by MCC staff), 19 suppliers added by MCCs, and a few collectors, vets, farmers and one agent. 1,439 accounts are active and 5 inactive. 40 account memberships; 1,334 user-account role assignments (792 supplier, 362 system_admin of which 357 active, 160 customer, 20 staff roles). |
| Suppliers and customers | 1,193 relationships (1,131 active, 62 inactive) between 944 suppliers and 262 customers, each with an agreed price per litre. |
| Milk sales | 14,801 sales, 31 Aug 2024 – 23 May 2026 (232 of them carry impossible 1901 dates, see the data quality report). About 2.5 million litres and 1.0 billion RWF in value. 14,560 accepted, 125 cancelled, 112 rejected, 4 pending; 811 are marked paid. |
| Milk production | 464 production records (6,918 L) from 2 accounts, 4 Jan – 8 May 2026. |
| Accounting | 10,162 ledger transactions (749.7 million RWF, 1 Jan – 23 May 2026) with 20,324 entries over a chart of 472 accounts. Every transaction balances. |
| Payroll | 217 completed payroll runs (444.0 million RWF) with 3,408 payslips and 372 deductions, for 536 payroll suppliers. |
| Loans | 76 loans (13.4 million RWF lent, 7.5 million repaid) with 81 repayments. |
| Inventory and marketplace | 84 products, 41 inventory items in 3 categories, 55 stock movements, 49 inventory sales. No marketplace orders. |
| MCC operations | 18 MCC operating profiles, 54 cooling tanks, 18 facility snapshots, 46 onboarding submissions, 2 staff shifts. **No** gate deliveries, manifests, milk tests or credit events (those modules are newer than the backup). |
| Livestock | 13 farms, 25 animals with weights (49), health (28), breeding (5) and calving (3) records; 1 poultry flock and 1 pig batch. |
| Community | 24 feed posts, 10 comments, 15 interactions, 9 bookmarks, 1 story. |
| Reference data | 17,437 Rwanda locations, 4 species, 28 breeds, 17 roles and 25 permissions. |
