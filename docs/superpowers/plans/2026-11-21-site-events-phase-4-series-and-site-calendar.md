# Events on the site, phase 4: Series, Duplicate and the Site calendar — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Staff repeat an Event by duplicating it; the copies stay linked as a Series that the lists show as one entry; the site publishes its own calendar that people can subscribe to, and every Event page offers "Add to calendar".

**Architecture:**
- **Series is one post meta value** shared by its Events (`cic_ev_series`). Nothing else links them: each Event keeps its own page, address, sign-ups and Review Event.
- **Duplicate is one function** that makes a Draft from an Event, copying an explicit list of facts and nothing else.
- **Lists group at the edge.** `cic_events_for_site()` keeps returning one row per Event (the staff screens, sign-up and the account page need that). A pure function folds a Series' rows into one entry for the public lists.
- **The Site calendar is text built by pure functions** (one Event → its calendar lines; a list of entries → a calendar), served at one public address and, for a single Event, as a download from its page. It reuses the escaping and line-folding helpers the advising invites already use (`cic_ics_escape`, `cic_ics_fold`).
- **One new file per concern:** `careers-industry-core/inc/events/series.php` and `careers-industry-core/inc/events/calendar.php`, loaded after `booking.php` and before `admin.php`.

**Tech Stack:** WordPress 6.6+ / PHP 8.0+, post meta, rewrite rules, iCalendar (RFC 5545) text, vanilla JS, plain-PHP checks (`dev/checks.php`), Playwright e2e in Docker.

**Spec:** `docs/superpowers/specs/2026-11-20-site-events-design.md`, points 8 (the calendar part), 16 ("Add to calendar", "Other dates"), 21 (the Subscribe link, the Expo on the full list), 24–27, 34–37, 46–47 (Duplicate, Series). ADR 0005. Vocabulary: `CONTEXT.md` › Events (Series, Site calendar). The plans for phases 1–3 in this folder hold the meta tables and rulings R1–R8, P1–P12 and B1–B11, which still bind.

## Global Constraints

**Terms.** Use the glossary's: Event, Series, Site calendar, Draft, Published, Cancelled, Past. "Duplicate" is the action's name. Never "recurring", "repeat rule", "feed" in wording shown to staff or visitors; the Site calendar is "the Site calendar" or "Subscribe", never "the feed".

**Naming and placement.**
- `cic_event_series_*` and `cic_event_duplicate*` in `inc/events/series.php`; `cic_event_cal_*` in `inc/events/calendar.php`.
- New post meta on `ci_event`:

  | Key | Holds |
  |---|---|
  | `cic_ev_series` | the Series' ID: `s` followed by the post ID of the Event first duplicated, e.g. `s412`; absent when the Event is in no Series |
  | `_cic_ev_rev_settings` | booking settings carried by a duplicate until its Review Event row is created (array: `len`, `gap`, `format`, `per_student`, `book_days`, `close_hours`, `approve_all`); removed when the row is made |

- `cic_event_facts()` gains `'series' => string` (`''` when none).
- Only `manage_options` may duplicate or unlink. Duplicate and unlink are POSTs with a per-Event nonce.
- Times in calendar text are UTC (`…Z`) for timed Events and dates (`VALUE=DATE`) for all-day ones, worked out in `cic_ev_tz()`.
- Version: bump `VERSION` to `1.51.0`. Run `node tools/site-text.js` and `node tools/prune-sections.js` after changing section wording; CI checks both.

**Rulings** (where the spec is silent; each has its reason):
- **S1 What Duplicate copies** (spec 24): title, the free area (`post_content`), the photo (the same attachment), place, description, Event Type, audience, sign-up on/off, the sign-up limit, the outside link and its label, all-day, the time of day (see S2), booking on/off, and — when the original has a Review Event — its booking settings into `_cic_ev_rev_settings`. **Never copied:** the date, `cic_ev_key`, `cic_ev_cancelled`, `cic_ev_cancel_mailed`, `cic_ev_old_slugs`, `_cic_ev_refused`, `_cic_ev_refused_in`, `_cic_ev_first`, sign-ups, the Review Event row, Reviewers, Availability, Review Sessions, the waitlist, revisions, and the post's status (the copy is always a Draft).
- **S2 "The date empty".** The copy has no date (`cic_ev_start` and `cic_ev_end` 0), so it cannot be published until staff give it one. So that staff need only pick a day, the copy remembers the original's time of day: the Details box of a dateless Draft shows the From and To times of the Event it was duplicated from (kept in the two existing time fields of the form through `_cic_ev_refused_in`-style prefill, not in new meta).
- **S3 Series membership.** Duplicating an Event with no Series gives the original and the copy the ID `s<original's post ID>`. Duplicating an Event already in a Series gives the copy that Series' ID. Unlinking removes the meta from that one Event only. A Series left with one Event is not cleaned up: it simply shows as an ordinary entry (spec 26).
- **S4 The Series entry on a list** (spec 26). Among the rows a list shows, the upcoming Published Events that share a Series ID and that list are folded into one entry: everything from the earliest (its title, photo, place, time, sign-up button and link), plus `dates`: the first three upcoming dates as `Mmm D` with each Event's address, and `more`: how many further ones. Shown as `Feb 9, Feb 16, Feb 23 and 3 more`. A Series with one upcoming Event on that list is an ordinary entry. Folding happens per list: on a type page only that type's Events fold together. An Event that is "On now" still leads its Series.
- **S5 "Other dates" on an Event's page** (spec 16): the other Events of its Series that are Published, not Cancelled and not Past, earliest first, at most 12, each as its "when" text linking to its page. Hidden when there are none.
- **S6 The Site calendar's address** is `<home>/site-calendar.ics` (query form `/?ci_calendar=1` on plain permalinks). A real page or file at that path wins. Anyone may read it; it is the same for everyone (spec 37).
- **S7 What the Site calendar holds** (spec 8, 35, 36): every Published Event whose end is no more than 30 days ago; every Cancelled Event cancelled no more than 30 days ago, marked `STATUS:CANCELLED`; the current Expo when it is public, as one all-day entry on its day linking to the Expo page; and the Expo's Review Event, when it has one that is not cancelled, at its own times linking to its page. Events with booking are ordinary entries (their page is the Event's). Drafts, trashed and scheduled Events never appear.
- **S8 An entry** (spec 35): `UID` `<cic_ev_key>@<site host>` (the Expo: `expo-<id>@<host>`; its Review Event: `<row id>@<host>`), so an edit updates the subscriber's entry; `DTSTAMP` and `LAST-MODIFIED` from the Event's last change; `SUMMARY` the title; `DTSTART`/`DTEND`; `LOCATION` when there is a place; `DESCRIPTION` the first 300 characters of the description, a blank line, then the page's address; `URL` the page's address. No attendees, no organiser, no alarms.
- **S9 Freshness.** The response is built from a cache that every Event save, cancel, restore, trash and delete clears (the same moments `cic_ev_site_bust()` runs), and is sent with `Cache-Control: public, max-age=900`. The calendar names itself `X-WR-CALNAME` = the site's name + ` events` and asks clients to refresh hourly (`REFRESH-INTERVAL;VALUE=DURATION:PT1H`).
- **S10 Add to calendar** (spec 34): a link on a Published Event's page, in the actions area after the outside link, to `<the Event's address>?ics=1`, which downloads that one Event as `<slug>.ics` (`Content-Disposition: attachment`). Offered for a Published Event that is not Cancelled and not Past; the address itself answers for any Published Event and is not found for others.
- **S11 The Expo on Fairs & Events** (spec 21, 36): the full list gains one entry for the current public Expo on its day, linking to the Expo page, with no sign-up button. It appears on Fairs & Events only, not on type pages or the home page's lists unless they already show it.
- **S12 Subscribe** (spec 21): the Fairs & Events list ends with a `Subscribe` link to the Site calendar (a `webcal://` link, with the plain `https://` address beside it as `Copy the address`).

## Review Focus

1. **Duplicating an Event that has people.** A copy of an Event with sign-ups, a Review Event with Reviewers, or one that is Cancelled, is a clean Draft: none of those people, no cancelled mark, sign-up count zero, its own key. (Task 1 tests.)
2. **Text in calendar files.** A title, place or description with commas, semicolons, backslashes, line breaks, emoji, or a line longer than 75 bytes comes out as valid calendar text, and cannot start a new property or a new entry. (Task 3 tests.)
3. **All-day and multi-day in the calendar.** An all-day Event on one day has `DTEND` the next day; a three-day one ends the day after its last; one on the day clocks change is still one day. A timed Event at 11:30 pm Chicago is on the right UTC day. (Task 3 tests.)
4. **A Series across lists.** A Series whose Events have different Event Types (staff changed one) folds only within each list; an unlinked Event shows on its own again; a Cancelled or Draft member never appears in `dates`. (Task 2 tests.)
5. **Private things in a public file.** The Site calendar never contains a Draft, a scheduled or trashed Event, a sign-up count, a person's name, a Reviewer's link, or the free area's content. (Task 3 tests, task 4 e2e.)

---

### Task 1: Series and Duplicate

**Files:**
- Create: `careers-industry-core/inc/events/series.php` (load it after `inc/events/booking.php`)
- Modify: `careers-industry-core/inc/events/store.php` (meta registration, `cic_event_facts`), `inc/events/booking.php` (`cic_event_rev_ensure` uses carried settings), `inc/events/admin.php` (Details box, All events list), `inc/events/lifecycle.php` only if a per-user notice helper must be shared
- Modify: `tests/e2e/mu-plugins/ci-e2e.php` (helper below)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_event_facts( int $id ): array`, `cic_event_save_facts( int $id, array $clean )`, `cic_event_rev( int $id ): ?array` (its `settings`), `cic_rev_settings_defaults()`, `cic_events_query()`, `cic_event_url()`, `cic_event_when()`, the per-user notice and POST-handler pattern of the cancel action in `inc/events/admin.php`.
- Produces:
  - `cic_event_duplicate_meta( array $facts, string $series ): array` — PURE. The meta the copy gets, keyed without the `cic_ev_` prefix: `start` 0, `end` 0, and S1's copied facts, plus `series`. Contains none of S1's "never copied" keys.
  - `cic_event_series_id( int $post_id, string $current ): string` — PURE. `$current` when not empty, else `'s' . $post_id` (S3).
  - `cic_event_duplicate( int $id ): int|WP_Error` — makes the Draft (S1–S3), returns its ID. Refuses for a non-Event or without `manage_options`.
  - `cic_event_series_unlink( int $id ): void`.
  - `cic_event_series_members( string $series, int $except = 0 ): WP_Post[]` — the Series' Events in any state but trash, by start (dateless last).
  - Admin: `admin_post_cic_event_duplicate` (nonce `cic_event_duplicate_<ID>`) → redirects to the copy's edit screen with the notice `Duplicated. Give this one its date, then publish it.`; `admin_post_cic_event_unlink` (nonce `cic_event_unlink_<ID>`).
  - Details box: a `Duplicate` button (any saved Event); when the Event is in a Series, a `Series` row listing the other members (title when it differs, when-text or `No date yet`, state, link to edit) and an `Unlink from this Series` button.
  - All events: a `Series` column (`—`, or `N dates` linking to the list filtered to that Series through `&series=<id>`), a `Duplicate` row action, and the `series` filter.
  - e2e helper `POST /wp-json/ci-e2e/v1/event-duplicate { id }` → `{ id }`.

- [ ] **Step 1: Write the failing checks:**
  - `cic_event_series_id( 412, '' )` → `'s412'`; `cic_event_series_id( 500, 's412' )` → `'s412'`.
  - `cic_event_duplicate_meta()` from facts with a start, end, key, cancelled 1700000000, cancel_mailed 3, old_slugs `['a']`, cap 12, signup true, booking true, type `reviews`, loc `Room 1`: result has `start` 0, `end` 0, `cap` 12, `signup` true, `booking` true, `type` `reviews`, `loc` `Room 1`, `series` as given; and has no `key`, `cancelled`, `cancel_mailed`, `old_slugs` keys.
- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.
- [ ] **Step 3: Implement.** `cic_event_duplicate()` inserts the post as a Draft with the title, content and thumbnail, writes the meta, sets the Series ID on the original when it had none, carries the Review Event's settings (S1), and prefills the copy's time of day (S2). `cic_event_rev_ensure()` reads `_cic_ev_rev_settings` when it creates a row and then deletes it.
- [ ] **Step 4: Run** `php dev/checks.php` and `COMPOSER_ALLOW_SUPERUSER=1 composer lint` — clean.
- [ ] **Step 5: Commit** — `feat(events): Duplicate an Event; duplicates stay linked as a Series`

### Task 2: A Series on the lists and on the page; the Expo on the full list

**Files:**
- Modify: `careers-industry-core/inc/events/rules.php` (`cic_event_row`, new grouping function), `inc/events.php` (`cic_events_for_site_build`, the `/ci/v1/events` route, the data the theme asks for), `inc/events/store.php` (`cic_event_view`)
- Modify: `careers-industry/inc/setup.php`, `careers-industry/inc/event-page.php`, `careers-industry/assets/js/site.js`, `careers-industry/assets/js/sections/events.js`, `careers-industry/assets/js/sections/event-pages.js`, `careers-industry/assets/css/site.css`
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: Task 1's `series` fact and `cic_event_series_members()`; `cic_event_row( array $ev, int $now, DateTimeZone $tz ): array`; `cic_expo_current()`, the Expo row's `status`, `start_ts`, `title`, `venue`, and `cic_expo_page_url()`.
- Produces:
  - `cic_event_row()`'s `series` key is the Series ID (`''` when none) instead of `false`.
  - `cic_event_rows_folded( array $rows, DateTimeZone $tz ): array` — PURE (S4). Rows in, rows out, order kept by the first member; a folded entry gains `dates` (list of `[ 'd' => 'Feb 9', 'url' => … ]`, at most 3) and `more` (int ≥ 0); an unfolded row has `dates` `[]` and `more` 0. Folding considers only rows with the same non-empty `series` **and** the same `page`.
  - `cic_events_for_lists(): array` — `cic_events_for_site()` folded, plus S11's Expo entry (a row with `id` `''`, `signup` false, `page` `''`, `type` `'expo'`, `url` the Expo page) when there is a current public Expo still to come. The theme's page data and the `/ci/v1/events` route use this; the staff screens, sign-up and the account page keep `cic_events_for_site()`.
  - `cic_event_view()` gains `'others' => array` of `[ 'when' => string, 'url' => string ]` (S5).
  - `ci_event_html()` prints, after the free area, `<section class="wrap ev-others"><h2>Other dates</h2><ul>…</ul></section>` when `others` is not empty.
  - The lists draw a folded entry's dates under its title as links, in the wording of S4; a type page's "Next up" box uses the entry's first Event.

- [ ] **Step 1: Write the failing checks:**
  - `cic_event_rows_folded` with five rows of Series `s1`, page `workshops`, dated Feb 9, 16, 23, Mar 2, 9, and one row with no Series between them by date: two entries; the Series entry is the Feb 9 row with `dates` Feb 9, Feb 16, Feb 23 and `more` 2; the other row untouched, with `dates` `[]`.
  - Two rows of the same Series but pages `workshops` and `speakers`: not folded.
  - One row of a Series: `dates` `[]`, `more` 0.
  - `ci_event_html()` with two `others` contains `Other dates` and both addresses, escaped; with none, no `ev-others`.
- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.
- [ ] **Step 3: Implement.** Check every reader of the list rows in `site.js` and the sections for an assumption that one row is one Event (the sign-up button, the account's "my events", filters by audience): the folded entry's button is its first Event's.
- [ ] **Step 4: Run** `php dev/checks.php`, lint, `node tools/site-text.js --check`, `node tools/prune-sections.js --check`, `npm run build` — clean.
- [ ] **Step 5: Commit** — `feat(events): a Series is one entry on the lists; other dates on an Event's page; the Expo on Fairs & Events`

### Task 3: The Site calendar and Add to calendar

**Files:**
- Create: `careers-industry-core/inc/events/calendar.php` (load it after `series.php`)
- Modify: `careers-industry-core/inc/events/routes.php` (the `?ics=1` download on an Event's address, if it belongs there), `inc/events.php` (`cic_ev_site_bust` clears the calendar's cache), `inc/events/store.php` (`cic_event_view` gains the link)
- Modify: `careers-industry/inc/event-page.php`, `careers-industry/assets/js/sections/events.js` (the Subscribe link), `careers-industry/assets/css/site.css`
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_ics_escape( $s )` and `cic_ics_fold( $line )` (`inc/advising.php`), `cic_events_query()`, `cic_event_facts()`, `cic_event_url()`, `cic_event_key()`, `cic_expo_current()`, `cic_expo_review( int $expo_id )`, `cic_rev_url( $row )`, `cic_ev_site_bust()`.
- Produces:
  - `cic_event_cal_entry( array $e ): string[]` — PURE (S8). `$e`: `uid`, `title`, `start`, `end`, `allday`, `loc`, `desc`, `url`, `modified` (Unix), `cancelled` (bool), and `tz` (DateTimeZone). Returns the lines from `BEGIN:VEVENT` to `END:VEVENT`, unfolded and escaped.
  - `cic_event_cal_text( array $entries, string $name ): string` — PURE. The whole calendar: `BEGIN:VCALENDAR`, `VERSION:2.0`, `PRODID:-//Careers & Industry//Site calendar//EN`, `CALSCALE:GREGORIAN`, `METHOD:PUBLISH`, `X-WR-CALNAME`, the refresh line, the entries, `END:VCALENDAR`; every line folded with `cic_ics_fold()` and joined with CRLF, ending with CRLF.
  - `cic_event_cal_window( int $end, int $cancelled, int $now ): bool` — PURE (S7). True for a Published Event whose `$end` ≥ `$now − 30 days`; for a Cancelled one (`$cancelled` > 0), true only when `$cancelled` ≥ `$now − 30 days`.
  - `cic_event_cal_entries(): array` — S7's entries, earliest first.
  - `cic_event_cal_url(): string` — S6. The rewrite rule and query var `ci_calendar`; the response with `Content-Type: text/calendar; charset=utf-8` and S9's headers.
  - `<Event address>?ics=1` → S10's download.
  - `cic_event_view()` gains `'ics' => string` (the download address, or `''`); `ci_event_html()` prints `<a class="btn ghost" href="…">Add to calendar</a>` in the actions when it is set.
  - The Fairs & Events list ends with S12's two links.

- [ ] **Step 1: Write the failing checks:**
  - Timed entry, start 2027-02-09 16:00 Chicago, end 17:00: lines include `DTSTART:20270209T220000Z` and `DTEND:20270209T230000Z`, `UID:<uid>`, `SUMMARY:<title>`.
  - All-day one-day entry on 2027-03-03 (end = 00:00 Chicago on 03-04): `DTSTART;VALUE=DATE:20270303` and `DTEND;VALUE=DATE:20270304`; three days from 03-03: `DTEND;VALUE=DATE:20270306`; all-day on 2027-03-14 (clocks change): `DTEND;VALUE=DATE:20270315`.
  - 11:30 pm Chicago on 2027-02-09: `DTSTART:20270210T053000Z`.
  - Title `Meet, greet; repeat\now` + newline + `END:VEVENT`: the `SUMMARY` line is one property (`\,` `\;` `\\` `\n` escapes) and the lines contain exactly one `END:VEVENT`.
  - Cancelled: `STATUS:CANCELLED` present; not cancelled: absent.
  - No place: no `LOCATION` line. Description of 500 characters: the `DESCRIPTION` value starts with the first 300, then `\n\n`, then the address.
  - `cic_event_cal_text` of one entry with a 200-character title: no line over 75 bytes; every line ends CRLF; starts `BEGIN:VCALENDAR`, ends `END:VCALENDAR` + CRLF.
  - `cic_event_cal_window`: ended 29 days ago → true; 31 days ago → false; cancelled 29 days ago with an end next month → true; cancelled 31 days ago → false; upcoming → true.
- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.
- [ ] **Step 3: Implement.** Flush the rewrite rules once when the rule is first added (follow how phase 1's event rules did it). Check the Site calendar and the download with a real parser if one is available in the test environment (the plugin's own `cic_ics_parse()` reads calendars for advising: parse the output with it in a check and compare starts, ends and titles).
- [ ] **Step 4: Run** `php dev/checks.php`, lint, `node tools/site-text.js --check`, `node tools/prune-sections.js --check`, `npm run build` — clean.
- [ ] **Step 5: Commit** — `feat(events): the Site calendar to subscribe to; Add to calendar on every Event page`

### Task 4: End to end, documents, version

**Files:**
- Create: `tests/e2e/specs/36-series-and-site-calendar.spec.js`
- Modify: specs the new behaviour breaks; `tests/e2e/mu-plugins/ci-e2e.php` (helpers only); the e2e README
- Modify: `docs/editing.md`, `docs/developing.md`, the plugin README, the in-plugin Help (how to repeat an Event; what Subscribe gives people; that the site neither reads nor sends to the Webtools calendar, and that the Site calendar's address can be added to another calendar by hand), `CONTEXT.md` only if a term moved, `VERSION` → `1.51.0`

- [ ] **Step 1: Write `36-series-and-site-calendar.spec.js`,** one test per line:
  1. Staff press Duplicate on a Published Event that has a sign-up and a limit: the copy opens as a Draft with the same title, place, description, type, limit and photo, the original's times of day, no date, and nobody signed up; publishing without a date is refused; with a date it publishes at its own address.
  2. Duplicating the copy adds a third to the same Series; All events shows `3 dates` for each and the Series filter lists the three.
  3. The type page lists the Series as one entry with the three dates, each linking to its own page; signing up from the entry signs up for the first only.
  4. Each Event's page lists the other two under `Other dates`.
  5. Unlink one: it becomes its own entry; the other two still fold; cancelling one of those leaves an ordinary entry and its date gone from `Other dates`.
  6. Duplicating an Event with booking and a Reviewer: the copy has booking on, no Reviewers, and after publishing its Review Event has the original's Slot length and format.
  7. Duplicating a Cancelled Event gives a Draft that is not Cancelled.
  8. The Site calendar answers `200` with `text/calendar`, parses, and contains each Published Event once with its page's address; a Draft, a scheduled and a trashed Event are absent; the free area's text and any person's name are absent.
  9. After a change of time the same `UID` carries the new time; after Cancel the entry has `STATUS:CANCELLED`.
  10. With a public Expo: Fairs & Events lists it once, linking to the Expo page, and the Site calendar holds an all-day entry for its day and, when it has a Review Event, that as well.
  11. An Event's page has `Add to calendar`; the download is a calendar file with exactly one entry whose `UID` matches the Site calendar's for that Event; a Draft's `?ics=1` is not found.
  12. Fairs & Events shows `Subscribe`, whose address is the Site calendar's.
- [ ] **Step 2: Run** the new spec on a fresh site; fix code, not tests, for real defects.
- [ ] **Step 3: Run the whole suite** on a fresh site: `npm run e2e -- --trace off`. Expected: 0 failed.
- [ ] **Step 4: Documents and version.**
- [ ] **Step 5: Run** every CI check: `php dev/checks.php`, lint, `node tools/site-text.js --check`, `node tools/prune-sections.js --check`, `npm run build`.
- [ ] **Step 6: Commit** — tests, then documents and version, as separate commits.
