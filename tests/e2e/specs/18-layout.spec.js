// One page grid on pages built from blocks (1.28.1): sections, wide blocks and the theme's patterns share the same left
// and right edges at every width, and blocks that aren't wide start on that left edge (at most the 760px content width)
// instead of being centred. Centred text, and groups set to centre, stay centred. The editor lays them out the same.
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { login } = require('../helpers');

const pattern = (n) => fs.readFileSync(path.join(__dirname, '../../../careers-industry/patterns/' + n + '.php'), 'utf8').split('?>').slice(1).join('?>').trim();
const sec = (s) => '<!-- wp:ci/section {"s":"' + s + '"} /-->';
const para = (t, cls) => '<!-- wp:paragraph' + (cls ? ' {"className":"' + cls + '"}' : '') + ' -->\n<p' + (cls ? ' class="' + cls + '"' : '') + '>' + t + '</p>\n<!-- /wp:paragraph -->';
const group = (inner, attrs, cls) => '<!-- wp:group ' + JSON.stringify(attrs) + ' -->\n<div class="wp-block-group' + (cls ? ' ' + cls : '') + '">' + inner + '</div>\n<!-- /wp:group -->';

const CONTENT = [
  sec('credit.faq'),
  pattern('split-section'),
  '<!-- wp:heading -->\n<h2 class="wp-block-heading">A plain heading</h2>\n<!-- /wp:heading -->',
  para('A plain paragraph, straight on the page.', 'probe-plain'),
  sec('partners.levels'),
  pattern('faq'),
  pattern('cards'),
  group(para('In a default group.', 'probe-in-group'), { layout: { type: 'constrained' } }),
  group(para('In a wide group.', 'probe-in-wide'), { align: 'wide', layout: { type: 'constrained' } }, 'alignwide'),
  group(para('Centred by choice.', 'probe-centred'), { layout: { type: 'constrained', justifyContent: 'center' } }, 'is-content-justification-center'),
  pattern('navy-band'),
  pattern('text-with-buttons'),
].join('\n\n');

let pg, h;
test.beforeAll(async ({ browser }) => {
  const page = await browser.newPage();
  await login(page, 'admin');
  await page.goto('/wp-admin/');
  h = { 'X-WP-Nonce': (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
  pg = await (await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Layout ' + Date.now(), status: 'publish', content: CONTENT } })).json();
  await page.close();
});
test.afterAll(async ({ browser }) => {
  const page = await browser.newPage();
  await login(page, 'admin');
  await page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
  await page.close();
});

for (const width of [1600, 1440, 1024, 390]) {
  test('one grid at ' + width + 'px', async ({ browser }) => {
    const v = await (await browser.newContext({ viewport: { width, height: 900 } })).newPage();
    await v.goto(pg.link);
    await expect(v.locator('[data-ci-sec="credit.faq"] .faq-item').first()).toBeVisible();
    const m = await v.evaluate(() => {
      const box = (el) => { const r = el.getBoundingClientRect(); return [r.left, r.right]; };
      const content = (el) => { const w = el.querySelector('.wrap'); const r = w.getBoundingClientRect(); const cs = getComputedStyle(w); return [r.left + parseFloat(cs.paddingLeft), r.right - parseFloat(cs.paddingRight)]; };
      const pc = document.querySelector('.wp-block-post-content');
      const textCentre = (el) => { const rg = document.createRange(); rg.selectNodeContents(el); const r = rg.getBoundingClientRect(); return (r.left + r.right) / 2; };
      return {
        sections: [...pc.querySelectorAll(':scope > .ci-mount')].map(content),
        wide: [...pc.querySelectorAll(':scope > .alignwide')].map(box),
        bands: [...pc.querySelectorAll(':scope > .alignfull:not(.ci-mount) > *')].filter((x) => x.getBoundingClientRect().height).map(box),
        plain: ['.probe-plain', '.probe-in-group', '.probe-in-wide', 'h2.wp-block-heading:not([class*=is-style])'].map((s) => box(document.querySelector(s))),
        centred: box(document.querySelector('.probe-centred')),
        centredText: [...[...pc.querySelectorAll(':scope > .is-style-section')].pop().querySelectorAll('.has-text-align-center')].map(textCentre),
        mid: document.documentElement.clientWidth / 2,
      };
    });
    const [L, R] = m.sections[0];
    for (const [l, r] of [...m.sections, ...m.wide, ...m.bands]) {
      expect(Math.abs(l - L), 'left edge ' + l + ' vs ' + L).toBeLessThanOrEqual(1);
      expect(Math.abs(r - R), 'right edge ' + r + ' vs ' + R).toBeLessThanOrEqual(1);
    }
    for (const [l, r] of m.plain) {
      expect(Math.abs(l - L), 'plain block starts on the left edge').toBeLessThanOrEqual(1);
      expect(r - l).toBeLessThanOrEqual(761);
    }
    // a group set to centre stays centred, and centred text stays centred on the page
    expect(Math.abs((m.centred[0] + m.centred[1]) / 2 - m.mid)).toBeLessThanOrEqual(2);
    for (const c of m.centredText) expect(Math.abs(c - m.mid), 'centred text').toBeLessThanOrEqual(2);
    await v.context().close();
  });
}

test('the editor lays blocks out on the same grid', async ({ page }) => {
  await login(page, 'admin');
  await page.setViewportSize({ width: 1600, height: 1000 });
  await page.goto('/wp-admin/post.php?post=' + pg.id + '&action=edit');
  const canvas = page.frameLocator('iframe[name="editor-canvas"]');
  await expect(canvas.locator('.probe-plain')).toBeVisible({ timeout: 30000 });
  const lefts = await canvas.locator('body').evaluate(() => {
    const root = document.querySelector('.is-root-container');
    const wide = root.querySelector(':scope > .alignwide');
    const plain = root.querySelector(':scope > .probe-plain');
    return { wide: wide.getBoundingClientRect().left, plain: plain.getBoundingClientRect().left, width: plain.getBoundingClientRect().width };
  });
  expect(Math.abs(lefts.plain - lefts.wide)).toBeLessThanOrEqual(1);
  expect(lefts.width).toBeLessThanOrEqual(761);
});
