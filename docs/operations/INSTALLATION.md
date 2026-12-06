# Installation (development)

**Requirements:** PHP 8.4 (extensions: pgsql, mbstring, gd, zip, bcmath, intl), Composer, Node 20+, PostgreSQL 16 or newer (developed on 17).

```bash
composer install
cp .env.example .env && php artisan key:generate
# create two databases, e.g. gemura_dev and gemura_test, then set DB_* in .env
php artisan migrate
php artisan db:seed            # permission catalogue + least-privilege role grants (reference data only)
npm install && npm run build   # or: npm run dev
php artisan serve
```

`composer run setup` performs install, key, migrate and build in one go.

## First platform administrator
No route can create one. From the console (once):

```bash
php artisan gemura:platform:bootstrap-admin --help   # then run with the options it lists
```

It creates the dedicated `admin` account and its first administrator; the command refuses to run again. Existing production-style installations: run `php artisan gemura:memberships:backfill` (dry run by default; add the flag it documents to apply) to create missing `account_memberships` rows.

## Configuration notes
- `phpunit.xml` points tests at database `gemura_test` (`DB_PASSWORD` comes from your environment). Never run tests against a database with real data: `RefreshDatabase` wipes it.
- Uploaded images (animal photos, product images, feed/story images) go to `storage/app/private` and are only served by authorized controllers.
- Mail uses the `log` driver by default; set `MAIL_*` for real delivery (password reset).
- Do not import production records into development. Use synthetic data only.
