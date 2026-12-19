// The Site tour (docs/superpowers/specs/2026-12-18-site-tour-design.md, phase 1): a student walks the site's pages and
// account tabs stop by stop in a panel beside each stop's highlighted target; it pauses when they leave by a link of
// their own, falls back to a sheet when a target is missing, is a bottom sheet on a phone, and draws staff-edited wording
// as text. Serial: the tests share one throwaway student, and the first reads the offer before any test starts a tour.
const { test, expect } = require('@playwright/test');
const { watchErrors } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const STOPS = ['account', 'jobs', 'apps', 'events', 'advising', 'resume', 'pathways'];
// each stop's heading, the page it is on and its target (the brief's Students table and stop rules)
const WALK = [
  ['Your account', /\/account\/(#overview)?$/, '.ac-tabs'],
  ['Jobs and internships', /\/jobs\/$/, '[data-sec="jobs.board"]'],
  ['Track your applications', /\/account\/#apps$/, '#ac-body'],
  ['Fairs and events', /\/events\/$/, '[data-sec="events.season"]'],
  ['Career advising', /\/advising\/$/, '[data-sec="advising.times"]'],
  ['Resume and portfolio guides', /\/resume\/$/, '[data-sec="resume.guide"]'],
  ['Pathways', /\/pathways\/$/, '[data-sec="pathways.programs"]'],
];
let student; // { login, password } of the throwaway student

/** Sign a throwaway account in through the sign-in form (the pattern of 38-career-interests). */
async function signInAs(page, p) {
  await page.context().clearCookies({ name: /^wordpress_(?!test_cookie)/ });
  await page.goto('/wp-login.php');
  await page.fill('#user_login', p.login);
  await page.fill('#user_pass', p.password);
  await Promise.all([page.waitForNavigation(), page.click('#wp-submit')]);
  await expect(page.locator('#login_error')).toHaveCount(0);
}
/** Put this browser tab's tour state at stop i (0-based), the shape tour.js keeps in session storage, then open url. */
async function atStop(page, i, url) {
  await page.evaluate((s) => sessionStorage.setItem('ci-tour', JSON.stringify(s)), { role: 'student', stops: STOPS, i, from: 'menu', paused: false });
  await page.goto(url);
}
/** The panel's box and the target's box clipped to the window, overlapping by any area? */
async function overlaps(page, sel) {
  return page.evaluate((s) => {
    const a = document.getElementById('ci-tour').getBoundingClientRect(), t = document.querySelector(s).getBoundingClientRect();
    const b = { left: Math.max(t.left, 0), top: Math.max(t.top, 0), right: Math.min(t.right, innerWidth), bottom: Math.min(t.bottom, innerHeight) };
    return Math.min(a.right, b.right) > Math.max(a.left, b.left) && Math.min(a.bottom, b.bottom) > Math.max(a.top, b.top);
  }, sel);
}
/** The panel on stop n (1-based) of the walk, with its target highlighted, in view and not covered. */
async function onStop(page, n) {
  const [h, url, sel] = WALK[n - 1];
  await expect(page).toHaveURL(url);
  await expect(page.locator('#ci-tour-n')).toHaveText('Stop ' + n + ' of 7');
  await expect(page.locator('#ci-tour-h')).toHaveText(h);
  await expect(page.locator('#ci-tour-h')).toBeFocused();
  await expect(page.locator(sel)).toHaveClass(/(^|\s)ci-tour-on(\s|$)/);
  await expect(page.locator('.ci-tour-on')).toHaveCount(1);
  await expect(page.locator(sel)).toBeInViewport();
  await expect(page.locator('#ci-tour')).not.toHaveClass(/is-moving/);
  await expect.poll(() => overlaps(page, sel), 'stop ' + n + ': the panel covers its target').toBe(false);
  // the outline's left and right sides are inside the window (a full-width target has it drawn inside, is-inset)
  const o = await page.locator(sel).evaluate((e) => {
    const r = e.getBoundingClientRect(), c = getComputedStyle(e), out = parseFloat(c.outlineOffset) + parseFloat(c.outlineWidth);
    return { left: r.left - out, right: r.right + out, vw: document.documentElement.clientWidth, inset: e.classList.contains('is-inset') };
  });
  expect(o.left, 'stop ' + n + ': outline left edge').toBeGreaterThanOrEqual(0);
  expect(o.right, 'stop ' + n + ': outline right edge').toBeLessThanOrEqual(o.vw);
  if (n === 2) expect(o.inset, 'stop 2: the full-width board is outlined inside').toBe(true);
}

test.beforeAll(async ({ request }) => {
  await request.post(R + 'ci-reset');
  student = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'student' } })).json();
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'parts-migrate', { data: { 'Site tour|Student › 2 › Heading': null } }); // the wording test's edit, in case it failed
  await request.post(R + 'ci-reset');
});

test('nothing of the tour loads for a signed-out visitor; a student gets CI.tour and tour.js, but no panel or stylesheet', async ({ page }) => {
  const errs = watchErrors(page);
  for (const u of ['/', '/jobs/']) {
    await page.goto(u);
    await expect(page.locator('script[src*="tour"]'), u).toHaveCount(0);
    expect(await page.evaluate(() => window.CI && 'tour' in window.CI), u).toBe(false);
  }
  await signInAs(page, student);
  await page.goto('/jobs/');
  const tour = await page.evaluate(() => window.CI.tour);
  expect(tour).toEqual({ role: 'student', stops: STOPS, offer: true, css: expect.stringMatching(/\/assets\/css\/tour(\.min)?\.css/) });
  await expect(page.locator('script[src*="/assets/js/tour."]')).toHaveCount(1);
  expect(await page.evaluate(() => typeof window.CI_TOUR.offerCard === 'function' && typeof window.CI_TOUR.link === 'function')).toBe(true);
  await expect(page.locator('#ci-tour-css')).toHaveCount(0);
  await expect(page.locator('.ci-tour, .ci-tour-resume')).toHaveCount(0);
  expect(errs).toEqual([]);
});

test('the tour walks every stop, Back returns a stop, and Finish ends on Overview', async ({ page }) => {
  const errs = watchErrors(page);
  await signInAs(page, student);
  await page.goto('/account/?tour=menu');
  await expect(page).toHaveURL(/\/account\/(#overview)?$/); // the parameter is taken off the address
  await onStop(page, 1);
  await expect(page.locator('#ci-tour-css')).toHaveCount(1);
  await expect(page.locator('#ci-tour')).toHaveAttribute('role', 'dialog');
  await expect(page.locator('#ci-tour')).toHaveAttribute('aria-labelledby', 'ci-tour-n ci-tour-h');
  await expect(page.locator('#ci-tour')).toHaveAttribute('aria-describedby', 'ci-tour-t');
  await expect(page.locator('#ci-tour-n')).toHaveAttribute('aria-live', 'polite');
  await expect(page.locator('#ci-tour-t')).toHaveText('Your profile, saved jobs, applications, events and advising are all here. Use these tabs to move between them. Next steps, below, shows what to do first.');
  await expect(page.locator('#ci-tour button', { hasText: /^Back$/ })).toHaveCount(0);
  const btn = (name) => page.locator('#ci-tour .ci-tour-acts button', { hasText: new RegExp('^' + name + '$') });

  await btn('Next').click();
  await onStop(page, 2);
  await btn('Back').click();
  await onStop(page, 1);
  await btn('Next').click();
  await onStop(page, 2);
  for (let n = 3; n <= 7; n++) {
    await btn('Next').click();
    await onStop(page, n);
  }
  await expect(btn('Next')).toHaveCount(0);
  await btn('Finish').click();
  await expect(page).toHaveURL(/\/account\/#overview$/);
  await expect(page.locator('.ac-tabs')).toBeVisible();
  await expect(page.locator('#ci-tour')).toHaveCount(0);
  await expect(page.locator('.ci-tour-on')).toHaveCount(0);
  expect(await page.evaluate(() => sessionStorage.getItem('ci-tour'))).toBeNull();
  expect(errs).toEqual([]);
});

test('Escape with focus in the panel ends the tour', async ({ page }) => {
  await signInAs(page, student);
  await page.goto('/account/?tour=menu');
  await onStop(page, 1);
  await page.keyboard.press('Escape');
  await expect(page.locator('#ci-tour')).toHaveCount(0);
  await expect(page.locator('.ci-tour-on')).toHaveCount(0);
  await expect(page.locator('#view')).toBeFocused(); // Overview's Take the tour comes with the account page's changes
  expect(await page.evaluate(() => sessionStorage.getItem('ci-tour'))).toBeNull();
});

test('leaving the stop’s page by a link of their own pauses the tour; Resume tour picks it up', async ({ page }) => {
  await signInAs(page, student);
  await page.goto('/account/?tour=menu');
  await onStop(page, 1);
  await page.locator('#ci-tour button', { hasText: /^Next$/ }).click();
  await onStop(page, 2);
  await page.locator('.hdr .ng-btn', { hasText: /^Events$/ }).click();
  await page.locator('.hdr a.ng-all[data-r="events"]').click();
  await expect(page).toHaveURL(/\/events\/$/);
  const resume = page.locator('.ci-tour-resume');
  await expect(resume).toHaveText('Resume tour');
  await expect(page.locator('#ci-tour')).toHaveCount(0);
  await expect(page.locator('.ci-tour-on')).toHaveCount(0);
  await page.reload();
  await expect(resume).toHaveText('Resume tour');
  await expect(page.locator('#ci-tour')).toHaveCount(0);
  await resume.click();
  await onStop(page, 2);
  await expect(resume).toHaveCount(0);
});

test('another account tab by their own link pauses the tour; the tour’s own tab change does not', async ({ page }) => {
  await signInAs(page, student);
  // the tour moves #profile to #overview itself, and doesn't pause for it
  await page.goto('/account/?tour=menu#profile');
  await expect(page).toHaveURL(/\/account\/#overview$/);
  await onStop(page, 1);
  await expect(page.locator('.ci-tour-resume')).toHaveCount(0);
  await expect(page.locator('.ac-tabs a[href="#overview"]')).toHaveAttribute('aria-current', 'true');
  // the Profile tab, by their own click: paused
  await page.locator('.ac-tabs a[href="#profile"]').click();
  await expect(page).toHaveURL(/#profile$/);
  const resume = page.locator('.ci-tour-resume');
  await expect(resume).toHaveText('Resume tour');
  await expect(page.locator('#ci-tour')).toHaveCount(0);
  await expect(page.locator('.ci-tour-on')).toHaveCount(0);
  expect(await page.evaluate(() => JSON.parse(sessionStorage.getItem('ci-tour')).paused)).toBe(true);
  // Resume: back to Overview on this page, stop 1, not paused
  await resume.click();
  await onStop(page, 1);
  await expect(resume).toHaveCount(0);
  expect(await page.evaluate(() => JSON.parse(sessionStorage.getItem('ci-tour')).paused)).toBe(false);
  await page.keyboard.press('Escape');
  await expect(page.locator('#ci-tour')).toHaveCount(0);
});

test('a stop whose target is missing still shows its words, as a sheet without a highlight', async ({ page }) => {
  await page.addInitScript(() => {
    // take resume.guide's anchor off as soon as the section is drawn
    new MutationObserver(() => document.querySelectorAll('[data-sec="resume.guide"]').forEach((e) => e.removeAttribute('data-sec')))
      .observe(document, { childList: true, subtree: true });
  });
  await signInAs(page, student);
  await atStop(page, 5, '/resume/');
  await expect(page.locator('#ci-tour-n')).toHaveText('Stop 6 of 7');
  await expect(page.locator('#ci-tour-h')).toHaveText('Resume and portfolio guides');
  await expect(page.locator('#ci-tour-t')).toHaveText('Build your resume one section at a time, with examples for your program. The Portfolio page has a guide like this one.');
  await expect(page.locator('#ci-tour')).toHaveClass(/is-fallback/);
  await expect(page.locator('#ci-tour')).toHaveClass(/is-sheet/);
  await expect(page.locator('.ci-tour-on')).toHaveCount(0);
  await expect(page.locator('#ci-tour-h')).toBeFocused();
});

test('on a phone the panel is a bottom sheet, with its target scrolled into view above it', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await signInAs(page, student);
  for (const [i, url, sel] of [[0, '/account/', '.ac-tabs'], [1, '/jobs/', '[data-sec="jobs.board"]']]) {
    await atStop(page, i, url);
    await expect(page.locator('#ci-tour-n')).toHaveText('Stop ' + (i + 1) + ' of 7');
    await expect(page.locator('#ci-tour')).toHaveClass(/is-sheet/);
    await expect(page.locator(sel)).toHaveClass(/ci-tour-on/);
    const box = await page.locator('#ci-tour').boundingBox();
    expect(box.height, 'stop ' + (i + 1)).toBeLessThanOrEqual(844 * 0.4 + 0.5);
    await expect.poll(async () => {
      const top = await page.locator(sel).evaluate((e) => e.getBoundingClientRect().top);
      return top >= 0 && top < box.y;
    }, 'stop ' + (i + 1) + ': the target’s top is above the sheet').toBe(true);
  }
});

test('staff-edited stop wording is drawn as text', async ({ page, request }) => {
  const key = 'Site tour|Student › 2 › Heading';
  // straight into the ci_site_text option (this route merges what it is given), so the markup isn't cleaned away first
  await request.post(R + 'parts-migrate', { data: { [key]: 'Jobs <b>"here"</b>' } });
  try {
    await signInAs(page, student);
    await atStop(page, 1, '/jobs/');
    await expect(page.locator('#ci-tour-h')).toHaveText('Jobs <b>"here"</b>');
    await expect(page.locator('#ci-tour-h b')).toHaveCount(0);
  } finally {
    await request.post(R + 'parts-migrate', { data: { [key]: null } });
  }
});
