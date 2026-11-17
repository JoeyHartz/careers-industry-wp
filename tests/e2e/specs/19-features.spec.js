// Features (1.29.0): on a converted page a section's live part (a form, a feed, a guide, a list from Careers & Industry
// content) is a feature, the section block with c, and everything around it is ordinary blocks. The features work
// where they're placed, the blocks around them can be removed, and the editor draws and edits only the live part.
const { test, expect } = require('@playwright/test');
const { login, clearMail, waitForMail, watchErrors } = require('../helpers');

const conv = async (request, view) => (await request.get('/wp-json/ci-e2e/v1/convert/' + view)).json();
async function admin(page) {
  await login(page, 'admin');
  await page.goto('/wp-admin/');
  return { 'X-WP-Nonce': (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
}
/** A page made from a view's converted blocks (the view's own page isn't touched). */
async function copyOf(page, h, view, edit) {
  let content = (await conv(page.request, view)).content;
  if (edit) content = edit(content);
  const r = await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Features ' + view + ' ' + Date.now(), status: 'publish', content } });
  expect(r.status()).toBe(201);
  return r.json();
}

test('features work where they are placed: the inquiry form, the job board, the countdown, the guides', async ({ page, request, browser, baseURL }) => {
  test.setTimeout(120000);
  const h = await admin(page);
  const made = [];
  try {
    for (const v of ['contact', 'jobs', 'events', 'portfolio', 'community']) made.push(await copyOf(page, h, v));
    const [contact, jobs, events, portfolio, community] = made;
    const ctx = await browser.newContext({ baseURL });
    const vp = await ctx.newPage();
    const errs = watchErrors(vp);

    // the inquiry form sends, and thanks the sender in its place
    await clearMail(request);
    await vp.goto(contact.link + '?interest=Recruiting');
    await expect(vp.locator('.wp-block-columns:has([data-ci-sec="contact.form"]) h2')).toContainText('Write');
    await vp.fill('#in-name', 'Pat Features');
    await vp.fill('#in-email', 'pat@company.example');
    await vp.fill('#in-msg', 'Sent from a feature.');
    await vp.click('#inq [type=submit]');
    await expect(vp.locator('[data-ci-sec="contact.form"] .done h2')).toContainText('Pat');
    await waitForMail(request, (x) => /Inquiry: Recruiting from Pat Features/.test(x.subject));

    // the job board lists and filters
    await vp.goto(jobs.link);
    await expect(vp.locator('#job-list > *').first()).toBeVisible();
    const all = await vp.locator('#job-count').textContent();
    await vp.fill('#job-q', 'zzzz-nothing-matches');
    await expect(vp.locator('#job-count')).not.toHaveText(all);

    // the fair's countdown counts, beside its heading blocks
    await vp.goto(events.link);
    await expect(vp.locator('[data-ci-sec="events.fair"] #cd')).toBeVisible();
    await expect(vp.locator('[data-ci-sec="events.fair"] h2')).toHaveCount(0);

    // the portfolio guide steps through, and its headings are words, not escaped code (fixed in 1.29.0)
    await vp.goto(portfolio.link);
    await expect(vp.locator('[data-ci-sec="portfolio.guide"] .rg-wrap')).toBeVisible();
    expect(await vp.locator('#view').innerHTML()).not.toMatch(/u003c|u003e/);

    // a list with nothing in it yet (no community partners on this site) hides the heading blocks around it, as the
    // section did
    await vp.goto(community.link);
    await expect(vp.locator('#view h2').first()).toBeVisible();
    await expect(vp.locator('.wp-block-group.is-style-section:has([data-ci-sec="community.partners"])')).toBeHidden();

    expect(errs).toEqual([]);
    await ctx.close();
  } finally {
    for (const p of made) await page.request.delete('/wp-json/wp/v2/pages/' + p.id + '?force=true', { headers: h });
  }
});

test('the blocks around a feature can be removed, and the feature still works', async ({ page, browser, baseURL }) => {
  const h = await admin(page);
  // the eligibility checker without its number or heading: only the feature is left in its column
  const pg = await copyOf(page, h, 'credit', (c) => c.replace(/<!-- wp:paragraph \{"className":"is-style-eyebrow"\} -->\n<p class="is-style-eyebrow">2\.2<\/p>\n<!-- \/wp:paragraph -->\n\n<!-- wp:heading \{"className":"is-style-aside"\} -->\n<h2 class="wp-block-heading is-style-aside">Can I <i>apply\?<\/i><\/h2>\n<!-- \/wp:heading -->/, ''));
  try {
    const ctx = await browser.newContext({ baseURL });
    const v = await ctx.newPage();
    const errs = watchErrors(v);
    await v.goto(pg.link);
    await expect(v.locator('h2', { hasText: 'Can I apply?' })).toHaveCount(0);
    for (const i of [0, 1, 2]) await v.locator('[data-elig="' + i + '"]').check({ force: true });
    await expect(v.locator('#elig-result')).toHaveClass(/ok/);
    expect(errs).toEqual([]);
    await ctx.close();
  } finally {
    await page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
  }
});

test('the editor draws a feature as its live part, and its panel leaves out the wording that became blocks', async ({ page }) => {
  const h = await admin(page);
  const pg = await copyOf(page, h, 'credit');
  try {
    await page.goto('/wp-admin/post.php?post=' + pg.id + '&action=edit');
    await page.waitForFunction(() => window.wp && wp.data && wp.data.dispatch('core/preferences'));
    await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
    const canvas = page.frameLocator('iframe[name="editor-canvas"]');
    const feat = canvas.locator('.ci-sec').filter({ has: canvas.locator('#elig-result, .elig') });
    await expect(feat).toBeVisible({ timeout: 30000 });
    await expect(feat.locator('h2')).toHaveCount(0);
    // the heading is an ordinary heading block beside it
    await expect(canvas.locator('h2.wp-block-heading', { hasText: 'Can I apply?' })).toBeVisible();
    await feat.click();
    const panel = page.locator('.block-editor-block-inspector');
    await expect(panel).toContainText('A feature');
    await expect(panel.getByRole('button', { name: /Wording/ })).toBeVisible();
    const wording = panel.getByRole('button', { name: /Wording/ });
    if ((await wording.getAttribute('aria-expanded')) !== 'true') await wording.click();
    await expect(panel).toContainText('Checkbox 1');
    await expect(panel).not.toContainText('Can I apply? › Heading');
  } finally {
    await page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
  }
});
