# Phase 3 report: historical records

Status: **evidence complete; a controlled correction procedure is implemented; no record was changed.** Each item below ends with the treatment awaiting your approval.

Evidence reports already produced (see `docs/database-recovery/audit/evidence/`): paid-then-cancelled sales, unknown-date sales, duplicate sales, shared national IDs. New in this phase: historical payroll overlaps (`phase3/payroll_repeated_periods.csv`).

## 1. The correction procedure (implemented)
`php artisan gemura:recovery:corrections <file.csv> [--apply] [--rollback=<log>]` (`ApprovedCorrections`).
- One row per value: `table,id,column,expected_old,new_value,approved_by,approval_ref,reason`. A row without approver, reference or reason is refused.
- **Whitelist only**: `milk_sales.sale_at` and `users.nid`. Any other column is refused. A date must be between year 2000 and now.
- **Stale-file protection**: the current value must equal `expected_old`, otherwise the whole file is refused.
- **All or nothing**, **dry run by default**, nothing is ever deleted.
- Every applied value is written to a JSON log (old and new) and to the audit trail (`recovery.correction_applied`, with approver, reference and reason); `--rollback=<log>` restores every old value and audits it.
- 3 tests (`ApprovedCorrectionsTest`): apply + log + audit + rollback; stale file, anonymous approval, other columns, future and invented dates refused with nothing applied; national ID cleared and restored.

The tool **cannot invent** a date or merge people: it only writes what a person typed and approved.

## 2. Item by item
| Item | Evidence (summary) | Treatment proposed | Needs |
|---|---|---|---|
| **19 paid-then-cancelled sales** (2,685,770 RWF) | 13 have no payment event, 6 have one; 11 still posted in the ledger; no refund recorded anywhere. | Per sale, the parties confirm: *never paid* (then the paid flag is cleared by an approved correction, which this tool does not yet allow) or *paid and refund due* (record the refund outside the application and reverse the posting). | Approval; the tool whitelist must be extended for `amount_paid`/`payment_status` if "never paid" is chosen. |
| **232 sales dated 1901** | One import batch of monthly summaries; year lost; provably before 2025-08-25; ids 1422 - 1653. | The owner supplies the real date per row (or per supplier and month) from paper records; applied with the correction tool. Until then they stay flagged and out of dated reports. **No date is guessed.** | Dates from the business. |
| **77 probable + 9 possible duplicate groups** | See Phase 2 F4: 75 of 77 also double-posted; 2 groups have a paid extra sale; 67 legacy groups are not duplicates. | The parties confirm each pair; confirmed extras are cancelled through the status flow and their postings reversed (Phase 2). The 2 paid cases are settled with the supplier first. | Approval and confirmations. |
| **43 shared national IDs** (209 users) | 41 users on placeholder IDs, 63 on a copied ID (one creator, two days), 8 + 8 same person/family, 89 different people. | Clear the placeholder and bulk-copied IDs (about 104 users) with the correction tool and ask people for their real ID; **never merge** accounts: "same person registered twice" (4 pairs) is for the owner to resolve by deactivating one account through the platform pages. | Approval; the people. |
| **Historical payroll overlaps** | 3,229 of 3,408 payslips overlap another of the same supplier and account. 650 supplier/period groups have several payslips: **577 generated only** (1,613 payslips, 214.8 M net), **67 with one paid and the rest generated** (263 payslips, 44.1 M net, 9.0 M paid), **6 with 2+ paid** (24 payslips, 62,500 RWF paid), 1,508 single. 3,038 payslips (419.0 M RWF net) were never paid; 206 of them (35.0 M) belong to a supplier/period that also has a paid payslip; 1,001 (76.4 M) ended more than 60 days before the dump. The application refuses to pay 62 of 62 generated duplicates beside a paid twin and refuses new overlapping runs. | Do **not** delete or edit payslips. Treat "generated, never paid" as **drafts** in reporting (no change to data), and have each MCC confirm the 6 groups with several paid payslips for the possible double payment. | Approval of the reporting treatment; confirmations. |

## 3. Preservation
Nothing was altered. The original rows remain readable in the application (flagged), in `gemura_recovery_src` and in the backup file.

## 4. Test run after the phase
701 passing.
