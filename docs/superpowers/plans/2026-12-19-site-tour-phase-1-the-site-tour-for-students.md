# Site tour phase 1: The Site tour, for students

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** The first time an Approved student opens their account's Overview, a card offers a Site tour. Start the tour walks them stop by stop across their account tabs, Jobs & Internships, Fairs & Events, Career Advising, Resume and Pathways, each stop's target outlined and explained; they can go back, pause by following a link of their own and resume, exit, or finish on Next steps. Not now hides the offer for good, and Take the tour (on Overview, in the account menu and in the phone navigation) starts it again any time. Staff can reword every part on Site messages. Faculty, partners, alumni and Administrators see nothing yet.

**Architecture:**
- `careers-industry-core/inc/accounts/site-tour.php` (new, loaded with the other account files): who gets a tour (`cic_site_tour_role()`), which stops they get (`cic_site_tour_stops()`), the `cic_site_tour` user setting and its rules (`cic_site_tour_apply()`), the route `POST ci/v1/me/site-tour`, and `cic_site_tour_front()` for the page. The five events go in `cic_analytics_events()` (`careers-industry-core/inc/analytics.php`).
- `careers-industry/assets/js/tour.js` and `careers-industry/assets/css/tour.css` (new): the tour itself (panel, highlight, moving between pages, pause and resume, fallback, phone bottom sheet) and the offer card's markup, exposed to `account.js` as `window.CI_TOUR`. Wording is keyed `T('Site tour|…')` defaults, read from `CI.text`.
- `careers-industry/inc/setup.php`: adds `CI.tour` to `ci_front_data()` and enqueues `ci-tour` only when `CI.tour` is set (an Approved student, not an Administrator, not acting as someone); `ci-account` depends on it when both load.
- `careers-industry/assets/js/account.js`: the offer card at the top of the student Overview, Take the tour beside Next steps' count, `id="ac-next"` on Next steps; Decisions 15 and 16.
- `careers-industry/inc/chrome.php`: Take the tour in the header account menu and the phone navigation.
- `careers-industry/inc/site-text.php`, `careers-industry/inc/sections.php`, `tools/site-text.js`: the "Site tour" group on Site messages, its saved edits reaching `CI.text`, and `tour.js` collected into `site-text.json`.

**Tech stack:** PHP 8.0–8.3 / WordPress, plain JavaScript and CSS (no library), Playwright end-to-end with axe-core, `dev/checks.php`.

**Test seams:** `dev/checks.php` calling the pure functions `cic_site_tour_role_for()`, `cic_site_tour_stops()`, `cic_site_tour_offer_due()` and `cic_site_tour_apply()` directly (via `lift()`), plus source checks; the REST route `POST /wp-json/ci/v1/me/site-tour`; `window.CI.tour` on a page; the rendered pages in a new spec `62-site-tour` and in `07-accessibility`; PostHog batches through the `phEvents()` helper.

**Safe because:** everything the tour does is new and only runs when `CI.tour` is set, which it never is for signed-out visitors, Administrators, acting-as or accounts not Approved; the existing code it touches only gains an optional card, a link and an id, plus Decision 16's branch that no one reaches. Callers searched up to: `renderTab()` in `account.js` calls `overviewTab()` only when `std` (`k2 === 'student' || k2 === 'admin'`, account.js:166 and :181), so faculty never reach its faculty branch (checked: `grep -n "overviewTab()" careers-industry/assets/js/account.js`); no test or doc quotes "Faculty tools" or "Tick the Pathways" (checked: `grep -rn "Faculty tools\|Tick the Pathways" tests dev docs/site/src`); the `CI.text` filter widening reads one more key prefix from the same option (sections.php:479); the analytics list is pinned by `dev/checks.php:483-484` (`$ph_seven`) and the Coming Soon route list by `dev/checks.php:7815` and its 131-row count, both extended here, not loosened.

**Spec:** docs/superpowers/specs/2026-12-18-site-tour-design.md, phase 1, and Global constraints. Progress log: docs/superpowers/specs/2026-12-18-site-tour-progress.md (no earlier phase; nothing under "For the next phase" yet).

## Global Constraints

Copied word for word from the brief:

1. Every new or changed string a visitor reads follows `docs/voice.md`, and the wording in this brief is used as written; staff may later change it on Site messages.
2. WCAG 2.2 AA: the panel is a labelled, non-modal dialog; focus moves to its heading on each stop and back to the Take the tour or Start the tour control when it ends; "Stop {n} of {total}" is announced; the highlight is an outline, not colour alone; Escape exits; motion follows `prefers-reduced-motion`; it works by keyboard alone and at 200% zoom.
3. Nothing about the tour is loaded or shown for signed-out visitors or Administrators, and nothing about a page changes until a tour is running.
4. The route that records the tour is signed-in only, nonce-checked and Approved accounts only, and stores only `cic_site_tour`; PostHog gets only Decision 11's keys.
5. Every code change updates the docs in the same pull request (AGENTS.md, "Every code change updates the docs").
6. No new front-end dependency.

This phase's own constraints:

- **Names fixed by this plan.**
  - PHP file `careers-industry-core/inc/accounts/site-tour.php`, added as `'site-tour'` to the accounts list in `careers-industry-core/careers-industry-core.php:58`, after `'dashboard'`.
  - `const CIC_SITE_TOUR_ROLES = [ 'student' ];` (phase 2 adds `faculty`, `employer`, `community`, `alumni`).
  - `cic_site_tour_role_for( string $kind, string $status, bool $is_admin, bool $acting ): string` (pure).
  - `cic_site_tour_role( int $uid ): string` (reads the user; `$acting` is `cic_acting_admin() > 0` only when `$uid === get_current_user_id()`).
  - `cic_site_tour_stops( string $role, array $can ): array` (pure).
  - `cic_site_tour_offer_due( $setting, string $role ): bool` (pure).
  - `cic_site_tour_apply( $setting, string $role, string $action, int $now ): array` (pure) returns `[ 'setting' => array, 'event' => bool ]`.
  - `cic_site_tour_front( int $uid ): ?array`.
  - User meta `cic_site_tour`.
  - Route `POST ci/v1/me/site-tour`, permission `cic_rest_user()`; Coming Soon row `'POST /ci/v1/me/site-tour' => 'self', // The account page and the Site tour record the tour` in `cic_soon_rest_routes()` (`careers-industry-core/inc/coming-soon.php`, after `'POST /ci/v1/me/onboard'`).
  - Events: `site_tour_offered`, `site_tour_declined`, `site_tour_started`, `site_tour_finished`, `site_tour_exited`, appended in that order after `job_saved` in `cic_analytics_events()`.
  - Theme: script handle `ci-tour` (`assets/js/tour.js`), style URL from `ci_asset( 'css/tour.css' )` passed as `CI.tour.css` and added by `tour.js` as `<link rel="stylesheet" id="ci-tour-css">` the first time it draws anything (no `wp_enqueue_style`, so nothing is in the page's head).
  - `window.CI_TOUR = { offerCard(): string, link(): string }` (tour.js).
  - Session storage key `ci-tour`; one more, `ci-tour-done`, set by Finish and read once on the account page.
  - URL parameter `tour=menu` on the account page's address starts the tour (the menu and phone links); `tour.js` removes it with `history.replaceState`.
  - Click hooks: `data-ci-tour="offer"` (Start the tour), `data-ci-tour="decline"` (Not now), `data-ci-tour="overview"` (Overview's Take the tour); `data-ci-tour-link` on the header and phone links.
  - Ids and classes: `#ci-tour` (panel, `.ci-tour`), `#ci-tour-n` (stop count), `#ci-tour-h` (heading), `#ci-tour-t` (text), `.ci-tour-acts`, `.ci-tour-arrow`, modifiers `.is-sheet`, `.is-fallback`, `.is-moving`, `.is-left`, `.is-right`, `.is-above`; `.ci-tour-on` (the highlight on a target); `.ci-tour-resume` (Resume tour); `.ci-tour-offer` (the card, also `.ac-sec`); `#ac-next` (the student Next steps section).
  - Site messages group: `'Site tour' => 'Site tour'` in `CI_SITEWIDE_TEXT` (`careers-industry/inc/site-text.php:291`).
  - Test file `tests/e2e/specs/62-site-tour.spec.js`; test people are throwaway `ci-person` accounts (`{ who: 'new', as: 'student' }`, cleared by `ci-reset`); `.claude/project.md`'s Accounts row adds `62-site-tour`.
  - Docs: `docs/developing/site-tour.md`, listed in `docs/developing.md`'s table.
- **Data shapes.**
  - `cic_site_tour` (user meta, one array): `[ 'role' => string (a CIC_SITE_TOUR_ROLES value), 'offered' => int (Unix time, 0 if not), 'started' => int, 'finished' => int, 'declined' => int ]`. Empty: no meta at all. Anything that isn't an array with a string `role` is read as empty.
  - `cic_site_tour_role_for()` returns `$kind` when `! $is_admin && ! $acting && 'approved' === $status && in_array( $kind, CIC_SITE_TOUR_ROLES, true )`, else `''`.
  - `cic_site_tour_stops( 'student', $can )` returns, in order, `[ 'account', 'jobs', 'apps', 'events', 'advising', 'resume', 'pathways' ]`, leaving out `'apps'` unless `! empty( $can['track'] )`. Any other role returns `[]`. `$can` for the page is `[ 'track' => cic_can( $uid, 'track' ) ]` (the same permission `cic_account_tabs()` uses for the Applications tab, checked: `careers-industry-core/inc/accounts/rest.php:30-52`).
  - `cic_site_tour_offer_due( $s, $role )`: true when `$s` is empty (as above), or `$s['role'] !== $role`, or `started`, `finished` and `declined` are all 0.
  - `cic_site_tour_apply()` rules, with `$fresh = [ 'role' => $role, 'offered' => $now, 'started' => 0, 'finished' => 0, 'declined' => 0 ]`; a setting that is empty or for another role is first replaced by `$fresh`:
    - `offered`: `event` is true only when it was replaced (the first time for this role); otherwise the setting is unchanged and `event` false.
    - `declined`: `declined = $now`; `event` true.
    - `started`: `started = $now`; `event` true.
    - `finished`: `finished = $now`; `event` true.
    - `exited`: setting unchanged; `event` true.
  - Route body (JSON): `{ action: 'offered'|'declined'|'started'|'finished'|'exited', from?: 'offer'|'overview'|'menu', stop?: int, stops?: int }`. `from` is required for `started`; `stops` (1 to 7) for `started`, `finished`, `exited`; `stop` (1 to `stops`) for `exited`. Anything else: `cic_bad( 'That tour step isn’t one we know.' )` (400). Not eligible (`cic_site_tour_role()` is `''`): `WP_Error( 'cic_site_tour', 'The Site tour isn’t available for this account.', [ 'status' => 403 ] )`. Success: `{ offer: bool }` (`cic_site_tour_offer_due()` after the change), `Cache-Control: no-store`. It writes only `cic_site_tour`, and only when `cic_site_tour_apply()` changed it.
  - Events: `site_tour_offered` `[]`; `site_tour_declined` `[]`; `site_tour_started` `[ 'from' => one of offer|overview|menu, 'stops' => int 1–7 ]`; `site_tour_finished` `[ 'stops' => int 1–7 ]`; `site_tour_exited` `[ 'stop' => int 1–7, 'stops' => int 1–7 ]`. Sent with `cic_analytics_capture( $event, $uid, $props )` only when `event` is true.
  - `cic_site_tour_front( $uid )`: `null` unless signed in and `cic_site_tour_role( $uid ) !== ''`; else `[ 'role' => 'student', 'stops' => [ …ids ], 'offer' => bool ]`. The theme adds `'css' => ci_asset( 'css/tour.css' )` and puts it at `CI.tour`. Without the plugin, or for anyone else, `CI.tour` is absent and `tour.js` isn't enqueued.
  - Session state `ci-tour` (JSON): `{ role: string, stops: [ids], i: int (0-based), from: string, paused: bool }`. Cleared on Exit, Finish, and when `CI.tour` is missing or its `role` differs. Browser storage failures (private mode) mean the tour still runs on the current page and pauses on the next.
- **Wording.** Every string below is a keyed default; the key's label after `Site tour|` is what Site messages shows.
  - `Site tour|Offer › Heading`: `Take a short tour of the site`
  - `Site tour|Offer › Text`: `See where to find what you need on the site, and what each part of your account is for. It takes about two minutes.`
  - `Site tour|Offer › Start`: `Start the tour`
  - `Site tour|Offer › Not now`: `Not now`
  - `Site tour|Offer › Toast heading`: `No problem.` and `Site tour|Offer › Toast text`: `You can take the tour any time from your Overview or the account menu.` (shown as `<b>No problem.</b> You can take…`, each part escaped)
  - `Site tour|Link › Take the tour`: `Take the tour` (Overview, header menu and phone navigation share this key: `T()` in `tour.js`, `ci_t()` in `chrome.php`, same default)
  - `Site tour|Panel › Stop count`: `Stop {n} of {total}`
  - `Site tour|Panel › Back`: `Back`; `Site tour|Panel › Next`: `Next`; `Site tour|Panel › Finish`: `Finish`; `Site tour|Panel › Exit`: `Exit tour`; `Site tour|Panel › Resume`: `Resume tour`
  - The student stops, keys `Site tour|Student › <n> › Heading` and `Site tour|Student › <n> › Text`, where `<n>` is the row number in the brief's table (stable: Applications is always 3, even when it is left out). Copy the brief's Students table word for word, curly apostrophes included (`you’re`):
    1. `Your account` / `Your profile, saved jobs, applications, events and advising are all here. Use these tabs to move between them. Next steps, below, shows what to do first.`
    2. `Jobs and internships` / `Internships, co-ops and entry-level roles for Industrial Design and Graphic Design students. The list is updated every weekday morning.`
    3. `Track your applications` / `Add each role you apply to, and update it as you hear back. Industry Relations can see your list, but not your notes.`
    4. `Fairs and events` / `Workshops, guest speakers, portfolio reviews and field trips. Sign up here, and your sign-ups show in your account.`
    5. `Career advising` / `Book a one-on-one with Joey Hartz to talk about your resume, portfolio, internship credit, job search or an offer. Start by picking an open time.`
    6. `Resume and portfolio guides` / `Build your resume one section at a time, with examples for your program. The Portfolio page has a guide like this one.`
    7. `Pathways` / `See the roles and industries graduates of your program work in. Check the ones you’re interested in right here, and change them any time.`
  - Decision 15: `Tick the Pathways and Industries you’d like to work in.` becomes `Select the Pathways and Industries you’d like to work in.` (account.js:271; the rest of the sentence stays).
- **The rules.**
  - Stops (in `tour.js`, keyed by id; the conditions stay in PHP): `account` = view `account`, tab `overview`, target `.ac-tabs`; `jobs` = view `jobs`, target `[data-sec="jobs.board"]`; `apps` = view `account`, tab `apps`, target `#ac-body`; `events` = view `events`, `[data-sec="events.season"]`; `advising` = view `advising`, `[data-sec="advising.times"]`; `resume` = view `resume`, `[data-sec="resume.guide"]`; `pathways` = view `pathways`, `[data-sec="pathways.programs"]`. A stop's page is `CI.routes[view]` (plus `#<tab>` for account tabs); the current page is `#view`'s `data-view` (checked: `careers-industry/inc/blocks.php:119,121,188`); the account tab is `location.hash` (`''` means `overview`). The implementer confirms each view name with `ci_current_view()` on the test site.
  - Starting: Start the tour → POST `started` `from: 'offer'`; Overview's Take the tour → `from: 'overview'`; the header or phone link → the account page with `?tour=menu`, which starts with `from: 'menu'` once `CI.tour` is read. Every start begins at stop 1 and replaces any running tour.
  - Showing a stop: wait for the target up to 4000 ms (a `MutationObserver` on `document.body`, sections and the account page are drawn after load); found: add `.ci-tour-on`, scroll it into view, place the panel; not found: `.is-fallback`, no highlight, placed as the sheet. Then focus `#ci-tour-h` (`tabindex="-1"`, `preventScroll`).
  - Next or Back to a stop on the same page (an account tab is the same page): change `location.hash` if needed and show it, without pausing. To another page: save the state with the new `i`, add `.is-moving` and `disabled` to the panel's buttons, then `location.assign()` the stop's page.
  - Pausing: on load, a running state whose stop's view isn't this page's view, or an account `hashchange` to another tab that the tour didn't make, sets `paused: true`, removes the panel and highlight, and shows `.ci-tour-resume` (fixed to the bottom right, 16px in). Resume tour clears `paused` and goes to the stop's page (or shows it, when already there). Paused stays for the rest of that browser tab's session.
  - Exit tour, or Escape while focus is inside `#ci-tour`: POST `exited` with `stop` (the shown number) and `stops`, clear the state, remove panel and highlight, focus `[data-ci-tour="overview"]` if on the page, else `#view`.
  - Finish (the last stop's Next): POST `finished` (`keepalive: true`), clear `ci-tour`, set `ci-tour-done`, go to `CI.routes.account + '#overview'`; there, once `#ac-next` is drawn, scroll it into view and focus `[data-ci-tour="overview"]`, then clear `ci-tour-done`.
  - "Stop {n} of {total}": `n` is the 1-based place in `CI.tour.stops`, `total` its length. `#ci-tour-n` has `aria-live="polite"`; the panel is `role="dialog"` with `aria-labelledby="ci-tour-n ci-tour-h"` and `aria-describedby="ci-tour-t"`, no `aria-modal`, no focus trap, no overlay. Back is not drawn on stop 1.
  - Placement (Builder's call 4): above 600px wide, try in order: right of the target (`rect.right + 16 + panelWidth <= innerWidth - 16`), left of it, above it (its top minus the panel's height minus 16 is at least 0 in the document); the panel is `position:absolute` in document coordinates with `.ci-tour-arrow` pointing at the target, and the window scrolls so both the panel and the target's top are in view. If none fits (narrow window, 200% zoom), or at 600px and below, or on the fallback: `.is-sheet`, `position:fixed` at the bottom, full width, `max-height:40vh`, `overflow:auto`, and the target is scrolled so its top is 16px below the header, above the sheet. Recompute on `resize`.
  - Highlight: `.ci-tour-on { outline: var(--focus-width) solid var(--focus); outline-offset: 4px; }`; no other change to the target or the page. All colours and spaces from `tokens.css` (light and dark). Under `prefers-reduced-motion: reduce`, no transitions and `behavior: 'auto'` scrolling.
  - The offer card (`CI_TOUR.offerCard()`): drawn only while `CI.tour.offer` is true, as the first thing `overviewTab()` returns for a student (before `.ac-stats`; the senior banner `renderTab()` adds to every tab stays above it). Markup: `<section class="ac-sec ci-tour-offer" aria-labelledby="ci-tour-offer-h"><h2 id="ci-tour-offer-h">…Heading</h2><p class="muted">…Text</p><p class="ac-acts"><button class="btn hot" type="button" data-ci-tour="offer">…</button> <button class="btn" type="button" data-ci-tour="decline">…</button></p></section>`. The first call on a page load POSTs `offered` (once per load). Start the tour or Not now sets `CI.tour.offer = false` and removes the card; Not now POSTs `declined`, shows the toast in `#toast` (`role="status"`, class `show` for 3200 ms, as account.js's `toast()`), and focuses Overview's Take the tour.
  - Overview's Take the tour (`CI_TOUR.link()`): `<button class="link" type="button" data-ci-tour="overview">Take the tour</button>`, after the Next steps count, inside the same `<p class="muted">` (`done + ' of ' + n + ' done. ' + CI_TOUR.link()`). Shown whenever `CI.tour` is set, offer or not.
  - Header: in `ci_account_button()` (`careers-industry/inc/chrome.php`), when `function_exists( 'cic_site_tour_role' ) && '' !== cic_site_tour_role( $u->ID )`: the desktop menu gets `<a href="{account}?tour=menu" data-ci-tour-link>Take the tour</a>` after the account tab links and before Sign out; the phone branch gets `<a class="nav-acct" href="…" data-ci-tour-link>Take the tour</a>` between Your account and Sign out. URL with `add_query_arg( 'tour', 'menu', ci_page_url( 'account' ) )`, `esc_url`; text `esc_html( ci_t( 'Site tour|Link › Take the tour', 'Take the tour' ) )`.
  - Wording edits reach the page: the `ci_front_data` filter in `careers-industry/inc/sections.php:479` passes keys starting `Messages|` or `Site tour|`. `tour.js`'s own `T( k, d )` returns `CI.text[k]` when it is a string, else `d`, and the result is always written as text (`textContent`) or escaped, never as HTML.

## Rulings (to go in the progress log)

1. Ruling: the stop conditions live in PHP (`cic_site_tour_stops()`, sent as `CI.tour.stops`) and the targets and wording in `tour.js` — Builder's call 2 asks for one place per condition, checked where pure — cost if wrong: moving a list between two files.
2. Ruling: `tour.js` loads (deferred, footer) on every front-end page for an Approved student only, and its CSS is added by the script the first time it draws — the panel must pick up on any page, and Global constraint 3 keeps everyone else's pages and every first paint unchanged — cost if wrong: one more small deferred file for students.
3. Ruling: `tour.js` has its own small `T()` over `CI.text` instead of site.js's injected one, and `tools/site-text.js` scans it — the tour runs on the account page, which site.js doesn't draw, and the defaults must still reach `site-text.json` — cost if wrong: editing-in-place marks (site.js's `mark()`) don't show for tour wording, which is edited only on Site messages anyway.
4. Ruling: a "Site tour" group on Site messages with keys `Site tour|…` (the brief's keys), so `CI_SITEWIDE_TEXT` and the `CI.text` filter gain that prefix — Decision 9 names the group — cost if wrong: none; one more prefix.
5. Ruling: `offered` is recorded by the route when the card is first drawn for a role, and `site_tour_offered` fires only then — Decision 11's "the first time the offer card shows for a role" — cost if wrong: an account that never opens Overview is never counted as offered, which is the brief's meaning.
6. Ruling: Exit tour records only the event, not the setting — Decision 12 lists started, finished and turned down; an exit always follows a start, so the card is already gone — cost if wrong: none.
7. Ruling: Erasure needs no code change: the eraser deletes every `cic_` user meta not in `CIC_PRIV_KEEP_META` (privacy.php, the `cic-account` eraser), and WordPress's `wp_delete_user()` deletes all user meta; a `dev/checks.php` check pins that `cic_site_tour` starts `cic_` and is not kept. The setting is not in the personal data export (it is a display preference, like `cic_onboarded`, which isn't exported) — cost if wrong: a later label in `CIC_PRIV_LABELS`.
8. Ruling: the desktop placement is right, then left, then above, then the bottom sheet; never below — a section taller than the screen would push a panel below it out of sight — cost if wrong: positioning code only.
9. Ruling: the offer card goes first inside the Overview tab, under the senior "Add a personal email" banner that `renderTab()` puts above every tab — the brief's "above everything else on the tab"; the banner belongs to the page, not the tab — cost if wrong: one line's order.
10. Ruling: a route failure while recording is silent and the tour carries on — the tour must not break on a network error, and the brief gives no error wording; Not now's card still goes for this page load — cost if wrong: the card shows again on the next visit after a failed Not now.
11. Ruling: VERSION is not changed here; releases are their own `chore: release` commits (checked: `git log --oneline -- VERSION`) — cost if wrong: none.

## Review Focus

1. **Acting as a student:** an Administrator acting as an Approved student gets no `CI.tour`, no `tour.js`, no card, no header or phone link, and the route answers 403 without writing `cic_site_tour` or sending an event. Tests in Task 1 (pure `cic_site_tour_role_for()` with `$acting`) and Task 3 (e2e while acting, the way `05-permissions` acts as someone).
2. **Reloads and repeats:** opening Overview five times before choosing sends `site_tour_offered` once; starting from Overview after Not now sends `site_tour_started` (`from: 'overview'`) and never brings the card back; a stored `cic_site_tour` for another role (or junk, such as a string) offers again. Tests in Task 1 (`cic_site_tour_apply()`, `cic_site_tour_offer_due()`) and Task 3 (e2e reloads and `phEvents()`).
3. **A missing target and a slow page:** a target that never appears shows the fallback after 4000 ms with no `.ci-tour-on` anywhere; one drawn late (the job list, advising times) is found when it appears. Tests in Task 2 (a target removed by an init script; the jobs and advising stops on the real site).
4. **Leaving and coming back:** a header link away from a stop's page pauses to Resume tour on the next page, the browser's Back button too; the tour's own Next across pages never pauses; a new browser tab has no tour. Tests in Task 2.
5. **Staff wording with markup:** a Site messages edit containing `<b>` or `"` shows as typed text in the panel and the card, escaped once. Tests in Task 3 (an edited stop heading).

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/accounts/site-tour.php | Create | who, which stops, the setting, the route, the page data |
| careers-industry-core/careers-industry-core.php | Modify | load `site-tour` |
| careers-industry-core/inc/analytics.php | Modify | the five events |
| careers-industry-core/inc/coming-soon.php | Modify | the route's row |
| dev/checks.php | Modify | pure and source checks; the event list and route inventory extended |
| careers-industry/assets/js/tour.js | Create | the tour, the offer card markup, `CI_TOUR` |
| careers-industry/assets/css/tour.css | Create | panel, sheet, highlight, Resume tour, card extras |
| careers-industry/inc/setup.php | Modify | `CI.tour`, enqueue `ci-tour` |
| careers-industry/inc/site-text.php | Modify | the Site tour group |
| careers-industry/inc/sections.php | Modify | `Site tour|` edits into `CI.text` |
| tools/site-text.js | Modify | scan `tour.js` |
| careers-industry/inc/site-text.json | Regenerate | `node tools/site-text.js` |
| careers-industry/assets/js/account.js | Modify | card, link, `#ac-next`, Decisions 15 and 16 |
| careers-industry/inc/chrome.php | Modify | Take the tour in the menu and phone navigation |
| tests/e2e/specs/62-site-tour.spec.js | Create | the student tour end to end |
| tests/e2e/specs/07-accessibility.spec.js | Modify | the card and the panel under axe |
| .claude/project.md | Modify | Accounts specs add `62-site-tour` |
| docs/developing/site-tour.md, docs/developing.md, docs/developing/analytics.md | Create / Modify | developer notes |

## Parallel groups

None: tasks run in order.

---

### Task 1: The setting, the route and the events

**Model:** strongest, because it is stored data, a permission boundary and analytics privacy.

**Files:**
- Create: careers-industry-core/inc/accounts/site-tour.php
- Modify: careers-industry-core/careers-industry-core.php, careers-industry-core/inc/analytics.php, careers-industry-core/inc/coming-soon.php
- Test: dev/checks.php

**Interfaces:**
- Consumes: `cic_rest_user()`, `cic_bad( $msg, $fields = [] )` (rest.php:324-331), `cic_user_kind( $u )`, `cic_user_status( $u )`, `cic_is_admin_user( $u )` (accounts/core.php:242-277), `cic_acting_admin(): int` (accounts/actas.php:18), `cic_can( $uid, 'track' )` (perms.php:73), `cic_analytics_capture( string $event, int $uid, array $props = [] ): bool` (analytics.php:291).
- Produces: every PHP name and shape under "Names fixed by this plan" and "Data shapes", exactly.

- [ ] **Step 1: Failing check.** In `dev/checks.php`, near the analytics checks, `lift()` the four pure functions (and the constant) and check:
  - `cic_site_tour_role_for( 'student', 'approved', false, false ) === 'student'`; `''` for `( 'student', 'pending', … )`, `( 'admin', 'approved', true, false )`, `( 'student', 'approved', false, true )`, `( 'faculty', 'approved', false, false )` (phase 1), `( 'pending', 'pending', false, false )`.
  - `cic_site_tour_stops( 'student', [ 'track' => true ] ) === [ 'account','jobs','apps','events','advising','resume','pathways' ]`; with `[]` the same without `'apps'` (6 ids); `cic_site_tour_stops( 'faculty', [ 'track' => true ] ) === []`.
  - `cic_site_tour_offer_due( null, 'student' )`, `( 'junk', 'student' )`, `( [ 'role' => 'alumni', 'offered' => 1, 'started' => 1, 'finished' => 0, 'declined' => 0 ], 'student' )` and an all-zero student setting are true; a student setting with any of `started`, `finished`, `declined` non-zero is false.
  - `cic_site_tour_apply( null, 'student', 'offered', 100 )` gives `event` true and the fresh setting with `offered` 100; applying `offered` again at 200 gives `event` false and `offered` still 100; `declined` at 300 sets `declined` 300 with `event` true and then `cic_site_tour_offer_due()` is false; `started` on a setting for `alumni` replaces it with a fresh student one with `started` set; `exited` leaves the setting unchanged with `event` true.
  - `array_keys( cic_analytics_events() )` is the existing seven followed by the five new names in order (extend `$ph_seven` at checks.php:483 into the twelve and rename the check's label from "seven" to "twelve"; this is the list growing, not a check loosened); `cic_analytics_props( 'site_tour_started', [ 'from' => 'menu', 'stops' => 7, 'name' => 'x' ] )` keeps only `from` and `stops`, and drops `from => 'elsewhere'` and `stops => 8` or `'7'`.
  - The Coming Soon inventory (`$csRestKeys`, checks.php:7815, and its count at 7882-7886) includes `'POST /ci/v1/me/site-tour'` as `self`; the count is 132.
  - Source checks: the route's callback refuses with `cic_site_tour_role(` before reading the body (`fn_body()` or a `strpos` order check with `in_order()`); it calls `update_user_meta( $uid, 'cic_site_tour'` and no other `update_user_meta`; `'cic_site_tour'` is not in `CIC_PRIV_KEEP_META` (privacy.php) and starts `cic_`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail (functions and events missing).
- [ ] **Step 3: Implement.** Copy the route pattern of `me/onboard` (rest.php:360) inside `add_action( 'rest_api_init', … )` in the new file. The nonce check is WordPress's own cookie auth (without `X-WP-Nonce` the request is signed out and `cic_rest_user()` answers 401; checked: no route in the plugin checks a nonce itself). Validators in `cic_analytics_events()` follow the existing closures (`$one_of`); the stops validator is `fn( $v ) => is_int( $v ) && $v >= 1 && $v <= 7`. The route reads the JSON body with `$q->get_json_params()`, falling back to `$q->get_params()`. `cic_site_tour_front()` reads the meta with `get_user_meta( $uid, 'cic_site_tour', true )`. Don't add the route to the acting-as block list in actas.php: `cic_site_tour_role()` already refuses, and a second gate would answer with a different error.
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l` on the changed files, `vendor/bin/phpcs careers-industry-core/inc/accounts/site-tour.php careers-industry-core/inc/analytics.php careers-industry-core/inc/coming-soon.php`. Expected: pass. Then, if the test site is up, `npx playwright test --config tests/e2e/playwright.config.js 50-analytics 56-coming-soon`: pass (both read the lists changed here).
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `feat(accounts): Site tour setting, route and events`.

### Task 2: The tour runner

**Model:** strongest, because it is the interaction and accessibility design of the phase.

**Files:**
- Create: careers-industry/assets/js/tour.js, careers-industry/assets/css/tour.css, tests/e2e/specs/62-site-tour.spec.js
- Modify: careers-industry/inc/setup.php, careers-industry/inc/site-text.php, careers-industry/inc/sections.php, tools/site-text.js, careers-industry/inc/site-text.json (regenerated), tests/e2e/specs/17-scripts.spec.js only if it lists every script a signed-in page loads
- Test: tests/e2e/specs/62-site-tour.spec.js

**Interfaces:**
- Consumes: Task 1's `cic_site_tour_front( int $uid ): ?array` and the route `POST ci/v1/me/site-tour`; `ci_front_data()` and the enqueue closure in setup.php (setup.php:69-189, `ci_asset()` at :61, `CI` inlined before `ci-site` at :135); `CI.routes`, `CI.rest`, `CI.nonce`, `window.ciRestUrl( REST, path )` (as account.js:28 uses it); `#toast` (parts.php:223); `tokens.css` `--focus`, `--focus-width`.
- Produces: `window.CI_TOUR` with `offerCard()` and `link()` (Task 3 calls them), the click hooks `data-ci-tour="offer"|"decline"|"overview"` handled by delegated listeners in `tour.js`, the `?tour=menu` start, `CI.tour`, the `ci-tour` handle, every class and id under "Names fixed by this plan".

- [ ] **Step 1: Failing check.** New spec `62-site-tour.spec.js` (serial; `ci-reset` before and after; a throwaway student from `ci-person` `{ who: 'new', as: 'student' }`, signed in with the `signInAs()` pattern of `38-career-interests.spec.js:13-24`). Desktop 1280×900:
  - Signed out, on `/` and the Jobs page: no `script[src*="tour"]`, no `window.CI.tour`.
  - The student on any page: `window.CI.tour` is `{ role: 'student', stops: [7 ids], offer: true, css }`, `tour.js` loaded, no `#ci-tour-css` yet, no `.ci-tour` anywhere.
  - Go to the account page with `?tour=menu`: the URL loses `tour=menu`, `#ci-tour` shows `Stop 1 of 7` and `Your account`, `.ac-tabs` has `.ci-tour-on`, focus is on `#ci-tour-h`, no Back button. Next ×6 walks Jobs (`[data-sec="jobs.board"]`), Applications (`#ac-body` on `#apps`), Events, Advising, Resume, Pathways, each with the right heading, `Stop n of 7`, the target highlighted and in the viewport, and the panel's box not overlapping the target's visible box. Back from stop 2 returns to stop 1 on the account page. On stop 7 the button reads Finish; Finish lands on the account page's `#overview` with `#ac-next` in view (Task 3 draws `#ac-next`; until then assert only the address and that `#ci-tour` and `.ci-tour-on` are gone).
  - Escape with focus in the panel ends the tour (no panel, no highlight).
  - Pause: on stop 2, click the header's Fairs & Events link: Events has `.ci-tour-resume` (`Resume tour`) and no panel; reload: still paused; Resume tour goes back to Jobs with the panel on stop 2.
  - Missing target: an init script removes `data-sec` from `[data-sec="resume.guide"]` as soon as it appears (a `MutationObserver`); on stop 6 the panel shows the stop's words with `.is-fallback` and `.is-sheet`, and no element has `.ci-tour-on`.
  - Phone 390×844 (`page.setViewportSize`): on stops 1 and 2 the panel has `.is-sheet`, its height is at most 40% of 844, and the target's top is inside the viewport above the sheet.
  - Wording: with `Site tour|Student › 2 › Heading` saved as `Jobs <b>"here"</b>` in the `ci_site_text` option (through an existing e2e option-setting route, or the Site messages form as an Administrator), stop 2's heading reads exactly `Jobs <b>"here"</b>` as text.
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 62-site-tour`. Expected: fails, `CI.tour` and the panel missing.
- [ ] **Step 3: Implement.** Follow "The rules" exactly; they fix the behaviour. Write `tour.js` as an IIFE like `interests.js`, `'use strict'`, guarded by `if ( ! window.CI || ! CI.tour ) return;`, with its own `esc()`, `T()`, `api()` (copy account.js:13 and :23-30, sending `X-WP-Nonce`). Put the student stop table (ids, views, tabs, targets, `T('Site tour|Student › n › …')` calls) in one object, so phase 2 adds rows. Write each `T('Site tour|…', '…')` call with literal strings so `tools/site-text.js` can read it; add `tour.js` to its `JS` list and to `SOURCES` (site-text.js:20, :49-65) after the guides and sections, then run `node tools/site-text.js`. In setup.php, compute `CI.tour` once per request (a static) inside the plugin block of `ci_front_data()` and enqueue `ci-tour` (deps `[ 'ci-site' ]`, footer, defer) only when it is set; when `ci-account` is enqueued too, add `ci-tour` to its deps so `CI_TOUR` exists before account.js runs. The account page draws after `api('me')`; `.ac-tabs` and `#ac-body` arrive late, which the 4000 ms wait covers. For pause detection on the account page, set a flag while the tour itself changes `location.hash`, and ignore the one `hashchange` it causes.
- [ ] **Step 4: Run** the spec again; `node --check careers-industry/assets/js/tour.js`; `bash tools/build-assets.sh`; `node tools/site-text.js --check`; `php dev/checks.php` (the voice check reads the new strings); `npx playwright test --config tests/e2e/playwright.config.js 17-scripts 01-public`. Expected: pass.
- [ ] **Step 5: Docs.** none (close-out task).
- [ ] **Step 6: Commit** `feat(theme): the Site tour panel, for students`.

### Task 3: Offering it, and starting it again

**Model:** strongest, because the copy is fixed word for word and the permission edges are tested here.

**Files:**
- Modify: careers-industry/assets/js/account.js, careers-industry/inc/chrome.php, careers-industry/inc/site-text.json (regenerated, for the `ci_t()` key), .claude/project.md, tests/e2e/specs/62-site-tour.spec.js
- Test: tests/e2e/specs/62-site-tour.spec.js

**Interfaces:**
- Consumes: Task 2's `window.CI_TOUR.offerCard(): string`, `CI_TOUR.link(): string` and click hooks; Task 1's route, events and `cic_site_tour_role( int $uid ): string`; `sec( h2, intro, inner, priv )` (account.js:353); `ci_account_button( $where, $a )` (chrome.php:109-146); `ci_t()` (site-text.php:72); helpers `phEvents()`, `phClear()` (tests/e2e/helpers.js:175-185).
- Produces: the card on the student Overview, Overview's Take the tour, `#ac-next`, the header and phone links with `data-ci-tour-link`; Decisions 15 and 16.

- [ ] **Step 1: Failing check.** Extend `62-site-tour.spec.js` (each case with a new throwaway student unless said):
  - Offer once: the Overview's first thing is `.ci-tour-offer` with the exact heading, text and two buttons; reload ×2: still there, and after `phEvents()` exactly one `site_tour_offered` for this person, with no properties beyond the base ones. Start the tour: card gone, panel on `Stop 1 of 7`, a `site_tour_started` with `{ from: 'offer', stops: 7 }`; reload Overview: no card. Finish after walking: `site_tour_finished` `{ stops: 7 }`; focus ends on Overview's Take the tour and `#ac-next` is in view.
  - Not now: card gone, `#toast` reads `No problem. You can take the tour any time from your Overview or the account menu.`, focus on Overview's Take the tour, `site_tour_declined` sent; reload and a new browser context: no card; Overview's Take the tour starts the tour (`from: 'overview'`); Exit tour on stop 2 sends `site_tour_exited` `{ stop: 2, stops: 7 }`.
  - Header: the account menu lists Take the tour after the tab links and before Sign out; on the Jobs page it opens the account page and starts at stop 1 (`from: 'menu'`). At 390 px the phone navigation shows Take the tour between Your account and Sign out.
  - No tour for others: the `faculty` fixture, the Administrator and an Administrator acting as an Approved student (as `05-permissions` acts as someone) each see no card, no `[data-ci-tour]` or `[data-ci-tour-link]`, no `window.CI.tour`, no `tour.js`; the route answers 403 for each (with a fresh `restNonce()`), and a pending student (`as: 'pending-student'`) gets 403 too; none of them gets a `cic_site_tour` setting (read through the e2e `/user/(?P<login>)` route if it returns meta, else via the `ci-person` route) or a `site_tour_*` event.
  - Decisions 15 and 16: a pending student on the Career Interests screen reads `Select the Pathways and Industries you’d like to work in.`; `account.js` no longer contains `Faculty tools for submitting jobs` (a `dev/checks.php` source check, added here).
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 62-site-tour` and `php dev/checks.php`. Expected: the new cases fail (no card, no links).
- [ ] **Step 3: Implement.** In `overviewTab()`, for the student branch only (`k === 'student'`; the Administrator also reaches this function and gets nothing, since `CI_TOUR` isn't loaded for them, but guard on `window.CI_TOUR` anyway): prepend `CI_TOUR.offerCard()`, append `' ' + CI_TOUR.link()` to the Next steps count, and give the Next steps section `id="ac-next"` (add an optional id to `sec()` or wrap; keep every other `sec()` call's output byte for byte). Delete the `if (k === 'faculty') { … }` branch at account.js:396-399 (Decision 16) and change the one word at :271 (Decision 15). In chrome.php, add the two links per "The rules"; leave `$t('account')` and `$t('signout')` as they are. Run `node tools/site-text.js` (chrome.php's `ci_t()` key shares tour.js's default, which the tool accepts when equal). Add `62-site-tour` to the Accounts row in `.claude/project.md`.
- [ ] **Step 4: Run** the spec, `php dev/checks.php`, `node tools/site-text.js --check`, `bash tools/build-assets.sh`, `vendor/bin/phpcs careers-industry/inc/chrome.php`, and `npx playwright test --config tests/e2e/playwright.config.js 38-career-interests 60-account-overview 61-account-tabs 14-site-parts 04-accounts`. Expected: pass.
- [ ] **Step 5: Docs.** none outside the close-out (CONTEXT.md already has Site tour and its Distinctions line).
- [ ] **Step 6: Commit** `feat(accounts): offer the Site tour on the student Overview and in the account menu`.

### Task 4: Accessibility checks for the card and the panel

**Model:** mid-tier, because it follows `60-account-overview.spec.js:185-204`.

**Files:**
- Modify: tests/e2e/specs/07-accessibility.spec.js (and tour.js or tour.css only if axe finds a problem)
- Test: the same

**Interfaces:**
- Consumes: Tasks 2 and 3's markup; the axe pattern at `60-account-overview.spec.js:185-204` (`page.emulateMedia({ colorScheme })`, wait for `document.getAnimations()`, `runOnly: ['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']`).
- Produces: one new `test()` in 07.

- [ ] **Step 1: Failing check.** In 07, for light and dark: a throwaway Approved student; axe on the Overview with the offer card; Start the tour, axe with the panel on stop 1 (account page) and on stop 2 (Jobs); at 390×844, axe on stop 2 with the sheet; a keyboard-only pass: Tab from `#ci-tour-h` reaches Next then Exit tour (Back is absent on stop 1), Enter on Next moves to stop 2 with focus on `#ci-tour-h`; `#ci-tour` has `role="dialog"` and an accessible name containing `Stop 1 of 7` and `Your account`; `.ci-tour-on`'s computed `outline-style` is `solid`; with `reducedMotion: 'reduce'`, `#ci-tour`'s computed `transition-duration` is `0s`. At 640×450 (1280×900 at 200%), the panel is inside the viewport.
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 07-accessibility`. Expected: the new test passes if Tasks 2 and 3 met the rules; any violation it finds is fixed in tour.js or tour.css, never by narrowing the axe rules.
- [ ] **Step 3: Implement.** Only fixes axe or the keyboard pass point to.
- [ ] **Step 4: Run** the same command and `62-site-tour`. Expected: pass.
- [ ] **Step 5: Docs.** none.
- [ ] **Step 6: Commit** `test(a11y): the Site tour's card and panel`.

### Task 5: Docs close-out and the full suite

Write `docs/developing/site-tour.md` (what loads when, the setting and its rules, the route, the events, how to add a role's stops in phase 2, how to test) and list it in `docs/developing.md`'s table; add the five events to `docs/developing/analytics.md`. Then call the Skill tool with `living-docs` once, and again at most 3 times (the config's fix rounds), committing the files each run hands back before the next. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`. The full end-to-end suite runs in CI as the required `e2e (passed)` check (verify, step 2); locally run `npm run e2e` only if Docker is available, restarting the site first (`npm run e2e:stop && npm run e2e:start`).
