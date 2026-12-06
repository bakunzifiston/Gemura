# Testing

```bash
php artisan test --compact                       # whole suite
php artisan test --compact tests/Feature/Market  # one area
vendor/bin/pint --dirty --format agent           # formatting
```
PHPUnit with `RefreshDatabase` against the disposable `gemura_test` PostgreSQL database; synthetic data only.

| Area | Folder | Covers |
|---|---|---|
| Schema fidelity | `tests/Feature/Database` | schema equals the original manifest (+ only ENH-1), models/relations, DB behaviour |
| Authentication | `tests/Feature/Auth` | login, throttling, password reset, API key lifecycle |
| Authorization & isolation | `tests/Feature/Authorization`, `CrudPolicyCoverageTest`, `RouteProtectionTest` | three-layer model, role escalation, cross-account isolation, every route protected, every CRUD action backed by a permission |
| Farm / Dairy / Finance | `tests/Feature/Farm`, `Dairy`, `Finance` | business rules, atomicity, ledger arithmetic, payroll invariants |
| Marketplace / Community | `tests/Feature/Market`, `Community` | stock integrity, order lifecycle, personal-data privacy, moderation |
| Administration / Reports | `tests/Feature/Admin`, `Reports` | team management, platform pages, statements, exports, dashboards |
| Structure guards | `LocalizationTest`, `Farm/HardeningTest`, `Farm/AccessibilityStructureTest` | EN/RW parity, no N+1 (lazy loading is an error), labelled controls, no inline scripts |

Guard tests fail when a new route lacks auth/CSRF, a new CRUD resource lacks a policy or permission, a table referencing an account is unscoped, or a translation key is missing in Kinyarwanda. Mutation checks (deliberately breaking a rule and watching a test fail) were run for each phase's critical rules and are recorded in the gate ledger.
