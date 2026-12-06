# Role and Permission Model

Status: **decisions of 2026-12-06 applied** (see §9). No schema changes are required. Items marked **UNRESOLVED** are not decided and are not implemented as business rules; where code needs a behaviour meanwhile it is the *most restrictive* one (fail closed).

## 1. The three layers

| Layer | Question it answers | Tables | Granted by |
|---|---|---|---|
| **A. Platform** | May this user administer the platform itself (users, accounts, roles, audit)? | `platform_roles`, `platform_permissions`, `platform_role_permissions`, `user_accounts` (row in an account of type `admin`), `accounts.type` | Platform-scope permission codes only |
| **B. Membership** | Does this user belong to this account, right now? | `account_memberships` (+ `users.status`, `accounts.status`) | An *active* membership row |
| **C. Account role / permission** | What may this member do inside this account? | `user_accounts.platform_role_id` → `platform_role_permissions` → `platform_permissions` | Account-scope permission codes of the member's role |

Rules that tie the layers together:

1. **A never implies C.** Platform privileges do not read or change account business records. The only bridge is the explicit, audited, read-only *support access* permission (`platform.account_data.view`, §6).
2. **C requires B.** An inactive/missing membership grants nothing, whatever the role says.
3. **A and C use the same catalogue tables** but are separated by *scope* declared in `config/permissions.php`. A role holding only account-scope codes can never confer platform power, and vice versa.

## 2. Investigation: `user_accounts.platform_role_id`

### 2.1 Schema evidence
* `user_accounts.platform_role_id uuid NULL` → FK `platform_roles(id)` **ON UPDATE CASCADE ON DELETE SET NULL**; indexed (`user_accounts_platform_role_id_idx`).
* `user_accounts` is unique on `(user_id, account_id)` — **one role per user per account**. It also has `role varchar(64) NOT NULL DEFAULT 'supplier'`, `permissions jsonb NULL`, `status "UserAccountStatus"`, `linked_umucunda_supplier_account_id`, `legacy_id`.
* `account_memberships` is unique on `(account_id, user_id)`, has `status "AccountMembershipStatus"` (`pending|active|inactive`) and **no role column**.
* There is **no table assigning a platform role to a user directly**. The only way a user is tied to a `platform_roles` row is through a `user_accounts` row, i.e. *in the context of an account*.

### 2.2 Data evidence (production dump of 2026-05-23; counts only, no personal data read)
| Observation | Value |
|---|---|
| `user_accounts` rows | 1,334 (1,329 active, 5 inactive) |
| rows with `platform_role_id` set | **1,334 (100 %)** |
| rows where text `role` = slug of the linked `platform_roles` row | **1,334 (100 %)** — `role` is a denormalised copy of the slug |
| role distribution | supplier 792 · **system_admin 362** · customer 160 · manager 8 · admin 7 · accountant 2 · collector 1 · agent 1 · operator 1 |
| `account_memberships` rows | 40, all `active` |
| (user, account) pairs present in **both** tables | **0** — the two tables describe disjoint relationships today |
| accounts by `type` | tenant 1,444 · **admin 0 · branch 0** |
| `system_admin` rows | 362 over 356 accounts; 353 accounts have exactly one → it behaves like "the account's owner/administrator", **not** like a single global super-admin |
| `user_accounts.linked_umucunda_supplier_account_id` set | 0 |
| users with no `user_accounts` row | 52 |
| `regional_supervisor_districts` rows / `accounts.regional_supervisor_user_id` set | 0 / 0 |

The 17 platform roles are mostly *operational* roles of the dairy/MCC domain (collector, manager, accountant, supplier, customer, umucunda_a/b, casual_laborer, veterinary_officer…). Only `system_admin` (system, not assignable), `admin` (system), `operator`, `regulator`, `leadership` and `regional_supervisor` read as oversight roles. The 25 existing permission codes cover **suppliers, customers, collections, sales, inventory, MCC, analytics and user management only** — there are no codes for farms, animals, poultry, pigs, accounting, payroll or loans.

### 2.3 Conclusion
`platform_role_id` is a **role assignment that applies within an account context** (a per-(user, account) role), not a platform-wide assignment. The name "platform role" refers to the *role catalogue* being shared by all accounts. The text `role` column is a legacy duplicate of it.

Not provable from the database alone (see U1, U2): whether the original application treated a `system_admin` row as global.

### 2.4 Recommended handling (no schema change)
1. **Source of truth for the account role = `platform_role_id`.** `role` is kept (never dropped) and **kept in sync** whenever the application assigns a role.
2. **Fail closed on mismatch**: if `role` ≠ slug of `platform_role_id` the row is still honoured via `platform_role_id` and the discrepancy is logged for clean-up; if `platform_role_id` is NULL the row grants **no permissions** (it does not fall back to the text role).
3. **`system_admin` / `admin` held through a normal tenant account are treated as account-scoped.** Their *platform-scope* permission codes are ignored unless the row is in an account of type `admin` (§3).
4. Platform privilege is **derived**, not stored: an active `user_accounts` row, in an active account of `type = 'admin'`, whose active role carries platform-scope codes. This uses the `AccountType.admin` enum value that exists in the schema but is unused. **UNRESOLVED (U2)** — needs your approval; until an `admin`-type account exists, nobody has platform privileges (safe default).

## 3. Role definitions

### 3.1 Platform roles (layer A)
Held through a `user_accounts` row in an `admin`-type account. Capability = the platform-scope codes attached to the role.

| Role (existing slug) | Intended use | Platform-scope codes (proposed) |
|---|---|---|
| `platform_admin` (new, created by the bootstrap command; `is_system`, not assignable) | the first and only platform role today | all 7 `platform.*` codes |

The existing roles `operator`, `regional_supervisor`, `regulator`, `leadership` are **not** given platform codes yet (their platform-level use and the regional scope remain U12). `system_admin`/`admin` held in a tenant account stay account roles. Platform privileges are fully separated from tenant permissions: `platform_admin` has **no** account-scope permissions at all.

### 3.3 Creating the first platform administrator (decision 1)
`php artisan gemura:platform:bootstrap-admin` — a **one-time, console-only** command (no route exists for it; a test fails if any route matches `bootstrap|register|signup|setup`). It creates the `PLATFORM` account (type `admin`), the `platform_admin` role with exactly the platform codes, one new user (an existing user is never promoted), the membership and the assignment, in one transaction. It refuses to run if any assignment already exists in an `admin`-type account, requires a strong password (min 12, mixed case, digits, symbols) entered through a hidden prompt or an environment variable (never as a command-line argument), asks for confirmation, and writes an audit entry with ids only. Recovery after a lost administrator is deliberately **not** automated (U2b: needs an approved break-glass procedure).

### 3.2 Account roles (layer C)
All existing roles remain valid account roles (`manager`, `collector`, `accountant`, `viewer`, `supplier`, `customer`, …). One role per member per account.

### 3.4 Role → permission grants (decision 3, least privilege)
Explicit mappings live in `config/role_permissions.php` and are applied additively by `RolePermissionGrantSeeder` (matched by slug; missing roles skipped; nothing ever removed):

| Role | New permissions granted |
|---|---|
| `system_admin` (account owner) | every account-scope code: `farms/animals/poultry/pigs` manage + export, `members.manage`, `members.assign_roles` |
| `admin` | `farms/animals/poultry/pigs.manage`, `members.manage`, `members.assign_roles` |
| `manager` | `farms/animals/poultry/pigs.manage`, `members.view`, `members.manage` (**no** role assignment, **no** export) |
| `veterinary_officer`, `agent` | `farms.view`, `animals.view`, `animals.edit` |
| `viewer` | `farms.view`, `animals.view`, `poultry.view`, `pigs.view` |
| all other roles (supplier, customer, collector, accountant, umucunda_a/b, casual_laborer, operator, regulator, leadership, regional_supervisor) | **nothing** |

The mapping is derived from the role descriptions in production and is a proposal in content, but the *mechanism* (explicit, least-privilege, additive) is decided. A test proves that only `system_admin` holds the whole catalogue and that sensitive codes go only where listed.

## 4. Permission naming conventions

* Canonical form: **`<module>.<action>`**, lowercase, e.g. `farms.view`, `animals.edit`, `poultry.create`.
* Standard actions: `view`, `create`, `edit`, `delete`, `approve`, `export`, `manage`.
* Platform scope is prefixed **`platform.`** (`platform.accounts.view`, `platform.roles.manage`).
* **`<module>.manage` implies only the ordinary actions `view`, `create`, `edit`, `delete`** of that module (`config/permissions.php: manage_implies`). **Sensitive actions are never implied** and must be granted explicitly: `approve`, `export`, and `members.assign_roles` (changing roles). For financial modules (`accounting`, `payroll`, `loans`, `wallets`) `manage` additionally excludes `delete`, so financial history cannot be deleted through a blanket grant. Only codes that exist in the catalogue are implied.
* **Legacy codes** (`view_inventory`, `manage_users`, `dashboard.view`, `mcc_*` …) are kept untouched in the database. A code-level alias map translates the ones needed by authorization (`manage_users → members.manage`, `view_users → members.view`). Other legacy codes are used verbatim by the modules that own them.
* Scope (platform vs account) is declared in `config/permissions.php`, **not** inferred from the name.

### Phase 2 catalogue (added as rows by `PermissionCatalogSeeder`; granted to nobody until approved)
Account scope: `farms.*`, `animals.*`, `poultry.*`, `pigs.*` (view/create/edit/delete/export/manage) and `members.*` (view/create/edit/delete/manage/**assign_roles**). 38 codes in total with the platform ones (7 platform + `platform.reference_data.manage` for species/breeds = 8 platform codes).
Platform scope: `platform.users.view|manage`, `platform.accounts.view|manage`, `platform.roles.manage`, `platform.audit.view`, `platform.account_data.view`.

## 5. Role assignment rules (implemented in `RoleAssignmentService`)

An account member's role may be changed only if **all** hold:
1. Actor is authenticated and has an active membership in the active account **and** the explicit `members.assign_roles` permission there (`members.manage` does **not** include it).
2. The target `user_accounts` row belongs to the active account (otherwise *404*, never revealed).
3. Actor ≠ target (no self-assignment — prevents self-promotion).
4. The new role is **active**, **assignable** (`is_assignable`) and **not a system role** (`is_system`). System roles are only assignable through the platform path. *(U6: `admin` is `is_system = true, is_assignable = true` in production, so the original app apparently let admins grant it; we choose the safer reading.)*
5. **No escalation:** every account permission of the new role must already be held by the actor.
6. **No overreach:** the target's *current* role must not have any permission the actor lacks (an actor cannot demote or take over a stronger member).
7. The change updates `platform_role_id` **and** `role` atomically and writes an audit entry (before/after).

Not implemented: protection against removing the last administrator of an account (U10 — no "owner" concept in the schema).

## 6. Permission resolution, inheritance and overrides

```
effective(user, account) =
    expand( permissions of role[user_accounts.platform_role_id]  ∩ account-scope codes )
    where expand: apply aliases, then add view/create/edit/delete of each <module>.manage
                  (never approve / export / assign_roles; no delete for financial modules)
```
* Requires: `users.status = active`, `accounts.status = active`, **active** `account_memberships`, **active** `user_accounts`, **active** role.
* **Overrides:** `user_accounts.permissions` (jsonb) is **ignored** for now. Production holds three incompatible shapes (legacy flag objects such as `can_collect/can_view_reports`, `can_view/can_edit/can_manage`, JSON stored as an escaped string, and a few arrays of permission codes) and the rule (additive? restrictive? replace?) is **UNRESOLVED (U4)**. Ignoring it is fail-closed for grants.
* **Deny wins** is the only override rule defined: none exists yet. Nothing grants beyond the role.
* Results are memoised **per request only** (never across requests), so revoking a membership/role is effective on the next request.

## 6b. Membership backfill (decision 2)
`php artisan gemura:memberships:backfill [--apply] [--report=path]` creates missing `account_memberships` rows (status `active`, `member_since` = the assignment's creation time) **only** for valid assignments: `user_accounts`, user, account and role all active, `platform_role_id` set, and the text `role` equal to the role's slug. It is a **dry run unless `--apply`** is given, is idempotent (`insertOrIgnore` on the `(account_id, user_id)` unique index; a second run inserts 0), never modifies or deletes existing rows (an existing *inactive/pending* membership is preserved and reported as ambiguous, never reactivated), never touches `user_accounts`, writes every skipped or ambiguous assignment to the log and to the optional JSON report (ids and reasons only, no personal data) and records one audit entry with the summary.

Skip reasons: `membership_exists`, `membership_exists_not_active`\*, `assignment_not_active`, `user_not_active`, `account_not_active`, `no_platform_role`\*, `role_not_active`, `role_text_mismatch`\*  (\* = ambiguous).

## 7. Active account selection

* Stored in the session as `active_account_id`. It is a *hint*: it is re-validated against layer B/C on **every** request, so deactivation takes effect immediately.
* At login: `users.default_account_id` if it is a valid membership; otherwise, if the user has exactly one valid account, that one; otherwise none (user must choose).
* Switching: `POST /account/switch` with an account id — allowed only to accounts where the user has a valid membership. 
* The account id is **never** taken from a URL segment, query string, form field or header for authorization decisions.

## 8. Unresolved decisions

| # | Question | Evidence needed |
|---|---|---|
| U1 | Is `system_admin` in `user_accounts` global or account-scoped in the original app? (data suggests account-scoped owner) | Original application's authorization code or a statement from its owners |
| U2 | ~~Platform administrators~~ **Resolved 2026-12-06:** dedicated `admin`-type account + one-time console bootstrap. *U2b open:* break-glass recovery procedure | Decision on recovery |
| U3 | ~~Memberships vs `user_accounts`~~ **Resolved 2026-12-06:** idempotent, dry-run-first backfill of valid assignments only (§6b). Still unknown: why the original app kept two tables | Original app flow (informational) |
| U4 | Semantics/precedence of `user_accounts.permissions` | Original app code or sample intended behaviour |
| U5 | Is the text `role` ever authoritative? | Same |
| U6 | Meaning of `is_system` and `is_assignable` (`admin`: system + assignable) | Same |
| U7 | ~~Role grants~~ **Mechanism resolved:** explicit least-privilege matrix (§3.4). The *content* of the matrix still needs your sign-off | Review of §3.4 |
| U8 | ~~`manage` semantics~~ **Resolved 2026-12-06:** implies view/create/edit/delete only; never approve/export/role changes; no delete on financial modules | – |
| U9 | ~~Support access~~ **Resolved 2026-12-06:** written reason (10–500 chars) mandatory, read-only, time-limited (default 30 min, 5–60 min, absolute, not renewable), explicitly initiated, audited at start/each request/end/expiry | – |
| U10 | Last-administrator protection / "owner" concept | Decision |
| U11 | Supplier/customer roles and unused `linked_umucunda_supplier_account_id` | Original app flow |
| U12 | Regional supervisor scope (province/district) — both link tables are empty | Decision + data |
| U13 | 52 users have no `user_accounts` row (they will have no access) | Confirm intent |
| U14 | Tenancy of accounting, inventory and payroll-period tables (no `account_id`) — see ACCOUNT_ISOLATION.md §7 | Decision before Phase 4 |
