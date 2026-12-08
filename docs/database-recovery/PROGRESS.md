# Progress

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
