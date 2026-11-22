// Shared helpers for the end-to-end specs.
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

/** Sign in through wp-login.php (NetID people too: Shibboleth can't run in CI). */
async function login(page, who) {
  const [user, pass] = USERS[who];
  await page.goto('/wp-login.php');
  // WordPress focuses and selects the username box shortly after the page loads, which can catch a fill midway:
  // wait for that, then check both boxes hold what they should before submitting
  await page.waitForLoadState('load');
  await page.waitForTimeout(300);
  for (let i = 0; i < 3; i++) {
    await page.fill('#user_login', user);
    await page.fill('#user_pass', pass);
    if ((await page.inputValue('#user_login')) === user && (await page.inputValue('#user_pass')) === pass) break;
  }
  await Promise.all([page.waitForNavigation(), page.click('#wp-submit')]);
  await expect(page.locator('#login_error')).toHaveCount(0);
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

/** Run a background task now (the site's WP-Cron is off in tests). */
async function runCron(request, hook) {
  const r = await request.post('/wp-json/ci-e2e/v1/cron/' + hook);
  expect(r.ok()).toBeTruthy();
}

/** Lines in the PHP debug log that come from the theme or plugin. */
async function ourPhpErrors(request) {
  const { log } = await (await request.get('/wp-json/ci-e2e/v1/debug-log')).json();
  return log.split('\n').filter((l) => /careers-industry|ci-e2e|PHP (Fatal|Parse)/.test(l));
}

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

module.exports = { USERS, login, mail, clearMail, waitForMail, linkIn, runCron, ourPhpErrors, watchErrors, leaveDashboard };
