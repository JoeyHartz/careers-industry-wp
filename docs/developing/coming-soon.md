# Coming Soon mode

`careers-industry-core/inc/coming-soon.php`, loaded after the accounts files. Program: `docs/superpowers/specs/2026-12-16-coming-soon-mode-design.md`. Phase 1 is the page gate; phase 2 is the data gate (below).

- **The setting:** `cic_acct['soon']`, int 0 or 1, default 0 (`CIC_ACCT_DEFAULTS` in `accounts/core.php`; the `cic_acct` sanitize callback in `accounts/admin.php` keeps it as `empty( $v['soon'] ) ? 0 : 1`). Settings › Accounts › **Coming soon**, the row after **Accounts**, drawn by `cic_accounts_settings()`. `cic_soon_on()` reads it (`cic_soon_is_on( cic_acct_opts() )`). It is not the **Accounts: On for everyone** switch (`live`, Preview mode), which only hides sign-in, the account page and sign-up buttons from visitors; the two are independent.
- **Who is let in:** `cic_soon_lets_in( $user )` (a `WP_User`, an id, or null/0, which is never let in): `cic_soon_admits( cic_user_status( $u ), user_can( $u, 'edit_posts' ) )`, that is `approved` (Administrators always are) or `edit_posts`. Editors read as `pending` in `cic_user_status()`, hence the second test. `edit_posts` also covers WordPress's Author and Contributor roles, which the setting's words don't name (code note `coming-soon-edit-posts-lets-in-authors`).
- **The gate:** `cic_soon_gate()` on `template_redirect` at priority 0, before old Event addresses (priority 1, `events/routes.php`) and an Event's `?ics=1` (priority 2, `events/calendar.php`). With the mode off, or for someone let in, it returns at once. Otherwise, in order, it lets through: `is_robots()` and `is_favicon()`; a snapshot capture (`ci_snapshot_request()`: an Editor starts it, but the page is drawn signed out); handler links (below); a Published page whose id is `ci_pages` `signin` or `join`, or `cic_policy_pages` `privacy` or `terms`; a signed-in person's own account page (`ci_pages['account']`); a page-drawn link that checks out (`cic_soon_link_ok()`, then `cic_no_store()`). The open pages and the account page count only with an empty `ci_rev` query var, so a Review Event drawn on one of them (`/sign-in/?ci_rev=…`) is gated, and only when the query asks for no other content (`cic_soon_other_query( $_GET )`: none of `p`, `page_id`, `name`, `pagename`, `post_type`, `attachment`, `attachment_id`, `subpost`, `subpost_id`, `author` or `author_name`, with any value). WordPress keeps the open page as the queried object for `/sign-in/?p=7`, and `redirect_canonical` would then 301 to post 7's address, so page addresses could be walked by id. Everything else gets `cic_soon_render()`.
- **What the pages let through carry:** `ci_front_data()` (`careers-industry/inc/setup.php`) builds every page's `window.CI` with the site's data: the Expo's details, Exhibitors and program people (`expo`), the site data (`site`), Events (`events`, `calendar`, `revs`), the main menu (`palPages`), the advising backup link (`advisingBackup`) and more. While the mode is on, `cic_soon_front_data()` (on `ci_front_data` at 100, after the snapshot filter at 99) trims it for someone not let in to `cic_soon_front_keys()`: `routes`, `rest`, `home`, `nonce`, `page`, `acct`, `me`, `view`, `version`, `text` and `blocks`. That is what `account.js` and `site.js` read to draw Sign In, Create an Account, the policy pages and the account page: the page addresses and REST base, the signed-in account's REST nonce and `CI.me`, the account settings (`CI.acct`: sign-in addresses, password rules, programs), the page's title, view and blocks, and the edited wording. Without `expo`, the account page's My Expo card stays hidden (`expoOver()`). A private link that checks out (`cic_soon_link_ok()`) keeps its page's full data, since the page needs it; the mode off, or someone let in, gets it unchanged.
- **What stays open, and why:** anything that never reaches `template_redirect`: `wp-login.php` (including `?action=shibboleth`), `wp-admin`, `admin-ajax.php`, `admin-post.php` and cron. The REST API is closed by the data gate (below). The Site calendar (`/site-calendar.ics`, answered on `parse_request` in `events/calendar.php`) and staff's task feed (`relationships/task-feed.php`, `parse_request` at priority 1) are answered before the gate and stay open on purpose (the program's Decision 5): calendar apps send no sign-in, the Site calendar lists only Published Events, and the task feed is signed.
- **Handler links:** `cic_soon_handler_link( $_GET )` is true for a non-empty `cic_verify`, `cic_pemail`, `cic_empmail`, `cic_2fa_reset`, `cic_adv` or `cic_file`. The emails build these on `home_url( '/' )`, and each handler, on `template_redirect` at priority 10, checks its own token and exits. The gate lets one through only on the home page itself: the request path is the home path, and WordPress queried it as the front page, the posts page or a search (`is_search()`: advising and private-file links carry their signature in `s`, which WordPress reads as a search). `/?p=1&cic_verify=…` and `/?page_id=…` are not the home page (they would redirect to, or draw, that post), and a handler parameter on any other page gets the coming-soon page. When it lets one through, the gate adds `cic_soon_render` on `template_redirect` at `PHP_INT_MAX` as a backstop: a handler that falls through without exiting reaches it, and the person gets the coming-soon page, never the page behind.
- **Page-drawn links:** `cic_soon_link_kind( $_GET )` names the link by its parameters, in this order: `rev-survey` (`survey`, `w`, `t`), `reviewer` (`r`, `t`), `expo-survey` (`survey`, `sig`, no `w`), `rep` (`rep`, `t`), `panel` (`panel`, `do`, `sig`), `optout` (`optout`, `sig`). `cic_soon_link_ok()` reads each value with `sanitize_text_field( wp_unslash() )` (a non-string, such as `t[]=`, fails), runs that link's own check, and requires its kind of page; a missing check function fails the link:
  - `reviewer` and `rev-survey`: only on the page of the link's own Review Event. The page's Review Event is a single Event's own (`is_singular( 'ci_event' )`, then `cic_event_rev()` of that Event; an Event with none fails every link) or, on the Reviews page (`cic_rev_page()`), the live Review Event `cic_rev_requested()` finds. A Reviewer link passes only when the Reviewer's row (`cic_rev_reviewer( $rid )['event_id']`) is that Review Event's `id`, and a Session Survey link only when its Review Session (`cic_rev_session( survey )['event_id']`) is; both are compared before the token or signature is checked, so a Reviewer's link never opens another Event's page. A `ci_rev` query value alone never makes a page a Review Event page. A Reviewer link then passes `cic_rev_reviewer_can( $rid, 0, $t )`: uid 0, so the token alone is checked and nothing is claimed (`cic_rev_reviewer_can()` with a real uid calls `cic_rev_claim()`, which would tie a no-account sign-up to whoever opened the link). A signed-in person also passes when the sign-up already belongs to them (`cic_rev_reviewer( $rid )['user_id']`). `rev-survey` is `cic_rev_survey_ok( survey, w, t )`.
  - `expo-survey` (`cic_expo_survey_check()`), `rep` (`cic_expo_rep_by_token()`), `panel` (`cic_expo_invite_check()`) and `optout` (`cic_expo_optout_find()`): only on the Expo page (`cic_expo_page()`) or a page under it, the test the Expo's own no-store rule uses in `expo/reps.php`. Only the checks run: nothing is answered or saved by opening the page.
  - A public Review Event page with no link is gated, so its Reviewer sign-up form is closed while the mode is on.
- **The page:** `cic_soon_render()` sends status 200 (not 503), `Content-Type: text/html; charset=UTF-8`, `cic_no_store()` and `X-Robots-Tag: noindex, nofollow`, prints `cic_soon_page_html()` and exits. The document has `lang="en"`, a viewport and `<meta name="robots" content="noindex">`, one `h1`, no `<script>` and nothing of the page asked for: no content, snapshot or `window.CI`, so no analytics (Decision 7). It uses the theme's fonts, tokens, `site.css` (for `btn solid`) and lockup when the theme is active, each behind `function_exists()`; its own CSS is inline, classes `cs-page`, `cs-card`, `cs-logo`, `cs-body`, `cs-contact`. Two versions: signed out (Sign in) and signed in but not let in (the waiting line and Sign out to `wp_logout_url( home_url( '/' ) )`). The contact address is `cic_soon_ir_email()`: Advising's notify address, else the site's admin email. The words are the brief's, as written; `dev/checks.php` checks them.
- **The Sign in button's `to=`:** the requested address (host and `REQUEST_URI`) passed through `cic_soon_back()`, which drops the fragment and `r`, `t`, `survey`, `w`, `sig`, `rep`, `panel`, `optout`, `do`, `rs`, `rv`, `s`, `e`, `slot`, `ci_snapshot` and every `cic_*` name (each name read as PHP reads it into `$_GET`, so `t[]`, `cic.x`, `cic[x` and an encoded NUL don't slip through), then `wp_validate_redirect( …, '' )`. No `to=` from the home page with no query left. Dropping `s` means a search's words aren't carried back either.
- **Where sign-in lands while the mode is on:**
  - `wp-login.php`: a `login_redirect` filter at priority 30 in `coming-soon.php`, after the accounts one at 20 (`accounts/signin.php`). Off: unchanged. On: an Administrator keeps WordPress's choice; anyone not let in goes to `cic_account_url()`; anyone let in goes to the requested `redirect_to` (`wp_validate_redirect()`, home as the fallback), or the home page when there is none or it is a `/wp-admin` address.
  - The Sign In page (`account.js`): `CI.acct.soon` (`cic_acct_front()`) is `cic_soon_on()`. `signinTo()` returns a same-origin `?to=`, else the home page (`CI.home`) while the mode is on, else the account page as before. The NetID button carries it as `redirect_to` (`netidUrl()`). The "sign in with a site account" link (`localUrl()`) carries it as `redirect_to` only while the mode is on; off, it is `CI.acct.local` as it always was.
  - Partners' and alumni's two-step sign-in: `cic_ext_signin_done()` answers `{ ok, to }` (the account page) as before, plus `account: true` only while the mode is on and the account isn't let in. After `auth/verify` or `auth/setup/confirm`, `account.js` goes to `d.to` when `d.account`, else to `signinTo() || d.to`. So someone waiting for approval always lands on their account page, where they can set up.
  - An Administrator acting as an account that isn't let in (Act on their behalf, `accounts/actas.php`) gets the coming-soon page everywhere but that account's own page. The coming-soon page has no Switch back, since the act-as bar is printed on `wp_footer`, which it never calls: open the account page and switch back there (Switch back is handled on `init`, before the gate).
  - Not tested: NetID sign-in, since the test site has no Shibboleth. Whether Illinois Login lands an account that isn't let in on its account page depends on the Shibboleth plugin applying `login_redirect` to `redirect_to`.
- **The data gate (phase 2):** `cic_soon_rest_gate( $result, $server, $request )` on `rest_pre_dispatch` at priority 0. WordPress has authenticated the request by then, and the gate runs for `?rest_route=`, internal requests and each request of a `/batch/v1` call, and before WordPress answers `OPTIONS`. In order it returns `$result` unchanged when an earlier filter already answered, when the mode is off, and when `cic_soon_lets_in( get_current_user_id() )`. Otherwise it builds `$routes` from `$server->get_routes()` (pattern to the `methods` keys of its handlers), decides with `apply_filters( 'cic_soon_rest_rule', cic_soon_rest_rule( method, route, $routes ), $request )`, and lets the request through on `open`, or on `self` for a signed-in account. Anything else is refused: 401, `cic_coming_soon`, `This site isn’t open yet.` (typographic apostrophe), `Cache-Control: no-store`.
  - **Signed in, for REST:** what WordPress decides. A cookie without a valid `X-WP-Nonce` (or `_wpnonce`) is signed out, so a let-in account's request without the nonce is refused while the mode is on. The one front-end call that sent none, the Job board's list, now sends it (below).
  - **The decision table:** `cic_soon_rest_routes()` (PURE) is a row per route and method, key `'<METHOD> <pattern>'` with the method in capitals and the pattern exactly as the REST server holds it (`'GET /ci/v1/reviews/reviewer/(?P<rid>\d+)'`), value `open` (anyone; the route's own permission callback still applies, and each of these checks a token, a signature, a half-finished sign-in or edit rights), `self` (a signed-in account that isn't let in, besides everyone let in) or `closed` (only people let in). The route inventory below is the table.
  - **The matcher:** `cic_soon_rest_rule( $method, $path, $routes )` (PURE) takes the request method (`HEAD` counts as `GET`), the request's route (`WP_REST_Request::get_route()`) and `$routes`. It is the strictest decision (`closed`, then `self`, then `open`) among every route whose pattern matches the path as WordPress matches it (`preg_match( '@^' . $pattern . '$@i', $path )`, so case-insensitive) and has a handler for the method. A match with no row, and no match at all, are `closed`, so a difference between this matcher and WordPress's never opens a route. The gate can't call WordPress's own matcher (it is protected).
  - **Routes outside `ci/…`:** WordPress's and other plugins' namespaces have no row, so they are closed to anyone not let in: `wp/v2`, `oembed/1.0`, `batch/v1`, `wp-site-health/v1`, `wp-block-editor/v1`, `wp-abilities/v1` and the index `/`.
  - **Adding a route:** a route registered under `ci/…` starts closed. Give it a row in `cic_soon_rest_routes()` (one per method) and in the inventory below, with its decision. Until it has a row, `GET ci-e2e/v1/soon-routes` lists it as `undecided` and spec 56 fails. `dev/checks.php` also holds the table's row count and its open and self rows, so update that check with the row. `open` or `self` wants a reason a person can read in the table: the token, signature or account the route checks.
  - **The filter:** `cic_soon_rest_rule` (`$rule`, `$request`) can change the decision for a request. The test site uses it to open its own `/ci-e2e/v1/` routes. A plugin that hooks it can open any route.
  - **No-store on REST:** `cic_soon_rest_no_store()` on `rest_post_dispatch` at priority 999 sets `Cache-Control: no-store` on every REST answer while the mode is on (for everyone, including people let in), replacing a public one such as the Job board's list, so a shared cache never keeps what someone let in was given. WordPress's own no-cache headers for a signed-in request say the same, but a host can turn those off. Off: unchanged.
  - **Feeds, embeds, sitemaps and oEmbed:** `cic_soon_gate()` lets an open page or the account page through only when `! is_feed() && ! is_embed()`, so `/sign-in/feed/` and `/sign-in/embed/` get the coming-soon page. `/feed/`, `/comments/feed/` and `?feed=` already did. `add_filter( 'wp_sitemaps_enabled', … )` turns WordPress's sitemaps off for everyone while the mode is on (no `/wp-sitemap.xml`, and no `Sitemap:` line in robots.txt). `cic_soon_no_oembed_discovery()` (on `wp`) removes `wp_oembed_add_discovery_links` from `wp_head` for a viewer not let in, since those links point at the oEmbed route the data gate refuses. An Event's `?ics=1` was already gated by Phase 1; `/site-calendar.ics` stays open (Decision 5).
  - **The Job board's nonce:** `loadFeed()` in `site.js` fetches the Jobs list with `credentials: 'same-origin'` and `X-WP-Nonce: CI.nonce` only while `ACCT.soon && CI.nonce` (`CI.acct.soon`: the mode is on); otherwise `fetch( url )` exactly as before. With the mode on and no nonce, a pilot user's request counts as signed out and is refused.
  - **Not covered:** `wp-admin`, `admin-ajax.php` and `admin-post.php` stay as they are (Decision 5). The plugin and theme have no `wp_ajax_` handlers, and XML-RPC is off (`security.php`). Advising email links (`?cic_adv=`) and file links (`?cic_file=`) are PHP handlers on the home page and use no REST route.
  - **Test-site routes (`tests/e2e/mu-plugins/ci-e2e.php`):** `GET ci-e2e/v1/soon-routes` answers `{ undecided, stale }`, both sorted: `undecided` is each `'<METHOD> <pattern>'` registered under a namespace starting `ci/` with no row, `stale` each row whose route and method aren't registered. `GET ci-e2e-probe/v1/new` (permission `__return_true`, answers `{ ok: true }`) is a route with no row, in a namespace the filter doesn't open: it is refused while the mode is on and answers when it is off. The `cic_soon_rest_rule` filter opens every route under `/ci-e2e/v1/`, so the helpers work with the mode on. A request with the header `X-CI-No-Nocache` gets no WordPress no-cache headers (`rest_send_nocache_headers` at 99), as on a host that turns them off, so spec 56 sees the `Cache-Control` the site itself sends.
  - **What no longer holds from Phase 1:** the REST API is gated as above. `admin-ajax.php` still answers as it does with the mode off.

- **Tests:** `dev/checks.php` (the `coming soon` checks) runs the pure functions (`cic_soon_is_on`, `cic_soon_admits`, `cic_soon_back`, `cic_soon_handler_link`, `cic_soon_link_kind`, `cic_soon_other_query`, `cic_soon_front_keys`, `cic_soon_page_html`, `cic_soon_rest_routes`, `cic_soon_rest_rule`) and reads the source of the gate, the REST gate, the REST no-store, the render, `cic_soon_link_ok`, `cic_soon_front_data`, the `login_redirect` filter, the settings row, `cic_acct_front`, `cic_ext_signin_done` and `account.js`. End to end: `56-coming-soon`, whose `data gate` block checks signed-out refusals, the open routes, the new-route probe, the `soon-routes` test, a waiting account's `/me`, an Approved account with and without the nonce, the Job board, feeds, the sitemap and oEmbed, and the sign-in and link flows (partner and invitation sign-up, a Reviewer's link on the Reviews page and on an Event's own Review Event, a Session Survey link) with the mode on. The test site's `POST ci-e2e/v1/soon` with `{ on: 0|1 }` sets `cic_acct['soon']` and answers `{ soon }`; `POST ci-e2e/v1/soon-pending` makes or resets the account `soonpend` (`soonpend@illinois.edu`, `soonpend-e2e-Pass1!`, role `ci_pending`, `cic_status` `pending`, not set up) and answers `{ id }`. Spec 56 turns the mode off in `afterAll`, and `global-setup.js` turns it off before every run, in case a run stopped halfway. A spec that needs the site open must not rely on the mode being off by chance; one that turns it on turns it off again. Spec 56 makes an Event with its own Review Event for a Reviewer's link (a seeded Reviewer and a review for `soonpend`) and deletes it for good in `afterAll` (cancel, trash, then the Trash's delete screen). Spec 56 leaves a withdrawn Reviewer on Portfolio Review Night and replaces the current Expo (`expo-seed`), so it runs last in its shard (shard 6, by name order).

## Route inventory

Every route and method under `ci/v1` on the test site (plugin and theme), as `cic_soon_rest_routes()` holds it, in its order (`dev/checks.php` checks the order, the 132 rows and the 33 open or self ones). `open`: anyone (the route's own permission callback still applies). `self`: a signed-in account that isn't let in, besides everyone let in. `closed`: only people let in.

| Method | Route | Decision | Why |
| --- | --- | --- | --- |
| GET | `/ci/v1` | closed | The namespace index: lists every route |
| GET | `/ci/v1/jobs` | closed | The site's public data |
| GET | `/ci/v1/events` | closed | The site's public data |
| GET | `/ci/v1/advising` | closed | The site's public data |
| POST | `/ci/v1/advising/request` | closed | A form on a gated page (advising, contact, Event sign-up) |
| POST | `/ci/v1/inquiry` | closed | A form on a gated page (advising, contact, Event sign-up) |
| POST | `/ci/v1/auth/join` | open | Sign-in and sign-up (Decision 3) |
| POST | `/ci/v1/auth/resend` | open | Sign-in and sign-up (Decision 3) |
| POST | `/ci/v1/auth/signin` | open | Sign-in and sign-up (Decision 3) |
| POST | `/ci/v1/auth/verify` | open | Sign-in and sign-up (Decision 3) |
| POST | `/ci/v1/auth/email-code` | open | Sign-in and sign-up (Decision 3) |
| POST | `/ci/v1/auth/setup` | open | Sign-in and sign-up (Decision 3) |
| POST | `/ci/v1/auth/setup/confirm` | open | Sign-in and sign-up (Decision 3) |
| POST | `/ci/v1/auth/lost-2fa` | open | Sign-in and sign-up (Decision 3) |
| POST | `/ci/v1/auth/forgot` | open | Sign-in and sign-up (Decision 3) |
| POST | `/ci/v1/auth/reset` | open | Sign-in and sign-up (Decision 3) |
| POST | `/ci/v1/me/password` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/2fa` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/emp-request` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/org` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/org/logo` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/org/listing` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/invite` | closed | An Approved account's own tools |
| GET | `/ci/v1/auth/invite` | open | Sign-in and sign-up (Decision 3) |
| POST | `/ci/v1/me/jobs` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/jobs/close` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/proposals` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/proposals/withdraw` | closed | An Approved account's own tools |
| POST | `/ci/v1/directory/terms` | closed | The student directory: partners and staff |
| GET | `/ci/v1/directory` | closed | The student directory: partners and staff |
| GET | `/ci/v1/directory/(?P<id>\d+)` | closed | The student directory: partners and staff |
| POST | `/ci/v1/me/career-interests` | self | The account page asks a new student for career interests |
| POST | `/ci/v1/me/photo` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/public` | closed | An Approved account's own tools |
| GET | `/ci/v1/me` | self | The account page reads its own account (Decision 3) |
| POST | `/ci/v1/me/onboard` | self | A new NetID account sets up on its account page (Decision 1) |
| POST | `/ci/v1/me/site-tour` | self | The account page and the Site tour record the tour |
| POST | `/ci/v1/me/agree` | self | The account page asks to agree to the privacy notice and terms |
| POST | `/ci/v1/me/profile` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/file` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/file/remove` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/share` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/saved` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/apps` | closed | An Approved account's own tools |
| POST | `/ci/v1/signups` | closed | A form on a gated page (advising, contact, Event sign-up) |
| POST | `/ci/v1/me/delete` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/advising/cancel` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/advising/move` | closed | An Approved account's own tools |
| POST | `/ci/v1/me/inquiry/followup` | closed | An Approved account's own tools |
| GET | `/ci/v1/me/admin` | closed | The Administrator's account page |
| GET | `/ci/v1/rel/index` | closed | Relationships: staff only |
| GET | `/ci/v1/rel/org/(?P<id>\d+)` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/org/(?P<id>\d+)` | closed | Relationships: staff only |
| GET | `/ci/v1/rel/contact/(?P<id>\d+)` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/contact/(?P<id>\d+)` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/contacts` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/touchpoints` | closed | Relationships: staff only |
| DELETE | `/ci/v1/rel/touchpoints/(?P<id>\d+)` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/notes` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/notes/(?P<id>\d+)` | closed | Relationships: staff only |
| DELETE | `/ci/v1/rel/notes/(?P<id>\d+)` | closed | Relationships: staff only |
| GET | `/ci/v1/rel/tasks` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/tasks` | closed | Relationships: staff only |
| GET | `/ci/v1/rel/tasks/feed` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/tasks/feed` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/tasks/(?P<id>\d+)` | closed | Relationships: staff only |
| DELETE | `/ci/v1/rel/tasks/(?P<id>\d+)` | closed | Relationships: staff only |
| GET | `/ci/v1/rel/templates` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/templates` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/templates/(?P<id>\d+)` | closed | Relationships: staff only |
| DELETE | `/ci/v1/rel/templates/(?P<id>\d+)` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/templates/(?P<id>\d+)/apply` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/plans` | closed | Relationships: staff only |
| GET | `/ci/v1/rel/export` | closed | Relationships: staff only |
| GET | `/ci/v1/rel/saved` | closed | Relationships: staff only |
| GET | `/ci/v1/rel/saved/export` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/saved/prospect` | closed | Relationships: staff only |
| GET | `/ci/v1/rel/knowledge` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/knowledge` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/knowledge/(?P<id>\d+)` | closed | Relationships: staff only |
| DELETE | `/ci/v1/rel/knowledge/(?P<id>\d+)` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/import/preview` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/import` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/bulk` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/untrash` | closed | Relationships: staff only |
| GET | `/ci/v1/rel/people` | closed | Relationships: staff only |
| POST | `/ci/v1/rel/people/(?P<key>[a-z0-9-]+)` | closed | Relationships: staff only |
| POST | `/ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers` | closed | Public Reviewer sign-up (Decision 5) |
| GET | `/ci/v1/reviews/survey/(?P<sid>\d+)` | open | Session Survey link: its signature (`cic_rev_survey_ok`) |
| POST | `/ci/v1/reviews/survey/(?P<sid>\d+)` | open | Session Survey link: its signature (`cic_rev_survey_ok`) |
| GET | `/ci/v1/reviews/(?P<slug>[a-z0-9-]+)` | closed | A Review Event's details; the Reviewer link reads `reviews/reviewer` instead |
| GET | `/ci/v1/reviews/reviewer/(?P<rid>\d+)` | open | Reviewer link: the token or the sign-up's owner (`cic_rev_rest_can`) |
| PATCH | `/ci/v1/reviews/reviewer/(?P<rid>\d+)` | open | Reviewer link: the token or the sign-up's owner (`cic_rev_rest_can`) |
| DELETE | `/ci/v1/reviews/reviewer/(?P<rid>\d+)` | open | Reviewer link: the token or the sign-up's owner (`cic_rev_rest_can`) |
| POST | `/ci/v1/reviews/reviewer/(?P<rid>\d+)/copy` | open | Reviewer link: the token or the sign-up's owner (`cic_rev_rest_can`) |
| POST | `/ci/v1/reviews/(?P<id>[a-f0-9]{32})/book` | closed | Booking and Review Sessions: a signed-in student or staff |
| POST | `/ci/v1/reviews/(?P<id>[a-f0-9]{32})/waitlist` | closed | Booking and Review Sessions: a signed-in student or staff |
| DELETE | `/ci/v1/reviews/(?P<id>[a-f0-9]{32})/waitlist` | closed | Booking and Review Sessions: a signed-in student or staff |
| PATCH | `/ci/v1/reviews/session/(?P<sid>\d+)` | closed | Booking and Review Sessions: a signed-in student or staff |
| DELETE | `/ci/v1/reviews/session/(?P<sid>\d+)` | open | Reviewer link cancels a review: the token, the owner or staff (`cic_rev_rest_session_can`) |
| POST | `/ci/v1/reviews/reviewer/(?P<rid>\d+)/terms` | open | Reviewer link: the token or the sign-up's owner (`cic_rev_rest_can`) |
| GET | `/ci/v1/reviews/session/(?P<sid>\d+)/portfolio` | open | A Reviewer without an account opens the portfolio: the token |
| GET | `/ci/v1/expo/rep` | open | Expo Representative link: its token |
| GET | `/ci/v1/expo` | closed | The site's public data |
| GET | `/ci/v1/expo/me` | closed | Expo: a signed-in account's own Expo data |
| GET | `/ci/v1/expo/attendees` | closed | Expo: a signed-in account's own Expo data |
| POST | `/ci/v1/expo/registration` | closed | Expo: a signed-in account's own Expo data |
| PATCH | `/ci/v1/expo/registration` | closed | Expo: a signed-in account's own Expo data |
| POST | `/ci/v1/expo/registration/withdraw` | closed | Expo: a signed-in account's own Expo data |
| POST | `/ci/v1/expo/attend` | closed | Expo: a signed-in account's own Expo data |
| DELETE | `/ci/v1/expo/attend` | closed | Expo: a signed-in account's own Expo data |
| POST | `/ci/v1/expo/registration/logo` | closed | Expo: a signed-in account's own Expo data |
| GET | `/ci/v1/expo/pitches` | closed | Expo: a signed-in account's own Expo data |
| POST | `/ci/v1/expo/pitches` | closed | Expo: a signed-in account's own Expo data |
| PATCH | `/ci/v1/expo/pitches/(?P<id>\d+)` | closed | Expo: a signed-in account's own Expo data |
| POST | `/ci/v1/expo/pitches/(?P<id>\d+)/withdraw` | closed | Expo: a signed-in account's own Expo data |
| GET | `/ci/v1/expo/my` | closed | Expo: a signed-in account's own Expo data |
| GET | `/ci/v1/expo/my.ics` | closed | Expo: a signed-in account's own Expo data |
| GET | `/ci/v1/expo/program-times` | closed | Expo: a signed-in account's own Expo data |
| POST | `/ci/v1/expo/choose` | closed | Expo: a signed-in account's own Expo data |
| DELETE | `/ci/v1/expo/choose` | closed | Expo: a signed-in account's own Expo data |
| GET | `/ci/v1/expo/panel` | open | Panelist invitation link: its signature |
| POST | `/ci/v1/expo/panel` | open | Panelist invitation link: its signature |
| GET | `/ci/v1/expo/survey` | open | Expo survey link: its signature |
| POST | `/ci/v1/expo/survey` | open | Expo survey link: its signature |
| GET | `/ci/v1/expo/optout` | open | Expo opt-out link and one-click unsubscribe: its signature |
| POST | `/ci/v1/expo/optout` | open | Expo opt-out link and one-click unsubscribe: its signature |
| POST | `/ci/v1/me/expo-invites` | closed | Expo: a signed-in account's own Expo data |
| GET | `/ci/v1/expo/survey/ratings` | closed | Expo: a signed-in account's own Expo data |
| POST | `/ci/v1/expo/panel/mine` | closed | Expo: a signed-in account's own Expo data |
| GET | `/ci/v1/guide-history/(?P<id>\d+)` | closed | Guide history: Administrators |
| POST | `/ci/v1/snapshot` | open | Snapshot capture; its permission callback needs edit rights on the page |

Outside `ci/…`: WordPress's own namespaces (`wp/v2`, `oembed/1.0`, `batch/v1`, `wp-site-health/v1`, `wp-block-editor/v1`, `wp-abilities/v1`, the index `/`) have no row and so are closed to anyone not let in. Outside REST: the Site calendar (`/site-calendar.ics`, `parse_request`) and the task feed (`relationships/task-feed.php`, `parse_request` priority 1) answer before any gate; advising links (`?cic_adv=`), file links (`?cic_file=`) and the other handler links are PHP handlers on the home page that Phase 1 already lets through.
