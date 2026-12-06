# Account Isolation

Goal: a user of Account A can never read or change Account B's farms, livestock, poultry, pigs, finances or any other business data by changing a URL, an ID or a request parameter. Isolation is enforced in the **data layer first** and re-checked by policies; hiding navigation items is never relied upon.

## 1. Defence in depth

| # | Control | Where | Failure mode when bypassed |
|---|---|---|---|
| 1 | Active account is resolved server-side from the session and re-validated each request | `EnsureActiveAccount` middleware + `ActiveAccountContext` | No account → 403/redirect |
| 2 | **Global query scope** adds `account_id = <active account>` to every query of account-owned models; with **no** context it adds `1 = 0` (fail closed) | `BelongsToAccount` / `ActiveAccountScope` | Foreign IDs behave as *not found* (404) |
| 3 | Child tables without `account_id` are scoped through their parent (`animal_weights → animals`, `flock_daily_records → poultry_flocks`, …) | `ScopedThroughParent` / `ParentAccountScope` | Same |
| 4 | Route-model binding uses the scoped query | Laravel binding | 404, no information leak |
| 5 | Policies verify permission **and** `resource.account_id == active account` | `AccountResourcePolicy` | 403 |
| 6 | Validation rules for foreign keys in requests use the scoped query | `ExistsInActiveAccount` rule | Validation error |
| 7 | New records receive `account_id` from the context, never from input | `BelongsToAccount::creating` | Mismatch → exception |
| 8 | Tests: cross-account access for every protected model | `tests/Feature/Authorization` | CI failure |

## 2. Context modes

| Mode | Set by | Scope behaviour | Writes |
|---|---|---|---|
| `none` (default) | nothing | **no rows** (`1 = 0`) | impossible |
| `account(id)` | `EnsureActiveAccount` after validating membership | only account `id` | allowed per permission |
| `support(id)` | platform user via `platform.account_data.view`, explicit & audited | only account `id` | **denied** (policies allow `view*` only) |
| `unscoped` | `ActiveAccountContext::runUnscoped()` — system code only (seeders, importers, scheduled jobs) | all rows | caller's responsibility; never reachable from a request |

## 3. Models covered in Phase 2
Directly scoped (`account_id`): `Farm`, `Animal`, `PoultryFlock`, `PigBatch`, `PigFarrowing`.
Scoped through a parent: `AnimalWeight`, `AnimalHealth`, `AnimalBreeding`, `AnimalCalving` (via mother), `FlockDailyRecord`, `FlockMovement` (via flock), `PigBatchWeight` (via batch).
Not account-owned (global reference data): `Species`, `Breed`. `FarmSpeciesFocus` is scoped through `Farm`.
Every later module must add the trait to its `account_id` tables before shipping; a test lists all tables having an `account_id` column and fails if one is neither scoped nor on an explicit allow-list.

## 4. Cross-account references
A record in Account A must not point at a record of Account B (e.g. `animals.farm_id`, `animals.mother_id`). The database cannot enforce this (the FKs are single-column), so it is enforced in the application: the `ExistsInActiveAccount` rule is mandatory for such input, and services re-check before writing.

## 5. Platform administration
* Platform permissions never open business records. Listing accounts (`platform.accounts.view`) returns account *directory* data only (id, code, name, type, status).
* **Support access** to an account's records requires `platform.account_data.view`, is *read-only*, is started explicitly with a mandatory written reason (`POST /platform/support`), is **time-limited** (default 30 min, max 60, not renewable) and is audited at start, for every request, at end and at expiry (`support_access_started`, `support_access_request`, `support_access_ended`, `support_access_expired`) with user, account, route, IP and user agent.

## 6. Known limitations
* Reports/aggregates written with the query builder bypass Eloquent scopes. Rule: use models, or `ActiveAccountContext::requireAccountId()` in raw queries (to be linted in code review).
* Console/queue code runs with mode `none` unless it opts in with `runUnscoped()`/`runAs()`.

## 7. Schema findings that affect isolation

**U14 resolved in Phase 4.** Accounting is per-account books on a shared chart; `accounting_transactions.account_id` (nullable, additive, ENH-1) is the owner. Inventory catalogue and payroll periods are platform-managed shared reference data. Payroll configuration (`payroll_suppliers`) is scoped by supplier relationship, payslips by run owner or supplier. The original analysis is kept below.

45 of the 79 tables have no direct FK to `accounts`. Most are children (isolated through their parent, e.g. `animal_weights`, `flock_daily_records`, `order_items`, `payroll_deductions`), user-level data (`notifications`, `feed_*`, `user_*`) or global reference data (`species`, `breeds`, `locations`, `platform_*`, `milk_rejection_reasons`). The following have **no tenant link at all** and need a decision (**U14**) before their phases:

| Table(s) | Observation | Options (need approval) |
|---|---|---|
| `accounting_transactions`, `accounting_transaction_entries`, `chart_of_accounts` | No `account_id`. `accounting_transactions.farm_id` is nullable and has **no FK**; `accounting_transaction_entries.account_id` references `chart_of_accounts`, **not** a tenant account. | Derive tenancy via `farm_id → farms.account_id` (breaks for NULL farm), via `created_by → user → membership`, or add an `account_id` column (schema enhancement #13) |
| `inventory_items`, `inventory_item_categories`, `inventory_movements` | No `account_id` (items link only to categories; movements to items) | Decide whether inventory is global or per-account; adding `account_id` would be a schema change |
| `payroll_periods` | No `account_id` | Same |
| `mcc_milk_test_results`, `loan_repayments`, `order_items` | Isolated through parent | – (ok) |

Until decided, those modules must not ship, and the `account_id` allow-list test documents which tables are pending.
