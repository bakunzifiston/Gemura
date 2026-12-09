# Progress

## Round 7 - MCC management and data health (9 December 2026)
Rules kept: production untouched, no historical business data changed, no migration, nobody promoted, no payroll payment enabled, not declared production-ready.
- **D11 implemented**: an eligible member of an MCC can request the `manager` role (`config/role_requests.php`: requestable `manager`, rules `collection_centre_only` and `only_when_no_manager`). Checked when asked **and again when answered**. A platform administrator (`platform.users.manage`) must approve; declining needs a reason; **a platform user cannot answer for an account they belong to or their own request** (refusal is audited as `role_request.self_decision_refused`); approval is upgrade-only (never removes access); approving a requester who does not match the manager named on the approved onboarding record (phone), or where there is none, needs a written reason. The queue shows that match as evidence only. Every step is audited (`role_request.created/approved/declined`, `role_assigned` with `via: role_request`, and the approval records the account, the requester and the onboarding match). **Nobody is promoted automatically; the 37 existing supplier members keep their role until they ask and an administrator answers.** `farm_owner` stays a separate request. 7 new tests (`ManagerRoleRequestTest`).
- **Data health** now separates: individual accounts (1,178 - one person running their own account; counted, not listed), MCCs without an admin/manager (37, with open-request counts), several members without a manager (0), accounts with data but no member (8), memberships without a role (40), users without an account (52), payroll-blocked accounts (41), shared phones (72).
- **Payroll**: options A-D compared with figures (security, accounting, operations) in `phase4/PAYROLL_OPTIONS_COMPARISON.md`. Key fact: only 3 of the 41 payroll accounts have two people, so any two-person rule blocks the rest. Nothing enabled.
- **ENH-2**: final technical and business recommendation added to `phase4/ENH2_TECHNICAL_REVIEW.md` (section 9). Not implemented.

---

## Round 6 - pre-production cleanup while waiting for the fresh backup (9 December 2026)
Rules kept: production untouched, nothing imported/restored/deleted, no role or owner assigned, no historical record changed, no migration, no payroll enabled, no deployment. Only code, tests and documents changed; the development database was only read (the importer dry run rolled back).
Done:
- **Visibility defect fixed**: 18 MCCs approved through onboarding were missing from the MCC directory and from the dashboard MCC count (their only member is typed `supplier`). An approved onboarding record now counts as MCC evidence (`Account::scopeCollectionCentres`, `PlatformKpiService`). Directory: 79 -> 97 active MCCs.
- **Platform > Data health** (read-only, `platform.accounts.view`, audited): MCCs without an admin/manager (37), personal accounts without one (1,178), users without an account (52), memberships without a role (40), accounts that cannot pay payroll (41), shared phone numbers (72). Nothing is assigned from it; it points to the existing role-request workflow.
- **Inactive MCCs** directory repaired (a deactivated account loses its active members, so the old rule found none): 5 accounts, all empty shells, now listed with the reason in the code.
- **Demo isolation**: `gemura:demo:list` (read-only) lists the 11 demo/test accounts and 4 users to exclude from production with a CSV; demo/test accounts are marked "Demo or test" in the platform directories. The demo seeder already refuses to run outside `local`.
- **Recovery tooling re-verified**: `gemura:recovery:import --verify` (79 tables, 0 missing, all sums equal) and `--dry-run` (76,019 source rows, 0 inserted, 76,019 already present, rolled back): repeatable, no duplicates.
- **Security scan**: of 484 routes only the 7 public sign-in/reset/locale routes lack `auth`/`can`; sign-in, forgot and reset are throttled and guest-only.
- **Tests: 773 passing** (was 764 at the start of the day).
Investigated, no safe code change possible without you (see `PRE_PRODUCTION_CHECKLIST.md`): timezone (needs the original server timezone), payroll (needs option A-D), ENH-2 (needs approval), the 232 1901-dated sales (tooling and review lists are ready; needs real dates), shared phones and national IDs (review lists ready; no merge without approval), first platform administrator (command ready; needs the person).

---

## Round 5 - approved safe code changes (8 December 2026)
Done: D1 farm-owner role and request workflow (assigned to nobody); D2 payroll separation-of-duties **prepared, disabled**, rules in `phase4/PAYROLL_APPROVAL_PROPOSAL.md`; per-account review lists for D3, D4, D5, D8, D9 (`gemura:recovery:review-lists`, read-only); D7 sign-in fix retained; ENH-2 technical review (not approved); timezone inspection (nothing changed). **718 tests passing.** No data corrected, no migration, production untouched. Report: `TECHNICAL_CHANGES_REPORT.md`.
Waiting for you: payroll approval option (A-D) because **no account can currently pay payroll**; ENH-2 decision; original server timezone; the real platform administrator; filled-in review lists before any correction batch.

---

## Round 4 - production-blocker remediation (8 December 2026)
Rules kept: no production touched, original data preserved, nothing deleted, no silent merges, no invented dates, rollback and audit for every correction. **No data was changed in this round.**

| Phase | Status | Report |
|---|---|---|
| 1 Authentication and access | Code fixes done and verified (shared-phone sign-in resolved by password, never guessed: 152/152 on real pairs; role-less memberships completable by the owner; readiness command). Open: real platform administrator (needs a person), farm-owner role (decision D1) | `phase1/PHASE1_REMEDIATION_REPORT.md` |
| 2 Financial integrity | Transaction-level evidence produced (F1-F4); disclosure fixed in exports and reversals. Corrections wait for approval | `phase2/PHASE2_REMEDIATION_REPORT.md` |
| 3 Historical records | Evidence complete incl. payroll overlaps; controlled correction tool built (whitelist, approval, log, audit, rollback). No record changed | `phase3/PHASE3_REMEDIATION_REPORT.md` |
| 4 Business rules | Ten decisions documented with evidence, options, recommendation, undo | `phase4/DECISIONS_REQUIRED.md` |
| 5 Testing | **701 tests passing** (683 -> 701: +18 across phases 1-3), run after each phase; permissions, isolation, reconciliation, rollback and record accessibility covered | this file, each phase report |

Correction log: `CORRECTION_LOG.md`. Next: your answers to `phase4/DECISIONS_REQUIRED.md`.

---

## Round 1 - recovery (done, 8 December 2026)
- [x] Backup restored (`gemura_recovery_src`), audited, schema compared
- [x] Importer built and run on the development database (75,988 rows), repeatable, reconciled
- [x] Memberships backfilled (1,329), role grants seeded
- [x] Smoke test, seven reports

## Round 2 - validation and pre-production hardening (done, 8 December 2026)
- [x] 1. Demo/test records: `config/test_records.php`, `TestRecords`, platform statistics exclude them (11 accounts, 4 users). Earlier "16 test-like users" corrected.
- [x] 2. Roles: 362 `system_admin` assignments reviewed by activity and replaced (`gemura:recovery:roles`, rollback file kept); isolation and permissions tested on synthetic and real data.
- [x] 3. Questionable sales investigated (1901 dates = bulk-import defect; 719 placeholder "System" convention; 19 paid-then-cancelled; duplicates split into legacy-distinct vs probable/possible); computed flags, list filter, dashboard alert.
- [x] 4. Ledger ownership: confirmed from records (9,381) vs inferred (781); ENH-2 `ownership_basis`; reports show a provisional-figures warning; 492 wrong guesses corrected.
- [x] 5. Importer: reconciliation in transaction, production guard, privilege check, role restore, logging; security/integrity implications documented.
- [x] 6. Tests: 683 passing (16 new in `tests/Feature/Recovery/`).
- [x] 7. All reports updated; `PRE_PRODUCTION_CHECKLIST.md` written.

## Next (needs the owner)
Approve ENH-2; decide the items in section 3 of `PRE_PRODUCTION_CHECKLIST.md`; approve the production run.

## Undo (development)
- Whole import and everything after: `pg_restore --clean --if-exists -d gemura_dev storage/app/private/backups/gemura_dev_pre_recovery_20261208_105923.dump` (then re-run the steps in `MIGRATION_EXECUTION_REPORT.md`).
- Roles only: `php artisan gemura:recovery:roles --rollback=storage/app/private/recovery/role_assignment_20261208_093003.json`.
- Ledger owners: the CSV `storage/app/private/recovery/ledger_ownership_20261208_092828.csv` lists the old and new value of every changed row.
