// Illinois Design Expo, phase 3: My Expo. Only people taking part have a My Expo and see the Program's times; a student
// who signs up sees the three Fixed Entries; Expo Attendees add Talks, and a Workshop with a capacity gives Workshop
// Places first come first, then a waitlist that is promoted (and emailed) when a place frees up, also when the place
// holder cancels their sign-up, or when staff give it more places (made open, its places and waitlist become choices;
// given a capacity again, the first to choose get places and the rest wait in order); two
// places can't overlap; a presenter sees what they present; the day downloads as one
// calendar file with stable UIDs; Exhibitor members and a Representative's link see the Exhibitors' entries and the
// table. Then the features on a page: the Program (times only for people taking part, add, reserve and the waitlist),
// My Expo (the day, Remove, the calendar file, a Representative's link), Program Pitch (the form, field errors, a
// resubmit, a withdrawal), Panel invitations (by link and signed in) and the Expo menu's My Expo link.
// Serial: later tests rely on what earlier ones make.
const fs = require('fs');
const { test, expect } = require('@playwright/test');
const { login, waitForMail, clearMail, mail, runCron, watchErrors, leaveDashboard } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
const E2E = '/wp-json/ci-e2e/v1/';
let PK = {};
const IT = {};
const pages = {};
const FEATURES = ['menu', 'program', 'my', 'pitch', 'panel'];
let pg = null; // the test page holding the features (ci-e2e expo-page, deleted after)
let repQ = ''; // a Representative's link query: rep=<id>&t=<token>

/** A signed-in person in a browser context of their own (one per person, made once). */
async function as(browser, who) {
  if (!pages[who]) {
    const page = await (await browser.newContext()).newPage();
    await login(page, who);
    pages[who] = page;
  }
  return pages[who];
}

/** Call a ci/v1 route as the page's signed-in person, with the REST nonce. Returns { status, body, headers, text }. */
async function api(page, method, path, body) {
  const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const r = await page.request.fetch(REST + path, { method, headers: { 'X-WP-Nonce': nonce }, data: body });
  const text = await r.text();
  let json = null;
  try {
    json = JSON.parse(text);
  } catch (e) {
    json = null;
  }
  return { status: r.status(), body: json, headers: r.headers(), text };
}

const my = async (page) => (await api(page, 'GET', 'expo/my')).body;
const entry = (m, title) => m.entries.find((e) => e.title === title);
const PLACE_MAIL = {
  reserved: /^Illinois Design Expo: your place in /,
  waitlisted: /^Illinois Design Expo: you[’']re on the waitlist for /,
  promoted: /^Illinois Design Expo: a place opened up in /,
};
const flushQueue = (request) => runCron(request, 'cic_acct_mailq');

test.beforeAll(async ({ request }) => {
  await request.delete(E2E + 'limits');
  await flushQueue(request); // what earlier runs left queued isn't this spec's
  await clearMail(request);
  const r = await request.post(E2E + 'expo-seed?schedule=defaults');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();
  const item = async (q) => {
    const x = await request.post(E2E + 'expo-item?' + new URLSearchParams(q));
    expect(x.ok(), await x.text()).toBeTruthy();
    return x.json();
  };
  IT.talk = await item({ format: 'talk', title: 'Design systems at scale', start: '11:00', end: '11:45', space: 'Room 101', presenter: 'faculty2' });
  IT.cardboard = await item({ format: 'workshop', title: 'Cardboard prototyping', capacity: '1', start: '13:00', end: '14:00', space: 'Room 102' });
  IT.clay = await item({ format: 'workshop', title: 'Clay modelling', capacity: '5', start: '13:30', end: '14:30', space: 'Room 103' });
  IT.lightning = await item({ format: 'talk', title: 'Lightning talks', start: '14:00', end: '14:30', space: 'Room 101' });
  IT.later = await item({ format: 'talk', title: 'A talk with no time yet' });
  const en = await request.post(E2E + 'expo-entry?' + new URLSearchParams({ title: 'Exhibitor set-up', start: '08:30', end: '09:45', audience: 'exhibitors', fixed: '1', space: 'Main Hall' }));
  expect(en.ok(), await en.text()).toBeTruthy();
  const fp = await request.post(E2E + 'expo-page?features=' + FEATURES.join(','));
  expect(fp.ok()).toBeTruthy();
  pg = await fp.json();
});

test.afterAll(async ({ request }) => {
  for (const p of Object.values(pages)) await p.context().close();
  await request.delete(E2E + 'expo-page'); // later specs that count pages (01, 15) never see it
});

test('a student who isn’t signed up has no My Expo; signed up, it lists the three Fixed Entries', async ({ browser }) => {
  const p = await as(browser, 'student');
  const before = await api(p, 'GET', 'expo/my');
  expect(before.status).toBe(403);
  expect(before.body.code).toBe('cic_expo_not_taking_part');
  expect((await api(p, 'GET', 'expo/me')).body).toMatchObject({ taking_part: false, presenter: false, reviewer: false, program: {} });

  expect((await api(p, 'POST', 'expo/attend')).status).toBe(201);
  const r = await api(p, 'GET', 'expo/my');
  expect(r.status).toBe(200);
  expect(r.headers['cache-control']).toContain('no-store');
  expect(r.body.entries.map((e) => [e.title, e.mine, e.fixed])).toEqual([
    ['Check-in', 'fixed', true],
    ['Career fair', 'fixed', true],
    ['Lunch', 'fixed', true],
  ]);
  expect(r.body.notes).toEqual([]);
  expect(r.body.invitations).toEqual([]);
  expect((await api(p, 'GET', 'expo/me')).body.taking_part).toBe(true);
});

test('only people taking part see the Program’s times', async ({ browser, request }) => {
  const out = await api(await as(browser, 'student3'), 'GET', 'expo/program-times');
  expect(out.status).toBe(403);
  expect(out.body.code).toBe('cic_expo_not_taking_part');
  const r = await api(await as(browser, 'student'), 'GET', 'expo/program-times');
  expect(r.status).toBe(200);
  expect(r.headers['cache-control']).toContain('no-store');
  expect(Object.keys(r.body).map(Number).sort((x, y) => x - y)).toEqual([IT.talk.id, IT.cardboard.id, IT.clay.id, IT.lightning.id].sort((x, y) => x - y));
  expect(r.body[IT.talk.id].space).toBe('Room 101');
  expect(r.body[IT.talk.id].end - r.body[IT.talk.id].start).toBe(45 * 60);
  // the public Program never has them
  expect(JSON.stringify(await (await request.get(REST + 'expo')).json())).not.toContain('Room 101');
});

test('choosing a Talk adds it to My Expo; someone not signed up can’t choose', async ({ browser }) => {
  const p = await as(browser, 'student');
  const r = await api(p, 'POST', 'expo/choose', { item: IT.talk.id });
  expect(r.status).toBe(200);
  expect(r.body).toMatchObject({ status: 'chosen', position: null, notes: [] });
  const m = await my(p);
  expect(entry(m, 'Design systems at scale')).toMatchObject({ mine: 'chosen', fixed: false, item_id: IT.talk.id, space: 'Room 101', format: 'talk' });
  expect(m.entries.map((e) => e.title)).toEqual(['Check-in', 'Career fair', 'Design systems at scale', 'Lunch']);
  expect((await api(p, 'GET', 'expo/me')).body.program).toEqual({ [IT.talk.id]: 'chosen' });
  // again changes nothing
  expect((await api(p, 'POST', 'expo/choose', { item: IT.talk.id })).body.status).toBe('chosen');

  // an item with no time yet is listed last
  expect((await api(p, 'POST', 'expo/choose', { item: IT.later.id })).body.status).toBe('chosen');
  const m2 = await my(p);
  expect(m2.entries[m2.entries.length - 1]).toMatchObject({ title: 'A talk with no time yet', start: null, end: null });
  expect((await api(p, 'DELETE', 'expo/choose', { item: IT.later.id })).body).toEqual({ removed: true });

  const no = await api(await as(browser, 'student3'), 'POST', 'expo/choose', { item: IT.talk.id });
  expect(no.status).toBe(403);
  expect(no.body.code).toBe('cic_expo_not_attending');
  expect((await api(p, 'POST', 'expo/choose', { item: 999999 })).status).toBe(404);
});

let holder = '';
let waiting = '';

test('two students choose a one-place Workshop at once: one gets the place, the other waits and is promoted', async ({ browser, request }) => {
  const s2 = await as(browser, 'student2');
  expect((await api(s2, 'POST', 'expo/attend')).status).toBe(201);
  const s1 = await as(browser, 'student');
  await clearMail(request);
  // both choices wait on the Expo's lock (held here, as a change in progress does; a choice waits up to 10 s,
  // cic_expo_locked()) and go ahead together when it is let go, so they overlap however fast the runner is
  const hold = request.post(E2E + 'expo-hold/' + PK.id + '?secs=3');
  await expect.poll(async () => (await (await request.get(E2E + 'expo-hold/' + PK.id)).json()).held, { timeout: 5000 }).toBe(true);
  const [a, b] = await Promise.all([api(s1, 'POST', 'expo/choose', { item: IT.cardboard.id }), api(s2, 'POST', 'expo/choose', { item: IT.cardboard.id })]);
  expect((await (await hold).json()).held).toBe(true);
  expect([a.status, b.status]).toEqual([200, 200]);
  expect([a.body.status, b.body.status].sort()).toEqual(['place', 'waitlist']);
  holder = a.body.status === 'place' ? 'student' : 'student2';
  waiting = holder === 'student' ? 'student2' : 'student';
  const w = holder === 'student' ? b : a;
  expect(w.body.position).toBe(1);
  // the chooser's own email is sent straight away, not queued
  await waitForMail(request, (x) => PLACE_MAIL.reserved.test(x.subject) && x.to.includes(holder + '@'));
  const wm = await waitForMail(request, (x) => PLACE_MAIL.waitlisted.test(x.subject) && x.to.includes(waiting + '@'));
  expect(wm.message).toMatch(/number 1 on its waitlist/);

  const wp = await as(browser, waiting);
  expect(entry(await my(wp), 'Cardboard prototyping')).toMatchObject({ mine: 'waitlist', position: 1 });
  expect((await api(wp, 'GET', 'expo/me')).body.program[IT.cardboard.id]).toBe('waitlist');

  // the place holder takes it off: the first on the waitlist gets the place and is told
  await clearMail(request);
  const off = await api(await as(browser, holder), 'DELETE', 'expo/choose', { item: IT.cardboard.id });
  expect(off.body).toEqual({ removed: true });
  expect(entry(await my(await as(browser, holder)), 'Cardboard prototyping')).toBeUndefined();
  expect(entry(await my(wp), 'Cardboard prototyping')).toMatchObject({ mine: 'place', position: null });
  // the promoted person's email goes through the mail queue
  expect((await mail(request)).filter((x) => PLACE_MAIL.promoted.test(x.subject))).toEqual([]);
  await flushQueue(request);
  const pm = await waitForMail(request, (x) => PLACE_MAIL.promoted.test(x.subject) && x.to.includes(waiting + '@'));
  expect(pm.message).toContain('Cardboard prototyping');
  expect((await mail(request)).filter((x) => PLACE_MAIL.promoted.test(x.subject) && x.to.includes(holder + '@'))).toEqual([]);
  [holder, waiting] = [waiting, holder]; // the promoted student holds the place now
});

test('a Workshop Place at the same time as another is refused; an overlapping Talk gets a note', async ({ browser }) => {
  const p = await as(browser, holder);
  const r = await api(p, 'POST', 'expo/choose', { item: IT.clay.id });
  expect(r.status).toBe(409);
  expect(r.body.code).toBe('cic_expo_place_clash');
  expect(r.body.message).toContain('Cardboard prototyping');
  expect(entry(await my(p), 'Clay modelling')).toBeUndefined();

  // the other student holds no place then: Clay is theirs, and the overlap is only a note for Talks
  const o = await as(browser, waiting);
  const c = await api(o, 'POST', 'expo/choose', { item: IT.clay.id });
  expect(c.body.status).toBe('place');
  expect(c.body.notes).toEqual([]);
  const t = await api(o, 'POST', 'expo/choose', { item: IT.lightning.id });
  expect(t.body.status).toBe('chosen');
  expect(t.body.notes).toEqual([{ type: 'overlaps', a: 'e' + IT.clay.entry, b: 'e' + IT.lightning.entry, text: 'Clay modelling and Lightning talks overlap.' }]);
  expect((await my(o)).notes).toEqual(t.body.notes);
});

test('My Expo downloads as one calendar file with a stable UID for each entry', async ({ browser, baseURL }) => {
  const p = await as(browser, holder);
  const m = await my(p);
  const timed = m.entries.filter((e) => e.start !== null);
  const r = await api(p, 'GET', 'expo/my.ics');
  expect(r.status).toBe(200);
  expect(r.headers['content-type']).toContain('text/calendar');
  expect(r.headers['content-disposition']).toMatch(/^attachment; filename="illinois-design-expo-\d{4}-\d{2}-\d{2}\.ics"$/);
  expect(r.headers['cache-control']).toContain('no-store');
  expect(r.text).toContain('METHOD:PUBLISH\r\n');
  expect(r.text.split('\r\n').filter((l) => l === 'BEGIN:VEVENT')).toHaveLength(timed.length);
  const uids = (t) => [...t.matchAll(/^UID:(.+)\r$/gm)].map((x) => x[1]);
  expect(uids(r.text).sort()).toEqual(timed.map((e) => 'expo-' + PK.id + '-e' + e.id + '@' + new URL(baseURL).hostname).sort());
  expect(r.text).toContain('SUMMARY:Cardboard prototyping');
  expect(r.text).toContain('LOCATION:Room 102\\, Krannert Center');
  expect(uids((await api(p, 'GET', 'expo/my.ics')).text)).toEqual(uids(r.text)); // the same on every download
  // not taking part: nothing to download
  expect((await api(await as(browser, 'student3'), 'GET', 'expo/my.ics')).status).toBe(403);
});

test('cancelling a sign-up releases the Workshop Place to the waitlist', async ({ browser, request }) => {
  const s3 = await as(browser, 'student3');
  expect((await api(s3, 'POST', 'expo/attend')).status).toBe(201);
  expect((await api(s3, 'POST', 'expo/choose', { item: IT.cardboard.id })).body).toMatchObject({ status: 'waitlist', position: 1 });
  await clearMail(request);
  expect((await api(await as(browser, holder), 'DELETE', 'expo/attend')).status).toBe(200);
  expect(entry(await my(s3), 'Cardboard prototyping')).toMatchObject({ mine: 'place' });
  await flushQueue(request);
  await waitForMail(request, (x) => PLACE_MAIL.promoted.test(x.subject) && x.to.includes('student3@'));
  expect((await api(await as(browser, holder), 'GET', 'expo/my')).status).toBe(403); // not taking part any more
});

test('a presenter takes part and sees what they present', async ({ browser }) => {
  const p = await as(browser, 'faculty2');
  expect((await api(p, 'GET', 'expo/me')).body).toMatchObject({ taking_part: true, presenter: true });
  const m = await my(p);
  expect(entry(m, 'Design systems at scale')).toMatchObject({ mine: 'presenting' });
  expect(m.entries.map((e) => e.title)).toContain('Check-in');
  // a presenter who isn't an Expo Attendee can't choose other items
  expect((await api(p, 'POST', 'expo/choose', { item: IT.clay.id })).body.code).toBe('cic_expo_not_attending');
});

test('staff giving a Workshop more places promote its waitlist; making it open turns places and waiting into choices, and a capacity again gives places first come first', async ({ browser, request }) => {
  const x = await request.post(E2E + 'expo-item?' + new URLSearchParams({ format: 'workshop', title: 'Bookbinding', capacity: '1', start: '15:00', end: '15:30', space: 'Room 102' }));
  expect(x.ok()).toBeTruthy();
  const book = await x.json();
  const first = await as(browser, waiting); // still signed up
  const s3 = await as(browser, 'student3');
  expect((await api(first, 'POST', 'expo/choose', { item: book.id })).body.status).toBe('place');
  expect((await api(s3, 'POST', 'expo/choose', { item: book.id })).body).toMatchObject({ status: 'waitlist', position: 1 });

  await clearMail(request);
  const cap = async (n) => {
    const r = await request.post(E2E + 'expo-item-cap?id=' + book.id + '&capacity=' + n);
    expect(r.ok(), await r.text()).toBeTruthy();
  };
  await cap(2);
  expect(entry(await my(s3), 'Bookbinding')).toMatchObject({ mine: 'place', position: null });
  expect((await mail(request)).filter((x) => PLACE_MAIL.promoted.test(x.subject))).toEqual([]); // queued: a staff change can reach many
  await flushQueue(request);
  const pm = await waitForMail(request, (x) => PLACE_MAIL.promoted.test(x.subject) && x.to.includes('student3@'));
  expect(pm.message).toContain('Bookbinding');

  // full again with a third person waiting; then staff make it an open Workshop
  const f2 = await as(browser, 'faculty2');
  expect((await api(f2, 'POST', 'expo/attend')).status).toBe(201);
  expect((await api(f2, 'POST', 'expo/choose', { item: book.id })).body).toMatchObject({ status: 'waitlist', position: 1 });
  await cap(0);
  for (const p of [first, s3, f2]) expect(entry(await my(p), 'Bookbinding')).toMatchObject({ mine: 'chosen', position: null });
  expect((await api(f2, 'GET', 'expo/me')).body.program[book.id]).toBe('chosen');

  // given a capacity again: the first to choose it gets the place, the others wait in the order they chose it
  await clearMail(request);
  await cap(1);
  expect(entry(await my(first), 'Bookbinding')).toMatchObject({ mine: 'place' });
  expect(entry(await my(s3), 'Bookbinding')).toMatchObject({ mine: 'waitlist', position: 1 });
  expect(entry(await my(f2), 'Bookbinding')).toMatchObject({ mine: 'waitlist', position: 2 });
  expect((await mail(request)).filter((x) => /Bookbinding/.test(x.subject))).toEqual([]); // queued
  await flushQueue(request);
  await waitForMail(request, (x) => PLACE_MAIL.reserved.test(x.subject) && x.to.includes(waiting + '@'));
  expect((await waitForMail(request, (x) => PLACE_MAIL.waitlisted.test(x.subject) && x.to.includes('student3@'))).message).toMatch(/number 1 on its waitlist/);
  expect((await waitForMail(request, (x) => PLACE_MAIL.waitlisted.test(x.subject) && x.to.includes('faculty2@'))).message).toMatch(/number 2 on its waitlist/);
});

test('a free place goes to the next in line who can take it: someone waiting with a clash is skipped, keeps their place in line, and is promoted once the clash is gone', async ({ browser, request }) => {
  const mk = async (title, start, end, space) => {
    const x = await request.post(E2E + 'expo-item?' + new URLSearchParams({ format: 'workshop', title, capacity: '1', start, end, space }));
    expect(x.ok(), await x.text()).toBeTruthy();
    return x.json();
  };
  const weave = await mk('Weaving', '10:30', '11:00', 'Room 104');
  const knot = await mk('Knotting', '10:30', '11:00', 'Room 105');
  const s3 = await as(browser, 'student3');
  const f2 = await as(browser, 'faculty2');
  const w = await as(browser, waiting); // a third person, signed up
  expect((await api(s3, 'POST', 'expo/choose', { item: weave.id })).body.status).toBe('place');
  expect((await api(f2, 'POST', 'expo/choose', { item: knot.id })).body.status).toBe('place');
  expect((await api(f2, 'POST', 'expo/choose', { item: weave.id })).body).toMatchObject({ status: 'waitlist', position: 1 });

  // the place frees up, but the first waiting holds a place at that time: they're skipped, and keep their place in line
  await flushQueue(request);
  await clearMail(request);
  expect((await api(s3, 'DELETE', 'expo/choose', { item: weave.id })).body).toEqual({ removed: true });
  expect(entry(await my(f2), 'Weaving')).toMatchObject({ mine: 'waitlist', position: 1 });
  // a new chooser joins the line behind them and, able to take it, gets the free place: one email, the reserved one
  expect((await api(w, 'POST', 'expo/choose', { item: weave.id })).body).toMatchObject({ status: 'place', position: null });
  expect(entry(await my(f2), 'Weaving')).toMatchObject({ mine: 'waitlist', position: 1 });
  await waitForMail(request, (x) => PLACE_MAIL.reserved.test(x.subject) && x.subject.includes('Weaving') && x.to.includes(waiting + '@'));
  await flushQueue(request);
  expect((await mail(request)).filter((x) => x.subject.includes('Weaving') && x.to.includes(waiting + '@')).map((x) => x.subject)).toHaveLength(1);

  // the place frees up again while they still clash: it stays free; their clashing place goes: the place is theirs, and they're told
  expect((await api(w, 'DELETE', 'expo/choose', { item: weave.id })).body).toEqual({ removed: true });
  expect(entry(await my(f2), 'Weaving')).toMatchObject({ mine: 'waitlist', position: 1 });
  expect((await api(f2, 'DELETE', 'expo/choose', { item: knot.id })).body).toEqual({ removed: true });
  expect(entry(await my(f2), 'Weaving')).toMatchObject({ mine: 'place', position: null });
  await flushQueue(request);
  expect((await waitForMail(request, (x) => PLACE_MAIL.promoted.test(x.subject) && x.to.includes('faculty2@'))).message).toContain('Weaving');

  // a new time for the item: someone skipped for a clash at the old time is promoted
  expect((await api(w, 'POST', 'expo/choose', { item: knot.id })).body.status).toBe('place');
  expect((await api(w, 'POST', 'expo/choose', { item: weave.id })).body).toMatchObject({ status: 'waitlist', position: 1 });
  expect((await api(f2, 'DELETE', 'expo/choose', { item: weave.id })).body).toEqual({ removed: true });
  expect(entry(await my(w), 'Weaving')).toMatchObject({ mine: 'waitlist', position: 1 }); // skipped: they hold Knotting then
  await flushQueue(request);
  await clearMail(request);
  const mv = await request.post(E2E + 'expo-entry?' + new URLSearchParams({ id: String(weave.entry), start: '11:30', end: '12:00' }));
  expect(mv.ok(), await mv.text()).toBeTruthy();
  expect(entry(await my(w), 'Weaving')).toMatchObject({ mine: 'place', position: null });
  await flushQueue(request);
  await waitForMail(request, (x) => PLACE_MAIL.promoted.test(x.subject) && x.subject.includes('Weaving') && x.to.includes(waiting + '@'));
  // tidy: later tests count the Program's Workshops
  for (const it of [weave, knot]) expect((await (await request.post(E2E + 'expo-item?cancel=' + it.id)).json()).status).toBe('cancelled');
  await flushQueue(request);
});

test('Exhibitor members and a Representative’s link see the Exhibitors’ entries and the table', async ({ browser, request }) => {
  // a pending registration is enough to take part
  const e2 = await as(browser, 'employer2');
  const reg = await api(e2, 'POST', 'expo/registration', { package_id: PK.table, looking: 'UX interns', reps: [{ name: 'Rita Rep', email: 'rita.rep@rep-e2e.example' }] });
  expect(reg.status).toBe(201);
  const pend = await my(e2);
  expect(pend.entries.map((e) => [e.title, e.mine])).toEqual([
    ['Exhibitor set-up', 'fixed'],
    ['Check-in', 'fixed'],
    ['Career fair', 'fixed'],
    ['Lunch', 'fixed'],
  ]);
  expect(pend.notes).toEqual([]);
  expect((await my(await as(browser, 'student3'))).entries.map((e) => e.title)).not.toContain('Exhibitor set-up');

  // confirmed, with a table: the Representative's link shows the day and the table, and downloads it
  await clearMail(request);
  expect((await request.post(E2E + 'expo-act?rid=' + reg.body.reg.id + '&action=confirm')).ok()).toBeTruthy();
  expect((await request.post(E2E + 'expo-table?rid=' + reg.body.reg.id + '&tbl=B7')).ok()).toBeTruthy();
  await flushQueue(request); // a Representative's link goes through the mail queue
  const m = await waitForMail(request, (x) => /^Illinois Design Expo: your table at /.test(x.subject) && x.to.includes('rita.rep@'));
  const q = m.message.match(/[?&](rep=\d+&(?:#038;|amp;)?t=\w{32})/)[1].replace(/&(#038;|amp;)/, '&');
  repQ = q;
  const r = await request.get(REST + 'expo/rep?' + q);
  expect(r.status()).toBe(200);
  const b = await r.json();
  expect(b.my.entries.map((e) => [e.title, e.mine])).toEqual([
    ['Exhibitor set-up', 'fixed'],
    ['Check-in', 'fixed'],
    ['Career fair', 'table'],
    ['Lunch', 'fixed'],
  ]);
  expect(entry(b.my, 'Career fair').table).toBe('B7');
  expect(b.my.notes).toEqual([{ type: 'table', table: 'B7', space: '', text: 'Your table: B7.' }]);
  expect(JSON.stringify(b)).not.toMatch(/"(email|token|invitations)"/);
  const ics = await request.get(REST + 'expo/rep?' + q + '&ics=1');
  expect(ics.status()).toBe(200);
  expect(ics.headers()['content-type']).toContain('text/calendar');
  expect((await ics.text()).split('\r\n').filter((l) => l === 'BEGIN:VEVENT')).toHaveLength(4);
  // a wrong token gets no calendar
  // (flip the token's first character, so the wrong token is never the real one by chance)
  const badQ = q.replace(/t=(\w)/, (_, c) => 't=' + (c === 'Z' ? 'Y' : 'Z'));
  expect((await request.get(REST + 'expo/rep?' + badQ + '&ics=1')).status()).toBe(403);
  // the signed-in member sees the table too
  expect((await my(e2)).notes).toEqual([{ type: 'table', table: 'B7', space: '', text: 'Your table: B7.' }]);
});

test('a person who cancels, signs up again and chooses keeps the new choice when the daily task releases old ones', async ({ browser, request }) => {
  const p = await as(browser, waiting);
  expect((await api(p, 'DELETE', 'expo/attend')).status).toBe(200);
  expect((await api(p, 'POST', 'expo/attend')).status).toBe(201);
  expect(entry(await my(p), 'Bookbinding')).toBeUndefined(); // released when they cancelled
  expect((await api(p, 'POST', 'expo/choose', { item: IT.talk.id })).body.status).toBe('chosen');
  await runCron(request, 'cic_expo_daily');
  expect(entry(await my(p), 'Design systems at scale')).toMatchObject({ mine: 'chosen' });
  expect((await api(p, 'GET', 'expo/me')).body.program).toEqual({ [IT.talk.id]: 'chosen' });
});

test('staff see the interest in each item', async ({ browser }) => {
  const a = await as(browser, 'admin');
  await a.goto('/wp-admin/admin.php?page=cic-events&tab=expo&expo=' + PK.id);
  await expect(a.locator('#expo-items tr[data-item="' + IT.cardboard.id + '"] .expo-item-interest')).toHaveText('1 chose · 1 place of 1 · 0 waiting');
  await expect(a.locator('#expo-items tr[data-item="' + IT.talk.id + '"] .expo-item-interest')).toHaveText('1 chose'); // whichever student still chose it, or chose it again
});

/* ---------- The features on a page ---------- */

const sec = (page, id) => page.locator('[data-ci-sec="expo.' + id + '"]');
const card = (page, title) => sec(page, 'program').locator('.expo-item', { hasText: title });
const dayRows = (page) => sec(page, 'my').locator('.expo-day-e');
const routed = new WeakSet();
/** The Expo menu as an Expo with a My Expo page would have it (the test site's menu may not have one). */
async function withMenu(page) {
  if (routed.has(page)) return;
  routed.add(page);
  await page.route((u) => u.pathname === new URL(pg.link).pathname, async (r) => {
    const res = await r.fetch();
    const menu = [{ url: '/events/illinois-design-expo/', label: 'Overview', current: false }, { url: '/events/illinois-design-expo/my-expo/', label: 'My Expo', current: false }];
    await r.fulfill({ response: res, body: (await res.text()).replace(/"expoMenu":(null|\[[^\]]*\])/, '"expoMenu":' + JSON.stringify(menu)) });
  });
}
const myLink = (page) => sec(page, 'menu').locator('a.chip', { hasText: 'My Expo' });
// a time: toLocaleTimeString may give a narrow no-break space before AM and PM
const at = (s) => new RegExp(s.replace(/ (AM|PM)/g, '\\s$1'));

test('signed out: the Program without times, a sign-in link on each item, and no time in the page', async ({ browser, request }) => {
  const page = await (await browser.newContext()).newPage();
  await withMenu(page);
  const errs = watchErrors(page);
  const calls = [];
  page.on('request', (q) => { if (/\/ci\/v1\/expo\/(program-times|my|me|pitches|panel)/.test(q.url())) calls.push(q.url()); });
  await page.goto(pg.link);
  const talk = card(page, 'Design systems at scale');
  await expect(talk.locator('.expo-fmt')).toHaveText('Talk');
  await expect(talk.locator('.expo-item-d')).toHaveText('About Design systems at scale.');
  await expect(talk.locator('.expo-item-people')).toContainText('Fay Culty');
  await expect(talk.locator('a.expo-signin')).toHaveText('Sign in to add this to your day');
  expect(await talk.locator('a.expo-signin').getAttribute('href')).toContain('to=');
  await expect(sec(page, 'program').locator('.expo-item-when')).toHaveCount(0);
  await expect(sec(page, 'program').locator('[data-action="expo-choose"]')).toHaveCount(0);
  // the format filter
  await sec(page, 'program').getByRole('button', { name: 'Workshops' }).click();
  await expect(sec(page, 'program').locator('.expo-item .expo-fmt')).toHaveText(['Workshop', 'Workshop', 'Workshop']);
  await sec(page, 'program').getByRole('button', { name: 'All' }).click();
  await expect(talk).toBeVisible();
  // My Expo asks them to sign in; no pitch form, no invitations, no My Expo link in the menu
  await expect(sec(page, 'my').locator('.expo-line')).toHaveText('Sign in to see your day at the Expo');
  await expect(page.locator('#expo-pitch-form, .expo-invite')).toHaveCount(0);
  await expect(myLink(page)).toBeHidden();
  await expect(sec(page, 'menu').locator('a.chip', { hasText: 'Overview' })).toBeVisible();
  // no time or Space anywhere: not in the page's HTML, not in CI.expo
  const html = await (await request.get(pg.link)).text();
  for (const s of ['11:00', '11:45', '1:00 PM', '13:00', 'Room 101', 'Room 102', 'Main Hall']) expect(html, s).not.toContain(s);
  const ci = JSON.stringify(await page.evaluate(() => window.CI.expo));
  expect(ci).toContain('Design systems at scale');
  expect(ci).not.toMatch(/Room 10|Main Hall|"space"/);
  for (const it of await page.evaluate(() => window.CI.expo.program)) expect(Object.keys(it).sort()).toEqual(['audience', 'capacity', 'descr', 'format', 'id', 'image', 'left', 'people', 'title']);
  expect(await page.content()).not.toMatch(/11:00|Room 101/);
  expect(calls).toEqual([]);
  expect(errs).toEqual([]);
  await page.context().close();
});

test('a student signs up from the Program, sees the times, adds a Talk, reserves a place, joins a waitlist and downloads the day', async ({ browser }) => {
  const p = await as(browser, holder); // not signed up since they cancelled
  await withMenu(p);
  const errs = watchErrors(p);
  await p.goto(pg.link);
  await expect(sec(p, 'my').locator('.expo-line')).toHaveText('My Expo is for people taking part in the Expo: sign up to attend, or register your organization’s table.');
  await expect(sec(p, 'program').locator('.expo-line')).toHaveText('Sign up for the Expo to add Workshops, Talks and Panels to My Expo.');
  await expect(sec(p, 'program').locator('.expo-item-when')).toHaveCount(0);
  await expect(myLink(p)).toBeHidden();

  await sec(p, 'program').locator('[data-action="expo-attend"]').click();
  await expect(card(p, 'Design systems at scale').locator('.expo-item-when')).toHaveText(at('11:00 AM – 11:45 AM · Room 101'));
  await expect(card(p, 'A talk with no time yet').locator('.expo-item-when')).toHaveText('Time to be announced');
  await expect(myLink(p)).toBeVisible();
  await expect(dayRows(p).locator('.expo-day-w b')).toHaveText(['Check-in', 'Career fair', 'Lunch']);
  await expect(dayRows(p).locator('[data-action="expo-unchoose"]')).toHaveCount(0); // Fixed Entries can't be removed

  const light = card(p, 'Lightning talks');
  await light.getByRole('button', { name: 'Add to My Expo' }).click();
  await expect(light.locator('.expo-mine')).toHaveText('Added');
  const clay = card(p, 'Clay modelling');
  await clay.getByRole('button', { name: 'Reserve a place' }).click();
  await expect(clay.locator('.expo-mine')).toHaveText('Your place');
  await expect(clay.locator('.expo-note')).toHaveText(['Clay modelling and Lightning talks overlap.']);
  const board = card(p, 'Cardboard prototyping'); // its one place is taken
  await board.getByRole('button', { name: 'Join the waitlist' }).click();
  await expect(board.locator('.expo-wait')).toHaveText('Waitlist #1');

  await expect(dayRows(p).locator('.expo-day-w b')).toHaveText(['Check-in', 'Career fair', 'Lunch', 'Cardboard prototyping', 'Clay modelling', 'Lightning talks']);
  await expect(dayRows(p).filter({ hasText: 'Cardboard prototyping' }).locator('.expo-wait')).toHaveText('Waitlist #1');
  await expect(dayRows(p).filter({ hasText: 'Clay modelling' }).locator('.expo-day-t')).toHaveText(at('1:30 PM – 2:30 PM'));
  await expect(dayRows(p).filter({ hasText: 'Clay modelling' }).locator('.expo-day-s')).toHaveText('Room 103');
  await expect(sec(p, 'my').locator('.expo-note')).toContainText(['Clay modelling and Lightning talks overlap.']);
  // a Remove the server refuses shows its message on the row
  await p.route('**/ci/v1/expo/choose', (r) => (r.request().method() === 'DELETE' ? r.fulfill({ status: 409, contentType: 'application/json', body: JSON.stringify({ code: 'cic_expo_over', message: 'This Expo is over', data: { status: 409 } }) }) : r.continue()), { times: 1 });
  await dayRows(p).filter({ hasText: 'Lightning talks' }).getByRole('button', { name: 'Remove' }).click();
  await expect(dayRows(p).filter({ hasText: 'Lightning talks' }).locator('.expo-day-err')).toHaveText('This Expo is over');
  await dayRows(p).filter({ hasText: 'Lightning talks' }).getByRole('button', { name: 'Remove' }).click();
  await expect(dayRows(p).filter({ hasText: 'Lightning talks' })).toHaveCount(0);
  await expect(light.getByRole('button', { name: 'Add to My Expo' })).toBeVisible();

  const [dl] = await Promise.all([p.waitForEvent('download'), sec(p, 'my').getByRole('button', { name: 'Add to calendar' }).click()]);
  expect(dl.suggestedFilename()).toMatch(/^illinois-design-expo-\d{4}-\d{2}-\d{2}\.ics$/);
  const ics = fs.readFileSync(await dl.path(), 'utf8');
  expect(ics).toContain('SUMMARY:Clay modelling');
  expect(ics).not.toContain('SUMMARY:Lightning talks');
  expect(ics.split('\r\n').filter((l) => l === 'BEGIN:VEVENT')).toHaveLength(5);
  expect(errs).toEqual([]);
});

let pitchId = 0;
test('employer2 pitches a Talk through the form; staff ask for changes; the pitch is sent again and withdrawn', async ({ browser, request }) => {
  const p = await as(browser, 'employer2');
  const errs = watchErrors(p);
  await p.goto(pg.link);
  const box = sec(p, 'pitch');
  await box.getByRole('button', { name: /Send our pitch/ }).click();
  await expect(box.locator('.expo-err')).toHaveText('Check the highlighted fields.');
  await expect(box.locator('#expo-pf-format .err')).toHaveText('Choose Workshop or Talk.');
  await expect(box.locator('#expo-pf-title .err')).toHaveText('Give it a title, in 190 characters or fewer.');
  await expect(box.locator('#expo-pf-length .err')).toHaveText('Choose 30, 45, 60 or 90 minutes.');
  await box.getByLabel('Talk').check();
  await box.getByLabel('Title *').fill('Hiring for R&D "research"');
  await box.getByLabel(/^Description/).fill('How we hire researchers.');
  await box.getByLabel(/^Length/).selectOption('45');
  await box.getByRole('button', { name: 'Add a co-presenter' }).click();
  await box.locator('#expo-cp-n0').fill('Cora Presenter');
  await box.locator('#expo-cp-e0').fill('not an email');
  await box.getByRole('button', { name: /Send our pitch/ }).click();
  await expect(box.locator('#expo-pf-copresenters .err')).toHaveText('Each co-presenter needs a name and a valid email.');
  await expect(box.getByLabel('Title *')).toHaveValue('Hiring for R&D "research"'); // kept through the redraw
  await box.locator('#expo-cp-e0').fill('cora@acme-e2e.example');
  await box.getByRole('button', { name: /Send our pitch/ }).click();
  await expect(box.locator('.expo-saved')).toHaveText('Thanks: we got your pitch and emailed you a copy. We’ll be in touch once staff have looked at it.');
  const item = box.locator('.expo-pitch', { hasText: 'Hiring for R&D "research"' });
  await expect(item.locator('.expo-chip')).toHaveText('Waiting for staff');
  pitchId = Number(await item.getAttribute('data-pitch'));
  await expect(box.getByLabel('Title *')).toHaveValue(''); // a fresh form for another

  const ask = await request.post(E2E + 'expo-pitch-act?' + new URLSearchParams({ id: pitchId, action: 'changes', note: 'Make it shorter & simpler <i>please</i>.' }));
  expect(ask.ok(), await ask.text()).toBeTruthy();
  await p.reload();
  await expect(item.locator('.expo-chip')).toHaveText('Changes asked for');
  await expect(item.locator('.expo-note')).toHaveText('From Industry Relations: Make it shorter & simpler please.');
  await item.getByRole('button', { name: 'Change and send again' }).click();
  await expect(box.getByLabel('Title *')).toHaveValue('Hiring for R&D "research"');
  await expect(box.locator('#expo-cp-e0')).toHaveValue('cora@acme-e2e.example');
  await box.getByLabel(/^Length/).selectOption('30');
  await box.getByRole('button', { name: /Send it again/ }).click();
  await expect(box.locator('.expo-saved')).toHaveText('Thanks: your changed pitch is with staff again.');
  await expect(item.locator('.expo-chip')).toHaveText('Waiting for staff');
  await expect(item).toContainText('30 minutes');

  p.once('dialog', (d) => d.accept());
  await item.getByRole('button', { name: 'Withdraw' }).click();
  await expect(item.locator('.expo-chip')).toHaveText('Withdrawn by you');
  await expect(item.getByRole('button')).toHaveCount(0);
  expect(errs).toEqual([]);
});

test('people who may not pitch see no pitch form', async ({ browser }) => {
  const p = await as(browser, 'student3');
  await p.goto(pg.link);
  await expect(dayRows(p).first()).toBeVisible(); // GET /expo/me has answered
  await expect(sec(p, 'pitch').locator('#expo-pitch-form')).toHaveCount(0);
  await expect(sec(p, 'pitch')).toBeHidden();
});

test('a Panelist accepts through the invitation link; the link leaves the address; a second answer shows what stands; a bad link gets the server’s message', async ({ browser, request }) => {
  const inv = await (await request.post(E2E + 'expo-invite?' + new URLSearchParams({ login: 'alum2', title: 'Careers in research' }))).json();
  expect(inv.accept.sig).toMatch(/^[0-9a-f]{64}$/);
  const page = await (await browser.newContext()).newPage();
  const errs = watchErrors(page);
  // while GET /expo/panel is held, the link is still in the address: the sign-in links never carry it
  let release;
  const held = new Promise((r) => { release = r; });
  await page.route('**/ci/v1/expo/panel?*', async (r) => { await held; await r.continue(); }, { times: 1 });
  const res = await page.goto(pg.link + '?' + new URLSearchParams(inv.accept));
  expect(res.status()).toBe(200);
  expect(new URL(page.url()).searchParams.get('sig')).toBe(inv.accept.sig);
  const signin = card(page, 'Design systems at scale').locator('a.expo-signin');
  await expect(signin).toBeVisible();
  const href = decodeURIComponent(await signin.getAttribute('href'));
  expect(href).toContain('to=');
  expect(href).not.toMatch(/sig=|panel=|[?&]do=/);
  release();
  const box = sec(page, 'panel');
  await expect(box.locator('.expo-invite')).toContainText('Careers in research');
  await expect(box.locator('.expo-invite')).toContainText('Illinois Design Expo (e2e)');
  await expect(box.locator('.expo-invite')).toContainText('Krannert Center');
  expect(new URL(page.url()).search).toBe(''); // panel, do and s are gone from the address
  expect(await page.content()).not.toContain(inv.accept.sig);
  await box.getByRole('button', { name: 'Accept the invitation' }).click();
  await expect(box.locator('.expo-line').last()).toHaveText('You’ve accepted. Thank you for joining the Panel.');
  await expect(box.getByRole('button')).toHaveCount(0);
  await page.reload(); // the Program shows the Panelist now
  await expect(card(page, 'Careers in research').locator('.expo-item-people')).toContainText('Al Umna');
  // the decline link of an accepted Panelist drops them out
  await page.goto(pg.link + '?' + new URLSearchParams(inv.decline));
  await expect(box.getByRole('button', { name: 'Drop out of the Panel' })).toBeVisible();

  // answered meanwhile (here, declined by its other link): the 409's answer is shown
  const two = await (await request.post(E2E + 'expo-invite?' + new URLSearchParams({ login: 'alum2', title: 'Second panel' }))).json();
  await page.goto(pg.link + '?' + new URLSearchParams(two.accept));
  await expect(box.getByRole('button', { name: 'Accept the invitation' })).toBeVisible();
  expect((await request.post('/wp-json/ci/v1/expo/panel', { data: two.decline })).status()).toBe(200);
  await box.getByRole('button', { name: 'Accept the invitation' }).click();
  await expect(box.locator('.expo-saved')).toHaveText('You’ve already declined this invitation.');
  await expect(box.locator('.expo-line').last()).toHaveText('You’ve declined. Thank you for letting us know.');

  // a bad link: the server's message
  await page.goto(pg.link + '?' + new URLSearchParams({ ...inv.accept, sig: '0'.repeat(64) }));
  await expect(box.locator('.err')).toHaveText('That link isn’t valid any more. Write to Industry Relations for a new one.');
  expect(new URL(page.url()).search).toBe('');
  expect(errs).toEqual([]);
  await page.context().close();
});

test('a signed-in invitee answers from Panel invitations, and the Panel joins My Expo', async ({ browser, request }) => {
  const inv = await (await request.post(E2E + 'expo-invite?' + new URLSearchParams({ login: 'faculty2', title: 'Teaching design', start: '15:00', end: '15:45', space: 'Room 101' }))).json();
  expect(inv.person).toBeGreaterThan(0);
  const p = await as(browser, 'faculty2');
  const errs = watchErrors(p);
  await p.goto(pg.link);
  const row = sec(p, 'panel').locator('.expo-invite', { hasText: 'Teaching design' });
  await expect(row).toContainText('You’re invited to be a Panelist on');
  await expect(dayRows(p).filter({ hasText: 'Teaching design' })).toHaveCount(0);
  await row.getByRole('button', { name: 'Accept the invitation' }).click();
  await expect(sec(p, 'panel')).toContainText('You’ve accepted. Thank you for joining the Panel.');
  const mine = dayRows(p).filter({ hasText: 'Teaching design' });
  await expect(mine.locator('.expo-mine')).toHaveText('Panelist');
  await expect(mine.locator('.expo-day-t')).toHaveText(at('3:00 PM – 3:45 PM'));
  await expect(mine.locator('[data-action="expo-unchoose"]')).toHaveCount(0);
  expect(errs).toEqual([]);
});

test('a Representative’s link shows their day read-only and downloads it, the token only in memory', async ({ browser }) => {
  expect(repQ).toMatch(/^rep=\d+&t=\w{32}$/);
  const token = repQ.split('t=')[1];
  const page = await (await browser.newContext()).newPage();
  const errs = watchErrors(page);
  await page.goto(pg.link + '?' + repQ);
  await expect(sec(page, 'my').locator('.expo-line')).toHaveText('Your day at Illinois Design Expo (e2e)');
  await expect(dayRows(page).locator('.expo-day-w b')).toHaveText(['Exhibitor set-up', 'Check-in', 'Career fair', 'Lunch']);
  await expect(dayRows(page).filter({ hasText: 'Career fair' }).locator('.expo-mine')).toHaveText('Your table B7');
  await expect(sec(page, 'my').locator('.expo-note')).toHaveText(['Your table: B7.']);
  await expect(sec(page, 'my').locator('[data-action="expo-unchoose"]')).toHaveCount(0);
  expect(new URL(page.url()).search).toBe('');
  expect(await page.content()).not.toContain(token);
  const [dl] = await Promise.all([page.waitForEvent('download'), sec(page, 'my').getByRole('button', { name: 'Add to calendar' }).click()]);
  const ics = fs.readFileSync(await dl.path(), 'utf8');
  expect(ics.split('\r\n').filter((l) => l === 'BEGIN:VEVENT')).toHaveLength(4);
  expect(ics).toContain('SUMMARY:Exhibitor set-up');
  expect(await page.content()).not.toContain(token);
  expect(errs).toEqual([]);
  await page.context().close();
});

/* ---------- The Program and My Expo pages, the Expo menu, My Expo on the landing and in the account ---------- */

const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
/** WCAG 2 A/AA problems in the page's main area, once it has drawn and scrolled through. */
async function axe(page) {
  await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); } window.scrollTo(0, 0); });
  await page.waitForTimeout(600);
  await page.addScriptTag({ content: AXE });
  return page.evaluate(async () => (await window.axe.run('main', { runOnly: ['wcag2a', 'wcag2aa'] })).violations
    .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')));
}
const EXPO_PAGES = [
  ['expo-program', '/events/illinois-design-expo/program/', 'Program', ['menu', 'program', 'pitch'], []],
  ['expo-my', '/events/illinois-design-expo/my-expo/', 'My Expo', ['menu', 'my', 'panel'], []],
];
const MENU_ALL = ['Overview', 'Exhibitors', 'Program', 'For partners', 'For students', 'My Expo'];

test('the Program and My Expo pages: under the Expo, published, with their heading and features; not on Convert pages', async ({ browser, request }) => {
  const a = await as(browser, 'admin');
  const hdr = { 'X-WP-Nonce': (await (await a.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim() };
  const page = await (await browser.newContext()).newPage();
  for (const [view, path, title, feats, show] of EXPO_PAGES) {
    const id = (await (await request.get(E2E + 'page/' + view)).json()).id;
    expect(id, view).toBeGreaterThan(0);
    const p = await (await a.request.get('/wp-json/wp/v2/pages/' + id + '?context=edit', { headers: hdr })).json();
    expect(p.status, view).toBe('publish');
    expect(new URL(p.link).pathname, view).toBe(path);
    expect(p.title.raw).toBe(title);
    const c = p.content.raw;
    expect(c.indexOf('"s":"expo.menu","c":true'), view + ': the menu under the heading').toBeGreaterThan(c.indexOf('wp:post-title'));
    for (const f of feats) expect(c.split('<!-- wp:ci/section {"s":"expo.' + f + '","c":true} /-->').length - 1, view + ': ' + f).toBe(1);
    expect(c).not.toMatch(/"s":"[a-z.-]+"(?!,"c":true)[,}]/); // no section that isn't a feature
    // exactly its "Show to" groups (none on these two: theme expo-pages.php ci_page_blocks_for())
    expect([...c.matchAll(/"ciShowTo":"([a-z-]+)"/g)].map((m) => m[1]).sort(), view + ': its Show to groups').toEqual([...show].sort());
    // signed out
    const errs = watchErrors(page);
    await page.goto(path);
    await expect(page.locator('h1')).toHaveText(title);
    expect((await page.locator('#view').innerText()).length, view).toBeGreaterThan(100);
    for (const f of feats) await expect(sec(page, f), view + ': ' + f).toHaveCount(1);
    if (feats.includes('pitch')) await expect(page.getByRole('heading', { name: 'Pitch a workshop or talk' }), 'signed out: no pitch').toBeHidden();
    expect(errs).toEqual([]);
  }
  // the Program's items, without times; My Expo asks them to sign in
  await page.goto('/events/illinois-design-expo/program/');
  await expect(card(page, 'Design systems at scale')).toBeVisible();
  await expect(sec(page, 'program').locator('.expo-item-when')).toHaveCount(0);
  await page.goto('/events/illinois-design-expo/my-expo/');
  await expect(sec(page, 'my').locator('.expo-line')).toHaveText('Sign in to see your day at the Expo');
  await expect(page.getByRole('heading', { name: 'What’s on My Expo' })).toBeVisible();
  await page.context().close();

  // neither is listed on Appearance › Convert pages
  await a.goto('/wp-admin/themes.php?page=ci-convert');
  const names = await a.locator('.ci-convert tbody tr td:first-child strong').allTextContents();
  expect(names).toContain('Illinois Design Expo');
  for (const [, , title] of EXPO_PAGES) expect(names).not.toContain(title);
});

test('signed in: the Program page offers a pitch to a partner, not to faculty; My Expo shows the day', async ({ browser }) => {
  const e = await as(browser, 'employer2');
  await e.goto('/events/illinois-design-expo/program/');
  await expect(e.locator('#expo-pitch-form')).toHaveCount(1);
  await expect(e.getByRole('heading', { name: 'Pitch a workshop or talk' })).toBeVisible();
  const s = await as(browser, 'faculty2'); // a presenter and a Panelist
  const errs = watchErrors(s);
  await s.goto('/events/illinois-design-expo/program/');
  await expect(card(s, 'Design systems at scale').locator('.expo-item-when')).toHaveText(at('11:00 AM – 11:45 AM · Room 101'));
  await expect(s.locator('#expo-pitch-form')).toHaveCount(0);
  await expect(s.getByRole('heading', { name: 'Pitch a workshop or talk' })).toBeHidden();
  await s.goto('/events/illinois-design-expo/my-expo/');
  await expect(dayRows(s).filter({ hasText: 'Teaching design' }).locator('.expo-mine')).toHaveText('Panelist');
  await expect(sec(s, 'menu').locator('a.chip', { hasText: 'My Expo' })).toHaveAttribute('aria-current', 'page');
  expect(errs).toEqual([]);
});

test('an Expo menu made before them gains Program and My Expo once, in the dashboard; an editor’s removal sticks', async ({ browser, request }) => {
  const menu = async (q) => (await (q ? request.post(E2E + 'expo-menu?' + q) : request.get(E2E + 'expo-menu'))).json();
  try {
    await leaveDashboard(browser); // an admin page left open by an earlier test would run the upgrade from its Heartbeat
    const before = await menu('do=reset');
    expect(before.labels).toEqual(['Overview', 'Exhibitors', 'For partners', 'For students']);
    expect(before.v2).toBe(false);
    // the front of the site never runs it
    await request.get('/events/illinois-design-expo/');
    expect(await menu()).toEqual(before);
    const a = await as(browser, 'admin');
    for (let i = 0; i < 2; i++) await a.goto('/wp-admin/');
    const after = await menu();
    expect(after.labels).toEqual(['Overview', 'Exhibitors', 'For partners', 'For students', 'Program', 'My Expo']);
    expect(after.v2).toBe(true);
    // an editor removes My Expo: it doesn't come back
    expect((await menu('do=remove&view=expo-my')).labels).not.toContain('My Expo');
    await a.goto('/wp-admin/');
    expect((await menu()).labels).toEqual(['Overview', 'Exhibitors', 'For partners', 'For students', 'Program']);
  } finally {
    expect((await menu('do=restore')).labels).toEqual(MENU_ALL);
  }
});

test('the landing conversion puts My Expo right after the status; on the landing it draws only for people taking part', async ({ browser, request }) => {
  const c = (await (await request.get(E2E + 'convert/expo')).json()).content;
  const f = (id) => c.indexOf('<!-- wp:ci/section {"s":"expo.' + id + '","c":true} /-->');
  expect(f('status')).toBeGreaterThan(-1);
  expect(f('my')).toBeGreaterThan(f('status'));
  expect(f('my')).toBeLessThan(f('rep'));
  expect(c.indexOf('Your <i>day</i>')).toBeGreaterThan(f('status'));
  expect(c.split('"s":"expo.my"').length - 1).toBe(1);
  // the features page as if it were the landing page (CI.routes.expo)
  const asLanding = async (page) => {
    await page.route((u) => u.pathname === new URL(pg.link).pathname, async (r) => {
      const res = await r.fetch();
      await r.fulfill({ response: res, body: (await res.text()).replace(/("routes":\{[^}]*?"expo":")[^"]*(")/, '$1' + pg.link + '$2') });
    });
  };
  const out = await (await browser.newContext()).newPage();
  await asLanding(out);
  const errs = watchErrors(out);
  await out.goto(pg.link);
  expect(await out.evaluate(() => window.CI.routes.expo)).toBe(pg.link);
  await expect(sec(out, 'program').locator('.expo-item').first()).toBeVisible();
  await expect(sec(out, 'my').locator('.expo-my-box')).toBeHidden();
  await expect(sec(out, 'my').locator('.expo-line')).toHaveCount(0);
  expect(errs).toEqual([]);
  await out.context().close();
  const r = await (await browser.newContext()).newPage();
  await login(r, 'reviewer');
  expect((await api(r, 'GET', 'expo/me')).body.taking_part).toBe(false);
  await asLanding(r);
  await r.goto(pg.link);
  await expect(sec(r, 'program').locator('.expo-item').first()).toBeVisible();
  await r.waitForLoadState('networkidle');
  await expect(sec(r, 'my').locator('.expo-my-box')).toBeHidden();
  await r.context().close();
  const s = await (await browser.newContext()).newPage();
  await login(s, 'faculty2');
  await asLanding(s);
  await s.goto(pg.link);
  await expect(dayRows(s).filter({ hasText: 'Teaching design' })).toHaveCount(1);
  await s.context().close();
});

test('the account shows a My Expo card to someone taking part, and not to anyone else', async ({ browser }) => {
  for (const [who, shows] of [['faculty2', true], ['reviewer', false]]) {
    const p = await (await browser.newContext()).newPage();
    await login(p, who);
    expect((await api(p, 'GET', 'expo/me')).body.taking_part, who).toBe(shows);
    const errs = watchErrors(p);
    const me = p.waitForResponse((x) => /\/ci\/v1\/expo\/me/.test(x.url()));
    await p.goto('/account/');
    await me;
    await expect(p.locator('.ac-stats'), who).toBeVisible();
    if (shows) {
      const card = p.locator('#ac-myexpo');
      await expect(card.getByRole('heading', { name: 'My Expo' })).toBeVisible();
      expect(new URL(await card.getByRole('link', { name: /Open My Expo/ }).getAttribute('href'), 'http://x').pathname).toBe('/events/illinois-design-expo/my-expo/');
    } else {
      await p.waitForTimeout(300);
      await expect(p.locator('#ac-myexpo'), who).toHaveCount(0);
    }
    expect(errs, who).toEqual([]);
    await p.context().close();
  }
});

for (const theme of ['light', 'dark']) {
  test('axe passes on the Program and My Expo pages in ' + theme, async ({ browser, baseURL }) => {
    const ctx = await browser.newContext({ baseURL, colorScheme: theme });
    const page = await ctx.newPage();
    for (const [view, path] of EXPO_PAGES) {
      await page.goto(path);
      expect(await axe(page), view + ' (' + theme + ')').toEqual([]);
    }
    await ctx.close();
  });
}
