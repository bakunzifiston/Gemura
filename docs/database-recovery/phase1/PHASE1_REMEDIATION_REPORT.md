# Phase 1 report: authentication and access

Status: **code fixes done and verified; two items need a decision or a real person (platform administrator, farm-owner role).** No data was changed in this phase.

## 1. Shared phone numbers (72 numbers, 146 users)
**Cause.** The backup stores a number as typed (`0788…`, `788…`, `250788…`). The application's sign-in accepts all common formats and took the *first* user matching any of them, so for two people holding "the same number" in different formats the first one was signed in whichever password-bearer was typing (12 of 12 pairs in the audit).

**Fix (`GemuraUserProvider`).** The typed number is still matched in every format. If **one** active user matches, nothing changes. If **several** match, nobody is guessed: the person is the **one candidate whose password matches**. If none or more than one match, nobody is signed in and the ambiguity is logged (user ids only; never the number or password). Users are **not merged, renumbered or locked**.

**Evidence.**
- 4 new tests (`SharedPhoneLoginTest`): each person signs in as themselves with any format; a wrong password signs nobody in; same number + same password signs nobody in and logs one warning; a unique number and inactive users behave as before.
- On a clone of the real data: 38 real colliding pairs, 4 sign-ins each (own and other format, own password): **152 of 152 resolved to the right person**, 0 to the wrong one; the 38 pairs given the same password were all refused.
- Remaining effect: two people with the same number **and** the same password cannot sign in by phone until one of them resets the password (reset by e-mail exists; phone-only people need support). That is intended: the application cannot know who is who.
- Evidence list: `gemura:recovery:preflight --evidence` writes `phase1_phone_collisions_*.csv` (hash of the number, user ids, stored form, ever signed in, sales recorded, active assignments).

**Decision left to you.** Whether numbers may be shared at all (family phones). Today the data allows it and sign-in copes; making numbers unique would require choosing, per pair, who keeps the number.

## 2. Missing real platform administrator
The backup has none; the only one is the demo user `admin@demo.test`. **A rule must not create one.** `php artisan gemura:platform:bootstrap-admin --first-name= --last-name= --email= …` creates it from a real person's details (e-mail used for the password reset) and needs your input. `gemura:recovery:preflight` now **fails** while no real (non-demo) platform administrator exists and while demo accounts exist.

## 3. 40 memberships without a role (11 accounts)
**Facts.** Active membership rows with no role row give no access. All 40 are in the backup itself; none of the 40 ever signed in or recorded a sale; 39 hold a role elsewhere, 1 has no way in.
**Gap found.** The members page lists only role holders, and "add member" refused such a person ("already a member"), so an owner could not fix it.
**Fix (`MemberService::add`).** If an **active** membership exists **without any role**, the owner (who must hold `members.create` and `members.assign_roles`) can complete it by choosing a role within what the owner may grant. Nothing is assigned automatically; inactive memberships and people who already have a role are still refused; the step is audited (`member_role_completed`). 4 new tests (`RolelessMembershipTest`). List of the 40 (ids): `phase1_roleless_memberships_*.csv`.

## 4. Accounts without an admin or manager
**Corrected figure.** The audit's 261 counted only accounts touched by the role clean-up. Counting every active tenant account that has an active member and no admin, manager or system_admin gives **1,215**: the 261 plus 954 that the backup itself only ever gave read-mostly roles (`supplier`/`customer`). Evidence list: `phase1_accounts_without_manager_*.csv`.
**Not changed.** Whether farmers manage their own farm, production and sales in the application is a business policy (see `phase4/DECISIONS_REQUIRED.md`, D1). No role was assigned.

## 5. Readiness check
`php artisan gemura:recovery:preflight [--evidence]` (read-only, exit code 1 on a blocker): real platform administrator (fail), no demo accounts/users (fail), ENH-2 present (pass), no `system_admin` in tenant accounts (pass), database and application timezone equal (fail: Kigali vs UTC), shared phone numbers (warn, 72), role-less memberships (warn, 40), accounts without manager (warn, 1,215). 4 new tests (`RecoveryReadinessTest`).

## 6. Rollback
Code only: revert `GemuraUserProvider`, `MemberService`, and delete the readiness class/command. No data was written. Completed memberships (when owners use the new path) are individual role rows and can be removed through the members page; each is audited.

## 7. Test run after the phase
Full suite: 695 passing at the end of Phase 1 (12 new tests).
