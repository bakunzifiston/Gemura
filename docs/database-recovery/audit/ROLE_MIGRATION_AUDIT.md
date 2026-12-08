# Role migration audit (362 `system_admin` assignments)

Read-only. Full per-assignment list: `role_migration_audit.csv` (ids only; 362 rows: user_account, user, account, old role, new role, reason, evidence counts, role currently in the database, legacy flags). The change file written by the migration is `storage/app/private/recovery/role_assignment_20261208_093003.json` (git-ignored, keep it).

## 1. Verification of what was done
| Check | Result |
|---|---|
| Every one of the 362 planned changes is in place in the database (role id and role text) | **362 / 362** |
| `system_admin` assignments left in tenant accounts | **0** |
| Evidence (finance / operations / team) recomputed independently from the data with different SQL | **0 differences** in 362 rows |
| Role decision recomputed independently from the stated rules | **0 differences** in 362 rows |
| Assignments in `admin`-type (platform) accounts touched | 0 (the only one, `platform_admin`, is unchanged) |
| `user_accounts.role` text equals the role slug | on every row |

## 2. Outcome matrix (kind of person, old role, new role, reason, number)
| Person kind | Old | New | Reason | n |
|---|---|---|---|---:|
| supplier | system_admin | supplier | no recorded activity | 257 |
| mcc | system_admin | manager | no recorded activity (kind = MCC) | 28 |
| supplier | system_admin | admin | finance activity | 24 |
| mcc | system_admin | admin | finance activity | 23 |
| supplier | system_admin | manager | operations activity | 16 |
| supplier | system_admin | admin | owns a team | 4 |
| mcc | system_admin | admin | owns a team | 2 |
| mcc | system_admin | manager | operations activity | 2 |
| customer | system_admin | customer | no recorded activity | 2 |
| veterinarian | system_admin | veterinary_officer | no recorded activity | 2 |
| farmer | system_admin | manager | operations activity | 1 |
| collector | system_admin | admin | finance activity | 1 |
| | | | **Total: admin 54, manager 47, supplier 257, customer 2, vet 2** | 362 |

## 3. What each resulting role can do (effective account-scope permissions, measured in the database)
| Role | Permissions | Reverse postings | Approve payroll | Assign roles | Manage members | Create sales |
|---|---:|:-:|:-:|:-:|:-:|:-:|
| system_admin (nobody holds it in a tenant account now) | 86 | yes | yes | yes | yes | yes |
| admin | 74 | no | no | yes | yes | yes |
| manager | 53 | no | no | no | yes | yes |
| accountant | 24 | yes | yes | no | no | no |
| supplier | 9 | no | no | no | no | no |
| customer | 9 | no | no | no | no | no |
| veterinary_officer | 13 | no | no | no | no | no |
| collector / agent / operator | 13 / 15 / 10 | no | no | no | no | yes / yes / no |

Module access measured with a real recovered user per role (HTTP status; 200 = opens, 403 = refused):
- **admin**: every business module and finance (trial balance, journal, payroll, loans, wallets, charges); 403 on platform pages.
- **manager**: sales, relationships, farm, production, products, orders, members; 403 on all finance.
- **supplier / customer**: sales, relationships, products, orders, inventory sales, milk-sales report, gate deliveries; 403 on farm, production, finance, members.
- **veterinary_officer**: animals, farms, products, relationships, inventory sales; 403 on sales and finance.
- **accountant**: finance only; 403 on sales/farm.
- **No user other than `admin@demo.test` holds any platform permission.**

## 4. Isolation and access restrictions
- 80 randomly chosen active users, each asking for another account's sale, ledger transaction, payroll run, loan and wallet and loading its own sales list: **946 checks, 0 leaks** (every foreign record returned 404/403; every sale listed belonged to the account).
- The earlier real-data checks (admin / manager / farmer / customer of the largest accounts) agree.
- Platform separation: exactly one account of type `admin` (Gemura Platform) with one assignment (`platform_admin`, user `admin@demo.test` = **the demo administrator**). Roles holding `platform.*` permissions: only `platform_admin`; none is assigned in any tenant account.

## 5. Side effects and risks found
| # | Finding | Detail |
|---|---|---|
| R1 | **No real platform administrator exists.** The only one is the demo user `admin@demo.test`. | The backup has none. Production needs one created with `gemura:platform:bootstrap-admin`; the demo account must not exist there. |
| R2 | **261 accounts have no admin/manager any more.** | They are personal farmer/customer accounts now held by `supplier`/`customer` roles (read-mostly). Nobody can add members or manage farm/production there. Business decision (farm-owner role). |
| R3 | 54 `admin` holders cannot approve payroll or pay payslips (`payroll.approve` is `accountant`/`system_admin` only). | Payroll can be generated but not paid by them. |
| R4 | **40 people have an active membership but no role in 11 accounts** (in the backup itself). | None ever signed in or recorded a sale; 39 have another role elsewhere, 1 has no way in. They cannot act in those accounts. Needs a decision. |
| R5 | Legacy flags: of the 261 who became supplier/customer/vet, **19** had `can_manage`/`can_edit` and **14** `can_collect` set in the old system, but recorded nothing. | A possible loss of capability; the application does not read those flags. |
| R6 | Activity the planner did not weigh: 240 downgraded people "created" their own wallet (automatic at signup), 1 created a relationship. | No real management activity was missed. |
| R7 | The role rule is judged on the recorded history of ~3 months. | Someone who held the role only for rarely used functions would be under-privileged. A rollback file exists. |
