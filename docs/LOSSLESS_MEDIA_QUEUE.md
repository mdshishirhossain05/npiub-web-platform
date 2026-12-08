# Opt-in automatic private media processing

Default: disabled. Existing upload conversions and public URLs remain unchanged.
The Spatie media-added event schedules a database-queue job after the transaction commits.
The job checks the kill switch and media ID/UUID before invoking the bounded private processing command.
No publication, replacement, deletion, automatic migration or database manifest is performed.

Review environment only:
- Provision persistent private storage accessible to the web and worker processes, outside the document root.
- Verify queue migrations, retry_after >= 90 seconds, PHP memory and codec availability.
- Set LOSSLESS_MEDIA_AUTOMATIC=true only after these checks.
- Run a dedicated worker: php artisan queue:work database --queue=lossless-media --timeout=65 --tries=2 --memory=256
- Disable automatic processing via config and restart workers to stop new work.
- Test with synthetic images before university originals. Keep independent backups; the archive is not object-locked.
- Existing single-file collections can remove media before a queued job reads it. This hook is not a guarantee of archive-before-replacement; upload-time preservation must be implemented separately.
- Public delivery, authorization/privacy review, storage quota, durable manifest and production rollout remain gated.
