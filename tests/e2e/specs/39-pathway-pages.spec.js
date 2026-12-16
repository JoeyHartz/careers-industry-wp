// Pathway and Industry pages (step 3 of docs/superpowers/specs/2026-11-23-pathways-career-interests-design.md): each
// Pathway and Industry can have its own public page, shown once staff turn it on, at its own address.
const { test, expect } = require('@playwright/test');
const { login, watchErrors, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';

/** Every Pathway and Industry: { id, kind, name, status, page, slug, old, url }. */
const state = async (request) => (await request.get(R + 'pp-state')).json();
const row = async (request, kind, name) => (await state(request)).find((x) => x.kind === kind && x.name === name);
/** Save one the way its edit screen does: { kind, name, fields?, title?, status? }. Answers its row. */
const set = async (request, data) => {
  const r = await request.post(R + 'pp-set', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
};
const firstIndustry = async (request) => (await state(request)).find((x) => x.kind === 'industries');

test.beforeAll(async ({ request }) => {
  await request.post(R + 'pp-reset');
});
// leave no page on, nothing the tests wrote, and the fixture students with nothing ticked
test.afterAll(async ({ request }) => {
  await request.post(R + 'pp-reset');
  await request.post(R + 'ci-reset');
});

/* ---------- The switch, the address and the fields ---------- */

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
  await expect(page.locator('#cic-summary')).toHaveValue('Shaping how organizations look and sound.');
  const i = await firstIndustry(request);
  await page.goto('/wp-admin/post.php?action=edit&post=' + i.id);
  for (const [id, label] of [['cic-page', 'Show its page'], ['cic-slug', 'Page address'], ['cic-blurb', 'One-line description'], ['cic-about', 'Longer description']]) await expect(page.locator('label[for="' + id + '"]')).toHaveText(label);
});

test('an Industry\'s address is under /industries/, and renaming changes no address', async ({ request }) => {
  const name = (await firstIndustry(request)).name;
  const i = await set(request, { kind: 'industries', name, fields: { page: 1 } });
  expect(new URL(i.url).pathname).toMatch(/^\/pathways\/industries\/[a-z0-9-]+\/$/);
  const renamed = await set(request, { kind: 'industries', name, title: name + ' and more' });
  expect(renamed.name).toBe(name + ' and more');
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
  // accents, capitals and symbols are cleaned; a page that is off keeps an address it was given
  const d = await set(request, { kind: 'pathways', name: 'Editorial & publishing', fields: { page: 0, slug: ' Éditorial  Café! ' } });
  expect([d.page, d.slug, d.url]).toEqual([false, 'editorial-cafe', '']);
  // an Industry may be called what a Pathway is: they live at different addresses
  const name = (await firstIndustry(request)).name;
  expect((await set(request, { kind: 'industries', name, fields: { page: 1, slug: 'brand-identity' } })).slug).toBe('brand-identity');
});

test('has a page needs the switch and a published entry; what a picker is given carries the address', async ({ page, request }) => {
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const p = await row(request, 'pathways', 'Brand & identity');
  const pick = async () => {
    await page.goto('/pathways/');
    return page.evaluate((id) => { const x = window.CI.site.pathwayPick.pathways.find((y) => y.id === id); return x ? x.url : 'gone'; }, p.id);
  };
  expect(await pick()).toBe(p.url);
  await page.request.post('/wp-json/wp/v2/ci_pathway/' + p.id, { headers: { 'X-WP-Nonce': nonce }, data: { status: 'draft' } });
  expect((await row(request, 'pathways', 'Brand & identity')).url).toBe('');
  expect(await pick()).toBe('gone'); // a draft isn't offered at all
  await page.request.post('/wp-json/wp/v2/ci_pathway/' + p.id, { headers: { 'X-WP-Nonce': nonce }, data: { status: 'publish' } });
  expect(await pick()).toBe(p.url);
  await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { page: 0 } });
  expect(await pick()).toBe('');
  expect((await row(request, 'pathways', 'Brand & identity')).slug).toBe('brand-identity'); // kept for when it is shown again
  await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { page: 1 } });
  expect(await pick()).toBe(p.url);
});

test('the lists say which have a page', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway&s=Brand');
  const p = await row(request, 'pathways', 'Brand & identity');
  await expect(page.locator('#post-' + p.id + ' td.column-cic_page a')).toHaveAttribute('href', p.url);
  await expect(page.locator('#post-' + p.id + ' td.column-cic_page a')).toHaveText('On');
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway&s=Advertising');
  await expect(page.locator('td.column-cic_page').first()).toHaveText('—');
});

/* ---------- Serving the addresses ---------- */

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
  await page.goto(p.url.replace(/\/$/, '')); // with or without the last slash
  await expect(page.locator('h1')).toHaveText('Brand & identity');
});

test('a page that is off is not found for visitors, students, faculty and partners; staff get a preview', async ({ page, request }) => {
  const off = await set(request, { kind: 'pathways', name: 'Editorial & publishing', fields: { page: 0, slug: 'editorial' } });
  expect([off.slug, off.url]).toEqual(['editorial', '']);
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
    await expect(page.locator('main'), who).not.toContainText('Editorial');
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
  expect(i.slug).toBe('brand-identity'); // the same word as a Pathway's address, at its own address
  await page.context().clearCookies();
  await page.goto(i.url);
  await expect(page.locator('h1')).toHaveText(i.name);
  await expect(page.locator('.crumbs')).toContainText('Industries');
  await expect(page).toHaveTitle(new RegExp('^' + i.name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')));
  await page.goto('/pathways/brand-identity/');
  await expect(page.locator('h1')).toHaveText('Brand & identity'); // the Pathway, not the Industry
  expect((await page.goto('/pathways/industries/never-existed/')).status()).toBe(404);
  await page.goto('/pathways/industries/');
  await expect(page).toHaveURL(/\/pathways\/#pw-industries$/);
  await expect(page.locator('#pw-industries')).toBeInViewport();
});

test('a real page at the same address wins', async ({ page, request }) => {
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const parent = (await (await page.request.get('/wp-json/wp/v2/pages?slug=pathways', { headers: { 'X-WP-Nonce': nonce } })).json())[0].id;
  const made = await (await page.request.post('/wp-json/wp/v2/pages', { headers: { 'X-WP-Nonce': nonce }, data: { title: 'A real page here', slug: 'brand-identity', parent, status: 'publish', content: '<!-- wp:paragraph --><p>The real page.</p><!-- /wp:paragraph -->' } })).json();
  expect(made.id, JSON.stringify(made).slice(0, 300)).toBeTruthy();
  await page.context().clearCookies();
  await page.goto('/pathways/brand-identity/');
  await expect(page.locator('main')).toContainText('The real page.');
  await login(page, 'admin');
  await page.request.delete('/wp-json/wp/v2/pages/' + made.id + '?force=true', { headers: { 'X-WP-Nonce': await restNonce(page) } });
  await page.context().clearCookies();
  await page.goto('/pathways/brand-identity/');
  await expect(page.locator('h1')).toHaveText('Brand & identity');
});

/* ---------- What the pages show ---------- */

const part = (page, h) => page.locator('main section.pp-part', { has: page.getByRole('heading', { name: h, level: 2 }) });

test('a Pathway page shows what staff wrote, its Role Titles with levels, and the Industries they work in', async ({ page, request }) => {
  const ind = (await state(request)).filter((x) => x.kind === 'industries');
  const withPage = ind.find((x) => x.page), without = ind.find((x) => !x.page);
  await request.post(R + 'pp-link', { data: { role: 'Brand designer', industries: [without.name, withPage.name], level: 'Entry' } });
  await request.post(R + 'pp-link', { data: { role: 'Brand strategist', industries: [withPage.name] } });
  const p = await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { page: 1, summary: 'Shaping how organizations look & sound.', work: 'You give a company its face.\nIt is seen everywhere.\n\n\nThen you keep it consistent & <clear>.', skills: 'Typography\n\n  Systems thinking  \nA <b>bold</b> one\n   ' } });
  await page.context().clearCookies();
  const errs = watchErrors(page);
  await page.goto(p.url);
  await expect(page.locator('main .lede')).toHaveText('Shaping how organizations look & sound.');
  await expect(page.locator('meta[name=description]')).toHaveAttribute('content', 'Shaping how organizations look & sound.');
  // plain text: blank lines make paragraphs, and markup typed in is taken out when it is saved, never run
  await expect(part(page, 'What the work is').locator('p')).toHaveText(['You give a company its face. It is seen everywhere.', 'Then you keep it consistent & .']);
  await expect(part(page, 'Skills').locator('li')).toHaveText(['Typography', 'Systems thinking', 'A bold one']);
  expect(await part(page, 'Skills').innerHTML()).not.toContain('<b>');
  const roles = part(page, 'Role titles').locator('li');
  await expect(roles).toHaveCount(7);
  await expect(roles.filter({ hasText: 'Brand designer' }).locator('.pp-level')).toHaveText('Entry');
  await expect(roles.filter({ hasText: 'Brand strategist' }).locator('.pp-level')).toHaveCount(0);
  await expect(part(page, 'Role titles').locator('h3')).toHaveCount(0); // one major
  await expect(part(page, 'Industries').locator('li')).toHaveText([withPage, without].sort((a, b) => ind.indexOf(a) - ind.indexOf(b)).map((x) => x.name)); // in the Pathways page's order
  await expect(part(page, 'Industries').getByRole('link', { name: withPage.name, exact: true })).toHaveAttribute('href', withPage.url);
  await expect(part(page, 'Industries').getByRole('link', { name: without.name, exact: true })).toHaveCount(0);
  await expect(page.locator('main').getByRole('link', { name: 'All Pathways' })).toHaveAttribute('href', /\/pathways\/$/);
  await expect(page.locator('main')).not.toContainText(/job|hiring/i);
  expect(errs).toEqual([]);
});

test('a Pathway with nothing written and no links shows only its name and Role Titles; one in both majors groups them', async ({ page, request }) => {
  const bare = await set(request, { kind: 'pathways', name: 'Production & print', fields: { page: 1 } });
  await page.context().clearCookies();
  await page.goto(bare.url);
  await expect(page.locator('main h2')).toHaveText(['Role titles']);
  await expect(page.locator('main .lede')).toHaveCount(0);
  await expect(page.locator('main img')).toHaveCount(0);
  await expect(page.locator('meta[name=description]')).not.toHaveAttribute('content', ''); // the site's own, not an empty one
  const both = await set(request, { kind: 'pathways', name: 'Leadership & independent work', fields: { page: 1 } });
  await page.goto(both.url);
  await expect(page.locator('main h3')).toHaveText(['Industrial Design', 'Graphic Design']);
});

test('an Industry page shows the Pathways into it and only Listed, published organizations in it', async ({ page, request }) => {
  const i = (await state(request)).find((x) => x.kind === 'industries' && x.page);
  await set(request, { kind: 'industries', name: i.name, fields: { page: 1, blurb: 'Where things get made.', about: 'A first paragraph.\n\nA second.' } });
  const orgs = await (await request.post(R + 'pp-orgs', { data: { industry: i.name } })).json();
  expect(orgs.shown).toEqual(['PP Shown A', 'PP Shown B']);
  await page.context().clearCookies();
  await page.goto(i.url);
  await expect(page.locator('main .lede')).toHaveText('Where things get made.');
  await expect(page.locator('meta[name=description]')).toHaveAttribute('content', 'Where things get made.');
  await expect(part(page, 'About this industry').locator('p')).toHaveText(['A first paragraph.', 'A second.']);
  await expect(part(page, 'Pathways into it').locator('li')).toHaveText(['Brand & identity']);
  await expect(part(page, 'Pathways into it').getByRole('link', { name: 'Brand & identity' })).toHaveAttribute('href', /\/pathways\/brand-identity\/$/);
  await expect(part(page, 'Who works in it').locator('li')).toHaveText(orgs.shown);
  await expect(part(page, 'Who works in it').locator('a').first()).toHaveAttribute('href', /\/employers\/$/);
  for (const n of orgs.hidden) await expect(page.locator('main'), n).not.toContainText(n);
  await request.post(R + 'pp-orgs', { data: { industry: i.name, clear: 1 } });
  await page.goto(i.url);
  await expect(page.getByRole('heading', { name: 'Who works in it' })).toHaveCount(0);
  await expect(part(page, 'Pathways into it')).toHaveCount(1);
});

test('the pages meet WCAG 2 AA in both themes and fit a phone', async ({ page, request }) => {
  const AXE = require('fs').readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
  const urls = [(await row(request, 'pathways', 'Brand & identity')).url, (await state(request)).find((x) => x.kind === 'industries' && x.page).url];
  await page.context().clearCookies();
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

/* ---------- "I'm interested" on the page ---------- */

const ticked = async (request) => (await (await request.get(R + 'ci-person?who=student')).json()).shown;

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
  await expect.poll(async () => (await ticked(request)).pathways).toEqual(['Brand & identity']);
  await page.goto(i.url);
  await page.getByRole('checkbox', { name: 'I’m interested' }).check();
  await expect.poll(async () => (await ticked(request)).industries).toEqual([i.name]);
  await page.goto('/pathways/');
  await expect(page.locator('#pw-pick')).toHaveText('1 Pathway and 1 Industry selected.'); // ticked there too
  await page.goto(p.url);
  await expect(page.getByRole('checkbox', { name: 'I’m interested' })).toBeChecked();
  await page.getByRole('checkbox', { name: 'I’m interested' }).uncheck();
  await expect.poll(async () => (await ticked(request)).pathways).toEqual([]);
  expect((await ticked(request)).industries).toEqual([i.name]); // one change, not the whole list
  await expect(page.locator('.pp-tick')).not.toContainText(/staff|faculty|partner|Industry Relations/i);
  expect(errs).toEqual([]);
});

test('a tick that fails to save is put back', async ({ page, request }) => {
  await login(page, 'student');
  await page.goto((await row(request, 'pathways', 'Brand & identity')).url);
  await page.route('**/ci/v1/me/career-interests', (r) => r.fulfill({ status: 500, contentType: 'application/json', body: '{"message":"Try again."}' }));
  const box = page.getByRole('checkbox', { name: 'I’m interested' });
  await box.click(); // not check(): the refused save can untick the box before check() looks
  await expect(box).not.toBeChecked();
  await expect(page.locator('#toast')).toContainText('Try again.');
});

test('signed out, the page offers the sign-in only once accounts are live; nobody else sees a tick', async ({ page, request }) => {
  const url = (await row(request, 'pathways', 'Brand & identity')).url;
  await page.context().clearCookies();
  await page.goto(url);
  await expect(page.locator('h1')).toBeVisible();
  await expect(page.locator('[data-ci-tick]')).toHaveCount(0); // the test site's accounts are in preview: nothing is offered
  await request.post(R + 'ci-live?on=1');
  try {
    await page.goto(url);
    await expect(page.getByRole('link', { name: 'Sign in to save your interests' })).toHaveAttribute('href', /to=.*brand-identity/);
  } finally {
    await request.post(R + 'ci-live?on=0'); // back in preview, even when the check fails
  }
  for (const who of ['faculty2', 'employer2', 'alum2', 'admin']) {
    await login(page, who);
    await page.goto(url);
    await expect(page.locator('h1'), who).toBeVisible();
    await expect(page.locator('main').getByRole('checkbox'), who).toHaveCount(0);
    await expect(page.locator('[data-ci-tick]'), who).toHaveCount(0);
    await expect(page.getByText('Sign in to save your interests'), who).toHaveCount(0);
  }
});

/* ---------- Names link to pages ---------- */

test('on the Pathways page a name is a link when it has a page, for visitors and for students', async ({ page, request }) => {
  const p = await row(request, 'pathways', 'Brand & identity');
  const i = (await state(request)).find((x) => x.kind === 'industries' && x.page);
  await page.context().clearCookies();
  await page.goto('/pathways/');
  await expect(page.locator('.pw-g h3').getByRole('link', { name: 'Brand & identity', exact: true })).toHaveAttribute('href', p.url);
  await expect(page.locator('.pw-g h3', { hasText: 'Advertising & marketing' }).locator('a')).toHaveCount(0);
  await expect(page.locator('.pw-ind').getByRole('link', { name: i.name, exact: true }).first()).toHaveAttribute('href', i.url);
  await page.fill('#pw-q', i.name.slice(0, 6).toLowerCase());
  await expect(page.locator('.pw-ind li:visible', { hasText: i.name }).first()).toBeVisible(); // the search still finds it
  await login(page, 'student');
  await request.post(R + 'ci-reset');
  await page.goto('/pathways/');
  await expect(page.locator('.pw-g h3').getByRole('link', { name: 'Brand & identity', exact: true })).toHaveAttribute('href', p.url);
  const box = page.getByRole('checkbox', { name: 'Brand & identity', exact: true });
  await box.check(); // the box still ticks; the name beside it is the link
  await expect(box).toBeChecked();
  await expect.poll(async () => (await ticked(request)).pathways).toEqual(['Brand & identity']);
  const plain = page.getByRole('checkbox', { name: 'Advertising & marketing', exact: true });
  await plain.check();
  await page.locator('.pw-g h3', { hasText: 'Advertising & marketing' }).locator('span').click(); // no page: the name still toggles
  await expect(plain).not.toBeChecked();
  await expect(page.locator('.pw-ind').getByRole('checkbox', { name: i.name, exact: true }).first()).toBeVisible(); // an Industry with a page keeps its box
});

test('My interests and the directory link names that have a page', async ({ page, request }) => {
  const p = await row(request, 'pathways', 'Brand & identity');
  await request.post(R + 'ci-person', { data: { who: 'student', as: 'student', picks: { pathways: ['Brand & identity', 'Advertising & marketing'], industries: [] }, share: ['profile', 'career_interests'] } });
  await login(page, 'student');
  await page.goto('/account/#profile');
  const chips = page.locator('.ci-chip');
  await expect(chips).toHaveCount(2);
  await expect(chips.getByRole('link', { name: 'Brand & identity' })).toHaveAttribute('href', p.url);
  await expect(chips.filter({ hasText: 'Advertising & marketing' }).locator('a')).toHaveCount(0);
  await request.post(R + 'dir-terms?login=faculty2&on=1'); // before signing in: login() lands on /account/, and going to #students from there doesn't reload it
  await login(page, 'faculty2');
  await page.goto('/account/#students');
  const card = page.locator('#ax-dir .ac-item', { has: page.getByRole('heading', { name: 'Ada Student' }) });
  await expect(card.getByRole('link', { name: 'Brand & identity' })).toHaveAttribute('href', p.url);
  await expect(card).toContainText('Advertising & marketing');
  await expect(card.getByRole('link', { name: 'Advertising & marketing' })).toHaveCount(0);
  await card.getByRole('button', { name: 'Open profile' }).click();
  await expect(page.locator('#ac-modal').getByRole('link', { name: 'Brand & identity' })).toHaveAttribute('href', p.url);
  await expect(page.locator('#ac-modal')).toContainText('Advertising & marketing');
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
  await expect(part(page, 'Pathways into it')).toContainText('Brand & identity');
  await expect(part(page, 'Pathways into it').locator('a')).toHaveCount(0);
  await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { page: 1 } });
});

/* ---------- The sitemap, and staff's links ---------- */

test('the sitemap lists the pages that are on, and only those', async ({ request }) => {
  await set(request, { kind: 'pathways', name: 'Production & print', fields: { page: 1 } });
  const on = (await state(request)).filter((x) => x.url).map((x) => x.url).sort();
  expect(on.length).toBeGreaterThan(2);
  const index = await (await request.get('/wp-sitemap.xml')).text();
  expect(index).toContain('wp-sitemap-pathways-1.xml');
  const xml = await (await request.get('/wp-sitemap-pathways-1.xml')).text();
  const locs = [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => m[1].replace(/&amp;/g, '&')).sort();
  expect(locs).toEqual(on);
  expect(xml).toMatch(/<lastmod>\d{4}-\d\d-\d\d/);
  await set(request, { kind: 'pathways', name: 'Production & print', fields: { page: 0 } });
  const after = await (await request.get('/wp-sitemap-pathways-1.xml')).text();
  expect(after).not.toContain('production-print');
  expect(after).toContain('brand-identity');
});

test('staff have a link to the page, or to its preview, on the edit screen and the list', async ({ page, request }) => {
  await login(page, 'admin');
  const on = await row(request, 'pathways', 'Brand & identity');
  await page.goto('/wp-admin/post.php?action=edit&post=' + on.id);
  await expect(page.getByRole('link', { name: on.url })).toHaveAttribute('href', on.url);
  const off = await row(request, 'pathways', 'Production & print'); // has an address, switched off above
  expect([off.page, off.slug]).toEqual([false, 'production-print']);
  await page.goto('/wp-admin/post.php?action=edit&post=' + off.id);
  await page.getByRole('link', { name: 'Preview the page' }).click();
  await expect(page.locator('h1')).toHaveText('Production & print');
  await expect(page.locator('.pp-preview')).toBeVisible();
  const never = await row(request, 'pathways', 'Illustration & information'); // never had a page
  await page.goto('/wp-admin/post.php?action=edit&post=' + never.id);
  await expect(page.locator('#titlediv')).toBeVisible();
  await expect(page.getByRole('link', { name: 'Preview the page' })).toHaveCount(0);
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway&orderby=title&order=asc'); // the list itself (with only the post type it opens Site Content › Pathways)
  await expect(page.locator('#post-' + on.id + ' .row-actions a', { hasText: 'View page' })).toHaveAttribute('href', on.url);
  await expect(page.locator('#post-' + off.id + ' .row-actions a', { hasText: 'Preview page' })).toHaveCount(1);
  await expect(page.locator('#post-' + never.id + ' .row-actions a', { hasText: /page/i })).toHaveCount(0);
});

/* ---------- From the final review ---------- */

test('the "not found" for a page that is off gives nothing away: it is the same page as for an address nobody has', async ({ page, request }) => {
  const off = await row(request, 'pathways', 'Production & print');
  expect([off.page, off.slug]).toEqual([false, 'production-print']);
  await page.context().clearCookies();
  const shape = async (path) => {
    const r = await page.goto(path);
    return {
      status: r.status(),
      title: await page.title(),
      scripts: await page.evaluate(() => [...document.querySelectorAll('script[src]')].map((s) => s.src.replace(/\?.*$/, '')).sort()),
      head: await page.evaluate(() => [...document.head.querySelectorAll('link[rel=canonical], link[rel=shortlink], meta[name=description], meta[name=robots]')].map((e) => e.outerHTML).sort()),
      cache: r.headers()['cache-control'] || '',
    };
  };
  expect(await shape('/pathways/production-print/')).toEqual(await shape('/pathways/never-existed-at-all/'));
  // and its old addresses don't redirect to it while it is off
  await set(request, { kind: 'pathways', name: 'Production & print', fields: { page: 0, slug: 'print-production' } });
  expect((await page.request.get('/pathways/production-print/', { maxRedirects: 0 })).status()).toBe(404);
  await set(request, { kind: 'pathways', name: 'Production & print', fields: { page: 0, slug: 'production-print' } });
});

test('only people who can edit that entry get the preview: a Contributor does not', async ({ page }) => {
  await login(page, 'contributor');
  expect((await page.goto('/pathways/production-print/')).status()).toBe(404);
  await expect(page.locator('.pp-preview')).toHaveCount(0);
  await login(page, 'editor');
  expect((await page.goto('/pathways/production-print/')).status()).toBe(200);
  await expect(page.locator('.pp-preview')).toBeVisible();
});

test('the address variables mean nothing anywhere but under the Pathways page', async ({ page }) => {
  await page.context().clearCookies();
  const errs = watchErrors(page);
  for (const q of ['?ci_pw=brand-identity', '?ci_pw=never-existed', '?ci_ind=brand-identity', '?ci_pw[]=x&ci_ind[]=y']) {
    const r = await page.goto('/jobs/' + q);
    expect(r.status(), q).toBe(200); // the Jobs page, whatever is tacked on
    await expect(page.locator('main.pp'), q).toHaveCount(0);
    await expect(page.locator('h1').first(), q).not.toHaveText('Brand & identity');
  }
  const home = await page.goto('/?ci_pw=brand-identity');
  expect(home.status()).toBe(200);
  await expect(page.locator('main.pp')).toHaveCount(0);
  // on the Pathways page itself a tacked-on variable is not an address either: its own address is the only way in
  await page.goto('/pathways/?ci_pw=brand-identity');
  await expect(page.locator('.pw').first()).toBeVisible();
  await expect(page.locator('main.pp')).toHaveCount(0);
  await page.goto('/pathways/brand-identity/');
  await expect(page.locator('main.pp h1')).toHaveText('Brand & identity');
  expect(errs).toEqual([]);
});

test('turning a page on or off marks the Pathways page\'s saved snapshot out of date; other edits do not', async ({ request }) => {
  const SNAP = R + 'snap-fake';
  const views = 'pathways';
  try {
    expect(await (await request.post(SNAP, { params: { views } })).json()).toEqual({ pathways: 'fresh' });
    await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { summary: 'A new summary.' } }); // no link changes
    expect(await (await request.get(SNAP, { params: { views } })).json()).toEqual({ pathways: 'fresh' });
    await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { page: 0 } }); // the snapshot's link now goes nowhere
    expect(await (await request.get(SNAP, { params: { views } })).json()).toEqual({ pathways: 'stale' });
    await request.post(SNAP, { params: { views } });
    await set(request, { kind: 'pathways', name: 'Brand & identity', fields: { page: 1 } });
    expect(await (await request.get(SNAP, { params: { views } })).json()).toEqual({ pathways: 'stale' });
    await request.post(SNAP, { params: { views } });
    await set(request, { kind: 'pathways', name: 'Brand & identity', status: 'draft' });
    expect(await (await request.get(SNAP, { params: { views } })).json()).toEqual({ pathways: 'stale' });
  } finally {
    await set(request, { kind: 'pathways', name: 'Brand & identity', status: 'publish', fields: { page: 1 } });
    await request.post(SNAP, { params: { views, restore: 1 } });
  }
});

test('when the Pathways page moves, the pages move with it and every link follows at once', async ({ page, request }) => {
  await login(page, 'admin');
  const h = { 'X-WP-Nonce': await restNonce(page) };
  const pw = (await (await page.request.get('/wp-json/wp/v2/pages?slug=pathways', { headers: h })).json())[0];
  try {
    await page.goto('/pathways/'); // the site's data is cached with the old addresses
    expect((await page.request.post('/wp-json/wp/v2/pages/' + pw.id, { headers: h, data: { slug: 'career-paths' } })).ok()).toBeTruthy();
    const p = await row(request, 'pathways', 'Brand & identity');
    expect(new URL(p.url).pathname).toBe('/career-paths/brand-identity/');
    await page.context().clearCookies();
    await page.goto('/career-paths/');
    await expect(page.locator('.pw-g h3').getByRole('link', { name: 'Brand & identity', exact: true })).toHaveAttribute('href', p.url);
    await page.goto(p.url);
    await expect(page.locator('main.pp h1')).toHaveText('Brand & identity');
  } finally {
    await login(page, 'admin');
    await page.request.post('/wp-json/wp/v2/pages/' + pw.id, { headers: { 'X-WP-Nonce': await restNonce(page) }, data: { slug: 'pathways' } });
    await page.goto('/pathways/brand-identity/');
    await expect(page.locator('main.pp h1')).toHaveText('Brand & identity');
  }
});
