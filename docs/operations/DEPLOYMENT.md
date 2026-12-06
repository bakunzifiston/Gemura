# Deployment

Any PHP 8.4 host with PostgreSQL works (Laravel Cloud, a VM, containers). Checklist:

## Environment
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain
APP_KEY=...                      # php artisan key:generate --show
LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true       # default is already true when APP_ENV=production
SESSION_ENCRYPT=true
DB_CONNECTION=pgsql  DB_HOST=... DB_PORT=... DB_DATABASE=... DB_USERNAME=... DB_PASSWORD=...
MAIL_*                           # a real mailer: password reset depends on it
```
Serve **only over HTTPS** (HSTS is sent automatically on secure requests). The web root is `public/`.

## Release steps
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --class=PermissionCatalogSeeder --force   # idempotent
php artisan db:seed --class=RolePermissionGrantSeeder --force # idempotent, never removes grants
php artisan optimize                                          # config, routes, views, events cached
```
Roll back a bad release by redeploying the previous build; migrations are additive (the only schema enhancement is the nullable `accounting_transactions.account_id`).

## Scheduler (required)
Add one cron entry: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`. It runs: health reminders (06:00), story expiry (hourly), low-stock notifications (07:00).

## Hardening already in place
CSP, `X-Frame-Options: DENY`, `nosniff`, referrer and permissions policies, CSRF on all state-changing routes, login throttling, write-route throttling (240/min/user), HttpOnly + SameSite=lax cookies, session regeneration on login/logout.
Recommended at the edge: TLS 1.2+, request size limit ≥ 5 MB (uploads are ≤ 4 MB), WAF/rate limiting for `/login` and `/forgot-password`.

## First-run
Run the platform admin bootstrap once (see INSTALLATION.md), sign in, then create accounts and members through the application. Never load production dumps into non-production environments.
