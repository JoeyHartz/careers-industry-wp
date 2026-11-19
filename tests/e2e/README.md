# End-to-end tests

The theme and plugin running in a real WordPress, tested in Chromium. The **End-to-end** workflow runs these once per pull request commit (not for changes only to docs or `.md` files), and by hand from **Run workflow** on any branch. The **Release** workflow publishes only code that passed them: it reuses the pull request's passing run when `main` holds exactly the code it tested (the same git tree), and runs them itself otherwise. Each version's suite is split across three parallel jobs, each on its own test site; `tests/e2e/shard.sh` picks their specs (the first two lists are balanced by time, the third takes every other spec, so a new spec always runs). Every spec must pass on a fresh site on its own, without another spec having run first.

They run twice, on the newest WordPress and on the oldest the theme and plugin support (`Requires at least` in `careers-industry/style.css`). The release stamps the newest version they passed on as `Tested up to` in the theme and plugin and as "Tested with WordPress …" in the release notes. The updater reads that line, so **Dashboard › Updates** shows "Compatibility with WordPress 7.1.4: Yes" instead of "Not tested".

## What's covered

| Spec | What it checks |
|---|---|
| `01-public` | Every page loads and draws its content with no script errors. The feeds come through. The guide script loads only on guide pages. |
| `02-snapshots` | Appearance › Page snapshots rebuilds every page. Visitors get real content without JavaScript, with nothing personal in it. Saving a page in the editor takes a new snapshot. The account pages get none. |
| `03-forms` | An inquiry reaches Industry Relations. An advising request is held, then confirmed from the adviser's email link (with the button press). A forged link is refused. |
| `04-accounts` | A student's personal email counts only after the link sent to it is used, and the link works once. |
| `05-permissions` | Editors can't read inquiries or partner organizations. A Contributor can't store a `javascript:` link. Only people who may post raw HTML can store a snapshot. |
| `06-admin` | Every Careers & Industry admin screen and tab opens. |
| `07-accessibility` | The main pages meet WCAG 2 A and AA (axe-core, the engine behind Lighthouse's accessibility score), in the light and dark themes. |
| `08-security` | Anonymous visitors are refused on every non-public REST route, and a signed-in browser without the REST nonce is treated as signed out (no cross-site requests). Students can't reach Administrator routes or another person's advising request. A resume opens only for its owner and Administrators, through a signed, expiring link; a tampered link or a fake PDF is refused. A partner must confirm their email and set up two-step verification before signing in; wrong passwords lock an account after five tries, and an unknown email gets the same answers. An Administrator acting as someone can't change their password, two-step, sharing or delete them (in any letter case). Hostile markup in a calendar event or an inquiry shows as text and never runs. |
| `09-editing` | Page-not-found and message wording edited on Site messages shows on the site. Wording shared between pages is edited on its owner page and shows on the others. A page's intro is its search snippet unless one is set. The block editor's Find wording panel and a section's field filter work. |
| `10-emails` | Settings › Email lists every email and can be searched. An edited email is the one sent; a test goes to the editor; Back to the original restores it. An email can't be saved without the code or link it needs. Alerts about new partner accounts go to the address set for them. |
| `11-admin-workflow` | Inquiries have a status, columns and a details box, and can be marked replied and filtered. A wp-admin action reports once and a refresh doesn't repeat it. Weekly advising hours are set with time pickers and saved in the same format. Several partners are approved at once with their own choices. Advising requests are filtered and searched. The upcoming events list can be narrowed without losing anything on save. The Expertise Areas are edited in Settings and the dashboard has a Portfolio reviews card. |
| `12-blocks` | Every Careers & Industry pattern is valid in the block editor. A page built from patterns is drawn by WordPress in the design system and passes WCAG 2 AA in light and dark. Reveal on scroll, Magnetic and No arrow work. |
| `13-features-in-blocks` | The site's features placed among blocks fill their places and work: job board with the live feed, events (with its heading hidden), FAQ, advising booking, the inquiry form, both guides, the home page's path and the fair. A page made only of sections still draws as before. |
| `14-site-parts` | The header and footer template parts are valid blocks; edits to them through the Site Editor's REST API show on the site (wording, hidden buttons, the school band, escaped HTML); Quick find opens with the part's wording and lists the main menu's pages; old Header & footer wording moves into the parts once; a page template customized before 1.24.0 still shows the whole footer. |
| `15-convert` | Every page converts to valid blocks, with its live parts kept as numbered sections. A preview saves nothing. A converted page has its headings within a few pixels of the original, its kept parts and questions work, and its snapshot covers the parts among its blocks. Restore puts back the exact original content. Converting every page gives no script errors and no axe problems (light, and dark for five pages); Restore all puts them all back. |
| `16-privacy` | Export finds a person’s account, consent, files, sign-ups, Portfolio review sign-ups, sessions, surveys and waitlists, saved jobs, advising request, inquiry, emails and activity by email, without secrets. Erase removes them and keeps the account. Erasing a Reviewer is one withdrawal for staff (one alert, however many reviews it cancels); erasing while their Review Event is busy changes nothing there and asks WordPress to run it again. Deleting an account removes its advising requests, inquiries and emails. The privacy guide has the plugin's summary. The uninstall setting is off by default and can be toggled; with it off, uninstalling keeps every table, and a dry run lists what it would remove. |
| `17-scripts` | Every page loads the site script and only its own section file (a page built from blocks: the files of the sections on it; the sign-in page: none). No page misses a section, and the editor has all of them. |
| `18-layout` | Pages built from blocks share one grid: sections, wide blocks and patterns line up at every width; other blocks start on the left edge; centred stays centred; the editor matches. |
| `19-features` | On converted pages each live part is a feature: the inquiry form sends, the job board filters, the countdown runs, the guides draw (without escaped code), an empty list hides its heading, the blocks around a feature can be removed, and the editor draws only the live part with the right wording fields. |
| `20-patterns` | Every section is a pattern of valid blocks (no whole sections), grouped by page; the inserter offers only features; a page made from section patterns draws and its features work. |
| `21-motion` | Motion on blocks: the rising headline, the year-by-year meter following the scroll, stacking cards, the drawing timeline, drawn art for placeholders, counting figures and the steps line; a page converted before 1.32.0 gets them back; the styles are in the editor; a marquee list moves; with motion off everything still shows. |
| `22-portfolio-reviews` | Each Review Event (one date of a calendar event sent to the Reviews page) has its own page under Portfolio Reviews: the Reviews page links every date, a series gets a page per date, an unknown address is a 404, and the public API shows no people or links. The event lists link a Review Event to its page (Book a review, Volunteer to review or Details by who is signed in), never the generic sign-up; the page is laid out for a student (booking first), a Reviewer (volunteer and Availability), a signed-out visitor (both ways in) and an account awaiting approval. An approved faculty member signs up as a Reviewer in one click and students see them; a Reviewer without an account waits for approval and gets an email, with hostile text shown as text; the same email can't sign up twice; sign-up closes 24 hours before the start. Students book (with a PDF, a link or both), change and cancel; a Reviewer who withdraws cancels their students' reviews (they are emailed a link to rebook, and the cancelled review doesn't count against their limit); a full event offers a waitlist, and a time that opens is announced once an hour at most. Staff (Events › Portfolio reviews): the list shows each Review Event with its counts and alerts; staff approve, decline and reinstate Reviewers and set their room and table; the Event Zoom Link tells everyone with a Zoom review (with an updated invite) and shows only on the account pages of the people in a session; the grid moves a session, adds a walk-in, cancels (the student is emailed a cancellation) and checks in; a time or date the calendar changes is applied by itself (the page, list and API follow, booked people get one updated invite, staff one notice); the CSV is safe from spreadsheet formulas; cancelling a Review Event cancels its sessions and emails everyone. After a session ends, the student and the Reviewer each get the Session Survey once (and a reminder a day later for whoever hasn't answered), answered from a signed link that can't be reused or forged; the Reviewer's notes reach the student's account and an email, staff see the answers and Student/Reviewer No-shows on the event's screen but never the notes, and an answer keeps the wording it was given with. |
| `23-meetings` | Students and faculty get no inquiry form and can't send inquiries or book meetings; their accounts have no inquiries. Faculty can't book career advising either. Employer partners and alumni are refused career advising, book a meeting on the inquiry page (organization filled in, the meetings' topics), Industry Relations confirms it from the email, and their account lists it next to their inquiries. The booker is its own section (Book a meeting), apart from the inquiry form. Signed out, a meeting needs an account; inquiries stay open. |
| `24-expo-registrations` | Anyone sees the current Expo and its packages and no people. Signed-in partners register their organization for a package (one registration per organization; a sold-out package is refused, a rule checked while the Expo is locked), edit it, upload a logo (PNG, JPEG, WebP only), add Representatives and withdraw; students, faculty and non-employer alumni can't register. Staff create an Expo (copying packages), confirm, decline with a note, approve or refuse a withdrawal, set payment (only once confirmed) and table labels, link a partner logo, and download a CSV safe from formulas; a past Expo keeps only payment, tables and the logo link. |
| `25-expo-pages` | The four Expo features (date and countdown, packages, table registration, exhibitors) draw for each kind of visitor: signed out sees the date, packages with a sign-in prompt and Exhibitors; students and faculty get no registration panel; partners register, edit and withdraw; table labels show only to confirmed Exhibitors and staff; the Expo page takes no calendar events. |
| `26-expo-attendees` | Students, faculty and alumni sign up for the Expo and cancel (staff can't; the deadline stops accounts, not staff's Add an Expo Attendee); emails with the calendar invite; Exhibitors, attending faculty and alumni see attending students with the directory permission, and students never do, until 30 days after the Expo; the Expo's Review Event is never marked missing, moves and cancels with the Expo, a booking signs the student up and cancelling the sign-up cancels the review unless it is too late or busy; Representative links; the attendee CSV, export and erase. |
| `27-expo-site` | The Expo's pages (Exhibitors, For partners, For students) and menu are created without overwriting; the landing layout from Convert pages keeps existing wording; "Show to" shows each group to the right visitor and hides it from others; the photo styles and patterns; the new Expo features draw for each kind of visitor. |
| `28-expo-program` | The Expo Schedule: a new Expo starts with three Fixed Entries (Check-in, Career fair, Lunch); staff add Spaces and Schedule Entries (an entry that ends before it starts is refused, a Space in use can't be deleted, the career fair's and the portfolio review's entries can't be deleted) and are warned when two entries share a Space at once; new hours leave the entries and warn about those outside them; moving the Expo a week moves every entry to the same time of day and bumps its sequence; the Expo's Review Event gets its own entry and follows it when it moves (one Review Event, the new time, an updated invite to the booked student); the run of show lists the entries under their Spaces in 15-minute rows and the CSV has a row for each; New Expo copies the Spaces and the schedule, or starts with the defaults. |
| `29-expo-day` | My Expo: only people taking part have one and see the Program's times (a signed-out or not-signed-up person gets 403); a student who signs up sees the three Fixed Entries; Expo Attendees add a Talk (an item with no time is listed last); two students choosing a one-place Workshop at once get the place and the waitlist, and when the place holder takes it off or cancels their sign-up the next on the waitlist is promoted and emailed; two Workshop Places can't overlap (409) and an overlapping Talk gets a note; a presenter sees what they present; the day downloads as one calendar file with a stable UID per entry; a pending registration's members see the Exhibitors' entries, and a confirmed one's Representative link shows them with the table (also as a calendar file); staff see each item's interest. The features on a page: signed out, the Program has no times (none in the HTML or the page's data) and a sign-in link on each item; a student signs up from it, sees times and Spaces, adds a Talk, reserves a Workshop Place, joins a waitlist, removes an item from My Expo and downloads the day; a partner pitches through the form (field errors, a resubmit after staff ask for changes, a withdrawal); a Panelist accepts from the invitation link (taken out of the address; an answer given meanwhile and a bad link are shown) or signed in; a Representative's link shows the read-only day and its calendar file; the Expo menu shows My Expo only to people taking part. |

After every run, any PHP notice, warning or error from the theme or plugin in WordPress's debug log fails the run.

## The test site

`docker-compose.yml` runs the official WordPress, MariaDB and WP-CLI images, with the theme and plugin mounted from this repo. `setup.sh` installs WordPress fresh, activates both, and adds test users:

| User | Role | Password |
|---|---|---|
| `admin` | Administrator | `admin-e2e-Pass1!` |
| `editor` | Editor | `editor-e2e-Pass1!` |
| `contributor` | Contributor | `contrib-e2e-Pass1!` |
| `student` | Student | `student-e2e-Pass1!` |
| `reviewer` | Faculty (approved) | `reviewer-e2e-Pass1!` |

`mu-plugins/ci-e2e.php` exists only in the test site and makes it self-contained:

- **Outside requests** (the Illinois calendar, the job feed, Outlook) are answered from `fixtures/` and from events dated relative to today. Every other outside host is refused.
- **Email** is captured instead of sent.
- **Test-only REST routes** let the tests read the mail and the debug log, clear rate limits, look up ids and run background tasks.
- **A hostile calendar event** (a `</script><script>` title and markup in its location) comes through the real feed, for the security tests.

**What it can't cover:** NetID/Duo sign-in (the student signs in with a password here), real email delivery, Cloudflare Turnstile, and host-level protections (HTTPS, security headers, the web server's handling of the private-files folder).

## Visual parity

`tests/e2e/parity` screenshots every site page (desktop and phone, light and dark) and compares them with a baseline: run it with `--update-snapshots` before a change, then without after. It's for changes that should look the same (not part of the regular run).

## Running them on your computer

You need Docker and Node 22.

```bash
npm ci
```

```bash
npm run build
```

```bash
npm run e2e:start
```

```bash
npm run e2e
```

`npm run e2e:start` starts the site at http://localhost:8888 and sets it up from scratch. It uses the newest WordPress. For another version, set `WP_IMAGE` (and `CLI_IMAGE`) first, e.g. `WP_IMAGE=wordpress:6.6-php8.1-apache CLI_IMAGE=wordpress:cli-php8.1 npm run e2e:start`. Run it again any time for a clean site. `npm run e2e:stop` removes it.

When a test fails, the report, screenshots and a trace are in `e2e-report/` and `e2e-results/`. In CI they're attached to the run as the `e2e-report` artifact. Open a trace with:

```bash
npx playwright show-trace e2e-results/<test>/trace.zip
```
