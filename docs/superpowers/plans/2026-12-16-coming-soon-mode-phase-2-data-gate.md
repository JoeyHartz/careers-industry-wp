# Coming Soon mode phase 2: The data gate

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** While Coming Soon mode is on, signed-out visitors and accounts that aren't let in get none of the site's data: REST answers them 401 `cic_coming_soon` except the routes sign-in, sign-up, snapshot capture, a waiting account's own account page and the one-person email links need, and WordPress's own feeds, sitemap and oEmbed are closed to them. The Site calendar and the task feed still answer.

**Architecture:**
- All new code goes in `careers-industry-core/inc/coming-soon.php`, beside Phase 1's page gate (`cic_soon_gate()`), reusing `cic_soon_on()` and `cic_soon_lets_in()`.
- One decision table, `cic_soon_rest_routes()`, names every route and method of the `ci/v1` namespace (plugin and theme) as `open`, `self` or `closed`. A pure matcher, `cic_soon_rest_rule()`, turns a request's method and path into a decision against the routes the REST server has registered.
- The REST gate, `cic_soon_rest_gate()`, is a `rest_pre_dispatch` filter at priority 0: it runs after WordPress has authenticated the request (cookie and nonce), for `/wp-json/…`, `?rest_route=…`, internal `rest_do_request()` calls and each sub-request of `/batch/v1` (WordPress 7.2 applies the filter to each), and before `rest_handle_options_request` (priority 10).
- WordPress's own outputs: feeds and embeds already pass through `template_redirect`, where Phase 1's gate sends the coming-soon page; Task 2 makes the gate treat a feed or embed of an open page as gated too, turns sitemaps off while the mode is on, and drops oEmbed discovery links for anyone not let in.
- The test site (`tests/e2e/mu-plugins/ci-e2e.php`) opens its own `ci-e2e/v1` routes through the filter `cic_soon_rest_rule`, lists routes without a decision, and registers a probe route nobody decided on.

**Tech stack:** PHP 8.0–8.3 on WordPress 6.6+ (the test site runs the newest, 7.2 today); JavaScript in the theme; `php dev/checks.php` for pure functions; Playwright end to end (`tests/e2e/specs/56-coming-soon.spec.js`).

**Test seams:** HTTP from outside (Playwright `request` without cookies, and with an account's cookies and REST nonce), the pure functions `cic_soon_rest_routes()` and `cic_soon_rest_rule()` in `dev/checks.php`, and the test-site route `GET ci-e2e/v1/soon-routes`.

**Safe because:** with the mode off `cic_soon_rest_gate()` returns its input unchanged before anything else, and for anyone let in it does the same, so only people Phase 1 already shows the coming-soon page are refused. Callers searched up to: every `register_rest_route` in `careers-industry/` and `careers-industry-core/` (106 calls, 128 route-and-method pairs plus the namespace index on the test site, checked: live `rest_get_server()->get_routes()` on the e2e site), every front-end `fetch(` of a REST address (checked: `grep -rn "fetch(" careers-industry/assets/js careers-industry-core/assets`; all send `X-WP-Nonce` except the Job board's `get(REST + 'jobs')` at `careers-industry/assets/js/site.js:147`), no `wp_ajax_nopriv_` handlers (checked: `grep -rn wp_ajax_ careers-industry careers-industry-core` finds none), XML-RPC already off (`careers-industry-core/inc/security.php:37`).

**Spec:** docs/superpowers/specs/2026-12-16-coming-soon-mode-design.md, phase 2, and Global constraints. Progress log: docs/superpowers/specs/2026-12-16-coming-soon-mode-progress.md (read phase 1's "For the next phase").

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
  - In `careers-industry-core/inc/coming-soon.php`: `cic_soon_rest_routes(): array` (PURE), `cic_soon_rest_rule( string $method, string $path, array $routes ): string` (PURE), `cic_soon_rest_gate( $result, $server, $request )` hooked `add_filter( 'rest_pre_dispatch', 'cic_soon_rest_gate', 0, 3 )`, the filter `cic_soon_rest_rule` (`apply_filters( 'cic_soon_rest_rule', $rule, $request )`), and in Task 2 `add_filter( 'wp_sitemaps_enabled', … )`.
  - Error code `cic_coming_soon`, status 401.
  - Test site: `GET ci-e2e/v1/soon-routes`, the probe route `GET ci-e2e-probe/v1/new` (namespace `ci-e2e-probe/v1`, not opened by the test site's filter).
  - Tests go in `tests/e2e/specs/56-coming-soon.spec.js`, in a `test.describe('data gate', …)` block after Phase 1's tests (the file is serial).
- **Data shapes.**
  - `cic_soon_rest_routes()`: `array<string, string>`, key `'<METHOD> <route pattern>'` with the method in capitals and the pattern exactly as the REST server holds it (e.g. `'GET /ci/v1/reviews/reviewer/(?P<rid>\d+)'`), value `'open'`, `'self'` or `'closed'`. It holds every row of the inventory below and nothing else.
  - `cic_soon_rest_rule( $method, $path, $routes )`: `$method` is the request method (`HEAD` counts as `GET`); `$path` is `WP_REST_Request::get_route()` (e.g. `/ci/v1/me`); `$routes` is `array<string pattern, string[] methods>` (built from `$server->get_routes()`: each route's handlers' `methods` keys). Returns the strictest decision (`closed` > `self` > `open`) among every route whose pattern matches the path as WordPress matches it (`preg_match( '@^' . $pattern . '$@i', $path )`) and that has a handler for the method. A match with no row in `cic_soon_rest_routes()`, and no match at all, count as `closed`.
  - The refusal body is WordPress's error shape: `{ "code": "cic_coming_soon", "message": "This site isn’t open yet.", "data": { "status": 401 } }`, with the header `Cache-Control: no-store`.
  - `GET ci-e2e/v1/soon-routes` answers `{ "undecided": string[], "stale": string[] }`: `undecided` = every `'<METHOD> <pattern>'` registered under a namespace starting `ci/` (pattern starting `/ci/`) with no row in `cic_soon_rest_routes()`; `stale` = rows whose route and method aren't registered. Both sorted. `[]` when none.
- **Wording.** The refusal message: `This site isn’t open yet.` (typographic apostrophe, as the site's other REST messages, e.g. `This link doesn’t work.`). No other new words a visitor reads.
- **The rules.**
  1. Mode off: the gate returns `$result` unchanged. Someone let in (`cic_soon_lets_in( get_current_user_id() )`): unchanged. `$result` already not empty (an earlier filter answered): unchanged.
  2. Otherwise the decision is `apply_filters( 'cic_soon_rest_rule', cic_soon_rest_rule( $request->get_method(), $request->get_route(), <routes> ), $request )`. `open`: unchanged, for everyone. `self`: unchanged for a signed-in account (`is_user_logged_in()`), refused for no one signed in. `closed` or anything else: refused.
  3. "Signed in" for REST is what WordPress decides: a cookie without a valid `X-WP-Nonce` (or `_wpnonce`) counts as signed out. So a let-in account's request without the nonce is refused while the mode is on; the front end's one such call (the Job board's list) sends the nonce while the mode is on (Task 1).
  4. Every `register_rest_route` added later under `ci/…` starts closed and makes the `soon-routes` test fail until it has a row.

### Route inventory

Every route and method under `ci/v1` on the test site (plugin and theme), as `cic_soon_rest_routes()` must hold it. `open`: anyone (the route's own permission callback still applies, and each of these checks a token, a signature, a half-finished sign-in or edit rights). `self`: a signed-in account that isn't let in (Decision 3), besides everyone let in. `closed`: only people let in.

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

## Rulings (to go in the progress log)

1. Ruling: the gate is `rest_pre_dispatch` at priority 0 — it runs after WordPress authenticates the request, for `?rest_route=`, internal requests and each `/batch/v1` sub-request (WordPress 7.2), and before the OPTIONS handler — a plugin answering at a negative priority would go around it.
2. Ruling: the decision is the strictest among every registered route and method the path matches, and closed when none matches or a match has no row — the gate can't call WordPress's own (protected) matcher, and erring closed means a difference in matching never opens a route — none.
3. Ruling: three decisions, `open`, `self` (a signed-in account that isn't let in, Decision 3) and `closed`; anyone let in skips the gate — Decision 1 — none.
4. Ruling: the "no decision" test covers namespaces starting `ci/`; WordPress's and other plugins' namespaces have no row and stay closed — the test site runs the newest WordPress, whose namespaces change between versions — a new route of our own in another namespace is closed without a test reminding anyone.
5. Ruling: the advising routes stay closed — advising email links (`?cic_adv=`) and file links (`?cic_file=`) are PHP handlers on the home page, which use no REST route — none.
6. Ruling: `GET reviews/{slug}` is closed to anyone not let in — it's a Review Event's details; a Reviewer's link reads `reviews/reviewer/{rid}` with the token, and review-event.js draws the sign-up from that answer alone — a signed-in Reviewer who isn't let in sees only their own sign-up, not the page's other details.
7. Ruling: the refusal reads `This site isn’t open yet.` with a typographic apostrophe — the site's other REST messages and Phase 1's page use ’ — none.
8. Ruling: the test site opens its own `ci-e2e/v1` routes through the filter `cic_soon_rest_rule` — Phase 1's "For the next phase" — the filter could open any route to a plugin that uses it.
9. Ruling: Phase 2's tests extend `56-coming-soon.spec.js` — it stays the feature's one spec and runs last in shard 6, after the specs it disturbs — shard 6 gets about a minute longer.
10. Ruling: the Job board's list sends the REST nonce only while the mode is on — without it a pilot user's request counts as signed out and is refused; with the mode off nothing changes (Global constraint 1) — none.
11. Ruling: sitemaps are off for everyone while the mode is on, and a feed or embed of an open page gets the coming-soon page — nothing should list or embed the site's pages while it's closed; a pilot user doesn't need them — none.
12. Ruling: `wp-admin`, `admin-ajax.php` and `admin-post.php` stay as they are — Decision 5; the plugin and theme have no `wp_ajax_` handlers, and XML-RPC is off (`security.php:37`) — none.

## Review Focus

1. **A path that several patterns could match, or written oddly:** `/CI/V1/ME` (case), `/ci/v1/me/` (trailing slash: WordPress trims it before `get_route()`), `?rest_route=/ci/v1/events`, `/batch/v1` carrying an open and a closed request, `HEAD`, `OPTIONS`, `_method=GET` on a POST. Each gets the strictest decision; the batch and OPTIONS are refused. Tests in Task 1 (`dev/checks.php` for the matcher, end to end for the rest).
2. **A let-in account's request without the nonce** (cookie only) counts as signed out and is refused; the Job board still lists jobs for an Approved student while the mode is on. Tests in Task 1.
3. **A signed-in account that isn't let in:** `GET /me` and `POST /me/onboard` work; `GET /events`, `POST /me/profile`, `GET /wp/v2/pages` are refused 401 `cic_coming_soon`. Tests in Task 1.
4. **An open link route without its token or with a bad one** answers its own refusal and none of the data (`/expo/survey` without `sig`, `/reviews/reviewer/{rid}` with a wrong `t`). Tests in Task 1.
5. **Feeds, embeds and the sitemap of an open page:** `/sign-in/feed/`, `/sign-in/embed/`, `/comments/feed/`, `/wp-sitemap.xml`, `robots.txt`'s `Sitemap:` line. Tests in Task 2.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/coming-soon.php | Modify | The decision table, the matcher, the REST gate (Task 1); feeds, embeds, sitemaps, oEmbed discovery (Task 2) |
| careers-industry/assets/js/site.js (+ minified by `bash tools/build-assets.sh`) | Modify | The Job board's list sends the nonce while the mode is on (Task 1) |
| dev/checks.php | Modify | Pure checks for `cic_soon_rest_routes()` and `cic_soon_rest_rule()`; source checks for the hooks |
| tests/e2e/mu-plugins/ci-e2e.php | Modify | Open `ci-e2e/v1`; `soon-routes`; the probe route |
| tests/e2e/specs/56-coming-soon.spec.js | Modify | The data gate's tests (Tasks 1–3) |
| docs/developing/coming-soon.md and the living docs | Modify | Task 4 |

## Parallel groups

None: tasks run in order (each edits `coming-soon.php` or spec 56).

---

### Task 1: The REST gate

**Model:** strongest, because it's the security boundary for every route.

**Files:**
- Modify: `careers-industry-core/inc/coming-soon.php`, `careers-industry/assets/js/site.js` (and its minified copy through `bash tools/build-assets.sh`), `tests/e2e/mu-plugins/ci-e2e.php`
- Test: `dev/checks.php`, `tests/e2e/specs/56-coming-soon.spec.js`

**Interfaces:**
- Consumes: `cic_soon_on(): bool`, `cic_soon_lets_in( $user ): bool` (coming-soon.php:21, :34); `CI.acct.soon` in the front data (careers-industry-core/inc/accounts/signin.php:225, already there); spec 56's helpers `soon()`, `E2E`, `PEND`, `REV`, `SURVEY`, `PEND_ID` and `beforeAll` seeding (56-coming-soon.spec.js:19–138); `restNonce`, `login` from `tests/e2e/helpers.js`.
- Produces: `cic_soon_rest_routes()`, `cic_soon_rest_rule()`, `cic_soon_rest_gate()`, the filter `cic_soon_rest_rule`, `GET ci-e2e/v1/soon-routes`, `GET ci-e2e-probe/v1/new`, exactly as in Global Constraints.

- [ ] **Step 1: Failing checks.**
  - `dev/checks.php` (a `coming soon: REST` group, beside Phase 1's `coming soon` checks): `cic_soon_rest_routes()` has exactly the inventory's 129 rows, each value one of `open|self|closed`, and the 32 open-or-self rows the inventory lists. `cic_soon_rest_rule()` with a small `$routes` fixture: `GET /ci/v1/me` → `self`; `POST /ci/v1/me/profile` → `closed`; `POST /ci/v1/auth/signin` → `open`; `HEAD /ci/v1/expo/rep` → `open` (HEAD as GET); `GET /CI/V1/AUTH/INVITE` → `open` (case-insensitive like WordPress); `GET /ci/v1/reviews/reviewer/12` → `open`; `PATCH /ci/v1/reviews/session/3` → `closed` while `DELETE` of it → `open`; `GET /ci/v1/nope` → `closed` (no match); `GET /wp/v2/pages` → `closed` (no row); `OPTIONS /ci/v1/me` → `closed` (no handler for the method); a fixture where one path matches an `open` pattern and a second pattern with no row → `closed` (strictest wins). Source checks: `add_filter( 'rest_pre_dispatch', 'cic_soon_rest_gate', 0, 3 )` is in the file, and the gate body tests `cic_soon_on()` and `cic_soon_lets_in(` before anything else.
  - Spec 56, `test.describe('data gate', …)` (mode on in a `beforeAll`, off in `afterAll` and the file's own `afterAll` already turns it off):
    - signed out (`request` with no cookies): `GET /wp-json/ci/v1/events`, `/wp-json/ci/v1/jobs`, `/wp-json/wp/v2/pages`, `/wp-json/`, `/wp-json/ci/v1`, `/?rest_route=/ci/v1/events`, `/wp-json/oembed/1.0/embed?url=<home>`, `OPTIONS /wp-json/ci/v1/me`, and `POST /wp-json/batch/v1` with one `/ci/v1/auth/invite` and one `/ci/v1/events` request: each 401, JSON `{ code: 'cic_coming_soon', message: 'This site isn’t open yet.' }`, `cache-control` contains `no-store`, and the body has none of the Event's title (`EV.title`).
    - signed out, open routes still answer as themselves: `POST /wp-json/ci/v1/auth/signin` with a wrong password is not 401 `cic_coming_soon` (its own 4xx); `GET /wp-json/ci/v1/expo/survey?survey=<SURVEY.id>&sig=<SURVEY.sig>` is 200; the same with `sig=bad` is its own error, not 200; `GET /wp-json/ci/v1/reviews/reviewer/<REV.r>?t=<REV.t>` is 200 and with a wrong `t` is 401 with code `cic_rev_forbidden`.
    - a new route starts closed: `GET /wp-json/ci-e2e-probe/v1/new` is 401 `cic_coming_soon` with the mode on, and 200 with the mode off.
    - every route has a decision: `GET ci-e2e/v1/soon-routes` answers `{ undecided: [], stale: [] }`.
    - the waiting account (`PEND`, signed in through wp-login.php in a fresh context, then `restNonce`): `GET /wp-json/ci/v1/me` with the nonce is 200; `GET /wp-json/ci/v1/events` and `POST /wp-json/ci/v1/me/profile` with the nonce are 401 `cic_coming_soon`.
    - an Approved student (`login(page, 'student')`): `GET /wp-json/ci/v1/events` with the nonce is 200; the same request without the nonce is 401 `cic_coming_soon`; on `/jobs/` the Job board draws at least one job card (no error state), i.e. the list loaded through the nonce.
    - mode off: `GET /wp-json/ci/v1/events` signed out is 200 again.
- [ ] **Step 2: Run** `php dev/checks.php` and `npx playwright test --config tests/e2e/playwright.config.js 56-coming-soon --trace off`. Expected: the new checks fail because the gate and the table don't exist.
- [ ] **Step 3: Implement.**
  - The table: copy the inventory's rows into `cic_soon_rest_routes()` in its order, each with a short trailing comment only where the reason isn't obvious from the route. Patterns are PHP single-quoted strings exactly as registered (e.g. `'GET /ci/v1/directory/(?P<id>\d+)'`).
  - The matcher builds nothing itself: the gate turns `$server->get_routes()` into `$routes` (pattern → the `methods` keys of each handler) and passes it in. Match as WordPress does: `preg_match( '@^' . $pattern . '$@i', $path )`.
  - The gate, in this order: `! empty( $result )` → return it; `! cic_soon_on()` → return; `cic_soon_lets_in( get_current_user_id() )` → return; decide (rule 2); refuse with `rest_convert_error_to_response( new WP_Error( 'cic_coming_soon', 'This site isn’t open yet.', [ 'status' => 401 ] ) )` plus `->header( 'Cache-Control', 'no-store' )`.
  - The test site: `add_filter( 'cic_soon_rest_rule', fn( $rule, $req ) => 0 === strpos( $req->get_route(), '/ci-e2e/v1/' ) ? 'open' : $rule, 10, 2 )` and register `ci-e2e-probe/v1/new` (GET, `__return_true`, answers `{ ok: true }`) and `ci-e2e/v1/soon-routes` (Data shapes). Follow the file's existing `register_rest_route( 'ci-e2e/v1', … )` pattern (`tests/e2e/mu-plugins/ci-e2e.php:3264`, the `soon` route).
  - site.js: in the Job board's loader (`careers-industry/assets/js/site.js:147`, `var get = function (u) { return fetch(u)… }`), pass `{ credentials: 'same-origin', headers: { 'X-WP-Nonce': CI.nonce } }` only when `ACCT.soon && CI.nonce` (`ACCT` is `CI.acct || {}`, site.js:231); otherwise call `fetch(u)` exactly as now. Then `bash tools/build-assets.sh`.
  - Don't touch the page gate in this task.
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l careers-industry-core/inc/coming-soon.php`, `vendor/bin/phpcs careers-industry-core/inc/coming-soon.php tests/e2e/mu-plugins/ci-e2e.php`, `node --check careers-industry/assets/js/site.js`, `bash tools/build-assets.sh`, then spec 56 and `08-security` and `01-public` (mode off unchanged). Expected: pass.
- [ ] **Step 5: Docs.** none (Task 4).
- [ ] **Step 6: Commit** `feat(coming-soon): the REST gate`.

### Task 2: WordPress's feeds, embeds, sitemap and oEmbed

**Model:** mid-tier, because it follows Phase 1's gate.

**Files:**
- Modify: `careers-industry-core/inc/coming-soon.php`
- Test: `dev/checks.php`, `tests/e2e/specs/56-coming-soon.spec.js`

**Interfaces:**
- Consumes: `cic_soon_gate()` (coming-soon.php:358) and its `$page` test (:384); `cic_soon_on()`, `cic_soon_lets_in()`; spec 56's `isSoonResponse()`, `EV`.
- Produces: the changed gate; `add_filter( 'wp_sitemaps_enabled', … )`; the oEmbed discovery removal.

- [ ] **Step 1: Failing checks.** Spec 56, in the data gate block, mode on, signed out: `/feed/`, `/comments/feed/`, `/?feed=rss2`, `/sign-in/feed/`, `/sign-in/embed/`, `/wp-sitemap.xml` and the test Event's `?ics=1` (`EV.url + '?ics=1'`) each pass `isSoonResponse()` and contain neither `<rss`, `<feed`, `<urlset`, `<sitemapindex` nor `BEGIN:VCALENDAR`; `/robots.txt` has no `Sitemap:` line; `/sign-in/`'s HTML has no `application/json+oembed` link; `/site-calendar.ics` is 200 with `BEGIN:VCALENDAR`. Mode off: `/feed/` answers XML (`<rss`), `/wp-sitemap.xml` answers XML, `/sign-in/embed/` is not the coming-soon page.
- [ ] **Step 2: Run** spec 56. Expected: `/sign-in/feed/`, `/sign-in/embed/`, the robots line and the oEmbed link fail (the others may already pass through Phase 1's gate; keep them as guards).
- [ ] **Step 3: Implement.**
  - In `cic_soon_gate()`, an open page or the account page counts only when `! is_feed() && ! is_embed()` (add both to the `$page` test); update its doc comment.
  - `add_filter( 'wp_sitemaps_enabled', fn( $on ) => cic_soon_on() ? false : $on )`. Sitemaps are off for everyone while the mode is on (Ruling 11).
  - oEmbed discovery: on `wp_head` before priority 10 (where WordPress prints it), while the mode is on and the viewer isn't let in, `remove_action( 'wp_head', 'wp_oembed_add_discovery_links' )`. Hook it on `template_redirect` after the gate or on `wp` — any point after the user is known and before `wp_head`.
- [ ] **Step 4: Run** `php dev/checks.php`, `vendor/bin/phpcs careers-industry-core/inc/coming-soon.php`, spec 56, `01-public`. Expected: pass.
- [ ] **Step 5: Docs.** none (Task 4).
- [ ] **Step 6: Commit** `feat(coming-soon): close feeds, embeds, the sitemap and oEmbed discovery`.

### Task 3: The sign-in and link flows, end to end with the mode on

**Model:** strongest, because the flows cross accounts, emails and tokens.

**Files:**
- Test: `tests/e2e/specs/56-coming-soon.spec.js`; `tests/e2e/mu-plugins/ci-e2e.php` only if a helper route is needed for a Session Survey link.
- Modify: any code these flows show broken (stop and report instead if the fix is outside `coming-soon.php`, `site.js` or the test site).

**Interfaces:**
- Consumes: Task 1's gate; spec 56's `REV`, `PEND`, `soon()`, `sendLoginForm()`; the partner flow in `tests/e2e/specs/08-security.spec.js:166-212` (join, confirm email, two-step setup by email, `/me`); the invitation flow in the existing specs (`grep -n "me/invite\|auth/invite" tests/e2e/specs/*.js`); the Session Survey link as spec 22 makes one (`tests/e2e/specs/22-portfolio-reviews.spec.js` around 1650–1690).
- Produces: tests only.

- [ ] **Step 1: The tests** (mode on for each; all in the data gate block):
  - Partner sign-up with two-step verification: the 08-security flow with the mode on (clear `ci-e2e/v1/limits` first): `auth/join` 201, the `cic_verify` link confirms (POST), `auth/signin` answers `step: 'setup'`, `auth/setup` by email, `auth/setup/confirm` with the emailed code is 200 and its answer sends a waiting account to its account page (`account` true and `to` the account page's address); `GET /me` with the nonce is 200 with `kind: 'pending'`; `GET /events` with the nonce is 401 `cic_coming_soon`.
  - Invitation sign-up: an invitation made as the existing specs make one, then its link opens Create an Account as itself (not the coming-soon page), `GET auth/invite?t=` answers the invitation, and `auth/join` with it succeeds.
  - NetID-style sign-in (the wp-login.php form, as helpers' `formLogin`, Shibboleth can't run in CI) as `student` from the coming-soon page lands on the home page (already in Phase 1), then `/account/` loads the account (no "Your account didn’t load.") and `/jobs/` lists jobs.
  - A Reviewer's link in a signed-out browser (`REV.url + ?r=&t=`): the page draws the Reviewer's own sign-up (the times box, not "This page’s times couldn’t be loaded.") because `reviews/reviewer/{rid}` answered.
  - A Session Survey link in a signed-out browser: its questions draw, and sending the form is accepted (as spec 22 checks it).
- [ ] **Step 2: Run** spec 56. Expected: pass where Task 1 already made the flow work; any failure is a real gap: fix it in the gate (a missing `open` or `self` row needs a Ruling) or report it.
- [ ] **Step 3: Implement** only fixes the failures show.
- [ ] **Step 4: Run** spec 56, `08-security`, `22-portfolio-reviews`. Expected: pass.
- [ ] **Step 5: Docs.** none (Task 4).
- [ ] **Step 6: Commit** `test(coming-soon): sign-in and link flows with the data gate`.

### Task 4: Docs close-out and the full suite

- `docs/developing/coming-soon.md`: the data gate (the table, the matcher, the gate's order, the filter, the test-site routes, how to add a route: give it a row) and the route inventory table above, copied in full.
- Then call the Skill tool with `living-docs` once, and again at most 3 times, committing what each run hands back. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`.
- The full suite runs as the required check `e2e (passed)` on the pull request; locally run spec 56, `01-public`, `08-security`, `22-portfolio-reviews` and `07-accessibility`.
