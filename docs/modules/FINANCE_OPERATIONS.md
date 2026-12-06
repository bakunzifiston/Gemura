# Finance Module (Phase 4)

Tables exercised (17): `chart_of_accounts`, `accounting_transactions`, `accounting_transaction_entries`, `charges`, `charge_suppliers`, `charge_applications`, `payroll_suppliers`, `payroll_periods`, `payroll_runs`, `payroll_payslips`, `payroll_deductions`, `loans`, `loan_repayments`, `wallets`, `inventory_item_categories`, `inventory_items` (+ `audit_logs`).
**Deferred:** `inventory_sales`, `inventory_movements` (they reference `products`; built with the marketplace in Phase 5) and the `inventory_debt` deduction type that depends on them. Financial statements (income statement, balance sheet, cash flow), PDF/Excel exports and KPIs are Phase 6 reporting.

## The one schema enhancement — ENH-1 (decision U14)
**Evidence (production dump, aggregates only):** the ledger is *per-account books on a shared chart*: 10,162 transactions by 64 creators in 65 accounts, ~one creator per account, all with exactly two balanced entries, none with a farm or a reference number; 472 shared chart accounts. But `accounting_transactions` has **no account column**, and `created_by` is ambiguous for users with several accounts, so isolation cannot be derived reliably.
**Decision (delegated authority):** add a **nullable `accounting_transactions.account_id`** (FK → `accounts`, `ON DELETE RESTRICT`, indexed). Purely additive: anything unaware of it keeps working; rows without it are invisible to every account. Declared in `database/reference/schema_enhancements.json`; `SchemaCompatibilityTest` strips exactly the declared items before comparing with the original-schema manifest (and asserts the enhancement exists exactly as declared), so any *other* deviation still fails the build. `php artisan gemura:schema-snapshot --without-enhancements` reproduces the original-schema comparison.
**Not built:** an assignment tool for legacy rows (derive the owner from the creator when unambiguous). No production data has been imported; it needs your approval together with the importer.

## Accounting
* **Chart of accounts** is shared. Platform staff (`platform.chart_of_accounts.manage`) maintain it: unique code, types `Asset|Liability|Equity|Revenue|Expense`, parent of the same type, no cycles, **code/type frozen once postings use the account**, never deleted once used (deactivate). Accounts see it read-only (`accounting.view`).
* **Journal** (`JournalService`): ≥ 2 lines, each with exactly one positive amount, **total debits = total credits to the cent** (bcmath), active chart accounts only, atomic, unique reference `JV-YYYYMMDD-XXXXXX`, farm allocation (own farms only), dairy share 0–100, normalised cost tags (reserved prefixes refused). The form renders without JavaScript; Alpine only adds live totals.
* **Posted history is immutable**: there is no edit or delete route. A mistake is corrected by **one reversal** (`accounting.reverse`, a separate permission that `manage` does not imply): a mirror entry tagged `reversal_of:<id>`, reason mandatory, a reversal cannot itself be reversed, the original row is untouched.
* **Reports**: trial balance (date range, balance check), per-account ledger with opening/running/closing balance, CSV export (`accounting.export`, formula-injection safe). Only the active account's postings are ever summed.

## Loans and repayments
Lender = active account, borrower = a related supplier/customer (or a named "other"). `amount_repaid` always equals the sum of repayments (true of all 76 production loans); a repayment is > 0, ≤ outstanding, dated between disbursement and now, recorded under a row lock; a fully repaid loan becomes `closed` (existing vocabulary `active|closed`); principal and borrower freeze once repayments exist; loans and repayments are never edited or deleted. Interest is not modelled (no column, U20).

## Payroll
* **Run generation** (`PayrollRunService`): for the paying account and a period, each supplier's **accepted** sales to that account, `Σ quantity × unit price` per sale (exact), one payslip per supplier. **A supplier cannot be paid twice for the same milk**: a run is refused if any of its suppliers already has a payslip of this account overlapping the period. One run at a time per account (row lock), all in one transaction.
* **Charges** (`charges`): fixed or % of gross (half-up to the cent), `one_time` (once ever, recorded in `charge_applications`), `recurring` per payroll or **once per calendar month**, targeted at all or listed suppliers, active and within its dates. Deductions are capped so net never goes negative.
* **Invariant** (true for all 3,408 production payslips and enforced + tested): `gross − total_deductions = net`, `total_deductions = Σ deductions`, `run total = Σ net`.
* **Loan deduction** is explicit (no hidden default): an unpaid payslip, the lender's own active loan to that supplier, once per loan per payslip, ≤ min(outstanding, net); creates the repayment (`source = payroll`) and the deduction in one transaction.
* **Payment** (`payroll.approve`, paying account only): once, net > 0, date not in the future; paid payslips are frozen. Suppliers see only their own payslips and deductions, read-only. Runs and payslips are never edited or deleted.
* Payroll periods are a platform-managed, non-overlapping calendar (optional on a run).

## Wallets
Per account, generated unique code, one default wallet (promoting one demotes the other), a default must be active and cannot be unset while it is the only one, a wallet with a balance cannot be deactivated. **A balance is never typed in**: it starts at 0 and changes only by an **audited adjustment** (`wallets.adjust`, reason ≥ 5 characters, never below zero, exact decimals).

## Permissions
New modules `accounting` (view, create, **reverse**, export, manage), `payroll` (view, create, edit, delete, **approve**, export, manage), `loans`, `wallets` (… **adjust** …) and platform code `platform.chart_of_accounts.manage`. Sensitive actions (reverse, approve, export, adjust, delete on payroll) are explicit; `manage` implies only view/create/edit and never delete on financial modules. Grants: `config/role_permissions.php` (`accountant` gets the finance set; `system_admin` everything; `admin` manage without the sensitive ones). A test fails if any action a resource offers lacks a catalogue permission (this found a missing `payroll.edit` during the phase).

## Delegated decisions
1. ENH-1 (above). 2. Accounting is per account, the chart shared. 3. Loan repayments through payroll require an explicit deduction. 4. Payroll refuses overlapping periods per supplier rather than tracking sale-to-payslip links (there is no link column). 5. Stored loan status `active|closed`, payslip `generated|paid`, payroll-period status `draft|open|closed` (the last is an assumption: only `draft` exists in production). 6. Wallet adjustments instead of a ledger.

## Open decisions / limitations
* **U20** Interest/schedules for loans. **U21** Joint wallets: only a flag exists (no participant table) and there is **no wallet transaction ledger** — schema enhancements #7/#8 in `SCHEMA_ENHANCEMENT_PLAN.md`. **U22** `payroll_suppliers.supplier_account_id` is unique platform-wide, so a supplier serving two buyers can have terms configured by only one of them. **U23** No automatic ledger postings from sales/payroll/loans (no mapping of business events to chart accounts is defined); journals are manual. **U24** Legacy ledger rows have no owner until an approved assignment step.
* Visual/responsive review in a real browser is still outstanding (Phases 2–4).
