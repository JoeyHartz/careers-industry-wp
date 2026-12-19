# Site tour: a guided walk through the site for each role

Status: approved by the owner on 2026-12-19
Progress log: docs/superpowers/specs/2026-12-18-site-tour-progress.md

## Goal

New students, faculty, partners and alumni land on their account page once Approved and have to find out on their own where jobs, events, advising, the guides and their own account tabs are. Afterwards, the first time an Approved account opens its Overview, it is offered a Site tour: a short walk, stop by stop across the pages and tabs that person can use, written for their role. They can take it again any time from Overview or the header's account menu. It matters now because the site has grown to many pages and tabs per role, and the only help today is the Next steps checklist, which says what to do but not where things are.

## Approaches

- Own small tour script: a stop list per role, a panel that isn't a modal, a CSS outline on the stop's target, cross-page state in the browser tab — no new dependency and the site's own look, but we write and keep the positioning code (a few hundred lines).
- Driver.js (MIT, [driverjs.com](https://driverjs.com/)) for the highlight and popover, with our own cross-page layer — less code, but a new dependency whose focus handling and markup we'd audit against WCAG 2.2 AA ourselves and restyle. Shepherd.js was ruled out: AGPL-3.0 or a paid licence ([github.com/shipshapecode/shepherd](https://github.com/shipshapecode/shepherd)).
- Account-page cards that link out to each page — cheapest and hardest to break, but not a tour across the site.
- Picked: Own small tour script — the site adds no front-end libraries (only a bundled QR code library), and it reuses `data-sec` targets, keyed `T()` wording and the account page's focus handling.

## Already built or rejected

- Already built: **Next steps** checklists on Overview, per role (`careers-industry/assets/js/account.js` `overviewTab()` for students, `overview2()` for faculty, partners and alumni): each step checks itself off. Kept as they are; the Site tour's first stop points at the account tabs and its wording names Next steps.
- Already built: **While you wait** steps on the waiting-for-approval screen (`renderWaiting()`). Kept; the Site tour isn't offered before approval.
- Already built: **account setup** (`cic_onboarded`, `POST ci/v1/me/onboard`, `renderSetup()`). Unrelated: that is choosing a role, not a tour. The Site tour uses none of it.
- Already built: **stable section targets**: every page section carries `data-sec="<page>.<section>"` (`careers-industry/assets/js/site.js`, `SECTION()` wrapper), for example `jobs.board`, `events.season`, `advising.times`, `resume.guide`, `pathways.programs`, `employers.hire`, `community.ways`, `alumni.help`, `expo.employers`.
- Already built: **the account tabs each person has**, from one function, `cic_account_tabs()` (`careers-industry-core/inc/accounts/rest.php`), shared with the header's account menu (`careers-industry/inc/chrome.php`), and the permission flags `D.can` from `GET ci/v1/me`.
- Already rejected (this session): a welcome slideshow, a checklist-only change, and a tour only of the account page; the owner chose a tour across the site.

## Design

- Users and jobs:
  - Students: Functional: find jobs, events, advising, the guides and Pathways, and know what each account tab is for. Emotional: capable and informed. Social: none.
  - Faculty: Functional: know where to submit events, see shared student profiles, invite partners, and which pages to send students to. Emotional: Industry Relations takes work off their plate. Social: none.
  - Employer and community partners: Functional: find their Organization, posting a job, proposing a project, shared student profiles, the Expo and meetings. Emotional: one clear contact and a clear next step. Social: seen as good partners.
  - Alumni: Functional: fill in their profile, find ways to help, jobs, invites and events. Emotional: we want to hear from them. Social: none.
- Last time: none recorded.
- Motive: the first visit to an Approved account, or coming back after a role change (a student becomes an alum).
- Triggered now by: the owner's request (2026-12-18).
- Must not change:
  - The setup form, the waiting-for-approval screen and its While you wait steps.
  - The Next steps checklists, their steps and wording.
  - The Administrator's account dashboard (Administrators get no Site tour).
  - Every page's sections and wording; the tour only adds its own panel and highlight on top.
- Success measure: of accounts offered the tour, the share that start it and the share that finish it (PostHog, Decision 11). Signal: `site_tour_started` and `site_tour_finished` against `site_tour_offered`. If it falls: read where `site_tour_exited` stops cluster and reword or drop that stop.
- Flow:
  1. An Approved account (student, faculty, employer, community, alumni) opens its account page; Overview shows the offer card at the top (Decision 4).
  2. They choose Start the tour: the panel opens on stop 1, on the account page, with its target highlighted.
  3. Next goes to the next stop; when it is on another page, that page opens and the panel picks up there with the stop's target highlighted and scrolled into view. Back goes to the previous stop the same way.
  4. On the last stop, Finish ends the tour and opens the account page's Overview, scrolled to Next steps.
  - Arrives from the Take the tour link on Overview or the account menu: starts at stop 1 wherever they are (stop 1 is on the account page).
  - Leaves the tour's page or account tab by a link or tab of their own: the panel shrinks to a Resume tour button for the rest of that browser tab's session (Decision 6).
  - Exit tour, or Escape while focus is in the panel: ends the tour where they are.
- States:
  - Offer card (Overview, top, above everything else on the tab): one job, to offer the tour without getting in the way.
    - Ready: offer.ready: heading "Take a short tour of the site"; text "See where to find what you need on the site, and what each part of your account is for. It takes about two minutes."; buttons "Start the tour" and "Not now".
    - After Not now: offer.dismissed: the card goes; a toast reads "<b>No problem.</b> You can take the tour any time from your Overview or the account menu."
    - Hidden: for Administrators, an Administrator acting as someone, accounts not yet Approved, and once the person has started, finished or turned down the tour for their current role.
  - Take the tour link (Overview, always, beside the Next steps heading's text): "Take the tour". Header account menu item, after the account tabs and before Sign out, and the phone navigation's link beside Your account and Sign out (the account menu is hidden at 600px and below): "Take the tour". None of them shows for Administrators.
  - Tour panel (every page, while a tour runs): one job, to say what this part of the page is for and move on.
    - Ready: panel.ready: a small label "Stop {n} of {total}"; the stop's heading; the stop's text; buttons "Back" (not on stop 1), "Next" (on the last stop "Finish"), and a text button "Exit tour".
    - Target missing: panel.fallback: the same words and buttons, no highlight, the panel placed as on a phone (Decision 7).
    - Loading the next page: panel.moving: the panel stays drawn with its buttons disabled until the page opens.
    - Paused: panel.paused: a small button fixed to the bottom corner, "Resume tour"; it opens the current stop's page and the panel.
    - Desktop (above 600px): the panel sits beside the highlighted target, never covering it, with an arrow toward it.
    - Phone (up to 600px): a bottom sheet at most 40% of the screen's height; the target is scrolled into view above it.
  - Highlight: an outline (not colour alone) around the stop's target, in the site's focus colour, with the rest of the page left as it is (no dimming overlay, so the page stays usable).
- Components:
  - `.ac-sec` cards, `.btn`, `.btn.hot`, `.link`, `.ac-pill` and `toast()` from the account page: reused for the offer card and the panel's look; the panel's CSS takes every colour and space from `tokens.css`, light and dark.
  - The account menu (`ci_*` header markup in `careers-industry/inc/chrome.php`): one new link.
  - New: the tour panel and highlight, in a new theme script and its CSS.
- Prototype: declined by the owner
- Critique rounds: none

## Decisions already made

1. **Site tour across the site.** A tour across the site's pages and the account tabs, stop by stop, rather than a slideshow or an account-only tour.
2. **Who.** Students, faculty, employer partners, community partners and alumni, each with their own stops and wording. Never Administrators.
3. **When it's first offered.** The first time an Approved account opens its account page. Not on the setup form or while waiting for approval.
4. **Offered, never forced.** A card at the top of Overview with Start the tour and Not now. The tour never opens by itself. The card goes once the person starts, finishes or turns down the tour for their current role.
5. **At most 7 stops per role,** as listed under Phases (the stop tables are the wording the owner approves).
6. **The panel follows them.** Next opens the next stop's page, and the panel picks up there. Following a link of their own away from the stop's page pauses the tour to a Resume tour button for the rest of that browser tab's session. Exit tour ends it. Where they are in the tour is kept only in that browser tab (session storage); nothing about it is sent to the server but Decision 11's events.
7. **Stops point at what the theme draws,** a section's `data-sec` or an account tab's content, never staff-written text. A stop whose target is missing still shows its words, without a highlight. An end-to-end test walks every role's tour on the test site.
8. **Start it again from Overview, the account menu and the phone navigation,** with "Take the tour" in each.
9. **Wording staff can edit.** Every word of the offer card, panel and stops is a keyed default (`T('Site tour|…', '…')`), collected into `site-text.json` and edited on Site Content › Site messages under a new group, "Site tour". Which stops exist and what they point at stay in code.
10. **Stops follow permissions.** A stop shows only when the person can use it, decided from the same permissions as their account tabs (`cic_account_tabs()` and `D.can`). The Expo stop shows only while there is a current Expo whose page is public.
11. **Measured in PostHog.** Five new server events in `cic_analytics_events()`: `site_tour_offered` (the first time the offer card shows for a role; no properties), `site_tour_declined` (Not now; no properties), `site_tour_started` (`from`: `offer`, `overview` or `menu`; `stops`: the number of stops), `site_tour_finished` (`stops`) and `site_tour_exited` (`stop`: the stop number left on; `stops`). Only these keys, all numbers or the fixed `from` values: no names, typed text or IDs (ADR 0006). The role comes from the event's usual base property.
12. **Remembered on the account.** One user setting, `cic_site_tour`, records the role the tour was last offered for and when it was started, finished or turned down. So an account is offered it once per role, on any device. An Erasure and an Account Deletion clear it (so an erased account is offered it again).
13. **Offered again once on a role change,** such as a student becoming an alum in June: the offer card shows once more, for the new role's tour.
14. **Own script, no library** (the Picked approach).
15. **Fix "Tick" on the Career Interests screen.** `renderInterestsAsk()` reads "Tick the Pathways and Industries you’d like to work in." It becomes "Select the Pathways and Industries you’d like to work in." (docs/voice.md: "select" or "check", never "tick").
16. **Remove the dead faculty branch** of `overviewTab()` (its "Faculty tools … arrive in the next update" text never shows: faculty get `overview2()`).
17. **Existing accounts are offered it too.** Every account Approved before the tour ships sees the offer once on its next Overview visit: students from phase 1; faculty, partners and alumni from phase 2.
18. **No tour while acting as someone.** While an Administrator acts as another account (`cic_acting_admin()`), the offer card, links and panel don't show and the route refuses, so an Administrator can't change a person's `cic_site_tour`.
19. **Convert pages keeps the anchors.** The core block groups Convert pages writes for a section (`careers-industry/inc/convert-sections.php`) keep that section's `data-sec`, an attribute only, so converted pages keep the tour's targets (`community.ways`, `alumni.help`). Nothing people see changes.

## Builder's calls

1. The script's file name and how it's loaded, as long as it isn't loaded for signed-out visitors or Administrators, and it adds nothing to a page's first paint for anyone not on a tour.
2. Where the stop list lives (PHP deciding which stops apply, JavaScript holding wording and targets, or both in one), as long as each stop's condition is decided in one place and is checked in `dev/checks.php` where it's pure.
3. The REST route's name and shape for recording start, finish, exit and Not now, as long as it is signed-in only, nonce-checked, refuses Administrators and accounts not Approved, and stores only Decision 12's setting.
4. The panel's exact positioning rules on desktop, as long as it never covers its target and stays inside the screen at 782px and above.

## Anti-goals

1. No tour that opens by itself.
2. No tour for Administrators, and no tour of wp-admin screens.
3. No dimming overlay or focus trap: the page under the panel stays usable.
4. No change to any page's sections or their wording, the Next steps checklists, the setup form or the waiting screen (apart from Decisions 15, 16 and 19's invisible attribute).
5. No new front-end library.
6. No tour content staff build in a screen (stops are code; only the words are editable).

## How to work

Owner's rules for this program (2026-12-19): **chain on; each phase in its own new session, run unattended; one pull request per phase; at most 400k of context per session.**

Each phase is one session and one pull request. In order:

1. **Plan.** Call the Skill tool with `plan` for the phase. The plan names this brief as its Spec, copies Global constraints word for word, and reads the progress log's "For the next phase" first. Plan review is skipped for this program (unattended, owner's rule): commit the plan to the phase branch.
2. **Build.** Call the Skill tool with `build` with the plan. Subagents write the code; the session coordinates, reviews and verifies.
3. **Finish.** Write the progress log entry; build calls ship, which opens the pull request, watches the checks and merges (config: Merge auto). Then, chain on: when a phase that isn't the last has merged, start the next phase in a new session (`create_session`, `source_revision` `main`) with a kickoff naming this brief and the next phase number, and end with build's status line, alone on the last line. The last phase ends with build's status line and starts nothing.

- Branches: phase N works on `claude/site-tour-phase-N`, started from the latest `main` (which holds this brief and its progress log once the brief's pull request has merged; if it hasn't, start from `claude/eager-hamilton-j6xjfu`).
- Unattended: a question only the owner can answer stops the phase with a NEEDS_OWNER progress log entry and a draft pull request, and starts no next session. A call the brief leaves to the builder is made and written under Rulings.

Sizing: one task is one reviewable change (a data change, a route, a screen, an email). Each task lists the exact names, keys, routes and wording it creates, starts with a failing check, and updates the docs for what it changed.

If a session runs long: past about 70% of the 400k context (about 280k) before the final review, finish the task in progress, bring the progress log entry up to date (build already writes it after each task, with its Resume block), push the branch, and start a new session for the same phase (`source_revision` the phase branch), so it resumes from the log. No draft pull request.

## Domain words

| Word | Meaning | Changes to existing entries |
| --- | --- | --- |
| **Site tour** | A short walk through the site for one role, stop by stop across the pages and account tabs that person can use, offered once an account is Approved and again on a role change. | New (CONTEXT.md, Accounts; and a Distinctions line: the Site tour shows where things are, Next steps tracks what's done). |

## Phases

In order; each builds on the ones before.

1. **The Site tour, for students.** The tour script and CSS (panel, highlight, Back, Next, Finish, Exit tour, Resume tour, the fallback, the phone bottom sheet), the offer card and Take the tour link on the student Overview, the Take the tour item in the account menu, the Take the tour link in the phone navigation, the `cic_site_tour` setting and its route (refused while acting as someone), Erasure and Account Deletion clearing it, the five PostHog events, the "Site tour" group on Site messages, the student stops below, and Decisions 15 and 16. A new end-to-end spec walks the student tour on desktop and phone widths, including a missing target, pausing and resuming, and Not now; the accessibility spec covers the offer card and the panel.
   - Done when: on the pull request preview, a newly Approved student sees the offer card once, walks all their stops across pages with each target highlighted and Finish landing on Next steps, can pause and resume, and after Not now is never offered it again but can start it from Overview or the account menu; staff can reword a stop on Site messages; faculty, partners, alumni and Administrators see no offer; and the full end-to-end suite passes.
2. **Tours for faculty, partners and alumni.** The faculty, employer, community and alumni stops below, each following the person's permissions (Decision 10); the offer card and Take the tour link on `overview2()`; the offer again after a role change (Decision 13), checked with `cic_convert_to_alumni()`; Convert pages keeping `data-sec` on the groups it writes (Decision 19), with `15-convert` extended to check it. The end-to-end spec walks each role's tour, a partner without job posting (no Post a job stop), and a student converted to an alum being offered the alumni tour once.
   - Done when: on the pull request preview, an Approved faculty member, employer partner, community partner and alum each see the offer once and walk only the stops they can use; a converted alum is offered the alumni tour once; and the full end-to-end suite passes.

### The stops

Each stop: where it is, what it points at, when it shows, its heading and its text. "Account › X" is that tab of the account page. Wording follows docs/voice.md; keys are `Site tour|<Role> › <n> › Heading` and `… › Text`.

**Students** (phase 1)

| # | Where | Target | Shows when | Heading | Text |
| --- | --- | --- | --- | --- | --- |
| 1 | Account › Overview | the account tabs | always | Your account | Your profile, saved jobs, applications, events and advising are all here. Use these tabs to move between them. Next steps, below, shows what to do first. |
| 2 | Jobs & Internships | `jobs.board` | always | Jobs and internships | Internships, co-ops and entry-level roles for Industrial Design and Graphic Design students. The list is updated every weekday morning. |
| 3 | Account › Applications | the tab's content | `can.track` | Track your applications | Add each role you apply to, and update it as you hear back. Industry Relations can see your list, but not your notes. |
| 4 | Fairs & Events | `events.season` | always | Fairs and events | Workshops, guest speakers, portfolio reviews and field trips. Sign up here, and your sign-ups show in your account. |
| 5 | Career Advising | `advising.times` | always | Career advising | Book a one-on-one with Joey Hartz to talk about your resume, portfolio, internship credit, job search or an offer. Start by picking an open time. |
| 6 | Resume | `resume.guide` | always | Resume and portfolio guides | Build your resume one section at a time, with examples for your program. The Portfolio page has a guide like this one. |
| 7 | Pathways | `pathways.programs` | always | Pathways | See the roles and industries graduates of your program work in. Check the ones you’re interested in right here, and change them any time. |

**Faculty** (phase 2)

| # | Where | Target | Shows when | Heading | Text |
| --- | --- | --- | --- | --- | --- |
| 1 | Account › Overview | the account tabs | always | Your account | Your event sign-ups and the events you send us are here. Use these tabs to move between them. Next steps, below, shows what to do first. |
| 2 | Account › Submit events | the tab's content | `can.event`, `can.idea` or `can.project` | Submit events | Send us an upcoming event or an idea for one, such as a visiting designer for your studio. We review each one and email you. |
| 3 | Account › Students | the tab's content | `can.directory` | Student profiles | See the profiles students chose to share, to find students for a studio, a critique or a partner’s project. You agree to the student information terms the first time. |
| 4 | Account › Invite | the tab's content | `can.invite` not empty | Invite people | Invite someone you work with to make an account, such as a partner or an alum. We email them a link. |
| 5 | Fairs & Events | `events.season` | always | Fairs and events | Workshops, guest speakers, portfolio reviews and field trips. Sign up yourself, or send your students here. |
| 6 | Career Advising | `advising.times` | always | Career advising for your students | Students book one-on-ones with Joey Hartz here. Send them when they ask about resumes, internships or offers. |
| 7 | Resume | `resume.guide` | always | Resume and portfolio guides | Guides students can work through on their own, with examples for each program. Link them from your course pages. |

**Employer partners** (phase 2)

| # | Where | Target | Shows when | Heading | Text |
| --- | --- | --- | --- | --- | --- |
| 1 | Account › Overview | the account tabs | always | Your account | Your organization, your job posts and what you’ve sent us are here. Use these tabs to move between them. Next steps, below, shows what to do first. |
| 2 | Account › Organization | the tab's content | the Organization tab is there | Your organization | Your organization’s details, Members and what it has sent us. Every Member shares its job posts and proposals. |
| 3 | Account › Jobs | the tab's content | `can.job` | Post a job | Post an internship or entry-level role. We review each post before it goes on the Jobs & Internships page. |
| 4 | Account › Students | the tab's content | `can.directory` | Student profiles | See the profiles and resumes students chose to share with partners. You agree to the student information terms the first time. |
| 5 | Account › Proposals | the tab's content | `can.event`, `can.idea` or `can.project` | Propose a project or event | Propose a sponsored studio project or an event for students. We reply by email. |
| 6 | Illinois Design Expo | `expo.register` | a current Expo whose page is public | Illinois Design Expo | Meet Illinois design students in Chicago. Choose a Sponsorship Package and register your organization’s table here. |
| 7 | Account › Meetings & inquiries | the tab's content | always | Meetings and inquiries | Book a meeting with Industry Relations, or send us a question. Your meetings and inquiries show here. |

**Community partners** (phase 2)

| # | Where | Target | Shows when | Heading | Text |
| --- | --- | --- | --- | --- | --- |
| 1 | Account › Overview | the account tabs | always | Your account | Your organization and what you’ve sent us are here. Use these tabs to move between them. Next steps, below, shows what to do first. |
| 2 | Account › Organization | the tab's content | the Organization tab is there | Your organization | Your organization’s details, Members and what it has sent us. Every Member shares its proposals. |
| 3 | Community | `community.ways` | always | Ways to work together | Host a design student as an intern, or have a class work on a local need. |
| 4 | Account › Proposals | the tab's content | `can.event`, `can.idea` or `can.project` | Suggest a project or event | Tell us about a project or event you have in mind. We reply by email. |
| 5 | Account › Students | the tab's content | `can.directory` | Student profiles | See the profiles students chose to share with partners. You agree to the student information terms the first time. |
| 6 | Account › Meetings & inquiries | the tab's content | always | Meetings and inquiries | Book a meeting with Industry Relations, or send us a question. Your meetings and inquiries show here. |

**Alumni** (phase 2)

| # | Where | Target | Shows when | Heading | Text |
| --- | --- | --- | --- | --- | --- |
| 1 | Account › Overview | the account tabs | always | Your account | Your profile, saved jobs and events are here. Use these tabs to move between them. Next steps, below, shows what to do first. |
| 2 | Account › Profile | the tab's content | always | Your profile | Tell us where you are now. You can choose to show your profile on the Alumni page. |
| 3 | Alumni | `alumni.help` | always | Ways to help | Review portfolios, speak to a class or mentor a student. Each one starts here. |
| 4 | Jobs & Internships | `jobs.board` | always | Jobs and internships | Internships and entry-level roles, updated every weekday morning. Hiring? You can ask to be an Employer Partner from your Overview. |
| 5 | Account › Invite | the tab's content | `can.invite` not empty | Invite a fellow alum | Invite an alum you know to make an account. We email them a link. |
| 6 | Fairs & Events | `events.season` | always | Fairs and events | Talks, exhibitions and portfolio reviews you can come back for. Sign up here. |
| 7 | Account › Meetings & inquiries | the tab's content | always | Meetings and inquiries | Book a meeting with Industry Relations, or send us an update. Your meetings and inquiries show here. |

## Global constraints

1. Every new or changed string a visitor reads follows `docs/voice.md`, and the wording in this brief is used as written; staff may later change it on Site messages.
2. WCAG 2.2 AA: the panel is a labelled, non-modal dialog; focus moves to its heading on each stop and back to the Take the tour or Start the tour control when it ends; "Stop {n} of {total}" is announced; the highlight is an outline, not colour alone; Escape exits; motion follows `prefers-reduced-motion`; it works by keyboard alone and at 200% zoom.
3. Nothing about the tour is loaded or shown for signed-out visitors or Administrators, and nothing about a page changes until a tour is running.
4. The route that records the tour is signed-in only, nonce-checked and Approved accounts only, and stores only `cic_site_tour`; PostHog gets only Decision 11's keys.
5. Every code change updates the docs in the same pull request (AGENTS.md, "Every code change updates the docs").
6. No new front-end dependency.
