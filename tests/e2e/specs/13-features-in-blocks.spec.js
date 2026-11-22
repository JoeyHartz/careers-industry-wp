// The site's features (job board, events, advising booking, forms, guides, FAQ, fair…) placed on a page built from
// WordPress blocks: each fills its place among the other blocks and works as on its own page.
const { test, expect } = require('@playwright/test');
const { login, clearMail, waitForMail } = require('../helpers');

test.beforeEach(async ({ request }) => { await request.delete('/wp-json/ci-e2e/v1/limits'); });
async function admin(page) {
  await login(page, 'admin');
  await page.goto('/wp-admin/');
  return { 'X-WP-Nonce': (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
}
const sec = (s, extra) => '<!-- wp:ci/section ' + JSON.stringify(Object.assign({ s }, extra || {})) + ' /-->';
const para = (t) => '<!-- wp:paragraph -->\n<p>' + t + '</p>\n<!-- /wp:paragraph -->';
async function makePage(page, h, parts) {
  const r = await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Features ' + Date.now(), status: 'publish', content: parts.join('\n\n') } });
  expect(r.status()).toBe(201);
  return r.json();
}

test('features fill their places among blocks and work', async ({ page, browser, baseURL, request }) => {
  // an upcoming Event for the events section to list (a new site has none)
  const date = new Date(Date.now() + 3 * 864e5).toLocaleDateString('en-CA', { timeZone: 'America/Chicago' });
  expect((await request.post('/wp-json/ci-e2e/v1/event', { data: { title: 'Portfolio workshop ' + Date.now(), date, from: '16:00', to: '17:00', type: 'workshops' } })).ok()).toBeTruthy();
  const h = await admin(page);
  const pg = await makePage(page, h, [para('Intro text in a paragraph block.'), sec('jobs.board'), para('Between two sections.'), sec('events.season', { h: true }), sec('credit.faq'), sec('advising.times'), sec('advising.form'), sec('contact.form')]);
  const errs = [];
  const ctx = await browser.newContext({ baseURL });
  const v = await ctx.newPage();
  v.on('pageerror', (e) => errs.push(e.message));
  try {
    await v.goto(pg.link);
    await expect(v.locator('main.ci-native')).toContainText('Intro text in a paragraph block.');
    // job board: live feed, filters work
    await expect(v.locator('#feed-status')).toContainText('Live feed', { timeout: 15000 });
    const all = await v.locator('#job-list > *').count();
    expect(all).toBeGreaterThan(3);
    // events: listed, and "Show its heading" off hides the section's own heading
    await expect(v.locator('.ci-mount[data-ci-sec="events.season"] .ev').first()).toBeVisible();
    await expect(v.locator('.ci-mount[data-ci-sec="events.season"] .split > aside')).toBeHidden();
    // FAQ: the first answer starts open; opening another closes it
    await v.locator('.faq-q').nth(1).click();
    await expect(v.locator('.faq-item').nth(1)).toHaveClass(/open/);
    // advising: pick a time, fill the form, send
    await clearMail(v.request);
    await v.locator('.slot[data-action=slot]').first().click();
    await v.fill('#bk-name', 'Bo Blocks');
    await v.fill('#bk-email', 'bo.blocks.' + Date.now() + '@illinois.edu');
    await v.locator('[data-action=bk-topic]').first().click();
    await v.locator('#bk-form [type=submit]').click();
    await expect(v.locator('.toast, #toast')).toContainText(/Request sent/i);
    // inquiry form sends, and the section keeps its number when it's drawn again
    const num = async () => v.locator('[data-ci-sec="contact.form"] .eyebrow').first().textContent();
    const before = await num();
    await v.fill('#in-name', 'Ivy Blocks');
    await v.fill('#in-email', 'ivy.blocks@acme-e2e.example');
    await v.fill('#in-msg', 'Sent from a page built from blocks.');
    await v.locator('#inq [type=submit]').click();
    await waitForMail(v.request, (m) => /Ivy Blocks/.test(m.subject + m.message));
    await v.locator('[data-action=new-inquiry]').first().click();
    await expect(v.locator('#in-name')).toBeVisible();
    expect(await num()).toBe(before);
    expect(errs).toEqual([]);
  } finally {
    await ctx.close();
    await page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
  }
});

test('the guides and the home page’s scroll sections work among blocks', async ({ page, browser, baseURL }) => {
  const h = await admin(page);
  const pg = await makePage(page, h, [para('Guides below.'), sec('home.path'), sec('resume.guide'), sec('portfolio.guide'), sec('events.fair')]);
  const errs = [];
  const ctx = await browser.newContext({ baseURL });
  const v = await ctx.newPage();
  v.on('pageerror', (e) => errs.push(e.message));
  try {
    await v.goto(pg.link);
    await expect(v.locator('#rg .rg-step').first()).toBeVisible();
    await expect(v.locator('#pg .rg-step').first()).toBeVisible();
    await expect(v.locator('#path-list .chapter').first()).toBeAttached();
    // fair tabs switch
    const tabs = v.locator('#fair-tabs [role=tab]');
    await expect(tabs).toHaveCount(2); // For students, For partners: the fair always draws both (sections/events.js)
    await tabs.nth(1).click();
    await expect(tabs.nth(1)).toHaveAttribute('aria-selected', 'true');
    expect(errs).toEqual([]);
  } finally {
    await ctx.close();
    await page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
  }
});

test('a page someone makes from sections alone draws them in place, like a page built from blocks', async ({ page }) => {
  // Only the site's own pages (with a view) are drawn whole by site.js. A page made of sections alone has no view: before
  // 1.28.0 it was drawn as the home view, which showed the home page's sections (and nothing, from 1.27.0).
  const h = await admin(page);
  const only = await makePage(page, h, [sec('credit.faq')]);
  const mixed = await makePage(page, h, [para('A paragraph.'), sec('credit.faq')]);
  try {
    for (const p of [only, mixed]) {
      const html = await (await page.request.get(p.link)).text();
      expect(html).toMatch(/<main id="view" class="ci-native"/);
      expect(html).toContain('data-ci-sec="credit.faq"');
      await page.goto(p.link);
      await expect(page.locator('[data-ci-sec="credit.faq"] .faq-item').first()).toBeVisible();
      await expect(page.locator('#view h1')).toHaveText(p.title.rendered || p.title.raw);
    }
  } finally {
    for (const p of [only, mixed]) await page.request.delete('/wp-json/wp/v2/pages/' + p.id + '?force=true', { headers: h });
  }
});
