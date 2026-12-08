# Executive summary

**The production backup (23 May 2026) is restored, understood and imported into the development application; the numbers reconcile, the over-broad access has been fixed, and doubtful records are flagged. It is not yet approved for production: three business decisions and one schema approval are outstanding (see `PRE_PRODUCTION_CHECKLIST.md`).**

## What the backup holds
1,376 people and 1,444 accounts, 1,193 supplier ↔ customer relationships, **14,801 milk sales (about 2.5 million litres, 1.0 billion RWF)**, a **10,162-transaction ledger (749.7 million RWF)**, **217 payroll runs with 3,408 payslips (444.0 million RWF)**, 76 loans, 84 products, 18 MCC profiles and 17,437 Rwandan locations, in 80 tables.

## Import (done)
75,988 rows imported with their original ids; repeatable (second run adds nothing); every source row present and every numeric total identical to the backup.

## Hardening (done, this round)
- **Demo/test data** can now be recognised safely (pattern **and** no activity) and is left out of platform statistics: 11 accounts and 4 users flagged. The first report wrongly called 15 real people "test users"; corrected.
- **Access**: the 362 blanket `system_admin` assignments were replaced by least-privilege roles judged from what each person actually did (54 admin, 47 manager, 257 supplier, 2 customer, 2 veterinary officer). Nobody was made a platform administrator. Reversible from a recorded file.
- **Questionable sales** were investigated: the 1901 dates are an import defect (one batch, real dates lost); 719 of the 724 "no relationship" sales are a legacy "System" placeholder convention; 19 sales were paid then cancelled with no refund recorded; of 182 "duplicates", 67 groups are distinct legacy records and about 187 rows are flagged as probable/possible duplicates. All kept as recorded and **flagged** (1,171 of 14,801) in the sales list and on the dashboard.
- **Ledger ownership**: 92.3 % of the 10,162 transactions are now **confirmed** from the sale, payroll, loan or inventory record they describe; 7.7 % remain **inferred** and are labelled so in reports. 492 earlier wrong guesses were corrected.
- **Importer** hardened: reconciliation inside the transaction, production guard, privilege check, role-setting restore, logging.
- **Tests**: 683 passing (16 more than before this round).

## Decisions and approvals needed from you
1. Approve ENH-2 (one extra nullable column, `accounting_transactions.ownership_basis`) and, only then, the production run.
2. Decide how to settle the 19 paid-but-cancelled sales (2.7 M RWF), the 232 sales with unknown dates, the duplicate-looking sales and the 43 shared national IDs.
3. Decide whether farmers should manage their own farm and sales in the application (they now hold the read-mostly `supplier` role) and who approves payroll (only `accountant`/`system_admin` hold `payroll.approve`).

Nothing has been deployed and no production data was touched.
