# Phase 2 report: financial integrity

Status: **evidence produced at transaction level; two disclosure fixes implemented; every correction of figures waits for your approval.** No ledger or sales record was changed or deleted.

## 1. Method
Each milk ledger posting is read back to the sale it describes by recorder, timestamp, litres and unit price ("Milk collection from X - 40L @ 400 Frw/L"); sales are grouped by the same key so that duplicates are paired one-to-one. Recovered rows only (demo rows excluded; the 2026 dev demo sales dated November/December are not part of the backup). Files (ids only) are in `docs/database-recovery/phase2/`; the audit's earlier loose counts are refined here.

## 2. Findings with transaction-level evidence
| # | Finding | Result | File |
|---|---|---|---|
| F1 | Cancelled/rejected sales whose posting has **no accepted twin to belong to** | **106 sale keys, 114 excess postings, 8,356,075 RWF** (99 cancelled, 16 rejected sales involved). The audit's "115 / 8.4 M" was a loose count; this one pairs sale to posting. | `cancelled_rejected_still_posted.csv` |
| F2 | Accepted sales with no posting | **310 sales (37.3 M RWF)** (the audit said 314: 4 were dev demo sales). 307 belong to accounts that do post other sales; 108 have a candidate posting the same day with the same litres (probably the same sale posted with another timestamp or recorder), **199 (27.9 M) have no candidate at all**, 3 belong to an account that never posts. By month: January 2026 165, February 9, March 40, April 56, May 40. | `accepted_sales_without_posting.csv` |
| F3 | Postings with no matching sale | **167 postings, 24.3 M RWF** (126 "sale to" = 22.9 M; 41 "collection from" = 1.4 M); 108 have a candidate sale (same day and litres), **59 (15.4 M) have none**. | `postings_without_matching_sale.csv` |
| F4 | Probable duplicate groups and their postings | **77 groups**: **75 have one posting per sale** (89 extra sales = 2,889,180 RWF are also posted twice in the ledger), 1 has a single posting for the pair (1,560 RWF), 1 has no posting (256,500 RWF); **2 groups already have an extra sale marked paid**. | `probable_duplicate_groups_postings.csv` |
| F5 | Reversals of inferred transactions | **No reversal exists in the recovered data**; the defect only affected future reversals (they were stored as verified). | (code) |
| F6 | Provisional disclosure in downloaded files | The screens disclosed it, **CSV/XLSX exports did not.** | (code) |

Reading: the ledger is **optional bookkeeping** of the old system: of the 58 customer accounts with unposted sales only 14 post any milk at all, and 8,837 of 9,255 sale keys (95.5 %) pair exactly with their postings. Differences cluster in January 2026 (the month the ledger started) and in edits (108 + 108 candidate pairs). F1 and F4 are real overstatements if the sales are really invalid; F2/F3 need the accounts' own records to decide.

## 3. Implemented (disclosure only, no interpretation)
- **Exports**: the CSV/XLSX downloads of the income statement, balance sheet and the trial balance now end with the same notes as the screens (provisional owners; unbalanced books). 
- **Reversals**: the reversal of an inferred transaction takes the same ownership basis, so it is disclosed as provisional; a transaction without a reference is named by its short id ("Reversal of #1a2b3c4d").
- 3 new tests (`FinancialDisclosureTest`): notes appear in all three downloads only when inferred transactions exist; the reversal of an inferred transaction is provisional, of a confirmed one is not; nothing is deleted and the trial balance counts both.

## 4. Proposed treatment (NOT applied; needs your approval)
| Item | Proposal | Why it is your decision |
|---|---|---|
| F1 | For each of the 106 keys, post a **reversal** of the excess posting through the normal journal reversal (the original stays, dated today, reason "sale cancelled/rejected", approved by the account owner). | Changes reported revenue/expense of 106 postings. |
| F2/F3 | Do **not** create or delete postings by rule. Give each account owner the two lists (their sales without posting; their postings without a sale) to confirm; backfill only confirmed ones through the journal. | Creates ledger entries from inference. |
| F4 | After the business confirms which sales are duplicates (Phase 3), cancel the extra sale through the status flow and reverse its posting, as in F1. | Same as F1 plus the sale. |
| All | Apply only through the existing journal reversal path (audited). A reversal cannot itself be reversed by design, so nothing is applied without your approval and every batch is listed in a CSV with the ids of the reversals created. | |

## 5. Rollback
Code: revert the three small edits (`JournalService`, `ReportController`, `LedgerController`). Data: nothing changed.

## 6. Test run after the phase
701 passing (6 more than Phase 1, including the disclosure and corrections tests).
