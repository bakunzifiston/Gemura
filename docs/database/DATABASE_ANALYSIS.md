# Gemura Database Analysis

Sources: `Gemura ERD.svg` and the schema section of `gemura_db_prod_20260523-205341.sql` (PostgreSQL 16.12 dump). Only schema was analysed; no row data is reproduced in these documents (only per-table row counts).

Status: **Phases 1–3 (analysis only). No Laravel application code, migrations or models have been created.** The original dump and ERD were only read.

## 1. Headline findings

| Item | ERD | SQL dump |
|---|--:|--:|
| Tables | 77 | 80 |
| Columns (ERD tables only) | 756 | 801 |
| Foreign keys / relationship lines | 73 | 154 |
| Indexes (incl. unique) | not shown | 308 (+ 80 primary keys) |
| Enum types | not shown | 42 |
| Triggers / functions | not shown | 2 / 2 |
| CHECK constraints | – | 0 |

1. **The brief says 77 tables; the SQL has 80.** SQL-only: `supplier_transfers`, `supplier_milk_onboardings`, `_prisma_migrations`.
2. **The ERD omits 45 columns** present in SQL (44 enum-typed columns plus `api_keys.key`). Every enum-typed column is missing from the ERD, so the ERD cannot be used alone to build status/type fields.
3. **Only 70 of 154 SQL foreign keys are drawn** (84 missing), and 3 ERD lines have no SQL FK (one points to the wrong table). Details in DATABASE_RELATIONSHIPS.md.
4. ERD column *order* differs from SQL for many tables, and ERD types are truncated (e.g. `decimal(10)` loses the scale; `uuid not` is a clipped `not null`). **SQL is authoritative for types, scale, nullability and defaults.**
5. The database was created with **Prisma** (`_prisma_migrations`, `updated_at NOT NULL` without default, `legacy_id` columns). Only the final state is available; the Laravel app must set `updated_at` itself.

## 2. PostgreSQL-specific features (must be preserved)

* **UUID primary keys** on every table, `DEFAULT gen_random_uuid()` (built in since PG13; no extension needed). `_prisma_migrations.id` is `varchar(36)`.
* **42 native ENUM types**, mixed-case quoted names (e.g. `public."AccountType"`). Used by 44 columns. See DATABASE_ENUM_REFERENCE.md.
* **Array columns:** `text[]` (`accounting_transactions.cost_tags`, `api_keys.scopes`) and an enum array `"FarmProductionMode"[]` (`farm_species_focus.modes`).
* **jsonb columns (10):** audit_logs.changes, mcc_milk_manifests.route_metadata, mcc_milk_manifests.gps_metadata, mcc_milk_test_results.detail, mcc_onboarding_submissions.section_payload, mcc_onboarding_submissions.google_sheet_response, mcc_operational_profiles.power_supply_sources, milk_sales.payment_history, supplier_milk_onboardings.payload, user_accounts.permissions.
* **Types:** `timestamp(3) without time zone` for nearly all timestamps (Laravel default is `timestamp(0)`; precision must be specified), `numeric(p,s)` for money/quantities, `bigint` `legacy_id`, `date`.
* **Triggers/functions:** `update_inventory_sales_updated_at` and `update_updated_at_column` (on `inventory_sales`, `payroll_suppliers`). Laravel migrations do not model these; they need raw SQL.
* **Defaults:** `CURRENT_TIMESTAMP`, `now()`, `gen_random_uuid()`, boolean literals, `ARRAY[]::text[]`, enum literals, numeric 0 / 1000 / 15.
* No CHECK constraints, views, sequences or extensions; business invariants (balanced journals, non-negative stock, etc.) are **not** enforced by the database today.
* Uniqueness is via unique indexes (plus `farms.code`, `locations.code`, `animal_calving.calf_id` as constraints).

## 3. Sensitive data (names only; no values were read into documents)

| Table.column | Concern |
|---|---|
| `users.password_hash`, `users.token`, `password_resets.token` | credentials/tokens |
| `api_keys.key` **and** `api_keys.key_hash` | a **plaintext key column exists next to the hash**; contradicts the brief's "store hashed keys only" |
| `users.phone/email/nid/address/date_of_birth`, `animals`/`mcc_*` phones, `orders.shipping_address`, `accounts.bank_*`, `audit_logs.ip_address` | personal / financial data |
| `mcc_milk_manifests.gps_metadata` | location data |

Any data migration must exclude or re-hash these. Production data must not be committed to the repository or used as test fixtures.

## 4. ERD vs SQL discrepancies

1. **Missing tables in ERD:** `supplier_transfers`, `supplier_milk_onboardings` (business tables with FKs to users/accounts/milk_sales; 3 FKs in total with `supplier_transfers`, 1 with `supplier_milk_onboardings`) and `_prisma_migrations`.
2. **Missing columns in ERD:** list below.
3. **Relationships:** see DATABASE_RELATIONSHIPS.md §1–2.
4. **Orphan tables:** `categories` has no inbound or outbound FK (marketplace uses `product_categories`); relationship to `categories` unknown.

Columns present in SQL but absent from the ERD:

| Table | Column | SQL type |
|---|---|---|
| accounts | `type` | AccountType DEFAULT 'tenant'::AccountType NOT NULL |
| accounts | `status` | AccountStatus DEFAULT 'active'::AccountStatus NOT NULL |
| users | `status` | UserStatus DEFAULT 'active'::UserStatus NOT NULL |
| users | `kyc_status` | KycStatus DEFAULT 'pending'::KycStatus NOT NULL |
| users | `account_type` | UserAccountType DEFAULT 'mcc'::UserAccountType NOT NULL |
| users | `registration_type` | RegistrationType DEFAULT 'self'::RegistrationType NOT NULL |
| users | `supplier_segment` | character varying(32) |
| user_accounts | `status` | UserAccountStatus DEFAULT 'active'::UserAccountStatus NOT NULL |
| account_memberships | `status` | AccountMembershipStatus DEFAULT 'active'::AccountMembershipStatus NOT NULL |
| suppliers_customers | `relationship_status` | RelationshipStatus DEFAULT 'active'::RelationshipStatus NOT NULL |
| milk_sales | `status` | MilkSaleStatus DEFAULT 'pending'::MilkSaleStatus NOT NULL |
| mcc_gate_deliveries | `source_type` | MccDeliverySourceType NOT NULL |
| mcc_milk_manifests | `status` | MccMilkManifestStatus DEFAULT 'draft'::MccMilkManifestStatus NOT NULL |
| mcc_milk_test_results | `outcome` | MccMilkTestOutcome DEFAULT 'pending'::MccMilkTestOutcome NOT NULL |
| mcc_milk_test_results | `source_resolution_status` | MccSourceResolutionStatus |
| products | `status` | ProductStatus DEFAULT 'active'::ProductStatus NOT NULL |
| orders | `status` | OrderStatus DEFAULT 'pending'::OrderStatus NOT NULL |
| wallets | `type` | WalletType DEFAULT 'regular'::WalletType NOT NULL |
| wallets | `status` | WalletStatus DEFAULT 'active'::WalletStatus NOT NULL |
| feed_posts | `status` | FeedPostStatus DEFAULT 'active'::FeedPostStatus NOT NULL |
| feed_stories | `status` | FeedStoryStatus DEFAULT 'active'::FeedStoryStatus NOT NULL |
| feed_comments | `status` | FeedPostStatus DEFAULT 'active'::FeedPostStatus NOT NULL |
| feed_interactions | `interaction_type` | InteractionType NOT NULL |
| notifications | `type` | NotificationType DEFAULT 'info'::NotificationType NOT NULL |
| notifications | `status` | NotificationStatus DEFAULT 'unread'::NotificationStatus NOT NULL |
| api_keys | `key` | text NOT NULL |
| mcc_onboarding_submissions | `review_status` | MccOnboardingReviewStatus DEFAULT 'pending'::MccOnboardingReviewStatus NOT NULL |
| inventory_sales | `buyer_type` | InventorySaleBuyerType NOT NULL |
| inventory_sales | `payment_status` | InventorySalePaymentStatus DEFAULT 'unpaid'::InventorySalePaymentStatus NOT NULL |
| inventory_movements | `movement_type` | InventoryMovementType NOT NULL |
| inventory_movements | `reference_type` | InventoryMovementReferenceType NOT NULL |
| locations | `location_type` | LocationType NOT NULL |
| farms | `status` | FarmStatus DEFAULT 'active'::FarmStatus NOT NULL |
| farm_species_focus | `modes` | FarmProductionMode[] |
| animals | `gender` | AnimalGender NOT NULL |
| animals | `source` | AnimalSource NOT NULL |
| animals | `status` | AnimalStatus DEFAULT 'active'::AnimalStatus NOT NULL |
| animal_health | `event_type` | HealthEventType NOT NULL |
| animal_breeding | `method` | BreedingMethod NOT NULL |
| animal_breeding | `outcome` | BreedingOutcome DEFAULT 'unknown'::BreedingOutcome |
| animal_calving | `outcome` | CalvingOutcome NOT NULL |
| animal_calving | `gender` | AnimalGender |
| poultry_flocks | `status` | PoultryFlockStatus DEFAULT 'active'::PoultryFlockStatus NOT NULL |
| flock_movements | `type` | FlockMovementType NOT NULL |
| pig_batches | `status` | PigBatchStatus DEFAULT 'active'::PigBatchStatus NOT NULL |

## 5. Ambiguities needing a business decision (not invented)

1. Is `api_keys.key` (plaintext) still populated/used, or legacy? The Laravel app should drop plaintext on import.
2. `accounting_transaction_entries.account_id` references `chart_of_accounts` (SQL) although the ERD draws `accounts`; assumed SQL is right.
3. Is the missing FK on `accounting_transactions.farm_id` intentional? Adding one would be a deviation; data must be checked for orphans first.
4. `audit_logs.user_id` has no FK; keep (preserves history if users are deleted) unless told otherwise.
5. Role model: `user_accounts.platform_role_id` and `platform_roles`/`platform_permissions` vs `account_memberships` – how account-level roles differ from platform roles is not stated in the schema.
6. `users.account_type`/`registration_type`/`supplier_segment` vs `user_accounts.type`: overlapping meaning.
7. Money: no `currency` on most monetary tables; only `loans` and `wallets` carry a `currency` column – one currency assumed otherwise.
8. Deletes: the schema has no soft-delete columns (`deleted_at`). The brief's "soft deletion where appropriate" would be a schema deviation; none is planned without approval.
9. The brief lists generic Laravel auth tables (sessions, login history) that do not exist; "login history" has no table (possibly `audit_logs`).
10. What are `supplier_transfers` and `supplier_milk_onboardings` in the workflow relative to `mcc_milk_manifests` and `mcc_onboarding_submissions`? They look like an older/parallel flow.
11. Several brief features (wallet transactions, hashtags/story views, order payments) have no dedicated tables in the schema.

## 6. Scale

Total dump rows: 76075. Largest: accounting_transaction_entries (20324), locations (17437), milk_sales (14801), accounting_transactions (10162), payroll_payslips (3408).

## 7. Related documents

DATABASE_TABLE_INVENTORY.md · DATABASE_RELATIONSHIPS.md · DATABASE_ENUM_REFERENCE.md · DATABASE_MODULE_MAPPING.md · DATABASE_MIGRATION_PLAN.md
