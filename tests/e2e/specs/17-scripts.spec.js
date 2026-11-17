// The site script's page sections are in files of their own (assets/js/sections/, 1.27.0): every page loads the site
// script and only the section files it shows, never misses one, and the editor has them all.
const { test, expect } = require('@playwright/test');
const { login } = require('../helpers');

const PAGES = {
  home: 'home', jobs: 'jobs', credit: 'credit', events: 'events', portfolio: 'portfolio', resume: 'resume', advising: 'advising',
  pathways: 'pathways', partners: 'partners', contact: 'contact', expo: 'expo', employers: 'employers', community: 'community',
  alumni: 'alumni', workshops: 'event-pages', speakers: 'event-pages', exhibitions: 'event-pages', reviews: 'event-pages', 'field-trips': 'event-pages',
};

test('each page loads only its own section file, and draws every section', async ({ page, request }) => {
  const warnings = [];
  page.on('console', (m) => { if (/Careers & Industry\] section/.test(m.text())) warnings.push(page.url() + ': ' + m.text()); });
  page.on('pageerror', (e) => warnings.push(page.url() + ': ' + e.message));
  for (const [view, file] of Object.entries(PAGES)) {
    const id = (await (await request.get('/wp-json/ci-e2e/v1/page/' + view)).json()).id;
    const link = (await (await request.get('/wp-json/wp/v2/pages/' + id + '?_fields=link')).json()).link;
    await page.goto(link);
    const files = await page.$$eval('script[src*="/assets/js/sections/"]', (s) => s.map((x) => x.src.split('/sections/')[1].split('.')[0]));
    expect(files, view).toEqual([file]);
    await expect(page.locator('#view [data-sec]').first(), view).toBeVisible();
  }
  // a page with no sections loads none
  await page.goto('/sign-in/');
  expect(await page.locator('script[src*="/assets/js/sections/"]').count()).toBe(0);
  expect(warnings).toEqual([]);
});

test('a page built from blocks loads the files for the sections placed on it', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/');
  const h = { 'X-WP-Nonce': (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
  const content = '<!-- wp:paragraph -->\n<p>Mixed</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:ci/section {"s":"credit.faq"} /-->\n\n<!-- wp:group -->\n<div class="wp-block-group"><!-- wp:ci/section {"s":"expo.posted"} /--></div>\n<!-- /wp:group -->';
  const r = await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Mixed scripts ' + Date.now(), status: 'publish', content } });
  const pg = await r.json();
  try {
    const ctx = await page.context().browser().newContext();
    const v = await ctx.newPage();
    const warnings = [];
    v.on('console', (m) => { if (/Careers & Industry\] section/.test(m.text())) warnings.push(m.text()); });
    await v.goto(pg.link);
    const files = await v.$$eval('script[src*="/assets/js/sections/"]', (s) => s.map((x) => x.src.split('/sections/')[1].split('.')[0]).sort());
    expect(files).toEqual(['credit', 'expo']);
    await expect(v.locator('[data-ci-sec="credit.faq"] .faq-item').first()).toBeVisible();
    await expect(v.locator('[data-ci-sec="expo.posted"] h2')).toBeVisible();
    expect(warnings).toEqual([]);
    await ctx.close();
  } finally {
    await page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
  }
});

test('the editor has every section', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/post-new.php?post_type=page');
  await page.waitForFunction(() => window.wp && wp.blocks && wp.blocks.getBlockType('ci/section'));
  const n = await page.evaluate(() => (wp.blocks.getBlockVariations('ci/section') || []).length);
  expect(n).toBeGreaterThanOrEqual(60);
  expect(await page.locator('script[src*="/assets/js/sections/"]').count()).toBe(15);
});
