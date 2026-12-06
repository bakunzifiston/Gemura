# Reporting, dashboards and exports (Phase 6B)

No schema change and **no new dependency** (the project rule forbids adding packages without approval).

## Dashboards
- `/dashboard` (account): panels appear only for the permissions the user holds — milk production (30-day line), milk sales (6-month sold/bought, owed to you), finance (6-month revenue vs expenses), inventory (products, stock value, low stock), orders (by status). Constant query count; scoped models only.
- `/platform/dashboard` (`platform.accounts.view`): counts only (accounts, users, audit events, pending onboarding, community posts). No account business data.

## Reports (`/reports`)
| Report | View | Export |
|---|---|---|
| Income statement | `accounting.view` | `accounting.export` |
| Balance sheet (as of a date) | `accounting.view` | `accounting.export` |
| Cash movements (accounts you choose) | `accounting.view` | `accounting.export` |
| Milk production by month | `milk_production.view` | `milk_production.export` |
| Milk sales/purchases by month | `view_sales` | `update_sales` (legacy code; no export code exists) |
| Payroll summary | `payroll.view` | `payroll.export` |
| Inventory valuation | `view_inventory`/`manage_inventory` | `manage_inventory` |
| Orders summary | `orders.view`/`orders.manage` | `orders.manage` |

Viewing and exporting are separate permissions. Every report reads through scoped models or the scoped ledger read model, so another account's records cannot be summed (tested with a second account's postings). Money is bcmath; the income statement and balance sheet derive from posted entries only; the balance sheet adds cumulative current earnings and flags an imbalance.

## Exports
- **CSV** (UTF-8 BOM so Excel reads accents), formula-injection neutralised.
- **Excel (.xlsx)** written by a small built-in writer (`ZipArchive`), numeric columns as numbers, text as inline strings (never evaluated).
- **PDF**: no PDF library is installed and none was added. Each report page has a print stylesheet and a *Print / save as PDF* button (browser print-to-PDF). A server-side PDF renderer needs a dependency decision from you.
- Every export is audited (`report.exported`, format, parameters, account).

## Decisions / open items
- **U38** A classified cash-flow statement (operating/investing/financing) is not possible: the chart of accounts has no cash flag or activity tag. The "cash movements" report lists opening, inflows, outflows and closing for the asset accounts the user designates. Adding the tags would be a schema enhancement.
- **U39** Inventory is valued at selling price (no cost price). Milk-sales export uses the legacy `update_sales` code because the production catalogue has no sales export code.
- **U40** Server-side PDF and scheduled/e-mailed reports are not provided (dependency/mail decisions).
- **U41** No regional or cross-account (supervision/leadership) analytics: the access rule (U12) is undefined.

## Tests
`tests/Feature/Reports/ReportsAndDashboardTest.php` (14 tests). Mutation-checked: always-allow export, disabled CSV formula guard and a flipped earnings sign each fail tests.
