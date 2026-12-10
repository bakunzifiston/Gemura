# Timezone assessment

> **Update, 10 December 2026:** the owner decided **Africa/Kigali** as the single clock for the application and the database session. Done by configuration only (see the gate ledger, Round 8); sections 4 and 5 below describe the earlier UTC-storage plan and are superseded. The original server's timezone is still unverified.

(Original assessment, inspection only:)

Your preferred policy: **UTC in storage, Africa/Kigali on screen.** The original production timezone is **unverified**. No historical timestamp and no database setting was changed. This document says what the code does today and what would have to change.

## 1. What happens today
| Layer | Fact |
|---|---|
| Application | `config('app.timezone')` = **UTC**; `now()`, Carbon casts and validation use UTC. |
| Database server (dev) | PostgreSQL runs in **Africa/Kigali** (UTC+2). |
| Connection | Laravel does not set a timezone on the PostgreSQL connection (`config/database.php` has none), so the session uses the **server's**. |
| Columns | 153 columns are `timestamp without time zone`, 3 `with time zone`, 11 `date`. 76 columns default to `CURRENT_TIMESTAMP`, i.e. the **database clock**, while Laravel writes `updated_at` with the **application clock** -> a row can hold two clocks (seen on the 1,329 backfilled memberships: `created_at` 2 h later than `updated_at`). |
| Input | 34 CRUD datetime fields and 2 `datetime-local` inputs: what a person types is stored **as typed**, i.e. read as UTC. |
| Validation | 93 uses of `now()` and 47 of `Carbon::parse`; "not in the future" rules compare the typed value with UTC `now()` (e.g. sales: `now() + 1 hour`). |
| Display | 19 view files format dates straight from the stored value (UTC); the interface shows no timezone. |
| Ranges | 49 uses of `startOfDay/endOfDay/subDays/startOfMonth`: "today", "this month" and report/dashboard periods are cut at **UTC midnight** (02:00 Kigali). |

## 2. Evidence of a real problem (probe on the test database)
With the clock at 12:00 UTC (= 14:00 in Kigali) a farmer records a delivery that happened "now" on a Kigali clock:
| Typed time | Result |
|---|---|
| 14:00 (Kigali now) | **not saved** ("date in the future") |
| 13:30 (Kigali, 30 minutes ago) | **not saved** |
| 12:00 (read as UTC) | saved |
| 11:00 (Kigali, 3 hours ago) | saved |
So people on Kigali time cannot record anything from the **last two hours**. (A similar issue is expected for date-only fields between 00:00 and 02:00 Kigali; not proven here.)

## 3. What the backup says about the original clock
In the backup, DB-default `created_at` and application `updated_at` agree: accounts 1,352 of 1,352, payroll runs 217 of 217, users 915 of 916, sales 14,128 of 14,242 (within 4 h) are exactly 0 hours apart; sales typed "now" (`sale_at` - `created_at`) have a median of **-1 minute**. So the original system used **one clock**. Whether it was UTC or Kigali time cannot be proved from the data. **Please check `SHOW timezone;` on the original production database server.**

## 4. What would have to change (after you confirm the original timezone)
| # | Change | Files / places | Notes |
|---|---|---|---|
| 1 | Make every database session UTC | `config/database.php` (`'timezone' => 'UTC'` on the pgsql connection) and `ALTER DATABASE ... SET timezone = 'UTC'` on production | removes the two-clock problem for new rows |
| 2 | A display timezone setting | new `app.display_timezone = Africa/Kigali` | storage stays UTC |
| 3 | Convert on the way out | `Presenter::display`, 19 views, notifications, audit page, exports (state the zone in the header) | one helper instead of scattered `->format()` |
| 4 | Convert on the way in | the datetime CRUD fields and the 2 `datetime-local` inputs: parse as Kigali, store as UTC; prefill edit forms back to Kigali | fixes the "last two hours" problem |
| 5 | Date-only fields | "today" rules (`before_or_equal:today`) must use the Kigali date | no storage change |
| 6 | Period boundaries | reports/dashboards/payroll periods: compute day/month starts in Kigali, query in UTC | 49 places to review |
| 7 | Historical rows | **no rewrite**. Showing them in Kigali time adds 2 h: correct only if the original values were UTC. If the original clock was Kigali time, those rows must be displayed **without** conversion (a per-source rule) | decided by the original timezone |
| 8 | Tests | input/output round trips, "last hour" entry, midnight boundaries, report periods, exports, legacy rows | to be written with the change |

## 5. Not done, on purpose
No config change, no database setting, no data change. Reply with the original server timezone and I implement items 1 - 8 in that order.
