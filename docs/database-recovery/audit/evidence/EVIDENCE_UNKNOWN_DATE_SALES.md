# Evidence: 232 sales dated in 1901

Read-only analysis. Row-level data: `evidence/unknown_date_sales.csv` (ids only). Nothing was changed.

## What the records show
| Measure | Value |
|---|---|
| Rows | 232, all `accepted` |
| `created_at` | 2025-08-25 08:56:40 - 08:56:41 (one batch, two seconds) |
| Legacy ids | 1422 - 1653, **one contiguous block**; no dated row lies inside that id range |
| Customer | one account (KOPERATIVE KOZAMGI) |
| Suppliers | 24 (each appears in several months) |
| Unit price | one value for all rows: 390 RWF |
| Litres / value | 54,787 L / 21,366,930 RWF |
| Distinct pseudo-dates | 10, all on the **24th at 21:49:42**, in January, March, April and June - December of **1901** (21 - 24 suppliers per month) |
| Neighbouring dated rows | ids 1300 - 1421: 2025-02-22 to 2025-03-07; ids 1654 - 1800: 2025-08-25 (the import day) |

## Reading of the evidence
- The block is a **monthly summary entry per supplier** (about 24 suppliers x 10 months) imported in one batch; the **year was lost**, the month and the "24th" survived. This is an **import defect**, not 232 independent errors.
- **Hard bounds that can be proved**: the true dates are **before 2025-08-25** (the batch was created that day). The neighbouring ids suggest the batch was entered after 2025-03-07.
- **Cannot be determined**: the real year. A date such as "24th of each month in 2024/2025" is plausible but is a guess and was **not** applied.

## Effect in the application
The rows are flagged `date_implausible`. They fall outside every dated report and dashboard period but are included in all-time totals (21.4 million RWF). Anyone reading all-time purchases from KOPERATIVE KOZAMGI sees them.

## Options for the business (not applied)
Supply the real dates (paper records / the supplier statements) and correct through an audited edit; or keep them dated "unknown" and exclude from period reports (already the effect today).
