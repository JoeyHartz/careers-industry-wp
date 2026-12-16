# Application tracking and Trends (IA phase 5): short spec

Status: approved by the owner on 2026-12-15: decisions 1, 3, 4 and 5 as recommended; decision 2 as the owner chose
(students are not told). Written 2026-12-15.

## Goal

Two new screens under **Jobs**, completing the target menu:

- **Jobs › Application tracking**: what students are applying to, built from what they put in their application
  tracker (owner: "should track students' applications to saved jobs, based on what they put into their tracker").
- **Jobs › Trends**: dashboards modeled after the job board feed site's Trends tabs, **Skills**, **Timing** and **Pay**.

The Jobs menu then reads: Active, Closed, Saved, New prospects, Application tracking, Trends, Settings.

## How it works today

**The tracker.** On their account page, a student (or alum) with the "Save and track jobs" permission keeps a list of
applications in user meta `cic_apps` (saved through `POST /wp-json/ci/v1/me/apps`, at most 300 entries). Each entry:

| Field | What it holds |
|---|---|
| `key` | The job's saved key (link, title, company, location), when it was added with "Track application" from the board or from Saved jobs. Empty when the student typed the role in by hand. |
| `title`, `company`, `link` | As shown on the board, or as typed |
| `stage` | Saved, Applied, Interviewing, Offer or Closed |
| `date` | One date the student sets (today by default); there is no history of stage changes |
| `notes` | The student's own free-text notes |

Nothing in wp-admin shows these today. The privacy notice already says Industry Relations staff "can see all account
information", and lists "application tracker notes" among what students give us.

**The feed site's Trends** (`design-job-board-feed`, `scripts/build_site.py`) count every approved posting, open and
closed, since October 2026 (580 now):

- **Skills**: which skills and tools postings ask for, by program, industry and month, from the posting write-ups
  matched against `config/skills.json`. The numbers are already committed each day as `reports/skills.json`.
- **Timing**: when each hiring cycle's jobs appear, how long jobs stay up (by type, program and industry), what's open
  now, and a month-by-month grid of employers with 3 or more dated jobs. Built from `postedAt`, `firstSeen`, `closedAt`,
  `cycle` and `industry`, with the import days and housekeeping closures left out. Only in the built page.
- **Pay**: hourly pay for internships and co-ops, yearly pay for entry-level jobs, typical (median) figures by type,
  program and industry (5 jobs or more), and how often pay is stated. Built from `payDetail`. Only in the built page.

**What WordPress has.** Phase 4 stores each posting of `postings.json` as a `ci_job` record. That file has 12 columns
(program, title, company, type, term, location, region, pay as text, apply by, found, note, link). It has **no** skills,
industry, cycle, pay as numbers or employer posted date, and WordPress's Closed history only starts on the day phase 4
goes live. So WordPress alone can't draw Skills at all, can't split anything by industry, and would have weeks, not
months, of Timing.

## What changes

### Part A: Jobs › Application tracking

One screen in the admin design system, for Administrators (like the rest of the Jobs menu).

```
Application tracking
[ 42 students tracking ] [ Saved 31 ] [ Applied 58 ] [ Interviewing 9 ] [ Offer 3 ] [ Closed 12 ]

[ Search role or company ]  [ All programs ▾ ]  [ All stages ▾ ]  ( By job | By student )

By job
Role                     Company        Board    Saved Applied Interviewing Offer Closed
Industrial Design Intern  Shure ↗        Active     2      5        1         -     -    ▸ 8 students
Graphic Design Co-op     Kohler ↗       Closed     -      3        -         1     2    ▸ 6 students
UX Intern                Acme Studio    Added by students  1  1     -         -     -    ▸ 2 students
```

- **Summary row**: how many students track at least one application, and the count at each stage across everyone.
- **By job** (first): one row per job, with its company (linking to the Organization when there is one), whether it is
  **Active** or **Closed** on the board (from the phase 4 records, by saved key), and the count at each stage. Entries a
  student typed in by hand are grouped by company and role as typed, and marked "Added by students". Opening a row lists
  its students: name (linking to their account), major, graduation year, stage and date.
- **By student**: one row per student with entries: name, major, graduation year, number of applications, and the
  furthest stage reached (Offer, then Interviewing, then Applied).
- Search, a program filter (the student's major) and a stage filter. 50 rows a page, as on Jobs › Active.
- **Notes are never shown** (see decision 1).
- Reads `cic_apps` from user meta; stores nothing new. The grouping and counts are a pure function, tested in
  `dev/checks.php`.

### Part B: Jobs › Trends

One screen with three tabs, **Skills**, **Timing** and **Pay**, sharing one Program and Industry choice, like the feed
site. They show the same figures, sections and caveats as the feed site's tabs, drawn in the admin design system
(plain HTML and CSS bars, light and dark, no chart library, nothing loaded from outside).

- **Where the numbers come from (decision 3).** The feed repository's daily maintenance already commits
  `reports/skills.json`. It would also commit `reports/timing.json` and `reports/pay.json`, the same data its site
  builds (`timing_data()` and `pay_data()` in `scripts/build_site.py`), with a test that they match the site.
  WordPress reads the three files from the repository and branch set in Jobs › Settings, at the same time as the job
  import, and keeps the last good copy. So the numbers in wp-admin always match the public feed site, and the rules
  (medians, pay conversion, what timing leaves out) live in one place.
- If the files can't be read, or the feed setting is a direct JSON link rather than a repository, Trends says so and
  shows the last good copy with its date, or nothing.
- Jobs › Settings shows when Trends was last read, next to the last import.
- Part B also changes `design-job-board-feed` (the two new report files, the maintenance step that commits them, a
  test, and its README). That change is pushed to the feed repository's working branch for the owner to merge; until it
  is merged, Trends shows Skills and says Timing and Pay aren't available yet.
- **As built (phase 5b, 2026-12-16).** `reports/skills.json` holds totals only, so it can't give the combined Program
  and Industry figures the Skills view needs. Skills reads a new file instead, `reports/skills-dashboard.json`: the rows
  the feed's Skills page embeds. All three files are written by the feed's "Build feed" Action
  (`scripts/trends_reports.py`), not the weekly maintenance, so they change with each build of the public site and
  always match it. Until the feed change is merged, all three views say they aren't available yet.

## Decisions for the owner

1. **What staff see of each student's tracker.** Recommended: names, stage and date, so staff can follow up and
   advise; **never the notes**, which students write for themselves. (Alternative: counts only, no names.)
2. **Tell students staff can see it.** Owner's decision: **no**. The account page and the privacy notice don't change.
   (The recommendation was one line under "Application tracker" on the account page.)
3. **Where Trends gets its numbers.** Recommended: from the feed repository's report files (above), so Skills and
   industry figures exist at all and the history goes back to October 2026. (Alternative: WordPress computes from its
   own `ci_job` records: no Skills tab, no industry split, pay parsed from text, and Timing only from the day phase 4
   goes live.) With the recommendation, phase 4's Closed records are not what Trends reads; they still serve Jobs ›
   Closed and Application tracking's Active/Closed label.
4. **Split into two sessions.** Recommended: yes. **5a**, Application tracking (this repository only), then **5b**,
   Trends (both repositories), each built, tested, documented, pushed and handed off on its own, as the plan allows.
   Each would be its own minor release (1.68.0 and 1.69.0 when bumped).
5. **Who sees them.** Recommended: every Administrator, like Active, Closed and Settings. (Alternative: only people
   with Manage relationships, like Saved and New prospects.)

## Tests

- `dev/checks.php`: grouping tracker entries by saved key and by typed company and role; stage counts; furthest stage;
  filters. For 5b, reading the three report files, keeping the last good copy, and medians shown only from 5 jobs.
- End-to-end, 5a: a test student tracks a board job and adds one by hand; Application tracking counts both, lists the
  student under each, never shows the notes, and labels the job Active, then Closed after it leaves the test feed;
  search and filters; Administrators only; WCAG 2 AA, light and dark.
- End-to-end, 5b: Trends draws all three tabs from test report files; the Program and Industry choice changes the
  figures; a failed read shows the last good copy; WCAG 2 AA, light and dark.
- Feed repository (5b): its own test suite, with a test that `reports/timing.json` and `reports/pay.json` match what
  the site embeds.
- Then the full suite on a fresh site, for each part.

## How the work is carried on

The owner's rule for this chain of work: each session builds one phase, then hands off to a fresh session. If decision 4
is approved, 5a and 5b are each a phase under that rule: the session that builds 5a writes the next handoff
(`handoff-careers-industry-admin.md`, the same format, with the rule carried in its hard rules) for 5b, and stops. The
5b session does the same for whatever is left (the Convert pages removal, then the pull request when the owner asks),
and so on until all the work is done.

## Not in this phase

- Changing the student's tracker itself (no stage history, no new fields, no new wording).
- Staff editing or adding entries in a student's tracker.
- Showing Trends to students or on public pages (the feed site already does that).
- Trends by employer for pay (the feed site never shows pay by employer; neither will this).
