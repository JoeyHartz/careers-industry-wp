# careers-industry-core/assets/relationships.css

The styles of the Relationships app (Organizations, its tabs and Events › Plan templates). The admin design system styles its tab row, buttons and fields; this file adds the rows, chips, link-like name buttons and the side panel, every color a --cic-* name so the page follows light and dark mode, and a layout for a phone where the search fills the width, the segments scroll sideways and the panel fills the screen.

The Relationships app's screens, the Organizations list with its tabs and Events › Plan templates, are drawn by `relationships.js`, its side panel by `relationships-panel.js`, its Tasks tab by `relationships-tasks.js`, its Import and export tab by `relationships-import.js`, its Plan templates tab by `relationships-plans.js`, the Contacts tab's "To link" list by `relationships-people.js`, Jobs › Saved and New prospects by `relationships-saved.js` and its Knowledge tab by `relationships-knowledge.js`, inside the frame `page.php` prints. This file styles it. The tabs are WordPress's `nav-tab`s and the segments and filters its `.button`s, with the chosen one `.button-primary`; `admin-ui.css`, the admin design system, styles them (an orange line under the open tab, pill buttons, the chosen one filled navy) and the fields. Every color in this file is one of `admin-ui.css`'s `--cic-*` names, so the page follows each person's light or dark choice. What this file adds is the list of rows, the small colored chips, the names that are buttons but read as links, the side panel, and a layout for a phone.

Page: `/codebase/careers-industry-core/assets/relationships-css/` (`docs/site/src/content/docs/codebase/careers-industry-core/assets/relationships-css.mdx`)

Documented: 0. With facts: 0.
