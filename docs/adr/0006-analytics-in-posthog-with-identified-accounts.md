# Analytics run in PostHog, with accounts identified and session replay on

We decided to send how people use the site to PostHog's US cloud: pageviews, autocaptured clicks and form submits, session replay with typed input masked, and named events the server sends when an action is confirmed (an account is created, someone signs up for an Event, a Review Session is booked, an Advising Request or Inquiry is sent, someone registers for the Expo, a job is saved). Signed-in accounts are identified by their Analytics ID and their role, never by name, email address, NetID or WordPress user ID. PostHog keeps a cookie in the visitor's browser. There is no consent banner and no opt-out; the privacy notice says what is collected, by whom, and for how long (events 1 year, recordings 30 days).

Because PostHog then holds data about identified people, an Erasure or Account Deletion also deletes the person from PostHog through its API, by Analytics ID. An Export does not include it. An Erasure also replaces the account's Analytics ID, so what the person does afterwards isn't linked to their erased history.

PostHog is never loaded for Administrators or in wp-admin, and autocapture and replay pause wherever one person sees another person's Personal Data (the account screen's Students tab, a Reviewer's "Booked with you" list, an Organization's Members on the Organization tab, the invitations a person sent on the Invite tab, the Expo's Attending students list): students shared those details with named people, not with a recording service. Query strings are stripped from everything sent, apart from `utm_*` tags, because some addresses hold private-link tokens.

The site sends nothing until a project key is entered in the plugin's Settings. The owner enters it only after the university approves the service.

## Considered Options

- **Anonymous visitors with role only, no cookie, no replay.** Rejected by the owner: it can't follow one account's path through a sign-up or booking, or show what went wrong on the page.
- **Consent banner before any cookie.** Rejected: new interface on every page for a site whose visitors are mostly signed-in students and partners; the privacy notice and the re-agreement step cover the change.
- **Identify accounts by email address or WordPress user ID.** Rejected: sends direct personal details off-site, or a guessable ID that lines up with other WordPress data.
- **A proxy on the site's own domain.** Not now: ad blockers will hide some visitors, which the server-side named events make up for. It can be added later.

## Consequences

- Data already sent to PostHog can't be taken back by changing this decision, apart from deleting it there; that is what makes this hard to reverse.
- The privacy notice changes, so at launch staff edit the Privacy page and ask everyone to agree again.
- Erasure depends on PostHog's API being reachable; a failed deletion is retried rather than dropped.
- Replay masks what people type but records what the page shows, such as a student's own profile on their account screen. Whether that is acceptable for student records under FERPA is part of the university's approval.
