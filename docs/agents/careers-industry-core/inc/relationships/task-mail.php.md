# careers-industry-core/inc/relationships/task-mail.php

The two emails about Staff tasks, both sent by the daily run. The Monday email lists a staff member's tasks due by Sunday and any overdue, once a week; the overdue email goes the morning after a due date, once per due date. The wording, the list in the Monday email, and the function the daily run calls.

A Staff task with a due date is easy to forget. This file sends two emails about them, to the staff member the task is assigned to and nobody else:

Page: `/codebase/careers-industry-core/inc/relationships/task-mail/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/task-mail.mdx`)

Documented: 3. With facts: 3.

## `cic_task_about_line`

- Id: `careers-industry-core/inc/relationships/task-mail.php#cic_task_about_line`
- Page: `/codebase/careers-industry-core/inc/relationships/task-mail/#fn-cic_task_about_line` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/task-mail.mdx`)

Says what a task is about as a sentence for the overdue email, or nothing for a task about nothing.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff tasks" checks; called by `cic_task_tick` for each overdue email
- Called by:
  - `careers-industry-core/inc/relationships/task-feed.php#cic_task_feed_entries`
  - `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`
- Assumes:
  - Plain text with a leading space: the email escapes its own values, so a name with quotes is not escaped here.

## `cic_task_mail_list`

- Id: `careers-industry-core/inc/relationships/task-mail.php#cic_task_mail_list`
- Page: `/codebase/careers-industry-core/inc/relationships/task-mail/#fn-cic_task_mail_list` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/task-mail.mdx`)

Builds the Monday email's list of tasks as HTML: overdue first, each with its due words and what it is about.

- Runs when:
  - test `dev/checks.php`: lifted and run by the "Relationships: staff tasks" checks; called by `cic_task_tick` for each Monday email
- Calls:
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_due_line`
- Called by:
  - `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`
- Assumes:
  - Every value goes through `esc_html`: the list is passed to the email as a prepared block, which the email puts in as it is.

## `cic_task_tick`

- Id: `careers-industry-core/inc/relationships/task-mail.php#cic_task_tick`
- Page: `/codebase/careers-industry-core/inc/relationships/task-mail/#fn-cic_task_tick` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/relationships/task-mail.mdx`)

The daily run's task emails: on a Monday, each staff member's week; every morning, the tasks that just became overdue.

- Runs when:
  - cron `cic_acct_daily`: through a closure in `accounts/core.php`, each morning at 7:00 Chicago time, after the Review reminders and the plan sweep (`cic_plan_tick`)
  - test `tests/e2e/specs/45-staff-tasks.spec.js`: the test route `task-tick` calls it at a time the test picks
  - test `dev/checks.php`: reads its body: it returns before anything else unless the module is on, and each mark is written only after a true `cic_email_queue`
- Calls:
  - `careers-industry-core/inc/relationships/core.php#cic_rel_on`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_list`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_staff`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_owner_ok`
  - `careers-industry-core/inc/relationships/tasks.php#cic_task_ap_date`
  - `careers-industry-core/inc/relationships/task-mail.php#cic_task_mail_list`
  - `careers-industry-core/inc/relationships/task-mail.php#cic_task_about_line`
  - `careers-industry-core/inc/emails.php#cic_email_block`
  - `careers-industry-core/inc/emails.php#cic_email_queue`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - post `ci_task`: every open task with a due date, through `cic_task_list`
  - user-meta `cic_task_week_mailed`: the ISO week a person last had a Monday email for
  - post-meta `cic_task_overdue_mailed`: the due date an overdue email was last sent for
- Writes:
  - user-meta `cic_task_week_mailed`: this week as `2026-W50`, only when the email was queued
  - post-meta `cic_task_overdue_mailed`: the task's due date, only when the email was queued
- Sends:
  - email `Tasks this week`: `task_weekly`, through the mail queue, to each staff member with open tasks due by Sunday or overdue, on a Monday, once per ISO week
  - email `Task overdue`: `task_overdue`, through the mail queue, to the owner (when staff) of an open task whose due date was in the last 7 days, once per due date
- Assumes:
  - Today, the Monday and the week are in WordPress's time zone setting (`wp_date`). When `cic_email_queue` hands back false, nothing is marked, so the next run tries again.
  - The overdue email also goes on a Monday, so a task that became overdue the day before is in both emails.
