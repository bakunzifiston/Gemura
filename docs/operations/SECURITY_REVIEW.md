# Security review (Phase 7)

Scope: the whole application as of the Phase 6B sign-off. Method: automated guard tests, targeted code searches (raw SQL, unescaped output, mass assignment, upload handling, session and header configuration), mutation checks of critical rules, dependency audit, review of authorization and isolation design. Not an external penetration test.

## Controls verified
| Area | Result |
|---|---|
| Authentication | Password hashes preserved from the original format and never displayed; login throttled (5 attempts / 5 min per key); session regenerated on login and invalidated on logout; reset tokens single-use and tested; API keys hashed and shown once. |
| Authorization | Three separated layers (platform / membership / role); central `PermissionService`; policies on every CRUD resource (guard test); no `Gate::before` bypass; `manage` never implies sensitive actions (approve, export, reverse, adjust, assign roles); anti-escalation on role assignment and member addition. |
| Tenant isolation | Global scopes on every table that references an account (guard test fails if a table is unscoped and unreviewed); fail-closed without an active account; party-aware scopes for shared records; marketplace is the single deliberate cross-account read with a fixed public column list; personal data scoped per user. |
| Input handling | All writes validated server-side; sort/filter columns whitelisted; `ilike` wildcards escaped; no `$request->all()` reaches a model; mass assignment limited to `forceFill` of service-built arrays. |
| Output | No `{!! !!}` in any view (guard test); CSP blocks inline script; CSV formula injection neutralised; XLSX uses inline strings. |
| Uploads | jpg/png/webp ≤ 4 MB, decoded and **re-encoded** (strips EXIF/GPS/payloads), stored on a private disk, served only by authorized controllers with `nosniff`. |
| Money | bcmath strings, 2-decimal rounding, locks and transactions around every balance change; idempotency/uniqueness enforced in services. |
| Audit | Sensitive actions recorded with actor, entity and (scrubbed) changes; the audit viewer is itself audited. |
| Data protection | No production data or secrets in the repository; passwords/tokens/ID data never selected by admin pages (tested); onboarding ID numbers masked. |
| Transport/headers | HSTS on HTTPS, CSP, `X-Frame-Options: DENY`, `nosniff`, referrer and permissions policies; secure session cookie by default in production. |
| Dependencies | `composer audit`: no advisories. |

## Findings fixed during this review
1. **No Content-Security-Policy** → added (same-origin assets, no inline script, no framing); the one inline handler (`onclick` on the print button) was replaced by an Alpine directive; guard tests forbid inline scripts/handlers and `{!! !!}`.
2. **Session cookie not forced secure in production** → defaults to `secure` when `APP_ENV=production`.
3. **Raw SQL string concatenation** in two payroll updates (`DB::raw('total_amount - '.$amount)`) — input was already validated numeric, but replaced by a parameter-bound `decrement()` as defence in depth.
4. **Unescaped `_` wildcard** in the hashtag filter → escaped.
5. **Hard-coded English accessible name** (`aria-label="breadcrumb"`) → localized; guard test added.

## Earlier phase findings (all fixed, each guarded by a test)
Route-model binding ahead of the account middleware; permission memo leaking across requests; missing policies; platform permission shared by every platform resource; JavaScript-only journal form; health-reminder de-duplication broken by the personal-data scope.

## Residual risks and recommendations
- **No external penetration test** and **no real-browser verification** (layout, keyboard flow, screen-reader behaviour) — recommended before go-live.
- CSP needs `'unsafe-eval'` for the standard Alpine build; switching to `@alpinejs/csp` would remove it.
- No MFA, no password-expiry policy, no account lockout beyond throttling: product decisions.
- Rate limiting is per user/IP in the application; add edge rate limiting for `/login` and `/forgot-password`.
- Backups contain personal and financial data: encrypt at rest and restrict access.
- Kinyarwanda text has not been proofread by a native speaker.
- Open business decisions (U-items in the module docs) are documented, not silently decided.
