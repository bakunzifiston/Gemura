# Evidence: 19 sales that are paid in full but cancelled or rejected

Read-only analysis of `gemura_dev` (identical to the backup for these rows). Nothing was changed. Row-level data: `evidence/paid_then_cancelled_sales.csv` (ids only); a version with account names is in `storage/app/private/recovery/audit/paid_then_cancelled_named.csv` (git-ignored: names are personal data).

## What the records show
| Measure | Value |
|---|---|
| Sales | 19 (11 cancelled = 2,386,300 RWF, 8 rejected = 299,470 RWF); total **2,685,770 RWF** |
| `amount_paid` equals the full sale value | 19 of 19 |
| Suppliers / customers involved | 16 / 11 |
| Sale and last change on the **same day** | 9 |
| Changed 1 - 14 days after the sale | 6 |
| Changed more than 14 days later (up to 48 days) | 4 |
| `payment_history` empty although marked paid | **13** (no individual payment event exists) |
| `payment_history` with an entry | 6 (e.g. "inyange paid via bank", 400,000 RWF) |
| Has a matching "Milk collection/sale" ledger posting (same time and value) | 11 |
| Has a ledger "Payment received/made" line of the same amount within 30 days | 5 |
| Ledger lines mentioning refund, cancel, reverse or return | **0 in the whole ledger** |
| Flagged by the application as `paid_not_accepted` | 19 |

## Reading of the evidence
- **Not a data-entry accident**: the amounts are exact and the statuses are real transitions in the old system.
- **Probable pattern A (13 sales)**: recorded already marked "paid" (cash on delivery) with no payment event, then rejected/cancelled, mostly the same day or within days. The payment may never have happened, or happened in cash and was returned off-system. The data cannot say which.
- **Pattern B (6 sales)**: a real payment event exists (bank/mobile) and the sale was cancelled afterwards (1 - 11 days later). A refund is expected and is not recorded anywhere.
- **The ledger was not corrected** for 11 of the 19: the milk posting remains.

## Cannot be determined from the data
Whether money was actually returned. Needs the paying parties or bank/mobile-money statements.

## Options for the business (not applied)
Record a refund (reversal) per sale; or confirm "never paid" and clear `amount_paid` through a documented adjustment; or leave flagged. Any choice needs an audit entry and, for the ledger, a reversal posting.
