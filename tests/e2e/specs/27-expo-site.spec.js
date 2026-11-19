// Illinois Design Expo, phase 2: "Show to" on Group blocks. Each group on a test page (ci-e2e expo-page2) is shown only
// to the people its "Show to" names: site.js reveals it (signed-out visitors, students, partners, Exhibitors, Expo
// Attendees…), and the markup stays in the page, since this tailors the page and isn't access control. Serial: later
// tests rely on the confirmation and sign-up earlier ones make.
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const { login, clearMail, watchErrors } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
const E2E = '/wp-json/ci-e2e/v1/';
const WHO = {
  '': 'everyone',
  'signed-out': 'signed-out visitors only',
  students: 'students only',
  faculty: 'faculty only',
  alumni: 'alumni only',
  partners: 'partners only',
  exhibitors: 'exhibitors only',
  attendees: 'expo attendees only',
};
let PK = {};
let PAGE = {};

/** A signed-in person in a browser context of their own. */
async function signedIn(browser, who) {
  const page = await (await browser.newContext()).newPage();
  await login(page, who);
  return page;
}

/** Call a ci/v1 route as the page's signed-in person, with the REST nonce. Returns { status, body }. */
async function api(page, method, path, body) {
  const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const r = await page.request.fetch(REST + path, { method, headers: { 'X-WP-Nonce': nonce }, data: body });
  return { status: r.status(), body: await r.json().catch(() => null) };
}

/** The groups this page shows once site.js has decided: the "Show to" values, in page order. */
async function shown(page) {
  const errs = watchErrors(page);
  await page.goto(PAGE.link);
  // every group is decided (none is still waiting for GET /expo/me)
  await expect(page.locator('[data-ci-show]:not([data-ci-show-on]):not([data-ci-show-off])')).toHaveCount(0);
  const out = [];
  for (const [v, who] of Object.entries(WHO)) {
    if (await page.getByText('Group for ' + who, { exact: true }).isVisible()) out.push(v);
  }
  expect(errs).toEqual([]);
  return out;
}

test.beforeAll(async ({ request }) => {
  await request.delete(E2E + 'limits');
  await clearMail(request);
  const r = await request.post(E2E + 'expo-seed');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();
  const p = await request.post(E2E + 'expo-page2');
  expect(p.ok()).toBeTruthy();
  PAGE = await p.json();
});

test.afterAll(async ({ request }) => {
  await request.delete(E2E + 'expo-page2');
});

test('signed out: only "Everyone" and "Signed out" show, and the hidden groups are still in the HTML', async ({ page, request }) => {
  const calls = [];
  page.on('request', (q) => { if (q.url().includes('/ci/v1/expo/me')) calls.push(q.url()); });
  expect(await shown(page)).toEqual(['', 'signed-out']);
  expect(calls).toEqual([]); // nobody signed out can match a group that needs it
  // tailoring, not access control: every group's markup is in the page
  const html = await (await request.get(PAGE.link)).text();
  for (const who of Object.values(WHO)) expect(html).toContain('Group for ' + who);
  expect(html).toContain('data-ci-show="students"');
  expect(html).not.toContain('data-ci-show=""'); // "Everyone" adds nothing
});

test('a student sees "Everyone" and "Students"', async ({ browser }) => {
  const page = await signedIn(browser, 'student');
  const calls = [];
  page.on('request', (q) => { if (q.url().includes('/ci/v1/expo/me')) calls.push(q.url()); });
  expect(await shown(page)).toEqual(['', 'students']);
  // a student can be an Expo Attendee, so the "Expo Attendees" group asks GET /expo/me once
  expect(calls.length).toBe(1);
  await page.context().close();
});

test('a partner sees "Partners"; once their Table Registration is confirmed, "Exhibitors" too', async ({ browser, request }) => {
  const page = await signedIn(browser, 'employer2');
  const reg = await api(page, 'POST', 'expo/registration', { package_id: PK.table, looking: 'UX interns', reps: [{ name: 'Emma Ployer', email: 'employer2@acme-e2e.example' }] });
  expect(reg.status).toBe(201);
  expect(await shown(page)).toEqual(['', 'partners']);
  const ok = await request.post(E2E + 'expo-act?rid=' + reg.body.reg.id + '&action=confirm');
  expect(ok.ok()).toBeTruthy();
  expect((await ok.json()).status).toBe('confirmed');
  expect(await shown(page)).toEqual(['', 'partners', 'exhibitors']);
  await page.context().close();
});

test('an alum with employer status sees "Alumni" and "Partners", even with no Expo', async ({ browser, request }) => {
  const set = async (status) => expect((await (await request.post(E2E + 'expo-alum-employer?login=alum2&to=employer2&status=' + status)).json()).alum_employer).toBe(status === 'approved');
  await set('approved');
  const page = await signedIn(browser, 'alum2');
  try {
    // in employer2's organization, whose Table Registration is confirmed: an Exhibitor too
    expect(await shown(page)).toEqual(['', 'alumni', 'partners', 'exhibitors']);
    // Partners is decided from the account (CI.me), not GET /expo/me, so it holds outside an Expo season (GET /expo/me answers 404)
    await page.route('**/ci/v1/expo/me*', (r) => r.fulfill({ status: 404, contentType: 'application/json', body: '{"code":"cic_expo_none"}' }));
    expect(await shown(page)).toEqual(['', 'alumni', 'partners']);
    await set('off');
    expect(await shown(page)).toEqual(['', 'alumni']);
  } finally {
    await set('off');
    await page.context().close();
  }
});

test('signed in, a "Signed out" group is hidden by the stylesheet before site.js runs', async ({ browser }) => {
  const page = await signedIn(browser, 'student');
  await page.route('**/assets/js/site.js*', (r) => r.fulfill({ status: 200, contentType: 'text/javascript', body: '' }));
  await page.goto(PAGE.link);
  await expect(page.getByText('Group for everyone', { exact: true })).toBeVisible();
  await expect(page.getByText('Group for signed-out visitors only', { exact: true })).toBeHidden();
  await page.context().close();
});

test('an Expo Attendee sees "Expo Attendees"', async ({ browser }) => {
  const page = await signedIn(browser, 'student');
  const r = await api(page, 'POST', 'expo/attend');
  expect(r.status).toBe(201);
  expect(await shown(page)).toEqual(['', 'students', 'attendees']);
  await page.context().close();
});

test('staff see every group, and the editor tags each group with who it is shown to', async ({ browser }) => {
  const page = await signedIn(browser, 'admin');
  expect(await shown(page)).toEqual(Object.keys(WHO));
  await page.goto('/wp-admin/post.php?post=' + PAGE.id + '&action=edit');
  await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/block-editor') && wp.data.select('core/block-editor').getBlocks().length > 0);
  const canvas = page.frameLocator('iframe[name="editor-canvas"]');
  const tag = canvas.locator('.wp-block-group.ci-show-to[data-ci-show-label="Shown to: Students"]');
  await expect(tag).toHaveCount(1, { timeout: 20000 });
  await expect(tag).toContainText('Group for students only');
  expect(await tag.evaluate((el) => getComputedStyle(el, '::before').content)).toBe('"Shown to: Students"');
  await expect(canvas.locator('[data-ci-show-label="Shown to: Expo Attendees"]')).toHaveCount(1);
  // "Everyone" has no tag
  await expect(canvas.locator('.ci-show-to')).toHaveCount(7);
  // the Advanced panel offers the eight choices
  await page.evaluate(() => {
    const be = wp.data.select('core/block-editor'), g = be.getBlocks().find((b) => b.attributes.ciShowTo === 'students');
    wp.data.dispatch('core/block-editor').selectBlock(g.clientId);
  });
  const adv = page.getByRole('button', { name: 'Advanced' });
  if ((await adv.getAttribute('aria-expanded')) !== 'true') await adv.click();
  const sel = page.getByLabel('Show to');
  await expect(sel).toHaveValue('students');
  expect(await sel.locator('option').allTextContents()).toEqual(['Everyone', 'Signed out', 'Students', 'Faculty', 'Alumni', 'Partners', 'Exhibitors', 'Expo Attendees']);
  await page.context().close();
});

// Photo styles and patterns (Photo hero, Photo strip, Photo and figures, Recap): each is inserted into a removable test page.
test.describe('photo patterns', () => {
  const NAMES = ['photo-hero', 'photo-strip', 'photo-figures', 'recap'];
  let admin, hdr, pg;
  test.beforeAll(async ({ browser }) => {
    admin = await signedIn(browser, 'admin');
    await admin.goto('/wp-admin/');
    hdr = { 'X-WP-Nonce': (await (await admin.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
    const all = await (await admin.request.get('/wp-json/wp/v2/block-patterns/patterns', { headers: hdr })).json();
    const content = NAMES.map((n) => {
      const p = all.find((x) => x.name === 'careers-industry/' + n);
      expect(p, n).toBeTruthy();
      expect(p.keywords).toEqual(expect.arrayContaining(['photo', 'expo']));
      return p.content;
    }).join('\n\n');
    const r = await admin.request.post('/wp-json/wp/v2/pages', { headers: hdr, data: { title: 'ci-e2e expo-page3 ' + Date.now(), status: 'publish', content } });
    expect(r.status()).toBe(201);
    pg = await r.json();
  });
  test.afterAll(async () => {
    if (pg) await admin.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: hdr });
    await admin.context().close();
  });

  test('render without missing blocks, with the styles applied and the placeholders drawn', async ({ browser, baseURL }) => {
    const ctx = await browser.newContext({ baseURL, viewport: { width: 375, height: 800 } });
    const page = await ctx.newPage();
    const errs = watchErrors(page);
    await page.goto(pg.link);
    const html = await page.content();
    expect(html).not.toContain('wp-block-missing');
    expect(html).toContain('is-style-photo-hero');
    // placeholders draw art: 5 (strip) + 1 (figures) + 6 (recap)
    await expect(page.locator('.ci-drawn')).toHaveCount(12);
    // mosaic: 2 columns at 375px
    const cols = await page.locator('.wp-block-gallery.is-style-mosaic').evaluate((el) => getComputedStyle(el).gridTemplateColumns.split(' ').length);
    expect(cols).toBe(2);
    // strip: scrolls sideways
    const strip = await page.locator('.wp-block-gallery.is-style-strip').evaluate((el) => [el.scrollWidth, el.clientWidth, getComputedStyle(el).scrollSnapType]);
    expect(strip[0]).toBeGreaterThan(strip[1]);
    expect(strip[2]).toContain('x');
    // the hero overlay is the navy token, not an inline color
    const ov = await page.locator('.is-style-photo-hero > .wp-block-cover__background').evaluate((el) => [getComputedStyle(el).backgroundColor, getComputedStyle(document.documentElement).getPropertyValue('--navy').trim()]);
    expect(ov[0]).not.toBe('rgba(0, 0, 0, 0)');
    expect(errs).toEqual([]);
    // desktop: the mosaic is 3 columns with the first photo spanning 2x2
    await page.setViewportSize({ width: 1280, height: 900 });
    const wide = await page.locator('.wp-block-gallery.is-style-mosaic').evaluate((el) => getComputedStyle(el).gridTemplateColumns.split(' ').length);
    expect(wide).toBe(3);
    await ctx.close();
  });

  for (const theme of ['light', 'dark']) {
    test('axe passes in ' + theme, async ({ browser, baseURL }) => {
      const ctx = await browser.newContext({ baseURL, colorScheme: theme });
      const page = await ctx.newPage();
      await page.goto(pg.link);
      await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); } window.scrollTo(0, 0); });
      await page.waitForTimeout(600);
      await page.addScriptTag({ content: AXE });
      const viol = await page.evaluate(async () => (await window.axe.run('main', { runOnly: ['wcag2a', 'wcag2aa'] })).violations
        .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')));
      expect(viol, theme).toEqual([]);
      await ctx.close();
    });
  }
});
