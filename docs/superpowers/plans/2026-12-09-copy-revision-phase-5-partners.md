# Copy revision phase 5: Partners, contact and messages

> Built with the dev-skills `build` skill: one fresh subagent per task, a review after each, verify before the pull request. Steps use checkboxes (`- [ ]`).

**Goal:** Put the approved wording on the partner pages (Partner with us, Employers, Community, Alumni), the Contact page, the site messages and the page-not-found screen, so each partner page leads with its audience's main action (employers post a role, community partners start a conversation with hosting an intern first, alumni send an update), says "Industry Relations", spells out campus shorthand, and drops every "[TBA]" and italic heading.

**Architecture:**
- Partner with us: `careers-industry/assets/js/sections/partners.js` (`partners.head`, `partners.ways`, `partners.studios`, `partners.levels`, and the `TIERS` list `Partner with us|Partnership levels`); the ways list `WAYS` (`Partner with us|Every way in, by time`) is a `TD()` in `careers-industry/assets/js/site.js` (line 184), shared with the Home band (`home.partners`).
- Employers, Community and Alumni: `careers-industry/assets/js/sections/employers.js`, `community.js`, `alumni.js`. A new page's default section order is the order of the `SECTION()` calls in the file: `tools/site-text.js` writes them in that order to `site-text.json`'s `sections`, and `ci_page_sections()` (`careers-industry/inc/sections.php`) builds a new page from it. Existing pages hold `ci/section` blocks in their saved order, so they keep it (Decision 6).
- Contact: `careers-industry/assets/js/sections/contact.js`. Site messages: `TR('Messages|…')` in `careers-industry/assets/js/site.js`. Page not found: `ci_t( 'Not found|…' )` in `ci_render_page_area()`, `careers-industry/inc/blocks.php` line 146.
- Converted pages read every key through `$w( '<key>' )` (`careers-industry/inc/convert-sections.php`, `convert-drawn.php`); page heads go through the `$heads` loop in `convert-sections.php` (line 99) into `ci_conv_head()` (`careers-industry/inc/convert.php` line 298). Built-in page excerpts that copy each Intro are in `ci_page_defs()`, `careers-industry/inc/pages.php` lines 20–24.
- `node tools/site-text.js` rebuilds `careers-industry/inc/site-text.json`; `npm run copy-map` rebuilds `careers-industry/inc/copy-migration.json`. `dev/checks.php` pins each task's defaults with `$ci_copy_expect( '<page>', [ … ] )`, each described on `docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx`, and runs the voice check against `dev/voice-baseline.json`.

**Tech stack:** PHP 8.0–8.3 with WordPress (block theme and plugin), vanilla JavaScript, Python for `tools/patterns.py`, Node build tools, Playwright end-to-end tests, the Astro (Starlight) Learn site in `docs/site/`.

**Spec:** `docs/superpowers/specs/2026-12-06-copy-revision-design.md`, phase 5, and Global constraints. Wording: the copy deck `docs/superpowers/specs/2026-12-06-copy-revision.md`, sections "Partner pages" (lines 290–370) and "Site messages and page not found" (lines 372–390). Progress log: `docs/superpowers/specs/2026-12-06-copy-revision-progress.md` (read phase 4's "For the next phase").

## Global Constraints

Copied word for word from the brief:

1. Apply the copy deck's wording exactly, and change no field the deck doesn't list, except under constraint 3. Where the deck and `docs/voice.md` disagree, the deck wins; record it as a Ruling.
2. Every other visitor-facing string a phase writes follows `docs/voice.md`, written with the `voice` skill.
3. Site-wide rules, applied to every default, listed in the deck or not: no `<i>` in any heading, headline or eyebrow; "Careers staff" and "staff" in visitor text become "Industry Relations"; no "[TBA]"; "tick" becomes "select" or "check"; times are written "10 a.m." and "10 a.m. to 3 p.m."; dates are written "Jan. 27"; phone numbers are written "123-456-7890"; no em-dashes; all-caps labels become sentence case (use CSS `text-transform` if the design needs capitals).
4. Never rename a wording key (`Group|Label`). Add a key only where the deck adds a field, and add it to the section's `SEC_KEYS`, converter and pattern.
5. An Event's status word stays **Cancelled** (CONTEXT.md); prose about a sign-up uses "canceled". The proper names keep their capitals: Industry Relations & Careers, Illinois Design Expo, FAA Spring Career & Internship Fair, Portfolio Reviews, Guest Speakers, Field Trips, Pathways, My Expo, Sponsorship Package, Representative, Workshop Place.
6. For every changed default, search the repo for the old string and update every copy: `tools/patterns.py`, `inc/convert-*.php`, `parts/*.html`, `dev/checks.php` and `tests/e2e/specs/*.js`.
7. After changing a `T()`, `TD()`, `TR()` or `ci_t()` default, run `node tools/site-text.js` and `node tools/site-text.js --check`; after changing `tools/patterns.py`, run `python3 tools/patterns.py` and its `--check`.
8. Each task removes its pages' keys from `dev/voice-baseline.json` as it fixes them; the voice check (`php dev/checks.php`) passes after every task.
9. Every task updates the docs in the same commit, as AGENTS.md says; a task is not done while `cd docs/site && npm run coverage` lists anything.
10. Before each pull request: `php dev/checks.php`, `vendor/bin/phpcs`, the `site` job's checks, the docs check, and the end-to-end specs the phase touched, or a note that Docker isn't available and CI runs them.

This phase's own constraints:

- **Names fixed by this plan.**
  - One new wording key: `Community|Intro › Button` (default `Start a conversation`). It is already covered by `SEC_KEYS['community.head']`'s prefix `Community|Intro`, so `SEC_KEYS` doesn't change. No key is renamed.
  - `pageHead(num, aud, title, lede, lede2, after)` in `site.js` gains a sixth argument `after`: HTML drawn inside the page head's `<section>`, after the ledes (empty or missing: nothing). `ci_conv_head( $num, $aud, $lede, $lede2 = '', $after = '' )` in `convert.php` gains a fifth: block markup appended inside the head group after the ledes.
  - Check calls in `dev/checks.php`, each added after the last existing `$ci_copy_expect( … )` call and its source checks, before the `// each page's copy expectations are described on the checks page` line: `$ci_copy_expect( 'partners', … )` (Task 1), `'employers'` (Task 2), `'community'` (Task 3), `'alumni'` (Task 4), `'contact'` (Task 5), `'messages'` (Task 6). Each row is `[ string $key, array $path, mixed $want ]`, `[]` path for a whole-string default; `ci_copy_expect_at()` reads list indexes and object keys. Each call gets its paragraph on `scripts-and-pathways.mdx`, named exactly `` `$ci_copy_expect( '<page>', … )` `` (a check fails otherwise).
  - Expected values are written as they will appear in `site-text.json`, with the deck's curly apostrophes (`’`).
- **Data shapes.**
  - `Partner with us|Every way in, by time` (`WAYS`): list of `[ commitment 1–5, time, headline, text, button label, contact topic ]`, five rows; only the cells under Wording change.
  - `Partner with us|Partnership levels` (`TIERS`): list of `[ level, tag, summary, [ benefits ], color ]`, three rows.
  - `Employers|Ways to hire › Tiles`, `Community|Work together › Tiles`, `Alumni|Ways to help › Tiles`: lists of `{ k, t, d, go, action?, href?, tone? }`. `action` opens the Contact form on that topic; `href` goes to a page; `tone` is `hot`, `dark` or absent.
  - `Community|Good for both sides › For your organization` and `› For students`: lists of `[ topic, detail ]`.
- **Wording.** The deck's Proposed text, exactly. Laid out by key:
  - Task 1, Partner with us (`partners.js`, and `WAYS` in `site.js`):
    - `Partner with us|Intro` = `Work with Industrial Design and Graphic Design students in the way that fits your time, from posting one role to a multi-year partnership.`
    - `Partner with us|Every way in, by time › Heading` = `Ways to work with us`; `› Help` = `Options are listed from the smallest time commitment to the largest.`
    - `Partner with us|Every way in, by time` `[0][1]` = `A few minutes` (`[0][2]` stays `Post a role.`); `[1][2]` = `Host a table at a fair.`, `[1][3]` = `The College of Fine & Applied Arts (FAA) Spring Career & Internship Fair on campus, or the Illinois Design Expo in Chicago.`; `[2][2]` = `Sponsor a studio project.`, `[2][3]` = `Bring a brief to a semester-long studio course. Receive 10 to 16 researched concepts, a final presentation and a process book.`; `[3][2]` = `Become a Studio Partner.`, `[3][3]` = `One sponsored studio project a year, first choice of fair tables, and invitations to critique student work.`; `[4][1]` = `Several years`, `[4][2]` = `Become a Program Partner.`, `[4][3]` = `Fund a named scholarship or lab, collaborate on research over several years, and work with one contact in Industry Relations.`
    - `Partner with us|Sponsored studios › Heading` = `Sponsored studio projects`; `Partner with us|Sponsored studios › Partners receive` `[2]` = `Time with students before they go on the job market`
    - `Partner with us|Sponsored studios › Eyebrow (dates)` = `Proposals due Apr. 1 / Nov. 1` (Global constraint 3, dates)
    - `Partner with us|Partnership levels › Heading` = `Partnership levels`
    - `Partner with us|Partnership levels` `[0][2]` = `Pays for student travel, materials and exhibition costs.` (`[0][1]` stays `Annual gift`); `[1][1]` = `Annual`, `[1][2]` = `A sponsored studio project every year.`, `[1][3][2]` = `First choice of career fair tables`; `[2][2]` = `A multi-year collaboration with Industrial Design or Graphic Design.`
    - `careers-industry/inc/pages.php` `partners` excerpt = the new Intro.
    - `tools/patterns.py` `BAND` (the navy band, also in the landing page): heading `Start small.<br>Stay for years.` = `Ways to work with our students` (the Home band's default since phase 2). Its lede and buttons stay.
  - Task 2, Employers (`employers.js`):
    - `Employers|Intro` = `Recruit Industrial Design and Graphic Design students and recent graduates, sponsor a studio project, and meet students at career fairs. Start by posting a role. It takes a few minutes.`
    - `Employers|Ways to hire › Heading` = `Ways to hire Illinois design students`
    - `Employers|Ways to hire › Tiles` `[0].d` = `Send us a job or internship, and we’ll share it with Industrial Design and Graphic Design students. We encourage paid internships.`; `[1].k` = `Each spring · Campus`, `[1].d` = `Host a table at the College of Fine & Applied Arts Spring Career & Internship Fair.`; `[2].d` = `A one-day fair and evening reception in Chicago for 20 to 35 employers. Date to be announced.`; `[3].k` = `Proposals due Apr. 1 / Nov. 1` (Global constraint 3, dates; same words as Task 1's eyebrow), `[3].d` = `Bring a brief to a semester-long studio course and give feedback at kickoff, midterm and final reviews.`
    - `Employers|Who you’ll meet › Heading` = `Who you’ll meet`; `› Note` = `Typical first roles for our graduates. See <a href="#pathways">Pathways</a> for more.`
    - `Employers|Partners › Heading` = `Organizations we work with`
    - `Employers|Go further › Heading` = `Annual partnership`; `› Text` = `An annual partnership lets you sponsor a studio project every year and choose your fair table first, and it supports the programs.`
    - `careers-industry/inc/pages.php` `employers` excerpt = the new Intro.
  - Task 3, Community (`community.js`):
    - `Community|Intro` = `Nonprofits and public organizations in Champaign-Urbana and Champaign County can host a design student as an intern or work with a class on a local need. Tell us what your organization needs, and we’ll help you find what fits.`
    - `Community|Intro › Button` (new) = `Start a conversation`, a main (`btn hot`) button under the intro that opens the Contact form on the topic `Other`.
    - `Community|Good for both sides › Heading` = `What each side gets`
    - `Community|Good for both sides › For your organization` = `[ [ 'Design help', 'Students work on something you need, such as a campaign, signage, a service or a product.' ], [ 'Local designers', 'Get to know design students who study and live in your community.' ] ]`
    - `Community|Good for both sides › For students` `[1]` = `[ 'Local impact', 'Students see their work used in their own community.' ]` (`[0]` stays)
    - `Community|Work together › Heading` = `Ways to work together`
    - `Community|Work together › Tiles`, in this order:
      0. `{ k: 'Internships', t: 'Host an intern', d: 'A student works with your team for a semester or a summer. We encourage paid internships. Students can also earn course credit for an internship. Contact Industry Relations to talk through what fits.', go: 'Talk about hosting an intern', action: 'Other', tone: 'hot' }`
      1. `{ k: 'Studio course', t: 'Bring a project', d: 'Propose a community challenge for a studio course. Fall proposals due April 1, spring proposals due November 1.', go: 'How studios work', href: '#partners/studios' }` (no tone)
      2. `{ k: 'Each spring', t: 'Meet students', d: 'Host a table at the spring career fair. Nonprofit and public-sector rates are available.', go: 'Fair details', href: '#events' }`
      3. `{ k: 'Any time', t: 'Start a conversation', d: 'Not sure what fits yet? Tell us about your organization and what you need.', go: 'Get in touch', action: 'Other', tone: 'dark' }` (unchanged)
    - `Community|Partners › Heading` = `Organizations we work with`
    - `Community|Recent work › Heading` = `Recent work` (accent removed only; Global constraint 3)
    - `careers-industry/inc/pages.php` `community` excerpt = the new Intro.
  - Task 4, Alumni (`alumni.js`):
    - `Alumni|Intro` = `Stay connected to the School of Art & Design and help current students start their careers. Start by telling us where you are now.`
    - Section order (the `SECTION()` calls, after `alumni.head`): `alumni.touch`, `alumni.help`, `alumni.now`, `alumni.events`.
    - `Alumni|Stay in touch › Heading` = `Tell us where you are`; `› Text` = `Changed jobs, started a studio or moved cities? We’d like to hear. Your updates help students see where an Illinois design degree can lead.`
    - `Alumni|Ways to help › Heading` = `Ways to help`
    - `Alumni|Ways to help › Tiles` `[0].d` = `Answer questions, look at student work and talk about your own career path.`; `[1].d` = `Join a portfolio review and give students feedback before the career fair, in person or on Zoom.`
    - `Alumni|Where they are now › Heading` = `Where alumni are now`
    - `Alumni|Come back › Heading` = `Alumni events`
    - `careers-industry/inc/pages.php` `alumni` excerpt = the new Intro.
  - Task 5, Contact (`contact.js`):
    - `Contact|Page label` = `For partners and alumni`
    - `Contact|Intro` = `Tell us what you’re looking for. Industry Relations replies within three business days.`
    - `Contact|For faculty › Label` = `For faculty`; `› Heading` = `This form is for partners and alumni`; `› Text` = `Email Industry Relations at jhartz4@illinois.edu, or submit an event from your account.`
    - `Contact|For students › Heading` = `This form is for partners and alumni`; `› Text` = `Book a career advising appointment for help with your resume, portfolio, internship credit, job search or an offer.`
    - `Contact|Write to us › Heading` = `Write to us`; `› Text` = `For employers, community partners and alumni.`
    - `Contact|Meeting › Heading` = `Book a meeting`; `› Text` = `Prefer to talk? Book a meeting with Joey Hartz in Industry Relations about recruiting, sponsored projects, internships, the career fair, giving or mentoring.`; `› Notes hint` = `Add a role, a project idea or links if you have them.`
    - `Contact|Meeting sent › Heading` = `Request sent`; `› What happens next` = `You’ll get a calendar invite by email when it’s confirmed, usually within one business day.`
    - `careers-industry/inc/pages.php` `contact` excerpt = the new Intro.
  - Task 6, site messages and page not found (`site.js`, `blocks.php`):
    - `Messages|Saved jobs › Couldn’t save` = `Couldn’t save this role. Try again, and if it keeps happening, contact Industry Relations.`
    - `Messages|Tracker › Couldn’t add` = `Couldn’t add this to your tracker. Try again, and if it keeps happening, contact Industry Relations.`
    - `Messages|Event sign-up › Couldn’t sign up` = `Couldn’t sign you up. Try again, and if it keeps happening, contact Industry Relations.`
    - `Messages|Event sign-up › Cancelled` = `Sign-up canceled.`
    - `Messages|Forms › Try again` = `Try again. If it still doesn’t send, email jhartz4@illinois.edu.`
    - `Messages|Advising › Pick a topic` = `Choose a topic to continue.`
    - `Messages|Job feed › Couldn’t load` = `<b>The job list couldn’t load.</b> Refresh the page, or try again in a few minutes.`
    - `Messages|Job feed › Sample listings` = `<b>These are sample listings.</b> The live job list couldn’t load. Refresh the page to try again.`
    - `Messages|Job feed › Live` = `{count} open roles{new} · updated every weekday`
    - `Messages|Copy › Selected` = `Selected. Press Ctrl+C (or Command+C on a Mac) to copy.`
    - `Messages|Saved jobs › Removed` = `Removed from saved roles.`
    - `Not found|Text` = `We couldn’t find that page. It may have moved. Try one of these instead.`; `Not found|Button 3` = `Go to the home page`
    - Server copy (Global constraint 6): `careers-industry-core/inc/advising.php` line 1408, `$errs['topic'] = 'Pick a topic.';` = `'Choose a topic to continue.'`.
- **The rules.**
  - After any default change: `node tools/site-text.js`, `node tools/site-text.js --check`, then `npm run copy-map` and `node tools/copy-migration.js --check`; commit `site-text.json` and `copy-migration.json` with the task. After a `tools/patterns.py` change: `python3 tools/patterns.py` and `python3 tools/patterns.py --check`; commit the regenerated `careers-industry/patterns/*.php`.
  - Community's intro button: drawn by `community.head` as `pageHead(…, '', '<div class="phead-btns"><button class="btn hot" type="button" data-action="inquire" data-interest="Other">' + T('Community|Intro › Button', 'Start a conversation') + ' ' + A.ARR + '</button></div>')`; converted by the `$heads` loop passing, for `Community` only, `ci_conv_btns( [ $w( 'Community|Intro › Button', 'html' ), ci_conv_inquire( 'Other' ), 'hot' ] )` as `ci_conv_head()`'s `$after`. An empty saved button label draws no button, in both. Give `.phead-btns` a top margin in `careers-industry/assets/css/site.css` only if the button touches the lede (match the gap the page head uses elsewhere; no new colors).
  - Alumni's new order reaches new pages only: reorder the `SECTION()` calls in `alumni.js`; leave existing pages' blocks, `ci_migrate_sections()` and the converters alone.
  - Leave alone (out of this phase or not on the deck): section titles in `SECTION(…, '<title>')` and `convert-features.php` (editor names: "Every way in, by time", "Sponsored studios", "Come back (events)"); `WAYS[0][3]` "…with ID and GD students…" and every other row or tile cell the deck doesn't list; "Dedicated industry liaison" in the Program Partner benefits; the Employers Expo tile's `k` "Spring 2027 · Chicago"; code-drawn capitals (`w[1].toUpperCase()` in `partners.js` and `home.js`), parked for Phase 6 as in phases 2 and 3; the generic sample patterns `cards`, `tiles`, `tiers` in `tools/patterns.py`; `account.js`'s "Removed from saved" and "Sign-up cancelled." (account screens, Anti-goal 1); `Contact|Sent › …` and the `A.FOLLOWUP` sentence; `Text section|Heading` in the baseline (Phase 6); the voice-rule fixtures near `dev/checks.php` line 5458.

## Rulings (to go in the progress log)

1. Ruling: `Proposals due Apr 1 / Nov 1` becomes `Proposals due Apr. 1 / Nov. 1` in both places (Partner with us eyebrow, Employers studio tile) — Global constraint 3's date rule, which applies to every default; the dates themselves stay (Decision 11) — cost if wrong: two periods Joey can remove.
2. Ruling: the navy band pattern's heading `Start small.<br>Stay for years.` becomes `Ways to work with our students`, the Home band's default since phase 2; its lede "Every way to work with our students, smallest commitment first." stays — phase 2 handed the heading to this phase as the partner band's wording; the lede is the pattern's own and breaks no rule — cost if wrong: the lede repeats "work with our students" until Joey edits it.
3. Ruling: Community's "Host an intern" tile opens the Contact form on "Other" (`action: 'Other'`, no `href`) — its new link label "Talk about hosting an intern" and text ("Contact Industry Relations to talk through what fits") ask for a conversation, Decision 5 sends conversations that fit no topic to "Other", and "Recruiting" is the employer topic — cost if wrong: one topic Joey can change in the tile's panel.
4. Ruling: the new `Community|Intro › Button` is drawn by a sixth `pageHead()` argument and a fifth `ci_conv_head()` argument (HTML after the ledes), not a new section — the deck puts it in the intro, and the head is where both drawn and converted pages draw the intro; `SEC_KEYS['community.head']` already covers the key by prefix — cost if wrong: a button in a page head on one page.
5. Ruling: the Contact faculty notice and the "Try again" message hold `jhartz4@illinois.edu` as typed text, and the meeting text names Joey Hartz, as the deck words them (Decision 1), not the site's contact email setting — cost if wrong: two defaults to edit if the address changes.
6. Ruling: the plugin's advising topic error `'Pick a topic.'` (`careers-industry-core/inc/advising.php`) takes the new `Choose a topic to continue.` — it is shown in place of `Messages|Advising › Pick a topic` on the same form (Global constraint 6; phase 3's Ruling 4, phase 4's Ruling 4) — cost if wrong: one plugin string changes ahead of the admin-text program.
7. Ruling: "Ways to help", "Recent work", "Who you’ll meet" and "Partnership levels" keep their words and lose only the italic, and "Come back" becomes "Alumni events", the same words as its eyebrow — the deck gives them (Decision 1; phase 3's Ruling 3, phase 4's Ruling 7) — cost if wrong: repeated words until Joey edits one.
8. Ruling: the two site-text checks that used `Partner with us|Partnership levels › Heading` as "a heading whose default has italics" move to a fixture that rests on no real default — this phase drops those italics, and Phase 6 drops the last ones — cost if wrong: none; the same behavior is tested.
9. Ruling: built-in page excerpts in `pages.php` that copy a page's Intro are updated with it (Global constraint 6; phase 2's ruling) — cost if wrong: none.
10. Ruling: left as they are: `WAYS[0][3]` ("ID and GD"), "Dedicated industry liaison", the Employers Expo tile's "Spring 2027 · Chicago", the Contact sent message's "will follow up", the editor's section titles, code-drawn capitals, and the account screen's "Removed from saved" and "Sign-up cancelled." — the deck doesn't list them and they break no site-wide rule the voice check reads (or are account screens, Anti-goal 1, or Phase 6's code-drawn capitals) — cost if wrong: shorthand and older phrasings stay until a later pass; listed for Joey in the progress log.

## Review Focus

The five inputs most likely to break for real users that the spec doesn't spell out.

1. **A Community page saved before this change, and a site that saved the old tile list:** the page keeps its blocks and draws the new intro button from the default; an empty saved `Community|Intro › Button` draws no button on drawn or converted pages; a tile list equal to the old default moves to the new order through the copy migration, and an edited list stays. Tests in Task 3 (`$ci_copy_expect( 'community', … )` rows for tile `[0].t` = `Host an intern` and `[0].tone` = `hot`; a `dev/checks.php` check on `ci_conv_head()` with and without `$after`; `npm run copy-map` pairing the whole old tile list).
2. **An existing Alumni page against a new one:** an existing page keeps its saved section order; a page built after the change (`ci_page_sections()['alumni']`) is head, touch, help, now, events. Tests in Task 4 (a `dev/checks.php` check that `site-text.json`'s `sections` lists the alumni ids in the new order; the end-to-end specs that open `#alumni`).
3. **The Partner with us ways on the Home band and the Partner page:** both draw the same five rows with the new words, the commitment meter and the Contact topics unchanged; the button topics in column 5 stay. Tests in Task 1 (`$ci_copy_expect( 'partners', … )` rows on `WAYS`; `09-editing`, `01-public`).
4. **Messages with markup and tokens:** `Messages|Job feed › Live` without `<b>` still fills `{count}` and `{new}`; the job-feed messages keep their `<b>`; a saved message in Site Content › Header & footer still wins; the email in "Try again" is escaped text. Tests in Task 6 (`$ci_copy_expect( 'messages', … )`; `13-features-in-blocks` and the jobs specs that read the feed status).
5. **Signed-in faculty and students on Contact, and the meeting flow:** each sees the new notice ("This form is for partners and alumni"); a partner's meeting request shows "Request sent" without italics; the advising form's server topic error matches the page's. Tests in Task 5 and Task 6 (`23-meetings`, `03-forms`; the `advising.php` source check).

## File structure

| File | Change | Responsibility |
| --- | --- | --- |
| `careers-industry/assets/js/sections/partners.js` | Modify | Partner with us defaults |
| `careers-industry/assets/js/site.js` | Modify | `WAYS` (Task 1); `pageHead()`'s `after` (Task 3); `Messages|…` (Task 6) |
| `careers-industry/assets/js/sections/employers.js`, `community.js`, `alumni.js`, `contact.js` | Modify | Page defaults; Community button; Alumni order |
| `careers-industry/inc/convert.php`, `careers-industry/inc/convert-sections.php` | Modify | `ci_conv_head()`'s `$after`; Community head button |
| `careers-industry/inc/pages.php` | Modify | Built-in excerpts for partners, employers, community, alumni, contact |
| `careers-industry/inc/blocks.php` | Modify | Page not found |
| `careers-industry-core/inc/advising.php` | Modify | Topic error copy |
| `tools/patterns.py`, `careers-industry/patterns/navy-band.php`, `page-landing.php` | Modify, regenerate | Navy band heading |
| `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json` | Regenerate | `node tools/site-text.js`, `npm run copy-map` |
| `dev/checks.php` | Modify | Six `$ci_copy_expect` calls; the italic-heading fixture |
| `dev/voice-baseline.json` | Modify | Loses every `Partner with us|`, `Employers|`, `Community|`, `Alumni|`, `Contact|` key |
| `tests/e2e/specs/*.spec.js` | Modify | Assertions on changed words (09-editing, 13-features-in-blocks, 23-meetings and any other the grep finds) |
| `docs/site/…`, `docs/agents/…` | Modify | Entries, facts, Learn pages, the checks page's paragraphs |

## Parallel groups

None: tasks run in order (they share `dev/checks.php`, `dev/voice-baseline.json`, `site.js`, `pages.php` and the generated files).

---

### Task 1: Partner with us

**Model:** strongest, because it also replaces the italic-heading fixture in `dev/checks.php`, which needs care to keep testing the same behavior.

**Files:**
- Modify: `careers-industry/assets/js/sections/partners.js`, `careers-industry/assets/js/site.js` (`WAYS`, line 184; read only lines 180–195), `careers-industry/inc/pages.php` (`partners`), `tools/patterns.py` (`BAND`, line 127), `dev/checks.php` (around lines 3680–3715, and the new call), `dev/voice-baseline.json`, `docs/site/src/content/docs/codebase/checking-and-shipping/dev/checks/scripts-and-pathways.mdx`
- Regenerate: `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json`, `careers-industry/patterns/navy-band.php`, `careers-industry/patterns/page-landing.php`
- Test: `dev/checks.php`; end-to-end `09-editing`, `01-public`, `02-snapshots`, `20-patterns`, `15-convert`

**Interfaces:**
- Consumes: `$ci_copy_expect( string $page, array $rows )`, `ci_copy_expect_at()` in `dev/checks.php`; `T()`, `TD()`.
- Produces: the Task 1 defaults under Wording.

Deck rows: "Partner with us" (deck lines 294–312). Baseline keys to remove: `accent` `Partner with us|Every way in, by time › Heading`, `Partner with us|Partnership levels › Heading`, `Partner with us|Sponsored studios › Heading`.

- [ ] **Step 1: Failing check.** Remove the baseline keys above. Add `$ci_copy_expect( 'partners', [ … ] );` with one row per Task 1 value under Wording, for example `[ 'Partner with us|Every way in, by time', [ 0, 1 ], 'A few minutes' ]`, `[ 'Partner with us|Every way in, by time', [ 0, 2 ], 'Post a role.' ]`, `[ 'Partner with us|Every way in, by time', [ 4, 5 ], 'Sponsorship / giving' ]`, `[ 'Partner with us|Partnership levels', [ 1, 3, 2 ], 'First choice of career fair tables' ]`, `[ 'Partner with us|Sponsored studios › Eyebrow (dates)', [], 'Proposals due Apr. 1 / Nov. 1' ]`. Add a source check that `tools/patterns.py` no longer holds `Start small.` and holds `Ways to work with our students`. Replace the fixture `$hG = 'Partner with us|Partnership levels › Heading'` (line 3681) and the checks that use it (3684–3688, 3713): the same behaviors (a heading whose default has italics, saved unchanged, is not stored; saving its default over an edit goes back to it; converting strips its italics while wording that isn't a heading is unchanged) on a fixture field that no real default backs, so they pass after Phase 6 removes the last italic default. One way: a check-local copy of the function under test fed a fixture field list; the implementer chooses, and says how in the report.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new `copy partners:` rows and the patterns source check fail; the voice check names the removed baseline keys.
- [ ] **Step 3: Implement.** Change the defaults in `partners.js` and in `WAYS` (keep the meter values and every topic in column 5). Update the `partners` excerpt in `pages.php`. Change `BAND`'s heading in `tools/patterns.py`, then `python3 tools/patterns.py`. For each old string, `grep -rnF '<old>' --exclude-dir=node_modules --exclude-dir=.git .` and update every copy Global constraint 6 lists (section titles stay). Run the generators in The rules.
- [ ] **Step 4: Run** `php dev/checks.php`, `node tools/site-text.js --check`, `node tools/copy-migration.js --check`, `python3 tools/patterns.py --check`, `vendor/bin/phpcs`, and if Docker runs, `npx playwright test --config tests/e2e/playwright.config.js 09-editing 01-public 20-patterns` (delete the `.min` files `tools/build-assets.sh` wrote before an end-to-end run). Expected: pass.
- [ ] **Step 5: Docs.** The checks page: a paragraph for `` `$ci_copy_expect( 'partners', … )` `` (what it pins) and the new fixture checks; the `partners.js` and `site.js` entries and facts where they quote changed words; `tools/patterns.py`'s entry if it quotes the band heading; grep `docs/` for each old string. Stamping and coverage are left to Task 7.
- [ ] **Step 6: Commit** `copy(partners): Partner with us wording`.

### Task 2: Employers

**Model:** mid-tier, because it applies fixed words in an existing pattern.

**Files:**
- Modify: `careers-industry/assets/js/sections/employers.js`, `careers-industry/inc/pages.php` (`employers`), `dev/checks.php`, `dev/voice-baseline.json`, the checks page (`scripts-and-pathways.mdx`)
- Regenerate: `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json`
- Test: `dev/checks.php`; end-to-end `01-public`, `02-snapshots`, `15-convert`, and any spec the grep finds

**Interfaces:**
- Consumes: `$ci_copy_expect`; `TD()` tile lists `{ k, t, d, go, action?, href?, tone? }`.
- Produces: the Task 2 defaults under Wording.

Deck rows: "Employers" (deck lines 314–327). Baseline keys to remove: `accent` `Employers|Go further › Heading`, `Employers|Partners › Heading`, `Employers|Ways to hire › Heading`, `Employers|Who you’ll meet › Heading`; `tba` `Employers|Ways to hire › Tiles`.

- [ ] **Step 1: Failing check.** Remove the baseline keys. Add `$ci_copy_expect( 'employers', [ … ] );` with one row per Task 2 value, for example `[ 'Employers|Ways to hire › Tiles', [ 2, 'd' ], 'A one-day fair and evening reception in Chicago for 20 to 35 employers. Date to be announced.' ]`, `[ 'Employers|Ways to hire › Tiles', [ 1, 'k' ], 'Each spring · Campus' ]`, `[ 'Employers|Ways to hire › Tiles', [ 0, 'action' ], 'Recruiting' ]`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new `copy employers:` rows fail; the voice check names the removed keys.
- [ ] **Step 3: Implement.** Change the defaults in `employers.js` (keep every tile's `t`, `go`, `action`, `href` and `tone`, and the Note's Pathways link). Update the `employers` excerpt. Grep each old string (including "Date [TBA]" and "20–35" outside the Expo pattern) and update copies per Global constraint 6. Run the generators.
- [ ] **Step 4: Run** the checks in Task 1 Step 4, with the specs that cover `#employers`. Expected: pass.
- [ ] **Step 5: Docs.** The checks page's `` `$ci_copy_expect( 'employers', … )` `` paragraph; `employers.js` entries and facts quoting changed words; grep `docs/`.
- [ ] **Step 6: Commit** `copy(employers): Employers wording`.

### Task 3: Community, with the "Start a conversation" button

**Model:** strongest, because it adds a key and threads it through the drawn and converted page heads.

**Files:**
- Modify: `careers-industry/assets/js/sections/community.js`, `careers-industry/assets/js/site.js` (`pageHead()`, line 335; read only lines 330–342), `careers-industry/inc/convert.php` (`ci_conv_head()`, line 298), `careers-industry/inc/convert-sections.php` (the `$heads` loop, line 99), `careers-industry/inc/pages.php` (`community`), `careers-industry/assets/css/site.css` (only if needed, The rules), `dev/checks.php`, `dev/voice-baseline.json`, the checks page
- Regenerate: `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json`
- Test: `dev/checks.php`; end-to-end `01-public`, `02-snapshots`, `15-convert`, `03-forms` (the Contact form's `?interest=` topic), and any spec the grep finds

**Interfaces:**
- Consumes: `ci_conv_btns()`, `ci_conv_inquire()` in `convert-sections.php`/`convert.php`; `A.ARR`; `data-action="inquire"` with `data-interest` (handled in `site.js`).
- Produces: `pageHead(num, aud, title, lede, lede2, after)`; `ci_conv_head( $num, $aud, $lede, $lede2 = '', $after = '' )`; key `Community|Intro › Button`.

Deck rows: "Community" (deck lines 329–343). Baseline keys to remove: `accent` `Community|Good for both sides › Heading`, `Community|Partners › Heading`, `Community|Recent work › Heading`, `Community|Work together › Heading`.

- [ ] **Step 1: Failing check.** Remove the baseline keys. Add `$ci_copy_expect( 'community', [ … ] );` with one row per Task 3 value, including `[ 'Community|Intro › Button', [], 'Start a conversation' ]`, `[ 'Community|Work together › Tiles', [ 0, 't' ], 'Host an intern' ]`, `[ 'Community|Work together › Tiles', [ 0, 'tone' ], 'hot' ]`, `[ 'Community|Work together › Tiles', [ 0, 'action' ], 'Other' ]`, `[ 'Community|Work together › Tiles', [ 1, 't' ], 'Bring a project' ]`, `[ 'Community|Work together › Tiles', [ 2, 'k' ], 'Each spring' ]`, `[ 'Community|Work together › Tiles', [ 3, 'tone' ], 'dark' ]`. Add checks (next to the existing `ci_conv_head` check near line 3696) that `ci_conv_head( '', 'For community partners', 'A line.', '', '<!-- wp:buttons /-->' )` holds the `$after` markup after the lede, and that the call without it is unchanged from today's output. Add a check that tile 1 has no `tone` key (`array_key_exists`).
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new rows and `ci_conv_head` check fail.
- [ ] **Step 3: Implement.** The defaults in `community.js`, the tile order, the button per The rules (an empty label draws nothing in both drawn and converted heads), `pageHead()`'s `after`, `ci_conv_head()`'s `$after`, and the `$heads` loop passing it for `Community` only. Update the `community` excerpt. Grep each old string and update copies. Run the generators. Check in a browser or an end-to-end run that the button opens the Contact form with "Other" selected.
- [ ] **Step 4: Run** the checks in Task 1 Step 4, with the specs that cover `#community` and `03-forms`. Expected: pass.
- [ ] **Step 5: Docs.** The checks page's `` `$ci_copy_expect( 'community', … )` `` paragraph and the new `ci_conv_head` check; the entries and facts for `pageHead()` (`site.js`), `ci_conv_head()` (`convert.php`), the `$heads` loop's function in `convert-sections.php`, and `community.js`; `docs/site/src/data/glossary.json` and Learn pages that describe the page head's arguments; grep `docs/`.
- [ ] **Step 6: Commit** `copy(community): Community wording and the Start a conversation button`.

### Task 4: Alumni, with the new section order

**Model:** mid-tier, because it applies fixed words and moves existing `SECTION()` calls.

**Files:**
- Modify: `careers-industry/assets/js/sections/alumni.js`, `careers-industry/inc/pages.php` (`alumni`), `dev/checks.php`, `dev/voice-baseline.json`, the checks page
- Regenerate: `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json`
- Test: `dev/checks.php`; end-to-end `01-public`, `02-snapshots`, `15-convert`, `20-patterns`, and any spec the grep finds

**Interfaces:**
- Consumes: `ci_page_sections()` (reads `site-text.json`'s `sections` in file order).
- Produces: the Task 4 defaults; `sections` order `alumni.head`, `alumni.touch`, `alumni.help`, `alumni.now`, `alumni.events`.

Deck rows: "Alumni" (deck lines 345–356). Baseline keys to remove: `accent` `Alumni|Come back › Heading`, `Alumni|Stay in touch › Heading`, `Alumni|Ways to help › Heading`, `Alumni|Where they are now › Heading`; `tba` `Alumni|Stay in touch › Text`.

- [ ] **Step 1: Failing check.** Remove the baseline keys. Add `$ci_copy_expect( 'alumni', [ … ] );` with one row per Task 4 value. Add a check that the alumni ids in `site-text.json`'s `sections` are, in order, `[ 'alumni.head', 'alumni.touch', 'alumni.help', 'alumni.now', 'alumni.events' ]`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new rows and the order check fail.
- [ ] **Step 3: Implement.** The defaults in `alumni.js`; move the `alumni.touch` `SECTION()` call to just after `alumni.head`. Update the `alumni` excerpt. Grep each old string and update copies; an end-to-end spec that relies on the old order on a new page follows the new one. Run the generators.
- [ ] **Step 4: Run** the checks in Task 1 Step 4, with the specs that cover `#alumni`. Expected: pass.
- [ ] **Step 5: Docs.** The checks page's `` `$ci_copy_expect( 'alumni', … )` `` paragraph and the order check; `alumni.js` entries and facts (section order); any Learn page or overview that lists the Alumni page's sections in order, noting that existing pages keep theirs; grep `docs/`.
- [ ] **Step 6: Commit** `copy(alumni): Alumni wording and section order for new pages`.

### Task 5: Contact

**Model:** mid-tier, because it applies fixed words in an existing pattern.

**Files:**
- Modify: `careers-industry/assets/js/sections/contact.js`, `careers-industry/inc/pages.php` (`contact`), `dev/checks.php`, `dev/voice-baseline.json`, the checks page, `tests/e2e/specs/23-meetings.spec.js` and any other spec the grep finds
- Regenerate: `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json`
- Test: `dev/checks.php`; end-to-end `23-meetings`, `03-forms`, `13-features-in-blocks`, `01-public`, `02-snapshots`

**Interfaces:**
- Consumes: `$ci_copy_expect`.
- Produces: the Task 5 defaults.

Deck rows: "Contact" (deck lines 358–370). Baseline keys to remove: `accent` `Contact|Meeting sent › Heading`, `Contact|Meeting › Heading`, `Contact|Write to us › Heading`.

- [ ] **Step 1: Failing check.** Remove the baseline keys. Add `$ci_copy_expect( 'contact', [ … ] );` with one row per Task 5 value. Update `23-meetings` (and any other spec) to the new words.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new rows fail.
- [ ] **Step 3: Implement.** The defaults in `contact.js`. Update the `contact` excerpt. Grep each old string (including in `careers-industry-core/inc/`, for server messages shown in place of a default) and update copies. Run the generators.
- [ ] **Step 4: Run** the checks in Task 1 Step 4, with `23-meetings 03-forms 13-features-in-blocks`. Expected: pass.
- [ ] **Step 5: Docs.** The checks page's `` `$ci_copy_expect( 'contact', … )` `` paragraph; `contact.js` entries and facts; grep `docs/` (tests README quotes "Book a meeting").
- [ ] **Step 6: Commit** `copy(contact): Contact wording`.

### Task 6: Site messages and page not found

**Model:** mid-tier, because it applies fixed words to existing keys.

**Files:**
- Modify: `careers-industry/assets/js/site.js` (the `TR('Messages|…')` calls at lines 254, 287, 323, 327, 531–533, 728, 743, 1466, 1515, 1554; read only those lines), `careers-industry/inc/blocks.php` (line 146–147), `careers-industry-core/inc/advising.php` (line 1408), `dev/checks.php`, the checks page, and any spec the grep finds
- Regenerate: `careers-industry/inc/site-text.json`, `careers-industry/inc/copy-migration.json`
- Test: `dev/checks.php`; end-to-end `13-features-in-blocks`, `03-forms`, `23-meetings`, `01-public`, `02-snapshots`, and the jobs and events specs that read these messages

**Interfaces:**
- Consumes: `$ci_copy_expect`; `TR()`, `fill()`, `ci_t()`.
- Produces: the Task 6 defaults; the `advising.php` topic error.

Deck rows: "Site messages and page not found" (deck lines 372–390). No baseline keys (none are listed today).

- [ ] **Step 1: Failing check.** Add `$ci_copy_expect( 'messages', [ … ] );` with one row per Task 6 key (the `Messages|…` and `Not found|…` values). Add a source check that `careers-industry-core/inc/advising.php` holds `'Choose a topic to continue.'` and not `'Pick a topic.'`.
- [ ] **Step 2: Run** `php dev/checks.php`. Expected: the new rows and the source check fail.
- [ ] **Step 3: Implement.** The defaults (both `Forms › Try again` calls take the same new default). Keep `{count}` and `{new}` in `Job feed › Live`. Change `advising.php`. Grep each old string (tests, `dev/checks.php`, docs) and update copies; leave `account.js` (Anti-goal 1). Run the generators.
- [ ] **Step 4: Run** the checks in Task 1 Step 4, with the specs above. Expected: pass.
- [ ] **Step 5: Docs.** The checks page's `` `$ci_copy_expect( 'messages', … )` `` paragraph and the `advising.php` source check; entries and facts for `ci_render_page_area()` and the `site.js` functions that quote changed messages; the `advising.php` entry if it quotes the topic error; grep `docs/`.
- [ ] **Step 6: Commit** `copy(messages): site messages and page not found`.

### Task 7: Docs close-out and the full suite

Call the Skill tool with `living-docs` once, and again at most 3 times, committing the files each run hands back before the next. Done when its report shows `Docs check: pass`, or `not run` with the reason, and every remaining problem is under `Left as is:` or `For the owner:`. Then the full suite: `php dev/checks.php`, `vendor/bin/phpcs`, the `site` job's checks, the docs check, and, since this phase changes shared paths (`site.js`, `convert.php`, `tools/patterns.py`, `careers-industry/patterns/`), the whole end-to-end suite on a freshly restarted site (`npm run e2e:stop && npm run e2e:start`), deleting the `.min` files first; or a note that Docker isn't available and CI runs it.
