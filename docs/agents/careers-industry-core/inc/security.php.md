# careers-industry-core/inc/security.php

Site-wide protection. Safety headers on every page, XML-RPC turned off, user names kept private, a limit on wrong passwords at wp-login.php, and compression and caching rules written to .htaccess on Apache and LiteSpeed servers.

A website on the open internet is visited by people and by programs that probe it for weak spots. This file closes a few doors that WordPress leaves open by default, for the whole site at once:

Page: `/codebase/careers-industry-core/inc/security/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/security.mdx`)

Documented: 8. With facts: 8.

## `cic_security_headers`

- Id: `careers-industry-core/inc/security.php#cic_security_headers`
- Page: `/codebase/careers-industry-core/inc/security/#fn-cic_security_headers` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/security.mdx`)

Sends the browser up to six instructions with every page that make the site harder to attack.

- Runs when:
  - hook `send_headers`
  - hook `login_init`
  - hook `admin_init`
  - filter `rest_pre_serve_request`: a closure calls it and passes `$served` on unchanged
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$_SERVER[HTTPS]`: through `is_ssl()`, for `Strict-Transport-Security`
- Sends:
  - header `X-Content-Type-Options: nosniff`
  - header `X-Frame-Options: SAMEORIGIN`
  - header `Referrer-Policy: strict-origin-when-cross-origin`
  - header `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()`
  - header `Cross-Origin-Opener-Policy: same-origin`
  - header `Strict-Transport-Security: max-age=31536000`: only when `is_ssl()`
- Assumes:
  - Does nothing once `headers_sent()` is true.

## `cic_login_key`

- Id: `careers-industry-core/inc/security.php#cic_login_key`
- Page: `/codebase/careers-industry-core/inc/security/#fn-cic_login_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/security.mdx`)

Makes the name under which wrong passwords at `wp-login.php` are counted for one connection.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_client_ip`
- Called by:
  - `careers-industry-core/inc/security.php#cic_login_limit`
- Reads:
  - global `$_SERVER[REMOTE_ADDR]`: through `cic_client_ip`, after its `cic_client_ip` filter; `x` when empty
- Assumes:
  - Names the transient `cic_lf_<md5 of the client address>` that `cic_login_limit` reads and raises; a successful sign-in never clears it.
  - Everyone behind one address shares one count.

## `cic_login_limit`

- Id: `careers-industry-core/inc/security.php#cic_login_limit`
- Page: `/codebase/careers-industry-core/inc/security/#fn-cic_login_limit` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/security.mdx`)

Counts wrong passwords at `wp-login.php` for each connection, and after 10 refuses every sign-in from that connection, right password or wrong, for 15 minutes.

- Runs when:
  - filter `authenticate`: priority 99, after WordPress's own password check (priority 20)
  - test `dev/checks.php`: the `login limit:` checks
- Calls:
  - `careers-industry-core/inc/security.php#cic_login_key`
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - transient `cic_lf_<md5 of the client address>`: the count of wrong tries, read under the lock `lf_<md5 of the key>`
- Writes:
  - transient `cic_lf_<md5 of the client address>`: raised by 1 for 15 minutes when `$user` is a `WP_Error` and the count is under 10; a refused try isn't counted
- Sends:
  - response `WP_Error cic_too_many`: "Too many wrong passwords from this connection. Wait 15 minutes and try again." at 10 or more, or when the lock can't be had within 2 seconds
- Assumes:
  - An empty `$password` means the form was only shown: `$user` goes back as it came and nothing is counted.
  - Only refusals from `authenticate` callbacks before priority 99 are counted; the `cic_use_signin` refusal at priority 100 in accounts/external.php is not.
  - A successful sign-in never clears the count.

Known quirks:

- **question, open** (`login-limit-window-restarts`, found batch 4 (rest of the plugin)): Below 10, each wrong try at wp-login.php starts the 15 minutes again, so 10 wrong tries with gaps under 15 minutes lock the connection out, though the comment says '10 … in 15 minutes'. Tries refused while locked out are not counted, so the lockout ends 15 minutes after the 10th.

  The count is keyed by client address (`cic_client_ip`), so on a shared campus or office address everyone's wrong tries count together. Since the audit fixes (finding 9) a refused try while locked out no longer adds to the count or restarts the window, so a lockout always ends; the window below 10 still slides. That may be intended, but it isn't what the wording says.

  Evidence: careers-industry-core/inc/security.php:144-149 in `cic_login_limit`: at 10 or more it refuses without writing; otherwise a WP_Error `$user` writes `set_transient( $k, $n + 1, 15 * MINUTE_IN_SECONDS )`, which resets the expiry.

## `cic_htaccess_rules`

- Id: `careers-industry-core/inc/security.php#cic_htaccess_rules`
- Page: `/codebase/careers-industry-core/inc/security/#fn-cic_htaccess_rules` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/security.mdx`)

The lines this plugin writes into `.htaccess`: compress text files, let browsers keep fonts, styles, scripts and images, and block `xmlrpc.php`.

- Called by:
  - `careers-industry-core/inc/security.php#cic_htaccess_apply`
- Assumes:
  - PURE. Raise `CIC_HTACCESS_REV` with any change, or sites that already have the block keep the old lines.

## `cic_htaccess_path`

- Id: `careers-industry-core/inc/security.php#cic_htaccess_path`
- Page: `/codebase/careers-industry-core/inc/security/#fn-cic_htaccess_path` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/security.mdx`)

Says where the `.htaccess` file is: in WordPress's own folder.

- Called by:
  - `careers-industry-core/inc/security.php#cic_htaccess_apply`
- Assumes:
  - `.htaccess` sits in `ABSPATH`, WordPress's own folder.

## `cic_htaccess_ok_server`

- Id: `careers-industry-core/inc/security.php#cic_htaccess_ok_server`
- Page: `/codebase/careers-industry-core/inc/security/#fn-cic_htaccess_ok_server` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/security.mdx`)

Says whether the server is Apache or LiteSpeed, the two kinds that read `.htaccess`.

- Called by:
  - `careers-industry-core/inc/security.php#cic_htaccess_apply`
  - `careers-industry-core/inc/security.php#cic_htaccess_status_html`
- Reads:
  - global `$_SERVER[SERVER_SOFTWARE]`: lowercased; true when it contains `apache` or `litespeed`

## `cic_htaccess_apply`

- Id: `careers-industry-core/inc/security.php#cic_htaccess_apply`
- Page: `/codebase/careers-industry-core/inc/security/#fn-cic_htaccess_apply` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/security.mdx`)

Writes the rules into `.htaccess` (or takes them out), then loads the home page to check the site still works. If it doesn't, it takes them out again.

- Runs when:
  - hook `admin_init`: a closure, once per `CIC_HTACCESS_REV`, for `manage_options` and not during AJAX; when the recorded state is `off` it only records the new revision
  - admin `admin_post_cic_htaccess`: the Turn on / Turn off button of the Setup check; `manage_options` and the `cic_htaccess` nonce; `$on` from `$_POST['on']`; redirects to the referer or `admin_url()`
- Calls:
  - `careers-industry-core/inc/security.php#cic_htaccess_path`
  - `careers-industry-core/inc/security.php#cic_htaccess_ok_server`
  - `careers-industry-core/inc/security.php#cic_htaccess_rules`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `ABSPATH/.htaccess`: whether it (or the folder) is writable, and its contents through `insert_with_markers`
- Writes:
  - file `ABSPATH/.htaccess`: the `Careers & Industry` marker block, through `insert_with_markers`: the rules, or empty; emptied again when the check fails
  - option `cic_htaccess`: `{rev, state}` with state `on`, `off` or `failed`, not autoloaded; not written when the server or file rules it out, or the write fails
- Sends:
  - http `GET home_url('/')`: only when turning on: 10-second timeout, up to 3 redirects, `sslverify` off; a status of 500 or more takes the rules out again
- Assumes:
  - Gives up (false, nothing written) when the server isn't Apache or LiteSpeed or the file can't be written.
  - A write that `insert_with_markers` reports as failed hands back false and records nothing.
  - A home-page request that fails outright (a `WP_Error`) keeps the rules.

## `cic_htaccess_status_html`

- Id: `careers-industry-core/inc/security.php#cic_htaccess_status_html`
- Page: `/codebase/careers-industry-core/inc/security/#fn-cic_htaccess_status_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/security.mdx`)

Makes the "Compression and caching" line of the Setup check: whether the rules are on, and a button to turn them on or off.

- Calls:
  - `careers-industry-core/inc/security.php#cic_htaccess_ok_server`
- Called by:
  - `careers-industry-core/inc/accounts/admin.php#cic_accounts_settings`
- Reads:
  - option `cic_htaccess`
- Assumes:
  - Hands back HTML (it prints nothing): the escaped state sentence and, on Apache or LiteSpeed, a form posting to `admin-post.php` with `action=cic_htaccess`, a `cic_htaccess` nonce and `on` = `1` unless the state is `on`.
