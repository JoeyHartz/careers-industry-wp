# Illinois Design Expo, phase 3: Program, Pitches, Panels, Expo Schedule and My Expo — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Staff build the day's Expo Schedule (Spaces, the career fair, the portfolio review, Program Items and other entries, with Fixed Entries) and print a run of show. Partners and alumni send Program Pitches, and staff invite Panelists. Everyone taking part sees their own My Expo, chooses Program Items, reserves Workshop Places (with a waitlist) and downloads the day as a calendar file.

**Architecture:**
- **Data:** six new `cic_expo_*` tables (`CIC_EXPO_DB` 4).
- **Rules:** pure functions in `rules.php`, checked by `dev/checks.php`. They cover clashes, Workshop Place decisions, Pitch and invitation transitions, who sees which entry, and moving times to a new date.
- **Writes:** every state change happens under `cic_expo_locked`, and email goes after the lock.
- **Moves:** the Review Event's time follows its Schedule Entry through the existing `event_moved` Session Change.
- **Panel invitation links:** stateless HMAC (`cic_sign`), like advising's confirm and decline links. The link opens a page; nothing changes on GET.
- **Reminders:** a new daily cron, `cic_expo_daily`.
- **Front end:** four new features in `expo-live.js`, plus two new block pages, Program and My Expo.

**Tech Stack:** WordPress 6.6+ / PHP 8.1, `$wpdb` + `dbDelta`, WP REST, WP-Cron, vanilla JS sections, Playwright e2e.

**Spec:** `docs/superpowers/specs/2026-11-19-illinois-design-expo-design.md` points 6 (Spaces and entries copied to a new Expo), 15 (a table's Space), 22 (the Review Event's time comes from its entry), 23 (the Representative's read-only My Expo), 25–39, 44 (the Program and My Expo pages), 46 ("Presenters" in Show to), 49 (My Expo in the sub-menu), and 54–55 (the phase 3 emails and personal data). Vocabulary: `CONTEXT.md` › Illinois Design Expo.

## Global Constraints

**Terms.** Use the glossary's: Program, Program Item, Program Format (Workshop, Talk, Panel), Program Pitch, Panelist, Expo Schedule, Schedule Entry, Fixed Entry, Space, My Expo, Workshop Place.
- Never "session" for a Program Item: a Review Session is a different thing.
- Never "agenda" or "itinerary" in user-facing text.
- Call a Panel speaker a Panelist, not a "speaker".
- "Run of show" means only the staff printout.

**Naming.**
- Functions are `cic_expo_*`.
- Tables are `cic_expo_spaces`, `cic_expo_entries`, `cic_expo_items`, `cic_expo_people`, `cic_expo_pitches`, `cic_expo_choices`.
- `CIC_EXPO_DB` = `4`.
- REST routes go under `ci/v1/expo…`, always acting on `cic_expo_current()`.
- New features are added to `expo-live.js`; there is no new section file (the count of 17 is checked).

**Taking part.** A person takes part in the current Expo if they are any of:
- an Expo Attendee (attending);
- an approved member of an organization with a Table Registration in pending, confirmed or withdraw_req status;
- a Representative, through their link;
- a presenter of a published Program Item;
- an accepted Panelist;
- an approved Reviewer at the Expo's Review Event;
- staff.

Only people taking part see Schedule Entry times and Spaces. Signed-out visitors and anyone else see each Program Item's title, format, description, presenters and image, with no time and no Space.

**Entry audiences.** The values are exactly `everyone`, `exhibitors`, `presenters`, `reviewers` and `staff`.
- `everyone` means everyone taking part.
- `exhibitors` means members of organizations with a Table Registration (pending or confirmed), plus Representatives.
- `presenters` means presenters and accepted Panelists.
- `reviewers` means approved Reviewers at the Expo's Review Event.
- `staff` means `manage_options`.
- Staff see every entry.

**Fixed Entries.**
- A Fixed Entry is on the My Expo of everyone in its audience, and nobody can remove it.
- A new Expo starts with three Fixed Entries for `everyone`: Check-in (doors open to +30 min), Career fair (doors open to close) and Lunch (12:00–13:00 Chicago). Staff can untick Fixed on any of them.
- The Review Event's entry is fixed for `reviewers` only.

**Workshop Places.**
- A Workshop with a capacity greater than 0 holds places.
- When an Expo Attendee chooses it, they get a place if one is free; otherwise they join the waitlist (first come, first served).
- When a place frees up, the first person on the waitlist is promoted and emailed.
- Two Workshop Places can't overlap in time (409 `cic_expo_place_clash`).
- Talks and Panels may overlap, and the response then carries an `overlaps` note.
- Anything that overlaps the student's own Review Session gets a `review_overlap` note.

**Pitches.**
- Who can pitch: members of an organization with a Table Registration (pending is enough), or alumni who are Expo Attendees. A pitch from an alum signs them up.
- Formats are Workshop or Talk.
- Lengths are 30, 45, 60 or 90 minutes.
- A pitch has up to 4 co-presenters (name and email).
- Pitches close at `settings.pitch_close`, which defaults to 23:59 Chicago 30 days before the Expo.

**Panels.**
- Staff invite people from three pools: Representatives of confirmed Exhibitors, alumni Expo Attendees, and faculty Expo Attendees.
- Invitations are accepted or declined by HMAC link.
- One reminder goes out 5 days after the invitation if there's no answer.
- At most one moderator per Panel.
- Only accepted Panelists are shown.

**Changes.** When a Program Item's time or Space changes, its presenters, accepted Panelists and everyone who chose it are emailed, through the mail queue, after the lock.

**Personal data.**
- Pitches, people (presenters and Panelists), and choices are personal data. They are exported, erased, removed when the account is deleted, and listed in `CIC_WIPE_TABLES`.
- Erasing someone releases their Workshop Places and promotes the waitlist.

**Calendar file.** One VEVENT per entry on the person's My Expo. UID is `expo-<expo id>-e<entry id>@<host>`, and SEQUENCE is the entry's `seq`, which goes up each time its time or Space changes.

**Upkeep.**
- Styles use tokens only, in both light and dark mode.
- Run `node tools/site-text.js` after any wording change.
- Run `python3 tools/patterns.py` after any pattern change.
- PHPCS prints nothing.
- Specs 16, 24–28 reseed the Expo and run serially (`workers: 1`).

**Version:** `1.44.0`.

## Review Focus

1. **Staff move the Expo to a new date after the schedule is built.** Every entry keeps its local time of day on the new date. The Review Event follows its entry, through the Session Change. Program people get one email each.
   - *Test:* Task 2, e2e.
2. **Two attendees take the last Workshop Place at the same moment.** One gets the place and the other goes on the waitlist. When the place frees up, the first person on the waitlist is promoted and emailed.
   - *Test:* Task 6, a parallel e2e test plus a cancel.
3. **A Panel invitation link is forwarded.** The decline link can't accept, and a changed id or signature gets 403. After the person answers, the link shows their answer and changes nothing.
   - *Test:* Task 5.
4. **A signed-out visitor or a non-participant opens the Program.** No time and no Space appears in the HTML, in `CI.expo` or in REST.
   - *Test:* Task 9, with an HTML and JSON grep.
5. **A person who holds a Workshop Place is erased.** The place is freed, the next person is promoted, and no other rows are touched.
   - *Test:* Task 7.

---

## File Structure

| File | Responsibility |
|---|---|
| `careers-industry-core/inc/expo/schema.php` (modify) | The six tables, `CIC_EXPO_DB = 4` |
| `careers-industry-core/inc/expo/rules.php` (modify) | Pure rules (Task 1) |
| `careers-industry-core/inc/expo/schedule.php` (create) | Spaces, entries, defaults and copying, the date-move shift, clashes, the Review Event's time, run of show |
| `careers-industry-core/inc/expo/program.php` (create) | Program Items, people (presenters and Panelists), Panel invitations and reminders, the change emails |
| `careers-industry-core/inc/expo/pitches.php` (create) | Program Pitches |
| `careers-industry-core/inc/expo/myexpo.php` (create) | Taking part, the entries a person sees, choices, Workshop Places and the waitlist, the day .ics |
| `careers-industry-core/inc/expo/rest.php`, `notify.php`, `admin.php`, `expos.php`, `review.php`, `reps.php` (modify) | Routes, emails, staff screens, public data, the Review Event's time from its entry, the Representative's My Expo |
| `careers-industry-core/careers-industry-core.php` (modify) | Load the new files; `cic_expo_daily` cron, scheduled on activation and cleared on deactivation |
| `careers-industry-core/inc/privacy.php`, `inc/uninstall-wipe.php`, `inc/accounts/core.php` | Personal data, the wipe list (tables and cron), account deletion |
| `careers-industry/inc/block-styles.php`, `assets/js/block-options.js`, `assets/js/site.js`, `careers-industry-core/inc/expo/rules.php` | "Show to: Presenters" |
| `careers-industry/assets/js/sections/expo-live.js`, `inc/sections.php`, `inc/convert-features.php`, `site.js` (`SEC_KEYS`), `inc/site-text.json` | Features `expo.program`, `expo.my`, `expo.pitch`, `expo.panel` |
| `careers-industry/inc/pages.php`, `inc/expo-pages.php`, `inc/menus.php`, `assets/js/account.js` | The Program and My Expo pages, the menu migration, My Expo on the landing and in the account |
| `tests/e2e/specs/28-expo-program.spec.js` (create), `29-expo-day.spec.js` (create), plus 16, 17, 27, 15, 01, 07 as needed; `tests/e2e/mu-plugins/ci-e2e.php`; `tests/e2e/shard.sh` | Tests |
| `docs/editing.md`, `docs/developing.md`, `tests/e2e/README.md`, `VERSION` | Docs and release |

---

### Task 1: Tables and pure rules

**Files:**
- Modify: `careers-industry-core/inc/expo/schema.php`, `careers-industry-core/inc/expo/rules.php`, `careers-industry-core/inc/uninstall-wipe.php`, `careers-industry-core/careers-industry-core.php`
- Create (as guarded stubs, loaded): `schedule.php`, `program.php`, `pitches.php`, `myexpo.php`
- Test: `dev/checks.php`

**Interfaces — produces these tables:**
- **`spaces`:** id, expo_id, name varchar(120), capacity int unsigned DEFAULT 0, sort int, KEY expo_id.
- **`entries`:**
  - id, expo_id;
  - kind varchar(12): `fair`, `review`, `item` or `other`;
  - item_id bigint DEFAULT 0;
  - title varchar(190);
  - start_ts, end_ts;
  - space_id bigint DEFAULT 0;
  - audience varchar(12), default `everyone`;
  - fixed tinyint(1) DEFAULT 0;
  - seq int unsigned DEFAULT 0;
  - created, updated;
  - KEY expo_id, KEY item_id.
- **`items`:**
  - id, expo_id;
  - format varchar(10): `workshop`, `talk` or `panel`;
  - title varchar(190), descr text, audience varchar(190);
  - image_id bigint DEFAULT 0;
  - capacity int unsigned DEFAULT 0;
  - status varchar(12), default `draft`: `draft`, `published` or `cancelled`;
  - pitch_id bigint DEFAULT 0;
  - created, updated;
  - KEY expo_id.
- **`people`:**
  - id, item_id, user_id DEFAULT 0;
  - name varchar(190), email varchar(190);
  - role varchar(12): `presenter`, `panelist` or `moderator`;
  - status varchar(12): `accepted`, `invited` or `declined`;
  - pool varchar(12): `rep`, `alumni`, `faculty` or `pitch`;
  - invited datetime NULL, answered datetime NULL, reminded tinyint DEFAULT 0;
  - KEY item_id, KEY email.
- **`pitches`:**
  - id, expo_id, user_id, org_id DEFAULT 0;
  - format varchar(10), title varchar(190), descr text, audience varchar(190);
  - length smallint;
  - copresenters text (JSON list of {name, email});
  - needs text;
  - status varchar(12), default `submitted`: `submitted`, `changes`, `approved` or `declined`;
  - note text;
  - item_id bigint DEFAULT 0;
  - created, updated;
  - KEY expo_id, KEY user_id.
- **`regs`** (existing table) gains `space_id bigint DEFAULT 0` — the Space a confirmed table is in (spec 15).
- **`choices`:**
  - id, expo_id, item_id, user_id;
  - status varchar(10): `chosen`, `place` or `waitlist`;
  - created;
  - UNIQUE item_user (item_id, user_id), KEY user_id.

**Interfaces — produces these pure rules in `rules.php`:**
- `cic_expo_overlaps( int $a_start, int $a_end, int $b_start, int $b_end ): bool` — half-open intervals: touching ends don't overlap.
- `cic_expo_clashes( array $entries, array $people_by_entry ): array`.
  - Input: `$entries` are rows with id, start_ts, end_ts, space_id and item_id (capacity is joined in), plus `space_capacity`. `$people_by_entry` maps an entry id to a list of person keys (`u:<uid>` or `e:<email>`).
  - Output: a list of `[ 'type' => 'space'|'person'|'capacity', 'a' => id, 'b' => id|0, 'who' => key|'' ]`.
    - `space`: two entries in the same non-zero Space overlap.
    - `person`: the same key appears in two overlapping entries.
    - `capacity`: a Workshop's capacity is greater than its Space's non-zero capacity.
- `cic_expo_place_decide( int $capacity, int $taken ): string` — `chosen` when capacity is 0, `place` when taken < capacity, otherwise `waitlist`.
- `cic_expo_promote_next( array $waitlist_rows ): int` — the id of the earliest row by `created` then `id`, or 0.
- `cic_expo_pitch_next( string $status, string $action, bool $staff ): ?string`. Only these moves are allowed; anything else returns null.

  | From | Action | By | To |
  |---|---|---|---|
  | submitted | approve | staff | approved |
  | submitted | decline | staff | declined |
  | submitted | changes | staff | changes |
  | changes | resubmit | owner | submitted |
  | changes | approve | staff | approved |
  | changes | decline | staff | declined |
  | submitted | withdraw | owner | declined |
  | changes | withdraw | owner | declined |

- `cic_expo_invite_next( string $status, string $action ): ?string` — invited → accepted on accept; invited → declined on decline; accepted → declined on decline (they withdraw); anything else null.
- `cic_expo_entry_visible( array $entry, array $viewer ): bool`.
  - `$viewer` is `[ 'staff', 'taking_part', 'exhibitor_member', 'presenter', 'reviewer' ]`, all booleans.
  - Staff always see the entry. Otherwise the viewer must be taking part, and the entry's audience must be one of: `everyone`; `exhibitors` with `exhibitor_member`; `presenters` with `presenter`; `reviewers` with `reviewer`. `staff` never matches for non-staff.
- `cic_expo_shift_ts( int $ts, int $old_start, int $new_start, DateTimeZone $tz ): int` — the same local time of day, moved by the number of calendar days between the old and new start dates (DST-safe).
- `cic_expo_pitch_close_default( int $start_ts, DateTimeZone $tz ): int` — 23:59 local, 30 days before.
- `cic_expo_pitch_clean( array $in ): array`. Returns `[ $clean, $errors ]`.
  - format: workshop or talk;
  - title: 1–190 characters;
  - descr: 1–2000 characters, plain text;
  - audience: up to 190 characters;
  - length: 30, 45, 60 or 90;
  - copresenters: up to 4, each with a name and a valid email, de-duplicated by email (non-scalars skipped);
  - needs: up to 1000 characters.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`, lifting each function:

```php
check( 'overlap: touching', ! cic_expo_overlaps( 0, 10, 10, 20 ) );
check( 'overlap: inside', cic_expo_overlaps( 0, 10, 5, 6 ) );
$en = [ [ 'id' => 1, 'start_ts' => 0, 'end_ts' => 60, 'space_id' => 7, 'capacity' => 40, 'space_capacity' => 30 ], [ 'id' => 2, 'start_ts' => 30, 'end_ts' => 90, 'space_id' => 7, 'capacity' => 0, 'space_capacity' => 30 ], [ 'id' => 3, 'start_ts' => 30, 'end_ts' => 90, 'space_id' => 8, 'capacity' => 0, 'space_capacity' => 0 ] ];
$cl = cic_expo_clashes( $en, [ 1 => [ 'u:5' ], 3 => [ 'u:5' ] ] );
check( 'clash: space', in_array( [ 'type' => 'space', 'a' => 1, 'b' => 2, 'who' => '' ], $cl, true ) );
check( 'clash: person', in_array( [ 'type' => 'person', 'a' => 1, 'b' => 3, 'who' => 'u:5' ], $cl, true ) );
check( 'clash: capacity', in_array( [ 'type' => 'capacity', 'a' => 1, 'b' => 0, 'who' => '' ], $cl, true ) );
check( 'place: open', cic_expo_place_decide( 0, 99 ) === 'chosen' );
check( 'place: room', cic_expo_place_decide( 2, 1 ) === 'place' );
check( 'place: full', cic_expo_place_decide( 2, 2 ) === 'waitlist' );
check( 'promote: first', cic_expo_promote_next( [ [ 'id' => 9, 'created' => '2027-01-02' ], [ 'id' => 4, 'created' => '2027-01-01' ] ] ) === 4 );
check( 'pitch: staff approve', cic_expo_pitch_next( 'submitted', 'approve', true ) === 'approved' );
check( 'pitch: owner cannot approve', cic_expo_pitch_next( 'submitted', 'approve', false ) === null );
check( 'pitch: resubmit', cic_expo_pitch_next( 'changes', 'resubmit', false ) === 'submitted' );
check( 'invite: accept', cic_expo_invite_next( 'invited', 'accept' ) === 'accepted' );
check( 'invite: accept twice', cic_expo_invite_next( 'accepted', 'accept' ) === null );
$v = fn( $o ) => $o + [ 'staff' => false, 'taking_part' => true, 'exhibitor_member' => false, 'presenter' => false, 'reviewer' => false ];
check( 'entry: everyone', cic_expo_entry_visible( [ 'audience' => 'everyone' ], $v( [] ) ) );
check( 'entry: not taking part', ! cic_expo_entry_visible( [ 'audience' => 'everyone' ], $v( [ 'taking_part' => false ] ) ) );
check( 'entry: exhibitors', cic_expo_entry_visible( [ 'audience' => 'exhibitors' ], $v( [ 'exhibitor_member' => true ] ) ) && ! cic_expo_entry_visible( [ 'audience' => 'exhibitors' ], $v( [] ) ) );
check( 'entry: staff only', ! cic_expo_entry_visible( [ 'audience' => 'staff' ], $v( [ 'presenter' => true ] ) ) && cic_expo_entry_visible( [ 'audience' => 'staff' ], $v( [ 'staff' => true, 'taking_part' => false ] ) ) );
$tz = new DateTimeZone( 'America/Chicago' );
$o = ( new DateTime( '2027-03-10 10:00', $tz ) )->getTimestamp(); $n = ( new DateTime( '2027-03-17 10:00', $tz ) )->getTimestamp();
check( 'shift: across DST keeps 12:00', cic_expo_shift_ts( ( new DateTime( '2027-03-10 12:00', $tz ) )->getTimestamp(), $o, $n, $tz ) === ( new DateTime( '2027-03-17 12:00', $tz ) )->getTimestamp() );
check( 'pitch close default', cic_expo_pitch_close_default( ( new DateTime( '2027-04-16 10:00', $tz ) )->getTimestamp(), $tz ) === ( new DateTime( '2027-03-17 23:59', $tz ) )->getTimestamp() );
[ $c, $e ] = cic_expo_pitch_clean( [ 'format' => 'panel', 'title' => '', 'descr' => 'x', 'length' => 50, 'copresenters' => [ [ 'name' => 'A', 'email' => 'a@x.com' ], [ 'name' => 'B', 'email' => 'A@x.com' ] ] ] );
check( 'pitch clean errors', isset( $e['format'], $e['title'], $e['length'] ) && count( $c['copresenters'] ) === 1 );
```

- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL.
- [ ] **Step 3: Implement** the schema (`CIC_EXPO_DB` = 4), the wipe entries, the rules and the stubs.
- [ ] **Step 4: Run.** Expected: everything passes, and `vendor/bin/phpcs` prints nothing.
- [ ] **Step 5: Commit** `feat(expo): phase 3 tables and rules`.

### Task 2: Spaces, the Expo Schedule and the run of show

**Files:**
- Create or modify: `careers-industry-core/inc/expo/schedule.php`, `admin.php`, `review.php`, `expos.php`, `notify.php`
- Test: `tests/e2e/specs/28-expo-program.spec.js` (create, serial), `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces — produces:**
- **Spaces:** `cic_expo_spaces( int $expo_id ): array`, `cic_expo_space_save( int $expo_id, array $in, int $id = 0 ): int|WP_Error` and `cic_expo_space_delete( int $id ): bool`. Delete is refused while an entry, or a registration's table (`regs.space_id`, Task 1), uses the Space.
- **Entries:**
  - `cic_expo_entries( int $expo_id ): array`, sorted by start then sort;
  - `cic_expo_entry_save( int $expo_id, array $in, int $id = 0 ): int|WP_Error`. It validates that start < end, that both fall on the Expo's date (Chicago), that the audience is allowed, and that the Space belongs to this Expo. It bumps `seq` when the time or Space changes. For an `item` entry it then sends the change emails (Task 3's `cic_expo_item_changed_mail`, guarded by `function_exists`). For the `review` entry it calls `cic_expo_review_follow_entry()`;
  - `cic_expo_entry_delete( int $id ): bool`. The `fair` and `review` entries can't be deleted, only edited.
- **Defaults and copying:** `cic_expo_schedule_defaults( int $expo_id ): void`.
  - It runs once, when a new Expo is created.
  - It creates the Check-in, Career fair and Lunch entries from Global Constraints. Career fair is `kind = fair`.
  - `cic_expo_copy_schedule( int $from, int $to ): void` copies Spaces and every `other` and `fair` entry, mapping each time to the new date with `cic_expo_shift_ts`. "New Expo" gets a "Copy Spaces and the schedule from <latest>" tick box, ticked by default; when it's ticked the defaults aren't created.
- **Moving the Expo:** `cic_expo_schedule_follow( array $before, array $after ): int`.
  - It's called from `cic_expo_do_save` before `cic_expo_review_follow` when `start_ts` changed.
  - It shifts every entry with `cic_expo_shift_ts` and bumps each one's `seq`.
  - It returns the number moved.
  - When only the hours change (same date), entries stay where they are, and staff are warned in the flash about entries that now fall outside the Expo's hours.
- **The Review Event's time:**
  - The Review Event gets a `review` entry when it's created (`cic_expo_review_create`), with the Expo's hours and audience `reviewers`, fixed.
  - `cic_expo_review_follow_entry( array $entry ): string` moves the Review Event to the entry's times, using the same moved, new_start, new_end then `event_moved` steps.
  - `cic_expo_review_follow` uses the entry's times when an entry exists, otherwise the Expo's hours (ADR 0001 amendment, spec 22).
- **Clashes:** `cic_expo_schedule_clashes( int $expo_id ): array`. It runs `cic_expo_clashes` with the people from Task 3 and the Reviewers from the Review Event, and is shown as warnings above the schedule.
- **Admin:** a new "Expo Schedule" section with:
  - a Spaces table (add, rename, capacity, delete);
  - an entries table (title, kind, start, end, Space, audience, Fixed, edit, delete, add an entry);
  - clash warnings;
  - a **Run of show** button that opens `admin-post.php?action=cic_expo_runofshow&expo=…` (nonce `cic_expo_runofshow`). It's a printable grid with Spaces as columns, 15-minute rows, entries spanning their rows, and print CSS, plus a **CSV** of entries (Start, End, Space, Title, Kind, Audience, Fixed, Presenters) with a BOM and `cic_csv_safe`.
- **Table Registrations:** the table-label form gains a Space select.

- [ ] **Step 1: Write the failing e2e tests** in `28-expo-program.spec.js`:
  - A new Expo has three Fixed Entries.
  - Staff add a Space and an entry.
  - Two entries in one Space show a clash warning.
  - Moving the Expo by 7 days moves every entry to the same time of day.
  - The Review Event follows its entry when the entry moves, with one Review Event row, the new time and an updated invite to a booked student.
  - The run of show lists the entries under their Spaces.
  - The CSV holds a row for each entry.
  - "New Expo" copies Spaces and entries.
- [ ] **Step 2: Run** (`--workers=1`). Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 28, 26, 24 and `php dev/checks.php`. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Spaces, the Expo Schedule and the run of show`.

### Task 3: Program Items and presenters (staff)

**Files:**
- Create or modify: `careers-industry-core/inc/expo/program.php`, `admin.php`, `notify.php`, `expos.php`
- Test: `28-expo-program.spec.js`

**Interfaces — produces:**
- `cic_expo_items( int $expo_id, bool $published_only = false ): array`, `cic_expo_item( int $id ): ?array`, and `cic_expo_item_save( int $expo_id, array $in, int $id = 0 ): int|WP_Error`. Saving handles format, title, descr, audience, capacity (Workshop only), image (Media Library id) and status. When an item is published it gets an `item` entry if it doesn't have one; staff set the time and Space.
- `cic_expo_item_people( int $item_id, bool $shown_only = false ): array`. Shown means presenters, plus Panelists and moderators who have accepted.
- `cic_expo_person_add( int $item_id, array $in ): int|WP_Error`. A presenter is added `accepted`. A Panelist is added `invited`, which hands off to Task 5's invitation sending, guarded by `function_exists`. Staff can also add faculty directly as presenters.
- `cic_expo_person_remove( int $id ): bool` and `cic_expo_person_set_moderator( int $item_id, int $person_id ): bool`. A Panel has at most one moderator.
- `cic_expo_item_changed_mail( int $item_id ): void`. It queues `expo_program_changed` ("Illinois Design Expo: <title> has moved") to presenters, accepted Panelists and everyone who chose the item.
- `cic_expo_item_cancel( int $id ): void`. It sets the item to `cancelled`, deletes its entry, releases its Workshop Places, and queues `expo_program_cancelled` to the same people.
- **Admin:** a "Program" section with:
  - an items table (format, title, status, people, entry time, interest count `n chose · m places · k waiting`);
  - item edit, with the image picked through the Media Library (`wp_enqueue_media`);
  - a people list per item, with add presenter, invite Panelist (Task 5), mark moderator and remove.
- **`cic_expo_front()`** gains `program`: published items with id, format, title, descr, audience, image (medium URL), and people (name, plus organization or "Alum"/"Faculty", plus role). It holds no times, no Spaces and no emails.

- [ ] **Step 1: Write the failing e2e tests:**
  - Staff create a Workshop with capacity 2 and a presenter, publish it, and give its entry a time.
  - Public `GET /expo` lists it with its presenter and no time or Space keys.
  - Moving its entry emails the presenter.
  - Cancelling the item emails the presenter and removes it from `GET /expo`.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 28 and checks. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Program Items and their presenters`.

### Task 4: Program Pitches

**Files:**
- Create or modify: `careers-industry-core/inc/expo/pitches.php`, `rest.php`, `admin.php`, `notify.php`
- Test: `28-expo-program.spec.js`

**Interfaces — produces:**
- `cic_expo_pitch_can( int $uid, array $expo ): string`. It returns `''`, `signin`, `inactive`, `not_pitcher` or `closed`.
  - Allowed: a member of an organization with a Table Registration (any status other than declined or withdrawn, via `cic_expo_can` and `cic_expo_reg_for_org`), or an approved alum.
  - Faculty and students get `not_pitcher`.
- `cic_expo_pitch_create( int $uid, array $in ): array|WP_Error`. It runs under the lock and uses `cic_expo_pitch_clean`. For an alum who isn't attending it calls `cic_expo_attend( $expo, $uid, 'signup' )` first. Emails: `expo_pitch_received` to the pitcher and `expo_alert_pitch` to staff.
- `cic_expo_pitch_update( int $pid, int $uid, array $in )`. Allowed only in status `changes`, and resubmits.
- `cic_expo_pitch_act( int $pid, string $action, bool $staff, string $note = '' )`. On approve it creates a draft Program Item: the format and text from the pitch, the pitcher as presenter, the co-presenters as presenters, and pool `pitch`. Emails: `expo_pitch_approved`, `expo_pitch_declined` or `expo_pitch_changes` (with `{note}`, defaulting to "No reason was given.").
- **REST:**
  - `GET /expo/pitches` returns my pitches;
  - `POST /expo/pitches` creates one;
  - `PATCH /expo/pitches/<id>` resubmits;
  - `POST /expo/pitches/<id>/withdraw`.

  All are signed in, rate-limited, `no-store`, and limited to the caller's own pitches. `/expo/me` gains `pitch: ''|code`.
- **Admin:** the details form gains "Pitches close" (default and re-derive like the other deadlines, refused unless before the start). A "Program Pitches" section lists pitches with approve, decline (with note) and ask for changes (with note), and the created item is linked once approved.

- [ ] **Step 1: Write the failing e2e tests:**
  - employer2 pitches a Talk and gets the receipt, and staff get an alert.
  - alum2 pitches and becomes an Expo Attendee.
  - A student gets `not_pitcher`.
  - After the deadline, `closed`.
  - Staff ask for changes, the owner resubmits, staff approve, and a draft item exists with employer2 as presenter.
  - Decline sends its email with the note.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 28 and checks. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Program Pitches`.

### Task 5: Panels and invitations

**Files:**
- Modify: `careers-industry-core/inc/expo/program.php`, `rest.php`, `notify.php`, `admin.php`, `careers-industry-core/careers-industry-core.php` (cron)
- Test: `28-expo-program.spec.js`

**Interfaces — produces:**
- `cic_expo_panel_pool( int $expo_id ): array`. Returns people to invite: `[ key, name, email, user_id, pool, org ]`. They are the Representatives of confirmed Exhibitors, plus attending alumni and faculty.
- `cic_expo_invite_link( array $person, string $action ): string`. It is `cic_expo_page_url()` plus `?panel=<id>&do=<accept|decline>&sig=` plus `cic_sign( 'expo-panel|' . $do . '|' . $id . '|' . $invited )`.
- `cic_expo_invite_check( int $id, string $do, string $sig ): ?array`. It uses `cic_verify`. A bad signature is rate-limited (`cic_rate_ok( 'expo_panel_bad', 30, HOUR_IN_SECONDS )`).
- `cic_expo_invite_answer( int $id, string $do, string $sig ): array|WP_Error`. It runs under the lock and uses `cic_expo_invite_next`. A second answer gets 409, together with the current answer. Staff are alerted with `expo_alert_panel_declined` on a decline.
- **REST:**
  - `GET /expo/panel?panel=&do=&sig=` is public with a valid signature, `no-store`. It returns `{ item: { title, format }, expo: { title, start, end, venue }, name, status, do }`. It never changes anything.
  - `POST /expo/panel` takes `{ panel, do, sig }` and answers. Signed-in invitees can also answer from their account, through `GET /expo/my` (Task 6) and `POST /expo/panel/mine { id, do }`.
- **Emails:** `expo_panel_invite` to the invitee, with Accept and Decline links, the item, and the Expo. `expo_panel_reminder` is the same plus "We haven't heard back."
- **Cron:** `cic_expo_daily`, scheduled hourly-safe at 9:00 Chicago, the same way `cic_acct_daily` schedules. It sends one reminder per invitation that is still `invited` 5 days or more after `invited`, then sets `reminded`. Add it to `CIC_WIPE_CRON` and `cic_deactivate`.
- **Theme:** `nocache_headers()` for `?panel=` on Expo pages, extending the reps hook scope check.

- [ ] **Step 1: Write the failing e2e tests:**
  - Staff create a Panel and invite the Representative of an Exhibitor without an account (employer2's registration confirmed) and `faculty2` (attending).
  - The invitation mail arrives with both links.
  - Following the decline link with `do=accept` gets 403, and a changed `sig` gets 403.
  - Accepting through POST makes the person shown in `GET /expo` (public).
  - A second answer gets 409.
  - The reminder: age the invitation 6 days (ci-e2e route `expo-invite-age`), run `cic_expo_daily` (runCron) and expect exactly one reminder. Running it again sends none.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 28 and checks. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Panels and Panelist invitations`.

### Task 6: My Expo, choices and Workshop Places

**Files:**
- Create or modify: `careers-industry-core/inc/expo/myexpo.php`, `rest.php`, `notify.php`, `reps.php`, `attendees.php` (`cic_expo_attend_cancel` releases places)
- Test: `tests/e2e/specs/29-expo-day.spec.js` (create, serial)

**Interfaces — produces:**
- `cic_expo_viewer( int $uid, array $expo ): array`. Returns the `cic_expo_entry_visible` viewer: staff, taking_part (the Global Constraints rule), exhibitor_member, presenter (a presenter of a published item, or an accepted Panelist or moderator, matched by user id or by email), reviewer (approved at the Expo's Review Event). `cic_expo_taking_part( int $uid, array $expo ): bool`.
- `cic_expo_my( int $uid, array $expo ): array`. Returns `{ entries: [ { id, title, kind, start, end, space, fixed, item_id, mine: 'fixed'|'chosen'|'place'|'waitlist'|'presenting'|'reviewing'|'table'|'review_session', position (waitlist) } ], notes: [ … overlaps … ] }`, in time order. It covers:
  - Fixed Entries for the viewer's audiences;
  - chosen items;
  - presenting or Panel items;
  - the Review Event entry for Reviewers;
  - the student's own Review Session (from `cic_rev_sessions`, at its slot time, titled "Your portfolio review with <Reviewer>");
  - the table for Exhibitor members, as a note with the table label and Space.
- `cic_expo_choose( int $uid, int $item_id ): array|WP_Error`. Expo Attendees only (403 `cic_expo_not_attending`), published items only. It runs under the lock and decides with `cic_expo_place_decide` (capacity versus the count of `place`). A `place` that overlaps another `place` of theirs gets 409 `cic_expo_place_clash`. It returns `{ status, position, notes }`. Emails: `expo_place_reserved` or `expo_place_waitlisted`.
- `cic_expo_unchoose( int $uid, int $item_id ): array|WP_Error`. It deletes the choice, and if it held a `place`, promotes with `cic_expo_promote_next` under the same lock and then emails `expo_place_promoted` after the lock.
- `cic_expo_release_places( int $expo_id, int $uid ): void`. It's used by attendee cancellation, erasure and item cancellation.
- `cic_expo_day_ics( int $uid, array $expo ): string`. One VEVENT per My Expo entry (Global Constraints UID and SEQUENCE), METHOD PUBLISH, CRLF, folded and escaped with the existing helpers.
- **REST:**
  - `GET /expo/my` (signed in, `no-store`) returns `cic_expo_my`, or 403 `cic_expo_not_taking_part`.
  - `GET /expo/my.ics` (signed in) sends a `text/calendar` download.
  - `POST /expo/choose { item }`.
  - `DELETE /expo/choose { item }`.
  - `/expo/me` gains `taking_part`, `presenter`, `reviewer` and `program: { <item id>: status }`.
- **Times for people taking part:** `GET /expo/program-times` (signed in, `no-store`) returns `{ <item id>: { start, end, space } }` only when the viewer is taking part, and 403 otherwise.
- **The Representative's My Expo:** `GET /expo/rep` gains `my` (`cic_expo_my` for a viewer with exhibitor_member true and taking_part true, plus any Panels they were invited to and accepted), and `?ics=1` on the same signed link returns that day as .ics.
- **Interest counts:** `cic_expo_interest( int $expo_id ): array`, mapping item id to `{ chosen, places, waiting }`. Staff only; Task 3's admin table shows it.

- [ ] **Step 1: Write the failing e2e tests** in `29-expo-day.spec.js`:
  - A student who isn't signed up gets 403 from `/expo/my`. After signing up, their My Expo lists the three Fixed Entries.
  - Choosing a Talk adds it.
  - With a Workshop of capacity 1, student and student2 choose it in parallel: one gets `place` and the other `waitlist`. The place holder unchooses, and student2 is promoted and gets `expo_place_promoted`.
  - A second Workshop at an overlapping time gets 409 `cic_expo_place_clash`.
  - `/expo/my.ics` holds one VEVENT per entry with stable UIDs.
  - A Representative's link shows Exhibitor entries and the table.
  - A non-participant gets 403 from `/expo/program-times`.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 29, 26, 28 and checks. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): My Expo, choices and Workshop Places`.

### Task 7: Personal data

**Files:**
- Modify: `careers-industry-core/inc/privacy.php`, `careers-industry-core/inc/accounts/core.php`
- Test: `tests/e2e/specs/16-privacy.spec.js`

**Interfaces:**
- **Export:** pitches (Expo, title, format, status, sent at); program roles (item, role, status); choices (item, status).
- **Erase:**
  - by user id and email (people rows match by email too), under each Expo's lock, honouring `$must`;
  - deletes pitches, people rows and choices;
  - releases Workshop Places through the promotion path, with promotion emails after the lock;
  - a Panel left with no Panelists alerts staff (`expo_alert_panel_empty`).
- **Account deletion:** the same, by user id.
- **Uninstall:** the table count in 16 goes from 15 to 21.

- [ ] **Step 1: Write the failing test:** a throwaway alum pitches, chooses a Workshop holding the only place (with student2 waiting), and is a Panelist. Export lists all three. Erasing removes them, promotes student2, and student2 is emailed.
- [ ] **Step 2: Run** 16. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 16 and 29. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Program, Pitches and Workshop Places in personal data`.

### Task 8: "Show to: Presenters"

**Files:**
- Modify: `careers-industry/inc/block-styles.php` (`CI_SHOW_TO`), `careers-industry/assets/js/block-options.js` (`SHOW_TO`), `careers-industry-core/inc/expo/rules.php` (`cic_expo_show_match`: `presenters` → `! empty( $viewer['presenter'] )`), `careers-industry/assets/js/site.js` (`ciShowMatch`, `ciShow` / `needs()` reading `d.presenter` from `/expo/me`), `dev/checks.php` (add a presenter viewer column and a `presenters` row; change the "unknown value" check to use another string; the node JS check covers the new row), `tests/e2e/mu-plugins/ci-e2e.php` (`expo-page2` groups), `tests/e2e/specs/27-expo-site.spec.js`
- Test: checks and 27

- [ ] **Step 1: Write the failing checks and the 27 case:** an accepted Panelist (`faculty2`) sees the "presenters only" group, and the student does not.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** checks and 27. Expected: PASS.
- [ ] **Step 5: Commit** `feat(blocks): "Show to: Presenters"`.

### Task 9: Front-end features

**Files:**
- Modify: `careers-industry/assets/js/sections/expo-live.js`, `careers-industry/inc/sections.php` (`CI_FEATURE_ONLY`), `careers-industry/inc/convert-features.php`, `careers-industry/assets/js/site.js` (`SEC_KEYS`), `careers-industry/inc/site-text.json` (via `node tools/site-text.js`), the site stylesheet
- Test: `29-expo-day.spec.js`; update `27-expo-site.spec.js` if helpers move

**Interfaces — produces these features** (each `extra: true` with `core`):

| Id | Name | Shows |
|---|---|---|
| `expo.program` | Program | Every published item as a card: format chip, title, description, presenters, image. Filter by format. For people taking part, the time and Space (from `/expo/program-times`). For Expo Attendees, **Add to My Expo** or **Reserve a place** or **Join the waitlist**, and a state chip (Added, Your place, Waitlist #n). Signed out: "Sign in to add this to your day". Notes for overlaps and the student's review. |
| `expo.my` | My Expo | The person's day in time order, with times, Spaces and a **Remove** button on items they chose (Fixed Entries have none). Waitlist positions. Their table and Panels. **Add to calendar** (downloads `/expo/my.ics`). For a Representative link (`?rep=&t=`), the read-only day with an `?ics=1` link. Not taking part: a line and a link to sign up or register. Signed out: sign in. |
| `expo.pitch` | Program Pitch | For people who may pitch (`/expo/me.pitch === ''`): the form (format, title, description, audience, length, up to 4 co-presenters, needs) and their pitches with status and staff note. In `changes` status the form is pre-filled for resubmitting. A closed deadline shows the server message and a contact link. Everyone else sees nothing. |
| `expo.panel` | Panel invitations | With `?panel=&do=&sig=`: the item, the Expo, "Accept" or "Decline" (POST), then the answer. The `panel`, `do` and `sig` parameters are removed from the address after loading. Signed in: their pending invitations from `/expo/my`, with accept and decline. Otherwise nothing. |

  - **Expo menu:** hide the My Expo link unless `/expo/me.taking_part`.
  - **Wording:** every string goes through `T('Illinois Design Expo|…')`.
  - **Escaping:** all person and organization text goes through `esc()`, and image and URL values through `webUrl()`.

- [ ] **Step 1: Write the failing e2e tests** in `29-expo-day.spec.js`, on a test page holding the four features (ci-e2e `expo-page` extended, or a new `expo-page4`, deleted after):
  - Signed out: the Program shows items without times, and the page HTML has no time strings for the entries.
  - A signed-up student sees times, adds a Talk, reserves a Workshop place, sees My Expo and downloads the .ics.
  - employer2 pitches through the form.
  - A Panelist accepts through the link.
  - A Representative link shows the day.
  - No script errors.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 29, 27, 25, 19, 17, `node --check`, `node tools/site-text.js --check` and `node tools/prune-sections.js --check`. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Program, My Expo, Pitch and Panel features`.

### Task 10: The Program and My Expo pages, menu and landing

**Files:**
- Modify: `careers-industry/inc/pages.php` (`ci_page_defs`: `'expo-program' => [ 'Program', …, 'program', 'expo', 'blocks' ]` and `'expo-my' => [ 'My Expo', …, 'my-expo', 'expo', 'blocks' ]`), `careers-industry/inc/expo-pages.php` (`ci_page_blocks_for` cases), `careers-industry/inc/menus.php` (`CI_EXPO_MENU` adds Program and My Expo; an additive migration under option `ci_expo_menu_v2` that appends missing items to the assigned `ci-expo` menu, skips pages already in it, and runs only in admin, once), the landing converter and pattern (add `expo.my` after `expo.status`, shown to everyone — it hides itself for people not taking part), `careers-industry/assets/js/account.js` (a "My Expo" card on the account overview linking to the page, shown when `/expo/me.taking_part`), `tests/e2e/specs/17-scripts.spec.js`, `27-expo-site.spec.js` `PAGES`, `07-accessibility`, `01-public`, `dev/checks.php` (page defs)
- Test: `29-expo-day.spec.js` and the specs above

**Page contents:**
- **Program:** heading + `expo.menu` + intro + `expo.program` + a "Pitch a Workshop or Talk" group shown to partners and alumni, holding `expo.pitch`.
- **My Expo:** heading + `expo.menu` + `expo.my` + `expo.panel` + a short "What's on My Expo" explainer (at least 100 characters of signed-out text).

- [ ] **Step 1: Write the failing tests:**
  - Both pages exist at `events/illinois-design-expo/program/` and `/my-expo/` with their features.
  - They aren't Convert-pages candidates.
  - On a site already seeded, the Expo menu gains Program and My Expo exactly once, and an editor's removal sticks.
  - The landing conversion has `expo.my` after `expo.status`.
  - The account shows the My Expo card for an attendee.
  - Axe passes in light and dark.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.** Re-run `python3 tools/patterns.py` and `node tools/site-text.js`.
- [ ] **Step 4: Run** 29, 27, 01, 02, 07, 12, 14, 15, 17, 20 serially, plus checks and phpcs. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Program and My Expo pages; menu; My Expo on the landing and in the account`.

### Task 11: Docs and release

**Files:**
- Modify: `docs/editing.md`, `docs/developing.md` (a phase 3 subsection), `tests/e2e/README.md` (28 and 29), `tests/e2e/shard.sh` (balance 28 and 29), `VERSION` → `1.44.0`

- [ ] **Step 1: Update the docs from the code.** Cover:
  - Spaces, the schedule, Fixed Entries, the run of show and CSV;
  - moving the Expo and the Review Event's entry;
  - Program Items and presenters, Pitches and the deadline, Panels and invitations, reminders;
  - Workshop Places and the waitlist;
  - My Expo and the calendar file;
  - the Representative's day;
  - "Show to: Presenters";
  - the two pages and the menu migration;
  - the new emails;
  - personal data;
  - the cron.
- [ ] **Step 2: Run** `php dev/checks.php`, `vendor/bin/phpcs`, `node tools/site-text.js --check`, then the full e2e suite on a reset site (`bash tests/e2e/setup.sh` then `npx playwright test --config tests/e2e/playwright.config.js --trace off --reporter=line`). Expected: everything passes.
- [ ] **Step 3: Commit** `docs(expo): Program, Pitches, Panels, Expo Schedule and My Expo; 1.44.0`.
