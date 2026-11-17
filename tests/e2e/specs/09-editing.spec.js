// Editing: header, footer and message wording; wording one page owns and others show; the page intro and search
// snippet; finding wording in the block editor.
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { login } = require('../helpers');

const FIELDS = JSON.parse(fs.readFileSync(path.join(__dirname, '../../../careers-industry/inc/site-text.json'), 'utf8')).fields;
const def = (k) => FIELDS.find((f) => f.k === k).d;

async function admin(page) {
  await login(page, 'admin');
  await page.goto('/wp-admin/');
  return { 'X-WP-Nonce': (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
}
const pageId = async (request, view) => (await (await request.get('/wp-json/ci-e2e/v1/page/' + view)).json()).id;
// a block comment's attributes, escaped the way WordPress writes them
const attrs = (o) => JSON.stringify(o).replace(/--/g, '\\u002d\\u002d').replace(/</g, '\\u003c').replace(/>/g, '\\u003e').replace(/&/g, '\\u0026');
/** Set a section's edited wording (t) on a page, through the REST API as the editor does. Returns the old content. */
async function setWording(page, h, id, section, t) {
  const p = await (await page.request.get('/wp-json/wp/v2/pages/' + id + '?context=edit', { headers: h })).json();
  const old = p.content.raw;
  // each section block, one at a time (several can share a line)
  const m = [...old.matchAll(/<!-- wp:ci\/section (\{.*?\}) \/-->/g)].find((x) => JSON.parse(x[1]).s === section);
  expect(m, section + ' on page ' + id).toBeTruthy();
  const a = JSON.parse(m[1]);
  a.t = Object.assign({}, a.t || {}, t);
  const r = await page.request.post('/wp-json/wp/v2/pages/' + id, { headers: h, data: { content: old.replace(m[0], '<!-- wp:ci/section ' + attrs(a) + ' /-->') } });
  expect(r.status()).toBe(200);
  return old;
}
test.beforeEach(async ({ request }) => { await request.delete('/wp-json/ci-e2e/v1/limits'); });
const restore = (page, h, id, content, extra) => page.request.post('/wp-json/wp/v2/pages/' + id, { headers: h, data: Object.assign({ content }, extra || {}) });

test('header, footer, page-not-found and message wording is edited on one screen and shows on the site', async ({ page }) => {
  await admin(page);
  await page.goto('/wp-admin/admin.php?page=ci-footer');
  await expect(page.locator('h1')).toHaveText('Header, footer & messages');
  // the search box narrows the list
  await page.fill('#ci-sw-q', 'quick find button');
  await expect(page.locator('.ci-sw-row:not([hidden])')).toHaveCount(1);
  await page.fill('#ci-sw-q', '');
  const field = (label) => page.locator('.ci-sw-row', { has: page.locator('th', { hasText: new RegExp('^' + label + '$') }) }).locator('input');
  await field('Header: Quick find button').fill('Search the site');
  await field('Heading').first().fill('Lost your way?'); // Page not found › Heading
  await field('Saved jobs: Removed').fill('Taken off your list');
  await page.click('#submit');
  await expect(page.locator('.notice-success')).toContainText('Saved');

  const anon = await page.context().browser().newContext({ baseURL: page.url().split('/wp-admin')[0] });
  const v = await anon.newPage();
  await v.goto('/');
  await expect(v.locator('header .find-btn .lbl')).toHaveText('Search the site');
  expect(await v.evaluate(() => (window.CI.text || {})['Messages|Saved jobs › Removed'])).toBe('Taken off your list');
  await v.goto('/no-such-page-' + Date.now() + '/');
  await expect(v.locator('main h1')).toHaveText('Lost your way?');
  await anon.close();

  // back to the original: each box empty
  await page.goto('/wp-admin/admin.php?page=ci-footer');
  for (const l of ['Header: Quick find button', 'Saved jobs: Removed']) await field(l).fill('');
  await field('Heading').first().fill('');
  await page.click('#submit');
  await page.goto('/');
  await expect(page.locator('header .find-btn .lbl')).toHaveText('Quick find');
});

test('wording shared between pages is edited on its owner page and shows on the others', async ({ page }) => {
  const h = await admin(page);
  const key = 'Partner with us|Every way in, by time';
  const ways = JSON.parse(JSON.stringify(def(key)));
  const marker = 'Shared wording check ' + Date.now();
  // the first option's name, wherever it sits in the list
  ways[0][2] = marker; // the first option's heading (“Post a role.”)
  const partners = await pageId(page.request, 'partners');
  const home = await pageId(page.request, 'home');
  const old = await setWording(page, h, partners, 'partners.ways', { [key]: ways });
  try {
    await page.goto('/');
    expect(JSON.stringify(await page.evaluate((k) => (window.CI.text || {})[k], key))).toContain(marker);
    await expect(page.locator('main')).toContainText(marker);
    // on the home page's editor, the panel says where it's edited
    await page.goto('/wp-admin/post.php?post=' + home + '&action=edit');
    await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
    const ed = await page.evaluate(() => window.CI_ED.sharedFrom);
    expect(ed[key].page).toMatch(/partner with us/i);
    expect(JSON.stringify(await page.evaluate(() => window.CI_ED.shared))).toContain(marker);
  } finally {
    await restore(page, h, partners, old);
  }
});

test('the page intro is its search snippet, unless a snippet is set', async ({ page }) => {
  const h = await admin(page);
  const id = await pageId(page.request, 'contact');
  const intro = 'Write to Industry Relations about anything, intro check ' + Date.now() + '.';
  const old = await setWording(page, h, id, 'contact.head', { 'Contact|Intro': intro });
  try {
    const p = await (await page.request.get('/wp-json/wp/v2/pages/' + id + '?context=edit', { headers: h })).json();
    expect(p.excerpt.raw).toBe(intro);
    await page.goto('/contact/');
    expect(await page.locator('meta[name=description]').getAttribute('content')).toBe(intro);
    // a search snippet wins
    const r = await page.request.post('/wp-json/wp/v2/pages/' + id, { headers: h, data: { meta: { _ci_snippet: 'A snippet just for search results.' } } });
    expect(r.status()).toBe(200);
    await page.goto('/contact/');
    expect(await page.locator('meta[name=description]').getAttribute('content')).toBe('A snippet just for search results.');
  } finally {
    await restore(page, h, id, old, { meta: { _ci_snippet: '' } });
  }
});

test('the block editor finds wording across the page and filters a section’s fields', async ({ page }) => {
  await admin(page);
  const id = await pageId(page.request, 'credit');
  await page.goto('/wp-admin/post.php?post=' + id + '&action=edit');
  await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/block-editor').getBlocks().length > 0);
  await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
  await page.keyboard.press('Escape');
  // document settings: Find wording
  await page.evaluate(() => { wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/document'); });
  const panel = page.locator('.components-panel__body', { hasText: 'Find wording' });
  if (!(await panel.locator('input[type=search]').isVisible())) await panel.locator('button', { hasText: 'Find wording' }).click();
  await panel.locator('input[type=search]').fill('graduate');
  await expect(panel.locator('.ci-find-list li').first()).toBeVisible();
  await panel.locator('.ci-find-list li button').first().click();
  // that section is selected, and its Wording panel can be filtered
  await page.evaluate(() => { wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/block'); });
  const filter = page.locator('input[placeholder^="Filter "]');
  await expect(filter).toBeVisible();
  const all = await page.locator('.ci-pf-list > .ci-pf').count();
  await filter.fill('graduate');
  const shown = await page.locator('.ci-pf-list > .ci-pf:not([hidden])').count();
  expect(shown).toBeGreaterThan(0);
  expect(shown).toBeLessThan(all);
});
