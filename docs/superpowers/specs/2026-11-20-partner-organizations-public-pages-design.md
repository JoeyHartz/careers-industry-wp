# Partner Organizations on the public pages: design

Agreed in a design session on 2026-11-20. Terms are defined in [`CONTEXT.md`](../../../CONTEXT.md) (Partners and alumni). The decision has an ADR: [0004](../../adr/0004-partner-organizations-replace-public-collections.md).

## Goal

Stop keeping the Employers, Community Partners and Alumni collections by hand in Site Content. The Employers and Community pages, and the "Students and alumni have joined" strip, read from Partner Organizations; the Alumni page reads from Public Alumni Profiles. Staff choose what is shown with switches on each organization.

## Scope

1. **Goes:** the Employers (`ci_employer`), Community Partners (`ci_community`) and Alumni (`ci_alumni`) collections.
2. **Stays as it is:** Student Portfolios, Roles and Industries.

## Partner Organizations

3. **One record per company.** A Partner Organization exists whether or not anyone from it holds an account. Staff can create one with no Members; people who later sign up from one of its domains join it as usual. When its last Member leaves, it stays.
4. **Public details**, on every organization:
   - logo, website, location, summary (both types)
   - focus area (community)
   - industries and majors hired (employer)
   - Partnership level (employer; staff only)
   - Semesters active is dropped.
5. **Who edits.** Any Member edits the public details of their organization from their account, and changes show at once. Staff can edit any organization. Partnership level, Listed and In the Strip are staff only.
6. **Listed.** Staff decide whether an organization is shown on the Employers or Community page (by its type). Members can ask:
   - *to be listed*: the request waits in the Review queue for staff.
   - *to be removed*: it takes effect at once, and staff are told.
7. **In the Strip.** A separate staff switch: the organization's name appears in the "Students and alumni have joined" strip on the home and Pathways pages. It does not need to be Listed.
8. **Ways engaged**, worked out rather than typed, counting the last two academic years:
   - **Career fair / Illinois Design Expo:** the organization was an Exhibitor.
   - **Portfolio reviews:** one of its Members was a Reviewer.
   - **Hiring:** it posted an approved job.
   - **Sponsored studio** and **Field trip:** staff tick these (neither is tied to an organization anywhere else on the site).
   Shown as small tags on the Employers cards, and on the organization's edit screen for staff.
9. **Order on the pages.** By Partnership level (Program Partner, Studio Partner, Supporter, none), then alphabetically. Community partners have no level, so their page is alphabetical.

## The cards

10. **Employers page:** logo (or initials), name linking to the website, "Partnership level · Location", Ways engaged tags. Only Listed employer organizations.
11. **Community page:** logo (or initials), name linking to the website, "Focus area · Location", summary. Only Listed community organizations.
12. A section with nothing to show still hides itself, as now.

## Expo

13. An Exhibitor's logo comes from its own Partner Organization. The "link to a partner logo" step on a Table Registration goes away.
14. Being an Exhibitor doesn't make an organization Listed. The Expo page shows its Exhibitors either way. Staff may be prompted to consider listing it when they confirm a Table Registration, but nothing changes on its own.

## Alumni

15. The Alumni page shows only Public Alumni Profiles, switched on by the alumni themselves. Staff no longer list alumni without an account.
16. **An alum who is a Member** of a Partner Organization (an approved Employer Partner) shows that organization's name as their company. While they're a Member, the free-text company field is locked; if they leave, it is free text again.

## Staff screens

17. Organizations stay under **Accounts › Organizations**. Each one's edit screen holds the public details, Partnership level, Listed, In the Strip, Sponsored studio and Field trip, and shows the worked-out Ways engaged.
18. Employers, Community Partners and Alumni leave **Site Content**. In their place, Site Content points to Organizations ("Partner logos are managed in Organizations").

## Moving over (once)

19. **Employers and Community entries.** A one-time screen proposes a match for each entry against existing organizations: website domain against the organization's email domains, then name. Staff confirm or correct each match, then run it. Unmatched entries become organizations with no Members.
    - published → Listed; draft → not Listed
    - "Show in the strip" → In the Strip
    - logo, website, location, level, summary, focus area, industries and majors hired carry over; Ways engaged ticks for Sponsored studio carry over
20. **Alumni entries.** Staff get a one-time export (name, year, title, company, program), then the entries are deleted.
21. **Fresh installs.** The starter content that adds the five current partners creates them as Listed organizations with no Members, instead of Employers entries.

## Not in scope

- A public page for each organization.
- Cards showing an organization's open jobs or Members.
- Linking an alum's free-text company to a Partner Organization (other than item 16).
- The Pathways area and industry pages (see `docs/ideas/2026-11-20-pathways-interests.md`). They will later list Listed employer organizations by industry.

## Left to the builder

- Where public details and requests live on the account page, and how a logo is uploaded and stored so it can be served publicly.
- How the Ways engaged tags are worked out and cached.
- Keeping personal data export and erase, the uninstall wipe, reports and the e2e tests in step with the removed collections.
