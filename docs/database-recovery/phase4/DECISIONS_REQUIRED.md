# Phase 4: business decisions required

No business rule was invented. For each decision: the evidence, the options, a recommendation, what changes if you accept, and how it is undone. **Nothing below is implemented.** Reply with the option you choose per decision (for example "D1: B, D2: A") and I implement exactly that.

---

## D1. Farmer / farm-owner permissions
**Evidence.** 1,215 active accounts have members but no admin or manager: 954 never had more in the backup (`supplier`/`customer` roles: read-mostly), 261 were reduced from the blanket `system_admin` because they recorded nothing. In the old system users registered as suppliers recorded 8,344 sales and 463 production records, so some farmers do work in the application. Today a `supplier` cannot create sales, manage farm, animals or production, or manage members (9 permissions: view-only plus orders).
**Options.**
- A. Keep as is (farmers view; MCC staff enter the data).
- B. Add a **farm-owner role** (create/update own sales and production, manage own farm and animals, view own finance, no payroll/loans/roles) and assign it **by request** from the account's owner.
- C. B, and assign it automatically to the 301 farmers who previously held `system_admin` (never automatic for others).
**Recommendation.** B (no automatic assignment). **Effect.** One new role and its grants in `config/role_permissions.php`; owners assign through the members page. **Undo.** Remove the role grants; assignments are audited.

## D2. Payroll approval hierarchy
**Evidence.** `payroll.approve` (paying a payslip) is held only by `accountant` and `system_admin`; the 54 `admin` holders can generate payroll but not pay. Historical runs show 80 payroll runs created by "supplier"-type and 137 by MCC users, i.e. the creator was usually also the payer.
**Options.** A. Approval stays with `accountant` (each MCC appoints one). B. `admin` may approve payroll up to a limit, accountant above. C. `admin` approves, no limit (as in the old system).
**Recommendation.** A for MCCs with an accountant, B otherwise; the limit is yours. **Effect.** Grants in config. **Undo.** Revert the grant.

## D3. Cancelled-sale accounting treatment
**Evidence.** Phase 2 F1: 106 keys / 114 postings / 8,356,075 RWF of cancelled or rejected sales are still in the ledger; no refund or cancellation line exists anywhere (0 ledger lines mention refund, cancel or reverse).
**Options.** A. Reverse the excess postings (journal reversal, dated today, reason recorded). B. Leave and disclose (note in reports). C. Reverse only those older than a cut-off you choose.
**Recommendation.** A, executed per account with the owner's approval and a CSV of the reversals. **Effect.** Revenue/expense totals of the affected accounts fall by their share. **Undo.** None by design (reversals are permanent) - hence approval first.

## D4. Supplier refunds
**Evidence.** Phase 3: 19 sales paid in full and then cancelled/rejected (2,685,770 RWF): 13 without any payment event, 6 with one; no refund recorded.
**Options.** A. Treat the 13 without a payment event as *never paid* and clear the paid flag via an approved correction; treat the 6 as *refund due* (settled outside the application, reversal posted). B. Treat all 19 as *refund due*. C. Leave and flag.
**Recommendation.** A after the parties confirm per sale. **Effect.** `amount_paid`/`payment_status` of the 13 change (requires extending the correction whitelist); postings reversed. **Undo.** Rollback log of the correction tool.

## D5. Historical transaction dates
**Evidence.** 232 sales dated in 1901: one batch of monthly summaries (24 suppliers x 10 months, price 390 RWF, 54,787 L, 21.4 M RWF), provably created on 2025-08-25 so dated earlier; the year is lost, the month survived (January, March, April, June - December).
**Options.** A. The business supplies real dates (per row or per supplier-month); applied through the correction tool. B. Apply a rule you define (for example "the 24th of that month in 2024") - this is an invention and I recommend against it. C. Keep flagged and out of dated reports.
**Recommendation.** A; C meanwhile. **Effect.** `sale_at` of those rows. **Undo.** Rollback log.

## D6. Account timezone configuration
**Evidence.** The database server runs in `Africa/Kigali` (UTC+2) and the application in `UTC`. In the **backup** the DB-default `created_at` and the application-written `updated_at` agree to the hour for virtually every row (accounts 1,352 of 1,352, payroll runs 217 of 217, users 915 of 916, sales 14,128 of 14,242 within 4 hours: all 0 h), so the original system used **one clock**; in the new environment they differ by 2 hours (the 1,329 backfilled memberships). What that clock was (UTC or local) cannot be proved from the data.
**Options.** A. Run the production database in the same timezone as the application and keep stored values untouched; the value to use is the one the **original production server** used (check its `SHOW timezone`), then display local time in the interface. B. Store UTC, set the database to UTC, convert for display to Kigali time. C. Store local time (Kigali) in both.
**Recommendation.** B if the original server was UTC (common default), otherwise C. **Effect.** Configuration only, plus display conversion; **no stored value is rewritten**. **Undo.** Configuration.

## D7. Shared phone numbers (146 users on 72 numbers)
**Evidence/behaviour.** Sign-in now resolves by password and never guesses (Phase 1). 55 of 72 pairs have different names.
**Options.** A. Keep numbers shareable (family phones) with password disambiguation. B. Require a unique number and have each pair choose who keeps it.
**Recommendation.** A. **Undo.** n/a.

## D8. Duplicate sales and shared national IDs (treatment in Phase 3)
Approve: (i) which of the 77 probable and 9 possible groups are duplicates (per-pair confirmation), (ii) clearing the ~104 placeholder/bulk-copied national IDs, (iii) the 4 "same person registered twice" pairs are resolved by the owner deactivating one account (never merged by me).

## D9. Ledger gaps (Phase 2 F2/F3)
310 accepted sales without a posting (37.3 M RWF) and 167 postings without a sale (24.3 M RWF). **Options.** A. Give each account owner the two lists to confirm; backfill or reverse only what they confirm. B. Leave and disclose. **Recommendation.** A.

## D10. Platform administrator
Needs a real person's first name, last name and e-mail (and a password set by that person through the reset link). **Do you want me to run the bootstrap with details you give me?** Not done without them.

---

## What I will do after your answers
Implement the chosen options in small steps (role grants, journal reversals batch, correction files), each with regression tests, a log and a rollback, and re-run the whole suite and `gemura:recovery:preflight`.
