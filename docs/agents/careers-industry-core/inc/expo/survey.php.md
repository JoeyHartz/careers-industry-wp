# careers-industry-core/inc/expo/survey.php

The fourth part of survey.php. Reading a survey row, checking its signed link, what the survey page shows, saving the answers once, and the averages a presenter sees.

Page: `/codebase/careers-industry-core/inc/expo/survey/answering/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/answering.mdx`)

Documented: 44. With facts: 44.

## `cic_expo_survey_row_get`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_get`
- Page: `/codebase/careers-industry-core/inc/expo/survey/answering/#fn-cic_expo_survey_row_get` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/answering.mdx`)

Reads one survey row from the database and tidies it: numbers as numbers, groups in their fixed order, the items to rate as a list, and the three times as Unix times.

- Runs when:
  - rest `POST /ci/v1/expo/survey`: the route reads the row again after a save, for its answer
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
- Reads:
  - table `wp_cic_expo_surveys`: one row by id

## `cic_expo_survey_find`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`
- Page: `/codebase/careers-industry-core/inc/expo/survey/answering/#fn-cic_expo_survey_find` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/answering.mdx`)

Finds the survey row a signed link is for. An unknown number and a wrong signature get the same 403, so a guess learns nothing. After 30 bad links in an hour from one connection, the answer is 429.

- Runs when:
  - rest `GET, POST /ci/v1/expo/survey`: with the `survey` and `sig` parameters, before anything else
- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_get`
  - `careers-industry-core/inc/helpers.php#cic_verify`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_bad`
  - `careers-industry-core/inc/helpers.php#cic_rate_ok`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_check`
- Reads:
  - request `survey, sig`: passed in by the route
  - transient `cic_rl_expo_survey_bad_<md5 of the IP address>`: the count of bad links from this connection, through `cic_rate_ok`
- Writes:
  - transient `cic_rl_expo_survey_bad_<md5 of the IP address>`: one more on each bad link, kept for an hour from the last one, through `cic_rate_ok`; not raised once it reaches 30
- Sends:
  - response `the row, or a WP_Error`: 403 `cic_expo_survey_bad` for an unknown id or a wrong signature alike; 429 `cic_expo_slow` once 30 bad links were counted

## `cic_expo_survey_check`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_check`
- Page: `/codebase/careers-industry-core/inc/expo/survey/answering/#fn-cic_expo_survey_check` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/answering.mdx`)

The same as cic_expo_survey_find, but `null` in place of the error. Nothing in the plugin or the theme calls it.

- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Nothing calls it: both `/ci/v1/expo/survey` routes call `cic_expo_survey_find` themselves.

Known quirks:

- **dead-code, open** (`expo-survey-check-never-called`, found batch 2 (Expo)): Nothing calls `cic_expo_survey_check`. Both `/ci/v1/expo/survey` routes in rest.php call `cic_expo_survey_find` directly.

  It is a thin wrapper that turns the WP_Error into null. If something called it, a bad link would still count against the connection's rate limit through `cic_rate_ok`.

  Evidence: grep -rn 'cic_expo_survey_check' over the whole repository, outside docs/, finds only its definition in survey.php. The GET and POST callbacks of register_rest_route( 'ci/v1', '/expo/survey' ) in rest.php both call cic_expo_survey_find( absint( survey ), cic_rev_str( sig ) ).

## `cic_expo_survey_bad`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_bad`
- Page: `/codebase/careers-industry-core/inc/expo/survey/answering/#fn-cic_expo_survey_bad` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/answering.mdx`)

The error a bad survey link gets: 403 with "That survey link isn't valid. Use the link in your email.", or 429 with "Too many tries. Try again later."

- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_find`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
- Sends:
  - response `403 cic_expo_survey_bad, or 429 cic_expo_slow`: returned as a `WP_Error`; `careers-industry/assets/js/sections/expo-live.js` looks for `cic_expo_survey_bad`

## `cic_expo_survey_row_items`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_items`
- Page: `/codebase/careers-industry-core/inc/expo/survey/answering/#fn-cic_expo_survey_row_items` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/answering.mdx`)

The Program Items a survey row rates, as they are now: only those still published in its Expo, each with its title and format.

- Calls:
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_view`
- Reads:
  - table `wp_cic_expo_items`: each snapshot item, through `cic_expo_item`; kept only while published and of the row's Expo

## `cic_expo_survey_row_questions`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_questions`
- Page: `/codebase/careers-industry-core/inc/expo/survey/answering/#fn-cic_expo_survey_row_questions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/answering.mdx`)

The questions one survey row is asked: those of its Expo's frozen list that are meant for any of its groups, each once.

- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_for`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_questions`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_view`

## `cic_expo_survey_view`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_view`
- Page: `/codebase/careers-industry-core/inc/expo/survey/answering/#fn-cic_expo_survey_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/answering.mdx`)

What the survey page needs: the Expo's title, the person's name, whether they have answered, whether the survey has closed, and, while it is open, their questions and the items they rate.

- Runs when:
  - rest `GET, POST /ci/v1/expo/survey`: what the route answers (after a POST's save too)
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_open`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_questions`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_items`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_expos`: the Expo's title and questions, through `cic_expo_get`
  - table `wp_cic_expo_items`: the items to rate, through `cic_expo_survey_row_items`
- Sends:
  - response `{ expo, name, done, closed, questions, items }`: the route sends it through `cic_expo_private_any` (not cached); `questions` and `items` are empty once answered, closed, or when the Expo is gone

## `cic_expo_survey_save`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_save`
- Page: `/codebase/careers-industry-core/inc/expo/survey/answering/#fn-cic_expo_survey_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/answering.mdx`)

Saves one person's answers, once. Under the row's lock it checks each answer, then writes one answers row per question answered and one per item rated, and marks the survey answered, all in one transaction.

- Runs when:
  - rest `POST /ci/v1/expo/survey`: with `answers` and `ratings` from the body (`[]` when either is not a list)
- Calls:
  - `careers-industry-core/inc/helpers.php#cic_lock`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_bad`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_open`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_questions`
  - `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_value`
  - `careers-industry-core/inc/accounts/rest.php#cic_bad`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_items`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/helpers.php#cic_unlock`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `answers, ratings`: question id => value, item id => 1–5
  - table `wp_cic_expo_surveys`: the row again, under the lock
  - table `wp_cic_expo_expos`: the row's Expo, for its questions, through `cic_expo_get`
  - table `wp_cic_expo_items`: the row's items as they are now, through `cic_expo_survey_row_items`
- Writes:
  - other `expo_survey_<id>`: a lock through `cic_lock`, waiting up to 5 seconds; let go in `finally`
  - table `wp_cic_expo_answers`: one row per question answered (`q_id` cut to 24 characters, the wording cut to 255, the type, the value) and one per item rated (`q_id` `item`, the item's title, `rating`, its id); deleted again when a write fails
  - table `wp_cic_expo_surveys`: `answered` set, only where it was still empty; all in one transaction with the answers
- Sends:
  - response `true, or a WP_Error`: 503 `cic_expo_busy`, 403 `cic_expo_survey_bad`, 409 `cic_expo_survey_done`, 410 `cic_expo_survey_closed`, 400 `cic_invalid` with `fields`, 500 `cic_expo_survey_failed`
- Assumes:
  - The route has checked the signed link with `cic_expo_survey_find`; `$row` is only used for its id.

## `cic_expo_item_ratings`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_item_ratings`
- Page: `/codebase/careers-industry-core/inc/expo/survey/answering/#fn-cic_expo_item_ratings` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/answering.mdx`)

Every 1 to 5 rating one Program Item was given in its Expo's survey.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_presenter_ratings`
- Reads:
  - table `wp_cic_expo_answers`: `value` of every row with `q_id` `item` for this item and Expo

## `cic_expo_presenter_ratings`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_presenter_ratings`
- Page: `/codebase/careers-industry-core/inc/expo/survey/answering/#fn-cic_expo_presenter_ratings` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/answering.mdx`)

A presenter's averages: each published Program Item they present, with how many rated it and its average, shown only from 3 ratings. Nothing until the survey has gone out.

- Runs when:
  - rest `GET /ci/v1/expo/survey/ratings`: for the signed-in person and the current Expo
- Calls:
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_roles`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_rating_summary`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_item_ratings`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_expo_people`: the person's roles, through `cic_expo_roles`
  - table `wp_cic_expo_answers`: each item's ratings, through `cic_expo_item_ratings`
- Sends:
  - response `[ { id, title, format, count, average } ]`: `average` is null below 3 ratings; `[]` before the survey went out

## `cic_expo_survey_group_label`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_group_label`
- Page: `/codebase/careers-industry-core/inc/expo/survey/editor/#fn-cic_expo_survey_group_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/editor.mdx`)

Gives the name staff read for each of the five survey groups, like "Exhibitors" for `exhibitor`.

- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_groups_text`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row`
- Assumes:
  - PURE. An unknown group is shown with its first letter in capitals.

## `cic_expo_survey_row`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row`
- Page: `/codebase/careers-industry-core/inc/expo/survey/editor/#fn-cic_expo_survey_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/editor.mdx`)

Builds the HTML of one question's row in the editor: its wording, type, Required box, groups, choices and buttons.

- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_group_label`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_list_html`
- Sends:
  - output `one `<li class="cic-sv__row">` of the editor`: returned as a string, not printed: the hidden id, wording, type, Required, the five groups, the choices box (hidden unless the type is `choice`) and the Move up, Move down and Delete buttons that `careers-industry-core/assets/admin.js` drives
- Assumes:
  - `$q` has `id`, `label` and `type`; every value is escaped where it is put in the markup.

## `cic_expo_survey_list_html`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_list_html`
- Page: `/codebase/careers-industry-core/inc/expo/survey/editor/#fn-cic_expo_survey_list_html` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/editor.mdx`)

Prints the editor's list of rows, and a hidden blank row that Add question copies.

- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_global`
- Sends:
  - output `the editor's list`: an `<ol data-cic-sv-list>` with one row per question, then `<template id="cic-sv-new">` holding a blank Short answer row with every group ticked and the key `__K__`

## `cic_expo_survey_draft`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft`
- Page: `/codebase/careers-industry-core/inc/expo/survey/editor/#fn-cic_expo_survey_draft` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/editor.mdx`)

Reads back the edits a failed save kept, once, and forgets them.

- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft_key`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_global`
- Reads:
  - transient `cic_expo_survey_draft_<user id>_<Expo id>`
- Writes:
  - transient `cic_expo_survey_draft_<user id>_<Expo id>`: deleted once read, so the kept edits show only once

## `cic_expo_admin_survey_global`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_global`
- Page: `/codebase/careers-industry-core/inc/expo/survey/editor/#fn-cic_expo_admin_survey_global` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/editor.mdx`)

Draws the Expo Survey questions screen, where staff edit the global list new Expos start with.

- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_global`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_url`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_list_html`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_page`
- Sends:
  - output `the Expo Survey questions screen`: a link back to All Expos, the heading, a description, the `survey_global` form with the editor, and Add question and Save survey

## `cic_expo_admin_survey`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey`
- Page: `/codebase/careers-industry-core/inc/expo/survey/editor/#fn-cic_expo_admin_survey` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/editor.mdx`)

Draws the Expo Survey section of an Expo's screen: its status, then either the editor or, once it is sent, the frozen questions and the results.

- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rate`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_questions`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_status`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_groups_text`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_results`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_form`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_list_html`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_expo`
- Sends:
  - output `the Expo Survey section of an Expo's screen`: `#expo-survey-h` and `#expo-survey`: the status line (not for a cancelled Expo); once sent or for a cancelled Expo, a notice, the questions as a list and, once sent, the results; otherwise the `survey_save` form with the rating box and the editor
- Assumes:
  - `$e` is a decoded Expo row; only `cic_expo_admin_expo` draws it.

## `cic_expo_erase_after`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_erase_after`
- Page: `/codebase/careers-industry-core/inc/expo/survey/personal-data/#fn-cic_expo_erase_after` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/personal-data.mdx`)

Erases one person's Expo Survey rows, answers first, found by account and by email address, and their Return Invitation rows, found by account. Each Expo is changed under its own lock, one at a time.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
- Called by:
  - `careers-industry-core/inc/accounts/core.php#cic_acct_delete_user_data`
  - `careers-industry-core/inc/privacy.php#cic_priv_groups`
- Reads:
  - table `wp_users`: the account's own `user_email`, through `get_userdata`
  - table `wp_cic_expo_surveys`: the Expos and rows of the person, by account and by lowercased email
  - table `wp_cic_expo_returns`: the Expos with a Return Invitation row for the account
- Writes:
  - other `expo_<id>`: each Expo's lock in turn, through `cic_expo_locked`; with `$must`, a busy Expo is changed without it
  - table `wp_cic_expo_answers`: deleted for each of the person's survey rows
  - table `wp_cic_expo_surveys`: the person's rows deleted
  - table `wp_cic_expo_returns`: the account's rows deleted (by account only: the table has no email)
- Assumes:
  - The opt-out user meta is kept; `$busy` reports any Expo left alone because it was busy (never with `$must`).

## `cic_expo_survey_defaults`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_defaults`
- Page: `/codebase/careers-industry-core/inc/expo/survey/questions/#fn-cic_expo_survey_defaults` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/questions.mdx`)

The six starting questions, in order, before staff change anything.

- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_global`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_global`
- Assumes:
  - PURE. Six starting questions, each with `options` `[]`; the last is asked of every group in `CIC_EXPO_SURVEY_GROUPS`.

## `cic_expo_survey_global`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_global`
- Page: `/codebase/careers-industry-core/inc/expo/survey/questions/#fn-cic_expo_survey_global` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/questions.mdx`)

Reads the global list of questions, or the starting questions when staff haven't saved one.

- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_defaults`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_do_new`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_global`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_questions`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Reads:
  - option `cic_expo_survey`: the global list; the starting questions when it is missing, empty or not an array

## `cic_expo_survey_questions`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_questions`
- Page: `/codebase/careers-industry-core/inc/expo/survey/questions/#fn-cic_expo_survey_questions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/questions.mdx`)

Gives one Expo's questions: its own list when it has one, else the global list.

- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_global`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_row_questions`
- Reads:
  - option `cic_expo_survey`: through `cic_expo_survey_global`, only when the Expo has no list of its own
- Assumes:
  - `$expo['settings']` is already decoded (as `cic_expo_get` gives it); an Expo's own list is `settings.survey`.

## `cic_expo_survey_rate`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rate`
- Page: `/codebase/careers-industry-core/inc/expo/survey/questions/#fn-cic_expo_survey_rate` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/questions.mdx`)

Says whether people rate the Program Items in this Expo's survey. It is on unless staff turned it off.

- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Assumes:
  - PURE. A missing `settings.survey_rate` means Program Items are rated.

## `cic_expo_survey_from_post`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_from_post`
- Page: `/codebase/careers-industry-core/inc/expo/survey/questions/#fn-cic_expo_survey_from_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/questions.mdx`)

Turns the editor's form fields into a plain list of questions, in the order the rows were sent.

- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rows_check`
- Reads:
  - request `q`: the editor's rows, `q[key][id|type|label|options|required|groups]`, as passed in by the caller
- Assumes:
  - PURE. Anything that is not a list, and any row that is not a list, is dropped; nothing is checked here (`cic_expo_survey_clean` does that).

## `cic_expo_survey_draft_key`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft_key`
- Page: `/codebase/careers-industry-core/inc/expo/survey/questions/#fn-cic_expo_survey_draft_key` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/questions.mdx`)

Makes the name under which a failed save keeps one person's edits for a while: one for each person and Expo.

- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_global`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft`
- Assumes:
  - The key names the signed-in person (`get_current_user_id()`), so one person's kept edits are never shown to another.

## `cic_expo_survey_rows_check`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rows_check`
- Page: `/codebase/careers-industry-core/inc/expo/survey/questions/#fn-cic_expo_survey_rows_check` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/questions.mdx`)

Checks the editor's rows. It hands back the cleaned questions and a list of problems, and a list with no questions is a problem too.

- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_clean`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_from_post`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_global`

## `cic_expo_do_survey_global`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_global`
- Page: `/codebase/careers-industry-core/inc/expo/survey/questions/#fn-cic_expo_do_survey_global` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/questions.mdx`)

Saves the global list from staff's editor. On errors it saves nothing and keeps staff's edits for the screen.

- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rows_check`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft_key`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_defaults`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Writes:
  - option `cic_expo_survey`: the clean list, not autoloaded; deleted instead when the list is exactly the starting questions
  - transient `cic_expo_survey_draft_<user id>_0`: the cleaned rows and `true`, for 10 minutes, when there are errors; nothing else is saved then
- Sends:
  - response `[ ok, message ]`: `[ true, 'Saved. N questions. New Expos start with these.' ]` or `[ false, 'Not saved. ' + the errors ]`
- Assumes:
  - The caller (`cic_expo_admin_actions`) has checked the person may manage the site and the `cic_expo_survey_global` nonce.

## `cic_expo_do_survey_expo`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_do_survey_expo`
- Page: `/codebase/careers-industry-core/inc/expo/survey/questions/#fn-cic_expo_do_survey_expo` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/questions.mdx`)

Saves one Expo's questions and whether Program Items are rated. It refuses once the survey has gone out, and for a cancelled Expo.

- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rows_check`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_draft_key`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_error_text`
- Called by:
  - `careers-industry-core/inc/expo/admin.php#cic_expo_admin_actions`
- Reads:
  - table `wp_cic_expo_expos`: the Expo, read again under its lock: `settings.survey_sent` and `status`
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked` (waits up to 10 seconds)
  - table `wp_cic_expo_expos`: `settings.survey` and `settings.survey_rate`, merged over the other settings by `cic_expo_save`
  - transient `cic_expo_survey_draft_<user id>_<Expo id>`: the cleaned rows and the rating choice, for 10 minutes, when there are errors
  - transient `cic_expo_front`: deleted by `cic_expo_save`
- Sends:
  - response `[ ok, message ]`: refused with `CIC_EXPO_SURVEY_SENT` once the survey went out, `CIC_EXPO_CANCELLED` for a cancelled Expo, the lock's busy message, or `'Not saved. '` and the errors
- Assumes:
  - The caller (`cic_expo_admin_actions`) has checked the person may manage the site and the `cic_expo_survey_save` nonce.
  - `CIC_EXPO_CANCELLED` is defined by `admin.php`, which is loaded before an action can run.

## `cic_expo_survey_summary`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_summary`
- Page: `/codebase/careers-industry-core/inc/expo/survey/results/#fn-cic_expo_survey_summary` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/results.mdx`)

One question's summary for staff: the average for a rating question, a count per answer for yes/no and choice questions, and nothing for text.

- Calls:
  - `careers-industry-core/inc/expo/rules.php#cic_expo_rating_summary`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`
- Assumes:
  - PURE. Yes/no and choice values count only when they match an option exactly; short and long answers have no summary.

## `cic_expo_survey_results`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`
- Page: `/codebase/careers-industry-core/inc/expo/survey/results/#fn-cic_expo_survey_results` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/results.mdx`)

Gathers an Expo's survey results: how many were sent and answered, when the reminder went, each question's count and summary, each rated item's count and average, and every answer with who gave it.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: a test-only route reads whose answers staff still see
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_questions`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_summary`
  - `careers-industry-core/inc/expo/program.php#cic_expo_item`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_rating_summary`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_csv`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_status`
- Reads:
  - table `wp_cic_expo_surveys`: `id, items, answered` for the counts and the items to rate; `name, email, grps` joined to each answer
  - table `wp_cic_expo_answers`: every answer of the Expo, by name, then survey row, then as answered
  - table `wp_cic_expo_items`: each rated item's title now, through `cic_expo_item`

## `cic_expo_survey_summary_text`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_summary_text`
- Page: `/codebase/careers-industry-core/inc/expo/survey/results/#fn-cic_expo_survey_summary_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/results.mdx`)

A question's summary in words, as staff read it: "Average 4.3", "Yes 3 · No 1", "Lunch 2 · Coffee 0", or nothing for text.

- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_results`
- Assumes:
  - PURE. `$q` is one of `cic_expo_survey_results`' questions, with `type` and `summary`.

## `cic_expo_survey_groups_text`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_groups_text`
- Page: `/codebase/careers-industry-core/inc/expo/survey/results/#fn-cic_expo_survey_groups_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/results.mdx`)

A person's or a question's groups in words, as staff read them: "Alumni, Exhibitors, Presenters".

- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_group_label`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_results`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_csv`

## `cic_expo_survey_status`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_status`
- Page: `/codebase/careers-industry-core/inc/expo/survey/results/#fn-cic_expo_survey_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/results.mdx`)

The survey's status line on the Expo's screen: when it goes out, or that its week has passed; then, once sent, when and to how many, how many answered, and the reminder's date.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_local_at`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey`
- Assumes:
  - Before sending it promises 9:00 the day after the Expo ends without looking at the Expo's status: a draft Expo is never sent one.

Known quirks:

- **question, open** (`expo-survey-status-date-on-draft`, found batch 2 (Expo)): Before the survey is sent, the status line says "Goes out <date> 9:00 am" for every status except Cancelled, Draft included. But only Published or Past Expos are ever surveyed.

  On a draft Expo's screen, staff see a send date. The survey won't go out on that date unless they publish the Expo first. The results page documents what the code does.

  Evidence: cic_expo_survey_status checks only settings.survey_sent and the 7-day window from cic_expo_local_at( end_ts, 1, 9 ). It never looks at status. cic_expo_admin_survey shows the line whenever status isn't 'cancelled', and cic_expo_admin_expo draws that section for every Expo. cic_expo_hourly_tick and cic_expo_milestone_claim skip any Expo that isn't 'published' or 'past'.

## `cic_expo_admin_survey_results`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey_results`
- Page: `/codebase/careers-industry-core/inc/expo/survey/results/#fn-cic_expo_admin_survey_results` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/results.mdx`)

Draws the results under a sent survey: a table of answers by question, a table of Program Item ratings, a table of every answer, and the "Download answers CSV" button.

- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_summary_text`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_groups_text`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_admin_survey`
- Sends:
  - output `three tables and the CSV button`: `#expo-survey-questions`, `#expo-survey-items` and `#expo-survey-answers`, then `#expo-survey-csv`, a link to `admin-post.php?action=cic_expo_survey_csv&expo=<id>` with a `cic_expo_survey_csv` nonce

## `cic_expo_survey_csv`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_csv`
- Page: `/codebase/careers-industry-core/inc/expo/survey/results/#fn-cic_expo_survey_csv` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/results.mdx`)

Sends the answers CSV: one row per answer, item ratings included, so a spreadsheet opens it with every character right and no cell able to run as a formula.

- Runs when:
  - admin `admin_post_cic_expo_survey_csv`: an anonymous function in this file checks `manage_options`, the nonce and the Expo, then calls it and exits
- Calls:
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_results`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_groups_text`
  - `careers-industry-core/inc/helpers.php#cic_csv_safe`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - request `expo`: read by the anonymous function, which passes it in
- Sends:
  - header `Content-Type: text/csv; charset=utf-8`: with WordPress's no-cache headers and `Content-Disposition: attachment; filename="illinois-design-expo-survey-<start date>.csv"`
  - output `the answers CSV`: a UTF-8 byte order mark, a header row, then one row per answer, every cell through `cic_csv_safe`

## `cic_expo_hourly_tick`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`
- Page: `/codebase/careers-industry-core/inc/expo/survey/results/#fn-cic_expo_hourly_tick` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/results.mdx`)

The hourly job's work: for each Published or Past Expo, sends the day-before email, the survey and its reminder, each when its rule says it is due and it hasn't gone yet.

- Runs when:
  - test `tests/e2e/mu-plugins/ci-e2e.php`: a test-only route runs it at a chosen time
- Calls:
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_all`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_day_before_due`
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_due`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_remind_due`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_hourly`
- Reads:
  - table `wp_cic_expo_expos`: every Expo, through `cic_expo_all`: `status`, `start_ts`, `end_ts` and the `day_before_sent`, `survey_sent` and `survey_reminded` milestones
- Sends:
  - email `The day before the Expo, Expo Survey, Expo Survey reminder`: through `cic_expo_day_before_send`, `cic_expo_survey_send` and `cic_expo_survey_remind`, each when due

## `cic_expo_hourly`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_hourly`
- Page: `/codebase/careers-industry-core/inc/expo/survey/results/#fn-cic_expo_hourly` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/results.mdx`)

The hourly job itself: runs cic_expo_hourly_tick with the time now.

- Runs when:
  - cron `cic_expo_hourly`: scheduled hourly at `init` by an anonymous function in this file, first run 10 minutes later
- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_expo_milestone_claim`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`
- Page: `/codebase/careers-industry-core/inc/expo/survey/sending/#fn-cic_expo_milestone_claim` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/sending.mdx`)

Claims one of an Expo's one-off milestones under its lock, so only one run does the work. The work and the claim are kept together, or neither is.

- Runs when:
  - test `dev/checks.php`: its source is read by the Q5 checks
- Calls:
  - `careers-industry-core/inc/expo/registrations.php#cic_expo_locked`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_save`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_front_bust`
- Called by:
  - `careers-industry-core/inc/expo/day.php#cic_expo_day_before_send`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Reads:
  - table `wp_cic_expo_expos`: the Expo, read under its lock: `status` and `settings[$key]`
- Writes:
  - other `expo_<id>`: the Expo's lock, through `cic_expo_locked`
  - table `wp_cic_expo_expos`: `settings[$key]` set to `$now`, with whatever `$inside` returns, inside one `START TRANSACTION` … `COMMIT`; `ROLLBACK` when `$inside` or the save fails
  - transient `cic_expo_front`: deleted (`cic_expo_front_bust`) whether the claim held or not
- Assumes:
  - Only a `published` or `past` Expo can claim a milestone.
  - The caller does not hold the reviews lock (the docblock says never to call it then).
  - The database's tables take part in transactions; `cic_expo_survey_send` also deletes its own rows by hand for one that doesn't.

## `cic_expo_survey_chosen`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`
- Page: `/codebase/careers-industry-core/inc/expo/survey/sending/#fn-cic_expo_survey_chosen` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/sending.mdx`)

Works out, for the whole Expo at once, which Program Items each person rates: the published ones they chose or hold a Workshop Place in, but not the ones they present.

- Runs when:
  - test `dev/checks.php`: lifted and run by the P7 checks against a stand-in database
- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
  - `careers-industry-core/inc/expo/myexpo.php#cic_expo_verified_email`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Reads:
  - table `wp_cic_expo_choices`: status `chosen` or `place`, for this Expo
  - table `wp_cic_expo_items`: published items only
  - table `wp_cic_expo_entries`: each item's Schedule Entry, for the order (an item with no entry is left out by the join)
  - table `wp_cic_expo_people`: presenters, and Panelists and moderators who accepted

## `cic_expo_survey_items`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_items`
- Page: `/codebase/careers-industry-core/inc/expo/survey/sending/#fn-cic_expo_survey_items` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/sending.mdx`)

Picks one person's Program Items to rate out of the whole Expo's list. A Representative without an account rates none.

- Runs when:
  - test `dev/checks.php`: lifted and run by the P7 checks
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Assumes:
  - PURE. A person row with no `user_id` (a Representative without an account) rates nothing.

## `cic_expo_survey_link`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_link`
- Page: `/codebase/careers-industry-core/inc/expo/survey/sending/#fn-cic_expo_survey_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/sending.mdx`)

Makes a survey row's own link: the My Expo page with the row's number and a signature that proves the link came from the site.

- Calls:
  - `careers-industry-core/inc/helpers.php#cic_sign`
  - `careers-industry-core/inc/expo/notify.php#cic_expo_my_page_url`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_mail`
- Reads:
  - option `ci_pages`: through `cic_expo_my_page_url`, to find the My Expo page
- Assumes:
  - The signature covers `expo-survey|<id>|<email>`, so the row's email must not change after the link is sent.

## `cic_expo_survey_first`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_first`
- Page: `/codebase/careers-industry-core/inc/expo/survey/sending/#fn-cic_expo_survey_first` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/sending.mdx`)

Picks the first name a survey email greets: the account's first name, or the first word of the name given, or "there".

- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_mail`
- Reads:
  - table `wp_users`: the account's `display_name`, through `get_userdata`
  - user-meta `first_name`: when the row has an account

## `cic_expo_survey_mail`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_mail`
- Page: `/codebase/careers-industry-core/inc/expo/survey/sending/#fn-cic_expo_survey_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/sending.mdx`)

Puts one survey email, or one reminder, into the mail queue for a survey row.

- Runs when:
  - test `dev/checks.php`: its source is read by a Q5 check
- Calls:
  - `careers-industry-core/inc/emails.php#cic_email_queue`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_first`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_link`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Writes:
  - table `wp_cic_mailq`: the queued email, through `cic_email_queue`
- Sends:
  - email `Expo Survey (the day after), or Expo Survey reminder`: `expo_survey` or `expo_survey_reminder`, whichever `$id` names, with `first`, `expo`, `survey_url` and `closes` (30 days after `settings.survey_sent`, in Chicago)

## `cic_expo_survey_rows`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rows`
- Page: `/codebase/careers-industry-core/inc/expo/survey/sending/#fn-cic_expo_survey_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/sending.mdx`)

Reads an Expo's survey rows: every one, or only those with no answer yet.

- Calls:
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Reads:
  - table `wp_cic_expo_surveys`: `id, user_id, rep_id, email, name`, in id order; only `answered IS NULL` when `$unanswered`

## `cic_expo_survey_send`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_send`
- Page: `/codebase/careers-industry-core/inc/expo/survey/sending/#fn-cic_expo_survey_send` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/sending.mdx`)

Sends the Expo Survey, once. Under the Expo's lock it makes one survey row per person in a survey group, queues one email to each, freezes the questions and marks the survey sent, all in one transaction.

- Runs when:
  - test `dev/checks.php`: its source is read by the Q5 and P7 checks
- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_due`
  - `careers-industry-core/inc/events.php#cic_ev_tz`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rate`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_chosen`
  - `careers-industry-core/inc/expo/day.php#cic_expo_people`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_groups`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_person_email`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_items`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rows`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_mail`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_global`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`
- Reads:
  - table `wp_cic_expo_surveys`: every row of the Expo, to email
- Writes:
  - table `wp_cic_expo_surveys`: one `INSERT IGNORE` row per person in a survey group (one per address: a duplicate is skipped); this attempt's rows deleted again when one fails or an email isn't queued
  - table `wp_cic_expo_expos`: `settings.survey_sent` = `$now`, and `settings.survey` = the global list when the Expo had none, through `cic_expo_milestone_claim`
  - table `wp_cic_mailq`: one `expo_survey` per row with an email address
  - table `wp_cic_log`: `expo_survey_sent` with how many were emailed, or `expo_survey_failed` with why
- Sends:
  - email `Expo Survey (the day after)`: `expo_survey`, queued inside the claim's locked step and transaction
- Assumes:
  - The caller has seen the survey is due and unsent; `cic_expo_milestone_claim` checks both again under the lock.

## `cic_expo_survey_remind`

- Id: `careers-industry-core/inc/expo/survey.php#cic_expo_survey_remind`
- Page: `/codebase/careers-industry-core/inc/expo/survey/sending/#fn-cic_expo_survey_remind` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/expo/survey/sending.mdx`)

Sends the survey's one reminder, three days after it went out, to everyone who hasn't answered. Like the survey, it is claimed once under the Expo's lock.

- Runs when:
  - test `dev/checks.php`: its source is read by the Q5 checks
- Calls:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_milestone_claim`
  - `careers-industry-core/inc/expo/rules.php#cic_expo_survey_remind_due`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_rows`
  - `careers-industry-core/inc/expo/schema.php#cic_expo_tables`
  - `careers-industry-core/inc/expo/survey.php#cic_expo_survey_mail`
  - `careers-industry-core/inc/accounts/core.php#cic_log`
- Called by:
  - `careers-industry-core/inc/expo/survey.php#cic_expo_hourly_tick`
- Reads:
  - table `wp_cic_expo_surveys`: the rows with no answer yet
- Writes:
  - table `wp_cic_expo_surveys`: `reminded` = `$now` on every unanswered row
  - table `wp_cic_expo_expos`: `settings.survey_reminded` = `$now`, through `cic_expo_milestone_claim`
  - table `wp_cic_mailq`: one `expo_survey_reminder` per unanswered row with an email address
  - table `wp_cic_log`: `expo_survey_reminded` with how many were emailed
- Sends:
  - email `Expo Survey reminder (three days on, if unanswered)`: `expo_survey_reminder`, queued inside the claim's locked step and transaction
