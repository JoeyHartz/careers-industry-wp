# Coming Soon mode: progress

Brief: docs/superpowers/specs/2026-12-16-coming-soon-mode-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: The page gate, the setting and the coming-soon page

- Date: 2026-12-16
- Pull request: pending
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

### Resume

- Branch: claude/coming-soon-phase-1
- Plan: docs/superpowers/plans/2026-12-16-coming-soon-mode-phase-1-page-gate.md
- Base: 1da554c3eca4c76839497434cab9edca520c8915
- Pull request: none
- Task 1: complete (d6093f3..464677e, review clean)
- Task 2: complete (875abc3..875abc3, review clean)
- Task 3: complete (d286b76..9f3dbfe, review clean)
- Task 4: complete (0d5e3af..0d5e3af, review clean)
- Task 5: complete (214cdd6..e18e4f1, review clean)
- Task 6: complete (9bbb88d..ba0e6b7, review clean)
- Checked at a695886: verify — static, site, unit (4114), docs, Learn site check and 65 end-to-end tests pass
- Next: ship
