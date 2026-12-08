# Data correction log

| Date | Record(s) | Change | Approved by | Log / rollback |
|---|---|---|---|---|
| 2026-12-08 | role assignments (362) | `system_admin` replaced by least-privilege roles | project owner (Phase "pre-production hardening") | `storage/app/private/recovery/role_assignment_20261208_093003.json`; `gemura:recovery:roles --rollback=` |
| 2026-12-08 | accounting_transactions.account_id / ownership_basis (10,162) | owner derived from the record each transaction describes; basis labelled | project owner | `storage/app/private/recovery/ledger_ownership_20261208_092828.csv` |
| 2026-12-08 | users.password_hash of one user (MCC MUGOMERO admin, id 88cdb5df-3141-4ad1-b7e8-de2d40f23a1b) | temporary password set at the owner's request after a failed login (development database only) | project owner | old hash saved in `storage/app/private/recovery/password_rollback_88cdb5df-3141-4ad1-b7e8-de2d40f23a1b.txt` (private); restore with an UPDATE of `password_hash`; audit entry `support.temporary_password_set` |
| 2026-12-08 | users.password_hash of one user (MCC Kirehe Indacyemwa manager, id 44905f7f-9693-47ba-910a-4fc17d21ffe2) | temporary password set at the owner's request for MCC testing (development database only) | project owner | old hash in `storage/app/private/recovery/password_rollback_44905f7f-9693-47ba-910a-4fc17d21ffe2.txt` (private); audit entry `support.temporary_password_set` |
| 2026-12-08 | users.password_hash of one user (GAHENGERI admin, id ae2026e7-4ab3-44ee-b425-e38e9e3b8ea8) | temporary password set at the owner's request for MCC testing (development database only) | project owner | old hash in `storage/app/private/recovery/password_rollback_ae2026e7-4ab3-44ee-b425-e38e9e3b8ea8.txt` (private); audit entry `support.temporary_password_set` |

**Remediation phase (this round): 0 data corrections applied.** Every historical or financial correction waits for approval (`phase4/DECISIONS_REQUIRED.md`) and will be applied only through `gemura:recovery:corrections` (whitelist, approver and reason required, log, audit trail, rollback) or the audited journal reversal. Entries are added here with date, records, approver and rollback file.
