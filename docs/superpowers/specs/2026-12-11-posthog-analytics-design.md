# PostHog analytics

Status: shaping
Progress log: docs/superpowers/specs/2026-12-11-posthog-analytics-progress.md

## Goal

Industry Relations can't see how people use the site today: which pages bring people in, where sign-ups and bookings stall, or which audiences use which features. This program sends that to PostHog (pageviews, autocapture, session replay and named events for the key actions), split by role and followable per account. It keeps the privacy notice, Erasure and Account Deletion true. Everything is built and merged switched off; it goes live only when the owner enters the project key after the university approves it.

## Design

The only new screen is an **Analytics** tab in the plugin's Settings hub (`cic_settings_hub()` in `careers-industry-core/inc/admin-menu.php`). It uses the same `cic_hub` tab and the form layout the other tabs use (for example Inquiries, Email), with no new components or styles. Visitors see no new interface: no banner and no control. The privacy notice changes in wording only (Decision 14).

The tab's fields, in order:

1. **Project API key**: text. Help: "From your PostHog project settings. Leave empty to turn analytics off: the site then loads nothing from PostHog."
2. **Project ID**: number. Help: "From your PostHog project settings. Used to delete a person's data from PostHog when you erase it here."
3. **Personal API key**: password field, write-only. Once saved, it shows "Saved" with a **Replace** button, never the value. Help: "A PostHog personal API key with permission to delete persons. Kept on the server and never sent to browsers."
4. A status line: "Analytics is off." / "Analytics is on. Recordings and events go to PostHog's US cloud." And, when the Project API key is set but the Personal API key isn't: "Erasure can't delete from PostHog until you add a personal API key."

Wording in wp-admin follows docs/voice.md. "staff" is fine there, because only staff read it.

## Decisions already made

1. **PostHog's US cloud, direct, with the standard browser library.** No proxy on the site's domain. Why: simplest setup. Ad blockers hiding some visitors is accepted, and the server-side events (Decision 8) make up for it.
2. **Full product analytics:** pageviews, autocapture of clicks and form submits, and session replay. Why: the owner wants funnels and to see what went wrong on a page.
3. **Replay masks every input.** Typed text never leaves the browser. Why: forms hold Personal Data. Replay still records what the page *shows*; that risk is accepted and named in ADR 0006.
4. **Signed-in accounts are identified by their Analytics ID plus their role.** `role` maps from `cic_user_kind()`: `student`, `faculty` and `alumni` as they are; `employer` and `community` both become `partner`; an account not yet approved is `pending`; a signed-out visitor's server event is `visitor`. Administrators send nothing (Decision 6). No name, email address, NetID or WordPress user ID is ever sent to PostHog, as an event property, a person property or in a URL. Why: lets PostHog follow one account's path without direct personal details off-site.
5. **The Analytics ID is a random value made the first time it is needed and stored on the account.** Why: not guessable, and the site can find it again to erase it.
6. **PostHog is never loaded for Administrators or in wp-admin, and autocapture and replay pause wherever one person sees another person's Personal Data.** Today that is the account screen's Students tab, a Reviewer's "Booked with you" list on their Portfolio reviews tab (`careers-industry/assets/js/account.js`), and the Expo's Attending students list shown to Exhibitors and alumni (`careers-industry/assets/js/sections/expo-live.js`). They pause while the screen or list is shown and start again when the person leaves it. Why: students shared those details with named people, not with a recording service.
7. **PostHog keeps its cookie in the browser (`persistence: cookie`).** There is no consent banner, no opt-out, and Global Privacy Control and Do Not Track are not honoured. Why: owner's choice, recorded in ADR 0006; the privacy notice says so.
8. **Named events are sent from the server, by PHP, when the site accepts the person's own submission:** `account_created`, `event_signed_up`, `review_session_booked`, `advising_request_sent`, `inquiry_sent`, `expo_registered`, `job_saved`. Waitlisted sign-ups count, with `waitlisted: true`. `expo_registered` means an Expo Attendee sign-up only, not an Exhibitor's Table Registration. A later staff confirmation sends no event. Each carries `role` and only non-personal context, such as the Event Type or a Pathway's slug. It never carries a name, email address, free text a person typed, or a record ID that leads to a person. Why: reliable counts that ad blockers can't hide.
9. **An Erasure or Account Deletion also deletes the person and their events and recordings from PostHog,** through PostHog's API, by Analytics ID. A deletion that fails is retried until it succeeds, and the outcome is written to the activity log. An Export does not include PostHog data. Why: keeps the promise that Erasure removes a person's Personal Data.
10. **Settings live on a new Analytics tab in the plugin's Settings hub; an empty Project API key means off.** With no key, no page loads anything from PostHog and the server sends nothing. Development and end-to-end sites stay silent. Why: one place for staff, safe by default.
11. **Launch waits for the university's written approval.** The code merges switched off; the owner enters the key after approval. Why: identified accounts and replay on a student site need the privacy office's or IT's sign-off, including on FERPA.
12. **Retention in PostHog: events 1 year, recordings 30 days.** These are set in the PostHog project and stated in the privacy notice. Why: matches the owner's plan; the notice must match the project.
13. **Launch steps for the owner** (not code): create the PostHog project in the US region, set the retention in Decision 12, enter the keys, edit the live Privacy page to the new wording (the plugin's generated page doesn't update itself on existing sites), then Accounts › Settings › **Ask everyone to agree again**.
14. **New privacy notice wording**, in `cic_policy_privacy_html()` (`careers-industry-core/inc/accounts/policies.php`), word for word:
    - Intro, first sentence after the unit's name: "This notice explains what we collect when you visit this site or have an account on it, who can see it, how long we keep it and the choices you have." (replaces "…when you have an account on this site…")
    - What we collect, a new first row: **Everyone who visits** | "The pages you visit, what you click, the forms you send, your browser and device, and roughly where you are from your IP address. This is recorded by PostHog (see Services we use)."
    - Services we use, a new last bullet: "PostHog, an analytics service, records how people use the site so we can make it better: pages visited, clicks, forms sent and recordings of what happens on the page. What you type is hidden in recordings. If you’re signed in, PostHog gets a random ID for your account and your role, such as student or partner, but never your name, email address or NetID. PostHog stores this in the United States (<a href="https://posthog.com/privacy">PostHog privacy policy</a>)."
    - Cookies, replacing the paragraph: "The site uses cookies to keep you signed in, to remember settings such as dark mode, and to count visits for PostHog. It doesn’t use advertising cookies."
    - How long we keep it, a new last row: **Analytics in PostHog** | "Events for 1 year, recordings for 30 days"
    - Your choices, replacing the delete bullet: "You can delete your account from your profile. This also deletes what PostHog holds about your account. A partner’s organization submissions stay with the organization."

15. **Everything sent to PostHog loses its query string, except `utm_*` tags:** page addresses, referrers, and the addresses of clicked links. Why: several addresses hold private-link tokens (Reviewer and survey links, the Expo Survey's `sig`, Portfolio PDF `token`) or a student's ID (`?student=`).
16. **An Erasure replaces the account's Analytics ID.** The old ID is queued for deletion in PostHog and cleared from the account. The next visit makes a new one and resets PostHog in the browser. Why: what the person does afterwards can't be linked to their erased history, and a delete retry can't remove newer data.

## Builder's calls

1. How the browser library is loaded (PostHog's snippet, or the library served from the plugin's assets), as long as nothing loads when Decision 10 or 6 says off, and `17-scripts` still passes.
2. How pageviews are counted on the hash-routed account screen (`careers-industry/assets/js/account.js`), as long as the Students tab (`#students`) is never captured or recorded.
3. How the server sends events (a non-blocking `wp_remote_post`, or the mail queue's cron pattern), as long as a slow or failing PostHog never slows or breaks the request a person made.
4. The distinct ID for a named event from a signed-out visitor: PostHog's own cookie ID when present; otherwise the event is skipped. Never invent an ID from personal details.
5. The retry mechanism for a failed PostHog deletion (WP-Cron with backoff), as long as a pending deletion survives a failed request and is visible to staff in the activity log.
6. Where the Analytics ID is stored (user meta is the obvious place), and its exact format.
7. Which PostHog delete endpoint is used, and the API key scope it needs. Verify against PostHog's current API docs: it must delete the person's events and recordings, not only the person. When the scope differs from "permission to delete persons", correct field 3's help text to name it (the owner reviews that wording in the pull request).

## Anti-goals

1. No consent banner, opt-out control or Do Not Track handling (Decision 7).
2. No PostHog in wp-admin or for Administrators, and no autocapture or replay on the screens in Decision 6.
3. No names, email addresses, NetIDs, WordPress user IDs, typed text or query strings beyond `utm_*` in any event sent to PostHog (Decisions 4, 8, 15). Replay may show what the page shows (Decision 3).
4. No feature flags, experiments, surveys or heatmap tooling from PostHog in this program.
5. No proxy route on the site's domain (Decision 1).
6. No PostHog data in an Export (Decision 9).
7. Not switched on: no phase enters a key or changes a live site (Decision 11).

## How to work

Each phase is one session and one pull request. In order:

1. **Plan.** Call the Skill tool with `plan` for the phase. The plan names this brief as its Spec, copies Global constraints word for word, and reads the progress log's "For the next phase" first.
2. **Build.** Call the Skill tool with `build` with the plan. Subagents write the code; the session coordinates, reviews and verifies.
3. **Finish.** Write the progress log entry; build calls ship, which opens the pull request, watches the checks and merges; end with build's status line, alone on the last line.

Sizing: one task is one reviewable change (a data change, a route, a screen, an email). Each task lists the exact names, keys, routes and wording it creates, starts with a failing check, and updates the docs for what it changed.

If a session runs long: past about 70% of the context before the final review, finish the task in progress, write the progress log entry, and build hands the branch to ship, which opens the pull request as a draft, so the next session can resume.

Kickoff line for each phase: "Plan and build phase N of docs/superpowers/specs/2026-12-11-posthog-analytics-design.md."

## Domain words

| Word | Meaning | Changes to existing entries |
| --- | --- | --- |
| **Analytics ID** | A random ID the site gives each account, and the only thing that tells PostHog which account did something. Never a name, email address, NetID or WordPress user ID. Not part of an Export; an Erasure or Account Deletion also deletes it from PostHog, and an Erasure gives the account a new one. | New. Saved in CONTEXT.md; decision in docs/adr/0006. |

## Phases

1. **Settings and the browser library.** The Analytics tab (Design). With a Project API key set, every front-end page loads PostHog for visitors and non-Administrator accounts, configured for the US cloud, cookie persistence, autocapture, and replay with every input masked. Signed-in accounts are identified by Analytics ID (made on first need, Decision 5) with a `role` person property. Nothing loads with no key, for Administrators, or in wp-admin. Autocapture and replay pause on the screens in Decision 6. Query strings are stripped as in Decision 15.
   - Done when: an end-to-end spec shows that with no key no page requests anything from PostHog. With a test key (requests to PostHog intercepted in the test), a signed-out page sends event requests with no Analytics ID. A student's account screen sends event requests (not replay snapshots) holding the Analytics ID and `role` and no name, email address, NetID, WordPress user ID or query string beyond `utm_*`. An Administrator's pages and wp-admin send none. Opening the Students tab as a partner, the "Booked with you" list as a Reviewer and the Attending students list as an Exhibitor each stops recording. `php dev/checks.php` covers the pure rules (who gets PostHog, the Analytics ID format).
2. **Named events from the server.** The seven events in Decision 8, sent from the places where each action is confirmed, with `role` and only non-personal context. They are sent only when a key is set, never block or fail the person's request, and fall back as in Builder's call 4.
   - Done when: an end-to-end spec with a test key and an intercepted PostHog endpoint (a test mu-plugin may capture outgoing requests) shows each of the seven actions sending exactly one event with the expected name, distinct ID and properties, and no personal details. A request with PostHog unreachable still succeeds for the person.
3. **Erasure, Account Deletion and the privacy notice.** The PostHog deletion on Erasure and Account Deletion (Decision 9), with retry and activity log entries, using the Personal API key and Project ID. The privacy notice wording in Decision 14. The Settings tab's warning when the Personal API key is missing. The docs and README note the launch steps in Decision 13.
   - Done when: an end-to-end spec shows an Erasure and an Account Deletion each calling PostHog's delete endpoint (intercepted) for the account's Analytics ID, and the account then has a new Analytics ID (Decision 16). A failed call is retried by the next cron run and logged, and with no key nothing is called. `16-privacy` passes with the new notice, which matches Decision 14 word for word.

## Global constraints

1. With the Project API key empty, the site makes no request to PostHog, from the browser or the server.
2. No event sent to PostHog holds a name, email address, NetID, WordPress user ID, typed text, or a record ID that leads to a person, or a query string beyond `utm_*`; accounts are known only by Analytics ID and role.
3. PostHog is never loaded for Administrators or in wp-admin, and autocapture and replay pause on every screen in Decision 6.
4. Replay masks every input.
5. A slow, failing or unreachable PostHog never slows, breaks or changes the outcome of anything a person does on the site.
6. The Personal API key is never sent to a browser, printed on a screen, written to a log or included in an Export.
7. Every new string a visitor reads follows docs/voice.md; the privacy notice wording is Decision 14, word for word.
8. Every code change updates the docs in the same pull request (AGENTS.md, "Every code change updates the docs").
