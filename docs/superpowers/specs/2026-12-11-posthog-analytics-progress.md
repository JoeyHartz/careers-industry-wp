# PostHog analytics: progress

Brief: docs/superpowers/specs/2026-12-11-posthog-analytics-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: Settings and the browser

- Date: 2026-12-11
- Pull request: #88
- Status: DONE

### Shipped

- Staff with the Settings screen see an Analytics tab after Email. It shows whether analytics is on and whether Erasure can delete from PostHog. It takes the project API key (one that doesn't start with phc_ is refused and not saved) and the Project ID. An empty key turns analytics off, and the site then loads nothing from PostHog.
- With a key saved, every front-end page loads PostHog from its US cloud for visitors who are signed out and for signed-in people who aren't Administrators. It records page views, clicks and session replays with every input masked.
- A signed-in person is identified only by their Analytics ID (a random ID kept on their account) and their role. Signing out resets the browser.
- Event and replay page addresses keep only `utm_*` query parameters and plain tab names after `#`. Clicks send no element text or attributes.
- Recording and click capture pause wherever a person sees someone else's Personal Data. These screens are marked `data-ci-private` and `ph-no-capture`:
  - the Students tab
  - the Reviewer's Booked reviews, on the account screen and on a Review Event's page
  - the Expo's Attending students list
- Replay never records network traffic, console output, heatmaps or web vitals, even when PostHog's project settings turn them on.
- The Personal API key is read from `CI_POSTHOG_PERSONAL_KEY` in wp-config.php. It is never sent to a browser or printed. The setup steps are in careers-industry-core/README.md.

### Rulings

- Ruling: the hub's own "Saved." notice stands for the brief's "Settings saved." — cic_hub() prints "Saved." on every Settings tab — cost if wrong: one word on one notice
- Ruling: the PostHog setup steps go in careers-industry-core/README.md beside the Turnstile setup — cost if wrong: steps in a less expected file
- Ruling: a rejected key must not also show "Saved." — cost if wrong: none; a small change in cic_hub()
- Ruling: the spec file is 50-analytics.spec.js — relationships phase 10 took 49 — cost if wrong: none
- Ruling: replay can still show link addresses with query strings on pages that aren't marked private — Decision 3 accepts that replay records what the page shows; events are cleaned — cost if wrong: a private-link token visible in a recording; the owner's staging check should look for it
- Ruling: the Features table in .claude/project.md gets no Analytics row in this phase — config edits go through setup-project — cost if wrong: verify won't pick 50-analytics by feature until it's added
- Ruling: autocapture sends no element attributes and no element text (mask_all_element_attributes, mask_all_text) — real posthog-js sends every attribute (Application and booking IDs), and clicked text can hold a name — cost if wrong: PostHog actions must use CSS selectors and page URLs, not button labels
- Ruling: the cleaner also cleans the page address in replay's Meta snapshot when the payload is plain JSON — cost if wrong: if the library compresses snapshots the address passes unchanged; the owner's staging check covers it
- Ruling: heatmaps, web vitals, network payload capture and console-log capture are off in code — each can be turned on from PostHog's project settings and carries uncleaned addresses or other people's data — cost if wrong: none wanted
- Ruling: the Reviewer's Booked reviews on a Review Event's page is marked private too — Decision 6's rule covers it; the plan's list of three missed it — cost if wrong: none
- Ruling: the Project ID field is empty, not "0", when none is saved (a Nice review finding, fixed with the Should one) — cost if wrong: none

### Parked or left over

- The privacy notice doesn't mention PostHog yet (code note privacy-notice-omits-posthog). Phase 3 updates it. Don't enter a project API key on the live site before then.
- Erasure doesn't delete from PostHog yet (code note analytics-id-erasure-not-built). That's phase 3.
- Owner: run a staging check with a real PostHog project before entering the key. Confirm that events carry the Analytics ID and role, and no names. Confirm that a private screen's replay is paused. Look for query strings in replay page addresses, including compressed snapshots.
- Owner: add an Analytics row to the Features table in .claude/project.md (setup-project) so verify picks 50-analytics.
- tests/e2e/README.md has no rows for specs 47–49 (from earlier work).

### For the next phase

- `careers-industry-core/inc/analytics.php` holds the helpers to reuse: cic_analytics_opts(), cic_analytics_on(), cic_analytics_personal_ready(), cic_analytics_role() and cic_analytics_id().
- cic_analytics_id() creates the ID on first use. Phase 3's Erasure must delete that user meta so a new ID is made.
- Server events (phase 2) must pass the same `role` values and the Analytics ID as distinct_id. Use the same host, https://us.i.posthog.com.
- 50-analytics replaces posthog-js with a fake that records calls (`window.__ph`). Extend it rather than calling the real cloud.

## Phase 2: Named events from the server

- Date: 2026-12-12
- Pull request: pending
- Status: DONE

### Shipped

- With a project API key saved, the site now sends seven named events to PostHog from the server when it accepts a person's own submission:
  - `account_created`
  - `event_signed_up`, with `waitlisted` set for a waitlisted sign-up
  - `review_session_booked`
  - `advising_request_sent`
  - `inquiry_sent`
  - `expo_registered`, for the Expo Attendee form only
  - `job_saved`
- Each event carries `role` and only allow-listed, non-personal context: the Event Type, whether a Review Session is at the Expo, the advising request's type and format, the inquiry's staff-defined topic, and an account's requested role and how it was made.
- Signed-in accounts are known by their Analytics ID. A signed-out visitor's event uses PostHog's own cookie ID with role `visitor`, and is skipped when there is no cookie. Administrators, staff acting as someone, staff walk-ins, staff-added Attendees, moves and honeypot replies send nothing.
- Events are queued in the database (one option per event, `cic_analytics_q_<uuid>`). The `cic_analytics_flush` cron sends them to `https://us.i.posthog.com/batch/`:
  - It sends at most 500 a run, one flush at a time.
  - A failed send is retried in 5 minutes, and events older than a day are dropped.
  - A person's request never waits on PostHog.
  - With the key emptied, the queue is deleted unsent.
- `50-analytics` tests all seven events against a PostHog stand-in in the e2e mu-plugin (`/ci-e2e/v1/posthog`), including PostHog being unreachable. `dev/checks.php` covers the allow-list, the cookie reading, the payload and the flush.

### Rulings

- Ruling: server events are queued (one non-autoloaded option per event) and sent by the single cron event `cic_analytics_flush`, never inside the person's request — a non-blocking `wp_remote_post` can still wait on DNS and connect — cost if wrong: events reach PostHog as late as the next WP-Cron run
- Ruling: a failed send is kept and retried 5 minutes later; events older than 24 hours are dropped unsent — cost if wrong: a day-long outage loses that day's server events
- Ruling: the batch endpoint `https://us.i.posthog.com/batch/` with `api_key` in the body — cost if wrong: none
- Ruling: a signed-out visitor's distinct ID is the `distinct_id` in PostHog's cookie `ph_<project key>_posthog`; no cookie, no event; the event sets `$process_person_profile: false` — cost if wrong: a visitor's server event isn't joined to a person, as in the browser
- Ruling: the cookie is read as JSON first, and `rawurldecode` is only a fallback — PHP has already decoded `$_COOKIE`, and a `%22` in the stored landing URL broke the plan's order — cost if wrong: none
- Ruling: server events set `$geoip_disable: true` — cost if wrong: server events have no location
- Ruling: `account_created` uses the new account's Analytics ID and role `pending`, with `via` (email or netid) and `requested_role` (partner or alumni) — cost if wrong: none
- Ruling: the NetID path keeps `account_created` in both sign-in hooks behind `cic_netid_analytics()`'s once-per-request guard — `wp_insert_user` sets the role before `user_register`, so both hooks run for one account — cost if wrong: a NetID double count, visible only on the live site (the test site has no Shibboleth)
- Ruling: `job_saved` is one event per newly saved job, at most 20 per request, including jobs saved signed out and synced at first sign-in — the route replaces the whole list — cost if wrong: a first sign-in with many saved jobs counts at most 20 at once; two tabs can count one job twice
- Ruling: `job_saved` and `expo_registered` carry only `role` — cost if wrong: funnels can't split saves by source
- Ruling: `event_type` is the Event's `cic_ev_type` slug — cost if wrong: none
- Ruling: `inquiry_sent`'s `interest` is the staff-defined topic (or `Other`), never visitor text — cost if wrong: a staff topic holding a name would be sent; the check refuses `@` and long digit runs
- Ruling: an Administrator acting as an account sends nothing — cost if wrong: none
- Ruling: an alum's first Pitch, which also makes them an Expo Attendee, sends no `expo_registered` — the brief counts the Attendee sign-up form — cost if wrong: alumni Expo registrations undercounted
- Ruling: a flush that times out on a slow PostHog resends the batch; PostHog dedupes by `uuid` — cost if wrong: brief double counts
- Ruling: `phEvents` returns only events from requests that went through, and `DELETE /ci-e2e/v1/posthog` also clears the queue — cost if wrong: none; test infrastructure
- Ruling: `cic_analytics_flush` is cleared on deactivation and uninstall — cost if wrong: none
- Ruling: the end-to-end spec couldn't run in this session (no Docker); CI's `e2e (passed)` is the gate — cost if wrong: a failing spec is found in CI

### Parked or left over

- Phase 3's Erasure must also delete the person's queued `cic_analytics_q_*` events (they carry the old Analytics ID), or the next flush recreates data in PostHog after the deletion.
- The NetID `account_created` path and its once-per-request guard aren't covered by any test (no Shibboleth on the test site). The owner's staging check should sign in once with a new NetID and confirm one event.
- The owner's staging check (from phase 1) should also confirm server events arrive in the project with role and no names.
- The advising test leaves the signed-out visitor's request open on the test site (no cleanup route).
- The privacy notice still doesn't mention PostHog (code note privacy-notice-omits-posthog). Don't enter a key on the live site before phase 3.

### For the next phase

- `cic_analytics_id()` makes the ID on first use. Server events now create it too (`account_created`, any signed-in event).
- Erasure: delete the user meta `cic_analytics_id`, and delete queued options whose payload `distinct_id` is the old ID (`cic_analytics_q_%`, payload in `option_value`), before calling PostHog's delete.
- The flush pattern (one lock, `cic_lock( 'analytics_flush', 0 )`, a retry in 5 minutes, at most 500 a run) suits the deletion retry too. The e2e stand-in answers every `us.i.posthog.com` request and records the bodies, so extend `ci_e2e` for the delete endpoint rather than adding another.
- The event list lives in `cic_analytics_events()`. Add any new event there only.
