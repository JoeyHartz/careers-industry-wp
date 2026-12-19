// Analytics: the Settings › Analytics tab, loading PostHog on front-end pages, and the named events the server sends. The
// option is always left empty so no other spec loads PostHog. No request here ever reaches PostHog: the library is a fake
// that records its calls, and the test site keeps the server's requests to PostHog instead of sending them.
const { test, expect } = require('@playwright/test');
const { login, restNonce, day, uniq, runCron, clearMail, waitForMail, linkIn, phEvents, phClear, phDown, phDeletes, phPersonal } = require('../helpers');

const TAB = '/wp-admin/admin.php?page=cic-settings&tab=analytics';
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/;

/** Fill the Analytics tab's two fields and save, on the tab already open. */
async function save(page, key, project = '') {
  await page.locator('#cic-ph-key').fill(key);
  await page.locator('#cic-ph-project').fill(project);
  await page.getByRole('button', { name: 'Save analytics settings' }).click();
}

// The Site tour: an account's Overview (where signing in lands) offers it and sends 'offered' in the background, and the
// first time for an account the server sends site_tour_offered. That request can land after a test has cleared the queue,
// in its exact counts. So the accounts these tests sign in (all but the Administrator, who has no tour) have the tour
// declined while they run (no offer, no request), and get back the setting each had after. Each one's setting is for
// its own kind's tour: one for another kind's is replaced with a fresh one, offered again (cic_site_tour_apply()).
const TOURED = { student: 'student', student2: 'student', student3: 'student', employer2: 'employer', reviewer: 'faculty' };
const declined = (role) => ({ role, offered: 1, started: 0, finished: 0, declined: 1 });
const tours = {};
test.beforeAll(async ({ request }) => {
  for (const [who, role] of Object.entries(TOURED)) {
    tours[who] = (await (await request.get('/wp-json/ci-e2e/v1/ci-person?who=' + who)).json()).tour;
    expect((await request.post('/wp-json/ci-e2e/v1/ci-person', { data: { who, tour: declined(role) } })).ok()).toBe(true);
  }
});
test.afterAll(async ({ request }) => {
  for (const who of Object.keys(TOURED)) await request.post('/wp-json/ci-e2e/v1/ci-person', { data: { who, tour: tours[who] === undefined ? null : tours[who] } });
});

test.describe('Analytics tab', () => {
  test('saving a project API key turns analytics on, a wrong one is refused, an empty one turns it off', async ({ page }) => {
    await login(page, 'admin');
    const body = page.locator('.cic-hub-body');
    try {
      await page.goto(TAB);
      await expect(page.locator('.nav-tab-active')).toHaveText('Analytics');
      await expect(body).toContainText('Analytics is off. The site loads nothing from PostHog.');
      await expect(page.locator('#cic-ph-project')).toHaveValue('');

      await save(page, 'phc_e2etest');
      await expect(page.locator('.notice-success', { hasText: 'Saved.' })).toBeVisible();
      await expect(body).toContainText('Analytics is on. Recordings and events go to PostHog’s US cloud.');
      await expect(body).toContainText('Erasure can’t delete from PostHog until you add a personal API key with the person:write scope: add define( \'CI_POSTHOG_PERSONAL_KEY\', \'…\' ); to wp-config.php, and the Project ID.');

      await save(page, 'phc_e2etest', '12345');
      await expect(body).toContainText('Erasure can’t delete from PostHog until you add a personal API key with the person:write scope: add define( \'CI_POSTHOG_PERSONAL_KEY\', \'…\' ); to wp-config.php.');
      await expect(body).not.toContainText('and the Project ID');

      await save(page, 'wrong', '12345');
      await expect(page.getByText('That doesn’t look like a PostHog project API key. It starts with phc_ and is on your project’s settings page.')).toHaveCount(1);
      await expect(page.locator('#cic-ph-key')).toHaveValue('phc_e2etest');
      await expect(page.locator('.notice-success', { hasText: 'Saved.' })).toHaveCount(0);

      await save(page, '');
      await expect(body).toContainText('Analytics is off. The site loads nothing from PostHog.');
      await expect(page.locator('#cic-ph-key')).toHaveValue('');
    } finally {
      await page.goto(TAB);
      await save(page, '');
      await expect(body).toContainText('Analytics is off.');
    }
  });
});

/** Set the Project API key (and the Project ID, empty unless given) through the tab as admin, in a context of its own so the test's page keeps its own sign-in. */
async function setKey(browser, baseURL, key, project = '') {
  const ctx = await browser.newContext({ baseURL });
  try {
    const page = await ctx.newPage();
    await login(page, 'admin');
    await page.goto(TAB);
    await save(page, key, project);
    await expect(page.locator('.cic-hub-body')).toContainText(key ? 'Analytics is on.' : 'Analytics is off.');
  } finally {
    await ctx.close();
  }
}

// The library the snippet asks for: window.posthog with methods that record [name, args] in window.__ph. It replaces the
// snippet's stub and replays the calls queued on it, as the real library does; init keeps the config and calls loaded().
// get_property('$user_state') answers window.__phState and get_distinct_id() window.__phDistinct (set by a test).
const FAKE = `(function () {
  var stub = window.posthog || [];
  var ph = { __loaded: true, __SV: 1, config: null };
  window.__ph = window.__ph || [];
  ['init', 'identify', 'reset', 'capture', 'stopSessionRecording', 'startSessionRecording', 'get_property', 'get_distinct_id'].forEach(function (m) {
    ph[m] = function () {
      var args = [].slice.call(arguments);
      window.__ph.push([m, args]);
      if (m === 'init') { ph.config = args[1]; if (args[1] && args[1].loaded) args[1].loaded(ph); }
      if (m === 'get_property') return args[0] === '$user_state' ? window.__phState : undefined;
      if (m === 'get_distinct_id') return window.__phDistinct;
    };
  });
  window.posthog = ph;
  (stub._i || []).forEach(function (i) { ph.init(i[0], i[1], i[2]); });
  for (var n = 0; n < stub.length; n++) if (Array.isArray(stub[n]) && ph[stub[n][0]]) ph[stub[n][0]].apply(ph, stub[n].slice(1));
})();`;

/** Route every posthog.com request: the assets host gets the fake library, anything else is counted and stopped. */
async function fakePostHog(page) {
  const seen = { assets: 0, other: 0 };
  await page.context().route(/^https:\/\/([^/]+\.)?posthog\.com\//, (route) => {
    if (route.request().url().startsWith('https://us-assets.i.posthog.com/')) {
      seen.assets++;
      return route.fulfill({ status: 200, contentType: 'application/javascript', body: FAKE });
    }
    seen.other++;
    return route.abort();
  });
  return seen;
}

/** The calls the fake recorded once init has run (the snippet loads the library after the page). */
async function calls(page) {
  await expect.poll(() => page.evaluate(() => (window.__ph || []).some((c) => c[0] === 'init'))).toBe(true);
  return page.evaluate(() => window.__ph);
}
const named = (list, name) => list.filter((c) => c[0] === name);

test.describe('Loading', () => {
  test('with no key, nothing loads PostHog', async ({ page }) => {
    const seen = await fakePostHog(page);
    await login(page, 'student');
    await page.goto('/');
    await page.waitForLoadState('load');
    await expect(page.locator('script#ci-analytics-js')).toHaveCount(0);
    expect(await page.evaluate(() => typeof window.CIAnalytics)).toBe('undefined');
    expect(seen).toEqual({ assets: 0, other: 0 });
  });

  test.describe('with a key', () => {
    test.beforeAll(async ({ browser, baseURL }) => {
      await setKey(browser, baseURL, 'phc_e2etest');
    });
    test.afterAll(async ({ browser, baseURL }) => {
      await setKey(browser, baseURL, ''); // always left empty, so no other spec loads PostHog
    });

    test('signed out: init with the settings, no identify; the cleaner and a hash change', async ({ page }) => {
      const seen = await fakePostHog(page);
      await page.goto('/');
      await expect(page.locator('script#ci-analytics-js')).toHaveCount(1);
      const c = await calls(page);
      const init = named(c, 'init')[0][1];
      expect(init[0]).toBe('phc_e2etest');
      expect(init[1]).toMatchObject({ api_host: 'https://us.i.posthog.com', persistence: 'cookie', autocapture: true, capture_pageview: true, capture_pageleave: true, disable_session_recording: false, session_recording: { maskAllInputs: true, recordHeaders: false, recordBody: false }, enable_recording_console_log: false });
      // autocapture sends no attribute values or text; heatmaps and performance (URLs the cleaner doesn't see) stay off
      expect(init[1]).toMatchObject({ mask_all_element_attributes: true, mask_all_text: true, capture_heatmaps: false, capture_performance: false });
      // the library reads mask_all_text; a misspelt option would be ignored without a word
      expect(Object.keys(init[1]).filter((k) => k.startsWith('mask_all_element_text'))).toEqual([]);
      expect(named(c, 'identify')).toEqual([]);
      expect(named(c, 'reset')).toEqual([]);

      const cleaned = await page.evaluate(() => window.CIAnalytics.clean({ event: '$pageview', properties: { $current_url: 'https://x/reviews/?r=5&t=abc&utm_source=mail#app-12', $referrer: 'https://x/?student=9#students' } }));
      expect(cleaned.properties.$current_url).toBe('https://x/reviews/?utm_source=mail');
      expect(cleaned.properties.$referrer).toBe('https://x/#students');
      const chain = await page.evaluate(() => window.CIAnalytics.clean({ event: '$autocapture', properties: { $elements_chain: 'a:attr__href="/a/?token=z"href="/a/?token=z"nth-child="1"' } }).properties.$elements_chain);
      expect(chain).toBe('a:attr__href="/a/"href="/a/"nth-child="1"');
      const escaped = await page.evaluate(() => window.CIAnalytics.clean({ event: '$autocapture', properties: { $elements_chain: 'a:attr__href="/a/?q=\\"x\\"&token=z"' } }).properties.$elements_chain);
      expect(escaped).toBe('a:attr__href="/a/"');
      const snap = await page.evaluate(() => window.CIAnalytics.clean({ event: '$snapshot', properties: { $snapshot_data: [{ type: 4, data: { href: 'https://x/reviews/?r=5#app-12', width: 1, height: 1 } }, { type: 2, data: {} }] } }).properties.$snapshot_data);
      expect(snap[0].data.href).toBe('https://x/reviews/');
      expect(await page.evaluate(() => window.CIAnalytics.clean({ event: '$snapshot', properties: { $snapshot_data: 'compressed' } }).properties.$snapshot_data)).toBe('compressed');

      await page.evaluate(() => { location.hash = 'students'; });
      await expect.poll(() => page.evaluate(() => window.__ph.filter((x) => x[0] === 'capture' && x[1][0] === '$pageview').length)).toBe(1);
      expect(seen.other).toBe(0);
    });

    test('a private screen pauses recording and autocapture until it goes', async ({ page }) => {
      const seen = await fakePostHog(page);
      await page.goto('/');
      await calls(page);
      expect(await page.evaluate(() => window.CIAnalytics.paused())).toBe(false);
      await page.evaluate(() => { const d = document.createElement('div'); d.id = 'e2e-private'; d.setAttribute('data-ci-private', ''); document.body.appendChild(d); });
      await expect.poll(() => page.evaluate(() => window.CIAnalytics.paused())).toBe(true);
      expect(named(await page.evaluate(() => window.__ph), 'stopSessionRecording')).toHaveLength(1);
      expect(await page.evaluate(() => window.CIAnalytics.clean({ event: '$autocapture', properties: {} }))).toBeNull();
      expect(await page.evaluate(() => window.CIAnalytics.clean({ event: '$pageview', properties: {} }))).not.toBeNull();
      await page.evaluate(() => document.getElementById('e2e-private').remove());
      await expect.poll(() => page.evaluate(() => window.CIAnalytics.paused())).toBe(false);
      expect(named(await page.evaluate(() => window.__ph), 'startSessionRecording')).toHaveLength(1);
      expect(seen.other).toBe(0);
    });

    test('a student on the account screen is identified by Analytics ID and role only', async ({ page }) => {
      const seen = await fakePostHog(page);
      await login(page, 'student');
      const me = await (await page.request.get('/wp-json/wp/v2/users/me?context=edit', { headers: { 'X-WP-Nonce': await restNonce(page) } })).json();
      await page.goto('/account/');
      const c = await calls(page);
      const ids = named(c, 'identify');
      expect(ids).toHaveLength(1);
      expect(ids[0][1][0]).toMatch(UUID);
      expect(ids[0][1][1]).toEqual({ role: 'student' });
      // the inline config holds the key, the hosts, the Analytics ID and the role, and nothing about the person
      const inline = await page.locator('script#ci-analytics-js-before').textContent();
      const cfg = JSON.parse(inline.match(/window\.CIAnalytics = (\{.*?\});/)[1]); // WordPress adds a sourceURL comment after
      expect(cfg).toEqual({ key: 'phc_e2etest', host: 'https://us.i.posthog.com', assets: 'https://us-assets.i.posthog.com', id: ids[0][1][0], role: 'student' });
      // (not the username: the fixture student's is "student", the role's own word)
      for (const s of [me.email, me.name, me.first_name, me.last_name]) expect(inline).not.toContain(s);
      expect(inline).not.toMatch(new RegExp('\\b' + me.id + '\\b'));
      expect(seen.other).toBe(0);
    });

    test('an Administrator loads nothing, on the site or in wp-admin', async ({ page }) => {
      const seen = await fakePostHog(page);
      await login(page, 'admin');
      await page.goto('/');
      await expect(page.locator('script#ci-analytics-js')).toHaveCount(0);
      await page.goto('/wp-admin/');
      await expect(page.locator('script#ci-analytics-js')).toHaveCount(0);
      expect(seen).toEqual({ assets: 0, other: 0 });
    });

    test('an Administrator acting as a student loads nothing', async ({ page, request }) => {
      const seen = await fakePostHog(page);
      const { id } = await (await request.get('/wp-json/ci-e2e/v1/user/student')).json();
      await login(page, 'admin');
      await page.goto('/wp-admin/admin.php?page=cic-accounts&user=' + id);
      await page.locator('button[name=cic_actas_start]').click();
      await page.waitForURL(/account/);
      try {
        await expect(page.locator('.cic-actas')).toBeVisible();
        await expect(page.locator('script#ci-analytics-js')).toHaveCount(0);
        await page.goto('/');
        await expect(page.locator('script#ci-analytics-js')).toHaveCount(0);
        expect(seen).toEqual({ assets: 0, other: 0 });
      } finally {
        await page.goto('/account/');
        await Promise.all([page.waitForURL(/page=cic-accounts/), page.locator('.cic-actas button[name=cic_switch_back]').click()]);
      }
    });

    test('a student in a browser identified as someone else is reset before being identified', async ({ page }) => {
      const seen = await fakePostHog(page);
      await page.addInitScript(() => { window.__phState = 'identified'; window.__phDistinct = 'old-id'; });
      await login(page, 'student');
      await page.goto('/account/');
      const c = await calls(page);
      const id = await page.evaluate(() => window.CIAnalytics.id);
      expect(id).toMatch(UUID);
      const order = c.map((x) => x[0]).filter((n) => n === 'reset' || n === 'identify');
      expect(order).toEqual(['reset', 'identify']);
      expect(named(c, 'identify')[0][1]).toEqual([id, { role: 'student' }]);
      expect(seen.other).toBe(0);
    });

    test('a student in a browser already identified as them is not reset', async ({ page }) => {
      const seen = await fakePostHog(page);
      await login(page, 'student');
      await page.goto('/account/');
      await calls(page);
      const id = await page.evaluate(() => window.CIAnalytics.id);
      expect(id).toMatch(UUID);
      await page.addInitScript((own) => { window.__phState = 'identified'; window.__phDistinct = own; }, id);
      await page.goto('/account/');
      const c = await calls(page);
      expect(named(c, 'reset')).toEqual([]);
      expect(named(c, 'identify')).toHaveLength(1);
      expect(named(c, 'identify')[0][1]).toEqual([id, { role: 'student' }]);
      expect(seen.other).toBe(0);
    });

    test('a signed-out browser that was identified is reset', async ({ page }) => {
      const seen = await fakePostHog(page);
      await page.addInitScript(() => { window.__phState = 'identified'; });
      await page.goto('/');
      const c = await calls(page);
      expect(named(c, 'reset')).toHaveLength(1);
      expect(named(c, 'identify')).toEqual([]);
      expect(seen.other).toBe(0);
    });
  });
});

// Screens that show other people's Personal Data (the Students tab, a Reviewer's booked Review Sessions, the Attending
// students list) are marked, and the library is paused while one is on the page. Data is prefixed "Analytics e2e".
test.describe('Private screens', () => {
  test.describe.configure({ mode: 'serial' });
  const E2E = '/wp-json/ci-e2e/v1/';
  const REST = '/wp-json/ci/v1/';
  const PDF = Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n');
  const stops = (page) => page.evaluate(() => window.__ph.filter((c) => c[0] === 'stopSessionRecording').length);
  const starts = (page) => page.evaluate(() => window.__ph.filter((c) => c[0] === 'startSessionRecording').length);
  const paused = (page) => page.evaluate(() => window.CIAnalytics.paused());
  const cleanAuto = (page) => page.evaluate(() => window.CIAnalytics.clean({ event: '$autocapture', properties: {} }));

  /** A person signed in, in a context of their own, with the REST headers. */
  async function who(browser, baseURL, name) {
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    await fakePostHog(page); // before the sign-in: it lands on a page that would load the real library
    await login(page, name);
    return { ctx, page, h: { 'X-WP-Nonce': await restNonce(page) } };
  }
  const rest = async (u, method, path, data, wp) => {
    const r = await u.page.request.fetch((wp ? '/wp-json' : REST) + path, { method, headers: u.h, data });
    return { status: r.status(), body: await r.json().catch(() => null) };
  };

  test.beforeAll(async ({ browser, baseURL }) => {
    await setKey(browser, baseURL, 'phc_e2etest');
  });
  test.afterAll(async ({ browser, baseURL }) => {
    await setKey(browser, baseURL, ''); // always left empty, so no other spec loads PostHog
  });

  test('a partner on the Students tab, and on a student opened by address, is paused; the Overview is not', async ({ browser, baseURL, request }) => {
    const ada = await who(browser, baseURL, 'student');
    const partner = await who(browser, baseURL, 'employer2');
    try {
      expect((await rest(ada, 'POST', 'me/share', { items: ['profile'] })).status).toBe(200);
      expect((await request.post(E2E + 'dir-terms?login=employer2&on=1')).ok()).toBeTruthy();
      const dir = await rest(partner, 'GET', 'directory');
      const id = dir.body.find((s) => s.name === 'Ada Student').id;

      await partner.page.goto('about:blank'); // the sign-in landed on /account/: a hash change there would keep its old data
      await partner.page.goto('/account/#students');
      await calls(partner.page);
      await expect(partner.page.locator('[data-ci-private] #ax-dir')).toHaveCount(1);
      await expect.poll(() => paused(partner.page)).toBe(true);
      expect(await stops(partner.page)).toBe(1);
      expect(await cleanAuto(partner.page)).toBeNull();

      await partner.page.evaluate(() => { location.hash = 'overview'; });
      await expect.poll(() => paused(partner.page)).toBe(false);
      expect(await starts(partner.page)).toBe(1);
      await expect(partner.page.locator('[data-ci-private]')).toHaveCount(0);
      expect(await cleanAuto(partner.page)).not.toBeNull();

      // a student opened by address: the same, and the address's student= reaches PostHog nowhere
      const page2 = await partner.ctx.newPage();
      const seen = await fakePostHog(page2);
      await page2.goto('/account/?student=' + id + '#students');
      await calls(page2);
      await expect.poll(() => paused(page2)).toBe(true);
      expect(await stops(page2)).toBe(1);
      expect(await cleanAuto(page2)).toBeNull();
      await page2.evaluate(() => { location.hash = 'overview'; });
      await expect.poll(() => paused(page2)).toBe(false);
      for (const p of [partner.page, page2]) {
        const sent = await p.evaluate(() => JSON.stringify(window.__ph.filter((c) => c[0] === 'capture')));
        expect(sent).not.toContain('student=');
      }
      const url = await page2.evaluate((s) => window.CIAnalytics.clean({ event: '$pageview', properties: { $current_url: location.origin + '/account/?student=' + s + '#students' } }).properties.$current_url, id);
      expect(url).not.toContain('student=');
      expect(seen.other).toBe(0);
    } finally {
      await request.post(E2E + 'dir-terms?login=employer2&on=0');
      await rest(ada, 'POST', 'me/share', { items: [] });
      await partner.ctx.close();
      await ada.ctx.close();
    }
  });

  test('a Reviewer with a booked Review Session is paused on the Reviews tab', async ({ browser, baseURL, request }) => {
    // an Event of its own, so the Review Event specs never see this Reviewer; it is deleted at the end
    const title = 'Analytics e2e reviews ' + uniq();
    const made = await (await request.post(E2E + 'event', { data: { title, date: day(3), from: '10:00', to: '14:00', type: 'reviews', loc: 'Art and Design 145', booking: '1' } })).json();
    expect(made.error).toBe('');
    await request.delete(E2E + 'limits');
    const stu = await who(browser, baseURL, 'student3');
    const rev = await who(browser, baseURL, 'reviewer');
    const admin = await who(browser, baseURL, 'admin');
    let rae = 0;
    try {
      const ev = (await (await request.get(E2E + 'event-rev?id=' + made.id)).json()).row;
      // Rae (the Reviewer account) signs up to it and offers one time
      expect((await rest(rev, 'POST', 'reviews/' + ev.id + '/reviewers', { name: 'Rae Viewer', email: 'reviewer@illinois.edu', areas: ['Packaging'] })).status).toBe(201);
      rae = (await (await request.get(E2E + 'rev-reviewer?email=reviewer@illinois.edu&event=' + ev.id)).json()).id;
      expect(rae).toBeGreaterThan(0);
      expect((await request.post(E2E + 'rev-approve/' + rae)).ok()).toBeTruthy();
      const mineR = (await rest(rev, 'GET', 'reviews/reviewer/' + rae)).body.mine;
      const slot = mineR.slots && mineR.slots.length ? mineR.slots[0] : mineR.grid[0].ts;
      expect((await rest(rev, 'PATCH', 'reviews/reviewer/' + rae, { slots: [slot] })).status).toBe(200);
      expect((await stu.page.request.post(REST + 'me/file', { headers: stu.h, multipart: { slot: 'portfolio', file: { name: 'portfolio.pdf', mimeType: 'application/pdf', buffer: PDF } } })).status()).toBe(200);
      const b = await rest(stu, 'POST', 'reviews/' + ev.id + '/book', { reviewer: rae, slot, areas: ['Packaging'], note: 'Analytics e2e', url: '', pdf: true });
      expect(b.status, JSON.stringify(b.body)).toBe(200);

      await rev.page.goto('about:blank'); // as above
      await rev.page.goto('/account/#reviews');
      await calls(rev.page);
      await expect(rev.page.locator('.rev-booked').first()).toBeVisible(); // Rae may have booked sessions at other events too
      expect(await rev.page.locator('.rev-booked:not([data-ci-private])').count()).toBe(0);
      await expect.poll(() => paused(rev.page)).toBe(true);
      expect(await stops(rev.page)).toBe(1);
      expect(await cleanAuto(rev.page)).toBeNull();
      await rev.page.evaluate(() => { location.hash = 'overview'; });
      await expect.poll(() => paused(rev.page)).toBe(false);

      // the same list on the Review Event's own page
      await rev.page.goto('about:blank');
      await rev.page.goto(ev.url);
      await calls(rev.page);
      await expect(rev.page.locator('.rev-booked .rev-session')).toHaveCount(1);
      await expect(rev.page.locator('.rev-booked:not([data-ci-private])')).toHaveCount(0);
      await expect.poll(() => paused(rev.page)).toBe(true);
      expect(await cleanAuto(rev.page)).toBeNull();
    } finally {
      // cancel it, trash it, then delete it for good with its Reviewer and Review Session
      await request.post(E2E + 'event-cancel', { data: { id: made.id } });
      await rest(admin, 'DELETE', '/wp/v2/ci_event/' + made.id, undefined, true);
      await admin.page.goto('/wp-admin/admin.php?page=cic-events&tab=events&delete=' + made.id);
      await admin.page.getByRole('button', { name: 'Delete permanently' }).click();
      await expect(admin.page.locator('.notice', { hasText: 'permanently' })).toBeVisible();
      for (const u of [rev, stu, admin]) await u.ctx.close();
    }
  });

  test('an Exhibitor on the Attending students list is paused', async ({ browser, baseURL, request }) => {
    await request.delete(E2E + 'limits');
    const seed = await request.post(E2E + 'expo-seed');
    expect(seed.ok()).toBeTruthy();
    const PK = await seed.json();
    await request.post(E2E + 'dir-terms?login=employer2&on=1');
    const ada = await who(browser, baseURL, 'student');
    const ex = await who(browser, baseURL, 'employer2');
    const admin = await who(browser, baseURL, 'admin');
    let pg = null;
    try {
      expect((await rest(ada, 'POST', 'me/share', { items: ['profile'] })).status).toBe(200);
      expect((await rest(ada, 'POST', 'expo/attend')).status).toBe(201);
      const reg = await rest(ex, 'POST', 'expo/registration', { package_id: PK.table, looking: 'Analytics e2e', reps: [{ name: 'Analytics e2e Rep', email: 'employer2@acme-e2e.example' }] });
      expect(reg.status).toBe(201);
      expect((await request.post(E2E + 'expo-act?rid=' + reg.body.reg.id + '&action=confirm')).ok()).toBeTruthy();
      const made = await admin.page.request.post('/wp-json/wp/v2/pages', { headers: admin.h, data: { title: 'Analytics e2e attending ' + Date.now(), status: 'publish', content: '<!-- wp:ci/section {"s":"expo.attendees","c":true} /-->' } });
      expect(made.status()).toBe(201);
      pg = await made.json();

      await ex.page.goto(pg.link);
      await calls(ex.page);
      await expect(ex.page.locator('[data-ci-private] .expo-att')).toHaveCount(1);
      await expect.poll(() => paused(ex.page)).toBe(true);
      expect(await stops(ex.page)).toBe(1);
      expect(await cleanAuto(ex.page)).toBeNull();
    } finally {
      if (pg) await admin.page.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: admin.h });
      await request.post(E2E + 'dir-terms?login=employer2&on=0');
      await rest(ada, 'POST', 'me/share', { items: [] });
      for (const u of [ada, ex, admin]) await u.ctx.close();
    }
  });
});

// Named events the server sends: queued in the person's request, sent to PostHog's batch endpoint by the
// cic_analytics_flush cron (phEvents runs it). Signed out, the person is the distinct ID in the browser library's cookie.
test.describe('Server events', () => {
  test.describe.configure({ mode: 'serial' });
  const COOKIE = 'ph_phc_e2etest_posthog';

  /** A signed-out browser context, with the browser library's cookie when anon is given. */
  async function visitor(browser, baseURL, anon) {
    const ctx = await browser.newContext({ baseURL });
    if (anon) await ctx.addCookies([{ name: COOKIE, value: encodeURIComponent(JSON.stringify({ distinct_id: anon })), url: baseURL }]);
    return ctx;
  }
  /** Send an inquiry from ctx, as the Start an Inquiry form does, and return what it sent. */
  async function inquire(ctx) {
    const sent = { name: 'Analytics e2e Sender ' + uniq(), email: 'analytics-' + uniq() + '@acme-e2e.example', org: 'Analytics e2e Org', msg: 'Analytics e2e message ' + uniq(), interest: 'Other' };
    const r = await ctx.request.post('/wp-json/ci/v1/inquiry', { data: sent });
    expect(r.status()).toBe(201);
    return sent;
  }
  const requests = async (request) => (await (await request.get('/wp-json/ci-e2e/v1/posthog')).json()).requests;

  test.beforeAll(async ({ browser, baseURL }) => {
    await setKey(browser, baseURL, 'phc_e2etest');
  });
  test.afterAll(async ({ browser, baseURL, request }) => {
    await phDown(request, false);
    await phClear(request);
    await setKey(browser, baseURL, ''); // always left empty, so no other spec loads PostHog
  });
  test.beforeEach(async ({ request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    await phClear(request);
  });

  test('a signed-out inquiry with the cookie sends inquiry_sent as that visitor, with nothing about the sender', async ({ browser, baseURL, request }) => {
    const anon = 'e2e-anon-' + uniq();
    const ctx = await visitor(browser, baseURL, anon);
    try {
      const sent = await inquire(ctx);
      const events = await phEvents(request);
      expect(events).toHaveLength(1);
      const e = events[0];
      expect(e.event).toBe('inquiry_sent');
      expect(e.distinct_id).toBe(anon);
      expect(e.properties).toEqual({ interest: 'Other', role: 'visitor', $lib: 'careers-industry', $geoip_disable: true, $process_person_profile: false });
      const json = JSON.stringify(events);
      for (const s of [sent.name, sent.email, sent.msg, sent.org]) expect(json).not.toContain(s);
      // one request, to the batch endpoint's shape, with the project API key
      const reqs = await requests(request);
      expect(reqs).toHaveLength(1);
      expect(reqs[0].ok).toBe(true);
      expect(reqs[0].body).toMatchObject({ api_key: 'phc_e2etest', historical_migration: false });
      // sent once: a second flush sends nothing more
      expect(await phEvents(request)).toEqual(events);
    } finally {
      await ctx.close();
    }
  });

  test('the same inquiry with no cookie succeeds and sends nothing', async ({ browser, baseURL, request }) => {
    const ctx = await visitor(browser, baseURL);
    try {
      await inquire(ctx);
      expect(await phEvents(request)).toEqual([]);
      expect(await requests(request)).toEqual([]);
    } finally {
      await ctx.close();
    }
  });

  test('with PostHog unreachable, the inquiry still succeeds and its event is sent on the next flush', async ({ browser, baseURL, request }) => {
    const anon = 'e2e-anon-' + uniq();
    const ctx = await visitor(browser, baseURL, anon);
    try {
      await phDown(request, true);
      await inquire(ctx);
      expect(await phEvents(request)).toEqual([]);
      const reqs = await requests(request);
      expect(reqs).toHaveLength(1);
      expect(reqs[0].ok).toBe(false);
      await phDown(request, false);
      const events = await phEvents(request);
      expect(events).toHaveLength(1);
      expect(events[0]).toMatchObject({ event: 'inquiry_sent', distinct_id: anon });
    } finally {
      await phDown(request, false);
      await ctx.close();
    }
  });

  const E2E = '/wp-json/ci-e2e/v1/';
  const REST = '/wp-json/ci/v1/';
  const PLAIN = { $lib: 'careers-industry', $geoip_disable: true };

  /** A person signed in, in a context of their own: the REST headers, their Analytics ID (as the account page hands it to the browser library) and what must never reach PostHog. */
  async function member(browser, baseURL, name) {
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    await fakePostHog(page); // the key is set: /account/ would load the real library from PostHog
    await login(page, name);
    const h = { 'X-WP-Nonce': await restNonce(page) };
    const me = await (await page.request.get('/wp-json/wp/v2/users/me?context=edit', { headers: h })).json();
    await page.goto('/account/');
    const id = await page.evaluate(() => window.CIAnalytics.id);
    expect(id).toMatch(UUID);
    return { ctx, page, h, id, me };
  }
  const post = (u, path, data) => u.page.request.post(REST + path, { headers: u.h, data });
  /** No event holds this person's email, names or WordPress user ID. */
  function expectNoPerson(events, u) {
    const json = JSON.stringify(events);
    for (const v of [u.me.email, u.me.name, u.me.first_name, u.me.last_name].filter(Boolean)) expect(json).not.toContain(v);
    for (const e of events) expect([e.distinct_id, ...Object.values(e.properties)].map(String)).not.toContain(String(u.me.id));
  }

  test('a student signing up for an Event sends event_signed_up once, with its type; a full Event sends waitlisted', async ({ browser, baseURL, request }) => {
    const title = 'Analytics e2e signup ' + uniq();
    const made = await (await request.post(E2E + 'event', { data: { title, date: day(5), from: '16:00', to: '17:00', loc: 'Room 145', type: 'workshops', cap: '1' } })).json();
    expect(made.error).toBe('');
    const ts = (await (await request.get(E2E + 'event-signups?id=' + made.id)).json()).start;
    const ada = await member(browser, baseURL, 'student');
    const sam = await member(browser, baseURL, 'student2');
    try {
      expect((await post(ada, 'signups', { key: made.key, ts })).ok()).toBe(true);
      let events = await phEvents(request);
      expect(events).toHaveLength(1);
      expect(events[0]).toMatchObject({ event: 'event_signed_up', distinct_id: ada.id });
      expect(events[0].properties).toEqual({ event_type: 'workshops', waitlisted: false, role: 'student', ...PLAIN });
      expectNoPerson(events, ada);

      // signing up again changes nothing: no new event
      expect((await post(ada, 'signups', { key: made.key, ts })).ok()).toBe(true);
      expect(await phEvents(request)).toHaveLength(1);

      // another student on the full Event is waitlisted
      expect((await post(sam, 'signups', { key: made.key, ts })).ok()).toBe(true);
      events = await phEvents(request);
      expect(events).toHaveLength(2);
      expect(events[1]).toMatchObject({ event: 'event_signed_up', distinct_id: sam.id });
      expect(events[1].properties).toEqual({ event_type: 'workshops', waitlisted: true, role: 'student', ...PLAIN });
      expectNoPerson(events, sam);
    } finally {
      await request.post(E2E + 'event-cancel', { data: { id: made.id } });
      await ada.ctx.close();
      await sam.ctx.close();
    }
  });

  /** A Reviewer (Rae) approved at a Review Event with two times offered: the times' labels and Unix times. */
  async function offerTwo(browser, baseURL, request, evId, slug) {
    const rae = await member(browser, baseURL, 'reviewer');
    try {
      expect((await post(rae, 'reviews/' + evId + '/reviewers', { areas: ['Packaging'] })).status()).toBe(201);
      const rid = (await (await request.get(E2E + 'rev-reviewer?email=reviewer@illinois.edu&event=' + evId)).json()).id;
      expect((await request.post(E2E + 'rev-approve/' + rid)).ok()).toBeTruthy();
      const grid = (await (await rae.page.request.get(REST + 'reviews/' + slug, { headers: rae.h })).json()).mine.grid;
      expect((await rae.page.request.fetch(REST + 'reviews/reviewer/' + rid, { method: 'PATCH', headers: rae.h, data: { slots: [grid[0].ts, grid[1].ts] } })).status()).toBe(200);
      return { rid, times: [grid[0].ts, grid[1].ts] };
    } finally {
      await rae.ctx.close();
    }
  }
  const BOOK = { areas: ['Packaging'], note: 'Analytics e2e', url: 'https://example.com/portfolio', pdf: false };

  test('a student booking a Review Session sends review_session_booked with at_expo false; a staff walk-in sends nothing', async ({ browser, baseURL, request, page }) => {
    const title = 'Analytics e2e reviews ' + uniq();
    const made = await (await request.post(E2E + 'event', { data: { title, date: day(3), from: '10:00', to: '14:00', type: 'reviews', loc: 'Art and Design 145', booking: '1' } })).json();
    expect(made.error).toBe('');
    const ev = (await (await request.get(E2E + 'event-rev?id=' + made.id)).json()).row;
    const ada = await member(browser, baseURL, 'student');
    try {
      const { rid, times } = await offerTwo(browser, baseURL, request, ev.id, ev.slug);
      await phClear(request);
      const b = await post(ada, 'reviews/' + ev.id + '/book', { reviewer: rid, slot: times[0], ...BOOK });
      expect(b.status(), await b.text()).toBe(200);
      const events = await phEvents(request);
      expect(events).toHaveLength(1);
      expect(events[0]).toMatchObject({ event: 'review_session_booked', distinct_id: ada.id });
      expect(events[0].properties).toEqual({ at_expo: false, role: 'student', ...PLAIN });
      expectNoPerson(events, ada);

      // staff add the other student as a walk-in on the grid: nothing is sent for it
      const label = (await (await ada.page.request.get(REST + 'reviews/' + ev.slug, { headers: ada.h })).json()).reviewers.find((r) => r.name === 'Rae Viewer').times.find((t) => t.ts === times[1]).label;
      await login(page, 'admin');
      await page.goto('/wp-admin/admin.php?page=cic-events&tab=reviews&ev=' + ev.id);
      const cell = page.locator('#rev-grid tbody tr').filter({ has: page.locator('th', { hasText: 'Rae Viewer' }) }).locator('td[data-label="' + label + '"]');
      await cell.locator('summary').click();
      await cell.locator('input[name=email]').fill('student2@illinois.edu');
      await cell.getByRole('button', { name: 'Add' }).click();
      await expect(page.locator('.notice-success')).toContainText('Added');
      expect(await phEvents(request)).toEqual(events);
    } finally {
      await request.post(E2E + 'event-cancel', { data: { id: made.id } });
      await ada.ctx.close();
    }
  });

  test('a booking at an Expo’s Review Event sends review_session_booked with at_expo true, and no expo_registered', async ({ browser, baseURL, request }) => {
    expect((await request.post(E2E + 'expo-seed')).ok()).toBeTruthy();
    const rev = await (await request.post(E2E + 'expo-review?create=1')).json();
    await request.post(E2E + 'expo-review?book_days=60'); // the Expo is 40 days out: open booking now
    const ada = await member(browser, baseURL, 'student3');
    try {
      const { rid, times } = await offerTwo(browser, baseURL, request, rev.id, rev.slug);
      await phClear(request);
      const b = await post(ada, 'reviews/' + rev.id + '/book', { reviewer: rid, slot: times[0], ...BOOK });
      expect(b.status(), await b.text()).toBe(200);
      const events = await phEvents(request);
      expect(events.map((e) => e.event)).toEqual(['review_session_booked']);
      expect(events[0]).toMatchObject({ distinct_id: ada.id });
      expect(events[0].properties).toEqual({ at_expo: true, role: 'student', ...PLAIN });
      expectNoPerson(events, ada);
    } finally {
      await ada.ctx.close();
    }
  });

  test('a student registering as an Expo Attendee sends expo_registered with only its role; staff adding one sends nothing', async ({ browser, baseURL, request, page }) => {
    const seed = await (await request.post(E2E + 'expo-seed')).json();
    const ada = await member(browser, baseURL, 'student');
    try {
      await phClear(request);
      expect((await post(ada, 'expo/attend')).status()).toBe(201);
      const events = await phEvents(request);
      expect(events).toHaveLength(1);
      expect(events[0]).toMatchObject({ event: 'expo_registered', distinct_id: ada.id });
      expect(events[0].properties).toEqual({ role: 'student', ...PLAIN });
      expectNoPerson(events, ada);

      // staff "Add an Expo Attendee": nothing more
      await login(page, 'admin');
      await page.goto('/wp-admin/admin.php?page=cic-events&tab=expo&expo=' + seed.id);
      await page.fill('#expo-attend-email', 'student2@illinois.edu');
      await Promise.all([page.waitForNavigation(), page.locator('#expo-attend-add button').click()]);
      await expect(page.locator('.notice-success')).toContainText('Added Sam student2 as an Expo Attendee');
      expect(await phEvents(request)).toEqual(events);
    } finally {
      await ada.ctx.close();
    }
  });

  test('a partner joining sends account_created as pending with via email and the requested role; joining again with that email sends nothing', async ({ browser, baseURL, request }) => {
    const email = 'analytics-' + uniq() + '@acme-e2e.example';
    const pass = 'Partner-e2e-Pass1!';
    const join = { role: 'employer', first: 'Analytics', last: 'E2e', email, title: 'Lead', org: 'Analytics e2e Org', password: pass, agree: true };
    const ctx = await browser.newContext({ baseURL });
    try {
      await clearMail(request);
      expect((await ctx.request.post(REST + 'auth/join', { data: join })).status()).toBe(201);
      const events = await phEvents(request);
      expect(events).toHaveLength(1);
      expect(events[0].event).toBe('account_created');
      expect(events[0].distinct_id).toMatch(UUID);
      expect(events[0].properties).toEqual({ via: 'email', requested_role: 'partner', role: 'pending', ...PLAIN });
      const json = JSON.stringify(events);
      for (const s of [email, 'Analytics', 'Analytics e2e Org']) expect(json).not.toContain(s);

      // joining again with the same email says nothing new and sends nothing
      expect((await ctx.request.post(REST + 'auth/join', { data: join })).status()).toBe(201);
      expect(await phEvents(request)).toEqual(events);

      // the new account's Analytics ID is the event's distinct ID: confirm the email, finish two-step verification by email
      // (the sign-in cookie is set only then), and read what the page hands the library
      await ctx.request.post(linkIn(await waitForMail(request, (x) => x.to.includes(email) && /cic_verify=/.test(x.message)), /cic_verify=/)) // the button: opening the link only asks;
      expect((await ctx.request.post(REST + 'auth/signin', { data: { email, password: pass } })).ok()).toBe(true);
      expect((await ctx.request.post(REST + 'auth/setup', { data: { method: 'email' } })).status()).toBe(200);
      const codeMail = await waitForMail(request, (x) => x.to.includes(email) && /\b\d{6}\b/.test(x.subject + x.message.replace(/<[^>]+>/g, ' ')) && !/cic_verify=/.test(x.message));
      const code = (codeMail.subject + ' ' + codeMail.message.replace(/<[^>]+>/g, ' ')).match(/\b(\d{6})\b/)[1];
      expect((await ctx.request.post(REST + 'auth/setup/confirm', { data: { code } })).status()).toBe(200);
      const page = await ctx.newPage();
      await fakePostHog(page);
      await page.goto('/');
      expect(await page.evaluate(() => window.CIAnalytics.id)).toBe(events[0].distinct_id);
    } finally {
      await request.post(E2E + 'privacy/run?what=delete&email=' + encodeURIComponent(email));
      await ctx.close();
    }
  });

  test('saving jobs sends job_saved for each new one only: removing one, or posting the same list, sends nothing', async ({ browser, baseURL, request }) => {
    const ada = await member(browser, baseURL, 'student');
    const keys = [1, 2, 3, 4].map((n) => 'analytics-e2e-job-' + uniq() + '-' + n);
    await post(ada, 'me/saved', { saved: [] }); // start from none saved, then forget what that sent
    await phClear(request);
    try {
      // [list posted, events sent so far]: nothing is saved yet, three new, one more, one removed, the same list again
      const steps = [[[], 0], [keys.slice(0, 3), 3], [keys, 4], [keys.slice(1), 4], [keys.slice(1), 4]];
      for (const [saved, total] of steps) {
        expect((await post(ada, 'me/saved', { saved })).status()).toBe(200);
        const events = await phEvents(request);
        expect(events.map((e) => e.event)).toEqual(Array(total).fill('job_saved'));
        for (const e of events) {
          expect(e.distinct_id).toBe(ada.id);
          expect(e.properties).toEqual({ role: 'student', ...PLAIN });
        }
        expectNoPerson(events, ada);
        for (const k of keys) expect(JSON.stringify(events)).not.toContain(k);
      }
    } finally {
      await post(ada, 'me/saved', { saved: [] });
      await ada.ctx.close();
    }
  });

  test('a signed-out advising request with the cookie sends advising_request_sent as that visitor; a student moving theirs sends nothing', async ({ browser, baseURL, request }) => {
    const d = await (await request.get(REST + 'advising')).json();
    const slots = d.days.flatMap((x) => x.slots).filter((s) => s.open);
    expect(slots.length, 'three open advising times').toBeGreaterThanOrEqual(3);
    const anon = 'e2e-anon-' + uniq();
    const ctx = await visitor(browser, baseURL, anon);
    const ada = await member(browser, baseURL, 'student');
    // cancels each of the student's requests that can still change
    const cancelOpen = async () => {
      const now = await (await ada.page.request.get(REST + 'me', { headers: ada.h })).json();
      for (const a of (now.advising || []).filter((x) => x.canChange)) await post(ada, 'me/advising/cancel', { id: a.id });
    };
    let mine = 0;
    try {
      // an open request left by an earlier spec would make the student's own request below a 409 (one open at a time)
      await cancelOpen();
      const sent = { type: 'advising', ts: slots[0].ts, name: 'Analytics e2e Visitor', email: 'analytics-' + uniq() + '@illinois.edu', topic: d.topics[0], format: 'in-person', notes: 'Analytics e2e notes' };
      const r = await ctx.request.post(REST + 'advising/request', { data: sent });
      expect(r.status(), await r.text()).toBe(201);
      const events = await phEvents(request);
      expect(events).toHaveLength(1);
      expect(events[0]).toMatchObject({ event: 'advising_request_sent', distinct_id: anon });
      expect(events[0].properties).toEqual({ request_type: 'advising', format: 'in-person', role: 'visitor', $process_person_profile: false, ...PLAIN });
      const json = JSON.stringify(events);
      for (const s of [sent.name, sent.email, sent.notes]) expect(json).not.toContain(s);

      // a student's own request, moved from the account screen: the request is one event, the move none
      const mineR = await post(ada, 'advising/request', { type: 'advising', ts: slots[1].ts, name: 'Ada Student', email: 'student@illinois.edu', topic: d.topics[0], format: 'in-person' });
      expect(mineR.status(), await mineR.text()).toBe(201);
      const after = await phEvents(request);
      expect(after).toHaveLength(2);
      expect(after[1]).toMatchObject({ event: 'advising_request_sent', distinct_id: ada.id });
      expect(after[1].properties).toEqual({ request_type: 'advising', format: 'in-person', role: 'student', ...PLAIN });
      const data = await (await ada.page.request.get(REST + 'me', { headers: ada.h })).json();
      mine = ((data.advising || []).find((a) => a.canChange && a.start === slots[1].ts) || {}).id || 0;
      expect(mine).toBeGreaterThan(0);
      const moved = await post(ada, 'me/advising/move', { id: mine, ts: slots[2].ts });
      expect(moved.status(), await moved.text()).toBe(200);
      expect(await phEvents(request)).toEqual(after);
    } finally {
      // so a retry or the next run starts with none open. The visitor's request at slots[0] stays: no route cancels one without its emailed link
      await cancelOpen();
      await ctx.close();
      await ada.ctx.close();
    }
  });

  // last: it empties the key (afterAll leaves it empty too)
  test('emptying the key while an event waits sends nothing, and drops the event', async ({ browser, baseURL, request }) => {
    const ctx = await visitor(browser, baseURL, 'e2e-anon-' + uniq());
    try {
      await inquire(ctx); // queued, not flushed
      await setKey(browser, baseURL, '');
      await runCron(request, 'cic_analytics_flush');
      expect(await requests(request)).toEqual([]);
      // the queue was emptied, not kept: with the key back, there is nothing to send
      await setKey(browser, baseURL, 'phc_e2etest');
      expect(await phEvents(request)).toEqual([]);
      expect(await requests(request)).toEqual([]);
    } finally {
      await ctx.close();
    }
  });
});

// Erasure and Account Deletion (phase 3): the account's Analytics ID is queued for deletion and the cic_analytics_erase
// cron (phDeletes runs it) asks PostHog's delete endpoint to delete that person, with their events and recordings, and
// again a day later (the second pass; due() makes it due now). The test site defines a stand-in personal API key while
// phPersonal is on, and keeps each request's address and whether it carried that key, never the key. Each test erases a
// throwaway student of its own (privacy/setup).
test.describe('Erasure and Account Deletion', () => {
  test.describe.configure({ mode: 'serial' });
  const E2E = '/wp-json/ci-e2e/v1/';
  const MSG = 'What PostHog holds about this account is being deleted from it. The activity log shows when it’s done.';
  const DEL_URL = 'https://us.posthog.com/api/projects/42/persons/bulk_delete/';
  const privacy = async (request, what, email) => {
    const r = await request.post(E2E + 'privacy/run?what=' + what + '&email=' + encodeURIComponent(email));
    expect(r.ok(), await r.text()).toBe(true);
    return r.json();
  };
  const kept = async (request) => (await (await request.get(E2E + 'posthog')).json()).requests;
  const people = [];
  /** A throwaway student, with an Analytics ID unless bare. */
  async function student(request, bare) {
    const p = await (await request.post(E2E + 'privacy/setup')).json();
    people.push(p.email);
    if (bare) return p;
    const { aid } = await privacy(request, 'aid', p.email);
    expect(aid).toMatch(UUID);
    return { ...p, aid };
  }
  const delBody = (id) => ({ distinct_ids: [id], delete_events: true, delete_recordings: true });
  /** Make every pending deletion due now: the second pass, or a failed one's next try, without waiting. */
  const due = (request) => privacy(request, 'due', '');
  const count = (list, action) => list.filter((a) => a === action).length;

  test.beforeAll(async ({ browser, baseURL, request }) => {
    await setKey(browser, baseURL, 'phc_e2etest', '42');
    await phPersonal(request, true);
  });
  test.afterAll(async ({ browser, baseURL, request }) => {
    // the request-level switches first, so a failed sign-in in setKey can't leave them on
    await phDown(request, false);
    await phPersonal(request, false);
    for (const email of people) await request.post(E2E + 'privacy/run?what=delete&email=' + encodeURIComponent(email));
    await phClear(request);
    await setKey(browser, baseURL, ''); // always left empty, so no other spec loads PostHog
  });
  test.beforeEach(async ({ request }) => {
    await phClear(request);
  });

  test('an Erasure deletes the Analytics ID from PostHog, drops its waiting events and gives the account a new one', async ({ request }) => {
    const p = await student(request);
    expect(await privacy(request, 'queue', p.email)).toEqual({ queued: true });
    const er = await privacy(request, 'erase', p.email);
    expect(er['cic-account'].messages).toContain(MSG);
    let s = await privacy(request, 'state', p.email);
    expect(s.aid).toBe('');
    expect(s.logActions).toContain('posthog_queued');
    expect(s.logActions).not.toContain('posthog_deleted');
    expect(s.phPending).toBe(1);

    const dels = await phDeletes(request);
    expect(dels).toHaveLength(1);
    expect(dels[0]).toEqual({ url: DEL_URL, body: delBody(p.aid), ok: true, auth: true });
    // the event queued before the Erasure was dropped, never sent
    expect((await phEvents(request)).filter((e) => e.distinct_id === p.aid)).toEqual([]);
    // the personal key is nowhere in what the test site kept
    expect(JSON.stringify(await kept(request))).not.toContain('phx_e2e_personal');

    s = await privacy(request, 'state', p.email);
    expect(s.logActions).toContain('posthog_deleted');
    // kept for the second pass, a day on: the next run sends nothing more
    expect(s.phPending).toBe(1);
    const { aid } = await privacy(request, 'aid', p.email);
    expect(aid).toMatch(UUID);
    expect(aid).not.toBe(p.aid);
    expect(await phDeletes(request)).toHaveLength(1);

    // the second pass deletes the same ID again (events a tab still open sent after the first), logs nothing more
    await due(request);
    const again = await phDeletes(request);
    expect(again).toHaveLength(2);
    expect(again[1]).toEqual({ url: DEL_URL, body: delBody(p.aid), ok: true, auth: true });
    s = await privacy(request, 'state', p.email);
    expect(count(s.logActions, 'posthog_deleted')).toBe(1);
    expect(s.phPending).toBe(0);
    expect(await phDeletes(request)).toHaveLength(2);
  });

  test('an Account Deletion deletes the Analytics ID from PostHog', async ({ request }) => {
    const p = await student(request);
    expect((await privacy(request, 'delete', p.email)).deleted).toBe(true);
    let dels = await phDeletes(request);
    expect(dels).toHaveLength(1);
    expect(dels[0]).toEqual({ url: DEL_URL, body: delBody(p.aid), ok: true, auth: true });
    expect((await privacy(request, 'state', p.email)).phPending).toBe(1);
    await due(request);
    dels = await phDeletes(request);
    expect(dels).toHaveLength(2);
    expect(dels[1]).toEqual({ url: DEL_URL, body: delBody(p.aid), ok: true, auth: true });
    expect((await privacy(request, 'state', p.email)).phPending).toBe(0);
  });

  test('with PostHog unreachable the deletion fails, is kept and is sent on the next run', async ({ request }) => {
    const p = await student(request);
    try {
      await phDown(request, true);
      await privacy(request, 'erase', p.email);
      let dels = await phDeletes(request);
      expect(dels).toHaveLength(1);
      expect(dels[0]).toMatchObject({ url: DEL_URL, body: delBody(p.aid), ok: false });
      let s = await privacy(request, 'state', p.email);
      expect(s.logActions).toContain('posthog_failed');
      expect(s.logActions).not.toContain('posthog_deleted');
      expect(s.phPending).toBe(1);

      await phDown(request, false);
      // the failed one waits five minutes before its next try
      expect(await phDeletes(request)).toHaveLength(1);
      await due(request);
      dels = await phDeletes(request);
      expect(dels).toHaveLength(2);
      expect(dels[1]).toEqual({ url: DEL_URL, body: delBody(p.aid), ok: true, auth: true });
      s = await privacy(request, 'state', p.email);
      expect(s.logActions).toContain('posthog_deleted');
      expect(s.phPending).toBe(1); // the second pass
    } finally {
      await phDown(request, false);
    }
  });

  test('without the personal API key the deletion waits, and is sent once the key is there', async ({ request }) => {
    const p = await student(request);
    try {
      await phPersonal(request, false);
      await privacy(request, 'erase', p.email);
      const s = await privacy(request, 'state', p.email);
      expect(s.aid).toBe('');
      expect(s.logActions).toContain('posthog_queued');
      expect(await phDeletes(request)).toEqual([]);
      expect((await privacy(request, 'state', p.email)).phPending).toBe(1);

      await phPersonal(request, true);
      const dels = await phDeletes(request);
      expect(dels).toHaveLength(1);
      expect(dels[0]).toEqual({ url: DEL_URL, body: delBody(p.aid), ok: true, auth: true });
      expect((await privacy(request, 'state', p.email)).phPending).toBe(1); // the second pass
    } finally {
      await phPersonal(request, true);
    }
  });

  // last: it empties the project API key (afterAll leaves it empty too)
  test('with the project API key empty the deletion waits and nothing reaches PostHog, and it is sent once the key is back', async ({ browser, baseURL, request }) => {
    const p = await student(request);
    // the personal key and the Project ID stay: only the project API key is gone, so analytics is off
    await setKey(browser, baseURL, '', '42');
    const er = await privacy(request, 'erase', p.email);
    expect(er['cic-account'].messages).toContain(MSG);
    let s = await privacy(request, 'state', p.email);
    expect(s.aid).toBe('');
    expect(s.logActions).toContain('posthog_queued');
    expect(await phDeletes(request)).toEqual([]);
    expect(await kept(request)).toEqual([]); // no request to PostHog at all
    expect((await privacy(request, 'state', p.email)).phPending).toBe(1);

    // an account that never had an Analytics ID queues nothing
    const bare = await student(request, true);
    const er2 = await privacy(request, 'erase', bare.email);
    expect(er2['cic-account'].messages).not.toContain(MSG);
    s = await privacy(request, 'state', bare.email);
    expect(s.aid).toBe('');
    expect(s.logActions).not.toContain('posthog_queued');
    expect(s.phPending).toBe(1);

    await setKey(browser, baseURL, 'phc_e2etest', '42');
    const dels = await phDeletes(request);
    expect(dels).toHaveLength(1);
    expect(dels[0]).toEqual({ url: DEL_URL, body: delBody(p.aid), ok: true, auth: true });
    s = await privacy(request, 'state', p.email);
    expect(s.logActions).toContain('posthog_deleted');
    expect(s.phPending).toBe(1); // the second pass
    await setKey(browser, baseURL, '');
  });
});

// The Analytics tab once Erasure can delete from PostHog, and while it waits because the key is empty: a group of its
// own, so the serial Erasure tests above don't stop at it. The switches are turned off first after it, then the key and
// Project ID emptied.
test.describe('Analytics tab, Erasure ready', () => {
  test.describe.configure({ mode: 'serial' }); // the second test empties the key the first needs
  test.beforeAll(async ({ browser, baseURL, request }) => {
    await phPersonal(request, true);
    await setKey(browser, baseURL, 'phc_e2etest', '42');
  });
  test.afterAll(async ({ browser, baseURL, request }) => {
    await phPersonal(request, false);
    await setKey(browser, baseURL, '');
  });

  test('with the personal API key and a Project ID, the Analytics tab says Erasure deletes from PostHog', async ({ page }) => {
    await login(page, 'admin');
    await page.goto(TAB);
    const body = page.locator('.cic-hub-body');
    await expect(body).toContainText('Personal API key found in wp-config.php; Erasure deletes from PostHog. The key needs the person:write scope.');
    await expect(body).not.toContainText('phx_e2e_personal');
  });

  test('with the key empty but the personal API key and Project ID set, the Analytics tab says Erasure waits', async ({ browser, baseURL, page }) => {
    await setKey(browser, baseURL, '', '42');
    await login(page, 'admin');
    await page.goto(TAB);
    const body = page.locator('.cic-hub-body');
    await expect(body).toContainText('Personal API key found in wp-config.php. Erasure waits while analytics is off: deletions go to PostHog once the project API key is saved again. The key needs the person:write scope.');
    await expect(body).not.toContainText('Erasure deletes from PostHog');
    await expect(body).not.toContainText('phx_e2e_personal');
  });
});
