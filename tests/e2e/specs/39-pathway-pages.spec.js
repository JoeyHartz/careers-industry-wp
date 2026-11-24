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
