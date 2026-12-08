# careers-industry-core/inc/relationships/plan-follow.php

An Event plan follows its Event or Expo. Moving the date moves the plan's open steps by the same number of days, and a step with a check ticks itself once the check is met, when the Event, Expo, Table Registration or Reviewer changes and in a daily sweep.

An Event plan is the list of Staff tasks copied from a Plan template for one Event or Expo, each due a number of days before or after the event. This file keeps a plan in step with its Event or Expo, with no staff action:

Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

Documented: 12. With facts: 12.

## `cic_plan_open_steps`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_open_steps`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_open_steps` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

Lists the open plan steps about one Event or Expo, oldest first, optionally only those with a check.

- Called by:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_moved`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Reads:
  - post `ci_task`: published, about the Event or Expo, with cic_task_tpl, open
  - post-meta `cic_task_event, cic_task_expo, cic_task_tpl, cic_task_status, cic_task_check`
- Assumes:
  - Reads the steps' post meta into the cache in one query, for the callers' loops.

## `cic_plan_moved`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_moved`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_moved` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

Moves an Event's or Expo's open plan steps when its day changes: each due date by the same number of days, and a step with days from the event but no due date gets one when the Event first has a date.

- Calls:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_open_steps`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_day_delta`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_shift`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_due`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Called by:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_event_saved`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_expo_saved`
- Reads:
  - post-meta `cic_task_due`
  - post-meta `cic_task_offset`: only when the Event had no date
- Writes:
  - post-meta `cic_task_due`: through cic_task_update, by 0, $spawn false; which also clears cic_task_overdue_mailed
- Assumes:
  - Nothing moves for the same day, a removed date, a done step or a task that isn't a plan step.
  - With no old day, a step staff gave a due date keeps it; with an old day, a step with no due date stays without one.
  - A date removed and then set again leaves the due dates computed from the old date: from no old day it fills only steps with no due date.

Known quirks:

- **question, open** (`plan-moved-date-removed-then-set-keeps-old-dues`, found relationships phase 7, task 4 review): Removing an Event's or Expo's date and then setting a new one leaves its open plan steps due on the dates the old date gave them.

  Removing the date moves nothing (`$to_day` empty). The next save comes from no old day, so `$days` is 0 and only a step with no due date gets one (`cic_plan_due` from `cic_task_offset`); a step whose due date was computed from the removed date keeps it, as does any date staff gave it. The site can't tell a due date computed from the old date from one staff typed. Staff move those steps by hand. Remembering the last real day (in meta, when the date is removed) would let the next date move them by the real difference.

  Evidence: careers-industry-core/inc/relationships/plan-follow.php, `cic_plan_moved` (returns at once for an empty `$to_day`; with an empty `$from_day` it sets a due date only where `cic_task_due` is empty).

## `cic_plan_check_met`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_check_met`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_check_met` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

Says whether a step's check is met, from the facts of its Event or Expo.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: plans that follow" checks
- Called by:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Assumes:
  - Exhibitors and reviewers mean at least one confirmed or approved and none waiting: the site can't know how many are expected.

## `cic_plan_facts`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_facts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

Reads what the checks need to know about an Event or Expo now: whether registration is open, its Table Registrations confirmed and pending, and its Review Event's Reviewers approved and waiting.

- Calls:
  - `careers-industry-core/inc/events/store.php#cic_event_facts`
  - `careers-industry-core/inc/events/rules.php#cic_event_state`
  - `careers-industry-core/inc/events/booking.php#cic_event_rev`
  - `careers-industry-core/inc/expo/expos.php#cic_expo_get`
  - `careers-industry-core/inc/expo/admin.php#cic_expo_reg_counts`
  - `careers-industry-core/inc/expo/review.php#cic_expo_review`
  - `careers-industry-core/inc/reviews/lifecycle.php#cic_rev_is_cancelled`
  - `careers-industry-core/inc/reviews/admin.php#cic_rev_reviewers_of`
- Called by:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Reads:
  - post `ci_event`: its status and facts
  - table `wp_cic_expo_expos`: status and settings.early_from
  - table `wp_cic_expo_regs`: counts by status
  - table `wp_cic_rev_reviewers`: the Review Event's Reviewers
- Assumes:
  - A Review Event that is cancelled counts as none.
  - An Expo's `withdraw_req` registrations are neither confirmed nor pending.

## `cic_plan_verify`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_verify` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

Ticks every open step of an Event's or Expo's plan whose check is met now, as the site, and marks each "Ticked by the site". It never unticks one.

- Runs when:
  - call `careers-industry-core/inc/relationships/plans.php`: cic_plan_start, at its end
- Calls:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_open_steps`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_facts`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_check_met`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_update`
- Called by:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_event_saved`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_event_status`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_expo_saved`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_reg_changed`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_reviewer_status`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_tick`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_apply`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_start`
- Reads:
  - post-meta `cic_task_check`
- Writes:
  - post-meta `cic_task_status, cic_task_done_on, cic_task_done_by`: through cic_task_update: done, today, 0
  - post-meta `cic_task_auto`: '1' on each step it ticked
- Assumes:
  - Never unticks: only open steps are read.
  - Emails nobody: cic_task_update sends nothing.

## `cic_plan_day_of`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_day_of`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_day_of` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

Turns a start time into its event day, `Y-m-d` in the Events' time zone, or `''` for no start.

- Called by:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_event_saved`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_expo_saved`
- Facts: checked, nothing to record.

## `cic_plan_on_event_saved`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_event_saved`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_on_event_saved` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

After an Event's facts are saved, moves its plan to its new day and ticks the steps whose check is met.

- Runs when:
  - hook `cic_event_saved`
- Calls:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_moved`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_day_of`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - $new is the facts read again after any time a busy save put back.

## `cic_plan_on_expo_saved`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_expo_saved`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_on_expo_saved` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

After an Expo is saved, moves its plan to its new day and ticks the steps whose check is met.

- Runs when:
  - hook `cic_expo_saved`: priority 20
- Calls:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_moved`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_day_of`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_plan_on_reg_changed`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_reg_changed`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_on_reg_changed` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

After a Table Registration's status changes, ticks the Expo's steps whose check is met.

- Runs when:
  - hook `cic_expo_reg_changed`
- Calls:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_plan_on_reviewer_status`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_reviewer_status`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_on_reviewer_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

After staff approve, decline or set back a Reviewer, ticks the steps of the Event or Expo whose Review Event it is.

- Runs when:
  - hook `cic_rev_reviewer_status`: priority 20
- Calls:
  - `careers-industry-core/inc/reviews/reviewers.php#cic_rev_reviewer`
  - `careers-industry-core/inc/reviews/events.php#cic_rev_event`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - table `wp_cic_rev_reviewers`
  - table `wp_cic_rev_events`: the uid, event-{id} or expo-{id}

## `cic_plan_on_event_status`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_on_event_status`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_on_event_status` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

When an Event becomes Published without a first-publish check pending, ticks its steps whose check is met.

- Runs when:
  - hook `transition_post_status`: priority 30; a ci_event becoming publish with no _cic_ev_first mark
- Calls:
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post-meta `_cic_ev_first`: set by events/store.php at priority 10 on a first publish; when present, nothing is verified
- Assumes:
  - A first publish is verified by cic_event_saved once its save goes through, or by the daily sweep, never here.

## `cic_plan_tick`

- Id: `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_tick`
- Page: `/codebase/careers-industry-core/inc/relationships/plan-follow/#fn-cic_plan_tick` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/plan-follow.mdx`)

The daily sweep: checks every upcoming Event and Expo that has an open step with a check, so a check met with no change the site hears of still ticks.

- Runs when:
  - call `careers-industry-core/inc/accounts/core.php`: the cic_acct_daily closure, before cic_task_tick
  - call `tests/e2e/mu-plugins/ci-e2e.php`: the plan-tick helper route
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_on`
  - `careers-industry-core/inc/relationships/plans.php#cic_plan_upcoming`
  - `careers-industry-core/inc/relationships/plan-follow.php#cic_plan_verify`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_task`: every open plan step with a check
  - post-meta `cic_task_event, cic_task_expo`
- Assumes:
  - Reads every step's post meta into the cache in one query before the loop.
