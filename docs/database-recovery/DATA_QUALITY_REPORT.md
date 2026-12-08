# Data quality report

Everything below was measured on the backup and re-checked after the import. **No historical record was deleted or edited.** Where the evidence is conclusive it is explained; where it is not, the record is *flagged in the application*, never "corrected".

## 1. Test and demo records
Only records that match a pattern **and** show no business activity are treated as test records (`config/test_records.php`, `App\Services\Recovery\TestRecords`). Nothing is stored or deleted; platform-wide statistics leave them out.

| Flagged in the development database | Count | Which |
|---|---:|---|
| Demo accounts (demo seeder) | 2 | Demo Dairy Farm, Demo Milk Collection Centre |
| Test accounts from the backup | 9 | "Test", "Test Account Type", "Test Agent/Collector/Customer/Farmer/MCC/Supplier/Veterinarian User Account": no sales, no ledger, no members |
| Demo users | 3 | `admin@demo.test`, `farmer@demo.test`, `mcc@demo.test` |
| Test users from the backup | 1 | `test@orora.rw` ("hub hub"): never signed in, no records |

**Correction of the first report.** It counted 16 "test-like users". That was wrong: 15 of them only have placeholder e-mail addresses but are **real, active people with real activity**: ten `supplierNN@example.com` suppliers (up to 208 sales each), `manager@gemura.rw` and `gahenger.manager@gemura.rw` (the managers of GAHENGERI, 4,590 sales) and `admin@demo.com` (3 sales, signed in). They are *not* flagged and appear in all statistics.

Not flagged on purpose: the development accounts "bakunzibake fiston" and "Max Aime max" (created during development) and the platform administrator account; they are application configuration/system records.

## 2. Questionable sales (14,801 sales)
| Finding | Rows | Verdict | Evidence | What the application does |
|---|---:|---|---|---|
| Dated in 1901 | 232 | **Data-entry/import defect** | All 232 were created in one second on 2025-08-25 08:56:40 by one user, for one customer (KOPERATIVE KOZAMGI) and 24 suppliers; the dates all fall in 1901. The real dates were lost in a bulk import and cannot be recovered from the backup. | Flag *Impossible date*; amounts stay in totals. |
| No supplier ↔ customer relationship | 724 | **Legacy convention** (719) + 5 others | 719 involve a placeholder account named "System" (two accounts, no users): GAHENGERI buying from / selling to "System" (598 + 115 sales, Sep 2024 – Aug 2025) and 6 sales to KOZAMGI. That is how walk-in, unregistered trade was recorded. Of the rest: 1 self-sale, 4 with no relationship at all. | Flag *Placeholder account* (719, informational) and *No relationship* (4). No relationship was invented: the price is unknown. |
| Supplier and customer are the same account | 14 | **Data-entry problem** | 8 accounts (MCC ZIRARESE 3, Musanze shop 2, MCC MUYIRA 2, gilicu 2, KARANGWA Didace 2, …), Jan – May 2026, 1 – 808 L. Looks like the wrong party selected, or own consumption. | Flag *Same account both sides*. Refused for new sales. |
| Cancelled/rejected but fully paid | 19 | **Real business event, unresolved** | All 19 are paid in full (2,685,770 RWF, 16 suppliers, 11 customers), none has a refund entry; 10 were changed more than a day after the sale. A sale was paid, then cancelled or rejected, and the refund was never recorded. | Flag *Paid but not accepted*. Needs a refund/adjustment decision. |
| Identical sales (same parties, time and litres) | 153 groups / 182 extra rows | **Mostly legitimate, a minority real duplicates** | 67 groups consist entirely of rows with *different legacy ids* (the old system's own record ids): the import stamped many deliveries with one timestamp, so identical-looking rows are distinct records. The other 86 groups include a live-era row: typical live-era pairs were entered 40–90 seconds apart by the same person (for example 11:07:09 and 11:08:40 on 23 Feb 2026), which looks like a double submit. | Flag *Probable duplicate* (167 rows: same parties/time/litres/recorder within 5 minutes) and *Possible duplicate* (20 rows); the 67 legacy groups are **not** flagged. |
| Unit price 0 | 5 | Allowed (free milk, decision U51) | | none |

Result in the application: **1,171 of the 14,801 sales carry a flag** (719 placeholder, 232 impossible date, 167 + 20 duplicates, 19 paid-not-accepted, 14 same party, 4 no relationship); 13,630 are clean. The flags are computed, not stored (`MilkSale::REVIEW_SQL`): they appear as a *Review* column and a **Needs review** filter on the sales list and an alert on the dashboard. Deciding a case (confirmed / corrected) would need a place to store the decision: not built, see the checklist.

## 3. Ledger ownership
See `DATA_RECONCILIATION_REPORT.md` §3 for the full result: 92.3 % confirmed from other records, 7.7 % inferred, 492 transactions corrected away from a wrong guess.

## 4. People
| Finding | Count |
|---|---:|
| Phone numbers used by more than one user | 0 |
| E-mails that differ only by upper/lower case | 14 pairs |
| National IDs shared by more than one user | 43 (needs a business review: family, shared ID, or data-entry error) |
| Users with no default account | 46 |
| Accounts with no user | 129 (mostly onboarding accounts of suppliers added by MCCs) |
| Password hashes: `$2b$` / `$2y$` | 1,067 / 309 (both accepted by the login code) |
| Legacy per-assignment `permissions` JSON (can_collect, can_manage, …) | 1,121 of 1,334 rows; **not used** by the application's authorization, which relies on roles |

## 5. Money and arithmetic
| Check | Result |
|---|---|
| Every ledger transaction balances; header total = debits | Yes, 10,162 of 10,162 |
| Payroll run total = sum of payslips' net | Yes, 217 of 217 |
| Payslip net = gross − deductions; deductions = sum of deduction rows | Yes, all 3,408 |
| Loan repaid = sum of repayments | Yes, 76 of 76; none over-repaid |
| Per-line rounded vs unrounded sale totals | 0.015 RWF difference over 14,801 lines |
| Product stock = sum of movements | Not derivable (stock is a stored level, no opening balances) |
| Wallets | 1,330 wallets totalling 1,000,000.00; 128 accounts have none |
