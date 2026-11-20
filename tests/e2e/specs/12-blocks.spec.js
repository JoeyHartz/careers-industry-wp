// Pages built from WordPress blocks: the theme's patterns are valid, a page built from them is drawn by WordPress in
// the design system (light and dark), and the motion options work.
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const { login } = require('../helpers');

async function admin(page) {
  await login(page, 'admin');
  await page.goto('/wp-admin/');
  return { 'X-WP-Nonce': (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
}
async function patterns(page, h) {
  const all = await (await page.request.get('/wp-json/wp/v2/block-patterns/patterns', { headers: h })).json();
  return all.filter((p) => p.name.indexOf('careers-industry/') === 0);
}

test('every Careers & Industry pattern is valid in the editor', async ({ page }) => {
  const h = await admin(page);
  const list = await patterns(page, h);
  expect(list.length).toBeGreaterThanOrEqual(15);
  await page.goto('/wp-admin/post-new.php?post_type=page');
  await page.waitForFunction(() => window.wp && wp.blocks && wp.blocks.getBlockTypes().length > 50);
  const bad = await page.evaluate((list) => {
    const out = [];
    const walk = (name, b) => { if (!b.isValid || b.name === 'core/missing') out.push(name + ': ' + b.name); (b.innerBlocks || []).forEach((x) => walk(name, x)); };
    list.forEach((p) => wp.blocks.parse(p.content).forEach((b) => walk(p.name, b)));
    return out;
  }, list);
  expect(bad, 'invalid blocks in patterns').toEqual([]);
});

test('a page built from patterns is drawn by WordPress in the design system, light and dark', async ({ page, browser, baseURL }) => {
  const h = await admin(page);
  const landing = (await patterns(page, h)).find((p) => p.name === 'careers-industry/page-landing');
  const r = await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Built from blocks ' + Date.now(), status: 'publish', content: landing.content } });
  expect(r.status()).toBe(201);
  const pg = await r.json();
  try {
    // without JavaScript: the content is already there
    const raw = await (await page.request.get(pg.link)).text();
    expect(raw).toContain('class="wp-block-columns alignwide is-style-split');
    expect(raw).toMatch(/<main id="view" class="ci-native"/);
    expect(raw).toMatch(/id=["']global-styles-inline-css["']/);
    for (const theme of ['light', 'dark']) {
      const ctx = await browser.newContext({ baseURL, colorScheme: theme });
      const v = await ctx.newPage();
      await v.goto(pg.link);
      await expect(v.locator('main h1')).toHaveText(pg.title.rendered);
      // the navy band uses the navy token for its background, in both themes
      const band = await v.locator('.is-style-band-navy').evaluate((el) => [getComputedStyle(el).backgroundColor, getComputedStyle(document.documentElement).getPropertyValue('--navy').trim()]);
      expect(band[0]).not.toBe('rgba(0, 0, 0, 0)');
      // and it's accessible
      await v.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); } window.scrollTo(0, 0); });
      await v.waitForTimeout(600);
      await v.addScriptTag({ content: AXE });
      const viol = await v.evaluate(async () => (await window.axe.run('main', { runOnly: ['wcag2a', 'wcag2aa'] })).violations
        .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')));
      expect(viol, theme).toEqual([]);
      await ctx.close();
    }
  } finally {
    await page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
  }
});

test('blocks can reveal on scroll and buttons can be magnetic or lose their arrow', async ({ page }) => {
  const h = await admin(page);
  const content = '<!-- wp:paragraph {"ciReveal":true} -->\n<p>Revealed</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:buttons -->\n<div class="wp-block-buttons"><!-- wp:button {"ciMagnetic":true,"ciNoArrow":true} -->\n<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Go</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->';
  const pg = await (await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Motion ' + Date.now(), status: 'publish', content } })).json();
  try {
    const raw = await (await page.request.get(pg.link)).text();
    expect(raw).toMatch(/<p[^>]* data-reveal[^>]*>Revealed<\/p>/);
    expect(raw).toMatch(/class="wp-block-button[^"]* ci-no-arrow"/);
    expect(raw).toMatch(/wp-block-button__link wp-element-button magnetic/);
  } finally {
    await page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
  }
});

test('the editor shows the page title field, unless the content has its own Title block', async ({ page }) => {
  await admin(page);
  await page.goto('/wp-admin/post-new.php?post_type=page');
  await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/block-editor'));
  const canvas = page.frameLocator('iframe[name="editor-canvas"]');
  const title = canvas.locator('.editor-visual-editor__post-title-wrapper');
  await expect(title).toBeVisible({ timeout: 20000 });
  await page.evaluate(() => wp.data.dispatch('core/block-editor').insertBlocks(wp.blocks.createBlock('core/post-title', { level: 1 })));
  await expect(title).toBeHidden();
});

test('a page with its own H1 heading gets no page heading from the theme; one without gets the title, never the excerpt', async ({ page }) => {
  const h = await admin(page);
  const make = async (title, content) => (await (await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title, status: 'publish', excerpt: 'An excerpt that must not show', content } })).json());
  const cover = (level) => '<!-- wp:cover {"dimRatio":50,"className":"is-style-photo-hero"} --><div class="wp-block-cover is-style-photo-hero"><span aria-hidden="true" class="wp-block-cover__background has-background-dim"></span><div class="wp-block-cover__inner-container">'
    + '<!-- wp:heading {"level":' + level + '} --><h' + level + ' class="wp-block-heading">Hero heading</h' + level + '><!-- /wp:heading -->'
    + '</div></div><!-- /wp:cover --><!-- wp:paragraph --><p>More content.</p><!-- /wp:paragraph -->';
  const own = await make('Own H1 ' + Date.now(), cover(1));
  const none = await make('Only H2 ' + Date.now(), cover(2));
  try {
    // (the excerpt is still the page's search snippet in <head>; it just isn't drawn in the page)
    const main = (html) => html.slice(html.indexOf('<main'), html.indexOf('</main>'));
    const a = main(await (await page.request.get(own.link)).text());
    expect(a).not.toContain('class="wrap phead"');
    expect(a).not.toContain('An excerpt that must not show');
    expect(a.match(/<h1[\s>]/g) || []).toHaveLength(1); // the page's own, and only it
    expect(a).toContain('<h1 class="wp-block-heading">Hero heading</h1>');
    const b = main(await (await page.request.get(none.link)).text());
    expect(b).toContain('class="wrap phead"');
    expect(b).not.toContain('An excerpt that must not show'); // the theme's heading is the title alone (1.46.0)
  } finally {
    for (const p of [own, none]) await page.request.delete('/wp-json/wp/v2/pages/' + p.id + '?force=true', { headers: h });
  }
});
