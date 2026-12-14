// Shared helpers for the end-to-end specs.
const fs = require('fs');
const path = require('path');
const { expect } = require('@playwright/test');

const USERS = {
  admin: ['admin', 'admin-e2e-Pass1!'],
  editor: ['editor', 'editor-e2e-Pass1!'],
  contributor: ['contributor', 'contrib-e2e-Pass1!'],
  student: ['student', 'student-e2e-Pass1!'],
  reviewer: ['reviewer', 'reviewer-e2e-Pass1!'],
  student2: ['student2', 'student2-e2e-Pass1!'],
  student3: ['student3', 'student3-e2e-Pass1!'],
  faculty2: ['faculty2', 'faculty2-e2e-Pass1!'],
  employer2: ['employer2', 'employer2-e2e-Pass1!'],
  employer3: ['employer3', 'employer3-e2e-Pass1!'],
  employer4: ['employer4', 'employer4-e2e-Pass1!'],
  employer5: ['employer5', 'employer5-e2e-Pass1!'],
  alum2: ['alum2', 'alum2-e2e-Pass1!'],
};

// Each fixture user's sign-in, saved by global-setup.js for this run: { landing (where the form's sign-in ended),
// state (Playwright's storageState: the sign-in cookies) }. In the results folder, which git ignores.
const AUTH_DIR = path.join(require('./site').results, '.auth');

/** Sign in through the wp-login.php form (NetID people too: Shibboleth can't run in CI). */
async function formLogin(page, who) {
  const [user, pass] = USERS[who];
  await page.goto('/wp-login.php');
  // the test site turns off wp-login.php's own focus-and-select of the username box (mu-plugins/ci-e2e.php), which could
  // catch a fill midway; still check both boxes hold what they should before submitting
  let filled = false;
  for (let i = 0; i < 3 && !filled; i++) {
    await page.fill('#user_login', user);
    await page.fill('#user_pass', pass);
    filled = (await page.inputValue('#user_login')) === user && (await page.inputValue('#user_pass')) === pass;
  }
  if (!filled) throw new Error('The sign-in form for ' + who + ' wouldn’t hold the username and password');
  await Promise.all([page.waitForNavigation(), page.click('#wp-submit')]);
  await expect(page.locator('#login_error')).toHaveCount(0);
}

/**
 * Sign in as a fixture user, and end on the page the sign-in form ends on (the dashboard, or the account page). Reuses
 * the sign-in global-setup.js saved for this run when it still works; when it doesn't (that person's sessions were ended,
 * say by a suspension, or there is none saved), signs in through the form. Either way this page's context holds only that
 * person's sign-in cookies after.
 */
async function login(page, who) {
  if (!USERS[who]) throw new Error('No test user ' + who);
  let saved = null;
  try {
    saved = JSON.parse(fs.readFileSync(path.join(AUTH_DIR, who + '.json'), 'utf8'));
  } catch (e) {
    saved = null; // none saved (a run without global-setup.js): the form
  }
  const ctx = page.context();
  await ctx.clearCookies({ name: /^wordpress_(?!test_cookie)/ }); // the sign-in cookies only, as the form replaces them
  if (saved) {
    await ctx.addCookies(saved.state.cookies);
    // signed in: admin-ajax.php's rest-nonce answers a nonce; signed out, "0"
    const r = await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce');
    if (r.ok() && /^[0-9a-f]{10}$/.test((await r.text()).trim())) {
      await page.goto(saved.landing);
      return;
    }
    await ctx.clearCookies({ name: /^wordpress_(?!test_cookie)/ });
  }
  await formLogin(page, who);
  await saveLogin(page, who); // the next login() reuses this sign-in, not the dead one
}

/** Save the sign-in this page's context now holds as who's, for login() to reuse. */
async function saveLogin(page, who) {
  fs.mkdirSync(AUTH_DIR, { recursive: true });
  const u = new URL(page.url());
  const state = await page.context().storageState();
  // only who's sign-in cookies: the context may hold other cookies a test set
  state.cookies = state.cookies.filter((c) => /^wordpress_/.test(c.name));
  fs.writeFileSync(path.join(AUTH_DIR, who + '.json'), JSON.stringify({ landing: u.pathname + u.search, state }));
}

/** Sign each fixture user in once through the form and save the sign-in for login() (global-setup.js). */
async function saveLogins(browser, baseURL) {
  fs.mkdirSync(AUTH_DIR, { recursive: true });
  for (const who of Object.keys(USERS)) {
    const file = path.join(AUTH_DIR, who + '.json');
    fs.rmSync(file, { force: true }); // never a sign-in left from another run's site
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    await formLogin(page, who);
    const u = new URL(page.url());
    fs.writeFileSync(file, JSON.stringify({ landing: u.pathname + u.search, state: await ctx.storageState() }));
    await ctx.close();
  }
}

/** Captured email (the test site never sends any), oldest first; with after, only the messages after the one whose i that is. */
async function mail(request, after) {
  const r = await request.get('/wp-json/ci-e2e/v1/mail' + (after === undefined ? '' : '?after=' + after));
  return r.json();
}
async function clearMail(request) {
  await request.delete('/wp-json/ci-e2e/v1/mail');
}
/** Wait for an email whose recipient or subject matches, and return it. */
async function waitForMail(request, match, timeout = 10000) {
  const end = Date.now() + timeout;
  const seen = [];
  while (Date.now() < end) {
    // the whole mailbox once, then only what arrived since
    const more = await mail(request, seen.length ? seen[seen.length - 1].i : undefined);
    seen.push(...more);
    const m = more.find((x) => match(x));
    if (m) return m;
    await new Promise((r) => setTimeout(r, 300));
  }
  throw new Error('No matching email arrived. Got: ' + JSON.stringify((await mail(request)).map((x) => [x.to, x.subject])));
}
/** The first link in an email that matches a pattern. */
function linkIn(m, re) {
  // esc_url() writes & as &#038; (and other code as &amp;)
  const links = [...m.message.matchAll(/href="([^"]+)"/g)].map((x) => x[1].replace(/&#0?38;|&amp;/g, '&'));
  const l = links.find((u) => re.test(u));
  if (!l) throw new Error('No link matching ' + re + ' in: ' + links.join(' '));
  return l;
}

/**
 * Waits for a page to go quiet, without a fixed pause: quiet = watchQuiet(page) once (before the page loads anything),
 * then await quiet(max) wherever a spec would have paused max milliseconds for the page to finish drawing. It returns as
 * soon as, for a quarter of a second, no request was under way, nothing on the page was added, removed, retexted,
 * restyled, shown or hidden, and no transition or animation that ends was running (a marquee that loops for ever, or a
 * placeholder that types itself, doesn't count). A page that never goes quiet gets the whole of max, as the pause gave it.
 */
function watchQuiet(page) {
  const STILL = 250;
  const open = new Set();
  let net = 0; // when a request was last under way
  page.on('request', (r) => { open.add(r); net = Date.now(); });
  const end = (r) => { if (open.delete(r)) net = Date.now(); };
  page.on('requestfinished', end);
  page.on('requestfailed', end);
  return async function quiet(max) {
    const until = Date.now() + max;
    while (Date.now() < until) {
      // how long the page itself has been still; the watch starts on the first ask of each page load
      const still = await page.evaluate(() => {
        const now = performance.now();
        if (!window.ciE2eQuiet) {
          window.ciE2eQuiet = { at: now };
          new MutationObserver(() => { window.ciE2eQuiet.at = performance.now(); })
            .observe(document.documentElement, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ['class', 'style', 'hidden'] });
        }
        if (document.getAnimations().some((a) => a.playState === 'running' && a.effect && Number.isFinite(a.effect.getComputedTiming().endTime))) window.ciE2eQuiet.at = now;
        return now - window.ciE2eQuiet.at;
      }).catch(() => 0); // the page was navigating: not quiet
      if (open.size) net = Date.now();
      if (still >= STILL && Date.now() - net >= STILL) return;
      await new Promise((r) => setTimeout(r, 50));
    }
  };
}

/** Run a background task now (the site's WP-Cron is off in tests). */
async function runCron(request, hook) {
  const r = await request.post('/wp-json/ci-e2e/v1/cron/' + hook);
  expect(r.ok()).toBeTruthy();
}

/**
 * The server events PostHog got: runs the cic_analytics_flush cron, then returns every event from the batches that
 * reached it (requests while PostHog was down are left out), flattened, oldest first. The test site sends nothing out.
 */
async function phEvents(request) {
  await runCron(request, 'cic_analytics_flush');
  const { requests } = await (await request.get('/wp-json/ci-e2e/v1/posthog')).json();
  return requests.filter((r) => r.ok).flatMap((r) => (r.body && r.body.batch) || []);
}
/** Forget what PostHog got, and the server events still waiting to be sent. */
async function phClear(request) {
  expect((await request.delete('/wp-json/ci-e2e/v1/posthog')).ok()).toBeTruthy();
}
/** Make PostHog unreachable (true) or reachable again (false). */
async function phDown(request, down) {
  expect((await request.post('/wp-json/ci-e2e/v1/posthog', { data: { down } })).ok()).toBeTruthy();
}

/**
 * The requests Erasure and Account Deletion sent to PostHog's delete endpoint: runs the cic_analytics_erase cron, then
 * returns every recorded request to /persons/bulk_delete/ ({ url, body, ok, auth }), failed ones too, oldest first.
 */
async function phDeletes(request) {
  await runCron(request, 'cic_analytics_erase');
  const { requests } = await (await request.get('/wp-json/ci-e2e/v1/posthog')).json();
  return requests.filter((r) => typeof r.url === 'string' && r.url.includes('/persons/bulk_delete/'));
}
/** Give the test site a stand-in personal API key (true), so Erasure can delete from PostHog, or take it away (false). */
async function phPersonal(request, on) {
  expect((await request.post('/wp-json/ci-e2e/v1/posthog', { data: { personal: on } })).ok()).toBeTruthy();
}

/** Lines in the PHP debug log that come from the theme or plugin. */
async function ourPhpErrors(request) {
  const { log } = await (await request.get('/wp-json/ci-e2e/v1/debug-log')).json();
  return log.split('\n').filter((l) => /careers-industry|ci-e2e|PHP (Fatal|Parse)/.test(l));
}

/**
 * The REST nonce for whoever is signed in where the request goes (a page, a browser context, or a request context):
 * what the site's own scripts send as X-WP-Nonce. Signed out, it is "0".
 */
async function restNonce(on) {
  const req = on.request || on;
  return (await (await req.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
}

/** A date n days from today, in Chicago, as YYYY-MM-DD (by calendar day, so a clock change can't skip or repeat one). */
function day(n) {
  const [y, m, d] = new Date().toLocaleDateString('en-CA', { timeZone: 'America/Chicago' }).split('-').map(Number);
  return new Date(Date.UTC(y, m - 1, d + n)).toISOString().slice(0, 10);
}
/** A word no other run has used, so titles and addresses are new each time. */
const uniq = () => Date.now().toString(36) + Math.random().toString(36).slice(2, 6);

/** Fail a test on any JavaScript error on the page. */
function watchErrors(page) {
  const errs = [];
  page.on('pageerror', (e) => errs.push(e.message));
  return errs;
}

/**
 * Take every page this browser has open in the dashboard (wp-admin) off it, in every context. An open dashboard page
 * keeps making dashboard requests of its own (WordPress's Heartbeat posts to admin-ajax.php every 60 s), and each one
 * runs admin_init: a test that checks what does, or does not, happen until the dashboard is visited calls this first,
 * so the only dashboard requests are its own. The pages stay signed in.
 */
async function leaveDashboard(browser) {
  for (const p of browser.contexts().flatMap((c) => c.pages())) {
    if (/\/wp-admin\//.test(new URL(p.url(), 'http://localhost/').pathname)) await p.goto('about:blank');
  }
}

/**
 * The block editor's inline notices: `.components-notice` up to WordPress 7.1, `.notices-inline-notices__notice` from 7.2.
 * Both keep `.is-error` on an error. Snackbars are still `.components-snackbar`.
 */
const NOTICE = '.components-notice, .notices-inline-notices__notice';
const ERROR_NOTICE = '.components-notice.is-error, .notices-inline-notices__notice.is-error';

/**
 * Opens another tab of an admin page from the tab row above it (cic_hub_nav()): the tabs are links, so this waits for the
 * new page and checks it marks the tab as the current one.
 */
async function openTab(page, label) {
  const tab = page.locator('.nav-tab-wrapper .nav-tab').getByText(label, { exact: true });
  await Promise.all([page.waitForNavigation(), tab.click()]);
  await expect(page.locator('.nav-tab-wrapper .nav-tab-active')).toHaveText(label);
}

module.exports = { openTab, NOTICE, ERROR_NOTICE, USERS, login, formLogin, saveLogins, mail, clearMail, waitForMail, linkIn, runCron, phEvents, phClear, phDown, phDeletes, phPersonal, ourPhpErrors, watchErrors, watchQuiet, leaveDashboard, restNonce, day, uniq };
