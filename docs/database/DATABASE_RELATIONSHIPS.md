# Database Relationships

Sources: `Gemura ERD.svg` and the schema section of `gemura_db_prod_20260523-205341.sql` (PostgreSQL 16.12 dump). Only schema was analysed; no row data is reproduced in these documents (only per-table row counts).

* SQL foreign keys: **154** (8 self-referencing).
* ERD relationship lines: **73** (the SVG has labelled no cardinality or FK names; endpoints were matched to columns by coordinates).
* SQL FKs matched by an ERD line: **70**. SQL FKs **not drawn** in the ERD: **84**.
* ERD lines with **no SQL FK**: 3 (below).

## 1. ERD lines that disagree with the SQL

| ERD line | SQL reality |
|---|---|
| `accounting_transaction_entries.account_id` → `accounts.id` | SQL FK is to **`chart_of_accounts.id`** (RESTRICT). The ERD line is wrong/misleading. |
| `accounting_transactions.farm_id` → `farms.id` | **No FK constraint** in SQL (column is only indexed). |
| `audit_logs.user_id` → `users.id` | **No FK constraint** in SQL (deliberate for an audit table, or an omission – needs confirmation). |

## 2. SQL foreign keys not drawn in the ERD

| Table.column | → References | ON UPDATE / DELETE |
|---|---|---|
| account_memberships.created_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| account_memberships.updated_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| accounting_transaction_entries.account_id | chart_of_accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| accounting_transaction_entries.transaction_id | accounting_transactions.id | ON UPDATE CASCADE ON DELETE CASCADE |
| accounts.created_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| accounts.operational_district_id | locations.id | ON UPDATE CASCADE ON DELETE SET NULL |
| accounts.operational_location_id | locations.id | ON UPDATE CASCADE ON DELETE SET NULL |
| accounts.parent_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL |
| accounts.regional_supervisor_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| accounts.updated_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| animal_breeding.bull_animal_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL |
| animal_calving.calf_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL |
| animal_calving.mother_id | animals.id | ON UPDATE CASCADE ON DELETE CASCADE |
| animal_health.vet_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| animals.father_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL |
| animals.mother_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL |
| api_keys.created_by_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| charge_applications.payslip_id | payroll_payslips.id | ON UPDATE CASCADE ON DELETE CASCADE |
| charge_applications.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| charge_suppliers.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| charges.customer_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| chart_of_accounts.parent_id | chart_of_accounts.id | ON UPDATE CASCADE ON DELETE SET NULL |
| feed_comments.parent_comment_id | feed_comments.id | ON UPDATE CASCADE ON DELETE CASCADE |
| feed_comments.post_id | feed_posts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| feed_interactions.post_id | feed_posts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| feed_interactions.story_id | feed_stories.id | ON UPDATE CASCADE ON DELETE CASCADE |
| feed_post_categories.category_id | categories.id | ON UPDATE CASCADE ON DELETE CASCADE |
| feed_post_categories.post_id | feed_posts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| flock_daily_records.flock_id | poultry_flocks.id | ON UPDATE CASCADE ON DELETE CASCADE |
| flock_movements.flock_id | poultry_flocks.id | ON UPDATE CASCADE ON DELETE CASCADE |
| inventory_items.category_id | inventory_item_categories.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| inventory_movements.created_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| inventory_sales.buyer_account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL |
| inventory_sales.created_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| loans.borrower_account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL |
| loans.lender_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| locations.parent_id | locations.id | ON UPDATE RESTRICT ON DELETE RESTRICT |
| mcc_credit_events.farmer_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| mcc_credit_events.mcc_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| mcc_credit_events.mcc_gate_delivery_id | mcc_gate_deliveries.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| mcc_gate_deliveries.mcc_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| mcc_gate_deliveries.recorded_by_user_id | users.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| mcc_gate_deliveries.source_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| mcc_manifest_lines.farmer_supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| mcc_manifest_lines.manifest_id | mcc_milk_manifests.id | ON UPDATE CASCADE ON DELETE CASCADE |
| mcc_milk_manifests.gate_delivery_id | mcc_gate_deliveries.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| mcc_milk_manifests.mcc_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| mcc_milk_manifests.umucunda_supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| mcc_milk_test_results.manifest_line_id | mcc_manifest_lines.id | ON UPDATE CASCADE ON DELETE SET NULL |
| mcc_milk_test_results.mcc_gate_delivery_id | mcc_gate_deliveries.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| mcc_milk_test_results.tested_by_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| mcc_onboarding_submissions.linked_account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL |
| mcc_onboarding_submissions.linked_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| mcc_onboarding_submissions.reviewed_by_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| mcc_staff_shifts.mcc_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| milk_sales.customer_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| milk_sales.mcc_gate_delivery_id | mcc_gate_deliveries.id | ON UPDATE CASCADE ON DELETE SET NULL |
| milk_sales.recorded_by | users.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| milk_sales.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| payroll_deductions.payslip_id | payroll_payslips.id | ON UPDATE CASCADE ON DELETE CASCADE |
| payroll_payslips.run_id | payroll_runs.id | ON UPDATE CASCADE ON DELETE CASCADE |
| payroll_payslips.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT |
| payroll_runs.period_id | payroll_periods.id | ON UPDATE CASCADE ON DELETE SET NULL |
| payroll_suppliers.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| pig_batch_weights.batch_id | pig_batches.id | ON UPDATE CASCADE ON DELETE CASCADE |
| pig_farrowings.pig_batch_id | pig_batches.id | ON UPDATE CASCADE ON DELETE SET NULL |
| pig_farrowings.sow_animal_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL |
| product_categories.category_id | categories.id | ON UPDATE CASCADE ON DELETE CASCADE |
| regional_supervisor_districts.district_location_id | locations.id | ON UPDATE CASCADE ON DELETE CASCADE |
| supplier_milk_onboardings.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE |
| supplier_transfers.mcc_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| supplier_transfers.milk_sale_id | milk_sales.id | ON UPDATE CASCADE ON DELETE SET NULL |
| supplier_transfers.supplier_user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE |
| suppliers_customers.customer_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| suppliers_customers.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| user_accounts.linked_umucunda_supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL |
| user_bookmarks.post_id | feed_posts.id | ON UPDATE CASCADE ON DELETE CASCADE |
| user_referrals.referred_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE |
| user_referrals.referrer_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE |
| user_relationships.follower_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE |
| user_relationships.following_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE |
| users.created_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL |
| users.default_account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL |
| users.updated_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL |

## 3. Complete SQL foreign-key list by module


### 1 Identity, access & organisation

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| account_memberships.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| account_memberships.created_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| account_memberships.updated_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| account_memberships.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| accounts.created_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| accounts.operational_district_id | locations.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| accounts.operational_location_id | locations.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| accounts.parent_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| accounts.regional_supervisor_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| accounts.updated_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| platform_role_permissions.platform_permission_id | platform_permissions.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| platform_role_permissions.platform_role_id | platform_roles.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| suppliers_customers.customer_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| suppliers_customers.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| user_accounts.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| user_accounts.linked_umucunda_supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| user_accounts.platform_role_id | platform_roles.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| user_accounts.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| users.created_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| users.default_account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| users.updated_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |

### 2 Milk collection & MCC

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| mcc_cooling_tank_profiles.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| mcc_credit_events.farmer_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_credit_events.mcc_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_credit_events.mcc_gate_delivery_id | mcc_gate_deliveries.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_credit_events.mcc_milk_manifest_id | mcc_milk_manifests.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| mcc_credit_events.mcc_milk_test_result_id | mcc_milk_test_results.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| mcc_facility_snapshots.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| mcc_gate_deliveries.mcc_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_gate_deliveries.recorded_by_user_id | users.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_gate_deliveries.source_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_manifest_lines.farmer_supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_manifest_lines.manifest_id | mcc_milk_manifests.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| mcc_milk_manifests.gate_delivery_id | mcc_gate_deliveries.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_milk_manifests.mcc_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_milk_manifests.umucunda_supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_milk_test_results.manifest_line_id | mcc_manifest_lines.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| mcc_milk_test_results.mcc_gate_delivery_id | mcc_gate_deliveries.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_milk_test_results.tested_by_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| mcc_onboarding_submissions.linked_account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| mcc_onboarding_submissions.linked_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| mcc_onboarding_submissions.reviewed_by_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| mcc_operational_profiles.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| mcc_staff_shifts.mcc_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| mcc_staff_shifts.user_id | users.id | ON UPDATE CASCADE ON DELETE RESTRICT | yes |
| milk_productions.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| milk_productions.animal_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| milk_productions.farm_id | farms.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| milk_sales.animal_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| milk_sales.customer_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| milk_sales.mcc_gate_delivery_id | mcc_gate_deliveries.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| milk_sales.mcc_manifest_line_id | mcc_manifest_lines.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| milk_sales.milk_production_id | milk_productions.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| milk_sales.recorded_by | users.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| milk_sales.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| supplier_milk_onboardings.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| supplier_transfers.mcc_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| supplier_transfers.milk_sale_id | milk_sales.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| supplier_transfers.supplier_user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |

### 3 Marketplace & products

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| order_items.order_id | orders.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| order_items.product_id | products.id | ON UPDATE CASCADE ON DELETE RESTRICT | yes |
| orders.account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | yes |
| product_categories.category_id | categories.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| product_categories.product_id | products.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| product_images.product_id | products.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| products.account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| products.inventory_item_id | inventory_items.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |

### 4 Wallet, social & engagement

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| api_keys.account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| api_keys.created_by_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| feed_comments.parent_comment_id | feed_comments.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| feed_comments.post_id | feed_posts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| feed_comments.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| feed_interactions.post_id | feed_posts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| feed_interactions.story_id | feed_stories.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| feed_interactions.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| feed_post_categories.category_id | categories.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| feed_post_categories.post_id | feed_posts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| feed_posts.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| feed_stories.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| notifications.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| password_resets.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| user_bookmarks.post_id | feed_posts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| user_bookmarks.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| user_onboardings.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| user_points.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| user_referrals.referred_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| user_referrals.referrer_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| user_relationships.follower_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| user_relationships.following_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| user_rewards.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| wallets.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |

### 5 Accounting & audit

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| accounting_transaction_entries.account_id | chart_of_accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| accounting_transaction_entries.transaction_id | accounting_transactions.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| chart_of_accounts.parent_id | chart_of_accounts.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |

### 6 Payroll & supplier payments

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| charge_applications.charge_id | charges.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| charge_applications.payslip_id | payroll_payslips.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| charge_applications.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| charge_suppliers.charge_id | charges.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| charge_suppliers.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| charges.customer_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| payroll_deductions.charge_id | charges.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| payroll_deductions.inventory_sale_id | inventory_sales.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| payroll_deductions.loan_id | loans.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| payroll_deductions.payslip_id | payroll_payslips.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| payroll_payslips.payroll_supplier_id | payroll_suppliers.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| payroll_payslips.run_id | payroll_runs.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| payroll_payslips.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| payroll_runs.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| payroll_runs.period_id | payroll_periods.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| payroll_suppliers.supplier_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |

### 7 Inventory

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| inventory_items.category_id | inventory_item_categories.id | ON UPDATE CASCADE ON DELETE RESTRICT | **no** |
| inventory_movements.created_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| inventory_movements.product_id | products.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| inventory_sales.buyer_account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| inventory_sales.created_by | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| inventory_sales.order_id | orders.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| inventory_sales.product_id | products.id | ON UPDATE CASCADE ON DELETE RESTRICT | yes |

### 8 Loans

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| loan_repayments.loan_id | loans.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| loans.borrower_account_id | accounts.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| loans.lender_account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |

### 9 Geography & supervision

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| locations.parent_id | locations.id | ON UPDATE RESTRICT ON DELETE RESTRICT | **no** |
| regional_supervisor_districts.district_location_id | locations.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| regional_supervisor_districts.user_id | users.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |

### 10 Farms & cattle

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| animal_breeding.animal_id | animals.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| animal_breeding.bull_animal_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| animal_calving.calf_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| animal_calving.mother_id | animals.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| animal_health.animal_id | animals.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| animal_health.vet_user_id | users.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| animal_weights.animal_id | animals.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| animals.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| animals.breed_id | breeds.id | ON UPDATE CASCADE ON DELETE RESTRICT | yes |
| animals.farm_id | farms.id | ON UPDATE SET NULL ON DELETE SET NULL | yes |
| animals.father_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| animals.mother_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| animals.species_id | species.id | ON UPDATE CASCADE ON DELETE RESTRICT | yes |
| breeds.species_id | species.id | ON UPDATE CASCADE ON DELETE RESTRICT | yes |
| farm_species_focus.farm_id | farms.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| farm_species_focus.species_id | species.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| farms.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| farms.location_id | locations.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |

### 11 Poultry

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| flock_daily_records.flock_id | poultry_flocks.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| flock_movements.flock_id | poultry_flocks.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| poultry_flocks.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| poultry_flocks.breed_id | breeds.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| poultry_flocks.farm_id | farms.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |

### 12 Pigs

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|
| pig_batch_weights.batch_id | pig_batches.id | ON UPDATE CASCADE ON DELETE CASCADE | **no** |
| pig_batches.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| pig_batches.breed_id | breeds.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| pig_batches.farm_id | farms.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| pig_farrowings.account_id | accounts.id | ON UPDATE CASCADE ON DELETE CASCADE | yes |
| pig_farrowings.farm_id | farms.id | ON UPDATE CASCADE ON DELETE SET NULL | yes |
| pig_farrowings.pig_batch_id | pig_batches.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |
| pig_farrowings.sow_animal_id | animals.id | ON UPDATE CASCADE ON DELETE SET NULL | **no** |

### X Tooling (not business data)

| Table.column | → References | Rule | In ERD |
|---|---|---|:--:|

## 4. Self-referencing relationships

* `accounts.parent_id` → `accounts.id` (ON UPDATE CASCADE ON DELETE SET NULL)
* `animals.father_id` → `animals.id` (ON UPDATE CASCADE ON DELETE SET NULL)
* `animals.mother_id` → `animals.id` (ON UPDATE CASCADE ON DELETE SET NULL)
* `chart_of_accounts.parent_id` → `chart_of_accounts.id` (ON UPDATE CASCADE ON DELETE SET NULL)
* `feed_comments.parent_comment_id` → `feed_comments.id` (ON UPDATE CASCADE ON DELETE CASCADE)
* `locations.parent_id` → `locations.id` (ON UPDATE RESTRICT ON DELETE RESTRICT)
* `users.created_by` → `users.id` (ON UPDATE CASCADE ON DELETE SET NULL)
* `users.updated_by` → `users.id` (ON UPDATE CASCADE ON DELETE SET NULL)

## 5. Circular dependencies (multi-table)

* accounts, users

## 6. Most-referenced tables

| Table | Inbound FKs |
|---|--:|
| accounts | 41 |
| users | 36 |
| animals | 11 |
| farms | 6 |
| locations | 5 |
| products | 5 |
| feed_posts | 4 |
| mcc_gate_deliveries | 4 |
| breeds | 3 |
| species | 3 |

## 7. Cascade behaviour summary

| ON DELETE | count |
|---|--:|
| CASCADE | 72 |
| SET NULL | 56 |
| RESTRICT | 26 |
