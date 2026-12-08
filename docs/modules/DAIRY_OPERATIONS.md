# Dairy Operations Module (Phase 3)

Tables exercised (15): `milk_productions`, `suppliers_customers`, `milk_sales`, `mcc_gate_deliveries`, `mcc_milk_manifests`, `mcc_manifest_lines`, `mcc_milk_test_results`, `mcc_credit_events`, `milk_rejection_reasons`, `mcc_staff_shifts`, `mcc_operational_profiles`, `mcc_cooling_tank_profiles`, `mcc_facility_snapshots` (+ `audit_logs`). **No schema change.**
**Deferred to Phase 6** (onboarding/legacy flows, see U16): `supplier_transfers`, `supplier_milk_onboardings`, `mcc_onboarding_submissions`.

## Who owns what (isolation)
Dairy records are shared by several accounts, so isolation is **by party**, not by a single owner:

| Record | Visible to | Changed by |
|---|---|---|
| Milk production | its account | its account |
| Supplier relationship | supplier **and** customer | the **customer** (buyer) only |
| Milk sale | supplier and customer | pending: either party; accept/reject: customer; pay: customer; cancel: either (customer only after acceptance, never once paid) |
| Gate delivery | receiving MCC and the source account | the MCC only |
| Manifest (+ lines) | MCC and route operator | draft: either party; submit: either; accept/reject/reopen: MCC |
| Quality test | the MCC (through its delivery) | the MCC |
| Credit event | MCC and the credited farmer | nobody (created only by crediting a delivery) |
| Staff shift, profile, tanks, facility status | the MCC | MCC (floor staff: own shift only) |

Implementation: `BelongsToParties` (+ `PartyAccountScope`) and `ScopedThroughParent`; account pickers are scoped to real counterparties (`Counterparties`), so a tenant can never list or reference accounts it has no relationship with. A test fails if any table with an `*account_id` column is neither scoped nor on the reviewed pending list.

## Permissions
The production role catalogue already has dairy codes, so they are **reused** (no parallel scheme): `view_sales/create_sales/update_sales`, `view_suppliers/…`, `view_collections/create_collections/update_collections`, `mcc_view_operations`, `mcc_manage_operations`, `mcc_floor_operations`, `mcc_accept_manifests`, `mcc_view_own_operations`, `mcc_manage_own_operations`. Policies accept **any of** several codes per action (e.g. a route operator with `mcc_view_own_operations` can see its own deliveries). New code module `milk_production.*` for production records (granted by `config/role_permissions.php`). Rejection reasons are platform reference data.
*Verification needed (U17):* the exact production grants of `veterinary_officer` and `casual_laborer` were not inspected per code; the mapping follows the role descriptions.

## Workflows and rules
* **Sale**: pending → accepted | rejected | cancelled; deleted = soft delete (the row is kept). Unit price defaults to the agreed relationship price. Parties cannot be changed; no sale to oneself; relationship must be active; only pending sales are edited. **Payments**: only on accepted sales, only by the customer, amount > 0 with 2 decimals, never above the outstanding amount, `reference` cannot be reused on the same sale, bcmath arithmetic (no floats), row locked while posting. Stored `payment_status` keeps the **existing vocabulary `unpaid | paid`** (verified against production data); "partly paid" is a display state. History entries keep the legacy keys `date/amount/notes` and add `id/method/reference/paid_at/recorded_by`.
* **Traceability**: a sale may be linked to a delivery **or** a manifest line only if the credited milk covers it (quantity ≤ credited − already sold) and the parties match. The database allows one sale per delivery and per line, so a rejected/cancelled/deleted sale **releases** its link (kept in the audit trail).
* **Delivery**: source must be an active supplier of the MCC; volume > 0 (3 decimals); not in the future; once manifests/tests/credits exist the volume and source are frozen.
* **Manifest**: one per delivery (DB unique), only for route-operator deliveries; reference `MF-YYYYMMDD-XXXXXX`; draft → submitted → accepted | rejected; rejected → reopened (draft). Submit needs ≥ 1 line, every farmer an active supplier of the MCC, and a declared total within gate volume + tolerance (`config/dairy.php`, 2 %). Submitted manifests and their lines are frozen. Every transition is audited with from/to.
* **Quality test**: created pending, decided exactly once (accepted, or rejected with a cause from the configured rejection reasons — free text when none are configured), then immutable and undeletable; a retest is a new record. Test `detail` accepts only configured keys with correct types.
* **Credit** (`CreditService`): once per delivery; direct deliveries credit the whole gate volume to the source if the delivery-level test is accepted; route-operator deliveries need an **accepted manifest** and a decided test for **every** line (own or delivery-level), credit the declared litres of accepted lines per farmer, never above gate volume + tolerance. All-or-nothing in one transaction; each event stores delivery, manifest and the test result it came from.
* **Shifts**: members only, one open shift per person, role snapshotted, end ≥ start; floor staff manage only their own shift.
* **Facility status**: the unique index makes it a single *current* record per account — a new reading updates it; tank usage % is derived from registered tank capacity, usage can never exceed it.
* **Production**: female animals only, not before birth, one record per animal/day/session; deletion blocked while sales reference it.

## Delegated decisions (taken without asking)
1. Buyer controls the relationship and price; relationships are deactivated, never deleted.
2. Crediting does **not** create sales (financial effect not derivable from the schema); sales are validated against credited volume instead.
3. Volume tolerance 2 % and the test-detail key list are configuration.
4. `superseded` manifest status is not used: the unique `gate_delivery_id` prevents a replacement manifest, so a rejected manifest is **reopened** instead (U18).
5. Payment methods list (cash, mobile money, bank transfer, other) is new, as legacy entries carried no method.
6. Sales between the same account on both sides exist in production (14 rows); they remain readable, new ones are refused.

## Open decisions / limitations
* **U16** What `supplier_transfers`/`supplier_milk_onboardings` do relative to manifests (older parallel flow?) before building them in Phase 6.
* **U17** Role grants for vets/casual labour (above). **U18** `superseded` semantics.
* **U19** No credit reversal exists (no field/negative convention in the schema): a wrong credit needs a separate, approved correction rule.
* Reporting/dashboards for milk collection, production trends and supplier performance are Phase 6.
* Visual/responsive review in a real browser is still pending (see ledger).

## Adding suppliers and customers (added 2026-12-07)
The old free-form "create relationship" form could only pick accounts that were already related, so a new supplier could not be added from the screen. It is replaced by **find, then add** (`/supplier-relationships/add`):
* **Find** by *exact* account code, or by the exact e-mail address or phone number of one of its active members. Partial names/codes find nothing, so the account list cannot be browsed. Platform (admin), inactive and the active account itself are never returned. Searches are rate-limited (20 per minute, separate counter).
* **Direction**: *supplier* (they supply milk to us; we are the customer and agree the price; needs `create_suppliers`) or *customer* (they buy milk from us; needs `create_customers`).
* **Add** sets the price per litre (0–1,000,000, 2 decimals) and an optional average supply; the relationship is created active, audited (`supplier-relationships.created`) and visible to both accounts. Duplicates are refused; an existing inactive relationship must be reactivated from the list.
* **Editing**: the customer side may change everything. The supplier side may only activate/deactivate (the price stays the customer's decision).
* **Assumption (U42)**: registration is unilateral (no invitation/confirmation by the other account), consistent with the earlier rule that the buyer registers its suppliers. If the other account must accept, an invitation step can be added.

### New supplier form (added 2026-12-07)
"Add supplier or customer" opens a **New supplier** form with a tab for linking an **Existing account**. The form (permission `create_suppliers`) captures: first and last name, phone (Rwandan mobile, stored as `250` + 9 digits), optional e-mail, national ID, optional address, price per litre, optional bank name and account number, *Cooperative member*, and *MCC staff access*. One transaction creates the person (`users`, `account_type=supplier`, `registration_type=onboarded`), their own account (`accounts`, with `bank_name`/`bank_account_number`), their `supplier` role membership when that role exists, and the active supplier relationship at the agreed price. The person gets an unusable random password; they can only sign in after "forgot password" (needs an e-mail). A person whose phone, e-mail or national ID already exists is refused (link the existing account instead). The audit entry holds identifiers and flags only, never personal data.
* **MCC staff access** also adds the person to the MCC with a chosen role, using the same permission and anti-escalation rules as adding a team member (`members.create` + `members.assign_roles`); if it is refused, nothing is created.
* **U43** *Cooperative member* is stored in `users.supplier_segment` (`cooperative_member`); the original meaning of that column is undocumented.
* **U44** *Disability status* and *refugee status* are **not stored**: the schema has no column for them and no structural change was approved. They are sensitive personal data; adding them needs an approved enhancement (nullable columns or a separate table with restricted access).
* **U45** *(superseded)* customers can now be created too, see below.

### New customer form (added 2026-12-07)
A third tab, **New customer** (`create_customers`), creates a buyer the same way: person, own account, `customer` role membership when that role exists, and the relationship where the **active account is the supplier** (it sells milk to the new customer). Fields: first and last name\*, phone\* (stored as `250` + 9 digits), email, *Type*, price per litre, national ID, address. Only name and phone are required; an empty price is saved as `0.00` (agree it later), an empty type means `customer`. Duplicate phone/email/national ID are refused as for suppliers; the audit entry holds identifiers only. The list's **Add supplier or customer** button opens the first form the user may use (supplier, else customer, else "existing account").
* **U46** *Type* offers `customer`, `mcc` (milk collection centre), `collector` and `agent`: values of the existing `users.account_type` enum that can buy milk. The original application's customer types are unknown; extend the list once they are confirmed.
* **U47** For a customer the agreed price is, per the existing rule, the customer's decision; the supplier side (us) set the initial value and can only deactivate afterwards.

### Full edit page for suppliers and customers (added 2026-12-07)
The list's **Edit** (and the record page's Edit) opens `/supplier-relationships/{id}/details` instead of the three-field generic form. It shows the account (name, code, what it is to you) and:
* **Personal details** (name, phone, email, national ID, address, cooperative member / customer type, supplier bank details), editable **only while the active account still manages the person**: they were onboarded through the New supplier / New customer forms by a member of the active account, and have **never signed in** (`users.last_login` is empty). Linked existing accounts and anyone who has signed in expose no personal data here and cannot be edited from here; personal fields sent anyway are ignored. Saving also keeps the account name and bank details in step and audits the *names* of the changed fields only.
* **Terms**: price, average supply and status. The customer side edits all three; the supplier side (we sell to them) can only activate/deactivate, as before.
All parts save in one transaction. The generic edit URL still exists and enforces the same rules.
* **U48** "Managed until first sign-in" is my rule for when the MCC may correct a person's data; if you prefer a different rule (for example, never editable, or editable while the person has no email), it is one method (`SupplierRegistrationService::managedPerson`).

### Bulk import of suppliers and customers (added 2026-12-07)
**Suppliers & customers → Import** (also a tab on the add pages). Choose *Suppliers* or *Customers* (each needs its own create permission), download the **CSV or Excel template**, fill it in and upload it.
* **Two steps**: the file is validated into a **preview** (per-row *Ready* / *Error* with reasons; nothing is saved), then **Import N valid rows** registers the valid rows one by one, each in its own transaction, so a bad row never blocks the others. Rows that became duplicates in the meantime are skipped. A confirmation can only be used once and only by its owner; a **report** (CSV) lists every row as imported or skipped.
* **File**: CSV (comma, semicolon or tab; UTF-8 BOM accepted) or `.xlsx` (first sheet), up to **300 rows** and **2 MB**. Header names are matched case-insensitively with common aliases (`First Name`, `Telephone`, `Price`, `NID`, ...); phones may be `250788123456` or `0788123456`, also as Excel numbers. Lines whose first cell starts with `#` are ignored (the template's example line). In-file duplicates (phone, e-mail, national ID) and people who already exist are flagged.
* **Same rules as the forms** (shared `SupplierRegistrationService::rules()`): suppliers need first/last name, phone, national ID and price; customers need first/last name and phone.
* **Privacy**: parsed rows and the report live in a private per-user file (`storage/app/private/imports/{user}`), deleted on confirm/after 2 hours (`gemura:imports:purge`, hourly); the audit entry holds counts only. Imported people get the same unusable random password as form-created ones (low bcrypt cost so 300 rows import in seconds).
* **U49** *MCC staff access* is not part of the import (it needs a role decision per person); use the form for that.

## Milk sales audit (2026-12-07)
Reviewed `MilkSaleService`, the list, the record page, payments, notifications and the payroll interplay; verified by `tests/Feature/Dairy/MilkSalesAuditTest.php` (11 tests, mutation-checked).
**Fixed**
* **Total rounding was inconsistent.** The service and payroll *truncated* quantity x price to two decimals while every screen displayed the half-up rounded value (10.55 L x 1.05 = 11.0775: 11.07 stored vs 11.08 shown, so the displayed total could not be paid in full). One rule now (`MilkSale::lineTotal()` / `MilkSale::TOTAL_SQL`, half-up) is used by the service, payments, payroll gross, the list, supplier balances, dashboards and reports.
* **Edit vs acceptance race:** an edit now locks the sale row, so an edit can no longer land after the customer accepted.
* **Payroll integrity:** an accepted sale that is already part of a payslip (period covers it) can no longer be cancelled (`sale_in_payroll`), and the page does not offer it.
* **List:** one *Account* column plus a *Sold* / *Bought* badge, *All / Sold / Bought* tabs with counts, a *Payment* column that shows *Partly paid* (the stored status keeps the legacy `unpaid|paid` vocabulary), and soft-deleted sales are no longer listed.
* **Notifications** (no names or amounts in the text): the customer is told about a new sale; the other party about acceptance, rejection, cancellation and payments. The customer's dashboard alerts on sales waiting for acceptance.
**Open decisions**
* **U50 Payroll vs manual payments.** Payroll pays the *gross of all accepted sales* in a period and ignores `amount_paid`; paying a payslip does not mark those sales paid. A sale paid manually (e.g. cash on delivery) can therefore be paid again by payroll, and sales paid through payroll keep showing as owed. Needs a rule: exclude already-paid amounts from payroll gross, and/or record a `payroll` payment on the sales when a payslip is paid.
* **U51** A sale with price `0` is allowed (free milk); say if it should be refused.

### Record-a-sale form (added 2026-12-07)
The generic form asked for both *Supplier* and *Customer*, although one of them is always your own account (the service refuses a sale where the active account is neither). **Record a sale** (`/milk-sales/new`) replaces it: choose **I sold milk** or **I bought milk**, pick the *other* account (only partners in that direction, each shown with its agreed price), then quantity, date, optional price (empty = agreed price) and optional traceability links. The supplier/customer pair is derived from the direction; all service rules (relationship, links owned by the supplier, credited volume, no future dates) are unchanged. The generic create URL still works for API-style use.


## Gate deliveries audit

Flow: record delivery (MCC, from an active supplier or route operator) → manifest (route-operator deliveries only) → quality test → credit → optional "Record purchase".

- **Checklist** on the delivery page (`CreditService::checklist`): steps recorded / manifest / tests / credit with states done, todo, blocked, ready. The credit button is disabled until every step is ready.
- **Notifications**: the source account is told when a delivery is recorded; each farmer account is told when it is credited (no names or amounts in the text).
- **List**: "Account" shows the other party; "Credit state" badge (credited / not credited). Dashboard alerts on uncredited deliveries.
- **Purchase shortcut**: a credited farmer row links to `/milk-sales/new` pre-filled (direction, farmer, quantity, and the delivery for direct deliveries). Credits never create sales automatically (decision #2).
- **Relationship check**: enforced when recording or changing the source. Note: the source field's own dropdown scope still only lists active suppliers, so an edit of a delivery whose supplier was deactivated needs the relationship reactivated first (open item).
- Tests: `tests/Feature/Dairy/GateDeliveryAuditTest.php`.

## Manifests audit

- A manifest belongs to one route-operator delivery (one per delivery); either party may create it; lines are added while it is a draft.
- Submit needs at least one line, every farmer an active supplier of the MCC, and declared litres not above gate volume + tolerance. Declaring *less* is allowed (shown as a warning; the shortfall is simply not credited).
- Accept / reject (with reason) / reopen are MCC-only; every transition is audited.
- New: the MCC is notified on submission, the operator on accept / reject / reopen; the page shows a volume hint (no lines, under, within tolerance, over).
- Open: JSON fields (route and GPS metadata) are still raw text inputs; the delivery dropdown is labelled by arrival time only.
- Tests: `tests/Feature/Dairy/ManifestAuditTest.php`.

## Milk sales bulk import

`/milk-sales/import` (button "Import" on the sales list; permission `create` on sales). Template as CSV or Excel with columns `sale_date, direction (sold|bought), phone, quantity, unit_price?, total_price?, notes?` (give the unit price, the total, or both; both must agree within 1 RWF, with only a total the unit price is worked out). The other party is found by phone among the active account's existing customers (sold) or suppliers (bought); empty price = the price agreed in the relationship. Preview first (nothing saved), then confirm: each valid row goes through the normal sale service (same rules as "Record a sale": pending until the other party accepts, notification sent), one transaction per row. Rows are skipped with a reason when the date is invalid or in the future, litres/price malformed, the phone matches no counterparty, or the same party/day/litres already exists or repeats in the file. Limits: 300 rows, 2 MB, single-use preview files per user and account, purged hourly. Tests: `MilkSaleImportTest`.
