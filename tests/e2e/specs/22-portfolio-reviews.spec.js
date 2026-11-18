// Portfolio reviews: each Review Event (one date of a calendar event the Events settings send to the Reviews page)
// has its own page under Portfolio Reviews, and a public API that shows no people and no links.
// Serial (one file, later describes may rely on earlier ones): the whole file must pass on a fresh site.
const { test, expect } = require('@playwright/test');
const { login, runCron, watchErrors, waitForMail, mail, clearMail, linkIn } = require('../helpers');

test.describe.configure({ mode: 'serial' });

test.beforeAll(async ({ request }) => {
  // read the calendar now, then sync the Review Events from it (the site's WP-Cron is off in tests)
  await runCron(request, 'cic_ev_refresh');
  await runCron(request, 'cic_rev_hourly');
});

const LIST = '/events/portfolio-reviews/';
// links in the page itself (the menu also links to the Reviews page); a date's address starts with the year
const subLinks = (page) => page.locator('#view a[href*="/events/portfolio-reviews/20"]');

test.describe('Review Event pages', () => {
  test('the reviews page links each date to its own page', async ({ page }) => {
    await page.goto(LIST);
    await expect(subLinks(page).first()).toBeVisible();
    // one in-person date and two virtual ones
    expect(await subLinks(page).count()).toBeGreaterThanOrEqual(3);
  });

  test('a Review Event page shows its details, with no script errors', async ({ page }) => {
    const errs = watchErrors(page);
    await page.goto(LIST);
    const href = await subLinks(page).evaluateAll((as) => as.map((a) => a.getAttribute('href')).find((h) => /portfolio-review-night/.test(h)));
    expect(href).toBeTruthy();
    const res = await page.goto(href);
    expect(res.status()).toBe(200);
    await expect(page.locator('h1')).toContainText('Portfolio Review Night');
    await expect(page.locator('.rev-format')).toHaveText(/In person/);
    await expect(page.locator('.rev-open')).toBeVisible();
    expect(await res.text()).not.toContain('ci-snapshot');
    expect(errs).toEqual([]);
  });

  test('each date of a series has its own page', async ({ page }) => {
    await page.goto(LIST);
    const hrefs = await subLinks(page).evaluateAll((as) => [...new Set(as.map((a) => a.getAttribute('href')).filter((h) => /virtual-portfolio-reviews/.test(h)))]);
    expect(hrefs.length).toBe(2);
    for (const h of hrefs) {
      await page.goto(h);
      await expect(page.locator('.rev-format')).toHaveText(/On Zoom/);
    }
  });

  test('an unknown Review Event is a 404', async ({ page }) => {
    const res = await page.goto('/events/portfolio-reviews/2000-01-01-nothing/');
    expect(res.status()).toBe(404);
  });

  test('the public API hides people and links', async ({ page, request }) => {
    await expect.poll(async () => (await request.get('/wp-json/ci/v1/reviews/nope-nothing')).status()).toBe(404);
    const res = await request.get('/wp-json/ci/v1/reviews/' + (await firstSlug(page)));
    expect(res.status()).toBe(200);
    const body = await res.json();
    expect(body.title).toBe('Portfolio Review Night');
    expect(body.format).toBe('in-person');
    expect(Array.isArray(body.areas)).toBeTruthy();
    expect(body.reviewers).toBeUndefined();
    expect(body.zoom).toBeUndefined();
  });
});

/** The address of the Portfolio Review Night date, from its link on the Reviews page. */
async function firstSlug(page) {
  await page.goto(LIST);
  const href = await subLinks(page).evaluateAll((as) => as.map((a) => a.getAttribute('href')).find((h) => /portfolio-review-night/.test(h)));
  expect(href).toBeTruthy();
  return href.replace(/\/$/, '').split('/').pop();
}

test.describe('Event lists', () => {
  // A Review Event's button goes to its own page (spec 10b): never the generic event sign-up, which would book no Review Session.
  const asUser = async (browser, baseURL, name) => {
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    if (name) await login(page, name);
    return { ctx, page };
  };
  const nightRow = (page) => page.locator('#view article.ev', { hasText: 'Portfolio Review Night' });
  const nextBox = (page) => page.locator('#view .nextup', { hasText: /Portfolio Review Night|Virtual Portfolio Reviews/ });

  test('the events API gives a Review Event no generic sign-up', async ({ request }) => {
    const list = await (await request.get('/wp-json/ci/v1/events')).json();
    const rev = list.filter((e) => e.page === 'reviews');
    expect(rev.length).toBeGreaterThan(0);
    for (const e of rev) expect(e.signup, e.t).toBe(false);
    expect(list.some((e) => e.page !== 'reviews' && e.signup), 'other events keep their sign-up').toBeTruthy();
  });

  for (const [name, label] of [[null, 'Details'], ['student', 'Book a review'], ['reviewer', 'Volunteer to review']]) {
    test('the lists link a Review Event to its page: ' + (name || 'signed out') + ' sees "' + label + '"', async ({ browser, baseURL }) => {
      const u = await asUser(browser, baseURL, name);
      try {
        for (const path of ['/events/', LIST]) {
          await u.page.goto(path);
          const row = nightRow(u.page).first();
          await expect(row, path).toBeVisible();
          await expect(row.locator('[data-action=ev-signup]')).toHaveCount(0);
          await expect(row.locator('a', { hasText: label })).toHaveAttribute('href', /\/events\/portfolio-reviews\/20[\d-]+portfolio-review-night/);
          await expect(row).not.toContainText('Sign up');
        }
        await u.page.goto(LIST);
        await expect(nextBox(u.page).locator('[data-action=ev-signup]')).toHaveCount(0);
        await expect(nextBox(u.page).locator('a', { hasText: label }).first()).toHaveAttribute('href', /\/events\/portfolio-reviews\/20/);
      } finally {
        await u.ctx.close();
      }
    });
  }

  test('the generic sign-up refuses a Review Event, even from an old page', async ({ browser, baseURL, request }) => {
    const night = (await (await request.get('/wp-json/ci/v1/events')).json()).find((e) => e.page === 'reviews' && /Portfolio Review Night/.test(e.t));
    expect(night).toBeTruthy();
    const u = await asUser(browser, baseURL, 'student');
    try {
      const h = { 'X-WP-Nonce': await nonceOf(u.page) };
      const mine = async () => JSON.stringify((await (await u.page.request.get('/wp-json/ci/v1/me', { headers: h })).json()).signups || {});
      const before = await mine();
      const res = await u.page.request.post('/wp-json/ci/v1/signups', { headers: h, data: { key: night.id, ts: night.ts } });
      expect(res.ok(), 'no generic sign-up is made').toBeFalsy();
      expect(await mine()).toBe(before);
    } finally {
      await u.ctx.close();
    }
  });
});

test.describe('A Review Event page is laid out for who is looking', () => {
  const visit = async (browser, baseURL, request, name, page0) => {
    const ev = await nightEvent(page0, request);
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    if (name) await login(page, name);
    await page.goto(ev.url);
    await expect(page.locator('#view h1')).toContainText('Portfolio Review Night');
    return { ctx, page, ev };
  };

  test('a student sees booking first, worded for students, and nothing to volunteer for', async ({ browser, baseURL, request, page }) => {
    const u = await visit(browser, baseURL, request, 'student', page);
    try {
      await expect(u.page.locator('#view h2', { hasText: 'Book your review' })).toBeVisible();
      await expect(u.page.locator('#rev-box .rev-reviewers h3')).toContainText('best match first');
      // nothing offered yet is not "every time is taken"
      await expect(u.page.locator('#rev-box .rev-full')).toContainText('Reviewers haven’t offered times yet');
      await expect(u.page.locator('#rev-box')).not.toContainText('Every time is taken');
      await expect(u.page.locator('#rev-box .rev-wait')).toBeVisible();
      await expect(u.page.locator('.rev-volunteer, #rev-form, .rev-avail')).toHaveCount(0);
      await expect(u.page.locator('#view')).not.toContainText(/volunteer/i);
      await expect(u.page.locator('#view .rev-steps')).toContainText('Choose a reviewer and a time');
      await expect(u.page.locator('#view ol.rev-steps.is-style-steps > li:not(.ci-steps-line)')).toHaveCount(6); // the Big numbered steps style
      await expect(u.page.locator('#view .rev-steps')).not.toContainText(/tick the times/i);
      // booking comes before the description and the steps
      const order = await u.page.locator('#view h2').allInnerTexts();
      expect(order.findIndex((t) => /Book your review/.test(t))).toBeLessThan(order.findIndex((t) => /How it works/.test(t)));
    } finally {
      await u.ctx.close();
    }
  });

  test('a Reviewer sees the volunteer and Availability side, and no booking', async ({ browser, baseURL, request, page }) => {
    const u = await visit(browser, baseURL, request, 'reviewer', page);
    try {
      await expect(u.page.locator('.rev-volunteer')).toBeVisible();
      await expect(u.page.locator('#view')).not.toContainText('Book your review');
      await expect(u.page.locator('#rev-book, .rev-filter, .rev-time, .rev-wait')).toHaveCount(0);
      await expect(u.page.locator('#view .rev-steps')).toContainText(/times you can meet students/i);
      await expect(u.page.locator('#view .rev-steps')).not.toContainText('Choose a reviewer and a time');
    } finally {
      await u.ctx.close();
    }
  });

  test('a signed-out visitor is offered both ways in, side by side', async ({ browser, baseURL, request, page }) => {
    const u = await visit(browser, baseURL, request, null, page);
    try {
      const stu = u.page.locator('.rev-entry-students');
      const vol = u.page.locator('.rev-entry-reviewers');
      await expect(stu).toContainText('Students');
      await expect(stu.locator('a', { hasText: 'Sign in with NetID to book' })).toHaveAttribute('href', /sign-in.*to=/);
      await expect(vol).toContainText('Faculty, partners & alumni');
      await expect(vol.locator('.rev-volunteer')).toContainText('Volunteer to review');
      const [a, b] = await Promise.all([stu.boundingBox(), vol.boundingBox()]);
      expect(Math.abs(a.y - b.y), 'side by side').toBeLessThan(4);
      await expect(u.page.locator('#rev-book, .rev-filter, .rev-time')).toHaveCount(0);
      await vol.locator('.rev-volunteer').click();
      await expect(u.page.locator('#rev-form')).toBeVisible();
    } finally {
      await u.ctx.close();
    }
  });

  test('an account that is waiting for approval is told so', async ({ browser, baseURL, request, page }) => {
    const ev = await nightEvent(page, request);
    const ctx = await browser.newContext({ baseURL });
    const p = await ctx.newPage();
    try {
      await login(p, 'student');
      // the page as it is drawn for an account whose status is still pending
      await p.route('**' + ev.url, async (route) => {
        const res = await route.fetch();
        await route.fulfill({ response: res, body: (await res.text()).replace('"kind":"student","status":"approved"', '"kind":"student","status":"pending"') });
      });
      await p.goto(ev.url);
      await expect(p.locator('#rev-box')).toContainText('Your account is waiting for approval');
      await expect(p.locator('#rev-book, .rev-volunteer, .rev-filter, #rev-form')).toHaveCount(0);
      // a declined or suspended account is told something else
      await p.unroute('**' + ev.url);
      await p.route('**' + ev.url, async (route) => {
        const res = await route.fetch();
        await route.fulfill({ response: res, body: (await res.text()).replace('"kind":"student","status":"approved"', '"kind":"student","status":"suspended"') });
      });
      await p.goto(ev.url);
      await expect(p.locator('#rev-box')).toContainText('isn’t active for portfolio reviews');
      await expect(p.locator('#rev-box')).not.toContainText('waiting for approval');
    } finally {
      await ctx.close();
    }
  });
});

test.describe('Old generic sign-ups for Review Events', () => {
  test('a one-time cleanup removes them silently and leaves other events alone', async ({ request, browser, baseURL }) => {
    const list = await (await request.get('/wp-json/ci/v1/events')).json();
    const night = list.find((e) => e.page === 'reviews' && /Portfolio Review Night/.test(e.t));
    const other = list.find((e) => e.page !== 'reviews' && e.signup);
    expect(night && other).toBeTruthy();
    const seed = async (e) => expect((await request.post('/wp-json/ci-e2e/v1/signup-seed', { data: { login: 'student2', key: e.id, ts: e.ts, title: e.t } })).ok()).toBeTruthy();
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    try {
      await login(page, 'student2');
      const h = { 'X-WP-Nonce': await nonceOf(page) };
      const mine = async () => ((await (await page.request.get('/wp-json/ci/v1/me', { headers: h })).json()).signups || []).map((x) => x.key + ':' + x.ts);
      await seed(other);
      await seed(night);
      expect(await mine()).toEqual(expect.arrayContaining([night.id + ':' + night.ts, other.id + ':' + other.ts]));
      await clearMail(request);
      await runCron(request, 'cic_ev_refresh');
      await runCron(request, 'cic_rev_hourly');
      await runCron(request, 'cic_acct_mailq');
      const after = await mine();
      expect(after).not.toContain(night.id + ':' + night.ts);
      expect(after).toContain(other.id + ':' + other.ts);
      expect((await mail(request)).filter((x) => x.to.includes('student2@illinois.edu')), 'silent').toHaveLength(0);
    } finally {
      await page.request.post('/wp-json/ci/v1/signups', { headers: { 'X-WP-Nonce': await nonceOf(page) }, data: { key: other.id, ts: other.ts, cancel: true } });
      await ctx.close();
    }
  });
});

test.describe('Review Event pages on a converted Reviews page', () => {
  test('a Review Event shows alone, and a real child page is still served', async ({ page, request, browser, baseURL }) => {
    test.setTimeout(90000);
    await login(page, 'admin');
    await page.goto('/wp-admin/');
    const h = { 'X-WP-Nonce': (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
    const view = await (await request.get('/wp-json/ci-e2e/v1/page/reviews')).json();
    const id = view.id;
    const before = (await (await page.request.get('/wp-json/wp/v2/pages/' + id + '?context=edit', { headers: h })).json()).content.raw;
    const slug = await firstSlug(page);
    let child;
    try {
      // Convert pages: the Reviews page becomes ordinary blocks
      const content = (await (await request.get('/wp-json/ci-e2e/v1/convert/reviews')).json()).content;
      expect((await page.request.post('/wp-json/wp/v2/pages/' + id, { headers: h, data: { content } })).ok()).toBeTruthy();
      const ctx = await browser.newContext({ baseURL });
      const v = await ctx.newPage();
      await v.goto('/events/portfolio-reviews/' + slug + '/');
      await expect(v.locator('#view h1')).toHaveCount(1);
      await expect(v.locator('#view h1')).toContainText('Portfolio Review Night');
      await expect(v.locator('#view .ev-list')).toHaveCount(0);
      await expect(v.locator('.rev-format')).toHaveText(/In person/);
      // a real page under the Reviews page is not taken for a Review Event
      const r = await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Review FAQ', slug: 'faq', parent: id, status: 'publish', content: '<!-- wp:paragraph --><p>Real child page.</p><!-- /wp:paragraph -->' } });
      expect(r.status()).toBe(201);
      child = await r.json();
      const res = await v.goto('/events/portfolio-reviews/faq/');
      expect(res.status()).toBe(200);
      await expect(v.locator('body')).toContainText('Real child page.');
      await ctx.close();
    } finally {
      if (child) await page.request.delete('/wp-json/wp/v2/pages/' + child.id + '?force=true', { headers: h });
      await page.request.post('/wp-json/wp/v2/pages/' + id, { headers: h, data: { content: before } });
    }
  });
});

/** The Portfolio Review Night page's address, its public details, and the REST route for its Reviewers. */
async function nightEvent(page, request) {
  const slug = await firstSlug(page);
  const pub = await (await request.get('/wp-json/ci/v1/reviews/' + slug)).json();
  return { slug, id: pub.id, start: pub.start, end: pub.end, url: LIST + slug + '/', route: '/wp-json/ci/v1/reviews/' + pub.id + '/reviewers' };
}

test.describe('Reviewers', () => {
  test.beforeEach(async ({ request }) => { await request.delete('/wp-json/ci-e2e/v1/limits'); });

  test('an approved faculty member signs up in one click and is listed', async ({ page, request, browser, baseURL }) => {
    const ev = await nightEvent(page, request);
    await login(page, 'reviewer');
    await page.goto(ev.url);
    await page.locator('.rev-volunteer').click();
    // prefilled from the account; the email can't be changed
    await expect(page.locator('#rev-form [name=name]')).toHaveValue('Rae Viewer');
    await expect(page.locator('#rev-form [name=email]')).toHaveValue('reviewer@illinois.edu');
    await page.locator('#rev-form .chip', { hasText: 'UI/UX' }).click();
    await page.locator('#rev-form .chip', { hasText: 'Packaging' }).click();
    await page.locator('#rev-form [type=submit]').click();
    await expect(page.locator('.rev-mine')).toContainText("You're reviewing");
    await expect(page.locator('.rev-mine')).toContainText('UI/UX');
    // still there after a reload
    await page.reload();
    await expect(page.locator('.rev-mine')).toContainText("You're reviewing");
    // a student sees them listed, and the event's Expertise Areas now include theirs
    const ctx = await browser.newContext({ baseURL });
    const sp = await ctx.newPage();
    await login(sp, 'student');
    await sp.goto(ev.url);
    await expect(sp.locator('.rev-reviewers')).toContainText('Rae Viewer');
    await ctx.close();
    const pub = await (await request.get('/wp-json/ci/v1/reviews/' + ev.slug)).json();
    expect(pub.areas).toEqual(expect.arrayContaining(['UI/UX', 'Packaging']));
    expect(pub.reviewers).toBeUndefined();
    // the public route sends no people to a signed-out visitor
    expect(JSON.stringify(pub)).not.toContain('Rae');
  });

  test('a reviewer without an account waits for approval', async ({ page, request, browser, baseURL }) => {
    const ev = await nightEvent(page, request);
    const email = 'pat.' + Date.now() + '@example.com';
    await page.goto(ev.url);
    await expect(page.locator('.rev-reviewers')).toHaveCount(0); // signed out: no list of people
    await page.locator('.rev-volunteer').click();
    await expect(page.locator('#rev-form [name=public]')).toBeChecked(); // listed unless they opt out
    await expect(page.locator('#rev-form .rev-signin a')).toHaveAttribute('href', /sign-in.*to=/);
    await page.fill('#rev-form [name=name]', '<img src=x onerror=window.__x=1>Pat');
    await page.fill('#rev-form [name=email]', email);
    await page.locator('#rev-form .chip', { hasText: 'Branding' }).click();
    await page.locator('#rev-form [type=submit]').click();
    await expect(page.locator('.rev-thanks')).toContainText("Thanks: we'll email you");
    await expect(page.locator('.rev-thanks img')).toHaveCount(0);
    await expect(page.locator('.rev-thanks a', { hasText: 'Create an account' })).toHaveAttribute('href', /join|create/);
    expect(await page.evaluate(() => window.__x)).toBeUndefined();
    await runCron(request, 'cic_acct_mailq');
    const m = await waitForMail(request, (x) => x.to.includes(email) && /Portfolio review/i.test(x.subject));
    expect(m.subject).not.toMatch(/[\r\n]/);
    expect(m.message).not.toContain('<img');
    // not approved yet: a student doesn't see them
    const ctx = await browser.newContext({ baseURL });
    const sp = await ctx.newPage();
    await login(sp, 'student');
    await sp.goto(ev.url);
    await expect(sp.locator('.rev-reviewers')).toContainText('Rae Viewer');
    await expect(sp.locator('.rev-reviewers')).not.toContainText('Pat');
    expect(await sp.evaluate(() => window.__x)).toBeUndefined();
    await ctx.close();
  });

  test('line breaks in a name never reach the email headers', async ({ page, request }) => {
    const ev = await nightEvent(page, request);
    const email = 'crlf.' + Date.now() + '@example.com';
    const r = await request.post(ev.route, { data: { name: 'Jo\r\nBcc: evil@example.com', email, areas: ['Motion'], bio: 'Hi\r\nBcc: evil@example.com' } });
    expect(r.status()).toBe(201);
    await runCron(request, 'cic_acct_mailq');
    const all = await mail(request);
    expect(all.some((x) => x.to.includes(email))).toBeTruthy();
    expect(all.some((x) => /evil@example\.com/.test(x.to))).toBeFalsy();
    expect(all.find((x) => x.to.includes(email)).subject).not.toMatch(/[\r\n]/);
  });

  test("the same email can't sign up twice", async ({ page, request }) => {
    const ev = await nightEvent(page, request);
    const data = { name: 'Dee Dupe', email: 'dupe.' + Date.now() + '@example.com', areas: ['Packaging'] };
    expect((await request.post(ev.route, { data })).status()).toBe(201);
    const again = await request.post(ev.route, { data });
    expect(again.status()).toBe(400);
    expect((await again.json()).code).toBe('cic_rev_dupe');
    // the account's own email is the same one, too
    await login(page, 'reviewer');
    await page.goto(ev.url);
    await expect(page.locator('.rev-mine')).toContainText("You're reviewing");
  });

  test('a bad sign-up reports the fields, and the hidden trap field is ignored', async ({ page, request }) => {
    const ev = await nightEvent(page, request);
    const bad = await request.post(ev.route, { data: { name: '', email: 'nope', areas: [] } });
    expect(bad.status()).toBe(400);
    const j = await bad.json();
    expect(Object.keys(j.data.fields).sort()).toEqual(['areas', 'email', 'name']);
    // a robot fills the trap: it looks like it worked, and nothing is saved
    const email = 'bot.' + Date.now() + '@example.com';
    const bot = await request.post(ev.route, { data: { name: 'Bot', email, areas: ['Motion'], website: 'http://spam.example' } });
    expect(bot.status()).toBe(200);
    const again = await request.post(ev.route, { data: { name: 'Bot', email, areas: ['Motion'] } });
    expect(again.status()).toBe(201);
  });

  test('sign-up is closed in the last 24 hours', async ({ page, request }) => {
    const ev = await nightEvent(page, request);
    const shift = async (hours, start) => expect((await request.post('/wp-json/ci-e2e/v1/rev-shift/' + ev.id, { data: { hours, start } })).ok()).toBeTruthy();
    try {
      await shift(12);
      const r = await request.post(ev.route, { data: { name: 'Late Lou', email: 'late.' + Date.now() + '@example.com', areas: ['Motion'] } });
      expect(r.status()).toBe(400);
      expect((await r.json()).code).toBe('cic_rev_closed');
      await page.goto(ev.url);
      await expect(page.locator('.rev-volunteer')).toHaveCount(0);
    } finally {
      await shift(0, ev.start); // exactly where it was: the calendar still shows this time, so the event isn't flagged as moved
    }
  });

  test('a reviewer ticks the times they offer', async ({ page, browser, baseURL, request }) => {
    const ev = await nightEvent(page, request);
    await login(page, 'reviewer');
    await page.goto(ev.url);
    const boxes = page.locator('.rev-slots input[type=checkbox]');
    await expect(boxes).toHaveCount(6); // 2 hours in 20-minute Slots
    await expect(page.locator('.rev-slots label').first()).toContainText(/^\s*5:00 pm/); // the site's time (Chicago), not the browser's
    for (let i = 0; i < 3; i++) await boxes.nth(i).check();
    await page.locator('.rev-save').click();
    await expect(page.locator('.rev-saved')).toBeVisible();
    await page.reload();
    await expect(page.locator('.rev-slots input:checked')).toHaveCount(3);
    await expect(page.locator('.rev-mine')).toContainText('3 times');
    // a student sees how many times are open
    const ctx = await browser.newContext({ baseURL });
    const sp = await ctx.newPage();
    await login(sp, 'student');
    await sp.goto(ev.url);
    await expect(sp.locator('.rev-card', { hasText: 'Rae Viewer' })).toContainText('3 times open');
    await ctx.close();
  });

  test('only the owner can change a sign-up', async ({ page, request }) => {
    const ev = await nightEvent(page, request);
    const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=reviewer@illinois.edu&event=' + ev.id)).json()).id;
    expect(rid).toBeGreaterThan(0);
    const url = '/wp-json/ci/v1/reviews/reviewer/' + rid;
    // anonymous, with no token or a wrong one
    expect([401, 403]).toContain((await request.patch(url, { data: { slots: [] } })).status());
    expect([401, 403]).toContain((await request.patch(url, { data: { slots: [], token: 'nope' } })).status());
    expect([401, 403]).toContain((await request.post(url + '/copy', { data: {} })).status());
    // another account
    await login(page, 'student');
    const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
    expect((await page.request.patch(url, { headers: { 'X-WP-Nonce': nonce }, data: { slots: [] } })).status()).toBe(403);
  });

  test('copy to the other dates in the series', async ({ page, browser, baseURL }) => {
    await login(page, 'reviewer');
    await page.goto(LIST);
    const hrefs = await subLinks(page).evaluateAll((as) => [...new Set(as.map((a) => a.getAttribute('href')).filter((h) => /virtual-portfolio-reviews/.test(h)))]);
    expect(hrefs.length).toBe(2);
    await page.goto(hrefs[0]);
    await page.locator('.rev-volunteer').click();
    await page.locator('#rev-form .chip', { hasText: 'Motion' }).click();
    await page.locator('#rev-form [type=submit]').click();
    await expect(page.locator('.rev-mine')).toContainText("You're reviewing");
    const boxes = page.locator('.rev-slots input[type=checkbox]');
    await boxes.nth(0).check();
    await boxes.nth(1).check();
    await page.locator('.rev-copy').click();
    await expect(page.locator('.rev-saved')).toBeVisible();
    await page.goto(hrefs[1]);
    await expect(page.locator('.rev-mine')).toContainText('2 times');
    await expect(page.locator('.rev-slots input:checked')).toHaveCount(2);
    // the first date is unchanged, and copying again adds nothing
    await page.goto(hrefs[0]);
    await expect(page.locator('.rev-slots input:checked')).toHaveCount(2);
  });

  test('a reviewer without an account manages their sign-up from the email link', async ({ page, request }) => {
    const ev = await nightEvent(page, request);
    const email = 'link.' + Date.now() + '@example.com';
    expect((await request.post(ev.route, { data: { name: 'Lin Link', email, areas: ['Branding'] } })).status()).toBe(201);
    const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=' + encodeURIComponent(email) + '&event=' + ev.id)).json()).id;
    expect(rid).toBeGreaterThan(0);
    // waiting for staff: no manage link was sent yet
    expect((await request.post('/wp-json/ci-e2e/v1/rev-approve/' + rid)).ok()).toBeTruthy();
    await runCron(request, 'cic_acct_mailq');
    const m = await waitForMail(request, (x) => x.to.includes(email) && /you.re reviewing/i.test(x.subject));
    const link = linkIn(m, /\?r=\d+&t=/);
    await page.goto(link);
    await expect(page.locator('.rev-mine')).toContainText("You're reviewing");
    const boxes = page.locator('.rev-slots input[type=checkbox]');
    await expect(boxes).toHaveCount(6);
    await boxes.nth(2).check();
    await boxes.nth(3).check();
    await page.locator('.rev-save').click();
    await expect(page.locator('.rev-saved')).toBeVisible();
    await page.reload();
    await expect(page.locator('.rev-slots input:checked')).toHaveCount(2);
    // a wrong token is refused and shows nothing of theirs
    await page.goto(link.replace(/t=[0-9a-f]+/, 't=' + 'a'.repeat(64)));
    await expect(page.locator('#rev-box')).toContainText("This link doesn't work");
    await expect(page.locator('.rev-slots')).toHaveCount(0);
    await expect(page.locator('body')).not.toContainText('Lin Link');
    // the page itself (and so its cache) holds no token
    const html = await (await request.get(ev.url)).text();
    expect(html).not.toContain(link.match(/t=([0-9a-f]+)/)[1]);
  });

  test('a reviewer\'s account lists their sign-ups on a Portfolio reviews tab', async ({ page, request }) => {
    const ev = await nightEvent(page, request);
    await login(page, 'reviewer');
    await page.goto('/account/');
    await page.locator('.ac-tabs a', { hasText: 'Portfolio reviews' }).click();
    await expect(page.locator('#ac-body')).toContainText('Portfolio Review Night');
    await expect(page.locator('#ac-body')).toContainText('3 times offered');
    await expect(page.locator('#ac-body a', { hasText: 'Choose times' }).first()).toHaveAttribute('href', new RegExp(ev.slug));
    // a student has no such tab
    await login(page, 'student');
    await page.goto('/account/');
    await expect(page.locator('.ac-tabs a', { hasText: 'Portfolio reviews' })).toHaveCount(0);
  });

  test('a sign-up made without an account is linked to the account with the same verified email', async ({ page, request }) => {
    const ev = await nightEvent(page, request);
    const email = 'student@illinois.edu';
    expect((await request.post(ev.route, { data: { name: 'Ada S', email, areas: ['Motion'] } })).status()).toBe(201);
    const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=' + email + '&event=' + ev.id)).json()).id;
    expect(rid).toBeGreaterThan(0);
    const url = '/wp-json/ci/v1/reviews/reviewer/' + rid;
    expect([401, 403]).toContain((await request.patch(url, { data: { slots: [] } })).status()); // not yet theirs
    await login(page, 'student');
    const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
    // signed in with that email: the event page gives them the times to choose, and they may change them
    const pub = await (await page.request.get('/wp-json/ci/v1/reviews/' + ev.slug, { headers: { 'X-WP-Nonce': nonce } })).json();
    expect(pub.mine.grid).toHaveLength(6);
    const first = pub.mine.grid[0].ts;
    const r = await page.request.patch(url, { headers: { 'X-WP-Nonce': nonce }, data: { slots: [first] } });
    expect(r.status()).toBe(200);
    expect((await r.json()).mine.slots).toEqual([first]);
  });
});

// ---- Booking: students book, edit and cancel; the booked Reviewer gets the portfolio ----

const PDF = Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n');
const REST = '/wp-json/ci/v1/';
const nonceOf = async (page) => (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
const uploadPortfolio = async (page, h) => expect((await page.request.post(REST + 'me/file', { headers: h, multipart: { slot: 'portfolio', file: { name: 'portfolio.pdf', mimeType: 'application/pdf', buffer: PDF } } })).status()).toBe(200);
const share = (over) => Object.assign({ areas: ['Packaging'], note: 'Packaging case study', url: '', pdf: true }, over || {});

test.describe('Booking', () => {
  test.describe.configure({ mode: 'serial' });
  test.beforeEach(async ({ request }) => { await request.delete('/wp-json/ci-e2e/v1/limits'); });
  let ev, rae, slots, mine, winner, loser;

  /** A student in a context of their own, with the REST nonce. */
  async function who(browser, baseURL, name) {
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    await login(page, name);
    return { ctx, page, h: { 'X-WP-Nonce': await nonceOf(page) } };
  }
  const book = (u, body) => u.page.request.post(REST + 'reviews/' + ev.id + '/book', { headers: u.h, data: body });

  test('a student filters by area, sees the best match first and books', async ({ page, request }) => {
    ev = await nightEvent(page, request);
    rae = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=reviewer@illinois.edu&event=' + ev.id)).json()).id;
    await login(page, 'student');
    await uploadPortfolio(page, { 'X-WP-Nonce': await nonceOf(page) });
    await page.goto(ev.url);
    await page.locator('.rev-filter .chip', { hasText: 'Packaging' }).click();
    await expect(page.locator('.rev-reviewer').first()).toContainText('Rae Viewer');
    const first = page.locator('.rev-reviewer').first().locator('.rev-time').first();
    const label = (await first.innerText()).trim();
    await first.click();
    await page.fill('#rev-book [name=note]', 'Packaging case study');
    await page.getByLabel('Use my portfolio PDF').check();
    await page.locator('#rev-book .rev-book').click();
    await expect(page.locator('.rev-mine', { hasText: 'Your review' })).toContainText(label);
    await page.goto('/account/#reviews');
    await expect(page.locator('#ac-body')).toContainText('Rae Viewer');
    await expect(page.locator('#ac-body')).toContainText(label);
    await expect(page.locator('#ac-body')).toContainText('Portfolio Review Night');
    const data = await (await page.request.get(REST + 'reviews/' + ev.slug, { headers: { 'X-WP-Nonce': await nonceOf(page) } })).json();
    mine = data.sessions[0];
    slots = data.reviewers.find((r) => r.name === 'Rae Viewer');
    expect(mine.id).toBeGreaterThan(0);
  });

  test("a booked time can't be unticked", async ({ page }) => {
    await login(page, 'reviewer');
    await page.goto(ev.url);
    await page.locator('.rev-slots input:checked').first().uncheck();
    await page.locator('.rev-save').click();
    await expect(page.locator('.rev-err')).toContainText('already booked');
  });

  test('booking needs a portfolio and a note', async ({ page }) => {
    await login(page, 'student');
    const h = { 'X-WP-Nonce': await nonceOf(page) };
    const open = (await (await page.request.get(REST + 'reviews/' + ev.slug, { headers: h })).json()).reviewers.find((r) => r.name === 'Rae Viewer').times;
    const r = await page.request.post(REST + 'reviews/' + ev.id + '/book', { headers: h, data: share({ reviewer: rae, slot: open[0].ts, note: '' }) });
    expect(r.status()).toBe(400);
    expect((await r.json()).data.fields.note).toBeTruthy();
    const r2 = await page.request.post(REST + 'reviews/' + ev.id + '/book', { headers: h, data: share({ reviewer: rae, slot: open[0].ts, pdf: false, url: '' }) });
    expect(r2.status()).toBe(400);
    expect((await r2.json()).data.fields.portfolio).toBeTruthy();
    const r3 = await page.request.post(REST + 'reviews/' + ev.id + '/book', { headers: h, data: share({ reviewer: rae, slot: open[0].ts, url: 'javascript:alert(1)', pdf: false }) });
    expect(r3.status()).toBe(400);
    expect((await r3.json()).data.fields.url).toBeTruthy();
  });

  test('one review per student by default', async ({ page }) => {
    await login(page, 'student');
    const h = { 'X-WP-Nonce': await nonceOf(page) };
    const open = (await (await page.request.get(REST + 'reviews/' + ev.slug, { headers: h })).json()).reviewers.find((r) => r.name === 'Rae Viewer').times;
    const r = await page.request.post(REST + 'reviews/' + ev.id + '/book', { headers: h, data: share({ reviewer: rae, slot: open[open.length - 1].ts }) });
    expect(r.status()).toBe(400);
    expect((await r.json()).message).toMatch(/one review/);
  });

  test("a booking needs a signed-in, approved student, and the nonce", async ({ page, request }) => {
    const body = share({ reviewer: rae, slot: 1 });
    expect([401, 403]).toContain((await request.post(REST + 'reviews/' + ev.id + '/book', { data: body })).status());
    await login(page, 'reviewer');
    const h = { 'X-WP-Nonce': await nonceOf(page) };
    expect([401, 403]).toContain((await page.request.post(REST + 'reviews/' + ev.id + '/book', { headers: h, data: body })).status()); // a faculty account isn't a student
    await login(page, 'student');
    expect([401, 403]).toContain((await page.request.post(REST + 'reviews/' + ev.id + '/book', { data: body })).status()); // no nonce
  });

  test("two students can't take the same time", async ({ browser, baseURL }) => {
    const a = await who(browser, baseURL, 'student2');
    const b = await who(browser, baseURL, 'student3');
    try {
      const open = (await (await a.page.request.get(REST + 'reviews/' + ev.slug, { headers: a.h })).json()).reviewers.find((r) => r.name === 'Rae Viewer').times;
      const slot = open[open.length - 1].ts; // not the one the first student holds
      const body = share({ reviewer: rae, slot, pdf: false, url: 'https://example.com/portfolio' });
      const res = await Promise.all([book(a, body), book(b, body)]);
      const codes = res.map((r) => r.status()).sort();
      expect(codes).toEqual([200, 400]);
      const lost = res.find((r) => r.status() === 400);
      expect((await lost.json()).message).toBe('That time was just taken. Pick another.');
      const won = res.indexOf(res.find((r) => r.status() === 200));
      winner = [a, b][won];
      loser = [a, b][1 - won];
      winner.sid = (await res[won].json()).id;
      expect(winner.sid).toBeGreaterThan(0);
      // the loser holds nothing, and the same time isn't open any more
      const after = (await (await loser.page.request.get(REST + 'reviews/' + ev.slug, { headers: loser.h })).json());
      expect(after.sessions).toHaveLength(0);
      expect(after.reviewers.find((r) => r.name === 'Rae Viewer').times.map((t) => t.ts)).not.toContain(slot);
    } catch (e) {
      await a.ctx.close();
      await b.ctx.close();
      throw e;
    }
  });

  test("a student can't see, edit or cancel another student's session", async () => {
    for (const [m, extra] of [['PATCH', { note: 'hijack' }], ['DELETE', {}]]) {
      const r = await loser.page.request.fetch(REST + 'reviews/session/' + winner.sid, { method: m, headers: loser.h, data: extra });
      expect([403, 404], m).toContain(r.status());
    }
    const r = await loser.page.request.fetch(REST + 'reviews/session/' + mine.id, { method: 'DELETE', headers: loser.h });
    expect([403, 404]).toContain(r.status());
  });

  test('a student edits what they share, until the time starts', async ({ page }) => {
    await login(page, 'student');
    const h = { 'X-WP-Nonce': await nonceOf(page) };
    const bad = await page.request.patch(REST + 'reviews/session/' + mine.id, { headers: h, data: { note: '' , url: '', pdf: true, areas: ['Packaging'] } });
    expect(bad.status()).toBe(400);
    const ok = await page.request.patch(REST + 'reviews/session/' + mine.id, { headers: h, data: { note: 'Packaging, <b>please</b> be kind', url: 'https://example.com/me', pdf: true, areas: ['Packaging', 'Branding', 'Nonsense'] } });
    expect(ok.status(), JSON.stringify(await ok.json())).toBe(200);
    await page.goto('/account/#reviews');
    await page.reload(); // signing in may have landed on the account page already: a hash change alone wouldn't reload what it shows
    await page.locator('.rev-edit').first().click();
    await expect(page.locator('#rev-edit-f [name=note]')).toHaveValue('Packaging, please be kind');
    await page.fill('#rev-edit-f [name=note]', 'Packaging case study');
    await page.locator('#rev-edit-f [type=submit]').click();
    await expect(page.locator('#ac-body')).toContainText('Packaging case study');
  });

  test("the reviewer can open the student's portfolio; another reviewer can't", async ({ page, request, browser, baseURL }) => {
    await login(page, 'reviewer');
    const h = { 'X-WP-Nonce': await nonceOf(page) };
    // the student information terms come first (the same ones the student directory asks for)
    expect((await page.request.post(REST + 'directory/terms', { headers: h, data: { agree: true } })).status()).toBe(200);
    await page.goto('/account/#reviews');
    await page.reload();
    await expect(page.locator('#ac-body')).toContainText('Ada Student');
    await expect(page.locator('#ac-body')).toContainText('Packaging case study');
    const href = await page.locator('#ac-body a.rev-portfolio').first().getAttribute('href');
    const pdf = await page.request.get(href);
    expect(pdf.status()).toBe(200);
    expect(pdf.headers()['content-type']).toContain('application/pdf');
    const can = async (viewer, owner) => (await (await request.get('/wp-json/ci-e2e/v1/can-view?viewer=' + viewer + '&owner=' + owner + '&slot=portfolio')).json()).can;
    expect(await can('reviewer', 'student')).toBe(true);
    expect(await can('faculty2', 'student')).toBe(false); // faculty, but not booked with this student
    expect(await can('reviewer', 'student2')).toBe(false); // a student they have no session with
    expect(await can('reviewer', 'student3')).toBe(false);
    expect(await can('reviewer', 'student')).toBe(true);
    // and not the resume
    expect((await (await request.get('/wp-json/ci-e2e/v1/can-view?viewer=reviewer&owner=student&slot=resume')).json()).can).toBe(false);
    // another faculty member who opens the same link is refused
    const other = await who(browser, baseURL, 'faculty2');
    expect((await other.page.request.get(href)).status()).toBe(403);
    await other.ctx.close();
  });

  test('a reviewer without an account opens the portfolio and cancels with their link', async ({ request, page }) => {
    const email = 'ned.' + Date.now() + '@example.com';
    expect((await request.post(ev.route, { data: { name: 'Ned Nolink', email, areas: ['Motion'] } })).status()).toBe(201);
    const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=' + encodeURIComponent(email) + '&event=' + ev.id)).json()).id;
    expect((await request.post('/wp-json/ci-e2e/v1/rev-approve/' + rid)).ok()).toBeTruthy();
    await runCron(request, 'cic_acct_mailq');
    const m = await waitForMail(request, (x) => x.to.includes(email) && /you.re reviewing/i.test(x.subject));
    const tok = linkIn(m, /\?r=\d+&t=/).match(/t=([0-9a-f]+)/)[1];
    const grid = (await (await request.get(REST + 'reviews/reviewer/' + rid + '?t=' + tok)).json()).mine.grid;
    const slot = grid[5].ts;
    expect((await request.patch(REST + 'reviews/reviewer/' + rid, { data: { slots: [slot], token: tok } })).status()).toBe(200);
    await uploadPortfolio(loser.page, loser.h);
    const r = await book(loser, share({ reviewer: rid, slot, areas: ['Motion'], note: 'Motion reel', url: '' }));
    expect(r.status(), JSON.stringify(await r.json())).toBe(200);
    const sid = (await r.json()).id;
    const p = REST + 'reviews/session/' + sid + '/portfolio';
    // before agreeing to the student information terms: no names, notes or portfolio, and the route refuses
    const before = (await (await request.get(REST + 'reviews/reviewer/' + rid + '?t=' + tok)).json()).mine;
    expect(before.sessions).toEqual([]);
    expect(before.terms.agreed).toBe(false);
    expect(before.terms.html).toContain('student information');
    expect(JSON.stringify(before)).not.toContain('Motion reel');
    expect([401, 403]).toContain((await request.get(p + '?token=' + tok, { maxRedirects: 0 })).status());
    expect((await request.post(REST + 'reviews/reviewer/' + rid + '/terms', { data: { token: tok } })).status()).toBe(400); // must tick
    expect([401, 403]).toContain((await request.post(REST + 'reviews/reviewer/' + rid + '/terms', { data: { agree: true, token: 'c'.repeat(64) } })).status());
    // an Administrator's session isn't the Reviewer's agreement: only the private link counts
    await login(page, 'admin');
    expect((await page.request.post(REST + 'reviews/reviewer/' + rid + '/terms', { headers: { 'X-WP-Nonce': await nonceOf(page) }, data: { agree: true } })).status()).toBe(403);
    const agreed = await request.post(REST + 'reviews/reviewer/' + rid + '/terms', { data: { agree: true, token: tok } });
    expect(agreed.status()).toBe(200);
    const after = (await agreed.json()).mine;
    expect(after.terms.agreed).toBe(true);
    expect(after.sessions).toHaveLength(1);
    expect(after.sessions[0].note).toBe('Motion reel');
    expect([401, 403]).toContain((await request.get(p, { maxRedirects: 0 })).status());
    expect([401, 403]).toContain((await request.get(p + '?token=' + 'a'.repeat(64), { maxRedirects: 0 })).status());
    expect([401, 403, 404]).toContain((await loser.page.request.get(p, { maxRedirects: 0 })).status()); // the student can't use it either
    const go = await request.get(p + '?token=' + tok, { maxRedirects: 0 });
    expect(go.status()).toBe(302);
    expect(go.headers()['location']).toContain('cic_file=');
    const pdf = await request.get(go.headers()['location']);
    expect(pdf.status()).toBe(200);
    expect(pdf.headers()['content-type']).toContain('application/pdf');
    // the link works only for this student's file: a plain signed link (no session) still sends a signed-out visitor to sign in
    const plain = go.headers()['location'].replace(/[&?]rs=\d+/, '').replace(/[&?]rv=[0-9a-f]+/, '');
    expect((await request.get(plain, { maxRedirects: 0 })).status()).toBe(302);
    // a Reviewer staff decline loses the portfolio at once, link or not
    expect((await request.post('/wp-json/ci-e2e/v1/rev-status/' + rid + '?status=declined')).ok()).toBeTruthy();
    expect([401, 403]).toContain((await request.get(p + '?token=' + tok, { maxRedirects: 0 })).status());
    expect((await request.get(go.headers()['location'], { maxRedirects: 0 })).status()).toBe(302); // the earlier signed link goes to sign-in too
    expect(JSON.stringify((await (await request.get(REST + 'reviews/reviewer/' + rid + '?t=' + tok)).json()).mine.sessions.map((x) => x.portfolio))).not.toContain('cic_file');
    expect((await request.post('/wp-json/ci-e2e/v1/rev-status/' + rid + '?status=approved')).ok()).toBeTruthy();
    // the Reviewer cancels with the token; a wrong token can't
    expect([401, 403]).toContain((await request.delete(REST + 'reviews/session/' + sid, { data: { token: 'b'.repeat(64) } })).status());
    expect((await request.delete(REST + 'reviews/session/' + sid, { data: { token: tok } })).status()).toBe(200);
    expect([401, 403, 404, 400]).toContain((await request.get(p + '?token=' + tok, { maxRedirects: 0 })).status()); // a cancelled session shares nothing
    expect((await request.delete(REST + 'reviews/session/' + sid, { data: { token: tok } })).status()).toBeGreaterThanOrEqual(400); // and can't be cancelled twice
  });

  test('the student cancels and the time reopens', async ({ page }) => {
    await login(page, 'student');
    const h = { 'X-WP-Nonce': await nonceOf(page) };
    // Rae's open times, from the same list the page draws (a student who has booked sees their booking instead of the list)
    const countOf = async () => (await (await page.request.get(REST + 'reviews/' + ev.slug, { headers: h })).json()).reviewers.find((r) => r.name === 'Rae Viewer').open;
    // the second student cancels theirs first, so Rae is back to the student's one booking
    expect((await winner.page.request.delete(REST + 'reviews/session/' + winner.sid, { headers: winner.h })).status()).toBe(200);
    const before = await countOf();
    expect(before).toBe(2);
    // booked: the page is their booking, not the list of times
    await page.goto(ev.url);
    await expect(page.locator('.rev-mine', { hasText: 'Your review' })).toBeVisible();
    await expect(page.locator('.rev-reviewer, #rev-book')).toHaveCount(0);
    page.on('dialog', (d) => d.accept());
    await page.goto('/account/#reviews');
    await page.reload();
    await page.locator('.rev-cancel').first().click();
    await expect(page.locator('#ac-body')).not.toContainText('Packaging case study');
    expect(await countOf()).toBe(3); // the same number as before anything was booked
    await page.goto(ev.url);
    await expect(page.locator('.rev-card', { hasText: 'Rae Viewer' })).toContainText(/3 times open/); // the list is back
    // booking again works, and a student's own cancel after booking closes isn't allowed (see the window test)
    await winner.ctx.close();
    await loser.ctx.close();
  });

  test('a student with no portfolio PDF books with just a link', async ({ browser, baseURL }) => {
    const u = await who(browser, baseURL, 'student3');
    const cancel = async () => {
      const mine = (await (await u.page.request.get(REST + 'reviews/' + ev.slug, { headers: u.h })).json()).sessions || [];
      for (const x of mine) if (x.status !== 'cancelled') expect((await u.page.request.delete(REST + 'reviews/session/' + x.id, { headers: u.h })).status()).toBe(200);
    };
    try {
      expect((await u.page.request.post(REST + 'me/file/remove', { headers: u.h, data: { slot: 'portfolio' } })).ok()).toBeTruthy();
      await u.page.goto(ev.url);
      await u.page.locator('.rev-reviewer').first().locator('.rev-time').first().click();
      await expect(u.page.locator('#rev-book')).toBeVisible();
      await expect(u.page.getByLabel('Use my portfolio PDF')).toHaveCount(0); // none to use
      await u.page.fill('#rev-book [name=note]', 'Link only');
      await u.page.fill('#rev-book [name=url]', 'https://example.com/my-work');
      await u.page.locator('#rev-book .rev-book').click();
      await expect(u.page.locator('.rev-mine', { hasText: 'Your review' })).toBeVisible();
      await expect(u.page.locator('#rev-book')).toHaveCount(0);
      await cancel();
      // the server doesn't depend on the page: asking for a PDF that isn't there, with a link, books with the link
      const open = (await (await u.page.request.get(REST + 'reviews/' + ev.slug, { headers: u.h })).json()).reviewers.find((r) => r.name === 'Rae Viewer').times;
      const ok = await u.page.request.post(REST + 'reviews/' + ev.id + '/book', { headers: u.h, data: share({ reviewer: rae, slot: open[0].ts, pdf: true, url: 'https://example.com/my-work' }) });
      expect(ok.status(), JSON.stringify(await ok.json())).toBe(200);
      expect((await ok.json()).sessions.find((x) => x.status !== 'cancelled').pdf).toBe(false);
      await cancel();
      // with neither a PDF nor a link there is still nothing to share
      const none = await u.page.request.post(REST + 'reviews/' + ev.id + '/book', { headers: u.h, data: share({ reviewer: rae, slot: open[0].ts, pdf: true, url: '' }) });
      expect(none.status()).toBe(400);
      expect(Object.keys((await none.json()).data.fields).join()).toMatch(/pdf|portfolio/);
    } finally {
      await cancel();
      await u.ctx.close();
    }
  });

  test('a reviewer withdraws and their student can rebook', async ({ page, request, browser, baseURL }) => {
    const fac = await who(browser, baseURL, 'faculty2');
    const stu = await who(browser, baseURL, 'student');
    try {
      const su = await fac.page.request.post(ev.route, { headers: fac.h, data: { name: 'Fay Culty', areas: ['Packaging'] } });
      expect(su.status(), JSON.stringify(await su.json())).toBe(201);
      const fid = (await su.json()).mine.id;
      const slot = (await su.json()).mine.grid[4].ts;
      expect((await fac.page.request.patch(REST + 'reviews/reviewer/' + fid, { headers: fac.h, data: { slots: [slot] } })).status()).toBe(200);
      const made = await book(stu, share({ reviewer: fid, slot }));
      expect(made.status(), JSON.stringify(await made.json())).toBe(200); // the student's one review at this event
      const sid = (await made.json()).id;
      // only the Reviewer (or staff) can withdraw: not the student, not a signed-out visitor
      expect([401, 403]).toContain((await request.delete(REST + 'reviews/reviewer/' + fid)).status());
      expect([401, 403]).toContain((await stu.page.request.delete(REST + 'reviews/reviewer/' + fid, { headers: stu.h })).status());
      expect([401, 403]).toContain((await fac.page.request.delete(REST + 'reviews/reviewer/' + fid)).status()); // no nonce
      // the Reviewer withdraws on the event's page
      fac.page.on('dialog', (d) => d.accept());
      await fac.page.goto(ev.url);
      await fac.page.locator('.rev-withdraw').click();
      await expect(fac.page.locator('.rev-mine')).toContainText('withdrew');
      await expect(fac.page.locator('.rev-withdraw')).toHaveCount(0);
      // the student sees it, with a link to book another time
      await stu.page.goto('/account/#reviews');
      await stu.page.reload();
      await expect(stu.page.locator('#ac-body')).toContainText('Cancelled by the reviewer');
      const again = stu.page.locator('#ac-body a.rev-rebook', { hasText: 'Book another time' });
      expect(await again.getAttribute('href')).toContain(ev.url + '#book');
      await runCron(request, 'cic_acct_mailq');
      const m = await waitForMail(request, (x) => x.to.includes('student@illinois.edu') && /cancel/i.test(x.subject) && x.message.includes('Fay Culty'));
      expect(linkIn(m, /#book/)).toContain(ev.url);
      // staff are told once about the withdrawal (not once for each cancelled session)
      const told = (await mail(request)).filter((x) => /staff alert/i.test(x.subject) && x.message.includes('Fay Culty'));
      expect(told).toHaveLength(1);
      // the withdrawn Reviewer takes no more bookings, and shows no times
      const after = await book(stu, share({ reviewer: fid, slot }));
      expect(after.status()).toBe(400);
      const list = await (await stu.page.request.get(REST + 'reviews/' + ev.slug, { headers: stu.h })).json();
      expect(list.reviewers.map((r) => r.name)).not.toContain('Fay Culty');
      // that cancelled review doesn't count against the student's limit: they book another time at once
      const rae = list.reviewers.find((r) => r.name === 'Rae Viewer');
      const open = rae.times;
      expect(open.length).toBeGreaterThan(0);
      const rebook = await book(stu, share({ reviewer: rae.id, slot: open[0].ts }));
      expect(rebook.status(), JSON.stringify(await rebook.json())).toBe(200);
      expect((await stu.page.request.delete(REST + 'reviews/session/' + (await rebook.json()).id, { headers: stu.h })).status()).toBe(200);
      expect(sid).toBeGreaterThan(0);
    } finally {
      await fac.ctx.close();
      await stu.ctx.close();
    }
  });

  test('a full event offers the waitlist, and a freed time is announced', async ({ page, request, browser, baseURL }) => {
    // the first date of the virtual series: one Reviewer, one Slot, and student2 takes it
    await page.goto(LIST);
    const href = await subLinks(page).evaluateAll((as) => as.map((a) => a.getAttribute('href')).find((h) => /virtual-portfolio-reviews/.test(h)));
    expect(href).toBeTruthy();
    const slug = href.replace(/\/$/, '').split('/').pop();
    const pub = await (await request.get(REST + 'reviews/' + slug)).json();
    const vev = { slug, id: pub.id, url: LIST + slug + '/' };
    const rea = await who(browser, baseURL, 'reviewer');
    const s2 = await who(browser, baseURL, 'student2');
    const s3 = await who(browser, baseURL, 'student3');
    const stu = await who(browser, baseURL, 'student');
    const vbook = (u, body) => u.page.request.post(REST + 'reviews/' + vev.id + '/book', { headers: u.h, data: body });
    try {
      // Rae signed up to this date when times were copied to the series: keep just one of them
      const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=reviewer@illinois.edu&event=' + vev.id)).json()).id;
      expect(rid).toBeGreaterThan(0);
      const mineR = (await (await rea.page.request.get(REST + 'reviews/reviewer/' + rid, { headers: rea.h })).json()).mine;
      const slot = mineR.grid[0].ts;
      expect((await rea.page.request.patch(REST + 'reviews/reviewer/' + rid, { headers: rea.h, data: { slots: [slot] } })).status()).toBe(200);
      const b = await vbook(s2, share({ reviewer: mineR.id, slot, pdf: false, url: 'https://example.com/portfolio', areas: ['Motion'] }));
      expect(b.status(), JSON.stringify(await b.json())).toBe(200);
      const sid = (await b.json()).id;
      // not while a time is open, and only for students
      expect([401, 403]).toContain((await request.post(REST + 'reviews/' + vev.id + '/waitlist')).status());
      expect([401, 403]).toContain((await stu.page.request.post(REST + 'reviews/' + vev.id + '/waitlist')).status()); // no nonce
      expect([401, 403]).toContain((await rea.page.request.post(REST + 'reviews/' + vev.id + '/waitlist', { headers: rea.h })).status()); // faculty
      // full: the student is offered the waitlist and joins it
      await stu.page.goto(vev.url);
      await expect(stu.page.locator('.rev-wait')).toBeVisible();
      await stu.page.locator('.rev-wait').click();
      await expect(stu.page.locator('.rev-waiting')).toContainText('waitlist');
      await expect(stu.page.locator('.rev-wait-leave')).toBeVisible();
      await stu.page.reload();
      await expect(stu.page.locator('.rev-waiting')).toBeVisible();
      // student2 gives the time up: the student is told, once
      expect((await s2.page.request.delete(REST + 'reviews/session/' + sid, { headers: s2.h })).status()).toBe(200);
      await runCron(request, 'cic_acct_mailq');
      const m = await waitForMail(request, (x) => x.to.includes('student@illinois.edu') && /time opened/i.test(x.subject));
      expect(linkIn(m, /portfolio-reviews/)).toContain(vev.slug);
      // a time is open now, so the waitlist isn't offered; a second time opening within the hour tells no one again
      expect((await s3.page.request.post(REST + 'reviews/' + vev.id + '/waitlist', { headers: s3.h })).status()).toBe(400);
      const b2 = await vbook(s2, share({ reviewer: mineR.id, slot, pdf: false, url: 'https://example.com/portfolio', areas: ['Motion'] }));
      expect(b2.status()).toBe(200);
      expect((await s2.page.request.delete(REST + 'reviews/session/' + (await b2.json()).id, { headers: s2.h })).status()).toBe(200);
      await runCron(request, 'cic_acct_mailq');
      const told = (await mail(request)).filter((x) => x.to.includes('student@illinois.edu') && /time opened/i.test(x.subject));
      expect(told).toHaveLength(1);
      // leaving the waitlist: join (full again) and leave by the API
      const b3 = await vbook(s2, share({ reviewer: mineR.id, slot, pdf: false, url: 'https://example.com/portfolio', areas: ['Motion'] }));
      expect(b3.status()).toBe(200);
      expect((await s3.page.request.post(REST + 'reviews/' + vev.id + '/waitlist', { headers: s3.h })).status()).toBe(200);
      expect((await s3.page.request.delete(REST + 'reviews/' + vev.id + '/waitlist', { headers: s3.h })).status()).toBe(200);
      expect((await s2.page.request.delete(REST + 'reviews/session/' + (await b3.json()).id, { headers: s2.h })).status()).toBe(200);
    } finally {
      for (const u of [rea, s2, s3, stu]) await u.ctx.close();
    }
  });
});

test.describe('Emails', () => {
  test.describe.configure({ mode: 'serial' });
  test.beforeEach(async ({ request }) => { await request.delete('/wp-json/ci-e2e/v1/limits'); });
  let ev, rae, student, sid, note;
  const NOTE = 'Packaging case study; for the shelf, please';
  const LINK = 'https://example.com/portfolio';

  async function who(browser, baseURL, name) {
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    await login(page, name);
    return { ctx, page, h: { 'X-WP-Nonce': await nonceOf(page) } };
  }
  const asText = (m) => m.message.replace(/<[^>]+>/g, ' ').replace(/&#0?39;|&#8217;/g, "'").replace(/&amp;/g, '&');
  const invite = (m, method) => (m.attachments || []).find((a) => /\.ics$/.test(a.name) && a.content.includes('METHOD:' + method));
  const subjectCount = async (request, re, to) => (await mail(request)).filter((x) => re.test(x.subject) && x.to.includes(to)).length;

  test('booking emails both people, each with an invite', async ({ page, request, browser, baseURL }) => {
    ev = await nightEvent(page, request);
    rae = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=reviewer@illinois.edu&event=' + ev.id)).json()).id;
    student = await who(browser, baseURL, 'student2');
    try {
      const list = await (await student.page.request.get(REST + 'reviews/' + ev.slug, { headers: student.h })).json();
      const open = list.reviewers.find((r) => r.name === 'Rae Viewer').times;
      expect(open.length).toBeGreaterThan(0);
      await clearMail(request); // the earlier tests' confirmations are not this booking's
      const res = await student.page.request.post(REST + 'reviews/' + ev.id + '/book', { headers: student.h, data: share({ reviewer: rae, slot: open[0].ts, note: NOTE, pdf: false, url: LINK, areas: ['Motion'] }) });
      expect(res.status(), JSON.stringify(await res.json())).toBe(200);
      sid = (await res.json()).id;
      // sent at once, not through the queue
      const toStudent = await waitForMail(request, (x) => x.to.includes('student2@illinois.edu') && /booked/i.test(x.subject));
      expect(invite(toStudent, 'REQUEST'), 'the student gets an invite').toBeTruthy();
      const ics = invite(toStudent, 'REQUEST').content;
      expect(ics).toContain('UID:rev-' + sid + '@');
      expect((ics.match(/\nATTENDEE/g) || []).length).toBe(2);
      expect(asText(toStudent)).toContain('Rae Viewer');
      expect(linkIn(toStudent, /portfolio-reviews/)).toContain(ev.slug);
      const toReviewer = await waitForMail(request, (x) => x.to.includes('reviewer@illinois.edu') && /booked/i.test(x.subject));
      expect(invite(toReviewer, 'REQUEST'), 'the Reviewer gets an invite').toBeTruthy();
      expect(asText(toReviewer)).toContain(NOTE);
      expect(asText(toReviewer)).toContain('Sam student2');
      expect(linkIn(toReviewer, /example\.com\/portfolio/)).toBe(LINK);
    } catch (e) {
      await student.ctx.close();
      throw e;
    }
  });

  test('the day before, reminders and the reviewer\'s schedule go out, once; a late booking is still in them', async ({ request, browser, baseURL }) => {
    const shift = async (hours, start) => expect((await request.post('/wp-json/ci-e2e/v1/rev-shift/' + ev.id, { data: { hours, start } })).ok()).toBeTruthy();
    const move = async (id, ts) => expect((await request.post('/wp-json/ci-e2e/v1/rev-session-move/' + id, { data: { ts } })).ok()).toBeTruthy();
    const late = await who(browser, baseURL, 'student3');
    let lateId;
    // the Slots are tomorrow (Chicago) at about noon
    const parts = new Intl.DateTimeFormat('en-US', { timeZone: 'America/Chicago', hour: 'numeric', minute: 'numeric', hourCycle: 'h23' }).formatToParts(new Date());
    const noon = Math.floor(Date.now() / 1000) + (24 + 12 - +parts.find((p) => p.type === 'hour').value) * 3600 - +parts.find((p) => p.type === 'minute').value * 60;
    try {
      // booking is still open (the Review Event is 30 hours away; it closes 24 hours before): the 7 am run and the hourly run send nothing
      await shift(30);
      await move(sid, noon);
      await clearMail(request);
      await runCron(request, 'cic_acct_daily');
      await runCron(request, 'cic_rev_hourly');
      await runCron(request, 'cic_acct_mailq');
      expect(await subjectCount(request, /Your reviews tomorrow/, 'reviewer@illinois.edu')).toBe(0);
      expect(await subjectCount(request, /tomorrow/i, 'student2@illinois.edu')).toBe(0);
      // a booking made after those runs (a student booking late in the open window)
      lateId = (await (await request.post('/wp-json/ci-e2e/v1/rev-session', { data: { reviewer: rae, login: 'student3', slot: noon + 1200 } })).json()).id;
      // booking closes: the next runs remind both students and send the Reviewer one schedule that has both
      await shift(20);
      await move(sid, noon);
      await move(lateId, noon + 1200);
      await Promise.all([runCron(request, 'cic_rev_hourly'), runCron(request, 'cic_rev_hourly')]); // two overlapping runs send once
      await runCron(request, 'cic_acct_daily');
      await runCron(request, 'cic_acct_mailq');
      const sched = await waitForMail(request, (x) => x.to.includes('reviewer@illinois.edu') && /Your reviews tomorrow/.test(x.subject));
      expect(asText(sched)).toContain('Sam student2');
      expect(asText(sched)).toContain('Sam student3');
      expect(asText(sched)).toContain(NOTE);
      expect(linkIn(sched, /example\.com\/portfolio/)).toBe(LINK);
      const rem = await waitForMail(request, (x) => x.to.includes('student2@illinois.edu') && /tomorrow/i.test(x.subject));
      expect(asText(rem)).toContain('Rae Viewer');
      await waitForMail(request, (x) => x.to.includes('student3@illinois.edu') && /tomorrow/i.test(x.subject));
      // after the overlapping runs: exactly one schedule and one reminder each
      expect(await subjectCount(request, /Your reviews tomorrow/, 'reviewer@illinois.edu')).toBe(1);
      expect(await subjectCount(request, /tomorrow/i, 'student2@illinois.edu')).toBe(1);
      expect(await subjectCount(request, /tomorrow/i, 'student3@illinois.edu')).toBe(1);
      // another run sends nothing new
      await runCron(request, 'cic_rev_hourly');
      await runCron(request, 'cic_acct_daily');
      await runCron(request, 'cic_acct_mailq');
      expect(await subjectCount(request, /Your reviews tomorrow/, 'reviewer@illinois.edu')).toBe(1);
      expect(await subjectCount(request, /tomorrow/i, 'student2@illinois.edu')).toBe(1);
      expect(await subjectCount(request, /tomorrow/i, 'student3@illinois.edu')).toBe(1);
    } finally {
      await shift(0, ev.start); // back to the calendar's time, so the event isn't flagged as moved
      await runCron(request, 'cic_rev_hourly'); // and a sync that saw it moved sets it right again
      if (lateId) {
        await late.page.request.delete(REST + 'reviews/session/' + lateId, { headers: late.h });
        await runCron(request, 'cic_acct_mailq'); // its cancellation email is not the next test's
      }
      await late.ctx.close();
    }
  });

  test('a student who cancels tells the Reviewer, with a cancellation for the calendar', async ({ request }) => {
    await clearMail(request);
    const res = await student.page.request.delete(REST + 'reviews/session/' + sid, { headers: student.h });
    expect(res.status()).toBe(200);
    await runCron(request, 'cic_acct_mailq');
    const m = await waitForMail(request, (x) => x.to.includes('reviewer@illinois.edu') && /cancel/i.test(x.subject));
    expect(asText(m)).toContain('Sam student2');
    const c = invite(m, 'CANCEL');
    expect(c, 'a cancellation invite').toBeTruthy();
    expect(c.content).toContain('UID:rev-' + sid + '@');
    // a student's own cancellation is no business of staff
    expect((await mail(request)).filter((x) => /staff alert/i.test(x.subject))).toHaveLength(0);
    await student.ctx.close();
  });

  test('a calendar time change applies at once: the page, the list and the API follow, and staff get one FYI', async ({ page, request }) => {
    await clearMail(request);
    const before = await nightEvent(page, request);
    const shift = async (on) => expect((await request.post('/wp-json/ci-e2e/v1/shift-review', { data: { on } })).ok()).toBeTruthy();
    const sync = async () => { await runCron(request, 'cic_ev_refresh'); await runCron(request, 'cic_rev_hourly'); };
    const timeOnPage = async (url) => { await page.goto(url); return ((await page.locator('#view .lede').first().innerText()).split(' · ')[1] || '').trim(); };
    const timeInList = async () => { await page.goto(LIST); return ((await page.locator('#view article.ev', { hasText: 'Portfolio Review Night' }).first().locator('.eyebrow').innerText()).split(' · ')[2] || '').trim(); };
    const wasOnPage = await timeOnPage(before.url);
    try {
      await shift(true);
      await sync();
      await sync();
      await sync(); // repeated syncs change and send nothing more
      await runCron(request, 'cic_acct_mailq');
      // the page, the dates list and the API all show the new time: nothing waits for staff
      const now = await nightEvent(page, request);
      expect(now.start - before.start).toBe(1800);
      const onPage = await timeOnPage(now.url);
      expect(onPage).not.toBe(wasOnPage);
      expect((await timeInList()).toLowerCase()).toBe(onPage.toLowerCase());
      const mails = await mail(request);
      // staff get one FYI that says what happened, not a question
      const alerts = mails.filter((x) => /staff alert/i.test(x.subject) && x.message.includes('Portfolio Review Night'));
      expect(alerts).toHaveLength(1);
      expect(asText(alerts[0])).toMatch(/moved to/i);
      expect(asText(alerts[0])).toMatch(/everyone booked was emailed/i);
      expect(asText(alerts[0])).not.toMatch(/Nothing has changed|Shift every time|decide/i);
    } finally {
      await shift(false);
      await sync();
    }
    // back where it was
    const after = await nightEvent(page, request);
    expect(after.start).toBe(before.start);
    expect(await timeOnPage(after.url)).toBe(wasOnPage);
  });

  test('a new Zoom link emails everyone with a virtual session, and stays out of public pages', async ({ page, request, browser, baseURL }) => {
    await page.goto(LIST);
    const href = await subLinks(page).evaluateAll((as) => as.map((a) => a.getAttribute('href')).find((h) => /virtual-portfolio-reviews/.test(h)));
    const slug = href.replace(/\/$/, '').split('/').pop();
    const pub = await (await request.get(REST + 'reviews/' + slug)).json();
    const rea = await who(browser, baseURL, 'reviewer');
    const stu = await who(browser, baseURL, 'student3');
    try {
      const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=reviewer@illinois.edu&event=' + pub.id)).json()).id;
      const mineR = (await (await rea.page.request.get(REST + 'reviews/reviewer/' + rid, { headers: rea.h })).json()).mine;
      const slot = mineR.grid[0].ts;
      expect((await rea.page.request.patch(REST + 'reviews/reviewer/' + rid, { headers: rea.h, data: { slots: [slot] } })).status()).toBe(200);
      await clearMail(request);
      const b = await stu.page.request.post(REST + 'reviews/' + pub.id + '/book', { headers: stu.h, data: share({ reviewer: rid, slot, pdf: false, url: LINK, areas: ['Motion'] }) });
      expect(b.status(), JSON.stringify(await b.json())).toBe(200);
      const first = await waitForMail(request, (x) => x.to.includes('student3@illinois.edu') && /booked/i.test(x.subject));
      expect(asText(first)).toContain('Zoom link coming from staff');
      expect(asText(first)).toMatch(/Reviewer Room \d+/);
      // staff set the link
      expect((await request.post('/wp-json/ci-e2e/v1/rev-zoom/' + pub.id, { data: { url: 'https://illinois.zoom.us/j/999' } })).ok()).toBeTruthy();
      await runCron(request, 'cic_acct_mailq');
      for (const to of ['student3@illinois.edu', 'reviewer@illinois.edu']) {
        const m = await waitForMail(request, (x) => x.to.includes(to) && /zoom link/i.test(x.subject));
        expect(asText(m)).toContain('j/999');
        expect(asText(m)).toMatch(/Reviewer Room \d+/);
      }
      // the same link again changes nothing, so no one is emailed twice
      expect((await request.post('/wp-json/ci-e2e/v1/rev-zoom/' + pub.id, { data: { url: 'https://illinois.zoom.us/j/999' } })).ok()).toBeTruthy();
      await runCron(request, 'cic_acct_mailq');
      expect(await subjectCount(request, /zoom link/i, 'student3@illinois.edu')).toBe(1);
      // the link is for emails: the public API and the event's page never show it
      expect(JSON.stringify(await (await request.get(REST + 'reviews/' + slug)).json())).not.toContain('j/999');
      expect(await (await request.get(LIST + slug + '/')).text()).not.toContain('j/999');
      expect((await stu.page.request.delete(REST + 'reviews/session/' + (await b.json()).id, { headers: stu.h })).status()).toBe(200);
    } finally {
      await rea.ctx.close();
      await stu.ctx.close();
    }
  });
});

// ---- Staff: Events › Portfolio reviews ----

test.describe('Staff', () => {
  test.describe.configure({ mode: 'serial' });
  test.beforeEach(async ({ request }) => { await request.delete('/wp-json/ci-e2e/v1/limits'); });
  const ADMIN = '/wp-admin/admin.php?page=cic-events&tab=reviews';
  const asText = (m) => m.message.replace(/<[^>]+>/g, ' ').replace(/&#0?39;|&#8217;/g, "'").replace(/&amp;/g, '&');
  const invite = (m, method) => (m.attachments || []).find((a) => /\.ics$/.test(a.name) && a.content.includes('METHOD:' + method));
  const subjectCount = async (request, re, to) => (await mail(request)).filter((x) => re.test(x.subject) && x.to.includes(to)).length;
  const LINK = 'https://example.com/portfolio';
  const LINKZ = 'https://illinois.zoom.us/j/999';
  let ev, rae, sid, walkSid;

  /** A signed-in person in a context of their own, with the REST nonce. */
  async function who(browser, baseURL, name) {
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    await login(page, name);
    return { ctx, page, h: { 'X-WP-Nonce': await nonceOf(page) } };
  }
  /** The first date of the virtual series: its public details. */
  async function virtualEvent(page, request) {
    await page.goto(LIST);
    const href = await subLinks(page).evaluateAll((as) => as.map((a) => a.getAttribute('href')).find((h) => /virtual-portfolio-reviews/.test(h)));
    const slug = href.replace(/\/$/, '').split('/').pop();
    const pub = await (await request.get(REST + 'reviews/' + slug)).json();
    return { slug, id: pub.id, url: LIST + slug + '/' };
  }
  /** The staff screen for one Review Event. */
  const screen = (e) => ADMIN + '&ev=' + e.id;
  /** The Slot cell of a Reviewer and a time in the grid. */
  const cell = (page, reviewer, time) => page.locator('#rev-grid tbody tr').filter({ has: page.locator('th', { hasText: reviewer }) }).locator('td[data-label="' + time + '"]');

  test('the list shows each upcoming Review Event with its counts', async ({ page, request }) => {
    ev = await nightEvent(page, request);
    await login(page, 'admin');
    await page.goto(ADMIN);
    const row = page.locator('#rev-events tbody tr', { hasText: 'Portfolio Review Night' });
    await expect(row).toContainText('In person');
    await expect(row).toContainText(/\d+ approved/);
    await expect(row.locator('a', { hasText: 'Open' })).toHaveAttribute('href', new RegExp('ev=' + ev.id));
    await expect(page.locator('#rev-events tbody tr', { hasText: 'Virtual Portfolio Reviews' })).toHaveCount(2);
    // only Administrators
    expect((await request.get(ADMIN)).url()).toMatch(/wp-login/);
  });

  test('staff approve a reviewer and the student can book them', async ({ page, browser, baseURL }) => {
    await login(page, 'admin');
    await page.goto(ADMIN);
    await page.locator('#rev-events tbody tr', { hasText: 'Portfolio Review Night' }).locator('a', { hasText: 'Open' }).click();
    await expect(page).toHaveURL(new RegExp('ev=' + ev.id));
    const pat = page.locator('#rev-reviewers tbody tr', { hasText: 'Pat' });
    await expect(pat).toContainText('Waiting');
    await pat.getByRole('button', { name: 'Approve' }).click();
    await expect(page.locator('.notice-success')).toContainText('Approved');
    await expect(page.locator('#rev-reviewers tbody tr', { hasText: 'Pat' })).toContainText('Approved');
    // the student sees Pat's card
    const s = await who(browser, baseURL, 'student');
    try {
      await s.page.goto(ev.url);
      await expect(s.page.locator('.rev-reviewers')).toContainText('Pat');
    } finally {
      await s.ctx.close();
    }
  });

  test('a Reviewer’s mode, room and table are set on the screen', async ({ page, request }) => {
    rae = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=reviewer@illinois.edu&event=' + ev.id)).json()).id;
    await login(page, 'admin');
    await page.goto(screen(ev));
    const row = page.locator('#rev-reviewers tbody tr', { hasText: 'Rae Viewer' });
    await row.locator('input[name=tbl]').fill('Table 4');
    await row.getByRole('button', { name: 'Save' }).click();
    await expect(page.locator('.notice-success')).toContainText('Saved');
    await expect(page.locator('#rev-reviewers tbody tr', { hasText: 'Rae Viewer' }).locator('input[name=tbl]')).toHaveValue('Table 4');
    // a nonce is required: a forged post is refused
    const bad = await page.request.post(screen(ev), { form: { cic_rev_do: 'reviewer', rid: String(rae), tbl: 'x' } });
    expect(bad.status()).toBe(403);
    await page.goto(screen(ev));
    await expect(page.locator('#rev-reviewers tbody tr', { hasText: 'Rae Viewer' }).locator('input[name=tbl]')).toHaveValue('Table 4');
  });

  test('staff set the Zoom link and everyone virtual is told, with an updated invite', async ({ page, request, browser, baseURL }) => {
    const vev = await virtualEvent(page, request);
    const rea = await who(browser, baseURL, 'reviewer');
    const stu = await who(browser, baseURL, 'student3');
    try {
      const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=reviewer@illinois.edu&event=' + vev.id)).json()).id;
      const mineR = (await (await rea.page.request.get(REST + 'reviews/reviewer/' + rid, { headers: rea.h })).json()).mine;
      const slot = mineR.grid[0].ts;
      expect((await rea.page.request.patch(REST + 'reviews/reviewer/' + rid, { headers: rea.h, data: { slots: [slot] } })).status()).toBe(200);
      const b = await stu.page.request.post(REST + 'reviews/' + vev.id + '/book', { headers: stu.h, data: share({ reviewer: rid, slot, pdf: false, url: LINK, areas: ['Motion'] }) });
      expect(b.status(), JSON.stringify(await b.json())).toBe(200);
      const vsid = (await b.json()).id;
      await login(page, 'admin');
      await page.goto(screen(vev));
      // clearing the link tells no one
      await page.fill('#rev-zoom', '');
      await page.getByRole('button', { name: 'Save settings' }).click();
      await expect(page.locator('.notice-success')).toContainText('Saved');
      await expect(page.locator('#rev-zoom')).toHaveValue('');
      await clearMail(request);
      await runCron(request, 'cic_acct_mailq');
      expect(await subjectCount(request, /zoom link/i, 'student3@illinois.edu')).toBe(0);
      // a link that isn't https is refused
      await page.fill('#rev-zoom', 'http://illinois.zoom.us/j/1');
      await page.getByRole('button', { name: 'Save settings' }).click();
      await expect(page.locator('.notice-error')).toContainText('https');
      // the real link
      await page.fill('#rev-zoom', LINKZ);
      await page.getByRole('button', { name: 'Save settings' }).click();
      await expect(page.locator('.notice-success')).toContainText('Saved');
      await expect(page.locator('#rev-zoom')).toHaveValue(LINKZ);
      await runCron(request, 'cic_acct_mailq');
      for (const to of ['student3@illinois.edu', 'reviewer@illinois.edu']) {
        const m = await waitForMail(request, (x) => x.to.includes(to) && /zoom link/i.test(x.subject));
        expect(asText(m)).toContain('j/999');
        expect(asText(m)).toContain('Reviewer Room 1');
        const inv = invite(m, 'REQUEST');
        expect(inv, 'an updated invite for ' + to).toBeTruthy();
        expect(inv.content).toContain('UID:rev-' + vsid + '@');
        expect(inv.content).toContain('j/999');
        expect(inv.content, 'an update outranks the booking (SEQUENCE 0)').toContain('SEQUENCE:1');
      }
      // staff can open the Event Zoom Link's own page on the account, for the people in the session only
      await stu.page.goto('/account/#reviews');
      await stu.page.reload();
      await expect(stu.page.locator('#ac-body a[href="' + LINKZ + '"]')).toBeVisible();
      await rea.page.goto('/account/#reviews');
      await rea.page.reload();
      await expect(rea.page.locator('#ac-body a[href="' + LINKZ + '"]')).toBeVisible();
      const mine = await stu.page.request.get('/wp-json/ci/v1/me', { headers: stu.h });
      expect(mine.headers()['cache-control']).toContain('no-store');
      // never on the public page or the public API
      expect(JSON.stringify(await (await request.get(REST + 'reviews/' + vev.slug)).json())).not.toContain('j/999');
      expect(await (await request.get(vev.url)).text()).not.toContain('j/999');
      // staff cancel it so later tests start clean: the student is told, with a cancellation
      await clearMail(request);
      await page.goto(screen(vev));
      page.once('dialog', (d) => d.accept());
      await page.locator('#rev-grid').getByRole('button', { name: 'Cancel' }).first().click();
      await expect(page.locator('.notice-success')).toContainText('cancelled');
      await runCron(request, 'cic_acct_mailq');
      const c = await waitForMail(request, (x) => x.to.includes('student3@illinois.edu') && /cancel/i.test(x.subject));
      expect(asText(c)).toContain('Rae Viewer');
      expect(invite(c, 'CANCEL').content).toContain('UID:rev-' + vsid + '@');
      expect(invite(c, 'CANCEL').content, 'the cancellation outranks the update').toContain('SEQUENCE:2');
    } finally {
      await rea.ctx.close();
      await stu.ctx.close();
    }
  });

  test('the grid moves a session and adds a walk-in', async ({ page, request, browser, baseURL }) => {
    rae = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=reviewer@illinois.edu&event=' + ev.id)).json()).id;
    const stu = await who(browser, baseURL, 'student');
    const s2 = await who(browser, baseURL, 'student2');
    try {
      await uploadPortfolio(stu.page, stu.h);
      const list = await (await stu.page.request.get(REST + 'reviews/' + ev.slug, { headers: stu.h })).json();
      const times = list.reviewers.find((r) => r.name === 'Rae Viewer').times;
      expect(times.length).toBeGreaterThanOrEqual(3);
      const [t0, t1, t2] = times.map((t) => t.label);
      const b = await stu.page.request.post(REST + 'reviews/' + ev.id + '/book', { headers: stu.h, data: share({ reviewer: rae, slot: times[0].ts }) });
      expect(b.status(), JSON.stringify(await b.json())).toBe(200);
      sid = (await b.json()).id;
      await login(page, 'admin');
      await page.goto(screen(ev));
      // the booked cell shows the student; the move form lists the offered, free cells
      await expect(cell(page, 'Rae Viewer', t0)).toContainText('Ada Student');
      await cell(page, 'Rae Viewer', t0).locator('select[name=to]').selectOption({ label: 'Rae Viewer · ' + t1 });
      await cell(page, 'Rae Viewer', t0).getByRole('button', { name: 'Move' }).click();
      await expect(page.locator('.notice-success')).toContainText('Moved');
      await expect(cell(page, 'Rae Viewer', t1)).toContainText('Ada Student');
      // the student's account shows the new time
      await stu.page.goto('/account/#reviews');
      await stu.page.reload();
      await expect(stu.page.locator('#ac-body')).toContainText(t1);
      await runCron(request, 'cic_acct_mailq');
      const mv = (await mail(request)).filter((x) => x.to.includes('student@illinois.edu') && invite(x, 'REQUEST') && invite(x, 'REQUEST').content.includes('UID:rev-' + sid + '@'));
      expect(mv.length, 'the move sends an updated invite (same UID)').toBeGreaterThanOrEqual(1);
      const upd = mv.find((x) => invite(x, 'REQUEST').content.includes('SEQUENCE:1')); // the booking itself was SEQUENCE:0
      expect(upd, 'the update outranks the booking').toBeTruthy();
      expect(asText(upd)).toContain('Your review has moved');
      expect(asText(upd)).toContain(t0); // and says what it was
      // a walk-in
      await expect(cell(page, 'Rae Viewer', t2)).toContainText('Add walk-in');
      await cell(page, 'Rae Viewer', t2).locator('summary').click();
      await cell(page, 'Rae Viewer', t2).locator('input[name=email]').fill('student2@illinois.edu');
      await cell(page, 'Rae Viewer', t2).getByRole('button', { name: 'Add' }).click();
      await expect(page.locator('.notice-success')).toContainText('Added');
      await expect(cell(page, 'Rae Viewer', t2)).toContainText('student2');
      walkSid = (await (await s2.page.request.get(REST + 'reviews/' + ev.slug, { headers: s2.h })).json()).sessions[0].id;
      // the walk-in is told like any booking
      await runCron(request, 'cic_acct_mailq');
      await waitForMail(request, (x) => x.to.includes('student2@illinois.edu') && /booked/i.test(x.subject));
      // a person who isn't an approved student can't be added
      await cell(page, 'Rae Viewer', t0).locator('summary').click();
      await cell(page, 'Rae Viewer', t0).locator('input[name=email]').fill('nobody@example.com');
      await cell(page, 'Rae Viewer', t0).getByRole('button', { name: 'Add' }).click();
      await expect(page.locator('.notice-error')).toContainText('student');
      // a booked cell can't be moved onto another booked one: only the open cells are offered
      const opts = await cell(page, 'Rae Viewer', t1).locator('select[name=to] option').allInnerTexts();
      expect(opts).toContain('Rae Viewer · ' + t0);
      expect(opts).not.toContain('Rae Viewer · ' + t1);
      expect(opts).not.toContain('Rae Viewer · ' + t2);
      // check-in, and undo
      await cell(page, 'Rae Viewer', t2).getByRole('button', { name: 'Check in' }).click();
      await expect(cell(page, 'Rae Viewer', t2)).toContainText('Checked in');
      await cell(page, 'Rae Viewer', t2).getByRole('button', { name: 'Undo' }).click();
      await expect(cell(page, 'Rae Viewer', t2)).not.toContainText('Checked in');
    } finally {
      await stu.ctx.close();
      await s2.ctx.close();
    }
  });

  test('staff cancelling a session emails the student, with a cancellation for the calendar', async ({ page, request }) => {
    await login(page, 'admin');
    await page.goto(screen(ev));
    await clearMail(request);
    page.once('dialog', (d) => d.accept());
    await page.locator('#rev-grid td', { hasText: 'student2' }).getByRole('button', { name: 'Cancel' }).click();
    await expect(page.locator('.notice-success')).toContainText('cancelled');
    await runCron(request, 'cic_acct_mailq');
    const m = await waitForMail(request, (x) => x.to.includes('student2@illinois.edu') && /cancel/i.test(x.subject));
    expect(asText(m)).toContain('Rae Viewer');
    expect(linkIn(m, /#book/)).toContain(ev.slug);
    expect(invite(m, 'CANCEL').content).toContain('UID:rev-' + walkSid + '@');
    expect(invite(m, 'CANCEL').content).toContain('SEQUENCE:1');
    expect(await subjectCount(request, /cancel/i, 'student2@illinois.edu')).toBe(1);
  });

  test('a moved event moves its sessions and Availability by itself; staff can still shift a legacy one', async ({ page, request, browser, baseURL }) => {
    const stu = await who(browser, baseURL, 'student');
    const tsOf = async () => (await (await stu.page.request.get(REST + 'reviews/' + ev.slug, { headers: stu.h })).json()).sessions[0].ts;
    const shift = async (on) => expect((await request.post('/wp-json/ci-e2e/v1/shift-review', { data: { on } })).ok()).toBeTruthy();
    const sync = async () => { await runCron(request, 'cic_ev_refresh'); await runCron(request, 'cic_rev_hourly'); };
    const seq = (m) => +/SEQUENCE:(\d+)/.exec(invite(m, 'REQUEST').content)[1];
    const updates = async () => (await mail(request)).filter((x) => x.to.includes('student@illinois.edu') && invite(x, 'REQUEST') && invite(x, 'REQUEST').content.includes('UID:rev-' + sid + '@'));
    try {
      const before = await tsOf();
      await login(page, 'admin');
      await clearMail(request);
      await shift(true);
      await sync();
      // nothing is flagged: the sessions and the event already moved
      expect(await tsOf()).toBe(before + 1800);
      await page.goto(ADMIN);
      await expect(page.locator('#rev-events tbody tr', { hasText: 'Portfolio Review Night' })).not.toContainText('moved');
      await page.goto(screen(ev));
      await expect(page.locator('#rev-alert')).toHaveCount(0);
      await expect(page.getByRole('button', { name: 'Shift every time' })).toHaveCount(0);
      await runCron(request, 'cic_acct_mailq');
      const m = await updates();
      expect(m.length, 'the student gets an updated invite').toBe(1);
      const first = seq(m[0]);
      expect(first, 'after the move (1) the change is the next one').toBe(2);
      expect(asText(m[0])).toContain('moved with the event');
      expect(invite(m[0], 'REQUEST').content).toContain('DTSTART:' + new Date((before + 1800) * 1000).toISOString().replace(/[-:]|\.\d+/g, ''));
      expect((await (await request.get(REST + 'reviews/' + ev.slug)).json()).start - ev.start).toBe(1800);
      // more syncs change nothing and send nothing
      await sync();
      await runCron(request, 'cic_acct_mailq');
      expect((await updates()).length).toBe(1);
      // the calendar puts it back: it follows again, one more invite
      await shift(false);
      await sync();
      await runCron(request, 'cic_acct_mailq');
      expect(await tsOf()).toBe(before);
      expect((await (await request.get(REST + 'reviews/' + ev.slug)).json()).start).toBe(ev.start);
      const m2 = await updates();
      expect(m2.length).toBe(2);
      expect(Math.max(...m2.map(seq))).toBe(first + 1);
    } finally {
      await shift(false);
      await sync();
      await stu.ctx.close();
    }
  });

  test('a calendar change to only the end time tells no one and moves no session', async ({ page, request, browser, baseURL }) => {
    const stu = await who(browser, baseURL, 'student');
    const sessions = async () => (await (await stu.page.request.get(REST + 'reviews/' + ev.slug, { headers: stu.h })).json()).sessions;
    const fixture = async (end) => expect((await request.post('/wp-json/ci-e2e/v1/shift-review', { data: { on: false, end } })).ok()).toBeTruthy();
    const sync = async () => { await runCron(request, 'cic_ev_refresh'); await runCron(request, 'cic_rev_hourly'); };
    try {
      const before = (await sessions())[0].ts;
      await clearMail(request);
      await fixture(30);
      await sync();
      await sync();
      await runCron(request, 'cic_acct_mailq');
      expect((await (await request.get(REST + 'reviews/' + ev.slug)).json()).end - ev.end, 'the page shows the new end').toBe(1800);
      expect((await sessions())[0].ts).toBe(before);
      const all = await mail(request);
      expect(all.filter((x) => /student@illinois\.edu|reviewer@illinois\.edu/.test(x.to) && /moved|booked/i.test(x.subject)), 'no one is emailed').toHaveLength(0);
      const alerts = all.filter((x) => /staff alert/i.test(x.subject) && x.message.includes('Portfolio Review Night'));
      expect(alerts).toHaveLength(1);
      expect(asText(alerts[0])).toMatch(/end time/i);
    } finally {
      await fixture(0);
      await sync();
      await stu.ctx.close();
    }
  });

  test('a calendar move to another day renews its ID everywhere', async ({ page, request }) => {
    const counts = async (id) => (await request.get('/wp-json/ci-e2e/v1/rev-counts?event=' + id)).json();
    const fixture = async (days) => expect((await request.post('/wp-json/ci-e2e/v1/shift-review', { data: { on: false, days } })).ok()).toBeTruthy();
    const sync = async () => { await runCron(request, 'cic_ev_refresh'); await runCron(request, 'cic_rev_hourly'); };
    expect((await request.post('/wp-json/ci-e2e/v1/rev-wait', { data: { event: ev.id, login: 'student3' } })).ok()).toBeTruthy();
    const before = await counts(ev.id);
    expect(before.reviewers).toBeGreaterThan(0);
    expect(before.sessions).toBeGreaterThan(0);
    expect(before.waitlist).toBeGreaterThan(0);
    let id = ev.id;
    await login(page, 'admin');
    try {
      await fixture(1); // the calendar moves it to the next day
      await sync();
      // applied by the sync: everything followed the new ID, and nothing is left under the old one
      const pub = await (await request.get(REST + 'reviews/' + ev.slug)).json();
      id = pub.id;
      expect(id, 'a new ID').toMatch(/^[a-f0-9]{32}$/);
      expect(id).not.toBe(ev.id);
      const after = await counts(id);
      expect([after.events, after.reviewers, after.sessions, after.waitlist]).toEqual([1, before.reviewers, before.sessions, before.waitlist]);
      expect(await counts(ev.id)).toMatchObject({ events: 0, reviewers: 0, sessions: 0, waitlist: 0 });
      // the next calendar reads match it again: still active, no second row, nothing flagged
      await sync();
      await sync();
      expect((await counts(id)).all).toBe(before.all);
      await page.goto(ADMIN);
      await expect(page.locator('#rev-events tbody tr', { hasText: 'Portfolio Review Night' })).toHaveCount(1);
      await expect(page.locator('#rev-events tbody tr', { hasText: 'Portfolio Review Night' })).not.toContainText(/moved|calendar/);
      await expect(page.locator('#rev-events tbody tr', { hasText: 'Portfolio Review Night' })).toContainText('In person');
      await page.goto(ADMIN + '&ev=' + id);
      await expect(page.locator('#rev-alert')).toHaveCount(0);
    } finally {
      // back to the day it was on: the calendar moves it back and the ID follows again
      await fixture(0);
      await sync();
    }
    expect((await counts(ev.id)).sessions).toBe(before.sessions);
    expect((await (await request.get(REST + 'reviews/' + ev.slug)).json()).start).toBe(ev.start);
  });

  // A Review Event that leaves the Webtools calendar (deleted, or kept with STATUS:CANCELLED) is hidden at once; staff still
  // decide (Cancel or Keep) and nobody is emailed until they do.
  for (const [mode, what] of [['drop', 'deleted from the calendar'], ['cancel', 'marked STATUS:CANCELLED in the calendar']]) {
    test('a Review Event ' + what + ' is hidden at once, and staff still decide', async ({ page, request, browser, baseURL }) => {
      const fixture = async (m) => expect((await request.post('/wp-json/ci-e2e/v1/drop-review', { data: { mode: m } })).ok()).toBeTruthy();
      const sync = async () => { await runCron(request, 'cic_ev_refresh'); await runCron(request, 'cic_rev_hourly'); };
      const night = (list) => list.find((e) => /Portfolio Review Night/.test(e.t));
      const stu = await who(browser, baseURL, 'student');
      const rea = await who(browser, baseURL, 'reviewer');
      try {
        const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=reviewer@illinois.edu&event=' + ev.id)).json()).id;
        const mineR = (await (await rea.page.request.get(REST + 'reviews/reviewer/' + rid, { headers: rea.h })).json()).mine;
        expect(night(await (await request.get('/wp-json/ci/v1/events')).json()), 'listed before').toBeTruthy();
        await clearMail(request);
        await fixture(mode);
        await sync();
        await sync();
        await runCron(request, 'cic_acct_mailq');
        // gone from every list and the events API
        expect(night(await (await request.get('/wp-json/ci/v1/events')).json()), 'events API').toBeFalsy();
        for (const path of ['/events/', LIST]) {
          await page.goto(path);
          await expect(page.locator('#view article.ev', { hasText: 'Portfolio Review Night' }), path).toHaveCount(0);
          await expect(page.locator('#view a[href*="' + ev.slug + '"]'), path).toHaveCount(0);
        }
        // its page and API answer 404
        expect((await request.get(ev.url)).status()).toBe(404);
        expect((await request.get(REST + 'reviews/' + ev.slug)).status()).toBe(404);
        // nothing can be booked, volunteered for, offered or joined
        expect(mineR.slots.length, 'an offered time to try').toBeGreaterThan(0);
        const refused = async (res, status, message, code) => {
          const body = await res.json();
          expect(res.status(), JSON.stringify(body)).toBe(status);
          expect(body.message).toMatch(message);
          if (code) expect(body.code).toBe(code);
        };
        await refused(await stu.page.request.post(REST + 'reviews/' + ev.id + '/book', { headers: stu.h, data: share({ reviewer: rid, slot: mineR.slots[0], pdf: false, url: LINK, areas: ['Motion'] }) }), 400, /isn.t taking bookings/);
        await refused(await stu.page.request.post(REST + 'reviews/' + ev.id + '/waitlist', { headers: stu.h }), 404, /No such review event/);
        await refused(await request.post(ev.route, { data: { name: 'Late Comer', email: 'late.' + Date.now() + '@example.com', areas: ['Motion'] } }), 400, /sign-up has closed/);
        await refused(await rea.page.request.patch(REST + 'reviews/reviewer/' + rid, { headers: rea.h, data: { slots: mineR.slots } }), 409, /no longer on the calendar/, 'cic_rev_gone');
        await refused(await rea.page.request.post(REST + 'reviews/reviewer/' + rid + '/copy', { headers: rea.h }), 409, /no longer on the calendar/, 'cic_rev_gone');
        // staff still see it, with the alert and both choices; nobody else was emailed
        await login(page, 'admin');
        await page.goto(ADMIN);
        await expect(page.locator('#rev-events tbody tr', { hasText: 'Portfolio Review Night' })).toContainText('No longer on the calendar');
        await page.goto(screen(ev));
        await expect(page.locator('#rev-alert')).toContainText('no longer on the calendar');
        await expect(page.getByRole('button', { name: 'Cancel this Review Event' })).toBeVisible();
        const all = await mail(request);
        expect(all.filter((x) => /student|reviewer/.test(x.to) && /cancel|moved/i.test(x.subject)), 'no student or Reviewer is emailed').toHaveLength(0);
        expect(all.filter((x) => /staff alert/i.test(x.subject) && x.message.includes('no longer on the calendar')), 'staff are alerted once').toHaveLength(1);
        // Keep brings it back
        await page.getByRole('button', { name: 'Keep it' }).click();
        await expect(page.locator('.notice-success')).toContainText('Kept');
        expect((await request.get(ev.url)).status()).toBe(200);
        expect((await request.get(REST + 'reviews/' + ev.slug)).status()).toBe(200);
      } finally {
        await fixture('');
        await sync();
        await stu.ctx.close();
        await rea.ctx.close();
      }
      // the calendar shows it again: the same Review Event, active, listed
      expect((await request.get(REST + 'reviews/' + ev.slug)).status()).toBe(200);
      expect(night(await (await request.get('/wp-json/ci/v1/events')).json()), 'listed again').toBeTruthy();
    });
  }

  // Links already in people's inboxes keep working for a hidden event: the survey, and a no-account Reviewer's own link (cancel / withdraw only).
  test('emailed survey and Reviewer links still work for an event that left the calendar', async ({ page, request, browser, baseURL }) => {
    const fixture = async (m) => expect((await request.post('/wp-json/ci-e2e/v1/drop-review', { data: { mode: m } })).ok()).toBeTruthy();
    const sync = async () => { await runCron(request, 'cic_ev_refresh'); await runCron(request, 'cic_rev_hourly'); };
    const email = 'gone.' + Date.now() + '@example.com';
    expect((await request.post(ev.route, { data: { name: 'Gus Gone', email, areas: ['Branding'] } })).status()).toBe(201);
    const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=' + encodeURIComponent(email) + '&event=' + ev.id)).json()).id;
    expect((await request.post('/wp-json/ci-e2e/v1/rev-approve/' + rid)).ok()).toBeTruthy();
    const sid = (await (await request.post('/wp-json/ci-e2e/v1/rev-session?reviewer=' + rid + '&login=student2&slot=' + (Math.floor(Date.now() / 1000) + 5 * 86400))).json()).id;
    expect((await request.post('/wp-json/ci-e2e/v1/rev-age/' + sid, { data: { ts: Math.floor(Date.now() / 1000) - 7200 } })).ok()).toBeTruthy();
    await runCron(request, 'cic_rev_hourly');
    await runCron(request, 'cic_acct_mailq');
    const survey = linkIn(await waitForMail(request, (x) => x.to.includes(email) && /^How was/.test(x.subject) && new RegExp('survey=' + sid + '(?!\\d)').test(x.message)), /survey=/);
    const manage = linkIn(await waitForMail(request, (x) => x.to.includes(email) && /you.re reviewing/i.test(x.subject)), /\?r=\d+&t=/);
    const anon = await browser.newContext({ baseURL });
    try {
      await fixture('drop');
      await sync();
      expect((await request.get(ev.url)).status(), 'the plain address is hidden').toBe(404);
      const p = await anon.newPage();
      // the survey opens and is answered
      expect((await p.goto(survey)).status()).toBe(200);
      const form = p.locator('#rev-survey form');
      await expect(form).toContainText('Did the student attend?');
      await form.getByRole('group', { name: 'Did the student attend?' }).getByLabel('Yes', { exact: true }).check();
      await form.getByRole('group', { name: 'How prepared was the student?' }).getByLabel('4', { exact: true }).check();
      await form.getByRole('button', { name: 'Send answers' }).click();
      await expect(p.locator('#rev-survey')).toContainText('Thank you');
      // the Reviewer's own link opens: cancel and withdraw only
      expect((await p.goto(manage)).status()).toBe(200);
      await expect(p.locator('.rev-gone')).toContainText('no longer on the calendar');
      await expect(p.locator('.rev-mine')).toContainText("You're reviewing");
      await expect(p.locator('.rev-slots')).toHaveCount(0);
      await expect(p.locator('.rev-save, .rev-copy, .rev-volunteer')).toHaveCount(0);
      expect((await p.goto(manage.replace(/t=[0-9a-f]+/, 't=' + 'a'.repeat(64)))).status(), 'a wrong token is still a 404').toBe(404);
      expect((await p.goto(survey.replace(/t=[0-9a-f]+/, 't=' + 'a'.repeat(64)))).status(), 'a forged survey link is still a 404').toBe(404);
      await p.goto(manage);
      p.once('dialog', (d) => d.accept());
      await p.locator('.rev-withdraw').click();
      await expect(p.locator('.rev-mine')).toContainText('You withdrew');
      expect((await request.get(ev.url)).status(), 'still hidden for everyone else').toBe(404);
    } finally {
      await fixture('');
      await sync();
      await anon.close();
    }
  });

  test('the Event settings are checked and saved', async ({ page, request }) => {
    await login(page, 'admin');
    await page.goto(screen(ev));
    await page.fill('#rev-per', '2');
    await page.getByRole('button', { name: 'Save settings' }).click();
    await expect(page.locator('.notice-success')).toContainText('Saved');
    await expect(page.locator('#rev-per')).toHaveValue('2');
    // a length that makes no sense is refused
    await page.fill('#rev-len', '1');
    await page.getByRole('button', { name: 'Save settings' }).click();
    await expect(page.locator('.notice-error')).toContainText('Slot length');
    // the Slot length can't change while a session is booked: the times would no longer match
    await page.goto(screen(ev));
    await page.fill('#rev-len', '30');
    await page.getByRole('button', { name: 'Save settings' }).click();
    await expect(page.locator('.notice-error')).toContainText('booked');
    await page.goto(screen(ev));
    await expect(page.locator('#rev-len')).toHaveValue('20');
    await page.fill('#rev-per', '1');
    await page.getByRole('button', { name: 'Save settings' }).click();
    await expect(page.locator('.notice-success')).toContainText('Saved');
  });

  test('the CSV is safe, and a withdrawn Reviewer can be reinstated', async ({ page, request }) => {
    const email = 'csv.' + Date.now() + '@example.com';
    expect((await request.post(ev.route, { data: { name: '=HYPERLINK("x")', email, areas: ['Branding'] } })).status()).toBe(201);
    const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=' + encodeURIComponent(email) + '&event=' + ev.id)).json()).id;
    await login(page, 'admin');
    await page.goto(screen(ev));
    const row = () => page.locator('#rev-reviewers tbody tr', { hasText: 'HYPERLINK' });
    await row().getByRole('button', { name: 'Approve' }).click();
    await expect(page.locator('.notice-success')).toContainText('Approved');
    const href = await page.locator('a', { hasText: 'Download CSV' }).getAttribute('href');
    const csv = await (await page.request.get(href)).text();
    expect(csv).toContain("'=HYPERLINK");
    expect(csv).not.toMatch(/(^|,)"?=HYPERLINK/m);
    // the CSV needs the nonce in its link
    expect((await page.request.get(href.replace(/_wpnonce=[0-9a-f]+/, '_wpnonce=bad'))).status()).toBe(403);
    // the Reviewer withdraws with their own link; they can't sign up again, and the error says what to do
    await runCron(request, 'cic_acct_mailq');
    const m = await waitForMail(request, (x) => x.to.includes(email) && /you.re reviewing/i.test(x.subject));
    const token = linkIn(m, /\?r=\d+&t=/).match(/t=([0-9a-f]+)/)[1];
    expect((await request.delete(REST + 'reviews/reviewer/' + rid + '?token=' + token)).status()).toBe(200);
    const again = await request.post(ev.route, { data: { name: 'Again', email, areas: ['Branding'] } });
    expect(again.status()).toBe(400);
    expect((await again.json()).message).toContain('You withdrew from this review. Ask Careers staff to reinstate you.');
    // staff reinstate them
    await page.goto(screen(ev));
    await expect(row()).toContainText('Withdrew');
    await row().getByRole('button', { name: 'Reinstate' }).click();
    await expect(page.locator('.notice-success')).toContainText('Reinstated');
    await expect(row()).toContainText('Approved');
    // a declined one can be reinstated too
    await row().getByRole('button', { name: 'Decline' }).click();
    await expect(row()).toContainText('Declined');
    await row().getByRole('button', { name: 'Reinstate' }).click();
    await expect(row()).toContainText('Approved');
  });

  test('staff cancel a Review Event: its sessions are cancelled and everyone is told', async ({ page, request, browser, baseURL }) => {
    const vev = await virtualEvent(page, request);
    const rea = await who(browser, baseURL, 'reviewer');
    const stu = await who(browser, baseURL, 'student3');
    const s2 = await who(browser, baseURL, 'student2');
    try {
      const rid = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=reviewer@illinois.edu&event=' + vev.id)).json()).id;
      const mineR = (await (await rea.page.request.get(REST + 'reviews/reviewer/' + rid, { headers: rea.h })).json()).mine;
      const b = await stu.page.request.post(REST + 'reviews/' + vev.id + '/book', { headers: stu.h, data: share({ reviewer: rid, slot: mineR.slots[0], pdf: false, url: LINK, areas: ['Motion'] }) });
      expect(b.status(), JSON.stringify(await b.json())).toBe(200);
      const csid = (await b.json()).id;
      // a Reviewer still waiting for approval, and a student on the full event's waitlist
      const pend = 'pend.' + Date.now() + '@example.com';
      expect((await request.post('/wp-json/ci/v1/reviews/' + vev.id + '/reviewers', { data: { name: 'Pen Pending', email: pend, areas: ['Motion'] } })).status()).toBe(201);
      expect((await s2.page.request.post(REST + 'reviews/' + vev.id + '/waitlist', { headers: s2.h })).status()).toBe(200);
      await login(page, 'admin');
      await page.goto(screen(vev));
      await clearMail(request);
      page.once('dialog', (d) => d.accept());
      await page.getByRole('button', { name: 'Cancel this Review Event' }).click();
      await expect(page.locator('.notice-success')).toContainText('cancelled');
      await runCron(request, 'cic_acct_mailq');
      for (const to of ['student3@illinois.edu', 'reviewer@illinois.edu']) {
        const m = await waitForMail(request, (x) => x.to.includes(to) && /was cancelled/i.test(x.subject));
        expect(asText(m)).toContain('Virtual Portfolio Reviews');
      }
      const toStudent = (await mail(request)).find((x) => x.to.includes('student3@illinois.edu') && /was cancelled/i.test(x.subject));
      expect(invite(toStudent, 'CANCEL').content).toContain('UID:rev-' + csid + '@');
      expect(await subjectCount(request, /was cancelled/i, 'student3@illinois.edu')).toBe(1);
      expect(await subjectCount(request, /was cancelled/i, 'reviewer@illinois.edu')).toBe(1);
      // the waiting Reviewer and the waitlisted student are told too (no invite: they have no session)
      for (const to of [pend, 'student2@illinois.edu']) {
        const w = await waitForMail(request, (x) => x.to.includes(to) && /was cancelled/i.test(x.subject));
        expect(asText(w)).toContain('Virtual Portfolio Reviews');
        expect(invite(w, 'CANCEL')).toBeFalsy();
        expect(await subjectCount(request, /was cancelled/i, to)).toBe(1);
      }
      // the student's session is cancelled, and the event's page is gone
      const after = await (await stu.page.request.get('/wp-json/ci/v1/me', { headers: stu.h })).json();
      expect((after.reviews.sessions || []).filter((x) => x.status === 'booked' && x.eventUrl.includes(vev.slug))).toHaveLength(0);
      expect((await request.get(vev.url)).status()).toBe(404);
      expect((await request.get(REST + 'reviews/' + vev.slug)).status()).toBe(404);
      // it stays on the staff list, as cancelled
      await page.goto(ADMIN);
      await expect(page.locator('#rev-past tbody tr', { hasText: 'Virtual Portfolio Reviews' }).first()).toContainText('Cancelled');
    } finally {
      await rea.ctx.close();
      await stu.ctx.close();
      await s2.ctx.close();
    }
  });
});


// The Session Survey's questions are edited in Settings › Session Survey.
test.describe('Session Survey', () => {
  const SURVEY = '/wp-admin/admin.php?page=cic-settings&tab=review-survey';
  const rowOf = (page, wording) => page.locator('[data-cic-sv-row]').filter({ has: page.locator('input[data-sv="label"][value="' + wording + '"]') });
  const labels = (page) => page.locator('input[data-sv="label"]').evaluateAll((els) => els.map((e) => e.value));

  test('admins add, reword, reorder and delete questions', async ({ page }) => {
    const errs = watchErrors(page);
    await login(page, 'admin');
    await page.goto(SURVEY);
    // the starting questions, with no delete button on the built-in ones
    expect(await labels(page)).toHaveLength(7);
    await expect(rowOf(page, 'Notes for the student (they’ll see these; staff won’t)').getByRole('button', { name: 'Delete' })).toHaveCount(0);
    await expect(rowOf(page, 'Did your reviewer attend?').getByRole('button', { name: 'Delete' })).toHaveCount(0);
    await expect(rowOf(page, 'How useful was your review?').getByRole('button', { name: 'Delete' })).toHaveCount(1);
    // add a short question for both, and move it to the top
    await page.getByRole('button', { name: 'Add question' }).click();
    const added = page.locator('[data-cic-sv-row]:has(input[name^="q[n1]"])'); // stays the same row as it moves
    await added.getByLabel('Question wording').fill('What should we change?');
    await added.getByLabel('Type').selectOption('short');
    await added.getByLabel('Asked of').selectOption('both');
    for (let i = 0; i < 7; i++) await added.getByRole('button', { name: 'Move up' }).click();
    await expect(added.getByRole('button', { name: 'Move up' })).toBeDisabled();
    // reword one, delete another
    await rowOf(page, 'How useful was your review?').getByLabel('Question wording').fill('How helpful was it?');
    page.once('dialog', (d) => d.accept());
    await rowOf(page, 'Anything you’d like Careers staff to know?').first().getByRole('button', { name: 'Delete' }).click();
    await page.getByRole('button', { name: 'Save survey' }).click();
    await expect(page.locator('.notice-success')).toContainText('Saved');
    await page.reload();
    const after = await labels(page);
    expect(after).toHaveLength(7);
    expect(after[0]).toBe('What should we change?');
    expect(after).toContain('How helpful was it?');
    expect(after).not.toContain('How useful was your review?');
    expect(await page.locator('[data-cic-sv-row]').first().getByLabel('Asked of').inputValue()).toBe('both');
    // the built-in notes row still has no delete button
    await expect(rowOf(page, 'Notes for the student (they’ll see these; staff won’t)').getByRole('button', { name: 'Delete' })).toHaveCount(0);
    expect(errs).toEqual([]);
  });

  test('a bad save keeps what the admin typed and says why', async ({ page }) => {
    await login(page, 'admin');
    await page.goto(SURVEY);
    await page.getByRole('button', { name: 'Add question' }).click();
    const added = page.locator('[data-cic-sv-row]').last();
    await added.getByLabel('Question wording').fill('Pick a colour');
    await added.getByLabel('Type').selectOption('choice');
    await added.getByLabel(/Choices/).fill('Red');
    await page.getByRole('button', { name: 'Save survey' }).click();
    await expect(page.locator('.notice-error')).toContainText('2 to 10 choices');
    expect(await labels(page)).toContain('Pick a colour');
    await expect(page.locator('[data-cic-sv-row]').last().getByLabel(/Choices/)).toHaveValue('Red');
    // nothing was saved
    await page.goto(SURVEY);
    expect(await labels(page)).not.toContain('Pick a colour');
  });
});

// After a session both people get the Session Survey; Review Notes reach the student, and staff never see them.
test.describe('Session Survey, answered', () => {
  test.describe.configure({ mode: 'serial' });
  test.beforeEach(async ({ request }) => { await request.delete('/wp-json/ci-e2e/v1/limits'); });
  const ADMIN = '/wp-admin/admin.php?page=cic-events&tab=reviews';
  const SURVEY = '/wp-admin/admin.php?page=cic-settings&tab=review-survey';
  const NOTES = 'Tighten the case study intro';
  const asText = (m) => m.message.replace(/<[^>]+>/g, ' ').replace(/&#0?39;|&#8217;/g, "'").replace(/&amp;/g, '&');
  // survey emails are matched on this session's own link, so a session left over from an earlier run can't be counted
  const mine = (x, re, to) => re.test(x.subject) && x.to.includes(to) && new RegExp('survey=' + sid + '(?!\\d)').test(x.message);
  const countOf = async (request, re, to) => (await mail(request)).filter((x) => mine(x, re, to)).length;
  let ev, sid, rLink, sLink;

  test('after a session both people get the survey, and notes reach the student', async ({ page, request, browser, baseURL }) => {
    ev = await nightEvent(page, request);
    const rae = (await (await request.get('/wp-json/ci-e2e/v1/rev-reviewer?email=reviewer@illinois.edu&event=' + ev.id)).json()).id;
    const slot = Math.floor(Date.now() / 1000) + 5 * 86400;
    sid = (await (await request.post('/wp-json/ci-e2e/v1/rev-session?reviewer=' + rae + '&login=student2&slot=' + slot)).json()).id;
    expect(sid).toBeGreaterThan(0);
    // not yet: the session hasn't happened
    await clearMail(request);
    await runCron(request, 'cic_rev_hourly');
    await runCron(request, 'cic_acct_mailq');
    expect(await countOf(request, /^How was/, 'student2@illinois.edu')).toBe(0);
    // it ended two hours ago
    expect((await request.post('/wp-json/ci-e2e/v1/rev-age/' + sid, { data: { ts: Math.floor(Date.now() / 1000) - 7200 } })).ok()).toBeTruthy();
    await runCron(request, 'cic_rev_hourly');
    await runCron(request, 'cic_rev_hourly'); // once only
    await runCron(request, 'cic_acct_mailq');
    const toR = await waitForMail(request, (x) => mine(x, /^How was/, 'reviewer@illinois.edu'));
    const toS = await waitForMail(request, (x) => mine(x, /^How was/, 'student2@illinois.edu'));
    expect(await countOf(request, /^How was/, 'reviewer@illinois.edu')).toBe(1);
    expect(await countOf(request, /^How was/, 'student2@illinois.edu')).toBe(1);
    expect(asText(toR)).toContain('Sam student2');
    expect(asText(toS)).toContain('Rae Viewer');
    rLink = linkIn(toR, /survey=/);
    sLink = linkIn(toS, /survey=/);
    expect(rLink).toContain('w=reviewer');
    expect(sLink).toContain('w=student');
    // the Reviewer answers from the link, without signing in
    const ctx = await browser.newContext({ baseURL });
    try {
      const rp = await ctx.newPage();
      const errs = watchErrors(rp);
      const res = await rp.goto(rLink);
      expect(res.headers()['cache-control'] || '').toMatch(/no-store|private|no-cache/);
      const form = rp.locator('#rev-survey form');
      await expect(form).toContainText('Did the student attend?');
      await expect(form).toContainText('Sam student2'); // {other} is filled in where a question uses it, and the page names the student
      await form.getByRole('group', { name: 'Did the student attend?' }).getByLabel('No', { exact: true }).check();
      await form.getByRole('group', { name: 'How prepared was the student?' }).getByLabel('4', { exact: true }).check();
      await form.getByLabel('Notes for the student', { exact: false }).fill(NOTES);
      await form.getByRole('button', { name: 'Send answers' }).click();
      await expect(rp.locator('#rev-survey')).toContainText('Thank you');
      expect(errs).toEqual([]);
      // a second visit says it's done
      await rp.goto(rLink);
      await expect(rp.locator('#rev-survey')).toContainText('already');
    } finally {
      await ctx.close();
    }
    // the student is told, and the note is in their account
    await runCron(request, 'cic_acct_mailq');
    const notes = await waitForMail(request, (x) => x.to.includes('student2@illinois.edu') && /notes from/i.test(x.subject));
    expect(asText(notes)).toContain('Rae Viewer');
    expect(asText(notes)).not.toContain(NOTES); // the note itself is only in their account
    const sctx = await browser.newContext({ baseURL });
    try {
      const sp = await sctx.newPage();
      await login(sp, 'student2');
      await sp.goto('/account/#reviews');
      await expect(sp.locator('#view')).toContainText(NOTES);
      await expect(sp.locator('#view')).toContainText('Rae Viewer');
    } finally {
      await sctx.close();
    }
  });

  test('staff see answers and No-shows, never the notes', async ({ page }) => {
    await login(page, 'admin');
    await page.goto(ADMIN + '&ev=' + ev.id);
    const box = page.locator('#rev-survey-results');
    await expect(box).toContainText('Student No-shows: 1');
    await expect(box).toContainText('Reviewer No-shows: 0');
    await expect(box).toContainText('Did the student attend?');
    await expect(page.locator('body')).not.toContainText(NOTES);
    await expect(page.locator('body')).not.toContainText('Notes for the student');
    // the student's No-shows are on their own Accounts screen: Rae said the student didn't attend
    const users = await (await page.request.get('/wp-json/wp/v2/users?search=student2&context=edit', { headers: { 'X-WP-Nonce': await nonceOf(page) } })).json();
    await page.goto('/wp-admin/admin.php?page=cic-accounts&user=' + users.find((u) => u.slug === 'student2').id);
    await expect(page.locator('.form-table tr', { hasText: 'Portfolio review No-shows' })).toContainText('1 as a student');
    await page.goto(ADMIN + '&ev=' + ev.id);
    // the CSV has no notes either
    const csv = await page.request.get(await page.locator('a', { hasText: 'Download CSV' }).first().getAttribute('href'));
    expect(csv.status()).toBe(200);
    expect(await csv.text()).not.toContain(NOTES);
  });

  test('an answer keeps its wording', async ({ page }) => {
    await login(page, 'admin');
    await page.goto(SURVEY);
    const row = page.locator('[data-cic-sv-row]').filter({ has: page.locator('input[data-sv="label"][value="How prepared was the student?"]') });
    await row.getByLabel('Question wording').fill('How ready was the student?');
    await page.getByRole('button', { name: 'Save survey' }).click();
    await expect(page.locator('.notice-success')).toContainText('Saved');
    await page.goto(ADMIN + '&ev=' + ev.id);
    await expect(page.locator('#rev-survey-results')).toContainText('How prepared was the student?');
    await expect(page.locator('#rev-survey-results')).not.toContainText('How ready was the student?');
  });

  test('a survey link can\'t be reused or forged', async ({ request }) => {
    const u = new URL(rLink);
    const base = REST + 'reviews/survey/' + u.searchParams.get('survey');
    const t = u.searchParams.get('t');
    const bad = t.slice(0, -1) + (t.slice(-1) === 'a' ? 'b' : 'a');
    const qs = (w, tt) => '?w=' + w + '&t=' + tt;
    expect((await request.get(base + qs('reviewer', bad))).status()).toBe(403);
    expect((await request.post(base + qs('reviewer', bad), { data: { answers: {} } })).status()).toBe(403);
    // a Reviewer's signature doesn't open the student's side
    expect((await request.get(base + qs('student', t))).status()).toBe(403);
    // a second submission for a side that already answered
    const again = await request.post(base + qs('reviewer', t), { data: { answers: { attend_reviewer: 'yes', prepared: '3' } } });
    expect(again.status()).toBe(409);
    // the answers from the first submission are the ones kept
    const get = await request.get(base + qs('reviewer', t));
    expect((await get.json()).done).toBe(true);
    expect(get.headers()['cache-control'] || '').toMatch(/no-store/);
  });

  test('one reminder, the next day', async ({ request }) => {
    expect((await request.post('/wp-json/ci-e2e/v1/rev-age/' + sid, { data: { updated_ago: 25 * 3600 } })).ok()).toBeTruthy();
    await clearMail(request);
    await runCron(request, 'cic_rev_hourly');
    await runCron(request, 'cic_rev_hourly');
    await runCron(request, 'cic_acct_mailq');
    await waitForMail(request, (x) => mine(x, /^Reminder: how was/i, 'student2@illinois.edu'));
    expect(await countOf(request, /^Reminder: how was/i, 'student2@illinois.edu')).toBe(1);
    expect(await countOf(request, /^Reminder: how was/i, 'reviewer@illinois.edu')).toBe(0); // they answered
    // and no third survey email, ever
    expect((await request.post('/wp-json/ci-e2e/v1/rev-age/' + sid, { data: { updated_ago: 60 * 3600 } })).ok()).toBeTruthy();
    await runCron(request, 'cic_rev_hourly');
    await runCron(request, 'cic_acct_mailq');
    expect(await countOf(request, /how was your portfolio review/i, 'student2@illinois.edu')).toBe(1);
  });

  test('an Administrator acting as the student doesn’t see the Review Notes', async ({ page }) => {
    await login(page, 'admin');
    const users = await (await page.request.get('/wp-json/wp/v2/users?search=student2&context=edit', { headers: { 'X-WP-Nonce': await nonceOf(page) } })).json();
    await page.goto('/wp-admin/admin.php?page=cic-accounts&user=' + users.find((u) => u.slug === 'student2').id);
    await page.locator('button[name=cic_actas_start]').click();
    await page.waitForURL(/account/);
    await expect(page.locator('.cic-actas')).toBeVisible();
    const me = await (await page.request.get('/wp-json/ci/v1/me', { headers: { 'X-WP-Nonce': await nonceOf(page) } })).text();
    expect(me).toContain('Rae Viewer'); // their sessions are there
    expect(me).not.toContain(NOTES);
    await page.goto('/account/#reviews');
    await expect(page.locator('#view')).toContainText('Rae Viewer');
    await expect(page.locator('#view')).not.toContainText(NOTES);
  });
});
