# PostHog analytics phase 2: Named events from the server

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** With a Project API key set, the site sends seven named events to PostHog from the server when it accepts a person's own submission: `account_created`, `event_signed_up`, `review_session_booked`, `advising_request_sent`, `inquiry_sent`, `expo_registered` and `job_saved`. Each event carries `role` and only non-personal context. Events are sent only when a key is set, never slow or break the person's request, and a signed-out visitor's event is sent only when the browser already has PostHog's cookie.

**Architecture:**
- `careers-industry-core/inc/analytics.php` (from phase 1) gains the server side: `cic_analytics_capture()` works out who did it, keeps only the event's allowed properties, and queues the event. It never sends.
- The queue is one non-autoloaded option per event, `cic_analytics_q_<uuid>`, so two requests never overwrite each other. Queuing schedules the single cron event `cic_analytics_flush`. The flush sends every queued event in one request to PostHog's batch endpoint, and only then deletes them. A failed send keeps them for the next flush, scheduled 5 minutes later. Events older than a day are dropped.
- Pure helpers (`cic_analytics_props()`, `cic_analytics_cookie_id()`, `cic_analytics_payload()`) are tested in `dev/checks.php`.
- Each of the seven save points calls `cic_analytics_capture()` once, after the save succeeded, and only on the person's own path, never on staff, acting-as, import or move paths.
- The e2e mu-plugin answers `us.i.posthog.com` itself: it records each request body (or fails it when told PostHog is down) and exposes them at `/ci-e2e/v1/posthog`. `cic_analytics_flush` joins the cron route's allowed list.

**Tech stack:** PHP 8.0–8.3 / WordPress plugin, `php dev/checks.php` for pure rules, Playwright end-to-end specs (`tests/e2e/specs/50-analytics.spec.js`).

**Spec:** docs/superpowers/specs/2026-12-11-posthog-analytics-design.md, phase 2, Decisions 4, 8 and 10, Builder's calls 3 and 4, and Global constraints. Progress log: docs/superpowers/specs/2026-12-11-posthog-analytics-progress.md (read phase 1's "For the next phase").

## Global Constraints

Copied word for word from the brief:

1. With the Project API key empty, the site makes no request to PostHog, from the browser or the server.
2. No event sent to PostHog holds a name, email address, NetID, WordPress user ID, typed text, or a record ID that leads to a person, or a query string beyond `utm_*`; accounts are known only by Analytics ID and role.
3. PostHog is never loaded for Administrators or in wp-admin, and autocapture and replay pause on every screen in Decision 6.
4. Replay masks every input.
5. A slow, failing or unreachable PostHog never slows, breaks or changes the outcome of anything a person does on the site.
6. The Personal API key is never sent to a browser, printed on a screen, written to a log or included in an Export.
7. Every new string a visitor reads follows docs/voice.md; the privacy notice wording is Decision 14, word for word.
8. Every code change updates the docs in the same pull request (AGENTS.md, "Every code change updates the docs").

This phase's own constraints:

- **Names fixed by this plan.**
  - PHP functions, all in `careers-industry-core/inc/analytics.php`:
    - `cic_analytics_props( string $event, array $props ): array`: pure.
    - `cic_analytics_cookie_id( array $cookies, string $key ): string`: pure.
    - `cic_analytics_payload( string $event, string $distinct, string $role, array $props, int $ts, string $uuid ): array`: pure.
    - `cic_analytics_who( int $uid ): ?array`
    - `cic_analytics_capture( string $event, int $uid, array $props = [] ): bool`
    - `cic_analytics_flush(): void`
  - Cron hook `cic_analytics_flush` (single event, no args). It is hooked with `add_action( 'cic_analytics_flush', 'cic_analytics_flush' )`.
  - Queue options `cic_analytics_q_<uuid>`, added with `add_option( $name, $payload, '', false )` (not autoloaded).
  - Endpoint `https://us.i.posthog.com/batch/`.
  - Event names, exactly: `account_created`, `event_signed_up`, `review_session_booked`, `advising_request_sent`, `inquiry_sent`, `expo_registered`, `job_saved`.
  - e2e:
    - mu-plugin options `ci_e2e_ph_<i>` (captured bodies, like the mailbox's `ci_e2e_m_<i>`), counter `ci_e2e_ph_next`, and switch `ci_e2e_ph_down`.
    - Routes `GET /ci-e2e/v1/posthog` (returns `{ requests: [ { body: <decoded JSON>, ok: bool } ] }`, oldest first), `DELETE /ci-e2e/v1/posthog` (clears), and `POST /ci-e2e/v1/posthog` with `{ down: bool }`.
    - Helpers in `tests/e2e/helpers.js`: `phEvents(request)`, which runs the `cic_analytics_flush` cron and returns every event from the captured batches, flattened; `phClear(request)`; and `phDown(request, bool)`.
    - Spec: new `test.describe('Server events', …)` in `tests/e2e/specs/50-analytics.spec.js`, run serially. The test data prefix is `Analytics e2e`. The anonymous cookie's distinct ID starts with `e2e-anon-`.
- **Data shapes.**
  - `cic_analytics_who( $uid )`:
    - `$uid > 0`: returns `null` when the user doesn't exist, `user_can( $uid, 'manage_options' )`, `cic_acting_admin()` is true (when the function exists), or `cic_analytics_role( cic_user_kind( $uid ) )` is `''`. Otherwise it returns `[ 'id' => cic_analytics_id( $uid ), 'role' => <role>, 'anon' => false ]`.
    - `$uid === 0`: returns `[ 'id' => <cookie id>, 'role' => 'visitor', 'anon' => true ]` when `cic_analytics_cookie_id( $_COOKIE, <key> )` is not `''`, else `null`.
  - `cic_analytics_cookie_id( $cookies, $key )` reads `$cookies[ 'ph_' . $key . '_posthog' ]`, then `wp_unslash`, `rawurldecode` and `json_decode`. It returns its `distinct_id` when that is a string matching `/^[A-Za-z0-9._:-]{1,200}$/`, else `''`. It never throws on bad JSON or a missing cookie.
  - `cic_analytics_props( $event, $props )` keeps only the allowed keys for that event, and only values of the allowed type. An unknown event returns `[]`. Allowed keys:
    - `account_created`:
      - `via`: `'email'` or `'netid'`
      - `requested_role`: `'partner'` or `'alumni'`
    - `event_signed_up`:
      - `event_type`: string matching `/^[a-z-]{0,40}$/`
      - `waitlisted`: bool
    - `review_session_booked`:
      - `at_expo`: bool
    - `advising_request_sent`:
      - `request_type`: `'advising'` or `'meeting'`
      - `format`: `'virtual'` or `'in-person'`
    - `inquiry_sent`:
      - `interest`: a string that is in `cic_interests()` or is `'Other'`, at most 80 characters. Inside the pure function, check only that it is a string of at most 80 characters with no `@` and no digit run of 5 or more; the caller passes the already-resolved interest.
    - `expo_registered`: none.
    - `job_saved`: none.
  - `cic_analytics_payload()` returns:
    ```php
    [
      'event'       => $event,
      'distinct_id' => $distinct,
      'uuid'        => $uuid,
      'timestamp'   => gmdate( 'c', $ts ),
      'properties'  => cic_analytics_props( $event, $props ) + [
        'role'          => $role,
        '$lib'          => 'careers-industry',
        '$geoip_disable' => true,
      ] + ( $anon ? [ '$process_person_profile' => false ] : [] ),
    ]
    ```
    `$anon` is `'visitor' === $role`.
  - A queued option holds that payload array. The flush sends `{ "api_key": <key>, "historical_migration": false, "batch": [ <payloads>… ] }` as JSON (`Content-Type: application/json`), with `timeout` 5 and `blocking` true (it runs inside cron, never in a person's request). It sends at most 100 events per request and loops until the queue is empty or a send fails.
- **Wording.** None: nothing new a person reads.
- **The rules.**
  - `cic_analytics_capture()` returns `false` and queues nothing when:
    - `! cic_analytics_on()`
    - the event name is not one of the seven
    - `cic_analytics_who( $uid )` is null

    Otherwise it builds the payload with `time()` and `wp_generate_uuid4()`, adds the option, and calls `wp_schedule_single_event( time(), 'cic_analytics_flush' )` unless `wp_next_scheduled( 'cic_analytics_flush' )` is already set. It returns `true`. It never makes an HTTP request, and it wraps its body in `try { … } catch ( \Throwable $e ) { return false; }`, so it can never break the caller.
  - `cic_analytics_flush()`:
    - When analytics is off, it deletes every queued option and sends nothing (Global constraint 1).
    - Otherwise it reads the queue (a `$wpdb` query on `option_name LIKE 'cic_analytics_q\_%'`, ordered by `option_id`). It deletes payloads whose `timestamp` is more than 24 hours old without sending them.
    - It sends the rest in batches of 100.
    - On a response code from 200 to 299, it deletes that batch's options.
    - On a `WP_Error` or any other code, it keeps them, schedules `cic_analytics_flush` for `time() + 300` (unless one is already scheduled), and stops.
    - It writes nothing to the activity log and never logs a key.
  - Each save point calls `cic_analytics_capture()` exactly once per accepted submission, after the save succeeded and after any lock is released:

    | Event | Where | `$uid` | Props | Not sent for |
    | --- | --- | --- | --- | --- |
    | `account_created` | `cic_ext_create()` (`inc/accounts/external.php`) after `cic_log( 'account_created', … )`; and in `inc/accounts/signin.php` at the one place a NetID account's `cic_log( 'account_created', … )` runs | the new account | `via` (`'email'` / `'netid'`); `requested_role` = `cic_analytics_role( $d['role'] )` for email (so employer and community become `partner`) | the "email already has an account" 201; an admin adding a user in wp-admin (`is_admin()` or a signed-in creator other than the new account) |
    | `event_signed_up` | `cic_signup_add()` (`inc/accounts/signups.php`), after the lock, when the result has `mail` set (a new sign-up) | `$uid` | `event_type` = `cic_event_facts( $post->ID )['type']` when `cic_event_by_key( $key )` finds a post, else `''`; `waitlisted` = `'waitlist' === $res['status']` | an existing row (no `mail`); the test Event key; acting-as (handled by `cic_analytics_who`) |
    | `review_session_booked` | `cic_rev_book()` (`inc/reviews/sessions.php`), right after `do_action( 'cic_rev_booked', … )` | `$student_id` | `at_expo` = the Review Event belongs to an Expo (`cic_expo_review_expo_id( $uid_of_review_event )` is truthy, when that function exists) | `$staff === true` (walk-ins); waitlist joins; moves |
    | `advising_request_sent` | the `POST ci/v1/advising/request` callback (`inc/advising.php`), after `cic_adv_create()` returned a post ID | `get_current_user_id()` (0 signed out) | `request_type`, `format` from the saved request | the honeypot reply; rescheduling (`/me/advising/move`) |
    | `inquiry_sent` | the `POST ci/v1/inquiry` closure (`inc/contact.php`), when `wp_insert_post()` returned a post ID, just before the 201 | `get_current_user_id()` | `interest` (the resolved one: in `cic_interests()`, else `'Other'`) | the honeypot reply; a failed insert |
    | `expo_registered` | the `POST ci/v1/expo/attend` callback (`inc/expo/rest.php`), after `cic_expo_attend()` succeeded | the signed-in person | none | staff adds (`$by_staff`); Review Session bookings (`source` `booking`); pitches; Exhibitor Table Registration |
    | `job_saved` | the `POST ci/v1/me/saved` callback (`inc/accounts/rest.php`): diff the old `cic_saved` list against the new one before it is written, and send one event per key that is new, at most 20 per request | the signed-in person | none | removals; keys already saved |

## Rulings (to go in the progress log)

1. Ruling: server events are queued (one non-autoloaded option per event) and sent by the single cron event `cic_analytics_flush`, never inside the person's request — a non-blocking `wp_remote_post` can still wait on DNS and connect, and Global constraint 5 says never slow — cost if wrong: events reach PostHog as late as the next WP-Cron run, which needs site traffic or a real cron.
2. Ruling: a failed send is kept and retried 5 minutes later, and events older than 24 hours are dropped unsent — counts matter, but a long PostHog outage mustn't grow the options table without limit — cost if wrong: a day-long outage loses that day's server events.
3. Ruling: the batch endpoint `https://us.i.posthog.com/batch/` with `api_key` in the body — the same host phase 1 named; one request per flush — cost if wrong: none; PostHog documents it for server libraries.
4. Ruling: a signed-out visitor's distinct ID is read from PostHog's own cookie `ph_<project key>_posthog` (its `distinct_id`); with no cookie, the event is skipped (Builder's call 4). The event sets `$process_person_profile: false` so it makes no person profile, as the browser library does for anonymous visitors — cost if wrong: a visitor's server event isn't joined to a person, which matches the browser.
5. Ruling: server events set `$geoip_disable: true` — PostHog would otherwise place every server event at the web server's location — cost if wrong: server events have no location, which the browser's own events already supply.
6. Ruling: `account_created` is sent with the new account's Analytics ID and role `pending`, though the person is signed out when it's made. The account exists, and the browser identifies with the same ID at first sign-in. `requested_role` (partner or alumni) and `via` (email or netid) are its only context — cost if wrong: none; the ID is random.
7. Ruling: the NetID path sends `account_created` from the plugin's own sign-in hooks, where it already logs `account_created`. The end-to-end spec covers only the email path, because the test site has no Shibboleth — cost if wrong: a NetID double count would show only on the live site; `dev/checks.php` can't see it either.
8. Ruling: `job_saved` is one event per newly saved job, at most 20 per request. That includes jobs saved while signed out, synced at first sign-in — the endpoint replaces the whole list, so a diff is the only way to see a save — cost if wrong: a first sign-in with many saved jobs counts them all at once.
9. Ruling: `job_saved` and `expo_registered` carry no context but `role` — a job's link or title is not needed for counts, and there's no Expo-level audience — cost if wrong: funnels can't split saves by source.
10. Ruling: `event_signed_up`'s `event_type` is the Event's `cic_ev_type` slug (`workshops`, `speakers`, `exhibitions`, `reviews`, `field-trips` or `''`) — cost if wrong: none.
11. Ruling: `inquiry_sent`'s `interest` is the staff-defined topic the form resolved (or `Other`), never the visitor's text — the topics are set in Settings, not typed by visitors — cost if wrong: a staff-written topic holding a name would be sent; the pure check refuses `@` and long digit runs.
12. Ruling: an Administrator acting as an account (`cic_acting_admin()`) sends nothing — Decision 6 says Administrators send nothing — cost if wrong: none.
13. Ruling: the end-to-end spec can't run in this session (no Docker); CI's `e2e (passed)` is the gate — cost if wrong: a failing spec is found in CI, not here.

## Review Focus

1. **The same person signing up twice for one Event** (the second call finds their row): exactly one `event_signed_up`. Tests in Task 2.
2. **A staff walk-in booking or a staff-added Expo Attendee:** no event. A Review Session booked at an Expo's Review Event also makes the student an Expo Attendee (`source` `booking`): that sends `review_session_booked` only, never `expo_registered`. Tests in Task 2.
3. **A signed-out inquiry with no PostHog cookie, or with a malformed cookie** (not JSON, a `distinct_id` holding `<script>`): no event, and the 201 still returns. Tests in Tasks 1 and 3.
4. **The key emptied while events wait in the queue:** the next flush sends nothing and empties the queue. Tests in Task 1.
5. **Unsaving a job, or saving the same list again:** no `job_saved`; adding one job to a list of three sends one. Tests in Task 3.

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| careers-industry-core/inc/analytics.php | Modify | the queue, flush and pure helpers |
| dev/checks.php | Modify | pure rules for props, cookie ID and payload |
| tests/e2e/mu-plugins/ci-e2e.php | Modify | answer and record `us.i.posthog.com`; `/ci-e2e/v1/posthog`; `cic_analytics_flush` in the cron allow list |
| tests/e2e/helpers.js | Modify | `phEvents`, `phClear`, `phDown` |
| tests/e2e/specs/50-analytics.spec.js | Modify | the Server events tests |
| careers-industry-core/inc/contact.php | Modify | `inquiry_sent` |
| careers-industry-core/inc/advising.php | Modify | `advising_request_sent` |
| careers-industry-core/inc/accounts/signups.php | Modify | `event_signed_up` |
| careers-industry-core/inc/reviews/sessions.php | Modify | `review_session_booked` |
| careers-industry-core/inc/expo/rest.php | Modify | `expo_registered` |
| careers-industry-core/inc/accounts/external.php, signin.php | Modify | `account_created` |
| careers-industry-core/inc/accounts/rest.php | Modify | `job_saved` |
| docs/site/…, docs/agents/, docs/developing.md, tests/e2e/README.md | Modify | entries, facts and notes for the new code |

## Parallel groups

None: tasks run in order (Tasks 2 and 3 both edit the spec and helpers).

---

### Task 1: The queue, the flush, and `inquiry_sent`

**Model:** strongest, because it fixes the privacy filter and the never-block rule every later task relies on.

**Files:**
- Modify: careers-industry-core/inc/analytics.php, careers-industry-core/inc/contact.php, careers-industry-core/inc/advising.php
- Modify: tests/e2e/mu-plugins/ci-e2e.php, tests/e2e/helpers.js
- Test: dev/checks.php, tests/e2e/specs/50-analytics.spec.js

**Interfaces:**
- Consumes: `cic_analytics_on()`, `cic_analytics_opts()`, `cic_analytics_role( string $kind )`, `cic_analytics_id( int $uid )`, `cic_user_kind()`, `cic_acting_admin()`, `cic_interests()`.
- Produces: every function, option, hook, route and helper named in Global Constraints. Later tasks call only `cic_analytics_capture( $event, $uid, $props )` and the e2e helpers `phEvents`, `phClear` and `phDown`.

- [ ] **Step 1: Failing check.**
  - In `dev/checks.php`, add checks for the pure helpers:
    - `cic_analytics_props()`:
      - `('event_signed_up', ['event_type'=>'workshops','waitlisted'=>true,'name'=>'Ann','email'=>'a@b.c'])` returns exactly `['event_type'=>'workshops','waitlisted'=>true]`.
      - `('event_signed_up', ['event_type'=>'Workshops!'])` returns `[]`.
      - `('advising_request_sent', ['request_type'=>'other','format'=>'virtual'])` returns `['format'=>'virtual']`.
      - `('inquiry_sent', ['interest'=>'a@b.c'])` returns `[]`.
      - `('job_saved', ['link'=>'x'])` returns `[]`.
      - `('nope', ['a'=>1])` returns `[]`.
    - `cic_analytics_cookie_id()`:
      - returns `'abc-1'` for the cookie `ph_phc_x_posthog` holding `rawurlencode('{"distinct_id":"abc-1"}')`.
      - returns `''` for a missing cookie, for `'not json'`, and for `{"distinct_id":"<script>"}`.
    - `cic_analytics_payload()`:
      - with role `visitor`, its properties include `$process_person_profile => false`; with role `student`, they don't.
      - `timestamp` is `gmdate('c',$ts)`.
      - `properties.role` is the role.
  - In `50-analytics.spec.js`, add a serial `Server events` describe that sets the key `phc_e2etest` before and empties it after (the existing `setKey`), and `phClear` before each test. Add three tests:
    - (a) **A signed-out inquiry with the cookie:** set the cookie `ph_phc_e2etest_posthog` to `encodeURIComponent(JSON.stringify({distinct_id:'e2e-anon-<uniq>'}))` on the site's domain, then send an inquiry through the page's form or `POST /wp-json/ci/v1/inquiry` with the same cookies, as the existing inquiry specs do. `phEvents` then returns exactly one event, with name `inquiry_sent`, `distinct_id` `e2e-anon-…`, `properties.role` `visitor` and `properties.interest`. Its JSON holds neither the sender's name, email address nor message text.
    - (b) **The same with no cookie:** the inquiry still succeeds, and there are no events.
    - (c) **PostHog unreachable** (`phDown(true)`): the inquiry returns its normal success. `phEvents` returns no events, and the recorded request has `ok: false`. After `phDown(false)`, the next `phEvents` returns the one event (a retry from the queue).
  - Also add a test that empties the key while an event waits: queue one (send an inquiry with the cookie, without flushing), set the key to `''`, and run the flush. No request is recorded.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new checks fail, because the functions are missing.
- [ ] **Step 3: Implement.**
  - Write the analytics.php functions exactly as Global Constraints say.
  - In `inc/contact.php`, store `wp_insert_post`'s result. Call `cic_analytics_capture( 'inquiry_sent', get_current_user_id(), [ 'interest' => $interest ] )` just before the 201, only when it is a post ID.
  - In `inc/advising.php`, call `cic_analytics_capture( 'advising_request_sent', get_current_user_id(), [ 'request_type' => <type>, 'format' => <format> ] )` in the `/advising/request` callback after a successful `cic_adv_create()`. Never call it in `cic_adv_create()` itself: rescheduling calls that too. Its e2e test is in Task 3.
  - In the mu-plugin's `pre_http_request` filter, answer the host `us.i.posthog.com` before the refusal:
    - Store `[ 'body' => json_decode( $args['body'], true ), 'ok' => ! get_option( 'ci_e2e_ph_down' ) ]` as `ci_e2e_ph_<i>`, with a counter, as the mailbox does (the GET_LOCK isn't needed; flushes run one at a time in tests).
    - Return a 200 `{"status":1}` when up, or a `WP_Error` when down.
  - Add the three `/ci-e2e/v1/posthog` routes, and add `cic_analytics_flush` to the cron route's `$allowed`.
  - Trap: the flush runs in the REST request the test makes, so `$_COOKIE` there is the test's. The distinct ID must be read in `cic_analytics_capture`, at the person's request, not at flush time.
- [ ] **Step 4: Run** `php dev/checks.php`, `php -l` on the changed files, and `vendor/bin/phpcs` on them. Expected: pass. The end-to-end spec runs in CI (no Docker here); `node --check tests/e2e/specs/50-analytics.spec.js tests/e2e/helpers.js`.
- [ ] **Step 5: Docs.**
  - Page entries and facts for the six new functions and the changed callbacks in contact.php and advising.php.
  - A paragraph in `docs/developing.md` (or the analytics section that phase 1 added) on server events, the queue and `cic_analytics_flush`.
  - The `tests/e2e/README.md` row for 50-analytics mentions server events.
  - The code note `analytics-id-erasure-not-built` stays.
- [ ] **Step 6: Commit** `feat(analytics): queue server events and send them from cron; inquiry_sent and advising_request_sent`.

### Task 2: `event_signed_up`, `review_session_booked`, `expo_registered`

**Model:** mid-tier, because each is one call at a point this plan names, following Task 1's pattern.

**Files:**
- Modify: careers-industry-core/inc/accounts/signups.php, careers-industry-core/inc/reviews/sessions.php, careers-industry-core/inc/expo/rest.php
- Test: tests/e2e/specs/50-analytics.spec.js

**Interfaces:**
- Consumes: `cic_analytics_capture( string $event, int $uid, array $props = [] ): bool`; e2e `phEvents`, `phClear`, `setKey`. Fixtures and helpers from the existing specs: 33/34 (Event sign-ups), 22 (Review Sessions, walk-ins), 24–31 (Expo attendees).
- Produces: nothing new.

- [ ] **Step 1: Failing check.** Add these tests to `Server events`:
  - (a) **A student signs up for an Event** (one with a type, as spec 34 makes it): one `event_signed_up`, with `distinct_id` the student's Analytics ID, `role` `student`, the type and `waitlisted: false`. Read the Analytics ID from the account page's `window.CIAnalytics.id`, or through an existing e2e user-meta route, whichever exists.
    - Signing up again: no new event.
    - Another student on a full Event: `waitlisted: true`.
  - (b) **A student books a Review Session:** one `review_session_booked` with `at_expo: false`.
    - A staff walk-in: none.
    - A booking at an Expo's Review Event: `review_session_booked` with `at_expo: true`, and no `expo_registered`.
  - (c) **A student registers as an Expo Attendee:** one `expo_registered` with only `role` (plus `$lib` and `$geoip_disable`).
    - A staff "Add an Expo Attendee": none.
  - Every event's JSON contains no user's email, display name or WordPress user ID: check `JSON.stringify(ev)` against those values.
- [ ] **Step 2: Run** `node --check tests/e2e/specs/50-analytics.spec.js`. The spec fails in CI until implemented (no Docker here).
- [ ] **Step 3: Implement** at the three points in Global Constraints' table.
  - `cic_signup_add()`: after the lock, `if ( ! empty( $res['mail'] ) && $key !== cic_test_event_key() )`. Guard with `function_exists` on `cic_test_event_key`.
  - `cic_rev_book()`: `if ( ! $staff )` after the action. Find the Expo through the Review Event row (`cic_rev_event( $r['event_id'] )`, its `uid`, then `cic_expo_review_expo_id( $uid )`).
  - The `/expo/attend` callback: after success only.
- [ ] **Step 4: Run** `php -l`, `vendor/bin/phpcs` on the changed files, and `php dev/checks.php`. Expected: pass.
- [ ] **Step 5: Docs.** Update the page entries and facts for `cic_signup_add`, `cic_rev_book` and the `/expo/attend` callback: what each now sends, and which paths don't.
- [ ] **Step 6: Commit** `feat(analytics): event_signed_up, review_session_booked and expo_registered`.

### Task 3: `account_created`, `job_saved`, and `advising_request_sent`'s test

**Model:** mid-tier, because these are calls at named points; the NetID guard is spelled out.

**Files:**
- Modify: careers-industry-core/inc/accounts/external.php, careers-industry-core/inc/accounts/signin.php, careers-industry-core/inc/accounts/rest.php
- Test: tests/e2e/specs/50-analytics.spec.js

**Interfaces:**
- Consumes: `cic_analytics_capture()`, `cic_analytics_role()`, `cic_umeta_arr()`; e2e helpers; the join flow from spec 04, saved jobs from spec 48, advising from spec 23.
- Produces: nothing new.

- [ ] **Step 1: Failing check.** Add these tests:
  - (a) **A partner joins through `POST /wp-json/ci/v1/auth/join`,** as spec 04 does, with a unique `Analytics e2e` email: one `account_created`. Its `role` is `pending`, `via` is `email` and `requested_role` is `partner`. Its `distinct_id` is a UUID, and the new user's `cic_analytics_id` meta is that UUID (read through an existing e2e route, or by signing in once approved, as spec 04 does).
    - Joining again with the same email: no new event.
    - Clean up the user as spec 04 does.
  - (b) **A student's saved list:**
    - Going from `[]` to three jobs: three `job_saved`.
    - Adding a fourth: one.
    - Removing one: none.
    - Posting the same list: none.
  - (c) **A signed-out advising request with the PostHog cookie:** one `advising_request_sent` with `role` `visitor`, `request_type` `advising`, and the `format` sent.
    - Moving it from the account screen (`/me/advising/move`, as spec 23 does), signed in: no new event.
- [ ] **Step 2: Run** `node --check tests/e2e/specs/50-analytics.spec.js`.
- [ ] **Step 3: Implement.**
  - `cic_ext_create()`: after `cic_log( 'account_created', … )`, call `cic_analytics_capture( 'account_created', $uid, [ 'via' => 'email', 'requested_role' => cic_analytics_role( (string) $d['role'] ) ] )`.
  - `signin.php`: in the `user_register` and `set_user_role` hooks, call `cic_analytics_capture( 'account_created', $uid, [ 'via' => 'netid' ] )` right after their `cic_log( 'account_created', … )`. Do it only in the branch that logs, which the existing `cic_ext_creating` and `cic_status` guards already keep to once per account. Also skip it when `is_admin()` or `get_current_user_id()` is non-zero and not `$uid`. Confirm by reading both hooks that no account reaches two `cic_log( 'account_created' )` calls; if one can, send from only one hook and record why in the report.
  - `/me/saved`: before `update_user_meta`, `$old = cic_umeta_arr( $uid, 'cic_saved' )`. For each key in `array_slice( array_values( array_diff( $keys, $old ) ), 0, 20 )`, call `cic_analytics_capture( 'job_saved', $uid )`.
- [ ] **Step 4: Run** `php -l`, `vendor/bin/phpcs` on the changed files, and `php dev/checks.php`. Expected: pass.
- [ ] **Step 5: Docs.** Update the entries and facts for `cic_ext_create`, the two signin.php hooks and the `/me/saved` callback.
- [ ] **Step 6: Commit** `feat(analytics): account_created and job_saved`.

### Task 4: Docs close-out and the full suite

Call the Skill tool with `living-docs`, then again at most 3 times, committing the files each run hands back before the next. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`. The full end-to-end suite can't run here (no Docker): say so, and let CI's `e2e (passed)` be the gate.
