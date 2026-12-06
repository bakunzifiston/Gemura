# Database Table Inventory

Sources: `Gemura ERD.svg` and the schema section of `gemura_db_prod_20260523-205341.sql` (PostgreSQL 16.12 dump). Only schema was analysed; no row data is reproduced in these documents (only per-table row counts).

**80 tables in SQL (77 in ERD).** Types shown are the PostgreSQL types from the SQL dump (authoritative). `PK` primary key, `FK` foreign key. Row counts are from the production dump dated 2026-05-23.

| Module | Table | Columns | Rows | In ERD |
|---|---|---:|---:|:--:|
| 1 Identity, access & organisation | [account_memberships](#account_memberships) | 9 | 40 | yes |
| 1 Identity, access & organisation | [accounts](#accounts) | 16 | 1444 | yes |
| 1 Identity, access & organisation | [platform_permissions](#platform_permissions) | 7 | 25 | yes |
| 1 Identity, access & organisation | [platform_role_permissions](#platform_role_permissions) | 2 | 177 | yes |
| 1 Identity, access & organisation | [platform_roles](#platform_roles) | 9 | 17 | yes |
| 1 Identity, access & organisation | [suppliers_customers](#suppliers_customers) | 11 | 1193 | yes |
| 1 Identity, access & organisation | [user_accounts](#user_accounts) | 12 | 1334 | yes |
| 1 Identity, access & organisation | [users](#users) | 46 | 1376 | yes |
| 2 Milk collection & MCC | [mcc_cooling_tank_profiles](#mcc_cooling_tank_profiles) | 8 | 54 | yes |
| 2 Milk collection & MCC | [mcc_credit_events](#mcc_credit_events) | 8 | 0 | yes |
| 2 Milk collection & MCC | [mcc_facility_snapshots](#mcc_facility_snapshots) | 11 | 18 | yes |
| 2 Milk collection & MCC | [mcc_gate_deliveries](#mcc_gate_deliveries) | 10 | 0 | yes |
| 2 Milk collection & MCC | [mcc_manifest_lines](#mcc_manifest_lines) | 5 | 0 | yes |
| 2 Milk collection & MCC | [mcc_milk_manifests](#mcc_milk_manifests) | 14 | 0 | yes |
| 2 Milk collection & MCC | [mcc_milk_test_results](#mcc_milk_test_results) | 9 | 0 | yes |
| 2 Milk collection & MCC | [mcc_onboarding_submissions](#mcc_onboarding_submissions) | 27 | 46 | yes |
| 2 Milk collection & MCC | [mcc_operational_profiles](#mcc_operational_profiles) | 26 | 18 | yes |
| 2 Milk collection & MCC | [mcc_staff_shifts](#mcc_staff_shifts) | 8 | 2 | yes |
| 2 Milk collection & MCC | [milk_productions](#milk_productions) | 11 | 464 | yes |
| 2 Milk collection & MCC | [milk_rejection_reasons](#milk_rejection_reasons) | 7 | 5 | yes |
| 2 Milk collection & MCC | [milk_sales](#milk_sales) | 21 | 14801 | yes |
| 2 Milk collection & MCC | [supplier_milk_onboardings](#supplier_milk_onboardings) | 6 | 0 | **no** |
| 2 Milk collection & MCC | [supplier_transfers](#supplier_transfers) | 18 | 0 | **no** |
| 3 Marketplace & products | [categories](#categories) | 6 | 3 | yes |
| 3 Marketplace & products | [order_items](#order_items) | 7 | 0 | yes |
| 3 Marketplace & products | [orders](#orders) | 10 | 0 | yes |
| 3 Marketplace & products | [product_categories](#product_categories) | 5 | 37 | yes |
| 3 Marketplace & products | [product_images](#product_images) | 7 | 0 | yes |
| 3 Marketplace & products | [products](#products) | 15 | 84 | yes |
| 4 Wallet, social & engagement | [api_keys](#api_keys) | 16 | 4 | yes |
| 4 Wallet, social & engagement | [feed_comments](#feed_comments) | 10 | 10 | yes |
| 4 Wallet, social & engagement | [feed_interactions](#feed_interactions) | 7 | 15 | yes |
| 4 Wallet, social & engagement | [feed_post_categories](#feed_post_categories) | 4 | 0 | yes |
| 4 Wallet, social & engagement | [feed_posts](#feed_posts) | 15 | 24 | yes |
| 4 Wallet, social & engagement | [feed_stories](#feed_stories) | 11 | 1 | yes |
| 4 Wallet, social & engagement | [notifications](#notifications) | 9 | 1 | yes |
| 4 Wallet, social & engagement | [password_resets](#password_resets) | 7 | 22 | yes |
| 4 Wallet, social & engagement | [user_bookmarks](#user_bookmarks) | 5 | 9 | yes |
| 4 Wallet, social & engagement | [user_onboardings](#user_onboardings) | 7 | 1 | yes |
| 4 Wallet, social & engagement | [user_points](#user_points) | 6 | 1 | yes |
| 4 Wallet, social & engagement | [user_referrals](#user_referrals) | 5 | 0 | yes |
| 4 Wallet, social & engagement | [user_relationships](#user_relationships) | 5 | 0 | yes |
| 4 Wallet, social & engagement | [user_rewards](#user_rewards) | 8 | 0 | yes |
| 4 Wallet, social & engagement | [wallets](#wallets) | 14 | 1330 | yes |
| 5 Accounting & audit | [accounting_transaction_entries](#accounting_transaction_entries) | 7 | 20324 | yes |
| 5 Accounting & audit | [accounting_transactions](#accounting_transactions) | 10 | 10162 | yes |
| 5 Accounting & audit | [audit_logs](#audit_logs) | 9 | 0 | yes |
| 5 Accounting & audit | [chart_of_accounts](#chart_of_accounts) | 8 | 472 | yes |
| 6 Payroll & supplier payments | [charge_applications](#charge_applications) | 6 | 4 | yes |
| 6 Payroll & supplier payments | [charge_suppliers](#charge_suppliers) | 4 | 25 | yes |
| 6 Payroll & supplier payments | [charges](#charges) | 15 | 30 | yes |
| 6 Payroll & supplier payments | [payroll_deductions](#payroll_deductions) | 9 | 372 | yes |
| 6 Payroll & supplier payments | [payroll_payslips](#payroll_payslips) | 15 | 3408 | yes |
| 6 Payroll & supplier payments | [payroll_periods](#payroll_periods) | 7 | 1 | yes |
| 6 Payroll & supplier payments | [payroll_runs](#payroll_runs) | 13 | 217 | yes |
| 6 Payroll & supplier payments | [payroll_suppliers](#payroll_suppliers) | 6 | 536 | yes |
| 7 Inventory | [inventory_item_categories](#inventory_item_categories) | 6 | 3 | yes |
| 7 Inventory | [inventory_items](#inventory_items) | 10 | 41 | yes |
| 7 Inventory | [inventory_movements](#inventory_movements) | 11 | 55 | yes |
| 7 Inventory | [inventory_sales](#inventory_sales) | 17 | 49 | yes |
| 8 Loans | [loan_repayments](#loan_repayments) | 7 | 81 | yes |
| 8 Loans | [loans](#loans) | 15 | 76 | yes |
| 9 Geography & supervision | [locations](#locations) | 5 | 17437 | yes |
| 9 Geography & supervision | [regional_supervisor_districts](#regional_supervisor_districts) | 4 | 0 | yes |
| 10 Farms & cattle | [animal_breeding](#animal_breeding) | 13 | 5 | yes |
| 10 Farms & cattle | [animal_calving](#animal_calving) | 10 | 3 | yes |
| 10 Farms & cattle | [animal_health](#animal_health) | 19 | 28 | yes |
| 10 Farms & cattle | [animal_weights](#animal_weights) | 7 | 49 | yes |
| 10 Farms & cattle | [animals](#animals) | 20 | 25 | yes |
| 10 Farms & cattle | [breeds](#breeds) | 6 | 28 | yes |
| 10 Farms & cattle | [farm_species_focus](#farm_species_focus) | 3 | 9 | yes |
| 10 Farms & cattle | [farms](#farms) | 11 | 13 | yes |
| 10 Farms & cattle | [species](#species) | 6 | 4 | yes |
| 11 Poultry | [flock_daily_records](#flock_daily_records) | 8 | 1 | yes |
| 11 Poultry | [flock_movements](#flock_movements) | 8 | 1 | yes |
| 11 Poultry | [poultry_flocks](#poultry_flocks) | 14 | 1 | yes |
| 12 Pigs | [pig_batch_weights](#pig_batch_weights) | 10 | 1 | yes |
| 12 Pigs | [pig_batches](#pig_batches) | 14 | 1 | yes |
| 12 Pigs | [pig_farrowings](#pig_farrowings) | 12 | 1 | yes |
| X Tooling (not business data) | [_prisma_migrations](#prisma_migrations) | 8 | 56 | **no** |

## account_memberships

Module: 1 Identity, access & organisation · rows: 40 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `status` | AccountMembershipStatus |  | `'active'::AccountMembershipStatus` |  | **no** |
| 5 | `member_since` | timestamp(3) without time zone | null |  |  | yes |
| 6 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 7 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 8 | `created_by` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |
| 9 | `updated_by` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |

Indexes: `account_memberships_account_id_idx` (account_id); **unique** `account_memberships_account_id_user_id_key` (account_id, user_id); `account_memberships_status_idx` (status); `account_memberships_user_id_idx` (user_id)

## accounts

Module: 1 Identity, access & organisation · rows: 1444 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `code` | text | null |  |  | yes |
| 4 | `name` | text |  |  |  | yes |
| 5 | `type` | AccountType |  | `'tenant'::AccountType` |  | **no** |
| 6 | `parent_id` | uuid | null |  | FK → accounts.id (U:CASCADE  D:SET NULL) | yes |
| 7 | `status` | AccountStatus |  | `'active'::AccountStatus` |  | **no** |
| 8 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 9 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 10 | `created_by` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |
| 11 | `updated_by` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |
| 12 | `bank_name` | text | null |  |  | yes |
| 13 | `bank_account_number` | text | null |  |  | yes |
| 14 | `operational_location_id` | uuid | null |  | FK → locations.id (U:CASCADE  D:SET NULL) | yes |
| 15 | `operational_district_id` | uuid | null |  | FK → locations.id (U:CASCADE  D:SET NULL) | yes |
| 16 | `regional_supervisor_user_id` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |

Indexes: `accounts_code_idx` (code); **unique** `accounts_code_key` (code); `accounts_created_at_idx` (created_at); **unique** `accounts_legacy_id_key` (legacy_id); `accounts_operational_district_id_idx` (operational_district_id); `accounts_operational_location_id_idx` (operational_location_id); `accounts_parent_id_idx` (parent_id); `accounts_regional_supervisor_user_id_idx` (regional_supervisor_user_id); `accounts_status_idx` (status); `accounts_type_idx` (type)

## platform_permissions

Module: 1 Identity, access & organisation · rows: 25 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `code` | character varying(100) |  |  |  | yes |
| 3 | `name` | character varying(255) |  |  |  | yes |
| 4 | `description` | text | null |  |  | yes |
| 5 | `category` | character varying(100) | null |  |  | yes |
| 6 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 7 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: `platform_permissions_category_idx` (category); **unique** `platform_permissions_code_key` (code)

## platform_role_permissions

Module: 1 Identity, access & organisation · rows: 177 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `platform_role_id` | uuid |  |  | PK; FK → platform_roles.id (U:CASCADE  D:CASCADE) | yes |
| 2 | `platform_permission_id` | uuid |  |  | PK; FK → platform_permissions.id (U:CASCADE  D:CASCADE) | yes |

Indexes: `platform_role_permissions_platform_permission_id_idx` (platform_permission_id)

## platform_roles

Module: 1 Identity, access & organisation · rows: 17 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `slug` | character varying(64) |  |  |  | yes |
| 3 | `name` | character varying(150) |  |  |  | yes |
| 4 | `description` | text | null |  |  | yes |
| 5 | `is_system` | boolean |  | `false` |  | yes |
| 6 | `is_active` | boolean |  | `true` |  | yes |
| 7 | `is_assignable` | boolean |  | `true` |  | yes |
| 8 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 9 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: `platform_roles_is_active_idx` (is_active); **unique** `platform_roles_slug_key` (slug)

## suppliers_customers

Module: 1 Identity, access & organisation · rows: 1193 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `supplier_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `customer_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 5 | `price_per_liter` | numeric(10,2) |  |  |  | yes |
| 6 | `average_supply_quantity` | numeric(10,2) |  | `0` |  | yes |
| 7 | `relationship_status` | RelationshipStatus |  | `'active'::RelationshipStatus` |  | **no** |
| 8 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 9 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 10 | `created_by` | uuid | null |  |  | yes |
| 11 | `updated_by` | uuid | null |  |  | yes |

Indexes: `suppliers_customers_customer_account_id_idx` (customer_account_id); **unique** `suppliers_customers_legacy_id_key` (legacy_id); `suppliers_customers_relationship_status_idx` (relationship_status); **unique** `suppliers_customers_supplier_account_id_customer_account_id_key` (supplier_account_id, customer_account_id); `suppliers_customers_supplier_account_id_idx` (supplier_account_id)

## user_accounts

Module: 1 Identity, access & organisation · rows: 1334 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 5 | `role` | character varying(64) |  | `'supplier'::character varying` |  | yes |
| 6 | `permissions` | jsonb | null |  |  | yes |
| 7 | `status` | UserAccountStatus |  | `'active'::UserAccountStatus` |  | **no** |
| 8 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 9 | `created_by` | uuid | null |  |  | yes |
| 10 | `updated_by` | uuid | null |  |  | yes |
| 11 | `platform_role_id` | uuid | null |  | FK → platform_roles.id (U:CASCADE  D:SET NULL) | yes |
| 12 | `linked_umucunda_supplier_account_id` | uuid | null |  | FK → accounts.id (U:CASCADE  D:SET NULL) | yes |

Indexes: `user_accounts_account_id_idx` (account_id); **unique** `user_accounts_legacy_id_key` (legacy_id); `user_accounts_linked_umucunda_supplier_account_id_idx` (linked_umucunda_supplier_account_id); `user_accounts_platform_role_id_idx` (platform_role_id); `user_accounts_role_idx` (role); `user_accounts_status_idx` (status); **unique** `user_accounts_user_id_account_id_key` (user_id, account_id); `user_accounts_user_id_idx` (user_id)

## users

Module: 1 Identity, access & organisation · rows: 1376 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `code` | text | null |  |  | yes |
| 4 | `name` | text |  |  |  | yes |
| 5 | `phone` | text | null |  |  | yes |
| 6 | `email` | text | null |  |  | yes |
| 7 | `nid` | text | null |  |  | yes |
| 8 | `address` | text | null |  |  | yes |
| 9 | `password_hash` | text |  |  |  | yes |
| 10 | `token` | text | null |  |  | yes |
| 11 | `last_login` | timestamp(3) without time zone | null |  |  | yes |
| 12 | `last_login_ip` | text | null |  |  | yes |
| 13 | `last_login_device` | text | null |  |  | yes |
| 14 | `status` | UserStatus |  | `'active'::UserStatus` |  | **no** |
| 15 | `default_account_id` | uuid | null |  | FK → accounts.id (U:CASCADE  D:SET NULL) | yes |
| 16 | `province` | text | null |  |  | yes |
| 17 | `district` | text | null |  |  | yes |
| 18 | `sector` | text | null |  |  | yes |
| 19 | `cell` | text | null |  |  | yes |
| 20 | `village` | text | null |  |  | yes |
| 21 | `id_number` | text | null |  |  | yes |
| 22 | `id_front_photo_url` | text | null |  |  | yes |
| 23 | `id_back_photo_url` | text | null |  |  | yes |
| 24 | `selfie_photo_url` | text | null |  |  | yes |
| 25 | `kyc_status` | KycStatus |  | `'pending'::KycStatus` |  | **no** |
| 26 | `kyc_verified_at` | timestamp(3) without time zone | null |  |  | yes |
| 27 | `kyc_verified_by` | uuid | null |  |  | yes |
| 28 | `kyc_rejection_reason` | text | null |  |  | yes |
| 29 | `account_type` | UserAccountType |  | `'mcc'::UserAccountType` |  | **no** |
| 30 | `referred_by` | integer | null |  |  | yes |
| 31 | `onboarded_by` | integer | null |  |  | yes |
| 32 | `referral_code` | text | null |  |  | yes |
| 33 | `referral_count` | integer |  | `0` |  | yes |
| 34 | `onboarded_count` | integer |  | `0` |  | yes |
| 35 | `total_points` | integer |  | `0` |  | yes |
| 36 | `available_points` | integer |  | `0` |  | yes |
| 37 | `registration_type` | RegistrationType |  | `'self'::RegistrationType` |  | **no** |
| 38 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 39 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 40 | `created_by` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |
| 41 | `updated_by` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |
| 42 | `immis_member_id` | integer | null |  |  | yes |
| 43 | `immis_linked_at` | timestamp(3) without time zone | null |  |  | yes |
| 44 | `first_name` | text |  |  |  | yes |
| 45 | `last_name` | text |  |  |  | yes |
| 46 | `supplier_segment` | character varying(32) | null |  |  | **no** |

Indexes: `users_account_type_idx` (account_type); `users_code_idx` (code); **unique** `users_code_key` (code); `users_created_at_idx` (created_at); `users_default_account_id_idx` (default_account_id); `users_email_idx` (email); **unique** `users_immis_member_id_key` (immis_member_id); `users_kyc_status_idx` (kyc_status); `users_last_login_idx` (last_login); **unique** `users_legacy_id_key` (legacy_id); `users_phone_idx` (phone); **unique** `users_phone_key` (phone); **unique** `users_referral_code_key` (referral_code); `users_status_idx` (status)

## mcc_cooling_tank_profiles

Module: 2 Milk collection & MCC · rows: 54 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `tank_number` | character varying(120) | null |  |  | yes |
| 4 | `capacity_litres` | numeric(12,3) | null |  |  | yes |
| 5 | `year_or_age` | character varying(120) | null |  |  | yes |
| 6 | `condition` | character varying(60) | null |  |  | yes |
| 7 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 8 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: `mcc_cooling_tank_profiles_account_id_idx` (account_id)

## mcc_credit_events

Module: 2 Milk collection & MCC · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `farmer_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 3 | `mcc_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 4 | `mcc_gate_delivery_id` | uuid |  |  | FK → mcc_gate_deliveries.id (U:CASCADE  D:RESTRICT) | yes |
| 5 | `mcc_milk_manifest_id` | uuid | null |  | FK → mcc_milk_manifests.id (U:CASCADE  D:SET NULL) | yes |
| 6 | `mcc_milk_test_result_id` | uuid | null |  | FK → mcc_milk_test_results.id (U:CASCADE  D:SET NULL) | yes |
| 7 | `volume_credited_litres` | numeric(12,3) |  |  |  | yes |
| 8 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `mcc_credit_events_farmer_account_id_created_at_idx` (farmer_account_id, created_at DESC); `mcc_credit_events_mcc_gate_delivery_id_idx` (mcc_gate_delivery_id)

## mcc_facility_snapshots

Module: 2 Milk collection & MCC · rows: 18 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `tank_used_litres` | numeric(12,3) | null |  |  | yes |
| 4 | `tank_used_pct` | numeric(6,2) | null |  |  | yes |
| 5 | `cooling_temperature_c` | numeric(6,2) | null |  |  | yes |
| 6 | `power_status` | character varying(60) | null |  |  | yes |
| 7 | `generator_status` | character varying(60) | null |  |  | yes |
| 8 | `generator_fuel_pct` | numeric(6,2) | null |  |  | yes |
| 9 | `observed_at` | timestamp(3) without time zone | null |  |  | yes |
| 10 | `source` | character varying(60) | null |  |  | yes |
| 11 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: **unique** `mcc_facility_snapshots_account_id_key` (account_id); `mcc_facility_snapshots_observed_at_idx` (observed_at)

## mcc_gate_deliveries

Module: 2 Milk collection & MCC · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `mcc_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 3 | `source_type` | MccDeliverySourceType |  |  |  | **no** |
| 4 | `source_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 5 | `gate_volume_litres` | numeric(12,3) |  |  |  | yes |
| 6 | `arrived_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 7 | `recorded_by_user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:RESTRICT) | yes |
| 8 | `notes` | text | null |  |  | yes |
| 9 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 10 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: `mcc_gate_deliveries_mcc_account_id_arrived_at_idx` (mcc_account_id, arrived_at DESC); `mcc_gate_deliveries_source_account_id_arrived_at_idx` (source_account_id, arrived_at DESC)

## mcc_manifest_lines

Module: 2 Milk collection & MCC · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `manifest_id` | uuid |  |  | FK → mcc_milk_manifests.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `farmer_supplier_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 4 | `declared_litres` | numeric(12,3) |  |  |  | yes |
| 5 | `container_id` | character varying(64) | null |  |  | yes |

Indexes: `mcc_manifest_lines_farmer_supplier_account_id_idx` (farmer_supplier_account_id); `mcc_manifest_lines_manifest_id_idx` (manifest_id)

## mcc_milk_manifests

Module: 2 Milk collection & MCC · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `gate_delivery_id` | uuid |  |  | FK → mcc_gate_deliveries.id (U:CASCADE  D:RESTRICT) | yes |
| 3 | `mcc_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 4 | `umucunda_supplier_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 5 | `manifest_ref` | character varying(40) |  |  |  | yes |
| 6 | `status` | MccMilkManifestStatus |  | `'draft'::MccMilkManifestStatus` |  | **no** |
| 7 | `route_metadata` | jsonb | null |  |  | yes |
| 8 | `gps_metadata` | jsonb | null |  |  | yes |
| 9 | `submitted_at` | timestamp(3) without time zone | null |  |  | yes |
| 10 | `accepted_at` | timestamp(3) without time zone | null |  |  | yes |
| 11 | `rejected_at` | timestamp(3) without time zone | null |  |  | yes |
| 12 | `rejection_reason` | text | null |  |  | yes |
| 13 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 14 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: **unique** `mcc_milk_manifests_gate_delivery_id_key` (gate_delivery_id); **unique** `mcc_milk_manifests_manifest_ref_key` (manifest_ref); `mcc_milk_manifests_mcc_account_id_status_idx` (mcc_account_id, status); `mcc_milk_manifests_umucunda_supplier_account_id_idx` (umucunda_supplier_account_id)

## mcc_milk_test_results

Module: 2 Milk collection & MCC · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `mcc_gate_delivery_id` | uuid |  |  | FK → mcc_gate_deliveries.id (U:CASCADE  D:RESTRICT) | yes |
| 3 | `manifest_line_id` | uuid | null |  | FK → mcc_manifest_lines.id (U:CASCADE  D:SET NULL) | yes |
| 4 | `outcome` | MccMilkTestOutcome |  | `'pending'::MccMilkTestOutcome` |  | **no** |
| 5 | `rejection_cause` | text | null |  |  | yes |
| 6 | `source_resolution_status` | MccSourceResolutionStatus | null |  |  | **no** |
| 7 | `detail` | jsonb | null |  |  | yes |
| 8 | `tested_by_user_id` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |
| 9 | `tested_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `mcc_milk_test_results_mcc_gate_delivery_id_tested_at_idx` (mcc_gate_delivery_id, tested_at DESC)

## mcc_onboarding_submissions

Module: 2 Milk collection & MCC · rows: 46 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `submission_code` | character varying(64) |  |  |  | yes |
| 3 | `business_name` | character varying(255) |  |  |  | yes |
| 4 | `common_name` | character varying(255) | null |  |  | yes |
| 5 | `manager_first_name` | character varying(120) |  |  |  | yes |
| 6 | `manager_last_name` | character varying(120) |  |  |  | yes |
| 7 | `manager_phone` | character varying(50) |  |  |  | yes |
| 8 | `manager_id_number` | character varying(120) |  |  |  | yes |
| 9 | `location_province_id` | character varying(120) | null |  |  | yes |
| 10 | `location_district_id` | character varying(120) | null |  |  | yes |
| 11 | `location_sector_id` | character varying(120) | null |  |  | yes |
| 12 | `location_cell_id` | character varying(120) | null |  |  | yes |
| 13 | `location_village_id` | character varying(120) | null |  |  | yes |
| 14 | `final_decision` | character varying(32) |  |  |  | yes |
| 15 | `pass_count` | integer |  | `0` |  | yes |
| 16 | `section_payload` | jsonb |  |  |  | yes |
| 17 | `google_sheet_status` | character varying(40) |  | `'not_configured'::character varying` |  | yes |
| 18 | `google_sheet_response` | jsonb | null |  |  | yes |
| 19 | `google_sheet_error` | text | null |  |  | yes |
| 20 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 21 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 22 | `review_status` | MccOnboardingReviewStatus |  | `'pending'::MccOnboardingReviewStatus` |  | **no** |
| 23 | `review_notes` | text | null |  |  | yes |
| 24 | `reviewed_at` | timestamp(3) without time zone | null |  |  | yes |
| 25 | `reviewed_by_user_id` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |
| 26 | `linked_user_id` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |
| 27 | `linked_account_id` | uuid | null |  | FK → accounts.id (U:CASCADE  D:SET NULL) | yes |

Indexes: `mcc_onboarding_submissions_created_at_idx` (created_at); `mcc_onboarding_submissions_final_decision_idx` (final_decision); `mcc_onboarding_submissions_linked_user_id_idx` (linked_user_id); `mcc_onboarding_submissions_review_status_idx` (review_status); `mcc_onboarding_submissions_reviewed_by_user_id_idx` (reviewed_by_user_id); `mcc_onboarding_submissions_submission_code_idx` (submission_code); **unique** `mcc_onboarding_submissions_submission_code_key` (submission_code)

## mcc_operational_profiles

Module: 2 Milk collection & MCC · rows: 18 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `expected_daily_deliveries` | integer | null |  |  | yes |
| 4 | `daily_milk_volume_litres` | numeric(12,3) | null |  |  | yes |
| 5 | `max_milk_one_day_litres` | numeric(12,3) | null |  |  | yes |
| 6 | `tank_capacity_sufficiency` | character varying(120) | null |  |  | yes |
| 7 | `insufficient_capacity_plan` | text | null |  |  | yes |
| 8 | `power_supply_sources` | jsonb | null |  |  | yes |
| 9 | `generator_capacity_kva` | numeric(10,2) | null |  |  | yes |
| 10 | `mobile_connectivity` | character varying(120) | null |  |  | yes |
| 11 | `total_farmers_supplying` | integer | null |  |  | yes |
| 12 | `new_farmers_last_3_months` | integer | null |  |  | yes |
| 13 | `milk_transporters_count` | integer | null |  |  | yes |
| 14 | `average_distance_km` | numeric(10,2) | null |  |  | yes |
| 15 | `furthest_farm_km` | numeric(10,2) | null |  |  | yes |
| 16 | `evening_milk_pattern` | character varying(120) | null |  |  | yes |
| 17 | `own_milk_transport_type` | character varying(160) | null |  |  | yes |
| 18 | `record_system` | character varying(160) | null |  |  | yes |
| 19 | `avg_days_delivery_to_payment` | integer | null |  |  | yes |
| 20 | `average_annual_revenue_rwf` | numeric(15,2) | null |  |  | yes |
| 21 | `main_buyer_name` | character varying(255) | null |  |  | yes |
| 22 | `formal_supply_agreement_details` | text | null |  |  | yes |
| 23 | `source_submission_id` | uuid | null |  |  | yes |
| 24 | `source_submission_code` | character varying(64) | null |  |  | yes |
| 25 | `captured_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 26 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: **unique** `mcc_operational_profiles_account_id_key` (account_id); `mcc_operational_profiles_captured_at_idx` (captured_at); `mcc_operational_profiles_source_submission_id_idx` (source_submission_id)

## mcc_staff_shifts

Module: 2 Milk collection & MCC · rows: 2 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `mcc_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:RESTRICT) | yes |
| 4 | `started_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 5 | `ended_at` | timestamp(3) without time zone | null |  |  | yes |
| 6 | `role_label_snapshot` | character varying(64) | null |  |  | yes |
| 7 | `notes` | text | null |  |  | yes |
| 8 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `mcc_staff_shifts_mcc_account_id_started_at_idx` (mcc_account_id, started_at DESC); `mcc_staff_shifts_user_id_ended_at_idx` (user_id, ended_at)

## milk_productions

Module: 2 Milk collection & MCC · rows: 464 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `farm_id` | uuid | null |  | FK → farms.id (U:CASCADE  D:SET NULL) | yes |
| 4 | `animal_id` | uuid | null |  | FK → animals.id (U:CASCADE  D:SET NULL) | yes |
| 5 | `production_date` | date |  |  |  | yes |
| 6 | `quantity_litres` | numeric(10,2) |  |  |  | yes |
| 7 | `notes` | text | null |  |  | yes |
| 8 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 9 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 10 | `created_by` | uuid | null |  |  | yes |
| 11 | `session` | character varying(32) | null |  |  | yes |

Indexes: `milk_productions_account_id_idx` (account_id); `milk_productions_animal_id_idx` (animal_id); `milk_productions_farm_id_idx` (farm_id); `milk_productions_production_date_idx` (production_date)

## milk_rejection_reasons

Module: 2 Milk collection & MCC · rows: 5 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `name` | text |  |  |  | yes |
| 3 | `description` | text | null |  |  | yes |
| 4 | `is_active` | boolean |  | `true` |  | yes |
| 5 | `sort_order` | integer |  | `0` |  | yes |
| 6 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 7 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: `milk_rejection_reasons_is_active_idx` (is_active); **unique** `milk_rejection_reasons_name_key` (name); `milk_rejection_reasons_sort_order_idx` (sort_order)

## milk_sales

Module: 2 Milk collection & MCC · rows: 14801 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | integer | null |  |  | yes |
| 3 | `supplier_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 4 | `customer_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 5 | `quantity` | numeric(10,2) |  |  |  | yes |
| 6 | `unit_price` | numeric(10,2) |  |  |  | yes |
| 7 | `status` | MilkSaleStatus |  | `'pending'::MilkSaleStatus` |  | **no** |
| 8 | `sale_at` | timestamp(3) without time zone |  |  |  | yes |
| 9 | `notes` | text | null |  |  | yes |
| 10 | `recorded_by` | uuid |  |  | FK → users.id (U:CASCADE  D:RESTRICT) | yes |
| 11 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 12 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 13 | `created_by` | uuid | null |  |  | yes |
| 14 | `updated_by` | uuid | null |  |  | yes |
| 15 | `amount_paid` | numeric(10,2) |  | `0` |  | yes |
| 16 | `payment_status` | text | null | `'unpaid'::character varying` |  | yes |
| 17 | `payment_history` | jsonb | null |  |  | yes |
| 18 | `animal_id` | uuid | null |  | FK → animals.id (U:CASCADE  D:SET NULL) | yes |
| 19 | `milk_production_id` | uuid | null |  | FK → milk_productions.id (U:CASCADE  D:SET NULL) | yes |
| 20 | `mcc_gate_delivery_id` | uuid | null |  | FK → mcc_gate_deliveries.id (U:CASCADE  D:SET NULL) | yes |
| 21 | `mcc_manifest_line_id` | uuid | null |  | FK → mcc_manifest_lines.id (U:CASCADE  D:SET NULL) | yes |

Indexes: `milk_sales_animal_id_idx` (animal_id); `milk_sales_created_at_idx` (created_at); `milk_sales_customer_account_id_idx` (customer_account_id); **unique** `milk_sales_legacy_id_key` (legacy_id); `milk_sales_mcc_gate_delivery_id_idx` (mcc_gate_delivery_id); **unique** `milk_sales_mcc_gate_delivery_id_key` (mcc_gate_delivery_id); `milk_sales_mcc_manifest_line_id_idx` (mcc_manifest_line_id); **unique** `milk_sales_mcc_manifest_line_id_key` (mcc_manifest_line_id); `milk_sales_milk_production_id_idx` (milk_production_id); `milk_sales_payment_status_idx` (payment_status); `milk_sales_recorded_by_idx` (recorded_by); `milk_sales_sale_at_idx` (sale_at); `milk_sales_status_idx` (status); `milk_sales_supplier_account_id_idx` (supplier_account_id)

## supplier_milk_onboardings

Module: 2 Milk collection & MCC · rows: 0 · in ERD: **NO (SQL only)**

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | — |
| 2 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | — |
| 3 | `payload` | jsonb |  |  |  | — |
| 4 | `mcc_account_id` | uuid | null |  |  | — |
| 5 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | — |
| 6 | `updated_at` | timestamp(3) without time zone |  |  |  | — |

Indexes: `supplier_milk_onboardings_mcc_account_id_idx` (mcc_account_id); **unique** `supplier_milk_onboardings_user_id_key` (user_id)

## supplier_transfers

Module: 2 Milk collection & MCC · rows: 0 · in ERD: **NO (SQL only)**

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | — |
| 2 | `supplier_user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | — |
| 3 | `mcc_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | — |
| 4 | `own_liters` | numeric(10,2) |  |  |  | — |
| 5 | `external_liters` | numeric(10,2) |  |  |  | — |
| 6 | `total_liters` | numeric(10,2) |  |  |  | — |
| 7 | `status` | SupplierTransferStatus |  | `'submitted'::SupplierTransferStatus` |  | — |
| 8 | `rejection_reason` | text | null |  |  | — |
| 9 | `accepted_liters` | numeric(10,2) | null |  |  | — |
| 10 | `rejected_liters` | numeric(10,2) | null |  |  | — |
| 11 | `milk_sale_id` | uuid | null |  | FK → milk_sales.id (U:CASCADE  D:SET NULL) | — |
| 12 | `notes` | text | null |  |  | — |
| 13 | `supplier_notes` | text | null |  |  | — |
| 14 | `submitted_at` | timestamp(3) without time zone |  |  |  | — |
| 15 | `processed_at` | timestamp(3) without time zone | null |  |  | — |
| 16 | `processed_by` | uuid | null |  |  | — |
| 17 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | — |
| 18 | `updated_at` | timestamp(3) without time zone |  |  |  | — |

Indexes: `supplier_transfers_mcc_account_id_status_idx` (mcc_account_id, status); `supplier_transfers_submitted_at_idx` (submitted_at); `supplier_transfers_supplier_user_id_idx` (supplier_user_id)

## categories

Module: 3 Marketplace & products · rows: 3 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `name` | text |  |  |  | yes |
| 4 | `description` | text | null |  |  | yes |
| 5 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 6 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: **unique** `categories_legacy_id_key` (legacy_id); `categories_name_idx` (name); **unique** `categories_name_key` (name)

## order_items

Module: 3 Marketplace & products · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `order_id` | uuid |  |  | FK → orders.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `product_id` | uuid |  |  | FK → products.id (U:CASCADE  D:RESTRICT) | yes |
| 5 | `quantity` | integer |  |  |  | yes |
| 6 | `price` | numeric(10,2) |  |  |  | yes |
| 7 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: **unique** `order_items_legacy_id_key` (legacy_id); `order_items_order_id_idx` (order_id); `order_items_product_id_idx` (product_id)

## orders

Module: 3 Marketplace & products · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `customer_id` | uuid | null |  |  | yes |
| 4 | `seller_id` | uuid | null |  |  | yes |
| 5 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 6 | `total_amount` | numeric(10,2) |  |  |  | yes |
| 7 | `status` | OrderStatus |  | `'pending'::OrderStatus` |  | **no** |
| 8 | `shipping_address` | text | null |  |  | yes |
| 9 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 10 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: `orders_account_id_idx` (account_id); `orders_created_at_idx` (created_at); `orders_customer_id_idx` (customer_id); **unique** `orders_legacy_id_key` (legacy_id); `orders_seller_id_idx` (seller_id); `orders_status_idx` (status)

## product_categories

Module: 3 Marketplace & products · rows: 37 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `product_id` | uuid |  |  | FK → products.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `category_id` | uuid |  |  | FK → categories.id (U:CASCADE  D:CASCADE) | yes |
| 5 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `product_categories_category_id_idx` (category_id); **unique** `product_categories_legacy_id_key` (legacy_id); **unique** `product_categories_product_id_category_id_key` (product_id, category_id); `product_categories_product_id_idx` (product_id)

## product_images

Module: 3 Marketplace & products · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `product_id` | uuid |  |  | FK → products.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `image_url` | text |  |  |  | yes |
| 5 | `is_primary` | boolean |  | `false` |  | yes |
| 6 | `sort_order` | integer |  | `0` |  | yes |
| 7 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `product_images_is_primary_idx` (is_primary); **unique** `product_images_legacy_id_key` (legacy_id); `product_images_product_id_idx` (product_id)

## products

Module: 3 Marketplace & products · rows: 84 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `name` | text |  |  |  | yes |
| 4 | `description` | text | null |  |  | yes |
| 5 | `price` | numeric(10,2) |  |  |  | yes |
| 6 | `stock_quantity` | integer |  | `0` |  | yes |
| 7 | `status` | ProductStatus |  | `'active'::ProductStatus` |  | **no** |
| 8 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 9 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 10 | `created_by` | uuid | null |  |  | yes |
| 11 | `updated_by` | uuid | null |  |  | yes |
| 12 | `account_id` | uuid | null |  | FK → accounts.id (U:CASCADE  D:SET NULL) | yes |
| 13 | `is_listed_in_marketplace` | boolean |  | `false` |  | yes |
| 14 | `min_stock_level` | integer | null |  |  | yes |
| 15 | `inventory_item_id` | uuid | null |  | FK → inventory_items.id (U:CASCADE  D:SET NULL) | yes |

Indexes: `products_account_id_idx` (account_id); `products_created_at_idx` (created_at); `products_inventory_item_id_idx` (inventory_item_id); `products_is_listed_in_marketplace_idx` (is_listed_in_marketplace); **unique** `products_legacy_id_key` (legacy_id); `products_status_idx` (status)

## api_keys

Module: 4 Wallet, social & engagement · rows: 4 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `key` | text |  |  |  | **no** |
| 4 | `name` | text | null |  |  | yes |
| 5 | `is_active` | boolean |  | `true` |  | yes |
| 6 | `expires_at` | timestamp(3) without time zone | null |  |  | yes |
| 7 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 8 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 9 | `account_id` | uuid | null |  | FK → accounts.id (U:CASCADE  D:SET NULL) | yes |
| 10 | `created_by_user_id` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |
| 11 | `description` | text | null |  |  | yes |
| 12 | `key_hash` | text | null |  |  | yes |
| 13 | `last_used_at` | timestamp(3) without time zone | null |  |  | yes |
| 14 | `rate_limit` | integer |  | `1000` |  | yes |
| 15 | `request_count` | integer |  | `0` |  | yes |
| 16 | `scopes` | text[] | null | `ARRAY[]::text[]` |  | yes |

Indexes: `api_keys_account_id_idx` (account_id); `api_keys_created_by_user_id_idx` (created_by_user_id); `api_keys_is_active_idx` (is_active); `api_keys_key_hash_idx` (key_hash); `api_keys_key_idx` (key); **unique** `api_keys_key_key` (key); **unique** `api_keys_legacy_id_key` (legacy_id)

## feed_comments

Module: 4 Wallet, social & engagement · rows: 10 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `post_id` | uuid |  |  | FK → feed_posts.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 5 | `content` | text |  |  |  | yes |
| 6 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 7 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 8 | `likes_count` | integer |  | `0` |  | yes |
| 9 | `parent_comment_id` | uuid | null |  | FK → feed_comments.id (U:CASCADE  D:CASCADE) | yes |
| 10 | `status` | FeedPostStatus |  | `'active'::FeedPostStatus` |  | **no** |

Indexes: `feed_comments_created_at_idx` (created_at); **unique** `feed_comments_legacy_id_key` (legacy_id); `feed_comments_parent_comment_id_idx` (parent_comment_id); `feed_comments_post_id_idx` (post_id); `feed_comments_user_id_idx` (user_id)

## feed_interactions

Module: 4 Wallet, social & engagement · rows: 15 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `post_id` | uuid | null |  | FK → feed_posts.id (U:CASCADE  D:CASCADE) | yes |
| 5 | `story_id` | uuid | null |  | FK → feed_stories.id (U:CASCADE  D:CASCADE) | yes |
| 6 | `interaction_type` | InteractionType |  |  |  | **no** |
| 7 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `feed_interactions_created_at_idx` (created_at); `feed_interactions_interaction_type_idx` (interaction_type); **unique** `feed_interactions_legacy_id_key` (legacy_id); `feed_interactions_post_id_idx` (post_id); `feed_interactions_story_id_idx` (story_id); `feed_interactions_user_id_idx` (user_id)

## feed_post_categories

Module: 4 Wallet, social & engagement · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `post_id` | uuid |  |  | FK → feed_posts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `category_id` | uuid |  |  | FK → categories.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `feed_post_categories_category_id_idx` (category_id); **unique** `feed_post_categories_post_id_category_id_key` (post_id, category_id); `feed_post_categories_post_id_idx` (post_id)

## feed_posts

Module: 4 Wallet, social & engagement · rows: 24 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `content` | text | null |  |  | yes |
| 5 | `media_url` | text | null |  |  | yes |
| 6 | `hashtags` | text | null |  |  | yes |
| 7 | `location` | text | null |  |  | yes |
| 8 | `likes_count` | integer |  | `0` |  | yes |
| 9 | `shares_count` | integer |  | `0` |  | yes |
| 10 | `bookmarks_count` | integer |  | `0` |  | yes |
| 11 | `status` | FeedPostStatus |  | `'active'::FeedPostStatus` |  | **no** |
| 12 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 13 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 14 | `created_by` | uuid | null |  |  | yes |
| 15 | `updated_by` | uuid | null |  |  | yes |

Indexes: `feed_posts_created_at_idx` (created_at); **unique** `feed_posts_legacy_id_key` (legacy_id); `feed_posts_status_idx` (status); `feed_posts_user_id_idx` (user_id)

## feed_stories

Module: 4 Wallet, social & engagement · rows: 1 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `media_url` | text | null |  |  | yes |
| 5 | `content` | text | null |  |  | yes |
| 6 | `expires_at` | timestamp(3) without time zone |  |  |  | yes |
| 7 | `views_count` | integer |  | `0` |  | yes |
| 8 | `status` | FeedStoryStatus |  | `'active'::FeedStoryStatus` |  | **no** |
| 9 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 10 | `created_by` | uuid | null |  |  | yes |
| 11 | `updated_by` | uuid | null |  |  | yes |

Indexes: `feed_stories_created_at_idx` (created_at); `feed_stories_expires_at_idx` (expires_at); **unique** `feed_stories_legacy_id_key` (legacy_id); `feed_stories_status_idx` (status); `feed_stories_user_id_idx` (user_id)

## notifications

Module: 4 Wallet, social & engagement · rows: 1 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `title` | text |  |  |  | yes |
| 5 | `message` | text |  |  |  | yes |
| 6 | `type` | NotificationType |  | `'info'::NotificationType` |  | **no** |
| 7 | `status` | NotificationStatus |  | `'unread'::NotificationStatus` |  | **no** |
| 8 | `read_at` | timestamp(3) without time zone | null |  |  | yes |
| 9 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `notifications_created_at_idx` (created_at); **unique** `notifications_legacy_id_key` (legacy_id); `notifications_status_idx` (status); `notifications_type_idx` (type); `notifications_user_id_idx` (user_id)

## password_resets

Module: 4 Wallet, social & engagement · rows: 22 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `token` | text |  |  |  | yes |
| 5 | `expires_at` | timestamp(3) without time zone |  |  |  | yes |
| 6 | `used_at` | timestamp(3) without time zone | null |  |  | yes |
| 7 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `password_resets_expires_at_idx` (expires_at); **unique** `password_resets_legacy_id_key` (legacy_id); `password_resets_token_idx` (token); **unique** `password_resets_token_key` (token); `password_resets_user_id_idx` (user_id)

## user_bookmarks

Module: 4 Wallet, social & engagement · rows: 9 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `post_id` | uuid |  |  | FK → feed_posts.id (U:CASCADE  D:CASCADE) | yes |
| 5 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: **unique** `user_bookmarks_legacy_id_key` (legacy_id); `user_bookmarks_post_id_idx` (post_id); `user_bookmarks_user_id_idx` (user_id); **unique** `user_bookmarks_user_id_post_id_key` (user_id, post_id)

## user_onboardings

Module: 4 Wallet, social & engagement · rows: 1 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `step` | text |  |  |  | yes |
| 5 | `completed` | boolean |  | `false` |  | yes |
| 6 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 7 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: **unique** `user_onboardings_legacy_id_key` (legacy_id); `user_onboardings_step_idx` (step); `user_onboardings_user_id_idx` (user_id)

## user_points

Module: 4 Wallet, social & engagement · rows: 1 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `points` | integer |  |  |  | yes |
| 5 | `reason` | text | null |  |  | yes |
| 6 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `user_points_created_at_idx` (created_at); **unique** `user_points_legacy_id_key` (legacy_id); `user_points_user_id_idx` (user_id)

## user_referrals

Module: 4 Wallet, social & engagement · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `referrer_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `referred_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 5 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: **unique** `user_referrals_legacy_id_key` (legacy_id); `user_referrals_referred_id_idx` (referred_id); `user_referrals_referrer_id_idx` (referrer_id); **unique** `user_referrals_referrer_id_referred_id_key` (referrer_id, referred_id)

## user_relationships

Module: 4 Wallet, social & engagement · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `follower_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `following_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 5 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: **unique** `user_relationships_follower_id_following_id_key` (follower_id, following_id); `user_relationships_follower_id_idx` (follower_id); `user_relationships_following_id_idx` (following_id); **unique** `user_relationships_legacy_id_key` (legacy_id)

## user_rewards

Module: 4 Wallet, social & engagement · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `reward_type` | text |  |  |  | yes |
| 5 | `amount` | numeric(10,2) | null |  |  | yes |
| 6 | `points` | integer | null |  |  | yes |
| 7 | `description` | text | null |  |  | yes |
| 8 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `user_rewards_created_at_idx` (created_at); **unique** `user_rewards_legacy_id_key` (legacy_id); `user_rewards_reward_type_idx` (reward_type); `user_rewards_user_id_idx` (user_id)

## wallets

Module: 4 Wallet, social & engagement · rows: 1330 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `legacy_id` | bigint | null |  |  | yes |
| 3 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `code` | text | null |  |  | yes |
| 5 | `type` | WalletType |  | `'regular'::WalletType` |  | **no** |
| 6 | `is_joint` | boolean |  | `false` |  | yes |
| 7 | `balance` | numeric(15,2) |  | `0` |  | yes |
| 8 | `currency` | text |  | `'RWF'::text` |  | yes |
| 9 | `status` | WalletStatus |  | `'active'::WalletStatus` |  | **no** |
| 10 | `is_default` | boolean |  | `false` |  | yes |
| 11 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 12 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 13 | `created_by` | uuid | null |  |  | yes |
| 14 | `updated_by` | uuid | null |  |  | yes |

Indexes: `wallets_account_id_idx` (account_id); `wallets_code_idx` (code); **unique** `wallets_code_key` (code); `wallets_is_default_idx` (is_default); **unique** `wallets_legacy_id_key` (legacy_id); `wallets_status_idx` (status)

## accounting_transaction_entries

Module: 5 Accounting & audit · rows: 20324 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `transaction_id` | uuid |  |  | FK → accounting_transactions.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `account_id` | uuid |  |  | FK → chart_of_accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 4 | `debit_amount` | numeric(15,2) | null |  |  | yes |
| 5 | `credit_amount` | numeric(15,2) | null |  |  | yes |
| 6 | `description` | text | null |  |  | yes |
| 7 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `accounting_transaction_entries_account_id_idx` (account_id); `accounting_transaction_entries_transaction_id_idx` (transaction_id)

## accounting_transactions

Module: 5 Accounting & audit · rows: 10162 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `transaction_date` | timestamp(3) without time zone |  |  |  | yes |
| 3 | `reference_number` | text | null |  |  | yes |
| 4 | `description` | text | null |  |  | yes |
| 5 | `total_amount` | numeric(15,2) |  |  |  | yes |
| 6 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 7 | `created_by` | uuid | null |  |  | yes |
| 8 | `dairy_share_pct` | numeric(5,2) | null |  |  | yes |
| 9 | `cost_tags` | text[] |  | `ARRAY[]::text[]` |  | yes |
| 10 | `farm_id` | uuid | null |  |  | yes |

Indexes: `accounting_transactions_created_at_idx` (created_at); `accounting_transactions_farm_id_idx` (farm_id); `accounting_transactions_reference_number_idx` (reference_number); **unique** `accounting_transactions_reference_number_key` (reference_number); `accounting_transactions_transaction_date_idx` (transaction_date)

## audit_logs

Module: 5 Accounting & audit · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `entity_type` | text |  |  |  | yes |
| 3 | `entity_id` | text |  |  |  | yes |
| 4 | `action` | text |  |  |  | yes |
| 5 | `user_id` | uuid | null |  |  | yes |
| 6 | `changes` | jsonb | null |  |  | yes |
| 7 | `ip_address` | text | null |  |  | yes |
| 8 | `user_agent` | text | null |  |  | yes |
| 9 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `audit_logs_action_idx` (action); `audit_logs_created_at_idx` (created_at); `audit_logs_entity_type_entity_id_idx` (entity_type, entity_id); `audit_logs_user_id_idx` (user_id)

## chart_of_accounts

Module: 5 Accounting & audit · rows: 472 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `code` | text |  |  |  | yes |
| 3 | `name` | text |  |  |  | yes |
| 4 | `account_type` | text |  |  |  | yes |
| 5 | `parent_id` | uuid | null |  | FK → chart_of_accounts.id (U:CASCADE  D:SET NULL) | yes |
| 6 | `is_active` | boolean |  | `true` |  | yes |
| 7 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 8 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: `chart_of_accounts_account_type_idx` (account_type); `chart_of_accounts_code_idx` (code); **unique** `chart_of_accounts_code_key` (code); `chart_of_accounts_parent_id_idx` (parent_id)

## charge_applications

Module: 6 Payroll & supplier payments · rows: 4 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `charge_id` | uuid |  |  | FK → charges.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `supplier_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `payslip_id` | uuid |  |  | FK → payroll_payslips.id (U:CASCADE  D:CASCADE) | yes |
| 5 | `amount` | numeric(10,2) |  |  |  | yes |
| 6 | `applied_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `charge_applications_charge_id_idx` (charge_id); **unique** `charge_applications_charge_id_supplier_account_id_key` (charge_id, supplier_account_id); `charge_applications_payslip_id_idx` (payslip_id); `charge_applications_supplier_account_id_idx` (supplier_account_id)

## charge_suppliers

Module: 6 Payroll & supplier payments · rows: 25 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `charge_id` | uuid |  |  | FK → charges.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `supplier_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `charge_suppliers_charge_id_idx` (charge_id); **unique** `charge_suppliers_charge_id_supplier_account_id_key` (charge_id, supplier_account_id); `charge_suppliers_supplier_account_id_idx` (supplier_account_id)

## charges

Module: 6 Payroll & supplier payments · rows: 30 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `customer_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `name` | text |  |  |  | yes |
| 4 | `description` | text | null |  |  | yes |
| 5 | `kind` | text |  |  |  | yes |
| 6 | `amount_type` | text |  |  |  | yes |
| 7 | `amount` | numeric(10,2) |  |  |  | yes |
| 8 | `recurrence` | text | null |  |  | yes |
| 9 | `apply_to_all_suppliers` | boolean |  | `true` |  | yes |
| 10 | `effective_from` | timestamp(3) without time zone | null |  |  | yes |
| 11 | `effective_to` | timestamp(3) without time zone | null |  |  | yes |
| 12 | `is_active` | boolean |  | `true` |  | yes |
| 13 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 14 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 15 | `created_by` | uuid | null |  |  | yes |

Indexes: `charges_customer_account_id_idx` (customer_account_id); `charges_effective_from_idx` (effective_from); `charges_effective_to_idx` (effective_to); `charges_is_active_idx` (is_active); `charges_kind_idx` (kind)

## payroll_deductions

Module: 6 Payroll & supplier payments · rows: 372 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `payslip_id` | uuid |  |  | FK → payroll_payslips.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `deduction_type` | text |  |  |  | yes |
| 4 | `amount` | numeric(10,2) |  |  |  | yes |
| 5 | `description` | text | null |  |  | yes |
| 6 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 7 | `inventory_sale_id` | uuid | null |  | FK → inventory_sales.id (U:CASCADE  D:SET NULL) | yes |
| 8 | `loan_id` | uuid | null |  | FK → loans.id (U:CASCADE  D:SET NULL) | yes |
| 9 | `charge_id` | uuid | null |  | FK → charges.id (U:CASCADE  D:SET NULL) | yes |

Indexes: `payroll_deductions_charge_id_idx` (charge_id); `payroll_deductions_deduction_type_idx` (deduction_type); `payroll_deductions_inventory_sale_id_idx` (inventory_sale_id); `payroll_deductions_loan_id_idx` (loan_id); `payroll_deductions_payslip_id_idx` (payslip_id)

## payroll_payslips

Module: 6 Payroll & supplier payments · rows: 3408 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `run_id` | uuid |  |  | FK → payroll_runs.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `total_deductions` | numeric(15,2) |  |  |  | yes |
| 4 | `status` | text |  |  |  | yes |
| 5 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 6 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 7 | `supplier_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:RESTRICT) | yes |
| 8 | `gross_amount` | numeric(15,2) |  |  |  | yes |
| 9 | `net_amount` | numeric(15,2) |  |  |  | yes |
| 10 | `milk_sales_count` | integer |  | `0` |  | yes |
| 11 | `period_start` | timestamp(3) without time zone |  |  |  | yes |
| 12 | `period_end` | timestamp(3) without time zone |  |  |  | yes |
| 13 | `payroll_supplier_id` | uuid | null |  | FK → payroll_suppliers.id (U:CASCADE  D:SET NULL) | yes |
| 14 | `payment_date` | timestamp(3) without time zone | null |  |  | yes |
| 15 | `paid_by` | uuid | null |  |  | yes |

Indexes: `payroll_payslips_period_end_idx` (period_end); `payroll_payslips_period_start_idx` (period_start); `payroll_payslips_run_id_idx` (run_id); `payroll_payslips_status_idx` (status); `payroll_payslips_supplier_account_id_idx` (supplier_account_id)

## payroll_periods

Module: 6 Payroll & supplier payments · rows: 1 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `period_name` | text |  |  |  | yes |
| 3 | `start_date` | timestamp(3) without time zone |  |  |  | yes |
| 4 | `end_date` | timestamp(3) without time zone |  |  |  | yes |
| 5 | `status` | text |  |  |  | yes |
| 6 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 7 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: `payroll_periods_end_date_idx` (end_date); `payroll_periods_start_date_idx` (start_date); `payroll_periods_status_idx` (status)

## payroll_runs

Module: 6 Payroll & supplier payments · rows: 217 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `period_id` | uuid | null |  | FK → payroll_periods.id (U:CASCADE  D:SET NULL) | yes |
| 3 | `run_date` | timestamp(3) without time zone |  |  |  | yes |
| 4 | `total_amount` | numeric(15,2) |  |  |  | yes |
| 5 | `status` | text |  |  |  | yes |
| 6 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 7 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 8 | `created_by` | uuid | null |  |  | yes |
| 9 | `period_start` | timestamp(3) without time zone | null |  |  | yes |
| 10 | `period_end` | timestamp(3) without time zone | null |  |  | yes |
| 11 | `payment_terms_days` | integer | null |  |  | yes |
| 12 | `run_name` | text | null |  |  | yes |
| 13 | `account_id` | uuid | null |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |

Indexes: `payroll_runs_account_id_idx` (account_id); `payroll_runs_period_end_idx` (period_end); `payroll_runs_period_id_idx` (period_id); `payroll_runs_period_start_idx` (period_start); `payroll_runs_run_date_idx` (run_date); `payroll_runs_status_idx` (status)

## payroll_suppliers

Module: 6 Payroll & supplier payments · rows: 536 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `supplier_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `payment_terms_days` | integer |  | `15` |  | yes |
| 4 | `is_active` | boolean |  | `true` |  | yes |
| 5 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 6 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: `payroll_suppliers_is_active_idx` (is_active); `payroll_suppliers_supplier_account_id_idx` (supplier_account_id); **unique** `payroll_suppliers_supplier_account_id_key` (supplier_account_id)

## inventory_item_categories

Module: 7 Inventory · rows: 3 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `name` | text |  |  |  | yes |
| 3 | `description` | text | null |  |  | yes |
| 4 | `sort_order` | integer |  | `0` |  | yes |
| 5 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 6 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: `inventory_item_categories_sort_order_idx` (sort_order)

## inventory_items

Module: 7 Inventory · rows: 41 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `category_id` | uuid |  |  | FK → inventory_item_categories.id (U:CASCADE  D:RESTRICT) | yes |
| 3 | `name` | text |  |  |  | yes |
| 4 | `code` | text | null |  |  | yes |
| 5 | `unit` | text | null |  |  | yes |
| 6 | `description` | text | null |  |  | yes |
| 7 | `is_active` | boolean |  | `true` |  | yes |
| 8 | `sort_order` | integer |  | `0` |  | yes |
| 9 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 10 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: `inventory_items_category_id_idx` (category_id); `inventory_items_is_active_idx` (is_active); `inventory_items_sort_order_idx` (sort_order)

## inventory_movements

Module: 7 Inventory · rows: 55 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `product_id` | uuid |  |  | FK → products.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `movement_type` | InventoryMovementType |  |  |  | **no** |
| 4 | `quantity` | integer |  |  |  | yes |
| 5 | `reference_type` | InventoryMovementReferenceType |  |  |  | **no** |
| 6 | `reference_id` | uuid | null |  |  | yes |
| 7 | `description` | text | null |  |  | yes |
| 8 | `unit_price` | numeric(10,2) | null |  |  | yes |
| 9 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 10 | `created_by` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |
| 11 | `movement_date` | timestamp(6) with time zone |  | `now()` |  | yes |

Indexes: `inventory_movements_created_at_idx` (created_at); `inventory_movements_movement_date_idx` (movement_date); `inventory_movements_movement_type_idx` (movement_type); `inventory_movements_product_id_idx` (product_id); `inventory_movements_reference_type_idx` (reference_type)

## inventory_sales

Module: 7 Inventory · rows: 49 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `product_id` | uuid |  |  | FK → products.id (U:CASCADE  D:RESTRICT) | yes |
| 3 | `order_id` | uuid | null |  | FK → orders.id (U:CASCADE  D:SET NULL) | yes |
| 4 | `buyer_type` | InventorySaleBuyerType |  |  |  | **no** |
| 5 | `buyer_account_id` | uuid | null |  | FK → accounts.id (U:CASCADE  D:SET NULL) | yes |
| 6 | `buyer_name` | text | null |  |  | yes |
| 7 | `buyer_phone` | text | null |  |  | yes |
| 8 | `quantity` | numeric(10,2) |  |  |  | yes |
| 9 | `unit_price` | numeric(10,2) |  |  |  | yes |
| 10 | `total_amount` | numeric(10,2) |  |  |  | yes |
| 11 | `amount_paid` | numeric(10,2) |  | `0` |  | yes |
| 12 | `payment_status` | InventorySalePaymentStatus |  | `'unpaid'::InventorySalePaymentStatus` |  | **no** |
| 13 | `sale_date` | timestamp(3) without time zone |  |  |  | yes |
| 14 | `notes` | text | null |  |  | yes |
| 15 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 16 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 17 | `created_by` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |

Indexes: `inventory_sales_buyer_account_id_idx` (buyer_account_id); `inventory_sales_buyer_type_idx` (buyer_type); `inventory_sales_order_id_idx` (order_id); `inventory_sales_payment_status_idx` (payment_status); `inventory_sales_product_id_idx` (product_id); `inventory_sales_sale_date_idx` (sale_date)

## loan_repayments

Module: 8 Loans · rows: 81 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `loan_id` | uuid |  |  | FK → loans.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `amount` | numeric(15,2) |  |  |  | yes |
| 4 | `repayment_date` | timestamp(3) without time zone |  |  |  | yes |
| 5 | `notes` | text | null |  |  | yes |
| 6 | `source` | text |  | `'direct'::text` |  | yes |
| 7 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `loan_repayments_loan_id_idx` (loan_id); `loan_repayments_repayment_date_idx` (repayment_date)

## loans

Module: 8 Loans · rows: 76 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `lender_account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `borrower_type` | text |  |  |  | yes |
| 4 | `borrower_account_id` | uuid | null |  | FK → accounts.id (U:CASCADE  D:SET NULL) | yes |
| 5 | `borrower_name` | text | null |  |  | yes |
| 6 | `principal` | numeric(15,2) |  |  |  | yes |
| 7 | `amount_repaid` | numeric(15,2) |  | `0` |  | yes |
| 8 | `currency` | text |  | `'RWF'::text` |  | yes |
| 9 | `status` | text |  | `'active'::text` |  | yes |
| 10 | `disbursement_date` | timestamp(3) without time zone |  |  |  | yes |
| 11 | `due_date` | timestamp(3) without time zone | null |  |  | yes |
| 12 | `notes` | text | null |  |  | yes |
| 13 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 14 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 15 | `created_by` | uuid | null |  |  | yes |

Indexes: `loans_borrower_account_id_idx` (borrower_account_id); `loans_borrower_type_idx` (borrower_type); `loans_disbursement_date_idx` (disbursement_date); `loans_lender_account_id_idx` (lender_account_id); `loans_status_idx` (status)

## locations

Module: 9 Geography & supervision · rows: 17437 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `code` | character varying(30) |  |  |  | yes |
| 3 | `name` | character varying(255) |  |  |  | yes |
| 4 | `location_type` | LocationType |  |  |  | **no** |
| 5 | `parent_id` | uuid | null |  | FK → locations.id (U:RESTRICT  D:RESTRICT) | yes |

Indexes: `locations_location_type_idx` (location_type); `locations_parent_id_idx` (parent_id)

## regional_supervisor_districts

Module: 9 Geography & supervision · rows: 0 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  | `gen_random_uuid()` | PK | yes |
| 2 | `user_id` | uuid |  |  | FK → users.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `district_location_id` | uuid |  |  | FK → locations.id (U:CASCADE  D:CASCADE) | yes |
| 4 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `regional_supervisor_districts_district_location_id_idx` (district_location_id); **unique** `regional_supervisor_districts_user_id_district_location_id_key` (user_id, district_location_id); `regional_supervisor_districts_user_id_idx` (user_id)

## animal_breeding

Module: 10 Farms & cattle · rows: 5 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `animal_id` | uuid |  |  | FK → animals.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `breeding_date` | date |  |  |  | yes |
| 4 | `method` | BreedingMethod |  |  |  | **no** |
| 5 | `bull_animal_id` | uuid | null |  | FK → animals.id (U:CASCADE  D:SET NULL) | yes |
| 6 | `bull_name` | text | null |  |  | yes |
| 7 | `semen_code` | text | null |  |  | yes |
| 8 | `expected_calving_date` | date | null |  |  | yes |
| 9 | `outcome` | BreedingOutcome | null | `'unknown'::BreedingOutcome` |  | **no** |
| 10 | `notes` | text | null |  |  | yes |
| 11 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 12 | `created_by` | uuid | null |  |  | yes |
| 13 | `heat_date` | date | null |  |  | yes |

Indexes: `animal_breeding_animal_id_idx` (animal_id); `animal_breeding_breeding_date_idx` (breeding_date); `animal_breeding_expected_calving_date_idx` (expected_calving_date)

## animal_calving

Module: 10 Farms & cattle · rows: 3 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `mother_id` | uuid |  |  | FK → animals.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `calving_date` | date |  |  |  | yes |
| 4 | `calf_id` | uuid | null |  | FK → animals.id (U:CASCADE  D:SET NULL) | yes |
| 5 | `outcome` | CalvingOutcome |  |  |  | **no** |
| 6 | `gender` | AnimalGender | null |  |  | **no** |
| 7 | `weight_kg` | numeric(6,2) | null |  |  | yes |
| 8 | `notes` | text | null |  |  | yes |
| 9 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 10 | `created_by` | uuid | null |  |  | yes |

Indexes: `animal_calving_calf_id_idx` (calf_id); `animal_calving_calving_date_idx` (calving_date); `animal_calving_mother_id_idx` (mother_id)

## animal_health

Module: 10 Farms & cattle · rows: 28 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `animal_id` | uuid |  |  | FK → animals.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `event_type` | HealthEventType |  |  |  | **no** |
| 4 | `event_date` | timestamp(3) without time zone |  |  |  | yes |
| 5 | `description` | text |  |  |  | yes |
| 6 | `diagnosis` | text | null |  |  | yes |
| 7 | `treatment` | text | null |  |  | yes |
| 8 | `medicine_name` | text | null |  |  | yes |
| 9 | `dosage` | text | null |  |  | yes |
| 10 | `administered_by` | text | null |  |  | yes |
| 11 | `next_due_date` | timestamp(3) without time zone | null |  |  | yes |
| 12 | `cost` | numeric(10,2) | null |  |  | yes |
| 13 | `notes` | text | null |  |  | yes |
| 14 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 15 | `created_by` | uuid | null |  |  | yes |
| 16 | `vet_first_name` | text | null |  |  | yes |
| 17 | `vet_last_name` | text | null |  |  | yes |
| 18 | `vet_phone` | text | null |  |  | yes |
| 19 | `vet_user_id` | uuid | null |  | FK → users.id (U:CASCADE  D:SET NULL) | yes |

Indexes: `animal_health_animal_id_idx` (animal_id); `animal_health_event_date_idx` (event_date); `animal_health_event_type_idx` (event_type); `animal_health_next_due_date_idx` (next_due_date); `animal_health_vet_user_id_idx` (vet_user_id)

## animal_weights

Module: 10 Farms & cattle · rows: 49 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `animal_id` | uuid |  |  | FK → animals.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `weight_kg` | numeric(6,2) |  |  |  | yes |
| 4 | `recorded_at` | timestamp(3) without time zone |  |  |  | yes |
| 5 | `notes` | text | null |  |  | yes |
| 6 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 7 | `created_by` | uuid | null |  |  | yes |

Indexes: `animal_weights_animal_id_idx` (animal_id); `animal_weights_recorded_at_idx` (recorded_at)

## animals

Module: 10 Farms & cattle · rows: 25 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `tag_number` | text |  |  |  | yes |
| 4 | `name` | text | null |  |  | yes |
| 5 | `gender` | AnimalGender |  |  |  | **no** |
| 6 | `date_of_birth` | timestamp(3) without time zone |  |  |  | yes |
| 7 | `source` | AnimalSource |  |  |  | **no** |
| 8 | `purchase_date` | timestamp(3) without time zone | null |  |  | yes |
| 9 | `purchase_price` | numeric(10,2) | null |  |  | yes |
| 10 | `mother_id` | uuid | null |  | FK → animals.id (U:CASCADE  D:SET NULL) | yes |
| 11 | `father_id` | uuid | null |  | FK → animals.id (U:CASCADE  D:SET NULL) | yes |
| 12 | `status` | AnimalStatus |  | `'active'::AnimalStatus` |  | **no** |
| 13 | `photo_url` | text | null |  |  | yes |
| 14 | `notes` | text | null |  |  | yes |
| 15 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 16 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 17 | `created_by` | uuid | null |  |  | yes |
| 18 | `farm_id` | uuid | null |  | FK → farms.id (U:SET NULL  D:SET NULL) | yes |
| 19 | `breed_id` | uuid |  |  | FK → breeds.id (U:CASCADE  D:RESTRICT) | yes |
| 20 | `species_id` | uuid |  |  | FK → species.id (U:CASCADE  D:RESTRICT) | yes |

Indexes: `animals_account_id_idx` (account_id); **unique** `animals_account_id_tag_number_key` (account_id, tag_number); `animals_breed_id_idx` (breed_id); `animals_farm_id_idx` (farm_id); `animals_gender_idx` (gender); `animals_species_id_idx` (species_id); `animals_status_idx` (status)

## breeds

Module: 10 Farms & cattle · rows: 28 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `name` | text |  |  |  | yes |
| 3 | `code` | text |  |  |  | yes |
| 4 | `description` | text | null |  |  | yes |
| 5 | `created_at` | timestamp(6) with time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 6 | `species_id` | uuid |  |  | FK → species.id (U:CASCADE  D:RESTRICT) | yes |

Indexes: `breeds_code_idx` (code); **unique** `breeds_code_key` (code); `breeds_species_id_idx` (species_id)

## farm_species_focus

Module: 10 Farms & cattle · rows: 9 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `farm_id` | uuid |  |  | PK; FK → farms.id (U:CASCADE  D:CASCADE) | yes |
| 2 | `species_id` | uuid |  |  | PK; FK → species.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `modes` | FarmProductionMode[] | null |  |  | **no** |

Indexes: `farm_species_focus_species_id_idx` (species_id)

## farms

Module: 10 Farms & cattle · rows: 13 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `name` | text |  |  |  | yes |
| 4 | `code` | text | null |  |  | yes |
| 5 | `description` | text | null |  |  | yes |
| 6 | `location` | text | null |  |  | yes |
| 7 | `status` | FarmStatus |  | `'active'::FarmStatus` |  | **no** |
| 8 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 9 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 10 | `created_by` | uuid | null |  |  | yes |
| 11 | `location_id` | uuid | null |  | FK → locations.id (U:CASCADE  D:SET NULL) | yes |

Indexes: `farms_account_id_idx` (account_id); `farms_location_id_idx` (location_id); `farms_status_idx` (status)

## species

Module: 10 Farms & cattle · rows: 4 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  |  | PK | yes |
| 2 | `code` | character varying(50) |  |  |  | yes |
| 3 | `name` | character varying(255) |  |  |  | yes |
| 4 | `description` | text | null |  |  | yes |
| 5 | `sort_order` | integer |  | `0` |  | yes |
| 6 | `created_at` | timestamp(6) with time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: `species_code_idx` (code); **unique** `species_code_key` (code)

## flock_daily_records

Module: 11 Poultry · rows: 1 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  | `gen_random_uuid()` | PK | yes |
| 2 | `flock_id` | uuid |  |  | FK → poultry_flocks.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `record_date` | date |  |  |  | yes |
| 4 | `eggs_collected` | integer |  | `0` |  | yes |
| 5 | `mortality_count` | integer |  | `0` |  | yes |
| 6 | `notes` | text | null |  |  | yes |
| 7 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 8 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |

Indexes: **unique** `flock_daily_records_flock_id_record_date_key` (flock_id, record_date); `flock_daily_records_record_date_idx` (record_date)

## flock_movements

Module: 11 Poultry · rows: 1 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  | `gen_random_uuid()` | PK | yes |
| 2 | `flock_id` | uuid |  |  | FK → poultry_flocks.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `movement_date` | date |  |  |  | yes |
| 4 | `type` | FlockMovementType |  |  |  | **no** |
| 5 | `quantity` | integer |  |  |  | yes |
| 6 | `notes` | text | null |  |  | yes |
| 7 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 8 | `created_by` | uuid | null |  |  | yes |

Indexes: `flock_movements_flock_id_idx` (flock_id); `flock_movements_movement_date_idx` (movement_date)

## poultry_flocks

Module: 11 Poultry · rows: 1 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  | `gen_random_uuid()` | PK | yes |
| 2 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `farm_id` | uuid | null |  | FK → farms.id (U:CASCADE  D:SET NULL) | yes |
| 4 | `breed_id` | uuid | null |  | FK → breeds.id (U:CASCADE  D:SET NULL) | yes |
| 5 | `name` | text |  |  |  | yes |
| 6 | `code` | text | null |  |  | yes |
| 7 | `started_at` | date |  |  |  | yes |
| 8 | `opening_head_count` | integer |  |  |  | yes |
| 9 | `current_head_count` | integer |  |  |  | yes |
| 10 | `status` | PoultryFlockStatus |  | `'active'::PoultryFlockStatus` |  | **no** |
| 11 | `notes` | text | null |  |  | yes |
| 12 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 13 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 14 | `created_by` | uuid | null |  |  | yes |

Indexes: `poultry_flocks_account_id_idx` (account_id); `poultry_flocks_farm_id_idx` (farm_id)

## pig_batch_weights

Module: 12 Pigs · rows: 1 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  | `gen_random_uuid()` | PK | yes |
| 2 | `batch_id` | uuid |  |  | FK → pig_batches.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `weighed_date` | date |  |  |  | yes |
| 4 | `avg_weight_kg` | numeric(8,2) |  |  |  | yes |
| 5 | `min_weight_kg` | numeric(8,2) | null |  |  | yes |
| 6 | `max_weight_kg` | numeric(8,2) | null |  |  | yes |
| 7 | `animals_weighed` | integer | null |  |  | yes |
| 8 | `weight_band` | character varying(64) | null |  |  | yes |
| 9 | `notes` | text | null |  |  | yes |
| 10 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |

Indexes: **unique** `pig_batch_weights_batch_id_weighed_date_key` (batch_id, weighed_date)

## pig_batches

Module: 12 Pigs · rows: 1 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  | `gen_random_uuid()` | PK | yes |
| 2 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `farm_id` | uuid | null |  | FK → farms.id (U:CASCADE  D:SET NULL) | yes |
| 4 | `breed_id` | uuid | null |  | FK → breeds.id (U:CASCADE  D:SET NULL) | yes |
| 5 | `name` | text |  |  |  | yes |
| 6 | `code` | text | null |  |  | yes |
| 7 | `started_at` | date |  |  |  | yes |
| 8 | `opening_head_count` | integer |  |  |  | yes |
| 9 | `current_head_count` | integer |  |  |  | yes |
| 10 | `status` | PigBatchStatus |  | `'active'::PigBatchStatus` |  | **no** |
| 11 | `notes` | text | null |  |  | yes |
| 12 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 13 | `updated_at` | timestamp(3) without time zone |  |  |  | yes |
| 14 | `created_by` | uuid | null |  |  | yes |

Indexes: `pig_batches_account_id_idx` (account_id); `pig_batches_farm_id_idx` (farm_id)

## pig_farrowings

Module: 12 Pigs · rows: 1 · in ERD: yes

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | uuid |  | `gen_random_uuid()` | PK | yes |
| 2 | `account_id` | uuid |  |  | FK → accounts.id (U:CASCADE  D:CASCADE) | yes |
| 3 | `farm_id` | uuid | null |  | FK → farms.id (U:CASCADE  D:SET NULL) | yes |
| 4 | `pig_batch_id` | uuid | null |  | FK → pig_batches.id (U:CASCADE  D:SET NULL) | yes |
| 5 | `sow_animal_id` | uuid | null |  | FK → animals.id (U:CASCADE  D:SET NULL) | yes |
| 6 | `farrowing_date` | date |  |  |  | yes |
| 7 | `live_born` | integer |  | `0` |  | yes |
| 8 | `stillborn` | integer |  | `0` |  | yes |
| 9 | `mummified` | integer |  | `0` |  | yes |
| 10 | `notes` | text | null |  |  | yes |
| 11 | `created_at` | timestamp(3) without time zone |  | `CURRENT_TIMESTAMP` |  | yes |
| 12 | `created_by` | uuid | null |  |  | yes |

Indexes: `pig_farrowings_account_id_idx` (account_id); `pig_farrowings_farm_id_idx` (farm_id); `pig_farrowings_pig_batch_id_idx` (pig_batch_id)

## _prisma_migrations

Module: X Tooling (not business data) · rows: 56 · in ERD: **NO (SQL only)**

| # | Column | Type | Null | Default | Key / references | In ERD |
|--:|---|---|:--:|---|---|:--:|
| 1 | `id` | character varying(36) |  |  | PK | — |
| 2 | `checksum` | character varying(64) |  |  |  | — |
| 3 | `finished_at` | timestamp with time zone | null |  |  | — |
| 4 | `migration_name` | character varying(255) |  |  |  | — |
| 5 | `logs` | text | null |  |  | — |
| 6 | `rolled_back_at` | timestamp with time zone | null |  |  | — |
| 7 | `started_at` | timestamp with time zone |  | `now()` |  | — |
| 8 | `applied_steps_count` | integer |  | `0` |  | — |

Indexes: none besides the primary key.
