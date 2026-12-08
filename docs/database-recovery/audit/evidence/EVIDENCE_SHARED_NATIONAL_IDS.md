# Evidence: 43 national IDs shared by several users

Read-only analysis. National IDs are personal data: they are **masked** here (first 3 and last 2 characters) and users appear by id only. Files: `evidence/shared_national_id_groups.csv` (one line per ID, with a hash of the ID), `evidence/shared_national_ids.csv` (one line per user: id, account type, registration type, creation date, creator, activity). Nothing was changed.

## Overview
**43 IDs are used by 209 users.** 22 IDs are shared by exactly two users; two IDs are shared by 39 and 20 users.

| Classification | IDs | Users | Evidence |
|---|---:|---:|---|
| **Placeholder ID** | 2 | 41 | `1111111111111111` shared by 39 self-registered users (13 different creators, April - May 2026) plus one 9-character value. Not an identity. |
| **Bulk-onboarding copy** | 6 | 63 | 8 - 20 users each, all **self-registered within 1 - 2 days (11 - 12 April 2026) by one creator**; the same ID was copied onto every record. |
| **Same person registered twice** | 4 | 8 | Identical first and last name. 2 of the 4 groups have activity on both records. |
| **Same family name** | 4 | 8 | Same last name, different first names (family members, or a parent's ID used for a child). |
| **Different people** | 27 | 89 | No common name. ID typed wrongly, an agent's/representative's ID reused, or a real collision. 19 of these groups have 2+ members with business activity. |

No two users in these groups share a default account.

## Why it matters
- National ID is a unique legal identifier; the schema allows duplicates, so nothing prevents this. The registration form of the application rejects an existing ID for **new** people, so the recovered duplicates would block those people from being re-registered or merged by the application.
- It weakens identity checks (loans, payroll recipients) wherever the ID is used as proof.

## Cannot be determined from the data
Which record carries the true holder of the ID. Needs the people or the MCC that onboarded them.

## Options for the business (not applied)
Clear the placeholder and bulk-copied IDs (about 104 users) and ask for the real ones; merge the 4 "same person" pairs; review the 27 "different people" groups.
