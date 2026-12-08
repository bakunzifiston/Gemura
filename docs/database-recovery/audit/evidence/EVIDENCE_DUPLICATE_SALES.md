# Evidence: probable and possible duplicate sales

Read-only analysis. Row-level data: `evidence/duplicates.csv` (ids only, one line per group of identical sales); names in `storage/app/private/recovery/audit/duplicates_named.csv` (git-ignored). Nothing was changed.

A *group* is: same supplier, same customer, same timestamp and same litres, status not deleted.

## Classification
| Class | Groups | Extra rows | Value of the extra rows | Evidence |
|---|---:|---:|---:|---|
| **Legacy, distinct records** (all rows carry different legacy ids) | 67 | 81 | 4,044,370 RWF | The old system's import stamped many deliveries with one timestamp; every row is a separate legacy record. **Not duplicates.** None has a ledger posting (the ledger starts in 2026) and none lies in a paid payslip period. Not flagged. |
| **Probable duplicate** (live-era row, same recorder, entered within 5 minutes) | 77 | 92 | 3,147,240 RWF | Median **48 seconds** between the entries: a double submit. 75 of 77 groups have a ledger posting **per row** (the duplicate was posted to the ledger too); 2 groups lie inside a paid payslip period. Flagged. |
| **Possible duplicate** (live-era row, entered further apart) | 9 | 9 | 465,080 RWF | Median about 2 hours apart; 5 of 9 groups have postings per row. Flagged. |

## Financial reading
- If the 92 + 9 extra rows are real duplicates, **sales and ledger are overstated by up to 3.6 million RWF**; the ledger duplicates are visible as 87 identical-posting groups (103 extra postings, 3.2 million RWF), 79 of which mirror these sales one-to-one.
- Two posting groups have **fewer matching sales than postings** (63,500 RWF), which points to a double posting rather than a double sale.
- Suppliers inside paid payslip periods (2 probable groups) may have been paid for the extra litres: needs a check against the payslip.

## Cannot be determined from the data
Which of the pairs the people really intended twice (a second delivery of identical litres at the same minute is possible but unlikely). Only the parties can confirm.

## Options for the business (not applied)
Review the 86 live-era groups (list in the CSV); cancel the confirmed duplicates through the normal status flow (the application handles refunds only manually) and reverse the matching ledger postings.
