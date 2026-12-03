# careers-industry-core/inc/reviews/admin.php

The second part of admin.php. What happens when staff press a button on a Review Event's screen or a Settings page, from check-in to the settings save, and the one function that receives every form.

Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Functions: 40. Documented: 40. With facts: 0.

## `cic_rev_settings_clean`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_settings_clean`
- Lines: 22–48, hash `b95a524f70`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_settings_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Checks a Review Event's settings form. It keeps what makes sense, writes a message for each field that doesn't, and keeps every setting the form doesn't show.

- Facts: none recorded yet.

## `cic_rev_admin_url`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_url`
- Lines: 53–55, hash `b52041f394`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_admin_url` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Makes the address of the Portfolio reviews screen: the list, or one Review Event's screen.

- Facts: none recorded yet.

## `cic_rev_get_ev`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_get_ev`
- Lines: 58–60, hash `24c0591b43`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_get_ev` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Reads which Review Event the address asks for, keeping only the characters a Review Event's ID can have.

- Facts: none recorded yet.

## `cic_rev_admin_refusal`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_refusal`
- Lines: 67–72, hash `d93b5d750e`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_admin_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Says why staff can't do something on a Review Event's screen, or `''` when they can. An Event's Review Event can't be shifted or cancelled here, because those belong to its Event.

- Facts: none recorded yet.

## `cic_rev_admin_event_link`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event_link`
- Lines: 75–82, hash `be8b349c01`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_admin_event_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Makes the "Edit the Event" link for an Event's Review Event, or `''` for the Expo's, or when the Event is gone.

- Facts: none recorded yet.

## `cic_rev_clock`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_clock`
- Lines: 85–87, hash `dddabb9f5a`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_clock` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Writes a time of day in Chicago time, like "5:20 pm".

- Facts: none recorded yet.

## `cic_rev_delta_text`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_delta_text`
- Lines: 90–103, hash `7b8a4fca37`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_delta_text` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Says how far a time moved, in words: "30 minutes later", "1 day 2 hours earlier".

- Facts: none recorded yet.

## `cic_rev_format_label`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_format_label`
- Lines: 106–112, hash `2f943406d1`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_format_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Turns an Event Format into the words staff read: In person, Virtual or Hybrid.

- Facts: none recorded yet.

## `cic_rev_status_label`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_status_label`
- Lines: 115–122, hash `85173eed2b`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_status_label` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Turns a Reviewer's sign-up status into the words staff read, like "Waiting for approval".

- Facts: none recorded yet.

## `cic_rev_booked_count`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_booked_count`
- Lines: 125–130, hash `ec9766dbff`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_booked_count` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Counts the booked Review Sessions at a Review Event: all of them, or only those still to come.

- Facts: none recorded yet.

## `cic_rev_reviewers_of`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`
- Lines: 133–138, hash `d0951ddc62`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_reviewers_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Reads every Reviewer of a Review Event, whatever their status, with the ones waiting for approval first.

- Facts: none recorded yet.

## `cic_rev_sessions_of`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_sessions_of`
- Lines: 141–146, hash `dc5b94ab9c`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_sessions_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Reads a Review Event's booked Review Sessions, soonest first.

- Facts: none recorded yet.

## `cic_rev_stats`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_stats`
- Lines: 149–165, hash `3c54003057`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_stats` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Counts what the lists show of one Review Event: Reviewers approved and waiting, Review Sessions booked, and Slots offered.

- Facts: none recorded yet.

## `cic_rev_form`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_form`
- Lines: 168–175, hash `f69314cd2b`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/helpers/#fn-cic_rev_form` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/helpers.mdx`)

Prints the start of a form that sends one staff action: the form's opening tag and its hidden fields. The caller adds the button and closes the form.

- Facts: none recorded yet.

## `cic_rev_checkin`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_checkin`
- Lines: 180–191, hash `c0cb44bcf4`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_checkin` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Marks a booked student as checked in at their Review Session, or takes the mark away. It says whether anything changed.

- Facts: none recorded yet.

## `cic_rev_sync_modes`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_sync_modes`
- Lines: 199–215, hash `a71fba4076`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_sync_modes` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Works out which Reviewers must move to Zoom or into the room after a Review Event's Event Format changes, and the Reviewer Room each one gets.

- Facts: none recorded yet.

## `cic_rev_do_settings`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_settings`
- Lines: 218–278, hash `49c6e4d3ab`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_settings` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Saves a Review Event's settings form and its Event Zoom Link. It refuses a change of Slot length or gap while Review Sessions are booked, and moves Reviewers to Zoom or into the room when the Event Format changes.

- Facts: none recorded yet.

## `cic_rev_do_reviewer`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_reviewer`
- Lines: 281–319, hash `41f01782ce`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_reviewer` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Saves one Reviewer's row of the Reviewers table: in the room or on Zoom, their Reviewer Room, their table and whether they are listed.

- Facts: none recorded yet.

## `cic_rev_do_status`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_status`
- Lines: 322–343, hash `f332c502de`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Approves, declines or reinstates a Reviewer, and says they have been emailed.

- Facts: none recorded yet.

## `cic_rev_reviewer_upcoming`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewer_upcoming`
- Lines: 346–351, hash `28a3aa953b`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_reviewer_upcoming` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Counts a Reviewer's booked Review Sessions that are still to come.

- Facts: none recorded yet.

## `cic_rev_do_move`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_move`
- Lines: 354–361, hash `fd726c912b`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_move` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Moves a booked Review Session to another open cell of the grid: another time, another Reviewer, or both.

- Facts: none recorded yet.

## `cic_rev_do_cancel`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_cancel`
- Lines: 364–370, hash `acad73d867`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_cancel` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Cancels one Review Session for staff, and says the student and the Reviewer were emailed.

- Facts: none recorded yet.

## `cic_rev_do_walkin`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_walkin`
- Lines: 373–391, hash `a75962e10e`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_walkin` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Adds a student, found by their email address, to an open cell of the grid: a walk-in.

- Facts: none recorded yet.

## `cic_rev_do_areas`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_do_areas`
- Lines: 394–411, hash `fb2ac92740`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_do_areas` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Saves the list of Expertise Areas from Settings › Expertise Areas, one per line, without blanks or repeats.

- Facts: none recorded yet.

## `cic_rev_admin_actions`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_actions`
- Lines: 414–496, hash `250005e4b5`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/actions/#fn-cic_rev_admin_actions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/actions.mdx`)

Receives every staff form of Portfolio reviews. It checks who sent it and its nonce, runs the action, keeps the message for the next screen, and sends staff back.

- Facts: none recorded yet.

## `cic_rev_admin_page`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_page`
- Lines: 502–519, hash `d65b39b0cd`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the Portfolio reviews tab: one Review Event's screen when the address names one, otherwise the list.

- Facts: none recorded yet.

## `cic_rev_admin_list`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_list`
- Lines: 522–556, hash `0a2e74c5f7`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the list of Review Events: the upcoming ones with their counts and alerts, then up to 20 past and Cancelled ones.

- Facts: none recorded yet.

## `cic_rev_admin_event`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_event`
- Lines: 559–593, hash `dbb2222e6a`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_event` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws one Review Event's screen: its heading and links, then each part of the screen in turn, and Cancel this Review Event when that is allowed here.

- Facts: none recorded yet.

## `cic_rev_survey_rows`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_rows`
- Lines: 599–604, hash `d261ab4006`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_survey_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Reads the Session Survey answers for a Review Event that staff may see: every answer except the Review Notes.

- Facts: none recorded yet.

## `cic_rev_admin_survey`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_survey`
- Lines: 607–627, hash `c7fb68873e`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_survey` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the Session Survey part of a Review Event's screen: the No-show counts, then a table of every answer staff may see.

- Facts: none recorded yet.

## `cic_rev_admin_alert`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_alert`
- Lines: 634–663, hash `833cfe480e`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_alert` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the alert of a Review Event marked as moved. An Event's says to save the Event. The Expo's says how far it moved, with Shift every time and Cancel buttons.

- Facts: none recorded yet.

## `cic_rev_admin_settings`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_settings`
- Lines: 666–693, hash `ea49b038ea`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_settings` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws a Review Event's settings form: the Event Format, the five numbers, Approval, and the Event Zoom Link.

- Facts: none recorded yet.

## `cic_rev_admin_reviewers`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_reviewers`
- Lines: 696–745, hash `8b661bf5d2`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_reviewers` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the Reviewers table: each Reviewer's details and status, a form for where they review, and the Approve, Decline or Reinstate buttons their status allows.

- Facts: none recorded yet.

## `cic_rev_admin_grid`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_admin_grid`
- Lines: 748–857, hash `d18e8e3368`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/screens/#fn-cic_rev_admin_grid` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/screens.mdx`)

Draws the grid of Reviewers against Slots. Each cell is booked, open or not offered, with the buttons that fit: check in, move and cancel a booked one, or add a walk-in to an open one.

- Facts: none recorded yet.

## `cic_rev_run_rows`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_run_rows`
- Lines: 865–893, hash `2544cad76a`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/run-of-show/#fn-cic_rev_run_rows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/run-of-show.mdx`)

Turns a Review Event's booked Review Sessions into rows for the run-of-show and the CSV, in the order they happen: by time, then by Reviewer Room or table.

- Facts: none recorded yet.

## `cic_rev_print`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_print`
- Lines: 896–913, hash `7d524e68d1`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/run-of-show/#fn-cic_rev_print` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/run-of-show.mdx`)

Prints the run-of-show: a plain page with no dashboard around it, listing each Review Session by time, where it happens, the Reviewer, the student, and a box to tick when the student arrives.

- Facts: none recorded yet.

## `cic_rev_areas_page`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_areas_page`
- Lines: 984–993, hash `dd04dbfe9b`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/settings-pages/#fn-cic_rev_areas_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/settings-pages.mdx`)

Draws Settings › Expertise Areas: one box holding the list, one area per line, and a Save areas button.

- Facts: none recorded yet.

## `cic_rev_survey_row`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_row`
- Lines: 996–1035, hash `850d48f2a3`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/settings-pages/#fn-cic_rev_survey_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/settings-pages.mdx`)

Builds the HTML of one question in the Session Survey editor: its wording, its type, who is asked, whether it is required, its choices, and its Move up, Move down and Delete buttons.

- Facts: none recorded yet.

## `cic_rev_survey_page`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_survey_page`
- Lines: 1038–1067, hash `63dc327509`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/settings-pages/#fn-cic_rev_survey_page` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/settings-pages.mdx`)

Draws Settings › Session Survey: every question as an editable row, Add question, and Save survey. After a save with errors, it shows what staff typed rather than the saved list.

- Facts: none recorded yet.

## `cic_rev_dash`

- Id: `careers-industry-core/inc/reviews/admin.php#cic_rev_dash`
- Lines: 1072–1096, hash `9427185cd2`
- Page: `/codebase/careers-industry-core/inc/reviews/admin/settings-pages/#fn-cic_rev_dash` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/admin/settings-pages.mdx`)

Counts what the dashboard's Portfolio reviews card shows: upcoming Review Events, how many moved, how many have Reviewers waiting for approval, and how many need staff for either reason.

- Facts: none recorded yet.
