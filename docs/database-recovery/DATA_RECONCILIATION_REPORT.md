# Data reconciliation report

## 1. Source against destination (automatic, `gemura:recovery:import --verify`)
For all 79 tables: **every source row exists in the application under its original id**, and for every numeric column of every table the **sum over the source equals the sum over exactly those rows in the application** (4-decimal precision). Result: *"Every source row is present and every numeric total matches."* Highlights (all identical before and after):

| Measure | Value |
|---|---:|
| Milk sales rows / litres / amount paid (accepted + other statuses) | 14,801 / 2,535,954.74 L / 61,708,536.00 RWF paid |
| Sales value (quantity × unit price, all statuses) | 1,016,217,997.04 RWF |
| Ledger entries: total debits = total credits | 749,682,155.56 RWF |
| Ledger transaction headers, total | 749,682,155.56 RWF |
| Payroll runs total = payslips net | 444,028,351.68 RWF |
| Loans: principal / repaid | 13,404,825.00 / 7,517,400.00 RWF |
| Wallet balances | 1,000,000.00 RWF |
| Milk production | 6,918.08 L |

## 2. Internal consistency of the recovered data
Ledger transactions balance (10,162/10,162); payroll runs equal their payslips (217/217); payslip net = gross − deductions (3,408/3,408); loan repaid = sum of repayments (76/76). Details and exceptions: `DATA_QUALITY_REPORT.md`.

## 3. Foreign keys
All foreign-key constraints of the application database were checked inside the import transaction before commit: **0 violations**.

## 4. Repeatability
A second import run inserted 0 rows and found 76,019 rows already present.

## 5. Access and isolation (smoke test on a clone of the migrated database)
Signed in as real recovered users (the MCC *KOZAMGI*, the MCC *GAHENGERI*, *MCC RWIMBOGO*, and the farmer *celestin*) with the normal account-selection mechanism:
- Dashboard, milk sales (4,301 sales for KOZAMGI), suppliers and customers, payroll, loans, milk production and wallets pages open with HTTP 200 where the role allows it, in 50–570 ms with the full data set. GAHENGERI's role correctly gets 403 on payroll, loans and wallets.
- A supplier asking for a sale of two other accounts gets **404**: the account isolation holds on the recovered data.
Passwords were not touched; recovered users sign in with their original (bcrypt) passwords.

## 6. Application tests
The whole automated suite passes: **683 tests** (23 in `tests/Feature/Recovery/`, 16 new this round: importer, ledger ownership, role clean-up, historical flags, test records, access).

## 7. What was not reconciled, and why
- Inventory stock against stock movements: stock is a stored level and the opening balances are not in the backup (see the data quality report).
- Milk production against sales: production records exist for only 2 accounts.
- Gate deliveries, manifests, milk tests and credits: the backup has none, so there is nothing to reconcile.

## 8. Ledger ownership (re-examined)
The backup gives transactions no owner. The text of each transaction describes another record that does name its account, so ownership was **confirmed** wherever exactly one account results (`LedgerOwnershipResolver`):

| Basis (`accounting_transactions.ownership_basis`, ENH-2) | Transactions | Status |
|---|---:|---|
| `sale_record`: matches a milk sale (same recorder, litres, price, timestamp); buyer owns a collection, seller owns a sale | 9,134 | **confirmed** |
| `payroll_record`: matches a payslip (net amount and period) of a payroll run | 169 | **confirmed** |
| `loan_record`: matches a loan repayment; the lender owns it | 63 | **confirmed** |
| `inventory_record`: matches an inventory sale; the product's account owns it | 15 | **confirmed** |
| `creator_sole_account`: no record found; the creator belongs to exactly one account | 527 | *inferred* (strong) |
| `creator_default`: no record found; the creator belongs to several accounts | 254 | *inferred* (weak) |
| (empty): recorded by this application for the account | 24 (demo) | verified at creation |

**9,381 of 10,162 (92.3 %) are confirmed; 781 (7.7 %) are inferred.** The first import had used the creator's default account for all of them; that was **wrong for 492 transactions** (e.g. the manager Hubert, default account "Main MCC Account", recorded 433 sales for GAHENGERI). They were moved to the account the matched record names; the old and new values are in `storage/app/private/recovery/ledger_ownership_20261208_092828.csv` and the audit log, so the step can be undone. Free-text expenses (veterinary fees, electricity, "umurilo"), "payment received/made" lines cannot be tied to another record and stay inferred.

**Reports.** The trial balance shows a warning with the count and amount of inferred transactions in the period, and the income statement and balance sheet carry a note, so provisional figures are never presented as verified. Re-derivable at any time: `php artisan gemura:recovery:import --ownership` (idempotent: the second run changed 0 rows).

## 9. Roles (see `MIGRATION_EXECUTION_REPORT.md` §Hardening)
After the clean-up **no `system_admin` assignment is left in any tenant account**; platform power remains only in the one platform administrator account. Verified on the real recovered data (clone of the migrated database) as an admin, a manager, a farmer and a customer: finance pages open only for the admin (HTTP 200), 403 for manager, farmer and customer; a sale of a foreign account returns 404 for all of them; pages answer in 40 – 450 ms.
