# Isolated real-content review

The standard free review service remains a disposable demo. A real review requires a private persistent volume, mounted at /var/data, and a separate review-only application key and admin account. Never connect this service to the production database or use its application key or user/password records.

1. On a trusted machine, use this exact branch's Laravel migrations to create a **new, empty SQLite database** with no user accounts (do not run the demo seeders). Keep the source backups unchanged.
2. Run `python3 deploy/staging/prepare_review_snapshot.py --sql /private/backup.sql.gz --uploads /private/uploads.zip --verify-only`.
3. Run the same command with `--template /private/fresh.sqlite --output /private/npiub-review` instead of `--verify-only`. It copies the template, parses the SQL without executing it, imports all CMS rows including unpublished and soft-deleted rows, preserves primary keys and media paths, and fails on schema/foreign-key/media mismatches. Auth, sessions, private enquiries/contact messages and logs are excluded. Unreviewed settings require manual review. No backup belongs in Git.
4. Privately provision the verified snapshot directory under /var/data/npiub-review on the isolated review service. Use a new staging-only app key and a staging-only administrator created via the application’s own account/role setup. Keep Basic Auth and all production credentials separate.
5. Set STAGING_CONTENT_MODE=imported and STAGING_APP_KEY to the staging-only key. The startup script will refuse missing data, migrate the attached snapshot, and skip demo seeding. Do not switch the existing free service into imported mode until the volume is actually mounted and verified.
6. Verify all media originals and CVs, linked profiles, roster counts, admin CRUD using disposable test records, and responsive pages. Do not publish to production until reviewed.

The importer is intentionally fail-closed: an unsupported file type, schema difference, missing media, or invalid relationship stops the preparation instead of silently omitting content.
