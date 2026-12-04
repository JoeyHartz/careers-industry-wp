# careers-industry-core/inc/security.php

Site-wide protection. Safety headers on every page, XML-RPC turned off, user names kept private, a limit on wrong passwords at wp-login.php, and compression and caching rules written to .htaccess on Apache and LiteSpeed servers.

A website on the open internet is visited by people and by programs that probe it for weak spots. This file closes a few doors that WordPress leaves open by default, for the whole site at once:

Page: `/codebase/careers-industry-core/inc/security/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/security.mdx`)

Documented: 7. With facts: 7.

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

- Runs when:
  - hook `wp_login_failed`: a closure adds 1 to the count in this transient and sets it to expire 15 minutes from now (each failure restarts the 15 minutes)
  - filter `authenticate`: priority 99, a closure: once the count is 10 or more, any sign-in with a non-empty password gets `WP_Error` `cic_too_many`
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_client_ip`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$_SERVER[REMOTE_ADDR]`: through `cic_client_ip`, after its `cic_client_ip` filter; `x` when empty
- Assumes:
  - Names the transient `cic_lf_<md5 of the client address>` that the two closures read and write; a successful sign-in never clears it.
  - Everyone behind one address shares one count.

Known quirks:

- **question, open** (`login-limit-window-restarts`, found batch 4 (rest of the plugin)): The wp-login.php limit is a sliding window. Each failure, and each refused try while locked out, starts the 15 minutes again. The comment says '10 … in 15 minutes' and the message says 'Wait 15 minutes'.

  The count is keyed by client address (`cic_client_ip`). So a shared campus or office address that keeps getting wrong tries less than 15 minutes apart stays locked out indefinitely, even for correct passwords. That may be intended, but it isn't what the wording says.

  Evidence: careers-industry-core/inc/security.php:124 (comment). At :132, `set_transient( $k, … + 1, 15 * MINUTE_IN_SECONDS )` resets the expiry on every failure. At :141 the `authenticate` filter returns a `WP_Error` (`cic_too_many`). WordPress's `wp_authenticate` fires `wp_login_failed` for any WP_Error except `empty_username` and `empty_password`, so each locked-out try adds 1 and restarts the window.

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
  - option `cic_htaccess`: `{rev, state}` with state `on`, `off` or `failed`, not autoloaded; not written when the server or file rules it out
- Sends:
  - http `GET home_url('/')`: only when turning on: 10-second timeout, up to 3 redirects, `sslverify` off; a status of 500 or more takes the rules out again
- Assumes:
  - Gives up (false, nothing written) when the server isn't Apache or LiteSpeed or the file can't be written.
  - The result of `insert_with_markers` is not checked, so a failed write is still recorded as `on` or `off`.
  - A home-page request that fails outright (a `WP_Error`) keeps the rules.

Known quirks:

- **bug, open** (`htaccess-apply-ignores-write-result`, found batch 4 (rest of the plugin)): The result of `insert_with_markers` is ignored. A write that fails after the writable check is still recorded as `on` (or `off`) in `cic_htaccess`.

  Evidence: careers-industry-core/inc/security.php:191 and :202 call `insert_with_markers` without checking its return value. Then :214-222 records `state` `on`/`off` and returns true. The Setup check (`cic_htaccess_status_html`, :265) would then claim compression is on.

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
