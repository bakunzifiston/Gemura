# Recovery limitations

## Not recovered (by design)
| Item | Why |
|---|---|
| `_prisma_migrations` (56 rows) | Bookkeeping of the old application's migrations. |
| Anything created after 23 May 2026 12:26 | Not in the backup. |
| Gate deliveries, manifests, milk tests, credits, orders, supplier transfers, audit logs | Empty in the backup. |

## Recovered but not fully trustworthy (all flagged, none altered)
- **232 sales with 1901 dates**: the true dates are lost; they need the business's paper records.
- **19 sales paid but cancelled/rejected (2,685,770 RWF)**: refunds are not recorded.
- **187 rows that may be duplicates** and **14 same-account sales**: need a business review.
- **43 national IDs shared by several users, 14 e-mail pairs differing only by case.**
- **781 ledger transactions (7.7 %) with an inferred owner** (527 strong, 254 weak: the creator works for several accounts). Confirmed owners cover 92.3 %.
- **The flags are computed, not stored.** Recording a reviewer's decision (confirmed / corrected / dismissed) would need a table; not built without your approval.

## Judgement calls
1. **Ledger owner**: derived from the record the transaction describes; creator's account only as a labelled fallback (ENH-2 keeps the difference visible).
2. **Roles**: judged from observed activity. A farmer who recorded nothing in the old system is now a `supplier` (read-mostly); if farmers should run their farm in the application they need a farm-owner role (decision).
3. **`admin` for owners of finance data**: `admin` can manage accounting, payroll, loans and wallets but **cannot** reverse postings, approve or delete payroll, or export (reserved for `accountant`/`system_admin`). Payroll runs that need approval therefore need an accountant.
4. **Test records** are flagged by pattern *and* absence of activity; unusual cases can be listed in `config/test_records.php`.
5. **Passwords**: unchanged; people without a known password need a reset.
6. **Demo data stays** in the development database, flagged.

## Blockers
1. Production run: needs your approval, a superuser maintenance connection, a verified backup and maintenance mode.
2. ENH-2 (one nullable column) needs your approval.
3. The business decisions listed in `PRE_PRODUCTION_CHECKLIST.md`.
