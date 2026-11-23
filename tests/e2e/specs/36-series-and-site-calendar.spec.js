// Events phase 4: Duplicate makes a linked Draft copy of an Event, and the copies are a Series (S1–S3); a Series is one
// entry on the lists and Other dates on each page (S4, S5), the Expo on Fairs & Events (S11); the Site calendar, Add to
// calendar and Subscribe (S6–S10, S12). Each test makes its own Events through the test helper (the Details box's own
// save) unless it says otherwise, and duplicates through the real buttons or /event-duplicate (cic_event_duplicate).
const { test, expect } = require('@playwright/test');
const { login, ourPhpErrors, watchErrors, restNonce, day, uniq } = require('../helpers');

const E2E = '/wp-json/ci-e2e/v1/';
const ALL = '/wp-admin/admin.php?page=cic-events&tab=events';
const REVIEWS = '/wp-admin/admin.php?page=cic-events&tab=reviews';
const DUPLICATED = 'Duplicated. Give this one its date, then publish it.';

/** Save an Event (make one, or with id change one) that must go through; returns { id, key, url, slug, thumb }. */
async function event(request, body) {
  const r = await request.post(E2E + 'event', { data: body });
  expect(r.ok(), await r.text()).toBeTruthy();
  const e = await r.json();
  expect(e.error).toBe('');
  return e;
}
/** Duplicate an Event as its Duplicate button does; returns the copy's { id, key }. */
async function duplicate(request, id) {
  const r = await (await request.post(E2E + 'event-duplicate', { data: { id } })).json();
  expect(r.error).toBeUndefined();
  return r;
}
/** Write sign-up rows for an Event, and/or read its rows and whether it is Cancelled. */
async function signups(request, id, rows) {
  const r = rows ? await request.post(E2E + 'event-signups', { data: { id, rows } }) : await request.get(E2E + 'event-signups?id=' + id);
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}
const rev = async (request, id) => (await request.get(E2E + 'event-rev?id=' + id)).json();
const exists = async (request, id) => (await (await request.get(E2E + 'post-exists?id=' + id)).json()).exists;
/** A REST request as the signed-in browser (with its nonce): { status, body }. */
async function rest(page, method, path, data) {
  const nonce = await restNonce(page);
  const r = await page.request.fetch('/wp-json' + path, { method, data, headers: { 'X-WP-Nonce': nonce } });
  return { status: r.status(), body: await r.json() };
}
/** Open an Event's block editor, with the Details box showing (newer editors fold the boxes into a pane below the content). */
async function editor(page, id) {
  if (id) await page.goto('/wp-admin/post.php?post=' + id + '&action=edit');
  await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
  await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
  const date = page.locator('#cic-ev-date');
  if (!(await date.isVisible())) {
    await page.getByRole('button', { name: /Meta Boxes/ }).first().focus();
    await page.keyboard.press('Enter');
  }
  await expect(date).toBeVisible();
}
/** The ID of the Event whose editor is open. */
const editing = (page) => page.evaluate(() => wp.data.select('core/editor').getCurrentPostId());
/** Press Publish, and Publish again on the check panel; wait for the post and the Details box to be saved. */
async function publish(page) {
  await page.locator('.editor-header, .edit-post-header').getByRole('button', { name: 'Publish', exact: true }).click();
  await page.locator('.editor-post-publish-panel').getByRole('button', { name: 'Publish', exact: true }).click();
  await page.waitForFunction(() => !wp.data.select('core/editor').isSavingPost() && !wp.data.select('core/edit-post').isSavingMetaBoxes());
}
/** Press a button that posts a form and lands on an Event's editor (another's, or this one again); returns that Event's ID. */
async function leaveFor(page, button) {
  const landed = page.waitForEvent('framenavigated', (f) => f === page.mainFrame() && /post\.php\?post=\d+&action=edit/.test(f.url()));
  await button.click();
  await landed;
  await page.waitForLoadState();
  return Number(new URL(page.url()).searchParams.get('post'));
}
/** The rows of All events (one view, optionally one Series) whose title is $title, on the first page of it that has any. */
async function rows(page, query, title) {
  await page.goto(ALL + query);
  for (;;) {
    const found = page.locator('table.widefat tbody tr').filter({ has: page.locator('td:nth-child(2) strong', { hasText: title }) });
    const next = page.locator('.tablenav-pages a', { hasText: 'Next' });
    if ((await found.count()) || !(await next.count())) return found;
    await next.click();
  }
}

test.describe('Duplicate and Series', () => {
  test('Duplicate on an Event with a sign-up, a limit and a photo: a Draft with the same facts and photo, the times of day, no date, nobody signed up, its own key; it publishes only with a date, at its own address', async ({ page, request }) => {
    const errs = watchErrors(page);
    const title = 'Portfolio clinic ' + uniq();
    const e = await event(request, { title, date: day(3), from: '16:00', to: '17:30', loc: 'Art & Design Building, Room 145', desc: 'Bring three pieces.', type: 'workshops', aud: 'S', cap: '12', link: 'https://example.com/more', link_label: 'Read more', content: '<!-- wp:paragraph --><p>Free area words.</p><!-- /wp:paragraph -->', photo: true });
    expect(e.thumb).toBeGreaterThan(0);
    await signups(request, e.id, [{ login: 'student', status: 'confirmed' }]);

    await login(page, 'admin');
    await editor(page, e.id);
    const copy = await leaveFor(page, page.locator('#cic_event_details').getByRole('button', { name: 'Duplicate', exact: true }));
    expect(copy).not.toBe(e.id);
    await editor(page);
    const box = page.locator('#cic_event_details');
    await expect(box.locator('.notice-success')).toHaveText(DUPLICATED);
    // a Draft with the title, free area and photo, the facts and the original's time of day, and no date
    const post = await page.evaluate(() => { const s = wp.data.select('core/editor'); return { status: s.getEditedPostAttribute('status'), title: s.getEditedPostAttribute('title'), content: s.getEditedPostContent(), photo: s.getEditedPostAttribute('featured_media') }; });
    expect(post).toMatchObject({ status: 'draft', title, photo: e.thumb });
    expect(post.content).toContain('Free area words.');
    await expect(page.locator('#cic-ev-date')).toHaveValue('');
    await expect(page.locator('#cic-ev-end-date')).toHaveValue('');
    await expect(page.locator('#cic-ev-from')).toHaveValue('16:00');
    await expect(page.locator('#cic-ev-to')).toHaveValue('17:30');
    await expect(page.locator('#cic-ev-loc')).toHaveValue('Art & Design Building, Room 145');
    await expect(page.locator('#cic-ev-desc')).toHaveValue('Bring three pieces.');
    await expect(page.locator('#cic-ev-type')).toHaveValue('workshops');
    await expect(page.locator('#cic-ev-aud')).toHaveValue('S');
    await expect(page.locator('#cic-ev-cap')).toHaveValue('12');
    await expect(page.locator('input[name="cic_ev[signup]"]')).toBeChecked();
    await expect(page.locator('input[name="cic_ev[allday]"]')).not.toBeChecked();
    await expect(page.locator('#cic-ev-link')).toHaveValue('https://example.com/more');
    await expect(page.locator('#cic-ev-link-label')).toHaveValue('Read more');
    // nothing is wrong with it: no refusal in the box or the editor
    await expect(box.locator('.notice-error')).toHaveCount(0);
    await expect(page.locator('.components-notice.is-error')).toHaveCount(0);
    // it is in the original's Series, and lists it
    await expect(box.locator('tr', { hasText: 'Series' }).locator('li')).toHaveText([/· Published$/]);
    // nobody signed up; the original keeps its person
    expect((await signups(request, copy)).rows).toEqual([]);
    expect((await signups(request, e.id)).rows.map((r) => r.status)).toEqual(['confirmed']);

    // publishing without a date is refused, and it stays a Draft with its times
    await publish(page);
    await expect(page.locator('.components-notice').filter({ hasText: 'This Event was not published: Give the event a date.' })).toBeVisible();
    expect(await page.evaluate(() => wp.data.select('core/editor').getEditedPostAttribute('status'))).toBe('draft');
    await page.reload();
    await editor(page);
    await expect(page.locator('#cic-ev-from')).toHaveValue('16:00');
    // with a date it publishes, at its own address
    await page.fill('#cic-ev-date', day(10));
    await publish(page);
    expect(await page.evaluate(() => wp.data.select('core/editor').getEditedPostAttribute('status'))).toBe('publish');
    const own = '/events/workshops/' + title.toLowerCase().replace(/ /g, '-') + '-' + day(10) + '/';
    const res = await page.goto(own);
    expect(res.status()).toBe(200);
    await expect(page.locator('h1')).toHaveText(title);
    const photo = await page.locator('.ev-photo img').getAttribute('src');
    await page.goto(e.url);
    expect(await page.locator('.ev-photo img').getAttribute('src')).toBe(photo);
    // its own sign-up key, never the original's
    const saved = await event(request, { id: copy });
    expect(saved.key).toMatch(/^[0-9a-f]{32}$/);
    expect(saved.key).not.toBe(e.key);
    expect(saved.url).not.toBe(e.url);
    expect(errs).toEqual([]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('duplicating a copy joins the same Series; All events shows the Series and filters by it; Unlink takes one out', async ({ page, request }) => {
    const title = 'Weekly drop-in ' + uniq();
    const a = await event(request, { title, date: day(4), from: '12:00', to: '13:00', type: 'workshops' });
    const b = await duplicate(request, a.id);
    await login(page, 'admin');
    // Duplicate on the copy's row in All events (Drafts) makes a third, in the same Series
    const draftRow = await rows(page, '&view=drafts', title);
    await expect(draftRow).toHaveCount(1);
    const c = await leaveFor(page, draftRow.getByRole('button', { name: 'Duplicate', exact: true }));
    await editor(page);
    await expect(page.locator('#cic_event_details .notice-success')).toHaveText(DUPLICATED);
    // a copy of a copy that has no date yet still has the first one's time of day
    await expect(page.locator('#cic-ev-date')).toHaveValue('');
    await expect(page.locator('#cic-ev-from')).toHaveValue('12:00');
    await expect(page.locator('#cic-ev-to')).toHaveValue('13:00');
    for (const id of [b.id, c]) expect(id).not.toBe(a.id);
    // All events: each copy says "3 dates", linking to the list of that Series alone, where all three say so
    const copies = await rows(page, '&view=drafts', title);
    await expect(copies).toHaveCount(2);
    await expect(copies.locator('td:nth-child(6)')).toHaveText(['3 dates', '3 dates']);
    await copies.first().locator('td:nth-child(6) a').click();
    expect(new URL(page.url()).searchParams.get('series')).toBe('s' + a.id);
    expect(new URL(page.url()).searchParams.get('view')).toBe('all');
    await expect(page.locator('table.widefat tbody tr')).toHaveCount(3);
    await expect(page.locator('table.widefat tbody tr td:nth-child(6)')).toHaveText(['3 dates', '3 dates', '3 dates']);
    await expect(page.locator('table.widefat tbody tr td:nth-child(2) strong')).toHaveText([title, title, title]);
    await expect(page.locator('form input[name="series"]')).toHaveValue('s' + a.id);
    // the original's Details box lists the others: the title when it differs, when, state
    const other = 'Evening drop-in ' + uniq();
    await event(request, { id: c, title: other });
    await editor(page, a.id);
    await expect(page.locator('#cic_event_details tr', { hasText: 'Series' }).locator('li')).toHaveText(['No date yet · Draft', other + ', No date yet · Draft']);
    // Unlink from this Series, on the third: it leaves; the others stay linked
    await editor(page, c);
    expect(await leaveFor(page, page.locator('#cic_event_details').getByRole('button', { name: 'Unlink from this Series' }))).toBe(c);
    await editor(page);
    await expect(page.locator('#cic_event_details .notice-success')).toHaveText('Unlinked from its Series.');
    await expect(page.locator('#cic_event_details').getByRole('button', { name: 'Unlink from this Series' })).toHaveCount(0);
    await page.goto(ALL + '&view=all&series=s' + a.id);
    await expect(page.locator('table.widefat tbody tr td:nth-child(2) strong')).toHaveText([title, title]);
    await expect(page.locator('table.widefat tbody tr td:nth-child(6)')).toHaveText(['2 dates', '2 dates']);
    await expect((await rows(page, '&view=drafts', other)).locator('td:nth-child(6)')).toHaveText('—');
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('the original of a Series, unlinked and duplicated again, starts a new Series of two; the other two stay together', async ({ page, request }) => {
    const title = 'Studio hours ' + uniq();
    const a = await event(request, { title, date: day(7), from: '15:00', to: '16:00', type: 'workshops' });
    const b = await duplicate(request, a.id);
    const c = await duplicate(request, a.id);
    await login(page, 'admin');
    await editor(page, a.id);
    expect(await leaveFor(page, page.locator('#cic_event_details').getByRole('button', { name: 'Unlink from this Series' }))).toBe(a.id);
    const d = await duplicate(request, a.id);
    // the new pair: its own Series, named after the new copy (s<a> is still the old one's)
    await page.goto(ALL + '&view=all&series=s' + d.id);
    await expect(page.locator('table.widefat tbody tr td:nth-child(2) strong')).toHaveText([title, title]);
    await expect(page.locator('table.widefat tbody tr td:nth-child(6)')).toHaveText(['2 dates', '2 dates']);
    await editor(page, a.id);
    await expect(page.locator('#cic_event_details tr', { hasText: 'Series' }).locator('li')).toHaveCount(1);
    await expect(page.locator('#cic_event_details tr', { hasText: 'Series' }).locator('a')).toHaveAttribute('href', new RegExp('post=' + d.id + '&'));
    // the other two still show each other, and only each other
    await page.goto(ALL + '&view=all&series=s' + a.id);
    await expect(page.locator('table.widefat tbody tr td:nth-child(6)')).toHaveText(['2 dates', '2 dates']);
    await editor(page, b.id);
    await expect(page.locator('#cic_event_details tr', { hasText: 'Series' }).locator('a')).toHaveAttribute('href', new RegExp('post=' + c.id + '&'));
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('Duplicate and Unlink are POSTs with their own Event\'s nonce, for staff only', async ({ page, browser, baseURL, request }) => {
    const title = 'Guarded ' + uniq();
    const a = await event(request, { title, date: day(5), from: '09:00', to: '10:00' });
    const b = await event(request, { title: 'Other ' + uniq(), date: day(5), from: '09:00', to: '10:00' });
    const drafts = async () => (await rows(page, '&view=drafts', title)).count(); // a copy would be a Draft
    await login(page, 'admin');
    expect(await drafts()).toBe(0);
    for (const act of ['duplicate', 'unlink']) {
      // never from a link
      expect((await page.request.get('/wp-admin/admin-post.php?action=cic_event_' + act + '&id=' + a.id)).status()).toBe(405);
      // another Event's nonce does not do
      const rn = await restNonce(page);
      const other = (await (await page.request.get(E2E + 'nonce?action=cic_event_' + act + '_' + b.id, { headers: { 'X-WP-Nonce': rn } })).json()).nonce;
      const forged = await page.request.post('/wp-admin/admin-post.php', { form: { action: 'cic_event_' + act, id: String(a.id), _wpnonce: other }, maxRedirects: 0 });
      expect(forged.status()).toBe(403);
    }
    expect(await drafts()).toBe(0);
    // a student is not staff
    const ctx = await browser.newContext({ baseURL });
    const student = await ctx.newPage();
    await login(student, 'student');
    const rn = await restNonce(student);
    const own = (await (await student.request.get(E2E + 'nonce?action=cic_event_duplicate_' + a.id, { headers: { 'X-WP-Nonce': rn } })).json()).nonce;
    const r = await student.request.post('/wp-admin/admin-post.php', { form: { action: 'cic_event_duplicate', id: String(a.id), _wpnonce: own }, maxRedirects: 0 });
    expect(r.status()).toBe(500); // wp_die
    expect(await r.text()).toContain('You can’t duplicate Events.');
    // nor unlink one from its Series, with their own nonce for it (events/series.php: the nonce, then wp_die, 500)
    await duplicate(request, b.id); // b and its copy share a Series
    const seriesOf = async (id) => (await (await request.get(E2E + 'event-signups?id=' + id)).json()).series;
    const was = await seriesOf(b.id);
    expect(was).toMatch(/^s\d+$/);
    const ownU = (await (await student.request.get(E2E + 'nonce?action=cic_event_unlink_' + b.id, { headers: { 'X-WP-Nonce': rn } })).json()).nonce;
    const u = await student.request.post('/wp-admin/admin-post.php', { form: { action: 'cic_event_unlink', id: String(b.id), _wpnonce: ownU }, maxRedirects: 0 });
    expect(u.status()).toBe(500); // wp_die
    expect(await u.text()).toContain('You can’t change Events.');
    expect(await seriesOf(b.id)).toBe(was);
    await ctx.close();
    expect(await drafts()).toBe(0);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a copy of a Cancelled Event is a Draft and not Cancelled; deleting the original keeps the shared photo', async ({ page, request }) => {
    const title = 'Called off talk ' + uniq();
    const e = await event(request, { title, date: day(6), from: '18:00', to: '19:00', type: 'speakers', photo: true });
    expect((await (await request.post(E2E + 'event-cancel', { data: { id: e.id } })).json())).toEqual({ mailed: 0 });
    await login(page, 'admin');
    const row = await rows(page, '&view=cancelled', title);
    const copy = await leaveFor(page, row.getByRole('button', { name: 'Duplicate', exact: true }));
    await editor(page);
    await expect(page.locator('#cic_event_details .notice-success')).toHaveText(DUPLICATED);
    await expect(page.locator('#cic_event_details')).not.toContainText('Cancelled on');
    expect(await page.evaluate(() => wp.data.select('core/editor').getEditedPostAttribute('status'))).toBe('draft');
    expect((await signups(request, copy)).cancelled).toBe(false);
    // given a date it is an ordinary Published Event, on the public list
    const pub = await event(request, { id: copy, date: day(13), from: '18:00', to: '19:00', status: 'publish' }); // the times its form shows
    expect((await signups(request, copy)).cancelled).toBe(false);
    expect((await (await request.get('/wp-json/ci/v1/events')).json()).map((x) => x.id)).toContain(pub.key); // listed by its own key
    expect(pub.thumb).toBe(e.thumb);
    // the original goes for good; the photo it was uploaded to stays, and the copy still shows it
    expect((await rest(page, 'DELETE', '/wp/v2/ci_event/' + e.id)).status).toBe(200);
    expect((await rest(page, 'DELETE', '/wp/v2/ci_event/' + e.id + '?force=true')).status).toBe(200);
    expect(await exists(request, e.id)).toBe(false);
    expect(await exists(request, e.thumb)).toBe(true);
    await page.goto(pub.url);
    await expect(page.locator('.ev-photo img')).toHaveAttribute('src', /ci-e2e-event-/);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a copy of an Event with booking and a Reviewer has booking on and nobody; published, its Review Event has the original\'s settings but not its Zoom link', async ({ page, request }) => {
    const title = 'Spring reviews ' + uniq();
    const e = await event(request, { title, date: day(14), from: '10:00', to: '14:00', type: 'reviews', loc: 'Art and Design 145', booking: '1' });
    const orig = (await rev(request, e.id)).row;
    expect(orig).toBeTruthy();
    await login(page, 'admin');
    await page.goto(REVIEWS + '&ev=' + orig.id);
    await page.fill('#rev-len', '30');
    await page.selectOption('#rev-format', 'hybrid');
    await page.fill('#rev-zoom', 'https://illinois.zoom.us/j/5550001');
    await page.getByRole('button', { name: 'Save settings' }).click();
    await expect(page.locator('.notice-success')).toContainText('Saved');
    const seeded = await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } });
    expect(seeded.ok(), await seeded.text()).toBeTruthy();
    expect((await rev(request, e.id)).counts).toMatchObject({ reviewers: 1, sessions: 1 });

    const copy = (await duplicate(request, e.id)).id;
    // a Draft with booking on, and no Review Event until it is Published (B1)
    expect((await rev(request, copy)).row).toBeNull();
    await editor(page, copy);
    await expect(page.locator('input[name="cic_ev[booking]"]')).toBeChecked();
    await expect(page.locator('#cic_event_details')).toContainText('Publish the Event to set up its Reviewers and Slots.');
    await expect(page.locator('#cic-ev-from')).toHaveValue('10:00');
    await expect(page.locator('#cic-ev-to')).toHaveValue('14:00');
    // published with a date: its own Review Event, with nobody on it, the original's Slot length and format
    await event(request, { id: copy, date: day(21), from: '10:00', to: '14:00', status: 'publish' }); // the times its form shows
    const made = await rev(request, copy);
    expect(made.row).toMatchObject({ uid: 'event-' + copy, status: 'active' });
    expect(made.row.id).not.toBe(orig.id);
    expect(made.counts).toEqual({ reviewers: 0, sessions: 0, upcoming: 0, waitlist: 0, people: 0 });
    await page.goto(REVIEWS + '&ev=' + made.row.id);
    await expect(page.locator('#rev-len')).toHaveValue('30');
    await expect(page.locator('#rev-format')).toHaveValue('hybrid');
    await expect(page.locator('#rev-zoom')).toHaveValue('');
    // the original keeps its Reviewer and session
    expect((await rev(request, e.id)).counts).toMatchObject({ reviewers: 1, sessions: 1 });
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});

test.describe('A Series on the lists', () => {
  /** A signed-in browser of its own. */
  async function as(browser, baseURL, who) {
    const ctx = await browser.newContext({ baseURL });
    const p = await ctx.newPage();
    await login(p, who);
    return { ctx, page: p };
  }
  /** A Published workshop on day(days[0]) and, duplicated from it and published, one more of its Series on each other day. */
  async function series(request, title, days, more = {}) {
    const first = await event(request, { title, date: day(days[0]), from: '16:00', to: '17:00', loc: 'Room 145', type: 'workshops', ...more });
    const out = [first];
    for (const n of days.slice(1)) {
      const c = await duplicate(request, first.id);
      out.push(await event(request, { id: c.id, date: day(n), from: '16:00', to: '17:00', status: 'publish' }));
    }
    return out;
  }
  /** "Feb 9" for day(n), as the lists write a date. */
  const label = (n) => new Date(day(n) + 'T12:00:00Z').toLocaleDateString('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' });
  const onType = (page, title) => page.locator('#view .ev-list article.ev', { hasText: title });
  const onAll = (page, title) => page.locator('#ev-list article.ev', { hasText: title });
  /** The dates an entry lists: [ text, href ]. */
  const datesOf = (entry) => entry.locator('.ev-dates a').evaluateAll((as) => as.map((a) => [a.textContent, a.href]));
  const othersOf = (page) => page.locator('#view .ev-others li a').evaluateAll((as) => as.map((a) => [a.textContent, a.href]));
  const unlink = async (page, id) => {
    await editor(page, id);
    expect(await leaveFor(page, page.locator('#cic_event_details').getByRole('button', { name: 'Unlink from this Series' }))).toBe(id);
  };

  test('a Series of three is one entry with its three dates, each linking to its own page; signing up from it signs up for the first only', async ({ browser, baseURL, page, request }) => {
    const title = 'Series three ' + uniq();
    const [a, b, c] = await series(request, title, [8, 15, 22]);
    const errs = watchErrors(page);
    for (const [path, entry] of [['/events/workshops/', onType], ['/events/', onAll]]) {
      await page.goto(path);
      await expect(entry(page, title), path).toHaveCount(1);
      expect(await datesOf(entry(page, title)), path).toEqual([[label(8), a.url], [label(15), b.url], [label(22), c.url]]);
      await expect(entry(page, title).locator('.ev-dates')).not.toContainText('more');
    }
    // the list's API has the Series once, led by its first Event
    const api = (await (await request.get('/wp-json/ci/v1/events')).json()).filter((x) => x.t === title);
    expect(api.map((x) => [x.id, x.dates.length, x.more])).toEqual([[a.key, 3, 0]]);
    expect(errs).toEqual([]);

    const u = await as(browser, baseURL, 'student');
    try {
      await u.page.goto('/events/workshops/');
      const btn = onType(u.page, title).locator('[data-action=ev-signup]');
      await expect(btn).toHaveAttribute('data-key', a.key);
      await btn.click();
      await expect(btn).toHaveText('✓ Signed up');
      expect((await signups(request, a.id)).rows.map((r) => r.status)).toEqual(['confirmed']);
      expect((await signups(request, b.id)).rows).toEqual([]);
      expect((await signups(request, c.id)).rows).toEqual([]);
    } finally {
      await u.ctx.close();
    }
    // each Event's page lists the others, earliest first, linking to their pages
    for (const [me, others] of [[a, [b, c]], [b, [a, c]], [c, [a, b]]]) {
      await page.goto(me.url);
      await expect(page.locator('#view .ev-others h2')).toHaveText('Other dates');
      expect((await othersOf(page)).map((x) => x[1])).toEqual(others.map((o) => o.url));
    }
    await page.goto(a.url);
    expect((await othersOf(page))[0][0]).toContain(label(15));
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a Series of five shows three dates and "and 2 more"', async ({ page, request }) => {
    const title = 'Series five ' + uniq();
    const ev = await series(request, title, [9, 16, 23, 30, 37]);
    await page.goto('/events/workshops/');
    await expect(onType(page, title)).toHaveCount(1);
    expect(await datesOf(onType(page, title))).toEqual([[label(9), ev[0].url], [label(16), ev[1].url], [label(23), ev[2].url]]);
    await expect(onType(page, title).locator('.ev-dates')).toHaveText(label(9) + ', ' + label(16) + ', ' + label(23) + ' and 2 more');
    await page.goto(ev[4].url);
    expect((await othersOf(page)).map((x) => x[1])).toEqual(ev.slice(0, 4).map((o) => o.url));
  });

  test('an unlinked Event is its own entry again; a Cancelled or Draft member is in no dates and no Other dates; cancelling one of the last two that fold leaves an ordinary entry', async ({ page, request }) => {
    const title = 'Series unlink ' + uniq();
    const [a, b, c, d, e] = await series(request, title, [10, 17, 24, 31, 38]);
    await login(page, 'admin');
    await unlink(page, b.id);
    expect((await request.post(E2E + 'event-cancel', { data: { id: d.id } })).ok()).toBeTruthy();
    await event(request, { id: e.id, status: 'draft' });
    await page.goto('/events/workshops/');
    await expect(onType(page, title)).toHaveCount(2);
    expect(await datesOf(onType(page, title).first())).toEqual([[label(10), a.url], [label(24), c.url]]);
    await expect(onType(page, title).nth(1).locator('.ev-dates')).toHaveCount(0);
    await expect(onType(page, title).nth(1).locator('a[href="' + b.url + '"]')).toHaveCount(1);
    await page.goto(a.url);
    expect((await othersOf(page)).map((x) => x[1])).toEqual([c.url]);
    await page.goto(b.url);
    await expect(page.locator('#view .ev-others')).toHaveCount(0);
    // the Cancelled one's own page lists the live ones; no page lists it or the Draft
    await page.goto(d.url);
    expect((await othersOf(page)).map((x) => x[1])).toEqual([a.url, c.url]);
    await page.goto(c.url);
    expect((await othersOf(page)).map((x) => x[1])).toEqual([a.url]);
    // cancelling one of the two that still fold leaves the other an ordinary entry, and its date leaves Other dates
    expect((await request.post(E2E + 'event-cancel', { data: { id: c.id } })).ok()).toBeTruthy();
    await page.goto('/events/workshops/');
    await expect(onType(page, title)).toHaveCount(2);
    await expect(onType(page, title).locator('.ev-dates')).toHaveCount(0);
    await expect(onType(page, title).first().locator('a[href="' + a.url + '"]')).not.toHaveCount(0);
    await expect(page.locator('#view a[href="' + c.url + '"]')).toHaveCount(0);
    await page.goto(a.url);
    await expect(page.locator('#view .ev-others')).toHaveCount(0);
    await page.goto(d.url);
    expect((await othersOf(page)).map((x) => x[1])).toEqual([a.url]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('members with different Event Types fold only within each list', async ({ page, request }) => {
    const title = 'Series types ' + uniq();
    const [a, b, was] = await series(request, title, [11, 18, 25]);
    const c = await event(request, { id: was.id, type: 'speakers' });
    await page.goto('/events/workshops/');
    await expect(onType(page, title)).toHaveCount(1);
    expect(await datesOf(onType(page, title))).toEqual([[label(11), a.url], [label(18), b.url]]);
    await page.goto('/events/guest-speakers/');
    await expect(onType(page, title)).toHaveCount(1);
    await expect(onType(page, title).locator('.ev-dates')).toHaveCount(0);
    await page.goto('/events/');
    await expect(onAll(page, title)).toHaveCount(2);
    expect(await datesOf(onAll(page, title).first())).toEqual([[label(11), a.url], [label(18), b.url]]);
    await expect(onAll(page, title).nth(1).locator('.ev-dates')).toHaveCount(0);
    // a Series is one Series on an Event's page, whatever its Type
    await page.goto(c.url);
    expect((await othersOf(page)).map((x) => x[1])).toEqual([a.url, b.url]);
  });

  test('members for different audiences fold only within each audience: each chip shows its own Events and dates', async ({ page, request }) => {
    const title = 'Series audiences ' + uniq();
    const [a, was, c] = await series(request, title, [12, 19, 26], { aud: 'S' });
    const b = await event(request, { id: was.id, aud: 'P' });
    const chip = (v) => page.locator('button[data-action=ev-aud][data-v="' + v + '"]');
    await page.goto('/events/');
    await expect(onAll(page, title)).toHaveCount(2);
    await chip('Partners').click();
    await expect(chip('Partners')).toHaveAttribute('aria-pressed', 'true');
    await expect(onAll(page, title)).toHaveCount(1);
    await expect(onAll(page, title).locator('a[href="' + b.url + '"]')).toHaveCount(1);
    await expect(onAll(page, title).locator('.ev-dates')).toHaveCount(0);
    await chip('Students').click();
    await expect(chip('Students')).toHaveAttribute('aria-pressed', 'true');
    await expect(onAll(page, title)).toHaveCount(1);
    expect(await datesOf(onAll(page, title))).toEqual([[label(12), a.url], [label(26), c.url]]);
    await expect(onAll(page, title).locator('a[href="' + b.url + '"]')).toHaveCount(0);
    // an Event's page lists the whole Series, whoever each date is for
    await page.goto(a.url);
    expect((await othersOf(page)).map((x) => x[1])).toEqual([b.url, c.url]);
  });

  test('a Reviewer who saves and copies on one date of a Series with booking is signed up on its other live dates at the same times of day; a time that is no Slot there is skipped; an unlinked or Cancelled member is left alone', async ({ browser, baseURL, page, request }) => {
    const title = 'Series reviews ' + uniq();
    const [a, b, was, d, e] = await series(request, title, [20, 27, 34, 41, 48], { type: 'reviews', booking: '1' });
    const c = await event(request, { id: was.id, from: '16:20', to: '17:00' }); // 4:00 pm is no Slot on this one
    await login(page, 'admin');
    await unlink(page, d.id);
    expect((await request.post(E2E + 'event-cancel', { data: { id: e.id } })).ok()).toBeTruthy();
    for (const x of [a, b, c, d, e]) expect((await rev(request, x.id)).row, x.url).toBeTruthy();
    const clock = (ts) => new Date(ts * 1000).toLocaleTimeString('en-US', { timeZone: 'America/Chicago', hour: 'numeric', minute: '2-digit' });
    const times = async (x) => (await rev(request, x.id)).reviewers.map((r) => r.slots.map(clock));
    const r = await as(browser, baseURL, 'reviewer');
    try {
      await r.page.goto(a.url);
      await r.page.locator('.rev-volunteer').click();
      await r.page.locator('#rev-form .chip').first().click();
      await r.page.locator('#rev-form [type=submit]').click();
      await expect(r.page.locator('.rev-mine')).toContainText("You're reviewing");
      await r.page.locator('.rev-slots label', { hasText: '4:00 pm' }).locator('input').check();
      await r.page.locator('.rev-slots label', { hasText: '4:40 pm' }).locator('input').check();
      // the page offers the copy, counting the other live dates of the Series: b and c
      const rid = (await (await request.get(E2E + 'rev-reviewer?email=reviewer@illinois.edu&event=' + (await rev(request, a.id)).row.id)).json()).id;
      expect(rid).toBeGreaterThan(0);
      expect((await rest(r.page, 'GET', '/ci/v1/reviews/reviewer/' + rid)).body.mine.copies).toBe(2);
      await r.page.locator('.rev-copy').click();
      await expect(r.page.locator('.rev-saved')).toHaveText('Saved. You’re also signed up for 2 other dates.');
      expect(await times(a)).toEqual([['4:00 PM', '4:40 PM']]);
      expect(await times(b)).toEqual([['4:00 PM', '4:40 PM']]);
      expect(await times(c)).toEqual([['4:40 PM']]);
      expect(await times(d)).toEqual([]);
      expect(await times(e)).toEqual([]);
      // on the next date they are reviewing, with those times ticked, and nothing is left to copy to
      await r.page.goto(b.url);
      await expect(r.page.locator('.rev-mine')).toContainText("You're reviewing at this event.");
      await expect(r.page.locator('.rev-slots input:checked')).toHaveCount(2);
      await expect(r.page.locator('.rev-copy')).toHaveCount(0);
    } finally {
      await r.ctx.close();
    }
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a public Expo is on Fairs & Events once, linking to the Expo page, with no sign-up; not on a type page or the home page', async ({ browser, baseURL, request }) => {
    expect((await request.post(E2E + 'expo-seed')).ok()).toBeTruthy();
    const expo = (await (await request.get('/wp-json/ci/v1/events')).json()).filter((x) => x.type === 'expo');
    expect(expo).toHaveLength(1);
    expect(expo[0]).toMatchObject({ id: '', signup: false, page: '', t: 'Illinois Design Expo (e2e)', loc: 'Krannert Center' });
    expect(new URL(expo[0].url).pathname).toBe('/events/illinois-design-expo/');
    const u = await as(browser, baseURL, 'student');
    try {
      const errs = watchErrors(u.page);
      await u.page.goto('/events/');
      const entry = onAll(u.page, 'Illinois Design Expo (e2e)');
      await expect(entry).toHaveCount(1);
      await expect(entry.locator('a')).toHaveCount(1);
      await expect(entry.locator('a')).toHaveAttribute('href', expo[0].url);
      await expect(entry.locator('[data-action=ev-signup]')).toHaveCount(0);
      await expect(entry).not.toContainText('Sign in to sign up');
      for (const path of ['/events/workshops/', '/events/portfolio-reviews/']) {
        await u.page.goto(path);
        await expect(u.page.locator('#view .ev-list').first(), path).toBeVisible();
        await expect(onType(u.page, 'Illinois Design Expo (e2e)'), path).toHaveCount(0);
      }
      await u.page.goto('/');
      await expect(u.page.locator('#view .dcard', { hasText: 'Illinois Design Expo (e2e)' })).toHaveCount(0);
      expect(errs).toEqual([]);
    } finally {
      await u.ctx.close();
    }
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});

test.describe('The Site calendar', () => {
  const CAL = '/site-calendar.ics';
  /** The calendar text read as a calendar app reads it: lines unfolded, each split into its name, parameters and value. */
  function parseCal(text) {
    const cal = { props: {}, events: [] };
    let cur = null;
    for (const line of text.replace(/\r\n[ \t]/g, '').split('\r\n')) {
      if (line === '') continue;
      const colon = line.indexOf(':'), semi = line.indexOf(';');
      const end = semi > -1 && semi < colon ? semi : colon;
      const name = line.slice(0, end), params = line.slice(end, colon), value = line.slice(colon + 1);
      if (name === 'BEGIN' && value === 'VEVENT') { cur = {}; cal.events.push(cur); continue; }
      if (name === 'END' && value === 'VEVENT') { cur = null; continue; }
      const into = cur || cal.props;
      (into[name] = into[name] || []).push({ params, value });
    }
    return cal;
  }
  /** A calendar text value with its escapes undone. */
  const text = (v) => v.replace(/\\([\\;,nN])/g,(m, c) => (c === 'n' || c === 'N' ? '\n' : c));
  const one = (ev, name) => (ev[name] || []).map((p) => p.value);
  /** The calendar as anyone reads it: { res, raw, cal }. */
  async function calendar(request, path = CAL) {
    const res = await request.get(path);
    const raw = await res.text();
    return { res, raw, cal: parseCal(raw) };
  }
  /** The entries whose UID is $uid. */
  const byUid = (cal, uid) => cal.events.filter((e) => one(e, 'UID')[0] === uid);
  /** day(n) as a calendar DATE value. */
  const ymd = (n) => day(n).replace(/-/g, '');
  /** YYYY-MM-DD and HH:MM in Chicago as a calendar UTC value. */
  function utc(date, hm) {
    const [y, m, d] = date.split('-').map(Number), [h, mi] = hm.split(':').map(Number);
    for (const off of [5, 6]) {
      const t = new Date(Date.UTC(y, m - 1, d, h + off, mi));
      const back = t.toLocaleString('sv-SE', { timeZone: 'America/Chicago', hour12: false }).slice(0, 16);
      if (back === date + ' ' + hm) return t.toISOString().replace(/[-:]/g, '').replace(/\.\d+Z$/, 'Z');
    }
    throw new Error('No such Chicago time: ' + date + ' ' + hm);
  }
  const unixUtc = (ts) => new Date(ts * 1000).toISOString().replace(/[-:]/g, '').replace(/\.\d+Z$/, 'Z');

  test('the address answers with the calendar: its type and cache, lines of at most 75 bytes ending CRLF; each Published Event once with its page; no Draft, scheduled or trashed Event, no free area, nobody signed up', async ({ page, baseURL, request }) => {
    const host = new URL(baseURL).hostname;
    const tag = uniq();
    const pub = await event(request, { title: 'Calendar workshop ' + tag, date: day(6), from: '16:00', to: '17:30', loc: 'Room 145', desc: 'Bring <b>three</b> pieces &amp; a pen.', type: 'workshops', content: '<!-- wp:paragraph --><p>Free area secret ' + tag + '</p><!-- /wp:paragraph -->' });
    await signups(request, pub.id, [{ login: 'student', status: 'confirmed' }]);
    const draft = await event(request, { title: 'Calendar draft ' + tag, status: 'draft', date: day(7), from: '10:00', to: '11:00', type: 'workshops' });
    const future = new Date(Date.now() + 3 * 86400000).toISOString().slice(0, 19).replace('T', ' ');
    await event(request, { title: 'Calendar scheduled ' + tag, status: 'future', date_gmt: future, date: day(8), from: '10:00', to: '11:00', type: 'workshops' });
    // two that were in it (read once, so it is cached) leave it: one put back to Draft, one moved to the Trash
    const back = await event(request, { title: 'Calendar unpublished ' + tag, date: day(9), from: '10:00', to: '11:00', type: 'workshops' });
    const gone = await event(request, { title: 'Calendar trashed ' + tag, date: day(9), from: '12:00', to: '13:00', type: 'workshops' });
    const before = (await calendar(request)).cal;
    expect(byUid(before, back.key + '@' + host)).toHaveLength(1);
    expect(byUid(before, gone.key + '@' + host)).toHaveLength(1);
    await event(request, { id: back.id, status: 'draft' });
    await login(page, 'admin');
    expect((await rest(page, 'DELETE', '/wp/v2/ci_event/' + gone.id)).status).toBe(200);

    const { res, raw, cal } = await calendar(request);
    expect(res.status()).toBe(200);
    expect(res.headers()['content-type']).toBe('text/calendar; charset=utf-8');
    expect(res.headers()['cache-control']).toBe('public, max-age=900');
    expect(res.headers()['x-robots-tag']).toBe('noindex');
    expect(res.headers()['x-content-type-options']).toBe('nosniff');
    expect(raw.endsWith('\r\n')).toBeTruthy();
    expect(raw.replace(/\r\n/g, '')).not.toMatch(/[\r\n]/);
    const long = raw.split('\r\n').filter((l) => Buffer.byteLength(l, 'utf8') > 75);
    expect(long).toEqual([]);
    expect(one(cal.props, 'X-WR-CALNAME')[0]).toMatch(/ events$/);
    expect(one(cal.props, 'REFRESH-INTERVAL')).toEqual(['PT1H']);
    // the Published one, once, with its page and its own times
    const mine = byUid(cal, pub.key + '@' + host);
    expect(mine).toHaveLength(1);
    expect(one(mine[0], 'URL')).toEqual([pub.url]);
    expect(one(mine[0], 'SUMMARY').map(text)).toEqual(['Calendar workshop ' + tag]);
    expect(one(mine[0], 'DTSTART')).toEqual([utc(day(6), '16:00')]);
    expect(one(mine[0], 'DTEND')).toEqual([utc(day(6), '17:30')]);
    expect(one(mine[0], 'LOCATION').map(text)).toEqual(['Room 145']);
    expect(one(mine[0], 'DESCRIPTION').map(text)).toEqual(['Bring three pieces & a pen.\n\n' + pub.url]);
    // every Published Event is there once: no UID twice
    const uids = cal.events.map((e) => one(e, 'UID')[0]);
    expect(uids.length).toBe(new Set(uids).size);
    expect(byUid(cal, back.key + '@' + host)).toHaveLength(0);
    expect(byUid(cal, gone.key + '@' + host)).toHaveLength(0);
    expect(draft.id).toBeGreaterThan(0);
    for (const t of ['Calendar draft ', 'Calendar scheduled ', 'Calendar unpublished ', 'Calendar trashed ']) {
      expect(cal.events.filter((e) => one(e, 'SUMMARY').map(text).join('') === t + tag), t).toHaveLength(0);
      expect(raw).not.toContain(t + tag);
    }
    expect(raw).not.toContain('Free area secret');
    expect(raw).not.toContain('Ada Student');
    expect(raw).not.toContain('student@illinois.edu');
    // the plain form of the address answers the same
    const plain = await calendar(request, '/?ci_calendar=1');
    expect(plain.res.headers()['content-type']).toBe('text/calendar; charset=utf-8');
    expect(byUid(plain.cal, pub.key + '@' + host)).toHaveLength(1);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a hostile title is one SUMMARY; a change of time keeps the UID with the new time; Cancel marks it CANCELLED; all-day and multi-day Events are dates', async ({ baseURL, request }) => {
    const host = new URL(baseURL).hostname;
    const tag = uniq();
    // two backslashes reach WordPress, which takes one off as it saves (wp_unslash): the title has one
    const e = await event(request, { title: 'Meet, greet; repeat\\\\now\nEND:VEVENT ✨ ' + tag, date: day(10), from: '16:00', to: '17:00', type: 'workshops' });
    let { cal } = await calendar(request);
    let mine = byUid(cal, e.key + '@' + host);
    expect(mine).toHaveLength(1);
    expect(mine[0].SUMMARY).toHaveLength(1);
    expect(text(mine[0].SUMMARY[0].value)).toBe('Meet, greet; repeat\\now\nEND:VEVENT ✨ ' + tag);
    expect(cal.events.filter((x) => (x.SUMMARY || []).some((s) => text(s.value).includes(tag)))).toHaveLength(1);

    await event(request, { id: e.id, date: day(11), from: '09:30', to: '10:15' });
    ({ cal } = await calendar(request));
    mine = byUid(cal, e.key + '@' + host);
    expect(mine).toHaveLength(1);
    expect(one(mine[0], 'DTSTART')).toEqual([utc(day(11), '09:30')]);
    expect(one(mine[0], 'DTEND')).toEqual([utc(day(11), '10:15')]);
    expect(one(mine[0], 'STATUS')).toEqual(['CONFIRMED']);

    // cancelled a day ago (the cancel and the Event's last change put back a day), so the Restore below is plainly later
    expect((await request.post(E2E + 'event-cancel', { data: { id: e.id, ago: 86400 } })).ok()).toBeTruthy();
    ({ cal } = await calendar(request));
    mine = byUid(cal, e.key + '@' + host);
    expect(mine).toHaveLength(1);
    expect(one(mine[0], 'STATUS')).toEqual(['CANCELLED']);
    // Restore (nobody was told) makes it CONFIRMED again, stamped strictly later than the cancel: a subscriber's app takes
    // the change (with the Restore's stamp left out, the entry would fall back to the day-old last change)
    const stampCancelled = one(mine[0], 'LAST-MODIFIED')[0];
    const stampMs = (v) => Date.UTC(+v.slice(0, 4), +v.slice(4, 6) - 1, +v.slice(6, 8), +v.slice(9, 11), +v.slice(11, 13), +v.slice(13, 15));
    expect(stampMs(stampCancelled)).toBeLessThan(Date.now() - 23 * 3600 * 1000); // the day-old cancel
    expect(await (await request.post(E2E + 'event-restore', { data: { id: e.id } })).json()).toEqual({ ok: true });
    ({ cal } = await calendar(request));
    mine = byUid(cal, e.key + '@' + host);
    expect(one(mine[0], 'STATUS')).toEqual(['CONFIRMED']);
    expect(stampMs(one(mine[0], 'LAST-MODIFIED')[0])).toBeGreaterThan(Date.now() - 3600 * 1000); // now, not the day-old stamp
    expect(one(mine[0], 'LAST-MODIFIED')[0] > stampCancelled).toBeTruthy();
    expect(one(mine[0], 'DTSTAMP')).toEqual(one(mine[0], 'LAST-MODIFIED'));

    const ad = await event(request, { title: 'All day ' + tag, date: day(12), allday: true, type: 'exhibitions' });
    const md = await event(request, { title: 'Three days ' + tag, date: day(12), end_date: day(14), allday: true, type: 'exhibitions' });
    ({ cal } = await calendar(request));
    const a = byUid(cal, ad.key + '@' + host)[0], m = byUid(cal, md.key + '@' + host)[0];
    expect(a.DTSTART).toEqual([{ params: ';VALUE=DATE', value: ymd(12) }]);
    expect(a.DTEND).toEqual([{ params: ';VALUE=DATE', value: ymd(13) }]);
    expect(m.DTSTART).toEqual([{ params: ';VALUE=DATE', value: ymd(12) }]);
    expect(m.DTEND).toEqual([{ params: ';VALUE=DATE', value: ymd(15) }]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a public Expo is an all-day entry on its day linking to the Expo page, and its Review Event an entry at its own times, whose UID stays when the Expo moves', async ({ baseURL, page, request }) => {
    const host = new URL(baseURL).hostname;
    const seeded = await request.post(E2E + 'expo-seed');
    expect(seeded.ok()).toBeTruthy();
    const expoId = (await seeded.json()).id;
    const expoUrl = (await (await request.get('/wp-json/ci/v1/events')).json()).find((x) => x.type === 'expo').url;
    let { cal } = await calendar(request);
    const expo = cal.events.filter((e) => /^site-expo-\d+@/.test(one(e, 'UID')[0]));
    expect(expo).toHaveLength(1);
    expect(one(expo[0], 'UID')[0].endsWith('@' + host)).toBeTruthy();
    expect(one(expo[0], 'SUMMARY').map(text)).toEqual(['Illinois Design Expo (e2e)']);
    expect(expo[0].DTSTART).toEqual([{ params: ';VALUE=DATE', value: ymd(40) }]);
    expect(expo[0].DTEND).toEqual([{ params: ';VALUE=DATE', value: ymd(41) }]);
    expect(one(expo[0], 'URL')).toEqual([expoUrl]);
    expect(one(expo[0], 'LOCATION').map(text)).toEqual(['Krannert Center']);

    const row = await (await request.post(E2E + 'expo-review?create=1')).json();
    expect(row.id).toBeTruthy();
    ({ cal } = await calendar(request));
    const uid = 'site-expo-' + expoId + '-review@' + host; // the Expo's, not the row's id, which a new date changes
    const r = byUid(cal, uid);
    expect(r).toHaveLength(1);
    expect(byUid(cal, row.id + '@' + host)).toHaveLength(0);
    expect(one(r[0], 'DTSTART')).toEqual([unixUtc(Number(row.start_ts))]);
    expect(one(r[0], 'DTEND')).toEqual([unixUtc(Number(row.end_ts))]);
    expect(one(r[0], 'URL')[0]).toMatch(/^https?:\/\/[^/]+\/events\//);
    expect(cal.events.filter((e) => /^site-expo-\d+@/.test(one(e, 'UID')[0]))).toHaveLength(1);
    // staff move the Expo a day later: its Review Event moves with it and gets a new row id (ADR 0001); the entry keeps its UID
    await login(page, 'admin');
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=expo&expo=' + expoId);
    await page.fill('#expo-date', day(41));
    await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Save details' }).click()]);
    await expect(page.locator('.notice-success')).toContainText('Saved.');
    const moved = await (await request.get(E2E + 'expo-review')).json();
    expect(moved.id).not.toBe(row.id);
    expect(new Date(Number(moved.start_ts) * 1000).toLocaleDateString('en-CA', { timeZone: 'America/Chicago' })).toBe(day(41));
    ({ cal } = await calendar(request));
    const after = byUid(cal, uid);
    expect(after).toHaveLength(1);
    expect(one(after[0], 'DTSTART')).toEqual([unixUtc(Number(moved.start_ts))]);
    expect(byUid(cal, moved.id + '@' + host)).toHaveLength(0);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('an Event\'s page has Add to calendar, whose download is that one Event; a Draft\'s download is not found; Fairs & Events ends with Subscribe', async ({ page, baseURL, request }) => {
    const host = new URL(baseURL).hostname;
    const tag = uniq();
    const errs = watchErrors(page);
    const e = await event(request, { title: 'Download me ' + tag, date: day(13), from: '13:00', to: '14:00', type: 'workshops' });
    await page.goto(e.url);
    const add = page.locator('#view a.btn.ghost', { hasText: 'Add to calendar' });
    await expect(add).toHaveCount(1);
    const href = await add.getAttribute('href');
    expect(href).toBe(e.url + '?ics=1');
    const dl = await request.get(href);
    expect(dl.status()).toBe(200);
    expect(dl.headers()['content-type']).toBe('text/calendar; charset=utf-8');
    expect(dl.headers()['content-disposition']).toBe('attachment; filename="' + e.slug + '.ics"');
    expect(dl.headers()['x-robots-tag']).toBe('noindex');
    const got = parseCal(await dl.text());
    expect(got.events).toHaveLength(1);
    expect(one(got.events[0], 'UID')).toEqual([e.key + '@' + host]);
    expect(one(got.events[0], 'DTSTART')).toEqual([utc(day(13), '13:00')]);
    // the same UID as the Site calendar's own entry for that Event (found by its page), so the two never make two entries
    const inCal = (await calendar(request)).cal.events.filter((x) => one(x, 'URL')[0] === e.url);
    expect(inCal).toHaveLength(1);
    expect(one(got.events[0], 'UID')).toEqual(one(inCal[0], 'UID'));

    // a Draft: not found, to anyone, the signed-in staff who can open its page included
    // (published first and then put back to Draft, so it has an address, ?ci_event=<slug>, that staff can open)
    const was = await event(request, { title: 'Draft download ' + tag, date: day(13), from: '13:00', to: '14:00', type: 'workshops' });
    const d = await event(request, { id: was.id, status: 'draft' });
    expect(d.url).toContain('?ci_event=' + was.slug);
    const dURL = d.url + (d.url.includes('?') ? '&' : '?') + 'ics=1';
    expect((await request.get(dURL)).status()).toBe(404);
    await login(page, 'admin');
    const asStaff = await page.request.get(dURL);
    expect(asStaff.status()).toBe(404);
    expect(asStaff.headers()['content-type']).not.toContain('text/calendar');

    // a Cancelled one keeps its download but offers no link
    expect((await request.post(E2E + 'event-cancel', { data: { id: e.id } })).ok()).toBeTruthy();
    await page.goto(e.url);
    await expect(page.locator('#view .ev-cancelled')).toBeVisible();
    await expect(page.locator('#view', { hasText: 'Add to calendar' })).toHaveCount(0);
    expect((await request.get(href)).status()).toBe(200);

    await page.goto('/events/');
    await expect(page.locator('#ev-list article.ev').first()).toBeVisible();
    const sub = page.locator('#view .ev-sub a', { hasText: 'Subscribe' });
    await expect(sub).toHaveAttribute('href', 'webcal://' + new URL(baseURL).host + CAL);
    const address = new URL(CAL, baseURL).href;
    const copy = page.locator('#view .ev-sub a', { hasText: 'Copy the address' });
    await expect(copy).toHaveAttribute('href', address); // a real link, for a browser without script
    // pressed: the address is on the clipboard, the page says so to everyone (a status), and nothing is opened
    await page.context().grantPermissions(['clipboard-read', 'clipboard-write'], { origin: new URL(baseURL).origin });
    const said = page.locator('#view .ev-sub [role=status]');
    await expect(said).toHaveText('');
    await copy.click();
    await expect(said).toHaveText('Address copied.');
    expect(await page.evaluate(() => navigator.clipboard.readText())).toBe(address);
    expect(new URL(page.url()).pathname).toBe('/events/');
    // a browser with no clipboard to write to: the link opens the address, as it always did
    const bare = await page.context().newPage();
    try {
      await bare.addInitScript(() => { Object.defineProperty(Navigator.prototype, 'clipboard', { configurable: true, get: () => undefined }); });
      await bare.goto('/events/');
      const opened = bare.waitForRequest((r) => r.url() === address && r.isNavigationRequest());
      await bare.locator('#view .ev-sub a', { hasText: 'Copy the address' }).click();
      await opened;
    } finally {
      await bare.close();
    }
    expect(errs).toEqual([]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});
