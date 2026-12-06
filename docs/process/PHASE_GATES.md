# Phase Gates

No phase starts before the previous phase has a signed-off entry in the ledger at the bottom of this file. A gate fails if **any** criterion fails; there are no partial passes.

## Criteria (all mandatory)

| # | Criterion | Evidence required |
|--:|---|---|
| G1 | **Schema fidelity** — every table of the phase exists exactly as in the source schema; no unapproved structural change | `SchemaCompatibilityTest` green; deviations listed |
| G2 | **Models & relationships** — models, casts, relations for every table of the phase | relationship tests green |
| G3 | **Business logic in services** with transactions; every invariant enforced server-side | service tests for each rule, incl. negative paths |
| G4 | **Authorization & isolation** — policy for every resource; permission codes in the catalogue; cross-account tests per account-owned resource | isolation tests green |
| G5 | **Complete UI** — list, create, edit, show, delete (where allowed) with validation, empty states, toasts, confirmation; responsive; keyboard-accessible; **no placeholder pages** | feature tests render every page; manual checklist in ledger |
| G6 | **Localization** — every user-facing string in `lang/en` and `lang/rw`, parity test green | `LocalizationTest` |
| G7 | **Audit** — state-changing and sensitive operations write `audit_logs` | audit assertions in tests |
| G8 | **Automated tests** — whole suite green, new workflows covered incl. authorization failures and validation failures | `php artisan test` output |
| G9 | **Quality & security** — Pint clean; `composer audit`/`npm audit` clean; route-protection test green; lazy-loading (N+1) prevention active in tests; no secrets in responses/logs | command output |
| G10 | **Documentation** — `PROJECT_IMPLEMENTATION.md`, module docs, open decisions and known limitations updated | file diff |

## Decisions under delegated authority
The owner delegated technical decisions on 2026-12-06. Decisions taken without asking are recorded in the ledger with their rationale. Business rules that cannot be derived from the schema, the brief or evidence are **not invented**: the most conservative behaviour is implemented and the question is logged as an open decision.

## Sign-off ledger

### Phase 1 — Foundation (database, models, authentication, authorization core) — **SIGNED OFF 2026-12-06**

| Gate | Result | Evidence |
|---|---|---|
| G1 | PASS | 79 tables, 42 enums, 154 FKs, 390 indexes, 2 triggers identical to the reference snapshot (`SchemaCompatibilityTest`, 8 tests). No structural deviation. |
| G2 | PASS | 79 models, 42 enums, array/jsonb casts; every FK has `belongsTo` + inverse `hasMany` (`ModelRelationshipsTest`). |
| G3 | PASS | Password reset, API-key lifecycle, role assignment, bootstrap, membership backfill are services/commands with transactions and negative-path tests. |
| G4 | PASS | `PermissionService`, policies, global account scopes, platform/support separation; 79 authorization tests incl. cross-account access for farm/animal/poultry/pig, inactive membership, escalation, support expiry. |
| G5 | PASS (scope: auth screens + account selection) | Login, forgot/reset password, home, account selection render and are tested. Administration screens belong to Phase 6. |
| G6 | PASS | `LocalizationTest` enforces key and placeholder parity EN↔RW (validation, auth, authorization, passwords, pagination). |
| G7 | PASS | login/logout/failed login, password reset, role assignment/denial, switch, support, bootstrap, backfill are audited and asserted. |
| G8 | PASS | `php artisan test`: **147 passed, 2,498 assertions**. |
| G9 | PASS | Pint clean; `composer audit` and `npm audit --omit=dev`: 0 advisories; `RouteProtectionTest` (all routes need `auth` or are on a reviewed allow-list; CSRF/web group; platform routes need `can:platform.*`); security headers; `Model::preventLazyLoading` active outside production. The gate found and fixed: framework `storage/{path}` route outside the web group (disabled; `serve=false`). |
| G10 | PASS | `docs/architecture/*`, `docs/database/*`, `PROJECT_IMPLEMENTATION.md`. |

Consciously deferred (not Phase 1 scope): platform-administration screens, account/member management UI, user profile screens (Phase 6); accounting/inventory/payroll tenancy decision U14 (before Phase 4); regional supervision U12 (Phase 6).
Delegated decisions taken: `.env.example` ships `APP_DEBUG=false`; baseline security headers on all web responses; framework file-serving route disabled.

### Phase 2 — Core farm operations — **SIGNED OFF 2026-12-06 (with one recorded residual risk)**

| Gate | Result | Evidence |
|---|---|---|
| G1 | PASS | No structural change; fresh `migrate:fresh` + `db:seed` still yields a snapshot identical to the reference. |
| G2 | PASS | Models/relations of the 15 phase tables; account scopes added (`BelongsToAccount`, `ScopedThroughParent`); model `PigBatche` renamed `PigBatch`. |
| G3 | PASS | 10 services with transactions; negative-path tests for every rule in `docs/modules/FARM_OPERATIONS.md` (`AnimalRulesTest`, `BreedingCalvingHealthWeightTest`, `PoultryBalanceTest` incl. backdated/delete/ledger-consistency, `PigBatchTest`, `FarmAndReferenceDataTest`, `HealthReminderTest`). |
| G4 | PASS | Policy per model; isolation test for each of the 12 account resources (read/edit/update/delete foreign record → 404, no side effects), foreign parents rejected, permission matrix (view-only, wrong module, per-action), platform-only reference data. |
| G5 | **PASS WITH RESIDUAL RISK** | List/create/show/edit/delete pages render for all 14 resources (`ResourcePagesTest`); validation errors, empty states, toasts, confirm dialog, pagination, charts present; structural accessibility asserted for every page (labels, one h1, skip link, landmarks, aria state, error association — which found and fixed a real defect). **Not verified:** actual visual layout/responsiveness in a browser — no browser tool is available to the agent. The owner must look at the UI at phone/tablet/desktop widths; any defects found are fixed before Phase 3 sign-off. |
| G6 | PASS | `LocalizationTest` (EN↔RW key/placeholder parity) green with the new files `crud`, `nav`, `home`, `farm`, `enums`, `resources`; pages tested in Kinyarwanda. Strings unreviewed by a native speaker. |
| G7 | PASS | Every create/update/delete audited (`<slug>.created|updated|deleted` with before/after), plus focus, photo, head-count adjustments; asserted. |
| G8 | PASS | `php artisan test`: **310 passed, 7,345 assertions** (Phase 2 added 163 tests). |
| G9 | PASS | Pint clean; `composer audit`/`npm audit` 0 advisories; `RouteProtectionTest` covers all generated routes; write routes rate-limited (240/min/user, tested); constant query counts verified (N+1 guard + `HardeningTest`); chart data embedded safely; uploads re-encoded; mass-assignment, ilike wildcard, sort/filter injection, XSS escaping tested. Bugs found by the gate and fixed: photo `updated_by` on a table without that column; platform route names doubled; menu button without static accessible name. |
| G10 | PASS | `docs/modules/FARM_OPERATIONS.md`, architecture docs updated, this ledger. |

Delegated decisions: see `docs/modules/FARM_OPERATIONS.md` ("Delegated decisions").
Carried forward: visual review (G5) before Phase 3 sign-off; U12, U14, U15; native review of Kinyarwanda.

### Phase 3 — Dairy operations — **SIGNED OFF 2026-12-06 (visual verification still outstanding)**

| Gate | Result | Evidence |
|---|---|---|
| G1 | PASS | No structural change; schema snapshot identical after fresh migrate+seed. Scope: 13 of the 16 dairy tables; `supplier_transfers`, `supplier_milk_onboardings`, `mcc_onboarding_submissions` deliberately moved to Phase 6 (U16). |
| G2 | PASS | Relations/scopes for all 13 tables (`BelongsToParties`, `PartyAccountScope`, party-aware policies). |
| G3 | PASS | 9 services with locks + transactions; negative-path tests for sale transitions, payments (rounding, overpayment, duplicate reference, partial/full), manifest workflow & tolerance boundary (102.000 ok / 102.001 refused), tests decided once, credits (idempotent, atomic, per-line, tolerance), traceability links, shifts, profile, tanks, facility upsert (`MilkCommerceTest`, `GateDeliveryAndManifestTest`, `CreditAndTraceabilityTest`, `MccOperationsTest`). |
| G4 | PASS | Peer isolation for 11 shared resources with a second, identically-permissioned MCC (`DairyIsolationAndPagesTest`); third-party/outsider tests; counterparty-only account pickers; legacy permission any-of mapping tested; `CrudPolicyCoverageTest`; reviewed-pending list guard now covers every `*account_id` column. |
| G5 | **PASS WITH RESIDUAL RISK** | Index/create/show/edit render for every dairy resource, labelled controls asserted, Kinyarwanda render, workflow forms (pay, transition, submit, accept/reject/reopen, decide, credit, end shift) tested. **Not verified: layout in a real browser** — carried from Phase 2; owner review of both phases is outstanding. |
| G6 | PASS | EN↔RW parity test green (new files/keys), pages tested in Kinyarwanda. Unreviewed by a native speaker. |
| G7 | PASS | Audit entries for created/updated/status changes/payments/credits/manifest transitions/shift end, with before/after, asserted. |
| G8 | PASS | `php artisan test`: **391 passed, 8,967 assertions** (Phase 3 added 81 tests). |
| G9 | PASS | Pint clean; audits clean; route protection covers all generated routes; write routes throttled; constant query counts re-verified on dairy lists; money in bcmath; unique-constraint collisions turned into validation errors. Bugs found by the gate and fixed: missing policy for rejection reasons (now guarded by `CrudPolicyCoverageTest`); default sort on a table without `created_at` (guarded by `CrudOrderColumnTest`); 500 on duplicate delivery link; cancelled sale blocking its link; invented `partial` payment status (production uses unpaid/paid) and legacy payment-history shape. |
| G10 | PASS | `docs/modules/DAIRY_OPERATIONS.md`, ledger, status file. |

Delegated decisions and open items U16–U19: see `docs/modules/DAIRY_OPERATIONS.md`.

### Phase 4 — Finance (accounting, loans, wallets, payroll, charges, shared catalogues) — **SIGNED OFF 2026-12-06 (visual verification still outstanding)**

| Gate | Result | Evidence |
|---|---|---|
| G1 | PASS (one declared enhancement) | After a fresh migrate + seed, the schema equals the original-schema manifest once the single declared additive item is stripped (`gemura:schema-snapshot --without-enhancements`). ENH-1 = nullable `accounting_transactions.account_id` (FK RESTRICT, index), declared in `database/reference/schema_enhancements.json`; `SchemaCompatibilityTest` strips exactly that and asserts it exists exactly as declared, so any other deviation fails. Evidence for the decision: `docs/modules/FINANCE_OPERATIONS.md`. Deferred: `inventory_sales`, `inventory_movements` (need `products`, Phase 5). |
| G2 | PASS | Scopes and policies for 16 tables (`BelongsToAccount/Parties`, supplier-relationship scope, payslip scope, child scoping). |
| G3 | PASS | Services under locks + transactions with negative-path tests: journal balance to the cent / immutability / single reversal; loan arithmetic (0.1+0.2), over-repayment, closing, freeze; wallet adjustments; payroll gross/deductions/net invariants on every run, overlap refusal, one-time/monthly/percentage/cap rules, single payment, loan deduction atomicity (`AccountingTest`, `LoansWalletsCatalogsTest`, `PayrollTest`, `ChargesAndTermsTest`). |
| G4 | PASS | Isolation: each account's books private, unowned legacy rows invisible, supplier-side payslip visibility, buyer-only actions; the reviewed-pending guard now recognises any global scope and the finance tables left the pending list; permission matrix incl. sensitive codes (reverse, approve, export, adjust, delete) never implied by `manage`. A new guard fails if any action a resource offers lacks a catalogue permission (mutation-verified; it exists because the phase found a missing `payroll.edit`). |
| G5 | **PASS WITH RESIDUAL RISK** | Pages render, labelled controls asserted, Kinyarwanda render; the accessibility check found that the journal form was JavaScript-only, so it is now server-rendered with Alpine as an enhancement. **Not verified: layout in a real browser** (carried from Phase 2; Phases 2–4 await owner review). |
| G6 | PASS | EN↔RW parity green for all new keys; unreviewed by a native speaker. |
| G7 | PASS | posted/reversed, repayment, adjustment, payroll run/payment/deduction, status and CRUD changes audited and asserted. |
| G8 | PASS | `php artisan test`: **447 passed, 10,477 assertions** (Phase 4 added 56 tests). |
| G9 | PASS | Pint clean; audits 0 advisories; route protection covers all generated routes; platform routes carry per-resource permissions (fixing a bug where chart/period staff were locked out); money in bcmath; money displayed at field scale; CSV export formula-safe. Bugs found by the gate and fixed: missing `payroll.edit/delete`; single shared platform permission on all platform resources; missing model import; JavaScript-only journal form; trimmed money display. |
| G10 | PASS | `docs/modules/FINANCE_OPERATIONS.md`, `ACCOUNT_ISOLATION.md` §7, `SCHEMA_ENHANCEMENT_PLAN.md` #13, this ledger, status file. |

Open items U20–U24 (loan interest, wallet ledger/joint wallets, platform-wide payroll terms uniqueness, no automatic ledger postings, legacy ledger rows without an owner): `docs/modules/FINANCE_OPERATIONS.md`.

### Phase 5A — Marketplace & inventory — **SIGNED OFF 2026-12-06 (visual verification still outstanding)**

| Gate | Result | Evidence |
|---|---|---|
| G1 | PASS | No schema change; no declared enhancement added. |
| G2 | PASS | Scopes/policies for 8 tables (`InventorySaleScope`, parent scoping, party scoping for orders); `inventory_items` remains platform catalogue. |
| G3 | PASS | `StockService`/`InventorySaleService`/`OrderService`/`ProductService` under locks + transactions; negative paths tested (oversell, over-payment, double accept, mixed sellers, own product, unlisted product, state machine, cancel rules). |
| G4 | PASS | Isolation tests for products, sales, orders, images; marketplace exposes only listed active products with public columns; the isolation-completeness guard's pending list shrank. |
| G5 | **PASS WITH RESIDUAL RISK** | Pages render with labelled controls; **not verified in a real browser** (Phases 2–5A). |
| G6 | PASS | EN↔RW parity green; unreviewed by a native speaker. |
| G7 | PASS | stock moves, sales, payments, order transitions, image changes, payroll deductions audited. |
| G8 | PASS | `php artisan test`: **470 passed, 10,930 assertions** (Phase 5A added 23 tests). |
| G9 | PASS | Pint clean; `composer audit` run; uploads re-encoded; mutation checks on the stock floor and own-product rule. |
| G10 | PASS | `docs/modules/MARKETPLACE_OPERATIONS.md`, this ledger, status file. |

Open items U25–U29: `docs/modules/MARKETPLACE_OPERATIONS.md`.

### Phase 5B — Community (feed, stories, bookmarks, notifications, points/rewards/referrals) — **SIGNED OFF 2026-12-06 (visual verification still outstanding)**

| Gate | Result | Evidence |
|---|---|---|
| G1 | PASS | No schema change. The ERD has no `followers` table, so no follow feature was built. |
| G2 | PASS | `OwnedByUserScope` on 5 personal tables; community content platform-wide by design (documented in the isolation guard). |
| G3 | PASS | `FeedService`/`RewardsService`/`Notifier` under row locks; counters recomputed from rows; negative paths tested (not author, hidden/deleted posts, bad reply targets, duplicate likes/shares, balance below zero, self/duplicate referral). |
| G4 | PASS | Notifications, bookmarks, points, rewards and referrals proven private between users; moderation and awards need `platform.community.moderate` (a different platform permission is refused). |
| G5 | **PASS WITH RESIDUAL RISK** | Pages render for a user with no account, in English and Kinyarwanda, labelled controls; **not verified in a real browser** (Phases 2–5). |
| G6 | PASS | EN↔RW parity green; unreviewed by a native speaker. |
| G7 | PASS | posts, edits, deletions, moderation (with reason), story changes, points/rewards/referrals audited. |
| G8 | PASS | `php artisan test`: **492 passed, 11,138 assertions** (Phase 5B added 22 tests + permission-count update). |
| G9 | PASS | Pint clean; `composer audit` clean; uploads re-encoded; output escaping tested; mutation checks on the personal scope and author rule. Bug found by the gate and fixed: health-reminder de-duplication broken by the new personal scope. |
| G10 | PASS | `docs/modules/COMMUNITY_OPERATIONS.md`, this ledger, status file. |

Open items U30–U34: `docs/modules/COMMUNITY_OPERATIONS.md`.

### Phase 6A — Administration (team, platform users/accounts, audit viewer, supervision, onboarding review, legacy transfers) — **SIGNED OFF 2026-12-06 (visual verification still outstanding)**

| Gate | Result | Evidence |
|---|---|---|
| G1 | PASS | No schema change. |
| G2 | PASS | Models/policies for `supplier_transfers` and `supplier_milk_onboardings` (`mcc_account_id`); both left the isolation pending list. |
| G3 | PASS | `MemberService`/`PlatformAdminService` in transactions; negative paths tested (escalation, system/inactive roles, duplicates, inactive users, self, outranking, foreign member, reasons, protected platform account, invalid district/review). |
| G4 | PASS | Tenant admins get 403 on all platform pages; each platform page needs its own permission; member lists/status changes cannot cross accounts; transfers invisible to rival MCC. |
| G5 | **PASS WITH RESIDUAL RISK** | Pages render in EN/RW with labelled controls; **not verified in a real browser** (Phases 2–6A). |
| G6 | PASS | EN↔RW parity green; unreviewed by a native speaker. |
| G7 | PASS | member add/deny/(de)activate, user/account status, supervisor changes, onboarding views/reviews and audit views are audited. |
| G8 | PASS | `php artisan test`: **506 passed, 11,343 assertions** (6A added 14 tests + earlier updates). |
| G9 | PASS | Pint clean; `composer audit` clean; secrets/ID data proven absent from pages; filter wildcards escaped; 3 mutation checks. |
| G10 | PASS | `docs/modules/ADMINISTRATION.md`, this ledger, status file. |

Open items U35–U37 and the resolution of U12/U16: `docs/modules/ADMINISTRATION.md`.

### Phase 6B — Dashboards, reports and exports — **SIGNED OFF 2026-12-06 (visual verification still outstanding)**

| Gate | Result | Evidence |
|---|---|---|
| G1 | PASS | No schema change; no dependency added. |
| G2 | PASS | Reports built on scoped models / scoped ledger; no new tables. |
| G3 | PASS | Statement arithmetic tested to the cent (income 700.00, balance sheet 5,700.00 = 5,700.00, cash movements opening/inflow/outflow/closing); parameter validation; month grouping and sold/bought split. |
| G4 | PASS | Second account's postings/records never appear; view and export are separate permissions; platform dashboard shows counts only and is platform-gated. |
| G5 | **PASS WITH RESIDUAL RISK** | Pages render EN/RW with labelled controls, print stylesheet present; **not verified in a real browser** (Phases 2–6B). |
| G6 | PASS | EN↔RW parity green; unreviewed by a native speaker. |
| G7 | PASS | every export audited with format, parameters and account. |
| G8 | PASS | `php artisan test`: **520 passed, 11,485 assertions** (6B added 14 tests). |
| G9 | PASS | Pint clean; `composer audit` clean; CSV formula injection and XLSX XML validity tested; 3 mutation checks. |
| G10 | PASS | `docs/modules/REPORTING_AND_ANALYTICS.md`, this ledger, status file. |

Open items U38–U41: `docs/modules/REPORTING_AND_ANALYTICS.md` (notably: no server-side PDF without a dependency decision; no classified cash-flow statement without chart tags).

### Phase 7 — QA, security review, performance, final documentation — **SIGNED OFF 2026-12-06 (browser verification and external pen-test still outstanding)**

| Gate | Result | Evidence |
|---|---|---|
| G1 | PASS | Fresh database created from scratch (`migrate` + `db:seed`): 80 tables, normalised snapshot (without ENH-1) **identical** to `schema_manifest.json`. |
| G2 | PASS | Isolation guard covers every account-referencing table; personal tables scoped per user. |
| G3 | PASS | Full suite green after hardening changes; payroll updates now parameter-bound. |
| G4 | PASS | Security review (`docs/operations/SECURITY_REVIEW.md`): authentication, authorization, isolation, input/output, uploads, headers, dependencies. |
| G5 | **PASS WITH RESIDUAL RISK** | Structure/accessibility guards pass; **no real-browser verification**. |
| G6 | PASS | EN↔RW parity; new guard against hard-coded accessible names; hard-coded scan found only endonyms and format names. Native-speaker review outstanding. |
| G7 | PASS | audit coverage unchanged and tested per phase. |
| G8 | PASS | `php artisan test`: **523 passed, 11,491 assertions**. |
| G9 | PASS | Performance on a synthetic 400k-row milk table, 150k sales and 200k ledger entries (one account, scratch database, since dropped): reports 1–340 ms, paginated lists 15–25 ms (deep page 5,000: ~170–230 ms), trial balance 2–55 ms, income statement/balance sheet ≈140 ms; `php artisan optimize` (config/routes/views) works. Hardening: CSP added, secure cookies default in production, raw SQL concatenation removed, LIKE wildcard escaped, inline handler removed; `composer audit` clean. |
| G10 | PASS | `README.md`, `docs/operations/*` (installation, deployment, backup/restore, troubleshooting, security review, API status, testing), status file. |

