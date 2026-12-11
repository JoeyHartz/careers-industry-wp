# careers-industry-core/inc/relationships/knowledge.php

Knowledge pages, staff's How-tos, Policies and Event wrap-ups linked to Events, Expos and Organizations. The private post type, the rules that clean a page and its links, the lists the links are picked from, and the functions that add, change, list, find and delete pages.

A Knowledge page is a page of the School's know-how that staff write for each other: a How-to ("Booking the atrium"), a Policy ("Gifts from partners") or an Event wrap-up ("Spring Expo 2026: what we'd change"). Each has a title, a kind and text, and can be linked to any number of Events, Expos and Organizations. Knowledge pages are staff-only: never on a public page, in a feed, in search, in a public REST answer, in an email or in a privacy export.

Page: `/codebase/careers-industry-core/inc/relationships/knowledge/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Documented: 16. With facts: 16.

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
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_event`: every status but `trash` and `auto-draft`
  - post-meta `cic_ev_start`

## `cic_kp_expos`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_expos`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_expos` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Lists the Expos a page can be linked to: every Expo but the cancelled ones, newest first.

- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_all`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `cic_expo_expos`: through `cic_expo_all()`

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

- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_clean`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_set_links`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `ci_knowledge`: private, the title as title, the text as content, `$by` as author
  - post-meta `cic_kp_kind`
  - post-meta `cic_kp_by`: `$by`
- Assumes:
  - The caller has checked that `$by` has Manage relationships.

## `cic_kp_update`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_update`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_update` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Changes a knowledge page: the fields sent, the links added or removed, and who saved it last.

- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_is`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_clean`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_links_ok`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_set_links`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_insert`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `ci_knowledge`: written on every save, so `post_modified` is the last save
  - post-meta `cic_kp_kind`: only when sent
  - post-meta `cic_kp_by`: `$by`, every save
- Assumes:
  - The caller has checked that `$by` has Manage relationships.

## `cic_kp_delete`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_delete`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_delete` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Deletes a knowledge page for good, then writes it in the activity log.

- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_is`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_missing`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_not_deleted`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `ci_knowledge`: deleted for good, with its meta
- Sends:
  - log `knowledge_deleted`: subject 0, the title as detail, only once WordPress deleted the page

## `cic_kp_row`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Builds one page as the Knowledge tab and the list route show it, with its links named and its last save.

- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_is`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_by_name`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_list`
- Reads:
  - post `ci_knowledge`
  - post-meta `cic_kp_kind`
  - post-meta `cic_kp_by`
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

- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_row`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_sort`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_knowledge`: status `private`
  - post-meta `cic_kp_event`
  - post-meta `cic_kp_org`

## `cic_kp_for`

- Id: `careers-industry-core/inc/relationships/knowledge.php#cic_kp_for`
- Page: `/codebase/careers-industry-core/inc/relationships/knowledge/#fn-cic_kp_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/knowledge.mdx`)

Lists the pages linked to one Event, Expo or Organization, as short rows.

- Calls:
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_by_name`
  - `careers-industry-core/inc/relationships/knowledge.php#cic_kp_sort`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_knowledge`: status `private`, one meta query on `cic_kp_{kind}`
  - post-meta `cic_kp_kind`
  - post-meta `cic_kp_by`
