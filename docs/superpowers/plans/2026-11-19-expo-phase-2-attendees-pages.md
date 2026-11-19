# Illinois Design Expo, phase 2: Expo Attendees, the Expo's Review Event, pages, "Show to" and photos — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Students, faculty and alumni sign up to attend the Expo. Exhibitors (and attending faculty and alumni with the directory permission) see attending students who share their information. The Expo runs its own portfolio Review Event. Representatives without accounts get a signed link to their table. The Expo pages are block pages tailored to each viewer, with photos.

**Architecture:** This builds on phase 1 (`careers-industry-core/inc/expo/`).
- **Attendees:** a new table `cic_expo_attendees`, with pure rules in `rules.php` checked by `dev/checks.php` and state changes under the existing per-Expo lock `cic_expo_locked`.
- **The Expo's Review Event:** an ordinary `cic_rev_events` row with uid `expo-<expo id>`. The hourly calendar sync skips it. Expo date changes and cancellation drive it through the existing Session Change (`cic_rev_change`).
- **Attending students:** reuse the student directory's rules and cards (`cic_dir_viewer`, `cic_dir_card`).
- **Front end:** new features in the existing `expo-live.js`, so the section-file count stays 17. "Show to" is a block option on `core/group`, like `ciShapes`, applied client-side. New child pages are created as blocks.

**Tech Stack:** WordPress 6.6+ / PHP 8.1, `$wpdb` + `dbDelta`, WP REST, vanilla JS sections, `tools/patterns.py`, Playwright e2e in Docker.

**Spec:** `docs/superpowers/specs/2026-11-19-illinois-design-expo-design.md`, points 18–24 and 44–51. Vocabulary: `CONTEXT.md` › Illinois Design Expo. Identity of the Expo's Review Event: the ADR 0001 amendment.

## Global Constraints

- **Terms** are the glossary's: Expo Attendee, Exhibitor, Representative, Table Registration, Review Event, Review Session, Sponsorship Package. Never "RSVP", "guest", "booth" or "rep" in user-facing text.
- **Naming:**
  - Functions `cic_expo_*`.
  - The new table is `{$wpdb->prefix}cic_expo_attendees`, and `CIC_EXPO_DB` becomes `2`.
  - REST routes go under `ci/v1/expo…`.
  - Feature ids are `expo.<name>` and live in `careers-industry/assets/js/sections/expo-live.js`. Do not add a section JS file: the count of 17 is checked in `dev/checks.php:293` and spec 17.
- **Who may sign up:** an Expo Attendee is an **approved** account whose kind is student, faculty or alumni (with or without employer status). Staff (`admin`) can't sign up.
- **Sign-up deadline:** sign-up closes at `settings.signup_close`, which defaults to 23:59 Chicago time on the day before the Expo. It can only be set before the Expo's start.
- **Attending students** are shown only to a viewer who passes `cic_dir_viewer( $uid )` (approved, `cic_directory`, student terms agreed) **and** is one of:
  - a member of an organization with a **confirmed** Table Registration for the Expo;
  - an attending faculty member or alum;
  - staff.

  Only students who are Expo Attendees and share at least one item are listed, as `cic_dir_card`. Students never see attendees, and Exhibitors never see faculty or alumni attendees.
- **The Expo's Review Event:**
  - It has uid `expo-<expo id>`, and the Expo finds it by uid, never by its md5 id, which changes on a date move.
  - Its title is "Portfolio reviews at <Expo title>", its loc is the Expo's venue, and its start and end are the Expo's hours.
  - It is never marked missing, and staff are never alerted about it, by the calendar sync.
- **Personal REST responses** send `Cache-Control: no-store, private`, through the existing `cic_expo_private`.
- **Public data:** `CI.expo` and `GET /expo` never carry people, counts of students, or table labels.
- **"Show to"** is page tailoring, not access control. Its values are exactly:

  | Value | Shows the group to |
  |---|---|
  | `''` | everyone |
  | `signed-out` | signed-out visitors |
  | `students` | students |
  | `faculty` | faculty |
  | `alumni` | alumni |
  | `partners` | employer, community, and alumni with employer status |
  | `exhibitors` | members of an organization with a confirmed Table Registration |
  | `attendees` | Expo Attendees |

  Presenters come in phase 3. The labels are: Everyone, Signed out, Students, Faculty, Alumni, Partners, Exhibitors, Expo Attendees.
- **Pages** created by the theme are block pages that hold only core blocks and feature blocks (`"c":true`). That keeps them out of Appearance › Convert pages; spec 15 counts its candidates. Every new page must show at least 100 characters of text to a signed-out visitor (spec 01).
- **Styles:** colors, sizes and spacing come only from `careers-industry/assets/css/tokens.css`, and light and dark mode must both work.
- **Upkeep:**
  - new tables go in `CIC_WIPE_TABLES`, and personal data in `cic_priv_groups()`;
  - run `node tools/site-text.js` after any wording change;
  - run `python3 tools/patterns.py` after any pattern change;
  - PHPCS stays clean.
- **Version:** the release is `1.43.0`.

## Review Focus

1. **The hourly sync runs while an Expo Review Event exists.** It must not be marked missing, and no staff alert is mailed.
   *Test:* Task 3, an e2e case that runs `cic_rev_hourly` twice and asserts `status === 'active'` and no `rev_staff_alert` mail.
2. **Staff move the Expo's date after students booked Review Sessions at it.** The Review Event moves with it, the bookings move, and students get updated invites. It is not a duplicate event.
   *Test:* Task 3, an e2e case that books, saves a new Expo date in admin, and asserts the session's new time, the updated-invite mail, and exactly one Review Event with uid `expo-<id>`.
3. **A student cancels their Expo sign-up while holding a Review Session at the Expo.** The session is cancelled through the Session Change, and the Reviewer is told.
   *Test:* Task 2.
4. **An Exhibitor member who hasn't agreed to the student terms, or lacks the directory permission, opens attending students.** They get `403 cic_expo_dir_terms` or `403 cic_expo_dir_perm`, which the page explains. They don't get an empty list.
   *Test:* Task 4.
5. **A Representative's link is forwarded or guessed.** Only the exact token works. The response holds that Representative's table and Expo details only: no students, no other Representatives' emails.
   *Test:* Task 5, a wrong token gives 403, and the JSON is checked for absent keys.

---

## File Structure

| File | Responsibility |
|---|---|
| `careers-industry-core/inc/expo/schema.php` (modify) | `cic_expo_attendees` table, `CIC_EXPO_DB = 2` |
| `careers-industry-core/inc/expo/rules.php` (modify) | Pure: who may attend, sign-up deadline default, attendee transitions, Show-to matching |
| `careers-industry-core/inc/expo/attendees.php` (create) | Attendee storage and state changes, attending-students list |
| `careers-industry-core/inc/expo/review.php` (create) | The Expo's Review Event: create, find by uid, follow the Expo's date and cancellation; booking → attendee |
| `careers-industry-core/inc/expo/reps.php` (create) | Representative links: token lookup, read-only view, email |
| `careers-industry-core/inc/expo/notify.php`, `rest.php`, `admin.php`, `expos.php` (modify) | Emails, routes, staff screens, `cic_expo_front` additions |
| `careers-industry-core/inc/reviews/events.php` (modify, `cic_rev_sync`) | Skip `expo-` rows |
| `careers-industry-core/inc/reviews/sessions.php` (modify, `cic_rev_book`) | `do_action( 'cic_rev_booked', $sid, $student_id, $event_id )` |
| `careers-industry-core/careers-industry-core.php` (modify) | Load `attendees`, `review`, `reps` |
| `careers-industry-core/inc/privacy.php`, `inc/uninstall-wipe.php`, `inc/accounts/core.php` (`cic_acct_delete_user_data`) | Attendees in export, erase, wipe, account deletion |
| `careers-industry/inc/block-styles.php`, `assets/js/block-options.js`, `assets/css/blocks.css`, `assets/js/site.js` | `ciShowTo`; photo styles; client-side Show to |
| `tools/patterns.py` → `careers-industry/patterns/*.php` | Photo patterns |
| `careers-industry/inc/pages.php`, `inc/menus.php`, `inc/setup.php`, `inc/convert-drawn.php` / `convert-sections.php` | Child pages as blocks (grandchild paths), the `ci-expo` menu, `CI.expoMenu`, the landing layout from the converter |
| `careers-industry/assets/js/sections/expo-live.js`, `inc/sections.php` (`CI_FEATURE_ONLY`), `inc/convert-features.php` | Features `expo.status`, `expo.signup`, `expo.attendees`, `expo.menu`, `expo.rep` |
| `tests/e2e/specs/26-expo-attendees.spec.js` (create), `27-expo-site.spec.js` (create), plus `16-privacy`, `15-convert`, `01-public`, `12-blocks`, `17-scripts` as needed | Tests |
| `docs/editing.md`, `docs/developing.md`, `tests/e2e/README.md`, `VERSION` | Docs and release |

---

### Task 1: Attendee storage and rules

**Files:**
- Modify: `careers-industry-core/inc/expo/schema.php`, `careers-industry-core/inc/expo/rules.php`, `careers-industry-core/inc/uninstall-wipe.php:18`
- Create: `careers-industry-core/inc/expo/attendees.php`
- Modify: `careers-industry-core/careers-industry-core.php`, to load `attendees`, `review` and `reps`. Create the last two as guarded stubs.
- Test: `dev/checks.php`

**Interfaces:**
- **Produces, table `cic_expo_attendees`:**
  - `id` bigint auto-increment, `expo_id`, `user_id`;
  - `kind` varchar(12): student, faculty or alumni;
  - `source` varchar(12): signup or booking;
  - `status` varchar(12), default `attending`: attending or cancelled;
  - `checked_in` datetime NULL, unused until phase 4;
  - `created`, `updated` datetime;
  - `UNIQUE KEY expo_user (expo_id, user_id)`, `KEY user_id`.
- **Produces, pure in `rules.php`:**
  - `cic_expo_attend_kind( string $kind, string $status ): string`. Returns `''` (may attend), `signin`, `inactive` or `not_attendee`.
    - `''` kind gives `signin`.
    - student, faculty and alumni give `inactive` if not approved, otherwise `''`.
    - Every other kind (employer, community, admin, pending with no attendee role) gives `not_attendee`.
    - For pending accounts, callers pass the kind from `cic_expo_kind()`.
  - `cic_expo_signup_close_default( int $start_ts, DateTimeZone $tz ): int`. Returns 23:59:00 local on the day before the start date.
  - `cic_expo_attend_next( ?string $status, string $action ): ?string`:

    | From | Action | To |
    |---|---|---|
    | none | attend | attending |
    | cancelled | attend | attending |
    | attending | cancel | cancelled |
    | anything else | — | null |

- **Produces, `attendees.php`:**
  - `cic_expo_attendee( int $expo_id, int $uid ): ?array`
  - `cic_expo_attend( int $expo_id, int $uid, string $source = 'signup' ): array|WP_Error`. Runs under `cic_expo_locked`. It checks, in order:
    - `cic_expo_attend_kind`, giving 403 `cic_expo_<code>`;
    - the Expo is published and not over, giving 409 `cic_expo_over`;
    - `time() <= signup_close`, giving 409 `cic_expo_closed` for source `signup` only (a booking may sign up after the deadline);
    - otherwise it inserts, or reopens a cancelled row.

    It returns the row with `created` set to true or false.
  - `cic_expo_attend_cancel( int $expo_id, int $uid ): array|WP_Error`. Runs under the lock. After the lock it cancels the student's booked Review Sessions at the Expo's Review Event (Task 3 supplies `cic_expo_review_cancel_for( $expo_id, $uid )`; guard it with `function_exists`).
  - `cic_expo_attendee_ids( int $expo_id, string $kind = '' ): int[]`. Returns attending users only.
  - `cic_expo_attend_counts( int $expo_id ): array`. Returns `[ 'student' => n, 'faculty' => n, 'alumni' => n ]`. Staff only; never public.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`:

```php
check( 'attend: signin', cic_expo_attend_kind( '', '' ) === 'signin' );
check( 'attend: student ok', cic_expo_attend_kind( 'student', 'approved' ) === '' );
check( 'attend: alumni ok', cic_expo_attend_kind( 'alumni', 'approved' ) === '' );
check( 'attend: faculty pending', cic_expo_attend_kind( 'faculty', 'pending' ) === 'inactive' );
check( 'attend: employer no', cic_expo_attend_kind( 'employer', 'approved' ) === 'not_attendee' );
check( 'attend: staff no', cic_expo_attend_kind( 'admin', 'approved' ) === 'not_attendee' );
$tz = new DateTimeZone( 'America/Chicago' );
check( 'signup close default', cic_expo_signup_close_default( ( new DateTime( '2027-04-16 10:00', $tz ) )->getTimestamp(), $tz ) === ( new DateTime( '2027-04-15 23:59', $tz ) )->getTimestamp() );
check( 'attend next: new', cic_expo_attend_next( null, 'attend' ) === 'attending' );
check( 'attend next: again', cic_expo_attend_next( 'cancelled', 'attend' ) === 'attending' );
check( 'attend next: cancel', cic_expo_attend_next( 'attending', 'cancel' ) === 'cancelled' );
check( 'attend next: double', cic_expo_attend_next( 'attending', 'attend' ) === null );
```

- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL (function not found).
- [ ] **Step 3: Implement** the schema (bump `CIC_EXPO_DB` to 2), the wipe entry, the rules and `attendees.php`.
- [ ] **Step 4: Run** `php dev/checks.php`. Expected: all pass, including the wipe check for the new table.
- [ ] **Step 5: Commit** `feat(expo): Expo Attendees: table, rules and storage`.

### Task 2: Signing up, emails and staff list

**Files:**
- Modify: `careers-industry-core/inc/expo/rest.php`, `notify.php`, `admin.php`, `expos.php`
- Test: `tests/e2e/specs/26-expo-attendees.spec.js` (create, serial), plus routes in `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces:**
- **Consumes:** Task 1.
- **Produces:**
  - **Routes:** `POST /expo/attend` and `DELETE /expo/attend`, both signed in, rate-limited like the other write routes, and `no-store`.
  - **`GET /expo/me` gains:**
    - `attend`: `''`, or the `cic_expo_attend_kind` code, or `closed` / `over`;
    - `attending`: bool;
    - `attending_since`: ISO or null.
  - **`cic_expo_front()` gains** `signup_close`, and `review` (`{ url, title }`, or null; supplied in Task 3).
  - **Emails** in group "Illinois Design Expo":
    - `expo_attend_confirmed`, with an .ics of the Expo day attached through `cic_mail` `ical`. UID `expo-<id>@<host>`; `SEQUENCE` is the Expo's `settings.seq`, bumped when the date or time changes.
    - `expo_attend_cancelled`.

    Placeholders: `{first}`, `{expo}`, `{expo_when}`, `{venue}`, `{expo_url}`.
  - **Admin:** the Expo screen gets an **Expo Attendees** section with counts by group, a table (name, group, source, signed up at), "Add an Expo Attendee" by email (staff can add after the deadline), and a CSV. The details form gets **Attendee sign-up closes**, re-derived with the date the way the table deadline already is (`cic_expo_deadline_pick`), and refused unless it is before the start.

- [ ] **Step 1: Write the failing e2e tests** in `26-expo-attendees.spec.js`:

```js
test('a student signs up and gets the confirmation with a calendar file', async ({ page, request }) => {
  await login(page, 'student');
  const r = await api(page, 'POST', 'expo/attend');
  expect(r.status).toBe(201);
  const m = await waitForMail(request, (x) => /Illinois Design Expo: you're signed up/.test(x.subject) && x.to.includes('student@'));
  expect(m.attachments.join(' ')).toMatch(/\.ics/);
  expect((await api(page, 'GET', 'expo/me')).body.attending).toBe(true);
});
test('signing up twice keeps one sign-up', async ({ page }) => { /* second POST → 409 cic_expo_already; staff count stays 1 */ });
test('faculty and alumni can sign up; partners and staff cannot', async ({ browser }) => { /* faculty2 201, alum2 201, employer2 403 cic_expo_not_attendee, admin 403 */ });
test('after the sign-up deadline a student cannot sign up but staff can add them', async ({ page }) => { /* expo-seed with signup_close in the past → 409 cic_expo_closed; admin adds by email → listed */ });
test('cancelling a sign-up', async ({ page, request }) => { /* DELETE → attending false, expo_attend_cancelled mail */ });
test('staff see counts and the CSV', async ({ page }) => { /* admin Expo screen shows "Students 1", CSV has the student's name */ });
```

  The `expo-seed` route accepts `signup_close` and returns ids. Check the mail capture's attachment field name in `ci-e2e.php`.
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 26-expo --trace off`. Expected: FAIL.
- [ ] **Step 3: Implement.** Build the .ics with the helpers `cic_ics_escape` and `cic_ics_fold` from `advising.php`, the way `cic_rev_ics` (`reviews/notify.php:479`) does.
- [ ] **Step 4: Run** 26-expo, 24-expo and `php dev/checks.php`. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): students, faculty and alumni sign up to attend`.

### Task 3: The Expo's Review Event

**Files:**
- Create: `careers-industry-core/inc/expo/review.php`
- Modify: `careers-industry-core/inc/reviews/events.php` (`cic_rev_sync`, ~:207-209), `careers-industry-core/inc/reviews/sessions.php` (`cic_rev_book`, ~:226), `careers-industry-core/inc/expo/admin.php`, `expos.php`
- Test: `dev/checks.php`, `tests/e2e/specs/26-expo-attendees.spec.js`

**Interfaces:**
- **Consumes:** `cic_rev_id`, `cic_rev_slug( $title, $start, $tz, $taken )`, `cic_rev_tables()`, `cic_rev_event`, `cic_rev_url`, `cic_rev_change( 'event_moved', [ 'event' => $id ] )` (precondition: write `status='moved'`, `new_start`, `new_end` first, as `reviews/lifecycle.php:150-170` does), `cic_rev_cancel_event( $id )`, and Task 1's `cic_expo_attend`.
- **Produces:**
  - `cic_expo_review_uid( int $expo_id ): string`, which is `'expo-' . $expo_id`.
  - `cic_expo_review( int $expo_id ): ?array`. The Review Event row, found by uid, or null.
  - `cic_expo_review_create( int $expo_id ): array|WP_Error`. Staff only. It inserts with every NOT NULL column (`descr` is the Expo's intro, `zoom` is `''`, `settings` is `'{}'`, and `url` is the Expo page URL), using a slug from `cic_rev_slug` against all existing slugs. A second call gives 409 `cic_expo_review_exists`.
  - `cic_expo_review_follow( array $expo_before, array $expo_after ): void`. Called after `cic_expo_save` when start or end changed.
    - If the Review Event exists and isn't cancelled: write moved, `new_start` and `new_end`, then `cic_rev_change( 'event_moved', … )`. A `WP_Error` (busy) flashes an admin warning and leaves the Review Event "moved" for staff to retry from the reviews screen.
    - When the Expo becomes `cancelled`: `cic_rev_cancel_event( $id )`.
  - `cic_expo_review_cancel_for( int $expo_id, int $uid ): void`. Cancels that student's booked sessions at the Expo's Review Event, using the Session Change cause the student self-cancel uses. Find its name in `CIC_REV_CAUSES`, `reviews/change.php:18-31`.
  - **Sync guard:** in `cic_rev_sync`, after `$taken` is built (events.php ~:208), pass `cic_rev_match` only rows whose uid doesn't start with `expo-`.
  - **Booking hook:** in `cic_rev_book`, after success: `do_action( 'cic_rev_booked', (int) $sid, (int) $student_id, (string) $event_id )`. The Expo listens: if that event's uid starts with `expo-`, it calls `cic_expo_attend( $expo_id, $student_id, 'booking' )`, ignoring `cic_expo_already`.
  - **Admin:** the Expo screen shows "Portfolio review: not set up — **Create the Expo's portfolio review**" or a link to its reviews screen. `cic_expo_front()['review']` is `{ url: cic_rev_url( $row ), title }` while the Review Event is active or moved.

- [ ] **Step 1: Write the failing check** in `dev/checks.php`. Lift `cic_rev_sync_rows` if you extract the filter into a pure helper `cic_rev_sync_rows( array $rows ): array`, and test that `expo-3` rows are dropped while `abc@x` rows are kept. Then write the failing e2e tests:

```js
test('staff create the Expo\'s portfolio review and it is never flagged missing', async ({ page, request }) => {
  await login(page, 'admin');
  /* Expo screen → "Create the Expo's portfolio review" → notice; GET ci-e2e/v1/expo-review → uid "expo-<id>", status "active" */
  await runCron(request, 'cic_ev_refresh'); await runCron(request, 'cic_rev_hourly'); await runCron(request, 'cic_rev_hourly');
  /* status still "active"; no mail with subject /changed on the calendar|left the calendar/ */
});
test('its page works and a booking signs the student up', async ({ browser }) => { /* rev-reviewer + rev-approve for "reviewer"; student books; /expo/me attending true, source booking */ });
test('moving the Expo moves the review and its bookings', async ({ page, request }) => { /* admin changes Expo date +1 day → expo-review start_ts +86400, same uid, one row; student's session moved; updated-invite mail to student */ });
test('cancelling the sign-up cancels the student\'s Review Session', async ({ page, request }) => { /* DELETE expo/attend → session cancelled; reviewer mail */ });
test('cancelling the Expo cancels its review', async ({ page }) => { /* status cancelled → expo-review status cancelled; its page 404s */ });
```

  Add a `ci-e2e/v1/expo-review` GET route that returns `cic_expo_review( current )`. Make `expo-seed` delete any `cic_rev_events` rows with uid `expo-%`, along with their reviewers, sessions and waitlist, so the spec can rerun. Also make sure 22-portfolio-reviews' `/rev-event` and sub-link counts ignore `expo-` rows: they run in another shard, but on a shared local stack the Expo row might exist. Filter by uid in those test routes.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 26-expo, 22-portfolio-reviews and checks. Expected: PASS. 22 must be unaffected.
- [ ] **Step 5: Commit** `feat(expo): the Expo's own portfolio Review Event`.

### Task 4: Attending students

**Files:**
- Modify: `careers-industry-core/inc/expo/attendees.php`, `rest.php`
- Test: `tests/e2e/specs/26-expo-attendees.spec.js`

**Interfaces:**
- **Consumes:** `cic_dir_viewer( $uid, $need_terms )`, `cic_student_shares`, `cic_dir_card( $sid )` (`accounts/directory.php`), Task 1's `cic_expo_attendee_ids( $expo, 'student' )`, phase 1's `cic_expo_reg_for_org` and `cic_user_org`.
- **Produces:**
  - `cic_expo_students_viewer( int $uid, int $expo_id ): string`. Returns `''` (may see), or one of:
    - `cic_expo_dir_signin`;
    - `cic_expo_dir_not_yours`: not a confirmed Exhibitor member, attending faculty or alum, or staff;
    - `cic_expo_dir_perm`: no `cic_directory`;
    - `cic_expo_dir_terms`: the student terms aren't agreed.
  - `GET /expo/attendees`. 403 with that code, or 200 `{ students: cic_dir_card[] }` for attending students with non-empty shares, sorted by name, `no-store`. Profile details use the existing `GET /directory/{id}`, which logs `profile_viewed`.
  - `/expo/me` gains `students: ''|code`, so the front end knows whether to offer the list.

- [ ] **Step 1: Write the failing e2e tests:**
  - A confirmed Exhibitor member who has agreed to the terms sees the attending student who shares.
  - A student who shares nothing is not listed.
  - A non-attending student is not listed.
  - A pending registration's member gets `cic_expo_dir_not_yours`.
  - A member who hasn't agreed to the terms gets `cic_expo_dir_terms`.
  - An attending `faculty2` sees students.
  - A student gets 403.
  - Opening a profile logs `profile_viewed`. Check through the existing activity log or a ci-e2e route.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.** Don't copy the directory rules: call `cic_dir_viewer` and `cic_dir_card`.
- [ ] **Step 4: Run** 26-expo. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Exhibitors see attending students who share`.

### Task 5: Representative links

**Files:**
- Create: `careers-industry-core/inc/expo/reps.php`
- Modify: `rest.php`, `notify.php`, `registrations.php` (`cic_expo_reg_act` confirm path)
- Test: `tests/e2e/specs/26-expo-attendees.spec.js`

**Interfaces:**
- **Produces:**
  - `cic_expo_rep_by_token( int $rep_id, string $token ): ?array`. Uses `hash_equals` against the stored `token`. Tokens never appear in any other response.
  - `cic_expo_rep_link( array $rep ): string`, which is `cic_expo_page_url() . '?rep=' . id . '&t=' . token`.
  - `GET /expo/rep?rep=&t=`. Public, but needs the token; 403 `cic_expo_rep_bad` otherwise; `no-store`. It returns `{ name, org, table (label or ''), expo: { title, start, end, venue, address }, status }`, only while the registration is confirmed or `withdraw_req`.
  - **Email `expo_rep_confirmed`:** sent to each Representative when the registration is confirmed, after the lock, including those without accounts. It carries their link and a "create an account" link when no account uses that email. Representatives added later get it when the registration is next saved while confirmed.
  - **Theme:** the Expo page is sent with `nocache_headers()` when `?rep=` is present, as reviews do for `?survey`.

- [ ] **Step 1: Write the failing e2e tests:**
  - Confirming employer4's registration with a no-account Representative mails them a link.
  - `GET /expo/rep` with that link returns their table label and no keys named `email`, `reps` or `students`.
  - A token changed by one character gets 403.
  - After a withdrawal is approved, the link gets 403.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 26-expo and 24-expo. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Representatives get a link to their table`.

### Task 6: Personal data for attendees

**Files:**
- Modify: `careers-industry-core/inc/privacy.php` (the `cic-expo` group), `careers-industry-core/inc/accounts/core.php` (`cic_acct_delete_user_data`, ~:524)
- Test: `tests/e2e/specs/16-privacy.spec.js`

**Interfaces:**
- **Export:** each attendee row (Expo, group, signed up at, status).
- **Erase:**
  - delete that user's attendee rows, per Expo, under `cic_expo_locked`, honouring `$must` as phase 1's eraser does;
  - cancel their Review Sessions at Expo Review Events through the existing reviews eraser path. They're `cic_rev_sessions` rows, already erased by `rev_sessions`; check it, don't duplicate.
- **Account deletion:** removes attendee rows.
- **Wipe:** Task 1 already lists the table; the uninstall test count in 16 moves from 14 to 15 tables.

- [ ] **Step 1: Write the failing test:** a throwaway student signs up, is exported (the export has "Illinois Design Expo" and "Expo Attendee"), then erased (`/expo/me` for a new session of that account is gone; staff counts drop). Update the uninstall table count.
- [ ] **Step 2: Run** 16-privacy. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 16-privacy and 26-expo. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Expo Attendees in personal data export and erasure`.

### Task 7: "Show to" on Group blocks

**Files:**
- Modify:
  - `careers-industry/inc/block-styles.php` (`CI_BLOCK_OPTIONS` :120-125, the `register_block_type_args` loop :126-139, `render_block` :140-175);
  - `careers-industry/assets/js/block-options.js` (attrs :19-27, panel :29-40, list class :42-46);
  - `careers-industry/assets/css/blocks.css` and `editor-canvas.css`;
  - `careers-industry/assets/js/site.js` (`mount()` ~:1213).
- Test: `tests/e2e/specs/27-expo-site.spec.js` (create, serial)

**Interfaces:**
- **Produces:**
  - Block attribute `ciShowTo` (string, default `''`) on every block type, but offered only on `core/group`. The PHP loop must allow a string default: give `CI_BLOCK_OPTIONS` per-option `[ type, default ]`.
  - **Editor:** a `SelectControl` "Show to" in Advanced for `core/group`, with the eight labels from Global Constraints. A non-empty value adds class `ci-show-to` and `data-ci-show-label="Shown to: Students"` in the editor canvas, styled as a small tag on the group's top edge.
  - **Front end:** `render_block` adds `data-ci-show="<value>"` to the group's first tag. A CSS rule `[data-ci-show]:not([data-ci-show="signed-out"]){display:none}` applies until site.js decides, so signed-in-only content never flashes for signed-out visitors and snapshots.
  - **site.js** `ciShow()` runs in `mount()`:
    - It reveals each `[data-ci-show]` whose audience matches `A.ME` (`kind`, `status === 'approved'`, `org`) and hides `signed-out` groups for signed-in viewers.
    - For `exhibitors` and `attendees` it asks `GET expo/me` once (reuse the `X.me` promise in expo-live.js through a small `A.expoMe()` it exports). Viewers that can't match never call the API.
  - **Pure rule** `cic_expo_show_match( string $show, array $viewer ): bool` in `rules.php`, mirrored by the JS. `$viewer` is `[ 'signed_in', 'kind', 'approved', 'alum_employer', 'exhibitor', 'attending' ]`. Checks pin the matrix below.

- [ ] **Step 1: Write the failing checks.** One `check()` per row:

| show | signed out | student | alum (not employer) | alum employer | employer (not confirmed) | employer (confirmed) | attending student |
|---|---|---|---|---|---|---|---|
| `''` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `signed-out` | ✓ | – | – | – | – | – | – |
| `students` | – | ✓ | – | – | – | – | ✓ |
| `alumni` | – | – | ✓ | ✓ | – | – | – |
| `partners` | – | – | – | ✓ | ✓ | ✓ | – |
| `exhibitors` | – | – | – | – | – | ✓ | – |
| `attendees` | – | – | – | – | – | – | ✓ |

  Then write the failing e2e test in `27-expo-site.spec.js`. A test page (ci-e2e `expo-page2`) holds groups for each value, each with a distinct text. Then:
  - signed out sees only "Everyone" and "Signed out";
  - the student sees "Everyone" and "Students";
  - employer2, after confirmation, sees "Partners" and "Exhibitors";
  - an attending student sees "Expo Attendees";
  - the signed-out page HTML still contains the hidden groups' markup, as expected: this is not access control;
  - the editor shows "Shown to: Students" on the group.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 27-expo, 12-blocks, 21-motion, `php dev/checks.php` and `node --check` on changed JS. Expected: PASS.
- [ ] **Step 5: Commit** `feat(blocks): "Show to" on Group blocks`.

### Task 8: Photo styles and patterns

**Files:**
- Modify: `careers-industry/inc/block-styles.php` (`CI_BLOCK_STYLES`), `careers-industry/assets/css/blocks.css` (after :126-129), `tools/patterns.py`
- Generated: `careers-industry/patterns/photo-hero.php`, `photo-strip.php`, `photo-figures.php`, `recap.php`
- Test: `tests/e2e/specs/12-blocks.spec.js` (auto-checks the patterns) and `27-expo-site.spec.js`

**Interfaces:**
- **Styles:**

  | Block | Style | Label |
  |---|---|---|
  | `core/gallery` | `mosaic` | Mosaic |
  | `core/gallery` | `strip` | Photo strip |
  | `core/cover` | `photo-hero` | Photo hero |
  | `core/image` | `soft` | Rounded |
  | `core/image` | `orange-shadow` | Orange shadow |

  - `core/image` uses `soft` because core's `rounded` is unregistered on purpose.
  - Mosaic is a CSS grid with the first image spanning 2×2, collapsing to 2 columns under 700px.
  - Photo strip is one row that scrolls sideways, using scroll snap. It is not animated, so it respects reduced motion.
  - Photo hero is a navy overlay from tokens, with eyebrow, display heading and lede on top.
- **Patterns** (category `careers-industry`; keywords include "photo"):

  | Pattern | Contents |
  |---|---|
  | Photo hero | a cover with eyebrow, heading, date line and two buttons |
  | Photo strip | a heading, plus a gallery of 5 images in the strip style |
  | Photo and figures | columns: an image on one side, three Big number paragraphs on the other |
  | Recap | "Last year in photos": a heading, a mosaic gallery of 6, and a Big-number row |

  Every image uses the placeholder (`image()` in patterns.py). Galleries are built of `core/image` blocks, so the drawn-art placeholders apply. The cover uses the placeholder svg as its background.
- **Patterns `tools/patterns.py` writes:** it gains a `gallery(images, style)`, a `cover(...)` helper, and an `extra` attrs argument on `group()`, which Task 10 uses for `ciShowTo`.

- [ ] **Step 1: Write the failing e2e test** in `27-expo-site.spec.js`. Insert each new pattern into a test page through the REST API, with the pattern's content from `wp/v2/block-patterns/patterns`. Assert:
  - it renders without `core/missing`;
  - the mosaic has a 2-column grid at 375px width;
  - the strip scrolls sideways (`scrollWidth > clientWidth`);
  - placeholders draw art;
  - axe passes in light and dark.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement**, then run `python3 tools/patterns.py`.
- [ ] **Step 4: Run** 27-expo, 12-blocks and 18-layout. Expected: PASS.
- [ ] **Step 5: Commit** `feat(blocks): photo styles and Expo photo patterns`.

### Task 9: Front-end features

**Files:**
- Modify: `careers-industry/assets/js/sections/expo-live.js`, `careers-industry/inc/sections.php` (`CI_FEATURE_ONLY`), `careers-industry/inc/convert-features.php` (`ci_feature_list`), `careers-industry/inc/setup.php` (`CI.expoMenu`, Task 10), the site stylesheet
- Test: `tests/e2e/specs/27-expo-site.spec.js`, and update `25-expo-pages.spec.js` if shared helpers move

**Interfaces:**
- **Consumes:** Tasks 2–5's routes and fields; phase 1's `X.me`, `isPast`, `kind()`, `esc`, `T()`, `webUrl`.
- **Produces** five features (`extra: true`, with `core`; each in `CI_FEATURE_ONLY` and `ci_feature_list()`):

  | Id | Name | Shows |
  |---|---|---|
  | `expo.status` | Expo status | One line and one button: the viewer's next step or current status (table below) |
  | `expo.signup` | Expo sign-up | Students, faculty and alumni sign up or cancel. Signed out: "Sign in to sign up". Hidden for partners and staff |
  | `expo.attendees` | Attending students | A list of `cic_dir_card` cards (name, major, year, shares as chips) linking to the account's Students tab profile view. Explains each refusal code: terms gives a link to agree, perm gives "ask Industry Relations", not_yours shows nothing. Hidden for students and signed out |
  | `expo.menu` | Expo menu | Task 10 |
  | `expo.rep` | Representative's table | With `?rep=&t=`: their name, organization, table, Expo date and venue, plus "Create an account". Otherwise nothing |

- **`expo.status` lines:**

  | Viewer | Line |
  |---|---|
  | Signed out | "Sign in to sign up or register a table" |
  | Student, not signed up | "Sign up to attend" |
  | Attending | "You're signed up" (plus "Book a portfolio review" when `CI.expo.review`) |
  | Partner, no registration | "Register a table" |
  | Pending | "Your table registration is waiting for confirmation" |
  | Confirmed | "Your table is confirmed" (plus the table label) |
  | Past | "This Expo is over" |

- **Wording:** every string goes through `T('Illinois Design Expo|…')`, then rebuild `site-text.json`.

- [ ] **Step 1: Write the failing e2e tests** in `27-expo-site.spec.js`, one per feature and viewer:
  - signed out;
  - student before and after signing up;
  - faculty2;
  - employer2 confirmed, with the attending-students list showing the sharing student;
  - employer4 pending;
  - the Representative link page;
  - staff;
  - no script errors;
  - no student names in signed-out HTML.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 27-expo, 25-expo, 19-features, 17-scripts, `node --check`, `node tools/site-text.js --check` and `node tools/prune-sections.js --check`. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): status, sign-up, attending students, menu and Representative features`.

### Task 10: The Expo pages, landing layout and sub-menu

**Files:**
- Modify:
  - `careers-industry/inc/pages.php` (`ci_page_defs` :11-36, `ci_page_url` :39-56, `ci_create_pages` :77-133);
  - `careers-industry/inc/menus.php` (`register_nav_menus` :21-28; a seed like `ci_menus_seed` :185);
  - `careers-industry/inc/setup.php` (`CI.expoMenu`);
  - the Expo converter generators (`convert-drawn.php:121-156`, `convert-sections.php:158-181`);
  - `tools/patterns.py` (a whole-page pattern "Illinois Design Expo").
- Test: `tests/e2e/specs/27-expo-site.spec.js`, plus `01-public`, `15-convert`, `02-snapshots`, `17-scripts`, `14-site-parts`

**Interfaces:**
- **New child views of `expo`:**

  | View | Title | Slug |
  |---|---|---|
  | `expo-exhibitors` | Exhibitors | `exhibitors` |
  | `expo-partners` | For partners | `for-partners` |
  | `expo-students` | For students | `for-students` |

  The Program and My Expo pages come in phase 3 with their features (Ruling recorded in the spec).
- **Page content source:** a 5th def element, `'blocks'`. `ci_create_pages` then uses `ci_page_blocks_for( $view ): string` (new, in `pages.php`), built with the `ci_b_*` helpers and `ci_conv_feature()`, still wrapped in `wp_slash(` (`dev/checks.php:333`).
- **Grandchild paths:** `ci_page_url`'s fallback and the adoption `get_page_by_path` walk the full parent chain, giving `events/illinois-design-expo/exhibitors`. Add a pure helper `ci_page_path( string $view, array $defs ): string` with checks.
- **What each page holds:** a page heading, an Expo menu feature, then:

  | Page | Contents |
  |---|---|
  | Exhibitors | intro text + `expo.exhibitors` + a "Partners: reserve your table" group shown to partners |
  | For partners | intro + `expo.packages` + `expo.register` + a photo-and-figures pattern + FAQ-style details (Show to: partners or signed-out) |
  | For students | intro + `expo.signup` + how-to-prepare rows (links to the resume and portfolio guides) + the portfolio review band (`CI.expo.review` link) + a photo strip |

  Each has at least 100 characters of plain text visible signed out.
- **Landing layout:** the converter's output for the `expo` view becomes the spec 47 order, with Show-to groups:
  - photo hero with `expo.when` and `expo.status`;
  - what the Expo is;
  - `expo.exhibitors`;
  - a "For students" group (students and signed-out) with `expo.signup`;
  - a "For partners" group (partners and signed-out) with `expo.packages` and `expo.register`;
  - an "Attending students" group (exhibitors) with `expo.attendees`;
  - Recap;
  - FAQ.

  Existing wording keys are kept, so editors' text carries over. The whole-page pattern "Illinois Design Expo" offers the same layout for a fresh page.
- **Sub-menu:**
  - register location `ci-expo` ("Illinois Design Expo menu");
  - one-time seed (option `ci_expo_menu_seeded`) of a menu "Expo" with Overview, Exhibitors, For partners and For students, using `ci_menu_add_page_item`, only when the location has no menu;
  - `CI.expoMenu` = `ci_menu_tree( 'ci-expo' )` mapped to `[ url, label, current ]`;
  - `expo.menu` draws it as a chip row with `aria-current="page"` on the current one.

- [ ] **Step 1: Write the failing check and tests.**
  - **Check:** `ci_page_path( 'expo-exhibitors', ci_page_defs() ) === 'events/illinois-design-expo/exhibitors'`.
  - **e2e** in `27-expo-site.spec.js`:
    - the three pages exist at those URLs, published, with the expected features;
    - they aren't listed on Appearance › Convert pages;
    - the Expo menu shows the four links, with the current one marked;
    - converting the Expo page (ci-e2e `convert/expo`) gives the landing order and its Show-to groups;
    - axe passes light and dark on each page.
  - **Updates:**
    - 01-public: the page count still at least 16, and the new pages draw;
    - 15-convert: its `VIEWS` unchanged, and the expo headings order updated if the converter changes it;
    - 17-scripts: the new pages load `expo` and `expo-live`.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.** Re-run `python3 tools/patterns.py` and `node tools/site-text.js`.
- [ ] **Step 4: Run** 27-expo, 01-public, 02-snapshots, 14-site-parts, 15-convert, 17-scripts, 20-patterns, 12-blocks, `php dev/checks.php` and phpcs. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Exhibitors, For partners and For students pages; landing layout; Expo menu`.

### Task 11: Docs and release

**Files:**
- Modify: `docs/editing.md` (the Illinois Design Expo section, "Building and changing pages" Styles list, the new patterns), `docs/developing.md` (the Illinois Design Expo section, design system and block options), `tests/e2e/README.md` (specs 26 and 27), `VERSION` → `1.43.0`

- [ ] **Step 1: Update `docs/editing.md`.** Cover:
  - attendee sign-up and its deadline, and adding someone by hand;
  - the Expo's portfolio review: creating it and what moving or cancelling the Expo does to it;
  - attending students: who sees them, the terms and the directory permission;
  - Representative links;
  - the new pages, the Expo menu (Appearance › Menus › "Illinois Design Expo menu");
  - converting the Expo page for the new landing layout;
  - "Show to": what it is, and that it isn't access control;
  - the photo styles and patterns;
  - placeholders and "Replace".
- [ ] **Step 2: Update `docs/developing.md`.** Cover:
  - `cic_expo_attendees`, the sync guard and the `cic_rev_booked` action;
  - Review Events found by uid;
  - `ciShowTo` and `cic_expo_show_match` (mirrored in JS);
  - `ci_page_path` and grandchild pages;
  - `ci-expo`;
  - the new features in `expo-live.js` (the 17-file rule).
- [ ] **Step 3: Run** `php dev/checks.php`, `vendor/bin/phpcs`, `node tools/site-text.js --check`, then the full e2e suite on a reset site:

```bash
bash tests/e2e/setup.sh
```

```bash
npx playwright test --config tests/e2e/playwright.config.js --trace off --reporter=line
```

  Expected: all pass.
- [ ] **Step 4: Commit** `docs(expo): attendees, Review Event, pages, Show to and photos; 1.43.0`.
