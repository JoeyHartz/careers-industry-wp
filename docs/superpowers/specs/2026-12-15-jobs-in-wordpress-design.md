# Jobs stored in WordPress (IA phase 4): short spec

Status: approved by the owner on 2026-12-15, with the three recommended decisions below. Written 2026-12-15.

## Goal

Each job posting becomes a record in WordPress. The public job board reads those records instead of the GitHub feed's
file. Visitors see no change: the same jobs, filters, sorting, saved jobs and wording. Staff get two new screens,
**Jobs › Active** and **Jobs › Closed**. Phase 5 (Application tracking and Trends) builds on the Closed history this
phase starts keeping.

## How it works today

- `inc/jobs.php` fetches `postings.json` from the GitHub repository set in Jobs › Settings, caches it (15 minutes by
  default) and keeps a last good copy for up to a day. `/wp-json/ci/v1/jobs` answers the feed's postings, with the
  approved partner jobs (`cic_jobsub_public()`, Proposals) in front of them.
- The board (`careers-industry/assets/js/site.js`) reads that endpoint and sorts by date found, newest first.
- Jobs › Saved, Jobs › New prospects and Home's health check read `cic_jobs_fetch()` directly.
- A posting has no ID in the feed. Saved jobs already identify one by its saved key: link, title, company and location.

## What changes

1. **A job record.** A new private post type `ci_job` holds each feed posting: the feed's fields as post meta (title,
   company, location, link, program, type, region, term, pay, pay range, benefits, note, found, apply by), its saved key,
   and when it was first seen, last seen and closed.
2. **The import.** The background refresh that already runs (each time the "Refresh every" time on Jobs › Settings has
   passed, 15 minutes by default; the feed itself changes every weekday) and the Refresh button fetch the feed as today,
   then bring the records in line with it:
   - a posting not seen before becomes a new **Active** job;
   - one already stored is updated where the feed changed it;
   - an Active job no longer in the feed becomes **Closed**, with the date;
   - a Closed job that comes back in the feed is Active again.
   A failed fetch, or a feed that comes back empty, changes nothing: no job is closed because GitHub had a bad day.
   The planning step (what to add, update, close and reopen) is a pure function, tested in `dev/checks.php`.
3. **The board reads the records.** `/wp-json/ci/v1/jobs` answers the Active jobs in the same JSON shape and with the same
   cache header, partner jobs still first. `site.js` does not change. The last-good-copy logic is no longer needed for
   the board, since the records are the copy.
4. **The staff screens read the records.** Saved, New prospects and Home's health check use the Active jobs. Jobs ›
   Settings keeps the GitHub settings and shows the last import: when, how many added, updated and closed, or its error.
5. **Jobs › Active and Jobs › Closed.** Two tables in the admin design system: title (linking to the posting), company
   (linking to its Organization when there is one), program, type, location, date found, apply by, and how many students
   saved it. Search and a program filter. Closed adds the date it closed. Both need the Administrator role, like the rest
   of the Jobs menu.
6. **First run.** The first import after the update stores every posting in the feed as Active. Nothing is Closed before
   then.

## Decisions for the owner

1. **Can staff change an imported job?** Recommended: no editing of the text (the feed would overwrite it at the next
   import), but staff can **Hide from the board**, which keeps that job off the board even while it stays in the feed.
2. **Partner jobs on Jobs › Active?** Recommended: yes, listed with a "Partner" label and linking to their review screen,
   where they are still managed; they are not copied into `ci_job`.
3. **How long are Closed jobs kept?** Recommended: kept, since Trends in phase 5 needs the history. They hold no
   personal data (company postings only). Uninstalling with "delete data" removes them.

## Tests

- `dev/checks.php`: the import plan (new, changed, closed, reopened; a failed or empty feed closes nothing), the saved
  key built the same way as `site.js`, and the endpoint's shape.
- End-to-end: the board shows the same jobs as before from the test feed; a posting removed from the test feed becomes
  Closed and leaves the board, and comes back as Active; Jobs › Active and Closed list them; Saved and New prospects
  still count the same; access for Administrators only; WCAG 2 AA on both screens. Then the full suite on a fresh site.

## How the work is carried on

The owner's rule for this chain of work: each session builds one phase, then hands off to a fresh session. When phase 4
is built, tested, documented and pushed, this session writes the next handoff (`handoff-careers-industry-admin.md`, the
same format, with this rule carried in its hard rules) for phase 5, and stops. Phase 5's session does the same for
whatever is left (the Convert pages removal, then the pull request when the owner asks), and so on until all the work is
done.

## Not in this phase

- Application tracking and Trends (phase 5).
- Changing what the board shows or how it looks.
- Editing posting text in WordPress.
