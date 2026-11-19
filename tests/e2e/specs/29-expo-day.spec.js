// Illinois Design Expo, phase 3: My Expo. Only people taking part have a My Expo and see the Program's times; a student
// who signs up sees the three Fixed Entries; Expo Attendees add Talks, and a Workshop with a capacity gives Workshop
// Places first come first, then a waitlist that is promoted (and emailed) when a place frees up, also when the place
// holder cancels their sign-up, or when staff give it more places (made open, its places and waitlist become choices;
// given a capacity again, the first to choose get places and the rest wait in order); two
// places can't overlap; a presenter sees what they present; the day downloads as one
// calendar file with stable UIDs; Exhibitor members and a Representative's link see the Exhibitors' entries and the
// table. Serial: later tests rely on what earlier ones make.
const { test, expect } = require('@playwright/test');
const { login, waitForMail, clearMail, mail, runCron } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
const E2E = '/wp-json/ci-e2e/v1/';
let PK = {};
const IT = {};
const pages = {};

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

test.beforeAll(async ({ request }) => {
  await request.delete(E2E + 'limits');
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
});

test.afterAll(async () => {
  for (const p of Object.values(pages)) await p.context().close();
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
  const [a, b] = await Promise.all([api(s1, 'POST', 'expo/choose', { item: IT.cardboard.id }), api(s2, 'POST', 'expo/choose', { item: IT.cardboard.id })]);
  expect([a.status, b.status]).toEqual([200, 200]);
  expect([a.body.status, b.body.status].sort()).toEqual(['place', 'waitlist']);
  holder = a.body.status === 'place' ? 'student' : 'student2';
  waiting = holder === 'student' ? 'student2' : 'student';
  const w = holder === 'student' ? b : a;
  expect(w.body.position).toBe(1);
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

test('My Expo downloads as one calendar file with a stable UID for each entry', async ({ browser }) => {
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
  expect(uids(r.text).sort()).toEqual(timed.map((e) => 'expo-' + PK.id + '-e' + e.id + '@localhost').sort());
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
  await waitForMail(request, (x) => PLACE_MAIL.reserved.test(x.subject) && x.to.includes(waiting + '@'));
  expect((await waitForMail(request, (x) => PLACE_MAIL.waitlisted.test(x.subject) && x.to.includes('student3@'))).message).toMatch(/number 1 on its waitlist/);
  expect((await waitForMail(request, (x) => PLACE_MAIL.waitlisted.test(x.subject) && x.to.includes('faculty2@'))).message).toMatch(/number 2 on its waitlist/);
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
  const m = await waitForMail(request, (x) => /^Illinois Design Expo: your table at /.test(x.subject) && x.to.includes('rita.rep@'));
  const q = m.message.match(/[?&](rep=\d+&(?:#038;|amp;)?t=\w{32})/)[1].replace(/&(#038;|amp;)/, '&');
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
  expect((await request.get(REST + 'expo/rep?' + q.replace(/t=\w/, 't=Z') + '&ics=1')).status()).toBe(403);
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
