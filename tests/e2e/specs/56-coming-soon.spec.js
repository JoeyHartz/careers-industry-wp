// Coming Soon mode (phase 1, the page gate). While it is on (Settings › Accounts › Coming soon), only Approved accounts,
// Administrators and Editors use the site; everyone else gets the coming-soon page, except the Sign In, Create an
// Account, Privacy and Terms pages, their own account page when signed in, and a private link that checks out on its own
// kind of page. The mode is turned on through the test helper (POST ci-e2e/v1/soon) and always turned off after.
// Serial: the tests turn the mode on and off in order, and later ones use what beforeAll seeded.
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const { login, runCron, waitForMail, linkIn, restNonce, USERS, day, uniq } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const E2E = '/wp-json/ci-e2e/v1/';
const H1 = 'The new Careers & Industry site is coming soon';
const WAITING = 'Your account is waiting for approval. Once Industry Relations approves it, you can use the site.';
const PEND = { login: 'soonpend', pass: 'soonpend-e2e-Pass1!' };
const MY_EXPO = '/events/illinois-design-expo/my-expo/';

/** Turn Coming Soon mode on or off; checks the helper's answer. */
async function soon(request, on) {
  const r = await request.post(E2E + 'soon', { data: { on: on ? 1 : 0 } });
  expect(r.ok(), await r.text()).toBeTruthy();
  expect(await r.json()).toEqual({ soon: on ? 1 : 0 });
}

/** A page address with these query values added. */
const withQuery = (link, q) => link + (link.includes('?') ? '&' : '?') + new URLSearchParams(q).toString();

/** The response's headers and body check out as the coming-soon page (rule 5). */
async function isSoonResponse(r, what) {
  expect(r.status(), what).toBe(200);
  const h = r.headers();
  expect(h['content-type'], what).toMatch(/^text\/html; charset=UTF-8/i);
  expect(h['cache-control'], what).toContain('no-store');
  expect(h['x-robots-tag'], what).toBe('noindex, nofollow');
  const html = await r.text();
  expect(html, what).toContain('<h1>The new Careers &amp; Industry site is coming soon</h1>');
  expect(html, what).not.toContain('<script');
  expect(html, what).not.toContain('window.CI');
  return html;
}

/** The page in the browser is the coming-soon page: its one h1, the robots meta, no script and no window.CI. */
async function isSoonPage(page, what) {
  await expect(page.locator('h1'), what).toHaveText(H1);
  await expect(page.locator('h1'), what).toHaveCount(1);
  await expect(page.locator('meta[name=robots][content=noindex]'), what).toHaveCount(1);
  await expect(page.locator('script'), what).toHaveCount(0);
  expect(await page.evaluate(() => typeof window.CI), what).toBe('undefined');
}

/** The site's data a page's window.CI carries that the open pages and the account page drop while the mode is on. */
const SITE_DATA = ['expo', 'expoMenu', 'site', 'events', 'calendar', 'revs', 'revEvent', 'palPages', 'advisingBackup', 'feedRaw'];

/** The page's window.CI keys. */
const ciKeys = (page) => page.evaluate(() => Object.keys(window.CI || {}));

/** The page's window.CI carries none of the site's data. */
async function noSiteData(page, what) {
  const keys = await ciKeys(page);
  for (const k of SITE_DATA) expect(keys, what + ': window.CI.' + k).not.toContain(k);
}

/** The Sign in button's to= (null when it has none). */
async function signinTo(page) {
  const href = await page.locator('.cs-card a.btn.solid', { hasText: 'Sign in' }).getAttribute('href');
  return new URL(href, page.url()).searchParams.get('to');
}

/** Fill in and send the wp-login.php form the page is on (keeping its redirect_to). */
async function sendLoginForm(page, user, pass) {
  await expect(page).toHaveURL(/wp-login\.php/);
  let filled = false;
  for (let i = 0; i < 3 && !filled; i++) {
    await page.fill('#user_login', user);
    await page.fill('#user_pass', pass);
    filled = (await page.inputValue('#user_login')) === user && (await page.inputValue('#user_pass')) === pass;
  }
  expect(filled).toBe(true);
  await Promise.all([page.waitForNavigation(), page.click('#wp-submit')]);
  await expect(page.locator('#login_error')).toHaveCount(0);
}

let EV = null; // the test Event: { id, url }
let REV = null; // the Reviewer link: { url (the Review Event page), r, t }
let SURVEY = null; // the Expo survey link: { id, sig }
let REV_EV = 0; // an Event with its own Review Event (deleted after, with its Reviewer and Review Session)
let PEND_ID = 0;
let HERO = ''; // the home page's hero heading, read with the mode off
let EVENTS_H1 = ''; // the Fairs & Events page's heading, read with the mode off

test.beforeAll(async ({ request, browser }) => {
  test.setTimeout(120000);
  await soon(request, false);
  await request.delete(E2E + 'limits');
  const p = await request.post(E2E + 'soon-pending');
  expect(p.ok(), await p.text()).toBeTruthy();
  PEND_ID = (await p.json()).id;
  expect(PEND_ID).toBeGreaterThan(0);
  // an Event of our own (deleted after)
  const title = 'Coming soon test ' + uniq();
  const e = await request.post(E2E + 'event', { data: { title, date: day(5), from: '16:00', to: '17:00', loc: 'Art & Design Building, Room 145', type: 'workshops' } });
  expect(e.ok(), await e.text()).toBeTruthy();
  EV = { ...(await e.json()), title };
  expect(EV.error).toBe('');
  // a Reviewer's link to Portfolio Review Night, as spec 22 makes one: a sign-up with no account, approved, and its email
  await request.post(E2E + 'rev-seed');
  await runCron(request, 'cic_rev_hourly');
  const page = await browser.newPage();
  await page.goto('/events/portfolio-reviews/');
  const href = await page.locator('#view a[href*="/events/portfolio-reviews/"][href*="-20"]').evaluateAll((as) => as.map((a) => a.getAttribute('href')).find((h) => /portfolio-review-night/.test(h)));
  await page.close();
  expect(href).toBeTruthy();
  const slug = href.replace(/\/$/, '').split('/').pop();
  const pub = await (await request.get('/wp-json/ci/v1/reviews/' + slug)).json();
  const email = 'soon.reviewer.' + Date.now() + '@example.com';
  expect((await request.post('/wp-json/ci/v1/reviews/' + pub.id + '/reviewers', { data: { name: 'Sunny Soon', email, areas: ['Motion'] } })).status()).toBe(201);
  const rid = (await (await request.get(E2E + 'rev-reviewer?email=' + encodeURIComponent(email) + '&event=' + pub.id)).json()).id;
  expect(rid).toBeGreaterThan(0);
  expect((await request.post(E2E + 'rev-approve/' + rid)).ok()).toBeTruthy();
  await runCron(request, 'cic_acct_mailq');
  const m = await waitForMail(request, (x) => x.to.includes(email) && /you.re reviewing/i.test(x.subject));
  const link = new URL(linkIn(m, /\?r=\d+&t=/));
  REV = { url: link.pathname, r: link.searchParams.get('r'), t: link.searchParams.get('t') };
  expect(REV.url).toContain(slug);
  // an Expo survey link: a fresh Expo and a survey row for a student (as spec 30 makes one; nothing is emailed)
  const x = await request.post(E2E + 'expo-seed');
  expect(x.ok(), await x.text()).toBeTruthy();
  const expo = (await x.json()).id;
  const made = await request.post(E2E + 'expo-surveys?' + new URLSearchParams({ expo: String(expo), make: 'soon.rater@illinois.edu', items: '' }));
  expect(made.ok(), await made.text()).toBeTruthy();
  const sid = (await made.json()).id;
  const row = (await (await request.get(E2E + 'expo-surveys?expo=' + expo)).json()).rows.find((rw) => rw.id === sid);
  SURVEY = { id: sid, sig: row.sig };
});

test.afterAll(async ({ request, browser }) => {
  await soon(request, false); // always: every other spec expects the site open
  if (REV) await request.post(E2E + 'rev-status/' + REV.r + '?status=withdrawn');
  if (REV_EV) {
    // as spec 35 deletes an Event with records: cancel it, trash it, then delete it for good from the Trash's screen
    expect((await request.post(E2E + 'event-cancel', { data: { id: REV_EV } })).ok()).toBeTruthy();
    const page = await browser.newPage();
    await login(page, 'admin');
    const del = await page.request.delete('/wp-json/wp/v2/ci_event/' + REV_EV, { headers: { 'X-WP-Nonce': await restNonce(page) } });
    expect(del.status(), await del.text()).toBe(200);
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=events&delete=' + REV_EV);
    await page.getByRole('button', { name: 'Delete permanently' }).click();
    await expect(page.locator('.notice').filter({ hasText: 'Deleted “' })).toBeVisible();
    await page.close();
    expect((await (await request.get(E2E + 'event-rev?id=' + REV_EV)).json()).row).toBeNull();
    await runCron(request, 'cic_acct_mailq'); // send the cancellation now, so it waits in no later spec's queue
  }
  if (PEND_ID) await request.post(E2E + 'contact-delete-user', { data: { id: PEND_ID } });
  if (EV) {
    const page = await browser.newPage();
    await login(page, 'admin');
    await page.request.delete('/wp-json/wp/v2/ci_event/' + EV.id + '?force=true', { headers: { 'X-WP-Nonce': await restNonce(page) } });
    await page.close();
  }
});

test('mode off: the home page is the site, with no noindex header; the site-account link goes to the account page', async ({ page, request }) => {
  const r = await request.get('/');
  expect(r.status()).toBe(200);
  expect(r.headers()['x-robots-tag']).toBeUndefined();
  await page.goto('/');
  await expect(page.locator('h1').first()).not.toHaveText(H1);
  expect(await page.evaluate(() => typeof window.CI)).toBe('object');
  HERO = ((await page.locator('h1').first().textContent()) || '').trim();
  expect(HERO).not.toBe('');
  await page.goto('/events/');
  EVENTS_H1 = ((await page.locator('h1').first().textContent()) || '').trim();
  expect(EVENTS_H1).not.toBe('');
  // Sign In's window.CI carries the site's data as before: the Expo, the site's data and the menu's pages
  await page.goto('/sign-in/');
  const offKeys = await ciKeys(page);
  for (const k of ['expo', 'site', 'palPages', 'feedRaw']) expect(offKeys, 'mode off: window.CI.' + k).toContain(k);
  // the site-account link is ACCT.local as it always was, to= or not
  const events = new URL('/events/', page.url()).href;
  for (const path of ['/sign-in/', '/sign-in/?to=' + encodeURIComponent(events)]) {
    await page.goto(path);
    const local = await page.getByRole('link', { name: 'sign in with a site account' }).getAttribute('href');
    const acct = await page.evaluate(() => window.CI.acct);
    expect(local, path).toBe(acct.local);
    expect(new URL(local, page.url()).searchParams.get('redirect_to'), path).toBe(acct.account);
  }
});

test('mode on, signed out: the home page, Fairs & Events, an Event and the Job board get the coming-soon page', async ({ page, request }) => {
  await soon(request, true);
  for (const path of ['/', '/events/', new URL(EV.url).pathname, '/jobs/']) {
    await isSoonResponse(await request.get(path), path);
    await page.goto(path);
    await isSoonPage(page, path);
  }
  // nothing of the page asked for: not the Event's title, not Fairs & Events' heading
  const esc = (t) => t.replace(/&/g, '&amp;');
  const evHtml = await (await request.get(new URL(EV.url).pathname)).text();
  expect(evHtml).not.toContain(esc(EV.title));
  expect(evHtml).not.toContain(EV.title);
  const evsHtml = await (await request.get('/events/')).text();
  expect(evsHtml).not.toContain(esc(EVENTS_H1));
  expect(evsHtml).not.toContain(EVENTS_H1);
  // the home page's Sign in carries no to=; Fairs & Events' carries its own address
  await page.goto('/');
  expect(await signinTo(page)).toBeNull();
  await page.goto('/events/');
  expect(new URL(await signinTo(page)).pathname).toBe('/events/');
  await expect(page.locator('.cs-contact a[href^="mailto:"]')).toHaveCount(1);
});

test('mode on, signed out: Sign In, Create an Account, the Privacy notice and Terms of use open as themselves', async ({ page, request }) => {
  await soon(request, true);
  await page.goto('/sign-in/');
  const privacy = await page.evaluate(() => window.CI.acct.privacy);
  const terms = await page.evaluate(() => window.CI.acct.terms);
  await expect(page.locator('h1')).toHaveText('Sign in');
  await noSiteData(page, '/sign-in/');
  for (const path of ['/join/', new URL(privacy, page.url()).pathname, new URL(terms, page.url()).pathname]) {
    const r = await page.goto(path);
    expect(r.status(), path).toBe(200);
    await expect(page.locator('h1').first(), path).not.toHaveText(H1);
    expect(await page.evaluate(() => typeof window.CI), path).toBe('object');
    await noSiteData(page, path);
  }
  // Create an Account still draws its form
  await page.goto('/join/');
  await expect(page.locator('#ax-join')).toBeVisible();
  await expect(page.locator('#ax-join input[type=email]')).toBeVisible();
  // an open page drawn as a Review Event (ci_rev set) is not open
  await isSoonResponse(await request.get('/sign-in/?ci_rev=x'), '/sign-in/?ci_rev=x');
  // an open page whose query asks for other content is not open, and never redirects to that content's address
  for (const q of ['p=1', 'page_id=1', 'name=hello-world', 'attachment_id=1', 'pagename=jobs', 'post_type=page', 'subpost_id=1', 'author=1']) {
    await isSoonResponse(await request.get('/sign-in/?' + q, { maxRedirects: 0 }), '/sign-in/?' + q);
  }
});

test('mode on: the coming-soon page meets WCAG 2 AA at 1280px and 320px, light and dark, with no sideways scroll at 320px', async ({ browser, request }) => {
  await soon(request, true);
  for (const colorScheme of ['light', 'dark']) {
    for (const width of [1280, 320]) {
      const ctx = await browser.newContext({ colorScheme, viewport: { width, height: 800 } });
      const page = await ctx.newPage();
      await page.goto('/events/');
      await isSoonPage(page, colorScheme + ' ' + width);
      if (width === 320) {
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth), 'no sideways scroll at 320px (' + colorScheme + ')').toBe(true);
      }
      await page.addScriptTag({ content: AXE });
      const v = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations
        .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')));
      expect(v, colorScheme + ' ' + width + '\n' + v.join('\n')).toEqual([]);
      await ctx.close();
    }
  }
});

test('mode on: Sign in, then a site account, takes the student and the editor back to the home page with the full site', async ({ browser, request }) => {
  await soon(request, true);
  for (const who of ['student', 'editor']) {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    await page.goto('/');
    await isSoonPage(page, who);
    await Promise.all([page.waitForURL(/\/sign-in\//), page.locator('.cs-card a', { hasText: 'Sign in' }).click()]);
    await expect(page.locator('h1')).toHaveText('Sign in');
    await page.getByRole('link', { name: 'sign in with a site account' }).click();
    await sendLoginForm(page, USERS[who][0], USERS[who][1]);
    await expect(page).toHaveURL(new URL('/', page.url()).href);
    // the home page's own content: the site's header and its hero, not the coming-soon card
    await expect(page.locator('.cs-card')).toHaveCount(0);
    await expect(page.locator('header .find-btn')).toBeVisible();
    await expect(page.locator('h1').first()).toHaveText(HERO);
    expect(await page.evaluate(() => !!(window.CI && window.CI.me)), who).toBe(true);
    await ctx.close();
  }
  // from Fairs & Events, the site-account link comes back to Fairs & Events
  const page = await browser.newPage();
  await page.goto('/events/');
  await page.locator('.cs-card a', { hasText: 'Sign in' }).click();
  const local = await page.getByRole('link', { name: 'sign in with a site account' }).getAttribute('href');
  expect(new URL(new URL(local, page.url()).searchParams.get('redirect_to')).pathname).toBe('/events/');
  await page.close();
});

test('mode on: a new account waiting for approval sets up on its account page, and sees the waiting page elsewhere', async ({ browser, request }) => {
  await soon(request, true);
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  await page.goto('/wp-login.php');
  await sendLoginForm(page, PEND.login, PEND.pass);
  await expect(page).toHaveURL(/\/account\//);
  const f = page.locator('#ac-setup');
  await expect(f).toBeVisible();
  // the account page carries none of the site's data, and its own query can't ask for other content
  await noSiteData(page, '/account/');
  expect(await page.evaluate(() => !!(window.CI.me && window.CI.acct && window.CI.rest && window.CI.nonce)), '/account/ keeps me, acct, rest and nonce').toBe(true);
  await isSoonResponse(await page.request.get('/account/?p=1', { maxRedirects: 0 }), '/account/?p=1');
  await f.locator('input[name=role][value=student]').check();
  await f.locator('#f-major').selectOption('gd');
  const year = String(new Date().getFullYear() + 2);
  await f.locator('#f-gradYear').selectOption(year);
  if (await f.locator('#f-agree').count()) await f.locator('#f-agree').check();
  await f.getByRole('button', { name: /Send for approval/ }).click();
  // set up: a student waiting for approval is asked about their interests next
  await expect(page.locator('h1')).toHaveText('What are you interested in?');
  // what was saved comes back from the site: skip the question, then Change my answers
  await page.reload();
  await expect(page.locator('h1')).toHaveText('What are you interested in?');
  await page.locator('#ac-ci-ask').getByRole('button', { name: 'Skip' }).click();
  await expect(page.locator('h1')).toContainText('Thanks');
  await page.getByRole('button', { name: 'Change my answers' }).click();
  await expect(page.locator('#ac-setup input[name=role][value=student]')).toBeChecked();
  await expect(page.locator('#f-major')).toHaveValue('gd');
  await expect(page.locator('#f-gradYear')).toHaveValue(year);
  for (const path of ['/', '/events/']) {
    await page.goto(path);
    await isSoonPage(page, path);
    await expect(page.locator('.cs-body')).toHaveText(WAITING);
    await expect(page.locator('.cs-card a.btn.solid')).toHaveText('Sign out');
    await expect(page.locator('.cs-card a.btn.solid')).toHaveAttribute('href', /wp-login\.php\?action=logout/);
  }
  await ctx.close();
});

test('mode on: a Reviewer’s link opens only on its Review Event page and with its token; an Expo survey link only with its signature', async ({ page, request }) => {
  await soon(request, true);
  // the Reviewer's own link: their sign-up, never cached
  const good = withQuery(REV.url, { r: REV.r, t: REV.t });
  const r = await request.get(good);
  expect(r.status()).toBe(200);
  expect(r.headers()['cache-control']).toContain('no-store');
  expect(await r.text()).not.toContain(H1.replace('&', '&amp;'));
  await page.goto(good);
  await expect(page.locator('.rev-mine')).toContainText("You're reviewing");
  // a wrong token, or the right one on another page: the coming-soon page
  await isSoonResponse(await request.get(withQuery(REV.url, { r: REV.r, t: 'a'.repeat(REV.t.length) })), 'wrong t');
  await isSoonResponse(await request.get(withQuery('/jobs/', { r: REV.r, t: REV.t })), 'on /jobs/');
  await isSoonResponse(await request.get(withQuery('/jobs/', { ci_rev: REV.url.replace(/\/$/, '').split('/').pop(), r: REV.r, t: REV.t })), 'on /jobs/ with ci_rev');
  // the right token on another Event's page (ours has no Review Event): the coming-soon page, not that Event
  await isSoonResponse(await request.get(withQuery(new URL(EV.url).pathname, { r: REV.r, t: REV.t })), 'on another Event');
  // the Expo survey link on My Expo opens the survey; a changed signature gets the coming-soon page
  await page.goto(withQuery(MY_EXPO, { survey: String(SURVEY.id), sig: SURVEY.sig }));
  await expect(page.locator('[data-ci-sec="expo.survey"] .expo-sv-hi')).toContainText('a few questions about');
  const bad = SURVEY.sig.replace(/^./, (c) => (c === 'a' ? 'b' : 'a'));
  await isSoonResponse(await request.get(withQuery(MY_EXPO, { survey: String(SURVEY.id), sig: bad })), 'wrong sig');
});

test('mode on: a Review Event’s page, where Reviewers sign up, gets the coming-soon page', async ({ page, request }) => {
  await soon(request, true);
  await isSoonResponse(await request.get(REV.url), REV.url);
  await page.goto(REV.url);
  await isSoonPage(page, REV.url);
  await expect(page.locator('#rev-form, .rev-volunteer')).toHaveCount(0);
});

test('mode on: an email link with a bad token gets its handler’s own answer on the home page, and the coming-soon page anywhere else', async ({ page, request }) => {
  await soon(request, true);
  // on the home page the link reaches its handler, which turns a bad token away to Sign In
  const r = await request.get('/?cic_verify=1&t=bad', { maxRedirects: 0 });
  expect(r.status()).toBe(302);
  const to = new URL(r.headers().location);
  expect(to.pathname).toBe('/sign-in/');
  expect(to.searchParams.get('m')).toBe('link-expired');
  await page.goto('/?cic_verify=1&t=bad');
  await expect(page).toHaveURL(/\/sign-in\/\?m=link-expired/);
  await expect(page.locator('h1')).toHaveText('Sign in');
  // the home page asked for by id, or another page: the coming-soon page, and no handler runs
  await isSoonResponse(await request.get('/?p=1&cic_verify=1&t=x', { maxRedirects: 0 }), '/?p=1&cic_verify=1&t=x');
  await isSoonResponse(await request.get('/sign-in/?cic_verify=1&t=bad', { maxRedirects: 0 }), '/sign-in/?cic_verify=1&t=bad');
  // an advising link signed in s reads to WordPress as a search on the home path: it still reaches its handler
  const adv = await request.get('/?cic_adv=confirm&r=1&s=x', { maxRedirects: 0 });
  expect(adv.status()).toBe(403);
  const advHtml = await adv.text();
  expect(advHtml).toContain('Link not valid');
  expect(advHtml).not.toContain('coming soon');
});

// Coming Soon mode (phase 2, the data gate). While it is on, the REST API answers only people let in, except the routes
// that check a token, a signature, a half-finished sign-in or edit rights (open), and the account page's own routes for a
// signed-in account (self). Everything else, WordPress's own routes included, is refused with 401 cic_coming_soon.
test.describe('data gate', () => {
  const REFUSED = { code: 'cic_coming_soon', message: 'This site isn’t open yet.', data: { status: 401 } };

  /** The response is the data gate's refusal: 401, cic_coming_soon, no-store, and nothing of the test Event. */
  async function isRefused(r, what) {
    expect(r.status(), what).toBe(401);
    expect(r.headers()['cache-control'], what).toContain('no-store');
    const text = await r.text();
    expect(JSON.parse(text), what).toEqual(REFUSED);
    expect(text, what).not.toContain(EV.title);
  }

  test.beforeAll(async ({ request }) => {
    await soon(request, true);
  });

  test.afterAll(async ({ request }) => {
    await soon(request, false);
  });

  test('signed out: the site’s data, WordPress’s own routes, OPTIONS and a batch are refused', async ({ request, baseURL }) => {
    await soon(request, true);
    for (const path of ['/wp-json/ci/v1/events', '/wp-json/ci/v1/jobs', '/wp-json/wp/v2/pages', '/wp-json/', '/wp-json/ci/v1', '/?rest_route=/ci/v1/events', '/wp-json/oembed/1.0/embed?url=' + encodeURIComponent(new URL('/', baseURL).href)]) {
      await isRefused(await request.get(path), 'GET ' + path);
    }
    await isRefused(await request.fetch('/wp-json/ci/v1/me', { method: 'OPTIONS' }), 'OPTIONS /wp-json/ci/v1/me');
    await isRefused(await request.post('/wp-json/batch/v1', { data: { requests: [{ method: 'POST', path: '/ci/v1/auth/invite' }, { method: 'POST', path: '/ci/v1/events' }] } }), 'POST /wp-json/batch/v1');
  });

  test('signed out: the open routes still answer as themselves, each checking its own token or signature', async ({ request }) => {
    await soon(request, true);
    // sign-in: a wrong password gets sign-in's own answer
    const s = await request.post('/wp-json/ci/v1/auth/signin', { data: { email: 'nobody.soon.' + uniq() + '@example.com', password: 'not-the-password' } });
    expect(s.status()).toBeGreaterThanOrEqual(400);
    expect(s.status()).toBeLessThan(500);
    expect((await s.json()).code).not.toBe('cic_coming_soon');
    // the Expo survey link: its signature
    const sv = await request.get('/wp-json/ci/v1/expo/survey?' + new URLSearchParams({ survey: String(SURVEY.id), sig: SURVEY.sig }));
    expect(sv.status(), await sv.text()).toBe(200);
    const svBad = await request.get('/wp-json/ci/v1/expo/survey?' + new URLSearchParams({ survey: String(SURVEY.id), sig: 'bad' }));
    expect(svBad.status()).not.toBe(200);
    expect((await svBad.json()).code).not.toBe('cic_coming_soon');
    // the Reviewer link: its token
    const rv = await request.get('/wp-json/ci/v1/reviews/reviewer/' + REV.r + '?' + new URLSearchParams({ t: REV.t }));
    expect(rv.status(), await rv.text()).toBe(200);
    const rvBad = await request.get('/wp-json/ci/v1/reviews/reviewer/' + REV.r + '?' + new URLSearchParams({ t: 'a'.repeat(REV.t.length) }));
    expect(rvBad.status()).toBe(401);
    expect((await rvBad.json()).code).toBe('cic_rev_forbidden');
  });

  test('a new route starts closed', async ({ request }) => {
    await soon(request, true);
    await isRefused(await request.get('/wp-json/ci-e2e-probe/v1/new'), 'mode on');
    await soon(request, false);
    const r = await request.get('/wp-json/ci-e2e-probe/v1/new');
    expect(r.status()).toBe(200);
    expect(await r.json()).toEqual({ ok: true });
    await soon(request, true);
  });

  test('every route under ci/ has a decision, and every decision a route', async ({ request }) => {
    const r = await request.get(E2E + 'soon-routes');
    expect(r.ok(), await r.text()).toBeTruthy();
    expect(await r.json()).toEqual({ undecided: [], stale: [] });
  });

  test('the account waiting for approval reads its own account, and nothing else', async ({ browser, request }) => {
    await soon(request, true);
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    await page.goto('/wp-login.php');
    await sendLoginForm(page, PEND.login, PEND.pass);
    const nonce = await restNonce(page);
    expect(nonce).not.toBe('0');
    const headers = { 'X-WP-Nonce': nonce };
    const me = await page.request.get('/wp-json/ci/v1/me', { headers });
    expect(me.status(), await me.text()).toBe(200);
    await isRefused(await page.request.get('/wp-json/ci/v1/events', { headers }), 'GET events');
    await isRefused(await page.request.post('/wp-json/ci/v1/me/profile', { headers, data: {} }), 'POST me/profile');
    await ctx.close();
  });

  test('an Approved student reads the site’s data with the REST nonce, and the Job board loads its list', async ({ page, request }) => {
    await soon(request, true);
    await login(page, 'student');
    const nonce = await restNonce(page);
    const ev = await page.request.get('/wp-json/ci/v1/events', { headers: { 'X-WP-Nonce': nonce } });
    expect(ev.status(), await ev.text()).toBe(200);
    // the Job board's list, as a let-in account reads it, is never kept by a shared cache
    const jobs = await page.request.get('/wp-json/ci/v1/jobs', { headers: { 'X-WP-Nonce': nonce } });
    expect(jobs.status(), await jobs.text()).toBe(200);
    expect(jobs.headers()['cache-control']).toContain('no-store');
    expect(jobs.headers()['cache-control']).not.toContain('public');
    // and so by the gate itself, not only by WordPress's no-cache headers for a signed-in request (which a host can turn off)
    const bare = await page.request.get('/wp-json/ci/v1/jobs', { headers: { 'X-WP-Nonce': nonce, 'X-CI-No-Nocache': '1' } });
    expect(bare.status(), await bare.text()).toBe(200);
    expect(bare.headers()['cache-control']).toContain('no-store');
    expect(bare.headers()['cache-control']).not.toContain('public');
    // a cookie without the nonce is signed out to WordPress
    await isRefused(await page.request.get('/wp-json/ci/v1/events'), 'GET events without the nonce');
    await page.goto('/jobs/');
    await expect(page.locator('#feed-status')).toHaveClass(/\blive\b/);
    await expect(page.locator('#job-list > *:not(.skel)').first()).toBeVisible();
  });

  // The sign-in and link flows, end to end, with the mode on: each one's REST calls are open (or self) and still check
  // their own token, signature or half-finished sign-in.

  test('a partner signs up, confirms their email and sets up two-step verification, and lands on their account page', async ({ request }) => {
    await soon(request, true);
    await request.delete(E2E + 'limits');
    const PASS = 'Partner-soon-e2e-Pass1!';
    const email = 'pat.soon.' + uniq() + '@acme-e2e.example';
    const join = await request.post('/wp-json/ci/v1/auth/join', { data: { role: 'employer', first: 'Pat', last: 'Soon', email, title: 'Design Lead', org: 'Acme', password: PASS, agree: true } });
    expect(join.status(), await join.text()).toBe(201);
    // the email's link confirms it (the button posts to the same address)
    const verify = await waitForMail(request, (x) => x.to.includes(email) && /cic_verify=/.test(x.message));
    const ok = await request.post(linkIn(verify, /cic_verify=/), { maxRedirects: 0 });
    expect(ok.status(), await ok.text()).toBeLessThan(400);
    let r = await request.post('/wp-json/ci/v1/auth/signin', { data: { email, password: PASS } });
    expect(r.status(), await r.text()).toBe(200);
    expect((await r.json()).step).toBe('setup');
    // two-step by email: the emailed code
    r = await request.post('/wp-json/ci/v1/auth/setup', { data: { method: 'email' } });
    expect(r.status(), await r.text()).toBe(200);
    const codeMail = await waitForMail(request, (x) => x.to.includes(email) && /\b\d{6}\b/.test(x.message.replace(/<[^>]+>/g, ' ')) && !/cic_verify=/.test(x.message));
    const code = codeMail.message.replace(/<[^>]+>/g, ' ').match(/\b(\d{6})\b/)[1];
    r = await request.post('/wp-json/ci/v1/auth/setup/confirm', { data: { code } });
    expect(r.status(), await r.text()).toBe(200);
    // a waiting account is sent to its account page, not the page it asked for
    const done = await r.json();
    expect(done.account).toBe(true);
    expect(new URL(done.to).pathname).toBe('/account/');
    // signed in and waiting: its own account (self), and none of the site's data
    const headers = { 'X-WP-Nonce': await restNonce(request) };
    const me = await request.get('/wp-json/ci/v1/me', { headers });
    expect(me.status(), await me.text()).toBe(200);
    expect((await me.json()).user).toMatchObject({ email, kind: 'pending' });
    await isRefused(await request.get('/wp-json/ci/v1/events', { headers }), 'GET events, waiting partner');
  });

  test('an invitation’s link opens Create an Account as itself, answers the invitation, and signs up with it', async ({ browser, page, request }) => {
    await soon(request, true);
    await request.delete(E2E + 'limits');
    // an Administrator invites an alum, as the account page's Invite tab does
    const email = 'soon.invitee.' + uniq() + '@example.com';
    await login(page, 'admin');
    const sent = await page.request.post('/wp-json/ci/v1/me/invite', { headers: { 'X-WP-Nonce': await restNonce(page) }, data: { email, role: 'alumni', note: '' } });
    expect(sent.status(), await sent.text()).toBe(200);
    const m = await waitForMail(request, (x) => x.to.includes(email) && /invite=/.test(x.message));
    const link = new URL(linkIn(m, /invite=/));
    const token = link.searchParams.get('invite');
    expect(token).toMatch(/^[A-Za-z0-9]{32}$/);
    // signed out, the link opens Create an Account with the invitation, not the coming-soon page
    const ctx = await browser.newContext();
    const anon = await ctx.newPage();
    const res = await anon.goto(link.pathname + link.search);
    expect(res.status()).toBe(200);
    await expect(anon.locator('h1').first()).not.toHaveText(H1);
    await expect(anon.locator('.ac-note')).toContainText('invited you to join as an alum');
    await expect(anon.locator('#ax-join input[type=email]')).toHaveValue(email);
    // the invitation route answers it
    const inv = await anon.request.get('/wp-json/ci/v1/auth/invite?' + new URLSearchParams({ t: token }));
    expect(inv.status(), await inv.text()).toBe(200);
    expect(await inv.json()).toMatchObject({ email, role: 'alumni' });
    // and the sign-up with it is made
    const joined = await anon.request.post('/wp-json/ci/v1/auth/join', { data: { role: 'alumni', first: 'Ivy', last: 'Soon', email, program: 'gd', year: 2019, password: 'invite-soon-e2e-Pass1!', agree: true, invite: token } });
    expect(joined.status(), await joined.text()).toBe(201);
    await ctx.close();
  });

  test('a student signs in from the coming-soon page, and their account page and the Job board load', async ({ browser, request }) => {
    await soon(request, true);
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    await page.goto('/');
    await isSoonPage(page, 'before sign-in');
    await Promise.all([page.waitForURL(/\/sign-in\//), page.locator('.cs-card a', { hasText: 'Sign in' }).click()]);
    await page.getByRole('link', { name: 'sign in with a site account' }).click();
    await sendLoginForm(page, USERS.student[0], USERS.student[1]);
    await expect(page).toHaveURL(new URL('/', page.url()).href);
    // the account page reads the account (GET me, with the nonce)
    await page.goto('/account/');
    await expect(page.locator('.ac-tabs')).toBeVisible();
    await expect(page.locator('#view')).not.toContainText('Your account didn’t load.');
    // the Job board lists jobs
    await page.goto('/jobs/');
    await expect(page.locator('#feed-status')).toHaveClass(/\blive\b/);
    await expect(page.locator('#job-list > *:not(.skel)').first()).toBeVisible();
    await ctx.close();
  });

  test('signed out, a Reviewer’s link draws their own sign-up and times', async ({ page, request }) => {
    await soon(request, true);
    await page.goto(withQuery(REV.url, { r: REV.r, t: REV.t }));
    // reviews/reviewer/{rid} answered: the Reviewer's sign-up and their times box
    await expect(page.locator('.rev-mine')).toContainText('You\'re reviewing');
    await expect(page.locator('.rev-mine .rev-avail')).toBeVisible();
    await expect(page.locator('#rev-box')).not.toContainText('This page’s times couldn’t be loaded.');
    await expect(page.locator('#rev-box')).not.toContainText('This link doesn\'t work.');
  });

  test('signed out, a Reviewer’s link on an Event’s own Review Event opens on that Event’s page, and nowhere else', async ({ page, request }) => {
    await soon(request, true);
    await request.delete(E2E + 'limits');
    // an Event with booking, which owns its Review Event (as spec 35 makes one), and an approved Reviewer on it with a
    // review for the waiting account (deleted after), so no fixture student is left holding a review
    const e = await (await request.post(E2E + 'event', { data: { title: 'Coming soon reviews ' + uniq(), date: day(14), from: '10:00', to: '14:00', type: 'reviews', loc: 'Art and Design 145', booking: '1' } })).json();
    expect(e.error).toBe('');
    REV_EV = e.id;
    const row = (await (await request.get(E2E + 'event-rev?id=' + e.id)).json()).row;
    expect(row).toMatchObject({ uid: 'event-' + e.id, status: 'active' });
    const seed = await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: PEND.login } });
    expect(seed.ok(), await seed.text()).toBeTruthy();
    const link = new URL((await seed.json()).link);
    expect(link.pathname).toBe(new URL(e.url).pathname); // the Reviewer's own link is on the Event's page
    const q = { r: link.searchParams.get('r'), t: link.searchParams.get('t') };
    // on the Event's page: the page itself, never cached, drawing the Reviewer's own sign-up
    const good = withQuery(link.pathname, q);
    const r = await request.get(good);
    expect(r.status()).toBe(200);
    expect(r.headers()['cache-control']).toContain('no-store');
    expect(await r.text()).not.toContain(H1.replace('&', '&amp;'));
    await page.goto(good);
    await expect(page.locator('.rev-mine')).toContainText('You\'re reviewing');
    await expect(page.locator('#rev-box')).not.toContainText('This link doesn\'t work.');
    // the same r and t on another Event's page (ours has no Review Event): the coming-soon page
    await isSoonResponse(await request.get(withQuery(new URL(EV.url).pathname, q)), 'Event Reviewer link on another Event');
  });

  test('signed out, a Session Survey link draws its questions, and the answers are taken', async ({ browser, request, baseURL }) => {
    await soon(request, true);
    await request.delete(E2E + 'limits');
    // a review with the Reviewer's link's sign-up that ended two hours ago, and its survey email, as spec 22 makes one;
    // its student is the waiting account (deleted after), so no fixture student is left holding a review spec 22 counts
    const sid = (await (await request.post(E2E + 'rev-session', { data: { reviewer: REV.r, student: PEND_ID, slot: Math.floor(Date.now() / 1000) + 5 * 86400 } })).json()).id;
    expect(sid).toBeGreaterThan(0);
    expect((await request.post(E2E + 'rev-age/' + sid, { data: { ts: Math.floor(Date.now() / 1000) - 7200 } })).ok()).toBeTruthy();
    await runCron(request, 'cic_rev_hourly');
    await runCron(request, 'cic_acct_mailq');
    const m = await waitForMail(request, (x) => /^How was/.test(x.subject) && new RegExp('survey=' + sid + '(?!\\d)').test(x.message) && /w=reviewer/.test(x.message));
    const link = linkIn(m, /survey=/);
    // the same link's survey, w and t on another Event's page (ours has no Review Event): the coming-soon page
    const sq = new URL(link).searchParams;
    await isSoonResponse(await request.get(withQuery(new URL(EV.url).pathname, { survey: sq.get('survey'), w: sq.get('w'), t: sq.get('t') })), 'survey on another Event');
    const ctx = await browser.newContext({ baseURL });
    try {
      const rp = await ctx.newPage();
      const res = await rp.goto(link);
      expect(res.headers()['cache-control']).toContain('no-store');
      await expect(rp.locator('h1').first()).not.toHaveText(H1);
      const form = rp.locator('#rev-survey form');
      await expect(form).toContainText('Did the student attend?');
      await form.getByRole('group', { name: 'Did the student attend?' }).getByLabel('Yes', { exact: true }).check();
      await form.getByRole('group', { name: 'How prepared was the student?' }).getByLabel('4', { exact: true }).check();
      await form.getByLabel('Notes for the student', { exact: false }).fill('Strong process work');
      await form.getByRole('button', { name: 'Send answers' }).click();
      await expect(rp.locator('#rev-survey')).toContainText('Thank you');
      await rp.goto(link);
      await expect(rp.locator('#rev-survey')).toContainText('already');
    } finally {
      await ctx.close();
    }
  });

  test('signed out: feeds, embeds, the sitemap and the Event calendar file answer the coming-soon page, and oEmbed discovery and the sitemap line are gone', async ({ request }) => {
    await soon(request, true);
    for (const path of ['/feed/', '/comments/feed/', '/?feed=rss2', '/sign-in/feed/', '/sign-in/embed/', '/wp-sitemap.xml', EV.url + '?ics=1']) {
      const html = await isSoonResponse(await request.get(path), path);
      for (const tag of ['<rss', '<feed', '<urlset', '<sitemapindex', 'BEGIN:VCALENDAR']) {
        expect(html, path).not.toContain(tag);
      }
    }
    const robots = await (await request.get('/robots.txt')).text();
    expect(robots).not.toMatch(/^Sitemap:/im);
    const signin = await (await request.get('/sign-in/')).text();
    expect(signin).not.toContain('application/json+oembed');
    const cal = await request.get('/site-calendar.ics');
    expect(cal.status()).toBe(200);
    expect(await cal.text()).toContain('BEGIN:VCALENDAR');
  });

  test('mode off: feeds, the sitemap and embeds answer as before', async ({ request }) => {
    await soon(request, false);
    expect(await (await request.get('/feed/')).text()).toContain('<rss');
    const sm = await request.get('/wp-sitemap.xml');
    expect(sm.status()).toBe(200);
    expect(await sm.text()).toMatch(/<sitemapindex|<urlset/);
    const emb = await (await request.get('/sign-in/embed/')).text();
    expect(emb).not.toContain('<h1>The new Careers &amp; Industry site is coming soon</h1>');
  });

  test('mode off: the site’s data answers everyone again', async ({ request }) => {
    await soon(request, false);
    const r = await request.get('/wp-json/ci/v1/events');
    expect(r.status()).toBe(200);
    // the Job board's list keeps its public cache header, as before the mode existed
    const jobs = await request.get('/wp-json/ci/v1/jobs');
    expect(jobs.status()).toBe(200);
    expect(jobs.headers()['cache-control']).toContain('public');
  });
});
