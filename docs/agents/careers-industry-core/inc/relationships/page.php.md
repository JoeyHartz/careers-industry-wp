# careers-industry-core/inc/relationships/page.php

The Relationships page. Its menu item under Careers & Industry, the empty shell its script fills, and the script, styles and settings it loads, for people with Manage relationships only.

The Relationships page is where staff find and keep up with Organizations and Contacts: one search across both, segments such as "Quiet 90+ days", filters, and a side panel for each record. It is the plugin's first staff screen built in JavaScript: the page itself is an empty frame, and a script fills it with data it asks the site for.

Page: `/codebase/careers-industry-core/inc/relationships/page/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/page.mdx`)

Documented: 4. With facts: 4.

## `cic_rel_page_menu`

- Id: `careers-industry-core/inc/relationships/page.php#cic_rel_page_menu`
- Page: `/codebase/careers-industry-core/inc/relationships/page/#fn-cic_rel_page_menu` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/page.mdx`)

Adds "Relationships" to the Careers & Industry menu, for people with Manage relationships.

- Runs when:
  - hook `admin_menu`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - WordPress adds no item, and refuses the address, for anyone without cic_manage_relationships, which only cic_contact_grant_cap() grants.

## `cic_rel_page_config`

- Id: `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`
- Page: `/codebase/careers-industry-core/inc/relationships/page/#fn-cic_rel_page_config` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/page.mdx`)

Gathers the settings the page's scripts need: where the routes are, a security code, today's date, the fixed lists of words, and for tasks who is signed in, who can be assigned, which Events and Expos a task can be about, that the calendar link exists, and the Plan templates and self-ticking checks; for the Knowledge tab, the kinds of page and the Events and Expos a page can link to.

- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_staff`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_events`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_expos`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_templates`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_events`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_expos`
- Called by:
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_assets`
- Reads:
  - other `CIC_TP_KINDS, CIC_REL_VALUES, CIC_ACCT_MAJORS, CIC_PLAN_CHECKS, CIC_KP_KINDS`
- Assumes:
  - today is the site's date (wp_date), not the browser's.

## `cic_rel_page_assets`

- Id: `careers-industry-core/inc/relationships/page.php#cic_rel_page_assets`
- Page: `/codebase/careers-industry-core/inc/relationships/page/#fn-cic_rel_page_assets` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/page.mdx`)

Loads the page's styles and its eight scripts (the lists, the side panel, My tasks, the Import and export tab, Plan templates, the "To link" list, the Saved jobs tab, then the Knowledge tab), and the settings before them, on the Relationships page and nowhere else.

- Runs when:
  - hook `admin_enqueue_scripts`
- Calls:
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `assets/relationships.css and assets/relationships.js (handles cic-relationships)`: on the Relationships page only
  - output `the page's other scripts: relationships-panel, -tasks, -import, -plans, -people, -saved and -knowledge (handles cic-relationships-…)`: each after relationships.js, the knowledge script last
  - output `window.cicRel = { rest, nonce, today, kinds, rels, degrees, types, editOrg, editContact, me, staff, events, expos, feed, plans, io, kp }`: an inline script before relationships.js, with JSON_HEX_TAG
- Assumes:
  - The page's hook name is asked of get_plugin_page_hook(), because it starts with the Careers & Industry menu's title, which changes with the count it shows.

## `cic_rel_page`

- Id: `careers-industry-core/inc/relationships/page.php#cic_rel_page`
- Page: `/codebase/careers-industry-core/inc/relationships/page/#fn-cic_rel_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/page.mdx`)

Prints the page's frame: the heading, the seven tabs, the search box, empty places for the segments, the count line and the list, the My tasks, Import and export, Plan templates, Saved jobs and Knowledge panels, and the empty side panel.

- Runs when:
  - admin `Careers & Industry › Relationships (admin.php?page=cic-relationships)`
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the page and list tests
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the page's frame: heading, tabs, search box, #cic-rel-bars, #cic-rel-count (role=status, the list's live region; the panel has its own, #cic-rel-p-status), #cic-rel-list, #cic-rel-scrim, #cic-rel-panel`
