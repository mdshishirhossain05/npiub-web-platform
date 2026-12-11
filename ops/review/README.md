# Review environment operations

Guarded remote operations for the isolated review deployment
(`review.npiub.edu.bd`, application root `/home2/owdfyvte/npiub_review`).

- `guard.sh` — sourced by every operation. Resolves the real document roots of
  the review, production and staging hostnames through cPanel's `uapi` and
  refuses to run unless the review document root is inside the review
  application root and no other site overlaps it.
- `audit.sh` — read-only baseline (document roots, symlinks, PHP, non-secret
  `.env` keys, caches, Git state, migrations, logs).
- `snapshot-code.sh` — streams application source only (no `.env`, databases,
  dumps, media, logs, vendor or backups) for reconciliation with Git.
- `backup.sh` — private backup of review files, media and database under
  `~/npiub_private_backups/review/<UTC timestamp>/` with SHA-256 checksums and
  archive verification.

Run through `.github/workflows/review-ops.yml` by editing `request.env` on
`redesign/campus-atlas` or by manual dispatch. Requires repository secret
`HOSTGATOR_SSH_KEY` (and `HOSTGATOR_SSH_PASSPHRASE` if the key has one).
Results are kept as a 7-day workflow artifact. Secrets are never printed.

## Actions minutes

The repository is private, so every workflow run uses the account's free Actions minutes.
Design-preview workflows run only when started by hand. A release tarball is built only
when `ops/review/build.env` changes (or by manual dispatch), not on every push.

## Public repository

While the repository is public, workflow logs and artifacts are readable by anyone.
`review-ops.yml` prints no server output: each run's results are encrypted with a random
AES key, which is itself encrypted to `ops-recipient.pub.pem`. Only the holder of the
matching private key (kept off GitHub) can read them:

    openssl pkeyutl -decrypt -inkey ops-recipient.key -pkeyopt rsa_padding_mode:oaep \
      -pkeyopt rsa_oaep_md:sha256 -in key.bin.enc -out key.txt
    openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass file:key.txt \
      -in results.tar.gz.enc | tar -xz
