# Events on the site, phase 3: Review Events come from Events — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A Portfolio Reviews Event with **booking** on is a Review Event: its page is the Event's page, its time, place and cancellation follow the Event, and everything that hangs off a Review Event (Reviewers, Availability, Review Sessions, waitlist, surveys, emails) keeps working unchanged.

**Architecture:**
- **The Review Event row stays** (`cic_rev_events` and the tables that hang off it). An Event with booking on owns exactly one row, with `uid` = `event-<post ID>` and `id` = `cic_event_key( <post ID> )`, fixed for life. The row's title, place, description, link and times are copies of the Event's facts, refreshed on every save of the Event. Nothing in reviewers, sessions, surveys or notify code learns about Events; they keep reading the row.
- **One direction.** The Event is the source; the row follows. Time changes go through the existing Session Change `event_moved`, cancellation through `event_cancelled` — the path the Expo's Review Event already uses (`inc/expo/review.php`).
- **No re-keying.** For an Event's row the ID never changes when the date does. The Expo's Review Event is untouched and keeps its date-derived ID.
- **Bridge code in one new file,** `careers-industry-core/inc/events/booking.php`, loaded after `lifecycle.php` and before `admin.php`. The reviews code calls into it at three seams only: the row's address (`cic_rev_url`), the next ID on a move, and "is this row's Event live".
- **The page.** The Event's page hosts the booking area that the Review Event page draws today, in place of the sign-up button.

**Tech Stack:** WordPress 6.6+ / PHP 8.0+, post meta, the `cic_rev_*` tables, Session Changes (`cic_rev_change`), vanilla JS sections, plain-PHP checks (`dev/checks.php`), Playwright e2e in Docker.

**Spec:** `docs/superpowers/specs/2026-11-20-site-events-design.md`, points 11, 11a (the Review Event parts), 14, 16 (the booking area), 38–45, and 51. ADR 0005 (supersedes 0001 for Events; ADR 0001's date-keyed ID still describes the Expo's Review Event). ADR 0003 (Session Changes) binds. Vocabulary: `CONTEXT.md` › Events and Portfolio reviews. The phase 1 and phase 2 plans in this folder hold the meta tables and rulings R1–R8 and P1–P12, which still bind.

**Later phase (not here):** (4) Series and Duplicate, the Site calendar and Add to calendar.

## Global Constraints

**Terms.** Use the glossary's: Event, Review Event, Reviewer, Availability, Review Session, Slot, Session Change, booking. Never "feed", "calendar" (for where Review Events come from), "missing", "reattach" in wording shown to staff or visitors.

**Naming and placement.**
- New bridge functions are `cic_event_rev_*` (Event side) in `inc/events/booking.php`. Changes inside `inc/reviews/` are limited to the seams named in the tasks and to deleting what spec points 44 and 51 remove.
- New post meta on `ci_event`: `cic_ev_booking` — `1` when booking is on, absent otherwise.
- `cic_event_facts()` gains `'booking' => bool`. `cic_event_clean()` accepts `booking`; it is forced off unless the type is `reviews`; when it is on, `signup` is forced off and `cap` to 0 (spec 39).
- The Expo, its Schedule and its Review Event's behaviour do not change, except its page address (spec 14).
- Only `manage_options` may change anything here. Every state-changing admin request is a POST with its own nonce.
- Version: bump `VERSION` to `1.50.0`. Run `node tools/site-text.js` and `node tools/prune-sections.js` after changing section wording; CI checks both.

**Rulings** (where the spec is silent; each has its reason):
- **B1 When the row exists.** The row is created the first time an Event with booking on is saved while Published (or becomes Published). A Draft with booking on has no row yet; the Details box says `Publish the Event to set up its Reviewers and Slots.` Booking settings (Slot length, gap, format, Zoom link and the rest) are edited where they are today, on the staff Review Event screen, with the defaults `cic_rev_settings_defaults()` gives.
- **B2 A row follows its Event.** On every successful save of a Published Event with booking on: title, place, description and the Event's page address are copied to the row; if start or end changed, the row is marked for a move and `cic_rev_change( 'event_moved', … )` is asked at once. If the move cannot be made (the Review Event is busy), the Event's start, end and all-day are put back, as phase 2 does for sign-ups, and staff are told to save again. There is no "waiting to be shifted" state for an Event's Review Event.
- **B3 Who is told about a move** is what `event_moved` already decides (people booked get updated invites; staff get an FYI). The phase 2 "event changed" email is for sign-ups only and is never sent for a Review Event.
- **B4 The people of a Review Event,** for the guards and the notices: Reviewers who are not declined or withdrawn, plus booked Review Sessions still to come, plus people on its waitlist. `cic_event_people()` returns sign-ups plus these.
- **B5 Booking cannot be turned off, and the Event Type cannot change,** once the row has any Reviewer or any Review Session, past or future (spec 43). The refusal reads: `This Event has Reviewers or Review Sessions, so booking stays on and it stays a Portfolio Reviews Event. Cancel the Event instead.` With none, turning booking off (or changing the type) deletes the row and its waitlist quietly.
- **B6 Cancel.** `cic_event_cancel()` on an Event with a row runs `cic_rev_cancel_event()` first; if that is busy, nothing is cancelled and staff are told to try again. The confirmation screen's count is B4's people, with the sentence `Cancelling emails N people who are booked, reviewing or on the waitlist.` `cic_ev_cancel_mailed` stores that count. A Cancelled Review Event's page stays, says `Cancelled`, and shows no booking area. Restore follows P7 unchanged, and when allowed (nobody was told) it sets the row back to `active`.
- **B7 A Review Event is open to the public only while its Event is.** The row's public page data, the public REST routes that book, join the waitlist or sign a Reviewer up, and the Reviews page's dates all refuse or omit a row whose Event is not Published, is Cancelled, or is in the Trash. Past Review Events keep what they show today (surveys, a Reviewer's or student's own sessions).
- **B8 Permanent delete** of an Event with a row deletes the row and every Reviewer, Review Session, waitlist entry and survey answer of it. The confirmation counts them: `… also deletes N sign-up records, R Reviewers and S Review Sessions.` (only the non-zero parts are named).
- **B9 Addresses.** `cic_rev_url( $row )` returns the Event's address for an Event's row. The `ci_rev` address rule under the Portfolio Reviews page now serves the Expo's Review Event only, and its slug takes the form of spec 12: `<title-as-slug>-<YYYY-MM-DD>` (existing Expo rows are re-slugged once, guarded by option `cic_events_v` < 3; no redirect from the old form, spec 14).
- **B10 Lists.** Each Review Event appears once on the Portfolio Reviews page's dates and once on Fairs & Events: an Event's as its Event entry (linking to the Event's page, showing the format and "booking" cue the Reviews dates show today), the Expo's as now. `cic_rev_for_site()` returns the Expo's rows only.
- **B11 What goes** (spec 44, 51): the `missing` status and its staff decisions (keep, reattach), the "moved, waiting for Shift" alert and action for anything but the Expo's Review Event, the dead feed-matching code (`cic_rev_occurrences`, `cic_rev_sync_rows`, `cic_rev_calendar_decide`, `cic_rev_calendar_note`, `cic_rev_calendar_apply`, `cic_rev_keep`), their checks, and the e2e helpers that exist only for them (`/shift-review`, `ci_e2e_rev_nosync`). Before deleting each, grep for callers; the Expo path (`cic_expo_review_move`, `cic_rev_shift`, `cic_rev_shift_blocked`) stays.

## Review Focus

1. **A date change with people booked.** Moving a Review Event to another day keeps every Reviewer, Slot and Review Session attached to the same Review Event ID; links in emails already sent (invites, survey links, a Reviewer's own page) still arrive. (Task 2 tests, task 6 e2e.)
2. **Staff edit the Event while a student is booking.** The save either moves everything or changes nothing; a booking made during it lands on the Review Event as it ends up. (Task 2: the move runs under the Review Event's own lock through `cic_rev_change`.)
3. **Booking switched on for an Event that already has sign-ups.** Refused: `People are signed up, so booking cannot be turned on. Cancel the Event instead, or leave it as it is.` (Task 1 tests.)
4. **A Review Event whose Event is a Draft, Cancelled or in the Trash.** No public route books, lists or shows it; a Reviewer's personal link says the event is not available rather than erroring. (Task 3 tests, task 6 e2e.)
5. **The Expo's Review Event after all this.** Created, moved with the Expo, cancelled with the Expo, and reachable at its new-form address, exactly as before otherwise. (Task 5 keeps specs 26–31 green; task 6 e2e.)

---

### Task 1: The booking fact and the Review Event row of an Event

**Files:**
- Create: `careers-industry-core/inc/events/booking.php` (load it in the plugin's main file after `inc/events/lifecycle.php`)
- Modify: `careers-industry-core/inc/events/rules.php` (`cic_event_clean`, `cic_event_form_values` if it lists fields)
- Modify: `careers-industry-core/inc/events/store.php` (meta registration, `cic_event_facts`, `cic_event_save_facts`)
- Modify: `careers-industry-core/inc/events/admin.php` (`cic_event_apply`, `cic_event_details_box`)
- Modify: `careers-industry-core/inc/reviews/events.php` (`cic_rev_url`)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_event_key( int $id ): string`, `cic_event_facts()`, `cic_event_url( $post )`, `cic_signup_live( string $key ): int`, `cic_rev_tables()`, `cic_rev_event( $id_or_slug )`, `cic_rev_settings_defaults()`, the refusal path in `cic_event_apply()` (`cic_event_refusal()`, `_cic_ev_refused`, `_cic_ev_refused_in`).
- Produces:
  - `cic_event_rev_uid( int $event_id ): string` — PURE. `'event-' . $event_id`.
  - `cic_event_rev_event_id( string $uid ): int` — PURE. The post ID from such a uid, else 0.
  - `cic_event_rev( int $event_id ): ?array` — the Event's Review Event row (settings decoded, as `cic_rev_event()` returns it), or null.
  - `cic_event_rev_copy( string $title, array $facts, string $url ): array` — PURE. The row fields copied from an Event: `title` (≤ 255), `loc` (≤ 255), `descr`, `url` (≤ 500), `allday`.
  - `cic_event_rev_ensure( int $event_id ): ?array` — creates the row when the Event is Published, has booking on and has none (B1); returns the row, or null when it should have none.
  - `cic_event_rev_counts( string $rev_id ): array` — `[ 'reviewers' => int, 'sessions' => int, 'upcoming' => int, 'waitlist' => int, 'people' => int ]`: all Reviewers and all sessions ever (for B5 and B8), and B4's people.
  - `cic_event_booking_refusal( array $old, array $new, array $counts, int $signups ): string` — PURE. `''`, or B5's sentence when booking is being turned off or the type changed with `reviewers + sessions > 0`, or Review Focus 3's sentence when booking is being turned on with `$signups > 0`.
  - `cic_rev_url( array $row )` returns `cic_event_url( <post> )` when `cic_event_rev_event_id( $row['uid'] )` names an existing Event.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`:
  - `cic_event_clean`: `booking` `'1'` with type `reviews` → booking true, signup false, cap 0; with type `workshops` or `''` → booking false and signup as given; absent → false.
  - `cic_event_rev_uid( 42 )` → `'event-42'`; `cic_event_rev_event_id( 'event-42' )` → 42; of `'expo-3'`, `'event-'`, `'event-4x'` → 0.
  - `cic_event_rev_copy`: a 300-character title is cut to 255; `allday` follows the facts; `url` is the one given.
  - `cic_event_booking_refusal`: booking on→off with 1 Reviewer → B5 sentence; type `reviews`→`workshops` with 1 session → B5 sentence; booking on→off with none → `''`; booking off→on with 2 sign-ups → Review Focus 3's sentence; off→on with 0 → `''`; nothing changed → `''`.
- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.
- [ ] **Step 3: Implement.** In `cic_event_apply()`: after cleaning and before saving, apply `cic_event_booking_refusal()` through the existing refusal path; after a successful save call `cic_event_rev_ensure()`, and when booking was turned off with nothing attached delete the row and its waitlist (B5). The Details box gains, in the Sign-up row and only meaningful for type Portfolio Reviews, a checkbox `Students book Review Sessions (booking)` with the description `For a Portfolio Reviews Event. Replaces ordinary sign-up.`; when booking is on it shows B1's sentence for a Draft, or a link `Reviewers, Slots and settings` to the staff Review Event screen (`cic_rev_admin_url( $row['id'] )`) once the row exists.
- [ ] **Step 4: Run** `php dev/checks.php` and `COMPOSER_ALLOW_SUPERUSER=1 composer lint` — clean.
- [ ] **Step 5: Commit** — `feat(events): a Portfolio Reviews Event can have booking; it owns its Review Event`

### Task 2: The Review Event follows its Event

**Files:**
- Modify: `careers-industry-core/inc/events/booking.php`
- Modify: `careers-industry-core/inc/events/lifecycle.php` (`cic_event_after_save`)
- Modify: `careers-industry-core/inc/events/store.php` (`cic_event_people`)
- Modify: `careers-industry-core/inc/reviews/change.php` and `inc/reviews/lifecycle.php` (the next-ID seam only)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: Task 1's functions; `cic_rev_change( 'event_moved', [ 'event' => $id ] )` (returns an array, or a `WP_Error` that changed nothing — `cic_rev_busy` when the Review Event stayed busy); the way `cic_expo_review_move()` (`inc/expo/review.php`) writes `status` `moved`, `new_start`, `new_end` before asking for the change; `cic_rev_id( $uid, $start, $tz )`; phase 2's roll-back of start, end, all-day and place in `cic_event_after_save()`.
- Produces:
  - `cic_rev_next_id( array $row, int $start, DateTimeZone $tz ): string` in `inc/reviews/events.php` — PURE. The row's own `id` when `cic_event_rev_event_id( $row['uid'] ) > 0`; otherwise `cic_rev_id( $row['uid'], $start, $tz )`. Every place that computes the ID after a move (`change.php` near the `event_moved` facts and plan, `lifecycle.php`'s `cic_rev_shift_blocked`, `admin.php`'s redirect after a shift) calls it.
  - `cic_event_rev_follow( int $event_id, array $old_facts ): true|WP_Error` — B2. Copies the words; when start or end changed, marks the move and asks for `event_moved`; on a `WP_Error` returns it having put the row's `status`, `new_start`, `new_end` back.
  - `cic_event_people( int $id ): int` — now sign-ups plus B4's people of its row.
  - `cic_event_change_notice_rev( int $people ): string` — PURE. `''` for 0; `'1 person is booked or reviewing and will be sent an updated invite if the time changes.'`; `'N people are booked or reviewing and will be sent updated invites if the time changes.'` The Details box shows it instead of phase 2's notice when the Event has a row.

- [ ] **Step 1: Write the failing checks:** `cic_rev_next_id` for an `event-7` row (same ID whatever the start) and an `expo-3` row (equals `cic_rev_id`); `cic_event_change_notice_rev` for 0, 1 and 5; with the planner the checks already drive (`cic_rev_change_plan`), an `event_moved` plan for an `event-7` row moved to another day keeps `id` and re-points nothing.
- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.
- [ ] **Step 3: Implement.** `cic_event_after_save()` calls `cic_event_rev_follow()` when the Event has a row; a `WP_Error` takes the same roll-back branch a failed sign-up move takes, with the refusal `The time was not changed: its Review Event is busy right now. Save again in a moment.` The "event changed" email and the sign-up move are skipped for an Event with booking on (it has no sign-ups; B3).
- [ ] **Step 4: Run** `php dev/checks.php` and lint — clean.
- [ ] **Step 5: Commit** — `feat(events): a Review Event moves with its Event and keeps its ID`

### Task 3: Cancel, the guards, delete, and "open only while its Event is"

**Files:**
- Modify: `careers-industry-core/inc/events/lifecycle.php` (`cic_event_cancel`, `cic_event_restore`, the cancel and delete confirmation screens, `cic_event_delete_count` and the delete itself)
- Modify: `careers-industry-core/inc/events/booking.php`
- Modify: `careers-industry-core/inc/reviews/lifecycle.php` (`cic_rev_is_bookable`, `cic_rev_is_listed`), `inc/reviews/events.php` (`cic_rev_requested`, `cic_rev_for_site`), `inc/reviews/rest.php` (public routes) — the "is its Event live" seam only
- Modify: `tests/e2e/mu-plugins/ci-e2e.php` (`/rev-seed` or a new helper so tests can make an Event with booking, a Reviewer and a booked session)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: Tasks 1–2; `cic_rev_cancel_event( string $event_id ): bool` (false when busy, having changed nothing); phase 2's `cic_event_cancel()`, `cic_event_restore()`, `cic_event_can_restore()`, the confirmation screens and the per-user notice.
- Produces:
  - `cic_event_rev_live( array $row ): bool` — true for a row that is not an Event's; for an Event's row, true only when that Event is Published, not Cancelled and not in the Trash (B7).
  - `cic_event_rev_delete( string $rev_id ): array` — deletes the row and everything of it; returns the counts removed (B8). Uses the reviews code's own erase helpers where they exist rather than new SQL.
  - `cic_event_delete_parts( int $signups, int $reviewers, int $sessions ): string` — PURE. B8's sentence tail naming only non-zero parts, e.g. `2 sign-up records`, `3 Reviewers and 5 Review Sessions`, `1 sign-up record, 1 Reviewer and 1 Review Session`.
  - `cic_event_cancel_sentence( int $people, bool $booking ): string` — PURE. Phase 2's sentences when `$booking` is false; B6's when true (singular for 1; for 0, phase 2's "Nobody…" sentence).

- [ ] **Step 1: Write the failing checks** for the two pure functions (each case above), and for `cic_event_rev_live` through its pure core `cic_event_rev_live_for( int $event_id, string $post_status, bool $cancelled ): bool` (0 → true; `publish` not cancelled → true; `draft`, `trash`, `publish` + cancelled → false).
- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.
- [ ] **Step 3: Implement** B6, B7 and B8. In the reviews code add the B7 check at the narrowest shared points: `cic_rev_is_bookable()` and `cic_rev_is_listed()` take the row and already gate booking and listing; `cic_rev_requested()` gates the Expo-only page; each public REST route that changes something for a Review Event must go through one of them — list the routes in the report with the gate each meets. A Reviewer's or student's personal link to a row that is not live answers with the route's existing "not available" response.
- [ ] **Step 4: Run** `php dev/checks.php` and lint — clean.
- [ ] **Step 5: Commit** — `feat(events): cancelling, guarding and deleting an Event carry its Review Event; a Review Event is open only while its Event is`

### Task 4: The Event's page and the lists

**Files:**
- Modify: `careers-industry/inc/event-page.php`, `careers-industry/inc/setup.php`, `careers-industry/assets/js/site.js`, `careers-industry/assets/css/site.css`, the theme's reviews section source under `careers-industry/sections/` if the booking area lives there
- Modify: `careers-industry-core/inc/events/store.php` (`cic_event_view`), `careers-industry-core/inc/events.php` (`cic_events_for_site_build`), `careers-industry-core/inc/reviews/events.php` (`cic_rev_for_site`, `cic_rev_front`, the `ci_rev` route and slug form, B9)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_event_rev()`, `cic_event_rev_live()`, `cic_rev_public( $row )` and `cic_rev_front()` (what the Review Event page's script reads today), the `reviews.event` section in `site.js`, phase 2's sign-up mount in `ci_event_html()`.
- Produces:
  - `cic_event_view()` gains `'rev' => string` — the Review Event's ID when the Event has a live row, else `''`; `'signup'` is null whenever `rev` is set.
  - `ci_event_html()` prints, in place of the sign-up mount, `<div class="ev-booking" data-ev-booking data-rev="<32 hex>"></div>` when `rev` is set.
  - The page data an Event page with booking receives is exactly what the Review Event page receives today for one Review Event (the output of `cic_rev_public()` plus `date` and `time`), and nothing for other Events.
  - `site.js` draws into `[data-ev-booking]` the booking area the `reviews.event` section draws (Reviewers, Slots, book, cancel, waitlist, a Reviewer's own view, the survey when its link is followed), without that section's own heading, facts and description, which the Event page already shows. One renderer serves both the Expo's Review Event page and the mount.
  - `cic_rev_slug( $title, $start, $tz, $taken )` returns the spec 12 form `<title-as-slug>-<YYYY-MM-DD>`; a one-time step (option `cic_events_v` < 3 → 3) re-slugs existing Expo rows.
  - `cic_events_for_site_build()` gives an Event with a live row `rev` = the Event's address and the format the Reviews dates show; `cic_rev_for_site()` returns Expo rows only (B10).

- [ ] **Step 1: Write the failing checks:** `ci_event_html()` with `rev` set contains `data-ev-booking` and the ID and no `data-ev-signup`; with `rev` `''` unchanged from phase 2; `cic_rev_slug( 'Portfolio Night', <2027-02-09 Chicago>, tz, [] )` → `portfolio-night-2027-02-09`, and with that taken → `portfolio-night-2027-02-09-2`.
- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.
- [ ] **Step 3: Implement.** Personal links that today point at the Review Event page with a query (`?reviewer=…`, `?survey=…` and any other the notify code builds — grep `cic_rev_url(` for every caller) now arrive at the Event's page; make each work there, and send the same no-cache header the Review Event page sends for a survey link.
- [ ] **Step 4: Run** `php dev/checks.php`, lint, `node tools/site-text.js --check`, `node tools/prune-sections.js --check`, `npm run build` — clean.
- [ ] **Step 5: Commit** — `feat(theme): a Review Event's booking area on its Event's page; each Review Event listed once`

### Task 5: Staff screens, and what goes

**Files:**
- Modify: `careers-industry-core/inc/reviews/admin.php`, `inc/reviews/lifecycle.php`, `inc/reviews/events.php`, `inc/reviews/change.php` (only the removals), `inc/admin-help.php`
- Modify: `careers-industry-core/inc/events/admin.php` (accept the "create" preset; All events row)
- Modify: `tests/e2e/mu-plugins/ci-e2e.php`, `tests/e2e/specs/22-portfolio-reviews.spec.js` and any spec that used a removed helper
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_event_rev_event_id( $uid )`, `get_edit_post_link()`, the staff Review Events list `cic_rev_admin_list()` and event screen `cic_rev_admin_event()`.
- Produces:
  - On the staff Review Events list and each Review Event's screen: for an Event's row, a link `Edit the Event` to its edit screen; the screen's own time, place and cancel controls for such a row are replaced by one line `Its date, time and place are the Event's. Change or cancel them there.` (the Expo's row keeps what it has).
  - A button `Add a Review Event` on the staff list → `post-new.php?post_type=ci_event&cic_new=review`; the Details box, on a new Event opened that way, has Event Type Portfolio Reviews and booking ticked (spec 45).
  - All events: an Event with booking shows `Booking: R Reviewers, S booked` in the Sign-ups column, linking to its Review Event screen.
  - Everything B11 lists is deleted, with its checks and helpers; `cic_rev_status_label()` and the alert box (`cic_rev_admin_alert`) lose the `missing` state.

- [ ] **Step 1: Write the failing checks:** a pure `cic_event_booking_cell( int $reviewers, int $booked ): string` → `'Booking: 3 Reviewers, 5 booked'`, `'Booking: 1 Reviewer, 0 booked'`; a check that none of the B11 function names is defined after the plugin's files load; a check that no staff-facing string in `inc/reviews/` contains `calendar` in the sense of where Review Events come from (list the allowed exceptions, e.g. calendar invites).
- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.
- [ ] **Step 3: Implement**, grepping for callers before each deletion. Rewrite spec 22's "generic sign-up refuses a Review Event" so it tests an Event with booking on (ordinary sign-up is refused because sign-up is off for it).
- [ ] **Step 4: Run** `php dev/checks.php`, lint, and e2e specs 22 and 26–31 on a fresh site — green.
- [ ] **Step 5: Commit** — `feat(reviews): staff screens point at the Event; the calendar-matching leftovers go`

### Task 6: End to end, documents, version

**Files:**
- Create: `tests/e2e/specs/35-review-events-on-events.spec.js`
- Modify: specs the new behaviour breaks; `tests/e2e/mu-plugins/ci-e2e.php` (helpers only); the e2e README
- Modify: `docs/editing.md`, `docs/developing.md`, the plugin README, the in-plugin Help, `CONTEXT.md` (Review Event: where it comes from), `docs/adr/0001-…` (a line that it now describes the Expo's Review Event only), `VERSION` → `1.50.0`

- [ ] **Step 1: Write `35-review-events-on-events.spec.js`,** one test per line:
  1. Staff start from `Add a Review Event`, publish, and the Event's page shows the booking area and no sign-up button; the Portfolio Reviews page and Fairs & Events each list it once, linking to the Event's page.
  2. A Reviewer signs up and is approved; a student books a Slot from the Event's page; both see the session; the staff Review Event screen shows it and links to `Edit the Event`.
  3. Staff move the Event to another day: the Details box showed the Task 2 notice first; the Review Event's ID is unchanged; the session is at the same time of day on the new date; the student got an updated invite; the Event's old address redirects; the link in the student's first email still arrives at the booking area.
  4. Turning booking off, and changing the Event Type, are each refused with B5's sentence; the Event is unchanged.
  5. Switching to Draft and Move to trash are refused with phase 2's sentence (the people are the Reviewer and the student).
  6. Booking on for an Event that has a sign-up is refused with Review Focus 3's sentence.
  7. Cancel: the confirmation uses B6's sentence and count; after it, the existing cancellation emails went to the student and the Reviewer once each; the page says `Cancelled` with no booking area; public booking and waitlist requests for it are refused; it is gone from both lists.
  8. A Review Event whose Event has nobody attached: booking can be turned off, and the row is gone from the staff list.
  9. A trashed Cancelled Review Event: permanent delete's confirmation names Reviewers and Review Sessions; afterwards the row, Reviewers and sessions are gone.
  10. The Expo's Review Event is at its new-form address under Portfolio Reviews; its old-form address is not found; moving the Expo still moves it.
- [ ] **Step 2: Run** the new spec on a fresh site; fix code, not tests, for real defects.
- [ ] **Step 3: Run the whole suite** on a fresh site: `npm run e2e -- --trace off`. Expected: 0 failed.
- [ ] **Step 4: Documents and version.**
- [ ] **Step 5: Run** every CI check: `php dev/checks.php`, lint, `node tools/site-text.js --check`, `node tools/prune-sections.js --check`, `npm run build`.
- [ ] **Step 6: Commit** — tests, then documents and version, as separate commits.
