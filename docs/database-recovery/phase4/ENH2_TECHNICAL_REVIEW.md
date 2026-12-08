# ENH-2 technical review: `accounting_transactions.ownership_basis` (NOT approved)

Status: in the development database only. **Not marked approved.** Approving it, or choosing the alternative, is your decision.

## 1. The migration
`database/migrations/2026_01_02_000200_add_ownership_basis_to_accounting_transactions.php`
- `up()`: `ALTER TABLE accounting_transactions ADD COLUMN ownership_basis varchar(30) NULL` (no default, no index, no constraint).
- `down()`: drops the column.
- Declared in `database/reference/schema_enhancements.json` under the same table entry as ENH-1 (`"id": "ENH-1, ENH-2"`); the schema compatibility test passes with it.
- Cost: metadata-only change on PostgreSQL (no table rewrite). Current size: 10,186 rows.

## 2. The allowed values (six, plus NULL)
| Value | Meaning | Rows now |
|---|---|---:|
| `sale_record` | confirmed: matches a milk sale (recorder, timestamp, litres, price) | 9,134 |
| `payroll_record` | confirmed: matches a payslip (net amount and period) | 169 |
| `loan_record` | confirmed: matches a loan repayment; the lender owns it | 63 |
| `inventory_record` | confirmed: matches an inventory sale; the product's account owns it | 15 |
| `creator_sole_account` | inferred: no record found; the creator belongs to exactly one account | 527 |
| `creator_default` | inferred: no record found; the creator belongs to several accounts | 254 |
| NULL | recorded by this application for the account itself (verified at creation) | 24 (all demo) |
Audit finding kept visible: 57 of the "confirmed" rows are confirmed only loosely (counterparty name in the text differs from the sale's account name). They are not separated by a value today.
**Draft constraint (NOT applied):** `ALTER TABLE accounting_transactions ADD CONSTRAINT accounting_transactions_ownership_basis_check CHECK (ownership_basis IS NULL OR ownership_basis IN ('sale_record','payroll_record','loan_record','inventory_record','creator_sole_account','creator_default'))`. Existing data complies (0 violating rows). Adding a seventh value later (for the 57) needs the constraint changed.

## 3. Write logic (who sets it)
- **Importer** (`ProductionRecoveryService::copyTable`, `LedgerOwnershipResolver`): sets `account_id` and `ownership_basis` for every recovered transaction, only when exactly ONE account results from the matching rules; otherwise the creator's default account with an inferred value.
- **Re-derivation** (`gemura:recovery:import --ownership`): rewrites both columns for recovered rows only when they would change; each change goes to a CSV and the audit trail; repeatable (0 changes on the second run).
- **Journal reversal** (`JournalService::reverse`): a reversal of an *inferred* transaction takes the same inferred value; a reversal of a confirmed or NULL one stays NULL.
- **Postings made in the application** (`JournalService::persist`, payroll, loans, sales posting): write NULL. The column is **not** mass-assignable on the model.
- Nothing else writes it. There is no user interface to edit it.

## 4. Read logic (who depends on it)
| Reader | Use |
|---|---|
| `LedgerService::unverifiedOwnership` (called by `trialBalance`) | counts and sums transactions with an inferred value in the period of the active account |
| `ReportService` (income statement, balance sheet) | adds the note "ownership_unverified" when that count > 0 |
| Trial balance page, income statement/balance sheet pages, all CSV/XLSX downloads | show the note / the counts |
| `RecoveryReadiness` | checks the column exists |
| `ReviewLists` (D3, D9) | uses `ownership_basis IS NOT NULL` to recognise **recovered** milk postings |
Query cost on the largest ledger (2,423 transactions): 2.8 ms using the existing `account_id` index.

## 5. Reversals
Reversal rows are new rows; the original is never changed. Basis is carried over only for inferred originals, so a provisional posting and its reversal are both disclosed. A reversal cannot be reversed (existing rule).

## 6. Reporting implications
With the column: statements and downloads disclose provisional figures (verified on 68 accounts). Without it, the application cannot tell inferred from confirmed owners and the disclosure disappears.

## 7. Rollback implications (if you do not approve it)
1. Revert together, or the trial balance fails with an SQL error: `LedgerService`, `ReportService` (notes), `JournalService` (reversal copy), `AccountingTransaction` constants, `RecoveryReadiness`, `ReviewLists` (replace `ownership_basis IS NOT NULL` with another way to recognise recovered postings, e.g. `created_at < '2026-05-24'`), the importer/resolver, `FinancialDisclosureTest`, and remove the ENH-2 entry from `schema_enhancements.json`.
2. `php artisan migrate:rollback --step=1` drops the column. **Data lost:** the confirmed/inferred labels. They can be re-derived any time from the backup with the resolver (the rule is code), **except** the labels carried onto reversals made after the import (those would need re-creating).
3. `account_id` (ENH-1) is unaffected.
4. Alternative without a column: compute the basis on demand for each report (slower, repeated for every view, no label for reversals).

## 8. Checklist for your decision
- [ ] Keep the column and add the CHECK constraint (recommended) / [ ] remove it.
- [ ] Decide whether the 57 loosely confirmed rows get their own value (needs the constraint to list it).
- [ ] Approve in `docs/database/SCHEMA_ENHANCEMENT_PLAN.md` (row 14) - **not done**.
