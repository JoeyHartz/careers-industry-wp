// Portfolio Reviews Events with booking own their Review Event (phase 3). Each test makes its own Events through the test
// helper (the Details box's own save, cic_event_apply) and reads the Event's Review Event with /event-rev.
const { test, expect } = require('@playwright/test');
const { login, mail, clearMail, waitForMail, runCron, ourPhpErrors } = require('../helpers');

/** A date n days from today, in Chicago, as YYYY-MM-DD. */
const day = (n) => {
  const [y, m, d] = new Date().toLocaleDateString('en-CA', { timeZone: 'America/Chicago' }).split('-').map(Number);
  return new Date(Date.UTC(y, m - 1, d + n)).toISOString().slice(0, 10);
};
const uniq = () => Date.now().toString(36) + Math.random().toString(36).slice(2, 6);
const E2E = '/wp-json/ci-e2e/v1/';

/** Save an Event (make one, or with id change one); returns the helper's answer, error included. */
async function save(request, body) {
  const r = await request.post(E2E + 'event', { data: body });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}
/** Save an Event that must go through. */
async function event(request, body) {
  const e = await save(request, body);
  expect(e.error).toBe('');
  return e;
}
/** An Event's Review Event: { key, row, counts }. */
const rev = async (request, id) => (await request.get(E2E + 'event-rev?id=' + id)).json();
/** What carries a Review Event's ID, in every table. */
const carried = async (request, revId) => (await request.get(E2E + 'rev-counts?event=' + revId)).json();
const reviews = (title, extra = {}) => ({ title, date: day(14), from: '10:00', to: '14:00', type: 'reviews', loc: 'Art and Design 145', ...extra });

const B5 = 'This Event has Reviewers or Review Sessions, so booking stays on and it stays a Portfolio Reviews Event. Cancel the Event instead.';
const RF3 = 'People are signed up, so booking cannot be turned on. Cancel the Event instead, or leave it as it is.';

test.describe('An Event with booking owns its Review Event (task 1)', () => {
  test.beforeEach(async ({ request }) => { await request.delete(E2E + 'limits'); });

  test('publishing with booking makes the Review Event, keyed by the Event; booking replaces sign-up', async ({ request }) => {
    const t = 'Booked reviews ' + uniq();
    const e = await event(request, reviews(t, { booking: '1', signup: '1', cap: '12' }));
    const { key, row, counts } = await rev(request, e.id);
    expect(row).toMatchObject({ id: key, uid: 'event-' + e.id, slug: 'event-' + e.id, status: 'active', title: t, url: e.url });
    expect(key).toBe(e.key);
    expect(counts).toEqual({ reviewers: 0, sessions: 0, upcoming: 0, waitlist: 0, people: 0 });
    // saving again makes no second row and keeps the same one
    await event(request, { id: e.id, loc: 'Room 9' });
    expect((await rev(request, e.id)).row.id).toBe(key);
    expect((await carried(request, key)).events).toBe(1);
    // booking is only for a Portfolio Reviews Event: elsewhere it is ignored and no row is made
    const w = await event(request, reviews('Workshop ' + uniq(), { type: 'workshops', booking: '1' }));
    expect((await rev(request, w.id)).row).toBeNull();
  });

  test('a Draft with booking has no Review Event until it is published', async ({ request }) => {
    const e = await event(request, reviews('Draft reviews ' + uniq(), { status: 'draft', booking: '1' }));
    expect((await rev(request, e.id)).row).toBeNull();
    await event(request, { id: e.id, status: 'publish' });
    const { key, row } = await rev(request, e.id);
    expect(row).toMatchObject({ id: key, uid: 'event-' + e.id, status: 'active' });
  });

  test('turning booking off with nothing attached removes the Review Event and its waitlist', async ({ request }) => {
    const e = await event(request, reviews('Off again ' + uniq(), { booking: '1' }));
    const { key } = await rev(request, e.id);
    await request.post(E2E + 'rev-wait?event=' + key + '&login=student');
    expect((await rev(request, e.id)).counts).toMatchObject({ waitlist: 1, people: 1, reviewers: 0, sessions: 0 });
    await event(request, { id: e.id, booking: '0' });
    expect((await rev(request, e.id)).row).toBeNull();
    expect(await carried(request, key)).toMatchObject({ events: 0, waitlist: 0, reviewers: 0, sessions: 0 });
  });

  test('with a Reviewer, booking cannot be turned off nor the Event Type changed (B5)', async ({ request }) => {
    const e = await event(request, reviews('Kept reviews ' + uniq(), { booking: '1' }));
    const { key } = await rev(request, e.id);
    const email = 'kept.' + uniq() + '@example.com';
    const r = await request.post('/wp-json/ci/v1/reviews/' + key + '/reviewers', { data: { name: 'Kay Kept', email, areas: ['Motion'] } });
    expect(r.status(), await r.text()).toBe(201);
    expect((await rev(request, e.id)).counts).toMatchObject({ reviewers: 1, sessions: 0 });
    for (const change of [{ booking: '0' }, { type: 'workshops' }]) {
      const no = await save(request, { id: e.id, ...change });
      expect(no.error).toContain(B5);
      expect(no.error).toContain('The Event is still Published with the details it had.');
      const now = await rev(request, e.id);
      expect(now.row).toMatchObject({ id: key, status: 'active' });
      expect(now.counts.reviewers).toBe(1);
    }
  });

  test('booking cannot be turned on while people are signed up (Review Focus 3)', async ({ request }) => {
    const e = await event(request, reviews('Signed up ' + uniq(), { signup: '1' }));
    const r = await request.post(E2E + 'event-signups', { data: { id: e.id, rows: [{ login: 'student', status: 'confirmed' }] } });
    expect(r.ok(), await r.text()).toBeTruthy();
    const no = await save(request, { id: e.id, booking: '1' });
    expect(no.error).toContain(RF3);
    expect((await rev(request, e.id)).row).toBeNull();
    const rows = (await (await request.get(E2E + 'event-signups?id=' + e.id)).json()).all;
    expect(rows.map((x) => x.status)).toEqual(['confirmed']);
  });
});

const ALLDAY = 'This Event has Reviewers or Review Sessions, so it cannot change between all-day and set times. Cancel it and make a new Event instead.';
const REV_BUSY = 'The time was not changed: its Review Event is busy right now. Save again in a moment.';
/** A time as Chicago's clock shows it: [ 'YYYY-MM-DD', 'HH:MM' ]. */
const chicago = (ts) => {
  const d = new Date(ts * 1000);
  return [d.toLocaleDateString('en-CA', { timeZone: 'America/Chicago' }), d.toLocaleTimeString('en-GB', { timeZone: 'America/Chicago', hour: '2-digit', minute: '2-digit' })];
};
/** Send what the mail queue holds (Review Session emails go through it). */
const flushQueue = (request) => runCron(request, 'cic_acct_mailq');
/** Mail to the student, or about this Event. */
const about = async (request, title) => (await mail(request)).filter((m) => m.to.includes('student@') || m.subject.includes(title) || m.message.includes(title));

test.describe('The Review Event follows its Event', () => {
  test.beforeEach(async ({ request }) => { await request.delete(E2E + 'limits'); });

  test('new words reach the row quietly; another day keeps its ID and moves the Slots and the booking with it', async ({ request }) => {
    const t = 'Following reviews ' + uniq();
    const e = await event(request, reviews(t, { booking: '1' }));
    const { key } = await rev(request, e.id);
    const seed = await (await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } })).json();
    expect(seed.slots.map((x) => chicago(x)[1])).toEqual(['10:00', '10:20', '10:40']);
    await flushQueue(request);
    await clearMail(request);

    // a new title and place: copied to the row, nobody is emailed
    const t2 = 'Followed reviews ' + uniq();
    const e2 = await event(request, { id: e.id, title: t2, loc: 'Room 300' });
    const a = await rev(request, e.id);
    expect(a.row).toMatchObject({ id: key, status: 'active', title: t2, loc: 'Room 300', url: e2.url });
    await flushQueue(request);
    expect(await about(request, t2)).toEqual([]);

    // another day: the same Review Event ID; its Slots and the booked session at the same time of day on the new date
    await event(request, { id: e.id, date: day(15) });
    const b = await rev(request, e.id);
    expect(b.row).toMatchObject({ id: key, status: 'active', new_start: '0', new_end: '0' });
    expect(chicago(Number(b.row.start_ts))).toEqual([day(15), '10:00']);
    expect(chicago(Number(b.row.end_ts))).toEqual([day(15), '14:00']);
    expect(await carried(request, key)).toMatchObject({ events: 1, reviewers: 1, sessions: 1 });
    expect(b.reviewers.find((r) => r.id === seed.rid).slots.map(chicago)).toEqual([[day(15), '10:00'], [day(15), '10:20'], [day(15), '10:40']]);
    const s = b.sessions.find((x) => x.id === seed.sid);
    expect(chicago(s.slot_ts)).toEqual([day(15), '10:20']);
    expect(s).toMatchObject({ status: 'booked', seq: 1 });

    // the student is sent one updated invite, saying it moved with the event; no "event changed" email
    await flushQueue(request);
    const inv = await waitForMail(request, (x) => /^Portfolio review: you[’']re booked with/.test(x.subject) && x.to.includes('student@'));
    expect(inv.message).toContain('moved with the event');
    expect((await mail(request)).filter((x) => x.to.includes('student@'))).toHaveLength(1);
    expect((await mail(request)).filter((x) => x.subject.startsWith('Changed: '))).toEqual([]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('the Details box says who will be sent updated invites', async ({ page, request }) => {
    const e = await event(request, reviews('Noticed reviews ' + uniq(), { booking: '1' }));
    await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } });
    expect((await rev(request, e.id)).counts.people).toBe(2); // the Reviewer and the booked session
    await login(page, 'admin');
    await page.goto('/wp-admin/post.php?post=' + e.id + '&action=edit');
    await expect(page.locator('#cic_event_details .notice-info')).toHaveText('2 people are booked or reviewing and will be sent updated invites if the time changes.');
  });

  test('with someone attached it cannot change between all-day and set times; with nobody it simply takes the new times', async ({ request }) => {
    const t = 'All day reviews ' + uniq();
    const e = await event(request, reviews(t, { booking: '1' }));
    const seed = await (await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } })).json();
    const before = await rev(request, e.id);
    await flushQueue(request);
    await clearMail(request);
    const no = await save(request, { id: e.id, allday: '1' });
    expect(no.error).toContain(ALLDAY);
    const now = await rev(request, e.id);
    expect(now.row).toMatchObject({ id: before.row.id, status: 'active', allday: '0', start_ts: before.row.start_ts, end_ts: before.row.end_ts });
    expect(now.sessions).toEqual(before.sessions);
    expect(now.reviewers.find((r) => r.id === seed.rid).slots).toEqual(seed.slots);
    await flushQueue(request);
    expect(await about(request, t)).toEqual([]);

    // with nobody attached: all day, then set times again, and the row follows each time with the same ID
    const f = await event(request, reviews('Free all day ' + uniq(), { booking: '1' }));
    const key = (await rev(request, f.id)).row.id;
    await event(request, { id: f.id, allday: '1' });
    const a = await rev(request, f.id);
    expect(a.row).toMatchObject({ id: key, status: 'active', allday: '1', new_start: '0' });
    expect(chicago(Number(a.row.start_ts))).toEqual([day(14), '00:00']);
    await event(request, { id: f.id, allday: '', from: '13:00', to: '15:00' });
    const b = await rev(request, f.id);
    expect(b.row).toMatchObject({ id: key, status: 'active', allday: '0', new_start: '0' });
    expect(chicago(Number(b.row.start_ts))).toEqual([day(14), '13:00']);
    expect(chicago(Number(b.row.end_ts))).toEqual([day(14), '15:00']);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('while its Review Event is busy, the save puts the time back, says so and emails nobody', async ({ request }) => {
    test.setTimeout(120000);
    const t = 'Busy reviews ' + uniq();
    const e = await event(request, reviews(t, { booking: '1' }));
    const seed = await (await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } })).json();
    const before = await rev(request, e.id);
    await flushQueue(request);
    await clearMail(request);
    // a booking is in progress for longer than the save waits for it (10 s)
    const hold = request.post(E2E + 'event-rev-hold', { data: { id: e.id, seconds: 25 }, timeout: 60000 });
    await expect.poll(async () => (await (await request.get(E2E + 'event-rev-hold?id=' + e.id)).json()).held).toBe(true);
    const no = await save(request, { id: e.id, date: day(16), loc: 'Room 400' });
    expect(no.error).toBe(REV_BUSY);
    expect((await (await hold).json()).held).toBe(true);

    // the Event and its Review Event keep their time; the new place stands on both; the booking is where it was
    const now = await rev(request, e.id);
    expect(now.row).toMatchObject({ id: before.row.id, status: 'active', start_ts: before.row.start_ts, end_ts: before.row.end_ts, new_start: '0', new_end: '0', loc: 'Room 400', url: e.url });
    expect(now.sessions.find((x) => x.id === seed.sid)).toMatchObject({ slot_ts: seed.slots[1], seq: 0 });
    const listed = (await (await request.get('/wp-json/ci/v1/events')).json()).find((x) => x.id === e.key);
    expect([listed.date, listed.loc]).toEqual([day(14), 'Room 400']);
    await flushQueue(request);
    expect(await about(request, t)).toEqual([]);

    // saved again once it is free, it moves
    await event(request, { id: e.id, date: day(16) });
    expect(chicago(Number((await rev(request, e.id)).row.start_ts))).toEqual([day(16), '10:00']);
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});

const GUARD = (n) => (n === 1 ? '1 person is' : n + ' people are') + ' booked, reviewing or on the waitlist for this Event. Cancel it instead, so they are told.';
const CANCEL_BUSY = 'The Event was not cancelled: its Review Event is busy right now. Try again in a moment.';
const cancelEvent = async (request, id) => (await request.post(E2E + 'event-cancel', { data: { id } })).json();
const restoreEvent = async (request, id) => (await request.post(E2E + 'event-restore', { data: { id } })).json();
/** A REST request as the signed-in browser (with its nonce): { status, body }. */
async function rest(page, method, path, data) {
  const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const r = await page.request.fetch('/wp-json' + path, { method, data, headers: { 'X-WP-Nonce': nonce } });
  return { status: r.status(), body: await r.json() };
}
/**
 * What the public can do with an Event's Review Event (B7), $student signed in: its page data, booking, joining the
 * waitlist, a Reviewer signing up, and its old address under the Portfolio Reviews page; and whether the Reviews dates hold it.
 */
async function publicly(request, student, e) {
  const r = await rev(request, e.id);
  const key = r.row.id;
  const data = await request.get('/wp-json/ci/v1/reviews/event-' + e.id);
  const book = await rest(student, 'POST', '/ci/v1/reviews/' + key + '/book', { reviewer: 999999999, slot: 1 });
  const join = await rest(student, 'POST', '/ci/v1/reviews/' + key + '/waitlist');
  if (join.status === 200) await rest(student, 'DELETE', '/ci/v1/reviews/' + key + '/waitlist'); // leaves nobody on it
  const sign = await request.post('/wp-json/ci/v1/reviews/' + key + '/reviewers', { data: { name: 'Nadia Nope', email: 'nope.' + uniq() + '@example.com', areas: ['Motion'] }, failOnStatusCode: false });
  const page = await request.get('/events/portfolio-reviews/event-' + e.id + '/', { maxRedirects: 0 });
  const own = await request.get(e.url, { maxRedirects: 0 }); // the Event's own page, where its booking area lives
  return { live: r.live, dates: r.dates, data: data.status(), book: [book.status, book.body.message], join: join.status, sign: sign.status(), page: page.status(), event: own.status() };
}

test.describe('Cancel, guards and delete', () => {
  test.beforeEach(async ({ request }) => { await request.delete(E2E + 'limits'); });

  test('cancelling says who it emails, cancels the Review Event first, and emails the student and the Reviewer once each through the reviews code', async ({ page, request }) => {
    const t = 'Cancelled reviews ' + uniq();
    const e = await event(request, reviews(t, { booking: '1' }));
    const seed = await (await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } })).json();
    await flushQueue(request);
    await clearMail(request);
    await login(page, 'admin');
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=events&cancel=' + e.id);
    await expect(page.getByText('Cancelling emails 2 people who are booked, reviewing or on the waitlist.', { exact: true })).toBeVisible();

    expect(await cancelEvent(request, e.id)).toEqual({ mailed: 2 });
    const now = await rev(request, e.id);
    expect(now.row.status).toBe('cancelled');
    expect(now.sessions.find((x) => x.id === seed.sid).status).toBe('cancelled');
    expect((await (await request.get(E2E + 'event-signups?id=' + e.id)).json()).cancelled).toBe(true);
    await flushQueue(request);
    const sent = await about(request, t);
    const told = sent.filter((m) => m.subject === 'Portfolio review: ' + t + ' was cancelled');
    expect(told.map((m) => (m.to.includes('student@') ? 'student' : /rory\./.test(m.to) ? 'reviewer' : m.to)).sort()).toEqual(['reviewer', 'student']);
    expect(sent.filter((m) => m.subject.startsWith('Cancelled: '))).toEqual([]); // never the sign-ups' email
    expect(sent).toHaveLength(2);
    // the Reviewer's own page takes no more changes (as for a sign-up that does not exist), but still reads
    const patch = await rest(page, 'PATCH', '/ci/v1/reviews/reviewer/' + seed.rid, { name: 'Rory Changed' });
    expect([patch.status, patch.body.message]).toEqual([404, 'No such sign-up.']);
    expect((await rest(page, 'GET', '/ci/v1/reviews/reviewer/' + seed.rid)).status).toBe(200);
    // told, so it cannot be restored
    expect((await restoreEvent(request, e.id)).error).toContain('cannot be restored');
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('while its Review Event is busy, cancelling changes nothing and emails nobody', async ({ request }) => {
    test.setTimeout(120000);
    const t = 'Busy cancel ' + uniq();
    const e = await event(request, reviews(t, { booking: '1' }));
    await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } });
    await flushQueue(request);
    await clearMail(request);
    const hold = request.post(E2E + 'event-rev-hold', { data: { id: e.id, seconds: 25 }, timeout: 60000 });
    await expect.poll(async () => (await (await request.get(E2E + 'event-rev-hold?id=' + e.id)).json()).held).toBe(true);
    expect(await cancelEvent(request, e.id)).toEqual({ error: CANCEL_BUSY });
    expect((await (await hold).json()).held).toBe(true);
    const now = await rev(request, e.id);
    expect(now.row.status).toBe('active');
    expect(now.sessions.map((x) => x.status)).toEqual(['booked']);
    expect((await (await request.get(E2E + 'event-signups?id=' + e.id)).json()).cancelled).toBe(false);
    await flushQueue(request);
    expect(await about(request, t)).toEqual([]);
    // once it is free, it cancels
    expect(await cancelEvent(request, e.id)).toEqual({ mailed: 2 });
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('someone who joins while the cancel waits for the Review Event is told, counted, and keeps Restore refused (fix round 1)', async ({ request }) => {
    test.setTimeout(120000);
    const t = 'Joined late ' + uniq();
    const e = await event(request, reviews(t, { booking: '1' }));
    const { key } = await rev(request, e.id);
    await flushQueue(request);
    await clearMail(request);
    // a booking is in progress (shorter than the 10 s the cancel waits): the cancel counts nobody, then waits for it
    const hold = request.post(E2E + 'event-rev-hold', { data: { id: e.id, seconds: 6 }, timeout: 60000 });
    await expect.poll(async () => (await (await request.get(E2E + 'event-rev-hold?id=' + e.id)).json()).held).toBe(true);
    const cancelling = cancelEvent(request, e.id);
    await new Promise((r) => setTimeout(r, 1500));
    // meanwhile someone joins the waitlist (written straight in, as a join that took the lock first would leave it)
    await request.post(E2E + 'rev-wait?event=' + key + '&login=student2');
    expect((await (await hold).json()).held).toBe(true);
    const done = await cancelling;
    expect(done.mailed).toBeGreaterThanOrEqual(1);
    expect((await rev(request, e.id)).row.status).toBe('cancelled');
    expect((await restoreEvent(request, e.id)).error).toContain('cannot be restored');
    await flushQueue(request);
    expect((await about(request, t)).filter((m) => m.subject === 'Portfolio review: ' + t + ' was cancelled').length).toBe(1); // the person who joined was told
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a Cancelled, Draft or trashed Event\'s Review Event takes no booking, waitlist or Reviewer and leaves the Reviews dates; restored, it is open again', async ({ browser, page, request }) => {
    test.setTimeout(120000);
    const ctx = await browser.newContext();
    const student = await ctx.newPage();
    await login(student, 'student');
    await login(page, 'admin');
    // open: a made-up Reviewer is refused as such, the waitlist is joined (no times offered yet), a Reviewer signs up
    // (page: an Event's Review Event has no page under Portfolio Reviews, open or not; its page is the Event's, B9)
    // (event: the Event's own page, open while Published, not found as a Draft or in the Trash, B7)
    const open = { live: true, dates: true, data: 200, book: [404, 'No such reviewer at this event.'], join: 200, sign: 201, page: 404, event: 200 };
    const shut = { live: false, dates: false, data: 404, book: [404, 'No such review event.'], join: 400, sign: 404, page: 404, event: 404 };
    // each made with booking open now (within its 7 days, more than a day before) and nobody on it, so it may leave Published
    const make = (t) => event(request, reviews(t + ' ' + uniq(), { booking: '1', date: day(3) }));

    // a Draft: refused everywhere public, its row kept as it was; Published again, open again
    const d = await make('Draft shut');
    await event(request, { id: d.id, status: 'draft' });
    expect(await publicly(request, student, d)).toEqual(shut);
    expect((await rev(request, d.id)).row.status).toBe('active');
    await event(request, { id: d.id, status: 'publish' });
    expect(await publicly(request, student, d)).toEqual(open);

    // in the Trash: refused; restored from the Trash (to its earlier status), open again with no other step
    const tt = 'Trashed shut ' + uniq();
    const h = await event(request, reviews(tt, { booking: '1', date: day(3) }));
    expect((await rest(page, 'DELETE', '/wp/v2/ci_event/' + h.id)).status).toBe(200);
    expect(await publicly(request, student, h)).toEqual(shut);
    await page.goto('/wp-admin/edit.php?post_type=ci_event&post_status=trash');
    const row = page.locator('#the-list tr', { hasText: tt });
    await row.hover();
    await row.getByRole('link', { name: /Restore/ }).click();
    await expect.poll(async () => (await rest(page, 'GET', '/wp/v2/ci_event/' + h.id + '?context=edit')).body.status).toBe('publish');
    expect(await publicly(request, student, h)).toEqual(open);

    // Cancelled, nobody told: refused; restored, its Review Event is active and open again
    const c = await make('Cancelled shut');
    expect(await cancelEvent(request, c.id)).toEqual({ mailed: 0 });
    expect((await rev(request, c.id)).row.status).toBe('cancelled');
    expect(await publicly(request, student, c)).toEqual({ ...shut, join: 404, event: 200 }); // its row is cancelled too: no such review event to wait for; a Cancelled Event's page stays (P8)
    expect(await restoreEvent(request, c.id)).toEqual({ ok: true });
    expect((await rev(request, c.id)).row.status).toBe('active');
    expect(await publicly(request, student, c)).toEqual(open);
    await ctx.close();
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('leaving Published is refused with the sentence about the Review Event\'s people', async ({ page, request }) => {
    const e = await event(request, reviews('Held reviews ' + uniq(), { booking: '1' }));
    await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } });
    await login(page, 'admin');
    const r = await rest(page, 'POST', '/wp/v2/ci_event/' + e.id, { status: 'draft' });
    expect([r.status, r.body.code, r.body.message]).toEqual([409, 'cic_event_guard', GUARD(2)]);
    const d = await rest(page, 'DELETE', '/wp/v2/ci_event/' + e.id);
    expect([d.status, d.body.message]).toEqual([409, GUARD(2)]);
    await event(request, { id: e.id, status: 'draft' });
    const now = (await rest(page, 'GET', '/wp/v2/ci_event/' + e.id + '?context=edit')).body;
    expect([now.status, now.cic_refused]).toEqual(['publish', GUARD(2)]);
    // cancelling clears that refusal: it was what staff were told to do
    expect(await cancelEvent(request, e.id)).toEqual({ mailed: 2 });
    expect((await rest(page, 'GET', '/wp/v2/ci_event/' + e.id + '?context=edit')).body.cic_refused).toBeFalsy();
  });

  test('deleting for good names the Reviewers and Review Sessions, and afterwards nothing of the Review Event remains', async ({ page, request }) => {
    const t = 'Deleted reviews ' + uniq();
    const e = await event(request, reviews(t, { booking: '1' }));
    const { key } = await rev(request, e.id);
    const seed = await (await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } })).json();
    await request.post(E2E + 'rev-wait?event=' + key + '&login=student2');
    await request.post(E2E + 'rev-answer?session=' + seed.sid + '&who=student&q=q1&label=Helpful&value=Yes');
    expect(await carried(request, key + '&sessions=' + seed.sid)).toMatchObject({ events: 1, reviewers: 1, sessions: 1, waitlist: 1, answers: 1 });
    expect(await cancelEvent(request, e.id)).toEqual({ mailed: 3 });
    await login(page, 'admin');
    expect((await rest(page, 'DELETE', '/wp/v2/ci_event/' + e.id)).status).toBe(200); // a Cancelled Event can be trashed
    const says = `Deleting "${t}" permanently also deletes 1 Reviewer and 1 Review Session. This cannot be undone.`;
    const forced = await rest(page, 'DELETE', '/wp/v2/ci_event/' + e.id + '?force=true');
    expect([forced.status, forced.body.code]).toEqual([409, 'cic_event_guard']);
    expect(forced.body.message).toContain(says);
    // Empty Trash keeps it, as an Event with records
    await page.goto('/wp-admin/edit.php?post_type=ci_event&post_status=trash');
    const tr = page.locator('#the-list tr', { hasText: t });
    await tr.hover();
    expect(await tr.locator('a.submitdelete', { hasText: 'Delete Permanently' }).getAttribute('href')).toContain('delete=' + e.id);
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=events&delete=' + e.id);
    await expect(page.getByText(says)).toBeVisible();
    await page.getByRole('button', { name: 'Delete permanently' }).click();
    await expect(page.locator('.notice').filter({ hasText: `Deleted “${t}” permanently, with 1 Reviewer and 1 Review Session.` })).toBeVisible();
    expect((await rev(request, e.id)).row).toBeNull();
    expect(await carried(request, key + '&sessions=' + seed.sid)).toMatchObject({ events: 0, reviewers: 0, sessions: 0, waitlist: 0, answers: 0 });
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});

/** A signed-in browser of its own: { ctx, page }. */
async function signedIn(browser, baseURL, who) {
  const ctx = await browser.newContext({ baseURL });
  const page = await ctx.newPage();
  await login(page, who);
  return { ctx, page };
}
/** The open times a student sees for an Event's Review Event, from its page data. */
const timesOf = async (page, id) => (await rest(page, 'GET', '/ci/v1/reviews/event-' + id)).body.reviewers.flatMap((r) => r.times.map((t) => t.label));
const NOT_AVAILABLE = 'This portfolio review isn’t available.';

test.describe('The Event\'s page and the lists', () => {
  test.beforeEach(async ({ request }) => { await request.delete(E2E + 'limits'); });

  test('the Event\'s page shows the booking area and no sign-up button', async ({ browser, baseURL, page, request }) => {
    const t = 'Booking page ' + uniq();
    const e = await event(request, reviews(t, { booking: '1', signup: '1', date: day(3) }));
    await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } });
    // signed out: the Event's own heading and facts once, then the way to book or volunteer
    const res = await page.goto(e.url);
    expect(res.status()).toBe(200);
    await expect(page.locator('.ev-booking .rev-on-event')).toBeVisible();
    await expect(page.locator('.ev-booking h2').first()).toHaveText('Book or volunteer');
    await expect(page.locator('h1')).toHaveCount(1);
    await expect(page.locator('.rev-format, .rev-open')).toHaveCount(0); // the Event's page shows its own facts
    await expect(page.locator('[data-ev-signup], [data-action=ev-signup]')).toHaveCount(0);
    // a student: the Reviewers with their times
    const u = await signedIn(browser, baseURL, 'student2');
    try {
      await u.page.goto(e.url);
      await expect(u.page.locator('.ev-booking h2').first()).toHaveText('Book your review');
      await expect(u.page.locator('.rev-reviewer', { hasText: 'Rory Reviewer' })).toBeVisible();
      await expect(u.page.locator('.rev-reviewer .rev-time')).toHaveCount(2); // three offered, one booked
      await expect(u.page.locator('[data-action=ev-signup]')).toHaveCount(0);
    } finally {
      await u.ctx.close();
    }
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a student books and cancels a Slot from the Event\'s page', async ({ browser, baseURL, request }) => {
    const t = 'Book here ' + uniq();
    const e = await event(request, reviews(t, { booking: '1', date: day(3) }));
    await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } });
    const u = await signedIn(browser, baseURL, 'student2');
    try {
      await u.page.goto(e.url);
      const first = u.page.locator('.rev-reviewer').first().locator('.rev-time').first();
      const label = (await first.innerText()).trim();
      await first.click();
      await u.page.fill('#rev-book [name=note]', 'Branding case study');
      await u.page.fill('#rev-book [name=url]', 'https://example.com/my-work');
      await u.page.locator('#rev-book .rev-book').click();
      await expect(u.page.locator('.rev-mine', { hasText: 'Your review' })).toContainText(label);
      expect(await timesOf(u.page, e.id)).not.toContain(label);
      // cancelled where the page sends them (their account), the time is open again on the Event's page
      await u.page.locator('.rev-mine a', { hasText: 'Change or cancel it in your account' }).click();
      const mine = u.page.locator('#ac-body .ac-item', { hasText: t }); // the student may hold reviews from other specs
      await expect(mine).toHaveCount(1);
      u.page.once('dialog', (d) => d.accept());
      await mine.locator('.rev-cancel').click();
      await expect(mine.locator('.rev-cancel')).toHaveCount(0);
      await u.page.goto(e.url);
      await expect(u.page.locator('.rev-mine', { hasText: 'Your review' })).toHaveCount(0);
      await expect(u.page.locator('.rev-reviewer .rev-time', { hasText: label })).toBeVisible();
    } finally {
      await u.ctx.close();
    }
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a Reviewer\'s personal link opens their own view on the Event\'s page; a survey link there is never cached', async ({ browser, baseURL, request }) => {
    const e = await event(request, reviews('Reviewer link ' + uniq(), { booking: '1', date: day(3) }));
    const seed = await (await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } })).json();
    expect(new URL(seed.link).pathname).toBe(new URL(e.url).pathname);
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    try {
      await page.goto(seed.link);
      await expect(page.locator('.rev-mine')).toContainText('You\'re reviewing at this event.');
      await expect(page.locator('.rev-slots input:checked')).toHaveCount(3);
      expect(new URL(seed.survey).pathname).toBe(new URL(e.url).pathname);
      const res = await page.goto(seed.survey);
      expect(res.headers()['cache-control']).toContain('no-store');
      await expect(page.locator('#rev-survey')).toBeVisible();
    } finally {
      await ctx.close();
    }
  });

  test('after the Event moves to another day, a Reviewer\'s link and a survey link sent before still open on its new address', async ({ browser, baseURL, request }) => {
    const e = await event(request, reviews('Moved links ' + uniq(), { booking: '1', date: day(3) }));
    const seed = await (await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } })).json();
    expect(new URL(seed.link).pathname).toBe(new URL(e.url).pathname);
    const moved = await event(request, { id: e.id, date: day(4) });
    const to = new URL(moved.url).pathname;
    expect(to).not.toBe(new URL(e.url).pathname); // its address follows its date
    // the old slug asked for again under a name PHP reads as ci_event ends at the Event's page within two answers, no loop
    const oldSlug = new URL(e.url).pathname.replace(/\/$/, '').split('/').pop();
    // (ci_event%00x too: PHP cuts a name at a NUL, so it reads that as ci_event as well)
    for (const asked of ['?ci.event=', '?ci_event%00x=']) {
      let hop = await request.get(to + asked + oldSlug, { maxRedirects: 0 });
      if (hop.status() === 301) hop = await request.get(new URL(hop.headers().location, baseURL).href, { maxRedirects: 0 });
      expect(hop.status(), asked).toBe(200);
      expect(await hop.text()).toContain('data-ev-booking data-rev="' + (await rev(request, e.id)).row.id + '"');
    }
    // the old address sends each link on with its own query, and that answer is not cached
    for (const link of [seed.link, seed.survey]) {
      const r = await request.get(link, { maxRedirects: 0 });
      expect(r.status()).toBe(301);
      const loc = new URL(r.headers().location, baseURL);
      expect(loc.pathname).toBe(to);
      expect(loc.search).toBe(new URL(link).search);
      expect(r.headers()['cache-control']).toContain('no-store');
    }
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    try {
      await page.goto(seed.link);
      expect(new URL(page.url()).pathname).toBe(to);
      await expect(page.locator('.rev-mine')).toContainText('You\'re reviewing at this event.');
      await expect(page.locator('.rev-slots input:checked')).toHaveCount(3);
      await page.goto(seed.survey);
      expect(new URL(page.url()).pathname).toBe(to);
      await expect(page.locator('#rev-survey')).toBeVisible();
      await expect(page.locator('#rev-survey')).not.toContainText('doesn’t work');
    } finally {
      await ctx.close();
    }
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('the Portfolio Reviews page and Fairs & Events each list the Review Event once, linking to the Event\'s page', async ({ page, request }) => {
    const t = 'Listed once ' + uniq();
    const e = await event(request, reviews(t, { booking: '1', date: day(5) }));
    await page.goto('/events/portfolio-reviews/');
    const dates = page.locator('#view .ev-list article.ev', { hasText: t });
    await expect(dates).toHaveCount(1);
    await expect(dates.locator('a')).toHaveAttribute('href', e.url);
    await page.goto('/events/');
    const all = page.locator('#ev-list article.ev', { hasText: t });
    await expect(all).toHaveCount(1);
    await expect(all.locator('a')).toHaveAttribute('href', e.url);
    await expect(all.locator('[data-action=ev-signup]')).toHaveCount(0);
  });

  test('after Cancel the page says Cancelled with no booking area; a personal link there says it is not available', async ({ browser, baseURL, page, request }) => {
    const e = await event(request, reviews('Cancelled page ' + uniq(), { booking: '1', date: day(3) }));
    const seed = await (await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } })).json();
    expect(await cancelEvent(request, e.id)).toEqual({ mailed: 2 });
    expect((await page.goto(e.url)).status()).toBe(200);
    await expect(page.locator('.ev-cancelled')).toHaveText('Cancelled');
    await expect(page.locator('#rev-box, .rev-on-event, .rev-gone')).toHaveCount(0);
    await expect(page.locator('.ev-booking')).toBeHidden();
    const u = await signedIn(browser, baseURL, 'student2');
    try {
      await u.page.goto(e.url);
      await expect(u.page.locator('#rev-box, .rev-time')).toHaveCount(0);
    } finally {
      await u.ctx.close();
    }
    for (const link of [seed.link, seed.survey]) {
      await page.goto(link);
      await expect(page.locator('.ev-booking .rev-gone')).toContainText(NOT_AVAILABLE);
      await expect(page.locator('#rev-box, #rev-survey')).toHaveCount(0);
    }
    // in the Trash its address is not found to anyone (spec 6, 11a), a personal link included: ruled, deliberate
    const admin = await signedIn(browser, baseURL, 'admin');
    try {
      expect((await rest(admin.page, 'DELETE', '/wp/v2/ci_event/' + e.id)).status).toBe(200);
    } finally {
      await admin.ctx.close();
    }
    for (const link of [seed.link, seed.survey]) expect((await page.goto(link)).status()).toBe(404);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('two Review Events\' pages visited one after the other each show their own Reviewers and Slots', async ({ browser, baseURL, request }) => {
    const ta = 'First of two ' + uniq(), tb = 'Second of two ' + uniq();
    const a = await event(request, reviews(ta, { booking: '1', date: day(4), from: '10:00', to: '12:00' }));
    const b = await event(request, reviews(tb, { booking: '1', date: day(4), from: '15:00', to: '17:00' }));
    for (const x of [a, b]) await request.post(E2E + 'event-rev-seed', { data: { id: x.id, login: 'student' } });
    const u = await signedIn(browser, baseURL, 'student2');
    try {
      const shown = async () => { await expect(u.page.locator('.rev-reviewer').first()).toBeVisible(); return u.page.locator('.rev-reviewer .rev-time').allInnerTexts(); };
      await u.page.goto('/events/portfolio-reviews/');
      await u.page.locator('#view .ev-list article.ev', { hasText: ta }).locator('a').click();
      await expect(u.page.locator('h1')).toHaveText(ta);
      const first = await shown();
      expect(first.map((x) => x.trim())).toEqual(await timesOf(u.page, a.id));
      await u.page.goBack();
      await u.page.locator('#view .ev-list article.ev', { hasText: tb }).locator('a').click();
      await expect(u.page.locator('h1')).toHaveText(tb);
      const second = await shown();
      expect(second.map((x) => x.trim())).toEqual(await timesOf(u.page, b.id));
      expect(second.filter((x) => first.includes(x))).toEqual([]);
      await expect(u.page.locator('.rev-reviewer')).toHaveCount(1);
    } finally {
      await u.ctx.close();
    }
  });

  test('the Expo\'s Review Event answers at its new-form address; the old form is not found', async ({ page, request }) => {
    expect((await request.post(E2E + 'expo-seed')).ok()).toBeTruthy();
    const row = await (await request.post(E2E + 'expo-review?create=1')).json();
    const date = new Date(Number(row.start_ts) * 1000).toLocaleDateString('en-CA', { timeZone: 'America/Chicago' });
    expect(row.slug).toMatch(new RegExp('^[a-z0-9-]+-' + date + '$'));
    const name = row.slug.slice(0, -(date.length + 1));
    let res = await page.goto('/events/portfolio-reviews/' + row.slug + '/');
    expect(res.status()).toBe(200);
    await expect(page.locator('h1')).toContainText(row.title);
    res = await page.goto('/events/portfolio-reviews/' + date + '-' + name + '/');
    expect(res.status()).toBe(404);
    expect((await (await request.get('/wp-json/ci/v1/expo')).json()).review.url).toContain('/events/portfolio-reviews/' + row.slug + '/');
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});

const ADMIN = '/wp-admin/admin.php?page=cic-events&tab=reviews';
const OWNS = "Its date, time and place are the Event's. Change or cancel them there.";
/** The same sentence as a flash notice in a page's HTML (esc_html writes the apostrophe as &#039;). */
const OWNS_FLASH = /class="notice notice-error is-dismissible"><p>Its date, time and place are the Event(&#039;|')s\. Change or cancel them there\.<\/p>/;
const editLink = (id) => new RegExp('post\\.php\\?post=' + id + '&action=edit$');
/** The block editor's Details box, shown (newer editors fold the boxes into a pane below the content). */
async function detailsBox(page) {
  await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
  await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
  const date = page.locator('#cic-ev-date');
  if (!(await date.isVisible())) {
    const toggle = page.getByRole('button', { name: /Meta Boxes/ }).first();
    await toggle.focus();
    await page.keyboard.press('Enter');
  }
  await expect(date).toBeVisible();
}

test.describe('Staff screens', () => {
  test.beforeEach(async ({ request }) => { await request.delete(E2E + 'limits'); });

  test('the staff Review Events list links an Event\'s row to Edit the Event', async ({ page, request }) => {
    const t = 'Listed reviews ' + uniq();
    const e = await event(request, reviews(t, { booking: '1' }));
    const { row } = await rev(request, e.id);
    await login(page, 'admin');
    await page.goto(ADMIN);
    const tr = page.locator('#rev-events tbody tr', { hasText: t });
    await expect(tr.locator('a', { hasText: 'Edit the Event' })).toHaveAttribute('href', editLink(e.id));
    await expect(tr.locator('a', { hasText: 'Open' })).toHaveAttribute('href', new RegExp('ev=' + row.id));
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('Add a Review Event opens a new Event with the type and booking set; an existing Event ignores it', async ({ page, request }) => {
    await login(page, 'admin');
    await page.goto(ADMIN);
    await page.getByRole('link', { name: 'Add a Review Event' }).click();
    await expect(page).toHaveURL(/\/wp-admin\/post-new\.php\?post_type=ci_event&cic_new=review$/);
    await detailsBox(page);
    await expect(page.locator('#cic-ev-type')).toHaveValue('reviews');
    await expect(page.locator('input[name="cic_ev[booking]"]')).toBeChecked();
    await expect(page.locator('input[name="cic_ev[signup]"]')).not.toBeChecked();
    await expect(page.locator('#cic_event_details')).toContainText('Publish the Event to set up its Reviewers and Slots.');
    const id = await page.evaluate(() => wp.data.select('core/editor').getCurrentPostId());
    expect((await rev(request, id)).row, 'nothing is made before staff save').toBeNull();
    // staff fill it in and publish: it is a Portfolio Reviews Event with booking, and has its Review Event
    const t = 'Added reviews ' + uniq();
    await page.evaluate((x) => wp.data.dispatch('core/editor').editPost({ title: x }), t);
    await page.fill('#cic-ev-date', day(12));
    await page.fill('#cic-ev-from', '10:00');
    await page.fill('#cic-ev-to', '12:00');
    await page.locator('.editor-header, .edit-post-header').getByRole('button', { name: 'Publish', exact: true }).click();
    await page.locator('.editor-post-publish-panel').getByRole('button', { name: 'Publish', exact: true }).click();
    await page.waitForFunction(() => !wp.data.select('core/editor').isSavingPost() && !wp.data.select('core/edit-post').isSavingMetaBoxes());
    await expect.poll(async () => (await rev(request, id)).row).toMatchObject({ uid: 'event-' + id, status: 'active', title: t });

    // on an Event that exists, the preset is ignored
    const w = await event(request, reviews('Workshop ' + uniq(), { type: 'workshops' }));
    await page.goto('/wp-admin/post.php?post=' + w.id + '&action=edit&cic_new=review');
    await detailsBox(page);
    await expect(page.locator('#cic-ev-type')).toHaveValue('workshops');
    await expect(page.locator('input[name="cic_ev[booking]"]')).not.toBeChecked();
    await expect(page.locator('input[name="cic_ev[signup]"]')).toBeChecked();
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('an Event\'s Review Event screen has no time, place or cancel controls, and a forged request for them is refused', async ({ page, request }) => {
    const t = 'Owned reviews ' + uniq();
    const e = await event(request, reviews(t, { booking: '1' }));
    const seed = await (await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } })).json();
    const { row } = await rev(request, e.id);
    await login(page, 'admin');
    const screen = ADMIN + '&ev=' + row.id;
    await page.goto(screen);
    await expect(page.locator('#rev-owner')).toContainText(OWNS);
    await expect(page.locator('#rev-owner a', { hasText: 'Edit the Event' })).toHaveAttribute('href', editLink(e.id));
    await expect(page.locator('input[name=cic_rev_do][value=cancel_event], input[name=cic_rev_do][value=shift]')).toHaveCount(0);
    await expect(page.getByRole('button', { name: /Cancel this Review Event|Shift every time/ })).toHaveCount(0);
    await expect(page.locator('#rev-settings')).toBeVisible(); // its booking settings stay here (B1)
    await flushQueue(request);
    await clearMail(request);

    // a request the screen does not offer, with a valid nonce, is refused: cancel, and Shift of a row marked moved
    const h = { 'X-WP-Nonce': (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
    const forge = async (what) => {
      const nonce = (await (await page.request.get(E2E + 'nonce?action=cic_rev_' + what, { headers: h })).json()).nonce;
      const res = await page.request.post(screen, { form: { _wpnonce: nonce, cic_rev_do: what, ev: row.id } });
      expect(res.ok()).toBeTruthy();
      expect(await res.text()).toMatch(OWNS_FLASH);
    };
    await forge('cancel_event');
    let now = await rev(request, e.id);
    expect(now.row.status).toBe('active');
    expect(now.sessions.find((x) => x.id === seed.sid).status).toBe('booked');
    const stuck = await (await request.post(E2E + 'event-rev-stuck', { data: { id: e.id } })).json();
    expect(stuck.status).toBe('moved');
    await forge('shift');
    now = await rev(request, e.id);
    expect(now.row).toMatchObject({ status: 'moved', start_ts: String(stuck.start_ts) });
    await flushQueue(request);
    expect(await about(request, t)).toEqual([]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('All events shows an Event with booking as "Booking: …", linking to its Review Event screen', async ({ page, request }) => {
    const t = 'Counted reviews ' + uniq();
    const e = await event(request, reviews(t, { booking: '1', date: day(2) }));
    const { row } = await rev(request, e.id);
    await login(page, 'admin');
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=events&type=reviews');
    const tr = page.locator('table.widefat tbody tr', { hasText: t });
    await expect(tr.locator('a', { hasText: 'Booking: 0 Reviewers, 0 booked' })).toHaveAttribute('href', new RegExp('tab=reviews&ev=' + row.id + '$'));
    await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } });
    await page.reload();
    await expect(tr.locator('a', { hasText: 'Booking: 1 Reviewer, 1 booked' })).toHaveAttribute('href', new RegExp('tab=reviews&ev=' + row.id + '$'));
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a Review Event left marked moved says to save its Event, and saving the Event moves it', async ({ page, request }) => {
    const t = 'Stuck reviews ' + uniq();
    const e = await event(request, reviews(t, { booking: '1' }));
    const seed = await (await request.post(E2E + 'event-rev-seed', { data: { id: e.id, login: 'student' } })).json();
    const before = await rev(request, e.id);
    // a save that marked the row moved and stopped before moving it: the row, its Slots and its session are a day behind
    const stuck = await (await request.post(E2E + 'event-rev-stuck', { data: { id: e.id } })).json();
    expect(stuck).toMatchObject({ status: 'moved', new_start: before.row.start_ts });
    await login(page, 'admin');
    await page.goto(ADMIN + '&ev=' + before.row.id);
    await expect(page.locator('#rev-alert')).toContainText('Open the Event and save it');
    await expect(page.locator('#rev-alert a', { hasText: 'Edit the Event' })).toHaveAttribute('href', editLink(e.id));
    await expect(page.locator('#rev-alert button')).toHaveCount(0);

    // staff save the Event as it is: the row catches up, keeping its ID, with the Slots and the booking at the Event's time
    await event(request, { id: e.id });
    const after = await rev(request, e.id);
    expect(after.row).toMatchObject({ id: before.row.id, status: 'active', start_ts: before.row.start_ts, end_ts: before.row.end_ts, new_start: '0', new_end: '0' });
    expect(after.sessions.find((x) => x.id === seed.sid)).toMatchObject({ slot_ts: seed.slots[1], status: 'booked' });
    expect(after.reviewers.find((r) => r.id === seed.rid).slots).toEqual(seed.slots);
    await page.reload();
    await expect(page.locator('#rev-alert')).toHaveCount(0);
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});
