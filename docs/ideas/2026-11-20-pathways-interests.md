# Idea: student interests and Pathways area pages

**Status:** designed on 2026-11-23. See [the design](../superpowers/specs/2026-11-23-pathways-career-interests-design.md), which replaces everything below.

## What it is

1. **Interests.** Signed-in students tick the Pathways areas and industries they're interested in, on the Pathways page and as a step in onboarding. Both places read and write the same list, so they stay in sync. The list is part of the student's profile, so staff and faculty know what kind of job each student is looking for.
2. **Area and industry pages.** Each Pathways area (e.g. "Brand & identity") and each industry gets its own page: what the work is, the skills it needs, the titles it goes by, and the companies in that industry or hiring for that kind of role. This gives students a much better picture of each option.

## Decided so far

- **Granularity: areas, not individual titles.** One page and one checkbox per area (21 today: 10 GD, 11 ID), each page listing the role titles it covers. Industries (about 49) get their own checkbox and page. Writing 144 near-duplicate title pages was ruled out.
- **Who sees a student's interests:** staff and faculty; partners too, in the student directory, only if the student has chosen to share.

## What exists today (from the code)

- Roles (`ci_role`) and Industries (`ci_industry`) are collections edited under Site Content › Pathways. They aren't public and have no pages; the Pathways page gets only titles (`inc/site-data.php`, `assets/js/sections/pathways.js`).
- An area is only a text field on each role (`ci_area_gd`, `ci_area_id`), not a record of its own, so area pages need somewhere to keep their description and skills.
- Employers already link to Industries, so "companies in this industry" can come from the Employers collection. Roles link to Industries but not to Employers.
- Onboarding (`/me/onboard` in `inc/accounts/rest.php`) asks Student or Faculty, major and graduation year; an interests step would follow.
- Jobs come from the external feed with free-text titles, so matching jobs to interests could only be done by title search.

## Open questions for later

- Is an area its own record (with description, skills, photo), and how does a role belong to one?
- Is the interests step in onboarding required or skippable? What about students whose major is "Other"?
- How do interests show to staff and faculty: profile, directory filter, Reports, CSV?
- Does sharing interests with partners fall under the existing sharing consent, or need its own wording?
- Who writes the area and industry pages, and what does a page show while it's still empty?
- Do interests feed anything else, such as job alerts, Portfolio Review matching (Expertise Areas) or Expo prep?
- What happens to interests at the June alumni conversion?
