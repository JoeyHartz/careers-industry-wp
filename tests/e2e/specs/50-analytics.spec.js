// Analytics: the Settings › Analytics tab, and loading PostHog on front-end pages. The option is always left empty so no
// other spec loads PostHog. No request here ever reaches PostHog: the library is a fake that records its calls.
const { test, expect } = require('@playwright/test');
const { login, restNonce } = require('../helpers');

const TAB = '/wp-admin/admin.php?page=cic-settings&tab=analytics';
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/;

/** Fill the Analytics tab's two fields and save, on the tab already open. */
async function save(page, key, project = '') {
  await page.locator('#cic-ph-key').fill(key);
  await page.locator('#cic-ph-project').fill(project);
  await page.getByRole('button', { name: 'Save analytics settings' }).click();
}

test.describe('Analytics tab', () => {
  test('saving a project API key turns analytics on, a wrong one is refused, an empty one turns it off', async ({ page }) => {
    await login(page, 'admin');
    const body = page.locator('.cic-hub-body');
    try {
      await page.goto(TAB);
      await expect(page.locator('.nav-tab-active')).toHaveText('Analytics');
      await expect(body).toContainText('Analytics is off. The site loads nothing from PostHog.');

      await save(page, 'phc_e2etest');
      await expect(page.locator('.notice-success', { hasText: 'Saved.' })).toBeVisible();
      await expect(body).toContainText('Analytics is on. Recordings and events go to PostHog’s US cloud.');
      await expect(body).toContainText('Erasure can’t delete from PostHog until you add a personal API key: add define( \'CI_POSTHOG_PERSONAL_KEY\', \'…\' ); to wp-config.php, and the Project ID.');

      await save(page, 'phc_e2etest', '12345');
      await expect(body).toContainText('Erasure can’t delete from PostHog until you add a personal API key: add define( \'CI_POSTHOG_PERSONAL_KEY\', \'…\' ); to wp-config.php.');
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

/** Set the Project API key through the tab as admin, in a context of its own so the test's page keeps its own sign-in. */
async function setKey(browser, baseURL, key) {
  const ctx = await browser.newContext({ baseURL });
  try {
    const page = await ctx.newPage();
    await login(page, 'admin');
    await page.goto(TAB);
    await save(page, key);
    await expect(page.locator('.cic-hub-body')).toContainText(key ? 'Analytics is on.' : 'Analytics is off.');
  } finally {
    await ctx.close();
  }
}

// The library the snippet asks for: window.posthog with methods that record [name, args] in window.__ph. It replaces the
// snippet's stub and replays the calls queued on it, as the real library does; init keeps the config and calls loaded().
const FAKE = `(function () {
  var stub = window.posthog || [];
  var ph = { __loaded: true, __SV: 1, config: null };
  window.__ph = window.__ph || [];
  ['init', 'identify', 'reset', 'capture', 'stopSessionRecording', 'startSessionRecording', 'get_property'].forEach(function (m) {
    ph[m] = function () {
      var args = [].slice.call(arguments);
      window.__ph.push([m, args]);
      if (m === 'init') { ph.config = args[1]; if (args[1] && args[1].loaded) args[1].loaded(ph); }
      if (m === 'get_property') return args[0] === '$user_state' ? window.__phState : undefined;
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
      expect(init[1]).toMatchObject({ api_host: 'https://us.i.posthog.com', persistence: 'cookie', autocapture: true, capture_pageview: true, capture_pageleave: true, disable_session_recording: false, session_recording: { maskAllInputs: true } });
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
