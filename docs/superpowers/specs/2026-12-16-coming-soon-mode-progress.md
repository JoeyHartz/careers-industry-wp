# Coming Soon mode: progress

Brief: docs/superpowers/specs/2026-12-16-coming-soon-mode-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: The page gate, the setting and the coming-soon page

- Date: 2026-12-16
- Pull request: #111
- Status: DONE

### Shipped

- An Administrator turns on "Coming soon" in Settings › Accounts (off by default, the row after "Accounts").
- While it's on, Approved accounts, Administrators and Editors use the whole site; everyone else sees one coming-soon page (200, `no-store`, `X-Robots-Tag: noindex, nofollow`, no scripts, the brief's words).
- Sign In, Create an Account, Privacy, Terms and a signed-in person's own account page stay open, carrying only a short allowlist of `window.CI` keys.
- One-person email links open only after their token checks out: handler links (`cic_verify`, `cic_pemail`, `cic_empmail`, `cic_2fa_reset`, `cic_adv`, `cic_file`) on the home page, Reviewer and Session Survey links on Event and Review Event pages, Expo links on the Expo pages.
- While the mode is on, sign-in lands on the requested page or the home page; accounts not let in land on their account page.
- End-to-end spec 56 and developer notes in docs/developing/coming-soon.md.

### Rulings

- Ruling: Rulings 1–11 in docs/superpowers/plans/2026-12-16-coming-soon-mode-phase-1-page-gate.md stand (Authors and Contributors are let in through `edit_posts`; the page is drawn by the plugin; robots.txt and the favicon stay open; spec number 56).
- Ruling: the gate's Reviewer-link check never claims a sign-up (token with uid 0, or the sign-up already belongs to the signed-in person) — opening a page must not write data — a signed-in Reviewer whose unclaimed sign-up matches their email must use the token link.
- Ruling: handler links pass only on the home path, queried as the home page or a search — advising and file links carry `s`; `?p=`/`?page_id=` on `/` would redirect to a hidden page's address — none.
- Ruling: Reviewer and Session Survey links open only on a single Event or a real Review Event page (`cic_rev_requested()`), never on any page with `ci_rev` — `ci_rev` is a public query var — none.
- Ruling: open pages and the account page count only with an empty `ci_rev` and without query vars that select other content (`p`, `page_id`, `name`, `attachment_id`…) — content swap and redirect_canonical leaks — none.
- Ruling: open pages carry only `cic_soon_front_keys()` of `window.CI` to someone not let in — Global constraint 3 — a key a sign-in screen needs that's dropped would break it (spec 56 covers the flows).
- Ruling: a page opened by a private link that checks out keeps the full `window.CI` — the link holder is invited to that page and its sections read that data — trimming per link kind is the owner's call.
- Ruling: the site-account sign-in link carries `redirect_to` only while the mode is on — mode-off sign-in unchanged even with `?to=` — none.
- Ruling: no version bump in this pull request — the brief forbids a release between Phase 1 and Phase 2 — the release waits for Phase 2.

### Parked or left over

- For the owner: the setting's description says "Approved accounts, Administrators and Editors", but `edit_posts` also lets in Authors and Contributors (code note `coming-soon-edit-posts-lets-in-authors`).
- For the owner: `accounts/files.php` redirects a signed-out visitor to Sign In with a file link's `s` and `e` in `to=` (also with the mode off; audit S21).
- NetID sign-in through the Shibboleth plugin with the mode on is untested (no Shibboleth on the e2e site); the landing relies on the plugin running `login_redirect`, as signin.php already does.
- No e2e test of the partner two-step landing with the mode on (source-checked only): Phase 2's partner sign-in test can cover it.
- `/sign-in/?s=`, `?year=` return WordPress's 404 page rather than the coming-soon page (also with the mode off; no content shown). `m` must stay allowed: Sign In uses `?m=` for its messages.
- An Administrator acting as a waiting account sees no Switch back on the coming-soon page; switch back from the account page (documented).
- Signed in but not let in, the Sign In page's Continue goes to the home page (the waiting page), not the account page.

### For the next phase

- The REST gate is not built: REST (`/wp-json/…`, `?rest_route=`) and admin-ajax still answer everyone. The test site's own routes (`ci-e2e/v1/*`, including `soon` and `soon-pending`) must stay open in the test site.
- Reuse `cic_soon_on()`, `cic_soon_lets_in()` and `cic_soon_link_kind()` in careers-industry-core/inc/coming-soon.php; the page gate is `cic_soon_gate()` (template_redirect priority 0).
- The Site calendar (`parse_request`) answers signed-out visitors with `Cache-Control: public, max-age=900` by Decision 5.
- `cic_soon_link_ok()` calls the Expo checks that count failures against the IP rate limit; it runs from the gate and from `cic_soon_front_data()`.
- Spec 56 leaves a withdrawn Reviewer row on Portfolio Review Night and replaces the current Expo; it runs last in shard 6. `tests/e2e/global-setup.js` turns the mode off at the start of every run.
- The partner two-step landing (`account` flag in `cic_ext_signin_done()`) has no e2e test yet.

## Phase 2: The data gate

- Date: 2026-12-17
- Pull request: pending
- Status: DONE

### Shipped

- While Coming Soon mode is on, signed-out visitors and accounts that aren't let in get 401 `cic_coming_soon` ("This site isn’t open yet.", `no-store`) from the REST API, except the routes sign-in, sign-up, snapshot capture, a waiting account's own account page and the one-person email links need (`cic_soon_rest_routes()`, `cic_soon_rest_gate()` on `rest_pre_dispatch` 0).
- WordPress's own `wp/v2`, oEmbed, batch and index routes are closed to them too; feeds and embeds (including those of open pages) get the coming-soon page, sitemaps are off while the mode is on, and open pages carry no oEmbed discovery links. The Site calendar and the task feed still answer.
- Every REST answer carries `Cache-Control: no-store` while the mode is on, and the Job board's list sends the REST nonce while the mode is on, so pilot users' pages load their data.
- A Reviewer's or Session Survey link now opens only the page of its own Review Event (it opened any Event page before).
- A test fails when a route under `ci/` is added without a decision (`GET ci-e2e/v1/soon-routes`); a new route starts closed (`ci-e2e-probe/v1/new`).
- Spec 56 covers partner sign-up with two-step verification, an invitation sign-up, student sign-in, a Reviewer link, a Session Survey link and the refusals, with the mode on (checked at b788414: 01, 07, 08, 22, 35, 56 on a reset site, 135 passed).

### Rulings

- Ruling: Rulings 1–12 in docs/superpowers/plans/2026-12-16-coming-soon-mode-phase-2-data-gate.md stand (rest_pre_dispatch at 0; strictest decision, unmatched is closed; open/self/closed; the "no decision" test covers `ci/` only; advising routes closed; `reviews/{slug}` closed; typographic apostrophe; the test site opens `ci-e2e/v1` through the filter; tests in spec 56; the Job board nonce only while on; sitemaps off for everyone while on; wp-admin and admin-ajax unchanged).
- Ruling: every REST answer gets `Cache-Control: no-store` while the mode is on — Global constraint 3; WordPress already sends it to signed-in requests unless a host turns that off, so this is defence in depth (the test site's `X-CI-No-Nocache` header lets a test see it) — pilot users lose the Job board's 5-minute browser cache.
- Ruling: a Reviewer or Session Survey link opens only its own Review Event's page (an Event's own, or the Reviews page's requested one) — the brief's "A link opens its page"; Phase 1 let it open any Event page — a link on an Event whose Review Event `cic_event_rev()` can't find gets the coming-soon page.
- Ruling: Tasks 2 and 3 and the fix wave were reviewed by the controller, not a fresh reviewer — small, pattern-following or test-only — the whole-branch review covered them again.
- Ruling: Coming Soon mode's feature version stays 1.0.0 in this release — Phases 1 and 2 are its first release together — none.

### Parked or left over

- For the owner: a page opened by a private link that checks out keeps the whole `window.CI` (Phase 1 Ruling). With the REST gate built, that page now carries data the REST routes refuse (all Events, Review Events, the Expo, site data), and Expo opt-out links never expire. Decide a per-link trim before the pilot starts.
- For the owner: the setting's description says "Approved accounts, Administrators and Editors", but `edit_posts` also lets in Authors and Contributors (code note `coming-soon-edit-posts-lets-in-authors`, from Phase 1).
- A waiting account that saved jobs while signed out, before the mode went on, gets one "Couldn't save this role" toast on its account page (`POST me/saved` is closed); nothing is lost, the roles sync after approval.
- `?_envelope=1` answers carry no `Cache-Control` when a host turns WordPress's no-cache headers off (WordPress builds the envelope after `rest_post_dispatch`); only same-origin code holding the nonce can ask for one.
- Not tested end to end: a returning partner's code sign-in (`auth/verify`, open by its row), real NetID (Shibboleth) sign-in, and batch sub-request gating (only people let in reach `/batch/v1`).
- Spec 56's afterAll withdraws its Reviewer with `rev-status?status=withdrawn`, which `cic_rev_set_status` ignores (from Phase 1).

### For the next phase

- This was the last phase. Adding a REST route under `ci/` needs a row in `cic_soon_rest_routes()` (careers-industry-core/inc/coming-soon.php) and in the table in docs/developing/coming-soon.md; `soon-routes` in spec 56 fails until then.
- The local `main` ref in a fresh cloud checkout can be stale; diff against `origin/main`.

### Resume

- Branch: claude/coming-soon-phase-2
- Plan: docs/superpowers/plans/2026-12-16-coming-soon-mode-phase-2-data-gate.md
- Base: d450d33
- Pull request: none
- Task 1: complete (3b2060a..e2a06e7, review clean)
- Task 2: complete (9666149..9666149, review clean (controller review))
- Task 3: complete (15a6f57..15a6f57, review clean (controller review))
- Task 4: complete (a919087..f674072, docs check pass)
- Checked at b788414: `npx playwright test 01-public 07-accessibility 08-security 22-portfolio-reviews 35-review-events-on-events 56-coming-soon` — 135 passed
- Next: ship
