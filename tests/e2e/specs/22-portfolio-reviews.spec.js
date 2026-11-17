// Portfolio reviews: each Review Event (one date of a calendar event the Events settings send to the Reviews page)
// has its own page under Portfolio Reviews, and a public API that shows no people and no links.
// Serial (one file, later describes may rely on earlier ones): the whole file must pass on a fresh site.
const { test, expect } = require('@playwright/test');
const { login, runCron, watchErrors, waitForMail, mail, linkIn } = require('../helpers');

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
  return { slug, id: pub.id, start: pub.start, url: LIST + slug + '/', route: '/wp-json/ci/v1/reviews/' + pub.id + '/reviewers' };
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
    const shift = async (hours) => expect((await request.post('/wp-json/ci-e2e/v1/rev-shift/' + ev.id, { data: { hours } })).ok()).toBeTruthy();
    try {
      await shift(12);
      const r = await request.post(ev.route, { data: { name: 'Late Lou', email: 'late.' + Date.now() + '@example.com', areas: ['Motion'] } });
      expect(r.status()).toBe(400);
      expect((await r.json()).code).toBe('cic_rev_closed');
      await page.goto(ev.url);
      await expect(page.locator('.rev-volunteer')).toHaveCount(0);
    } finally {
      await shift((ev.start - Date.now() / 1000 + 2) / 3600); // +2s: the server rounds down to a whole second, and 4:59:59 would show as 4:59 pm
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

  // Task 6 makes a Slot bookable; until then there is nothing booked to untick.
  test.fixme("a booked time can't be unticked", async ({ page, request }) => {
    const ev = await nightEvent(page, request);
    await login(page, 'reviewer');
    await page.goto(ev.url);
    await page.locator('.rev-slots input:checked').first().uncheck();
    await page.locator('.rev-save').click();
    await expect(page.locator('.rev-err')).toContainText('already booked');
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
