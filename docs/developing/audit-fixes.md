# Audit fixes (1.52.0)

What a developer must now know, from [the audit](../audit-2026-11-22.md):

- **Client address:** `cic_client_ip()` (`inc/helpers.php`) is `REMOTE_ADDR` run through the `cic_client_ip` filter. Behind a proxy or CDN, set the real address there; per-connection limits (`cic_rate_key()`) use it. Per-person limits are keyed on the account.
- **Acting as someone:** `cic_actas_start()` (`inc/accounts/actas.php`) tags the new session with `cic_actas` and gives it `CIC_ACTAS_HOURS`; `cic_acting_admin()` reads the tag from the current session, never from user meta.
- **Expo front cache:** `cic_expo_front()` (`inc/expo/expos.php`) serves the public Expo data from a transient. Any new writer of what it shows must call `cic_expo_front_bust()` (its comment lists what counts; hooks beside it catch the Review Event, organizations and accounts). The cache lasts 10 minutes at most.
- **Snapshot storage:** a page's snapshot is a private `ci_snap` post under the page (`ci_snapshot_put()`, `ci_snapshot_get()`, `inc/snapshot.php`), not post meta (see Page snapshots).
- **Mail queue back-off:** `cic_mailq_wait()` (`inc/accounts/core.php`) gives the wait after each try (5, 30, 120 minutes, then 120) and null after `CIC_MAILQ_TRIES`; a row is claimed before it is sent. A row queued with `system` (a reset or confirmation link) is marked `sys` (accounts schema 8) and sent before the rest. A password reset link lasts `CIC_PW_LINK_TTL` (2 hours); `cic_pw_link_keep()` keeps one sent under 10 minutes ago, and a later request replaces it.
- **Feeds:** a failed advising or jobs feed stands in with its last good copy for at most `CIC_ADV_STALE_MAX` (6 hours) or `CIC_JOBS_STALE_MAX` (a day), read by `cic_feed_copy()`; after that it counts as failed.
- **Checks harness:** `dev/checks.php` counts a PHP warning or notice as a failure and exits 1 when a run stops before its summary line. Order checks go through `before()` and `in_order()`, which need every position found.
- **Teardown gate:** `tests/e2e/global-teardown.js` throws when the theme or plugin logged PHP problems during the tests, so they fail the run.
