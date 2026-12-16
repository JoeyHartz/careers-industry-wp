# Coming Soon mode

Status: approved
Progress log: docs/superpowers/specs/2026-12-16-coming-soon-mode-progress.md

## Goal

Industry Relations wants to run a pilot of the site with a small group before anyone else can see it. With Coming Soon mode on, people in the pilot (Approved accounts, plus anyone who can edit pages) sign in and use the whole site, starting from the home page. Everyone else sees one coming-soon page and nothing of the site's content or data. An Administrator opens the site to everyone with one setting when the pilot ends.

## Approaches

- Core plugin: a new `careers-industry-core/inc/coming-soon.php` with a page gate (`template_redirect`), a REST gate with a short allowlist, WordPress's own feeds, sitemap and oEmbed closed, and a setting in Accounts settings. Trade-off: each of the site's REST routes (106 `register_rest_route` calls today) needs an open or closed decision.
- Off-the-shelf coming-soon plugin: quickest to install. Trade-off: it can't tell an Approved account from a Pending one, usually leaves REST open, and doesn't know the site's one-person email links or snapshot capture. It fails Decisions 1, 3 and 5.
- In front of WordPress (host password or Cloudflare Access): the strongest lock. Trade-off: pilot users sign in twice, it gets in the way of Illinois Login's redirects, and it can't be switched from wp-admin.
- Picked: Core plugin, in two phases (pages, then data), both merged before the pilot release. It's the only approach that knows Approved accounts, the email links and snapshots.

## Already built or rejected

- Already built: **Accounts "On for everyone"** (`cic_acct_opts()['live']`, `careers-industry-core/inc/accounts/admin.php:990`). When it's off, visitors don't see Sign in, the account page or event sign-up buttons, but every page stays public. The owner decided Coming Soon mode is a separate setting beside it, and that "On for everyone" keeps its meaning.
- Already built: **Invitation-only partner and alumni sign-up** ("Open to anyone" off, `accounts/admin.php:991`). The owner decided to keep using it to choose who joins the pilot. Coming Soon mode doesn't change it.
- Already built: **Account approval** (`cic_user_status()`, `accounts/core.php:276`). The owner decided that "in the pilot" means an Approved account. No separate pilot list.

## Design

none: one new server-drawn page in the site's existing look (logo, colors, type from `docs/design.md`), with no new components. The owner declined a mockup and will review the page in the pull request preview.

The page is a single centered card: the site's logo, the heading, the body line or lines, one button, and the contact line, at every width from 320px. It meets WCAG 2.2 AA like every other page (contrast, focus, one `h1`, `lang="en"`, the button reachable by keyboard).

## Decisions already made

1. **Who gets in.** With Coming Soon mode on, the site is open to an account whose `cic_user_status()` is `approved` (Administrators included) and to anyone with `edit_posts` (Editors, whose status reads as pending in the code). Everyone else sees the coming-soon page: signed-out visitors, and signed-in accounts that are Pending, Declined, Unverified, Suspended or Removed. One exception: a signed-in account that isn't let in can still open its own account page (`cic_account_url()`) and what that page saves. A new NetID account picks its role, major and year there (`renderSetup`, `careers-industry/assets/js/account.js:126`, saved through `/me`, `careers-industry-core/inc/accounts/rest.php`), and Declined, Suspended and Removed accounts see their own screens there.
2. **A full page, not a popup.** The server draws the coming-soon page in place of the requested page. The page's content and snapshot never reach the response. Status 503 is not used. The response is 200 with `X-Robots-Tag: noindex, nofollow`, a `<meta name="robots" content="noindex">` and `Cache-Control: no-store`, so a cache never serves a gated page to a pilot user or a real page to a visitor.
3. **Pages and data are both gated.** Signed-out REST requests are refused (401) except the routes that sign-in, sign-up, snapshot capture and the one-person email links need. WordPress's own `wp/v2` content routes, RSS and Atom feeds, `wp-sitemap.xml` and oEmbed are closed to visitors too. A signed-in account that isn't let in (Decision 1) is refused the same way, except the routes its own sign-in, two-step verification, sign-out and account page (`/me` and what `account.js` calls for a Pending account) need.
4. **A setting, off by default.** "Coming soon" is a checkbox in the Accounts settings, next to "Accounts: On for everyone". Only an Administrator changes it. It's off on a new install and after an update, so turning it on is a deliberate step.
5. **What stays open to everyone.** The Sign In page, the Create an Account page (still invitation-only while "Open to anyone" is off), the Privacy and Terms pages (`cic_policy_url()`), `wp-login.php` (including `?action=shibboleth` for Illinois Login), `wp-admin` and `admin-ajax.php` / `admin-post.php` (WordPress already guards them), cron, and snapshot capture requests (`ci_snapshot_request()` true). It also covers every signed one-person link in emails:
   - email confirmation (`?cic_verify=`, `accounts/external.php`), personal email confirmation (`?cic_pemail=`, `accounts/convert.php:347`) and work email confirmation (`?cic_empmail=`, `accounts/orgs.php:505`)
   - two-step reset (`?cic_2fa_reset=`), and invitation and password links on the Sign In and Create an Account pages
   - advising confirm, decline and cancel (`?cic_adv=&r=&s=`, `advising.php:1470`)
   - Reviewer links (`?r=&t=`) and a Reviewer without an account opening a student's portfolio (`?cic_file=…&rs=&rv=`, `accounts/files.php:231`, `reviews/sessions.php:476`)
   - Session Survey links (`?survey=&w=&t=`, on Review Event and Event pages) and Expo survey links (`?survey=&sig=`, on the Expo page)
   - Expo Representative (`?rep=&t=`), Panelist invitation (`?panel=&sig=`) and Expo opt-out (`?optout=&sig=`) links (`expo/reps.php:176`, `sections/expo-live.js`)

   A link opens its page only when its token checks out. Several pages check the token today only in the REST call they make after loading (`reviews/rest.php:67`, `reviews/survey.php:452`, `expo/rest.php:516`), so the gate runs those same checks itself (`cic_rev_token_ok`, `cic_rev_survey_ok`, `cic_expo_survey_find` and their siblings), and Phase 2 keeps those REST routes open. An unsigned or bad link gets the coming-soon page, never the page behind it.
   Also open: the Site calendar subscription (`/site-calendar.ics`, answered on `parse_request` in `events/calendar.php`), because calendar apps send no sign-in and it lists only Published Events; and staff's task feed (`relationships/task-feed.php`), which is signed. Closed to signed-out visitors: single-Event `?ics=1` downloads, and the public Reviewer sign-up on a Review Event's page (`/reviews/{id}/reviewers`). Outside Reviewers are invited as accounts during the pilot; links already sent still work.
6. **Where sign-in lands.** While Coming Soon mode is on, signing in (NetID or email and password) returns to the page the person was trying to open, or to the home page when they started from the coming-soon page. When it's off, sign-in keeps today's behavior (the account page). Administrators keep WordPress's default. A signed-in account that isn't let in (Decision 1) always lands on its account page, so a new NetID account goes straight to setting up.
7. **No analytics on the coming-soon page.** It loads no site scripts and sends nothing to PostHog (ADR 0006 covers identified accounts).
8. **The words, as written.** See Phase 1. "Coming Soon mode" is the term (CONTEXT.md). "Pilot" is an ordinary word.

## Builder's calls

1. How the gate tells which REST route is which: an allowlist by route and method in one place, as long as every route not on it is closed while the mode is on, and a test proves a new route starts closed.
2. How the coming-soon page is drawn: a PHP template in the plugin or theme, as long as it uses the theme's stylesheet and logo, loads no `site.js`, and passes 07-accessibility's checks.
3. Whether the Sign In page reads Coming Soon mode to change its `to=` default, or `login_redirect` does it, as long as Decision 6 holds for NetID and for email and password sign-in.
4. The spec number for the new end-to-end tests (next free number: 56).
5. Hook priorities, as long as the gate runs before every handler that sends content: old Event addresses redirect at `template_redirect` priority 1 (`events/routes.php`) and `?ics=1` at priority 2 (`events/calendar.php:339`).

## Notes from the builder check

Facts the code settles, for the plan:
1. Accounts settings are saved through `options.php` by people with `manage_options` (`admin-menu.php:113`). The sanitize callback rebuilds the whole `cic_acct` array (`accounts/admin.php:95-108`), so `soon` must be added there or it's dropped.
2. Email-and-password sign-in never reaches `login_redirect`: `signinTo()` in `account.js:69-71` sends people to the account page when there's no `to=`. Decision 6 needs that default changed too (from front data such as `CI.acct`), not only the filter.
3. `signinBack()` in `site.js:257-264` strips only `r`, `t`, `survey` and `w`. The coming-soon page's `to=` must also strip `sig`, `rep`, `panel`, `optout`, `rs`, `rv`, `s` and every `cic_*` parameter (Global constraint 4).
4. Sign In and Create an Account get their data inline from `ci_front_data` (`careers-industry/inc/setup.php:231`) and call `/auth/*`. Turnstile has no REST route of its own.
5. Snapshot capture is run by Editors, who already pass the gate, but the capture renders as a signed-out visitor (`snapshot.php`), so keep the `ci_snapshot_request()` exemption.

## Anti-goals

1. No separate pilot list, pilot role or per-account pilot flag.
2. No popup, banner or countdown over the real site.
3. No change to who can sign up or to account approval.
4. No change to "Accounts: On for everyone" or what it hides.
5. No analytics, email capture or "notify me" form on the coming-soon page.
6. No gate in front of WordPress (host password, Cloudflare Access).
7. The Learn site (docs/site, published to Cloudflare Pages) stays as it is. It documents the code, not the site's content.

## How to work

Each phase is one session and one pull request. In order:

1. **Plan.** Call the Skill tool with `plan` for the phase. The plan names this brief as its Spec, copies Global constraints word for word, and reads the progress log's "For the next phase" first.
2. **Build.** Call the Skill tool with `build` with the plan. Subagents write the code; the session coordinates, reviews and verifies.
3. **Finish.** Write the progress log entry; build calls ship, which opens the pull request, watches the checks and merges; end with build's status line, alone on the last line.

Sizing: one task is one reviewable change (a data change, a route, a screen, an email). Each task lists the exact names, keys, routes and wording it creates, starts with a failing check, and updates the docs for what it changed.

If a session runs long: past about 70% of the context before the final review, finish the task in progress, bring the progress log entry up to date (build already writes it after each task), and build hands the branch to ship, which opens the pull request as a draft, so the next session can resume.

Don't publish a release (change VERSION) between Phase 1 and Phase 2: with only Phase 1 the site's data is still open to anyone who knows its addresses.

## Domain words

| Word | Meaning | Changes to existing entries |
| --- | --- | --- |
| **Coming Soon mode** | A setting an Administrator turns on and off in the Accounts settings. While it's on, everyone but Approved accounts, Administrators and Editors sees only the coming-soon page, and signed-out visitors get none of the site's data. | New |

## Phases

In order; each builds on the ones before.

1. **The page gate, the setting and the coming-soon page.** A new `careers-industry-core/inc/coming-soon.php`, loaded with the other plugin files:
   - The setting `cic_acct['soon']` (0 by default) in the Accounts settings form, the row after "Accounts":
     - Row label: `Coming soon`
     - Checkbox label: `On`
     - Description: `On: only Approved accounts, Administrators and Editors can use the site. Everyone else sees a coming-soon page with a link to sign in. Turn it off to open the site to everyone.`
   - A helper `cic_soon_on()` and a helper `cic_soon_lets_in( $user )` (Decision 1). Put both in pure functions `dev/checks.php` can test.
   - A `template_redirect` gate (Decisions 2 and 5) that draws the coming-soon page for anyone not let in. It exempts the open pages, `wp-login.php`, admin, cron, snapshot capture and the one-person email links.
   - The coming-soon page. Its words, as written, follow docs/voice.md. The email is the one the sent emails use for Industry Relations (`{ir_email}`: `cic_adv_opts()['notify']`, falling back to the site's admin email, as in `accounts/external.php:599`).
     - Title (browser tab): `Coming soon · Careers & Industry`
     - Signed out:
       - Heading (h1): `The new Careers & Industry site is coming soon`
       - Body: `Industry Relations & Careers is testing the site with a small group first. If you're part of the pilot, sign in to continue.`
       - Button: `Sign in` (links to the Sign In page with `to=` the requested address, or no `to=` on the home page)
       - Contact line: `Questions? Email Industry Relations at {ir_email}.` (the address as a `mailto:` link)
     - Signed in but not let in:
       - Heading (h1): `The new Careers & Industry site is coming soon`
       - Body: `Your account is waiting for approval. Once Industry Relations approves it, you can use the site.`
       - Button: `Sign out` (`wp_logout_url( home_url( '/' ) )`)
       - Contact line: as above
   - Sign-in landing while the mode is on (Decision 6).
   - New end-to-end spec: mode off changes nothing; mode on, a signed-out visitor gets the coming-soon page (with noindex and no-store) on the home page, an Event page and a Job page; Sign In, Create an Account, Privacy and Terms still open; a Pending account sees the waiting text everywhere but its own account page, where a new NetID account can finish setting up; an Approved student and an Editor reach the home page after sign-in; a valid Reviewer link and an Expo survey link open and a bad one doesn't; the Reviewer sign-up page on a Review Event shows the coming-soon page.
   - Docs (AGENTS.md): entries and facts for the new file, the Accounts settings entry, `docs/developing/` notes for the feature, and `npm run agents`.
   - Done when: with Coming Soon mode on in the end-to-end site, a signed-out browser sees the coming-soon page at `/` and `/events/`; signing in as an Approved student from it lands on the home page with the full site; a Pending account sees "Your account is waiting for approval."; with the mode off, 01-public passes unchanged; the required checks pass.
2. **The data gate.** A REST gate (`rest_authentication_errors` or `rest_pre_dispatch`) that, while the mode is on, refuses requests from anyone not let in with 401 `cic_coming_soon` and the message `This site isn't open yet.`. The exceptions are the allowlisted routes: auth and sign-up (`/auth/*`, invitations, password and two-step links), snapshot capture, a not-let-in account's own `/me` routes (Decision 3), and the routes the one-person email links use (Decision 5: Reviewer, portfolio file, Session Survey, Expo survey, `expo/rep`, `expo/panel`, `expo/optout`, advising). Also closes `wp/v2` content routes, feeds (`do_feed_*`), `wp-sitemap.xml`, oEmbed discovery and `/oembed/1.0/embed` for signed-out visitors. The Site calendar and the task feed stay open (Decision 5). The plan starts with an inventory table of every `register_rest_route` in the plugin and theme, each marked open or closed with a reason, and the table goes in the feature's `docs/developing/` notes. Write the table into the progress log as soon as it's done, so a second session can pick it up if this phase runs long.
   - Done when: with the mode on, a signed-out `curl` to `/wp-json/ci/v1/events`, `/wp-json/wp/v2/pages`, `/feed/`, `/wp-sitemap.xml` and an Event's `.ics` gets 401 or the coming-soon page and none of the content, while `/site-calendar.ics` still answers. Partner sign-in with two-step verification, NetID sign-in, an invitation sign-up, a Reviewer link and a Session Survey link all still work end to end. An Approved student's pages load their data. A test fails when a new route is added without an allowlist decision. The required checks pass.

## Global constraints

1. With Coming Soon mode off, the site behaves exactly as before this program: no change to any existing end-to-end spec's result.
2. Every string a visitor reads follows docs/voice.md. Phase 1's words are used as written.
3. No gated content, snapshot or data in any response to someone not let in, including through caches (`Cache-Control: no-store` on gated responses).
4. A one-person email link opens only after its token checks out. The gate never weakens a token check or carries a token through a redirect (audit S21).
5. Every code change updates the docs in the same pull request (AGENTS.md).
6. Tests are never weakened to pass. A spec that assumes public pages turns Coming Soon mode off in its setup, not by changing what it checks.
