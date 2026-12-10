# HostGator / cPanel isolated review deployment

Do not modify the current university site's document root, application key, database, DNS records, or any other running application. An existing staging subdomain must be inspected before reuse; prefer a separate unused subdomain, e.g. review.npiub.edu.bd (proposed, not created).

## Preconditions
- Confirm PHP version meets composer.json and Laravel requirements; verify GD with WebP, PDO SQLite (for the prepared review snapshot), intl, mbstring, zip, exif and other required PHP extensions. Check the CLI PHP binary matches the web PHP version.
- Confirm SSH/Terminal or an equivalent safe deployment mechanism, private storage capacity, HTTPS and Directory Privacy (HTTP Basic Auth). Build frontend assets in CI/local if Node is unavailable on hosting.
- Create a separate application directory outside the production document root and configure the subdomain's document root to that application's public/ directory only. Do not place backups, .env, SQLite, or application source under public/.
- Keep the real-content snapshot private; verify manifest, originals, and database integrity before deployment. Do not import production users or enquiry records.

## Deployment order
1. Clone the approved redesign/campus-atlas revision into the separate directory using an authorized private repository access mechanism. Install locked PHP dependencies and deploy the compiled Vite assets.
2. Extract the verified private snapshot in a private, isolated directory. Configure a new staging-only .env, APP_ENV=production, APP_DEBUG=false, APP_URL to the new HTTPS domain, ATLAS_EXPERIENCE=true, DB_CONNECTION=sqlite, DB_DATABASE to the absolute private snapshot path. Use a fresh staging APP_KEY, file sessions/cache, sync queue, and MAIL_MAILER=array. Never reuse production .env or application key.
3. Connect storage/app/public to the isolated snapshot media directory without replacing any existing media directory. Verify writable storage/cache/database permissions; do not use chmod 777. Run storage:link, migrate --force, optimize:clear, and inspect generated URLs. Never run DatabaseSeeder or demo seeders against imported content.
4. Protect the entire staging site with separate HTTP Basic Auth; add noindex/nofollow headers. Create one isolated review-only Laravel account through the application's role seeder and authenticated admin provisioning; do not reuse existing credentials. Verify the login and permissions.
5. Run php artisan npiub:preflight --gaps, then exercise all admin forms with disposable test records. Verify all roster profiles, photos, CVs, office and academic relationships, uploaded media and public pages against the snapshot. Keep production unchanged until sign-off.
6. Record rollback instructions for the isolated staging only: retain previous release and snapshot; restore their independent symlinks/configuration if necessary.

The review snapshot is SQLite for isolated testing. The university's production database engine and existing data are not changed by this deployment. A later production release requires an independent database-compatible migration and backup plan.
