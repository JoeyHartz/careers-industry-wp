// Editing: page-not-found and message wording; wording one page owns and others show; the page intro and search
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

test('page-not-found and message wording is edited on one screen and shows on the site', async ({ page }) => {
  await admin(page);
  await page.goto('/wp-admin/admin.php?page=ci-footer');
  await expect(page.locator('h1')).toHaveText('Site messages');
  // the header and footer are edited in the Site Editor; the screen links there
  await expect(page.locator('a', { hasText: /^Header$/ })).toHaveAttribute('href', /site-editor\.php\?postType=wp_template_part&postId=careers-industry%2F%2Fheader/);
  // the search box narrows the list
  await page.fill('#ci-sw-q', 'saved jobs: removed');
  await expect(page.locator('.ci-sw-row:not([hidden])')).toHaveCount(1);
  await page.fill('#ci-sw-q', '');
  const field = (label) => page.locator('.ci-sw-row', { has: page.locator('th', { hasText: new RegExp('^' + label + '$') }) }).locator('input');
  await field('Heading').first().fill('Lost your way?'); // Page not found › Heading
  await field('Saved jobs: Removed').fill('Taken off your list');
  await page.click('#submit');
  await expect(page.locator('.notice-success')).toContainText('Saved');

  const anon = await page.context().browser().newContext({ baseURL: page.url().split('/wp-admin')[0] });
  const v = await anon.newPage();
  await v.goto('/');
  expect(await v.evaluate(() => (window.CI.text || {})['Messages|Saved jobs › Removed'])).toBe('Taken off your list');
  await v.goto('/no-such-page-' + Date.now() + '/');
  await expect(v.locator('main h1')).toHaveText('Lost your way?');
  await anon.close();

  // back to the original: each box empty
  await page.goto('/wp-admin/admin.php?page=ci-footer');
  await field('Saved jobs: Removed').fill('');
  await field('Heading').first().fill('');
  await page.click('#submit');
  await expect(page.locator('.notice-success')).toContainText('Saved');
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

// The Search snippet (1.46.0) is the only text search results and link previews show: the intro and the excerpt never
// stand in for it. Publishing a page needs one. The e2e site turns that check on only for requests that ask for it
// (header X-CI-Snippet-Check), so the other specs can make pages without one.
const CHECK = { 'X-CI-Snippet-Check': '1' };
const desc = async (page, url) => { await page.goto(url); return page.locator('meta[name=description]').getAttribute('content'); };

test('search results show the page’s Search snippet, never its intro or excerpt', async ({ page }) => {
  const h = await admin(page);
  const id = await pageId(page.request, 'contact');
  const intro = 'Write to Industry Relations about anything, intro check ' + Date.now() + '.';
  const old = await setWording(page, h, id, 'contact.head', { 'Contact|Intro': intro });
  try {
    await page.request.post('/wp-json/wp/v2/pages/' + id, { headers: h, data: { meta: { _ci_snippet: '' } } });
    expect(await desc(page, '/contact/')).not.toBe(intro); // no snippet: the site's description, not the intro
    const r = await page.request.post('/wp-json/wp/v2/pages/' + id, { headers: h, data: { meta: { _ci_snippet: 'A snippet just for search results.' } } });
    expect(r.status()).toBe(200);
    expect(await desc(page, '/contact/')).toBe('A snippet just for search results.');
  } finally {
    await restore(page, h, id, old, { meta: { _ci_snippet: '' } });
  }
});

test('a page can’t be published, or stay published, without a Search snippet; a draft can be saved', async ({ page }) => {
  const h = { ...(await admin(page)), ...CHECK };
  const made = [];
  try {
    const bare = await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'No snippet ' + Date.now(), status: 'publish', excerpt: 'An excerpt is not enough' } });
    expect(bare.status()).toBe(400);
    expect((await bare.json()).code).toBe('ci_snippet_required');
    const draft = await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Draft ' + Date.now(), status: 'draft' } });
    expect(draft.status()).toBe(201);
    made.push((await draft.json()).id);
    const pub = await page.request.post('/wp-json/wp/v2/pages/' + made[0], { headers: h, data: { status: 'publish' } });
    expect(pub.status()).toBe(400); // publishing the draft needs one too
    const ok = await page.request.post('/wp-json/wp/v2/pages/' + made[0], { headers: h, data: { status: 'publish', meta: { _ci_snippet: '  ' } } });
    expect(ok.status()).toBe(400); // spaces aren't a snippet
    const good = await page.request.post('/wp-json/wp/v2/pages/' + made[0], { headers: h, data: { status: 'publish', meta: { _ci_snippet: 'What this page is for.' } } });
    expect(good.status()).toBe(200);
    const clear = await page.request.post('/wp-json/wp/v2/pages/' + made[0], { headers: h, data: { meta: { _ci_snippet: '' } } });
    expect(clear.status()).toBe(400); // a published page keeps its snippet
    const title = await page.request.post('/wp-json/wp/v2/pages/' + made[0], { headers: h, data: { title: 'Renamed ' + Date.now() } });
    expect(title.status()).toBe(200); // other edits are fine while it has one
  } finally {
    for (const id of made) await page.request.delete('/wp-json/wp/v2/pages/' + id + '?force=true', { headers: h });
  }
});

test('once, on upgrade, each page’s excerpt becomes its Search snippet when it has none; the Pages list shows which lack one', async ({ page }) => {
  const h = await admin(page);
  const mk = async (data) => (await (await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { status: 'publish', ...data } })).json()).id;
  const withEx = await mk({ title: 'Has excerpt ' + Date.now(), excerpt: 'The old excerpt, kept for search.' });
  const kept = await mk({ title: 'Has both ' + Date.now(), excerpt: 'Not this one', meta: { _ci_snippet: 'Its own snippet stays.' } });
  const none = await mk({ title: 'Has neither ' + Date.now() });
  try {
    expect((await page.request.post('/wp-json/ci-e2e/v1/snippet-migrate')).ok()).toBeTruthy();
    const meta = async (id) => (await (await page.request.get('/wp-json/wp/v2/pages/' + id + '?context=edit', { headers: h })).json()).meta._ci_snippet;
    expect(await meta(withEx)).toBe('The old excerpt, kept for search.');
    expect(await meta(kept)).toBe('Its own snippet stays.');
    expect(await meta(none)).toBe('');
    // run again: nothing changes (it runs once; a snippet cleared since stays cleared)
    await page.request.post('/wp-json/wp/v2/pages/' + withEx, { headers: h, data: { meta: { _ci_snippet: '' } } });
    await page.request.post('/wp-json/ci-e2e/v1/snippet-migrate?again=1');
    expect(await meta(withEx)).toBe('');
    await page.goto('/wp-admin/edit.php?post_type=page&orderby=date&order=desc');
    await expect(page.locator('#post-' + none + ' .column-ci_snippet')).toContainText('Missing');
    await expect(page.locator('#post-' + kept + ' .column-ci_snippet')).toContainText('Its own snippet stays.');
  } finally {
    for (const id of [withEx, kept, none]) await page.request.delete('/wp-json/wp/v2/pages/' + id + '?force=true', { headers: h });
  }
});

test('the editor shows the Search snippet on every page, never the Excerpt, and says a page needs one', async ({ page }) => {
  const h = await admin(page);
  const id = (await (await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Blocks only ' + Date.now(), status: 'draft', content: '<!-- wp:paragraph --><p>Just blocks.</p><!-- /wp:paragraph -->' } })).json()).id;
  try {
    await page.goto('/wp-admin/post.php?post=' + id + '&action=edit');
    await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor').getCurrentPostId());
    // no welcome guide, and the settings sidebar open on the Page tab (never a "Close" button: it can be the sidebar's
    // own, and a closed sidebar is remembered for the later specs' editors)
    await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
    await page.evaluate(() => wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/document'));
    const panel = page.getByRole('button', { name: 'Search snippet' });
    if ((await panel.getAttribute('aria-expanded')) !== 'true') await panel.click();
    await expect(page.getByText('Shown in search results and link previews')).toBeVisible();
    await expect(page.getByText('A page needs a search snippet to be published.')).toBeVisible();
    expect(await page.evaluate(() => wp.data.select('core/editor').isEditorPanelRemoved('post-excerpt'))).toBe(true);
  } finally {
    await page.request.delete('/wp-json/wp/v2/pages/' + id + '?force=true', { headers: h });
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
