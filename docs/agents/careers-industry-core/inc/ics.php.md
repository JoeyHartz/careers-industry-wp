# careers-industry-core/inc/ics.php

The calendar file reader career advising uses. It reads the adviser's published Outlook calendar, works out every time a repeating entry happens, and reports the repeating entries it can't follow.

Students book career advising at times the adviser is free. The adviser keeps their diary in Outlook, and Outlook can publish it at a web address as a calendar file: plain text in the iCalendar format, often with the ending `.ics`. Career advising reads that file to learn when the adviser is busy.

Page: `/codebase/careers-industry-core/inc/ics/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/ics.mdx`)

Documented: 9. With facts: 9.

## `cic_ics_tzmap`

- Id: `careers-industry-core/inc/ics.php#cic_ics_tzmap`
- Page: `/codebase/careers-industry-core/inc/ics/#fn-cic_ics_tzmap` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/ics.mdx`)

A table that turns the time zone names Outlook writes, like "Central Standard Time", into the names PHP knows, like "America/Chicago".

- Runs when:
  - test `dev/checks.php`: the file is loaded whole, then lifted again for the review checks
- Called by:
  - `careers-industry-core/inc/ics.php#cic_ics_tz`
- Assumes:
  - PURE. Maps Windows (Outlook) zone names and a few short names to IANA names; a name not in it is tried as an IANA name by `cic_ics_tz`.

## `cic_ics_tz`

- Id: `careers-industry-core/inc/ics.php#cic_ics_tz`
- Page: `/codebase/careers-industry-core/inc/ics/#fn-cic_ics_tz` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/ics.mdx`)

Turns a time zone name from a calendar file into a PHP time zone, or gives the fallback when it can't.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/ics.php#cic_ics_tzmap`
- Called by:
  - `careers-industry-core/inc/ics.php#cic_ics_dt`
  - `careers-industry-core/inc/ics.php#cic_ics_parse`
- Assumes:
  - PURE. Surrounding double quotes are removed; an empty or unknown name gives `$fallback`.

## `cic_ics_dt`

- Id: `careers-industry-core/inc/ics.php#cic_ics_dt`
- Page: `/codebase/careers-industry-core/inc/ics/#fn-cic_ics_dt` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/ics.mdx`)

Reads one date or date-and-time from a calendar file, like `20261103T100000`, and says whether it is a whole day.

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Calls:
  - `careers-industry-core/inc/ics.php#cic_ics_tz`
- Called by:
  - `careers-industry-core/inc/ics.php#cic_ics_parse`
  - `careers-industry-core/inc/ics.php#cic_ics_rrule_starts`
  - `careers-industry-core/inc/ics.php#cic_ics_unsupported`
- Assumes:
  - PURE. A whole-day value (`VALUE=DATE`, or exactly 8 digits) is midnight in `$default`, even when the line has a `TZID`.
  - A value ending `Z` is UTC; any other is read in the `TZID` zone (or `$default`) from its first 15 characters; `HHMM` without seconds gets `00`.
  - Gives `[ null, … ]` for a value PHP can't read.

## `cic_ics_parse`

- Id: `careers-industry-core/inc/ics.php#cic_ics_parse`
- Page: `/codebase/careers-industry-core/inc/ics/#fn-cic_ics_parse` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/ics.mdx`)

Reads a whole calendar file into a list of entries, each with its start and end, repeat rule, skipped dates, busy status and whether it was cancelled.

- Runs when:
  - test `dev/checks.php`: a weekly Outlook entry, the Site calendar read back, and the repeat-rule checks
- Calls:
  - `careers-industry-core/inc/ics.php#cic_ics_tz`
  - `careers-industry-core/inc/ics.php#cic_ics_dt`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_fetch`
- Assumes:
  - PURE. Reads only `VEVENT` blocks; `VTIMEZONE` blocks are ignored, so zones come from their names alone.
  - Property names are matched in capitals only, and a line's parameters run up to its first `:`, so a quoted parameter holding a `:` breaks that line.
  - An entry with no readable `DTSTART` is dropped. With no `DTEND` the end comes from `DURATION`, else a whole day or the start itself.
  - `busy` is `X-MICROSOFT-CDO-BUSYSTATUS` when given, else `FREE` for `TRANSP:TRANSPARENT` and `BUSY` otherwise.
  - Text values (`SUMMARY`, `UID`) are kept as written, with calendar escapes like `\,` left in.

Known quirks:

- **bug, open** (`ics-parse-splits-quoted-colon`, found batch 4 (rest of the plugin)): A line whose quoted parameter holds a colon, like `DTSTART;TZID="(UTC-06:00) Central Time (US & Canada)":20261103T100000`, is split at the wrong colon. The entry loses its start and is dropped without any report, so its busy time is offered as open.

  It is not confirmed that the adviser's Outlook feed ever writes a TZID like this: Exchange usually writes `Central Standard Time`. But some calendar programs write display-style zone names with `(UTC-06:00)`. If one does, every timed entry is lost without a word and the calendar still counts as read. A parameter parser that respects double quotes would fix it; such a name would also need a cic_ics_tzmap entry.

  Evidence: careers-industry-core/inc/ics.php:122: the pattern `/^([A-Z0-9-]+)((?:;[^:]*)?):(.*)$/` ends the parameters at the first `:`. RFC 5545 allows `:` inside a quoted parameter value. Reproduced: a calendar with that DTSTART/DTEND entry plus one other gives cic_ics_parse 1 entry instead of 2, and ics.php:177-179 drops an entry with no start without reporting it.

## `cic_ics_wd`

- Id: `careers-industry-core/inc/ics.php#cic_ics_wd`
- Page: `/codebase/careers-industry-core/inc/ics/#fn-cic_ics_wd` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/ics.mdx`)

Turns a two-letter day code, like `TU`, into a day number from 1 (Monday) to 7 (Sunday).

- Runs when:
  - test `dev/checks.php`: lifted and run by the checks
- Called by:
  - `careers-industry-core/inc/ics.php#cic_ics_rrule_starts`
  - `careers-industry-core/inc/ics.php#cic_ics_rrule_unsupported`
- Assumes:
  - PURE. `MO` is 1 and `SU` is 7, like PHP's `N` format; any case; an unknown code gives `null`.

## `cic_ics_expand`

- Id: `careers-industry-core/inc/ics.php#cic_ics_expand`
- Page: `/codebase/careers-industry-core/inc/ics/#fn-cic_ics_expand` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/ics.mdx`)

Lists every time the calendar's entries happen within a stretch of time, with repeating entries worked out one by one, skipped and changed times taken into account, sorted by start.

- Runs when:
  - test `dev/checks.php`: a weekly entry with `COUNT=4` gives 4 times
- Calls:
  - `careers-industry-core/inc/ics.php#cic_ics_rrule_starts`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_fetch`
- Assumes:
  - PURE. Cancelled entries are skipped, but a cancelled changed copy (`RECURRENCE-ID`) still removes the time it replaces.
  - `EXDATE` and `RECURRENCE-ID` remove a time only when their timestamp equals the generated start exactly.
  - The stretch is `[ $from, $to )`; a time already going at `$from` is included.

## `cic_ics_rrule_unsupported`

- Id: `careers-industry-core/inc/ics.php#cic_ics_rrule_unsupported`
- Page: `/codebase/careers-industry-core/inc/ics/#fn-cic_ics_rrule_unsupported` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/ics.mdx`)

Finds the part of a repeat rule that `cic_ics_rrule_starts` doesn't follow, like `BYSETPOS=-1`, or gives an empty string when it follows the whole rule.

- Runs when:
  - test `dev/checks.php`: lifted; the Q26 lists of rules that must be read and must be reported
- Calls:
  - `careers-industry-core/inc/ics.php#cic_ics_wd`
- Called by:
  - `careers-industry-core/inc/ics.php#cic_ics_unsupported`
- Assumes:
  - PURE. `$e['rrule']` is set (the caller skips entries without one).
  - For a yearly rule, `BYMONTH` and `BYMONTHDAY` are compared by their first number only, so a list whose first value is the start's month or day passes.
  - Only the parts it names are checked: a part it doesn't know at all (`RSCALE`, `SKIP`, an `X-` part) is not reported.

Known quirks:

- **bug, open** (`ics-yearly-list-passes-check`, found batch 4 (rest of the plugin)): A yearly rule that lists several months or days, like `FREQ=YEARLY;BYMONTH=11,12`, passes the check when its first value is the start's month or day. The reader then places it only on the start's date, so the other months' busy times are offered to students as open.

  The YEARLY branch of cic_ics_rrule_starts (ics.php:464-470) follows only DTSTART's date, so a yearly BYMONTH or BYMONTHDAY is followed only when it holds that one value. A list should be reported, for example by checking that the value has no comma, or that every listed value equals the start's.

  Evidence: careers-industry-core/inc/ics.php:293 and :296 compare `(string) (int) $r['BYMONTH']` and `(string) (int) $r['BYMONTHDAY']` with the start's month and day; `(int) '11,12'` is 11. Reproduced with DTSTART 20261103T100000: `FREQ=YEARLY;BYMONTH=11,12` gives cic_ics_unsupported [] and cic_ics_rrule_starts only 11-03 each year.
- **comment-mismatch, open** (`ics-header-overstates-rule-check`, found batch 4 (rest of the plugin)): The file's top comment says the reader handles FREQ, INTERVAL, COUNT, UNTIL, BYDAY and BYMONTHDAY and that a rule with any other part is reported. In fact a yearly BYMONTH equal to the start's month and most WKST values are accepted, and a part the check doesn't know at all (like `RSCALE` or an `X-` part) is never reported.

  Accepting a yearly BYMONTH that matches the start, and a WKST that changes nothing, is right. An unknown part passing silently is the one case where the comment's promise matters: such a rule could be placed on the wrong days. Either the comment should list what is checked, or unknown parts should be reported.

  Evidence: careers-industry-core/inc/ics.php:4-5 (the header) against ics.php:275-279 (only six named parts are refused), ics.php:293-295 (a yearly BYMONTH passes when it is DTSTART's month) and ics.php:313-319 (WKST is reported only for INTERVAL>1 with days on both sides of it). Run with CIC_TESTING: `FREQ=WEEKLY;RSCALE=HEBREW;X-FOO=1` gives cic_ics_unsupported [].

## `cic_ics_unsupported`

- Id: `careers-industry-core/inc/ics.php#cic_ics_unsupported`
- Page: `/codebase/careers-industry-core/inc/ics/#fn-cic_ics_unsupported` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/ics.mdx`)

Lists the repeating entries that could block time from a given moment on and whose rule this file can't follow, each as "title: rule part".

- Runs when:
  - test `dev/checks.php`: lifted; a free entry and an ended series are never reported
- Calls:
  - `careers-industry-core/inc/ics.php#cic_ics_dt`
  - `careers-industry-core/inc/ics.php#cic_ics_rrule_unsupported`
- Called by:
  - `careers-industry-core/inc/advising.php#cic_adv_fetch`
- Assumes:
  - PURE. Skips entries with no rule, changed copies, cancelled entries and `FREE` ones, and a series whose `UNTIL` is before `$from`.
  - Names an entry by its `SUMMARY`, or its `UID` when it has none.

## `cic_ics_rrule_starts`

- Id: `careers-industry-core/inc/ics.php#cic_ics_rrule_starts`
- Page: `/codebase/careers-industry-core/inc/ics/#fn-cic_ics_rrule_starts` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/ics.mdx`)

Works out the start times of a repeating entry, from its first time up to a given moment, and keeps those from another given moment on.

- Runs when:
  - test `dev/checks.php`: every 2 weeks Tue and Thu with `WKST=SU`, and a daily entry begun 16 years ago
- Calls:
  - `careers-industry-core/inc/ics.php#cic_ics_dt`
  - `careers-industry-core/inc/ics.php#cic_ics_wd`
- Called by:
  - `careers-industry-core/inc/ics.php#cic_ics_expand`
- Assumes:
  - PURE. Weeks start on Monday; a number before a weekly `BYDAY` day is ignored.
  - Weekly and monthly times are set to the first start's hour, minute and second; daily and yearly times add days or years to the time before, on the clock of the start's zone.
  - `COUNT` counts every time from the first start, including times before `$from` and times an `EXDATE` later removes.
  - Loops are capped: 20,000 days, 3,000 weeks, 1,200 months, 200 years.
  - A yearly repeat adds years to the previous time, so a 29 February start moves to 1 March and stays there.
  - An unknown `FREQ` gives the first start only.

Known quirks:

- **bug, open** (`ics-yearly-leap-day-drifts`, found batch 4 (rest of the plugin)): A yearly repeat that starts on 29 February moves to 1 March in the next year and stays on 1 March from then on, even in leap years. cic_ics_rrule_unsupported does not report it.

  Each step adds a year to the time before it. PHP turns 2025-02-29 into 2025-03-01, and later steps start from that date, so the entry never returns to 29 February. For the adviser's calendar this blocks 1 March every year and leaves 29 February open in leap years. The effect is small: it needs a yearly entry, all-day or timed, that starts on a leap day.

  Evidence: careers-industry-core/inc/ics.php:464-470 (`$d = $d->modify( '+' . $int . ' year' )` is applied to the previous time each step). Reproduced by running the file with CIC_TESTING: DTSTART;VALUE=DATE:20240229 with RRULE:FREQ=YEARLY gives 2024-02-29, 2025-03-01, 2026-03-01, 2027-03-01, 2028-03-01, and cic_ics_unsupported gives []. The MONTHLY branch (ics.php:451-454) skips a day the month lacks, as RFC 5545 asks; YEARLY does not.
