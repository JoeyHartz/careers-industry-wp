# Portfolio Reviews Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Run portfolio reviews end to end on the site:
- Review Events are found in the Webtools calendar and each gets its own page.
- Reviewers sign up with Availability and Expertise Areas.
- Students book a Review Session with the Reviewer who best matches them.
- Staff run the event, and both people get a Session Survey afterwards.

**Architecture:**
- **Plugin.** A new module in `careers-industry-core/inc/reviews/` with its own tables. Review Events are synced from the feed `cic_ev_fetch()` already reads, and identified by Webtools UID + local date (ADR 0001).
- **REST.** The module serves `ci/v1/reviews/...`.
- **Theme.** A new section file draws each Review Event's sub-page at `/events/portfolio-reviews/<slug>/`, which is a rewrite onto the existing Portfolio Reviews page. `account.js` gets a "Portfolio reviews" tab.
- **Staff screens.** Server-rendered PHP under Events, in the existing hub style.

**Tech Stack:** WordPress (PHP 8.0+, `$wpdb`, `dbDelta`, REST API, WP-Cron), vanilla JS section files, `dev/checks.php` (pure-PHP checks through `lift()`), Playwright e2e.

**Spec:** `docs/superpowers/specs/2026-11-17-portfolio-reviews-design.md`. The glossary is `CONTEXT.md`, and the ADRs are in `docs/adr/`. Spec points are cited as §N.

## Global Constraints

**Words**
- Use the glossary terms in code comments, UI wording and email labels: Review Event, Reviewer, Availability, Slot, Review Session, Expertise Area, Event Format, Reviewer Mode, Event Zoom Link, Reviewer Room, Review Notes, Session Survey, No-show.
- Wording follows the site's style: plain, short, no jargon.

**Repository conventions** (`docs/developing.md`, `README.md`)
- PHP passes `vendor/bin/phpcs`.
- Output is escaped and input sanitized.
- Every form handler checks a nonce.
- Every REST route has a real `permission_callback`.
- Theme wording uses `T()`/`TD()`. After changing it, run `node tools/site-text.js`.
- New personal data goes into `cic_priv_groups()` (`inc/privacy.php`) and `16-privacy.spec.js`.
- New tables, cron hooks and options go into the lists in `inc/uninstall-wipe.php`.

**Time and identity**
- All times are computed in `cic_ev_tz()` (America/Chicago) and stored as Unix timestamps.
- A Review Event's ID is `md5( strtolower( trim( uid ) ) . '|' . Y-m-d local date )` (ADR 0001).

**Defaults** (§16, §18, §23)

| Setting | Default |
|---|---|
| Slot length | 20 min |
| Gap between Slots | 0 |
| Review Sessions per student | 1 |
| Student booking opens | 7 days before start |
| Reviewer sign-up and booking close | 24 hours before start |
| Session Survey sent | 1 hour after the Slot ends |
| Survey reminder | 24 hours after the survey is sent |

**Never**
- No Zoom API (ADR 0002).
- No automatic cancellation of a Review Event, and no automatic penalty for a No-show.

**Access**
- Staff screens and staff routes are Administrator-only (`manage_options`) (§26–28).
- Booking requires `cic_user_kind( $uid ) === 'student'` and `cic_user_status( $uid ) === 'approved'` (§14).
- A Reviewer with an account is a user whose kind is `faculty`, `employer`, `community` or `alumni` and whose status is `approved` (§6).

**Releases**
- Ship one pull request per milestone (M1–M5). Each bumps `VERSION` to the next minor version, starting at `1.33.0`.

## Review Focus

These are the five inputs most likely to break for real users that the spec doesn't spell out. Each has its test added to the task that owns the code.

1. **Two students click the same Slot at the same moment**, or one student books two Reviewers at the same time. Exactly one booking wins and the other gets "That time was just taken". A student never holds two Review Sessions that overlap. Tests: Task 5 (`overlap` check) and Task 6 (parallel e2e).
2. **The Webtools feed fails or returns nothing for a while.** No Review Event is marked missing, and nobody is emailed. Sync only marks events missing after a *successful* fetch that returned at least one event. Test: Task 1 (`match: empty feed marks nothing missing`).
3. **An event with no end time, an all-day event, or a start time that isn't on the hour.** Slots still come out sensible:
   - no end time → a 2-hour window;
   - all-day → 9:00–17:00 local;
   - an odd start minute is the first Slot's start;
   - a partial final Slot is dropped.

   Test: Task 5 (`slots` checks).
4. **A Reviewer unticks a Slot that is already booked.** The edit is refused with a message naming the booked Slots, which must be cancelled explicitly. Booked Slots never disappear silently. Test: Task 4 (e2e).
5. **Hostile text** in a Reviewer's name, bio or organisation, or in a student's note: `<script>`, or `\r\nBcc:` in a name. It shows as text on the sub-page, the account page, admin screens and emails, and never changes mail headers or the calendar invite. Tests: Task 3 (e2e) and Task 8 (`ics escape`, reusing `cic_ics_escape`).

---

## File Structure

**Plugin: `careers-industry-core/inc/reviews/`** (new, loaded from `careers-industry-core.php` after the accounts loop)

| File | Responsibility |
|---|---|
| `schema.php` | `CIC_REV_DB`, `cic_rev_tables()`, `cic_rev_install_tables()`, upgrade on `plugins_loaded`. |
| `events.php` | Finding occurrences, Review Event identity and slug, sync and its alerts, per-event settings and windows, Event Format. |
| `reviewers.php` | Expertise Areas list, Reviewer sign-up (with and without an account), approval, Availability edits, copy to series, Reviewer Rooms. |
| `sessions.php` | Slots, ranking, booking, editing what's shared, cancellation, waitlist, portfolio access filter. |
| `notify.php` | Email definitions, calendar invites, reminders, the Reviewer's day schedule, Event Zoom Link changes, cron hooks. |
| `survey.php` | Session Survey questions (stored, cleaned, edited), sending, answering, Review Notes, No-show counts. |
| `rest.php` | All `ci/v1/reviews/...` routes. |
| `admin.php` | Events › Portfolio reviews (list and per-event screen), Settings tabs (Expertise Areas, Session Survey), dashboard card. |

**Plugin, modified:**
- `careers-industry-core.php`: require the module.
- `inc/admin-menu.php`: an Events hub tab and Settings tabs.
- `inc/accounts/rest.php`: `cic_me_data()` adds `reviews`.
- `inc/privacy.php`, `inc/uninstall-wipe.php`.

**Theme:**
- Create `careers-industry/assets/js/sections/review-event.js`: the sub-page, Reviewer sign-up and student booking.
- Modify:
  - `inc/sections.php`: add `'review-event' => [ 'reviews' ]` to `CI_SECTION_FILES`.
  - `inc/setup.php`: pass `CI.rev` (slug) when the query var is set.
  - `inc/snapshot.php`: no snapshot for sub-pages.
  - `assets/js/sections/event-pages.js`: date rows link to sub-pages.
  - `assets/js/account.js`: the "Portfolio reviews" tab.
  - `assets/css/site.css` and `assets/css/account.css`.

**Tests:**
- `dev/checks.php`: a new "Portfolio reviews" block.
- `tests/e2e/specs/22-portfolio-reviews.spec.js`: new, one `test.describe` per milestone.
- `tests/e2e/mu-plugins/ci-e2e.php`: fixtures and test-only routes.
- `tests/e2e/setup.sh`: a `reviewer` user.
- `tests/e2e/README.md`: a row for spec 22.

---

## Milestone 1: Review Events and their pages (release 1.33.0)

### Task 1: Find Review Events in the feed and keep them in sync

**Files:**
- Create: `careers-industry-core/inc/reviews/schema.php`, `careers-industry-core/inc/reviews/events.php`
- Modify:
  - `careers-industry-core/careers-industry-core.php`: after the accounts `foreach`, require `inc/reviews/{schema,events,reviewers,sessions,notify,survey,rest,admin}.php`, creating each file as its task arrives. Call `cic_rev_install_tables()` in `cic_activate()`.
  - `careers-industry-core/inc/uninstall-wipe.php`: add the tables to `CIC_WIPE_TABLES`, and `cic_rev_hourly` to `CIC_WIPE_CRON`.
- Test: `dev/checks.php`

**Interfaces:**
- Produces:
  - `cic_rev_tables(): array`: keys `events`, `reviewers`, `sessions`, `waitlist`, `answers` → `{$wpdb->prefix}cic_rev_<key>`. All five tables are created here, so the schema version is bumped once. Columns:

    | Table | Columns |
    |---|---|
    | `events` | `id char(32) PK, uid varchar(255), slug varchar(140) UNIQUE, title, loc, descr text, url, start_ts, end_ts, new_start, new_end, status varchar(12) ('active','moved','missing','cancelled'), settings longtext (JSON), zoom text, created, updated` |
    | `reviewers` | `id AI PK, event_id char(32), user_id, name, email, org, title, bio text, areas text (JSON list), mode varchar(8) ('room','zoom'), room smallint, tbl varchar(40), public tinyint, slots text (JSON list of ts), status varchar(12) ('pending','approved','declined','withdrawn'), token char(64), created, updated; UNIQUE (event_id,email); KEY user_id` |
    | `sessions` | `id AI PK, event_id, reviewer_id, student_id, slot_ts, status varchar(12) ('booked','cancelled'), areas text, note text, url varchar(500), pdf tinyint, checked_in datetime NULL, reminded tinyint, survey tinyint (0 none, 1 sent, 2 reminded), created, updated; KEY (reviewer_id,slot_ts), KEY student_id, KEY event_id` |
    | `waitlist` | `id, event_id, user_id, created, notified datetime NULL; UNIQUE (event_id,user_id)` |
    | `answers` | `id, session_id, who varchar(8) ('student','reviewer'), q_id varchar(24), q_label varchar(255), q_type varchar(12), value text, at datetime; KEY session_id` |
  - `cic_rev_id( string $uid, int $start, DateTimeZone $tz ): string`
  - `cic_rev_occurrences( array $events, callable $is_review, int $from, int $to, DateTimeZone $tz ): array`. It takes the raw `cic_ev_fetch()` list and returns one item per occurrence: `[ 'id', 'uid', 'start', 'end', 'title', 'loc', 'desc', 'url', 'series' ]`. `series` is the normalised UID shared by occurrences of a recurring event, or `''`.
  - `cic_rev_match( array $rows, array $occs, bool $feed_ok, int $now ): array`. Returns `[ 'insert' => occ[], 'update' => [ id => occ ], 'moved' => [ id => occ ], 'missing' => id[] ]`.
  - `cic_rev_slug( string $title, int $start, DateTimeZone $tz, array $taken ): string`
  - `cic_rev_sync(): void`
  - `cic_rev_event( string $id_or_slug ): ?array`. Returns the row, with `settings` decoded and merged over `cic_rev_settings_defaults()`.
  - `cic_rev_settings_defaults(): array`: `[ 'format' => '', 'len' => 20, 'gap' => 0, 'per_student' => 1, 'book_days' => 7, 'close_hours' => 24, 'approve_all' => false ]`. `format` `''` means "derive from location" (Task 2).

- [ ] **Step 1: Write the failing checks.** Add a `/* Portfolio reviews: identity, occurrences, sync */` block to `dev/checks.php`. It lifts the four pure functions from `inc/reviews/events.php`, plus `cic_ev_rrule` and `cic_ev_parse_dt` from `inc/events.php` (lift `cic_ics_*` from `inc/ics.php` too if you use them). Let `$tz = new DateTimeZone( 'America/Chicago' )`.

  **`cic_rev_id`**

  ```php
  check( 'rev id: same uid, same day, different time → same id', cic_rev_id( 'A@x', 1798826400, $tz ) === cic_rev_id( ' a@X ', 1798833600, $tz ) );
  check( 'rev id: same uid, next day → different id', cic_rev_id( 'a@x', 1798826400, $tz ) !== cic_rev_id( 'a@x', 1798826400 + 86400, $tz ) );
  ```

  **`cic_rev_occurrences`**

  ```php
  $evs = [
  	[ 'uid' => 'r1@x', 'title' => 'Review Night', 'location' => 'Room 120', 'desc' => '', 'url' => '', 'start' => $t0, 'end' => $t0 + 7200, 'allday' => false, 'cats' => 'Meeting', 'rrule' => 'FREQ=WEEKLY;COUNT=3', 'rid' => 0 ],
  	[ 'uid' => 'w1@x', 'title' => 'Workshop', 'location' => '', 'desc' => '', 'url' => '', 'start' => $t0, 'end' => $t0 + 3600, 'allday' => false, 'cats' => 'Conference/Workshop', 'rrule' => '', 'rid' => 0 ],
  ];
  $occ = cic_rev_occurrences( $evs, fn( $e ) => $e['cats'] === 'Meeting', $t0 - 3600, $t0 + 60 * 86400, $tz );
  check( 'occurrences: weekly COUNT=3 gives 3, workshop excluded', count( $occ ) === 3 );
  check( 'occurrences: each date has its own id', count( array_unique( array_column( $occ, 'id' ) ) ) === 3 );
  check( 'occurrences: series shared', count( array_unique( array_column( $occ, 'series' ) ) ) === 1 && $occ[0]['series'] !== '' );
  ```

  **`cic_rev_match`** (rows are `[ 'id', 'uid', 'start_ts', 'end_ts', 'status' ]`)

  ```php
  check( 'match: new occurrence inserted', count( cic_rev_match( [], $occ, true, $t0 - 3600 )['insert'] ) === 3 );
  $rows = [ [ 'id' => $occ[0]['id'], 'uid' => 'r1@x', 'start_ts' => $occ[0]['start'], 'end_ts' => $occ[0]['end'], 'status' => 'active' ] ];
  $o2 = $occ; $o2[0]['start'] += 1800;
  check( 'match: same day, new time → moved', isset( cic_rev_match( $rows, $o2, true, $t0 - 3600 )['moved'][ $occ[0]['id'] ] ) );
  $o3 = $occ; $o3[0]['title'] = 'Renamed';
  check( 'match: title change → update, not moved', isset( cic_rev_match( $rows, $o3, true, $t0 - 3600 )['update'][ $occ[0]['id'] ] ) && ! cic_rev_match( $rows, $o3, true, $t0 - 3600 )['moved'] );
  check( 'match: gone from a good feed → missing', cic_rev_match( $rows, [], true, $t0 - 3600 )['missing'] === [ $occ[0]['id'] ] );
  check( 'match: empty feed marks nothing missing', cic_rev_match( $rows, [], false, $t0 - 3600 )['missing'] === [] );
  check( 'match: a past event is never missing', cic_rev_match( $rows, [], true, $t0 + 86400 )['missing'] === [] );
  ```

  **Moved to another date.** A single (non-series) UID that now appears on a different date, while its old row is unmatched, is reported as `moved` under the **old** id with the new occurrence. It is not reported as insert + missing.

  ```php
  $single = [ [ 'id' => cic_rev_id( 's@x', $t0, $tz ), 'uid' => 's@x', 'start_ts' => $t0, 'end_ts' => $t0 + 3600, 'status' => 'active' ] ];
  $moved  = [ [ 'id' => cic_rev_id( 's@x', $t0 + 2 * 86400, $tz ), 'uid' => 's@x', 'start' => $t0 + 2 * 86400, 'end' => $t0 + 2 * 86400 + 3600, 'title' => 'x', 'loc' => '', 'desc' => '', 'url' => '', 'series' => '' ] ];
  $m = cic_rev_match( $single, $moved, true, $t0 - 3600 );
  check( 'match: single event moved to another date → moved under old id', isset( $m['moved'][ $single[0]['id'] ] ) && ! $m['insert'] && ! $m['missing'] );
  ```

  **`cic_rev_slug`**

  ```php
  check( 'slug: date + title', cic_rev_slug( 'Portfolio Review Night!', $t0, $tz, [] ) === wp_date( 'Y-m-d', $t0, $tz ) . '-portfolio-review-night' );
  check( 'slug: taken gets -2', substr( cic_rev_slug( 'Portfolio Review Night', $t0, $tz, [ wp_date( 'Y-m-d', $t0, $tz ) . '-portfolio-review-night' ] ), -2 ) === '-2' );
  ```

  Pick `$t0` as a fixed future timestamp at 17:00 Chicago. Add `sanitize_title()` to `dev/wp_shim.php` if `cic_rev_slug` uses it: lowercase, non-alphanumerics → `-`, trimmed.

- [ ] **Step 2: Run the checks and confirm they fail.** Run `php dev/checks.php`. Expected: `RuntimeException: cic_rev_id not found`.

- [ ] **Step 3: Implement the functions in `events.php` and the tables in `schema.php`.**
  - **`cic_rev_occurrences`** expands a recurring raw event with `cic_ics_rrule_starts()`. Adapt the raw event to ics.php's shape: parsed rrule and a `DateTime` start in `$tz`. Otherwise use `start`/`end` as they are. Missing `end` stays 0; Task 5 handles it.
  - **`cic_rev_match`** pairs rows and occurrences by `id`:
    - same `start` and `end` → `update`;
    - different times → `moved`.
    - An unpaired row whose `uid` matches exactly one unpaired occurrence with `series === ''` → `moved` under the row's id.
    - Any other unpaired occurrence → `insert`.
    - Any other unpaired row → `missing`, but only when `$feed_ok`, `start_ts > $now`, and its status is not `cancelled`.
  - **`cic_rev_sync()`**:
    - reads `cic_ev_fetch()`;
    - treats it as `$feed_ok` only if it isn't a `WP_Error` and is a non-empty array that was freshly fetched, not the `cic_ev_stale` fallback;
    - uses `$is_review = fn( $e ) => cic_ev_page_for( $e ) === 'reviews'`, with a window from now − 1 day to now + 180 days.
    - Inserts rows with their slug.
    - Updates title, loc, descr and url silently.
    - For moved rows, sets `new_start`/`new_end` and `status='moved'`, and emails staff once (Task 8 adds the email; leave a `do_action( 'cic_rev_alert', $id, 'moved' )`).
    - For missing rows, sets `status='missing'` and fires `do_action( 'cic_rev_alert', $id, 'missing' )`.
    - A row that comes back in the feed while `missing` returns to `active`.
  - **When sync runs:** hook it on `update_option_cic_ev_stale`, which fires after every good fetch, and on a new hourly cron `cic_rev_hourly`, scheduled like `cic_acct_daily` in `inc/accounts/core.php:452`.

- [ ] **Step 4: Run the checks and confirm they pass.** Run `php dev/checks.php`. Expected: `All N checks passed`. The existing "uninstall wipe" checks must still pass. Extend the accounts-table regex check to also read `inc/reviews/schema.php`, so the new tables are covered.

- [ ] **Step 5: Lint and commit.** Run `vendor/bin/phpcs careers-industry-core/inc/reviews`. Expected: no errors.

  ```bash
  git add careers-industry-core dev && git commit -m "Portfolio reviews: find Review Events in the calendar and keep them in sync"
  ```

### Task 2: Review Event sub-pages

**Files:**
- Create: `careers-industry-core/inc/reviews/rest.php`, `careers-industry/assets/js/sections/review-event.js`
- Modify:
  - `careers-industry-core/inc/reviews/events.php`: the rewrite rule and the query var.
  - `careers-industry/inc/sections.php`: add `'review-event' => [ 'reviews' ]` to `CI_SECTION_FILES`.
  - `careers-industry/inc/setup.php`: add `CI.rev`.
  - `careers-industry/inc/snapshot.php`: skip sub-pages.
  - `careers-industry/assets/js/sections/event-pages.js`: the date rows on the `reviews` page link to `ev.rev`.
  - `careers-industry-core/inc/events.php`: `cic_events_for_site_build()` adds `'rev' => <sub-page URL>` for events on the reviews page.
  - `tests/e2e/mu-plugins/ci-e2e.php` fixtures.
  - `tests/e2e/README.md`.
- Test: `tests/e2e/specs/22-portfolio-reviews.spec.js`

**Interfaces:**
- Consumes: `cic_rev_event()`, `cic_rev_settings_defaults()` from Task 1.
- Produces:
  - query var `ci_rev`, and `cic_rev_url( array $row ): string`, which returns `ci_page_url( 'reviews' ) . $row['slug'] . '/'`, or `home_url( '/events/portfolio-reviews/' . slug . '/' )` when the theme is off.
  - `cic_rev_format( array $row ): string`, returning `'in-person'|'virtual'|'hybrid'`. It uses `settings.format`, otherwise `'virtual'` if `loc` matches `/zoom\.us|teams\.microsoft|^online$/i`, otherwise `'in-person'`.
  - `GET ci/v1/reviews/(?P<slug>[a-z0-9-]+)` (public), returning `{ id, slug, title, desc, loc, start, end, format, status, areas: string[], open: int, windows: {signup_close, book_open, book_close} }`. Later tasks add signed-in fields.
  - JS: `window.CI.rev` (slug or `''`). `review-event.js` registers `SECTION('reviews.event', 'Review Event', fn)`, which is drawn instead of the list sections when `A.CI.rev` is set.

- [ ] **Step 1: Add the fixtures.** In `ci_e2e_events_ics()`:
  - Give `e2e-review` the line `CATEGORIES:Meeting`.
  - Add `[ 'Virtual Portfolio Reviews', 6, 18, 'https://illinois.zoom.us/j/1', 'Online reviews.', 'e2e-vreview' ]`, also with `CATEGORIES:Meeting` and `RRULE:FREQ=WEEKLY;COUNT=2`.

  To do this, extend the tuple with optional `cats` and `rrule` elements and emit `CATEGORIES:`/`RRULE:` only when they're set.

- [ ] **Step 2: Write the failing e2e test.** Create `22-portfolio-reviews.spec.js` with `test.describe('Review Event pages')`:
  - `'the reviews page links each date to its own page'`: open `/events/portfolio-reviews/`, then:

    ```js
    expect(await page.locator('a[href*="/events/portfolio-reviews/"]').count()).toBeGreaterThanOrEqual(3);
    ```

    That's 1 in-person and 2 virtual dates.
  - `'a Review Event page shows its details, with no script errors'`: use `watchErrors(page)`, follow the first link, then:

    ```js
    await expect(page.locator('h1')).toContainText('Portfolio Review Night');
    await expect(page.locator('.rev-format')).toHaveText(/In person/);
    ```

    `page.locator('.rev-open')` is visible, and `.ci-snapshot` is absent from the HTML.
  - `'each date of a series has its own page'`: the two "Virtual Portfolio Reviews" links differ, and each page shows `.rev-format` with "On Zoom".
  - `'an unknown Review Event is a 404'`: `page.goto('/events/portfolio-reviews/2000-01-01-nothing/')` responds with status 404.
  - `'the public API hides people and links'`: GET `/wp-json/ci/v1/reviews/<slug>` while signed out, then:

    ```js
    expect(body.reviewers).toBeUndefined(); expect(body.zoom).toBeUndefined();
    ```

- [ ] **Step 3: Run it and confirm it fails.** Run `npx playwright test --config tests/e2e/playwright.config.js 22-portfolio-reviews`. Expected: FAIL on the link count.

- [ ] **Step 4: Implement.**
  - **Rewrite.** On `init`, register `add_rewrite_rule( '^' . <reviews page path> . '/([a-z0-9-]+)/?$', 'index.php?page_id=<id>&ci_rev=$matches[1]', 'top' )`. Read the page id from `get_option( 'ci_pages' )['reviews']`. Flush once when the stored rule's signature (page id + path) changes, saving it in option `cic_rev_rewrite`.
  - **404s.** On `template_redirect`, set a 404 if `ci_rev` is present and `cic_rev_event()` returns null or a cancelled row.
  - **Title.** Filter `document_title_parts` with the event's title.
  - **Snapshots.** `ci_snapshot_*` returns early when `get_query_var( 'ci_rev' )` is set.
  - **The section.** `review-event.js` draws the heading (eyebrow "Portfolio review", h1 title, date and time, `.rev-format`, location), the Webtools description, a "How it works" list using `T('Review event|…')` wording, and `.rev-open` ("N times open" or "Booking opens <date>").
  - Run `node tools/site-text.js`.

- [ ] **Step 5: Run the tests and confirm they pass.** Run `npx playwright test --config tests/e2e/playwright.config.js 22-portfolio-reviews 01-public 13-features-in-blocks 17-scripts 02-snapshots`. Expected: all pass. 01, 13, 17 and 02 are rerun because the fixture and section files changed. Then run `php dev/checks.php`, `node tools/site-text.js --check` and `vendor/bin/phpcs`.

- [ ] **Step 6: Commit and release.** Commit, add a `22-portfolio-reviews` row to `tests/e2e/README.md`, and set `VERSION` to `1.33.0`.

---

## Milestone 2: Reviewers (release 1.34.0)

### Task 3: Expertise Areas and Reviewer sign-up

**Files:**
- Create: `careers-industry-core/inc/reviews/reviewers.php`
- Modify:
  - `careers-industry-core/inc/reviews/rest.php`
  - `careers-industry/assets/js/sections/review-event.js`
  - `careers-industry-core/inc/privacy.php`: add group `rev_reviewers` ("Portfolio review sign-ups"), exported and erased by email or user ID.
  - `tests/e2e/setup.sh`: `wp user create reviewer reviewer@illinois.edu --role=ci_faculty --user_pass=reviewer-e2e-Pass1! --first_name=Rae --last_name=Viewer`, then mark the account approved the way setup marks `student`.
  - `tests/e2e/helpers.js`: add `reviewer` to `USERS`.
  - `tests/e2e/specs/16-privacy.spec.js`
- Test: `dev/checks.php`, `22-portfolio-reviews.spec.js`

**Interfaces:**
- Consumes: `cic_rev_event()`, `cic_rev_windows()` (Task 5 defines it; until then this task may use `start - close_hours*3600` inline and switch to `cic_rev_windows()` in Task 5).
- Produces:
  - `cic_rev_areas(): string[]`: option `cic_rev_areas`. Defaults: `[ 'Industrial Design', 'Graphic Design', 'UI/UX', 'Branding', 'Packaging', 'Illustration', 'Motion', 'Service Design', 'Marketing', 'Internship-ready', 'Job-ready', 'Grad school' ]`.
  - `cic_rev_reviewer_clean( array $in, array $areas ): array`, returning `[ $clean, $errors ]`. Fields: `name` (required, ≤ 120), `email` (required, valid), `org` (≤ 120), `title` (≤ 120), `bio` (≤ 600), `areas` (≥ 1, each in `$areas`), `public` (bool), `mode` (`'room'|'zoom'`, required only when the format is hybrid). Errors are keyed by field.
  - `cic_rev_signup( string $event_id, array $clean, int $uid ): int|WP_Error`. It sets `status = approved` when `$uid` is an approved faculty, employer, community or alumni account and the event's `approve_all` is off; otherwise `pending`. It sets `token` for accounts without a user ID. It sets `room` to the next free number among `zoom` Reviewers on the event when the mode is `zoom` (`virtual` events always use `zoom`). The same email twice for the same event is a `WP_Error` with code `cic_rev_dupe`.
  - `POST ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers`:
    - Public, for sign-ups without an account: honeypot field `website`, `cic_rate_ok( 'rev_signup', 5, HOUR_IN_SECONDS )`, `cic_send_cap()`.
    - Signed in: prefilled from the account, and `email` is forced to the account's email.
    - Refused after the sign-up window closes.

- [ ] **Step 1: Write the failing checks.** Lift `cic_rev_reviewer_clean`, then:

  ```php
  [ $c, $e ] = cic_rev_reviewer_clean( [ 'name' => "Jo\r\nBcc: x@y", 'email' => 'jo@example.com', 'areas' => [ 'UI/UX', 'Nope' ], 'bio' => str_repeat( 'a', 700 ) ], [ 'UI/UX' ] );
  check( 'reviewer clean: no line breaks in name', strpbrk( $c['name'], "\r\n" ) === false );
  check( 'reviewer clean: unknown areas dropped', $c['areas'] === [ 'UI/UX' ] );
  check( 'reviewer clean: bio capped at 600', strlen( $c['bio'] ) === 600 );
  [ , $e ] = cic_rev_reviewer_clean( [ 'name' => '', 'email' => 'x', 'areas' => [] ], [ 'UI/UX' ] );
  check( 'reviewer clean: required fields reported', isset( $e['name'], $e['email'], $e['areas'] ) );
  ```

- [ ] **Step 2: Write the failing e2e tests.** Add `test.describe('Reviewers')`:
  - `'an approved faculty member signs up in one click and is listed'`:
    - `login(page,'reviewer')`, open the in-person Review Event page, click `.rev-volunteer`, choose areas "UI/UX" and "Packaging", submit.
    - Expect `.rev-mine` to contain "You're reviewing".
    - Then `login(page,'student')`, open the same page, and expect `.rev-reviewers` to contain "Rae Viewer".
  - `'a reviewer without an account waits for approval'`:
    - Signed out, fill in the form with name `<img src=x onerror=window.__x=1>Pat`, a new email and areas, then submit.
    - Expect the "Thanks: we'll email you" message.
    - `waitForMail(request, /Portfolio review/)` reaches the email address.
    - As the student, `.rev-reviewers` does not contain "Pat", and `await page.evaluate(() => window.__x)` is `undefined`.
  - `'the same email can't sign up twice'`: a second POST with the same email to the same event returns 400 with code `cic_rev_dupe`.
  - `'sign-up is closed in the last 24 hours'`: use a test route `POST /ci-e2e/v1/rev-shift/<event_id>` with `{ hours: 12 }` that sets the row's `start_ts` to now + 12h. Add this route to the mu-plugin. The POST then returns 400.
  - In `16-privacy.spec.js`, the export for the no-account Reviewer's email includes "Portfolio review sign-ups".

- [ ] **Step 3: Run them and confirm they fail.** Run `php dev/checks.php` and `npx playwright test --config tests/e2e/playwright.config.js 22-portfolio-reviews 16-privacy`. Expected: FAIL.

- [ ] **Step 4: Implement** the interfaces above.
  - The section draws:
    - the sign-up form, with an area chip group, the bio, the "list my name publicly" checkbox, and a Reviewer Mode choice for hybrid events;
    - `.rev-reviewers`, cards for approved Reviewers, sent only to signed-in users;
    - `.rev-mine`, the viewer's own sign-up.
  - The GET route adds `reviewers` for signed-in users. Each entry has `id, name, title, org, bio, areas, mode, room, open` (count of open Slots). A Reviewer with `public = 0` appears only to Administrators and to students who can book them, so they can still be booked. The public `areas` list is the union of approved Reviewers' areas.
  - The no-account confirmation email is `rev_reviewer_received` (Task 8 adds the definition; send it through `cic_email_queue` now, and Task 8 makes sure the ID is defined).

- [ ] **Step 5: Run the tests and confirm they pass.** Same commands as Step 3, plus `phpcs` and `node tools/site-text.js`.

- [ ] **Step 6: Commit.**

### Task 4: Availability, copying to a series, and managing a sign-up

**Files:**
- Modify:
  - `careers-industry-core/inc/reviews/reviewers.php`
  - `careers-industry-core/inc/reviews/rest.php`
  - `careers-industry/assets/js/sections/review-event.js`
  - `careers-industry/assets/js/account.js`: Reviewers get a "Portfolio reviews" tab listing their sign-ups, with links to the event pages.
  - `careers-industry-core/inc/accounts/rest.php`: `cic_me_data()` adds `reviews.reviewing`.
- Test: `22-portfolio-reviews.spec.js`

**Interfaces:**
- Consumes: `cic_rev_slots()` from Task 5; booked Slots are read straight from the `sessions` table (`status = booked`). To keep this task self-contained, implement `cic_rev_slots()` here, in `sessions.php`, with Task 5's signature and checks, and let Task 5 add booking.
- Produces:
  - `cic_rev_set_slots( int $reviewer_id, int[] $slots ): true|WP_Error`. It keeps only valid Slot starts for the event. It refuses with code `cic_rev_booked` and `data.slots` = the booked starts being removed, when any of them is booked.
  - `cic_rev_copy_slots( int $reviewer_id ): int[]`. It signs the same person up for every other upcoming, active Review Event in the same series that they haven't joined. Each new sign-up uses the same profile, and the same local times where a Slot with that time exists on that date. It returns the new reviewer IDs.
  - `cic_rev_reviewer_can( int $reviewer_id, int $uid, string $token ): bool`. True for the owner's user ID, a matching `hash_equals` token, or `manage_options`.
  - `PATCH ci/v1/reviews/reviewer/(?P<rid>\d+)`: body `{ slots?, profile fields?, token? }`.
  - `POST ci/v1/reviews/reviewer/(?P<rid>\d+)/copy`.
  - `DELETE ci/v1/reviews/reviewer/(?P<rid>\d+)`: withdraw. Implemented in Task 7.
  - **Manage link** for no-account Reviewers: `<sub-page URL>?r=<rid>&t=<token>`. The section reads these parameters and sends `token` with each call.

- [ ] **Step 1: Write the failing e2e tests.** Add to `describe('Reviewers')`:
  - `'a reviewer ticks the times they offer'`: as `reviewer`, the Availability grid `.rev-slots input[type=checkbox]` has `count === 6` (2 hours ÷ 20 minutes). Tick the first 3 and save. Reload: 3 are checked. As the student, Rae's card shows "3 times open".
  - `'a booked time can't be unticked'`: depends on Task 6, so mark it `test.fixme` until then. Untick a booked Slot, save, and expect `.rev-err` to contain "already booked".
  - `'copy to the other dates in the series'`: as `reviewer`, sign up on the first "Virtual Portfolio Reviews" date, tick 2 Slots and click `.rev-copy`. The second date's page shows `.rev-mine` with 2 times.
  - `'a reviewer without an account manages their sign-up from the email link'`:
    - Approve the pending Reviewer from Task 3 through the admin screen (Task 9), or through the REST test helper `POST /ci-e2e/v1/rev-approve/<rid>` until Task 9 exists.
    - Follow `linkIn(mail, /\?r=\d+&t=/)` from `rev_reviewer_approved` and tick 2 Slots.
    - The same URL with a wrong `t` shows "This link doesn't work".

- [ ] **Step 2: Run them and confirm they fail.**

- [ ] **Step 3: Implement.** The grid uses `cic_rev_slots()` for the event's Slots, labelled in local time (`g:i a`), and stores ticked starts as JSON in `reviewers.slots`.

- [ ] **Step 4: Run the tests and confirm they pass.** Also run `php dev/checks.php` and `phpcs`.

- [ ] **Step 5: Commit, and release.** Set `VERSION` to `1.34.0`.

---

## Milestone 3: Booking (release 1.35.0)

### Task 5: Slots, windows, ranking and booking rules

**Files:**
- Create: `careers-industry-core/inc/reviews/sessions.php` (if Task 4 didn't)
- Test: `dev/checks.php`

**Interfaces:**
- Produces (all pure, with no `$wpdb`):
  - `cic_rev_slots( int $start, int $end, bool $allday, int $len_min, int $gap_min, DateTimeZone $tz ): int[]`:
    - `$end <= $start` → `$end = $start + 7200`.
    - `$allday` → 09:00–17:00 local on the start date.
    - Slots step by `len+gap` minutes from `$start`, and only whole Slots are kept.
  - `cic_rev_windows( int $start, array $settings ): array`, returning `[ 'book_open' => $start - book_days*86400, 'close' => $start - close_hours*3600 ]`.
  - `cic_rev_rank( array $reviewers, array $areas ): array`. It sorts by matched-area count (desc), then open-Slot count (desc), then name (asc). Reviewers with 0 open Slots go last. Each output item gains `match` (an int).
  - `cic_rev_book_check( array $ctx ): string`, returning `''` when the booking is OK, otherwise an error code. `$ctx` holds `now, windows, slot, len_min, reviewer (status, slots), taken (slot_ts[] booked with this reviewer), mine (int[] slot starts of the student's booked sessions at this event), per_student, has_portfolio, note`. Codes, checked in this order:

    | Code | Condition |
    |---|---|
    | `not_open` | before `book_open` |
    | `closed` | after `close` |
    | `reviewer` | Reviewer not approved |
    | `slot` | Reviewer doesn't offer that Slot |
    | `taken` | Slot already booked with this Reviewer |
    | `limit` | student already has `per_student` sessions |
    | `overlap` | `abs( slot − mine[i] ) < len_min*60` |
    | `portfolio` | no portfolio |
    | `note` | empty note |

- [ ] **Step 1: Write the failing checks.** `$t` is a fixed 17:00 Chicago timestamp.

  ```php
  check( 'slots: 2h of 20 min = 6', count( cic_rev_slots( $t, $t + 7200, false, 20, 0, $tz ) ) === 6 );
  check( 'slots: gap 5 → 5 whole slots', count( cic_rev_slots( $t, $t + 7200, false, 20, 5, $tz ) ) === 5 );
  check( 'slots: no end → 2 hours', count( cic_rev_slots( $t, 0, false, 20, 0, $tz ) ) === 6 );
  check( 'slots: all day → 9 to 5', wp_date( 'H:i', cic_rev_slots( $t, $t, true, 30, 0, $tz )[0], $tz ) === '09:00' && count( cic_rev_slots( $t, $t, true, 30, 0, $tz ) ) === 16 );
  check( 'slots: odd start kept', wp_date( 'i', cic_rev_slots( $t + 420, $t + 7200, false, 20, 0, $tz )[0], $tz ) === '07' );
  check( 'windows: defaults', cic_rev_windows( $t, [ 'book_days' => 7, 'close_hours' => 24 ] ) === [ 'book_open' => $t - 604800, 'close' => $t - 86400 ] );
  $r = cic_rev_rank( [ [ 'name' => 'B', 'areas' => [ 'UI/UX' ], 'open' => 2 ], [ 'name' => 'A', 'areas' => [ 'UI/UX', 'Packaging' ], 'open' => 1 ], [ 'name' => 'C', 'areas' => [ 'UI/UX', 'Packaging' ], 'open' => 0 ] ], [ 'UI/UX', 'Packaging' ] );
  check( 'rank: most matched first, full last', array_column( $r, 'name' ) === [ 'A', 'B', 'C' ] );
  $ok = [ 'now' => $t - 2 * 86400, 'windows' => [ 'book_open' => $t - 604800, 'close' => $t - 86400 ], 'slot' => $t, 'len_min' => 20, 'reviewer' => [ 'status' => 'approved', 'slots' => [ $t, $t + 1200 ] ], 'taken' => [], 'mine' => [], 'per_student' => 2, 'has_portfolio' => true, 'note' => 'Case studies' ];
  check( 'book check: ok', cic_rev_book_check( $ok ) === '' );
  foreach ( [
  	'not_open'  => [ 'now' => $t - 8 * 86400 ],
  	'closed'    => [ 'now' => $t - 3600 ],
  	'reviewer'  => [ 'reviewer' => [ 'status' => 'pending', 'slots' => [ $t ] ] ],
  	'slot'      => [ 'slot' => $t + 2400 ],
  	'taken'     => [ 'taken' => [ $t ] ],
  	'limit'     => [ 'mine' => [ $t + 3600, $t + 4800 ] ],
  	'overlap'   => [ 'mine' => [ $t + 600 ] ],
  	'portfolio' => [ 'has_portfolio' => false ],
  	'note'      => [ 'note' => '  ' ],
  ] as $code => $over ) check( "book check: $code", cic_rev_book_check( array_merge( $ok, $over ) ) === $code );
  ```

- [ ] **Step 2: Run the checks and confirm they fail.** Run `php dev/checks.php`.
- [ ] **Step 3: Implement the four functions.**
- [ ] **Step 4: Run the checks and confirm they pass.** Expected: `All N checks passed`.
- [ ] **Step 5: Commit.**

### Task 6: Students book, edit and cancel

**Files:**
- Modify:
  - `careers-industry-core/inc/reviews/sessions.php`
  - `careers-industry-core/inc/reviews/rest.php`
  - `careers-industry/assets/js/sections/review-event.js`
  - `careers-industry/assets/js/account.js`: the student's "Portfolio reviews" tab lists upcoming and past Review Sessions with Reviewer, time, place or Reviewer Room, a cancel button, and an edit form for the note, URL and PDF.
  - `careers-industry-core/inc/accounts/rest.php`: `cic_me_data()` adds `reviews.sessions`.
  - `careers-industry-core/inc/privacy.php`: add group `rev_sessions` ("Portfolio review sessions").
  - `tests/e2e/specs/16-privacy.spec.js`
- Test: `22-portfolio-reviews.spec.js`

**Interfaces:**
- Consumes: Task 5's functions; `cic_rev_reviewer_can()` (Task 4); `cic_files()` and `cic_file_url()` (`inc/accounts/files.php`); `cic_student_terms_ok()` (`inc/accounts/directory.php`).
- Produces:
  - `cic_rev_book( int $student_id, int $reviewer_id, int $slot_ts, array $share ): int|WP_Error`.
    - `$share` is `[ 'areas' => string[], 'note' => string (≤ 1000), 'url' => https URL or '', 'pdf' => bool ]`. `pdf` is only allowed when the student has a stored `portfolio` file.
    - It runs inside `cic_lock( 'rev_book_' . $event_id )`, rebuilds `$ctx` from the database, and calls `cic_rev_book_check()`. It maps codes to user messages, e.g. `taken` → "That time was just taken. Pick another."
    - On success it fires `do_action( 'cic_rev_booked', $session_id )`.
  - `cic_rev_session_update( int $sid, int $uid, array $share ): true|WP_Error`. Owner only, until the Slot starts.
  - `cic_rev_cancel( int $sid, int $actor_uid, string $by ): true|WP_Error`. `$by` is `'student'|'reviewer'|'staff'`. A student may cancel until `close`; Reviewers and staff any time before the Slot. It fires `do_action( 'cic_rev_cancelled', $sid, $by )`.
  - **Portfolio access.** Add a `cic_file_can_view` filter: `$slot === 'portfolio'` and the viewer is the user behind a Reviewer with a `booked` session with this student whose Slot ends within the last 14 days or later, and the viewer has `cic_student_terms_ok()`.
  - `GET ci/v1/reviews/session/(?P<sid>\d+)/portfolio?token=` redirects to `cic_file_url()` for a no-account Reviewer holding a valid token. It is logged with `cic_log( 'rev_file', $student_id, … )`.
  - Routes:
    - `POST ci/v1/reviews/(?P<id>[a-f0-9]{32})/book` takes `{ reviewer, slot, areas, note, url, pdf }` and requires a signed-in student.
    - `PATCH ci/v1/reviews/session/(?P<sid>\d+)` edits what's shared.
    - `DELETE ci/v1/reviews/session/(?P<sid>\d+)` cancels; it accepts `token` for no-account Reviewers.
  - The GET event route adds `mine` (the viewer's sessions) for students, and `open` on each Reviewer.

- [ ] **Step 1: Write the failing e2e tests.** Add `test.describe('Booking')` with `test.describe.configure({ mode: 'serial' })`:
  - `'a student filters by area, sees the best match first and books'`:
    - As `student`, upload a portfolio PDF first (reuse the files upload helper used in `08-security`).
    - Tick area "Packaging". The first `.rev-reviewer` is "Rae Viewer".
    - Choose the first open time, fill in the note "Packaging case study", tick "Use my portfolio PDF" and book.
    - `.rev-mine` shows "Your review" with the time.
    - `/account/#reviews` lists it.
  - `'booking needs a portfolio and a note'`: a POST without `note` returns 400 and `fields.note`.
  - `'one review per student by default'`: a second POST with another Slot returns 400 and the message `/one review/`.
  - `'two students can't take the same time'`:
    - Create `student2` through the existing test helpers. If none exists, add `wp user create student2 …` to `setup.sh`.
    - Fire both POSTs for the same reviewer and Slot with `Promise.all`.
    - Exactly one returns 200; the other returns 400 with `/just taken/`.
  - `'the reviewer can open the student's portfolio; another reviewer can't'`:
    - As `reviewer` (after accepting the student terms), `/account/#reviews` lists the session with a portfolio link that opens `application/pdf`.
    - As `admin`'s test of `cic_file_can_view` for an unrelated faculty user, through `GET /ci-e2e/v1/can-view?viewer=…&owner=…&slot=portfolio`, the result is `false`. Add this route to the mu-plugin.
  - `'the student cancels and the time reopens'`: cancel from the account tab. The Reviewer's card shows the same number of open times as before booking.
  - Turn Task 4's `'a booked time can't be unticked'` back on (remove `fixme`).
  - In `16-privacy.spec.js`, the export for `student@illinois.edu` includes "Portfolio review sessions", and erasing it removes them.

- [ ] **Step 2: Run them and confirm they fail.**
- [ ] **Step 3: Implement** the interfaces and UI. A Review Session the student can't book shows the reason inline (`.rev-err`).
- [ ] **Step 4: Run the tests and confirm they pass.** Run `npx playwright test --config tests/e2e/playwright.config.js 22-portfolio-reviews 16-privacy 08-security`, then `php dev/checks.php` and `phpcs`.
- [ ] **Step 5: Commit.**

### Task 7: Reviewer cancellations and the waitlist

**Files:**
- Modify: `careers-industry-core/inc/reviews/sessions.php`, `careers-industry-core/inc/reviews/reviewers.php`, `careers-industry-core/inc/reviews/rest.php`, `careers-industry/assets/js/sections/review-event.js`, `careers-industry-core/inc/privacy.php` (group `rev_waitlist`)
- Test: `22-portfolio-reviews.spec.js`

**Interfaces:**
- Consumes: `cic_rev_cancel()` (Task 6).
- Produces:
  - `cic_rev_withdraw( int $reviewer_id, int $actor_uid, string $token ): true|WP_Error`. It sets `status='withdrawn'`, cancels each booked session with `$by='reviewer'`, and fires `do_action( 'cic_rev_withdrawn', $reviewer_id )`.
  - `cic_rev_wait_join( string $event_id, int $uid ): true|WP_Error`, only when the event has 0 open Slots. `cic_rev_wait_leave( string $event_id, int $uid ): void`.
  - `cic_rev_slot_opened( string $event_id ): void`. Hooked to `cic_rev_cancelled` and to Availability being added. If booking is open, it fires `do_action( 'cic_rev_notify_wait', $event_id, $user_ids )` for everyone not notified in the last hour and sets `notified`.
  - **Rebook link.** `cic_rev_rebook_url( int $sid ): string` returns the sub-page URL with `#book`. A student whose session the Reviewer cancelled may book even if `per_student` was reached at the time of the cancellation; this works because cancelled sessions don't count toward the limit.
  - Routes: `DELETE ci/v1/reviews/reviewer/(?P<rid>\d+)` and `POST|DELETE ci/v1/reviews/(?P<id>[a-f0-9]{32})/waitlist`.

- [ ] **Step 1: Write the failing e2e tests** in `describe('Booking')`:
  - `'a reviewer withdraws and their student can rebook'`:
    - The student books.
    - The Reviewer clicks `.rev-withdraw` and confirms.
    - The student's `/account/#reviews` shows "Cancelled by the reviewer" with a "Book another time" link.
    - `waitForMail(request, /cancel/i)` to the student contains `#book`.
  - `'a full event offers the waitlist, and a freed time is announced'`:
    - Use `rev-shift` to give the event a single Reviewer with 1 Slot, and have `student2` book it.
    - As `student`, `.rev-wait` is visible. Join it.
    - `student2` cancels, then `waitForMail(request, /time opened/i)` to `student@illinois.edu`.

- [ ] **Step 2: Run them and confirm they fail.** **Step 3: Implement.** **Step 4: Run the tests and confirm they pass.**
- [ ] **Step 5: Commit, and release.** Set `VERSION` to `1.35.0`.

---

## Milestone 4: Emails and staff tools (release 1.36.0)

### Task 8: Emails, calendar invites, reminders and the day schedule

**Files:**
- Create: `careers-industry-core/inc/reviews/notify.php`
- Modify: `careers-industry-core/inc/accounts/core.php` (the `cic_acct_daily` handler calls `cic_rev_daily()` when it exists)
- Test: `dev/checks.php`, `22-portfolio-reviews.spec.js`, `10-emails.spec.js`

**Interfaces:**
- Consumes: the actions `cic_rev_alert`, `cic_rev_booked`, `cic_rev_cancelled`, `cic_rev_withdrawn` and `cic_rev_notify_wait`; `cic_email_def`/`cic_email`/`cic_email_queue` (`inc/emails.php`); `cic_ics_escape` (`inc/advising.php`); `cic_notify_to()`.
- Produces:
  - Email definitions, all in group `'Portfolio reviews'`:

    | ID | To | Required vars |
    |---|---|---|
    | `rev_reviewer_received` | no-account Reviewer | `{event}`, `{when}` |
    | `rev_reviewer_approved` | Reviewer | `{event}`, `{when}`, `{manage_link}` |
    | `rev_reviewer_declined` | Reviewer | `{event}` |
    | `rev_booked_student` | student | `{reviewer}`, `{when}`, `{where}`, `{event_link}` |
    | `rev_booked_reviewer` | Reviewer | `{student}`, `{when}`, `{note}`, `{portfolio_link}` |
    | `rev_cancelled_student` | Reviewer, when a student cancels | `{student}`, `{when}` |
    | `rev_cancelled_reviewer` | student, when the Reviewer cancels | `{reviewer}`, `{when}`, `{rebook_link}` |
    | `rev_reminder_student` | student | `{reviewer}`, `{when}`, `{where}` |
    | `rev_schedule_reviewer` | Reviewer, the day before | `{event}`, `{schedule}` (a rendered list) |
    | `rev_slot_open` | waitlist | `{event}`, `{event_link}` |
    | `rev_link_changed` | everyone with a virtual session | `{event}`, `{where}` |
    | `rev_event_cancelled` | everyone booked, and approved Reviewers | `{event}`, `{when}` |
    | `rev_staff_alert` | `cic_notify_to( 'reviews' )` | `{event}`, `{what}`, `{admin_link}` |

    Everything is queued except the two booking confirmations, which are sent immediately like sign-ups.
  - `{where}` is `cic_rev_where( array $event, array $reviewer ): string`:
    - `'room'` mode: the location, then `· <tbl>` if set.
    - `'zoom'` mode: `<Event Zoom Link> · Reviewer Room <n> (<name>)`. Before staff add the link: "Zoom link coming from staff".
  - `cic_rev_ics( array $event, array $session, array $reviewer, string $method ): string`. `$method` is `'REQUEST'|'CANCEL'`, with UID `rev-<sid>@<host>`. Every text field goes through `cic_ics_escape`. It is attached to both confirmations and to cancellations.
  - `cic_rev_daily(): void` queues `rev_reminder_student` and `rev_schedule_reviewer` for tomorrow's (local) sessions where `reminded = 0`, then sets `reminded = 1`.
  - `cic_rev_zoom_set( string $event_id, string $url ): void` (used by Task 9) saves the link and queues `rev_link_changed` when it changes and sessions exist.

- [ ] **Step 1: Write the failing checks.** Lift `cic_rev_ics` and `cic_ics_escape`, then build an invite for a Reviewer named `"Jo\r\nATTENDEE:evil"` with note `"a;b,c"`:

  ```php
  check( 'rev ics: one ATTENDEE line per person', substr_count( $ics, "\nATTENDEE" ) === 2 );
  check( 'rev ics: METHOD:CANCEL for a cancellation', strpos( cic_rev_ics( $ev, $s, $r, 'CANCEL' ), "METHOD:CANCEL" ) !== false );
  ```

- [ ] **Step 2: Write the failing e2e tests.**
  - In `22`, `describe('Emails')`:
    - `'booking emails both people, each with an invite'`: after a booking, `waitForMail` to the student has an `.ics` attachment containing `METHOD:REQUEST`. The Reviewer's email contains the note and a portfolio link.
    - `'the day before, reminders and the reviewer's schedule go out'`: `rev-shift` the event to now + 20 hours, `runCron(request,'cic_acct_daily')`, then mail to the Reviewer matches `/Your reviews tomorrow/` and lists the student's name. Running the cron again sends nothing new.
    - `'a moved event alerts staff once'`: add a mu-plugin option `ci_e2e_shift_review` that moves `e2e-review` by 30 minutes in the fixture. Set it, force a fetch (`runCron(request,'cic_ev_refresh')`), then `runCron(request,'cic_rev_hourly')` twice. Exactly one `rev_staff_alert` email arrives.
  - In `10-emails.spec.js`, the Settings › Email list includes "Portfolio reviews" with 13 emails.

- [ ] **Step 3: Run them and confirm they fail.** **Step 4: Implement.** **Step 5: Run the tests and confirm they pass.** Run `22-portfolio-reviews 10-emails` and `php dev/checks.php`.
- [ ] **Step 6: Commit.**

### Task 9: Staff screens

**Files:**
- Create: `careers-industry-core/inc/reviews/admin.php`
- Modify:
  - `careers-industry-core/inc/admin-menu.php`:
    - Events hub: tab `'reviews' => [ 'Portfolio reviews', 'cic_rev_admin_page' ]`.
    - Settings hub: tabs `'review-areas' => [ 'Expertise Areas', … ]` and `'review-survey' => [ 'Session Survey', … ]`. The survey tab is filled in Task 10.
    - The dashboard gets `cic_dash_card()` for Review Events with alerts or pending Reviewers.
  - `tests/e2e/specs/06-admin.spec.js` (new tabs open), `tests/e2e/specs/11-admin-workflow.spec.js`.
- Test: `22-portfolio-reviews.spec.js`

**Interfaces:**
- Consumes: everything above. `cic_rev_zoom_set()`, `cic_rev_cancel( …, 'staff' )`, and `cic_rev_book()` with a staff override that skips the `closed`, `limit` and `portfolio`/`note` checks for walk-ins. The override is a 5th parameter, `bool $staff = false`, added to `cic_rev_book`.
- Produces:
  - `cic_rev_admin_page()`:
    - **With no `ev`:** a table of upcoming Review Events (date, title, Event Format, Reviewers approved/pending, sessions booked/total Slots, an alert badge for `moved`/`missing`).
    - **With `ev=<id>`:**
      - **Alert box.** For `moved`, choose "Shift every time by Δ" or "Cancel this Review Event". For `missing`, choose "Cancel this Review Event" or "Keep it" (it goes back to `active` and is ignored until the feed changes again).
      - **Settings form.** The keys of `cic_rev_settings_defaults()`, plus the Event Zoom Link.
      - **Reviewers table.** Approve, decline, Reviewer Mode, Reviewer Room, table, public.
      - **Grid.** Rows are Reviewers, columns are Slots. Each cell is empty, offered, or booked (with the student's name). Each booked cell has a move form (to another offered, free cell), cancel, and check-in. Each offered cell has an "Add walk-in" form: choose a student by email.
      - **Links.** "Print run-of-show" (`&print=1`: a plain page, sorted by time, then Reviewer Room or table), and "Download CSV" (`cic_csv_safe` on every cell).
  - `cic_rev_shift( string $event_id ): void` moves the start and end to `new_start`/`new_end`, shifts every Reviewer's offered Slots and every booked session by the same Δ, and emails the people affected with updated invites (`REQUEST` with the same UID).
  - `cic_rev_cancel_event( string $event_id ): void` sets `status='cancelled'`, cancels every session (`$by='staff'`), and queues `rev_event_cancelled`.
  - Every action is a POST with `check_admin_referer( 'cic_rev_<action>' )` and `current_user_can( 'manage_options' )`, and reports through `cic_flash()`.

- [ ] **Step 1: Write the failing e2e tests.** Add `describe('Staff')`:
  - `'staff approve a reviewer and the student can book them'`: Events › Portfolio reviews › the event: approve "Pat". As the student, Pat's card appears.
  - `'staff set the Zoom link and everyone virtual is told'`: on a virtual event with one booking, save the link `https://illinois.zoom.us/j/999`. Mail to the student contains `j/999` and `Room 1`.
  - `'the grid moves a session and adds a walk-in'`: move the booked cell to the next offered cell. The student's account shows the new time. Add a walk-in for `student2`, and the cell shows their name.
  - `'shift a moved event'`: with `ci_e2e_shift_review` on, open the alert and click "Shift every time". The session's time is 30 minutes later, and the student receives an updated invite.
  - `'the CSV is safe'`: a Reviewer named `=HYPERLINK("x")` appears in the CSV as `'=HYPERLINK`.
  - In `06-admin`, the new tabs open without PHP errors.

- [ ] **Step 2: Run them and confirm they fail.** **Step 3: Implement.** **Step 4: Run the tests and confirm they pass.** Run `22-portfolio-reviews 06-admin 11-admin-workflow 07-accessibility`.
- [ ] **Step 5: Commit, and release.** Set `VERSION` to `1.36.0`.

---

## Milestone 5: Session Survey (release 1.37.0)

### Task 10: Survey questions and the editor

**Files:**
- Create: `careers-industry-core/inc/reviews/survey.php`
- Modify: `careers-industry-core/inc/reviews/admin.php` (the `review-survey` settings tab), `careers-industry-core/assets/admin.js` (drag-to-reorder, plus up/down buttons for keyboard users)
- Test: `dev/checks.php`, `22-portfolio-reviews.spec.js`

**Interfaces:**
- Produces:
  - Option `cic_rev_survey`, an ordered list of questions:
    - `{ id: string (sanitize_key, unique, generated for new ones as 'q'.<6 hex>), who: 'student'|'reviewer'|'both', type: 'rating'|'yesno'|'choice'|'short'|'long', label: string (≤ 255), options: string[] (choice only, 2–10), required: bool, builtin: '' | 'attend_student' | 'attend_reviewer' | 'notes' }`.
  - `cic_rev_survey_defaults(): array`, in this order:
    1. `attend_student`: who `student`, yesno, "Did your reviewer attend?", required.
    2. `useful`: who `student`, rating, "How useful was your review?", required.
    3. `staff_s`: who `student`, long, "Anything you'd like Careers staff to know?".
    4. `attend_reviewer`: who `reviewer`, yesno, "Did the student attend?", required.
    5. `prepared`: who `reviewer`, rating, "How prepared was the student?", required.
    6. `notes`: who `reviewer`, long, "Notes for the student (they'll see these; staff won't)", builtin `notes`.
    7. `staff_r`: who `reviewer`, long, "Anything you'd like Careers staff to know?".
  - `cic_rev_survey_questions(): array` returns the saved list, or the defaults.
  - `cic_rev_survey_clean( array $new, array $old ): array`, returning `[ $clean, $errors ]`. Rules:
    - Each builtin present in `$old` must still be present (it can't be deleted). A missing one is put back at its old position, with the error `"<label>" can't be deleted`.
    - A builtin's `type` and `who` are forced to their old values.
    - Labels are required. `choice` needs 2–10 non-empty options. Unknown types are dropped. IDs are unique.
  - The settings tab lists questions in order. Each row has label, type, audience, required and options fields, plus delete (hidden for builtins). There is an "Add question" button and Save.

- [ ] **Step 1: Write the failing checks.** Lift `cic_rev_survey_clean` and `cic_rev_survey_defaults`, then:

  ```php
  $old = cic_rev_survey_defaults();
  [ $c, $e ] = cic_rev_survey_clean( array_values( array_filter( $old, fn( $q ) => $q['builtin'] !== 'notes' ) ), $old );
  check( 'survey: builtin notes cannot be deleted', in_array( 'notes', array_column( $c, 'builtin' ), true ) && $e );
  $x = $old; $x[0]['type'] = 'short'; $x[0]['label'] = 'Did they come?';
  [ $c ] = cic_rev_survey_clean( $x, $old );
  check( 'survey: builtin keeps its type, takes new wording', $c[0]['type'] === 'yesno' && $c[0]['label'] === 'Did they come?' );
  $x = array_reverse( $old );
  [ $c ] = cic_rev_survey_clean( $x, $old );
  check( 'survey: reorder kept', array_column( $c, 'id' ) === array_column( $x, 'id' ) );
  [ , $e ] = cic_rev_survey_clean( array_merge( $old, [ [ 'id' => '', 'who' => 'student', 'type' => 'choice', 'label' => 'Pick', 'options' => [ 'one' ], 'required' => false, 'builtin' => '' ] ] ), $old );
  check( 'survey: choice needs 2 options', (bool) $e );
  ```

- [ ] **Step 2: Write the failing e2e test.** `describe('Session Survey')` › `'admins add, reword, reorder and delete questions'`:
  - In Settings › Session Survey, add a short-text question "What should we change?" for both audiences and move it to the top with "Move up".
  - Reword "How useful was your review?" to "How helpful was it?".
  - Delete `staff_s`, then save and reload.
  - The order and wording persist.
  - The "notes" row has no delete button.

- [ ] **Step 3: Run them and confirm they fail.** **Step 4: Implement.** **Step 5: Run the tests and confirm they pass.** Also run `07-accessibility` if it covers admin screens, plus `06-admin`.
- [ ] **Step 6: Commit.**

### Task 11: Sending, answering, Review Notes and No-shows

**Files:**
- Modify:
  - `careers-industry-core/inc/reviews/survey.php`, `notify.php` and `rest.php`.
  - `careers-industry/assets/js/sections/review-event.js`: the survey form drawn when `?survey=<sid>&w=<who>&t=<sig>` is present.
  - `careers-industry/assets/js/account.js`: the student's tab shows Review Notes under past sessions.
  - `careers-industry-core/inc/reviews/admin.php`: per-event survey results and No-show counts, and a No-show count on `cic_accounts_one()`'s person screen through a filter or a direct call.
  - `careers-industry-core/inc/privacy.php`: group `rev_answers` ("Portfolio review surveys").
- Test: `22-portfolio-reviews.spec.js`, `16-privacy.spec.js`

**Interfaces:**
- Consumes: `cic_rev_survey_questions()` (Task 10); `cic_rev_hourly` (Task 1); `cic_sign`/`cic_verify`.
- Produces:
  - Emails `rev_survey` (`{when}`, `{other}`, `{survey_link}`), `rev_survey_reminder` (same vars) and `rev_notes_ready` (to the student: `{reviewer}`, `{account_link}`). That makes 16 emails in the group; update the `10-emails` count.
  - `cic_rev_survey_link( int $sid, string $who ): string`: the sub-page URL `?survey=<sid>&w=<who>&t=<cic_sign( 'rev-survey|'.$sid.'|'.$who )>`.
  - `cic_rev_survey_tick( int $now ): void`, run by `cic_rev_hourly`:
    - Sessions with `status='booked'`, `survey=0` and `slot_ts + len*60 + 3600 <= $now` → queue `rev_survey` to both people and set `survey=1`.
    - Sessions with `survey=1`, sent at least 24h ago (use `updated`), and an unanswered side → queue `rev_survey_reminder` to that side and set `survey=2`.
  - `GET|POST ci/v1/reviews/survey/(?P<sid>\d+)` with `w` and `t`. GET returns the questions for that audience, with `{other}` filled in. POST saves one `answers` row per question, with `q_label`/`q_type` copied from the question as it is now. It refuses a second submission for the same side (409). A non-empty `notes` answer fires `rev_notes_ready`.
  - `cic_rev_noshows( array $filter ): array`, returning `[ 'student' => int, 'reviewer' => int ]`. `$filter` is `[ 'event_id' ]`, `[ 'user_id' ]` or `[ 'email' ]`. The student-side `attend_student = no` answers count Reviewer No-shows, and vice versa. Results come from `answers.q_id` via the builtins' IDs.
  - **Staff never see notes.** Admin results views and CSV exclude rows whose `q_id` is the `notes` builtin's ID.

- [ ] **Step 1: Write the failing e2e tests.** Add to `describe('Session Survey')`:
  - `'after a session both people get the survey, and notes reach the student'`:
    - Book, then use a test route `POST /ci-e2e/v1/rev-age/<sid>` to set `slot_ts` to now − 2h, and `runCron(request,'cic_rev_hourly')`.
    - Both people get `rev_survey` emails. Follow the Reviewer's link: answer "Did the student attend?" = No and notes = "Tighten the case study intro", then submit.
    - The student gets `rev_notes_ready`, and `/account/#reviews` shows the note.
  - `'staff see answers and No-shows, never the notes'`: the event's admin screen shows "Student No-shows: 1" and does not contain "Tighten the case study intro".
  - `'an answer keeps its wording'`: reword "How prepared was the student?" in settings. The stored answer still shows the old wording on the admin screen.
  - `'a survey link can't be reused or forged'`: a second POST returns 409. A POST with `t` changed by one character returns 403.
  - `'one reminder, the next day'`: age the `updated` value by 25h with the test route, run the cron twice, and expect exactly 1 `rev_survey_reminder` to the student, who didn't answer.
  - In `16-privacy`, the export includes "Portfolio review surveys" for both the student and the Reviewer, and erasure removes them.

- [ ] **Step 2: Run them and confirm they fail.** **Step 3: Implement.** **Step 4: Run the tests and confirm they pass.** Run `22-portfolio-reviews 16-privacy 10-emails`, then `php dev/checks.php`, `phpcs` and `node tools/site-text.js --check`.
- [ ] **Step 5: Finish the docs.**
  - In `docs/editing.md`, add a "Portfolio reviews" section on how staff run one: the category, the settings, approving Reviewers, the Zoom link and breakout rooms named after Reviewer Rooms, the grid, check-in and the survey.
  - In `docs/developing.md`, add a "Portfolio reviews" paragraph pointing at `inc/reviews/` and the ADRs.
  - In `tests/e2e/shard.sh`, balance shard times if spec 22 is slow (it falls into shard 3 by default).
- [ ] **Step 6: Commit, and release.** Set `VERSION` to `1.37.0`.

---

## Self-review notes

**Spec coverage**

| Spec | Task |
|---|---|
| §1–4 | 1, 2 |
| §5 | 2, 3 |
| §6–7 | 3 |
| §8 | 3, 9 |
| §9 | 4 |
| §10 | 3 |
| §11–13 | 2, 8, 9 |
| §14–17 | 5, 6 |
| §18 | 5 |
| §19 | 6, 7 |
| §20 | 7 |
| §21 | 6 |
| §22 | 8 |
| §23–25 | 10, 11 |
| §26–28 | 9 |

**Open choices left to the implementer**
- Visual layout of the sub-page and the grid. Follow `site.css` tokens and existing card and table styles.
- The exact wording of the email bodies. Match the tone of the advising emails.
