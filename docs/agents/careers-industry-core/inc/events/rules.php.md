# careers-industry-core/inc/events/rules.php

The rules of Events. Pure functions that clean an Event's facts and work out its address, its state, its dates as visitors read them, and its entry in the lists.

This file holds the rules of Events: what counts as a good date, what an Event's address is, whether it is a Draft, Published, Past or Cancelled, and how its date reads on the site.

Page: `/codebase/careers-industry-core/inc/events/rules/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Functions: 17. Documented: 17. With facts: 1.

## `cic_event_clean`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_clean`
- Lines: 14–86, hash `0349639d2a`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Checks and cleans what staff typed into an Event's Details box. It hands back the Event's facts ready to save, or a message saying what to fix.

- Facts: none recorded yet.

## `cic_event_slug`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_slug`
- Lines: 92–95, hash `835ca16d64`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_slug` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Makes the last part of an Event's web address from its title and its start date, like `resume-clinic-2027-02-09`.

- Runs when:
  - test `dev/checks.php`: the `event slug` checks call it with literal titles and dates
- Assumes:
  - The caller makes the result unique: two Events with the same title and start date get the same string here. `cic_event_upkeep_slug` passes it through WordPress's `wp_unique_post_slug`.
  - The caller chooses the time zone: the date at the end is the start's calendar date in `$tz`.

Known quirks:

- **question, open** (`event-slug-check-expects-stand-in-output`, found pilot (Events)): One check in `dev/checks.php` expects `window-x-1clinic-2027-02-09` for the title `<script>window.__x=1</script>Clinic`, but on a real site this function gives `window-x1clinic-2027-02-09`.

  The checks run without WordPress, against the simpler `sanitize_title` stand-in in `dev/wp_shim.php`, which turns `=` into a hyphen where WordPress removes it. The function is fine; only that check's expected value differs from what a real site makes.

## `cic_event_state`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_state`
- Lines: 98–106, hash `05caf15504`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_state` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Says which of four states an Event is in: `draft`, `published`, `past` or `cancelled`.

- Facts: none recorded yet.

## `cic_event_change_mails`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_change_mails`
- Lines: 113–121, hash `fc6350d5fe`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_change_mails` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Decides whether a save emails the people signed up for an Event: yes only when a Published Event's time or place changed.

- Facts: none recorded yet.

## `cic_event_guard`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_guard`
- Lines: 128–133, hash `793f3bd633`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_guard` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Gives the sentence that stops a Published Event with people signed up from being taken out of Published, or empty text when it may go.

- Facts: none recorded yet.

## `cic_event_can_restore`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_can_restore`
- Lines: 136–138, hash `2a891f9db1`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_can_restore` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Says whether a Cancelled Event can be restored: only when cancelling it emailed nobody.

- Facts: none recorded yet.

## `cic_event_signup_open`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_signup_open`
- Lines: 141–143, hash `1c04a2bdcd`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_signup_open` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Says whether an Event itself takes sign-ups now: Published, sign-up on, and not yet started.

- Facts: none recorded yet.

## `cic_event_redate_refusal`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_redate_refusal`
- Lines: 153–158, hash `1112c974de`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_redate_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Stops staff from giving an Event that has passed a new date still to come while people signed up for it, or were reviewed at it. It hands back the sentence that refuses the save, or empty text.

- Facts: none recorded yet.

## `cic_event_signup_refusal`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_signup_refusal`
- Lines: 165–173, hash `7162cd0fe7`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_signup_refusal` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Says why a sign-up for an Event is refused (`closed`, `started` or `off`), or gives empty text when it may be taken.

- Facts: none recorded yet.

## `cic_event_times`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_times`
- Lines: 176–186, hash `157d12613d`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_times` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Writes an Event's time of day the short way: `4–5 pm`, `10 am–3:30 pm` or `4 pm`.

- Facts: none recorded yet.

## `cic_event_when`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_when`
- Lines: 189–207, hash `833eef3478`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_when` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Writes when an Event is, as visitors read it, such as `Tue, Mar 16 · 4–5 pm` or `Mar 20 – Apr 11`, and says whether it is happening now.

- Facts: none recorded yet.

## `cic_event_path`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_path`
- Lines: 210–213, hash `f819771ac7`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_path` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Joins the page an Event sits under and its slug into its path, like `events/workshops/resume-clinic-2027-02-09`.

- Facts: none recorded yet.

## `cic_event_form_values`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_form_values`
- Lines: 220–244, hash `f34af7c734`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_form_values` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Turns an Event's saved start and end back into what the Details box shows: a date, an end date, a from time and a to time.

- Facts: none recorded yet.

## `cic_event_row`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_row`
- Lines: 251–277, hash `76adc6701c`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_row` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Shapes one Event into the entry the site's lists read, with the short names the theme's JavaScript expects.

- Facts: none recorded yet.

## `cic_event_rows_live`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_rows_live`
- Lines: 280–282, hash `83774f8b27`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_rows_live` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Drops the entries of Events that have ended since the list was saved, keeping the rest in order.

- Facts: none recorded yet.

## `cic_event_rows_folded`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_rows_folded`
- Lines: 291–327, hash `2e64a9e514`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_rows_folded` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Shows each Series once on a list: its Events for the same Event Type and audience become one entry, led by the earliest, with its first three dates.

- Facts: none recorded yet.

## `cic_event_rows_with_expo`

- Id: `careers-industry-core/inc/events/rules.php#cic_event_rows_with_expo`
- Lines: 334–364, hash `883185fae8`
- Page: `/codebase/careers-industry-core/inc/events/rules/#fn-cic_event_rows_with_expo` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/events/rules.mdx`)

Adds the current Illinois Design Expo to the list as one entry, in date order, while it is public and not yet over.

- Facts: none recorded yet.
