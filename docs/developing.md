# Working on the code

How the theme and plugin fit together, and how to change them. For editing the site in WordPress, see [editing.md](editing.md).

## Layout

| Path | What it is |
|---|---|
| `careers-industry/` | Block theme. `templates/` and `parts/` (header, footer), `patterns/`, `inc/` (PHP), `assets/js/site.js` (draws the section blocks), `assets/css/` (`tokens.css`, `site.css`, `blocks.css`). |
| `careers-industry-core/` | Plugin: feeds, events, advising, inquiries, accounts, emails, personal data (`inc/privacy.php`), uninstall (`uninstall.php`, `inc/uninstall-wipe.php`). |
| `tools/` | `build-assets.sh` (minified files), `site-text.js` (wording list), `patterns.py` (block patterns), fonts. |
| `dev/checks.php` | Pass/fail checks without WordPress, run by CI. |
| `tests/e2e/` | Playwright tests in a real WordPress (Docker). |

## The design system

- **Tokens** are CSS variables in `careers-industry/assets/css/tokens.css`; theme.json's colors, sizes, spacing and shadows point at them (`var(--…)`), so dark mode follows. Heading size slugs are `heading-small`, `heading-medium`, `heading-large` and `page-title` (a slug like `h1` breaks: WordPress names its variable `--h-1`).
- **Block styles**: add the name to `CI_BLOCK_STYLES` in `inc/block-styles.php` and its CSS to `assets/css/blocks.css`. Base styles for pages built from blocks are scoped to `.ci-native` and `.editor-styles-wrapper`, and leave section blocks alone (`:not(.ci-mount *, .ci-sec *)`).
- **Patterns** are generated: edit `tools/patterns.py`, then run `python3 tools/patterns.py`. `12-blocks.spec.js` checks each is valid in the editor.

## Sections and wording

**For developers.** `site.js` draws every section (`SECTION('page.id', 'Title', fn)`), on the site from the page's blocks (`CI.blocks`, from `ci_page_blocks()` in `inc/sections.php`) and in the editor through `assets/js/editor.js`, which runs the same code. Default wording stays next to where it's used: `T('Group|Label', 'Text')`, `TD('Group|Label', [list], labels)` and `TR()` (never marked for editing) in `site.js`, and `ci_t()` in PHP. A block stores only the wording that was changed, keyed by those keys, so renaming a key loses edits saved under it. `SEC_KEYS` lists which keys each section's side panel shows. After changing any of these, run `node tools/site-text.js` to rebuild `inc/site-text.json` (the release workflow fails if it's out of date). The example resume's layout is the Resume guide block's `l` attribute (per program: `order`, `hidden`, `side`, `cols`, `spacing`, `scale`), cleaned by `ci_clean_rlayout()` and drawn by `rgDoc()` through `rsLayout()`; with nothing saved it's the original resume. Each example's sections are lists (`jobs`, `projs`, `pubs`, `ress`, `awards`, `invs`, `skills`, `edu`); examples saved before 1.11.3 (`exp`, `exp2`, `proj`, `pub`, `res`, `inv`) are converted by `rsNorm()`. A resume step's `ann` callouts point at a part tag (`role`), a point in a section (`@experience:40:62`, percent of its width and height) or a phrase (`~experience:Fathom Product Studio`), drawn by `rgPins()` on the site and in the editor. The portfolio guide's example pages are drawn from layout data (`assets/data/pg-layout-<type>.json`, saved changes in the Portfolio page's `_ci_guide_layout` meta): see `inc/guide-layout.md`. The resume and portfolio guides themselves live in `assets/js/guides.js` and `assets/css/guide.css`, which load only on pages that show a guide (`ci_needs_guides()`) and in the editor; `site.js` reaches them through `G` and passes them what they share through `CI_GUIDES()`. `tools/site-text.js` reads `guides.js` where its GUIDES note sits in `site.js`. Since 1.17.0 only the Product Design example's wording is in `site.js`; the other five are in `assets/data/pg-examples.json` (the page gets them as `CI.pgWords`, and `tools/site-text.js` reads them), and a design type added in the editor keeps its example in the guide section's wording as `Portfolio guide|Example: <code>`. After changing how they're drawn, run `node tools/guide-capture.js` against a local copy of the site to measure them again. In the guides, `{label}`-style tokens fill in from the program's example and `[pdf: …]`, `[web: …]`, `[degrees: …]`, `[exhibitions: …]` show text conditionally (`tpl()`). Pages from before 1.7 (one `ci/view` block) were switched to sections once, carrying over any Site Text edits and custom excerpts; the editor offers "Switch to sections" for any page still in the old format.

The sample events and job listings in `site.js` are only used when the plugin is off.

- **Sections on pages built from blocks** print a place (`.ci-mount`, `ci_section_mount()` in `inc/sections.php`) that `mountSection()` in `site.js` fills. `rerender(page)` redraws only that page's sections after a form is sent.
- **Converting** (`inc/convert.php`, `inc/convert-sections.php`, `inc/convert-admin.php`): one generator per section writes it as core blocks from the page's wording. Keep a generator in step with its section in `site.js`. A section with no generator (or one that returns nothing) stays a section block, with its number in the `num` attribute. `15-convert.spec.js` checks every page converts to valid blocks with its headings within a few pixels of the original.
- **Header and footer** (`inc/parts.php`): `parts/*.html` is what `ci_part_header_markup()` / `ci_part_footer_markup()` print with the original wording; keep them in step. The job drawer, Quick find and the toast print from `wp_footer`.

## Where the sections live (1.27.0)

- Each page's section renderers are in `careers-industry/assets/js/sections/<page>.js`; `site.js` keeps only the text section and everything they share. A file registers itself with `window.CI_SECS` and receives `A`, the shared helpers, data and state (read live). Use `A.NAME` for shared data, and the helper functions from its header.
- `CI_SECTION_FILES` in `inc/sections.php` lists the files, the views each serves, and their order. `ci_section_files()` loads only those a page needs: its own view's, and those of every section in its content. The editor loads them all. A new section file goes in that list, and `tools/site-text.js` reads them in that order.
- `node tools/prune-sections.js` (after `npm ci`) removes locals a renderer never reads, in `site.js` and every section file. CI runs it with `--check` and fails if any creep back; run it without `--check` to remove them.
- Data only one page uses lives in that page's section file, at the top of its registered function (1.28.0: the credit facts, steps and questions, the partnership levels, the event pages and the alumni cards). Data two pages share stays in `site.js` and reaches them through `A`. Wording defaults in a section file must use the file's `TD`/`T` aliases, not `A.TD`: `tools/site-text.js` finds only bare calls.
- The placeholder art (`pgArt`, `pgFit`, `artKinds`) is in `guides.js` (1.28.0), so only pages that load it can draw art: pages with a guide and the student portfolio grid (`ci_needs_guides()` in `inc/setup.php`), and the editor. `site.js` reaches it through `G` and skips the art when `guides.js` isn't loaded.
- The page grid (1.28.1): `theme.json` `wideSize` is `--container` minus its two 48px gutters (1264px), so wide blocks and patterns line up with a section's content. On pages built from blocks, blocks that aren't wide start on that left edge at the 760px content width (`blocks.css`, also in the editor); centred text and groups set to centre or right keep their choice. `18-layout.spec.js` checks the edges at four widths.
- Only the site's own pages (those with a view) are drawn whole by `site.js`. A page someone makes from sections alone is drawn like any page built from blocks, with each section in its place.

## Features (1.29.0)

- A feature is a `ci/section` block with `c: true`: the section's renderer draws only its live part. For a renderer built with `split()`, that's automatic (in core mode `split()` returns its body). Others pass `{ core: function (b, full) { … } }` as `SECTION`'s fourth argument (the hero's search box, the home dates, the season calendar, the inquiry form, the guides, the partner strip).
- `inc/convert-features.php` writes each live section's eyebrow, heading and intro as blocks and puts `ci_conv_feature( $b )` (the section block with `c`, its wording, steps and layouts kept) where the live part goes. `ci_conv_feature_framing()` records which wording each generator turned into blocks; the editor leaves those out of the feature's Wording panel (`CI_ED.featureFraming`).
- A feature that draws nothing (an empty list) hides the `is-style-section` group around it (site.js `mountSection()`).
- Pages made of sections and the converter's whole sections are unchanged: they draw the full renderer.
- `inc/convert-drawn.php` (1.30.0) writes the animated and drawn sections as plain blocks: `ci_b_img()` (the patterns' placeholder image), `ci_conv_projects()`, `ci_conv_ways()`. After it, the converter keeps no whole sections: every section is blocks, with features for live parts.
- Pages are created with `wp_slash()`: WordPress unslashes saved content, which turned the guide steps' `\u003c` into `u003c`. A one-time repair (`ci_fix_unslashed_steps()`, option `ci_steps_slash_v`) puts the backslashes back in stored guide steps.

## Section patterns and the inserter (1.31.0)

- `inc/section-patterns.php` registers a pattern per section (`careers-industry/section-<page>-<id>`) from the converter's generators with the original wording (`ci_pat_wording()`), in a category per page. Built only for the editor and REST requests, and kept in a transient until the theme version, `site-text.json` or the file changes.
- The inserter offers the features in `ci_feature_list()` (`inc/convert-features.php`, passed as `CI_ED.features`): variations with `{ s, c: true }`. The whole-section variations stay registered with an empty scope, so whole sections already on pages still show and edit.
- Fresh sites still start with pages made of sections (the original design, and the reference the tests and the converter compare against); **Convert all** on Appearance › Convert pages turns them into blocks.

## Motion on blocks (1.32.0)

- `setupMotion(root)` in site.js runs on pages built from blocks, before reveals and widgets. It gives block styles the markup the site's own effects use: `.ln` lines and the swash (Rising headline, `.ci-hero h1`), the path meter (`#pnum`, `#rail`, `.chapter`: Year by year, or split columns holding `.ci-chapter` groups), `.stack .scard` (Stack on scroll, or `.ci-ways` with "commitment N of 5"; 1.32.1: each card's text goes in `.tx`, its `.ci-go` link becomes `a.btn.solid`, and the tile classes come off so the cards stick; `.stack-aside` when beside a heading), `.timeline` (Timeline), `.marquee` (Marquee), the steps line (`.ci-steps-live`), `data-count` (Big number), the orb and quarter circle (`.ci-shapes`, `.ci-expo-banner`), `art()` for placeholder images, and data-reveal / `.magnetic` on split bodies and buttons. The saved blocks never change.
- `updatePath()`, `setChapter()`, the stacking and steps parts of `onScroll()` and `setupReveals()` work on these as on the original sections. Styles are in `CI_BLOCK_STYLES`; the floating shapes are the `ciShapes` block option.

## Page snapshots

`inc/snapshot.php`. A capture opens the page with `?ci_snapshot=<nonce>`; `site.js` posts what it drew (the whole `<main>`, or each section's place on a page built from blocks, as `mounts`). It's printed only while it matches the page (`ci_snapshot_sig()`).

- A page built from blocks whose sections all draw nothing (a partner list with no partners yet) still gets a snapshot: the server accepts an empty `mounts` (1.32.1).

## Personal data

`careers-industry-core/inc/privacy.php`: `cic_priv_groups()` lists each group of personal data as [ label, export, erase ], and both WordPress tools are registered from it. Add a group there when the plugin starts keeping something new about a person, and add it to `16-privacy.spec.js`. Uninstall removes only what `inc/uninstall-wipe.php` lists; `dev/checks.php` checks it knows every table, post type and role.

## Portfolio reviews

`careers-industry-core/inc/reviews/` holds the feature, one file per concern: `schema.php` (tables), `events.php` (Review Events from the calendar, their pages and settings), `lifecycle.php` (what a Review Event's status allows, what each calendar change means for it, and staff's Shift, Cancel and Keep), `change.php` (Session Changes), `reviewers.php`, `sessions.php` (booking rules, waitlist, the account data), `rest.php`, `notify.php` (the email texts and invites, the day-before run), `admin.php` (the staff screens, grid, run-of-show, CSV) and `survey.php` (the Session Survey: questions, sending, answering, No-shows).

- **Session Changes** (ADR 0003): every change to Review Sessions is `cic_rev_change( $cause, $what )`, one cause touching one Review Event. It takes the event's lock (`rev_book_<id>`), reads the facts inside it, asks the pure `cic_rev_change_plan()` what to write and who to email, writes, lets go and sends. It is the only code that writes a session's status, Slot or SEQUENCE. Callers check permission first (`cic_rev_cancel`, `cic_rev_withdraw`, `cic_rev_book`, `cic_rev_move` do only that, then hand over); the rules are the planner's. A new cause is a new entry in `CIC_REV_CAUSES` and a branch of the planner, with its checks in `dev/checks.php`. A busy lock returns `cic_rev_busy` and changes nothing.
- **The event lock:** every change to a Review Event, its Reviewers' times or its sessions runs inside `cic_rev_with_event( $event_id, $fn )`, the only code that names the lock; `$fn` reads what it needs again inside. `dev/checks.php` fails if the lock is taken anywhere else.
- **When things happen:** `cic_rev_timing( $row, $now )` (pure, `lifecycle.php`) answers every "when" about a Review Event: the booking window, whether it's bookable or open for Reviewer sign-up, whether it's past, and whether reminders and Reviewers' schedules are due. `cic_rev_session_end()` and `cic_rev_same_day()` cover sessions. Pass `$now`; don't work a window out inline.
- **Who a Reviewer is:** `cic_rev_person_where()` (pure) is the one rule for which sign-ups are a person (by account, or by email); `cic_rev_signups_of()` runs it. A sign-up's private link is checked by `cic_rev_token_ok()`, who is cancelling a session by `cic_rev_actor()`, and who may act on one by `cic_rev_session_can()`.
- **The calendar read:** `cic_ev_read()` (`inc/events.php`) returns the events and whether they are live; only a live read applies a move or flags an event missing. Lists link a calendar event to its Review Event by UID and date (`cic_rev_pick()`), never by title.
- **The lifecycle** (`lifecycle.php`) decides and never writes sessions: `cic_rev_calendar_decide()` (pure) says what a calendar change means, and a move is applied as a Session Change. Ask `cic_rev_takes_changes()`, `cic_rev_is_bookable()`, `cic_rev_is_listed()` or `cic_rev_is_cancelled()` instead of comparing a Review Event's status. The Review Event's own page is `assets/js/sections/review-event.js` (section `reviews.event`, which also draws the survey when the link has `?survey=`); the student's and Reviewer's account tab is in `account.js`. A Review Event's ID comes from the calendar's `uid` and date, and the one Zoom link per event is a deliberate limit: read `docs/adr/` (0001, 0002) before changing either, and `CONTEXT.md` for the words. Survey links are signed (`cic_sign()`) for one session and side, and survey and notes answers are only ever returned from routes that send `no-store`. Review Notes are never shown to staff (see `cic_rev_survey_rows()`). Personal data is in the `rev_*` groups of `cic_priv_groups()`; the tables, cron hook and options are in `inc/uninstall-wipe.php`. Tests: the Session Change planner and the calendar decision in `dev/checks.php` (literal facts, no database); `22-portfolio-reviews` and `16-privacy` end to end, with a few helper routes in `tests/e2e/mu-plugins/ci-e2e.php` to age a session (`rev-age`), move it (`rev-session-move`) or hold an event's lock (`rev-hold`).

## Illinois Design Expo (1.42.0)

`careers-industry-core/inc/expo/` holds the feature, one file per concern: `schema.php` (tables), `rules.php` (pure rules), `expos.php` (Expos, Sponsorship Packages, the public data), `registrations.php` (Table Registrations, Representatives, logos, Exhibitors), `notify.php` (the emails, group "Illinois Design Expo"; the staff alert goes to the `expo` key of Settings › Email), `rest.php` and `admin.php` (Careers & Industry › Events › Illinois Design Expo, the CSV, the dashboard card).

- **Pure rules:** `rules.php` takes facts and returns answers, with no database or clock: `cic_expo_pick_current()`, `cic_expo_reg_close_default()` (21 days before, 23:59 Chicago), `cic_expo_pkg_left()`, `cic_expo_reg_next()` (the status table), `cic_expo_counts_toward_limit()`, `cic_expo_reg_clean()` (validation) and `cic_expo_can_register()`. They are checked in `dev/checks.php`; add a rule there with its checks.
- **The Expo lock:** every read-then-write on registrations (create, update, act, payment, table label) and deleting a package runs inside `cic_expo_locked( $expo_id, $fn )`, the lock `expo_<id>`; a busy lock returns `cic_expo_busy` (503) and changes nothing. Emails go out after it is released. The same lock keeps two members of an organization, or two organizations after the last place in a package, from both getting in.
- **One registration per organization per Expo.** The Partner Organization is the account's organization; any member of the organization may act on its registration (a Representative is someone listed to staff the table, who may have no account). A withdrawn registration is registered again on the same row (`cic_expo_reg_create()`); a declined one stays until staff reopen it. Only a pending registration may change its package (`cic_expo_reg_clean()`). After the Expo's day (`cic_expo_open_for_changes()`), partners can neither change nor withdraw, and `cic_expo_front()` lists no Exhibitors. Uploaded logos belong to the organization (attachment parent, no author) and carry the `cic_expo_logo` marker, which only decides which old logo the upload route may delete when a new one replaces it.
- **`CI.expo` is public only:** `cic_expo_front()` (printed on every page by the theme) holds the Expo's dates, venue, intro, packages with what's left, and the Confirmed Exhibitors' public entries. It never holds registrations, people, payment or table labels (those need `/expo/me`, or `with_tables` for staff and Exhibitors).
- **REST** (`ci/v1`, personal responses send `no-store`): `GET /expo` (public), `GET /expo/me` (signed in: the organization's registration and what the account may do), `POST` and `PATCH /expo/registration`, `POST /expo/registration/withdraw` and `POST /expo/registration/logo`. Rate limited per account.
- **The features** are in `careers-industry/assets/js/sections/expo-live.js`: `expo.when`, `expo.packages`, `expo.register` and `expo.exhibitors`, listed in `CI_FEATURE_ONLY` (`inc/sections.php`) so they are offered only as features. People's text is drawn with `A.esc`.
- **Events:** `inc/events.php` no longer sends Webtools events to the Expo page; a stored `expo` mapping counts as the full calendar.
- **Personal data** is the `cic-expo` group of `cic_priv_groups()` (export and erase). Erasing a Representative who leaves a registration with none alerts staff; deleting an account goes ahead even if the Expo is busy. Tables are in `CIC_WIPE_TABLES`. Tests: the rules in `dev/checks.php`; `24-expo-registrations`, `25-expo-pages` and `16-privacy` end to end, with helper routes `expo-*` in `tests/e2e/mu-plugins/ci-e2e.php` (seed, status, end the day, alum employer, hold the lock, act, logos).

## Fonts

Both fonts are self-hosted from `assets/fonts` (SIL Open Font License) as trimmed variable `.woff2` files: Latin letters and punctuation only. Nothing loads from Google Fonts.

- **Fraunces:** weight and optical size axes.
- **Inter Tight:** weights 400–800, the range the site used to load from Google Fonts.

The source `.ttf` files live in `tools/fonts/src`, outside the theme, so they aren't shipped in the release zip. Rebuild the `.woff2` files with `python3 tools/fonts/build.py` (needs `pip install fonttools`) if a font is updated.

## Speed

- **Minified files:** the release workflow runs `tools/build-assets.sh`, which writes `*.min.js` and `*.min.css` next to each script and stylesheet. The theme loads the `.min` file when it exists, and the original when `SCRIPT_DEBUG` is on. The `.min` files aren't kept in Git.
- **Logo:** the lockup's drawing is printed once per page and reused (`<use href="#ci-lockup">`) by the header, footer and menu.
- **Leaner head:** the emoji script, feed links, shortlink, oEmbed and API discovery links and the generator tag are removed.
- **Compression and caching** are written into `.htaccess` by the Core plugin (see its README).

## Build, test, release

- `npm run build` writes the minified files (the release does this too).
- `vendor/bin/phpcs` (WordPress coding and security standards), `php dev/checks.php`, `node tools/site-text.js --check`.
- End-to-end: `npm run e2e:start`, then `npx playwright test --config tests/e2e/playwright.config.js`; for the oldest supported WordPress, set `WP_IMAGE=wordpress:6.6-php8.1-apache CLI_IMAGE=wordpress:cli-php8.1` first. See [tests/e2e/README.md](../tests/e2e/README.md), including the visual parity suite.
- **Where the tests run.** GitHub runs the checks and the full end-to-end suite, on the newest and the oldest WordPress, once per pull request commit (a newer commit cancels the older run; changes only to `docs/` or `.md` files skip the end-to-end tests). Each version runs as three shards in parallel (`tests/e2e/shard.sh`, which also runs one locally: `npx playwright test --config tests/e2e/playwright.config.js $(bash tests/e2e/shard.sh 2)`), so a spec must pass on a fresh site on its own. When a spec grows much slower, move it in `shard.sh` to keep the shards about even. **Run workflow** on the Checks or End-to-end workflow runs them by hand on any branch. Before opening a pull request, run the specs the change touches on the newest WordPress (`npx playwright test --config tests/e2e/playwright.config.js 21-motion 02-snapshots`), plus PHPCS and `dev/checks.php`; leave the full suite on both versions to the pull request. Run the whole suite locally when a change reaches across many pages (the converter, `site.js`'s boot, layout CSS) or to debug a failure.
- Releasing: put the new version in `VERSION` and push to `main` (see the [README](../README.md)). The Release workflow runs the checks again, and the end-to-end tests only if no passing run tested this exact code: each passing run records the git tree it tested (artifact `wp-tested-<tree>-<newest|oldest>`, with the WordPress version), and a pull request's run tests the same tree its squash-merge puts on `main`. If `main` moved after the pull request was tested, the trees differ and the tests run in full. A push whose version is already released runs nothing.
