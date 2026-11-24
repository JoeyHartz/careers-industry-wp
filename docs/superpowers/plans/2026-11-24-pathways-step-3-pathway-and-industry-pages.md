# Pathways step 3: Pathway and Industry pages. Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Each Pathway and each Industry can have its own public page, written by staff and shown only once they turn it on, with its name linking to it wherever it appears and an "I'm interested" tick for students.

**Architecture:** The pages are served the way a Review Event's page is: an address rule under the Pathways page sends `/pathways/<slug>/` and `/pathways/industries/<slug>/` to the Pathways page with a query variable, and the theme draws a different page area for it on the server, as it does for an Event. The Pathway and Industry post types stay private. Everything that decides something lives in a new plugin file, `inc/pathway-pages.php`; its logic that can be wrong without WordPress (choosing an address, which Industries a Pathway's Role Titles work in, the page's HTML) is pure and checked in `dev/checks.php`.

**Tech Stack:** PHP (WordPress plugin `careers-industry-core`, theme `careers-industry`), plain JavaScript (`site.js`, `interests.js`, `account.js`, `sections/pathways.js`), `dev/checks.php`, Playwright in Docker (`tests/e2e`).

**Spec:** [`docs/superpowers/specs/2026-11-23-pathways-career-interests-design.md`](../specs/2026-11-23-pathways-career-interests-design.md), points 34 to 47, and the fourth place to tick in point 12. Terms: [`CONTEXT.md`](../../../CONTEXT.md), Pathways ("Has a page"). Steps 1 and 2 are built.

## Global Constraints

- **Has a page** means: the Pathway or Industry is published **and** its "Show its page" switch is on. Everything public (the page, links to it, the sitemap) depends on that one test, `cic_pp_has_page()`. Never say Published or Draft for it on screen.
- **Names fixed by this plan:**
  - post meta (through `cic_fields()`, so stored as `ci_<key>`): `ci_page` (the switch), `ci_slug` (the last part of the address), `ci_summary`, `ci_work`, `ci_skills` on a Pathway; `ci_page`, `ci_slug`, `ci_about` on an Industry (its existing `ci_blurb` stays);
  - post meta `ci_old_slugs` (addresses it used to have);
  - query variables `ci_pw` (a Pathway's slug) and `ci_ind` (an Industry's);
  - option `cic_pp_rewrite` (the address rules' signature).
- **Addresses:** `<the Pathways page>/<slug>/` for a Pathway and `<the Pathways page>/industries/<slug>/` for an Industry. The Pathways page is the page in `ci_pages['pathways']`; use its real path, never the literal `pathways`.
- **A real page at the same address always wins.** A Pathway cannot take the address `industries`.
- **The address does not follow the name.** It is set once, from the name, the first time the switch is turned on with no address yet; after that only staff change it. When they do, the old address redirects permanently to the new one.
- **Every fact on a page is text, escaped where it is drawn.** Staff's paragraphs are plain text: line breaks become paragraphs, nothing is treated as HTML.
- **Any part of a page with nothing in it is left out**, heading included.
- **No jobs on the pages** and no "companies hiring for this role".
- **Organizations shown are Listed and published only**, by name, linking to the Employers or Community page (`cic_org_page_url()`).
- **Wording fixed by the spec:** the tick's label is "I’m interested"; the signed-out prompt is "Sign in to save your interests" and shows only when accounts are live (`ACCT.visible`), as on the Pathways page.
- **No line saying who sees the ticks** beside the tick (spec point 18).
- A tick on a page is one change, sent through `CI_INTERESTS.sender()` (step 2); never the whole list.
- Read a Pathway's name with `cic_pathway_name()`.
- Run before every commit: `php dev/checks.php` (summary line, exit 0), `vendor/bin/phpcs`, `node tools/site-text.js --check`, `node tools/prune-sections.js --check`. After changing a script or stylesheet run `npm run build`.
- Do not change `VERSION`. Commit messages follow the repository's style (`feat(pathways): …`).

## Review Focus

1. **Addresses that collide or are odd.** Two Pathways wanting the same address; a Pathway wanting `industries`; an address typed with capitals, spaces, accents or nothing but symbols; an address another one used to have. Expect: each gets a valid address of its own; the reserved one is never given; a current address always wins over someone else's old one. Tests in Tasks 1 and 2.
2. **Turning a page off, or drafting or trashing its Pathway or Industry, after people have the link.** Expect: the address is "not found" for visitors at once, every link to it goes (the Pathways page, cards, chips, other pages, the sitemap), and nothing cached keeps showing it. Tests in Tasks 2 and 5.
3. **Staff's text with markup or odd spacing in it** (`<script>`, `&`, blank lines, trailing spaces in the skills list). Expect: shown as typed, never run; blank skills lines dropped. Test in Task 3.
4. **Organizations that must not appear:** one in the Industry but not Listed, one Listed but in draft, one Listed in another Industry. Test in Task 3.
5. **The page for someone it is not ready for.** A visitor, a student, faculty or a partner asking for the address of a Pathway whose switch is off gets "not found", exactly as for an address that never existed; only people who can edit Site Content get the preview. Test in Task 2.

---

## File structure

| File | Change | Responsibility |
|---|---|---|
| `careers-industry-core/inc/pathway-pages.php` | Create | Addresses, the has-a-page test, routing, the page's data, the sitemap. |
| `careers-industry-core/careers-industry-core.php` | Modify | Load it after `inc/pathways.php`. |
| `careers-industry-core/inc/collections.php` | Modify | The new fields; the Industries list's Page column. |
| `careers-industry-core/inc/accounts/career-interests.php` | Modify | `cic_ci_options()` carries each page's address. |
| `careers-industry/inc/pathway-page.php` | Create | The page's HTML from its data (pure) and the renderer. |
| `careers-industry/inc/blocks.php`, `inc/pages.php`, `inc/setup.php`, `functions.php` | Modify | Hand the request to the renderer; no view on these requests; meta description; load `interests.js`. |
| `careers-industry/assets/js/site.js` | Modify | The tick on a page. |
| `careers-industry/assets/js/sections/pathways.js`, `assets/js/account.js` | Modify | Names link to pages. |
| `careers-industry/assets/css/site.css` | Modify | The page's layout. |
| `dev/checks.php`, `tests/e2e/mu-plugins/ci-e2e.php`, `tests/e2e/specs/39-pathway-pages.spec.js` | Modify / Create | Tests. |
| `careers-industry-core/README.md`, `docs/developing.md`, `docs/editing.md`, `CONTEXT.md` | Modify | Documentation. |

---

### Task 1: The switch, the address and the fields

**Files:**
- Create: `careers-industry-core/inc/pathway-pages.php`
- Modify: `careers-industry-core/careers-industry-core.php`, `inc/collections.php` (`cic_fields()`, the list columns), `inc/accounts/career-interests.php` (`cic_ci_options()`)
- Test: `dev/checks.php`, `tests/e2e/mu-plugins/ci-e2e.php`, `tests/e2e/specs/39-pathway-pages.spec.js`

**Interfaces:**
- Produces:
  - `cic_pp_slug( string $wanted, string $fallback, array $taken, array $reserved ): string` (pure). `sanitize_title`-style cleaning of `$wanted` (lower case, letters, digits and hyphens); when that is empty, of `$fallback`; when that is empty too, `page`. If the result is in `$reserved` or `$taken`, `-2`, `-3`… is added until it is in neither.
  - Fields added to `cic_fields()`:
    - `ci_pathway`: `page` (bool, label "Show its page", help "Off: this Pathway is only a name and a tick box on the Pathways page. Turn on when the page below is ready."), `slug` (text, label "Page address", help "The last part of the page's address. Set from the name the first time the page is shown; change it only if you must: the old address will redirect."), `summary` (textarea, label "Summary", help "One or two sentences. Also used in search results."), `work` (textarea, label "What the work is"), `skills` (textarea, label "Skills", help "One per line."), and the note becomes "Majors: the Major box on the right. Order Pathways with Order (Page Attributes). Photo: Featured image."
    - `ci_industry`: `page`, `slug` (same labels, with "Industry" for "Pathway"), `about` (textarea, label "Longer description"), keeping `blurb`.
  - On saving a Pathway or Industry (after the fields are stored): the address is settled with `cic_pp_slug()`: `$wanted` is what was typed, `$fallback` the name, `$taken` the addresses of every other entry of the same type (any status but trash), `$reserved` is `[ 'industries' ]` for a Pathway and `[]` for an Industry. An empty address stays empty until the switch is first on. When a stored address changes, the old one is appended to `ci_old_slugs`; an address is removed from another entry's `ci_old_slugs` when this one takes it.
  - `cic_pp_has_page( int $id ): bool`. Published, a `ci_pathway` or `ci_industry`, `ci_page` on, and a non-empty `ci_slug`.
  - `cic_pp_base(): ?array`. `[ page ID, path ]` of the Pathways page (as `cic_rev_page()` does for Reviews), or `null`.
  - `cic_pp_url( int $id ): string`. The page's address when it has one, else `''`.
  - `cic_ci_options()`: each Pathway and Industry also has `'url' => cic_pp_url( id )`. So `pathwayPick` (site data) and `ciOptions` (the account) carry it, and the site-data cache is already cleared when either type is saved.
  - Lists: the Pathways and Industries lists get a column "Page": "On" linking to the page, or "—".
  - Test route `GET /wp-json/ci-e2e/v1/pp-state`: every Pathway and Industry as `{ id, kind, name, status, page, slug, old, url }`. `POST pp-set`, JSON `{ kind, name, fields?: { page, slug, summary, work, skills, about, blurb }, title?, status? }`: saves the entry the way the edit screen does (fields through `cic_clean_field()`, then the same address step), creating it when `name` is new; returns its `pp-state` row. `POST pp-reset`: turns every switch off, clears every address, old address, summary, work, skills and about, and deletes entries the tests made (those not in the shipped data).

- [ ] **Step 1: Write the failing checks** (a new section headed `/* Pathway and Industry pages (Pathways step 3) */`)

```php
lift( "$core/pathway-pages.php", 'cic_pp_slug' );
check( 'page address: from what was typed, cleaned', 'brand-identity' === cic_pp_slug( ' Brand & Identity ', 'x', [], [] ) && 'cafe-design' === cic_pp_slug( 'Café  Design!', '', [], [] ) );
check( 'page address: from the name when nothing usable was typed, and never empty', 'type-lettering' === cic_pp_slug( '', 'Type & lettering', [], [] ) && 'type-lettering' === cic_pp_slug( '!!!', 'Type & lettering', [], [] ) && 'page' === cic_pp_slug( '', '&&', [], [] ) );
check( 'page address: one that is taken gets a number', 'brand-2' === cic_pp_slug( 'brand', '', [ 'brand' ], [] ) && 'brand-3' === cic_pp_slug( 'brand', '', [ 'brand', 'brand-2' ], [] ) );
check( 'page address: a Pathway can never be "industries"', 'industries-2' === cic_pp_slug( 'Industries', '', [], [ 'industries' ] ) && 'industries-3' === cic_pp_slug( 'industries', '', [ 'industries-2' ], [ 'industries' ] ) );
```

(`sanitize_title` in the checks' shim strips accents as WordPress does; if it does not, clean with `remove_accents`-free ASCII folding inside `cic_pp_slug()` so the function does not depend on WordPress.)

- [ ] **Step 2: Write the failing end-to-end tests** in `tests/e2e/specs/39-pathway-pages.spec.js` (serial; `R = '/wp-json/ci-e2e/v1/'`; `beforeAll` and `afterAll` call `pp-reset`, and `afterAll` also `ci-reset`). Helpers: `set(request, data)` (POST `pp-set`), `state(request)` (GET `pp-state`), `row(request, kind, name)`.

```js
test('the edit screens have the page fields, and turning the switch on gives the page an address from the name', async ({ page, request }) => {
  await login(page, 'admin');
  const p = await row(request, 'pathways', 'Brand & identity');
  expect([p.page, p.slug, p.url]).toEqual([false, '', '']);
  await page.goto('/wp-admin/post.php?action=edit&post=' + p.id);
  for (const [id, label] of [['cic-page', 'Show its page'], ['cic-slug', 'Page address'], ['cic-summary', 'Summary'], ['cic-work', 'What the work is'], ['cic-skills', 'Skills']]) await expect(page.locator('label[for="' + id + '"]')).toHaveText(label);
  await page.fill('#cic-summary', 'Shaping how organizations look and sound.');
  await page.locator('#publish').click();
  await expect(page.locator('#message')).toBeVisible();
  expect((await row(request, 'pathways', 'Brand & identity')).slug).toBe(''); // no address until the page is shown
  await page.check('#cic-page');
  await page.locator('#publish').click();
  await expect(page.locator('#message')).toBeVisible();
  const on = await row(request, 'pathways', 'Brand & identity');
  expect([on.page, on.slug]).toEqual([true, 'brand-identity']);
  expect(new URL(on.url).pathname).toBe('/pathways/brand-identity/');
  await expect(page.locator('#cic-slug')).toHaveValue('brand-identity');
  const i = await row(request, 'industries', (await state(request)).find((x) => x.kind === 'industries').name);
  await page.goto('/wp-admin/post.php?action=edit&post=' + i.id);
  for (const [id, label] of [['cic-page', 'Show its page'], ['cic-slug', 'Page address'], ['cic-blurb', 'One-line description'], ['cic-about', 'Longer description']]) await expect(page.locator('label[for="' + id + '"]')).toHaveText(label);
});

test('an Industry\'s address is under /industries/, and renaming changes no address', async ({ request }) => {
  const name = (await state(request)).find((x) => x.kind === 'industries').name;
  const i = await set(request, { kind: 'industries', name, fields: { page: 1 } });
  expect(new URL(i.url).pathname).toMatch(/^\/pathways\/industries\/[a-z0-9-]+\/$/);
  const renamed = await set(request, { kind: 'industries', name, title: name + ' and more' });
  expect(renamed.slug).toBe(i.slug);
  await set(request, { kind: 'industries', name: name + ' and more', title: name });
});

test('addresses never collide, a Pathway is never "industries", and an old address is remembered', async ({ request }) => {
  const a = await set(request, { kind: 'pathways', name: 'Type & lettering', fields: { page: 1, slug: 'Brand Identity' } }); // taken by Brand & identity
  expect(a.slug).toBe('brand-identity-2');
  const b = await set(request, { kind: 'pathways', name: 'Type & lettering', fields: { page: 1, slug: 'industries' } });
  expect(b.slug).toBe('industries-2');
  expect(b.old).toEqual(['brand-identity-2']);
  const c = await set(request, { kind: 'pathways', name: 'Type & lettering', fields: { page: 1, slug: '' } }); // cleared: from the name again
  expect(c.slug).toBe('type-lettering');
  expect(c.old).toEqual(['brand-identity-2', 'industries-2']);
  // an Industry may be called what a Pathway is: they live at different addresses
  const name = (await state(request)).find((x) => x.kind === 'industries').name;
  expect((await set(request, { kind: 'industries', name, fields: { page: 1, slug: 'brand-identity' } })).slug).toBe('brand-identity');
});

test('has a page needs the switch and a published entry; what a picker is given carries the address', async ({ page, request }) => {
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const p = await row(request, 'pathways', 'Brand & identity');
  const pick = async () => { await page.goto('/pathways/'); return page.evaluate((id) => window.CI.site.pathwayPick.pathways.find((x) => x.id === id).url, p.id); };
  expect(await pick()).toBe(p.url);
  await page.request.post('/wp-json/wp/v2/ci_pathway/' + p.id, { headers: { 'X-WP-Nonce': nonce }, data: { status: 'draft' } });
  expect((await row(request, 'pathways', 'Brand & identity')).url).toBe('');
  expect(await pick().catch(() => 'gone')).toBe('gone'); // a draft isn't offered at all
  await page.request.post('/wp-json/wp/v2/ci_pathway/' + p.id, { headers: { 'X-WP-Nonce': nonce }, data: { status: 'publish' } });
  expect(await pick()).toBe(p.url);
  await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { page: 0 } });
  expect(await pick()).toBe('');
  expect((await row(request, 'pathways', 'Brand & identity')).slug).toBe('brand-identity'); // kept for when it is shown again
  await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { page: 1 } });
});

test('the lists say which have a page', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway&s=Brand');
  const p = await row(request, 'pathways', 'Brand & identity');
  await expect(page.locator('#post-' + p.id + ' td.column-cic_page a')).toHaveAttribute('href', p.url);
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway&s=Editorial');
  await expect(page.locator('td.column-cic_page').first()).toHaveText('—');
});
```

- [ ] **Step 3: Add the three test routes**, then run to verify the tests fail

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js`
Expected: `cic_pp_slug not found`; the first e2e test fails (`page` is undefined in `pp-state`, or no `#cic-page`).

- [ ] **Step 4: Implement** as the Interfaces block says. The address step runs on `save_post` at a priority after the fields are stored (the existing handler is at 10), and `pp-set` calls the same function.

- [ ] **Step 5: Run to verify everything passes**

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js tests/e2e/specs/37-pathways.spec.js tests/e2e/specs/38-career-interests.spec.js`
Expected: checks exit 0; all pass (5 in spec 39).

- [ ] **Step 6: Commit**

```bash
git add careers-industry-core dev/checks.php tests/e2e
git commit -m "feat(pathways): a Pathway or Industry can be given a page: the switch, its address and what staff write"
```

---

### Task 2: Serving the addresses

**Files:**
- Modify: `careers-industry-core/inc/pathway-pages.php`, `careers-industry/inc/pages.php` (`ci_current_view()`), `careers-industry/inc/blocks.php` (`ci_render_page_area()`)
- Create: `careers-industry/inc/pathway-page.php` (loaded where `inc/event-page.php` is)
- Test: `dev/checks.php`, `tests/e2e/specs/39-pathway-pages.spec.js`

**Interfaces:**
- Consumes: `cic_pp_base()`, `cic_pp_has_page()`, `cic_pp_url()` (Task 1).
- Produces:
  - Query variables `ci_pw` and `ci_ind`. Rules, added on `init` and flushed only when `cic_pp_rewrite` (page ID and path) changes, as `reviews/events.php:122-138` does, in this order:
    - `^<path>/industries/?$` to `index.php?page_id=<id>&ci_ind=-`
    - `^<path>/industries/([a-z0-9-]+)/?$` to `index.php?page_id=<id>&ci_ind=$matches[1]`
    - `^<path>/([a-z0-9-]+)/?$` to `index.php?page_id=<id>&ci_pw=$matches[1]`
  - A `request` filter, as `reviews/events.php:140-152`: when a published page exists at that exact path, the request is that page.
  - `cic_pp_resolve( string $slug, array $current, array $old ): array` (pure). `$current` is `[ slug => id ]`, `$old` is `[ slug => id ]` built from every entry's old addresses. Returns `[ 'id' => int, 'moved' => bool ]`: a current address wins; otherwise an old one with `moved` true; otherwise `[ 0, false ]`.
  - `cic_pp_requested(): array`. `[ 'kind' => 'pathways'|'industries'|'', 'id' => int, 'moved' => bool, 'preview' => bool, 'found' => bool ]` for this request. `found` is true when the entry has a page, or when it is published or in draft (not trash) and the viewer `current_user_can( 'edit_posts' )`; then `preview` is true if it has no page.
  - On `template_redirect`:
    - `ci_ind=-` redirects (302) to the Pathways page's address plus `#pw-industries`;
    - `moved` and has a page: redirects (301) to `cic_pp_url()`;
    - not `found`: the request becomes a 404 (`$wp_query->set_404()`, status 404, no-cache headers), so the theme draws its "Page not found".
  - `redirect_canonical` returns `false` on these requests; `get_canonical_url` is `cic_pp_url()`; the document title is the entry's name (`document_title_parts`).
  - Theme: `ci_current_view()` returns `''` when `cic_pp_requested()['id']` is set, so no section script draws over the page. `ci_render_page_area()` hands a found request to `ci_render_pathway_page()` before its page branches. For this task that function returns `<main id="view" class="ci-generic pp" tabindex="-1">` holding the staff bar when `preview` (`<p class="pp-preview" role="status">Only staff can see this page. Turn on “Show its page” to show it to everyone. <a href="…edit link…">Edit</a></p>`), breadcrumbs (Home / Pathways / the name, or Home / Pathways / Industries / the name) and `<h1>` the name. Task 3 fills in the rest.
  - The first program's Industries block on the Pathways page gets `id="pw-industries"` (`sections/pathways.js`).

- [ ] **Step 1: Write the failing checks**

```php
lift( "$core/pathway-pages.php", 'cic_pp_resolve' );
check( 'page request: a current address is found, an old one is found as moved, anything else is not', [ 'id' => 7, 'moved' => false ] === cic_pp_resolve( 'brand', [ 'brand' => 7 ], [ 'old-brand' => 7 ] ) && [ 'id' => 7, 'moved' => true ] === cic_pp_resolve( 'old-brand', [ 'brand' => 7 ], [ 'old-brand' => 7 ] ) && [ 'id' => 0, 'moved' => false ] === cic_pp_resolve( 'nope', [ 'brand' => 7 ], [ 'old-brand' => 7 ] ) );
check( 'page request: an address someone has now beats the same address in another\'s past', [ 'id' => 9, 'moved' => false ] === cic_pp_resolve( 'type', [ 'type' => 9 ], [ 'type' => 7 ] ) );
```

- [ ] **Step 2: Write the failing end-to-end tests**

```js
test('a page that is on is served to everyone at its address, with its name as the title', async ({ page, request }) => {
  const p = await row(request, 'pathways', 'Brand & identity');
  await page.context().clearCookies();
  const errs = watchErrors(page);
  const res = await page.goto(p.url);
  expect(res.status()).toBe(200);
  await expect(page.locator('h1')).toHaveText('Brand & identity');
  await expect(page).toHaveTitle(/^Brand & identity/);
  await expect(page.locator('link[rel=canonical]')).toHaveAttribute('href', p.url);
  await expect(page.locator('.crumbs a').nth(1)).toHaveAttribute('href', /\/pathways\/$/);
  await expect(page.locator('.pp-preview')).toHaveCount(0);
  await expect(page.locator('.pw')).toHaveCount(0); // the Pathways page's own sections are not drawn here
  expect(errs).toEqual([]);
  expect((await page.goto(p.url.replace(/\/$/, ''))).url()).toBe(p.url); // with or without the last slash
});

test('a page that is off is not found for visitors, students, faculty and partners; staff get a preview', async ({ page, request }) => {
  const off = await set(request, { kind: 'pathways', name: 'Editorial & publishing', fields: { page: 0, slug: 'editorial' } });
  expect(off.url).toBe('');
  const at = '/pathways/editorial/';
  await page.context().clearCookies();
  const never = await page.goto('/pathways/never-existed/');
  expect(never.status()).toBe(404);
  const notFound = await page.locator('h1').innerText();
  for (const who of ['', 'student', 'faculty2', 'employer2']) {
    if (who) await login(page, who);
    const r = await page.goto(at);
    expect(r.status(), who).toBe(404);
    await expect(page.locator('h1'), who).toHaveText(notFound); // the same page as an address that never existed
    await expect(page.locator('body'), who).not.toContainText('Editorial');
  }
  for (const who of ['admin', 'editor']) {
    await login(page, who);
    const r = await page.goto(at);
    expect(r.status(), who).toBe(200);
    await expect(page.locator('h1'), who).toHaveText('Editorial & publishing');
    await expect(page.locator('.pp-preview'), who).toContainText('Only staff can see this page.');
    await expect(page.locator('.pp-preview a'), who).toHaveAttribute('href', /post\.php\?post=\d+&action=edit/);
  }
});

test('turning a page off, drafting or trashing its Pathway takes the address away at once', async ({ page, request }) => {
  const p = await set(request, { kind: 'pathways', name: 'Passing page', fields: { page: 1 } });
  await page.context().clearCookies();
  expect((await page.goto(p.url)).status()).toBe(200);
  await set(request, { kind: 'pathways', name: 'Passing page', fields: { page: 0 } });
  expect((await page.goto(p.url)).status()).toBe(404);
  await set(request, { kind: 'pathways', name: 'Passing page', fields: { page: 1 } });
  expect((await page.goto(p.url)).status()).toBe(200);
  await set(request, { kind: 'pathways', name: 'Passing page', status: 'draft' });
  expect((await page.goto(p.url)).status()).toBe(404);
  await set(request, { kind: 'pathways', name: 'Passing page', status: 'trash' });
  expect((await page.goto(p.url)).status()).toBe(404);
  await login(page, 'admin');
  expect((await page.goto(p.url)).status()).toBe(404); // nothing to preview in the trash
});

test('an old address redirects for good to the new one; a current address beats another\'s old one', async ({ page, request }) => {
  await page.context().clearCookies();
  const t = await row(request, 'pathways', 'Type & lettering'); // was brand-identity-2, then industries-2
  for (const old of ['brand-identity-2', 'industries-2']) {
    const r = await page.request.get('/pathways/' + old + '/', { maxRedirects: 0 });
    expect(r.status(), old).toBe(301);
    expect(r.headers().location, old).toBe(t.url);
  }
  const taker = await set(request, { kind: 'pathways', name: 'Motion, film & media', fields: { page: 1, slug: 'industries-2' } });
  expect(taker.slug).toBe('industries-2');
  await page.goto('/pathways/industries-2/');
  await expect(page.locator('h1')).toHaveText('Motion, film & media');
  expect((await row(request, 'pathways', 'Type & lettering')).old).toEqual(['brand-identity-2']);
});

test('an Industry is served under /industries/, and /industries/ alone goes to that part of the Pathways page', async ({ page, request }) => {
  const i = (await state(request)).find((x) => x.kind === 'industries' && x.page);
  await page.context().clearCookies();
  await page.goto(i.url);
  await expect(page.locator('h1')).toHaveText(i.name);
  await expect(page.locator('.crumbs')).toContainText('Industries');
  await page.goto('/pathways/industries/');
  await expect(page).toHaveURL(/\/pathways\/#pw-industries$/);
  await expect(page.locator('#pw-industries')).toBeInViewport();
  expect((await page.goto('/pathways/industries/never-existed/')).status()).toBe(404);
  expect((await page.goto('/pathways/' + i.slug + '/')).status()).toBe(i.slug === 'brand-identity' ? 200 : 404); // an Industry's address is not a Pathway's
});

test('a real page at the same address wins', async ({ page, request }) => {
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const parent = (await (await page.request.get('/wp-json/wp/v2/pages?slug=pathways', { headers: { 'X-WP-Nonce': nonce } })).json())[0].id;
  const made = await (await page.request.post('/wp-json/wp/v2/pages', { headers: { 'X-WP-Nonce': nonce }, data: { title: 'A real page here', slug: 'brand-identity', parent, status: 'publish', content: '<!-- wp:paragraph --><p>The real page.</p><!-- /wp:paragraph -->' } })).json();
  await page.context().clearCookies();
  await page.goto('/pathways/brand-identity/');
  await expect(page.locator('body')).toContainText('The real page.');
  await login(page, 'admin');
  await page.request.delete('/wp-json/wp/v2/pages/' + made.id + '?force=true', { headers: { 'X-WP-Nonce': await restNonce(page) } });
  await page.context().clearCookies();
  await page.goto('/pathways/brand-identity/');
  await expect(page.locator('h1')).toHaveText('Brand & identity');
});
```

(If the test site turns the page-snippet rule on for REST saves, send the header the other specs use to create a page; see `inc/snippet.php` and `09-editing.spec.js`.)

- [ ] **Step 3: Run to verify they fail**

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js`
Expected: `cic_pp_resolve not found`; the six new tests fail (the address shows the Pathways page or "not found").

- [ ] **Step 4: Implement.**

- [ ] **Step 5: Run to verify they pass**, with the specs that cover addresses under pages:

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js tests/e2e/specs/01-public.spec.js tests/e2e/specs/22-portfolio-reviews.spec.js tests/e2e/specs/33-site-events.spec.js tests/e2e/specs/37-pathways.spec.js`
Expected: all pass (11 in spec 39).

- [ ] **Step 6: Commit**

```bash
git add careers-industry-core careers-industry dev/checks.php tests/e2e
git commit -m "feat(pathways): a Pathway's or Industry's page is served at its own address; off, it is not found, and staff get a preview"
```

---

### Task 3: What the pages show

**Files:**
- Modify: `careers-industry-core/inc/pathway-pages.php`, `careers-industry/inc/pathway-page.php`, `careers-industry/inc/setup.php` (`ci_meta_description()`), `careers-industry/assets/css/site.css`
- Test: `dev/checks.php`, `tests/e2e/specs/39-pathway-pages.spec.js`

**Interfaces:**
- Consumes: Task 1 and 2's functions; `cic_org_public_lists()` / `cic_org_details()` / `cic_org_page_url()`; `cic_q()`.
- Produces:
  - `cic_pp_links( array $roles, string $kind, int $id ): array` (pure). `$roles` is `[ [ 'pathways' => [ major => id ], 'industries' => int[] ], … ]`. For `$kind` `'pathways'`: the IDs of the Industries any Role Title of that Pathway is linked to. For `'industries'`: the IDs of the Pathways of any Role Title linked to that Industry. Unique, in first-met order.
  - `cic_pp_lines( string $text ): array` (pure). The non-empty lines of `$text`, each trimmed. Used for skills (one per line) and for paragraphs (text split on blank lines, single line breaks kept inside a paragraph as spaces).
  - `cic_pp_view( int $id ): array`. Everything the page shows:
    - both kinds: `kind`, `id`, `name`, `url`, `photo` (`[ url, alt ]` or `null`, the featured image), `crumbs` (`[ [ label, url ], … ]`), `preview`, `edit` (edit link for the preview bar);
    - a Pathway: `summary`, `work` (paragraphs), `skills` (lines), `roles` (`[ [ major label, [ [ title, level ], … ] ], … ]`: published Role Titles pointing at it, in page order, one group per major it belongs to and has Role Titles for), `industries` (`[ [ name, url ], … ]`, published, in page order);
    - an Industry: `blurb`, `about` (paragraphs), `pathways` (`[ [ name, url ], … ]`, published, in page order), `orgs` (`[ [ name, url ], … ]`: Partner Organizations that are published, Listed and have this Industry, by name).
    - A `url` in those lists is `''` when that entry has no page.
  - `ci_pathway_page_html( array $v ): string` (theme, pure, like `ci_event_html()`). In this order, each part only when it has something:
    - the preview bar; breadcrumbs; `<h1>`; the summary (Pathway) or blurb (Industry) as `<p class="lede">`;
    - `<div class="pp-tick" data-ci-tick data-kind="…" data-id="…"></div>` (Task 4 fills it);
    - the photo (`<img>` with its alt, `loading="lazy"`);
    - Pathway: `<h2>What the work is</h2>` + paragraphs; `<h2>Skills</h2>` + `<ul class="pp-skills">`; `<h2>Role titles</h2>` with, per major, `<h3>` the major (only when there are two groups) and `<ul class="pp-roles">` of `<li>title <span class="pp-level">level</span></li>`; `<h2>Industries</h2>` + `<ul class="pp-links">`;
    - Industry: `<h2>About this industry</h2>` + paragraphs; `<h2>Pathways into it</h2>` + `<ul class="pp-links">`; `<h2>Who works in it</h2>` + `<ul class="pp-links pp-orgs">`;
    - a link in `pp-links` is `<a>` when it has a `url`, else plain text;
    - last, `<p class="pp-back"><a class="btn" href="…Pathways page…">All Pathways</a></p>`.
  - `ci_meta_description()`: on these requests, the Pathway's summary or the Industry's blurb (trimmed to 160 as the others are), else the site's tagline.

- [ ] **Step 1: Write the failing checks**

```php
foreach ( [ 'cic_pp_links', 'cic_pp_lines' ] as $fn ) lift( "$core/pathway-pages.php", $fn );
$pr = [ [ 'pathways' => [ 'gd' => 7 ], 'industries' => [ 30, 31 ] ], [ 'pathways' => [ 'gd' => 7, 'id' => 8 ], 'industries' => [ 31, 32 ] ], [ 'pathways' => [ 'id' => 9 ], 'industries' => [] ], [ 'pathways' => [ 'gd' => 0 ], 'industries' => [ 33 ] ] ];
check( 'page links: the Industries a Pathway\'s Role Titles work in, once each', [ 30, 31, 32 ] === cic_pp_links( $pr, 'pathways', 7 ) && [ 31, 32 ] === cic_pp_links( $pr, 'pathways', 8 ) && [] === cic_pp_links( $pr, 'pathways', 9 ) );
check( 'page links: the Pathways that lead into an Industry', [ 7, 8 ] === cic_pp_links( $pr, 'industries', 31 ) && [ 7 ] === cic_pp_links( $pr, 'industries', 30 ) && [] === cic_pp_links( $pr, 'industries', 33 ) );
check( 'page text: one per line, blank lines and stray spaces dropped', [ 'Typography', 'Layout & grids' ] === cic_pp_lines( "  Typography \r\n\r\n   \nLayout & grids\n" ) && [] === cic_pp_lines( " \n " ) );
lift( "$theme/pathway-page.php", 'ci_pathway_page_html' );
$pv = [ 'kind' => 'pathways', 'id' => 7, 'name' => 'Brand & <identity>', 'url' => 'http://x/pathways/brand/', 'photo' => null, 'crumbs' => [ [ 'Home', 'http://x/' ], [ 'Pathways', 'http://x/pathways/' ] ], 'preview' => false, 'edit' => '',
	'summary' => 'How <b>brands</b> look.', 'work' => [ 'First & foremost.', '<script>alert(1)</script>' ], 'skills' => [ 'Typography', 'Systems' ],
	'roles' => [ [ 'Graphic Design', [ [ 'Brand designer', 'Entry' ], [ 'Brand strategist', '' ] ] ] ], 'industries' => [ [ 'Toys', 'http://x/pathways/industries/toys/' ], [ 'Food', '' ] ] ];
$ph = ci_pathway_page_html( $pv );
check( 'pathway page: every fact is escaped text', str_contains( $ph, '<h1>Brand &amp; &lt;identity&gt;</h1>' ) && str_contains( $ph, 'How &lt;b&gt;brands&lt;/b&gt; look.' ) && str_contains( $ph, '<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>' ) && ! str_contains( $ph, '<script' ) );
check( 'pathway page: its parts, in order', in_order( strpos( $ph, '<h1>' ), strpos( $ph, 'class="lede"' ), strpos( $ph, 'data-ci-tick' ), strpos( $ph, '<h2>What the work is</h2>' ), strpos( $ph, '<h2>Skills</h2>' ), strpos( $ph, '<h2>Role titles</h2>' ), strpos( $ph, '<h2>Industries</h2>' ), strpos( $ph, 'class="pp-back"' ) ) );
check( 'pathway page: the tick names what it is for', str_contains( $ph, 'data-ci-tick data-kind="pathways" data-id="7"' ) );
check( 'pathway page: a level is shown when set; one major has no major heading', str_contains( $ph, '<li>Brand designer <span class="pp-level">Entry</span></li>' ) && str_contains( $ph, '<li>Brand strategist</li>' ) && ! str_contains( $ph, '<h3>' ) );
check( 'pathway page: an Industry with a page is a link, one without is its name', str_contains( $ph, '<li><a href="http://x/pathways/industries/toys/">Toys</a></li>' ) && str_contains( $ph, '<li>Food</li>' ) );
$pe = ci_pathway_page_html( [ 'summary' => '', 'work' => [], 'skills' => [], 'roles' => [], 'industries' => [] ] + $pv );
check( 'pathway page: a part with nothing in it is left out, heading and all', ! str_contains( $pe, 'class="lede"' ) && ! str_contains( $pe, '<h2>' ) && str_contains( $pe, '<h1>' ) && str_contains( $pe, 'data-ci-tick' ) );
$pt = ci_pathway_page_html( [ 'roles' => [ [ 'Graphic Design', [ [ 'A', '' ] ] ], [ 'Industrial Design', [ [ 'B', '' ] ] ] ], 'preview' => true, 'edit' => 'http://x/wp-admin/post.php?post=7&action=edit', 'photo' => [ 'http://x/p.jpg', 'A "studio"' ] ] + $pv );
check( 'pathway page: two majors get a heading each; the preview bar and the photo', str_contains( $pt, '<h3>Graphic Design</h3>' ) && str_contains( $pt, '<h3>Industrial Design</h3>' ) && str_contains( $pt, 'Only staff can see this page.' ) && str_contains( $pt, 'alt="A &quot;studio&quot;"' ) && before( $pt, 'pp-preview', '<h1>' ) );
$iv = [ 'kind' => 'industries', 'id' => 30, 'name' => 'Toys', 'url' => 'http://x/pathways/industries/toys/', 'photo' => null, 'crumbs' => [ [ 'Home', 'http://x/' ], [ 'Pathways', 'http://x/pathways/' ], [ 'Industries', 'http://x/pathways/#pw-industries' ] ], 'preview' => false, 'edit' => '',
	'blurb' => 'Play, made.', 'about' => [ 'Toys & games.' ], 'pathways' => [ [ 'Brand', 'http://x/pathways/brand/' ] ], 'orgs' => [ [ 'Acme & Co', 'http://x/employers/' ] ] ];
$ih = ci_pathway_page_html( $iv );
check( 'industry page: its parts, in order', in_order( strpos( $ih, '<h1>Toys</h1>' ), strpos( $ih, 'Play, made.' ), strpos( $ih, 'data-ci-tick data-kind="industries" data-id="30"' ), strpos( $ih, '<h2>About this industry</h2>' ), strpos( $ih, '<h2>Pathways into it</h2>' ), strpos( $ih, '<h2>Who works in it</h2>' ) ) && str_contains( $ih, '<a href="http://x/employers/">Acme &amp; Co</a>' ) );
check( 'industry page: with no organizations, that part is left out', ! str_contains( ci_pathway_page_html( [ 'orgs' => [] ] + $iv ), 'Who works in it' ) );
```

- [ ] **Step 2: Write the failing end-to-end tests** (they need Role Titles linked to Industries, which the shipped data does not have: a test route `POST pp-link` `{ role, industries: [names] }` sets a Role Title's Related industries, and `pp-reset` clears them; add both now)

```js
test('a Pathway page shows what staff wrote, its Role Titles with levels, and the Industries they work in', async ({ page, request }) => {
  const ind = (await state(request)).filter((x) => x.kind === 'industries');
  const withPage = ind.find((x) => x.page), without = ind.find((x) => !x.page);
  await request.post(R + 'pp-link', { data: { role: 'Brand designer', industries: [withPage.name, without.name], level: 'Entry' } });
  await request.post(R + 'pp-link', { data: { role: 'Packaging designer', industries: [withPage.name] } });
  const p = await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { page: 1, summary: 'Shaping how organizations look & sound.', work: 'You give a company its face.\n\nThen you keep it <b>consistent</b>.', skills: 'Typography\n\n  Systems thinking  \n<script>alert(1)</script>' } });
  await page.context().clearCookies();
  const errs = watchErrors(page);
  await page.goto(p.url);
  await expect(page.locator('main .lede')).toHaveText('Shaping how organizations look & sound.');
  await expect(page.locator('meta[name=description]')).toHaveAttribute('content', 'Shaping how organizations look & sound.');
  const part = (h) => page.locator('main section, main .pp-part', { has: page.getByRole('heading', { name: h, level: 2 }) });
  await expect(part('What the work is').locator('p')).toHaveText(['You give a company its face.', 'Then you keep it <b>consistent</b>.']);
  await expect(part('Skills').locator('li')).toHaveText(['Typography', 'Systems thinking', '<script>alert(1)</script>']);
  const roles = part('Role titles').locator('li');
  await expect(roles).toHaveCount(7);
  await expect(roles.filter({ hasText: 'Brand designer' }).locator('.pp-level')).toHaveText('Entry');
  await expect(part('Role titles').locator('h3')).toHaveCount(0); // one major
  const inds = part('Industries').locator('li');
  await expect(inds).toHaveText([withPage, without].sort((a, b) => ind.indexOf(a) - ind.indexOf(b)).map((x) => x.name));
  await expect(part('Industries').getByRole('link', { name: withPage.name })).toHaveAttribute('href', withPage.url);
  await expect(part('Industries').getByRole('link', { name: without.name })).toHaveCount(0);
  await expect(page.getByRole('link', { name: 'All Pathways' })).toHaveAttribute('href', /\/pathways\/$/);
  expect(errs).toEqual([]);
});

test('a Pathway with nothing written and no links shows only its name and Role Titles; one in both majors groups them', async ({ page, request }) => {
  const bare = await set(request, { kind: 'pathways', name: 'Production & print', fields: { page: 1 } });
  await page.context().clearCookies();
  await page.goto(bare.url);
  await expect(page.locator('main h2')).toHaveText(['Role titles']);
  await expect(page.locator('main .lede')).toHaveCount(0);
  const both = await set(request, { kind: 'pathways', name: 'Leadership & independent work', fields: { page: 1 } });
  await page.goto(both.url);
  await expect(page.locator('main h3')).toHaveText(['Industrial Design', 'Graphic Design']);
});

test('an Industry page shows the Pathways into it and only Listed, published organizations in it', async ({ page, request }) => {
  const i = (await state(request)).find((x) => x.kind === 'industries' && x.page);
  await set(request, { kind: 'industries', name: i.name, fields: { page: 1, blurb: 'Where things get made.', about: 'A first paragraph.\n\nA second.' } });
  // organizations: read the org-reset and org-status routes spec 32 uses, and set up four in this Industry or another
  const orgs = await (await request.post(R + 'pp-orgs', { data: { industry: i.name } })).json(); // { shown: [names, sorted], hidden: [names] }
  await page.context().clearCookies();
  await page.goto(i.url);
  await expect(page.locator('main .lede')).toHaveText('Where things get made.');
  const part = (h) => page.locator('main section, main .pp-part', { has: page.getByRole('heading', { name: h, level: 2 }) });
  await expect(part('About this industry').locator('p')).toHaveText(['A first paragraph.', 'A second.']);
  await expect(part('Pathways into it').locator('li')).toHaveText(['Brand & identity']);
  await expect(part('Pathways into it').getByRole('link', { name: 'Brand & identity' })).toHaveAttribute('href', /\/pathways\/brand-identity\/$/);
  await expect(part('Who works in it').locator('li')).toHaveText(orgs.shown);
  await expect(part('Who works in it').locator('a').first()).toHaveAttribute('href', /\/(employers|community)\/$/);
  for (const n of orgs.hidden) await expect(page.locator('main')).not.toContainText(n);
  await request.post(R + 'pp-orgs', { data: { industry: i.name, clear: 1 } });
  await page.goto(i.url);
  await expect(page.getByRole('heading', { name: 'Who works in it' })).toHaveCount(0);
});

test('the pages meet WCAG 2 AA in both themes and fit a phone', async ({ page, request }) => {
  const AXE = require('fs').readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
  const urls = [(await row(request, 'pathways', 'Brand & identity')).url, (await state(request)).find((x) => x.kind === 'industries' && x.page).url];
  for (const theme of ['light', 'dark']) {
    await page.addInitScript((t) => { try { localStorage.setItem('ci-theme', JSON.stringify(t)); } catch (e) { /* no storage */ } }, theme);
    for (const u of urls) {
      await page.goto(u);
      await page.waitForTimeout(800);
      await page.addScriptTag({ content: AXE });
      const v = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations.map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ')).join('; ')));
      expect(v, theme + ' ' + u + '\n' + v.join('\n')).toEqual([]);
    }
  }
  await page.setViewportSize({ width: 375, height: 800 });
  for (const u of urls) {
    await page.goto(u);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), u).toBe(true);
  }
});
```

`pp-orgs` (add with the other routes): for `{ industry }` it makes four published-or-not Partner Organizations with fixed names: "PP Shown A" and "PP Shown B" (published, Listed, in the Industry), "PP Not listed" (published, in the Industry, not Listed), "PP Draft" (draft, Listed, in the Industry), "PP Elsewhere" (published, Listed, in a different Industry); returns `{ shown: ['PP Shown A', 'PP Shown B'], hidden: ['PP Not listed', 'PP Draft', 'PP Elsewhere'] }`. With `clear` it deletes them. `pp-reset` deletes them too.

- [ ] **Step 3: Run to verify they fail**

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js`
Expected: `cic_pp_links not found`; the four new tests fail (the page has only its heading).

- [ ] **Step 4: Implement** the data, the HTML and the styles. Layout: the site's `wrap` and type scale; text column at the content width; `pp-links` as the pill list the Pathways page uses for Industries (`.pw-ind li`); role lists as the Pathways page's (`.pw-g li`). Each `<h2>` and its content sit in `<section class="pp-part">`.

- [ ] **Step 5: Run to verify they pass**

Run: `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js tests/e2e/specs/32-partner-orgs.spec.js`
Expected: all pass (15 in spec 39).

- [ ] **Step 6: Commit**

```bash
git add careers-industry-core careers-industry dev/checks.php tests/e2e
git commit -m "feat(pathways): what a Pathway page and an Industry page show"
```

---

### Task 4: "I'm interested" on the page

**Files:**
- Modify: `careers-industry/inc/setup.php` (load `interests.js` on these requests too), `careers-industry/assets/js/site.js`, `careers-industry/assets/css/site.css`
- Test: `tests/e2e/specs/39-pathway-pages.spec.js`

**Interfaces:**
- Consumes: the `data-ci-tick` placeholder (Task 3); `CI.me.careerInterests`, `ACCT.visible`, `signinHref()`; `window.CI_INTERESTS.sender()` (step 2).
- Produces, in `site.js`, run once the page is ready on any page that has a `[data-ci-tick]`:
  - a student who can edit (`ME.careerInterests`): the placeholder becomes `<label class="pw-lab"><input type="checkbox" class="pw-tick"> <span>I’m interested</span></label>`, checked from their list; a change sends that one change; a failure unticks it again and toasts "That didn’t save." with the error;
  - signed out, accounts live: `<a class="link" href="…sign-in, back to this page…">Sign in to save your interests</a>`;
  - anyone else: the placeholder is removed.
  - `interests.js` is loaded when `cic_pp_requested()['id']` is set, as well as where step 2 loads it.

- [ ] **Step 1: Write the failing tests**

```js
test('a student ticks "I\'m interested" on a Pathway page and on an Industry page; it is the same list as everywhere', async ({ page, request }) => {
  await request.post(R + 'ci-reset');
  const p = await row(request, 'pathways', 'Brand & identity');
  const i = (await state(request)).find((x) => x.kind === 'industries' && x.page);
  await login(page, 'student');
  const errs = watchErrors(page);
  await page.goto(p.url);
  const box = page.getByRole('checkbox', { name: 'I’m interested' });
  await expect(box).not.toBeChecked();
  await box.check();
  await expect.poll(async () => (await (await request.get(R + 'ci-person?who=student')).json()).shown.pathways).toEqual(['Brand & identity']);
  await page.goto(i.url);
  await page.getByRole('checkbox', { name: 'I’m interested' }).check();
  await expect.poll(async () => (await (await request.get(R + 'ci-person?who=student')).json()).shown.industries).toEqual([i.name]);
  await page.goto('/pathways/');
  await expect(page.getByRole('checkbox', { name: 'Brand & identity', exact: true })).toBeChecked(); // ticked there too
  await page.goto(p.url);
  await expect(page.getByRole('checkbox', { name: 'I’m interested' })).toBeChecked();
  await page.getByRole('checkbox', { name: 'I’m interested' }).uncheck();
  await expect.poll(async () => (await (await request.get(R + 'ci-person?who=student')).json()).shown.pathways).toEqual([]);
  await expect(page.locator('.pp-tick')).not.toContainText(/staff|faculty|partner|Industry Relations/i);
  expect(errs).toEqual([]);
});

test('a tick that fails to save is put back', async ({ page, request }) => {
  await login(page, 'student');
  await page.goto((await row(request, 'pathways', 'Brand & identity')).url);
  await page.route('**/ci/v1/me/career-interests', (r) => r.fulfill({ status: 500, contentType: 'application/json', body: '{"message":"Try again."}' }));
  const box = page.getByRole('checkbox', { name: 'I’m interested' });
  await box.check();
  await expect(box).not.toBeChecked();
  await expect(page.locator('#toast')).toContainText('Try again.');
});

test('signed out, the page offers the sign-in only once accounts are live; nobody else sees a tick', async ({ page, request }) => {
  const url = (await row(request, 'pathways', 'Brand & identity')).url;
  await page.context().clearCookies();
  await page.goto(url);
  await expect(page.locator('h1')).toBeVisible();
  await expect(page.getByText('Sign in to save your interests')).toHaveCount(0); // the test site's accounts are in preview
  await request.post(R + 'ci-live?on=1');
  await page.goto(url);
  await expect(page.getByRole('link', { name: 'Sign in to save your interests' })).toHaveAttribute('href', /to=.*brand-identity/);
  await request.post(R + 'ci-live?on=0');
  for (const who of ['faculty2', 'employer2', 'alum2', 'admin']) {
    await login(page, who);
    await page.goto(url);
    await expect(page.locator('h1'), who).toBeVisible();
    await expect(page.getByRole('checkbox'), who).toHaveCount(0);
    await expect(page.locator('[data-ci-tick]'), who).toHaveCount(0);
  }
});
```

- [ ] **Step 2: Run to verify they fail**

Run: `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js`
Expected: the three new tests fail (no checkbox).

- [ ] **Step 3: Implement.**

- [ ] **Step 4: Run to verify they pass**

Run: `npm run build`; `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js tests/e2e/specs/38-career-interests.spec.js tests/e2e/specs/17-scripts.spec.js`
Expected: all pass (18 in spec 39).

- [ ] **Step 5: Commit**

```bash
git add careers-industry tests/e2e
git commit -m "feat(pathways): students tick \"I'm interested\" on a Pathway or Industry page"
```

---

### Task 5: Names link to pages

**Files:**
- Modify: `careers-industry/assets/js/sections/pathways.js`, `careers-industry/assets/js/account.js`, `careers-industry/assets/css/site.css`, `tests/e2e/specs/38-career-interests.spec.js` (only where a test finds a tick box by its label's text)
- Test: `tests/e2e/specs/39-pathway-pages.spec.js`

**Interfaces:**
- Consumes: `url` on each entry of `A.SITE.pathwayPick` and `D.ciOptions` (Task 1).
- Produces:
  - **The Pathways page:** a Pathway's name and an Industry's name are links to their pages when they have one.
    - Without tick boxes: the name itself is the link.
    - With tick boxes (a student): every tick box has `aria-label` the name. When there is a page, the box stands alone and the name beside it is the link; when there is not, the label still wraps the name, as in step 2, so the name toggles the box.
  - **"My interests"** in the account: a chip's name is a link when there is a page.
  - **The directory:** on a card and in the opened profile, each shared Pathway and Industry name is a link when there is a page (the card carries `pathwayIds` and `industryIds`, in the same order as the names).
  - The role search on the Pathways page still filters Industries by name.

- [ ] **Step 1: Update step 2's tests** that locate a box through `.pw-g h3 label` text ("quick ticks in a row", "one save that fails among several") to use `input.pw-tick[aria-label="…"]`. Run spec 38: those two fail until the boxes carry `aria-label` (that is the first thing to implement).

- [ ] **Step 2: Write the failing tests**

```js
test('on the Pathways page a name is a link when it has a page, for visitors and for students', async ({ page, request }) => {
  const p = await row(request, 'pathways', 'Brand & identity');
  const i = (await state(request)).find((x) => x.kind === 'industries' && x.page);
  await page.context().clearCookies();
  await page.goto('/pathways/');
  await expect(page.locator('.pw-g h3').getByRole('link', { name: 'Brand & identity' })).toHaveAttribute('href', p.url);
  await expect(page.locator('.pw-g h3', { hasText: 'Advertising & marketing' }).locator('a')).toHaveCount(0);
  await expect(page.locator('.pw-ind').first().getByRole('link', { name: i.name, exact: true }).or(page.locator('.pw-ind').nth(1).getByRole('link', { name: i.name, exact: true })).first()).toHaveAttribute('href', i.url);
  await page.fill('#pw-q', i.name.slice(0, 5).toLowerCase());
  await expect(page.locator('.pw-ind li:visible', { hasText: i.name }).first()).toBeVisible(); // the search still finds it
  await login(page, 'student');
  await page.goto('/pathways/');
  await expect(page.locator('.pw-g h3').getByRole('link', { name: 'Brand & identity' })).toHaveAttribute('href', p.url);
  const box = page.getByRole('checkbox', { name: 'Brand & identity', exact: true });
  await box.check(); // the box still ticks; the name beside it is the link
  await expect(box).toBeChecked();
  await page.getByRole('checkbox', { name: 'Advertising & marketing', exact: true }).check();
  await page.locator('.pw-g h3', { hasText: 'Advertising & marketing' }).locator('span').click(); // no page: the name still toggles
  await expect(page.getByRole('checkbox', { name: 'Advertising & marketing', exact: true })).not.toBeChecked();
});

test('My interests and the directory link names that have a page', async ({ page, request }) => {
  const p = await row(request, 'pathways', 'Brand & identity');
  await request.post(R + 'ci-person', { data: { who: 'student', as: 'student', picks: { pathways: ['Brand & identity', 'Advertising & marketing'], industries: [] }, share: ['profile', 'career_interests'] } });
  await login(page, 'student');
  await page.goto('/account/#profile');
  const chips = page.locator('.ci-chip');
  await expect(chips.getByRole('link', { name: 'Brand & identity' })).toHaveAttribute('href', p.url);
  await expect(chips.filter({ hasText: 'Advertising & marketing' }).locator('a')).toHaveCount(0);
  await login(page, 'faculty2');
  await request.post(R + 'dir-terms?login=faculty2&on=1');
  await page.goto('/account/#students');
  const card = page.locator('#ax-dir .ac-item', { has: page.getByRole('heading', { name: 'Ada Student' }) });
  await expect(card.getByRole('link', { name: 'Brand & identity' })).toHaveAttribute('href', p.url);
  await expect(card).toContainText('Advertising & marketing');
  await expect(card.getByRole('link', { name: 'Advertising & marketing' })).toHaveCount(0);
  await card.getByRole('button', { name: 'Open profile' }).click();
  await expect(page.locator('#ac-modal').getByRole('link', { name: 'Brand & identity' })).toHaveAttribute('href', p.url);
});

test('turning the page off takes the links away everywhere', async ({ page, request }) => {
  await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { page: 0 } });
  await page.context().clearCookies();
  await page.goto('/pathways/');
  await expect(page.locator('.pw-g h3', { hasText: 'Brand & identity' })).toBeVisible();
  await expect(page.locator('.pw-g h3', { hasText: 'Brand & identity' }).locator('a')).toHaveCount(0);
  await login(page, 'student');
  await page.goto('/account/#profile');
  await expect(page.locator('.ci-chip', { hasText: 'Brand & identity' })).toBeVisible();
  await expect(page.locator('.ci-chip a')).toHaveCount(0);
  const i = (await state(request)).find((x) => x.kind === 'industries' && x.page);
  await page.context().clearCookies();
  await page.goto(i.url); // the Industry page listed it as a Pathway into it: now plain text
  await expect(page.locator('main')).toContainText('Brand & identity');
  await expect(page.locator('main').getByRole('link', { name: 'Brand & identity' })).toHaveCount(0);
  await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { page: 1 } });
});
```

- [ ] **Step 3: Run to verify they fail**

Run: `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js tests/e2e/specs/38-career-interests.spec.js`
Expected: the three new tests fail (no links), and the two updated step 2 tests fail (no `aria-label`).

- [ ] **Step 4: Implement.**

- [ ] **Step 5: Run to verify they pass**, with every spec that draws the Pathways page or the account:

Run: `npm run build`; `node tools/site-text.js --check`; `php dev/checks.php`; `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js tests/e2e/specs/38-career-interests.spec.js tests/e2e/specs/37-pathways.spec.js tests/e2e/specs/01-public.spec.js tests/e2e/specs/02-snapshots.spec.js tests/e2e/specs/04-accounts.spec.js tests/e2e/specs/07-accessibility.spec.js tests/e2e/specs/15-convert.spec.js tests/e2e/specs/18-layout.spec.js`
Expected: all pass (21 in spec 39).

- [ ] **Step 6: Commit**

```bash
git add careers-industry tests/e2e
git commit -m "feat(pathways): a Pathway's or Industry's name links to its page wherever it appears"
```

---

### Task 6: The sitemap and the staff conveniences

**Files:**
- Modify: `careers-industry-core/inc/pathway-pages.php`
- Test: `tests/e2e/specs/39-pathway-pages.spec.js`

**Interfaces:**
- Consumes: `cic_pp_has_page()`, `cic_pp_url()`.
- Produces:
  - A sitemap provider named `pathways` (a `WP_Sitemaps_Provider`, registered on `init` with `wp_register_sitemap_provider()`): its one list is every Pathway and Industry that has a page, each with `loc` its address and `lastmod` its modified date. With none, it has no entries and is left out of the index.
  - On the edit screen of a Pathway or Industry, under the title: "Page: <address>" as a link when it has a page; "Preview the page" (a link to the address, which staff can open) when it has an address and the switch is off; nothing before it has an address.
  - On the lists, a row action "View page" or "Preview page" under the same rules.

- [ ] **Step 1: Write the failing tests**

```js
test('the sitemap lists the pages that are on, and only those', async ({ page, request }) => {
  const s = await state(request);
  const on = s.filter((x) => x.url).map((x) => x.url).sort();
  expect(on.length).toBeGreaterThan(2);
  const index = await (await request.get('/wp-sitemap.xml')).text();
  expect(index).toContain('wp-sitemap-pathways-1.xml');
  const xml = await (await request.get('/wp-sitemap-pathways-1.xml')).text();
  const locs = [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => m[1].replace(/&amp;/g, '&')).sort();
  expect(locs).toEqual(on);
  await set(request, { kind: 'pathways', name: 'Production & print', fields: { page: 0 } });
  expect(await (await request.get('/wp-sitemap-pathways-1.xml')).text()).not.toContain('production-print');
  expect(xml).toMatch(/<lastmod>\d{4}-\d\d-\d\d/);
});

test('staff have a link to the page, or to its preview, on the edit screen and the list', async ({ page, request }) => {
  await login(page, 'admin');
  const on = await row(request, 'pathways', 'Brand & identity');
  await page.goto('/wp-admin/post.php?action=edit&post=' + on.id);
  await expect(page.getByRole('link', { name: on.url })).toHaveAttribute('href', on.url);
  const off = await row(request, 'pathways', 'Production & print'); // has an address, switched off above
  await page.goto('/wp-admin/post.php?action=edit&post=' + off.id);
  await page.getByRole('link', { name: 'Preview the page' }).click();
  await expect(page.locator('.pp-preview')).toBeVisible();
  const never = await row(request, 'pathways', 'Illustration & information'); // never had a page
  await page.goto('/wp-admin/post.php?action=edit&post=' + never.id);
  await expect(page.getByRole('link', { name: 'Preview the page' })).toHaveCount(0);
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway');
  await expect(page.locator('#post-' + on.id + ' .row-actions a', { hasText: 'View page' })).toHaveAttribute('href', on.url);
  await expect(page.locator('#post-' + off.id + ' .row-actions a', { hasText: 'Preview page' })).toHaveCount(1);
  await expect(page.locator('#post-' + never.id + ' .row-actions a', { hasText: /page/ })).toHaveCount(0);
});
```

- [ ] **Step 2: Run to verify they fail**

Run: `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js`
Expected: the two new tests fail.

- [ ] **Step 3: Implement.**

- [ ] **Step 4: Run to verify they pass**

Run: `php dev/checks.php`; `vendor/bin/phpcs`; `npm run e2e -- --trace off tests/e2e/specs/39-pathway-pages.spec.js tests/e2e/specs/06-admin.spec.js tests/e2e/specs/08-security.spec.js`
Expected: all pass (23 in spec 39).

- [ ] **Step 5: Commit**

```bash
git add careers-industry-core tests/e2e
git commit -m "feat(pathways): Pathway and Industry pages are in the sitemap while they are shown; staff get links to view or preview them"
```

---

### Task 7: Documentation and the full run

**Files:**
- Modify: `docs/editing.md`, `docs/developing.md`, `careers-industry-core/README.md`, `CONTEXT.md`

- [ ] **Step 1: `docs/editing.md`**, a "Pathway and Industry pages" part under "Pathways, Role Titles and Industries", for staff:
  - what a page is for and that every one starts off;
  - what to write for a Pathway (summary, What the work is, skills one per line, photo as Featured image) and for an Industry (one-line description, longer description, photo);
  - what the page adds by itself, and that a part with nothing in it is left out;
  - **the Industries on a Pathway page and the Pathways on an Industry page come from each Role Title's "Related industries"**, which starts empty: fill it in on the Role Titles for those parts to appear;
  - which organizations appear on an Industry page (Listed, in that Industry) and where an organization's Industries are set;
  - Show its page, Preview the page, and what turning it off does;
  - the page address: set once from the name, not changed by a rename, old addresses redirect; a real page at the same address wins;
  - the "I'm interested" tick.

- [ ] **Step 2: `docs/developing.md`**, a "Pathway and Industry pages" section: the fields and meta; `cic_pp_has_page()` as the one test; the rules and query variables and why the types stay private; `cic_pp_requested()` and what "found" means; the pure functions; where the theme draws it and that `ci_current_view()` is empty there; `url` in `pathwayPick` and `ciOptions`; the tick placeholder and `site.js`; the sitemap provider; the test routes.

- [ ] **Step 3: `careers-industry-core/README.md`**: the Collections table's fields for Pathways and Industries, and a line on the pages. **`CONTEXT.md`**: nothing new is needed if the glossary's "Has a page" still reads right against what was built; correct it if not.

- [ ] **Step 4: Run everything**

Run: `php dev/checks.php && vendor/bin/phpcs && node tools/site-text.js --check && node tools/prune-sections.js --check && python3 tools/patterns.py --check && npm run build`
Expected: all exit 0.

Run: `npm run e2e:stop && npm run e2e:start && npm run e2e -- --trace off`
Expected: the whole suite passes on a fresh site.

- [ ] **Step 5: Commit**

```bash
git add docs careers-industry-core/README.md CONTEXT.md
git commit -m "docs: Pathway and Industry pages"
```

---

## Things to know

- **The pages are thin until Role Titles are linked to Industries.** The shipped data leaves every Role Title's "Related industries" empty, so a Pathway page has no Industries part and an Industry page no Pathways part until staff fill that in (128 Role Titles). The tests link a few themselves.
- **The address is its own field, not WordPress's slug.** The types are private and have no slug box; a "Page address" field in the Details box is plain to staff and lets the plan control collisions and the reserved word.
- **Why not make the post types public.** That is how Events are served, but it would give Pathways and Industries WordPress's own addresses, feeds and REST visibility to manage. Routing through the Pathways page, as Review Events route through the Reviews page, keeps them private and puts the has-a-page test in one place.
- **The tick is filled in by the page's script**, not printed by the server, so the server's HTML is the same for every viewer and safe to cache. Only the staff preview differs, and a preview is never a public address.
- **`/pathways/industries/`** alone goes to the Industries part of the Pathways page; there is no page listing all Industries.
- **Step 2's tick boxes change shape slightly** for a name that has a page: the box stands beside a linked name, where it used to be wrapped by it. Two step 2 tests are updated for that in Task 5.

## Spec coverage

| Spec point | Task |
|---|---|
| 12. The fourth place to tick: each page | 4 |
| 24. Directory names link to pages | 5 |
| 34. Show its page; off, a name and a tick box; on, names link | 1, 5 |
| 35. Staff preview; everyone else "not found" | 2 |
| 36. Pages are public | 2 |
| 37. What staff write for a Pathway | 1, 3 |
| 38. What a Pathway page adds | 3, 4 |
| 39. A part with nothing in it is left out | 3 |
| 40. What staff write for an Industry | 1, 3 |
| 41. What an Industry page adds | 3, 4 |
| 42. Empty parts left out, organizations included | 3 |
| 43. Addresses | 1, 2 |
| 44. Staff edit the address; a rename doesn't; old addresses redirect | 1, 2 |
| 45. `industries` reserved; a real page wins | 1, 2 |
| 46. `/industries/` alone | 2 |
| 47. Drawn on the server; in the sitemap only while shown | 2, 3, 6 |
