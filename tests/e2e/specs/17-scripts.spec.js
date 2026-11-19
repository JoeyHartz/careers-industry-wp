// The site script's page sections are in files of their own (assets/js/sections/, 1.27.0): every page loads the site
// script and only the section files it shows, never misses one, and the editor has them all. The placeholder art lives
// in guides.js (1.28.0): only pages with a guide or the student portfolio grid load it, and they still draw it.
const { test, expect } = require('@playwright/test');
const { login } = require('../helpers');

// the art kinds the editor's picker offered before the art moved into guides.js (1.27.0)
const ART_KINDS = ["kcw","kdark","kcontext","teardown","swatch","campaign","bottles","ooh","video","email","flow","wire","screen","uikit","context","clutter","hand","bench","rough","sketch2","refined","ortho","mfg","cad","cad2","posmap","mark","lockup","wall","label","msketch","before","cw","dark","phone","ticket","spread","product","render","hmw","portrait","psketch","poster","plan","sketch","model","proto","cmf","market","type","grid","mood","guide","apps","press","pack","map","journey","stake","story","road","workshop"];
const GUIDES = ['resume', 'portfolio']; // the pages that load guides.js

const PAGES = {
  home: 'home', jobs: 'jobs', credit: 'credit', events: 'events', portfolio: 'portfolio', resume: 'resume', advising: 'advising',
  pathways: 'pathways', partners: 'partners', contact: 'contact', expo: ['expo', 'expo-live'], employers: 'employers', community: 'community',
  alumni: 'alumni', 'expo-exhibitors': ['expo', 'expo-live'], 'expo-partners': ['expo', 'expo-live'], 'expo-students': ['expo', 'expo-live'], 'expo-program': ['expo', 'expo-live'], 'expo-my': ['expo', 'expo-live'], workshops: 'event-pages', speakers: 'event-pages', exhibitions: 'event-pages', reviews: ['event-pages', 'review-event'], 'field-trips': 'event-pages',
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
    expect(files, view).toEqual([].concat(file)); // the Reviews page also loads the Review Event page's file (1.33.0)
    await expect(page.locator('#view [data-sec]').first(), view).toBeVisible();
    expect(await page.locator('script[src*="/assets/js/guides."]').count(), view + ': guides.js').toBe(GUIDES.includes(view) ? 1 : 0);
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
    expect(files).toEqual(['credit', 'expo', 'expo-live']); // the Expo's features come with its sections (1.42.0)
    await expect(v.locator('[data-ci-sec="credit.faq"] .faq-item').first()).toBeVisible();
    await expect(v.locator('[data-ci-sec="expo.posted"] h2')).toBeVisible();
    expect(warnings).toEqual([]);
    // no guide or student grid here, so no guides.js
    expect(await v.locator('script[src*="/assets/js/guides."]').count()).toBe(0);
    await ctx.close();
  } finally {
    await page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
  }
});

test('the student portfolio grid loads the guides and draws its covers, on its page and placed elsewhere', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/');
  const h = { 'X-WP-Nonce': (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
  // a student portfolio with no cover image: the grid draws placeholder art for it
  const sp = await (await page.request.post('/wp-json/wp/v2/ci_portfolio', { headers: h, data: { title: 'Art Student ' + Date.now(), status: 'publish' } })).json();
  const content = '<!-- wp:ci/section {"s":"portfolio.students"} /-->';
  const pg = await (await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Student grid ' + Date.now(), status: 'publish', content } })).json();
  const id = (await (await request.get('/wp-json/ci-e2e/v1/page/portfolio')).json()).id;
  const portfolio = (await (await request.get('/wp-json/wp/v2/pages/' + id + '?_fields=link')).json()).link;
  try {
    const ctx = await page.context().browser().newContext();
    const v = await ctx.newPage();
    const errs = [];
    v.on('pageerror', (e) => errs.push(e.message));
    for (const url of [portfolio, pg.link]) {
      await v.goto(url);
      expect(await v.locator('script[src*="/assets/js/guides."]').count(), url).toBe(1);
      await expect(v.locator('#sp-grid .sp-card', { hasText: sp.title.rendered }).locator('.sp-cover svg'), url).toBeVisible();
    }
    expect(errs).toEqual([]);
    await ctx.close();
  } finally {
    await page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
    await page.request.delete('/wp-json/wp/v2/ci_portfolio/' + sp.id + '?force=true', { headers: h });
  }
});

test('the editor has every section', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/post-new.php?post_type=page');
  await page.waitForFunction(() => window.wp && wp.blocks && wp.blocks.getBlockType('ci/section'));
  const n = await page.evaluate(() => (wp.blocks.getBlockVariations('ci/section') || []).length);
  expect(n).toBeGreaterThanOrEqual(60);
  expect(await page.locator('script[src*="/assets/js/sections/"]').count()).toBe(17);
  // the Expo Survey and the opt-out (1.45.0) are features in the inserter, drawn by expo-live.js (no new section file)
  const feats = await page.evaluate(() => (wp.blocks.getBlockVariations('ci/section') || []).filter((v) => /^feature-expo\.(survey|optout)$/.test(v.name)).map((v) => [v.name, v.title]));
  expect(feats).toEqual([['feature-expo.survey', 'Expo Survey'], ['feature-expo.optout', 'Expo invitations']]);
  // the portfolio layout editor's art picker: the same kinds as before, and each draws
  await page.waitForFunction(() => window.CI_ED_API && window.CI_ED_API.META);
  const art = await page.evaluate(() => { const M = window.CI_ED_API.META; return { kinds: M.artKinds(), svg: M.art('shapes', 0) }; });
  expect(art.kinds).toEqual(ART_KINDS);
  expect(art.svg).toMatch(/<svg[^>]*class="pd-art/);
});
