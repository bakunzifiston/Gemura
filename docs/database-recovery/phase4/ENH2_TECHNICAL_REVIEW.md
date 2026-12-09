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

---

## 9. Final recommendation (9 December 2026) - NOT implemented, NOT approved
**Technical.** Keep `accounting_transactions.ownership_basis` (nullable, additive) and add the CHECK constraint in section 2. Reasons, from the code and data above: (a) five readers already depend on it (trial balance, income statement and balance sheet notes, exports, review lists D3/D9, readiness check); (b) it is the only way to tell the 781 inferred owners (527 strong, 254 weak) from the 9,381 confirmed ones, and to carry that label onto reversals; (c) it costs 2.8 ms on the largest ledger and needs no backfill after the import because the importer sets it; (d) removing it would silently drop the "provisional figures" disclosure from every financial statement and requires reverting at least eight files together (section 7). The alternative (compute on demand) is slower, cannot label reversals and gives no durable audit evidence.
**Value set.** Approve the six existing values. Add a seventh, `sale_record_loose`, for the 57 loosely confirmed rows **only if** the business wants them separated; otherwise leave them as `sale_record` and keep the disclosure in the audit text. The CHECK constraint must then list seven values.
**Business.** Without the column an accountant cannot tell which owner assignments are evidence-based. With it, statements for 68 accounts carry an explicit "provisional" note, so a reader is never misled and an owner can confirm or dispute the 254 weak rows. **No financial value changes** either way.
**Order of work if you approve:** 1. approve row 14 of `docs/database/SCHEMA_ENHANCEMENT_PLAN.md`; 2. run the migration for the CHECK constraint on a copy of the fresh backup and confirm 0 violating rows; 3. run `gemura:recovery:import --ownership --dry-run` on the fresh backup and compare the by-basis counts with section 2; 4. apply to production in the same maintenance window as the import; 5. rollback is `migrate:rollback --step=1` (labels can be re-derived from the backup, except on reversals made after the import).
**Open questions for you:** keep the column (recommended) or remove it; whether to add `sale_record_loose`; who reviews the 254 weak rows (the account owners, using the D9 lists).
**Status: waiting for your decision. Nothing was changed.**
