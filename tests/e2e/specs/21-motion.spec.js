// Motion on blocks (1.32.0): on pages built from blocks the site's motion comes back from block styles (and from the
// classes pages converted before 1.32.0 already have): the hero's rising lines, the year-by-year meter, cards that
// stack on scroll, the drawing timeline, the steps line, counting figures, marquees, floating shapes and drawn art.
const { test, expect } = require('@playwright/test');
const { login, watchErrors, restNonce } = require('../helpers');

const conv = async (request, view) => (await (await request.get('/wp-json/ci-e2e/v1/convert/' + view)).json()).content;
let h;
async function admin(page) {
  await login(page, 'admin');
  await page.goto('/wp-admin/');
  h = { 'X-WP-Nonce': await restNonce(page) };
}
async function makePage(page, content) {
  return (await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Motion ' + Date.now(), status: 'publish', content } })).json();
}
const drop = (page, pg) => page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: h });
/** Scroll with the wheel until the element is near the top of the window, as a person would. */
async function scrollTo(v, sel) {
  const target = await v.evaluate((s) => document.querySelector(s).getBoundingClientRect().top + scrollY - 250, sel);
  for (let y = await v.evaluate(() => scrollY); y < target; y += 150) { await v.mouse.wheel(0, 150); await v.waitForTimeout(25); }
  await v.waitForTimeout(700);
}

test('the home page: rising headline, the year-by-year meter and the stacking cards', async ({ page, browser, baseURL }) => {
  await admin(page);
  const pg = await makePage(page, await conv(page.request, 'home'));
  try {
    const v = await (await browser.newContext({ baseURL, viewport: { width: 1280, height: 900 } })).newPage();
    const errs = watchErrors(v);
    await v.goto(pg.link);
    await expect(v.locator('.ci-hero h1 .ln')).toHaveCount(3);
    await expect(v.locator('.ci-hero h1 .swash')).toHaveCount(1);
    await expect(v.locator('#pnum')).toHaveText('01');
    await expect(v.locator('.ticks button')).toHaveCount(5);
    await scrollTo(v, '.chapter:nth-child(3)');
    await expect(v.locator('#pnum')).toHaveText('03');
    await expect(v.locator('.chapter.dim')).toHaveCount(4);
    await expect(v.locator('.stack .scard')).toHaveCount(5);
    await expect(v.locator('.stack .meterbar')).toHaveCount(5);
    await scrollTo(v, '.stack .scard:nth-child(3)');
    expect(await v.locator('.stack .scard').first().evaluate((c) => c.style.transform)).toMatch(/scale\(0\.9/);
    expect(errs).toEqual([]);
    await v.context().close();
  } finally {
    await drop(page, pg);
  }
});

test('the stacking cards look as the site drew them and stay inside their section (1.32.1)', async ({ page, browser, baseURL }) => {
  await admin(page);
  const home = await makePage(page, await conv(page.request, 'home'));
  // the partners page: beside its heading (as the home page's cards were converted before 1.32.1)
  const partners = await makePage(page, await conv(page.request, 'partners'));
  try {
    const v = await (await browser.newContext({ baseURL, viewport: { width: 1280, height: 900 } })).newPage();
    const errs = watchErrors(v);
    for (const [pg, aside] of [[home, false], [partners, true]]) {
      await v.goto(pg.link);
      const cards = v.locator('.stack .scard');
      await expect(cards).toHaveCount(5);
      // the site's card: its text in one column, its button beside it, sticking a little lower than the last
      expect(await cards.evaluateAll((cs) => cs.map((c) => [getComputedStyle(c).position, getComputedStyle(c).flexDirection, !!c.querySelector(':scope > .tx > h3'), !!c.querySelector(':scope > a.btn.solid'), getComputedStyle(c.querySelector('.tm')).textTransform]))).toEqual(Array(5).fill(['sticky', 'row', true, true, 'uppercase']));
      expect(await v.locator('.stack').evaluate((s) => s.classList.contains('stack-aside'))).toBe(aside);
      if (!aside) await expect(v.locator('.ci-band.is-style-band-navy .stack')).toHaveCount(1); // the home page's navy band
      await v.locator('.stack .scard').first().locator('a.btn').click({ trial: true });
      // scrolled past: the last card ends inside the stack, and what follows starts below it
      await scrollTo(v, '.stack .scard:last-child');
      for (let i = 0; i < 8; i++) { await v.mouse.wheel(0, 150); await v.waitForTimeout(25); }
      await v.waitForTimeout(500);
      const r = await v.evaluate(() => {
        const s = document.querySelector('.stack'), last = s.lastElementChild.getBoundingClientRect(), sec = s.closest('.alignwide, .alignfull');
        const top = sec.closest('.alignfull') || sec, next = top.nextElementSibling;
        return { stack: s.getBoundingClientRect().bottom, last: last.bottom, next: next ? next.getBoundingClientRect().top : Infinity };
      });
      expect(r.last).toBeLessThanOrEqual(r.stack + 1);
      expect(r.next).toBeGreaterThanOrEqual(r.stack);
    }
    expect(errs).toEqual([]);
    await v.context().close();
  } finally {
    for (const pg of [home, partners]) await drop(page, pg);
  }
});

test('partners and credit: the timeline draws, drawn art stands in for placeholders, figures count, steps light up', async ({ page, browser, baseURL }) => {
  await admin(page);
  const partners = await makePage(page, await conv(page.request, 'partners'));
  const credit = await makePage(page, await conv(page.request, 'credit'));
  try {
    const v = await (await browser.newContext({ baseURL, viewport: { width: 1280, height: 900 } })).newPage();
    const errs = watchErrors(v);
    await v.goto(partners.link);
    await expect(v.locator('.timeline .tstep')).toHaveCount(5);
    await expect(v.locator('ul.is-style-timeline')).toBeHidden();
    await scrollTo(v, '.timeline');
    await expect(v.locator('.timeline')).toHaveClass(/go/);
    await expect(v.locator('.wp-block-image .art.ci-drawn')).toHaveCount(3);
    await v.goto(credit.link);
    await expect(v.locator('p.is-style-big-number').first()).toHaveText('30+', { timeout: 5000 });
    await expect(v.locator('p.is-style-big-number').nth(1)).toHaveText('3.3');
    await scrollTo(v, '.ci-steps-live');
    await expect(v.locator('.ci-steps-live > li.lit').first()).toBeVisible();
    expect(await v.locator('.ci-steps-line span').evaluate((s) => s.style.transform)).toMatch(/scaleY\(0\.[1-9]|scaleY\(1/);
    expect(errs).toEqual([]);
    await v.context().close();
  } finally {
    await drop(page, partners);
    await drop(page, credit);
  }
});

test('a page converted before 1.32.0 gets its motion back without converting again', async ({ page, browser, baseURL }) => {
  await admin(page);
  // the home page as 1.31.0 wrote it: split columns, plain tiles and a plain heading (only the converter's classes)
  const old = (await conv(page.request, 'home')).replace(/"className":"is-style-path"/g, '"className":"is-style-split"').replace(/is-style-path/g, 'is-style-split')
    .replace(/"className":"is-style-stack ci-ways"/g, '"className":"ci-ways"').replace(/is-style-stack /g, '').replace(/,"className":"is-style-rising"/g, '').replace(/ is-style-rising/g, '');
  expect(old).not.toMatch(/is-style-(path|stack|rising)/);
  const pg = await makePage(page, old);
  try {
    const v = await (await browser.newContext({ baseURL, viewport: { width: 1280, height: 900 } })).newPage();
    await v.goto(pg.link);
    await expect(v.locator('.ci-hero h1 .ln')).toHaveCount(3);
    await expect(v.locator('#pnum')).toBeVisible();
    await expect(v.locator('.stack .scard')).toHaveCount(5);
    await v.context().close();
  } finally {
    await drop(page, pg);
  }
});

test('the styles are in the editor, a marquee list moves, and people who turn motion off see it all still', async ({ page, browser, baseURL }) => {
  await admin(page);
  await page.goto('/wp-admin/post-new.php?post_type=page');
  await page.waitForFunction(() => window.wp && wp.blocks && wp.data.select('core/blocks').getBlockStyles('core/list').length > 3);
  const styles = await page.evaluate(() => ({
    list: wp.data.select('core/blocks').getBlockStyles('core/list').map((s) => s.name),
    columns: wp.data.select('core/blocks').getBlockStyles('core/columns').map((s) => s.name),
    group: wp.data.select('core/blocks').getBlockStyles('core/group').map((s) => s.name),
    heading: wp.data.select('core/blocks').getBlockStyles('core/heading').map((s) => s.name),
  }));
  expect(styles.list).toEqual(expect.arrayContaining(['timeline', 'marquee']));
  expect(styles.columns).toContain('path');
  expect(styles.group).toContain('stack');
  expect(styles.heading).toContain('rising');
  const marquee = '<!-- wp:list {"className":"is-style-marquee"} -->\n<ul class="wp-block-list is-style-marquee"><!-- wp:list-item -->\n<li>Studio One</li>\n<!-- /wp:list-item -->\n\n<!-- wp:list-item -->\n<li>Studio Two</li>\n<!-- /wp:list-item --></ul>\n<!-- /wp:list -->';
  const pg = await makePage(page, marquee + '\n\n' + (await conv(page.request, 'credit')));
  try {
    const v = await (await browser.newContext({ baseURL })).newPage();
    await v.goto(pg.link);
    await expect(v.locator('.marquee .marquee-track span').first()).toHaveText('Studio One');
    expect(await v.locator('.marquee-track').evaluate((t) => getComputedStyle(t).animationName)).not.toBe('none');
    await v.context().close();
    // motion off: figures show their values at once, nothing is left hidden, no errors
    const r = await (await browser.newContext({ baseURL, reducedMotion: 'reduce' })).newPage();
    const errs = watchErrors(r);
    await r.goto(pg.link);
    await expect(r.locator('p.is-style-big-number').first()).toHaveText('30+');
    expect(await r.locator('[data-reveal].pending').count()).toBe(0);
    expect(errs).toEqual([]);
    await r.context().close();
  } finally {
    await drop(page, pg);
  }
});

test('headings have no italic accent: a saved <i> in a heading is dropped, and an italic word in a Rising headline stays upright', async ({ page, browser, baseURL }) => {
  await admin(page);
  const attrs = JSON.stringify({ s: 'home.path', t: { 'Home|The path, year by year › Heading': 'The path,<br><i>year by year.</i>' } }).replace(/--/g, '\\u002d\\u002d').replace(/</g, '\\u003c').replace(/>/g, '\\u003e').replace(/&/g, '\\u0026');
  const sec = await makePage(page, '<!-- wp:ci/section ' + attrs + ' /-->');
  const rising = await makePage(page, '<!-- wp:heading {"level":2,"className":"is-style-rising"} -->\n<h2 class="wp-block-heading is-style-rising">Get <em>feedback</em> on <i>your</i> work</h2>\n<!-- /wp:heading -->');
  try {
    const v = await (await browser.newContext({ baseURL, viewport: { width: 1280, height: 900 } })).newPage();
    const errs = watchErrors(v);
    await v.goto(sec.link);
    const hd = v.locator('.path-aside h2').first();
    await expect(hd).toHaveText('The path, year by year.'); // the saved <br> is a space now that the default is plain text
    await expect(hd).not.toContainText('<i>');
    expect(await hd.locator('i, em').count()).toBe(0);
    expect(await hd.evaluate((h) => getComputedStyle(h).fontStyle)).toBe('normal');
    await v.goto(rising.link);
    const h2 = v.locator('h2.is-style-rising');
    await expect(h2).toContainText('Get feedback on your work');
    for (const w of ['em', 'i']) expect(await h2.locator(w).evaluate((e) => getComputedStyle(e).fontStyle)).toBe('normal');
    expect(await h2.locator('.swash').count()).toBe(0);
    expect(errs).toEqual([]);
    await v.context().close();
  } finally {
    await drop(page, sec);
    await drop(page, rising);
  }
});
