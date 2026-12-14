# Design

Who uses the Careers & Industry site's screens, components and flows, where they run, where the design system lives, and the principles and standing decisions the owner holds. It covers the public site (the `careers-industry` block theme), the account screens, and the staff screens in wp-admin (the `careers-industry-core` plugin). Words people read belong to the voice file (`docs/voice.md`), and the accessibility target to `.claude/project.md`.

## Users

| Audience | Jobs | Motives | Context | Abilities and assistive tech |
| --- | --- | --- | --- | --- |
| Students (Industrial Design and Graphic Design) | Functional: take the next step: book, sign up, submit, apply. Emotional: feel capable and informed. Social: be seen as industry-ready | Advising, Portfolio Reviews, the Expo, jobs | Mostly a phone | WCAG baseline: keyboard only and screen readers assumed |
| Prospective students and families | Functional: go from Pathways to School of Art & Design admissions. Emotional: trust that the program connects students to industry. Social: none given | Deciding on the program | Mostly a laptop | WCAG baseline: keyboard only and screen readers assumed |
| Faculty | Functional: see Industry Relations as a partner; send students to advising and the guides; bring partners into studios and critiques. Emotional: Industry Relations takes work off their plate. Social: none given | Help for their students and studios | Mostly a laptop | WCAG baseline: keyboard only and screen readers assumed |
| Employers | Functional: post a role first, then a fair table, a sponsored studio project, then an annual partnership. Emotional: they meet Illinois design students who have worked on real briefs, through one contact. Social: be seen as good partners to the School | Hiring and reaching students | Mostly a laptop | WCAG baseline: keyboard only and screen readers assumed |
| Community partners | Functional: start a conversation; flagship: hosting an intern. Emotional: a mutual partnership with a clear time commitment and support. Social: none given | Working with students | Mostly a laptop | WCAG baseline: keyboard only and screen readers assumed |
| Alumni | Functional: send an update, then volunteer (review, speak, mentor), then hire. Emotional: we want to hear from them. Social: none given | Staying connected | Mostly a laptop | WCAG baseline: keyboard only and screen readers assumed |
| Reviewers and presenters | Functional: show up prepared and come back. Emotional: thanked, with nothing unclear. Social: none given | Volunteering at a Review Event or the Expo | Mostly a laptop | WCAG baseline: keyboard only and screen readers assumed |
| Staff | Functional: find any Organization or Contact fast, log what happened, keep follow-ups from slipping. Emotional: confident nothing is lost when someone leaves. Social: seen by partners as one organized program | Running Industry Relations: relationships, events, the Expo | A laptop at a desk, daily; a phone on event days (the Expo floor, Review Events); keyboard and mouse, standard text size | Keyboard only and screen readers assumed; no known need beyond WCAG |

## Platforms and viewports

- The website: a WordPress block theme (`careers-industry/`)
- The staff admin screens in wp-admin (`careers-industry-core/`)
- Emails (defined with `cic_email_def`)

| Viewport | Width | Why |
| --- | --- | --- |
| Phone | up to 600px | The theme's most-used breakpoint |
| WordPress admin narrow | up to 782px | Where wp-admin itself switches layout; staff screens must work here and on a phone |
| Tablet | up to 900px | The theme's next layout step |
| Desktop | above 1080px | The full layout |

## Themes

- Light: the default on the public site.
- Dark: on the public site, follows `prefers-color-scheme`; a site toggle overrides either way (`data-theme` on `:root`).
- Staff admin screens follow WordPress admin's single theme for now. Light and dark mode for them is decided (2026-12-14) and comes in step 2 of the admin redesign.

## Design system

- Maturity: tokens and components
- Tokens: `careers-industry/assets/css/tokens.css`, CSS custom properties named by role (`--paper`, `--ink`, `--navy`, `--orange`, …) and by step (`--space-N`); dark mode redefines the colours, and theme.json presets point at the tokens
- Components: section patterns in `careers-industry/patterns/` and `careers-industry/assets/js/sections/`
- Patterns: staff screens use WordPress admin's own classes, with plugin CSS in `careers-industry-core/assets/` (`admin.css`, `relationships.css`)
- Rules for using them:
  - Public pages take every colour and space from `tokens.css`, directly or through theme.json presets.
  - Staff screens use WordPress admin's own buttons, tabs and colours, and add only `cic-rel`-prefixed layout CSS.

## Accessibility

The target is the config's Accessibility target, and the check is its Accessibility check.

## Principles

- Staff-only stays staff-only. Why: the relationships brief's first global constraint.
- One place per job: staff screens for relationships go on the Relationships page, not new WordPress screens. Why: settled from the relationships program's phase 4 on.
- Show what the site already knows; don't make staff retype it. Why: phase 8 of the relationships program, and the reason the site holds the records.

## Standing design decisions

| Decision | Why | Decided |
| --- | --- | --- |
| Details on staff screens save with a button, not automatically | Every save goes through the cleaners and can be refused with field messages; a button makes that clear | 2026-12-07 (relationships phase 4) |
| Deleting a staff record is permanent, after a confirm, and logged | A deliberate staff action, never silent | 2026-12-07 (relationships phase 4) |
| Public changes to an Organization (Listed, In the Strip, logo) are made only on its edit screen | A public change is made where its effect is explained | 2026-12-07 (relationships phase 4) |
| Prospects never appear on a public page | Nothing about a Prospect is public | 2026-12-06 (relationships phase 2) |
| The staff admin has one menu per job (Home, People, Organizations, Events, Advising, Inquiries, Site Content, Reports, Settings), with every screen in the menu and each setting with its feature | Two crowded menus hid where things were; a setting lives where its work is done, and a connected screen is linked, not repeated | 2026-12-14 (admin redesign, step 1) |
| Posts and Comments are hidden in wp-admin | The site publishes neither | 2026-12-14 (admin redesign) |
| Every Administrator sees the merged Organizations list; relationship details show only with Manage relationships | One list of Organizations, without exposing relationship work to people who don't do it | 2026-12-14 (admin redesign) |
| Staff screens will offer light and dark mode | The owner's choice; it comes in step 2 of the admin redesign, until then wp-admin's single theme stays | 2026-12-14 (admin redesign) |
| Event-day staff screens work on a phone; other redesigned staff screens down to 782px | Staff run check-in from a phone at events | 2026-12-14 (admin redesign) |

## Open questions

None open. Whether staff screens must work on a phone was answered on 2026-12-14: event-day screens do (see the decisions above).
