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
