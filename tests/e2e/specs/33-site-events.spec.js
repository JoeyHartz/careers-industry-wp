// Events created on the site: staff make them in wp-admin (Events › All events), each has its own page under its Event
// Type's page, the lists read them, and the addresses keep working when the title, date or type changes.
// Each test makes its own Events through the test helper (the Details box's own save) unless it says "in wp-admin".
const { test, expect } = require('@playwright/test');
const { NOTICE, ERROR_NOTICE, login, watchErrors, ourPhpErrors, runCron, restNonce, day, uniq } = require('../helpers');

/** Make (or, with id, change) an Event through the helper; returns { id, key, url, slug, error }. */
async function event(request, body) {
  const r = await request.post('/wp-json/ci-e2e/v1/event', { data: body });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}
const workshop = (title, more = {}) => ({ title, date: day(1), from: '16:00', to: '17:00', loc: 'Art & Design Building, Room 145', type: 'workshops', ...more });
const pathOf = (url) => new URL(url).pathname;
/** The status of a GET without following redirects, and where it points. */
async function head(request, url) {
  const r = await request.get(url, { maxRedirects: 0 });
  return { status: r.status(), to: r.headers().location || '' };
}
const listed = async (request) => (await (await request.get('/wp-json/ci/v1/events')).json());
/** A signed-in browser of its own. */
async function as(browser, baseURL, who) {
  const ctx = await browser.newContext({ baseURL });
  const page = await ctx.newPage();
  await login(page, who);
  return { ctx, page };
}
/** The block editor for a new Event, with the Details box showing. */
async function newEventEditor(page) {
  await page.goto('/wp-admin/post-new.php?post_type=ci_event');
  await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
  await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
  const date = page.locator('#cic-ev-date');
  if (!(await date.isVisible())) {
    // newer editors fold the boxes into a pane below the content; its toggle sits under the resize handle, so use the keyboard
    const toggle = page.getByRole('button', { name: /Meta Boxes/ }).first();
    await toggle.focus();
    await page.keyboard.press('Enter');
  }
  await expect(date).toBeVisible();
}
/** Press Publish, and Publish again on the check panel. */
async function publish(page) {
  await page.locator('.editor-header, .edit-post-header').getByRole('button', { name: 'Publish', exact: true }).click();
  await page.locator('.editor-post-publish-panel').getByRole('button', { name: 'Publish', exact: true }).click();
  // the editor saves the post, then the Details box in the background
  await page.waitForFunction(() => !wp.data.select('core/editor').isSavingPost() && !wp.data.select('core/edit-post').isSavingMetaBoxes());
}

test.describe('Making Events', () => {
  test('staff create and publish an Event in wp-admin', async ({ page, request }) => {
    const errs = watchErrors(page);
    const title = 'Resume clinic ' + uniq();
    await login(page, 'admin');
    await newEventEditor(page);
    await page.evaluate((t) => wp.data.dispatch('core/editor').editPost({ title: t }), title);
    await page.fill('#cic-ev-date', day(1));
    await page.fill('#cic-ev-from', '16:00');
    await page.fill('#cic-ev-to', '17:00');
    await page.fill('#cic-ev-loc', 'Art & Design Building, Room 145');
    await page.selectOption('#cic-ev-type', 'workshops');
    await publish(page);
    // every View link the editor offers (the panel's and the saved notice's) is the Event's dated address under Workshops
    // (the editor reads the Event again after the Details box's save and corrects the links: wait for that, retrying)
    const want = '/events/workshops/' + title.toLowerCase().replace(/ /g, '-') + '-' + day(1) + '/';
    const views = page.locator('.editor-post-publish-panel a, .components-snackbar a').filter({ hasText: /View/ });
    await expect(views.first()).toBeVisible();
    await expect.poll(async () => (await views.evaluateAll((as) => as.map((a) => new URL(a.href).pathname))).filter((p) => p !== want)).toEqual([]);
    const res = await page.goto(want);
    expect(res.status()).toBe(200);
    await expect(page.locator('h1')).toHaveText(title);
    expect(errs).toEqual([]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('publishing an Event with no date in wp-admin keeps it a Draft and says why', async ({ page, request }) => {
    const title = 'No date yet ' + uniq();
    await login(page, 'admin');
    await newEventEditor(page);
    await page.evaluate((t) => wp.data.dispatch('core/editor').editPost({ title: t }), title);
    await page.selectOption('#cic-ev-type', 'workshops');
    await publish(page);
    // told at once, in the editor, and not told it was published
    await expect(page.locator(NOTICE).filter({ hasText: 'Give the event a date.' })).toBeVisible();
    await expect(page.locator('.components-snackbar', { hasText: /published/i })).toHaveCount(0);
    expect(await page.evaluate(() => wp.data.select('core/editor').getEditedPostAttribute('status'))).toBe('draft');
    const id = await page.evaluate(() => wp.data.select('core/editor').getCurrentPostId());
    // after a reload: still a Draft, and still told (in the editor and in the Details box)
    await page.reload();
    await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
    expect(await page.evaluate(() => wp.data.select('core/editor').getEditedPostAttribute('status'))).toBe('draft');
    await expect(page.locator(NOTICE).filter({ hasText: 'Give the event a date.' })).toBeVisible();
    await expect(page.locator('#cic_event_details')).toContainText('Give the event a date.');
    // not on the public list, and its address is not public
    expect((await listed(request)).map((e) => e.t)).not.toContain(title);
    expect((await request.get('/?post_type=ci_event&p=' + id)).status()).toBe(404);
    // given a date and published again, it goes through and the message goes
    await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
    if (!(await page.locator('#cic-ev-date').isVisible())) {
      await page.getByRole('button', { name: /Meta Boxes/ }).first().focus();
      await page.keyboard.press('Enter');
    }
    await page.fill('#cic-ev-date', day(2));
    await page.check('input[name="cic_ev[allday]"]');
    await publish(page);
    await expect(page.locator(NOTICE).filter({ hasText: 'Give the event a date.' })).toHaveCount(0);
    expect(await page.evaluate(() => wp.data.select('core/editor').getEditedPostAttribute('status'))).toBe('publish');
    await expect.poll(async () => (await listed(request)).map((e) => e.t)).toContain(title);
  });

  test('a refused edit of a Published Event in wp-admin keeps its page and says why', async ({ page, request }) => {
    const title = 'Live clinic ' + uniq();
    const ev = await event(request, workshop(title));
    expect(ev.error).toBe('');
    await login(page, 'admin');
    await page.goto('/wp-admin/post.php?post=' + ev.id + '&action=edit');
    await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
    await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
    if (!(await page.locator('#cic-ev-to').isVisible())) {
      await page.getByRole('button', { name: /Meta Boxes/ }).first().focus();
      await page.keyboard.press('Enter');
    }
    const save = async () => {
      await page.locator('.editor-header, .edit-post-header').getByRole('button', { name: /^(Update|Save)$/ }).click();
      await page.waitForFunction(() => !wp.data.select('core/editor').isSavingPost() && !wp.data.select('core/edit-post').isSavingMetaBoxes());
    };
    // one save that renames it (the editor's own request) and gives it an end before its start (the Details box's)
    const renamed = 'Live clinic renamed ' + uniq();
    await page.evaluate((t) => wp.data.dispatch('core/editor').editPost({ title: t }), renamed);
    await page.fill('#cic-ev-to', '15:00');
    await save();
    const msg = page.locator(NOTICE).filter({ hasText: 'The end time is before the start time.' });
    await expect(msg).toBeVisible();
    await expect(msg).toContainText('still Published');
    expect(await page.evaluate(() => wp.data.select('core/editor').getEditedPostAttribute('status'))).toBe('publish');
    // still Published: its address follows the new title with the date it kept, the old one arrives there, and the page shows the facts it had
    const now = (await (await request.get('/wp-json/wp/v2/ci_event/' + ev.id)).json()).link;
    expect(pathOf(now)).toBe('/events/workshops/' + renamed.toLowerCase().replace(/ /g, '-') + '-' + day(1) + '/');
    expect(await head(request, ev.url)).toEqual({ status: 301, to: now });
    const pub = await request.get(now);
    expect(pub.status()).toBe(200);
    expect(await pub.text()).toMatch(/4\s*(–|&#8211;|&ndash;|-)\s*5\s*pm/);
    const row = (await listed(request)).find((e) => e.id === ev.key);
    expect(row && row.t).toBe(renamed);
    expect(row.time).toMatch(/4\s*[–-]\s*5\s*pm/);
    // told again after a reload, with what was typed in the form (P12): the page above kept the facts it had
    await page.reload();
    await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
    await expect(page.locator('#cic_event_details')).toContainText('The end time is before the start time.');
    await expect(page.locator('#cic-ev-to')).toHaveValue('15:00');
    // corrected and saved again, it goes through and the message goes
    if (!(await page.locator('#cic-ev-to').isVisible())) {
      await page.getByRole('button', { name: /Meta Boxes/ }).first().focus();
      await page.keyboard.press('Enter');
    }
    await page.fill('#cic-ev-to', '18:00');
    await save();
    await expect(page.locator(NOTICE).filter({ hasText: 'The end time is before the start time.' })).toHaveCount(0);
    await expect.poll(async () => ((await listed(request)).find((e) => e.id === ev.key) || {}).time).toMatch(/4\s*[–-]\s*6\s*pm/);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a scheduled Event gets its dated address when it becomes Published', async ({ request }) => {
    const title = 'Scheduled talk ' + uniq();
    const at = new Date(Date.now() + 3600e3).toISOString().slice(0, 19).replace('T', ' ');
    const ev = await event(request, { title, status: 'future', date_gmt: at, date: day(3), from: '12:00', to: '13:00', type: 'speakers' });
    expect(ev.error).toBe('');
    expect((await listed(request)).map((e) => e.t), 'not listed while scheduled').not.toContain(title);
    // what WP-Cron does when the time comes
    expect((await request.post('/wp-json/ci-e2e/v1/event-publish/' + ev.id)).ok()).toBeTruthy();
    // read as it is (WordPress's own REST view), never through the helper, whose save would recompute the address itself
    const now = { url: (await (await request.get('/wp-json/wp/v2/ci_event/' + ev.id)).json()).link };
    expect(now.url, 'published and addressed').toBeTruthy();
    expect(pathOf(now.url)).toBe('/events/guest-speakers/' + title.toLowerCase().replace(/ /g, '-') + '-' + day(3) + '/');
    expect((await request.get(now.url)).status()).toBe(200);
  });
});

test.describe('An Event\'s page', () => {
  test('an Event\'s page shows its facts and free area', async ({ page }) => {
    const errs = watchErrors(page);
    const title = 'Portfolio clinic ' + uniq();
    const ev = await event(page.request, workshop(title, { content: '<!-- wp:paragraph --><p>Bring a draft.</p><!-- /wp:paragraph -->' }));
    const res = await page.goto(ev.url);
    expect(res.status()).toBe(200);
    await expect(page.locator('h1')).toHaveCount(1);
    await expect(page.locator('h1')).toHaveText(title);
    await expect(page.locator('.ev-facts')).toContainText(/4\s*[–-]\s*5\s*pm/);
    await expect(page.locator('.ev-facts')).toContainText('Art & Design Building, Room 145');
    await expect(page.locator('.ev-free')).toContainText('Bring a draft.');
    await expect(page.locator('.crumbs a', { hasText: 'Workshops' })).toHaveAttribute('href', /\/events\/workshops\/$/);
    expect(errs).toEqual([]);
  });

  test('a title with markup is shown as text', async ({ page }) => {
    const title = '<script>window.__x=1</script>Clinic ' + uniq();
    const ev = await event(page.request, workshop(title));
    for (const path of [pathOf(ev.url), '/events/workshops/']) {
      await page.goto(path);
      await expect(page.locator('#view').getByText(title).first(), path).toBeVisible();
      expect(await page.evaluate(() => window.__x), path).toBeUndefined();
    }
  });

  test('Events with no photo use the type\'s default image', async ({ page }) => {
    const ev = await event(page.request, workshop('Photo-less ' + uniq()));
    await page.goto(ev.url);
    await expect(page.locator('.ev-photo img')).toHaveAttribute('src', /\/assets\/img\/events\/workshops\.svg$/);
  });

  test('a Past Event keeps its page and leaves the lists', async ({ request, page }) => {
    const title = 'Last week\'s talk ' + uniq();
    const ev = await event(request, { title, date: day(-1), from: '10:00', to: '11:00', type: 'speakers' });
    const res = await page.goto(ev.url);
    expect(res.status()).toBe(200);
    await expect(page.locator('#view')).toContainText('This event has passed.');
    expect((await listed(request)).map((e) => e.id)).not.toContain(ev.key);
  });

  test('staff preview a Draft, and a page under Fairs & Events still previews as itself', async ({ page, request }) => {
    const title = 'Draft preview ' + uniq();
    const ev = await event(request, workshop(title, { status: 'draft' }));
    await login(page, 'admin');
    const res = await page.goto('/?post_type=ci_event&p=' + ev.id + '&preview=true');
    expect(res.status()).toBe(200);
    await expect(page.locator('h1')).toHaveText(title);
    // the editor's own preview link for it
    const nonce = await restNonce(page);
    const got = await page.request.get('/wp-json/wp/v2/ci_event/' + ev.id + '?context=edit', { headers: { 'X-WP-Nonce': nonce } });
    expect(got.status()).toBe(200);
    const { link } = await got.json();
    expect(link, 'the editor’s link').toBeTruthy();
    await page.goto(link + (link.includes('?') ? '&' : '?') + 'preview=true');
    await expect(page.locator('h1')).toHaveText(title);
    const wsp = await page.goto('/events/workshops/?preview=true');
    expect(wsp.status()).toBe(200);
    await expect(page.locator('#view h1').first()).toContainText('Workshops');
  });
});

test.describe('Addresses', () => {
  test('an untyped Event sits under Fairs & Events', async ({ page, request }) => {
    const title = 'Open studio ' + uniq();
    const ev = await event(request, { title, date: day(2), from: '13:00', to: '15:00' });
    expect(pathOf(ev.url)).toMatch(/^\/events\/[a-z0-9-]+\/$/);
    expect((await request.get(ev.url)).status()).toBe(200);
    await page.goto('/events/');
    await expect(page.locator('#view article.ev', { hasText: title }).first()).toBeVisible();
    for (const p of ['workshops', 'guest-speakers', 'exhibitions', 'portfolio-reviews', 'field-trips']) {
      await page.goto('/events/' + p + '/');
      await expect(page.locator('#view .ev-list').first(), p).toBeVisible(); // the dates list has drawn (an empty one says so)
      await expect(page.locator('#view', { hasText: title }), p).toHaveCount(0);
    }
  });

  test('the type page lists its Events and links to their pages', async ({ page, request }) => {
    const title = 'Interview practice ' + uniq();
    const ev = await event(request, workshop(title));
    await page.goto('/events/workshops/');
    const row = page.locator('#view article.ev', { hasText: title }).first();
    await expect(row).toBeVisible();
    const details = row.locator('a', { hasText: 'Details' });
    await expect(details).toHaveAttribute('href', ev.url);
    // the Details link opens the Event's own page, in the same tab
    const pages = page.context().pages().length;
    await Promise.all([page.waitForURL(ev.url), details.click()]);
    expect(page.context().pages().length).toBe(pages);
    await expect(page.locator('h1')).toHaveText(title);
  });

  test('a Draft is not public', async ({ request }) => {
    const title = 'Not yet ' + uniq();
    const draft = await event(request, workshop(title, { status: 'draft' }));
    if (draft.slug) expect((await request.get('/?ci_event=' + draft.slug)).status()).toBe(404);
    expect((await request.get('/?post_type=ci_event&p=' + draft.id)).status()).toBe(404);
    expect((await listed(request)).map((e) => e.id)).not.toContain(draft.key);
    // an Event put back to Draft loses its public address too
    const pub = await event(request, workshop('Pulled ' + uniq()));
    expect((await request.get(pub.url)).status()).toBe(200);
    await event(request, { id: pub.id, status: 'draft' });
    expect((await request.get('/?ci_event=' + pub.slug)).status()).toBe(404);
    expect((await request.get(pub.url, { maxRedirects: 0 })).status()).toBe(404);
    expect((await listed(request)).map((e) => e.id)).not.toContain(pub.key);
  });

  test('a signed-in account that is not staff gets nothing of a Draft', async ({ browser, baseURL, request }) => {
    const title = 'Not for students ' + uniq();
    const draft = await event(request, workshop(title, { status: 'draft' }));
    const was = await event(request, workshop('Pulled for students ' + uniq())); // Published once, so it has had an address
    await event(request, { id: was.id, status: 'draft' });
    const u = await as(browser, baseURL, 'student');
    try {
      const r = u.page.request;
      // the REST nonce makes its REST requests the student's own, not a visitor's
      const nonce = await restNonce(r);
      expect(nonce, 'signed in').toMatch(/^[0-9a-f]{10}$/);
      const me = await (await r.get('/wp-json/wp/v2/users/me', { headers: { 'X-WP-Nonce': nonce } })).json();
      expect(me.slug).toBe('student');
      // refused, or (WordPress's way with a preview link it will not show) sent on to an address that is refused
      const nothing = async (path, opts = {}) => {
        const res = await r.get(path, opts);
        expect([401, 403, 404], path + ' ' + res.status() + ' at ' + res.url()).toContain(res.status());
        return res.text();
      };
      for (const ev of [draft, was]) {
        const pages = ['/?post_type=ci_event&p=' + ev.id, '/?post_type=ci_event&p=' + ev.id + '&preview=true'];
        if (ev.slug) pages.push('/?ci_event=' + ev.slug, '/?ci_event=' + ev.slug + '&preview=true', '/events/workshops/' + ev.slug + '/', '/events/workshops/' + ev.slug + '/?preview=true');
        for (const p of pages) {
          const body = await nothing(p);
          expect(body, p).not.toContain(ev === draft ? title : 'Pulled for students');
        }
        const auth = { headers: { 'X-WP-Nonce': nonce } };
        await nothing('/wp-json/wp/v2/ci_event/' + ev.id, auth);
        await nothing('/wp-json/wp/v2/ci_event/' + ev.id + '?context=edit', auth);
      }
      // the collection: a Draft is never listed, asked for by state or not
      const auth = { headers: { 'X-WP-Nonce': nonce } };
      const all = await r.get('/wp-json/wp/v2/ci_event?per_page=100', auth);
      if (all.ok()) expect((await all.json()).map((e) => e.id)).not.toContain(draft.id);
      for (const q of ['?status=draft', '?status=draft&context=edit', '?context=edit']) {
        const res = await r.get('/wp-json/wp/v2/ci_event' + q, auth);
        expect([400, 401, 403], q + ' ' + res.status()).toContain(res.status());
      }
      expect((await (await r.get('/wp-json/ci/v1/events')).json()).map((e) => e.id)).not.toContain(draft.key);
    } finally {
      await u.ctx.close();
    }
  });

  test('an Event with a password shows only the password form, is out of the lists, sign-up and booking, and staff still see it on Sign-ups', async ({ browser, baseURL, page, request }) => {
    const title = 'Locked ' + uniq();
    const ev = await event(request, workshop(title, { password: 'e2e-door', content: '<!-- wp:paragraph --><p>Behind the door.</p><!-- /wp:paragraph -->' }));
    expect(ev.error).toBe('');
    const booked = await event(request, { title: 'Locked reviews ' + uniq(), date: day(14), from: '10:00', to: '14:00', type: 'reviews', loc: 'Art and Design 145', booking: '1', password: 'e2e-door' });
    expect(booked.error).toBe('');
    // its page: WordPress's password form, none of its facts or free area (theme event-page.php, cic_event_password_shown())
    await page.goto(ev.url);
    await expect(page.locator('#view form.post-password-form')).toHaveCount(1);
    await expect(page.locator('.ev-facts')).toHaveCount(0);
    await expect(page.locator('#view')).not.toContainText('Behind the door.');
    await expect(page.locator('#view')).not.toContainText('Art & Design Building, Room 145');
    // not in /ci/v1/events, nor in the page data of its type's list (CI.events)
    expect((await listed(request)).map((e) => e.id)).not.toContain(ev.key);
    await page.goto('/events/workshops/');
    expect(await page.evaluate(() => JSON.stringify((window.CI && window.CI.events) || []))).not.toContain(title);
    const u = await as(browser, baseURL, 'student');
    try {
      const h = { 'X-WP-Nonce': await restNonce(u.page) };
      // sign-up gives the closed answer (cic_signup_open_copy(), accounts/signups.php), and writes nothing
      const start = (await (await request.get('/wp-json/ci-e2e/v1/event-signups?id=' + ev.id)).json()).start;
      const r = await u.page.request.post('/wp-json/ci/v1/signups', { headers: h, data: { key: ev.key, ts: start } });
      expect([r.status(), (await r.json()).message]).toEqual([404, 'That event isn’t open for sign-up.']);
      expect((await (await request.get('/wp-json/ci-e2e/v1/event-signups?id=' + ev.id)).json()).rows).toEqual([]);
      // its Review Event takes no booking (cic_rev_rest_live(), reviews/rest.php)
      const er = await (await request.get('/wp-json/ci-e2e/v1/event-rev?id=' + booked.id)).json();
      expect(er.row, 'the Event has its Review Event').not.toBeNull();
      expect(er.live).toBe(false); // cic_event_rev_live(): not with a password (events/booking.php)
      const key = er.key;
      const b = await u.page.request.post('/wp-json/ci/v1/reviews/' + key + '/book', { headers: h, data: { reviewer: 1, slot: 1 } });
      // the live check's own words: past it, an unknown Reviewer gets 'No such reviewer at this event.' (the same 404 code)
      const bj = await b.json();
      expect([b.status(), bj.code, bj.message]).toEqual([404, 'cic_rev_none', 'No such review event.']);
    } finally {
      await u.ctx.close();
    }
    // staff's Sign-ups screen still lists it, so its people can be checked in
    const a = await as(browser, baseURL, 'admin');
    try {
      await a.page.goto('/wp-admin/admin.php?page=cic-events&tab=signups');
      await expect(a.page.locator('table.widefat tbody tr', { hasText: title })).toHaveCount(1);
    } finally {
      await a.ctx.close();
    }
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('two Events with the same title on the same day', async ({ request }) => {
    const title = 'Twin session ' + uniq();
    const a = await event(request, workshop(title));
    const b = await event(request, workshop(title, { from: '18:00', to: '19:00' }));
    expect(b.slug).toBe(a.slug + '-2');
    expect((await request.get(a.url)).status()).toBe(200);
    expect((await request.get(b.url)).status()).toBe(200);
  });

  test('a retitled Event\'s old address redirects', async ({ request }) => {
    const ev = await event(request, workshop('Before ' + uniq()));
    const moved = await event(request, { id: ev.id, title: 'After ' + uniq() });
    expect(moved.url).not.toBe(ev.url);
    expect(await head(request, ev.url)).toEqual({ status: 301, to: moved.url });
    expect((await request.get(moved.url)).status()).toBe(200);
  });

  test('a retyped Event\'s old address redirects', async ({ request }) => {
    const ev = await event(request, workshop('Changing rooms ' + uniq()));
    expect(pathOf(ev.url)).toBe('/events/workshops/' + ev.slug + '/');
    const moved = await event(request, { id: ev.id, type: 'speakers' });
    expect(moved.slug).toBe(ev.slug);
    expect(pathOf(moved.url)).toBe('/events/guest-speakers/' + ev.slug + '/');
    expect(await head(request, '/events/workshops/' + ev.slug + '/')).toEqual({ status: 301, to: moved.url });
  });

  test('on a site whose home address is in a folder, an Event\'s page is served at its address', async ({ request }) => {
    // the test site's home address seen as http://<host>/careers for these requests only (the helper's X-CI-Home-Folder)
    const folder = { headers: { 'X-CI-Home-Folder': 'careers' } };
    const title = 'In a folder ' + uniq();
    const ev = await event(request, workshop(title));
    const own = '/careers' + pathOf(ev.url);
    const r = await request.get(own, { ...folder, maxRedirects: 0 });
    expect(r.status(), 'not sent to itself').toBe(200);
    expect(await r.text()).toContain(title);
    // an Event reached under the wrong base still goes to its own address, in the folder
    const wrong = await request.get('/careers/events/' + ev.slug + '/', { ...folder, maxRedirects: 0 });
    expect(wrong.status()).toBe(301);
    expect(pathOf(wrong.headers().location || 'http://x/')).toBe(own);
    // and /?ci_event= goes to the dated address in the folder
    const q = await request.get('/careers/?ci_event=' + ev.slug, { ...folder, maxRedirects: 0 });
    expect(q.status()).toBe(301);
    expect(pathOf(q.headers().location || 'http://x/')).toBe(own);
  });

  test('a real page wins over an Event address', async ({ page }) => {
    const res = await page.goto('/events/workshops/');
    expect(res.status()).toBe(200);
    await expect(page.locator('#view h1').first()).toContainText('Workshops');
  });

  test('a Portfolio Reviews Event lives under Portfolio Reviews, and a Review Event\'s page still loads', async ({ page, request }) => {
    await request.post('/wp-json/ci-e2e/v1/rev-seed');
    const title = 'Portfolio drop-in ' + uniq();
    const ev = await event(request, { title, date: day(4), from: '15:00', to: '17:00', type: 'reviews' });
    expect(pathOf(ev.url)).toBe('/events/portfolio-reviews/' + ev.slug + '/');
    let res = await page.goto(ev.url);
    expect(res.status()).toBe(200);
    await expect(page.locator('h1')).toHaveText(title);
    await page.goto('/events/portfolio-reviews/');
    const rev = await page.locator('#view a[href*="/events/portfolio-reviews/"][href*="-20"]').evaluateAll((as) => as.map((a) => a.getAttribute('href')).find((h) => /portfolio-review-night/.test(h)));
    expect(rev).toBeTruthy();
    res = await page.goto(rev);
    expect(res.status()).toBe(200);
    await expect(page.locator('h1')).toContainText('Portfolio Review Night');
  });
});

test.describe('The lists', () => {
  test('the Portfolio Reviews page shows Review Events and Portfolio Reviews Events', async ({ page, request }) => {
    await request.post('/wp-json/ci-e2e/v1/rev-seed');
    const title = 'Review prep ' + uniq();
    const ev = await event(request, { title, date: day(5), from: '15:00', to: '16:00', type: 'reviews' });
    await page.goto('/events/portfolio-reviews/');
    const list = page.locator('#view .ev-list').first();
    const night = list.locator('article.ev', { hasText: 'Portfolio Review Night' }).first();
    const plain = list.locator('article.ev', { hasText: title }).first();
    await expect(night).toBeVisible();
    await expect(plain).toBeVisible();
    await expect(night.locator('a[href*="/events/portfolio-reviews/"][href*="-20"]')).toHaveCount(1);
    await expect(plain.locator('a', { hasText: 'Details' })).toHaveAttribute('href', ev.url);
  });

  test('an exhibition that is on shows "On now"', async ({ browser, baseURL, request }) => {
    const title = 'Senior show ' + uniq();
    await event(request, { title, date: day(-3), end_date: day(10), allday: '1', type: 'exhibitions', loc: 'Krannert Art Museum' });
    const u = await as(browser, baseURL, 'student'); // signed in, so a sign-up button would show if there were one
    try {
      await u.page.goto('/events/exhibitions/');
      const row = u.page.locator('#view article.ev', { hasText: title }).first();
      await expect(row).toBeVisible();
      await expect(row).toContainText(/On now, until/i);
      await expect(row.locator('[data-action=ev-signup]')).toHaveCount(0);
    } finally {
      await u.ctx.close();
    }
  });

  test('sign-up from the list respects the Event\'s limit', async ({ browser, baseURL, request }) => {
    const title = 'One seat ' + uniq();
    await event(request, workshop(title, { cap: 1 }));
    const signUp = async (who, want) => {
      const u = await as(browser, baseURL, who);
      try {
        await u.page.goto('/events/workshops/');
        const btn = u.page.locator('#view article.ev', { hasText: title }).first().locator('[data-action=ev-signup]');
        await expect(btn).toHaveText('Sign up');
        await btn.click();
        await expect(btn).toHaveText(want);
      } finally {
        await u.ctx.close();
      }
    };
    await signUp('student', '✓ Signed up');
    await signUp('student2', '✓ On the waitlist');
  });

  test('a student signs up from the list for a Portfolio Reviews Event', async ({ browser, baseURL, request }) => {
    const title = 'Review drop-in ' + uniq();
    await event(request, { title, date: day(6), from: '15:00', to: '16:00', type: 'reviews', signup: '1' });
    const u = await as(browser, baseURL, 'student');
    try {
      await u.page.goto('/events/portfolio-reviews/');
      const btn = u.page.locator('#view article.ev', { hasText: title }).first().locator('[data-action=ev-signup]');
      await expect(btn).toHaveText('Sign up');
      await btn.click();
      await expect(btn).toHaveText('✓ Signed up');
    } finally {
      await u.ctx.close();
    }
  });
});

test.describe('Staff', () => {
  test('the calendar settings screen is gone', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/wp-admin/admin.php?page=cic-events');
    const tabs = page.locator('.nav-tab-wrapper a.nav-tab');
    await expect(tabs.filter({ hasText: 'All events' })).toHaveCount(1);
    await expect(tabs.filter({ hasText: 'Calendar and event pages' })).toHaveCount(0);
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=calendar');
    await expect(page.locator('.nav-tab-wrapper a.nav-tab-active')).toHaveText('All events');
  });

  test('All events: the filters, the Trash link, and Restore bringing the page back', async ({ page, request }) => {
    const tag = uniq();
    const up = await event(request, workshop('Upcoming ' + tag));
    const talk = await event(request, { title: 'Talk ' + tag, date: day(2), from: '12:00', to: '13:00', type: 'speakers' });
    const past = await event(request, workshop('Past ' + tag, { date: day(-2) }));
    const draft = await event(request, workshop('Draft ' + tag, { status: 'draft' }));
    await login(page, 'admin');
    const rows = () => page.locator('table.widefat tbody tr').filter({ hasText: tag });
    // every page of the list (50 a page: a site that has run this before has many Events), then back to the first
    const titles = async () => {
      const start = page.url();
      const out = [];
      for (;;) {
        out.push(...(await rows().locator('td:nth-child(2) strong').allInnerTexts()));
        const next = page.locator('.tablenav-pages a', { hasText: 'Next' });
        if (!(await next.count())) break;
        await next.click();
      }
      if (page.url() !== start) await page.goto(start);
      return out.sort();
    };
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=events');
    expect(await titles()).toEqual(['Talk ' + tag, 'Upcoming ' + tag]);
    await page.locator('.subsubsub a', { hasText: 'Past' }).click();
    expect(await titles()).toEqual(['Past ' + tag]);
    await page.locator('.subsubsub a', { hasText: 'Drafts' }).click();
    expect(await titles()).toEqual(['Draft ' + tag]);
    await expect(rows().first()).toContainText('Draft');
    await page.locator('.subsubsub a', { hasText: /^All$/ }).click();
    expect(await titles()).toEqual(['Draft ' + tag, 'Past ' + tag, 'Talk ' + tag, 'Upcoming ' + tag]);
    await page.selectOption('#cic-ev-filter-type', 'speakers');
    await page.getByRole('button', { name: 'Filter' }).click();
    expect(await titles()).toEqual(['Talk ' + tag]);
    await expect(page.locator('.subsubsub a.current')).toHaveText('All');

    // trash the upcoming one from its editor: its page goes, a Trash link appears, and Restore brings both back
    expect(draft.id && past.id && talk.id).toBeTruthy();
    await page.goto('/wp-admin/post.php?post=' + up.id + '&action=edit');
    await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
    await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
    // the button is in the Event's settings sidebar: open it (older editors start with it closed)
    await page.evaluate(() => { const d = wp.data.dispatch('core/edit-post'); d && d.openGeneralSidebar && d.openGeneralSidebar('edit-post/document'); });
    // newer editors have a Move to trash button; older ones keep it in the post's Actions menu
    const trashBtn = page.getByRole('button', { name: 'Move to trash' }).first();
    const actions = page.locator('.editor-sidebar').getByRole('button', { name: /^Actions$/ }).first();
    await expect(trashBtn.or(actions).first()).toBeVisible();
    if (await trashBtn.isVisible()) await trashBtn.click();
    else {
      await actions.click();
      await page.getByRole('menuitem', { name: /Move to trash/i }).click();
    }
    // newer editors ask first
    const confirm = page.getByRole('dialog').getByRole('button', { name: /^(Move to trash|Trash)$/ });
    await Promise.race([page.waitForURL(/page=cic-events/), confirm.waitFor().then(() => confirm.click()).catch(() => {})]);
    await page.waitForURL(/page=cic-events/);
    expect((await request.get(up.url)).status()).toBe(404);
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=events');
    const trash = page.locator('.subsubsub a', { hasText: /^Trash \(\d+\)$/ });
    await expect(trash).toBeVisible();
    await trash.click();
    const trow = page.locator('#the-list tr', { hasText: 'Upcoming ' + tag });
    await expect(trow).toBeVisible();
    await trow.hover();
    await trow.locator('a', { hasText: 'Restore' }).click();
    await expect(page.locator('#message, .notice').filter({ hasText: /restored from the Trash/ })).toBeVisible();
    expect((await request.get(up.url)).status()).toBe(200);
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=events');
    expect(await titles()).toEqual(['Talk ' + tag, 'Upcoming ' + tag]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});

test.describe('Get involved on an Event Type page', () => {
  for (const [path, button, topic] of [['/events/guest-speakers/', 'Offer a talk', 'Other'], ['/events/field-trips/', 'Host a visit', 'Other']]) {
    test(path + ': "' + button + '" opens Contact with the topic "' + topic + '" selected', async ({ page }) => {
      const errs = watchErrors(page);
      await page.goto(path);
      await page.getByRole('button', { name: button }).click();
      await expect(page).toHaveURL(/\/contact\//);
      await expect(page.getByRole('button', { name: topic, exact: true })).toHaveAttribute('aria-pressed', 'true');
      expect(errs).toEqual([]);
    });
  }
});
