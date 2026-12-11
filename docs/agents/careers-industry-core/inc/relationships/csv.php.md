# careers-industry-core/inc/relationships/csv.php

Reading and writing CSV for Relationships imports and exports. The five kinds of file and the columns each has, the reader and writer, and the small functions that read one cell (a list, a yes or no, a date, a choice, a number of days, a name to match) and what a row would change on a record. None of it touches WordPress.

Staff can bring Organizations, Contacts, touchpoints, Staff tasks and the steps of Plan templates in from a spreadsheet, and take them out to one. Both ways go through a CSV file: plain text, one record to a line, cells separated by commas. This file is the part that knows about CSV and about nothing else. It says which columns each kind of file has, turns a file's text into rows and rows into a file's text, and reads a single cell. It never reads or writes a record, an option or the database, and it calls no WordPress function, so the import and the export build on it and the checks run it on its own.

Page: `/codebase/careers-industry-core/inc/relationships/csv/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Documented: 12. With facts: 12.

## `cic_imp_columns`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_imp_columns`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_imp_columns` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Every column of each kind of file, in the order of the template and the export, with what it means, what may go in it, and whether an import needs it.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks
- Called by:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_header`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_export`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_values`
- Assumes:
  - `CIC_TP_KINDS` is defined: the kind guide lists its labels.
  - `CIC_PLAN_CHECKS` is defined: the `ticks_when` guide lists its labels.

## `cic_csv_unsafe`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_csv_unsafe`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_csv_unsafe` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Takes back the apostrophe an export puts in front of a cell that starts like a formula.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks
- Called by:
  - `careers-industry-core/inc/relationships/csv.php#cic_csv_parse`

## `cic_csv_parse`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_csv_parse`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_csv_parse` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Turns the text of a CSV file into rows keyed by their spreadsheet row number, tells staff when it had to guess the encoding, and says when the file can't be read.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks
- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_csv_unsafe`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`
- Assumes:
  - The caller has already refused a file over `CIC_IMP_MAX_BYTES` and a plan of more than `CIC_IMP_MAX_ROWS` data rows.
  - Row 1 is the header: a file whose first row is blank is unreadable, even when later rows hold data.

## `cic_csv_write`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_csv_write`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_csv_write` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Turns rows into the text of a CSV file that Excel opens as UTF-8, with formulas made harmless.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks, including the round trip through `cic_csv_parse`
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_csv_safe`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_export`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_csv`

## `cic_imp_header`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_imp_header`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_imp_header` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Says which column each cell of a file's header row is, which names it doesn't know, and which required columns are missing.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks
- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_columns`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan`

## `cic_imp_list`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_imp_list`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_imp_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Splits a cell that holds a list into its parts, without empty parts or repeats.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks
- Called by:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_merge`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`

## `cic_imp_flag`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_imp_flag`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_imp_flag` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Reads a yes or no cell.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`

## `cic_imp_date`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_imp_date`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_imp_date` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Turns a date written as month, day and year into the form the site keeps, and leaves anything else for the touchpoint rules to refuse.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
- Assumes:
  - The caller runs the result through `cic_tp_clean`, which refuses a date that isn't real or is in the future.

## `cic_imp_choice`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_imp_choice`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_imp_choice` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Finds which option a cell names, by its key or its label.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_step`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`

## `cic_imp_offset_cell`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_imp_offset_cell`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_imp_offset_cell` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Reads a `days_from_event` cell: a whole number of days from the event, nothing, or a problem.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_step`

## `cic_imp_name_key`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_imp_name_key`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_imp_name_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Makes a name comparable: lowercase, one space between words, trimmed.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_find`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_lookups`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_own`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_step`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_step_lookups`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_task_key`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_task_lookups`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_write_step`
  - `careers-industry-core/inc/relationships/people.php#cic_people_values`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_add_prospect`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_employers`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_group`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_look`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_match`
  - `careers-industry-core/inc/relationships/saved.php#cic_sj_postings`

## `cic_imp_merge`

- Id: `careers-industry-core/inc/relationships/csv.php#cic_imp_merge`
- Page: `/codebase/careers-industry-core/inc/relationships/csv/#fn-cic_imp_merge` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/csv.mdx`)

Works out what a row would change on a record: fill what is empty, and replace what differs only when asked.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: CSV" checks
- Calls:
  - `careers-industry-core/inc/relationships/csv.php#cic_imp_list`
- Called by:
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_contact`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_org`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_step`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_task`
  - `careers-industry-core/inc/relationships/import.php#cic_imp_plan_tp`
- Assumes:
  - Every value is a string, and a list column holds its parts joined with `; `.
