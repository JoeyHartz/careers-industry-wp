# Illinois Design Expo, phase 4: cancelling, check-in, the report, the Expo Survey and Return Invitations — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Staff can cancel an Expo and everyone taking part hears about it. On the day, staff check in Expo Attendees and mark tables arrived. Afterwards they read a report, people who were there answer the Expo Survey, and the next year's Expo opens with Return Invitations, which people can opt out of.

**Architecture:**
- **Data:** three new tables (`cic_expo_surveys`, `cic_expo_answers`, `cic_expo_returns`) and an `arrived` column on `regs` (`CIC_EXPO_DB` 5). One-off milestones (`cancelled_at`, `day_before_sent`, `survey_sent`, `survey_reminded`, `returns_sent`) are timestamps in the Expo's `settings`, claimed under `cic_expo_locked`.
- **Rules:** pure functions in `rules.php`, checked by `dev/checks.php`: when check-in is open, when each email is due, who gets the survey and which questions, rating averages, who gets a Return Invitation, and the early window.
- **Writes:** every claim and state change happens under `cic_expo_locked`. Email goes after the lock, through the mail queue (`cic_email_queue`).
- **Review Event:** cancelling the Expo cancels it through the existing path (`cic_expo_review_follow` → `cic_rev_cancel_event` → the `event_cancelled` Session Change, ADR 0003). Nothing new writes Review Session state.
- **Timed emails:** a new hourly cron, `cic_expo_hourly`, runs `cic_expo_hourly_tick( $now )`. It sends the day-before reminder, the Expo Survey and its reminder.
- **Survey:** the Session Survey's question types and answer cleaning (`cic_rev_survey_value`) and its admin editor script (`assets/admin.js`, `[data-cic-survey]`) are reused. Links are stateless HMAC (`cic_sign`), like Panel invitations. They open the My Expo page, and nothing changes on GET.
- **Front end:** two new features in `expo-live.js`, `expo.survey` and `expo.optout`, on the My Expo page. The account gets an opt-out checkbox.

**Tech Stack:** WordPress 6.6+ / PHP 8.1, `$wpdb` + `dbDelta`, WP REST, WP-Cron, vanilla JS sections, Playwright e2e.

**Spec:** `docs/superpowers/specs/2026-11-19-illinois-design-expo-design.md`:
- point 7 (cancelling);
- points 40–43 (check-in, report, Expo Survey);
- points 54–55 (the phase 4 emails and personal data);
- points 56–60 (Return Invitations, early window, opt-out).

It also carries over the day-before reminder from points 23 and 54. No earlier phase built it (see ruling R1).

Vocabulary: `CONTEXT.md` › Illinois Design Expo. ADR 0003 governs the Review Event.

## Global Constraints

**Terms.** Use the glossary's: Expo Survey, Return Invitation, Expo Attendee, Exhibitor, Representative, Program Item, My Expo.
- Never "Session Survey" for the Expo Survey. A student with a Review Session gets both.
- Never "re-invite", "save the date" or "reminder" for a Return Invitation.
- Never "RSVP" or "booth".
- Check-in for Reviewers stays the Review Event's own (spec 40). It is untouched.

**Naming.**
- Functions are `cic_expo_*`.
- The new files are `inc/expo/day.php` (people taking part, cancelling, check-in, the report, the day-before reminder), `inc/expo/survey.php` and `inc/expo/returns.php` (Return Invitations, early window, opt-out).
- `CIC_EXPO_DB` = `5`.
- Survey groups are exactly `student`, `faculty`, `alumni`, `exhibitor` and `presenter` (`CIC_EXPO_SURVEY_GROUPS`, in that order).
- Question types are the Session Survey's: `rating`, `yesno`, `choice`, `short`, `long`.
- New features go in `expo-live.js`. There is no new section file (the count of 17 is checked).

**Rulings** (where the spec is silent; each one has its cost):
- **R1 Day-before reminder.** `expo_day_before` goes at 9:00 Chicago the day before. It goes to Expo Attendees (with their My Expo .ics), Representatives (with their link and the day .ics), and presenters and accepted Panelists. Reviewers get the Review Event's own reminder.
  - *Why:* point 54 lists it, phases 2–3 never built it, and this is the last phase.
  - *Cost:* one more email, on the same hourly job.
- **R2 Cancelling is a button, and it's final.** "Cancelled" leaves the status select. A **Cancel this Expo** button (with a confirmation) sets it, and the screen then becomes read-only.
  - It is allowed only before the Expo's day ends, and only for a draft or published Expo.
  - *Cost:* staff can't un-cancel; they create a new Expo instead.
- **R3 Who hears about a cancellation.** Everyone `cic_expo_people()` returns (Task 2) except staff. That is:
  - Expo Attendees;
  - members of organizations with a Table Registration (pending, confirmed or withdraw_req);
  - Representatives;
  - presenters and accepted Panelists.

  Each address gets one email. Reviewers and booked students are told by the Review Event's own `event_cancelled` emails. Someone who is only a Reviewer gets no Expo email.

  The site doesn't refund. The email tells registered organizations that staff will be in touch about payment (spec 14). Expo Attendees get a METHOD:CANCEL calendar file. Unanswered Panel invitations get 410 once the Expo is cancelled.
  - *Cost:* a Reviewer who is also an Attendee gets two emails.
- **R4 Check-in screen.** A separate staff screen (`…&tab=expo&expo=<id>&checkin=1`) with:
  - a 16px search box that filters rows in place;
  - one large button per row;
  - a "Tables" list with **Arrived**;
  - **Add and check in** (by email) for walk-ins;
  - a layout that works at 390px wide.

  Each row is a plain POST form that carries `q` so the filter survives the reload. Check-in is open from 00:00 Chicago on the Expo's date until the survey is sent.
  - *Cost:* a page reload per tap, and no offline mode.
- **R5 Who gets the survey.** An Expo Attendee who checked in, plus each Representative of a confirmed registration whose table was marked arrived. A Representative of a table that didn't arrive counts as a no-show.
  - The `presenter` group applies only to someone who already qualifies; a presenter who neither checked in nor is a Representative gets nothing.
  - Recipients are de-duplicated by lowercased email.
  - *Cost:* staff must mark tables arrived, or Exhibitors get no survey.
- **R6 Survey storage.** One `surveys` row per recipient: groups, the items to rate (snapshotted when sent), sent, reminded and answered. One `answers` row per answer, keeping the wording and type, as `cic_rev_answers` does.
  - A Program Item rating is an `answers` row with `q_id = 'item'`, `q_type = 'rating'` and `item_id`.
  - *Cost:* answers can't be edited after sending; this matches the Session Survey.
- **R7 Items to rate.** The Program Items on the person's My Expo, published, with `mine` of `chosen` or `place`. Waitlist entries and what they present are left out.
  - The rating section is on by default per Expo (`settings.survey_rate`), and staff can turn it off until the survey is sent.
- **R8 Presenters' averages.** A presenter sees each of their items' average (one decimal) and count only once 3 or more ratings exist. Below that they see "Not enough ratings yet". Staff always see everything.
  - *Cost:* small Workshops may never show presenters an average.
- **R9 Survey timing.**
  - It's due from 9:00 Chicago the day after the Expo's date, and never more than 7 days after that, so upgrading never surveys an old Expo.
  - The reminder goes 3 days after sending, to people who haven't answered.
  - Links accept answers for 30 days after sending; after that they get 410.
- **R10 Survey questions.** The global list is the option `cic_expo_survey`, edited at `…&tab=expo&survey=1`. It is copied into a new Expo's `settings.survey`. An Expo made before 1.45.0 uses the global list until staff save its own.
  - The per-Expo list can be edited until `survey_sent`, which freezes it.
- **R11 Return Invitation recipients.** They come from the previous Expo: the latest one before this one whose status is published or past (drafts and cancelled Expos are skipped).
  - **Exhibitor:** every approved current member of an organization that was a confirmed Exhibitor there.
  - **Attendees:** its Expo Attendees with status attending (check-in not needed). The group comes from the account's kind now: a former student attendee is invited as `student` if still a student, as `alumni` if now an alum, and not at all otherwise.
  - **Never:** accounts that aren't approved (declined, suspended, removed, pending, unverified), admins, anyone opted out, and anyone already registered or attending this Expo.
  - Each person gets one email. Exhibitor comes before the attendee groups.
  - *Cost:* an alum who is both gets only the registration link.
- **R12 Sending Return Invitations.** Only from a published Expo that isn't over, and once (`returns_sent`, claimed under the lock). The list is recomputed under the lock and intersected with what staff ticked.
  - Exhibitors are linked to the For partners page, students to For students, and faculty and alumni to the Expo page (`cic_expo_view_url()`).
- **R13 Early window.** `settings.early_from` and `early_to` (dates, both empty = off). While it's on, only organizations with a sent `exhibitor` row in `cic_expo_returns` can create a registration (403 `cic_expo_early`). Editing an existing registration is unaffected.
  - Staff are warned when the window is set but no Return Invitations have been sent.
- **R14 Opt-out.** Stored as user meta `cic_expo_no_invites` (the Unix time they opted out). It is the only promotional switch, and it governs only Return Invitations. Every other Expo email is about something the person is part of.
  - The email carries a body link and the `List-Unsubscribe` and `List-Unsubscribe-Post: List-Unsubscribe=One-Click` headers.
  - On erasure the meta is kept (`CIC_PRIV_KEEP_META`) so the wish outlives the data.
  - *Cost:* one preference survives erasure (it is exported, and account deletion removes it).
- **R15 Where links land.** Survey and opt-out links open the My Expo page (`cic_expo_my_page_url()`) with `?survey=<id>&sig=` or `?optout=<uid>&sig=`. The existing no-cache hook covers `?sig=`.
  - On such a link, `expo.my` and `expo.panel` draw nothing.
  - An existing My Expo page gets the two new blocks once (`ci_expo_my_v2()`, dashboard only).
  - *Cost:* the plugin edits an editor's page once (a revision is kept).
- **R16 Report.** The Report section shows from the Expo's start (live during the day) and stays afterwards. It has one CSV with columns `Section, Label, Count, Checked in`.
- **R17 A cancelled Expo stays on the pages until its day ends.** `cic_expo_pick_current` treats `cancelled` like `published` while its `end_ts` hasn't passed (a published Expo still wins if both qualify), and like `past` afterwards only if nothing else qualifies. The Expo pages then show a "This year's Expo is cancelled" notice in `expo.when` and `expo.status`, and every feature that takes part (register, signup, pitch, my, panel) shows a closed message instead of its form. The server already refuses writes through `cic_expo_is_closed`.
  - *Why:* otherwise the pages quietly fall back to last year's Expo, and visitors never learn this year's was cancelled.
  - *Cost:* the landing shows the cancellation until the day passes or staff publish another Expo.

**Personal data.** Survey rows and answers, Return Invitation rows and the opt-out are exported. Rows are erased by account and by email under each Expo's lock. They are in `CIC_WIPE_TABLES` (24 tables).

**Upkeep.**
- Styles use tokens only, in both light and dark mode.
- Run `node tools/site-text.js` after any wording change.
- PHPCS prints nothing.
- Specs 16 and 24–31 reseed the Expo and run serially (`workers: 1`).
- Queued mail needs `runCron(request, 'cic_acct_mailq')` before `waitForMail`. Each spec flushes what it queued in `afterAll`.

**Version:** `1.45.0`.

## Review Focus

1. **The hourly job meets an Expo that ended weeks ago** (the first run after upgrading, or a site that was down). No survey and no day-before email go out.
   - *Test:* Task 1 checks (`survey_due` 8 days after → false) and Task 5 e2e (a tick 8 days after: 0 sent).
2. **Two hourly runs overlap**, or WP-Cron fires twice. The day-before email, the survey and the reminder each go once per person.
   - *Test:* Task 5, two `expo-tick` calls in parallel, then exactly one mail each.
3. **One person in several groups.** An alum who checked in, is a Representative (their email in a different case) and presents gets one survey with every question for alumni, exhibitor and presenter, and no question twice. Their own item isn't offered for rating.
   - *Test:* Task 5.
4. **A survey link is forwarded, edited or reused.** A changed id or signature gets 403 (429 after 30 an hour). A second answer gets 409 and stores nothing. An answer after 30 days gets 410.
   - *Test:* Task 6.
5. **Staff press Send on Return Invitations twice**, or in two tabs. Only the first sends. Unticked people get nothing. An opted-out or suspended account is never listed or emailed.
   - *Test:* Task 7.

---

## File Structure

| File | Responsibility |
|---|---|
| `careers-industry-core/inc/expo/schema.php` (modify) | Three tables, `regs.arrived`, `CIC_EXPO_DB = 5` |
| `careers-industry-core/inc/expo/rules.php` (modify) | Pure rules (Task 1) |
| `careers-industry-core/inc/expo/day.php` (create) | `cic_expo_people()`, cancelling, check-in and arrival, the report and its CSV, the day-before reminder |
| `careers-industry-core/inc/expo/survey.php` (create) | Questions (global and per Expo), sending and the reminder, links, answering, results, presenters' averages, `cic_expo_hourly_tick()` |
| `careers-industry-core/inc/expo/returns.php` (create) | Return Invitations, the early window, opt-out (link, REST, account route) |
| `careers-industry-core/inc/expo/admin.php`, `rest.php`, `notify.php`, `registrations.php`, `program.php`, `expos.php` (modify) | Screens and actions, `/expo/me` early code, emails, the early check, refusing invitation answers for a cancelled Expo, `cic_expo_ics` CANCEL |
| `careers-industry-core/inc/helpers.php` (modify) | `cic_mail_unsub_headers()` and the `unsubscribe` mail arg |
| `careers-industry-core/careers-industry-core.php`, `inc/uninstall-wipe.php` | Load the files; `cic_expo_hourly` (scheduled, wiped, cleared on deactivation); the tables |
| `careers-industry-core/inc/privacy.php`, `inc/accounts/core.php`, `inc/accounts/rest.php` | Personal data, account deletion, `/me.expoInvites` |
| `careers-industry/assets/js/sections/expo-live.js`, `assets/js/account.js`, `inc/sections.php`, `inc/convert-features.php`, `assets/js/site.js`, `inc/site-text.json`, `inc/expo-pages.php` | `expo.survey`, `expo.optout`, the account checkbox, the My Expo page and its migration |
| `tests/e2e/specs/30-expo-after.spec.js`, `31-expo-return.spec.js` (create), `16-privacy`, `17-scripts`, `27-expo-site`; `tests/e2e/mu-plugins/ci-e2e.php`; `tests/e2e/shard.sh`; `dev/checks.php` | Tests |
| `docs/editing.md`, `docs/developing.md`, `tests/e2e/README.md`, `VERSION` | Docs and release |

---

### Task 1: Tables, pure rules and the hourly job

**Files:**
- Modify: `careers-industry-core/inc/expo/schema.php`, `rules.php`, `careers-industry-core/inc/uninstall-wipe.php` (three tables, the cron `cic_expo_hourly`), `careers-industry-core/careers-industry-core.php` (require the three new files after `myexpo.php`; add `cic_expo_hourly` to `cic_deactivate`'s list)
- Create (as guarded stubs, loaded): `inc/expo/day.php`, `survey.php`, `returns.php`
- Test: `dev/checks.php`

**Interfaces — produces these tables:**
- **`surveys`:** id, expo_id, user_id DEFAULT 0, rep_id DEFAULT 0, email varchar(190), name varchar(190), groups varchar(60) (comma list), items text (JSON list of item ids), sent datetime, reminded datetime NULL, answered datetime NULL; UNIQUE expo_email (expo_id, email), KEY user_id.
- **`answers`:** id, expo_id, survey_id, q_id varchar(24), q_label varchar(255), q_type varchar(12), item_id bigint DEFAULT 0, value text, at datetime; KEY survey_id, KEY item_id.
- **`returns`:** id, expo_id, from_expo bigint, user_id, org_id DEFAULT 0, grp varchar(12), sent datetime; UNIQUE expo_user (expo_id, user_id), KEY org_id.
- **`regs`** gains `arrived datetime NULL DEFAULT NULL`. The `attendees.checked_in` column already exists.

**Interfaces — produces these constants and pure rules in `rules.php`:**
- `CIC_EXPO_SURVEY_GROUPS = [ 'student', 'faculty', 'alumni', 'exhibitor', 'presenter' ]`, `CIC_EXPO_SURVEY_TYPES = [ 'rating', 'yesno', 'choice', 'short', 'long' ]`.
- `cic_expo_checkin_open( int $now, int $start_ts, int $survey_sent, DateTimeZone $tz ): bool`. True from 00:00 local on the start date until `$survey_sent` (0 = not sent).
- `cic_expo_day_before_due( int $now, int $start_ts, DateTimeZone $tz ): bool`. True when 09:00 local on the calendar day before ≤ `$now` < `$start_ts`.
- `cic_expo_survey_due( int $now, int $end_ts, DateTimeZone $tz ): bool`. True when 09:00 local the day after the end's date ≤ `$now` < that + 7 days.
- `cic_expo_survey_remind_due( int $now, int $sent ): bool`. True when `$sent` > 0 and `$now` ≥ `$sent` + 3 days.
- `cic_expo_survey_open( int $now, int $sent ): bool`. True when `$sent` > 0 and `$now` < `$sent` + 30 days.
- `cic_expo_survey_groups( array $p ): array`.
  - `$p` holds attendee_kind (`''` when not attending), checked_in, rep, arrived and presenter.
  - It returns the groups in `CIC_EXPO_SURVEY_GROUPS` order, or `[]` when the person doesn't qualify (R5).
- `cic_expo_survey_clean( array $new ): array`. Returns `[ $clean, $errors ]`.
  - Each question has id (kept, or `q` plus 6 hex), groups (a non-empty subset of the groups), type, label (1–255 characters, whitespace collapsed), options (choice only, 2–10, each up to 100 characters) and required.
  - Unknown types are dropped.
  - At most 40 questions.
- `cic_expo_survey_for( array $questions, array $groups ): array`. The questions whose groups meet `$groups`, in order, each once.
- `cic_expo_rating_summary( array $values, int $min = 3 ): array`. Returns `[ 'count' => n, 'average' => float|null ]`. The average is rounded to one decimal, and null below `$min`. Values that aren't 1–5 are ignored.
- `cic_expo_return_group( array $f ): string`.
  - `$f` holds kind, status, opted_out, member (an approved member of a previous Exhibitor organization), attendee_kind (`''` when not attending) and already (in the new Expo).
  - It returns `''`, `exhibitor`, `student`, `faculty` or `alumni` (R11).
- `cic_expo_early_blocks( int $now, int $from, int $to, bool $invited ): bool`. True when `$from` > 0, `$from` ≤ `$now` < `$to`, and `$invited` is false.

**Interfaces — produces the hourly job:** `cic_expo_hourly`, scheduled hourly on `init` the way `cic_expo_daily` is (but `hourly`). It calls `cic_expo_hourly_tick( time() )`, a stub in `survey.php` until Task 5.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php`, lifting each function:

```php
$tz = new DateTimeZone( 'America/Chicago' ); $at = fn( $s ) => ( new DateTime( $s, $tz ) )->getTimestamp();
$st = $at( '2027-04-22 10:00' ); $en = $at( '2027-04-22 16:00' );
check( 'checkin: day before closed', ! cic_expo_checkin_open( $at( '2027-04-21 23:59' ), $st, 0, $tz ) );
check( 'checkin: midnight open', cic_expo_checkin_open( $at( '2027-04-22 00:00' ), $st, 0, $tz ) );
check( 'checkin: closed once sent', ! cic_expo_checkin_open( $at( '2027-04-24 10:00' ), $st, $at( '2027-04-23 09:05' ), $tz ) );
check( 'day before: 8:59 no', ! cic_expo_day_before_due( $at( '2027-04-21 08:59' ), $st, $tz ) );
check( 'day before: 9:00 yes', cic_expo_day_before_due( $at( '2027-04-21 09:00' ), $st, $tz ) );
check( 'day before: started no', ! cic_expo_day_before_due( $st, $st, $tz ) );
check( 'survey due: 9:00 next day', cic_expo_survey_due( $at( '2027-04-23 09:00' ), $en, $tz ) && ! cic_expo_survey_due( $at( '2027-04-23 08:59' ), $en, $tz ) );
check( 'survey due: not 8 days on', ! cic_expo_survey_due( $at( '2027-05-01 09:00' ), $en, $tz ) );
check( 'remind: 3 days', cic_expo_survey_remind_due( 1000 + 3 * 86400, 1000 ) && ! cic_expo_survey_remind_due( 999 + 3 * 86400, 1000 ) && ! cic_expo_survey_remind_due( PHP_INT_MAX, 0 ) );
check( 'survey open 30 days', cic_expo_survey_open( 1000 + 30 * 86400 - 1, 1000 ) && ! cic_expo_survey_open( 1000 + 30 * 86400, 1000 ) );
$g = fn( $o ) => cic_expo_survey_groups( $o + [ 'attendee_kind' => '', 'checked_in' => false, 'rep' => false, 'arrived' => false, 'presenter' => false ] );
check( 'groups: no-show', $g( [ 'attendee_kind' => 'student' ] ) === [] );
check( 'groups: checked in', $g( [ 'attendee_kind' => 'student', 'checked_in' => true ] ) === [ 'student' ] );
check( 'groups: rep, table not arrived', $g( [ 'rep' => true ] ) === [] );
check( 'groups: alum rep presenter', $g( [ 'attendee_kind' => 'alumni', 'checked_in' => true, 'rep' => true, 'arrived' => true, 'presenter' => true ] ) === [ 'alumni', 'exhibitor', 'presenter' ] );
check( 'groups: presenter alone', $g( [ 'presenter' => true ] ) === [] );
[ $c, $e ] = cic_expo_survey_clean( [ [ 'type' => 'rating', 'label' => ' How  useful? ', 'groups' => [ 'student', 'nope' ] ], [ 'type' => 'choice', 'label' => 'Pick', 'groups' => [], 'options' => "A" ], [ 'type' => 'essay', 'label' => 'x', 'groups' => [ 'student' ] ] ] );
check( 'survey clean', 2 === count( $c ) && 'How useful?' === $c[0]['label'] && [ 'student' ] === $c[0]['groups'] && 2 === count( $e ) );
$qs = [ [ 'id' => 'a', 'groups' => [ 'student' ] ], [ 'id' => 'b', 'groups' => [ 'exhibitor', 'alumni' ] ], [ 'id' => 'c', 'groups' => [ 'presenter' ] ] ];
check( 'survey for: union, once', array_column( cic_expo_survey_for( $qs, [ 'alumni', 'exhibitor' ] ), 'id' ) === [ 'b' ] );
check( 'rating: under 3', cic_expo_rating_summary( [ '5', '4' ] ) === [ 'count' => 2, 'average' => null ] );
check( 'rating: average', cic_expo_rating_summary( [ '5', '4', '4', 'x', '9' ] ) === [ 'count' => 3, 'average' => 4.3 ] );
$r = fn( $o ) => cic_expo_return_group( $o + [ 'kind' => 'student', 'status' => 'approved', 'opted_out' => false, 'member' => false, 'attendee_kind' => 'student', 'already' => false ] );
check( 'return: still a student', 'student' === $r( [] ) );
check( 'return: now alumni', 'alumni' === $r( [ 'kind' => 'alumni' ] ) );
check( 'return: now employer, no org', '' === $r( [ 'kind' => 'employer' ] ) );
check( 'return: exhibitor first', 'exhibitor' === $r( [ 'kind' => 'alumni', 'member' => true ] ) );
check( 'return: never', '' === $r( [ 'opted_out' => true ] ) && '' === $r( [ 'status' => 'suspended' ] ) && '' === $r( [ 'already' => true ] ) && '' === $r( [ 'kind' => 'admin' ] ) );
check( 'early: off', ! cic_expo_early_blocks( 50, 0, 0, false ) );
check( 'early: blocks uninvited', cic_expo_early_blocks( 50, 10, 100, false ) && ! cic_expo_early_blocks( 50, 10, 100, true ) && ! cic_expo_early_blocks( 100, 10, 100, false ) );
```

- [ ] **Step 2: Run** `php dev/checks.php`. Expected: FAIL (functions not found).
- [ ] **Step 3: Implement** the schema (`CIC_EXPO_DB` = 5), the wipe entries, the rules, the stubs and the hourly schedule.
- [ ] **Step 4: Run** `php dev/checks.php` and `vendor/bin/phpcs -q`. Expected: all pass, and PHPCS prints nothing.
- [ ] **Step 5: Commit** `feat(expo): phase 4 tables, rules and the hourly job`.

### Task 2: Cancelling an Expo

**Files:**
- Modify: `careers-industry-core/inc/expo/day.php`, `admin.php` (details form, actions, read-only cancelled screen), `notify.php` (`expo_cancelled`; `cic_expo_ics( array $expo, WP_User $u, bool $cancel = false )` → `METHOD:CANCEL`, `STATUS:CANCELLED`, SEQUENCE + 1), `program.php` (`cic_expo_invite_apply` refuses with 410 `cic_expo_cancelled` when the Expo is cancelled)
- Test: `tests/e2e/specs/30-expo-after.spec.js` (create, serial), `tests/e2e/mu-plugins/ci-e2e.php`

**Interfaces — produces:**
- `cic_expo_people( int $expo_id ): array`, keyed by lowercased email. Each row is `{ email, name, first, user_id, rep_id, attendee_id, attendee_kind, checked_in, member, rep, arrived, presenter, reviewer, staff }`, where:
  - attendees come from status `attending`;
  - members are approved members of an organization whose registration is pending, confirmed or withdraw_req;
  - Representatives come from confirmed registrations, and `arrived` is their registration's;
  - presenters come from `cic_expo_roles` matching (accounts by id, others by email);
  - reviewers are approved at the Expo's Review Event.

  Tasks 5 and 7 consume it.
- `cic_expo_cancel( int $expo_id ): array|WP_Error`.
  - Under the lock it refuses an Expo that is cancelled already (409 `cic_expo_cancelled`) or over (409 `cic_expo_over`).
  - It saves status `cancelled` and `settings.cancelled_at`, and returns `[ $before, $after, $recipients ]`.
  - After the lock, `cic_expo_do_cancel( int $expo_id ): array` calls `cic_expo_review_follow( $before, $after )` and queues `expo_cancelled` once per R3 recipient. `{payment_note}` is filled for members and Representatives.
- **Admin:**
  - `cic_expo_details_rows` drops `cancelled` from the select.
  - `cic_expo_details_in` refuses `status=cancelled` ("Use Cancel this Expo below.").
  - A **Cancel this Expo** form (action `cancel_expo`, confirm text "Cancel this Expo? Everyone taking part is emailed and its portfolio review is cancelled. This can't be undone.") sits under Details.
  - `cic_expo_is_closed( array $e ): bool` (over or cancelled) guards every edit that `cic_expo_is_over` guards now.
- **Email `expo_cancelled`** ("Illinois Design Expo: <expo> is cancelled"). Variables: first, expo, expo_when, payment_note ("We'll be in touch about any payment." or empty). It goes to everyone taking part.

- [ ] **Step 1: Write the failing e2e tests** in `30-expo-after.spec.js`:
  - **Setup:** `expo-seed`; student attending; employer2's registration confirmed with a Representative `rep30@example.com` (no account); a Talk presented by `faculty2`; the Expo's Review Event (`expo-review`) with `reviewer` approved and `student` booked.
  - Staff click **Cancel this Expo**. The flash says it is cancelled, and the status select no longer offers "Cancelled".
  - After `runCron(request, 'cic_acct_mailq')` there is exactly one `expo_cancelled` for each of student, employer2, employer3 (a member), `rep30@example.com` and faculty2, and none for `reviewer`.
  - The student's email has a `METHOD:CANCEL` attachment.
  - The Review Event is cancelled, with one row and status `cancelled`.
  - Pressing Cancel again changes nothing and sends nothing.
  - A Panel invitation answered after cancelling gets 410.
  - (R17) Signed out, the landing shows the cancelled notice, not last year's Expo; a signed-in student sees no sign-up form. A check in `dev/checks.php` covers `cic_expo_pick_current` with a cancelled Expo before and after its day.
  - The test reseeds at its end (`expo-seed`).
- [ ] **Step 2: Run** `npx playwright test --config tests/e2e/playwright.config.js 30-expo-after --workers=1`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 30, 24, 26 and 28 serially, plus checks and phpcs. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): cancel an Expo; everyone taking part is emailed`.

### Task 3: Check-in and the report

**Files:**
- Modify: `careers-industry-core/inc/expo/day.php`, `admin.php` (the check-in screen; the Report section; a "Checked in" column in the Attendees CSV and an "Arrived" column in the registrations CSV)
- Test: `30-expo-after.spec.js`, `ci-e2e.php` (route `expo-day?id=&on=1` moves the Expo's day to today with hours that contain now, and `on=0` restores it)

**Interfaces — produces:**
- `cic_expo_checkin( int $expo_id, int $uid, bool $on ): bool|WP_Error`.
  - It writes `attendees.checked_in` with a conditional update, like `cic_rev_checkin`, and returns whether the row changed.
  - It refuses with 409 `cic_expo_checkin_closed` unless `cic_expo_checkin_open()` holds and the Expo is published or past.
- `cic_expo_arrived( int $reg_id, bool $on ): bool|WP_Error`. The same window. Confirmed registrations only.
- `cic_expo_checkin_add( int $expo_id, string $email ): array`. Returns `[ ok, message ]`. It adds a walk-in through the existing staff add (ignoring the sign-up deadline), then checks them in.
- `cic_expo_admin_checkin( array $e ): void`, at `cic_expo_admin_url( $id, [ 'checkin' => 1 ] )`. It shows:
  - a "n of m checked in · k of j tables arrived" heading;
  - `#expo-find` (type search, font-size 16px, filters `tr[data-find]` by name, email or organization);
  - Attendees with **Check in** or **✓ 10:42 am · Undo**;
  - Tables with **Arrived** or **✓ · Undo**;
  - **Add and check in**.

  The admin actions are `checkin`, `arrived` and `checkin_add`, and each redirects back with `q`. The Expo screen links to it ("Check-in").
- `cic_expo_report( int $expo_id ): array`. Returns:
  - `groups`: `{ <kind>: { signed_up, checked_in } }`;
  - `items`: each published item as `{ id, title, format, chose, chose_checked_in }`, where chose counts `chosen` and `place`;
  - `not_arrived`: the organization names of confirmed registrations with no `arrived`;
  - `pitches`: `{ submitted, changes, approved, declined, withdrawn }`.
- `cic_expo_admin_report( array $e ): void` (`#expo-report`), shown once `time() >= start_ts`.
- `cic_expo_report_csv( int $expo_id ): void`, via `admin-post.php?action=cic_expo_report_csv&expo=` with nonce `cic_expo_report_csv`. It has columns `Section, Label, Count, Checked in`, a BOM, and every cell through `cic_csv_safe`.

- [ ] **Step 1: Write the failing e2e tests:**
  - Before the day, the Check in button is refused with the closed message.
  - With `expo-day on=1`, at a 390×844 viewport, the screen has no horizontal scroll. Typing "student2" leaves one visible row. **Check in** shows ✓ and keeps `q`, and **Undo** clears it.
  - Marking employer2's table arrived works.
  - **Add and check in** with alum2's email adds and checks in alum2.
  - The report shows `Students 2 / 1` and employer4's organization (confirmed, not arrived) under not arrived. The Talk's interest row counts student3's choice with 0 checked in.
  - The CSV has the four columns, and a cell beginning `=` is prefixed with `'`.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 30, 26 and checks. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): check-in, tables arrived, and the report`.

### Task 4: Expo Survey questions

**Files:**
- Modify: `careers-industry-core/inc/expo/survey.php`, `admin.php` (the global editor at `&survey=1`, linked from the Expo list as "Expo Survey questions"; the per-Expo editor in a new "Expo Survey" section; the `cic_expo_do_new` copy)
- Test: `30-expo-after.spec.js`

**Interfaces — produces:**
- `cic_expo_survey_defaults(): array`. These questions, in order (`[ id, groups, type, label, required ]`):

  | id | groups | type | label | required |
  |---|---|---|---|---|
  | `useful` | student, faculty, alumni | rating | How useful was the Expo for you? | yes |
  | `met` | student | yesno | Did you talk with an Exhibitor about a job or internship? | no |
  | `students` | exhibitor | rating | How well prepared were the students you met? | yes |
  | `return` | exhibitor | yesno | Would your organization come back next year? | yes |
  | `presenting` | presenter | rating | How well did presenting at the Expo work for you? | no |
  | `better` | student, faculty, alumni, exhibitor, presenter | long | What should we change next year? | no |

- `cic_expo_survey_global(): array`. The option `cic_expo_survey`, or the defaults.
- `cic_expo_survey_questions( array $expo ): array`. `settings.survey` when set, else the global list.
- `cic_expo_survey_rate( array $expo ): bool`. `settings.survey_rate`, default true.
- `cic_expo_survey_from_post( $rows ): array`. Turns posted `q[k][id|type|label|options|required|groups][]` into the list `cic_expo_survey_clean` takes.
- `cic_expo_do_survey_global( array $rows ): array` and `cic_expo_do_survey_expo( int $expo_id, array $rows, bool $rate ): array`. Each returns `[ ok, message ]`. On errors nothing is saved and a draft transient keeps staff's edits, like `cic_rev_do_survey`. Per Expo, saving is refused once `survey_sent` ("The survey has gone out; its questions can't change now."), checked under the lock.
- `cic_expo_survey_row( string $k, array $q ): string`. The same markup and data attributes as `cic_rev_survey_row` (so `assets/admin.js` drives it unchanged), with an "Asked of" fieldset of five checkboxes (`q[k][groups][]`) instead of the select. The `#cic-sv-new` template has all five ticked.
- On "New Expo", `cic_expo_do_new` stores `settings.survey = cic_expo_survey_global()` and `settings.survey_rate = true`.

- [ ] **Step 1: Write the failing e2e tests:**
  - The global editor shows the six defaults.
  - Adding a choice question for `exhibitor` with one choice is refused with "needs 2 to 10 choices" and keeps the edit.
  - With 2 choices it saves.
  - A new Expo copies the list, including the new question.
  - Editing the per-Expo list doesn't change the global one.
  - Unticking "Ask people to rate each Program Item on their My Expo" saves `survey_rate` false.
  - After `survey_sent` is set (route `expo-survey-age?sent=1`), the per-Expo editor is read-only and a forced POST is refused.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 30, 22 (the Session Survey editor still works) and checks. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Expo Survey questions, global and per Expo`.

### Task 5: Sending — the day before, the Expo Survey and its reminder

**Files:**
- Modify: `careers-industry-core/inc/expo/survey.php`, `day.php` (`cic_expo_day_before_send`), `notify.php` (four emails)
- Test: `30-expo-after.spec.js`; `ci-e2e.php` routes `expo-tick?at=<ts>` (runs `cic_expo_hourly_tick( at )`, returns its counts) and `expo-survey-age?days=<n>|sent=1` (moves `survey_sent` back n days, or sets it to now)

**Interfaces — produces:**
- `cic_expo_hourly_tick( int $now ): array`. Returns `[ 'day_before' => n, 'survey' => n, 'reminder' => n ]`. For each Expo with status published or past it runs the three senders whose rule is due and whose milestone is unset.
- `cic_expo_day_before_send( array $expo, int $now ): int`.
  - It claims `day_before_sent` under the lock (an unset milestone and a due rule, re-read inside).
  - After the lock it queues `expo_day_before` (R1) to:
    - each Attendee, with `cic_expo_day_ics( uid, expo )` and `{my_url}` = My Expo page;
    - each Representative, with the day .ics from `cic_expo_my_ics( cic_expo_my_for( cic_expo_rep_who(…) ), expo )` and `{my_url}` = `cic_expo_rep_link( rep )`;
    - presenters and accepted Panelists with an account, as an account.

    Everyone is de-duplicated by email.
- `cic_expo_survey_items( array $person, array $expo ): array`. Item ids per R7: from `cic_expo_my()` for accounts, `[]` for Representatives without one.
- `cic_expo_survey_send( array $expo, int $now ): int`.
  - Under the lock it claims `survey_sent`, freezes `settings.survey` (copying the global list if unset), and inserts one `surveys` row per person from `cic_expo_people()` whose `cic_expo_survey_groups()` isn't empty.
  - The row's `items` is `[]` when rating is off.
  - After the lock it queues `expo_survey`, and returns the count.
- `cic_expo_survey_remind( array $expo, int $now ): int`. It claims `survey_reminded` and queues `expo_survey_reminder` to rows with `answered IS NULL`.
- `cic_expo_survey_link( array $row ): string`. `cic_expo_my_page_url()` plus `?survey=<id>&sig=` plus `cic_sign( 'expo-survey|' . $id . '|' . $email )`.
- **Emails** (group "Illinois Design Expo", through the queue):
  - `expo_day_before` ("Illinois Design Expo: see you tomorrow"). Variables: first, expo, expo_when, venue, my_url.
  - `expo_survey` ("Illinois Design Expo: how did it go?") and `expo_survey_reminder` ("Illinois Design Expo: a minute for our survey?"). Variables: first, expo, survey_url (required), closes (the date 30 days on).

- [ ] **Step 1: Write the failing e2e tests:**
  - **Day before:**
    - `expo-tick` at 8:59 Chicago the day before sends 0.
    - At 9:05 it sends 1 run. After the mail queue: student, alum2 and `rep30@example.com` each get one `expo_day_before` with a `.ics`. The Representative's mail links to their own `?rep=` page.
    - Two `expo-tick` calls in parallel at 9:10 send nothing more.
  - **Survey:** `expo-end days_ago=2`, then two parallel ticks.
    - Exactly one `expo_survey` each to the checked-in student and alum2, and to the Representative of employer2's arrived table.
    - None to student2 (signed up, not checked in), employer4's Representative (not arrived), `reviewer`, or faculty2 (presenting, not checked in).
  - **One person in several groups:** alum2 is a Representative under `ALUM2@…` and a Talk presenter. They get one email, and their `surveys.groups` is `alumni,exhibitor,presenter`.
  - **Items:** the student's `items` hold the Talk they chose and not the waitlisted Workshop.
  - **Old Expo:** a tick for an Expo that ended 8 days ago sends 0 (reseed and `expo-end days_ago=9`, then restore).
  - **Reminder:** `expo-survey-age days=3` then a tick sends one reminder per unanswered row only, and a second tick sends none.
  - `afterAll` flushes the queue.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 30, 29, 22 and checks. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): the day-before email, the Expo Survey and its reminder`.

### Task 6: Answering the survey, results and presenters' averages

**Files:**
- Modify: `careers-industry-core/inc/expo/survey.php`, `rest.php`, `admin.php` (the results in the "Expo Survey" section, plus the CSV)
- Test: `30-expo-after.spec.js`

**Interfaces — produces:**
- `cic_expo_survey_check( int $id, string $sig ): ?array`. The `surveys` row when `cic_verify( 'expo-survey|id|email', sig )` holds. A bad link counts toward `cic_rate_ok( 'expo_survey_bad', 30, HOUR_IN_SECONDS )`, and past it the response is 429.
- `cic_expo_survey_view( array $row ): array`. Returns `{ expo, name, done, closed, questions: [ { id, type, label, options, required } ], items: [ { id, title, format } ] }`. The questions come from `cic_expo_survey_for( cic_expo_survey_questions( $expo ), groups )`.
- `cic_expo_survey_save( array $row, array $answers, array $ratings ): true|WP_Error`.
  - It runs under `cic_lock( 'expo_survey_' . $id, 5 )`.
  - Refusals: 409 `cic_expo_survey_done` (answered already), 410 `cic_expo_survey_closed` (`! cic_expo_survey_open`), and 400 with fields for missing required answers.
  - Each value goes through `cic_rev_survey_value( $q, $v )`. Ratings are kept only for the row's own items, as 1–5.
  - It stores the `answers` rows (keeping the wording) and sets `answered`.
- `cic_expo_presenter_ratings( int $uid, array $expo ): array`. Each published item the person presents (`cic_expo_roles`) as `{ id, title, format, count, average }`, using `cic_expo_rating_summary( $values, 3 )`. It returns `[]` until `survey_sent`.
- `cic_expo_survey_results( int $expo_id ): array`. Returns `{ sent, answered, reminded_at, questions: [ { id, label, type, n, summary } ], items: [ { id, title, count, average } ], rows: [ … every answer with name, email, groups … ] }`. The summary is an average for ratings, counts for yes/no and choice, and none for text. Item averages here use min 1.
- **REST:**
  - `GET` and `POST /expo/survey?survey=&sig=` are public with a valid link and send `no-store`. POST takes `{ answers: { q_id: value }, ratings: { item_id: 1–5 } }`. A bad link gets the same 403 `cic_expo_survey_bad` whatever was wrong.
  - `GET /expo/survey/ratings` is signed in and sends `no-store`. It returns `{ items: cic_expo_presenter_ratings() }`.
- **Admin:**
  - The "Expo Survey" section shows its status: "Goes out <date> 9:00 am", or "Sent <date> to n · m answered · reminder <date>".
  - It shows per-question summaries, item ratings and a table of every answer.
  - **Download answers CSV** (`cic_expo_survey_csv`, action `cic_expo_survey_csv`) has columns `Name, Email, Groups, Question, Program Item, Answer, Answered at`, with a BOM and `cic_csv_safe`.

- [ ] **Step 1: Write the failing e2e tests:**
  - GET with the student's link returns the student questions plus `better`, and the items list.
  - A changed id or `sig` gets 403. The 31st bad try in an hour gets 429 (then `DELETE limits`).
  - POST without a required answer gets 400 with fields.
  - A full answer with ratings returns `done`, and a second POST gets 409 and stores nothing more.
  - alum2's link shows alumni, exhibitor and presenter questions, each once, and no item to rate for their own Talk.
  - After `expo-survey-age days=31`, POST gets 410.
  - faculty2 (presenter) gets `/expo/survey/ratings` with `average: null, count: 2` after two ratings, and `4.3` after a third.
  - Staff results show the counts. The CSV has one row per answer, including the item ratings.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 30 and checks. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): answering the Expo Survey, results and presenters' averages`.

### Task 7: Return Invitations and the early window

**Files:**
- Modify: `careers-industry-core/inc/expo/returns.php`, `admin.php` (the "Return Invitations" section; the early window fields in the details form), `registrations.php` (`cic_expo_reg_create` refuses `cic_expo_early`; `cic_expo_can_message( 'early' )`), `rest.php` (`/expo/me`), `notify.php` (`expo_return_invite`), `careers-industry/assets/js/sections/expo-live.js` (the `early` code in `regBox`)
- Test: `tests/e2e/specs/31-expo-return.spec.js` (create, serial); `ci-e2e.php` routes `expo-next` (ends the seeded Expo 30 days ago, marks it past, and creates a published one 200 days out) and `expo-kind?user=&kind=` (sets an account's role; `kind=` restores it)

**Interfaces — produces:**
- `cic_expo_previous( array $expo ): ?array` (R11).
- `cic_expo_view_url( string $view ): string`. A published `ci_pages` page for the view, else `cic_expo_page_url()`.
- `cic_expo_return_list( array $expo ): array`.
  - `people`: `[ { user_id, name, email, grp, org } ]`, from `cic_expo_return_group()` over the previous Expo's Exhibitor members and Attendees, sorted by group then name.
  - `orgs_empty`: `[ { org_id, name, reps: [ { name, email } ] } ]`, the previous Exhibitors with no approved members left.
  - `sent`: `[ grp => n ]` from `cic_expo_returns`, when sent.
- `cic_expo_return_send( int $expo_id, array $user_ids ): int|WP_Error`.
  - It refuses with 409 `cic_expo_returns_sent` when sent already, and with 409 `cic_expo_not_open` unless the Expo is published and not over.
  - Under the lock it recomputes the list, keeps only ticked ids, inserts `returns` rows and sets `returns_sent`.
  - After the lock it queues `expo_return_invite` (with the `unsubscribe` arg from Task 8), and returns the number sent.
- `cic_expo_return_vars( WP_User $u, string $grp, array $expo ): array`. Returns first, expo, expo_when, venue, action ("Register a table" or "Sign up to attend"), action_url (R12) and optout_url (`cic_expo_optout_link`).
- `cic_expo_optout_link( int $uid ): string` and `cic_expo_optout_rest_url( int $uid ): string`. Task 8 specifies them; this task adds them because the email needs the link. The routes behind them come in Task 8.
- `cic_expo_org_invited( int $expo_id, int $org_id ): bool`.
- `cic_expo_early_on( array $expo, int $org_id ): bool`. This is `cic_expo_early_blocks( time(), from, to, invited )`.
  - `cic_expo_reg_create` returns 403 `cic_expo_early` with "Until <date>, only organizations we invited can register. Everyone can register from then."
  - `/expo/me` sets `can: 'early'` and `early_to` when there's no registration yet. `regBox` shows that message and the contact link.
- **Admin:**
  - The details form gets "Invited organizations only" from and to dates. Both must be empty or both set, with from < to ≤ the registration close.
  - The section lists people grouped (Exhibitors, Students, Faculty, Alumni), each with a ticked checkbox and a "Tick all / none" toggle per group.
  - It has the button "Send n Return Invitations" (with a confirmation), then "Sent <date>: …" and no button.
  - "Organizations with no members left" lists each with last year's Representatives and a link to the organization.
  - A warning shows when the early window is set but nothing has been sent.
- **Email `expo_return_invite`** ("You're invited to <expo>"). Required placeholders: `action_url` and `optout_url`. The body ends with "Don't invite me to future Expos: {optout_url}".

- [ ] **Step 1: Write the failing e2e tests** in `31-expo-return.spec.js`:
  - **Setup:**
    - The seeded Expo has employer2's registration confirmed, employer4's pending, and student, student3, faculty2 and alum2 attending.
    - `expo-next`.
    - student3 is made `alumni` (restored in `afterAll`).
    - employer5's organization was a confirmed Exhibitor and its members are unlinked.
    - `employer3` is suspended.
  - **The list holds:**
    - employer2 as an Exhibitor (not employer4's organization, which was pending);
    - student as a student, student3 as alumni, faculty2 and alum2.

    It doesn't hold the suspended employer3 or anyone opted out (set through the account route first). employer5's organization is under "no members left".
  - **Sending:**
    - Unticking faculty2 and sending gives exactly one `expo_return_invite` each to the rest, after the queue, and none to faculty2.
    - student3's mail says "Sign up to attend" with the Expo page link, and employer2's links to For partners.
    - A second Send, including in parallel, gets "already sent" and sends nothing.
  - **Early window:** with the window on now, employer4 gets `can: 'early'` and POST `/expo/registration` gets 403 `cic_expo_early`, while employer2's organization can register. Once the window ends, employer4 can register.
- [ ] **Step 2: Run** `… 31-expo-return --workers=1`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 31, 24, 25 and checks. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Return Invitations and the early window`.

### Task 8: Opting out of Return Invitations

**Files:**
- Modify: `careers-industry-core/inc/expo/returns.php`, `careers-industry-core/inc/helpers.php` (`cic_mail_unsub_headers()` and the `unsubscribe` arg in `cic_mail`), `careers-industry-core/inc/accounts/rest.php` (`cic_me_data` gains `expoInvites`, guarded by `function_exists`), `careers-industry/assets/js/account.js`
- Test: `31-expo-return.spec.js`, `dev/checks.php`

**Interfaces — produces:**
- `cic_expo_invites_on( int $uid ): bool` and `cic_expo_set_invites( int $uid, bool $on ): void`. The meta `cic_expo_no_invites` holds the time it was set, and is deleted when turned back on; each change is logged (`cic_log( 'expo_optout' … )`).
- **Consumes:** Task 7's link builders, specified here: `cic_expo_optout_link( int $uid ): string`. `cic_expo_my_page_url()` plus `?optout=<uid>&sig=` plus `cic_sign( 'expo-optout|' . $uid )`.
- `cic_expo_optout_rest_url( int $uid ): string`. The same signature on `rest_url( 'ci/v1/expo/optout' )`.
- `cic_mail_unsub_headers( string $url ): array`. Returns `[ 'List-Unsubscribe: <' . $url . '>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click' ]` for an https URL, and `[]` otherwise. `cic_mail` appends it when `$args['unsubscribe']` is set.
- **REST:**
  - `GET /expo/optout?u=&sig=` (public, signed, `no-store`) returns `{ email: 'a•••@example.com', out: bool }` and changes nothing.
  - `POST /expo/optout?u=&sig=` with no `on` (a mail client's one-click body included) opts out; with `on=1` it undoes. It returns the same shape.
  - Bad links get 403 `cic_expo_optout_bad` and are rate-limited like the survey.
  - `POST /me/expo-invites { out: bool }` (signed in) returns `{ out }`.
- **Account:** `account.js` gains `expoInvitesCard()`, drawn after `myExpoCard()` on every overview except admin's. It is a section "Illinois Design Expo" with the checkbox "Don't invite me to future Illinois Design Expos" (from `D.user.expoInvites`). It saves on change, with a toast, and an error puts the box back.

- [ ] **Step 1: Write the failing tests:**
  - **Checks:** `cic_mail_unsub_headers( 'https://x.test/u' )` gives both headers, and `'http://x'` gives `[]`.
  - **E2E:**
    - student's `expo_return_invite` has a `?optout=` link.
    - GET on the REST link shows `out: false`; a POST with body `List-Unsubscribe=One-Click` sets `out: true`; a changed sig gets 403.
    - The account overview's checkbox is now ticked. Unticking it makes `/me.expoInvites` true.
    - An opted-out person is left out of `cic_expo_return_list` (reuses Task 7's list assertion).
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 31, 04, 10 and checks. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): opt out of Return Invitations by link or in the account`.

### Task 9: Personal data

**Files:**
- Modify: `careers-industry-core/inc/privacy.php` (the `cic-expo` group; `CIC_PRIV_KEEP_META` gains `cic_expo_no_invites`), `careers-industry-core/inc/accounts/core.php` (account deletion)
- Test: `tests/e2e/specs/16-privacy.spec.js`

**Interfaces:**
- **Export**, in the `cic-expo` group:
  - each survey as `cic-expo-survey-<id>`: Expo, groups, sent, answered, and each answer as label and value, with a rating's item title;
  - each Return Invitation (`cic-expo-return-<id>`): Expo, sent;
  - the opt-out (`cic-expo-optout`): "Don't invite me to future Expos: yes, since <date>".
- **Erase**, by user id or lowercased email, under each Expo's lock and honouring `$must`: delete `answers` for the person's `surveys` rows, then those rows, then their `returns` rows. A busy lock reports not done. The opt-out meta is kept (R14). `cic_expo_erase_after( string $email, int $uid ): int` lives in `survey.php` and is called from the eraser and from account deletion.
- **Uninstall:** spec 16's table count goes from 21 to 24, and its dry-run list gains `cic_expo_answers`, `cic_expo_returns` and `cic_expo_surveys`.

- [ ] **Step 1: Write the failing test:**
  - A throwaway alum checks in, answers the survey with one item rating, gets a Return Invitation and opts out.
  - The export lists the answers (with the item's title), the invitation and the opt-out.
  - Erasing removes their `surveys`, `answers` and `returns` rows (`expo-priv-state`), and another person's rows stay.
  - `cic_expo_no_invites` remains, and staff results drop the erased answers.
- [ ] **Step 2: Run** 16. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** 16, 30 and 31. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Expo Survey answers and Return Invitations in personal data`.

### Task 10: The Expo Survey and opt-out features, and the My Expo page

**Files:**
- Modify: `careers-industry/assets/js/sections/expo-live.js`, `careers-industry/inc/sections.php` (`CI_FEATURE_ONLY`), `careers-industry/inc/convert-features.php` (`ci_feature_list`), `careers-industry/assets/js/site.js` (`SEC_KEYS`), `careers-industry/inc/site-text.json` (via `node tools/site-text.js`), `careers-industry/inc/expo-pages.php` (the `expo-my` blocks gain both features after `expo.panel`; `ci_expo_my_v2()`), the site stylesheet
- Test: `30-expo-after.spec.js`, `31-expo-return.spec.js`, `17-scripts.spec.js`, `27-expo-site.spec.js`, `dev/checks.php`

**Interfaces — produces these features** (each `extra: true` with `core`):

| Id | Name | Shows |
|---|---|---|
| `expo.survey` | Expo Survey | **With `?survey=&sig=`:** GET `/expo/survey`, then "Hi <name>, a few questions about <expo>" and the questions. They are drawn with the Session Survey's markup classes (`rev-sq`, `rev-opts`) and its `Survey|…` site-text keys for Required, Yes, No and the rating hint, plus "Rate what you went to" (1–5 radios per item) when `items` isn't empty. Then Send, field errors, "Thank you", and "You've already sent your answers" (409) or "This survey has closed" (410). A bad link gets the bad-link line. **Signed in, presenting, after sending:** "How people rated what you presented", each item with an average, a count, or "Not enough ratings yet". **Otherwise:** nothing. |
| `expo.optout` | Expo invitations | **With `?optout=&sig=`:** "Stop inviting <masked email> to future Illinois Design Expos?" and a **Stop inviting me** POST, then "Done. You won't get Return Invitations." with **Undo**. Already out shows that state with Undo. A bad link gets one line. **Otherwise:** nothing; the account has the checkbox. |

- **Address:** both features remove `survey`, `optout` and `sig` from the address after loading, as `expo.panel` does.
- **Yielding:** `expo.my` and `expo.panel` draw nothing when the loaded address carried `survey` or `optout` (R15).
- **Wording:** every string goes through `T('Illinois Design Expo|…')`.
- **Escaping:** person text goes through `esc()`.
- **Migration:** `ci_expo_my_v2()` runs once (option `ci_expo_my_v2`), only in the dashboard, and only when the `expo-my` page is published. It appends each of `<!-- wp:ci/section {"s":"expo.survey","c":true} /-->` and the `expo.optout` block that the page's content lacks, with `wp_update_post`, which keeps a revision.

- [ ] **Step 1: Write the failing tests:**
  - **30:** on the test page (`expo-page?features=my,panel,survey`), the student's link shows the survey and not My Expo. Answering it shows "Thank you", and the address no longer has `sig`. faculty2 signed in sees their average. No script errors.
  - **31:** the opt-out link shows the masked email; Stop and Undo work.
  - **Migration:** on a My Expo page without the blocks, the migration adds both once, and an editor's removal sticks.
  - **27:** the My Expo page has the two blocks. Axe passes in light and dark.
  - **17 and checks:** the section-file count is still 17, and both ids are in `CI_FEATURE_ONLY`, `ci_feature_list` and `SEC_KEYS`.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.** Run `node tools/site-text.js`.
- [ ] **Step 4: Run** 30, 31, 27, 29, 17, 07 and 19 serially, plus `node --check careers-industry/assets/js/sections/expo-live.js careers-industry/assets/js/account.js`, `node tools/site-text.js --check`, `node tools/prune-sections.js --check`, checks and phpcs. Expected: PASS.
- [ ] **Step 5: Commit** `feat(expo): Expo Survey and opt-out features on My Expo`.

### Task 11: Docs and release

**Files:**
- Modify: `docs/editing.md` (a "1.45.0" set of subsections under Illinois Design Expo), `docs/developing.md` (`### Phase 4 (1.45.0)`, and the heading becomes 1.42.0–1.45.0), `tests/e2e/README.md` (30 and 31), `tests/e2e/shard.sh`, `VERSION` → `1.45.0`

- [ ] **Step 1: Update the docs from the code.** Cover:
  - cancelling (final; who is emailed; the Review Event);
  - the check-in screen on a phone, walk-ins, tables arrived, and when check-in closes;
  - the report and CSV;
  - the Expo Survey: who, when, the 7-day guard, questions global and per Expo, ratings and the presenters' 3-rating minimum, the 30-day close, results and CSV;
  - the day-before email;
  - Return Invitations: who, sending once, no-member organizations, the early window;
  - opt-out: the link, the headers, the account checkbox, and that it is the only promotional switch;
  - the hourly job `cic_expo_hourly`;
  - the new emails;
  - personal data (24 tables, the kept opt-out);
  - the two features and the My Expo migration.
- [ ] **Step 2: Rebalance `shard.sh`.** Put `31-expo-return` (estimated 80 s) in shard 1 and `30-expo-after` (estimated 130 s) in shard 2, and update the timing comment.
- [ ] **Step 3: Run** `php dev/checks.php`, `vendor/bin/phpcs -q`, `node tools/site-text.js --check`, then the full e2e suite on a reset site (`bash tests/e2e/setup.sh`, then `npx playwright test --config tests/e2e/playwright.config.js --trace off --reporter=line`). Expected: everything passes.
- [ ] **Step 4: Commit** `docs(expo): cancelling, check-in, the report, the Expo Survey and Return Invitations; 1.45.0`.

---

## Self-review

- **Spec coverage:**

  | Spec point | Task |
  |---|---|
  | 7 | Task 2 |
  | 40 | Task 3 (the Reviewers' check-in is untouched) |
  | 41 | Task 3 |
  | 42 | Task 5 (R5, R9) |
  | 43 | Tasks 4 and 6 (R6–R8, R10) |
  | 54 (Expo cancelled) | Task 2 |
  | 54 (survey and reminder) | Task 5 |
  | 54 (Return Invitation) | Task 7 |
  | 54 (day-before, carried over) | Task 5 (R1) |
  | 55 | Task 9 |
  | 56–57, 60 | Task 7 |
  | 58 | Task 7 (R13) |
  | 59 | Task 8 (R14), front end in Task 10 |

  Point 23's "Representatives get the Expo Survey" is in Task 5 (R5).
- **Type consistency:**
  - `cic_expo_people()` (Task 2) feeds Tasks 5 and 7.
  - `cic_expo_survey_groups()`, `_for()` and `_clean()` (Task 1) are used by Tasks 4–6.
  - `cic_expo_optout_link()` and `_rest_url()` are added in Task 7 (its email needs them) and specified in Task 8, which adds the routes and the link's e2e test.
- **Proportion:** signatures, test names and assertions only. The only code body is the checks, whose literal values pin the rulings.
