# careers-industry-core/inc/relationships/knowledge.php

Knowledge pages, staff's How-tos, Policies and Event wrap-ups linked to Events, Expos and Organizations. The private post type, the rules that clean a page and its links, the lists the links are picked from, the functions that add, change, list, find and delete pages, and the lists of a record's pages on an Event's edit screen and an Expo's screen.

A Knowledge page is a page of the School's know-how that staff write for each other: a How-to ("Booking the atrium"), a Policy ("Gifts from partners") or an Event wrap-up ("Spring Expo 2026: what we'd change"). Each has a title, a kind and text, and can be linked to any number of Events, Expos and Organizations. Knowledge pages are staff-only: never on a public page, in a feed, in search, in a public REST answer, in an email or in a privacy export.

Page: `/codebase/careers-industry-core/inc/relationships/knowledge/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Documented: 20. With facts: 20.

## `cic_kp_register`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_register`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_register` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Registers the post type `ci_knowledge`: private, with no screens, and only for people with the Contacts capability.

- Runs when:
  - hook `init`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Every capability of the post type, `read` included, maps to `cic_manage_relationships`, which only `cic_contact_grant_cap` grants.
  - Not public, not queryable, not in search, REST, menus or sitemaps, no rewrite or query variable, and no screens (`show_ui` false).
  - `delete_with_user` false and `can_export` false: deleting a staff account keeps its pages, and Tools › Export leaves them out.

## `cic_kp_ids`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_ids`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_ids` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Reads a list of record IDs as the routes send it, keeping each whole number above 0 once.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff knowledge pages" checks
- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_clean`
- Assumes:
  - The caller treats more than `$max` IDs as too many: the list stops at `$max + 1`.

## `cic_kp_clean`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_clean`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Cleans a page's title, kind, text and lists of links as the routes send them, and gives back each refusal under the name of its field.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff knowledge pages" checks
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_ids`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_text`
- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_add`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
- Assumes:
  - Every place that shows the title or text escapes it: nothing but invalid UTF-8 is taken out.

## `cic_kp_sort`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_sort`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_sort` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Puts pages in the order every list shows them: the most recently saved first, then by title, then by ID.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff knowledge pages" checks
- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_for`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_list`

## `cic_kp_is`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_is`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_is` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Says whether an ID is a knowledge page that is still there.

- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_delete`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
- Reads:
  - post `ci_knowledge`: its type and status

## `cic_kp_by_name`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_by_name`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_by_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Names who saved a page last: their display name, or "a former staff member".

- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_for`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
- Reads:
  - user-meta `cic_rel_manage`: through `cic_rel_can()`
- Assumes:
  - Whatever shows the name escapes it.

## `cic_kp_events`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_events`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_events` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Lists the Events a page can be linked to: every Event not in the Trash, newest first, up to 500.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`
- Reads:
  - post `ci_event`: every status but `trash` and `auto-draft`
  - post-meta `cic_ev_start`

Known quirks:

- **performance, open** (`knowledge-event-picker-loads-all-events`, found relationships phase 10, Task 4): `cic_kp_events()` loads every Event (`numberposts` -1) and sorts them all before keeping the first 500, so a site with many Events loads them all on each load of a screen the Relationships app draws.

  The 500 limit (Ruling 7) is applied after the sort, which is what puts the newest first, so a query-level limit would need the sort in the query (by `cic_ev_start` meta). The Events are loaded with their term cache off, but every post and its start meta is still read.

  Evidence: careers-industry-core/inc/relationships/knowledge.php, `cic_kp_events` (`get_posts` with `numberposts` -1, then `array_slice( $out, 0, 500 )`).

## `cic_kp_expos`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_expos`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_expos` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Lists the Expos a page can be linked to: every Expo, a Cancelled one marked "(cancelled)", newest first.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_all`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`
- Reads:
  - table `cic_expo_expos`: through `cic_expo_all()`
- Assumes:
  - A Cancelled Expo is listed, its title followed by " (cancelled)" (Ruling 17), so Add a page from its screen can choose it.

## `cic_kp_links_ok`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_links_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Checks that every newly added link points at a record that is still there, and lets links already saved stand.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_add`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
- Reads:
  - post-meta `cic_kp_event`
  - post-meta `cic_kp_expo`
  - post-meta `cic_kp_org`
  - table `cic_expo_expos`: a new Expo link, through `cic_expo_get()`

## `cic_kp_set_links`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_set_links`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_set_links` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Saves each list of links that was sent, one post meta row per link.

- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_add`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
- Writes:
  - post-meta `cic_kp_event`: one row per Event, only when `events` was sent
  - post-meta `cic_kp_expo`: one row per Expo, only when `expos` was sent
  - post-meta `cic_kp_org`: one row per Organization, only when `orgs` was sent

## `cic_kp_add`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_add`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Adds a knowledge page, saved private, with its kind, links and who made it.

- Runs when:
  - rest `POST /ci/v1/rel/knowledge`
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_clean`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_set_links`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_add`
- Writes:
  - post `ci_knowledge`: private, the title as title, the text as content, `$by` as author
  - post-meta `cic_kp_kind`
  - post-meta `cic_kp_by`: `$by`
- Assumes:
  - The caller has checked that `$by` has Manage relationships.

## `cic_kp_update`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_update` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Changes a knowledge page: the fields sent, the links added or removed, and who saved it last. A save made from an older version of the page is refused, so two staff editing one page never silently write over each other.

- Runs when:
  - rest `POST /ci/v1/rel/knowledge/{id}`
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_is`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_clean`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_set_links`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_update`
- Reads:
  - post-meta `cic_kp_rev`: checked against `$rev` under the lock
- Writes:
  - post `ci_knowledge`: written on every save, so `post_modified` is the last save
  - post-meta `cic_kp_kind`: only when sent
  - post-meta `cic_kp_by`: `$by`, every save
  - post-meta `cic_kp_rev`: one more on every save
- Assumes:
  - The caller has checked that `$by` has Manage relationships.
  - `$rev`, when sent, is the revision the staff member's form opened at; `null` saves without checking it.

## `cic_kp_delete`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_delete`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Deletes a knowledge page for good, then writes it in the activity log.

- Runs when:
  - rest `DELETE /ci/v1/rel/knowledge/{id}`
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_is`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_not_deleted`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_delete`
- Writes:
  - post `ci_knowledge`: deleted for good, with its meta
- Sends:
  - log `knowledge_deleted`: subject 0, the title as detail, only once WordPress deleted the page

## `cic_kp_row`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Builds one page as the Knowledge screen and the list route show it, with its links named and its last save.

- Runs when:
  - rest `POST /ci/v1/rel/knowledge`: and POST /ci/v1/rel/knowledge/{id}, the page's row
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_is`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_by_name`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_list`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_add`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_update`
- Reads:
  - post `ci_knowledge`
  - post-meta `cic_kp_kind`
  - post-meta `cic_kp_by`
  - post-meta `cic_kp_rev`: the page's revision, 0 when there is none
  - post-meta `cic_kp_event`
  - post-meta `cic_kp_expo`
  - post-meta `cic_kp_org`
  - post-meta `cic_ev_start`
  - table `cic_expo_expos`: each linked Expo, through `cic_expo_get()`
- Assumes:
  - Whatever shows the row escapes its title, text and names: they are as written.

## `cic_kp_list`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_list`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Lists every knowledge page as rows, the most recently saved first.

- Runs when:
  - rest `GET /ci/v1/rel/knowledge`
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_sort`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_kp_list`
- Reads:
  - post `ci_knowledge`: status `private`
  - post-meta `cic_kp_event`
  - post-meta `cic_kp_org`

## `cic_kp_for`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_for`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Lists the pages linked to one Event, Expo or Organization, as short rows.

- Runs when:
  - rest `GET /ci/v1/rel/org/{id}`: and every route that answers with an Organization panel, as its `knowledge`
  - call `careers-industry-core/inc/relationships/knowledge.php`: cic_kp_box_list, for the Event box and the Expo section
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_by_name`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_sort`
- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_box_list`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_org_panel`
- Reads:
  - post `ci_knowledge`: status `private`, one meta query on `cic_kp_{kind}`
  - post-meta `cic_kp_kind`
  - post-meta `cic_kp_by`

## `cic_kp_box_list`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_box_list`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_box_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

The list of an Event's or an Expo's knowledge pages, as the Event box and the Expo section show it.

- Runs when:
  - call `careers-industry-core/inc/relationships/knowledge.php`: cic_kp_event_box and cic_kp_expo_section
- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_for`
- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_event_box`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_expo_section`
- Sends:
  - output `the list's markup, returned`: each page's title linking to admin.php?page=cic-knowledge#kn-{id}, or "No knowledge pages about this Event yet." (or Expo), then an Add a page link (admin.php?page=cic-knowledge&kp_event= or &kp_expo=) unless $add is false
- Assumes:
  - The caller has checked Manage relationships: the list holds the pages' titles.

## `cic_kp_event_box_add`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_event_box_add`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_event_box_add` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Adds the Knowledge pages box to an Event's edit screen, for staff only.

- Runs when:
  - hook `add_meta_boxes_ci_event`
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the screens test
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - other `the Knowledge pages box (`cic-knowledge`) in the Event editor's side column`: only for staff with Manage relationships, with the module on

## `cic_kp_event_box`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_event_box`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_event_box` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Draws the Knowledge pages box: the Event's pages and, once the Event has been saved, an Add a page link.

- Runs when:
  - hook `add_meta_boxes_ci_event`: as the callback of the `cic-knowledge` box
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the screens test
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_box_list`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Sends:
  - output `the Knowledge pages box's list`
- Assumes:
  - An auto-draft Event (Events › Add New) gets no Add a page: the tab's Events picker leaves auto-drafts out.

Known quirks:

- **question, open** (`knowledge-event-box-stale-after-first-save`, found relationships phase 10, Task 4): In the block editor, a new Event's Knowledge pages box keeps the auto-draft version (no Add a page) after the first save, until the screen is reloaded.

  The box is drawn by PHP when the edit screen loads, from the post's status then (`auto-draft`). The block editor saves without reloading, so the box isn't drawn again and the missing Add a page stays until a reload. Nothing wrong is shown, but staff may not see why the link is missing.

  Evidence: careers-industry-core/inc/relationships/knowledge.php, `cic_kp_event_box` (the `auto-draft` test).

## `cic_kp_expo_section`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_expo_section`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_expo_section` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Draws the Knowledge pages section of an Expo's screen, for staff only.

- Runs when:
  - call `careers-industry-core/inc/expo/admin.php`: cic_expo_admin_expo, right after the People who took part section
  - test `tests/e2e/specs/49-knowledge-pages.spec.js`: the screens test
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_box_list`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Sends:
  - output `the Knowledge pages section`: heading `#expo-knowledge-h`, list `#expo-knowledge`; nothing without Manage relationships or with the module off
