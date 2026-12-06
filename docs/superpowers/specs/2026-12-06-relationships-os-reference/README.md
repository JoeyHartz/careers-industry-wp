# Operating System partner panel: design reference

Phase 4 of [the relationships brief](../2026-12-06-relationships-design.md) rebuilds Joey's Operating System (OS) partner and alumni screens as the site's staff Relationships page. These files are a snapshot of the OS as of 2026-12-06, kept so the layout and interactions can be matched. They are reference only: nothing here is loaded by the theme or the plugin, and none of it should be copied in as is. Build with the site's own styles, components and REST routes.

The screenshots use made-up data from the OS's test fixtures. No real partner, alumni or student data is in this folder.

## Screenshots

| File | Shows |
| --- | --- |
| `screenshots/01-partners-list.png` | The Organizations list: status segments with counts (Active, Prospects, Quiet 90+ days, Open tasks, Dormant, All), one search across every organization and contact, type and location filters, rows with stage chips and last contact. |
| `screenshots/02-partner-panel.png` | An organization's side panel as it opens: status select in the header, last contact and open tasks, Log touchpoint and Add task as the two main actions. |
| `screenshots/03-partner-contacts-details.png` | The same panel with its folds open: tasks, touchpoints, contacts edited in place, alumni who work there, and Details. |
| `screenshots/04-alumni-list.png` | The Alumni list: status segments (Not contacted, In touch, Helps out, Lost touch), search by name, job title or employer, program and class filters, employer linked to its organization. |
| `screenshots/05-alumni-panel.png` | An alum's panel with the touchpoint form open. The follow-up task is off until "Add a follow-up task" is pressed. |
| `screenshots/06-partners-phone.png` | The Organizations list at phone width. |

## Where things are in the code

| Behaviour | File and function |
| --- | --- |
| Organizations list, segments, search and filters | `js/views.js`, `partnersView` |
| Alumni list, segments, filters and sort | `js/views.js`, `alumniView` |
| The side panel for an organization or alum: header, folds, touchpoint form with optional follow-up, contacts edited in place, Details fields | `js/drawers.js`, the partner drawer opened by `openDrawer('partner', id)` |
| Alumni statuses and how old stages map to them; "quiet" and "active" rules | `js/rules.js`, `alumStatus`, `isActiveP`, `isQuiet` |
| Click and keyboard handling for the above | `js/events.js` |
| Layout and visual styles (tokens at the top of the file) | `css/app.css` |

## What carries over and what doesn't

Carry over the interaction design: one search box across organizations and people, segments with live counts, a panel that opens beside the list, logging a touchpoint in one or two clicks with the follow-up optional, contacts edited in place, and folds that remember what's open.

Don't carry over the OS's data model or storage (`js/store.js` talks to a Claude artifact database), its "Sort with Claude" feature, or its visual identity. The brief's decisions win where they differ from the OS: the site has Organizations with a Relationship (Prospect, Engaged, Partner, Dormant), Contacts that may stand alone or connect to accounts, and alumni as Contacts rather than a separate kind of partner.
