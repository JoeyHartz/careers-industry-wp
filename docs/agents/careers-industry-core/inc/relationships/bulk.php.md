# careers-industry-core/inc/relationships/bulk.php

Bulk actions, the two routes that change many Organizations or Contacts at once (POST ci/v1/rel/bulk) and bring them back from the Trash (POST ci/v1/rel/untrash). Each record goes through the function the single change uses, and a record the rules refuse is skipped with the reason.

On the Organizations list, staff can select many Organizations and change them in one go: set their Relationship to Prospect, Engaged or Dormant, turn Listed on or off, put them In the Strip or take them out, or move them to the Trash. On the Contacts list, staff can do the same with Contacts: add a tag or remove one, set their Organization, or move them to the Trash. This file holds the two routes that do it on the server, and the rules that decide, record by record, whether the change may happen.

Page: `/codebase/careers-industry-core/inc/relationships/bulk/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

Documented: 12. With facts: 12.

## `cic_rel_bulk_max`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_max`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_bulk_max` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

The most records one Bulk action takes: 5000.

- Runs when:
  - test `dev/checks.php`: the `bulk` checks, lifted and run
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_input`
  - `careers-industry-core/inc/relationships/page.php#cic_rel_page_config`

## `cic_rel_bulk_kinds`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_kinds`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_bulk_kinds` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

The kinds of record the routes change, each with its post type, its Bulk actions and the function that changes one record.

- Runs when:
  - test `dev/checks.php`: the `bulk` checks, lifted and run
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_input`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_route`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_untrash_route`

## `cic_rel_bulk_reasons`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_reasons`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_bulk_reasons` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

The words for why a record was skipped, as staff read them after its name.

- Runs when:
  - test `dev/checks.php`: the `bulk` checks, lifted and run
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_judge`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_untrash_route`

## `cic_rel_bulk_judge`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_judge`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_bulk_judge` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

Decides whether an action may be done to one record, from what is known about it: `''` when it may, else the reason it is skipped.

- Runs when:
  - test `dev/checks.php`: the `bulk judge:` table of cases, and `bulk: a Contact whose Organization its account gives…`
- Calls:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_reasons`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_clean_choice`
  - `careers-industry-core/inc/relationships/trash.php#cic_org_members_reason`
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_untrash_route`

## `cic_rel_bulk_input`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_input`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_bulk_input` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

Checks a request's kind, action, value and IDs, and cleans the value and the IDs: the four as an array, or the 400 error to answer.

- Runs when:
  - test `dev/checks.php`: the `bulk input:` checks
- Calls:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_kinds`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_max`
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_route`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_untrash_route`
- Reads:
  - request `kind, action, value, ids`
- Sends:
  - response `400 cic_rel_bulk_bad`: "Choose a bulk action first." (also for a value the action can't take), "Select at least one row first." or "Too many at once: choose 5000 or fewer."
- Assumes:
  - Whether a Tag or an Organization named by the value exists is checked by the route, not here.

## `cic_rel_bulk_name`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_name`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_bulk_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

A record's name as the answers give it: decoded, "(No name)" when empty, `''` when there is no record of that type.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_untrash_route`
- Reads:
  - post `ci_org, ci_contact`: its type and title

## `cic_rel_bulk_trash_one`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_trash_one`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_bulk_trash_one` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

Moves one record to the Trash, as its own Move to Trash does, and never deletes it for good: it says whether the record moved.

- Runs when:
  - test `dev/checks.php`: the `bulk trash:` checks, read as text
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
- Reads:
  - other `EMPTY_TRASH_DAYS`: WordPress's constant: 0 means the site has no Trash
- Writes:
  - post `ci_org, ci_contact`: moved to the Trash with `wp_trash_post`, never on a site with no Trash
- Assumes:
  - The caller has checked the record exists, is of its kind and that the person may delete it (`cic_rel_bulk_judge`).

## `cic_rel_bulk_org`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_bulk_org` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

Does one Bulk action to one Organization, as the single change does, and says whether it changed, was so already, or was skipped and why.

- Calls:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_reasons`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_judge`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_name`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_trash_one`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_members`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_blocked`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_set`
  - `careers-industry-core/inc/relationships/relationship.php#cic_rel_clean_choice`
  - `careers-industry-core/inc/relationships/trash.php#cic_org_members_reason`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_set_listed`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_set_strip`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_route`
- Reads:
  - post-meta `cic_org_listed, cic_org_level`
  - user-meta `cic_org`: its Members, through `cic_org_members`
- Writes:
  - post-meta `cic_relationship`: through `cic_rel_set`
  - post-meta `cic_org_listed, cic_org_list_req, cic_org_strip`: through `cic_org_set_listed` and `cic_org_set_strip`
  - post `ci_org`: moved to the Trash through `cic_rel_bulk_trash_one`
  - table `wp_cic_log`: `org_public_saved` for a changed Listed or Strip; `org_relationship` through `cic_rel_set`
- Sends:
  - email `org_listing_approved`: through `cic_org_set_listed`, when Turn Listed on approves a waiting request
- Assumes:
  - The route has checked the person is a signed-in Administrator; this checks the capability for the one record.

## `cic_rel_bulk_contact`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_bulk_contact` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

Does one Bulk action to one Contact, as the Contact's side panel does, and says whether it changed, was so already, or was skipped and why.

- Runs when:
  - test `dev/checks.php`: the `bulk contact:` checks, read as text
  - test `tests/e2e/specs/58-contact-bulk-actions.spec.js`
- Calls:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_reasons`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_judge`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_name`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_trash_one`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/connect.php#cic_contact_locked`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_save`
- Called by:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_route`
- Reads:
  - post `ci_contact`: everything stored, through `cic_contact_get`, and its tags (`ci_contact_tag`)
  - post-meta `cic_contact_user`: through `cic_contact_locked`
  - post-meta `cic_contact_org`: read again after Set Organization
- Writes:
  - post `ci_contact`: moved to the Trash through `cic_rel_bulk_trash_one`
  - post-meta `cic_contact_org, cic_contact_past_orgs`: through `cic_rel_contact_save`
  - other `ci_contact_tag terms`: the Contact's tags replaced through `cic_rel_contact_save`
- Sends:
  - event `cic_contact_saved`: through `cic_rel_contact_save`, for a tag or Organization change
- Assumes:
  - The route has checked the value: the Tag exists with exactly that name, and the Organization is '0' or a live one.
  - Nothing is logged, as the panel's Contact save logs nothing.

## `cic_rel_bulk_route`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_route`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_bulk_route` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

Answers `POST ci/v1/rel/bulk`: does the action to each record in turn and says which changed, how many were so already, and which were skipped and why.

- Runs when:
  - rest `POST /ci/v1/rel/bulk`
  - test `tests/e2e/specs/57-bulk-actions.spec.js`
  - test `tests/e2e/specs/58-contact-bulk-actions.spec.js`
- Calls:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_input`
  - `careers-industry-core/inc/relationships/core.php#cic_rel_can`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_is`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_kinds`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_list_requests`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_org`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_contact`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - other `ci_contact_tag terms`: by name with `get_terms`, for Add tag and Remove tag
- Sends:
  - response `{ kind, action, changed: [ { id, name } ], same, skipped: [ { id, name, reason } ] }`: through `cic_rel_private` (no-store); or a 400
  - response `400 cic_rel_bulk_bad`: for Contacts with Manage relationships: "Tag: choose one from the list." or "Organization: choose one from the list."

## `cic_rel_untrash_route`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_untrash_route`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_untrash_route` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

Answers `POST ci/v1/rel/untrash`, the notice's Undo: brings records back from the Trash, each as it was.

- Runs when:
  - rest `POST /ci/v1/rel/untrash`
  - test `tests/e2e/specs/57-bulk-actions.spec.js`
  - test `tests/e2e/specs/58-contact-bulk-actions.spec.js`
- Calls:
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_input`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_kinds`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_name`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_judge`
  - `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_reasons`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_private`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - post `ci_org, ci_contact`: restored with `wp_untrash_post`, to the state `cic_rel_untrash_status` gives
- Sends:
  - response `{ kind, changed: [ { id, name } ], skipped: [ { id, name, reason } ] }`: through `cic_rel_private`; or a 400

## `cic_rel_bulk_routes`

- Id: `careers-industry-core/inc/relationships/bulk.php#cic_rel_bulk_routes`
- Page: `/codebase/careers-industry-core/inc/relationships/bulk/#fn-cic_rel_bulk_routes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/bulk.mdx`)

Registers the two routes, `POST ci/v1/rel/bulk` and `POST ci/v1/rel/untrash`.

- Runs when:
  - hook `rest_api_init`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Both routes take `cic_rel_rest_read` (any signed-in Administrator); each record is checked for its own capability in the callbacks.
