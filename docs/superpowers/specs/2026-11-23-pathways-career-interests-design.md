# Pathways, Career Interests and Pathway and Industry pages: design

Agreed in a design session on 2026-11-23, from the idea in [`docs/ideas/2026-11-20-pathways-interests.md`](../../ideas/2026-11-20-pathways-interests.md). Terms are defined in [`CONTEXT.md`](../../../CONTEXT.md) (Pathways). No ADR: none of the decisions is both hard to reverse and surprising.

Points marked **(builder's call, made here)** were not put to the site owner; they are the writer's choices and can be changed without going back, as long as the agreed behaviour holds.

## Goal

1. Students say which Pathways and Industries they want to work in (their Career Interests), so staff know what each student, and each class, is looking for.
2. Each Pathway and each Industry can have its own public page, so students get a real picture of the option: what the work is, the skills, the titles it goes by, and who is in that industry.

## Non-goals

- Career Interests feed nothing automatic: no job alerts, no Portfolio Review matching, no Expo prep. Expertise Areas are untouched.
- No page per Role Title, and no page per Partner Organization.
- No jobs on Pathway or Industry pages, and no "companies hiring for this role" (there is no data behind either).
- Faculty get no new view of students who have not shared.
- Only students have Career Interests: not faculty, partners or alumni.
- No tool to merge two Pathways or two Industries.
- The contact form's topics (`interests` in site data, `cic_interests` in the code) are a different thing and do not change.

## Anti-goals

- Renaming a Pathway or Industry must never lose a student's tick or break its page address.
- A student's Career Interests must never reach faculty, partners or alumni unless the student turned on that sharing item. Nobody who has already consented to sharing starts sharing them by default.
- Step 1 must not change what the Pathways page shows.

## Three steps

Each is released on its own, in this order.

| Step | What ships | What a visitor notices |
|---|---|---|
| 1 | Pathway becomes a record | Nothing |
| 2 | Career Interests | Students can tick; staff see ticks; directory and Reports gain them |
| 3 | Pathway and Industry pages | Pages appear as staff turn them on |

## Step 1: the Pathway record

1. **A Pathway is its own record**, a private content type edited under Site Content › Pathways beside Roles and Industries, with a Details box as they have **(builder's call, made here)**. In step 1 it has a name, an order and its majors.
2. **Majors.** A Pathway belongs to Graphic Design, Industrial Design or both, set in the Major box as an Industry's is **(builder's call, made here)**.
3. **Role Titles pick their Pathway.** The two text fields "Area for Industrial Design" and "Area for Graphic Design" become two lists, "Pathway for Industrial Design" and "Pathway for Graphic Design", each offering the Pathways of that major and "none". A Role Title's own major is still set from which of the two is filled.
4. **Order.** Pathways show on the Pathways page in their own order, not in the order of their first Role Title as now. A Pathway in both majors has one order used for both **(builder's call, made here)**.
5. **Conversion on upgrade**, once, automatic:
   - one Pathway per distinct area label; labels that differ only in capitals or spacing count as the same **(builder's call, made here)**;
   - its majors are the majors the label is used under, so "Leadership & independent work" becomes one Pathway in both;
   - its order is where it appears on the Pathways page today;
   - every Role Title is pointed at its Pathway or Pathways, and its old label is then removed.
6. **Near-duplicates.** The shipped data has 20 distinct labels and none are near-duplicates (checked 2026-11-23). On a site where staff have edited labels, the upgrade shows staff a notice listing any Pathways with similar names so they can fix them by hand.
7. **A new site** is seeded with the 20 Pathways directly.
8. **The Pathways page and the Employers page's "Who you'll meet"** get the same data in the same shape as today. Checks compare the page before and after.
9. Deleting a Pathway that still has Role Titles is refused; the screen says to move them first **(builder's call, made here)**.

## Step 2: Career Interests

### Ticking

10. **Who.** Students only, including a student whose account is still awaiting approval. The save is refused for anyone else.
11. **What.** Any Pathway and any Industry, whatever the student's major. A student may tick none.
12. **Where:**
    - **After onboarding:** a second, optional screen, "While you wait for approval, tell us what you're interested in", with Save and Skip. The onboarding form itself does not change. The screen is shown once; a student who skips is not shown it again.
    - **The Pathways page:** a tick box beside each Pathway and each Industry. This is the full picker.
    - **The account area:** a "My interests" section listing what is ticked, with a remove control on each and a link to the Pathways page to add more.
    - **Each Pathway and Industry page** (step 3): an "I'm interested" tick.
13. **One list.** All four places read and write the same list, saved as each tick changes; there is no separate Save on the Pathways page **(builder's call, made here)**.
14. **Own major first.** On the after-onboarding screen and the Pathways page, a GD or ID student sees their own major's Pathways first with the other major one click away. A student whose major is Other sees both equally.
15. **No limit.** With more than 5 Pathways or more than 8 Industries ticked, a note appears: "The fewer you pick, the more useful this is to the people helping you."
16. **Nudge.** A student with no ticks sees a one-line prompt on the Pathways page and in "My interests". No email, no banner elsewhere.
17. **Everyone else on the Pathways page.** A signed-out visitor sees "Sign in to save your interests". Signed-in faculty, partners, alumni and staff see no tick boxes and no prompt.
18. **No line saying who sees them** is shown where ticks are made. The privacy notice says it (point 31).

### Who sees them

19. **Staff** see every student's Career Interests, shared or not.
20. **Faculty, partners and alumni** see them only when the student has turned on a new, fifth sharing item, **"My career interests"**, listed with the four existing items. It starts off for everyone, including students who already share other items. Nobody is asked to consent again.
21. The consent record for a sharing change stores the new item as it stores the others. The consent version is set to the release date, because the list of items offered has changed; existing records keep the version they were made under **(builder's call, made here)**.
22. **Only the student edits them.** Staff have no control to change a student's ticks.

### Where staff, faculty, partners and alumni see them

23. **Staff account screen:** a Career Interests section listing the student's Pathways and Industries and whether they are shared.
24. **Directory card:** when shared, two lines, "Pathways:" and "Industries:", with the names. A name links to its page when it has one (step 3). When not shared, or empty, the lines are absent.
25. **Directory filters:** a Pathway filter and an Industry filter beside Major and Class of. A note says they find only students who share their interests. They never match a student who has not shared them, for any viewer, staff included, since the directory shows staff the same card as everyone **(builder's call, made here)**.
26. **Reports:** a Career Interests report, with CSV:
    - students per Pathway and per Industry, split by major and graduation year;
    - approved students only; students awaiting approval are left out;
    - the number of students with no ticks, per major and year, so a low count is not read as low interest;
    - each tick counts once, however many a student has;
    - past classes are selectable by graduation year (point 28);
    - it counts all students, shared or not, and names nobody.
27. The existing "Profiles and sharing" report gains the fifth sharing item.

### Over time

28. **June alumni conversion.** The ticks are kept as they were. They are no longer editable, are not shown in the directory, on a Public Alumni Profile or in the alumnus/alumna's account, and are visible to staff only: on the account screen and, by graduation year, in the report. Sharing is already reset at conversion.
29. **Renaming** a Pathway or Industry keeps every tick.
30. **Deleting** a Pathway or Industry that students ticked: the confirmation says how many students ticked it. Nobody is emailed. Moving it to the trash hides the ticks and restoring it brings them back; deleting it permanently removes them **(builder's call, made here)**. A Pathway or Industry set back to draft is treated as in the trash for this purpose.
31. **Privacy notice.** The notice already says staff can see all account information. It gains one sentence:

    > **Career interests** a student ticks (the Pathways and Industries they want to work in) are seen by Industry Relations staff, and by faculty, partners and alumni only if the student chooses to share them.

    The plugin changes the default text, which only a new site gets, because it never overwrites an edited notice. On the live site, staff add the sentence by hand. "Ask everyone to agree again" is not used.
32. **Personal data.** Career Interests are included in a person's data export and removed when their data is erased.
33. Changes to ticks are not written to the account log **(builder's call, made here)**: they are frequent and the current list is what matters. Turning the sharing item on or off is logged as the other items are.

## Step 3: Pathway and Industry pages

### Having a page

34. Every Pathway and Industry has a staff switch, **Show its page**, off to start. With it off there is no page: the Pathway or Industry is a name and a tick box on the Pathways page. With it on, its name on the Pathways page, on directory cards and in "My interests" links to the page.
35. **Preview.** Staff can open the page's address while the switch is off, with a bar saying only staff can see it. Everyone else gets "not found".
36. Pages are public; no sign-in is needed to read one.

### A Pathway page

37. Staff write, in the Details box:
    - summary: one or two sentences, also used as the search snippet;
    - "What the work is": plain paragraphs **(builder's call, made here: not the block editor)**;
    - skills: one per line, kept on this Pathway only (no shared skills list);
    - photo: the featured image; optional.
38. The page adds:
    - its Role Titles, each with its level (Entry, Mid, Senior, Lead) when set; for a Pathway in both majors, grouped by major;
    - the Industries its Role Titles are linked to, each linking to its page when it has one;
    - the "I'm interested" tick for a signed-in student, or "Sign in to save your interests" for a signed-out visitor.
39. Any part with nothing in it is left out.

### An Industry page

40. Staff write: the existing one-line description, a longer description (plain paragraphs), and a photo.
41. The page adds:
    - the Pathways whose Role Titles are linked to it, each linking to its page when it has one;
    - the Listed Partner Organizations in it, by name, linking to the Employers or Community page (there is no page per organization);
    - the "I'm interested" tick, as on a Pathway page.
42. Any part with nothing in it is left out, including the organizations.

### Addresses

43. A Pathway's page is at `<the Pathways page>/<name-as-slug>`, e.g. `/pathways/brand-identity/`. An Industry's is at `<the Pathways page>/industries/<name-as-slug>`, e.g. `/pathways/industries/consumer-electronics/`.
44. Staff can edit the last part. It does not change when the name changes; when staff do change it, the old address redirects permanently to the new one **(builder's call, made here)**.
45. A Pathway cannot take the address `industries`. A real page at the same address wins over a Pathway or Industry.
46. `<the Pathways page>/industries/` on its own redirects to the Industries part of the Pathways page **(builder's call, made here)**.
47. Pages are drawn on the server, as Event pages are, and are in the sitemap only while they have a page **(builder's call, made here)**.

## Things to know before building

- **Role Titles are not linked to Industries in the shipped data.** The "Related industries" field exists on each Role Title but the seed leaves it empty. Until staff fill it in, a Pathway page shows no Industries and an Industry page shows no Pathways (points 38, 41). That is 128 Role Titles to link. The pages work without it; they are thinner.
- **The idea file's counts** (21 areas, about 49 industries) count per major. There are 20 distinct Pathways and 48 distinct Industries; 16 of the 128 Role Titles are in both majors.
- **Two pickers.** The after-onboarding screen is in the account area and the full picker is on the Pathways page. They are built from one shared piece so they cannot drift.
- **The Pathways page needs more data in step 2** than the titles it gets today (each Pathway's and Industry's identity, and in step 3 its page address). The data is extended; nothing that reads it today changes.

## Testing

- Step 1: checks that the conversion makes the right Pathways from the shipped data and from edited labels (both majors, capitals and spacing, an empty label), and that the Pathways page data is identical before and after.
- Step 2: end-to-end tests for ticking in each of the four places and seeing it in the others; the sharing item off and on, as seen by staff, faculty, a partner and an alumnus/alumna; the directory filters; the report's counts and CSV; conversion to alumni; rename, trash, restore and delete; export and erasure; and that a non-student cannot save ticks.
- Step 3: end-to-end tests for the switch, the staff preview, "not found" for others, each automatic part appearing and being left out when empty, address edits and redirects, and the reserved address.
