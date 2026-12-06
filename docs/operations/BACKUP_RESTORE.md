# Backup and restore

Two things hold state: the **PostgreSQL database** and **`storage/app/private`** (uploaded images). Back up both, together.

## Database
```bash
# nightly, compressed, consistent snapshot
pg_dump --format=custom --no-owner --file=gemura-$(date +%F).dump "$DATABASE_URL"
```
Keep at least 14 daily and 12 monthly copies in a different location than the database host; encrypt backups at rest (they contain personal and financial data and password hashes). Test a restore monthly.

```bash
createdb gemura_restore
pg_restore --no-owner --dbname=gemura_restore gemura-YYYY-MM-DD.dump
```
Point a staging environment at `gemura_restore`, run `php artisan migrate --pretend` (should be empty) and `php artisan gemura:schema-snapshot --without-enhancements` to confirm the schema still matches the original manifest.

## Files
`rsync -a storage/app/private/ backup-host:/backups/gemura-files/` (or object-storage snapshot). Files are referenced by path from `products`/`product_images`, `animals.photo_url`, `feed_posts.media_url`, `feed_stories.media_url`; restore DB and files from the same point in time.

## Secrets
`.env` / `APP_KEY` are **not** in the repository or the database dump. Store them in your secret manager. Losing `APP_KEY` invalidates sessions and encrypted values (API keys and passwords are hashed, not encrypted, and remain valid).

## Disaster recovery order
1. Provision PostgreSQL and the app release. 2. Restore the database. 3. Restore `storage/app/private`. 4. Set `.env`. 5. `php artisan optimize`. 6. Verify login, one account's ledger trial balance, one image.

## Never
Do not run the test suite against the production database, and do not "fix" data with ad-hoc SQL: use the application services (they hold locks, rules and audit entries).
