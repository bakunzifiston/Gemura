# Administration (Phase 6A)

Scope: account **team management**, **platform administration** (users, accounts, audit log), **regional supervision** (U12), **MCC onboarding review**, and the legacy **supplier transfers / supplier milk onboardings** (U16). No schema change. Analytics, dashboards, reports and exports are Phase 6B.

## Account team management (`/members`)
- A membership is two rows (`user_accounts` + `account_memberships`); they are always written together.
- **Add** an existing, active user by email: needs `members.create` **and** `members.assign_roles`; the role must be active, assignable, non-system and hold nothing the actor lacks (same anti-escalation rules as role assignment, now shared via `RoleAssignmentService::assertGrantable`). Refused attempts are audited. No user creation or invitation e-mails (no mail flow is defined).
- **Deactivate / reactivate** needs `members.edit`; never yourself, never a member whose role outranks the actor, only members of the active account. Effect is immediate (assignments require both rows active).
- The list shows only the active account's members.

## Platform administration (`/platform/...`, explicit platform permissions, never business data)
| Page | Permission | Notes |
|---|---|---|
| Users | `platform.users.view` / `.manage` | selects identification + status columns only: never hashes, tokens, national ID or photos. Status change needs a written reason, not self; audited. |
| Accounts (+ detail) | `platform.accounts.view` / `.manage` | JSON directory kept for API clients. Status change with reason; the platform (admin) account cannot be deactivated. Inactive account = all its members lose access. |
| Audit log | `platform.audit.view` | filters: action prefix, entity, entity id, user, date range; each viewing is itself audited. Values are scrubbed when written (`AuditLogger`). |
| Regional supervisors | view/manage `platform.accounts.*` | records user ↔ district only. |
| MCC onboarding | `platform.onboarding.review` (new) | list/filter, detail with masked ID number (last 3 digits), review decision (approved/rejected/needs_changes; notes mandatory unless approved); raw `section_payload`, phone and Google-sheet data are never shown. |

## Decisions
- **U12 (regional supervision)**: the schema links supervisors to districts but no access rule exists. Conservative choice: the link is recorded and listed, and **grants no data access**; the page says so. Defining what a supervisor may see (and the `regional_supervisor` role's platform use) is still open.
- **U16 (legacy flows)**: `supplier_transfers` have an undefined workflow relative to manifests, so they are **read-only** for the owning MCC (`mcc_view_operations`/`mcc_manage_operations`); no create/accept/reject exists. `supplier_milk_onboardings` carry personal JSON and have **no UI**, only account isolation on the model.
- **U35** No user-creation/invitation flow: adding a member requires an existing user (no e-mail flow is defined).
- **U36** Platform admin cannot edit accounts/roles beyond status in this phase; role definitions stay managed by seeding.
- **U37** Linking an approved onboarding submission to a created account/user (`linked_*`) is not automated.

## Tests
`tests/Feature/Admin/AdministrationTest.php` (14 tests). Mutation-checked: removing the escalation check, the self-status guard, or ID masking each fails a test.
