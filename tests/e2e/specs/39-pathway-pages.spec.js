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
