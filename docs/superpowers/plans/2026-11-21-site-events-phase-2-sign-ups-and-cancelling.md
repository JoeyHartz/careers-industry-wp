# Events on the site, phase 2: sign-ups that follow the Event, Cancelled, and the guards — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A sign-up follows its Event through every edit; people are emailed when the time or place changes or the Event is cancelled; staff can cancel an Event; an Event with people signed up cannot be un-published or trashed by accident; people can sign up from the Event's own page.

**Architecture:**
- **Sign-ups stay in `cic_signups`,** keyed by `event_key` + `event_ts` as now. The Event is the identity: when an Event's start changes, its rows are moved to the new `event_ts` in the same save, and their copies of title, time and place are refreshed on every save. Nothing else in the sign-up code changes shape.
- **Cancelled is a fact, not a post status:** post meta `cic_ev_cancelled` (Unix time). The post stays `publish`, so its page and address keep working. `cic_event_state()` already takes a `$cancelled` flag.
- **Rules are pure** (in `inc/events/rules.php`, checked by `dev/checks.php`): what a change emails, when leaving Published is refused, when a cancel can be undone.
- **One new file,** `careers-industry-core/inc/events/lifecycle.php`: change emails, cancel and restore, the guards, permanent delete. `admin.php` keeps the screens and calls it.
- **The Event page** prints a mount for the sign-up button; `site.js` draws the same button the lists use.

**Tech Stack:** WordPress 6.6+ / PHP 8.0+, post meta, `cic_signups` table, the plugin's email definitions (`cic_email_def`, `cic_email_queue`), vanilla JS, plain-PHP checks (`dev/checks.php`), Playwright e2e in Docker.

**Spec:** `docs/superpowers/specs/2026-11-20-site-events-design.md`. This phase covers points 8, 10, 11, 11a, 16 (the Sign up action and the Cancelled notice), 28 (sign up from the Event's page), 29–33, and 46 (the Cancelled filter and the Cancel action). ADR 0005. Vocabulary: `CONTEXT.md` › Events. Phase 1's plan (`docs/superpowers/plans/2026-11-20-site-events-phase-1-events-and-pages.md`) holds the meta table and rulings R1–R8, which still bind.

**Later phases (not here):** (3) Review Events on Events — booking, Reviewers and Review Sessions; (4) Series and Duplicate, the Site calendar and Add to calendar. Where this plan says "live sign-ups", phase 3 will add Reviewers and Review Sessions to the same count through one function (`cic_event_people()`); build nothing for booking now.

## Global Constraints

**Terms.** Use the glossary's: Event, Event Type, Draft, Published, Cancelled, Past. Never "feed", "calendar" (for where Events come from), "hidden", "archived", "deleted" (for Cancelled) in wording shown to staff or visitors.

**Naming and placement.**
- New plugin functions are `cic_event_*` (Event side) or `cic_signup_*` (sign-up table side). New file `careers-industry-core/inc/events/lifecycle.php`, loaded after `admin.php`'s siblings in the order `rules.php`, `store.php`, `routes.php`, `lifecycle.php`, `admin.php`.
- New post meta on `ci_event`:

  | Key | Holds |
  |---|---|
  | `cic_ev_cancelled` | Unix time the Event was cancelled; absent when not Cancelled |
  | `cic_ev_cancel_mailed` | how many people the cancellation emailed (0 or more); set with `cic_ev_cancelled`, removed with it |
  | `_cic_ev_refused_in` | the Details fields of a refused save, as typed (array); removed when a save goes through |

- Sign-up row statuses: `confirmed`, `waitlist`, `cancelled` (the person left) and new `closed` (the Event was cancelled). "Live" means `confirmed` or `waitlist`.
- New emails, group `Events`, defined with `cic_email_def()` next to the existing four in `inc/accounts/signups.php`: `event_changed` and `event_cancelled`. Both editable under Settings › Email like the others; both sent with `cic_email_queue()` (never inline in the save).
- Only `manage_options` may cancel, restore or permanently delete. Every state-changing admin request is a POST with its own nonce.
- Times are shown in `cic_ev_tz()` (Chicago).
- Version: bump `VERSION` to `1.49.0`. Run `node tools/site-text.js` and `node tools/prune-sections.js` after changing section wording; CI checks both.
- Commits end with the two trailer lines the repository's history uses for this branch.

**Rulings** (where the spec is silent; each has its reason):
- **P1 What counts as a change of time or place** (spec 30): the start, the end, all-day, or the place text after trimming differs. Compared on the stored facts before and after the save. A change to an Event that is a Draft, Past (old end ≤ now) or Cancelled emails nobody.
- **P2 Order inside one save.** `cic_event_apply()`: read the old facts; clean; refuse if sign-up is being turned off with live sign-ups (spec 32); save; then move and refresh the sign-up rows; then queue the change emails. The rows move before any email is built, so the email shows the new details.
- **P3 A moved start re-arms the reminder.** When the Chicago date of the start changes, `reminded` is set back to 0 on the moved rows. A change of time on the same day leaves it.
- **P4 The waitlist after a move or a higher limit.** After every successful save of a Published Event's facts, `cic_signup_promote()` runs for it, so raising the limit moves people up (they get the existing "off the waitlist" email). Lowering it removes nobody (spec 32).
- **P5 Leaving Published is refused, not undone.** A request that would take a Published, not-yet-Past, not-Cancelled Event with live sign-ups to any other status (`draft`, `pending`, `private`, `future`, `trash`) is refused before anything is written, with: `N people are signed up for this Event. Cancel it instead, so they are told.` (`1 person is signed up…` for one). The same refusal covers a permanent delete of such an Event.
- **P6 Cancel is offered only** on a Published Event that is not Past and not already Cancelled. Its confirmation screen says how many people will be emailed (live sign-ups) and names the Event and its date. Cancelling: set the two meta keys, mark every live row `closed`, queue `event_cancelled` to each, bust the list cache, log it. Zero people is allowed and emails nobody.
- **P7 Restore a Cancelled Event** (spec 10) is offered only when `cic_ev_cancel_mailed` is 0; otherwise the screen says: `People were emailed that this Event is cancelled, so it cannot be restored. Duplicate it to run it again.` ("Duplicate" arrives in phase 4; the sentence stands.)
- **P8 A Cancelled Event** keeps its page, with the notice `Cancelled` above the facts; is left out of `cic_events_for_site()` and `/ci/v1/events`; takes no sign-ups; shows `Cancelled` in All events (filter and State column); and can be edited, which emails nobody. Cancelled wins over Past in wording.
- **P9 Permanent delete** (spec 11a). Deleting a `ci_event` permanently deletes its `cic_signups` rows (all statuses). When it has any, WordPress's "Delete permanently" row action in the Trash list is replaced by a link to a confirmation screen that says how many sign-up records go; without that confirmation the delete is refused (`pre_delete_post`), so "Empty Trash" leaves such Events in the Trash and says how many it left. An Event with no sign-up records deletes as WordPress does.
- **P10 The reminder checks the Event.** `cic_signup_queue_reminders()` skips a row whose key is an Event's and that Event is not Published or is Cancelled. The test event's rows are untouched.
- **P11 Sign up on the Event's page** is offered exactly when the list would offer it: Published, not Cancelled, sign-up on, start in the future, and the visitor's account may sign up. The page prints one mount element; `site.js` draws the button with the function the lists use, so the two never differ. With scripts off the mount is empty.
- **P12 A refused save keeps what was typed.** The Details box shows the refused fields again (from `_cic_ev_refused_in`) until a save goes through; the stored facts are unchanged.

## Review Focus

1. **Two saves of the same Event close together, or a sign-up arriving during a save that moves the start.** No row is left on the old start time, no person ends up with two rows, and the unique key (`event_key`, `event_ts`, `user_id`) never fails the save. (Task 1 tests; the move takes the sign-up lock for both the old and the new start.)
2. **A change that is not a change.** Saving an Event without touching time or place, or re-typing the same place with different spacing, emails nobody. Changing only the title emails nobody but the account page shows the new title. (Task 1 and task 2 tests.)
3. **Cancel pressed twice, or the confirmation re-submitted.** People are emailed once; the second request changes nothing and says the Event is already Cancelled. (Task 3 tests.)
4. **A person with no working email, or a deleted account, among the sign-ups.** Cancel and change still complete for everyone else; the count on the confirmation screen is of live sign-ups, and the stored `cic_ev_cancel_mailed` is that same count. (Task 3 tests.)
5. **Every door out of Published.** Quick status switch in the editor, "Move to trash" in the editor and in a list, scheduling by setting a future publish date, a direct REST request, and bulk actions each meet the P5 refusal and show its sentence to staff; none leaves the Event half-changed. (Task 4 tests, task 6 e2e.)

---

### Task 1: Rules, and sign-ups that follow the Event

**Files:**
- Modify: `careers-industry-core/inc/events/rules.php`
- Modify: `careers-industry-core/inc/accounts/signups.php`
- Modify: `careers-industry-core/inc/events/store.php` (`cic_event_facts`, `cic_event_view`, `cic_events_query`)
- Modify: `careers-industry-core/inc/events.php` (`cic_events_for_site_build`)
- Test: `dev/checks.php`, `dev/wp_shim.php`

**Interfaces:**
- Consumes: `cic_event_facts( int $id ): array`, `cic_event_state( string $post_status, int $end, int $now, bool $cancelled = false ): string`, `cic_event_when()`, `cic_signup_counts( $key, $ts )`, `cic_lock( $name, $wait )` / `cic_unlock( $name )`, the lock name `'signup_' . md5( $key . '|' . (int) $ts )`.
- Produces:
  - `cic_event_change_mails( array $old, array $new, string $state ): bool` — PURE. `$old`, `$new` are facts arrays (`start`, `end`, `allday`, `loc`); `$state` is the state before the save. True only per P1.
  - `cic_event_guard( string $state, int $people ): string` — PURE. `''` when leaving Published is allowed; else the P5 sentence. `$state` is `draft|published|past|cancelled`.
  - `cic_event_can_restore( bool $cancelled, int $mailed ): bool` — PURE (P7).
  - `cic_event_signup_open( string $state, bool $signup, int $start, int $now ): bool` — PURE (P11, without the account part).
  - `cic_event_facts()` gains `'cancelled' => int` (0 when not) and `'cancel_mailed' => int`.
  - `cic_event_view()` passes the cancelled flag to `cic_event_state()` and gains `'signup' => [ 'key' => string, 'ts' => int ] | null` (null unless `cic_event_signup_open()`).
  - `cic_events_query()` gains state `cancelled`; `upcoming` and `past` exclude Cancelled Events; `all` includes them.
  - `cic_events_for_site_build()` leaves Cancelled Events out.
  - `cic_signup_live( string $key ): int` — live rows for a key, any `event_ts`.
  - `cic_signup_move( string $key, int $old_ts, int $new_ts, array $copy, bool $rearm ): int` — moves every row of `$key` at `$old_ts` (all statuses) to `$new_ts` and sets `event_title`, `event_when`, `event_loc` from `$copy` (`title`, `when`, `loc`); `$rearm` sets `reminded` to 0 on live rows. With `$old_ts === $new_ts` it only refreshes the copies. Takes the sign-up lock for the old and the new start (old first when they differ, always in ascending `ts` order to avoid a deadlock). Returns rows touched.
  - `cic_event_people( int $id ): int` — live sign-ups of the Event now (`cic_signup_live( cic_event_key( $id ) )`); phase 3 adds to it.

- [ ] **Step 1: Write the failing checks** in `dev/checks.php` (use the file's existing `lift()` / check helpers; add stand-ins to `dev/wp_shim.php` only if a lifted function needs one):

  - `cic_event_change_mails`: published + start differs → true; end differs → true; allday flips → true; `loc` `'Room 1'` → `' Room 1 '` → false; `loc` `'Room 1'` → `'Room 2'` → true; nothing differs → false; any difference with state `draft`, `past` or `cancelled` → false.
  - `cic_event_guard`: (`published`, 0) → `''`; (`published`, 1) → `'1 person is signed up for this Event. Cancel it instead, so they are told.'`; (`published`, 3) → `'3 people are signed up for this Event. Cancel it instead, so they are told.'`; (`past`, 3), (`cancelled`, 3), (`draft`, 3) → `''`.
  - `cic_event_can_restore`: (true, 0) → true; (true, 2) → false; (false, 0) → false.
  - `cic_event_signup_open`: (`published`, true, now+60, now) → true; start == now → false; start in the past → false; signup false → false; `cancelled`, `past`, `draft` → false.
  - `cic_event_state( 'publish', $future_end, $now, true )` → `'cancelled'` (already true today; pin it).

- [ ] **Step 2: Run** `php dev/checks.php` — expect the new checks to fail with undefined functions.

- [ ] **Step 3: Implement** the four pure functions in `rules.php`, then the store and list changes, then `cic_signup_live()` and `cic_signup_move()` in `signups.php`, then `cic_event_people()` in `store.php`. `cic_signup_move()` must cope with a row already at the new start for the same person (possible only if the same Event was moved back and forth while someone re-signed): keep the live one, delete the other, never fail the unique key.

- [ ] **Step 4: Run** `php dev/checks.php` — all pass. Run `COMPOSER_ALLOW_SUPERUSER=1 composer lint` — clean.

- [ ] **Step 5: Commit** — `feat(events): rules for changes, cancelling and the guards; sign-ups can follow an Event's start`

### Task 2: A change of time or place

**Files:**
- Create: `careers-industry-core/inc/events/lifecycle.php` (and load it in the plugin's main file where the other `inc/events/` files are loaded)
- Modify: `careers-industry-core/inc/events/admin.php` (`cic_event_apply`, `cic_event_details_box`)
- Modify: `careers-industry-core/inc/accounts/signups.php` (email definition, `cic_signup_mail_args`, `cic_signup_queue_reminders`)
- Modify: `tests/e2e/mu-plugins/ci-e2e.php` only if `cic_event_apply`'s signature changes (it must not)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: Task 1's `cic_event_change_mails`, `cic_signup_move`, `cic_signup_live`, `cic_event_people`; `cic_signup_when( $row )` (takes a list row with `ts` and `time`); `cic_event_row()`; `cic_signup_promote( $key, $ts )`; `cic_email_queue( $id, $to, $vars )`.
- Produces:
  - `cic_event_after_save( int $id, array $old, string $old_title, string $old_state ): int` in `lifecycle.php` — called by `cic_event_apply()` after a save that went through. Moves and refreshes the rows (P2, P3), runs the promotion (P4), queues `event_changed` to every live row when `cic_event_change_mails()` says so, and returns how many were emailed.
  - `cic_event_change_notice( int $people ): string` — PURE. `''` for 0; `'1 person is signed up and will be emailed about a change of time or place.'`; `'N people are signed up and will be emailed about a change of time or place.'`
  - Email `event_changed`: subject `Changed: {event_title}`; body tells the person the time or place changed, shows `{event}` (the new details, the same card the other four use), then `Before: {old_when}` and, when it had one, the old place `{old_loc}`, then the link to their sign-ups. Vars: `first`, `event`, `event_title`, `event_when`, `event_loc`, `old_when`, `old_loc`, `signups_url`, each with a description and a sample like the existing definitions.
  - `cic_signup_mail_args( $uid, $row, $kind, $pos = 0, array $extra = [] )` — `$extra` is merged into the vars (used for `old_when`, `old_loc`).

- [ ] **Step 1: Write the failing checks:** `cic_event_change_notice` for 0, 1 and 4; that `cic_email_defs()` holds `event_changed` in group `Events` with every var above having a sample; `cic_signup_mail_args` passes `$extra` through.

- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.

- [ ] **Step 3: Implement.**
  - In `cic_event_apply()`: capture the old facts, title and state before cleaning. Before `cic_event_save_facts()`, when the cleaned facts turn sign-up off and `cic_signup_live( key ) > 0`, refuse through the existing refusal path with: `People are signed up, so sign-up cannot be turned off. Cancel the Event instead, or leave sign-up on.` On every refusal, store the typed fields in `_cic_ev_refused_in`; on success delete it (P12). After a successful save call `cic_event_after_save()`.
  - `cic_event_details_box()`: when `_cic_ev_refused_in` exists, fill the form from it instead of the stored facts. When the Event is Published, not Past, not Cancelled, show `cic_event_change_notice( cic_event_people( $id ) )` as an inline notice above the Date row.
  - `cic_signup_queue_reminders()`: P10.

- [ ] **Step 4: Run** `php dev/checks.php` and lint — clean.

- [ ] **Step 5: Commit** — `feat(events): a change of time or place moves the sign-ups and emails them; a refused save keeps what was typed`

### Task 3: Cancel and restore

**Files:**
- Modify: `careers-industry-core/inc/events/lifecycle.php`
- Modify: `careers-industry-core/inc/events/admin.php` (All events list, Details box)
- Modify: `careers-industry-core/inc/accounts/signups.php` (email definition; `cic_signup_list`, `cic_signup_map` unaffected — they read live rows only)
- Modify: `careers-industry-core/inc/accounts/core.php` (the log label list near `'signup_cancel'`)
- Modify: `careers-industry/inc/event-page.php`, `careers-industry/assets/css/site.css`
- Modify: `tests/e2e/mu-plugins/ci-e2e.php` (helper routes below)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: Task 1's facts keys, `cic_event_can_restore`, `cic_event_people`; Task 2's `cic_signup_mail_args( …, $extra )`.
- Produces:
  - `cic_event_cancel( int $id ): int|WP_Error` — P6. Returns how many people were emailed. `WP_Error` (`'This Event is already Cancelled.'`, `'Only a Published Event that has not passed can be cancelled.'`) changes nothing. Takes a lock named `'event_cancel_' . $id` so a double submit emails once.
  - `cic_event_restore( int $id ): true|WP_Error` — P7.
  - Email `event_cancelled`: subject `Cancelled: {event_title}`; body says the event has been cancelled and nothing needs doing, shows `{event}`. Vars: `first`, `event`, `event_title`, `event_when`, `event_loc`, with samples.
  - Admin screen `cic_event_cancel_screen()`: reached at `cic_admin_url( 'cic-events', 'events', [ 'cancel' => ID ] )`. Shows the Event's title and when, then `Cancelling emails N people who are signed up or on the waitlist. This cannot be undone once they are emailed.` (N = 0: `Nobody is signed up, so nobody will be emailed. You can restore the Event afterwards.`), a `Cancel this Event` submit (POST, nonce `cic_event_cancel_<ID>`) and a `Keep it` link back. After the POST, redirect to All events with a notice: `Cancelled. N people were emailed.`
  - Restore is a POST button (nonce `cic_event_restore_<ID>`) shown on the Cancelled Event's Details box and row.
  - `ci_event_html()` shows `<p class="ev-notice ev-cancelled" role="status">Cancelled</p>` for state `cancelled` (above the facts line, in place of the Past notice).
  - e2e helper routes (staff-only like the others in that file): `POST /wp-json/ci-e2e/v1/event-cancel { id }` → `{ mailed }` and `POST /wp-json/ci-e2e/v1/event-restore { id }`, both through the functions above.

- [ ] **Step 1: Write the failing checks:** email definition `event_cancelled` present with samples; `ci_event_html()` with state `cancelled` contains `Cancelled` and not `This event has passed`; with state `past` unchanged; the log labels include the new actions (`event_cancelled` → `Event cancelled`, `event_restored` → `Event restored`).

- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.

- [ ] **Step 3: Implement** the two functions, the email, the screen, and the list changes: view `Cancelled` in the views row (after Drafts), state name `Cancelled`, row action `Cancel` (only per P6) and `Restore` (only per P7). In the Details box: a `Cancel this Event…` link to the confirmation screen (only per P6), and for a Cancelled Event a line `Cancelled on <date>. N people were emailed.` with the Restore button or the P7 sentence. Style `.ev-cancelled` in `site.css` in the site's existing notice style, stronger than the Past notice.

- [ ] **Step 4: Run** `php dev/checks.php` and lint — clean.

- [ ] **Step 5: Commit** — `feat(events): cancel an Event, with a confirmation that says who is emailed; restore one nobody was told about`

### Task 4: The guards and permanent delete

**Files:**
- Modify: `careers-industry-core/inc/events/lifecycle.php`
- Modify: `careers-industry-core/inc/events/admin.php` (block-editor inline script: show the refusal; Trash list row action)
- Modify: `careers-industry-core/uninstall-wipe.php` only if it deletes Events through `wp_delete_post` (then it must pass the confirmation; check, do not assume)
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_event_guard( string $state, int $people )`, `cic_event_people( int $id )`, `cic_event_state()`, `cic_event_key()`.
- Produces:
  - `cic_event_leave_refusal( int $id ): string` — `''` or the P5 sentence for this Event as it is stored now.
  - Hooks, all in `lifecycle.php`: `rest_pre_insert_ci_event` (a status other than `publish` asked for on a guarded Event → `WP_Error( 'cic_event_guard', sentence, [ 'status' => 409 ] )`); `wp_insert_post_data` as the backstop for non-REST saves (keeps `post_status` `publish` and records the sentence in `_cic_ev_refused`); `pre_trash_post` (returns false and records the sentence); `rest_request_before_callbacks` for `DELETE /wp/v2/ci_event/<id>` (the same 409, so the editor shows the sentence rather than WordPress's "cannot be deleted"); `pre_delete_post` (P5 and P9).
  - `cic_event_delete_count( int $id ): int` — sign-up rows of the Event, all statuses.
  - `cic_event_delete_screen()` at `cic_admin_url( 'cic-events', 'events', [ 'delete' => ID ] )`: only for a trashed Event. Says `Deleting "<title>" permanently also deletes N sign-up records. This cannot be undone.`, with `Delete permanently` (POST, nonce `cic_event_delete_<ID>`) and `Keep it`. The POST sets a request-scoped allow flag, calls `wp_delete_post( $id, true )`, and redirects to the Trash list.
  - `before_delete_post` for `ci_event`: delete its `cic_signups` rows by `cic_event_key( $id )`.
  - After "Empty Trash" leaves guarded Events behind: an admin notice `N Events with sign-up records were kept. Delete each one from its row to confirm.`

- [ ] **Step 1: Write the failing checks** for `cic_event_delete_count`'s SQL being prepared and keyed by `cic_event_key`, and for the pure decision behind the hooks: extract it as `cic_event_leave_decision( string $old_status, string $new_status, string $state, int $people ): string` (PURE; `''` unless `$old_status` is `publish`, `$new_status` is not `publish`, and `cic_event_guard()` refuses) and check: publish→draft with 2 people refused; publish→trash refused; publish→future refused; publish→publish allowed; draft→trash allowed; publish→draft with 0 people allowed; state `past` or `cancelled` allowed.

- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.

- [ ] **Step 3: Implement** the hooks and screens. In the block editor script, a 409 from a save or a trash already surfaces as an editor error notice; verify that it shows the sentence and add nothing if it does. In the Trash list (`edit.php?post_type=ci_event&post_status=trash`), filter `post_row_actions` so "Delete Permanently" points at the confirmation screen when `cic_event_delete_count()` > 0.

- [ ] **Step 4: Run** `php dev/checks.php` and lint — clean.

- [ ] **Step 5: Commit** — `feat(events): an Event with people signed up cannot leave Published; permanent delete confirms and takes its sign-ups`

### Task 5: Sign up on the Event's page

**Files:**
- Modify: `careers-industry/inc/event-page.php` (`ci_event_html`)
- Modify: `careers-industry/assets/js/site.js`
- Modify: `careers-industry/inc/setup.php` only if an Event page does not already receive the account data the lists' button needs
- Modify: `careers-industry/assets/css/site.css`
- Test: `dev/checks.php`

**Interfaces:**
- Consumes: `cic_event_view()`'s `'signup' => [ 'key', 'ts' ] | null` (Task 1); in `site.js`, the existing list button builder (the function that returns the `data-action="ev-signup"` button for an event object with `ekey`, `ts`, `signup`) and its click handler `evSignupClick`.
- Produces: in the actions area of the page (before the outside link), `<p class="ev-signup" data-ev-signup data-key="<32 hex>" data-ts="<int>"></p>` when `signup` is not null; nothing otherwise. On load, `site.js` fills every `[data-ev-signup]` with the list's button (full-size variant) for `{ ekey, ts, signup: true }`, and re-fills it after the account data arrives, exactly as list entries are refreshed.

- [ ] **Step 1: Write the failing checks:** `ci_event_html()` with `signup` set contains `data-ev-signup`, the key and the ts, escaped; with `signup` null, and for states `cancelled` and `past`, it does not.

- [ ] **Step 2: Run** `php dev/checks.php` — the new checks fail.

- [ ] **Step 3: Implement.** Do not duplicate the button's markup or wording in PHP or in a second JS function: one builder, called for lists and for the mount. Confirm on the running site that an Event page loads the account state (`ME`) the same way a list page does; if it does not, make it.

- [ ] **Step 4: Run** `php dev/checks.php`, lint, `node tools/site-text.js --check`, `node tools/prune-sections.js --check`, `npm run build` — clean.

- [ ] **Step 5: Commit** — `feat(theme): sign up from an Event's own page`

### Task 6: End to end, documents, version

**Files:**
- Create: `tests/e2e/specs/34-event-sign-ups.spec.js`
- Modify: `tests/e2e/specs/33-site-events.spec.js` and any spec the new behaviour breaks
- Modify: `tests/e2e/mu-plugins/ci-e2e.php` (only helpers the tests need)
- Modify: `README.md`, `docs/developing.md`, `docs/editing.md`, the staff help text in the plugin's Events screens, `CONTEXT.md` only if a term's meaning moved, `VERSION` → `1.49.0`

**Interfaces:**
- Consumes: the e2e helpers `POST /wp-json/ci-e2e/v1/event` (create or update through `cic_event_apply`), `/event-cancel`, `/event-restore`, the existing mail-reading helper (`/mail`), and the suite's existing sign-in helpers for a student account.

- [ ] **Step 1: Write `34-event-sign-ups.spec.js`** with one test per line, each asserting through the browser or the public REST routes, and reading queued mail through the mail helper:
  1. A student signs up from the Event's own page; the button reads as signed up there and on the type page's list; the staff Sign-ups screen shows them.
  2. Staff change the start to another day in the editor: before saving, the Details box says `1 person is signed up and will be emailed about a change of time or place.`; after, the student's account shows the new date, the staff Sign-ups screen (reached from All events) still lists them, exactly one `Changed:` email went to them with the old and the new time, and the Event's old address redirects to the new one.
  3. Changing only the title sends no email, and the student's account shows the new title.
  4. Changing only the place sends one email naming the old place.
  5. With a limit of 1 and a second student on the waitlist, raising the limit to 2 moves the second up and sends them the existing "You're in" email.
  6. Turning sign-up off with someone signed up is refused with the Task 2 sentence; the Event stays Published; the form still shows sign-up unticked as typed (P12) and the stored fact is still on.
  7. Switching that Event to Draft in the editor, and "Move to trash" in the editor, each show the P5 sentence; the page still serves.
  8. Cancel from All events: the confirmation names the Event and says `2 people`; after confirming, both get one `Cancelled:` email, the page says `Cancelled`, the Event is gone from the lists and from `/wp-json/ci/v1/events`, the sign-up button is gone, the student's account no longer lists it, and All events › Cancelled lists it with no Restore.
  9. Re-posting the cancel request sends no further email.
  10. An Event with nobody signed up: cancel, then Restore brings it back to the lists.
  11. A Cancelled Event can be moved to the Trash; its address is then not found; "Delete permanently" from the Trash asks for confirmation naming the number of sign-up records; after confirming, the Event and its sign-up rows are gone.
  12. A signed-out visitor on an Event page sees what the list shows a signed-out visitor for sign-up, and no error.
- [ ] **Step 2: Run** `npm run e2e:start`, then `npm run e2e -- --trace off specs/34-event-sign-ups.spec.js` (use the repository's own way of naming one spec). Fix code, not tests, for every failure that is a real defect.
- [ ] **Step 3: Run the whole suite** on a fresh site: `npm run e2e -- --trace off`. Expected: 0 failed. Then `npm run e2e:stop`.
- [ ] **Step 4: Documents.** Rewrite what staff are told about sign-ups, changing and cancelling an Event in `docs/editing.md` and the in-plugin help; add the new meta keys, statuses, emails and hooks to `docs/developing.md`; `VERSION` → `1.49.0`.
- [ ] **Step 5: Run** every CI check: `php dev/checks.php`, lint, `node tools/site-text.js --check`, `node tools/prune-sections.js --check`, `npm run build`.
- [ ] **Step 6: Commit** — tests, then documents and version, as separate commits.
