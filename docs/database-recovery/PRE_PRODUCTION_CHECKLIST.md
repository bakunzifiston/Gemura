# Pre-production checklist

Status on 9 December 2026 (round 6 notes below). **Do not run the production import until every item under "Prerequisites" and "Decisions" is ticked.**

## Round 8 (10 December 2026): D2 payroll decision recorded
| Item | Status |
|---|---|
| **D2 payroll: decision** | **Approved by the owner: Option A, with Option B's separation of duties introduced gradually** (supersedes "waiting for your choice" in round 7). The application **only records** payments; it never moves money |
| Approved scope | (1) `accountant` becomes a requestable, MCC-only role through the D11 workflow; a platform administrator approves every request; never automatic. (2) An MCC needs an appointed accountant before it can authorize payroll payments. (3) "The generator cannot pay" applies only to MCCs with enough members for independent authorization. (4) Record only, no money movement. (5) Payroll payments stay disabled until the workflow passes a rehearsal on copies of two real MCC accounts in development. (6) Existing payroll records and payment history are preserved; no unpaid payslip is marked paid |
| Implementation | **Built in development only (10 December 2026, owner approved the design).** Nothing deployed, no real payment enabled, `gemura_dev` not modified (fingerprints before/after identical). See "Build and rehearsal" below |
| Real payroll | **Disabled** (`PAYROLL_PAYMENTS_ENABLED=false`, platform switch never turned on). Nothing is deployed or enabled for real payroll operations without the owner's further written approval |
| Production readiness | **Not declared** |

### Round 8: build and rehearsal (D2, 10 December 2026)
| Item | Status |
|---|---|
| Master payment switch | **Built.** Server ceiling `PAYROLL_PAYMENTS_ENABLED` (default false) **and** an audited platform switch (Platform > Payroll payments, new platform permission `platform.payroll.switch`, reason required, who/when recorded as `platform.payroll_payments_switch_changed`). Both must be on; refused for everyone, accountants and system administrators included. No migration (state = latest audit entry; no entry = off) |
| Accountant requestable | **Built, but blocked on real data** (finding below). MCC only, platform administrator answers, a reason is always required, never automatic |
| Separation of duties per MCC | **Built.** `PAYROLL_SEPARATION_OF_DUTIES=auto` (default): applies only in an account with 2+ active members holding `payroll.approve`; `always` and `off` remain; the old true/false flag reads as always/off |
| "Record payment" wording | **Done** (EN, RW), with a note that no money moves; a notice replaces the button while the switch is off |
| Data Health | **New card:** MCCs with payroll and exactly one approver (separation not enforced there) |
| Rehearsal on scratch copies of two real MCCs | **35 of 35 checks passed** (GAHENGERI, 4 members; MCC GISHALI, 1 member). The scratch database was dropped afterwards |
| **Finding: decided 10 December 2026** | On the real role definitions no existing member can request `accountant` (it would remove permissions they hold). **Owner chose Option 1: keep the existing appointment path.** Each MCC must provide a **separate person**, appointed by a platform administrator through Users > Manage > Add to account (reason required, audited). The "approving never removes access" safeguard is **not weakened**, supplier-to-accountant access replacement is **not allowed**, and the accountant role is **not widened**. The request route stays configured but is offered only to a member whose current role is fully covered by the accountant role (none exist in the recovered data) |
| Real payroll | **Still disabled.** Needs your further written approval |

### Round 8: timezone decided (10 December 2026)
| Item | Status |
|---|---|
| Timezone | **Decided by the owner: Africa/Kigali.** `APP_TIMEZONE` defaults to `Africa/Kigali` (`config/app.php`) and the PostgreSQL session uses the same zone (`config/database.php`, `DB_TIMEZONE`), so the application and the database share **one clock**. This supersedes the earlier "UTC in storage, Kigali on screen" plan (`timezone/TIMEZONE_ASSESSMENT.md` sections 4-5); the in/out conversion work is **not needed** |
| Historical data | **Not rewritten.** The backup shows the original system also used one clock. Whether that clock was UTC or Kigali is **still unverified**: if it was UTC, old timestamps would show 2 hours early. Please run `SHOW timezone;` on the original production server and tell me |
| Production | Set `APP_TIMEZONE=Africa/Kigali` in the server `.env` (in `.env.example`); the database server may stay as is. The "same timezone" readiness check passes in development |
| Tests | New `TimezoneTest`; full suite **812 passing** |

## Round 7 (9 December 2026): gate ledger update
| Item | Status |
|---|---|
| D11 manager role request | **Implemented and tested** (approval by a platform administrator only; no self-approval; account-scoped; audited; nobody promoted). First real use needs the fresh data |
| Data Health separates individual accounts from missing owners | **Done** |
| D2 payroll | Options A-D compared (`phase4/PAYROLL_OPTIONS_COMPARISON.md`). **Waiting for your choice.** Payments remain disabled |
| ENH-2 | Final recommendation written (`phase4/ENH2_TECHNICAL_REVIEW.md` section 9). **Waiting for your approval.** Not implemented |
| Production readiness | **Not declared.** Blockers unchanged: real platform administrator, demo records, timezone, payroll option, ENH-2, rehearsal on the fresh backup, business decisions |

## Round 6 (9 December 2026): what changed, what did not
- **Fixed:** 18 approved-onboarding MCCs were invisible in the MCC directory/KPI; inactive-MCC directory was empty; demo/test records are now marked and listed (`gemura:demo:list`); Platform > Data health shows missing owners, roles and links. **773 tests passing.**
- **Accounts without an admin/manager (1,215):** every one is a single-member account (1,178 personal, 37 MCCs). Personal accounts are normal; the **37 MCCs** have a `supplier`-role person as their only member, so nobody can manage the MCC. The existing role-request workflow only offers `farm_owner`. **New decision D11:** make `manager` requestable for an MCC member (answered by a platform administrator), or have a platform administrator assign the manager from the onboarding record. Recommended: requestable `manager`, upgrade-only, answered by a platform administrator; never automatic.
- **Still blocking (unchanged):** real platform administrator (needs a person), demo records present in this database (expected here; must be absent in production), timezone decision, payroll approval option, ENH-2 approval, rehearsal on the fresh backup.
- **Needs the fresh backup:** re-run `--verify`, the review lists, `gemura:demo:list`, Data health and the preflight on the new data; anything created after 23 May 2026 is not in the current backup.

## New blocker found in round 5
**Payroll cannot be paid**: after the role clean-up none of the 41 accounts that ran payroll has a person holding `payroll.approve` (see `phase4/PAYROLL_APPROVAL_PROPOSAL.md`). Needs decision D2 before real payroll.

## Status after the remediation round (8 December 2026)
Audit blockers B1 - B7:
| Blocker | Status |
|---|---|
| B1 Phone sign-in ambiguity | **Fixed and verified** (password decides, never a guess; 152/152 on real pairs; 4 tests). Shared-number policy: decision D7 |
| B2 Approve ENH-2 (`ownership_basis`) | **Waiting for you** |
| B3 Real platform administrator; no demo records in production | **Waiting for a person's details (D10)**; `gemura:recovery:preflight` fails until it exists |
| B4 Timezone policy | **Waiting for decision D6** (evidence in `phase4/DECISIONS_REQUIRED.md`); preflight fails until database and application agree |
| B5 Ledger consistency, role questions | Evidence done (Phase 2); disclosure fixed; corrections and D1/D2/D3/D9 **wait for approval** |
| B6 Rehearsal on a production-like copy | Not started (needs the decisions above first) |
| B7 Correct earlier reports | **Done** (corrections listed in `audit/FINAL_PRE_PRODUCTION_AUDIT.md`, section 9) |
Tests: **701 passing**. Go/no-go: still **NO-GO** until B2, B3, B4, B6 and the decisions are closed.

## 1. Completed work
- [x] Backup restored and audited (80 tables, 0 restore errors, schema identical but for the declared enhancements).
- [x] Import into development: 75,988 rows, original ids, repeatable, every source row present, every numeric total identical.
- [x] Importer reviewed and hardened (reconciliation inside the transaction, production guard, privilege check, role-setting restore, logging); 11 importer tests including rollback and repeatability.
- [x] Demo/test records identifiable and kept out of platform statistics (11 accounts, 4 users); the earlier mislabelling of 15 real people corrected.
- [x] 362 blanket `system_admin` assignments replaced by least-privilege roles; no tenant account holds `system_admin` any more; platform administrator preserved; reversible.
- [x] Questionable sales investigated and classified; 1,171 flagged in the application, none altered.
- [x] Ledger ownership: 92.3 % confirmed from other records, 7.7 % inferred and labelled; reports warn when provisional figures are included.
- [x] Isolation and permissions verified by tests and on the real recovered data (admin, manager, farmer, customer).
- [x] Full suite: **683 tests passing**.

## 2. Outstanding issues (technical)
| Issue | Detail | Owner |
|---|---|---|
| Review decisions are not stored | The flags are computed. Recording "confirmed / corrected / dismissed" per sale needs a table. | Needs your approval |
| 781 ledger transactions with inferred owners | 254 are weak (creator works for several accounts). They need a manual review by the accounts' owners. | Business |
| Payroll approval | `payroll.approve` belongs to `accountant`/`system_admin` only; no recovered account has an accountant except 2. | Business |
| Phone-only people | Many suppliers have no usable password. | Support process |
| Real-browser / external penetration test | Not done (automated tests only). | You |

## 3. Business decisions still required
1. **19 sales paid in full but cancelled/rejected (2,685,770 RWF):** refund, re-open, or keep as is?
2. **232 sales with 1901 dates:** supply true dates from paper records, or leave excluded from period reports?
3. **187 duplicate-looking sales and 14 same-account sales:** review and cancel, or confirm?
4. **43 shared national IDs, 14 case-different e-mail pairs:** merge, correct or accept?
5. **Farmer role:** should farmers manage their own farm, production and sales in the application? (They now hold the read-mostly `supplier` role.) If yes, a farm-owner role must be defined.
6. **Who approves payroll** in each MCC, and whether the 54 `admin` owners should also be `accountant`s. *Decided 10 December 2026 (round 8): Option A; an accountant is appointed per MCC by a platform administrator on request. Built in development; appointment is by a platform administrator adding a separate person (owner decision, round 8).*
7. **Test accounts:** keep flagged, or archive (set inactive) in production?
8. **Approve ENH-2** (`accounting_transactions.ownership_basis`, nullable, additive).

## 4. Technical risks
| Risk | Mitigation |
|---|---|
| Importing with foreign-key triggers disabled can load orphans | Full foreign-key scan and reconciliation inside the same transaction; rollback on any problem; tested |
| A superuser connection is needed | One-off maintenance connection, removed afterwards |
| Writes during the import could race | Maintenance mode is enforced in production |
| Role changes affect real people's access | Dry run first; rollback file; audit log; role-by-activity rule is explicit and tested |
| Inferred ledger owners could be wrong | Labelled, flagged in reports, listed in the log; 92.3 % confirmed |
| Computed flags run SQL over a whole account's sales | Measured 40 – 450 ms on the largest account (4,300 sales); revisit if an account exceeds ~50,000 sales |
| Legacy `user_accounts.permissions` JSON is ignored | Authorization is role-based; confirm nobody relies on the old flags |

## 5. Production migration prerequisites
1. Your explicit approval, and approval of ENH-2.
2. A verified, restorable backup of the production database (`pg_dump -Fc`, test-restored).
3. The backup file restored into a **separate** database on the same server; checksum recorded.
4. Run `php artisan migrate` (adds ENH-2) on production first.
5. `php artisan down` (maintenance mode); stop queue workers and schedulers.
6. A one-off superuser database role in `RECOVERY_SOURCE_*`/`DB_*` settings.
7. `php artisan gemura:recovery:import --dry-run --allow-production`, read the result, then the real run with `--report=`; then `--verify`.
8. `php artisan gemura:memberships:backfill --apply`, `php artisan db:seed --class=RolePermissionGrantSeeder`, `php artisan gemura:recovery:roles` (dry run, review) and `--apply`, `php artisan gemura:recovery:import --ownership`.
9. Smoke test as an admin, a manager, a farmer and a customer; check isolation (404 on a foreign record).
10. `php artisan up`; keep the rollback files (`storage/app/private/recovery/`) and the pre-import backup for at least 30 days.

## 6. Is the recovered development application ready for production migration?
**Technically yes, subject to the approvals above.** The data is complete and reconciled, access is least-privilege and isolated, doubtful records are visible rather than hidden, and the importer is safe to repeat and to roll back. **Not yet approved**: items 1 – 8 in section 3 need your decision and ENH-2 needs your approval.
