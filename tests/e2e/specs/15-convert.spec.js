// Converting pages made of sections into ordinary blocks (Site Content › Convert pages): every page's converted blocks
// are valid; a preview saves nothing; a converted page looks like the original (its headings in the same places) and
// its live parts still work; its snapshot covers the parts among the blocks; Restore puts the original back.
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const { login, restNonce } = require('../helpers');

const VIEWS = ['home', 'jobs', 'credit', 'events', 'portfolio', 'resume', 'advising', 'pathways', 'partners', 'contact', 'expo', 'employers', 'community', 'alumni', 'workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips'];
const conv = async (request, view) => (await request.get('/wp-json/ci-e2e/v1/convert/' + view)).json();
const pageId = async (request, view) => (await (await request.get('/wp-json/ci-e2e/v1/page/' + view)).json()).id;
/** The <main> the server sends, read without running any script. */
async function serverMain(request, path) {
  const html = await (await request.get(path, { headers: { 'Cache-Control': 'no-cache' } })).text();
  const m = html.match(/<main id="view"[\s\S]*?<\/main>/);
  return m ? m[0] : '';
}
/** Where each section heading sits, and where the page ends. */
const layout = (page) => page.evaluate(() => {
  const top = (e) => Math.round(e.getBoundingClientRect().top + scrollY);
  const main = document.querySelector('#view');
  return { h2: [...main.querySelectorAll('h2')].filter((e) => e.offsetParent).map((e) => [e.textContent.trim().slice(0, 24), top(e)]), end: Math.round(main.getBoundingClientRect().bottom + scrollY) };
});
/** WCAG 2 A/AA problems in the page's main area. */
async function axe(page) {
  await page.addScriptTag({ content: AXE });
  return page.evaluate(async () => (await window.axe.run('main', { runOnly: ['wcag2a', 'wcag2aa'] })).violations
    .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')));
}
async function adminForm(page, label) {
  await page.goto('/wp-admin/admin.php?page=ci-convert');
  if (/Restore/.test(label)) page.once('dialog', (d) => d.accept());
  await Promise.all([page.waitForNavigation(), page.locator('button', { hasText: label }).first().click()]);
  await expect(page.locator('.notice-success, .notice-error').first()).toBeVisible();
}

test.describe.configure({ mode: 'serial' }); // converting changes the pages the other tests read

// the sections the Site tour points at (data-sec), by page: each is a group block that keeps its id (ciSec) or a live feature
const TOUR_SECS = { community: 'community.ways', alumni: 'alumni.help', jobs: 'jobs.board', events: 'events.season', advising: 'advising.times', resume: 'resume.guide', pathways: 'pathways.programs' };
// pages with a section that was animated or drawn (1.30.0: static blocks now, so they're laid out differently)
const DRAWN = ['home', 'events', 'partners', 'expo', 'community', 'exhibitions', 'reviews'];

test('every page converts to valid blocks, with its live parts as features', async ({ page, request }) => {
  await login(page, 'admin');
  const all = {};
  for (const v of VIEWS) all[v] = await conv(request, v);
  // everything becomes blocks (1.29.0): a section's heading and intro too, around its live part (a feature: the
  // section block with c, drawing only that part)
  expect(all.credit.converted).toEqual(expect.arrayContaining(['credit.head', 'credit.glance', 'credit.steps', 'credit.apply', 'credit.count', 'credit.faq']));
  // nothing is left whole: every section is blocks, with features for the live parts
  for (const v of VIEWS) expect(all[v].kept, v).toEqual([]);
  // the drawn art is an image block with a placeholder to replace
  expect(all.partners.content).toContain('<!-- wp:image');
  expect(all.partners.content).toContain('assets/patterns/placeholder.svg');
  expect(all.credit.content).toContain('<!-- wp:ci/section {"s":"credit.apply","c":true} /-->');
  expect(all.jobs.content).toContain('"s":"jobs.board","c":true');
  expect(all.contact.content).toContain('"s":"contact.form","c":true');
  // Site tour targets (Decision 19): a section written as a group keeps its id as ciSec; a live part keeps its section block
  expect(all.community.content).toContain('"ciSec":"community.ways"');
  expect(all.alumni.content).toContain('"ciSec":"alumni.help"');
  for (const [view, id] of [['jobs', 'jobs.board'], ['events', 'events.season'], ['advising', 'advising.times'], ['resume', 'resume.guide'], ['pathways', 'pathways.programs'], ['expo', 'expo.register']]) {
    expect(all[view].content, view + ': ' + id).toContain('"s":"' + id + '","c":true');
  }
  // the feature's number is its heading's eyebrow, a block (2.2 between 2.1 and 2.3)
  expect(all.credit.content).toMatch(/is-style-eyebrow">2\.2<\/p>[\s\S]*?Can I apply\?<[\s\S]*?"s":"credit\.apply","c":true/);
  // headings from wording have no italics, even where the original has them (only the hero's third line is <em>, which
  // the site draws upright with the swash). The Expo's Recap and Questions headings are written in expo-pages.php, not
  // wording: their <em> is left for the copy revision's later phases (CSS draws it upright).
  const fixed = ['Last year in <em>photos</em>', 'Good to <em>know</em>'];
  for (const v of VIEWS) for (const h of all[v].content.match(/<h[1-6][^>]*>[\s\S]*?<\/h[1-6]>/g) || []) if (!fixed.some((x) => h.includes(x))) expect(h.replace(/<br><em>[^<]*<\/em><\/h1>$/, '</h1>'), v).not.toMatch(/<(i|em)[\s>]/);
  await page.goto('/wp-admin/post-new.php?post_type=page');
  await page.waitForFunction(() => window.wp && wp.blocks && wp.blocks.getBlockType('ci/section') && wp.blocks.getBlockTypes().length > 50);
  const bad = await page.evaluate((all) => {
    const out = [];
    const walk = (v, b) => { if (!b.isValid || b.name === 'core/missing') out.push(v + ': ' + b.name + ' ' + (b.originalContent || '').slice(0, 80)); (b.innerBlocks || []).forEach((x) => walk(v, x)); };
    Object.keys(all).forEach((v) => wp.blocks.parse(all[v].content).forEach((b) => walk(v, b)));
    return out;
  }, all);
  expect(bad, 'invalid blocks in converted pages').toEqual([]);
});

test('a converted page looks like the original and its live parts work; Restore puts it back', async ({ page, request, browser, baseURL }) => {
  test.setTimeout(120000);
  await login(page, 'admin');
  const id = await pageId(request, 'credit');
  const before = (await (await page.request.get('/wp-json/wp/v2/pages/' + id + '?context=edit', { headers: { 'X-WP-Nonce': await restNonce(page) } })).json()).content.raw;
  const visitor = await browser.newContext({ baseURL, reducedMotion: 'reduce' });
  const v = await visitor.newPage();
  await v.goto('/internship-credit/');
  await v.waitForTimeout(800);
  const live = await layout(v);

  // the preview: converted, nothing saved
  await page.goto('/wp-admin/admin.php?page=ci-convert');
  const row = page.locator('tr', { hasText: 'Internships for Credit' });
  const preview = await row.locator('a', { hasText: 'Preview' }).getAttribute('href');
  const p2 = await page.context().newPage();
  await p2.goto(preview);
  await expect(p2.locator('#view.ci-native')).toHaveCount(1);
  await expect(p2.locator('.ci-conv-note')).toBeVisible();
  await p2.close();
  expect(await serverMain(request, '/internship-credit/')).toContain('data-view="credit"');
  expect(await serverMain(request, '/internship-credit/')).not.toContain('ci-native');

  try {
    await Promise.all([page.waitForNavigation(), row.locator('button', { hasText: 'Convert' }).click()]);
    await expect(page.locator('.notice-success')).toContainText('Converted 1 page');
    // WordPress draws it: the headings, steps and questions are in the page before any script runs
    const main = await serverMain(request, '/internship-credit/');
    expect(main).toContain('ci-native');
    expect(main).toMatch(/How to apply</);
    expect(main).toContain('wp-block-details is-style-faq');
    expect(main).toContain('data-ci-sec="credit.apply"');

    await v.goto('/internship-credit/');
    await v.waitForTimeout(800);
    const now = await layout(v);
    // the same sections, in the same places (within a few pixels), and the page the same length
    expect(now.h2.map((x) => x[0])).toEqual(live.h2.map((x) => x[0]));
    now.h2.forEach((x, i) => expect(Math.abs(x[1] - live.h2[i][1]), x[0]).toBeLessThanOrEqual(12));
    expect(Math.abs(now.end - live.end)).toBeLessThanOrEqual(12);
    // the eligibility checker is a feature beside its heading blocks, numbered as before, and still works
    await expect(v.locator('.wp-block-columns:has([data-ci-sec="credit.apply"]) .is-style-eyebrow')).toHaveText('2.2');
    await expect(v.locator('[data-ci-sec="credit.apply"] h2')).toHaveCount(0);
    await v.locator('[data-elig="0"]').check({ force: true });
    await v.locator('[data-elig="1"]').check({ force: true });
    await v.locator('[data-elig="2"]').check({ force: true });
    await expect(v.locator('#elig-result')).toHaveClass(/ok/);
    // questions open and close (core Details)
    await v.locator('.wp-block-details summary').nth(1).click();
    await expect(v.locator('.wp-block-details').nth(1)).toHaveAttribute('open', '');

    // its snapshot covers the section among the blocks: visitors without JavaScript see it
    // (taken as Site Content › Page snapshots does: the page opened with a capture link, as an Administrator)
    await page.goto('/wp-admin/admin.php?page=ci-snapshots');
    const nonce = (await page.content()).match(/ci_snapshot=([a-f0-9]+)/)[1];
    const cap = await page.context().newPage();
    await Promise.all([cap.waitForResponse((r) => r.url().includes('/ci/v1/snapshot') && r.request().method() === 'POST'), cap.goto('/internship-credit/?ci_snapshot=' + nonce)]);
    await cap.close();
    await page.reload();
    await expect(page.locator('tbody tr', { hasText: 'Internships for Credit' }).locator('.st')).toHaveText(/Up to date/);
    const snapped = await serverMain(request, '/internship-credit/');
    expect(snapped).toContain('elig-result');
    expect(snapped).not.toContain('needs JavaScript');
  } finally {
    await visitor.close();
    await adminForm(page, 'Restore');
  }
  const nonce = await restNonce(page);
  const after = (await (await page.request.get('/wp-json/wp/v2/pages/' + id + '?context=edit', { headers: { 'X-WP-Nonce': nonce } })).json()).content.raw;
  expect(after).toBe(before);
  expect(await serverMain(request, '/internship-credit/')).not.toContain('ci-native');
});

test('a draft page made of sections can be previewed converted', async ({ page, request }) => {
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const credit = (await (await page.request.get('/wp-json/wp/v2/pages/' + await pageId(request, 'credit') + '?context=edit', { headers: { 'X-WP-Nonce': nonce } })).json()).content.raw;
  const r = await page.request.post('/wp-json/wp/v2/pages', { headers: { 'X-WP-Nonce': nonce }, data: { title: 'Draft sections ' + Date.now(), status: 'draft', content: credit } });
  const d = await r.json();
  try {
    await page.goto('/wp-admin/admin.php?page=ci-convert');
    const href = await page.locator('tr', { hasText: d.title.raw }).locator('a', { hasText: 'Preview' }).getAttribute('href');
    const p2 = await page.context().newPage();
    const res = await p2.goto(href);
    expect(res.status()).toBe(200);
    await expect(p2.locator('#view.ci-native')).toHaveCount(1);
    await expect(p2.locator('.wp-block-details.is-style-faq').first()).toBeVisible();
    await p2.close();
  } finally {
    await page.request.delete('/wp-json/wp/v2/pages/' + d.id + '?force=true', { headers: { 'X-WP-Nonce': nonce } });
  }
});

test('converting every page: each looks like it did, without errors; Restore all puts them back', async ({ page, request, browser, baseURL }) => {
  test.setTimeout(240000);
  await login(page, 'admin');
  const visitor = await browser.newContext({ baseURL, reducedMotion: 'reduce' });
  const v = await visitor.newPage();
  const errors = [];
  v.on('pageerror', (e) => errors.push(v.url() + ': ' + e.message));
  const paths = {};
  for (const view of VIEWS) {
    const id = await pageId(request, view);
    paths[view] = new URL((await (await request.get('/wp-json/wp/v2/pages/' + id + '?_fields=link')).json()).link).pathname;
  }
  const before = {};
  for (const view of VIEWS) { await v.goto(paths[view]); await v.waitForTimeout(500); before[view] = await layout(v); }
  try {
    await adminForm(page, 'Convert all');
    await expect(page.locator('.notice-success')).toContainText('Converted ' + VIEWS.length + ' pages');
    for (const view of VIEWS) {
      await v.goto(paths[view]);
      await v.waitForTimeout(500);
      await expect(v.locator('#view.ci-native'), view).toHaveCount(1);
      const now = await layout(v);
      if (DRAWN.includes(view)) {
        // every section heading is still there, in order (a drawn headline, like the Expo banner's, is now a heading too)
        const names = now.h2.map((x) => x[0]);
        let at = -1;
        for (const h of before[view].h2.map((x) => x[0])) { at = names.indexOf(h, at + 1); expect(at, view + ': ' + h).toBeGreaterThan(-1); }
      } else {
        expect(now.h2.map((x) => x[0]), view).toEqual(before[view].h2.map((x) => x[0]));
      }
      // pages with a section that was animated or drawn have the same sections but a new layout (static blocks)
      if (!DRAWN.includes(view)) {
        now.h2.forEach((x, i) => expect(Math.abs(x[1] - before[view].h2[i][1]), view + ': ' + x[0]).toBeLessThanOrEqual(16));
        expect(Math.abs(now.end - before[view].end), view + ' length').toBeLessThanOrEqual(16);
      }
      expect(await axe(v), view + ' (light)').toEqual([]);
      // the Site tour's target is still there once (Decision 19): a group block carrying its id, or the section's own live part
      if (TOUR_SECS[view]) {
        const t = v.locator('[data-sec="' + TOUR_SECS[view] + '"]');
        await expect(t, view + ': ' + TOUR_SECS[view]).toHaveCount(1);
        if (['community', 'alumni'].includes(view)) {
          await expect(t, view).toHaveClass(/wp-block-group/);
          await expect(v.locator('[data-ci-sec="' + TOUR_SECS[view] + '"]'), view).toHaveCount(0);
        }
      }
    }
    expect(errors).toEqual([]);
    // an editor save keeps it (the server registers ciSec on every block, so the editor reads it and writes it back):
    // open the converted Community page, write its blocks back as the editor holds them, save
    await page.goto('/wp-admin/post.php?post=' + (await pageId(request, 'community')) + '&action=edit');
    await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId() && wp.blocks.getBlockType('core/group'));
    await page.evaluate(async () => {
      wp.data.dispatch('core/editor').editPost({ content: wp.blocks.serialize(wp.data.select('core/block-editor').getBlocks()) });
      await wp.data.dispatch('core/editor').savePost();
    });
    await v.goto(paths.community);
    await v.waitForTimeout(500);
    await expect(v.locator('[data-sec="community.ways"]'), 'community.ways after an editor save').toHaveCount(1);
    // and in dark mode
    const dark = await browser.newContext({ baseURL, reducedMotion: 'reduce', colorScheme: 'dark' });
    const d = await dark.newPage();
    for (const view of ['credit', 'partners', 'employers', 'expo', 'workshops']) {
      await d.goto(paths[view]);
      await d.waitForTimeout(500);
      expect(await axe(d), view + ' (dark)').toEqual([]);
    }
    await dark.close();
  } finally {
    await visitor.close();
    await adminForm(page, 'Restore all');
  }
  await page.goto('/wp-admin/admin.php?page=ci-convert');
  await expect(page.locator('h2', { hasText: 'Converted' })).toHaveCount(0);
  // after Restore the theme draws each section again, with its data-sec
  const back = await browser.newContext({ baseURL, reducedMotion: 'reduce' });
  const b = await back.newPage();
  try {
    for (const view of Object.keys(TOUR_SECS)) {
      await b.goto(paths[view]);
      await b.waitForTimeout(500);
      await expect(b.locator('#view.ci-native'), view).toHaveCount(0);
      await expect(b.locator('[data-sec="' + TOUR_SECS[view] + '"]'), view + ': ' + TOUR_SECS[view]).toHaveCount(1);
    }
  } finally {
    await back.close();
  }
});
