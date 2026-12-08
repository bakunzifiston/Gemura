# Technical changes report: approved safe code changes (8 December 2026)

Scope approved by the owner: D1, D2 (prepare only), D3, D4, D5, D8, D9 (lists only), D7 (retain), ENH-2 review, timezone inspection. Stopped there: **no historical correction and no financial adjustment was made.**

## Start state (confirmed before any change)
Branch `main`, HEAD `86900eb v4`, uncommitted work in the tree (29 tracked files modified, 11 untracked entries at the start). Connection: Laravel default `pgsql` -> database `gemura_dev` on `127.0.0.1:5434`, `APP_ENV=local`, no production host anywhere in `.env`. A content-hash baseline of 17 historical/identity tables was taken.

## What was done
| Item | Result |
|---|---|
| **D1 farm-owner role + request workflow** | Role `farm_owner` defined (`FarmOwnerRoleSeeder`; 18 grants, a superset of `supplier`; no payroll, loans, roles or finance beyond viewing). **Assigned to nobody.** Members ask via *Request a role* (user menu); platform administrators answer under *Platform > Role requests*; approval is upgrade-only (never removes access, never a system role); every step is audited (`role_request.created/approved/declined`, `role_assigned`); requester and administrators are notified. No new table (history lives in the audit trail). |
| **D2 payroll approval** | Prepared and **disabled**: config `finance.payroll_separation_of_duties` (default false) + tests. Rules and process for your review: `phase4/PAYROLL_APPROVAL_PROPOSAL.md`. **Finding to read first:** after the role clean-up none of the 41 accounts that ran payroll can pay a payslip. |
| **D3, D4, D5, D8, D9 lists** | `php artisan gemura:recovery:review-lists` builds per-account confirmation CSVs (D3 114 postings / 20 accounts; D4 38 rows / 24; D5 232 / 1; D8 172 duplicate rows / 77 + 209 national-ID rows / 33; D9 615 + 167 rows / 24). Read-only. Guide: `REVIEW_LISTS_GUIDE.md`. Generated files: `storage/app/private/recovery/review/20261208_110938/` (private, git-ignored). |
| **D7 shared phones** | Unchanged: the password-based sign-in fix stays; nobody merged, renumbered or locked. |
| **ENH-2** | **Not marked approved.** Full technical review: `phase4/ENH2_TECHNICAL_REVIEW.md` (migration, six values, write/read logic, reversals, reporting, rollback). |
| **Timezone** | Inspection only; no config or data change: `timezone/TIMEZONE_ASSESSMENT.md` (includes a proven "last two hours cannot be recorded in Kigali time" problem and the change list). |
| **Platform administrator** | Pending, as instructed. No substitute created. |

## Modified and new files
New (A) / modified (M):
- app: `Console/Commands/BuildReviewLists.php` A, `Http/Controllers/Account/RoleRequestController.php` A, `Http/Controllers/Platform/RoleRequestController.php` A, `Services/Admin/RoleRequestService.php` A, `Services/Recovery/ReviewLists.php` A, `Services/Finance/PayslipService.php` M (flag-guarded rule), `Crud/Navigation.php` M (icon)
- config: `role_requests.php` A, `finance.php` M (flag), `navigation.php` M (platform menu item)
- database: `seeders/FarmOwnerRoleSeeder.php` A, `seeders/DatabaseSeeder.php` M
- resources/lang/routes: `views/admin/role-request.blade.php` A, `views/admin/role-requests.blade.php` A, `views/layouts/app.blade.php` M (menu link), `lang/{en,rw}/admin.php` M, `lang/{en,rw}/nav.php` M, `lang/{en,rw}/resources.php` M, `routes/web.php` M
- tests: `Feature/Admin/RoleRequestTest.php` A (6), `Feature/Finance/PayrollApprovalTest.php` A (4), `Feature/Recovery/ReviewListsTest.php` A (7); the earlier recovery tests now write to a temporary storage folder (no more stray files in the real storage folder)
- docs: this report, `REVIEW_LISTS_GUIDE.md`, `phase4/PAYROLL_APPROVAL_PROPOSAL.md`, `phase4/ENH2_TECHNICAL_REVIEW.md`, `timezone/TIMEZONE_ASSESSMENT.md`

## Migrations
**None created or run this round.** (ENH-2's migration from the earlier round is unchanged and still awaits your approval.)

## Data written to the development database this round
Only configuration rows, by the seeder: 1 row in `platform_roles` (`farm_owner`) and 18 rows in `platform_role_permissions`. Nothing else. Application activity of the running app (sign-ins) is not mine.

## Tests
Full suite: **718 passed, 0 failed, 0 skipped** (701 -> 718: +6 role requests, +4 payroll approval, +7 review lists). New workflows covered: role definition (superset, idempotent, assigned to nobody), request/approve/decline, isolation and anti-escalation, platform-only answering, the access actually gained after approval, payroll flag on/off, and every review list including "read-only" proofs (no record changes, decision columns blank, IDs masked, no guessed dates).

## Rollback instructions
| Change | Undo |
|---|---|
| Farm-owner role | `DELETE FROM platform_roles WHERE slug='farm_owner'` (cascades its grants; allowed only while nobody holds it) and revert the code files of D1. Requests already made stay in the audit trail. |
| Role request screens | revert the 2 controllers, the service, 2 views, the menu link, routes, lang keys, `config/role_requests.php`, the nav entry. |
| Payroll flag | it is off; to remove, revert `PayslipService`, `config/finance.php`, the lang key. |
| Review lists | delete the folder `storage/app/private/recovery/review/<timestamp>/` and revert `ReviewLists` + the command. |
| Documents | delete the files listed above. |
Earlier rollbacks (role clean-up file, ownership CSV, corrections tool) are unchanged and listed in `CORRECTION_LOG.md`.

## Confirmations
- **No historical financial or identity record was changed.** Content hashes and row counts of 17 tables (`milk_sales`, `accounting_transactions`, `accounting_transaction_entries`, `payroll_payslips`, `payroll_runs`, `payroll_deductions`, `loans`, `loan_repayments`, `wallets`, `suppliers_customers`, `users`, `accounts`, `user_accounts`, `account_memberships`, `inventory_sales`, `inventory_movements`, `products`) are **identical before and after**.
- **No role was assigned** to any account or person (`farm_owner` has 0 holders).
- **Production was untouched**: the only database used was the local `gemura_dev` (and `gemura_test` by the test suite); `APP_ENV=local`; no production host or credential is configured.
