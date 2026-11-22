// Illinois Design Expo, phase 2: "Show to" on Group blocks. Each group on a test page (ci-e2e expo-page2) is shown only
// to the people its "Show to" names: site.js reveals it (signed-out visitors, students, partners, Exhibitors, Expo
// Attendees…), and the markup stays in the page, since this tailors the page and isn't access control. Serial: later
// tests rely on the confirmation and sign-up earlier ones make.
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const { login, clearMail, watchErrors, waitForMail, linkIn, leaveDashboard, runCron } = require('../helpers');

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
  presenters: 'presenters only',
};
let PK = {};
let PAGE = {};

/** WCAG 2 A/AA problems in the page's main area, once it has drawn and scrolled through. */
async function axe(page) {
  await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); } window.scrollTo(0, 0); });
  await page.waitForTimeout(600);
  await page.addScriptTag({ content: AXE });
  return page.evaluate(async () => (await window.axe.run('main', { runOnly: ['wcag2a', 'wcag2aa'] })).violations
    .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')));
}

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
  // this page's requests only (signing in lands on Your Account, whose My Expo card asks too)
  page.on('request', (q) => { if (q.url().includes('/ci/v1/expo/me') && q.frame().url().startsWith(PAGE.link)) calls.push(q.url()); });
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

test('an accepted Panelist sees "Presenters" (and "Faculty", "Expo Attendees"); a student does not', async ({ browser, request }) => {
  const seed = await request.post(E2E + 'expo-presenter?login=faculty2');
  expect(seed.ok()).toBeTruthy();
  const { person } = await seed.json();
  const page = await signedIn(browser, 'faculty2');
  const stu = await signedIn(browser, 'student');
  try {
    expect(await shown(page)).toEqual(['', 'faculty', 'attendees', 'presenters']);
    expect((await api(page, 'GET', 'expo/me')).body.presenter).toBe(true);
    expect(await shown(stu)).toEqual(['', 'students', 'attendees']);
  } finally {
    await request.delete(E2E + 'expo-presenter?person=' + person);
    await page.context().close();
    await stu.context().close();
  }
});

test('staff see every group, and the editor tags each group with who it is shown to', async ({ browser }) => {
  const page = await signedIn(browser, 'admin');
  expect(await shown(page)).toEqual(Object.keys(WHO));
  await page.goto('/wp-admin/post.php?post=' + PAGE.id + '&action=edit');
  await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/block-editor') && wp.data.select('core/block-editor').getBlocks().length > 0);
  await page.evaluate(() => { wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); }); // the first-run guide covers the panel
  const canvas = page.frameLocator('iframe[name="editor-canvas"]');
  const tag = canvas.locator('.wp-block-group.ci-show-to[data-ci-show-label="Shown to: Students"]');
  await expect(tag).toHaveCount(1, { timeout: 20000 });
  await expect(tag).toContainText('Group for students only');
  expect(await tag.evaluate((el) => getComputedStyle(el, '::before').content)).toBe('"Shown to: Students"');
  await expect(canvas.locator('[data-ci-show-label="Shown to: Expo Attendees"]')).toHaveCount(1);
  // "Everyone" has no tag
  await expect(canvas.locator('.ci-show-to')).toHaveCount(8);
  // the Advanced panel offers the nine choices
  await page.evaluate(() => {
    const be = wp.data.select('core/block-editor'), g = be.getBlocks().find((b) => b.attributes.ciShowTo === 'students');
    wp.data.dispatch('core/block-editor').selectBlock(g.clientId);
  });
  const adv = page.getByRole('button', { name: 'Advanced' });
  if ((await adv.getAttribute('aria-expanded')) !== 'true') await adv.click();
  const sel = page.getByLabel('Show to');
  await expect(sel).toHaveValue('students');
  expect(await sel.locator('option').allTextContents()).toEqual(['Everyone', 'Signed out', 'Students', 'Faculty', 'Alumni', 'Partners', 'Exhibitors', 'Expo Attendees', 'Presenters']);
  await page.context().close();
});

// The Expo features of phase 2 on a removable test page: Expo status, Expo sign-up, Attending students, Expo menu and
// Representative's table. Each changes with the viewer. Its own Expo: Acme Labs (employer2) is confirmed at table A7
// with a Representative who has no account; Beta Co (employer4) is pending; Ada (student) shares her profile.
test.describe('status, sign-up, attending students, menu and Representative features', () => {
  const FEATURES = ['menu', 'status', 'signup', 'attendees', 'rep'];
  const sec = (page, id) => page.locator('[data-ci-sec="expo.' + id + '"]');
  let admin, hdr, pg;
  const MENU = ['Overview', 'Exhibitors', 'Program', 'For partners', 'For students', 'My Expo'];

  test.beforeAll(async ({ browser, request }) => {
    await request.delete(E2E + 'limits');
    await clearMail(request);
    const r = await request.post(E2E + 'expo-seed');
    expect(r.ok()).toBeTruthy();
    PK = await r.json();
    for (const who of ['employer2', 'employer4', 'faculty2', 'alum2']) await request.post(E2E + 'dir-terms?login=' + who + '&on=0');
    await request.post(E2E + 'dir-terms?login=employer2&on=1');
    await request.post(E2E + 'dir-terms?login=faculty2&on=1');
    for (const [who, items] of [['student', ['profile']], ['student2', []]]) {
      const p = await signedIn(browser, who);
      expect((await api(p, 'POST', 'me/share', { items })).status).toBe(200);
      await p.context().close();
    }
    // student2 attends but shares nothing: never listed
    const s2 = await signedIn(browser, 'student2');
    expect((await api(s2, 'POST', 'expo/attend')).status).toBe(201);
    await s2.context().close();
    const e2 = await signedIn(browser, 'employer2');
    const acme = await api(e2, 'POST', 'expo/registration', { package_id: PK.table, looking: 'UX interns', reps: [{ name: 'Emma Ployer', email: 'employer2@acme-e2e.example' }, { name: 'Nora Nobody', email: 'nora.nobody@rep-e2e.example' }] });
    expect(acme.status).toBe(201);
    expect((await request.post(E2E + 'expo-act?rid=' + acme.body.reg.id + '&action=confirm')).ok()).toBeTruthy();
    expect((await request.post(E2E + 'expo-table?rid=' + acme.body.reg.id + '&tbl=A7')).ok()).toBeTruthy();
    await e2.context().close();
    const e4 = await signedIn(browser, 'employer4');
    expect((await api(e4, 'POST', 'expo/registration', { package_id: PK.table, looking: 'Designers', reps: [{ name: 'Bea Ployer', email: 'employer4@beta-e2e.example' }] })).status).toBe(201);
    await e4.context().close();
    admin = await signedIn(browser, 'admin');
    await admin.goto('/wp-admin/');
    hdr = { 'X-WP-Nonce': (await (await admin.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
    const content = '<!-- wp:paragraph -->\n<p>The Illinois Design Expo brings students, faculty, alumni and partners together for a day of portfolios, tables and talks.</p>\n<!-- /wp:paragraph -->\n\n' +
      FEATURES.map((f) => '<!-- wp:ci/section {"s":"expo.' + f + '","c":true} /-->').join('\n\n');
    const p = await admin.request.post('/wp-json/wp/v2/pages', { headers: hdr, data: { title: 'ci-e2e expo-page4 ' + Date.now(), status: 'publish', content } });
    expect(p.status()).toBe(201);
    pg = await p.json();
  });
  test.afterAll(async () => {
    if (pg) await admin.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: hdr });
    await admin.context().close();
  });

  /** Open the test page and wait until GET /expo/me has been answered and drawn. */
  async function open(page, query = '') {
    const errs = watchErrors(page);
    await page.goto(pg.link + query);
    await expect(sec(page, 'status').locator('.expo-line')).toBeVisible();
    return errs;
  }

  test('signed out: a sign-in line and button, no sign-up form, no students and no student names in the HTML', async ({ page, request }) => {
    const calls = [];
    page.on('request', (q) => { if (/\/ci\/v1\/expo\/(attendees|rep)/.test(q.url())) calls.push(q.url()); });
    const errs = await open(page);
    await expect(sec(page, 'status').locator('.expo-line')).toHaveText('Sign in to sign up or register a table');
    expect(await sec(page, 'status').locator('a.expo-signin').getAttribute('href')).toContain('to=');
    await expect(sec(page, 'signup').locator('a.expo-signin')).toHaveText(/Sign in to sign up/);
    await expect(page.locator('[data-action="expo-attend"]')).toHaveCount(0);
    await expect(page.locator('.expo-at-box, .expo-att')).toHaveCount(0);
    await expect(page.locator('.expo-rp-box')).toHaveCount(0); // no Representative's link
    await expect(sec(page, 'menu').locator('a.chip')).toHaveCount(6); // the Expo menu, with no page of it marked (this page isn't in it)
    await expect(sec(page, 'menu').locator('a[aria-current]')).toHaveCount(0);
    expect(calls).toEqual([]);
    const html = await (await request.get(pg.link)).text();
    for (const s of ['Ada Student', 'Sam', 'Nora Nobody', '"tbl"']) expect(html).not.toContain(s);
    expect(await page.content()).not.toContain('Ada Student');
    expect(errs).toEqual([]);
  });

  test('a student signs up, cancels and signs up again; they never see attending students', async ({ browser }) => {
    const page = await signedIn(browser, 'student');
    const errs = await open(page);
    await expect(sec(page, 'status').locator('.expo-line')).toHaveText('Sign up to attend');
    const btn = sec(page, 'signup').locator('[data-action="expo-attend"]');
    await expect(btn).toHaveText(/Sign up to attend/);
    await btn.click();
    await expect(sec(page, 'signup')).toContainText('You’re signed up. We emailed you the details.');
    await expect(sec(page, 'signup').locator('.expo-line')).toHaveText('You’re signed up for the Expo.');
    await expect(sec(page, 'status').locator('.expo-line')).toHaveText('You’re signed up');
    page.once('dialog', (d) => d.accept());
    await sec(page, 'signup').locator('[data-action="expo-unattend"]').click();
    await expect(sec(page, 'signup')).toContainText('Your sign-up is cancelled.');
    await expect(sec(page, 'status').locator('.expo-line')).toHaveText('Sign up to attend');
    await sec(page, 'signup').locator('[data-action="expo-attend"]').click();
    await expect(sec(page, 'signup').locator('[data-action="expo-unattend"]')).toBeVisible();
    await expect(page.locator('.expo-at-box, .expo-att')).toHaveCount(0);
    expect(errs).toEqual([]);
    await page.context().close();
  });

  test('faculty see attending students once they sign up', async ({ browser }) => {
    const page = await signedIn(browser, 'faculty2');
    const errs = await open(page);
    await expect(page.locator('.expo-att')).toHaveCount(0); // not attending: nothing
    await sec(page, 'signup').locator('[data-action="expo-attend"]').click();
    const card = sec(page, 'attendees').locator('.expo-att');
    await expect(card).toHaveCount(1);
    await expect(card).toContainText('Ada Student');
    await expect(card.locator('.expo-tag')).toHaveText(['Profile']);
    expect(await card.getAttribute('href')).toMatch(/[?&]student=\d+#students$/);
    expect(errs).toEqual([]);
    await page.context().close();
  });

  test('a confirmed Exhibitor sees their table and the attending students who share, linked to their profiles', async ({ browser }) => {
    const page = await signedIn(browser, 'employer2');
    const errs = await open(page);
    await expect(sec(page, 'status').locator('.expo-line')).toHaveText('Your table is confirmed');
    await expect(sec(page, 'status').locator('.expo-tbl-now')).toContainText('A7');
    await expect(sec(page, 'signup').locator('.expo-su-box, button, a')).toHaveCount(0); // partners don't sign up
    const card = sec(page, 'attendees').locator('.expo-att');
    await expect(card).toHaveCount(1);
    await expect(card).toContainText('Ada Student');
    await expect(sec(page, 'attendees')).not.toContainText('student2');
    await card.click();
    await expect(page.locator('#ax-m-h')).toHaveText('Ada Student');
    await expect.poll(() => page.url()).not.toContain('student='); // a reload doesn't open it again
    expect(page.url()).toMatch(/#students$/);
    expect(errs).toEqual([]);
    await page.context().close();
  });

  test('a pending registration: waiting for confirmation, and no students', async ({ browser }) => {
    const page = await signedIn(browser, 'employer4');
    const errs = await open(page);
    await expect(sec(page, 'status').locator('.expo-line')).toHaveText('Your table registration is waiting for confirmation');
    await expect(page.locator('.expo-att')).toHaveCount(0);
    await expect(sec(page, 'attendees').locator('.expo-at-box')).toBeHidden(); // drawn empty, so nothing shows
    expect(errs).toEqual([]);
    await page.context().close();
  });

  test('an Exhibitor who has not agreed to the terms is told so, with a link to agree', async ({ browser, request }) => {
    await request.post(E2E + 'dir-terms?login=employer2&on=0');
    const page = await signedIn(browser, 'employer2');
    try {
      await open(page);
      await expect(sec(page, 'attendees')).toContainText('Agree to the student information terms first.');
      expect(await sec(page, 'attendees').locator('a.expo-terms').getAttribute('href')).toMatch(/#students$/);
    } finally {
      await request.post(E2E + 'dir-terms?login=employer2&on=1');
      await page.context().close();
    }
  });

  test("a Representative's link shows their table and the Expo; a bad link shows why", async ({ page, request }) => {
    await runCron(request, 'cic_acct_mailq'); // a Representative's link goes through the mail queue
    const m = await waitForMail(request, (x) => /^Illinois Design Expo: your table at /.test(x.subject) && x.to.includes('nora.nobody@'));
    const q = linkIn(m, /[?&]rep=\d+&t=\w{32}$/).split('?')[1];
    const errs = watchErrors(page);
    await page.goto(pg.link + '?' + q);
    const box = sec(page, 'rep').locator('.expo-rep-table');
    await expect(box).toContainText('Your table at Illinois Design Expo (e2e)');
    for (const s of ['Nora Nobody', 'Acme Labs', 'A7', 'Krannert Center', '500 S Goodwin Ave, Urbana']) await expect(box).toContainText(s);
    await expect(box).toContainText(/\d{4}, \d{1,2}:00 AM – \d{1,2}:00 PM/);
    expect(await box.locator('a.expo-join').getAttribute('href')).toMatch(/\/join\//);
    const t = q.match(/t=(\w+)/)[1];
    expect(await page.locator('main').innerHTML()).not.toContain(t); // the token is never drawn
    await expect.poll(() => page.url()).not.toContain('t=' + t); // and leaves the address bar once answered
    expect(page.url()).not.toContain('rep=');
    expect(errs).toEqual([]);
    await page.goto(pg.link + '?' + q.replace(t, t.slice(0, -1) + (t.endsWith('a') ? 'b' : 'a')));
    await expect(sec(page, 'rep')).toContainText('That link isn’t valid any more. Ask your organization for a new one.');
  });

  test('staff see a staff line with the Expo screen, and the attending students', async ({ browser }) => {
    const page = await signedIn(browser, 'admin');
    const errs = await open(page);
    await expect(sec(page, 'status').locator('.expo-line')).toHaveText('You’re viewing as staff.');
    expect(await sec(page, 'status').locator('a.expo-admin').getAttribute('href')).toContain('page=cic-events&tab=expo');
    await expect(page.locator('[data-action="expo-attend"]')).toHaveCount(0);
    await expect(sec(page, 'attendees').locator('.expo-att')).toHaveText([/Ada Student/]);
    expect(errs).toEqual([]);
    await page.context().close();
  });

  test('the Expo menu: the Expo menu (Appearance › Menus) as chips, the current page marked', async ({ page }) => {
    const errs = watchErrors(page);
    for (const [path, cur] of [['/events/illinois-design-expo/exhibitors/', 'Exhibitors'], ['/events/illinois-design-expo/program/', 'Program'], ['/events/illinois-design-expo/for-partners/', 'For partners'], ['/events/illinois-design-expo/for-students/', 'For students']]) {
      await page.goto(path);
      const nav = sec(page, 'menu').locator('nav.expo-menu');
      await expect(nav.locator('a.chip'), path).toHaveText(MENU);
      await expect(nav.locator('a[aria-current="page"]'), path).toHaveText(cur);
      expect(new URL(await nav.locator('a').first().getAttribute('href')).pathname).toBe('/events/illinois-design-expo/');
    }
    // only a full address or a path on this site is drawn as a link
    await page.route('**/events/illinois-design-expo/for-students/', async (r) => {
      const res = await r.fetch();
      await r.fulfill({ response: res, body: (await res.text()).replace(/"expoMenu":\[[^\]]*\]/, '"expoMenu":[{"url":"/events/illinois-design-expo/","label":"Overview","current":false},{"url":"//evil.example/","label":"Away","current":false},{"url":"javascript:alert(1)","label":"Script","current":true}]') });
    });
    await page.goto('/events/illinois-design-expo/for-students/');
    await expect(sec(page, 'menu').locator('a.chip')).toHaveText(['Overview']);
    // a page without the Expo menu feature isn't sent the menu
    await page.goto('/');
    expect(await page.evaluate(() => window.CI.expoMenu)).toBeNull();
    expect(errs).toEqual([]);
  });

  // The landing page as Appearance › Convert pages writes it (spec 47): converted, Representatives' links point at it.
  test('converting the Expo page gives the landing order, with its "Show to" groups and the Representative\'s table', async ({ request }) => {
    const r = await (await request.get(E2E + 'convert/expo')).json();
    expect(r.kept).toEqual([]);
    expect(r.converted).toEqual(expect.arrayContaining(['expo.head', 'expo.banner', 'expo.day', 'expo.students', 'expo.employers', 'expo.posted']));
    const c = r.content;
    const f = (id) => '<!-- wp:ci/section {"s":"expo.' + id + '","c":true} /-->';
    const order = ['wp:ci/breadcrumbs', 'is-style-photo-hero', f('when'), f('status'), f('my'), f('rep'), f('menu'), 'How it <i>runs</i>', f('exhibitors'),
      '"ciShowTo":"students"', 'Come <i>ready</i>', '"ciShowTo":"signed-out"', 'Come <i>ready</i>', f('signup'),
      '"ciShowTo":"partners"', 'Meet Illinois <i>designers</i>', f('packages'), '"ciShowTo":"signed-out"', f('packages'), f('register'),
      f('attendees'), 'is-style-mosaic', 'is-style-faq', 'Save the <i>season</i>'];
    let at = -1;
    for (const m of order) { const n = c.indexOf(m, at + 1); expect(n, m + ' after ' + at).toBeGreaterThan(at); at = n; }
    expect(c.split('"ciShowTo":"signed-out"').length - 1).toBe(2);
    // the sign-up, the table registration and the attending students once each, for everyone: each draws only for those it's for
    for (const id of ['rep', 'signup', 'register', 'attendees', 'when', 'status', 'my']) expect(c.split(f(id)).length - 1, id).toBe(1);
    expect(c).not.toContain('"ciShowTo":"exhibitors"');
  });

  test('converting an Expo page that already holds an edited date feature keeps it, in the hero', async () => {
    const id = (await (await admin.request.get(E2E + 'page/expo')).json()).id;
    const before = (await (await admin.request.get('/wp-json/wp/v2/pages/' + id + '?context=edit', { headers: hdr })).json()).content.raw;
    const edited = '<!-- wp:ci/section {"s":"expo.when","t":{"Illinois Design Expo|Date › Days":"SLEEPS"},"c":true} /-->';
    try {
      expect((await admin.request.post('/wp-json/wp/v2/pages/' + id, { headers: hdr, data: { content: before + '\n\n' + edited } })).ok()).toBeTruthy();
      const c = (await (await admin.request.get(E2E + 'convert/expo')).json()).content;
      expect(c.split('"s":"expo.when"').length - 1).toBe(1); // the edited one, not a new one beside it
      expect(c).toContain('"Illinois Design Expo|Date › Days":"SLEEPS"');
      const hero = c.indexOf('is-style-photo-hero'), at = c.indexOf('SLEEPS');
      expect(at).toBeGreaterThan(hero);
      expect(at).toBeLessThan(c.indexOf('"s":"expo.rep"'));
    } finally {
      await admin.request.post('/wp-json/wp/v2/pages/' + id, { headers: hdr, data: { content: before } });
    }
  });

  test("on the converted landing, a Representative's link shows their table, and signed-out visitors see their parts", async ({ browser, baseURL }) => {
    test.setTimeout(90000);
    await runCron(admin.request, 'cic_acct_mailq'); // a Representative's link goes through the mail queue
    const m = await waitForMail(admin.request, (x) => /^Illinois Design Expo: your table at /.test(x.subject) && x.to.includes('nora.nobody@'));
    const link = linkIn(m, /[?&]rep=\d+&t=\w{32}$/);
    expect(new URL(link).pathname).toBe('/events/illinois-design-expo/');
    const convert = async (label) => {
      await admin.goto('/wp-admin/themes.php?page=ci-convert');
      const row = admin.locator('tr', { has: admin.locator('strong', { hasText: /^Illinois Design Expo$/ }) });
      if (label === 'Restore') admin.once('dialog', (d) => d.accept());
      await Promise.all([admin.waitForNavigation(), row.locator('button', { hasText: label }).click()]);
      await expect(admin.locator('.notice-success')).toBeVisible();
    };
    await convert('Convert');
    const ctx = await browser.newContext({ baseURL });
    try {
      const page = await ctx.newPage();
      const errs = watchErrors(page);
      await page.goto(link);
      await expect(page.locator('#view.ci-native')).toHaveCount(1);
      const box = sec(page, 'rep').locator('.expo-rep-table');
      await expect(box).toContainText('Your table at Illinois Design Expo (e2e)');
      for (const s of ['Nora Nobody', 'Acme Labs', 'A7']) await expect(box).toContainText(s);
      // the hero's date and status, the menu with Overview marked, and the signed-out parts only
      await expect(page.locator('.is-style-photo-hero [data-ci-sec="expo.when"] .expo-date')).toBeVisible();
      await expect(page.locator('.is-style-photo-hero [data-ci-sec="expo.status"] .expo-line')).toHaveText('Sign in to sign up or register a table');
      await expect(sec(page, 'menu').locator('a[aria-current="page"]')).toHaveText('Overview');
      await expect(page.locator('[data-ci-show="signed-out"]:visible')).toHaveCount(2);
      await expect(sec(page, 'signup').locator('a.expo-signin')).toBeVisible(); // the sign-up, once, with a sign-in
      for (const who of ['students', 'partners']) await expect(page.locator('[data-ci-show="' + who + '"]'), who).toBeHidden();
      expect(errs).toEqual([]);
      for (const theme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme: theme });
        await page.goto('/events/illinois-design-expo/');
        expect(await axe(page), 'converted landing (' + theme + ')').toEqual([]);
      }
      // a student sees the students' part, not the signed-out one
      const st = await signedIn(browser, 'student');
      await st.goto('/events/illinois-design-expo/');
      await expect(st.locator('[data-ci-show="students"]')).toBeVisible();
      await expect(st.locator('[data-ci-show="signed-out"]').first()).toBeHidden();
      await expect(st.locator('[data-ci-show="partners"]')).toBeHidden();
      await st.context().close();
      // faculty and alumni sign up too: the sign-up is shown to everyone, and draws for them
      for (const who of ['faculty2', 'alum2']) {
        const x = await signedIn(browser, who);
        await x.goto('/events/illinois-design-expo/');
        await expect(sec(x, 'signup').locator('.expo-su-box'), who).toBeVisible();
        await expect(sec(x, 'signup').locator('[data-action="expo-attend"], [data-action="expo-unattend"]'), who).toHaveCount(1);
        await x.context().close();
      }
      // the attending students' heading never flashes: hidden while GET /expo/me is on its way, shown only if they draw
      const around = (pg2) => pg2.locator('.wp-block-group.is-style-section', { has: sec(pg2, 'attendees') });
      for (const [who, shows] of [['employer4', false], ['employer2', true]]) {
        const x = await signedIn(browser, who);
        let release;
        const wait = new Promise((r) => { release = r; });
        await x.route('**/ci/v1/expo/me*', async (r) => { await wait; await r.continue(); });
        await x.goto('/events/illinois-design-expo/');
        await expect(sec(x, 'attendees'), who).toHaveCount(1);
        await expect(around(x), who + ' while waiting').toBeHidden();
        release();
        await expect(sec(x, 'status').first().locator('.expo-line'), who).toBeVisible();
        if (shows) await expect(around(x), who).toBeVisible();
        else await expect(around(x), who).toBeHidden();
        await x.context().close();
      }
      // a partner who may register gets one registration form (not one in each "Show to" copy), one with a registration
      // one summary; a student gets none
      const reg = await signedIn(browser, 'employer5');
      await reg.goto('/events/illinois-design-expo/');
      await expect(reg.locator('#expo-reg-form')).toHaveCount(1);
      await expect(reg.locator('#expo-reg-form')).toBeVisible();
      await expect(reg.locator('.expo-reg-box')).toHaveCount(1);
      await reg.context().close();
      const pend = await signedIn(browser, 'employer4');
      await pend.goto('/events/illinois-design-expo/');
      await expect(pend.locator('.expo-reg-box .expo-reg')).toHaveCount(1);
      await expect(pend.locator('.expo-reg-box .expo-reg')).toBeVisible();
      await pend.context().close();
      const st2 = await signedIn(browser, 'student');
      await st2.goto('/events/illinois-design-expo/');
      await expect(sec(st2, 'status').first().locator('.expo-line')).toBeVisible();
      await expect(st2.locator('#expo-reg-form')).toHaveCount(0);
      await expect(st2.getByRole('heading', { name: 'Register a table' })).toBeHidden();
      await st2.context().close();
    } finally {
      await ctx.close();
      await convert('Restore');
    }
  });
});

// Exhibitors, Program, For partners, For students and My Expo: block pages under the Expo, made by the theme with core blocks and features
// only, so Appearance › Convert pages never lists them.
test.describe('the Expo pages', () => {
  const PAGES = [
    ['expo-exhibitors', '/events/illinois-design-expo/exhibitors/', 'Exhibitors', ['menu', 'exhibitors'], ['partners']],
    ['expo-partners', '/events/illinois-design-expo/for-partners/', 'For partners', ['menu', 'packages', 'register'], ['partners', 'signed-out']],
    ['expo-students', '/events/illinois-design-expo/for-students/', 'For students', ['menu', 'signup'], []],
    ['expo-program', '/events/illinois-design-expo/program/', 'Program', ['menu', 'program', 'pitch'], []],
    ['expo-my', '/events/illinois-design-expo/my-expo/', 'My Expo', ['menu', 'my', 'panel', 'survey', 'optout'], []],
  ];
  const sec = (page, id) => page.locator('[data-ci-sec="expo.' + id + '"]');
  let admin, hdr;
  test.beforeAll(async ({ browser }) => {
    admin = await signedIn(browser, 'admin');
    await admin.goto('/wp-admin/');
    hdr = { 'X-WP-Nonce': (await (await admin.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
  });
  test.afterAll(async () => { await admin.context().close(); });

  test('exist under the Expo, published, with their heading, features and "Show to" groups', async ({ page, request }) => {
    for (const [view, path, title, feats, show] of PAGES) {
      const id = (await (await request.get(E2E + 'page/' + view)).json()).id;
      expect(id, view).toBeGreaterThan(0);
      const p = await (await admin.request.get('/wp-json/wp/v2/pages/' + id + '?context=edit', { headers: hdr })).json();
      expect(p.status, view).toBe('publish');
      expect(new URL(p.link).pathname, view).toBe(path);
      expect(p.title.raw).toBe(title);
      const c = p.content.raw;
      expect(c.indexOf('<!-- wp:ci/breadcrumbs /-->'), view).toBeGreaterThan(-1);
      expect(c.indexOf('"s":"expo.menu","c":true'), view + ': the menu under the heading').toBeGreaterThan(c.indexOf('wp:post-title'));
      for (const f of feats) expect(c, view).toContain('<!-- wp:ci/section {"s":"expo.' + f + '","c":true} /-->');
      expect(c).not.toMatch(/"s":"[a-z.-]+"(?!,"c":true)[,}]/); // no section that isn't a feature
      for (const w of show) expect(c, view).toContain('"ciShowTo":"' + w + '"');
      const errs = watchErrors(page);
      await page.goto(path);
      await expect(page.locator('h1')).toHaveText(title);
      expect((await page.locator('#view').innerText()).length, view).toBeGreaterThan(100);
      for (const f of feats) await expect(sec(page, f), view + ': ' + f).toHaveCount(1);
      expect(errs).toEqual([]);
    }
    // the review band and the guides on For students
    await page.goto('/events/illinois-design-expo/for-students/');
    await expect(page.locator('.ci-expo-review a.wp-block-button__link')).toHaveAttribute('href', /portfolio-reviews/);
    await expect(page.locator('a', { hasText: 'Work through the resume guide' })).toHaveAttribute('href', /\/resume\/$/);
    await expect(page.locator('.wp-block-gallery.is-style-strip img')).toHaveCount(5);
  });

  test('a My Expo page made before them gains the Expo Survey and opt-out once, in the dashboard; an editor’s removal sticks', async ({ browser, request }) => {
    const my = async (q) => (await (q ? request.post(E2E + 'expo-my-page?' + q) : request.get(E2E + 'expo-my-page'))).json();
    try {
      await leaveDashboard(browser); // an admin page left open (this describe's own) would run the upgrade from its Heartbeat
      const before = await my('do=reset');
      expect(before).toMatchObject({ survey: false, optout: false, v2: false });
      // the front of the site never runs it
      await request.get('/events/illinois-design-expo/my-expo/');
      expect(await my()).toEqual(before);
      for (let i = 0; i < 2; i++) await admin.goto('/wp-admin/');
      const after = await my();
      expect(after).toMatchObject({ survey: true, optout: true, v2: true, revisions: before.revisions + 1 });
      // each in its section with its heading, the same markup a new My Expo page has
      expect(after.blocks.survey).toContain('How did the <em>Expo</em> go?');
      expect(after.blocks.optout).toContain('Future <em>Expos</em>');
      expect(after.content.endsWith('\n\n' + after.blocks.survey + '\n\n' + after.blocks.optout)).toBe(true);
      // an editor removes the Expo Survey: it doesn't come back
      expect(await my('do=remove&s=expo.survey')).toMatchObject({ survey: false, optout: true });
      await admin.goto('/wp-admin/');
      expect(await my()).toMatchObject({ survey: false, optout: true, v2: true });
      // one already on the page isn't added again
      await my('do=reset&keep=expo.optout');
      await admin.goto('/wp-admin/');
      const once = await my();
      expect(once).toMatchObject({ survey: true, optout: true, v2: true });
      expect(once.content.split('"s":"expo.optout"').length - 1).toBe(1);
    } finally {
      expect(await my('do=restore')).toMatchObject({ survey: true, optout: true, v2: true });
    }
  });

  test('are not listed on Appearance › Convert pages', async () => {
    await admin.goto('/wp-admin/themes.php?page=ci-convert');
    const names = await admin.locator('.ci-convert tbody tr td:first-child strong').allTextContents();
    expect(names).toContain('Illinois Design Expo');
    for (const [, , title] of PAGES) expect(names).not.toContain(title);
  });

  for (const theme of ['light', 'dark']) {
    test('axe passes in ' + theme, async ({ browser, baseURL }) => {
      const ctx = await browser.newContext({ baseURL, colorScheme: theme });
      const page = await ctx.newPage();
      for (const [view, path] of PAGES) {
        await page.goto(path);
        expect(await axe(page), view + ' (' + theme + ')').toEqual([]);
      }
      await ctx.close();
    });
  }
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
    // (blocks.css: background-color var(--navy)): compared with the token resolved beside it, as a colour
    const ov = await page.locator('.is-style-photo-hero > .wp-block-cover__background').evaluate((el) => {
      const probe = document.createElement('span');
      probe.style.backgroundColor = 'var(--navy)';
      el.parentElement.appendChild(probe);
      const want = getComputedStyle(probe).backgroundColor;
      probe.remove();
      return [getComputedStyle(el).backgroundColor, want];
    });
    expect(ov[0]).not.toBe('rgba(0, 0, 0, 0)');
    expect(ov[0]).toBe(ov[1]);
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
