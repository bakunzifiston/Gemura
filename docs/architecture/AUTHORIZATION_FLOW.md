# Authorization Flow

## 1. Request pipeline

```
HTTP request
 └─ web middleware (session, CSRF, locale)
     └─ auth ........................... 1. authenticated?  (else → /login)
         ├─ [platform routes]  can:platform.<code> ... 2. platform privilege (Gate → PermissionService::platformCan)
         └─ [account routes]   account (EnsureActiveAccount)
              ├─ 3. active_account_id valid?  → active membership + active user_accounts + active role (else 403 / select account)
              ├─ context = account(id)  → global scope now filters every query
              ├─ route-model binding (scoped query → 404 for foreign IDs)
              ├─ 4. FormRequest / Policy → permission `<module>.<action>` in that account
              ├─ 5. Policy → resource.account_id == active account
              └─ controller → service (re-checks invariants, writes audit entry for sensitive actions)
```

| Step | Question | Owner | Outcome |
|--:|---|---|---|
| 1 | Is the user authenticated and `active`? | `auth` middleware, guard | redirect/401 |
| 2 | (platform ops) Does the user hold the platform permission? | `Gate` defined per platform code | 403 |
| 3 | Does the user have an active membership in the requested account? | `EnsureActiveAccount` → `PermissionService::membership()` | 403, session hint cleared |
| 4 | Does the member's role grant `<module>.<action>`? | Policy → `PermissionService::can()` | 403 |
| 5 | Does the resource belong to the active account? | Global scope (404) + policy (403) | 404/403 |

## 2. Responsibilities

| Component | Responsibility | Must **not** |
|---|---|---|
| `PermissionService` | Single source of truth: membership validity, effective permissions, platform permissions | Cache across requests; read `user_accounts.permissions` |
| `ActiveAccountContext` | Holds the validated account for the request; runs scoped/unscoped blocks | Accept an account id from request input |
| `EnsureActiveAccount` | Validates & installs context | Grant anything by itself |
| Global scopes | Row filtering | Be relied upon *instead of* policies |
| Policies (`AccountResourcePolicy`…) | Per-resource decisions | Use `Gate::before` super-user bypass |
| `RoleAssignmentService` | Role changes with anti-escalation rules | Be called without a policy check |
| `AuditLogger` | Evidence | Store secrets |

There is deliberately **no `Gate::before`** that lets platform administrators pass account policies.

## 3. Decision tables

### Account operation (e.g. `GET /farms/{farm}`)
| Authenticated | Active membership | Role has `farms.view` | Resource in active account | Result |
|:-:|:-:|:-:|:-:|---|
| no | – | – | – | redirect to login |
| yes | no / inactive | – | – | 403 |
| yes | yes | no | – | 403 |
| yes | yes | yes | no | **404** (scope) |
| yes | yes | yes | yes | 200 |

### Platform operation (e.g. `GET /platform/accounts`)
| Authenticated | Platform permission | Result |
|:-:|:-:|---|
| no | – | redirect to login |
| yes | no (including ordinary account admins and `system_admin` held in a tenant account) | 403 |
| yes | `platform.accounts.view` | 200 (directory data only) + audit |

### Support access to account records
Requires `platform.account_data.view`. Started explicitly with a written reason (10–500 characters) and an optional duration (5–60 min, default 30). The session is **time-limited with an absolute expiry that cannot be extended** (start a new one with a new reason); a missing or past expiry is treated as expired. Context becomes `support(id)`: reads only (non-safe HTTP methods → 403), exactly one account, every request audited. Ends explicitly (`DELETE /platform/support`), on expiry, on logout or when the user switches account.

## 4. Audit requirements

| Event | `action` | `entity_type` / `entity_id` | Extra `changes` |
|---|---|---|---|
| Login / logout / failed login | `login`, `logout`, `login_failed` | `user` / user id | digest only |
| Account switch | `account_switched` | `account` / new id | previous id |
| Role assigned | `role_assigned` | `user_account` / row id | role before/after, actor |
| Role assignment denied (escalation attempt) | `role_assignment_denied` | `user_account` / row id | reason code, requested role |
| Platform directory access | `platform_accounts_listed` | `account` / `*` | filters |
| Support access | `support_access_started/_request/_ended/_expired` | `account` / id | reason, duration, `expires_at`, route |
| First platform administrator created | `platform_bootstrapped` | `user` / id | account id, role, platform codes (no personal data, no secrets) |
| Membership backfill applied | `memberships_backfilled` | `account_membership` / `*` | counts only |
| Role change | `role_assigned` requires `members.assign_roles` | | |
| Cross-account access attempt blocked by policy | `cross_account_denied` | resource type / id | active account |

Denials caused by the *scope* (404) are not logged individually (they cannot be distinguished from ordinary misses); denials from policies and role rules are.

## 5. Failure behaviour
Unknown role, NULL `platform_role_id`, inactive role, inactive membership, inactive account or user → **no permissions**. Any exception while resolving permissions → deny.
