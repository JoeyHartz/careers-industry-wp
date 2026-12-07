# careers-industry-core/inc/relationships/import.php

Exporting Organizations, Contacts and touchpoints as CSV files for Relationships. Which records an export takes, each record's values in its kind's columns (in the form an import accepts), the export itself and its activity log line.

Staff can take every Organization, every Contact or every touchpoint out of the site as a CSV file, to read in a spreadsheet or to change and bring back in. This file builds that file. For each record it works out the value of every column, written the way an import reads it: a Relationship as "Engaged", not `engaged`, a list of tags as `Advisory committee; Alumni board`, an Organization by its name, not its number. So a file exported and imported again changes nothing.

Page: `/codebase/careers-industry-core/inc/relationships/import/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Documented: 5. With facts: 5.

## `cic_imp_bad_kind`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_bad_kind`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_bad_kind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

The refusal for an import or export that doesn't say which kind of record the file holds.

- Calls:
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_export`
- Sends:
  - response `400 cic_invalid with the caller's message`: "Not exported. …" from the export route; with `fields.kind` "Choose what the file holds: Organizations, Contacts or Touchpoints."

## `cic_imp_org_name`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_org_name`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_org_name` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

An Organization's name for a cell, or nothing when it is gone or in the Trash.

- Calls:
  - `careers-industry-core/inc/accounts/core.php#cic_ptitle`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
- Reads:
  - post `ci_org`: its type, status and title

## `cic_imp_ids`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_ids`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_ids` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

The IDs of every record an export of a kind writes, smallest first.

- Calls:
  - `careers-industry-core/inc/accounts/orgs.php#cic_orgs_all`
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_contact_stati`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_export`
- Reads:
  - post `ci_org`: through cic_orgs_all: every status but the Trash
  - post `ci_contact`: in the statuses cic_rel_contact_stati gives: all but the Trash and auto-drafts
  - post `ci_touchpoint`: published only

## `cic_imp_values`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_values`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_values` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

One record's values in its kind's columns, each written the way an import reads it.

- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_columns`
  - `careers-industry-core/inc/accounts/orgs.php#cic_org_get`
  - `careers-industry-core/inc/accounts/org-public.php#cic_org_details`
  - `careers-industry-core/inc/relationships/relationship.php#cic_org_relationship`
  - `careers-industry-core/inc/relationships/contacts.php#cic_contact_get`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_org_name`
  - `careers-industry-core/inc/relationships/touchpoints.php#cic_tp_row`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_export`
- Reads:
  - post `ci_org`
  - post `ci_contact`
  - post `ci_touchpoint`
- Assumes:
  - The caller chose which records to ask about: a Contact in the Trash still has values here.

Known quirks:

- **question, open** (`imp-list-cell-separator-in-a-name`, found relationships phase 5, task 2 (export)): An export joins a Contact's past Organizations and tags with "; ", and nothing stops an Organization name holding a semicolon, or a tag holding a semicolon or a comma (an import splits tags on both), so such a record would not come back the same from its own export.

  The plan's ruling 9 chose semicolons because Organization names can hold commas. A name like "Smith; Jones" is still allowed by `cic_org_create` and the edit screen, and a tag like "Board, alumni" by the Tags screen. Rare at this site's size; the import (Task 3) would report the pieces as Organizations it can't find, or as two tags. Escaping the separator, or refusing it in names and tags, would close it.

  Evidence: careers-industry-core/inc/relationships/import.php, `cic_imp_values` (`implode( '; ', ... )` for `past_organizations` and `tags`); careers-industry-core/inc/relationships/csv.php, `cic_imp_list` (splits on `;`, and on `,` when asked).

## `cic_imp_export`

- Id: `careers-industry-core/inc/relationships/import.php#cic_imp_export`
- Page: `/codebase/careers-industry-core/inc/relationships/import/#fn-cic_imp_export` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/import.mdx`)

Builds the CSV file of every record of a kind and writes the export in the activity log.

- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_columns`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_ids`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
  - `careers-industry-core/inc/relationships/csv.php#cic_csv_write`
- Called by:
  - `careers-industry-core/inc/relationships/rest.php#cic_rel_rest_export`
- Sends:
  - log `rel_export`: subject 0; detail "{Kind label}: {n} rows"; actor `$by`
- Assumes:
  - The caller has checked the person has Manage relationships: the file holds staff-only records.
