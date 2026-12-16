# Coming Soon mode phase 1: the page gate, the setting and the coming-soon page

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** An Administrator turns on "Coming soon" in the Accounts settings. While it's on, Approved accounts, Administrators and Editors sign in and use the whole site, starting from the home page; everyone else sees one coming-soon page in place of every page, except Sign In, Create an Account, Privacy, Terms, their own account page (signed in) and the one-person email links whose token checks out. Off, nothing changes.

**Architecture:**
- New `careers-industry-core/inc/coming-soon.php`, loaded from `careers-industry-core/careers-industry-core.php` right after the `accounts/` loop (it calls `cic_acct_opts()`, `cic_user_status()`, `cic_account_url()`, `cic_signin_url()`).
- Pure cores (`cic_soon_is_on`, `cic_soon_admits`, `cic_soon_back`, `cic_soon_handler_link`, `cic_soon_link_kind`, `cic_soon_page_html`) with thin WordPress wrappers (`cic_soon_on`, `cic_soon_lets_in`, `cic_soon_link_ok`, `cic_soon_render`, `cic_soon_gate`), so `dev/checks.php` lifts and tests the cores.
- The gate is `cic_soon_gate()` on `template_redirect` priority 0, before the old Event address redirects (priority 1, `events/routes.php:351`) and `?ics=1` (priority 2, `events/calendar.php:340`).
- The page is drawn by the plugin as a whole document (no `wp_head()`, no `site.js`), with the theme's `fonts.css`, `site.css`, tokens and lockup when the theme is active.
- Sign-in landing: a `login_redirect` filter in `coming-soon.php` (priority 30, after `signin.php`'s at 20), `soon` in `cic_acct_front()`, an `account` flag in `cic_ext_signin_done()`'s response, and `signinTo()` / the site-account link in `careers-industry/assets/js/account.js`.

**Tech stack:** PHP 8.0–8.3, WordPress; plain JavaScript; `php dev/checks.php` (pure checks); Playwright end-to-end suite.

**Test seams:** the pure functions through `lift()` in `dev/checks.php`; the real site through HTTP and the browser in `tests/e2e/specs/56-coming-soon.spec.js`, with a test-site route `ci-e2e/v1/soon` to turn the mode on and off and make a Pending account.

**Safe because:** every new behavior returns early unless `cic_acct['soon']` is 1, which no install or update sets (absent reads as the default 0). Callers searched up to: the stored option `cic_acct` (sanitized in `accounts/admin.php:95-108`), `window.CI.acct` (`cic_acct_front()`, read by `account.js` and `site.js`), and the `auth/verify` and `auth/setup/confirm` responses (`cic_ext_signin_done()`, read only by `account.js:1429`; checked: `grep -rn "cic_ext_signin_done\|d\.to" careers-industry careers-industry-core`).

**Spec:** docs/superpowers/specs/2026-12-16-coming-soon-mode-design.md, phase 1, and Global constraints. Progress log: docs/superpowers/specs/2026-12-16-coming-soon-mode-progress.md (no earlier phase).

## Global Constraints

Copied word for word from the brief:

1. With Coming Soon mode off, the site behaves exactly as before this program: no change to any existing end-to-end spec's result.
2. Every string a visitor reads follows docs/voice.md. Phase 1's words are used as written.
3. No gated content, snapshot or data in any response to someone not let in, including through caches (`Cache-Control: no-store` on gated responses).
4. A one-person email link opens only after its token checks out. The gate never weakens a token check or carries a token through a redirect (audit S21).
5. Every code change updates the docs in the same pull request (AGENTS.md).
6. Tests are never weakened to pass. A spec that assumes public pages turns Coming Soon mode off in its setup, not by changing what it checks.

This phase's own constraints:

- **Names fixed by this plan.**
  - File `careers-industry-core/inc/coming-soon.php`. Option key `cic_acct['soon']` (int 0 or 1, default 0 in `CIC_ACCT_DEFAULTS`).
  - Functions (signatures exact):
    - `cic_soon_is_on( array $opts ): bool` PURE: `! empty( $opts['soon'] )`.
    - `cic_soon_on(): bool`: `cic_soon_is_on( cic_acct_opts() )`.
    - `cic_soon_admits( string $status, bool $can_edit ): bool` PURE: `'approved' === $status || $can_edit`.
    - `cic_soon_lets_in( $user ): bool`: `$user` is a `WP_User`, a user id or null/0; false for no user; else `cic_soon_admits( cic_user_status( $u ), user_can( $u, 'edit_posts' ) )`.
    - `cic_soon_back( string $url ): string` PURE: the address with every token parameter removed (list under Rules).
    - `cic_soon_handler_link( array $get ): bool` PURE: true when any of `cic_verify`, `cic_pemail`, `cic_empmail`, `cic_2fa_reset`, `cic_adv`, `cic_file` is a non-empty key of `$get`.
    - `cic_soon_link_kind( array $get ): string` PURE: `'reviewer'` (`r` and `t`), `'rev-survey'` (`survey`, `w` and `t`), `'expo-survey'` (`survey` and `sig`, no `w`), `'rep'` (`rep` and `t`), `'panel'` (`panel`, `do` and `sig`), `'optout'` (`optout` and `sig`), else `''`. Checked in that order: `rev-survey` before `reviewer` (both carry `t`), so a request with `survey`, `w` and `t` is `rev-survey`.
    - `cic_soon_link_ok(): bool`: the token check for the kind (Rules), and the request is on that link's kind of page.
    - `cic_soon_ir_email(): string`: `cic_adv_opts()['notify']` when `cic_adv_opts` exists and that is non-empty, else `get_option( 'admin_email' )`.
    - `cic_soon_page_html( array $v ): string` PURE: the whole coming-soon document. `$v` keys: `signed_in` (bool), `signin_url` (string), `logout_url` (string), `ir_email` (string), `head` (string: the trusted `<link>`/`<style>` markup for the theme's CSS, may be ''), `logo` (string: trusted lockup SVG markup, may be '').
    - `cic_soon_render(): void`: sends headers, prints `cic_soon_page_html()`, exits.
    - `cic_soon_gate(): void`: on `template_redirect`, priority 0.
  - Test-site route (in `tests/e2e/mu-plugins/ci-e2e.php`): `POST ci-e2e/v1/soon` with `{ on: 0|1 }` sets `cic_acct['soon']` and returns `{ soon: 0|1 }`; `POST ci-e2e/v1/soon-pending` makes (or resets) the user `soonpend` (email `soonpend@illinois.edu`, password `soonpend-e2e-Pass1!`, role `ci_pending`, `cic_status` `pending`, no `cic_onboarded`, no `cic_major`) and returns `{ id }`.
  - Spec `tests/e2e/specs/56-coming-soon.spec.js`. Developer notes `docs/developing/coming-soon.md`.
  - CSS classes on the page: `cs-page`, `cs-card`, `cs-logo`, `cs-body`, `cs-contact` (the button uses the theme's `btn solid`).
  - `window.CI.acct.soon` (bool). Response key `account` (bool true, only when set) on `auth/verify` and `auth/setup/confirm`.
- **Data shapes.** `cic_acct['soon']`: int, `empty( $v['soon'] ) ? 0 : 1` in the sanitize callback. `CI.acct.soon`: `cic_soon_on()`. `cic_ext_signin_done()` response: `{ ok: true, to: <account url> }` as today, plus `account: true` only when `cic_soon_on()` and not `cic_soon_lets_in( $uid )`.
- **Wording** (as written; apostrophes typographic `’` as in the rest of the site's text; `&` escaped as `&amp;` in HTML).
  - Settings row, right after the "Accounts" row in `cic_accounts_settings()`: row label `Coming soon`; checkbox `<input type="checkbox" name="cic_acct[soon]" value="1">` labelled `On`; description `On: only Approved accounts, Administrators and Editors can use the site. Everyone else sees a coming-soon page with a link to sign in. Turn it off to open the site to everyone.`
  - Page `<title>`: `Coming soon · Careers &amp; Industry`.
  - Signed out: h1 `The new Careers & Industry site is coming soon`; body `Industry Relations & Careers is testing the site with a small group first. If you’re part of the pilot, sign in to continue.`; button (a link styled `btn solid`) `Sign in`; contact line `Questions? Email Industry Relations at {ir_email}.` with `{ir_email}` as `<a href="mailto:{ir_email}">{ir_email}</a>`.
  - Signed in, not let in: same h1; body `Your account is waiting for approval. Once Industry Relations approves it, you can use the site.`; button `Sign out` linking to `wp_logout_url( home_url( '/' ) )`; same contact line.
- **The rules.**
  1. Let in (`cic_soon_lets_in`): `cic_user_status()` is `approved` (Administrators included) or the user can `edit_posts`. Everyone else is not let in, signed in or not.
  2. The gate does nothing when `cic_soon_on()` is false, or the current user is let in. Otherwise it lets the request through, in this order, when: `is_robots()` or `is_favicon()`; `function_exists( 'ci_snapshot_request' ) && ci_snapshot_request()`; the queried object is a published page whose id is `get_option( 'ci_pages' )['signin']` or `['join']`, or `get_option( 'cic_policy_pages' )['privacy']` or `['terms']`; the person is signed in and the queried id is `get_option( 'ci_pages' )['account']`; `cic_soon_link_ok()` (then `cic_no_store()` too). Handler links (rule 4) are let through to their own handlers. Everything else gets `cic_soon_render()`.
  3. Page-drawn links (`cic_soon_link_kind()`), each with its existing check and only on its kind of page:
     - `reviewer`: `cic_rev_reviewer_can( absint( r ), 0, t )` (a signed-in person who isn't let in passes their own id as the uid). Page: `is_singular( 'ci_event' )` or `'' !== get_query_var( 'ci_rev' )`.
     - `rev-survey`: `cic_rev_survey_ok( absint( survey ), w, t )`. Page: as `reviewer`.
     - `expo-survey`: `null !== cic_expo_survey_check( absint( survey ), sig )`. Page: the Expo page or a descendant.
     - `rep`: `null !== cic_expo_rep_by_token( absint( rep ), t )`. Page: the Expo page or a descendant.
     - `panel`: `null !== cic_expo_invite_check( absint( panel ), do, sig )`. Page: the Expo page or a descendant.
     - `optout`: `! is_wp_error( cic_expo_optout_find( absint( optout ), sig ) )`. Page: the Expo page or a descendant.
     "The Expo page or a descendant" is the test in `expo/reps.php:174-190` (`cic_expo_page()`, the queried id or its ancestors). Each function is guarded with `function_exists()`; a missing one fails the link. Values are read with `sanitize_text_field( wp_unslash( … ) )`; a non-string value fails the link.
  4. Handler links: when `cic_soon_handler_link( $_GET )` and the request is the front page (`is_front_page()` or `is_home()` on the home path; the emails build them on `home_url( '/' )`, checked: `accounts/external.php:359-364`, `convert.php:322-327`, `orgs.php:465-470`, `files.php:202-209`, `advising.php:530-536`), the gate returns and adds a backstop on `template_redirect` at `PHP_INT_MAX` that calls `cic_soon_render()`. Each handler (priority 10) checks its own token and exits; one that falls through reaches the backstop and gets the coming-soon page. On any other page, a handler parameter gets the coming-soon page.
  5. The coming-soon response: status 200; `Content-Type: text/html; charset=UTF-8`; `cic_no_store()` (its `Cache-Control` includes `no-store`); `X-Robots-Tag: noindex, nofollow`; in the document `<html lang="en">`, `<meta name="robots" content="noindex">`, `<meta name="viewport" content="width=device-width, initial-scale=1">`, exactly one `h1`, no `<script` at all. The page's content, snapshot and `window.CI` never reach this response.
  6. The Sign in button's address: `cic_signin_url()` with `to=` the requested address (scheme, host, path and query) passed through `cic_soon_back()` and `wp_validate_redirect( …, '' )`; no `to=` when that address is the home page with no query left.
  7. `cic_soon_back()` removes `r`, `t`, `survey`, `w`, `sig`, `rep`, `panel`, `optout`, `do`, `rs`, `rv`, `s`, `e`, `slot`, `ci_snapshot` and every parameter whose name starts with `cic_`, keeps every other parameter and the fragment-free rest of the address, and returns the input unchanged when it can't be parsed.
  8. Sign-in landing while the mode is on: an Administrator keeps WordPress's default; anyone else not let in lands on `cic_account_url()`; anyone let in lands on the requested address (`to=`), or the home page when there is none. Off: unchanged (the account page).

## Rulings (to go in the progress log)

1. Ruling: Editors and Approved accounts are let in through `cic_soon_lets_in()` using `user_can( $u, 'edit_posts' )`, so Authors and Contributors (who also have `edit_posts`) are let in too — the brief names "anyone with `edit_posts`" — a Contributor sees the site during the pilot.
2. Ruling: the helpers are pure cores plus thin wrappers (`cic_soon_is_on`/`cic_soon_on`, `cic_soon_admits`/`cic_soon_lets_in`) — `cic_user_status()` and `user_can()` need WordPress, and dev/checks.php lifts single functions — none.
3. Ruling: the page template is in the plugin (`cic_soon_page_html()`), using the theme's CSS and `ci_lockup()` when they exist — the gate lives in the plugin and the page must still draw without the theme — the page looks plain if the theme is switched.
4. Ruling: handler links are let through only on the home page and caught by a `PHP_INT_MAX` backstop, rather than repeating each handler's token check — every such link is built on `home_url( '/' )` and each handler exits on every path, so repeating the checks would duplicate six verifications — a future handler link built on another page gets the coming-soon page until it's added.
5. Ruling: page-drawn links open only on their kind of page (Event or Review Event pages for Reviewer and Session Survey links, the Expo page and its sub-pages for Expo links) — a valid token on an unrelated address would otherwise open that page — a link moved to a new page kind needs this list updated.
6. Ruling: `robots.txt` and the favicon stay open — they hold no content — none.
7. Ruling: `{ir_email}` falls back to the site admin email when Advising's notify address is empty, not only when Advising is missing — an empty mailto would be a broken contact line — none.
8. Ruling: the site-account sign-in link on the Sign In page (`ACCT.local`) passes the same `to=` as the NetID button (`signinTo()`) — the end-to-end site signs NetID people in through `wp-login.php`, and Decision 6 should hold there too; with the mode off `signinTo()` returns the account page, which is today's `ACCT.local` target — none.
9. Ruling: feeds and the sitemap are drawn as the coming-soon page by this phase's gate (they reach `template_redirect`); Phase 2 still closes them deliberately and adds the REST gate — none.
10. Ruling: the e2e spec number is 56 (`56-coming-soon.spec.js`), and the feature gets its own row in `.claude/project.md`'s Features table (`Coming Soon mode | careers-industry-core/inc/coming-soon.php | 56-coming-soon | 1.0.0`) — builder's call 4 — none.
11. Ruling: the page's words are written in PHP in `coming-soon.php`, like the emails, not as editable site text — the brief fixes them word for word — none.

## Review Focus

1. **A token link that's bad, on the right page:** `/expo-page/?survey=1&sig=wrong`, `/events/x/?r=1&t=wrong`, `/?cic_verify=1&t=wrong` must get the coming-soon page or the handler's own refusal, never the page behind it. Tests in Tasks 3 and 5.
2. **A valid token on the wrong page:** a valid Reviewer `r`/`t` pasted onto `/jobs/` gets the coming-soon page. Tests in Task 3 (source check of the page-kind test) and Task 5.
3. **The Sign in button's `to=`:** a requested address carrying `sig`, `t`, `cic_*` or `rs`/`rv` comes back without them; an address with `"` or `<` is escaped in the page. Tests in Tasks 1 and 2.
4. **Signed in but not let in:** a Pending account sees the waiting text on `/` and `/events/` but its own account page opens and setup saves; after signing in it lands on the account page even with `to=/`. Tests in Tasks 4 and 5.
5. **Mode off:** no header, redirect or `CI.acct` value changes except `CI.acct.soon: false`; `signinTo()` and `ACCT.local` give today's addresses. Tests in Tasks 4 and 5, and 01-public in verify.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/coming-soon.php | Create | setting helpers, gate, page, sign-in landing |
| careers-industry-core/careers-industry-core.php | Modify | load coming-soon.php after the accounts files |
| careers-industry-core/inc/accounts/core.php | Modify | `soon` => 0 in `CIC_ACCT_DEFAULTS` |
| careers-industry-core/inc/accounts/admin.php | Modify | `soon` in the sanitize callback and the settings row |
| careers-industry-core/inc/accounts/signin.php | Modify | `soon` in `cic_acct_front()` |
| careers-industry-core/inc/accounts/external.php | Modify | `account` flag in `cic_ext_signin_done()` |
| careers-industry/assets/js/account.js | Modify | `signinTo()` default, site-account link, landing after two-step |
| dev/checks.php | Modify | checks for the pure functions and source checks |
| tests/e2e/mu-plugins/ci-e2e.php | Modify | `ci-e2e/v1/soon`, `ci-e2e/v1/soon-pending` |
| tests/e2e/specs/56-coming-soon.spec.js | Create | the end-to-end spec |
| docs/developing/coming-soon.md, docs/developing.md, .claude/project.md | Create / Modify | developer notes, the table row, the Features row |

## Parallel groups

None: tasks run in order.

---

### Task 1: The setting and the helpers

**Model:** strongest, because it decides who is let in and the token-stripping rules.

**Files:**
- Create: careers-industry-core/inc/coming-soon.php
- Modify: careers-industry-core/careers-industry-core.php, careers-industry-core/inc/accounts/core.php, careers-industry-core/inc/accounts/admin.php
- Test: dev/checks.php

**Interfaces:**
- Consumes: `cic_acct_opts()` (`accounts/core.php:227`), `cic_user_status( $u )` (`accounts/core.php:276`), `CIC_ACCT_DEFAULTS` (`accounts/core.php:206`), the sanitize callback (`accounts/admin.php:95-108`), `cic_accounts_settings()` (`accounts/admin.php:967`).
- Produces: `cic_soon_is_on`, `cic_soon_on`, `cic_soon_admits`, `cic_soon_lets_in`, `cic_soon_back`, `cic_soon_handler_link`, `cic_soon_link_kind`, `cic_soon_ir_email` (signatures in Global Constraints); `cic_acct['soon']`.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, lift the pure functions from `$core/coming-soon.php` and check:
  - `cic_soon_is_on( [] ) === false`, `cic_soon_is_on( [ 'soon' => 1 ] ) === true`, `cic_soon_is_on( [ 'soon' => 0 ] ) === false`.
  - `cic_soon_admits( 'approved', false )` true; `cic_soon_admits( 'pending', true )` true; each of `pending`, `declined`, `unverified`, `suspended`, `removed`, `''` with `false` is false.
  - `cic_soon_back( 'https://x.test/events/a/?survey=3&sig=ab&page=2' ) === 'https://x.test/events/a/?page=2'`; `cic_soon_back( 'https://x.test/?cic_file=4&slot=portfolio&e=9&s=zz&rs=1&rv=q' ) === 'https://x.test/'`; `cic_soon_back( 'https://x.test/reviews/x/?r=5&t=tok' ) === 'https://x.test/reviews/x/'`; `cic_soon_back( 'https://x.test/my-expo/?panel=7&do=accept&sig=s&rep=2&optout=3' ) === 'https://x.test/my-expo/'`; `cic_soon_back( 'https://x.test/jobs/' ) === 'https://x.test/jobs/'`.
  - `cic_soon_handler_link( [ 'cic_adv' => 'confirm' ] )` true; `cic_soon_handler_link( [ 'cic_verify' => '' ] )` false; `cic_soon_handler_link( [ 'page' => '2' ] )` false; each of the six names with `'1'` true.
  - `cic_soon_link_kind`: `[ 'r' => '1', 't' => 'x' ]` → `reviewer`; `[ 'survey' => '1', 'w' => 'student', 't' => 'x' ]` → `rev-survey`; `[ 'survey' => '1', 'sig' => 'x' ]` → `expo-survey`; `[ 'rep' => '1', 't' => 'x' ]` → `rep`; `[ 'panel' => '1', 'do' => 'accept', 'sig' => 'x' ]` → `panel`; `[ 'optout' => '1', 'sig' => 'x' ]` → `optout`; `[ 'r' => '1' ]` → `''`; `[]` → `''`.
  - Source checks: `CIC_ACCT_DEFAULTS` holds `'soon' => 0`; the sanitize callback's `$out` holds `'soon' => empty( $v['soon'] ) ? 0 : 1`; `cic_accounts_settings()` prints `name="cic_acct[soon]"` after `name="cic_acct[live]"` and before `name="cic_acct[external]"`, with the label `On` and the description text exactly; `careers-industry-core.php` loads `inc/coming-soon.php` after the accounts loop.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: fails (`coming-soon.php` not found).
- [ ] **Step 3: Implement.** Mark pure functions `/** PURE. … */` as `reviewers.php:112` does. `cic_soon_back()`: `wp_parse_url()` is not available in checks (check `dev/wp_shim.php`; use `parse_url()` and `parse_str()`/`http_build_query()` if the shim lacks it), rebuild scheme://host[:port]path[?query], drop the fragment. `cic_soon_lets_in()` accepts `WP_User`, id or null. The settings row copies the "Accounts" row's markup (`accounts/admin.php:986`).
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l` on changed files, `vendor/bin/phpcs careers-industry-core/inc/coming-soon.php careers-industry-core/inc/accounts/admin.php careers-industry-core/inc/accounts/core.php`. Expected: pass.
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `feat(coming-soon): the setting and who is let in`.

### Task 2: The coming-soon page

**Model:** strongest, because it carries the brief's wording word for word and the no-cache, no-script rules.

**Files:**
- Modify: careers-industry-core/inc/coming-soon.php
- Test: dev/checks.php

**Interfaces:**
- Consumes: Task 1's functions; theme helpers when present: `ci_asset( $rel )` (`careers-industry/inc/setup.php:61`), `ci_tokens_css()` (`setup.php:45`), `ci_has_local_inter()` / `ci_local_inter_css()` (`setup.php:22,53`), `ci_lockup( $class, $h )` (`careers-industry/inc/chrome.php:62`); `cic_no_store()` (`helpers.php:62`); `cic_signin_url()`.
- Produces: `cic_soon_page_html( array $v ): string`, `cic_soon_render(): void`.

- [ ] **Step 1: Failing check.** Lift `cic_soon_page_html` (with `esc_html`/`esc_url`/`esc_attr` from the shim) and check, for `signed_in` false with `ir_email` `ir@x.test`, `signin_url` `https://x.test/sign-in/?to=https%3A%2F%2Fx.test%2Fevents%2F`:
  - contains `<html lang="en"`, `<title>Coming soon · Careers &amp; Industry</title>`, `<meta name="robots" content="noindex">`, `<meta name="viewport"`;
  - exactly one `<h1` and it reads `The new Careers &amp; Industry site is coming soon`;
  - contains `Industry Relations &amp; Careers is testing the site with a small group first. If you’re part of the pilot, sign in to continue.`;
  - a link with class `btn solid`, text `Sign in` and the escaped `signin_url`;
  - `Questions? Email Industry Relations at <a href="mailto:ir@x.test">ir@x.test</a>.`;
  - no `<script` (case-insensitive) anywhere.
  For `signed_in` true with `logout_url` `https://x.test/wp-login.php?action=logout&_wpnonce=n`: the waiting body `Your account is waiting for approval. Once Industry Relations approves it, you can use the site.`, a `Sign out` link to that address (escaped), no `Sign in`, no `<script`.
  A `signin_url` containing `"><script>` comes out escaped (no `<script`).
  Source checks: `cic_soon_render()` calls `cic_no_store()`, sends `X-Robots-Tag: noindex, nofollow` and `status_header( 200 )`, and contains `exit`; `coming-soon.php` never calls `wp_head(`, `wp_footer(` or `wp_enqueue_script(`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement.** One centered card (`cs-page` > `main.cs-card`): logo (`cs-logo`, the lockup decorative, `aria-hidden` as `ci_lockup()` already sets), h1, body (`cs-body`), button, contact (`cs-contact`). Small inline `<style>` using the theme's tokens (custom properties from `ci_tokens_css()`), working from 320px with no horizontal scroll, visible focus on the button and link. `cic_soon_render()` builds `head` from the theme's `fonts.css` and `site.css` via `ci_asset()` (and the Google Inter link when `! ci_has_local_inter()`, as `setup.php:72-73` does), the inline tokens and local Inter CSS; `logo` from `ci_lockup( 'lockup', 36 )`; each only when its function exists. The requested address for `to=` is built per Global Constraints rule 6 (scheme from `is_ssl()`, `HTTP_HOST`, `REQUEST_URI`, all sanitized). Signed in: `logout_url` `wp_logout_url( home_url( '/' ) )`.
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l`, `vendor/bin/phpcs careers-industry-core/inc/coming-soon.php`. Expected: pass.
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `feat(coming-soon): the coming-soon page`.

### Task 3: The page gate

**Model:** strongest, because it is the security boundary and handles token links.

**Files:**
- Modify: careers-industry-core/inc/coming-soon.php
- Test: dev/checks.php

**Interfaces:**
- Consumes: Tasks 1–2; `ci_snapshot_request()` (`careers-industry/inc/snapshot.php:213`); `cic_rev_reviewer_can( $rid, $uid, $token )` (`reviews/reviewers.php:423`), `cic_rev_survey_ok( int $sid, string $who, string $t )` (`reviews/survey.php:288`), `cic_expo_survey_check( int $id, string $sig ): ?array` (`expo/survey.php:562`), `cic_expo_rep_by_token( int, string ): ?array` (`expo/reps.php:16`), `cic_expo_invite_check( int $id, string $do, string $sig ): ?array` (`expo/program.php:881`), `cic_expo_optout_find( int $uid, string $sig )` (`expo/returns.php:106`), `cic_expo_page()` and the descendant test in `expo/reps.php:174-190`.
- Produces: `cic_soon_link_ok(): bool`, `cic_soon_gate(): void` on `add_action( 'template_redirect', 'cic_soon_gate', 0 )`.

- [ ] **Step 1: Failing check.** Source checks in `dev/checks.php` on `coming-soon.php`: `add_action( 'template_redirect', 'cic_soon_gate', 0 )`; inside `cic_soon_gate`, `cic_soon_on()` is tested before anything else, and `cic_soon_lets_in(` before `cic_soon_render(`; `ci_snapshot_request()`, `is_robots()`, `is_favicon()`, the four open page keys (`'signin'`, `'join'`, `'privacy'`, `'terms'`) and `'account'` (with `is_user_logged_in()`) appear in it; the handler-link branch tests `cic_soon_handler_link( $_GET )` together with `is_front_page()` and adds `template_redirect` at `PHP_INT_MAX`; `cic_soon_link_ok` calls each of the six check functions named in Rule 3 and `cic_expo_page()`, and the reviewer and rev-survey branches test `is_singular( 'ci_event' )` and `get_query_var( 'ci_rev' )`; `cic_soon_link_ok` never calls `cic_expo_invite_answer`, `cic_expo_invite_apply` or `cic_expo_set_invites` (no side effects on opening a page).
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement** Global Constraints rules 2–4. The open-page test compares `get_queried_object_id()` with the stored ids, and only for a published page. A query value that is an array fails the link (rule 3). Keep `cic_soon_gate()` a short list of early returns so a reviewer can read it top to bottom.
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l`, `vendor/bin/phpcs careers-industry-core/inc/coming-soon.php`. Then a quick live check on the end-to-end site if it's up (`npm run e2e:start` was run by the controller; base URL in `tests/e2e/site.js`): turn the mode on with `docker compose -f tests/e2e/docker-compose.yml run --rm cli wp eval '$o=get_option("cic_acct",[]);$o["soon"]=1;update_option("cic_acct",$o);'` (or the route from Task 5 once it exists; find the real CLI service name in `tests/e2e/docker-compose.yml` / `tests/e2e/setup.sh`), `curl -si <base>/` shows the coming-soon page with `no-store` and `X-Robots-Tag`, `curl -si <base>/sign-in/` shows the Sign In page; turn it off again and `curl` `/` shows the home page. Expected: as described. Leave the mode off.
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `feat(coming-soon): the page gate`.

### Task 4: Where sign-in lands

**Model:** strongest, because it changes redirects after sign-in.

**Files:**
- Modify: careers-industry-core/inc/coming-soon.php, careers-industry-core/inc/accounts/signin.php, careers-industry-core/inc/accounts/external.php, careers-industry/assets/js/account.js
- Test: dev/checks.php

**Interfaces:**
- Consumes: `cic_soon_on()`, `cic_soon_lets_in()`; the existing `login_redirect` filter (`accounts/signin.php:117-133`, priority 20); `cic_acct_front()` (`signin.php:212`); `cic_ext_signin_done()` (`external.php:780`); `signinTo()`, `netidUrl()`, the site-account link (`ACCT.local`) and the two-step landing (`account.js:68-71, 104, 1429`).
- Produces: `login_redirect` filter at priority 30 in `coming-soon.php`; `CI.acct.soon`; response key `account`.

- [ ] **Step 1: Failing check.** Source checks in `dev/checks.php`:
  - `coming-soon.php` adds `login_redirect` at priority 30 with 3 arguments; in it `cic_soon_on()` is checked first, `cic_is_admin_user(` returns `$to` unchanged, a user not let in gets `cic_account_url()`, and a user let in gets `wp_validate_redirect( $requested, home_url( '/' ) )` when `$requested` is set and not a `/wp-admin` address, else `home_url( '/' )`.
  - `cic_acct_front()` holds `'soon' => function_exists( 'cic_soon_on' ) && cic_soon_on()`.
  - `cic_ext_signin_done()` adds `account` => true only under `cic_soon_on()` and `! cic_soon_lets_in(`.
  - `account.js`: `signinTo()` returns `ACCT.soon ? (CI.home || '/') : ACCT.account` when there's no same-origin `to`; the two-step landing reads `d.account ? d.to : (signinTo() || d.to)`; the site-account link's address is built from `ACCT.local` with `redirect_to` set to `signinTo()`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement.** With the mode off every address must be what it is today: `signinTo()` falls back to `ACCT.account` exactly; the site-account link with `redirect_to` = the account page equals today's `ACCT.local` (`wp_login_url( cic_account_url() )`); `account` is absent from the response. Rebuild minified assets only if the repo keeps `.min.js` copies (`bash tools/build-assets.sh`; check whether `account.min.js` is tracked with `git ls-files careers-industry/assets/js | grep min`). Run `node --check careers-industry/assets/js/account.js`.
- [ ] **Step 4: Run** `php dev/checks.php`, `node --check careers-industry/assets/js/account.js`, `vendor/bin/phpcs` on the changed PHP files, and the site job's JS checks that touch account.js (`node tools/site-text.js --check`). Expected: pass.
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `feat(coming-soon): sign-in lands on the requested page`.

### Task 5: The end-to-end spec

**Model:** strongest, because it seeds signed links across Review Events and the Expo.

**Files:**
- Create: tests/e2e/specs/56-coming-soon.spec.js
- Modify: tests/e2e/mu-plugins/ci-e2e.php (and `tests/e2e/README.md` or `tests/e2e/shard.sh` only if they list specs by name; `dev/checks.php` checks the README finds the specs)

**Interfaces:**
- Consumes: everything above; helpers in `tests/e2e/helpers.js` (`login`, `formLogin`, `USERS`, `mail`, `waitForMail`, `linkIn`, `runCron`); the seeding routes and patterns 22-portfolio-reviews and 30-expo-after use for a Reviewer link and an Expo survey link; the accessibility check 07-accessibility uses.
- Produces: `POST ci-e2e/v1/soon`, `POST ci-e2e/v1/soon-pending` (shapes in Global Constraints).

- [ ] **Step 1: Failing check.** The spec, `test.describe.configure({ mode: 'serial' })`; `beforeAll` turns the mode off then makes `soonpend`; `afterAll` turns the mode off (always). Tests:
  1. Mode off: `/` is the home page (not the coming-soon h1) and has no `X-Robots-Tag` from us.
  2. Mode on, signed out: `/`, `/events/` (the Fairs & Events page), one Event page and one Job page each answer 200 with the coming-soon h1, `cache-control` containing `no-store`, `x-robots-tag` `noindex, nofollow`, a `meta[name=robots][content=noindex]`, no `script` element, and no `window.CI`. The home page's Sign in link has no `to=`; `/events/`'s has `to=` the events address.
  3. Mode on, signed out: Sign In, Create an Account, the Privacy notice and Terms of use open as themselves.
  4. Mode on: the coming-soon page passes the accessibility check 07-accessibility runs, at 1280px and 320px, with no horizontal scroll at 320px.
  5. Mode on: from `/` click Sign in, sign in as `student` with a site account (the Sign In page's "sign in with a site account" link), and land on the home page with the full site (the home page's own content, `window.CI.me` present). Same for `editor`.
  6. Mode on: `soonpend` signs in through `wp-login.php` and lands on its account page, where the setup screen shows and saves a role, major and year; then `/` and `/events/` show `Your account is waiting for approval.` and a `Sign out` button.
  7. Mode on: a valid Reviewer link (`?r=&t=`) opens its Review Event page; the same with a wrong `t` gets the coming-soon page; the valid `r`/`t` on `/jobs/` gets the coming-soon page. A valid Expo survey link (`?survey=&sig=`) opens the Expo survey; a wrong `sig` gets the coming-soon page.
  8. Mode on: a Review Event's Reviewer sign-up page (`/reviews/{id}/reviewers`, or the Event page address the Review Event uses) shows the coming-soon page.
  9. Mode on: `/?cic_verify=1&t=bad` does not show the home page's content (it redirects to Sign In with `m=link-expired`, the handler's own answer).
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 56-coming-soon --trace off` on the controller's running site. Expected: the spec fails only where the routes are missing, then passes once they're added.
- [ ] **Step 3: Implement** the two test-site routes beside the others in `ci-e2e.php` (same `$open` permission). Seed with the existing routes and helpers rather than new ones where one exists.
- [ ] **Step 4: Run** the spec, then `npx playwright test --config tests/e2e/playwright.config.js 01-public 04-accounts --trace off` to show the mode left off doesn't change them. Expected: pass.
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `test(coming-soon): end-to-end spec 56`.

### Task 6: Docs close-out and the full suite

Write `docs/developing/coming-soon.md` (what the mode does, who is let in, what stays open and why, the handler-link backstop, the page-drawn link checks and their page kinds, the sign-in landing, how to test it with `ci-e2e/v1/soon`, and that Phase 2 adds the REST gate), add its row to the table in `docs/developing.md`, add the Features row to `.claude/project.md` (Ruling 10), and add a line about Coming Soon mode to the Accounts settings wherever `docs/` describes those settings (grep `On for everyone`). Then call the Skill tool with `living-docs` once, and again at most 3 times, committing the files each run hands back before the next. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`. The full suite runs in CI (`e2e (passed)`), so verify runs the feature and smoke specs locally.
