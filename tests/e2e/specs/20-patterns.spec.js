// Patterns instead of section blocks (1.31.0): every section is a pattern (ordinary blocks, with a feature where the
// live part goes), grouped by page; the inserter offers features, not whole sections; a page built from patterns works.
const { test, expect } = require('@playwright/test');
const { login, watchErrors } = require('../helpers');

async function editor(page) {
  await login(page, 'admin');
  await page.goto('/wp-admin/post-new.php?post_type=page');
  await page.waitForFunction(() => window.wp && wp.blocks && wp.blocks.getBlockType('ci/section') && wp.data.select('core/block-editor') && wp.blocks.getBlockTypes().length > 50);
}

test('every section is a pattern of valid blocks, grouped by page', async ({ page }) => {
  await editor(page);
  const r = await page.evaluate(async () => {
    const pats = (await wp.apiFetch({ path: '/wp/v2/block-patterns/patterns' })).filter((x) => /^careers-industry\/section-/.test(x.name));
    const bad = [];
    const walk = (n, b) => { if (!b.isValid || b.name === 'core/missing') bad.push(n + ': ' + b.name); (b.innerBlocks || []).forEach((x) => walk(n, x)); };
    pats.forEach((x) => wp.blocks.parse(x.content).forEach((b) => walk(x.name, b)));
    const whole = pats.filter((x) => wp.blocks.parse(x.content).some(function f(b) { return (b.name === 'ci/section' && !b.attributes.c) || (b.innerBlocks || []).some(f); }));
    const cats = (await wp.apiFetch({ path: '/wp/v2/block-patterns/categories' })).map((c) => c.label);
    const byName = Object.fromEntries(pats.map((x) => [x.name, x]));
    return { n: pats.length, bad, whole: whole.map((x) => x.name), cats, faq: byName['careers-industry/section-credit-faq'], form: byName['careers-industry/section-contact-form'] };
  });
  expect(r.n).toBeGreaterThanOrEqual(80);
  expect(r.bad, 'invalid blocks in patterns').toEqual([]);
  expect(r.whole, 'patterns holding a whole section').toEqual([]);
  for (const c of ['Careers & Industry: Home', 'Careers & Industry: Internships for Credit', 'Careers & Industry: Event pages']) expect(r.cats).toContain(c);
  expect(r.faq.title).toBe('Questions');
  expect(r.faq.content).toContain('wp:details');
  expect(r.form.content).toContain('"s":"contact.form","c":true');
});

test('the inserter offers features, not whole sections', async ({ page }) => {
  await editor(page);
  const r = await page.evaluate(() => {
    const items = wp.data.select('core/block-editor').getInserterItems().filter((x) => x.name === 'ci/section');
    const vars = wp.blocks.getBlockVariations('ci/section', 'inserter');
    return { titles: items.map((x) => x.title), allFeatures: vars.every((v) => v.attributes.c === true), n: vars.length };
  });
  expect(r.allFeatures).toBe(true);
  expect(r.n).toBeGreaterThanOrEqual(20);
  for (const t of ['Job board', 'Inquiry form', 'Event calendar', 'Resume guide']) expect(r.titles).toContain(t);
  expect(r.titles).not.toContain('Internships for Credit › Questions');
});

test('a page made from section patterns draws, and its features work', async ({ page, browser, baseURL }) => {
  await editor(page);
  const h = { 'X-WP-Nonce': await page.evaluate(() => wpApiSettings.nonce) };
  const content = await page.evaluate(async () => {
    const pats = await wp.apiFetch({ path: '/wp/v2/block-patterns/patterns' });
    const get = (n) => pats.find((x) => x.name === 'careers-industry/section-' + n).content;
    return [get('credit-faq'), get('credit-apply'), get('contact-form')].join('\n\n');
  });
  const pg = await (await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'From patterns ' + Date.now(), status: 'publish', content } })).json();
  try {
    const ctx = await browser.newContext({ baseURL });
    const v = await ctx.newPage();
    const errs = watchErrors(v);
    await v.goto(pg.link);
    await expect(v.locator('.wp-block-details.is-style-faq').first()).toBeVisible();
    for (const i of [0, 1, 2]) await v.locator('[data-elig="' + i + '"]').check({ force: true });
    await expect(v.locator('#elig-result')).toHaveClass(/ok/);
    await expect(v.locator('#inq [type=submit]')).toBeVisible();
    expect(errs).toEqual([]);
    await ctx.close();
  } finally {
    await page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
  }
});
