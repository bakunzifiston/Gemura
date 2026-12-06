# Troubleshooting

| Symptom | Cause / fix |
|---|---|
| "Unable to locate file in Vite manifest" | Frontend not built: `npm run build` (or run `npm run dev`). |
| Everything redirects to *choose an account* | The user has no valid membership: both `user_accounts` and `account_memberships` must be `active`, the role active, and the account active. Run `php artisan gemura:memberships:backfill` (dry run) to find missing membership rows. |
| 404 on a record you know exists | Account isolation: the record belongs to another account than the active one. Switch account. |
| 403 on a page | Missing permission in the active account's role (`config/role_permissions.php` seeds least-privilege defaults; run `db:seed --class=RolePermissionGrantSeeder`). Platform pages need platform permissions held in an `admin` account. |
| Charts/menus/print button dead | CSP blocks inline scripts. Do not add inline `<script>`/`onclick`; use Alpine directives or `resources/js/app.js`. A test forbids inline handlers. |
| Alpine works in dev but not in production | Rebuild assets (`npm run build`) and clear caches (`php artisan optimize:clear && php artisan optimize`). |
| Password-reset mail never arrives | `MAIL_MAILER=log` by default; configure real `MAIL_*`. |
| Health/low-stock notifications missing | The scheduler cron is not running (see DEPLOYMENT.md). Run the command manually to check: `php artisan gemura:inventory:low-stock`. |
| "Cannot create a record for an account other than the active one" | A service tried to write across accounts: a bug or a forged request; the write is refused by design. |
| Image upload rejected | Only jpg/png/webp up to 4 MB, and the file must decode as an image (re-encoded on save). |
| Money mismatch of 0.01 | Never edit amounts in SQL; ledger entries are immutable and corrected by reversal; payments and deductions are validated to two decimals. |
| Tests fail with a database error | `gemura_test` must exist and be disposable; check `DB_*` in `phpunit.xml`. |
| Schema compatibility test fails | A migration changed the schema. Only the declared ENH-1 may differ (`database/reference/schema_enhancements.json`); anything else needs approval and a documented plan (`docs/database/SCHEMA_ENHANCEMENT_PLAN.md`). |
