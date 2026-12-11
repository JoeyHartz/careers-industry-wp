# PostHog analytics: progress

Brief: docs/superpowers/specs/2026-12-11-posthog-analytics-design.md

Read the whole log before planning a phase. Entries are oldest first. Each phase reads the last entry's "For the next phase" before anything else, and the code as built before trusting any plan written earlier.

## Phase 1: Settings and the browser

- Date: 2026-12-11
- Pull request: pending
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
