# Events on the site, phase 1: Events, their pages and lists; the feed removed — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Staff create Events on the site; each Published Event has its own page under its Event Type's page and appears on the lists; nothing reads the Webtools feed any more.

**Architecture:**
- **Data:** an Event is a post of a new private type `ci_event` (plugin). Title = `post_title`, free area = `post_content` (block editor), photo = featured image, address = `post_name`, Draft/Published = `post_status`. The other facts are post meta (table below), edited in a hand-built **Details** meta box that the block editor shows under the content.
- **Rules:** pure functions in a new `careers-industry-core/inc/events/rules.php`, checked by `dev/checks.php`: cleaning the facts, the address, the state, the "when" wording, the list row.
- **Addresses:** one rewrite rule per base page (Fairs & Events and the five type pages) sends `<base>/<slug>/` to the `ci_event` query var. A `request` filter lets a real page win, a `template_redirect` sends a wrong base or an old slug to the current address (301).
- **Page:** the theme's `ci/page` block draws an Event server-side (facts, then `the_content`). No section script, no snapshot.
- **Lists:** `cic_events_for_site()` keeps its name and row shape but is built from Events, so `site.js`, the account page and the staff sign-up screens keep working. Sign-up on/off and limit are read from the Event.
- **Feed:** the reader, its settings screen, options, cron and the Review Event feed sync are deleted; stored data from the old model is cleared once.

**Tech Stack:** WordPress 6.6+ / PHP 8.1, post meta, block theme (`ci/page` block), vanilla JS sections, plain-PHP checks (`dev/checks.php`), Playwright e2e in Docker.

**Spec:** `docs/superpowers/specs/2026-11-20-site-events-design.md`. This phase covers points 1–7, 9, 12–13, 15–23 (16 without Sign up on the page, Add to calendar and Other dates), 28 (switch and limit moved; list sign-up only), 33a, 46–50, 52. ADR 0005. Vocabulary: `CONTEXT.md` › Events.

**Later phases (not here):** (2) Sign up on the Event page, Cancelled, change and cancel emails, the trash/draft guard, permanent delete; (3) Review Events on Events; (4) Series and Duplicate, the Site calendar and Add to calendar.

## Global Constraints

**Terms.** Use the glossary's: Event, Event Type, Draft, Published, Past, Site calendar, Webtools calendar. Never "feed", "category", "hidden", "archived" in new wording shown to staff or visitors.

**Naming.**
- New plugin functions are `cic_event_*`; new files live in `careers-industry-core/inc/events/` (`rules.php`, `store.php`, `routes.php`, `admin.php`), loaded in that order where `inc/events.php` is loaded now. `inc/events.php` stays as the home of `cic_ev_tz()`, `cic_ev_pages()`, `cic_events_for_site()` and the `/ci/v1/events` route; everything else in it goes.
- Theme: new `careers-industry/inc/event-page.php`, functions `ci_event_*`.
- Post type `ci_event`. Every capability of the type is `manage_options` (spec point 5). `public` false, `publicly_queryable` true, `query_var` `ci_event`, `rewrite` false, `show_ui` true, `show_in_menu` false, `show_in_rest` true, `supports` title, editor, thumbnail, revisions.
- Meta keys on `ci_event`:

  | Key | Holds |
  |---|---|
  | `cic_ev_key` | `md5( 'ci_event:' . ID )`, set once on first save; the sign-up `event_key` |
  | `cic_ev_start` | Unix time of the start; `0` on a Draft with no date yet |
  | `cic_ev_end` | Unix time of the end. All-day: 00:00 Chicago of the day after the last day |
  | `cic_ev_allday` | `1` or absent |
  | `cic_ev_loc` | place, ≤ 200 chars |
  | `cic_ev_desc` | description, plain text with blank-line paragraphs, ≤ 5000 chars |
  | `cic_ev_type` | `''` or a key of `cic_ev_pages()`: `workshops`, `speakers`, `exhibitions`, `reviews`, `field-trips` |
  | `cic_ev_aud` | `S`, `P` or `SP` |
  | `cic_ev_signup` | `1` (on) or `0`; a new Event is `1` |
  | `cic_ev_cap` | sign-up limit, 0–10000; `0` = none |
  | `cic_ev_link`, `cic_ev_link_label` | outside link (http/https) and its label, ≤ 40 chars, default `More information` |
  | `cic_ev_old_slugs` | list of every `post_name` this Event has had |

- Times are entered and shown in `cic_ev_tz()` (Chicago), never the WordPress site zone.
- Version: bump `VERSION` to `1.48.0`. Run `node tools/site-text.js` and `node tools/prune-sections.js` after changing section wording; CI checks both.

**Rulings** (where the spec is silent; each has its reason):
- **R1 Publishing needs valid facts.** Saving as Published with facts that `cic_event_clean()` refuses keeps the post a Draft and shows the error as an admin notice. A Draft may be saved with no date.
- **R2 Address upkeep.** On every save of a Published Event, `post_name` is recomputed from the title and start date and made unique with `wp_unique_post_slug()`. If it changed, the old one is appended to `cic_ev_old_slugs`. A Draft keeps WordPress's own slug until first published (spec 15).
- **R3 Address resolution order** for `<base>/<slug>/`: a published page at that path; then (under the Reviews page only) a Review Event with that slug, unchanged from today; then a Published `ci_event` with that `post_name`; then a `ci_event` holding it in `cic_ev_old_slugs` (301 to the current address); else 404. A Published Event reached under the wrong base is sent (301) to its own.
- **R4 Plain permalinks.** When the site has no pretty permalinks or a base page is unpublished, `cic_event_url()` returns `home_url( '/?ci_event=<slug>' )`.
- **R5 "On now" on the lists.** A row for an Event that has started and not ended has `date` = today (Chicago), `time` = `On now, until <end date>` and `on` = true; `ts` stays the real start, so sign-up is closed (spec 28). This keeps `site.js`'s "today or later" filter unchanged.
- **R6 The Reviews page in this phase.** Feed-made Review Events are gone and Events cannot have booking until phase 3. The Reviews page's dates show the Expo's Review Event rows (`CI.revs`) followed by plain Portfolio Reviews Events.
- **R7 One-time clear** (spec 52), guarded by option `cic_events_v` < 2: delete all `cic_signups` rows; delete `cic_rev_events` rows whose `uid` does not start with `expo-` and every reviewer, session, waitlist and answer row of those events; delete options `cic_events`, `cic_ev_over`, `cic_ev_photos`, `cic_ev_map`, `cic_ev_stale`, `cic_ev_log`, `cic_rev_rewrite` and all `cic_ev_*` / `cic_evimg_*` transients; unschedule `cic_ev_refresh`; then set `cic_events_v` to 2.
- **R8 Default images** are six SVGs shipped in the theme, in the site's navy and orange with no text: `careers-industry/assets/img/events/{workshops,speakers,exhibitions,reviews,field-trips,default}.svg`. The plugin asks for one through the filter `cic_event_default_img` (`''`, type); the theme answers.

## Review Focus

1. **A time near midnight or across a clock change.** An Event at 11:30 pm Chicago on a site whose WordPress zone is UTC shows, lists and is addressed under its Chicago date; an all-day Event on the day clocks change is one day long. (Task 1 tests.)
2. **An end before the start, or no end.** Refused with a clear message, or defaulted to one hour; never saved as a negative-length Event. (Task 1 tests.)
3. **Two Events with the same title on the same day, and a retitled or retyped Event.** The second gets `-2`; the first link, and every earlier address of a changed Event, still arrives. (Task 3 tests, task 7 e2e.)
4. **A Draft's address, and the public list.** A visitor asking for a Draft's address gets 404, and `/wp-json/ci/v1/events` never includes a Draft or a Past Event. (Task 4 and task 7 tests.)
5. **Markup in the facts.** A title, place or description containing `<script>` or `</script>` is shown as text on the page and cannot end the inline script that carries the list. (Task 5 test, task 7 e2e.)

---

### Task 1: The rules

**Files:**
- Create: `careers-industry-core/inc/events/rules.php`
- Modify: `careers-industry-core/careers-industry-core.php` (require it before `inc/events.php`)
- Test: `dev/checks.php` (new block "Events on the site: rules"; add any WordPress function the rules use and `dev/wp_shim.php` lacks)

**Interfaces — Produces:**
- `cic_event_clean( array $in, DateTimeZone $tz ): array|WP_Error` — `$in` keys `date`, `end_date`, `allday`, `from`, `to`, `loc`, `desc`, `type`, `aud`, `signup`, `cap`, `link`, `link_label`. Returns `start`, `end`, `allday` plus the cleaned others, keyed as the meta table without the `cic_ev_` prefix. Errors (code `cic_event`) with exactly these messages: `Give the event a date.` · `The end date is before the start date.` · `Give the event a start time, or tick All day.` · `The end time is before the start time.`
- `cic_event_slug( string $title, int $start, DateTimeZone $tz ): string` — `sanitize_title( $title )` (or `event` when that is empty), then `-YYYY-MM-DD`.
- `cic_event_state( string $post_status, int $end, int $now, bool $cancelled = false ): string` — `draft`, `published`, `past` or `cancelled`. Any status but `publish` is `draft`; `cancelled` wins over `past`.
- `cic_event_when( int $start, int $end, bool $allday, int $now, DateTimeZone $tz ): array` — `[ 'text' => string, 'on' => bool ]`.
- `cic_event_path( string $type, string $slug, array $bases ): string` — `$bases` maps `''` and each type key to its page path; returns `<base>/<slug>`; an unknown or missing type falls back to `$bases['']`.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`, with `$tz = new DateTimeZone( 'America/Chicago' )` and `$t = fn( $s ) => ( new DateTime( $s, $tz ) )->getTimestamp()`:

```php
foreach ( [ 'cic_event_clean', 'cic_event_slug', 'cic_event_state', 'cic_event_when', 'cic_event_path' ] as $fn ) lift( "$core/events/rules.php", $fn );
$ok = [ 'date' => '2027-02-09', 'from' => '16:00', 'to' => '17:00', 'type' => 'workshops', 'aud' => 'S', 'signup' => '1' ];
$c = cic_event_clean( $ok, $tz );
check( 'event: start and end in Chicago time', $c['start'] === $t( '2027-02-09 16:00' ) && $c['end'] === $t( '2027-02-09 17:00' ) && ! $c['allday'] );
check( 'event: no end time means one hour', cic_event_clean( [ 'to' => '' ] + $ok, $tz )['end'] === $t( '2027-02-09 17:00' ) );
check( 'event: 11:30 pm stays on its Chicago date', cic_event_slug( 'Late', cic_event_clean( [ 'from' => '23:30', 'to' => '' ] + $ok, $tz )['start'], $tz ) === 'late-2027-02-09' );
$ad = cic_event_clean( [ 'date' => '2027-03-14', 'allday' => '1' ], $tz ); // clocks change that day
check( 'event: all-day ends at the next local midnight', $ad['allday'] && $ad['start'] === $t( '2027-03-14 00:00' ) && $ad['end'] === $t( '2027-03-15 00:00' ) );
$run = cic_event_clean( [ 'date' => '2027-03-03', 'end_date' => '2027-04-11', 'allday' => '1' ], $tz );
check( 'event: a run of days', $run['end'] === $t( '2027-04-12 00:00' ) );
foreach ( [ 'Give the event a date.' => [ 'date' => '' ] + $ok, 'The end date is before the start date.' => [ 'end_date' => '2027-02-08' ] + $ok, 'Give the event a start time, or tick All day.' => [ 'from' => '' ] + $ok, 'The end time is before the start time.' => [ 'to' => '15:00' ] + $ok ] as $msg => $in ) {
	$e = cic_event_clean( $in, $tz );
	check( "event refused: $msg", is_wp_error( $e ) && $e->get_error_message() === $msg );
}
$d = cic_event_clean( [ 'type' => 'expo', 'aud' => 'X', 'cap' => '99999', 'link' => 'javascript:alert(1)', 'loc' => str_repeat( 'a', 300 ), 'desc' => "One <b>two</b>\n\n<script>x</script>three" ] + $ok, $tz );
check( 'event: unknown type and audience fall back', $d['type'] === '' && $d['aud'] === 'SP' );
check( 'event: limit, link and lengths are bounded', $d['cap'] === 10000 && $d['link'] === '' && strlen( $d['loc'] ) === 200 );
check( 'event: description is plain text with its paragraphs', $d['desc'] === "One two\n\nthree" );
check( 'event: link label defaults', cic_event_clean( [ 'link' => 'https://example.org/r' ] + $ok, $tz )['link_label'] === 'More information' );
check( 'event slug', cic_event_slug( 'Resume Clinic', $t( '2027-02-09 16:00' ), $tz ) === 'resume-clinic-2027-02-09' && cic_event_slug( '!!!', $t( '2027-02-09 16:00' ), $tz ) === 'event-2027-02-09' );
$now = $t( '2027-03-10 12:00' );
check( 'event state', cic_event_state( 'draft', 0, $now ) === 'draft' && cic_event_state( 'publish', $now + 1, $now ) === 'published' && cic_event_state( 'publish', $now - 1, $now ) === 'past' && cic_event_state( 'publish', $now - 1, $now, true ) === 'cancelled' && cic_event_state( 'trash', $now + 1, $now ) === 'draft' );
check( 'when: one day with times', cic_event_when( $t( '2027-03-16 16:00' ), $t( '2027-03-16 17:00' ), false, $now, $tz ) === [ 'text' => 'Tue, Mar 16 · 4–5 pm', 'on' => false ] );
check( 'when: across noon', cic_event_when( $t( '2027-03-16 10:00' ), $t( '2027-03-16 15:30' ), false, $now, $tz )['text'] === 'Tue, Mar 16 · 10 am–3:30 pm' );
check( 'when: all day', cic_event_when( $t( '2027-03-16 00:00' ), $t( '2027-03-17 00:00' ), true, $now, $tz )['text'] === 'Mar 16' );
check( 'when: a run not yet started', cic_event_when( $t( '2027-03-20 00:00' ), $t( '2027-04-12 00:00' ), true, $now, $tz )['text'] === 'Mar 20 – Apr 11' );
check( 'when: a run that is on', cic_event_when( $t( '2027-03-03 00:00' ), $t( '2027-04-12 00:00' ), true, $now, $tz ) === [ 'text' => 'On now, until Apr 11', 'on' => true ] );
check( 'when: timed across days', cic_event_when( $t( '2027-03-20 18:00' ), $t( '2027-03-21 10:00' ), false, $now, $tz )['text'] === 'Mar 20 – Mar 21' );
check( 'when: another year is named', cic_event_when( $t( '2028-01-05 00:00' ), $t( '2028-01-06 00:00' ), true, $now, $tz )['text'] === 'Jan 5, 2028' );
$bases = [ '' => 'events', 'workshops' => 'events/workshops' ];
check( 'event path', cic_event_path( 'workshops', 'a-2027-02-09', $bases ) === 'events/workshops/a-2027-02-09' && cic_event_path( '', 'a-2027-02-09', $bases ) === 'events/a-2027-02-09' && cic_event_path( 'speakers', 'a', $bases ) === 'events/a' );
```

- [ ] **Step 2:** Run `php dev/checks.php`. Expected: fails with `cic_event_clean not found`.
- [ ] **Step 3: Implement the five functions** in `rules.php`. They call no WordPress function beyond `sanitize_title`, `wp_strip_all_tags`, `esc_url_raw`, `is_wp_error`/`WP_Error` and `wp_date`. The time-range wording ("4–5 pm", "10 am–3:30 pm") follows the existing `cic_ev_time()` in `inc/events.php`; move that logic here as a private helper `cic_event_times( int $start, int $end, DateTimeZone $tz ): string` rather than copying it, since `cic_ev_time()` is deleted in task 4.
- [ ] **Step 4:** Run `php dev/checks.php`. Expected: `All N checks passed`.
- [ ] **Step 5:** Commit: `feat(events): rules for an Event's facts, address, state and when-text`.

### Task 2: The Event record and its Details box

**Files:**
- Create: `careers-industry-core/inc/events/store.php`, `careers-industry-core/inc/events/admin.php`
- Modify: `careers-industry-core/careers-industry-core.php` (requires), `careers-industry-core/inc/uninstall-wipe.php` (`CIC_WIPE_POST_TYPES` gains `ci_event`), `careers-industry-core/inc/accounts/signups.php:66-81` (`cic_signup_cap`, `cic_signup_enabled`)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: Task 1's functions.
- Produces:
  - `cic_event_key( int $id ): string`
  - `cic_event_by_key( string $key ): ?WP_Post` (meta lookup on `cic_ev_key`, any status but trash)
  - `cic_event_facts( int $id ): array` — every meta of the table without its prefix, typed (`start`, `end`, `cap` int; `allday`, `signup` bool), with a new Event's defaults (`aud` `SP`, `signup` true).
  - `cic_event_save_facts( int $id, array $clean ): void`
  - `cic_events_query( array $args = [] ): WP_Post[]` — `$args`: `state` (`upcoming` = Published with end > now, default; `past`; `draft`; `all`), `type`, `limit`; ordered by `cic_ev_start` ascending (`past`: descending).

- [ ] **Step 1: Write the failing checks.**

```php
check( 'uninstall removes Events', in_array( 'ci_event', CIC_WIPE_POST_TYPES, true ) );
lift( "$core/events/store.php", 'cic_event_key' );
check( 'event key is 32 hex and stable', cic_event_key( 7 ) === md5( 'ci_event:7' ) );
$su = (string) file_get_contents( "$core/accounts/signups.php" );
check( 'sign-up settings come from the Event, not the old overrides', strpos( $su, 'cic_ev_over' ) === false && strpos( $su, 'cic_event_by_key' ) !== false );
```

- [ ] **Step 2:** Run `php dev/checks.php`. Expected: the three checks fail.
- [ ] **Step 3: Register `ci_event`** on `init` in `store.php` with the settings under Naming, labels "Events" / "Event", and `register_post_meta` for each key (not shown in REST). Implement the five Produces functions. `cic_signup_cap( $key )` returns the Event's `cap`; `cic_signup_enabled( $key )` returns its `signup`; both keep returning their current values for `cic_test_event_key()`.
- [ ] **Step 4: The Details box** in `admin.php`: `add_meta_box( 'cic_event_details', 'Details', …, 'ci_event', 'normal', 'high' )`, a `form-table` posting `cic_ev[...]` with the keys `cic_event_clean()` reads. Inputs: `type=date` Date and End date (optional), `type=time` From and To with the note "Chicago time", All day checkbox, Place, Description (textarea, 6 rows), Event Type select (None + the five labels from `cic_ev_pages()`), Audience select (Students & partners / Students / Partners), Sign-up checkbox "People can sign up" with a Limit number input ("0 or empty for no limit"), Outside link URL and label. Follow the Expo form's input conventions (`careers-industry-core/inc/expo/admin.php:914-945`). The photo is the editor's own Featured image panel, relabelled "Event photo".
- [ ] **Step 5: Save** on `save_post_ci_event` (nonce `cic_event_details`, capability `manage_options`, skip autosaves and revisions): run `cic_event_clean()`; on success `cic_event_save_facts()`; on error apply R1 (set the post back to `draft` if it was being published, without re-entering the hook) and flash the message with `cic_flash()`. Set `cic_ev_key` if absent.
- [ ] **Step 6:** Run `php dev/checks.php` and `composer lint`. Expected: both pass.
- [ ] **Step 7:** Commit: `feat(events): the Event record, its Details box and sign-up settings`.

### Task 3: Addresses

**Files:**
- Create: `careers-industry-core/inc/events/routes.php`
- Modify: `careers-industry-core/inc/events/store.php` (slug upkeep on save)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_event_slug`, `cic_event_path`, `cic_event_facts`.
- Produces:
  - `cic_event_bases(): array` — `[ '' => path of the Fairs & Events page, 'workshops' => …, … ]` from option `ci_pages` and `get_page_uri()`, only for published pages (the pattern of `cic_rev_page()` in `inc/reviews/events.php:349`).
  - `cic_event_url( int|WP_Post $event ): string` (R4), also returned from the `post_type_link` filter.
  - `cic_event_resolve( string $slug, callable $by_slug, callable $by_old_slug ): array` — pure: `[ 'id' => int, 'redirect' => bool ]`, id `0` when unknown. `$by_slug( $slug ): int` and `$by_old_slug( $slug ): int` return a Published Event's ID or 0.
  - `cic_event_next_slugs( string $current, string $wanted, array $old ): array` — pure: `[ 'slug' => string, 'old' => string[] ]`; when `$wanted !== $current`, `$current` (if not empty) joins `old` once and `$wanted` leaves `old`.

- [ ] **Step 1: Write the failing checks.**

```php
foreach ( [ 'cic_event_resolve', 'cic_event_next_slugs' ] as $fn ) lift( "$core/events/routes.php", $fn );
$cur = fn( $s ) => $s === 'b-2027-02-09' ? 5 : 0; $old = fn( $s ) => $s === 'a-2027-02-09' ? 5 : 0;
check( 'address: the current one resolves', cic_event_resolve( 'b-2027-02-09', $cur, $old ) === [ 'id' => 5, 'redirect' => false ] );
check( 'address: an old one redirects', cic_event_resolve( 'a-2027-02-09', $cur, $old ) === [ 'id' => 5, 'redirect' => true ] );
check( 'address: unknown', cic_event_resolve( 'zzz', $cur, $old ) === [ 'id' => 0, 'redirect' => false ] );
check( 'address: a retitle keeps the old one', cic_event_next_slugs( 'a-2027-02-09', 'b-2027-02-09', [] ) === [ 'slug' => 'b-2027-02-09', 'old' => [ 'a-2027-02-09' ] ] );
check( 'address: going back to an old one', cic_event_next_slugs( 'b-2027-02-09', 'a-2027-02-09', [ 'a-2027-02-09' ] ) === [ 'slug' => 'a-2027-02-09', 'old' => [ 'b-2027-02-09' ] ] );
check( 'address: unchanged', cic_event_next_slugs( 'a', 'a', [ 'x' ] ) === [ 'slug' => 'a', 'old' => [ 'x' ] ] );
```

- [ ] **Step 2:** Run `php dev/checks.php`. Expected: fails with `cic_event_resolve not found`.
- [ ] **Step 3: Implement** the Produces functions, then the WordPress wiring, following `inc/reviews/events.php:373-476` for each piece:
  - on `init` (priority 20), one rule per base: `^<base>/([a-z0-9-]+)/?$` → `index.php?ci_event=$matches[1]`, flushed only when the option `cic_event_rewrite` signature (all bases joined) changes;
  - a `request` filter applying R3's first three steps (page wins; under the Reviews base a `ci_rev` request whose slug matches no Review Event but matches an Event becomes a `ci_event` request);
  - `template_redirect` (priority 1): an old slug or a wrong base → `wp_safe_redirect( cic_event_url(), 301 )`;
  - `redirect_canonical` off for `ci_event` requests.
- [ ] **Step 4: Slug upkeep** (R2) in the save path of Task 2: after the facts are saved for a Published Event, compute `wp_unique_post_slug( cic_event_slug(...), $id, 'publish', 'ci_event', 0 )`, apply `cic_event_next_slugs()`, and update `post_name` and `cic_ev_old_slugs`.
- [ ] **Step 5:** Run `php dev/checks.php` and `composer lint`. Expected: both pass.
- [ ] **Step 6:** Commit: `feat(events): an Event's address under its type page, old addresses redirect`.

### Task 4: The lists read Events; the feed goes

**Files:**
- Modify: `careers-industry-core/inc/events.php` (rewritten: keeps only `cic_ev_tz`, `cic_ev_pages`, `cic_events_for_site`, `cic_ev_site_bust`, the REST route), `careers-industry-core/inc/events/rules.php` (`cic_event_row`), `careers-industry-core/inc/events/store.php` (the one-time clear), `careers-industry-core/careers-industry-core.php:57-120` (activation and cron: no `cic_ev_fetch`, no `cic_ev_refresh`), `careers-industry-core/inc/admin-menu.php:461`, `careers-industry-core/inc/site-data.php` (drop `calendar`), `careers-industry-core/inc/reviews/events.php` (delete `cic_rev_sync`, `cic_rev_match`, `cic_rev_pick`, the `update_option_cic_ev_stale` hook and the sync call in the `cic_rev_hourly` handler; keep whatever else that handler does), `careers-industry-core/inc/uninstall-wipe.php` (leave `cic_ev_refresh` in `CIC_WIPE_CRON`: old sites may still have it)
- Test: `dev/checks.php` (delete the feed checks at 592–627 and any other check that lifts a deleted function; add the ones below), `tests/e2e/mu-plugins/ci-e2e.php` (delete the fake Illinois feed at 109–147; add the helper route below), `tests/e2e/setup.sh:27`

**Interfaces:**
- Consumes: `cic_events_query`, `cic_event_facts`, `cic_event_when`, `cic_event_url`, `cic_event_key`.
- Produces:
  - `cic_event_row( array $ev, int $now, DateTimeZone $tz ): array` — pure. `$ev`: `key`, `title`, `url`, `img`, plus the facts. Returns exactly the keys the theme reads today, `id`, `date`, `ts`, `time`, `t`, `loc`, `desc`, `aud`, `page`, `type`, `url`, `img`, `series`, `rev`, `signup`, plus `end` and `on`. `id` = key; `page` = the Event Type; `type` = `''`; `series` = false; `rev` = `''`; `desc` = first 40 words; `time` and `date` per R5 (`time` is the part of the when-text after " · " for a one-day timed Event, the whole text otherwise).
  - `cic_events_for_site(): array` — unchanged name, caching (transient `cic_ev_site`, 10 minutes) and filter; built from `cic_events_query( [ 'state' => 'upcoming' ] )`. The transient is deleted on `save_post_ci_event`, `deleted_post`, `trashed_post` and thumbnail changes.
  - e2e helper `POST /wp-json/ci-e2e/v1/event` — body: `title`, `date`, `from`, `to`, `end_date`, `allday`, `type`, `aud`, `status` (`publish` default), `loc`, `desc`, `signup`, `cap`, `content`; returns `{ id, key, url, slug }`. With `id` in the body it updates that Event instead (only the keys sent). It goes through `cic_event_clean()` and the same save path as the Details box.

- [ ] **Step 1: Write the failing checks.**

```php
lift( "$core/events/rules.php", 'cic_event_row' );
$ev = [ 'key' => str_repeat( 'a', 32 ), 'title' => 'Clinic </script>', 'url' => 'https://x.test/events/workshops/clinic-2027-03-16/', 'img' => '', 'start' => $t( '2027-03-16 16:00' ), 'end' => $t( '2027-03-16 17:00' ), 'allday' => false, 'loc' => 'Room 145', 'desc' => str_repeat( 'word ', 60 ), 'type' => 'workshops', 'aud' => 'S', 'signup' => true ];
$r = cic_event_row( $ev, $now, $tz );
check( 'row: the keys the theme reads', array_keys( $r ) === [ 'id', 'date', 'ts', 'time', 't', 'loc', 'desc', 'aud', 'page', 'type', 'url', 'img', 'series', 'rev', 'signup', 'end', 'on' ] );
check( 'row: a one-day Event', $r['date'] === '2027-03-16' && $r['time'] === '4–5 pm' && $r['page'] === 'workshops' && $r['id'] === $ev['key'] && $r['signup'] === true && $r['on'] === false );
check( 'row: description is trimmed to 40 words', str_word_count( $r['desc'] ) === 40 );
$on = cic_event_row( [ 'start' => $t( '2027-03-03 00:00' ), 'end' => $t( '2027-04-12 00:00' ), 'allday' => true ] + $ev, $now, $tz );
check( 'row: an Event that is on is dated today and keeps its real start', $on['date'] === '2027-03-10' && $on['time'] === 'On now, until Apr 11' && $on['on'] === true && $on['ts'] === $t( '2027-03-03 00:00' ) );
$evphp = (string) file_get_contents( "$core/events.php" );
foreach ( [ 'calendars.illinois.edu', 'cic_ev_fetch', 'cic_ev_over', 'cic_ev_map', 'wp_remote_get' ] as $gone ) check( "events.php no longer has $gone", strpos( $evphp, $gone ) === false );
$all = ''; foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$ROOT/careers-industry-core" ) ) as $f ) if ( substr( (string) $f, -4 ) === '.php' && strpos( (string) $f, 'uninstall-wipe.php' ) === false ) $all .= file_get_contents( (string) $f );
foreach ( [ 'cic_ev_fetch', 'cic_ev_upcoming', 'cic_ev_key(', 'cic_rev_sync', 'cic_ev_calendar_url' ] as $gone ) check( "the plugin no longer calls $gone", strpos( $all, $gone ) === false );
```

- [ ] **Step 2:** Run `php dev/checks.php`. Expected: the new checks fail.
- [ ] **Step 3: Implement `cic_event_row`** and rewrite `cic_events_for_site_build()` on top of it; `img` is the featured image URL (size `large`) or `apply_filters( 'cic_event_default_img', '', $type )`.
- [ ] **Step 4: Delete the feed** as listed under Files, and every caller the last check names. `cic_ev_key()` callers in `inc/reviews/events.php:300,306` go with `cic_rev_sync`. The staff sign-up screen (`inc/accounts/admin.php:1055`) and the account page (`inc/accounts/manage.php:43`) keep calling `cic_events_for_site()` unchanged.
- [ ] **Step 5: The one-time clear** (R7) in `store.php` on `plugins_loaded` priority 6, and from `cic_activate()`.
- [ ] **Step 6: e2e support:** remove the fake feed, add the helper route, and fix `setup.sh`. Run `grep -rn "8214\|icalGmail\|cic_ev_" tests/e2e` and repair or remove what it finds; `22-portfolio-reviews.spec.js` creates its Review Events through the `rev-event` helper (`ci-e2e.php:590`), which must insert the row directly if it relied on the feed.
- [ ] **Step 7:** Run `php dev/checks.php`, `composer lint`, `php -l` on each changed file. Expected: all pass.
- [ ] **Step 8:** Commit: `feat(events): the lists read Events; the Webtools feed reader is removed`.

### Task 5: The Event page and the lists in the theme

**Files:**
- Create: `careers-industry/inc/event-page.php`, `careers-industry/assets/img/events/*.svg` (six, R8)
- Modify: `careers-industry/functions.php` (require), `careers-industry/inc/blocks.php` (`ci_render_page_area`: a `ci_event` goes to `ci_render_event`), `careers-industry/inc/setup.php:303` (`ci_meta_description`), `careers-industry/assets/css/site.css` (Event page styles, reusing `.phead`, `.crumbs`, `.eyebrow`, `.wrap`, `.btn`), `careers-industry/assets/js/site.js` (`evDetails` at 706, `CAL_URL` at 158 and 361), `careers-industry/assets/js/sections/events.js:28`, `careers-industry/assets/js/sections/event-pages.js` (the `.dates` section, R6), `careers-industry/inc/convert-features.php:76`, `careers-industry-core/inc/events/store.php` (`cic_event_view`)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_event_facts`, `cic_event_when`, `cic_event_state`, `cic_event_bases`, `cic_event_url`.
- Produces:
  - plugin `cic_event_view( int $id ): array` — `title`, `state`, `when`, `on`, `loc`, `aud`, `desc`, `img` (URL), `img_alt`, `type`, `crumbs` (`[ [ label, url ], … ]`: Home, Fairs & Events, the type page when it has one), `link` (`[ url, label ]` or null).
  - theme `ci_render_event( WP_Post $post ): string` and `ci_event_default_img( string $type ): string`, the latter hooked to `cic_event_default_img`.

- [ ] **Step 1: Write the failing checks.**

```php
lift( "$theme/event-page.php", 'ci_event_html' );
$v = [ 'title' => 'A <script>alert(1)</script>', 'state' => 'past', 'when' => 'Tue, Mar 16 · 4–5 pm', 'on' => false, 'loc' => '<b>Room</b>', 'aud' => 'S', 'desc' => "One\n\n</script>Two", 'img' => 'https://x.test/a.svg', 'img_alt' => '', 'type' => 'workshops', 'crumbs' => [ [ 'Home', 'https://x.test/' ], [ 'Workshops', 'https://x.test/events/workshops/' ] ], 'link' => [ 'https://example.org/r', 'Register' ] ];
$h = ci_event_html( $v, '<p>free area</p>' );
check( 'event page: facts are text, never markup', strpos( $h, '<script>' ) === false && strpos( $h, '<b>Room</b>' ) === false && strpos( $h, '&lt;b&gt;Room' ) !== false );
check( 'event page: one h1, the notice, the paragraphs, the link, then the free area', substr_count( $h, '<h1' ) === 1 && strpos( $h, 'This event has passed.' ) !== false && substr_count( $h, '<p class="ev-desc">' ) === 2 && strpos( $h, 'href="https://example.org/r"' ) !== false && strpos( $h, '<p>free area</p>' ) > strpos( $h, 'ev-desc' ) );
check( 'event page: students-only says so; both says nothing', strpos( $h, 'For students' ) !== false && strpos( ci_event_html( [ 'aud' => 'SP', 'state' => 'published' ] + $v, '' ), 'For students' ) === false );
check( 'event page: no passed notice on an upcoming Event', strpos( ci_event_html( [ 'state' => 'published' ] + $v, '' ), 'This event has passed.' ) === false );
$js = (string) file_get_contents( "$ROOT/careers-industry/assets/js/site.js" ) . file_get_contents( "$ROOT/careers-industry/assets/js/sections/events.js" );
check( 'the theme no longer links to the Webtools calendar', strpos( $js, 'calendars.illinois.edu' ) === false && strpos( $js, 'Full Illinois calendar' ) === false );
```

- [ ] **Step 2:** Run `php dev/checks.php`. Expected: fails with `ci_event_html not found`.
- [ ] **Step 3: Implement `ci_event_html( array $view, string $content ): string`** (pure, escapes every fact) with the order of spec point 16: breadcrumb, `<h1>`, notice, when · place · audience (`For students` / `For partners`, nothing for `SP`), photo, description paragraphs as `<p class="ev-desc">`, the outside link as a button, then `$content`. `ci_render_event()` calls it with `cic_event_view()` and `apply_filters( 'the_content', $post->post_content )`, wrapped in the same `<main id="view" …>` element the other branches of `ci_render_page_area` use.
- [ ] **Step 4: Head:** `ci_meta_description()` returns the first 155 characters of the description for a `ci_event`; the document title is the Event's title (WordPress default, verify).
- [ ] **Step 5: Lists.** In `site.js`, `evDetails` links to `e.url` in the same tab with the label `Details`, and `CAL_URL` is removed with its uses. In `events.js`, the "Full Illinois calendar ↗" link and its wording key are removed (the Subscribe link comes in phase 4). In `event-pages.js`, the Reviews `.dates` section renders `revRows(revs)` followed by `evRows(list)` (R6). Then run `node tools/site-text.js` and `node tools/prune-sections.js`.
- [ ] **Step 6: Images and styles.** Add the six SVGs and the Event page CSS. `npm run build`.
- [ ] **Step 7:** Run `php dev/checks.php`, `node --check` on the three JS files, `node tools/site-text.js --check`, `node tools/prune-sections.js --check`. Expected: all pass.
- [ ] **Step 8:** Commit: `feat(events): the Event page, default images, and lists that link to it`.

### Task 6: Staff screens

**Files:**
- Modify: `careers-industry-core/inc/events/admin.php` (`cic_events_admin_page`), `careers-industry-core/inc/admin-menu.php:130-165,235` (hub tabs: `events` first and default; `calendar` removed; its old slug redirects to `events`), `careers-industry-core/inc/admin-help.php` and `careers-industry-core/inc/accounts/signups.php:4` (wording that sends staff to Webtools or "Calendar and event pages")
- Test: `dev/checks.php`

**Interfaces — Consumes:** `cic_events_query`, `cic_event_facts`, `cic_event_state`, `cic_event_when`, `cic_event_url`, `cic_signup_counts( $key, $ts )`.

- [ ] **Step 1: Write the failing check.**

```php
$adm = ''; foreach ( [ 'admin-menu.php', 'admin-help.php', 'events/admin.php', 'accounts/signups.php', 'accounts/admin.php' ] as $f ) $adm .= file_get_contents( "$core/$f" );
check( 'staff screens: the All events tab exists and the calendar screen is gone', strpos( $adm, 'cic_events_admin_page' ) !== false && strpos( $adm, 'cic_ev_settings_page' ) === false );
check( 'staff wording no longer mentions Webtools or the calendar screen', stripos( $adm, 'webtools' ) === false && strpos( $adm, 'Calendar and event pages' ) === false );
```

- [ ] **Step 2:** Run `php dev/checks.php`. Expected: both fail.
- [ ] **Step 3: Implement `cic_events_admin_page()`**: a `widefat` table (the hub's hand-built style, no `WP_List_Table`) with columns Date (when-text), Title, Type, State, Sign-ups (`confirmed / limit`, and `+N waiting`; `—` when off); an **Add event** button to `post-new.php?post_type=ci_event`; filter links Upcoming (default), Past, Drafts, All, and a type select; row actions Edit and View (View only when Published). After saving in the editor, a "Back to all events" link returns here.
- [ ] **Step 4:** Rewrite the help and sign-up wording; remove the calendar tab and add the redirect.
- [ ] **Step 5:** Run `php dev/checks.php` and `composer lint`. Expected: both pass.
- [ ] **Step 6:** Commit: `feat(events): All events for staff; the calendar settings screen is removed`.

### Task 7: End-to-end, documents, version

**Files:**
- Create: `tests/e2e/specs/33-site-events.spec.js`
- Modify: `tests/e2e/specs/06-admin.spec.js`, `11-admin-workflow.spec.js`, `16-privacy.spec.js` and any other spec that expected feed events or the calendar screen; `README.md`, `docs/editing.md`, `docs/developing.md`, `careers-industry-core/README.md`, `careers-industry/README.md` (every passage about the Illinois calendar); `VERSION` → `1.48.0`

**Interfaces — Consumes:** the e2e helper `POST /wp-json/ci-e2e/v1/event` (Task 4) and the helpers in `tests/e2e/helpers.js`.

- [ ] **Step 1: Write `33-site-events.spec.js`** with these tests (each creates its Events through the helper unless it says "in wp-admin"; dates are relative to today):
  - `staff create and publish an Event in wp-admin` — fill title and the Details box for tomorrow 4–5 pm, type Workshops, publish; expect the editor's View link to match `/events/workshops/[a-z0-9-]+-\d{4}-\d{2}-\d{2}/$`.
  - `an Event's page shows its facts and free area` — content `<!-- wp:paragraph --><p>Bring a draft.</p><!-- /wp:paragraph -->`; expect one `h1` with the title, the when-text, the place, "Bring a draft.", and a breadcrumb link to Workshops.
  - `a title with markup is shown as text` — title `<script>window.__x=1</script>Clinic`; on the page and on `/events/workshops/` expect `window.__x` undefined and the literal text visible.
  - `an untyped Event sits under Fairs & Events` — expect its URL to match `/events/[a-z0-9-]+/$` and the Event listed on `/events/` and on no type page.
  - `the type page lists its Events and links to their pages` — a Workshops Event appears on `/events/workshops/`; its Details link goes to its page.
  - `a Draft is not public` — status `draft`; anonymous GET of `/?ci_event=<slug>` is 404; `/wp-json/ci/v1/events` has no row with its key.
  - `a Past Event keeps its page and leaves the lists` — date yesterday; its page is 200 and says "This event has passed."; the REST list omits it.
  - `two Events with the same title on the same day` — second slug ends `-2`; both pages are 200.
  - `a retitled Event's old address redirects` — retitle through the helper's update (`id` in the body); old URL answers 301 to the new one.
  - `a retyped Event's old address redirects` — Workshops → Guest Speakers; `/events/workshops/<slug>/` answers 301 to `/events/guest-speakers/<slug>/`.
  - `a real page wins over an Event address` — `/events/workshops/` still shows the Workshops page.
  - `an exhibition that is on shows "On now"` — all-day from 3 days ago to 10 days ahead; the Exhibitions list row reads `On now, until`; no sign-up button on it.
  - `sign-up from the list respects the Event's limit` — limit 1; a first student is confirmed, a second is waitlisted (reuse the sign-up helpers in `04-accounts.spec.js`).
  - `Events with no photo use the type's default image` — the page's image `src` ends `/assets/img/events/workshops.svg`.
  - `the calendar settings screen is gone` — the Events hub has an "All events" tab and no "Calendar and event pages" tab.
- [ ] **Step 2:** Run `npm run e2e:start && npm run e2e -- --trace off specs/33-site-events.spec.js`. Expected: all pass. Fix code, not tests, on a failure of behaviour the spec states.
- [ ] **Step 3:** Run the whole suite: `npm run e2e -- --trace off`. Repair specs that expected feed events (give them Events through the helper); expected: all pass. `npm run e2e:stop`.
- [ ] **Step 4: Documents:** rewrite the calendar passages to describe creating Events on the site (Events › All events › Add event; the Details box; the free area; addresses; what Draft, Published and Past mean). Bump `VERSION`.
- [ ] **Step 5:** Run everything CI runs (`.github/workflows/ci.yml`): `php dev/checks.php`, `composer lint`, `node --check` on changed JS, `node tools/prune-sections.js --check`, `node tools/site-text.js --check`, `npm run build`. Expected: all pass.
- [ ] **Step 6:** Commit: `docs: Events are created on the site; 1.48.0`, with the spec changes in a separate `test(events): …` commit before it.
