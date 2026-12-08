# Final independent pre-production audit

Date: 8 December 2026. Scope: the working tree (the recovery work is uncommitted) and the development database `gemura_dev`.

**Rules followed.** `gemura_dev`, the application code, the migrations and all imported records were **not modified** (checked at the end by content hash of 78 tables: **77 are identical before and after**; the one difference is the `last_login` of one user, plus login and browsing rows in `audit_logs`, caused by a person signing in to the running application at 12:04 local time, not by the audit). Tests that write (sales, payments, payroll, journal, loans, registration, logins) ran only on throw-away clones (`gemura_audit_test`, a template copy of dev) or on a scratch database rebuilt from the pre-recovery backup; all were dropped. The only files added are these reports and ID-only CSVs under `docs/database-recovery/audit/`; named CSVs went to the git-ignored `storage/app/private/recovery/audit/`.

**Method.** Three schemas compared from `pg_dump -s`; row- and column-level checks in SQL; every Eloquent model and every parameterless page exercised on real recovered data; real workflows driven through HTTP; independent re-derivation of the ledger ownership and of the role decisions with different SQL than the code under audit; a from-scratch rebuild and a kill-mid-import test.

**Verdict in one line: NO-GO for production today.** The recovered data is complete, reconciled and works with the application, but the audit found one security/integrity defect that was not known (shared phone numbers break login for 146 users), two earlier statements that were overstated, and several decisions and approvals that are still open. Details in section 8.

---

## 1. Schema integrity

### 1.1 Three schemas compared
| Schema | Tables | Source |
|---|---:|---|
| Original application schema | 79 | `gemura_reference` (built from the production dump; `schema_manifest.json`, unchanged since the first commit) |
| Backup | 80 | `gemura_recovery_src` = the 79 plus `_prisma_migrations` |
| Development | 80 | `gemura_dev` (= `gemura_test`, byte-identical schema) = the 79 plus Laravel's `migrations` |

`diff` of the normalised schema dumps (types, tables, columns, defaults, constraints, indexes, enums, functions, triggers):
- **original vs backup: only `_prisma_migrations`** (Prisma's bookkeeping, not an application table).
- **original vs development: exactly four additions, nothing modified, nothing removed** (list below).
- **development vs backup: no column exists in the backup that is missing from the application, and no column was introduced that the backup lacks except the two below.** All 155 foreign keys are validated, 0 triggers are disabled, 0 constraints are unvalidated.

### 1.2 Every added / modified / removed object
| Change | Object | Business justification | Needs approval? |
|---|---|---|---|
| Added | `accounting_transactions.account_id uuid NULL` + index + FK to `accounts` (**ENH-1**, since Phase 4) | The ledger had no tenant owner, so account books could not be isolated. | Approved in an earlier phase |
| Added | `accounting_transactions.ownership_basis varchar(30) NULL` (**ENH-2**, this round) | Records whether a ledger owner is confirmed from another record or only inferred, so reports never show inferred as verified. | **Not yet approved** |
| Added | table `migrations` | Laravel's migration bookkeeping (framework requirement; replaces `_prisma_migrations`). | Framework |
| Removed | `_prisma_migrations` (56 rows) | The old application's bookkeeping; not imported. | No |
| Modified | none | | |

### 1.3 `accounting_transactions.ownership_basis` inspected
- Values in use: `sale_record` 9,134, `creator_sole_account` 527, `creator_default` 254, `payroll_record` 169, `loan_record` 63, `inventory_record` 15, and NULL 24 (demo rows).
- **No CHECK constraint, no index, no enum**: any string fits. Only the importer writes it; the application writes NULL for transactions posted in the application (the model does not allow mass-assigning it).
- **NULL means two things in practice**: "verified at creation" (application postings) and "not assessed". Today only the 24 demo rows are NULL, so it is consistent, but it is a semantic overload.
- A **reversal of an imported, inferred transaction is stored with NULL** (i.e. presented as verified) while it cancels an inferred posting (verified by posting a reversal on a clone). Its description reads "Reversal of : …" because recovered transactions have no reference number (cosmetic).
- **Process point:** ENH-2 became "legitimate" for the schema guard by editing `database/reference/schema_enhancements.json`, the file the guard trusts. The guard proves consistency, not authorisation. A schema change like this should be approved by you first.
- Alternatives that avoid a column: compute the basis on demand (slow, repeated for every report) or keep it in a side table (also a schema change). The column is the simplest option; add a CHECK constraint and keep NULL = "verified" documented.

### 1.4 Remaining schema / environment inconsistencies
1. **Timezone**: PostgreSQL runs in `Africa/Kigali` (UTC+2), the application in `UTC`. Columns written by DB defaults (`created_at DEFAULT CURRENT_TIMESTAMP`) are local, columns written by Laravel (`updated_at`) are UTC: the 1,329 backfilled memberships show `created_at` 2 hours after `updated_at`. The backup's own values come from Prisma (UTC). Pre-existing, but it must be decided before production.
2. `CHECK` constraints for business rules are still absent in the original schema (proposal #1 in the enhancement plan), so imported rows are not protected by the database.
3. The documentation (`SCHEMA_ENHANCEMENT_PLAN.md`) lists ENH-2 but the earlier phase documents still say "single enhancement".

---

## 2. Compatibility of imported data with the application

| Test | Result |
|---|---|
| Every Eloquent model (79) reads its imported rows, 6,115 rows loaded, 281 relationships executed | **0 errors** |
| Every database value of every enum-cast column maps to a PHP enum case | **0 unknown values** |
| 104 parameterless listing/dashboard/report pages x 4 real accounts (largest MCCs, a farmer) as an all-rights user | 416 requests, **0 server errors, none slower than 3 s** (92 x 200, 1 x 302, 11 x 404 per account = modules that do not apply) |
| Detail and edit pages of one real record of each of 50 resources | **0 server errors** |
| Record a purchase from a recovered supplier (default price = agreed 400.00), accept, pay in two instalments | works; paid 14,625.00 of 14,625.00, `paid`, 2 history entries |
| Pay an imported accepted sale in full | works |
| Edit an imported accepted sale | refused (locked) |
| Payroll for March 2026 (already paid in the old system) | **refused**: "A supplier cannot be paid twice for the same milk" |
| Payroll for 2026-04-23 to 2026-05-23 from imported sales | 23 payslips, gross **25,114,050.00 = independent total of accepted sales**; 177 sales counted |
| Post a journal, reverse it; reverse an imported transaction | work |
| Repay an imported loan | 30,000 to 31,000 |
| Register a new supplier; register an **existing** phone (two recovered users) | created / refused ("already exists") |
| Sign in with recovered users having `$2b$` and `$2y$` hashes | works |
| Multi-account user switches between 4 accounts; switching to a foreign account | works / 403 |
| Imported rows against current form rules (litres, price, date, future) | 0 violations |

### Compatibility findings (not fixed: read-only audit)
| # | Finding | Evidence | Severity |
|---|---|---|---|
| C1 | **Shared phone numbers break sign-in.** 72 phone numbers are stored in different formats (`07…`, `7…`, `250…`) on 146 users (55 pairs have different names). The login picks the first match; in 12 of 12 pairs tested the person typing their own number was signed in as the **other** user. The earlier statement "0 phone numbers shared" compared strings, not normalised numbers. | Test on a clone; SQL | **High (security/integrity)** |
| C2 | 78 users have phone values that cannot be normalised to a Rwandan mobile (11-15 digits etc.); 264 are not in the canonical form. | SQL | Medium |
| C3 | The historical payroll is not consistent with the new rules: **3,229 of 3,408 payslips overlap another payslip of the same supplier and account**; 650 supplier/period groups have 2+ payslips (1,250 extra), 6 groups have 2+ **paid** payslips (62,500 RWF paid twice?). 3,038 payslips (419 million RWF net) are only "generated", never paid. The application refused to pay 62 of 62 generated duplicates sitting beside a paid twin. | SQL + clone | Medium (overstated "unpaid" figures; possible past double payments) |
| C4 | Payslip gross equals the accepted sales of the period for only **2,557 of 3,408** payslips; 517 more match when only the sales that already existed at generation time are counted; 294 are lower, 40 higher. | SQL | Informational |
| C5 | **115 cancelled or rejected sales of 2026 still have their ledger posting** (8.4 million RWF); 314 accepted 2026 sales have no matching posting. The ledger and the sales do not agree. | SQL | Medium |
| C6 | CSV exports of the trial balance, income statement and balance sheet **do not mention** provisional (inferred) transactions, although the screens do. | Clone | Medium |
| C7 | A reversal of an inferred imported transaction is shown as verified (see 1.3). | Clone | Low |
| C8 | 40 people have a membership but no role (see section 4). | SQL | Medium |

---

## 3. Independent accounting verification

### 3.1 Integrity of all 10,162 recovered transactions (and the 24 demo ones)
| Check | Result |
|---|---|
| Distinct ids; header total = sum of debits | 10,186 distinct; **0 differences** |
| Transactions without entries / entries without transaction / entries pointing to a missing chart account | **0 / 0 / 0** |
| Unbalanced transactions; entries with both or neither side; negative amounts; transactions with fewer than 2 entries | **0 / 0 / 0 / 0** |
| Total debits = total credits | 757,622,155.56 = 757,622,155.56 (includes 7.94 million of demo postings) |
| Transactions without an owner | 0 |
| Duplicate postings (same owner, date, text, amount, creator) | **87 groups, 103 extra postings, 3.2 million RWF**; 79 of the 82 milk groups mirror duplicate-looking sales one-to-one, 2 have fewer sales than postings (63,500 RWF: possible double posting), 5 non-milk groups (payroll x4, loan repayment, electricity, "umurilo") need review |

### 3.2 Ownership classification re-derived independently
The earlier rule matched a sale by recorder, litres, price and timestamp only. The audit re-derived the owner with **stricter, different SQL that also requires the counterparty named in the text to equal the other account's name**, and the same for payroll (name + period + net), loans and inventory:

| Class | Earlier claim | Independent result |
|---|---:|---|
| Confirmed, strictly | 9,381 | **9,324** (sale 9,078 + payroll 168 + loan 63 + inventory 15) |
| Confirmed only by recorder/time/litres/price, counterparty name differs (23 of 57 differ only by letter case) | (counted as confirmed) | **57** (56 sales + 1 payroll; 7.5 million RWF; 20 of them moved the owner away from the creator's default account) |
| Inferred (creator's account) | 781 | **779** truly unconfirmable + **2** that the stricter payroll rule does confirm |
| **Owner disagreeing with the independent evidence** | | **0 of 10,162** |
| Ambiguous (several owners) | | 0 |

Conclusion: **no owner is contradicted by evidence**, but "9,381 confirmed" was overstated by 57: **9,324 (91.8 %) strictly confirmed, 57 (0.6 %) weakly confirmed, 781 (7.7 %) inferred.** For all 781 inferred rows the stored owner equals the creator's default account (527 where the creator belongs to a single account, 254 where several).

### 3.3 Trial balance, income statement, balance sheet
For all **68 accounts that own ledger transactions**, the application's trial balance, income statement (revenue and expense totals) and balance sheet (assets) were compared with an independent SQL aggregation of entries by chart-account type: **0 mismatches, every trial balance balanced.** (Example: GAHENGERI, 2,423 transactions: revenue 42,242,666.00, expense 34,234,083.00, assets 41,050,682.00 - identical both ways.)

### 3.4 Disclosure of provisional (inferred) transactions
- **Screens:** the trial balance shows the count and amount of inferred transactions in the period; the income statement and balance sheet carry a note. Verified on an account with 265 inferred transactions (all three pages: warning shown) and on one with none (no warning), and for all 68 accounts the note appears exactly when inferred transactions exist.
- **Gaps:** CSV exports carry no warning (C6); a reversal of an inferred transaction is shown as verified (C7); the 57 weakly confirmed transactions are presented as confirmed.

### 3.5 Duplicate postings and missing entries
See 3.1 (duplicate postings) and C5 (cancelled sales posted; accepted sales without a posting). No transaction is missing its entries.

---

## 4. The 362 role changes
Full audit: `ROLE_MIGRATION_AUDIT.md` and `role_migration_audit.csv`. Summary:
- 362 of 362 changes in place; 0 `system_admin` left in tenant accounts; evidence and decisions **recomputed independently with 0 differences**.
- Resulting roles: supplier 257, admin 54, manager 47, customer 2, veterinary officer 2.
- **Isolation**: 80 random users, 946 checks of foreign sales, ledger transactions, payroll runs, loans, wallets and their own listings: **0 leaks**.
- **Platform separation**: the single `admin`-type account has one user, the **demo** administrator; no tenant account holds any role with `platform.*` permissions.
- **Module permissions** measured per role (matrix in the role audit): finance only for admin/accountant; managers have no finance; suppliers/customers are read-mostly.
- Risks: no real platform administrator (R1); 261 accounts without an admin/manager (R2); 54 admins cannot approve payroll (R3); 40 people with a membership but no role (R4); legacy capability flags of 19 downgraded people (R5).

---

## 5. Unresolved financial records (evidence reports, nothing altered)
| Records | Report | Conclusion |
|---|---|---|
| 19 paid-then-cancelled sales (2,685,770 RWF) | `evidence/EVIDENCE_PAID_THEN_CANCELLED_SALES.md` | Real transitions; 13 have no payment event, 6 have one; 11 are still posted in the ledger; **no refund recorded anywhere**. |
| 232 sales dated 1901 (21.4 M RWF) | `evidence/EVIDENCE_UNKNOWN_DATE_SALES.md` | One import batch of monthly summaries (24 suppliers x 10 months, one price); year lost; provably earlier than 2025-08-25. |
| 187 probable/possible duplicates (+ 67 legacy groups that are **not** duplicates) | `evidence/EVIDENCE_DUPLICATE_SALES.md` | 77 probable groups (median 48 s apart, 75 also double-posted in the ledger), 9 possible; up to 3.6 M RWF overstated. |
| 43 shared national IDs (209 users) | `evidence/EVIDENCE_SHARED_NATIONAL_IDS.md` | 41 users on placeholder IDs, 63 on bulk-copied IDs, 8 + 8 same person/family, 89 different people. |

---

## 6. Importer safety

| Aspect | Evidence |
|---|---|
| **Single transaction, rollback** | A `kill -9` of the importer after 4 seconds left the database unchanged (users 5, accounts 5, sales 4, ledger 24), 0 lingering sessions. Unit tests cover rollback on a broken reference and on reconciliation. |
| **Trigger / replication-role restoration** | The role is switched with `SET LOCAL` (ends with the transaction) and reset in a `finally`; a new session after the kill showed `origin`; the test suite asserts it after success **and** failure. In `gemura_dev` 0 triggers are disabled and 0 constraints unvalidated. |
| **What the bypass skips** | All triggers including FK enforcement and cascades; `NOT NULL`, `CHECK` and uniqueness stay enforced. There are 2 user triggers, both `BEFORE UPDATE` (`updated_at`), so none is skipped on insert today; the importer lists insert-time triggers it skips. |
| **Constraint checks** | The importer scans all FKs inside the transaction; the audit re-scanned all **155 foreign keys independently: 0 orphans.** |
| **Superuser verification** | Run as a non-superuser role: stopped at once with "must be a superuser… Nothing was changed"; rows unchanged. |
| **Production guards** | `APP_ENV=production` without `--allow-production`: refused; with the flag but not in maintenance mode: refused. The positive path (flag + maintenance mode) is **not** covered by an automated test. |
| **Repeatability / reproducibility** | The whole sequence (restore pre-recovery state, migrate, import, grants seeder, memberships, role clean-up) was **rebuilt from scratch on a scratch database**: 75,988 rows inserted, 1,329 memberships, 362 role changes, ownership refresh 0 changes. 78 tables compared by content hash against `gemura_dev`: **identical except** the developer's own `last_login` timestamp and the creation timestamps of the 1,329 backfilled memberships. |
| **Recovery after partial failure** | Failure inside the import: automatic rollback, nothing to clean, re-run. A crash **between** the later steps (memberships, grants, roles, ownership) leaves a consistent but incomplete state; every step is idempotent and can simply be re-run. Roles can be rolled back from the change file; ownership changes are listed in a CSV; memberships have no undo file; the full undo is restoring the pre-import backup. |

Weaknesses: one very long transaction (locks all inserted tables until commit; fine in maintenance mode); no run-id or checkpoint table; `--verify` needs the source database; the post-import steps are not one atomic unit; the positive maintenance path is untested; the role change file and the backup must be retained outside `storage/` clean-ups.

---

## 7. Regression testing
| Measure | Value |
|---|---|
| Full suite | **683 tests, 683 passed, 0 failed, 0 skipped** (no skip/incomplete markers in the code), 12,823 assertions, 117 s |
| Test methods | 439 at the first commit, 563 at `v4`, **586 now (23 new: all in `tests/Feature/Recovery/`)**; 683 executions because of data providers |
| Newly introduced tests | `ProductionRecoveryTest` 11, `RecoveredAccessTest` 6, `HistoricalRecordsTest` 6 |

**Critical workflows with no automated test** (covered only by this audit's one-off harness, which is not part of the repository):
1. Sign-in when two users share a phone number in different formats (C1).
2. Payroll against imported history (overlap refusal, duplicates beside paid payslips).
3. Ledger vs sales consistency (cancelled sales still posted; accepted sales without posting).
4. CSV/XLSX exports of financial statements with provisional transactions.
5. Reversal of an imported (inferred) transaction.
6. Importer positive production path (flag + maintenance mode) and a full-scale rehearsal.
7. Multi-account users and members with a membership but no role.
8. Timezone behaviour of DB-default vs application timestamps.
A route-level heuristic also finds 162 of 471 routes whose path or name is never mentioned literally in any test (many are generic CRUD routes exercised through helpers), notably platform status actions, community actions and several create/edit forms.

---

## 8. Final report

### 8.1 Verified facts
1. Schema = original + ENH-1 + ENH-2 + `migrations`; nothing else changed; all 155 foreign keys clean; dev and test schemas identical.
2. Every model reads the imported data; no enum value is unknown; 416 pages and 50 record pages give no server error; real workflows (sale, accept, pay, payroll, journal, reversal, loan repayment, registration, legacy-hash sign-in, account switching) work.
3. The ledger is internally consistent for all 10,162 recovered transactions; the application's trial balance, income statement and balance sheet equal an independent computation for all 68 accounts.
4. No ledger owner contradicts independent evidence; 91.8 % are strictly confirmed, 0.6 % weakly, 7.7 % inferred.
5. The 362 role changes are all in place, independently reproduced, and isolation held in 946 random checks.
6. The import is atomic and reproducible: kill -9 leaves nothing; a from-scratch rebuild reproduces `gemura_dev` (78 tables, 2 benign timestamp differences); non-superuser and production attempts are refused.
7. The full suite is green: 683/683.

### 8.2 Statements from earlier reports that this audit **corrects**
- "Phone numbers used by more than one user: 0" is **wrong**: 72 numbers on 146 users once formats are normalised (C1).
- "9,381 confirmed" is overstated by 57: 9,324 strictly confirmed.
- "Recovered users sign in with their original passwords" holds, but not for the 146 users in shared-number pairs.
- The earlier "probable duplicates: ledger duplicated too" is now quantified (75 of 77 groups).

### 8.3 Remaining technical risks
C1 login ambiguity (high); payroll history duplicates and overstated "unpaid" payslips (C3); ledger vs cancelled/unposted sales (C5); exports without provisional disclosure (C6); timezone mismatch (1.4); 78 users with un-normalisable phone numbers (C2); `ownership_basis` without CHECK and with overloaded NULL (1.3); no real platform admin (R1); 40 role-less memberships (R4); long single import transaction; untested positive production guard; no full-scale rehearsal on production-like infrastructure; no real-browser or penetration test.

### 8.4 Remaining business decisions
1. Refunds or adjustments for the 19 paid-then-cancelled sales.
2. True dates (or "unknown") for the 232 sales of 1901.
3. Review of 86 live-era duplicate groups and the matching ledger postings; check the two paid payslip periods affected.
4. National IDs: clear placeholders (about 104 users), merge 4 pairs, review 27 groups.
5. Which of the 146 users who share a phone number keeps it (or whether numbers may be shared).
6. A farm-owner role for the 261 personal farm/customer accounts; who approves payroll; roles for the 40 role-less members.
7. Whether cancelled/rejected sales must be reversed in the ledger and the historical payroll duplicates settled.
8. Timezone policy (store UTC or local).

### 8.5 Schema changes requiring approval
- **ENH-2 `accounting_transactions.ownership_basis`** (and, recommended with it, a CHECK constraint listing the six values).
- Optional, only if you want decisions stored: a table for sale review decisions (not built).

### 8.6 Production migration blockers
- **B1** Fix the phone-number sign-in ambiguity (needs a code change plus a data decision on the 146 users).
- **B2** Approve ENH-2.
- **B3** Create a real platform administrator and make sure the demo accounts do not exist in production.
- **B4** Decide the timezone policy and verify it on the production server.
- **B5** Decide C5/C6 (ledger consistency and export disclosure) and the role questions in 8.4 (6).
- **B6** A rehearsal of the full sequence on a production-like copy, including the maintenance-mode path, with a verified backup.
- **B7** Correct the earlier reports (8.2).

### 8.7 Recommended migration sequence
1. Fix B1 in code; add tests for it; decide B2 - B5; correct the reports.
2. Rehearse on a copy of production infrastructure (restore backup into a scratch database, run the full sequence, compare as in section 6, repeat the checks of this audit).
3. Verified backup of production; restore test; record checksums.
4. `php artisan migrate` (ENH-1/ENH-2 if approved).
5. `php artisan down`; stop workers/schedulers; one-off superuser connection.
6. `gemura:recovery:import --dry-run --allow-production`, review, then the real run with `--report=`, then `--verify`.
7. Memberships backfill, grants seeder, `gemura:recovery:roles` (dry run, review, apply), `gemura:recovery:import --ownership`.
8. Create the real platform administrator (`gemura:platform:bootstrap-admin`).
9. Smoke tests per role (admin, manager, farmer, customer), isolation spot checks, statements vs independent SQL for the largest accounts.
10. `php artisan up`; keep the backup, the role change file and the ownership CSV for 30 days; monitor sign-in errors.

### 8.8 Go / no-go
**NO-GO today.** The data and the application agree, but production migration should not start until **B1 (sign-in ambiguity), B2 (schema approval), B3 (real platform administrator) and B4 - B7** are closed. After that, and after a clean rehearsal, the recommendation changes to **GO**. The migration must not be called production-ready on the strength of 683 green tests and reconciled counts: those did not detect C1, C3 or C5; this audit did.

### 8.9 Limits of this audit
Only the four largest/representative accounts were opened page by page; per-model reads were capped at 300 rows (enum checks covered every row); passwords are unknown so sign-in was tested with passwords set on clones; no real browser, no load or concurrency test, no external penetration test; `.env` and credentials were not inspected beyond what the commands needed.

---

## 9. Addendum after the remediation round (8 December 2026)

### 9.1 Corrections to statements in earlier reports
| Earlier statement | Correction |
|---|---|
| "Phone numbers used by more than one user: 0" (data quality report) | Wrong: 72 numbers on 146 users once formats are normalised. Sign-in fixed (Phase 1). |
| "9,381 transactions confirmed" | 9,324 strictly confirmed + 57 weakly confirmed (audit section 3.2). |
| "261 accounts without an admin or manager" | 261 were created by the role clean-up; **1,215** active accounts have members but no admin/manager/system_admin (954 never had one). |
| "314 accepted sales without a posting" | 310 recovered sales (4 were dev demo sales). "115 cancelled sales still posted" is, paired one-to-one, 114 excess postings on 106 sale keys (8,356,075 RWF). |
| "16 test-like users" (first data-quality report) | Corrected in the hardening round (4 test/demo users). |

### 9.2 Blocker status
| Blocker | Status |
|---|---|
| B1 phone sign-in | Fixed and verified on real data. |
| B2 ENH-2 approval | Open (your approval). |
| B3 real platform administrator | Open (needs a real person; preflight fails until created). |
| B4 timezone | Open (decision D6). |
| B5 ledger/export/role questions | Exports and reversals fixed; the rest need decisions (D1-D3, D9). |
| B6 rehearsal | Not started. |
| B7 corrected reports | Done (9.1). |

### 9.3 Verdict
Unchanged: **NO-GO** until B2, B3, B4 and B6 are closed and the business decisions in `phase4/DECISIONS_REQUIRED.md` are taken. Tests: 701 passing.
