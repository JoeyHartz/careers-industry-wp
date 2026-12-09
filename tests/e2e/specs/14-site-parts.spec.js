// The header and footer are Site Editor template parts: their blocks are valid, edits to them show on the site, the
// header's buttons still work, old "Header & footer" wording moves into them once, and a template customized before
// 1.24.0 keeps its school band.
const { test, expect } = require('@playwright/test');
const { login, restNonce } = require('../helpers');

async function admin(page) {
  await login(page, 'admin');
  await page.goto('/wp-admin/');
  return { 'X-WP-Nonce': await restNonce(page) };
}
const PART = (slug) => '/wp-json/wp/v2/template-parts/careers-industry//' + slug;
const revert = (page, h, slug) => page.request.delete(PART(slug) + '?force=true', { headers: h }); // back to the theme's file
const fresh = async (page, fn) => {
  const ctx = await page.context().browser().newContext({ baseURL: page.url().split('/wp-admin')[0] });
  try { return await fn(await ctx.newPage()); } finally { await ctx.close(); }
};

test.describe.configure({ mode: 'serial' }); // they all change the same two parts

test('the header and footer parts are valid blocks in the editor', async ({ page }) => {
  const h = await admin(page);
  const parts = {};
  for (const slug of ['header', 'footer']) {
    const r = await page.request.get(PART(slug) + '?context=edit', { headers: h });
    expect(r.status(), slug).toBe(200);
    const p = await r.json();
    expect(p.area).toBe(slug);
    parts[slug] = p.content.raw;
  }
  await page.goto('/wp-admin/post-new.php?post_type=page');
  await page.waitForFunction(() => window.wp && wp.blocks && wp.blocks.getBlockType('ci/footer') && wp.blocks.getBlockTypes().length > 50);
  const res = await page.evaluate((parts) => {
    const out = { bad: [], names: [] };
    const walk = (slug, b) => { out.names.push(b.name); if (!b.isValid || b.name === 'core/missing') out.bad.push(slug + ': ' + b.name); (b.innerBlocks || []).forEach((x) => walk(slug, x)); };
    Object.keys(parts).forEach((slug) => wp.blocks.parse(parts[slug]).forEach((b) => walk(slug, b)));
    return out;
  }, parts);
  expect(res.bad, 'invalid blocks in the parts').toEqual([]);
  // the school band is ordinary blocks you edit in place
  for (const n of ['ci/header', 'ci/footer', 'core/group', 'core/heading', 'core/paragraph', 'core/buttons', 'core/button']) expect(res.names).toContain(n);
});

test('edits to the header and footer parts show on the site; the buttons still work', async ({ page }) => {
  const h = await admin(page);
  const head = '<!-- wp:ci/header {"find":"Search the site","palPh":"Type to find…","showTheme":false} /-->';
  const foot = (await (await page.request.get(PART('footer') + '?context=edit', { headers: h })).json()).content.raw
    .replace('Programs, resources, and more live on the', 'Everything else is on the')
    .replace('About Us</a>', 'Our school</a>')
    .replace('<!-- wp:ci/footer /-->', '<!-- wp:ci/footer {"about":"A test line \\u003cb\\u003ebold\\u003c/b\\u003e \\u003cscript\\u003ex()\\u003c/script\\u003e","showElse":false} /-->');
  try {
    expect((await page.request.post(PART('header'), { headers: h, data: { content: head } })).status()).toBe(200);
    expect((await page.request.post(PART('footer'), { headers: h, data: { content: foot } })).status()).toBe(200);
    await fresh(page, async (v) => {
      await v.goto('/');
      await expect(v.locator('header .find-btn .lbl')).toHaveText('Search the site');
      await expect(v.locator('#theme-btn')).toHaveCount(0);
      await expect(v.locator('#school-h')).toContainText('Everything else is on the');
      await expect(v.locator('section.school')).toHaveAttribute('aria-labelledby', 'school-h');
      await expect(v.locator('.school a', { hasText: 'Our school' })).toHaveAttribute('target', '_blank');
      const about = v.locator('footer.foot .foot-grid p').first();
      // the <script> goes; its text x() stays up to WordPress 7.1, and wp_kses() drops it too from 7.2
      await expect(about).toHaveText(/^A test line bold\s*(x\(\))?\s*$/);
      await expect(about.locator('b')).toHaveCount(1);
      await expect(about.locator('script')).toHaveCount(0);
      await expect(v.locator('footer.foot h3', { hasText: 'Elsewhere' })).toHaveCount(0);
      // the overlays are there whatever the parts hold: Quick find opens with the part's wording
      await v.locator('header .find-btn').click();
      await expect(v.locator('#pal')).toBeVisible();
      await expect(v.locator('#pal-q')).toHaveAttribute('placeholder', 'Type to find…');
      // its pages are the main menu's links (the menu calls it “Internships for Credit”; the built-in list doesn't)
      await v.locator('#pal-q').fill('internships for credit');
      await expect(v.locator('#pal-list [role=option]', { hasText: 'Internships for Credit' })).toHaveCount(1);
      await v.keyboard.press('Escape');
      await expect(v.locator('#pal')).toBeHidden();
      // a menu panel opens
      await v.setViewportSize({ width: 1280, height: 900 });
      const btn = v.locator('.ng-btn').first();
      await btn.click();
      await expect(btn).toHaveAttribute('aria-expanded', 'true');
    });
  } finally {
    await revert(page, h, 'header');
    await revert(page, h, 'footer');
  }
  await fresh(page, async (v) => {
    await v.goto('/');
    await expect(v.locator('header .find-btn .lbl')).toHaveText('Quick find');
    await expect(v.locator('#theme-btn')).toHaveCount(1);
    await expect(v.locator('#school-h')).toContainText('Programs, resources, and more live on the');
    await expect(v.locator('footer.foot h3', { hasText: 'Elsewhere' })).toHaveCount(1);
    await expect(v.locator('#pal-q')).toHaveAttribute('placeholder', 'Search pages, roles, events…');
  });
});

test('wording saved on the old Header & footer screen moves into the parts once', async ({ page }) => {
  const h = await admin(page);
  try {
    const r = await (await page.request.post('/wp-json/ci-e2e/v1/parts-migrate', {
      data: {
        'Header & footer|Header › Menu button': 'Browse',
        'Header & footer|School band › Heading': 'Moved <i>heading</i>',
        'Header & footer|Footer › Copyright holder': 'The Trustees',
      },
    })).json();
    expect(r.v).toBe(1);
    // the old wording also stays where it was (for a header or footer placed straight in an old customized template)
    expect(r.left).toEqual(expect.arrayContaining(['Header & footer|Header › Menu button']));
    const head = (await (await page.request.get(PART('header') + '?context=edit', { headers: h })).json()).content.raw;
    expect(head).toContain('"menu":"Browse"');
    await fresh(page, async (v) => {
      await v.goto('/');
      await expect(v.locator('#menu-btn')).toHaveText('Browse');
      await expect(v.locator('#school-h')).toHaveText('Moved heading');
      await expect(v.locator('#school-h i')).toHaveText('heading');
      await expect(v.locator('footer.foot .legal')).toContainText('The Trustees');
    });
  } finally {
    await revert(page, h, 'header');
    await revert(page, h, 'footer');
  }
});

test('a page template customized before the parts still shows the whole footer', async ({ page }) => {
  const h = await admin(page);
  const T = '/wp-json/wp/v2/templates/careers-industry//page';
  const old = '<!-- wp:ci/header /-->\n\n<!-- wp:ci/page /-->\n\n<!-- wp:ci/footer /-->';
  try {
    expect((await page.request.post(T, { headers: h, data: { content: old } })).status()).toBe(200);
    await fresh(page, async (v) => {
      await v.goto('/advising/');
      await expect(v.locator('header.hdr')).toHaveCount(1);
      await expect(v.locator('section.school')).toHaveCount(1);
      await expect(v.locator('footer.foot')).toHaveCount(1);
      await expect(v.locator('#pal')).toHaveCount(1);
      // the header placed straight in that template shows the wording saved before 1.24 (the previous test saved it)
      await expect(v.locator('#menu-btn')).toHaveText('Browse');
    });
  } finally {
    await page.request.delete(T + '?force=true', { headers: h });
  }
});

test('pages keep working when the header block is removed from its part', async ({ page }) => {
  const h = await admin(page);
  try {
    expect((await page.request.post(PART('header'), { headers: h, data: { content: '<!-- wp:paragraph -->\n<p>No header here</p>\n<!-- /wp:paragraph -->' } })).status()).toBe(200);
    await fresh(page, async (v) => {
      const errs = [];
      v.on('pageerror', (e) => errs.push(e.message));
      await v.goto('/jobs/');
      await expect(v.locator('#job-list')).toBeVisible();
      await expect(v.locator('header.hdr')).toHaveCount(0);
      await v.mouse.wheel(0, 1200);
      await v.waitForTimeout(400);
      expect(errs).toEqual([]);
    });
  } finally {
    await revert(page, h, 'header');
  }
});
