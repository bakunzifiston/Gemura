# Farm Operations Module (Phase 2)

Covers: farms, species & breeds, animals (weights, health, breeding, calving), poultry (flocks, daily records, movements), pigs (batches, weights, farrowings). 20 of the 79 tables are exercised: `farms`, `farm_species_focus`, `species`, `breeds`, `animals`, `animal_weights`, `animal_health`, `animal_breeding`, `animal_calving`, `poultry_flocks`, `flock_daily_records`, `flock_movements`, `pig_batches`, `pig_batch_weights`, `pig_farrowings` (+ `notifications`, `audit_logs`). No schema change was made.

## Architecture
* **Generic resource engine** (`app/Crud`): a `Resource` definition (fields, search, filters, relations, service) drives routes (`CrudRoutes`), one `ResourceController`, validation, the Blade views (`resources/views/crud`) and the audit trail. 14 resources are declared in `config/crud.php`; adding a module means adding definitions + a service, not copying controllers.
* **Business rules live in services** (`app/Services/Farm`), run inside a transaction by `DefaultResourceService` (create/update/delete + audit) and throw `ValidationException`/`ResourceDeletionBlocked`.
* **Isolation**: models use `BelongsToAccount` / `ScopedThroughParent`; relation fields validate through the scoped query; policies re-check permission + account.
* **JSON compatibility**: every list/show/store/update/destroy also answers `Accept: application/json`.

## Permissions
`farms.*`, `animals.*` (also covers weights, health, breeding, calving), `poultry.*` (flocks, records, movements), `pigs.*` (batches, weights, farrowings). Species and breeds are global reference data managed with the platform permission `platform.reference_data.manage`; account members can only pick from them. Grants per role: `config/role_permissions.php`.

## Business rules (all enforced server-side, all tested)
| Area | Rule |
|---|---|
| Farm | Code auto-generated (`FRM-XXXXXX`), unique across **all** accounts (DB constraint). Cannot be deleted while animals/flocks/batches/farrowings reference it — archive instead. Production focus (species + modes) is set/replaced/removed per species, audited. |
| Animal | Tag unique per account (generated `CAT-2612-0042` style when blank). Breed must belong to the species. Mother female / father male, same species, **born earlier**, not self, same account. Birth date not in future; purchase date not before birth. Sex/species locked once offspring/breeding/calving exist. Deletion blocked when weights, health, breeding, calving, offspring or farrowings exist. Photos: JPG/PNG/WebP ≤ 4 MB, **re-encoded** to JPEG (strips EXIF/GPS), private disk, served only through an authorised route. |
| Weight | 0.01–3000 kg, 2 decimals, not before birth, not future; list shows the **change since the previous weighing**; chart on the animal page. |
| Health | Not before birth; next-due ≥ event date; cost ≥ 0. **Reminders**: records with a due date are open until a *later record of the same type* exists for the animal; `gemura:health:reminders` (scheduled daily 06:00) notifies members with `animals.view`, idempotently; overview lists due/overdue items. |
| Breeding | Female, active (not sold/dead/culled), date ≥ birth and ≤ today. Natural → bull (animal or name) required; AI → semen code required; bull male, same species, not self. Expected calving = breeding date + gestation days of the species (`config/livestock.php`, e.g. cattle 283) unless entered. |
| Calving | Mother female. Calf only for a **live** birth, not the mother, same species, not already linked, not belonging to another mother; the calf's `mother_id` is set. |
| Poultry | `current_head_count` is derived from a **ledger**: opening + intake/transfer-in/+adjustment − sale/transfer-out/−adjustment − daily mortality. It must be ≥ 0 on **every day**; creates, edits and **deletes** are re-validated against the whole timeline and rolled back if they would break it (flock row locked). One daily record per flock/day. Dates between start and today. Closed/archived flocks accept no events. Opening count and the balance cannot be edited. |
| Pigs | Opening count immutable. Head count changes only via an **audited adjustment with a reason** (no movements table exists). Weighings: min ≤ avg ≤ max, animals weighed ≤ batch size, one per batch/day, weight band suggested from `config/livestock.php` when blank. Farrowing: sow female and older than the farrowing date, counts ≥ 0. |
| Species/Breed | Codes upper-cased and unique; in-use records cannot be deleted or re-parented. |

## Delegated decisions (taken without asking; reversible, in config or one service)
1. Gestation days (cattle 283, goat/sheep 150, pig 114) and pig weight bands are **configuration** with neutral defaults.
2. "Natural service needs a bull; AI needs a semen code", "no weights/records before birth/start", "a calf only for a live birth" are conservative integrity rules, not stated in the schema.
3. Animal status is **not** changed automatically by breeding/calving (e.g. to *lactating*): that is a farm-management policy decision.
4. Reminder completion heuristic (later record of the same type) because the schema has no completion flag.
5. Farm `location_id` (17k-row `locations` table) is not exposed in the UI; the free-text `location` is. Geography belongs to Phase 6.
6. Select lists show at most 500 options per field (search-as-you-type is a later UX upgrade).

## Open decisions / limitations
* **U15** Pig batches have no movement ledger in the schema; adjustments are audited but not ledgered. Adding a `pig_batch_movements` table would be a schema enhancement.
* Poultry `breed_id` and pig `breed_id` accept any breed (no species mapping for poultry/pig species codes is known).
* Visual/responsive review in a real browser has **not** been done (see gate ledger).
* Kinyarwanda strings for this phase are unreviewed by a native speaker.
