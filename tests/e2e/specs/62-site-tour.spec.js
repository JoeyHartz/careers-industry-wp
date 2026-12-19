// The Site tour (docs/superpowers/specs/2026-12-18-site-tour-design.md, phases 1 and 2): a student walks the site's pages
// and account tabs stop by stop in a panel beside each stop's highlighted target; it pauses when they leave by a link of
// their own, falls back to a sheet when a target is missing, is a bottom sheet on a phone, and draws staff-edited wording
// as text. Each Approved account is offered its own kind's tour once on Overview, and starts it again from Overview or the
// account menu: the last group walks the faculty, employer partner, community partner and alumni tours, with the stops
// their account tabs and the Expo allow. Administrators, an Administrator acting as someone and pending accounts get none
// of it. Serial: the first tests share one throwaway student, and the first reads the offer before any test starts a
// tour; the later tests each make their own account.
const { test, expect } = require('@playwright/test');
const { watchErrors, login, formLogin, restNonce, phEvents, phClear } = require('../helpers');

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
/** Put this browser tab's tour state at stop i (0-based), the shape tour.js keeps in session storage (for the account
 *  signed in on this page), then open url. */
async function atStop(page, i, url) {
  await page.evaluate((s) => sessionStorage.setItem('ci-tour', JSON.stringify({ id: window.CI.me.id, ...s })), { role: 'student', stops: STOPS, i, paused: false });
  await page.goto(url);
}
/** Whether the stop's target has its top in the window and above the sheet (or the stop is the fallback, without one). */
async function aboveSheet(page, sel) {
  return page.evaluate((s) => {
    const p = document.getElementById('ci-tour');
    if (p.classList.contains('is-fallback')) return true;
    const top = document.querySelector(s).getBoundingClientRect().top;
    return top >= 0 && top < p.getBoundingClientRect().top;
  }, sel);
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
  await expect(page.locator('[data-ci-tour="overview"]')).toBeFocused(); // Overview's Take the tour, where they can start again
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
  // the button's height is kept clear at the bottom of the window while it shows (WCAG 2.4.11)
  const padding = () => page.evaluate(() => parseFloat(document.documentElement.style.scrollPaddingBottom) || 0);
  await expect.poll(padding).toBeGreaterThan(await resume.evaluate((e) => e.offsetHeight));
  await page.reload();
  await expect(resume).toHaveText('Resume tour');
  await expect(page.locator('#ci-tour')).toHaveCount(0);
  await resume.click();
  await onStop(page, 2);
  await expect(resume).toHaveCount(0);
  expect(await padding()).toBe(0); // beside the target on a desktop: nothing fixed over the page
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

test('on a phone the whole walk is a bottom sheet, each target above it, and Finish ends on Next steps', async ({ page }) => {
  const errs = watchErrors(page);
  await page.setViewportSize({ width: 390, height: 844 });
  await signInAs(page, student);
  await page.goto('/account/?tour=menu');
  const panel = page.locator('#ci-tour');
  for (let n = 1; n <= 7; n++) {
    const [h, url, sel] = WALK[n - 1];
    if (n > 1) await page.locator('#ci-tour .ci-tour-acts button', { hasText: /^Next$/ }).click();
    await expect(page).toHaveURL(url);
    await expect(page.locator('#ci-tour-n')).toHaveText('Stop ' + n + ' of 7');
    await expect(page.locator('#ci-tour-h')).toHaveText(h);
    await expect(page.locator('#ci-tour-h')).toBeFocused();
    await expect(panel).toHaveClass(/(^|\s)is-sheet(\s|$)/);
    await expect(panel).not.toHaveClass(/is-moving/);
    expect((await panel.boundingBox()).height, 'stop ' + n + ': at most 40% of the screen').toBeLessThanOrEqual(844 * 0.4 + 0.5);
    await expect.poll(() => aboveSheet(page, sel), 'stop ' + n + ': the target’s top is above the sheet').toBe(true);
  }
  await page.locator('#ci-tour .ci-tour-acts button', { hasText: /^Finish$/ }).click();
  await expect(page).toHaveURL(/\/account\/#overview$/);
  await expect(page.locator('[data-ci-tour="overview"]')).toBeFocused();
  await expect(page.locator('#ac-next')).toBeInViewport();
  await expect(panel).toHaveCount(0);
  expect(errs).toEqual([]);
});

test('on a phone, a link a keyboard user moves to near the bottom is scrolled clear of the sheet (WCAG 2.4.11)', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await signInAs(page, student);
  await atStop(page, 1, '/jobs/');
  await expect(page.locator('#ci-tour-n')).toHaveText('Stop 2 of 7');
  await expect(page.locator('#ci-tour')).toHaveClass(/is-sheet/);
  await expect.poll(() => aboveSheet(page, '[data-sec="jobs.board"]')).toBe(true);
  await page.evaluate(() => new Promise((r) => setTimeout(r, 600))); // the stop's own scroll has ended
  // a control on the page whose box is wholly behind the sheet now; focus the one before it in the page's order, then Tab
  await expect.poll(() => page.evaluate(() => {
    const sheetTop = document.getElementById('ci-tour').getBoundingClientRect().top;
    const all = Array.from(document.querySelectorAll('a[href], button, input, select, textarea, summary, [tabindex]'))
      .filter((e) => e.offsetParent && !e.disabled && e.tabIndex >= 0 && !e.closest('#ci-tour, .hdr'));
    const k = all.findIndex((e, j) => { const r = e.getBoundingClientRect(); return j > 0 && r.height > 0 && r.top >= sheetTop && r.bottom <= innerHeight; });
    if (k < 0) return false;
    document.querySelectorAll('[data-e2e-behind]').forEach((e) => e.removeAttribute('data-e2e-behind'));
    all[k].setAttribute('data-e2e-behind', '');
    all[k - 1].focus({ preventScroll: true });
    return true;
  }), 'a control wholly behind the sheet to move to').toBe(true);
  await page.keyboard.press('Tab');
  const t = page.locator('[data-e2e-behind]');
  await expect(t).toBeFocused();
  await expect.poll(() => t.evaluate((e) => e.getBoundingClientRect().bottom <= document.getElementById('ci-tour').getBoundingClientRect().top), 'the focused control is clear of the sheet').toBe(true);
  // the sheet's height is kept clear while it shows, and not after
  expect(await page.evaluate(() => parseFloat(document.documentElement.style.scrollPaddingBottom))).toBeGreaterThan(0);
  await page.locator('#ci-tour-h').focus();
  await page.keyboard.press('Escape');
  await expect(page.locator('#ci-tour')).toHaveCount(0);
  expect(await page.evaluate(() => document.documentElement.style.scrollPaddingBottom)).toBe('');
});

test('focus stays on Next while the next stop’s page opens', async ({ page }) => {
  await signInAs(page, student);
  await page.goto('/account/?tour=menu');
  await onStop(page, 1);
  // Jobs answers slowly, so Overview stays up, its panel moving, for a while
  await page.route(/\/jobs\/$/, async (route) => { await new Promise((r) => setTimeout(r, 2000)); await route.continue().catch(() => {}); });
  // Playwright waits for a navigation to finish before it reads the page, so the page notes for itself, 800 ms after
  // Enter, what has focus; then it presses the button again, which must do nothing while moving
  await page.evaluate(() => document.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter') return;
    setTimeout(() => {
      const a = document.activeElement;
      sessionStorage.setItem('e2e-focus', JSON.stringify({ text: a.tagName === 'BUTTON' ? a.textContent : a.tagName, aria: a.getAttribute('aria-disabled'), disabled: !!a.disabled, moving: document.getElementById('ci-tour').classList.contains('is-moving') }));
      a.click();
    }, 800);
  }, true));
  const next = page.locator('#ci-tour .ci-tour-acts button', { hasText: /^Next$/ });
  await next.focus();
  await page.keyboard.press('Enter');
  await expect(page).toHaveURL(/\/jobs\/$/);
  await expect(page.locator('#ci-tour-n')).toHaveText('Stop 2 of 7'); // the second press didn't move it on
  expect(await page.evaluate(() => JSON.parse(sessionStorage.getItem('e2e-focus')))).toEqual({ text: 'Next', aria: 'true', disabled: false, moving: true });
  await page.locator('#ci-tour-h').focus();
  await page.keyboard.press('Escape');
  await expect(page.locator('#ci-tour')).toHaveCount(0);
});

test('a tour started by one account isn’t picked up by the next account signed in in the same tab', async ({ page, request }) => {
  const other = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'student' } })).json();
  await signInAs(page, student);
  await page.goto('/account/?tour=menu');
  await onStop(page, 1);
  await page.locator('#ci-tour button', { hasText: /^Next$/ }).click();
  await onStop(page, 2);
  // the first student leaves this tab signed in elsewhere; the next one signs in here
  await signInAs(page, other);
  await page.goto('/account/');
  await expect(page.locator('.ci-tour-offer')).toBeVisible(); // a new student is offered the tour
  await expect(page.locator('.ci-tour-resume')).toHaveCount(0);
  await expect(page.locator('#ci-tour')).toHaveCount(0);
  expect(await page.evaluate(() => sessionStorage.getItem('ci-tour'))).toBeNull();
  await page.goto('/events/');
  await expect(page.locator('#view')).toBeVisible();
  await expect(page.locator('.ci-tour-resume, #ci-tour')).toHaveCount(0);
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

/* ---------- Offering it, and starting it again ---------- */
// The steps reach PostHog only with a Project API key, so these tests set one (and always clear it after, as
// 50-analytics does); the browser library is a fake that records nothing, so no request leaves the test site.
test.describe('the offer, Overview’s Take the tour and the account menu', () => {
  const SETTINGS = '/wp-admin/admin.php?page=cic-settings&tab=analytics';
  const PLAIN = { role: 'student', $lib: 'careers-industry', $geoip_disable: true }; // the base properties of a student's event
  const OFFER_TEXT = 'See where to find what you need on the site, and what each part of your account is for. It takes about two minutes.';

  /** Set the Analytics Project API key through Settings as admin, in a context of its own. */
  async function setKey(browser, baseURL, key) {
    const ctx = await browser.newContext({ baseURL });
    try {
      const page = await ctx.newPage();
      await login(page, 'admin');
      await page.goto(SETTINGS);
      await page.locator('#cic-ph-key').fill(key);
      await page.locator('#cic-ph-project').fill('');
      await page.getByRole('button', { name: 'Save analytics settings' }).click();
      await expect(page.locator('.cic-hub-body')).toContainText(key ? 'Analytics is on.' : 'Analytics is off.');
    } finally {
      await ctx.close();
    }
  }
  /** The browser library, with the key set: an empty stand-in from its assets host, and nothing else reaches PostHog. */
  async function noPostHog(ctx) {
    await ctx.route(/^https:\/\/([^/]+\.)?posthog\.com\//, (route) => (route.request().url().startsWith('https://us-assets.i.posthog.com/')
      ? route.fulfill({ status: 200, contentType: 'application/javascript', body: '' })
      : route.abort()));
  }
  const newStudent = async (request) => (await request.post(R + 'ci-person', { data: { who: 'new', as: 'student' } })).json();
  /** The person's cic_site_tour setting, or null when they have none. */
  const setting = async (request, login) => (await (await request.get(R + 'ci-person?who=' + encodeURIComponent(login))).json()).tour;
  /** The site_tour_* events PostHog got since the last phClear(). */
  const tourEvents = async (request) => (await phEvents(request)).filter((e) => /^site_tour_/.test(e.event));
  /** The route's answer to a POST with a fresh REST nonce, as the page signed in on page. */
  async function postStep(page, body) {
    return page.request.post('/wp-json/ci/v1/me/site-tour', { headers: { 'X-WP-Nonce': await restNonce(page) }, data: body });
  }
  const stepDone = (page, action) => page.waitForResponse((r) => /\/me\/site-tour/.test(r.url()) && r.request().method() === 'POST' && (r.request().postData() || '').includes('"' + action + '"'));
  const btn = (page, name) => page.locator('#ci-tour .ci-tour-acts button', { hasText: new RegExp('^' + name + '$') });

  test.beforeAll(async ({ browser, baseURL }) => {
    await setKey(browser, baseURL, 'phc_e2etest');
  });
  test.afterAll(async ({ browser, baseURL, request }) => {
    await phClear(request);
    await setKey(browser, baseURL, ''); // always left empty, so no other spec loads PostHog
  });
  test.beforeEach(async ({ page, request }) => {
    await noPostHog(page.context());
    await phClear(request);
  });

  test('the offer is the first thing on a new student’s Overview, is offered once, and Start the tour starts at stop 1 and ends it for good', async ({ page, request }) => {
    const errs = watchErrors(page);
    const p = await newStudent(request);
    await signInAs(page, p);
    const offered = stepDone(page, 'offered');
    await page.goto('/account/');
    await offered;
    const card = page.locator('.ci-tour-offer');
    await expect(page.locator('#ac-body > :first-child')).toHaveClass(/(^|\s)ci-tour-offer(\s|$)/); // before .ac-stats
    await expect(card).toHaveClass(/(^|\s)ac-sec(\s|$)/);
    await expect(card).toHaveAttribute('aria-labelledby', 'ci-tour-offer-h');
    await expect(card.locator('h2#ci-tour-offer-h')).toHaveText('Take a short tour of the site');
    await expect(card.locator('p.muted')).toHaveText(OFFER_TEXT);
    await expect(card.locator('p.ac-acts button')).toHaveText(['Start the tour', 'Not now']);
    await expect(card.locator('button[data-ci-tour="offer"]')).toHaveText('Start the tour');
    await expect(card.locator('button[data-ci-tour="decline"]')).toHaveText('Not now');
    const id = await page.evaluate(() => window.CIAnalytics.id);
    for (let i = 0; i < 2; i++) {
      const again = stepDone(page, 'offered'); // each load offers once; wait for it, so none is cancelled or counted late
      await page.reload();
      await again;
      await expect(card).toHaveCount(1);
    }
    let events = await tourEvents(request);
    expect(events.map((e) => e.event)).toEqual(['site_tour_offered']);
    expect(events[0].distinct_id).toBe(id);
    expect(events[0].properties).toEqual(PLAIN);
    expect(await setting(request, p.login)).toEqual({ role: 'student', offered: expect.any(Number), started: 0, finished: 0, declined: 0 });

    const started = stepDone(page, 'started');
    await card.locator('button[data-ci-tour="offer"]').click();
    await expect(card).toHaveCount(0);
    await expect(page.locator('#ci-tour-n')).toHaveText('Stop 1 of 7');
    await expect(page.locator('#ci-tour-h')).toBeFocused();
    await started;
    events = await tourEvents(request);
    expect(events.map((e) => e.event)).toEqual(['site_tour_offered', 'site_tour_started']);
    expect(events[1].properties).toEqual({ from: 'offer', stops: 7, ...PLAIN });
    expect((await setting(request, p.login)).started).toBeGreaterThan(0);
    await page.reload();
    await expect(page.locator('#ci-tour-n')).toHaveText('Stop 1 of 7');
    await expect(card).toHaveCount(0);

    // walked to the end, Finish lands on Overview with Next steps in view and focus on Take the tour
    for (let n = 2; n <= 7; n++) {
      await btn(page, 'Next').click();
      await expect(page.locator('#ci-tour-n')).toHaveText('Stop ' + n + ' of 7');
    }
    await btn(page, 'Finish').click();
    await expect(page).toHaveURL(/\/account\/#overview$/);
    await expect(page.locator('[data-ci-tour="overview"]')).toBeFocused();
    await expect(page.locator('[data-ci-tour="overview"]')).toHaveText('Take the tour');
    await expect(page.locator('#ac-next')).toBeInViewport();
    await expect(card).toHaveCount(0);
    await expect.poll(async () => (await tourEvents(request)).map((e) => e.event)).toEqual(['site_tour_offered', 'site_tour_started', 'site_tour_finished']);
    expect((await tourEvents(request))[2].properties).toEqual({ stops: 7, ...PLAIN });
    expect((await setting(request, p.login)).finished).toBeGreaterThan(0);
    expect(errs).toEqual([]);
  });

  test('Start the tour then Next at once still records the start', async ({ page, request }) => {
    const p = await newStudent(request);
    await signInAs(page, p);
    // 'offered' answers slowly, so 'started' is still waiting behind it when Next opens Jobs
    await page.route(/\/me\/site-tour/, async (route) => {
      if ((route.request().postData() || '').includes('"offered"')) await new Promise((r) => setTimeout(r, 800));
      await route.continue().catch(() => {});
    });
    await page.goto('/account/');
    await page.locator('.ci-tour-offer button[data-ci-tour="offer"]').click();
    await btn(page, 'Next').click();
    await expect(page).toHaveURL(/\/jobs\/$/);
    await expect(page.locator('#ci-tour-n')).toHaveText('Stop 2 of 7');
    await expect.poll(async () => (await setting(request, p.login)).started, 'the setting has started').toBeGreaterThan(0);
    await expect.poll(async () => (await tourEvents(request)).map((e) => e.event)).toEqual(['site_tour_offered', 'site_tour_started']);
  });

  test('Not now ends the offer with a toast; Overview’s Take the tour starts it, and Exit tour on stop 2 is recorded', async ({ page, browser, baseURL, request }) => {
    const p = await newStudent(request);
    await signInAs(page, p);
    const offered = stepDone(page, 'offered');
    await page.goto('/account/');
    await offered;
    const card = page.locator('.ci-tour-offer');
    const declined = stepDone(page, 'declined');
    await card.locator('button[data-ci-tour="decline"]').click();
    await expect(card).toHaveCount(0);
    await expect(page.locator('#toast')).toHaveText('No problem. You can take the tour any time from your Overview or the account menu.');
    await expect(page.locator('#toast b')).toHaveText('No problem.');
    await expect(page.locator('#toast')).toHaveAttribute('role', 'status');
    await expect(page.locator('#toast')).toHaveClass(/(^|\s)show(\s|$)/);
    await expect(page.locator('[data-ci-tour="overview"]')).toBeFocused();
    await declined;
    let events = await tourEvents(request);
    expect(events.map((e) => e.event)).toEqual(['site_tour_offered', 'site_tour_declined']);
    expect(events[1].properties).toEqual(PLAIN);
    expect((await setting(request, p.login)).declined).toBeGreaterThan(0);
    await page.reload();
    await expect(page.locator('.ac-tabs')).toBeVisible();
    await expect(card).toHaveCount(0);
    expect(await page.evaluate(() => window.CI.tour.offer)).toBe(false);

    // another browser: still no card, and Overview's Take the tour starts the tour from stop 1
    const ctx = await browser.newContext({ baseURL });
    try {
      await noPostHog(ctx);
      const other = await ctx.newPage();
      await signInAs(other, p);
      await other.goto('/account/');
      const take = other.locator('#ac-next p.muted [data-ci-tour="overview"]');
      await expect(take).toHaveText('Take the tour');
      await expect(other.locator('#ac-next p.muted').first()).toHaveText(/^\d+ of \d+ done\. Take the tour$/);
      await expect(other.locator('.ci-tour-offer')).toHaveCount(0);
      await phClear(request);
      const started = stepDone(other, 'started');
      await take.click();
      await expect(other.locator('#ci-tour-n')).toHaveText('Stop 1 of 7');
      await started;
      await btn(other, 'Next').click();
      await expect(other).toHaveURL(/\/jobs\/$/);
      await expect(other.locator('#ci-tour-n')).toHaveText('Stop 2 of 7');
      const exited = stepDone(other, 'exited');
      await btn(other, 'Exit tour').click();
      await exited;
      await expect(other.locator('#ci-tour')).toHaveCount(0);
      await expect(other.locator('#view')).toBeFocused(); // no Take the tour on Jobs: focus goes to the page
      events = await tourEvents(request);
      expect(events.map((e) => e.event)).toEqual(['site_tour_started', 'site_tour_exited']);
      expect(events[0].properties).toEqual({ from: 'overview', stops: 7, ...PLAIN });
      expect(events[1].properties).toEqual({ stop: 2, stops: 7, ...PLAIN });
    } finally {
      await ctx.close();
    }
  });

  test('focus stays on Overview’s Take the tour when Overview is drawn again (the roles arriving late), after Not now and after Exit', async ({ page, request }) => {
    const p = await newStudent(request);
    const landed = stepDone(page, 'offered'); // signing in lands on the account page, which offers the tour
    await signInAs(page, p);
    await landed;
    // the roles feed answers late, so Overview is drawn again (renderTab()) after focus has moved to Take the tour
    await page.route(/\/wp-json\/ci\/v1\/jobs(\?|$)/, async (route) => { await new Promise((r) => setTimeout(r, 2500)); await route.continue(); });
    const roles = () => page.waitForResponse((r) => /\/wp-json\/ci\/v1\/jobs(\?|$)/.test(r.url()));
    const take = page.locator('[data-ci-tour="overview"]');
    const newRoles = page.locator('.ac-sec', { hasText: 'New roles' });

    let late = roles();
    await page.goto('/account/');
    await page.locator('.ci-tour-offer button[data-ci-tour="decline"]').click();
    await expect(take).toBeFocused();
    await expect(newRoles).toContainText('Loading roles…'); // not drawn again yet
    await late;
    await expect(newRoles).not.toContainText('Loading roles…');
    await expect(take).toBeFocused();

    late = roles();
    await page.goto('/account/?tour=menu');
    await expect(page.locator('#ci-tour-h')).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(take).toBeFocused();
    await expect(newRoles).toContainText('Loading roles…');
    await late;
    await expect(newRoles).not.toContainText('Loading roles…');
    await expect(take).toBeFocused();
  });

  test('the account menu has Take the tour after the tab links and before Sign out, and it starts the tour from the menu', async ({ page, request }) => {
    const p = await newStudent(request);
    const landed = stepDone(page, 'offered'); // signing in lands on the account page, which offers the tour
    await signInAs(page, p);
    await landed;
    await phClear(request);
    await page.goto('/jobs/');
    await page.locator('.hdr .acct-btn').click();
    const links = page.locator('#acct-pop a');
    const texts = await links.allTextContents();
    expect(texts.length).toBeGreaterThan(3);
    expect(texts.slice(-2)).toEqual(['Take the tour', 'Sign out']);
    for (const href of (await links.evaluateAll((as) => as.map((a) => a.getAttribute('href')))).slice(0, -2)) expect(href).toMatch(/\/account\/(#[a-z-]+)?$/);
    const take = page.locator('#acct-pop a[data-ci-tour-link]');
    await expect(take).toHaveCount(1);
    await expect(take).toHaveText('Take the tour');
    await expect(take).toHaveAttribute('href', /\/account\/\?tour=menu$/);
    const started = stepDone(page, 'started');
    await take.click();
    await expect(page).toHaveURL(/\/account\/$/);
    await expect(page.locator('#ci-tour-n')).toHaveText('Stop 1 of 7');
    await expect(page.locator('.ci-tour-offer')).toHaveCount(0);
    await started;
    const events = await tourEvents(request);
    expect(events.map((e) => e.event)).toEqual(['site_tour_started']); // no offer while the tour starts
    expect(events[0].properties).toEqual({ from: 'menu', stops: 7, ...PLAIN });
    await expect(page.locator('#ci-tour-h')).toBeFocused(); // Escape ends the tour only from inside the panel
    await page.keyboard.press('Escape');
    await expect(page.locator('#ci-tour')).toHaveCount(0);
  });

  test('on a phone the navigation has Take the tour between Your account and Sign out', async ({ page, request }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    const p = await newStudent(request);
    await signInAs(page, p);
    await page.goto('/jobs/');
    await page.locator('#menu-btn').click();
    const acct = page.locator('#nav a.nav-acct');
    await expect(acct).toHaveText([/Your account$/, 'Take the tour', 'Sign out']); // the first starts with their initials
    await expect(acct.nth(1)).toHaveAttribute('data-ci-tour-link', '');
    await expect(acct.nth(1)).toHaveAttribute('href', /\/account\/\?tour=menu$/);
    await expect(acct.nth(1)).toBeVisible();
    await acct.nth(1).click();
    await expect(page.locator('#ci-tour-n')).toHaveText('Stop 1 of 7');
    await expect(page.locator('#ci-tour')).toHaveClass(/is-sheet/);
  });

  /** Nothing of the tour on page: no card, link or hook, no CI.tour and no tour.js, on the account page and Jobs. */
  async function noTour(page, who) {
    for (const u of ['/account/', '/jobs/']) {
      await page.goto(u);
      await expect(page.locator('#view'), who + ' ' + u).toBeVisible();
      if (u === '/account/') await expect(page.locator('#ac-body > *, #view h1').first(), who).toBeVisible(); // the account page drew
      await expect(page.locator('.ci-tour-offer, [data-ci-tour], [data-ci-tour-link]'), who + ' ' + u).toHaveCount(0);
      expect(await page.evaluate(() => !!window.CI && 'tour' in window.CI), who + ' ' + u).toBe(false);
      expect(await page.evaluate(() => 'CI_TOUR' in window), who + ' ' + u).toBe(false);
      await expect(page.locator('script[src*="/assets/js/tour."]'), who + ' ' + u).toHaveCount(0);
    }
    const r = await postStep(page, { action: 'offered' });
    expect(r.status(), who).toBe(403);
    expect((await r.json()).code, who).toBe('cic_site_tour');
  }

  test('no tour for the Administrator, an Administrator acting as a student, or a student waiting for approval', async ({ page, request }) => {
    await page.context().clearCookies();
    await formLogin(page, 'admin'); // a sign-in of its own: acting replaces it, and switching back ends it
    await noTour(page, 'admin');

    const s = await newStudent(request);
    await page.goto('/wp-admin/admin.php?page=cic-accounts&user=' + s.id);
    await page.locator('button[name=cic_actas_start]').click();
    await page.waitForURL(/account/);
    try {
      await expect(page.locator('.cic-actas')).toBeVisible();
      await noTour(page, 'acting');
    } finally {
      await page.goto('/account/');
      await Promise.all([page.waitForURL(/page=cic-accounts/), page.locator('.cic-actas button[name=cic_switch_back]').click()]);
    }

    // a student waiting for approval: the route refuses them, and the Career Interests screen says Select (Decision 15)
    const w = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'pending-student', major: 'gd', year: new Date().getFullYear() + 2 } })).json();
    await signInAs(page, w);
    await page.goto('/account/');
    await expect(page.locator('h1')).toHaveText('What are you interested in?');
    await expect(page.locator('#ac-ci-ask > p.muted').first()).toHaveText('Select the Pathways and Industries you’d like to work in. You can skip this, and change it at any time.');
    await expect(page.locator('[data-ci-tour], [data-ci-tour-link]')).toHaveCount(0);
    expect(await page.evaluate(() => !!window.CI && 'tour' in window.CI)).toBe(false);
    const r = await postStep(page, { action: 'offered' });
    expect(r.status()).toBe(403);

    for (const login of ['admin', s.login, w.login]) expect(await setting(request, login), login).toBeNull();
    expect(await tourEvents(request)).toEqual([]);
  });

  // Phase 2: a student who declined their tour and then became an alum is offered the alumni tour once (Decision 13:
  // a setting for another role's tour is replaced by a fresh one), and every other kind is offered theirs once.
  test('a student who declined the tour and became an alum is offered the alumni tour, once, and Not now ends it', async ({ page, request }) => {
    const errs = watchErrors(page);
    const p = await newStudent(request);
    let landed = stepDone(page, 'offered'); // signing in lands on the account page, which offers the tour
    await signInAs(page, p);
    await landed;
    const card = page.locator('.ci-tour-offer');
    let declined = stepDone(page, 'declined');
    await card.locator('button[data-ci-tour="decline"]').click();
    await declined;
    await expect(card).toHaveCount(0);
    expect(await setting(request, p.login)).toEqual({ role: 'student', offered: expect.any(Number), started: 0, finished: 0, declined: expect.any(Number) });

    // the real conversion (cic_convert_to_alumni()), which gives the account a password of its own
    const alum = await (await request.post(R + 'ci-person', { data: { who: p.login, as: 'alumni' } })).json();
    expect(alum.password, 'the alumni case sets a new password').toBeTruthy();
    expect((await (await request.get(R + 'ci-person?who=' + p.login)).json()).kind).toBe('alumni');
    await phClear(request);

    landed = stepDone(page, 'offered');
    await signInAs(page, { login: p.login, password: alum.password });
    await landed;
    await expect(page).toHaveURL(/\/account\/(#overview)?$/);
    await expect(page.locator('#ac-body > :first-child')).toHaveClass(/(^|\s)ci-tour-offer(\s|$)/);
    expect(await page.evaluate(() => [window.CI.tour.role, window.CI.tour.offer])).toEqual(['alumni', true]);
    const again = stepDone(page, 'offered');
    await page.reload();
    await again;
    await expect(card).toHaveCount(1); // still offered: nothing was started, finished or declined in the alumni tour

    declined = stepDone(page, 'declined');
    await card.locator('button[data-ci-tour="decline"]').click();
    await declined;
    await expect(card).toHaveCount(0);
    await page.reload();
    await expect(page.locator('.ac-tabs')).toBeVisible();
    await expect(card).toHaveCount(0);
    expect(await page.evaluate(() => window.CI.tour.offer)).toBe(false);

    const events = await tourEvents(request);
    expect(events.map((e) => e.event)).toEqual(['site_tour_offered', 'site_tour_declined']);
    expect(events[0].properties).toEqual({ ...PLAIN, role: 'alumni' });
    const s = await setting(request, p.login);
    expect(s).toEqual({ role: 'alumni', offered: expect.any(Number), started: 0, finished: 0, declined: expect.any(Number) });
    expect(s.declined).toBeGreaterThan(0);
    expect(errs).toEqual([]);
  });

  // the analytics role each kind's events carry (cic_analytics_role())
  for (const [kind, role] of [['faculty', 'faculty'], ['employer', 'partner'], ['community', 'partner'], ['alumni', 'alumni']]) {
    test(kind + ': two Overview loads send one site_tour_offered', async ({ page, request }) => {
      const p = await (await request.post(R + 'ci-person', { data: { who: 'new', as: kind } })).json();
      await phClear(request); // the account was just made: nothing of it yet
      const landed = stepDone(page, 'offered');
      await signInAs(page, p);
      await landed;
      await expect(page.locator('.ci-tour-offer')).toHaveCount(1);
      const again = stepDone(page, 'offered');
      await page.reload();
      await again;
      await expect(page.locator('.ci-tour-offer')).toHaveCount(1);
      const events = await tourEvents(request);
      expect(events.map((e) => e.event)).toEqual(['site_tour_offered']);
      expect(events[0].properties).toEqual({ ...PLAIN, role });
      expect(await setting(request, p.login)).toEqual({ role: kind, offered: expect.any(Number), started: 0, finished: 0, declined: 0 });
    });
  }
});

// Phase 2 (docs/superpowers/plans/2026-12-19-site-tour-phase-2-tours-for-faculty-partners-and-alumni.md): faculty,
// employer partners, community partners and alumni each get their own tour, offered on their Overview (overview2() in
// account.js). Each test makes its own throwaway account of that kind through ci-person.
test.describe('the tours for faculty, partners and alumni', () => {
  const OVERVIEW = /\/account\/(#overview)?$/;
  const tabStop = (tab) => new RegExp('/account/#' + tab + '$');
  // Each role's stops in table order: [ id, heading, text, address, target ] (the brief's tables and stop rules). A tab
  // stop's target is #ac-body, and its tab is the one in its address.
  const WALKS = {
    faculty: [
      ['account', 'Your account', 'Your event sign-ups and the events you send us are here. Use these tabs to move between them. Next steps, below, shows what to do first.', OVERVIEW, '.ac-tabs'],
      ['proposals', 'Submit events', 'Send us an upcoming event or an idea for one, such as a visiting designer for your studio. We review each one and email you.', tabStop('proposals'), '#ac-body'],
      ['students', 'Student profiles', 'See the profiles students chose to share, to find students for a studio, a critique or a partner’s project. You agree to the student information terms the first time.', tabStop('students'), '#ac-body'],
      ['invite', 'Invite people', 'Invite someone you work with to make an account, such as a partner or an alum. We email them a link.', tabStop('invite'), '#ac-body'],
      ['events', 'Fairs and events', 'Workshops, guest speakers, portfolio reviews and field trips. Sign up yourself, or send your students here.', /\/events\/$/, '[data-sec="events.season"]'],
      ['advising', 'Career advising for your students', 'Students book one-on-ones with Joey Hartz here. Send them when they ask about resumes, internships or offers.', /\/advising\/$/, '[data-sec="advising.times"]'],
      ['resume', 'Resume and portfolio guides', 'Guides students can work through on their own, with examples for each program. Link them from your course pages.', /\/resume\/$/, '[data-sec="resume.guide"]'],
    ],
    employer: [
      ['account', 'Your account', 'Your organization, your job posts and what you’ve sent us are here. Use these tabs to move between them. Next steps, below, shows what to do first.', OVERVIEW, '.ac-tabs'],
      ['org', 'Your organization', 'Your organization’s details, Members and what it has sent us. Every Member shares its job posts and proposals.', tabStop('org'), '#ac-body'],
      ['post', 'Post a job', 'Post an internship or entry-level role. We review each post before it goes on the Jobs & Internships page.', tabStop('jobs'), '#ac-body'],
      ['students', 'Student profiles', 'See the profiles and resumes students chose to share with partners. You agree to the student information terms the first time.', tabStop('students'), '#ac-body'],
      ['proposals', 'Propose a project or event', 'Propose a sponsored studio project or an event for students. We reply by email.', tabStop('proposals'), '#ac-body'],
      ['expo', 'Illinois Design Expo', 'Meet Illinois design students in Chicago. Choose a Sponsorship Package and register your organization’s table here.', /\/events\/illinois-design-expo\/$/, '[data-sec="expo.register"]'],
      ['meetings', 'Meetings and inquiries', 'Book a meeting with Industry Relations, or send us a question. Your meetings and inquiries show here.', tabStop('advising'), '#ac-body'],
    ],
    community: [
      ['account', 'Your account', 'Your organization and what you’ve sent us are here. Use these tabs to move between them. Next steps, below, shows what to do first.', OVERVIEW, '.ac-tabs'],
      ['org', 'Your organization', 'Your organization’s details, Members and what it has sent us. Every Member shares its proposals.', tabStop('org'), '#ac-body'],
      ['community', 'Ways to work together', 'Host a design student as an intern, or have a class work on a local need.', /\/community\/$/, '[data-sec="community.ways"]'],
      ['proposals', 'Suggest a project or event', 'Tell us about a project or event you have in mind. We reply by email.', tabStop('proposals'), '#ac-body'],
      ['students', 'Student profiles', 'See the profiles students chose to share with partners. You agree to the student information terms the first time.', tabStop('students'), '#ac-body'],
      ['meetings', 'Meetings and inquiries', 'Book a meeting with Industry Relations, or send us a question. Your meetings and inquiries show here.', tabStop('advising'), '#ac-body'],
    ],
    alumni: [
      ['account', 'Your account', 'Your profile, saved jobs and events are here. Use these tabs to move between them. Next steps, below, shows what to do first.', OVERVIEW, '.ac-tabs'],
      ['profile', 'Your profile', 'Tell us where you are now. You can choose to show your profile on the Alumni page.', tabStop('profile'), '#ac-body'],
      ['alumni', 'Ways to help', 'Review portfolios, speak to a class or mentor a student. Each one starts here.', /\/alumni\/$/, '[data-sec="alumni.help"]'],
      ['jobs', 'Jobs and internships', 'Internships and entry-level roles, updated every weekday morning. Hiring? You can ask to be an Employer Partner from your Overview.', /\/jobs\/$/, '[data-sec="jobs.board"]'],
      ['invite', 'Invite a fellow alum', 'Invite an alum you know to make an account. We email them a link.', tabStop('invite'), '#ac-body'],
      ['events', 'Fairs and events', 'Talks, exhibitions and portfolio reviews you can come back for. Sign up here.', /\/events\/$/, '[data-sec="events.season"]'],
      ['meetings', 'Meetings and inquiries', 'Book a meeting with Industry Relations, or send us an update. Your meetings and inquiries show here.', tabStop('advising'), '#ac-body'],
    ],
  };
  const btn = (page, name) => page.locator('#ci-tour .ci-tour-acts button', { hasText: new RegExp('^' + name + '$') });

  for (const role of Object.keys(WALKS)) {
    test(role + ': Overview offers the tour first and has Take the tour in Next steps, and the tour walks every stop to Finish', async ({ page, request }) => {
      const errs = watchErrors(page);
      await page.setViewportSize({ width: 1280, height: 900 });
      const p = await (await request.post(R + 'ci-person', { data: { who: 'new', as: role } })).json();
      expect(p.password, 'a throwaway ' + role).toBeTruthy();
      await signInAs(page, p);
      await page.goto('/account/');
      await expect(page.locator('#ac-body > :first-child')).toHaveClass(/(^|\s)ci-tour-offer(\s|$)/); // before .ac-stats
      await expect(page.locator('.ci-tour-offer h2#ci-tour-offer-h')).toHaveText('Take a short tour of the site');
      const intro = page.locator('#ac-next > p.muted');
      await expect(intro).toHaveText(/^\d+ of \d+ done\. Take the tour$/);
      await expect(intro.locator('> :last-child')).toHaveAttribute('data-ci-tour', 'overview');
      expect(await intro.evaluate((e) => e.lastChild.nodeType === 1 && e.lastChild.matches('button[data-ci-tour="overview"]')), 'Take the tour ends the intro').toBe(true);

      // the stops Task 1 gives this account: the whole table, but the Expo's only while a published Expo takes Table registrations
      const tour = await page.evaluate(() => window.CI.tour);
      expect(tour.role).toBe(role);
      const all = WALKS[role].map((w) => w[0]);
      const expo = tour.stops.includes('expo');
      expect(tour.stops).toEqual(all.filter((id) => id !== 'expo' || expo));
      const walk = WALKS[role].filter((w) => tour.stops.includes(w[0]));
      const N = walk.length;

      await page.locator('.ci-tour-offer button[data-ci-tour="offer"]').click();
      for (let i = 0; i < N; i++) {
        const [id, h, t, url, sel] = walk[i], n = i + 1, at = role + ' stop ' + n + ' (' + id + ')';
        if (i > 0) await btn(page, 'Next').click();
        await expect(page, at).toHaveURL(url);
        await expect(page.locator('#ci-tour-n'), at).toHaveText('Stop ' + n + ' of ' + N);
        await expect(page.locator('#ci-tour-h'), at).toHaveText(h);
        await expect(page.locator('#ci-tour-t'), at).toHaveText(t);
        await expect(page.locator('#ci-tour-h'), at).toBeFocused();
        await expect(page.locator('#ci-tour'), at).not.toHaveClass(/is-moving/);
        await expect(page.locator('.ci-tour-resume'), at + ': the tour never pauses').toHaveCount(0);
        const m = String(url).match(/#([a-z]+)\$/);
        if (m) await expect(page.locator('.ac-tabs a[aria-current="true"]'), at + ': its tab is drawn').toHaveAttribute('href', '#' + m[1]);
        if (id === 'expo' && (await page.locator(sel).count()) === 0) { // Table registration isn't drawn: the fallback
          await expect(page.locator('#ci-tour'), at).toHaveClass(/is-fallback/);
          await expect(page.locator('.ci-tour-on'), at).toHaveCount(0);
        } else {
          await expect(page.locator(sel).first(), at).toHaveClass(/(^|\s)ci-tour-on(\s|$)/);
          await expect(page.locator('.ci-tour-on'), at).toHaveCount(1);
          await expect(page.locator('#ci-tour'), at).not.toHaveClass(/is-fallback/);
        }
      }
      await expect(btn(page, 'Next')).toHaveCount(0);
      await btn(page, 'Finish').click();
      await expect(page).toHaveURL(/\/account\/#overview$/);
      await expect(page.locator('[data-ci-tour="overview"]')).toBeFocused();
      await expect(page.locator('[data-ci-tour="overview"]')).toHaveText('Take the tour');
      await expect(page.locator('#ac-next')).toBeInViewport();
      await expect(page.locator('#ci-tour, .ci-tour-resume')).toHaveCount(0);
      expect(errs).toEqual([]);
    });
  }

  test('ci-person makes a throwaway employer partner who signs in at wp-login.php, and perms turns a feature off and back', async ({ page, request }) => {
    const p = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'employer' } })).json();
    expect(p).toEqual({ id: expect.any(Number), login: expect.stringMatching(/^ci-tmp-/), password: expect.any(String) });
    expect(p.password).not.toBe('');
    expect((await (await request.get(R + 'ci-person?who=' + p.login)).json()).kind).toBe('employer');
    await signInAs(page, p);
    await page.goto('/account/');
    await expect(page.locator('.ac-tabs a[href="#"], .ac-tabs a[href="#overview"]').first()).toHaveAttribute('aria-current', 'true');
    expect(await page.evaluate(() => window.CI.me && window.CI.me.id)).toBe(p.id);
    await expect(page.locator('.ac-tabs a[href="#jobs"]')).toHaveCount(1);

    let r = await request.post(R + 'ci-person', { data: { who: p.login, perms: { job: false } } });
    expect(r.ok()).toBe(true);
    await page.reload();
    await expect(page.locator('.ac-tabs a[href="#org"]')).toHaveCount(1); // the page drew its tabs
    await expect(page.locator('.ac-tabs a[href="#jobs"]')).toHaveCount(0);

    r = await request.post(R + 'ci-person', { data: { who: p.login, perms: null } });
    expect(r.ok()).toBe(true);
    await page.reload();
    await expect(page.locator('.ac-tabs a[href="#jobs"]')).toHaveCount(1);

    r = await request.post(R + 'ci-person', { data: { who: p.login, perms: { 'not-a-feature': true } } });
    expect(r.status(), 'an unknown feature is refused').toBe(400);
    // a refused perms writes nothing else the call asked for
    r = await request.post(R + 'ci-person', { data: { who: p.login, as: 'community', major: 'gd', perms: { job: 'no' } } });
    expect(r.status(), 'a value that isn’t true or false is refused').toBe(400);
    expect((await (await request.get(R + 'ci-person?who=' + p.login)).json()).kind).toBe('employer');
    for (const bad of ['no', true, 0]) { // a perms that is neither an object nor null is refused, and writes nothing
      r = await request.post(R + 'ci-person', { data: { who: p.login, as: 'community', perms: bad } });
      expect(r.status(), 'perms: ' + JSON.stringify(bad)).toBe(400);
    }
    expect((await (await request.get(R + 'ci-person?who=' + p.login)).json()).kind).toBe('employer');
    // {} is no overrides, as Accounts › Permissions keeps it: the group's permissions again
    const perms = async () => (await (await request.get(R + 'ci-person?who=' + p.login)).json()).perms;
    r = await request.post(R + 'ci-person', { data: { who: p.login, perms: { job: false } } });
    expect(r.ok()).toBe(true);
    expect(await perms()).toEqual({ job: 0 });
    r = await request.post(R + 'ci-person', { data: { who: p.login, perms: {} } });
    expect(r.ok()).toBe(true);
    expect(await perms(), 'no cic_perm_over kept, not an empty one').toBeNull();
    await page.reload();
    await expect(page.locator('.ac-tabs a[href="#jobs"]')).toHaveCount(1);
  });

  /** Walk an account's tour from the account menu's start, checking each stop's place, number and words; the addresses
   *  the page went through on the way (hash changes too). Ends the tour with Finish. */
  async function walkAll(page, walk) {
    const N = walk.length, seen = [];
    page.on('framenavigated', (f) => { if (f === page.mainFrame()) seen.push(f.url()); });
    await page.goto('/account/?tour=menu');
    for (let i = 0; i < N; i++) {
      const [id, h, t, url] = walk[i], n = i + 1, at = 'stop ' + n + ' (' + id + ')';
      if (i > 0) await btn(page, 'Next').click();
      await expect(page, at).toHaveURL(url);
      await expect(page.locator('#ci-tour-n'), at).toHaveText('Stop ' + n + ' of ' + N);
      await expect(page.locator('#ci-tour-h'), at).toHaveText(h);
      await expect(page.locator('#ci-tour-t'), at).toHaveText(t);
      await expect(page.locator('#ci-tour'), at).not.toHaveClass(/is-moving/);
    }
    await expect(btn(page, 'Next')).toHaveCount(0);
    await btn(page, 'Finish').click();
    await expect(page).toHaveURL(/\/account\/#overview$/);
    return seen;
  }

  test('an employer partner who may not post jobs has no Post a job stop: one stop fewer, and no stop opens the Jobs tab', async ({ page, request }) => {
    const errs = watchErrors(page);
    await page.setViewportSize({ width: 1280, height: 900 });
    const full = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'employer' } })).json();
    const p = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'employer', perms: { job: false } } })).json();
    await signInAs(page, full);
    await page.goto('/account/');
    const fullStops = await page.evaluate(() => window.CI.tour.stops);
    expect(fullStops).toContain('post');

    await signInAs(page, p);
    await page.goto('/account/');
    await expect(page.locator('.ac-tabs a[href="#org"]')).toHaveCount(1); // the page drew its tabs
    await expect(page.locator('.ac-tabs a[href="#jobs"]')).toHaveCount(0);
    const stops = await page.evaluate(() => window.CI.tour.stops);
    expect(stops).toEqual(fullStops.filter((id) => id !== 'post'));
    const walk = WALKS.employer.filter((w) => stops.includes(w[0]));
    expect(walk).toHaveLength(fullStops.length - 1);
    const seen = await walkAll(page, walk);
    expect(seen.length, 'the walk was watched').toBeGreaterThan(walk.length - 2);
    expect(seen.filter((u) => /\/account\/#jobs$/.test(u)), 'no stop opens the Jobs tab').toEqual([]);
    expect(errs).toEqual([]);
  });

  test('an employer partner has the Expo stop only while a published Expo is coming up and taking Table registrations, and it opens the Expo page', async ({ page, request }) => {
    const errs = watchErrors(page);
    await page.setViewportSize({ width: 1280, height: 900 });
    const ids = WALKS.employer.map((w) => w[0]);
    const p = await (await request.post(R + 'ci-person', { data: { who: 'new', as: 'employer' } })).json();
    const stopsNow = async () => { await page.goto('/account/'); return page.evaluate(() => window.CI.tour.stops); };
    let seed = await (await request.post(R + 'expo-seed')).json(); // deletes every earlier Expo
    try {
      // the only Expo is a draft: no current published Expo
      let r = await request.post(R + 'expo-status?id=' + seed.id + '&status=draft');
      expect((await r.json()).status).toBe('draft');
      await signInAs(page, p);
      expect(await stopsNow()).toEqual(ids.filter((id) => id !== 'expo'));

      // a published Expo 40 days out, its page published, Table registration open until 21 days before it
      seed = await (await request.post(R + 'expo-seed')).json();
      expect(await stopsNow()).toEqual(ids);
      await page.goto('/account/?tour=menu');
      for (let n = 2; n <= 6; n++) {
        await btn(page, 'Next').click();
        await expect(page.locator('#ci-tour-n')).toHaveText('Stop ' + n + ' of 7');
      }
      const [, h, t, url, sel] = WALKS.employer[5];
      await expect(page).toHaveURL(url);
      await expect(page.locator('#ci-tour-h')).toHaveText(h);
      await expect(page.locator('#ci-tour-t')).toHaveText(t);
      await expect(page.locator('#ci-tour-h')).toBeFocused();
      await expect(page.locator('#ci-tour')).not.toHaveClass(/is-moving/);
      if ((await page.locator(sel).count()) === 0) { // Table registration isn't drawn for this partner: the fallback
        await expect(page.locator('#ci-tour')).toHaveClass(/is-fallback/);
        await expect(page.locator('.ci-tour-on')).toHaveCount(0);
      } else {
        await expect(page.locator(sel).first()).toHaveClass(/(^|\s)ci-tour-on(\s|$)/);
        await expect(page.locator('.ci-tour-on')).toHaveCount(1);
        await expect(page.locator('#ci-tour')).not.toHaveClass(/is-fallback/);
      }
      test.info().annotations.push({ type: 'expo stop', description: (await page.locator(sel).count()) ? 'target highlighted' : 'fallback' });
      await btn(page, 'Next').click();
      await expect(page).toHaveURL(/\/account\/#advising$/);
      await expect(page.locator('#ci-tour-n')).toHaveText('Stop 7 of 7');
      await page.locator('#ci-tour-h').focus();
      await page.keyboard.press('Escape');
      await expect(page.locator('#ci-tour')).toHaveCount(0);
    } finally {
      // leave no published Expo behind: back to a draft, which no page shows (the next expo-seed deletes it)
      await request.post(R + 'expo-status?id=' + seed.id + '&status=draft');
    }
    expect(await stopsNow()).toEqual(ids.filter((id) => id !== 'expo'));
    expect(errs).toEqual([]);
  });
});
