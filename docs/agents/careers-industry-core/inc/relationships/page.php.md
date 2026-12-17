# careers-industry-core/inc/relationships/page.php

The Relationships app's server side. Which of Partners' tabs it draws (and the Knowledge menu and Jobs › Saved and New prospects), the empty shell its scripts fill, and the scripts, styles and settings it loads there.

The Relationships app is where staff find and keep up with Organizations and Contacts: one search, segments such as "Quiet 90+ days" or "Listed", filters, and a side panel that is each Organization's page in the admin. It is drawn in JavaScript: the screen itself is an empty frame, and scripts fill it with data they ask the site for.

Page: `/codebase/careers-industry-core/inc/relationships/page/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/page.mdx`)

Documented: 4. With facts: 4.

## `cic_rel_app_here`

- Id: `careers-industry-core/inc/relationships/page.php#cic_rel_app_here`
- Page: `/codebase/careers-industry-core/inc/relationships/page/#fn-cic_rel_app_here` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/page.mdx`)

Says whether the screen being built is one the app draws: a tab of Partners in `CIC_REL_APP_TABS` (or Partners with no tab), or, for someone with Manage relationships, Knowledge, Jobs › Saved and New prospects, or Events › Plan templates.

- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by:
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_assets`
- Reads:
  - request `tab`: which tab of Partners, Jobs or Events is showing
- Assumes:
  - `CIC_REL_APP_TABS` lists every tab of Partners the app draws; Plan templates is the only one under Events, and Knowledge (`toplevel_page_cic-knowledge`) and Jobs (`toplevel_page_cic-jobs`) are menus of their own.
  - On Jobs the app draws Saved and New prospects (the address's tab `saved` or `prospects`), never Active, Closed or Settings; with no tab, Jobs opens on Active.

## `cic_rel_page_config`

- Id: `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`
- Page: `/codebase/careers-industry-core/inc/relationships/page/#fn-cic_rel_page_config` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/page.mdx`)

Gathers the settings the app's scripts need: where the routes are, a security code, today's date, the fixed lists of words, whether the person has Manage relationships, the address of the Organizations in the Trash and the most one Bulk action takes, and for tasks who is signed in, who can be assigned, which Events and Expos a task can be about, that the calendar link exists, and the Plan templates and self-ticking checks; for Knowledge, the kinds of page and the Events and Expos a page can link to.

- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_staff`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_events`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_expos`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_templates`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_events`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_expos`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_max`
- Called by:
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_assets`
- Reads:
  - other `CIC_TP_KINDS, CIC_REL_VALUES, CIC_ACCT_MAJORS, CIC_PLAN_CHECKS, CIC_KP_KINDS`
- Assumes:
  - today is the site's date (wp_date), not the browser's.

Known quirks:

- **dead-code, open** (`rel-config-trashurl-bulkmax-unread`, found bulk actions phase 1, docs close-out (2026-12-17)): `cicRel.trashUrl` and `cicRel.bulkMax` are sent to the page but no script reads them.

  The plan put them in the config for the Bulk actions script. `relationships-bulk.js` never reads either: the Trash link staff use is the header's "Trash ({n})" from `cic_orgs_tabs`, and "Select all {N} matching" can select more than `bulkMax`, which the route then refuses with "Too many at once: choose 5000 or fewer." in the notice. Either use them (link the notice to the Trash, warn before Apply) or drop them.

  Evidence: careers-industry-core/inc/relationships/page.php#cic_rel_page_config (`'trashUrl'`, `'bulkMax'`); no `trashUrl` or `bulkMax` in careers-industry-core/assets/ or tests/.

## `cic_rel_page_assets`

- Id: `careers-industry-core/inc/relationships/page.php#cic_rel_page_assets`
- Page: `/codebase/careers-industry-core/inc/relationships/page/#fn-cic_rel_page_assets` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/page.mdx`)

Loads the app's styles and its nine scripts (the lists, their Bulk actions, the side panel, Tasks, the Import and export tab, Plan templates, the "To link" list, Jobs › Saved and New prospects, then Knowledge), and the settings before them, on the screens the app draws and nowhere else.

- Runs when:
  - hook `admin_enqueue_scripts`
- Calls:
  - `careers-industry-core/inc/relationships/page.php#cic_rel_app_here`
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `assets/relationships.css and assets/relationships.js (handles cic-relationships)`: on the screens the app draws only (cic_rel_app_here)
  - output `the page's other scripts: relationships-bulk, -panel, -tasks, -import, -plans, -people, -saved and -knowledge (handles cic-relationships-…)`: each after relationships.js, the Bulk actions script first, the knowledge script last
  - output `window.cicRel = { rest, nonce, today, kinds, rels, degrees, types, editOrg, editContact, me, staff, events, expos, feed, full, trashUrl, bulkMax, plans, io, kp }`: an inline script before relationships.js, with JSON_HEX_TAG
- Assumes:
  - `full` only chooses what the scripts draw; the routes check Manage relationships themselves.

## `cic_rel_shell`

- Id: `careers-industry-core/inc/relationships/page.php#cic_rel_shell`
- Page: `/codebase/careers-industry-core/inc/relationships/page/#fn-cic_rel_shell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/page.mdx`)

Prints the app's frame inside a tab of Partners (or Knowledge, Jobs › Saved and New prospects, or Events › Plan templates): the search box, empty places for the segments, the Bulk actions bar and its notice, the count line and the list, the Tasks, Import and export, Plan templates, saved jobs and Knowledge regions, and the empty side panel.

- Runs when:
  - admin `Partners › Organizations, Contacts, Tasks, Saved jobs, Import and export (admin.php?page=cic-orgs&tab=…)`
  - admin `Knowledge (admin.php?page=cic-knowledge)`: Manage relationships only; through cic_knowledge_hub
  - admin `Events › Plan templates (admin.php?page=cic-events&tab=plans)`: Manage relationships only
  - test `tests/e2e/specs/43-relationships-page.spec.js`: the list tests, with and without Manage relationships
  - test `tests/e2e/specs/57-bulk-actions.spec.js`
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by:
  - `careers-industry-core/inc/admin-menu.php#cic_events_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_jobs_tabs`
  - `careers-industry-core/inc/admin-menu.php#cic_knowledge_hub`
  - `careers-industry-core/inc/admin-menu.php#cic_orgs_tabs`
- Sends:
  - output `the app's frame: search box, #cic-rel-bars, the hidden #cic-rel-bulk and #cic-rel-notice (aria-live=polite, tabindex=-1; filled by relationships-bulk.js), #cic-rel-count (role=status, the list's live region; the panel has its own, #cic-rel-p-status), #cic-rel-list, the hidden tasks, io, plans, saved and knowledge regions, #cic-rel-scrim, #cic-rel-panel`: no heading or tab row: cic_hub() prints those
- Assumes:
  - The caller is cic_hub(), which prints the page's title, actions and tab row around it.
