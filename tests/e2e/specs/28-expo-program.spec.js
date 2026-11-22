// Illinois Design Expo, phase 3: Spaces, the Expo Schedule and the run of show. A new Expo starts with three Fixed
// Entries; staff add Spaces and entries and are warned of clashes; moving the Expo moves every entry; the Review Event
// follows its own entry (its "event moved" Session Change); the run of show and the CSV list the day; New Expo copies
// the Spaces and the schedule. Program Items: staff add a Workshop and its presenters, publish it and time it; GET /expo
// shows it without a time or Space; moving it or the Expo emails its presenters; cancelling an item emails its presenters
// and takes it off the Program. Program Pitches: a partner or an alum pitches (an alum is signed up), a student cannot,
// pitches close, staff ask for changes, approve (a draft item with its presenters) or decline with a note. Panels: staff
// invite from the Panel pool; invitees answer by signed link or from their account; only accepted Panelists are shown;
// one reminder after 5 days. Serial: later tests rely on what earlier ones make.
const { test, expect } = require('@playwright/test');
const { login, mail, waitForMail, clearMail, linkIn, runCron } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
const E2E = '/wp-json/ci-e2e/v1/';
const EXPO_ADMIN = '/wp-admin/admin.php?page=cic-events&tab=expo';
let PK = {};

/** Every browser context this file opens, closed after its last test (a context left open lives as long as the worker). */
const contexts = [];
async function newContext(browser) {
  const ctx = await browser.newContext();
  contexts.push(ctx);
  return ctx;
}
test.afterAll(async () => {
  for (const ctx of contexts.splice(0)) await ctx.close();
});
/** A signed-in person in a browser context of their own. */
async function signedIn(browser, who) {
  const page = await (await newContext(browser)).newPage();
  await login(page, who);
  return page;
}

/** Call a ci/v1 route as the page's signed-in person, with the REST nonce. Returns { status, body }. */
async function api(page, method, path, body) {
  const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const r = await page.request.fetch(REST + path, { method, headers: { 'X-WP-Nonce': nonce }, data: body });
  return { status: r.status(), body: await r.json().catch(() => null) };
}

/** Click something that posts a form, and wait for the screen it goes back to. */
async function submit(page, locator) {
  await Promise.all([page.waitForNavigation(), locator.click()]);
}

const schedule = async (request, expo) => (await request.get(E2E + 'expo-schedule' + (expo ? '?expo=' + expo : ''))).json();
const expoReview = async (request) => (await request.get(E2E + 'expo-review')).json();
const flushQueue = (request) => runCron(request, 'cic_acct_mailq');
/** A time as Chicago reads it: "Y-m-d" and "HH:MM". */
const chicago = (ts) => {
  const d = new Date(ts * 1000);
  return {
    day: d.toLocaleDateString('en-CA', { timeZone: 'America/Chicago' }),
    hm: d.toLocaleTimeString('en-GB', { timeZone: 'America/Chicago', hour: '2-digit', minute: '2-digit' }),
  };
};
const addDays = (ymd, n) => {
  const d = new Date(ymd + 'T12:00:00Z');
  d.setUTCDate(d.getUTCDate() + n);
  return d.toISOString().slice(0, 10);
};
const row = (page, title) => page.locator('#expo-entries tbody tr').filter({ has: page.locator('input[name=title][value="' + title + '"]') });

let admin;

test.beforeAll(async ({ browser, request }) => {
  await request.delete(E2E + 'limits');
  const r = await request.post(E2E + 'expo-seed?schedule=defaults');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();
  admin = await signedIn(browser, 'admin');
});

test('a new Expo has three Fixed Entries', async () => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const rows = admin.locator('#expo-entries tbody tr[data-kind]:not(#expo-entry-new-row)');
  await expect(rows).toHaveCount(3);
  for (const [title, start, end] of [['Check-in', '10:00', '10:30'], ['Career fair', '10:00', '16:00'], ['Lunch', '12:00', '13:00']]) {
    const r = row(admin, title);
    await expect(r.locator('input[name=start]')).toHaveValue(start);
    await expect(r.locator('input[name=end]')).toHaveValue(end);
    await expect(r.locator('input[name=fixed]')).toBeChecked();
    await expect(r.locator('select[name=audience]')).toHaveValue('everyone');
  }
  await expect(row(admin, 'Career fair')).toContainText('Career fair');
  await expect(row(admin, 'Career fair').getByRole('button', { name: /^Delete/ })).toHaveCount(0); // the career fair can't be deleted
  await expect(admin.locator('#expo-clashes')).toHaveCount(0);
});

test('staff add a Space and an entry', async () => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const add = admin.locator('#expo-space-new-row');
  await add.locator('input[name=name]').fill('Room 101');
  await add.locator('input[name=capacity]').fill('30');
  await submit(admin, add.getByRole('button', { name: 'Add Space' }));
  await expect(admin.locator('.notice-success')).toContainText('Added Room 101.');
  await expect(admin.locator('#expo-spaces input[name=name][value="Room 101"]')).toHaveCount(1);

  const e = admin.locator('#expo-entry-new-row');
  await e.locator('input[name=title]').fill('Workshop A');
  await e.locator('input[name=start]').fill('13:00');
  await e.locator('input[name=end]').fill('14:00');
  await e.locator('select[name=space_id]').selectOption({ label: 'Room 101' });
  await submit(admin, e.getByRole('button', { name: 'Add entry' }));
  await expect(admin.locator('.notice-success')).toContainText('Added Workshop A.');
  const r = row(admin, 'Workshop A');
  await expect(r.locator('select[name=space_id] option:checked')).toHaveText('Room 101');
  await expect(r.locator('input[name=fixed]')).not.toBeChecked();
  await expect(r).toContainText('Other');

  // an entry that ends before it starts is refused
  const bad = admin.locator('#expo-entry-new-row');
  await bad.locator('input[name=title]').fill('Backwards');
  await bad.locator('input[name=start]').fill('15:00');
  await bad.locator('input[name=end]').fill('14:00');
  await submit(admin, bad.getByRole('button', { name: 'Add entry' }));
  await expect(admin.locator('.notice-error')).toContainText('The entry must end after it starts.');
  await expect(row(admin, 'Backwards')).toHaveCount(0);

  // a Space an entry uses can't be deleted
  await submit(admin, admin.locator('#expo-spaces tr', { has: admin.locator('input[value="Room 101"]') }).getByRole('button', { name: /^Delete/ }));
  await expect(admin.locator('.notice-error')).toContainText('Room 101 can’t be deleted while it’s in use (1 Schedule Entry).');
});

test('two entries in one Space show a clash warning', async () => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const e = admin.locator('#expo-entry-new-row');
  await e.locator('input[name=title]').fill('Talk B');
  await e.locator('input[name=start]').fill('13:30');
  await e.locator('input[name=end]').fill('14:30');
  await e.locator('select[name=space_id]').selectOption({ label: 'Room 101' });
  await submit(admin, e.getByRole('button', { name: 'Add entry' }));
  await expect(admin.locator('.notice-success')).toContainText('Added Talk B.');
  await expect(admin.locator('#expo-clashes')).toContainText('Room 101: Workshop A and Talk B overlap.');

  // an entry with no Space is never a Space clash; a deleted one is gone
  const x = admin.locator('#expo-entry-new-row');
  await x.locator('input[name=title]').fill('Coffee');
  await x.locator('input[name=start]').fill('13:30');
  await x.locator('input[name=end]').fill('14:00');
  await submit(admin, x.getByRole('button', { name: 'Add entry' }));
  await expect(admin.locator('#expo-clashes li')).toHaveCount(1);
  await submit(admin, row(admin, 'Coffee').getByRole('button', { name: /^Delete/ }));
  await expect(admin.locator('.notice-success')).toContainText('Deleted Coffee.');
  await expect(row(admin, 'Coffee')).toHaveCount(0);
});

test('new hours leave the entries where they are and warn about those outside', async () => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await admin.fill('#expo-close', '15:00');
  await submit(admin, admin.getByRole('button', { name: 'Save details' }));
  await expect(admin.locator('.notice-warning.is-dismissible')).toContainText('These Schedule Entries are now outside the Expo’s hours: Career fair (10:00 am–4:00 pm)');
  await expect(row(admin, 'Career fair').locator('input[name=end]')).toHaveValue('16:00');
  await admin.fill('#expo-close', '16:00');
  await submit(admin, admin.getByRole('button', { name: 'Save details' }));
  await expect(admin.locator('.notice-success')).toContainText('Saved.');
});

test('moving the Expo by 7 days moves every entry to the same time of day', async ({ request }) => {
  const before = await schedule(request, PK.id);
  expect(before.entries).toHaveLength(5);
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const day = await admin.inputValue('#expo-date');
  await admin.fill('#expo-date', addDays(day, 7));
  await submit(admin, admin.getByRole('button', { name: 'Save details' }));
  await expect(admin.locator('.notice-success')).toContainText('5 Schedule Entries moved to the new date.');
  const after = await schedule(request, PK.id);
  for (const was of before.entries) {
    const now = after.entries.find((x) => x.id === was.id);
    expect(chicago(now.start_ts)).toEqual({ day: addDays(day, 7), hm: chicago(was.start_ts).hm });
    expect(chicago(now.end_ts)).toEqual({ day: addDays(day, 7), hm: chicago(was.end_ts).hm });
    expect(now.seq).toBe(was.seq + 1);
    expect(now.space_id).toBe(was.space_id);
  }
});

test('the Review Event follows its entry', async ({ browser, request }) => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await submit(admin, admin.getByRole('button', { name: 'Create the Expo’s portfolio review' }));
  await expect(admin.locator('.notice-success')).toContainText('Created Portfolio reviews at');
  const entry = admin.locator('#expo-entries tr[data-kind="review"]');
  await expect(entry).toHaveCount(1);
  await expect(entry.locator('input[name=start]')).toHaveValue('10:00');
  await expect(entry.locator('input[name=end]')).toHaveValue('16:00');
  await expect(entry.locator('select[name=audience]')).toHaveValue('reviewers');
  await expect(entry.locator('input[name=fixed]')).toBeChecked();
  await expect(entry.getByRole('button', { name: /^Delete/ })).toHaveCount(0);

  // an approved Reviewer, and a student booked at the first time
  const REV = await expoReview(request);
  const rae = await signedIn(browser, 'reviewer');
  expect((await api(rae, 'POST', 'reviews/' + REV.id + '/reviewers', { areas: ['Motion'] })).status).toBe(201);
  const RID = (await (await request.get(E2E + 'rev-reviewer?email=reviewer@illinois.edu&event=' + REV.id)).json()).id;
  expect((await (await request.post(E2E + 'rev-approve/' + RID)).json()).ok).toBe(true);
  expect((await (await request.post(E2E + 'rev-session?reviewer=' + RID + '&login=student&slot=' + REV.start_ts)).json()).id).toBeGreaterThan(0);
  // a booking signs the student up (the seam skips that, so they sign up themselves): the session is on their My Expo
  const stu = await signedIn(browser, 'student');
  expect((await api(stu, 'POST', 'expo/attend')).status).toBe(201); // not signed up yet (the seam made the session only)
  const mySession = async () => (await api(stu, 'GET', 'expo/my')).body.entries.find((x) => x.mine === 'review_session');
  expect((await mySession()).title).toMatch(/^Your portfolio review/);
  expect((await mySession()).start).toBe(Number(REV.start_ts));
  await flushQueue(request);
  await clearMail(request);

  // staff move the entry an hour later: the Review Event moves with it, as one row, with its booked session
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await entry.locator('input[name=start]').fill('11:00');
  await submit(admin, entry.getByRole('button', { name: 'Save' }));
  await expect(admin.locator('.notice-success')).toContainText('Saved Portfolio reviews at');
  const now = await expoReview(request);
  expect(now).toMatchObject({ uid: 'expo-' + PK.id, status: 'active', slug: REV.slug, new_start: '0' });
  expect(Number(now.start_ts)).toBe(Number(REV.start_ts) + 3600);
  expect(Number(now.end_ts)).toBe(Number(REV.end_ts));
  const s = await schedule(request, PK.id);
  expect(s.reviews).toBe(1);
  const re = s.entries.find((x) => x.kind === 'review');
  expect(re.start_ts).toBe(Number(now.start_ts));
  expect(re.seq).toBe(1);
  expect((await mySession()).start).toBe(Number(now.start_ts)); // My Expo shows the session at its new time

  await flushQueue(request);
  const inv = await waitForMail(request, (x) => /^Portfolio review: you[’']re booked with/.test(x.subject) && x.to.includes('student@'));
  expect(inv.message).toContain('moved with the event');
});

test('the run of show lists the entries under their Spaces', async ({ browser, request }) => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const href = await admin.locator('#expo-runofshow').getAttribute('href');
  const page = await admin.context().newPage();
  await page.goto(href);
  await expect(page.locator('h1')).toHaveText('Illinois Design Expo (e2e)');
  const head = page.locator('#expo-runofshow thead th');
  await expect(head).toHaveText(['Time', 'Room 101 (30)', 'No Space']);
  await expect(page.locator('#expo-runofshow thead th', { hasText: 'Room 101' })).toHaveAttribute('colspan', '2'); // its two entries overlap
  const room = page.locator('td[data-space="Room 101"]');
  await expect(room).toHaveCount(2);
  await expect(room.filter({ hasText: 'Workshop A' })).toHaveAttribute('rowspan', '4'); // an hour: four 15-minute rows
  await expect(room.filter({ hasText: 'Talk B' })).toHaveCount(1);
  const none = page.locator('td[data-space="No Space"]');
  for (const t of ['Check-in', 'Career fair', 'Lunch', 'Portfolio reviews at']) await expect(none.filter({ hasText: t })).toHaveCount(1);
  await expect(none.filter({ hasText: 'Career fair' })).toContainText('Fixed');
  await expect(none.filter({ hasText: 'Portfolio reviews at' })).toContainText('Reviewers');
  await expect(page.locator('#expo-runofshow tbody tr').first().locator('td').first()).toHaveText('10:00 am');
  await expect(page.locator('#expo-runofshow tbody tr')).toHaveCount(24); // 10:00 to 16:00
  await expect(page.getByRole('link', { name: 'The portfolio review’s own run-of-show' })).toHaveCount(1);
  // signed out, it's refused
  expect((await request.get(href, { maxRedirects: 0 })).status()).not.toBe(200);
  // nor as a student: staff only (expo/schedule.php: wp_die 403 before the nonce), and none of it in the answer
  const stu = await signedIn(browser, 'student');
  const refused = await stu.request.get(href, { maxRedirects: 0 });
  expect(refused.status()).toBe(403);
  expect(await refused.text()).not.toContain('Workshop A');
  await stu.context().close();
});

test('the CSV holds a row for each entry', async ({ browser, request }) => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const href = await admin.locator('#expo-schedule-csv').getAttribute('href');
  const csv = await admin.request.get(href);
  expect(csv.status()).toBe(200);
  const text = await csv.text();
  expect(text.charCodeAt(0)).toBe(0xfeff);
  const lines = text.slice(1).trim().split('\n');
  expect(lines[0]).toBe('Start,End,Space,Title,Kind,Audience,Fixed,Presenters');
  expect(lines).toHaveLength(1 + (await schedule(request, PK.id)).entries.length);
  expect(text).toMatch(/ 13:00","[^"]+ 14:00","Room 101","Workshop A",Other,"Everyone taking part",No,/);
  expect(text).toContain('"Career fair","Career fair","Everyone taking part",Yes');
  expect((await request.get(href, { maxRedirects: 0 })).status()).not.toBe(200);
  // nor as a student: staff only (expo/schedule.php: wp_die 403 before the nonce), and none of it in the answer
  const stu = await signedIn(browser, 'student');
  const refused = await stu.request.get(href, { maxRedirects: 0 });
  expect(refused.status()).toBe(403);
  expect(await refused.text()).not.toContain('Workshop A');
  await stu.context().close();
});

test('New Expo copies Spaces and entries', async ({ request }) => {
  const from = await schedule(request, PK.id);
  await admin.goto(EXPO_ADMIN);
  await admin.getByRole('link', { name: 'New Expo' }).click();
  const copy = admin.getByLabel('Copy Spaces and the schedule from Illinois Design Expo (e2e)');
  await expect(copy).toBeChecked();
  const day = addDays(new Date().toISOString().slice(0, 10), 400);
  await admin.fill('#expo-title', 'Illinois Design Expo (schedule e2e)');
  await admin.fill('#expo-date', day);
  await admin.fill('#expo-open', '09:00');
  await admin.fill('#expo-close', '17:00');
  await submit(admin, admin.getByRole('button', { name: 'Create Expo' }));
  await expect(admin.locator('.notice-success')).toContainText('Copied 1 Space and 5 Schedule Entries from Illinois Design Expo (e2e).');
  const id = Number(new URL(admin.url()).searchParams.get('expo'));
  expect(id).toBeGreaterThan(PK.id);
  const to = await schedule(request, id);
  expect(to.spaces.map((s) => [s.name, s.capacity])).toEqual([['Room 101', 30]]);
  const want = from.entries.filter((x) => x.kind !== 'review');
  expect(to.entries.map((x) => x.title).sort()).toEqual(want.map((x) => x.title).sort());
  for (const w of want) {
    const n = to.entries.find((x) => x.title === w.title);
    expect(n).toMatchObject({ kind: w.kind, audience: w.audience, fixed: w.fixed, seq: 0, space_id: w.space_id ? to.spaces[0].id : 0 });
    expect(chicago(n.start_ts)).toEqual({ day, hm: chicago(w.start_ts).hm });
    expect(chicago(n.end_ts)).toEqual({ day, hm: chicago(w.end_ts).hm });
  }

  // without the tick, a new Expo starts with Check-in, Career fair and Lunch at its own hours
  await admin.goto(EXPO_ADMIN);
  await admin.getByRole('link', { name: 'New Expo' }).click();
  await admin.getByLabel(/Copy Spaces and the schedule from/).uncheck();
  await admin.fill('#expo-title', 'Illinois Design Expo (defaults e2e)');
  await admin.fill('#expo-date', addDays(day, 1));
  await admin.fill('#expo-open', '13:00');
  await admin.fill('#expo-close', '18:00');
  await submit(admin, admin.getByRole('button', { name: 'Create Expo' }));
  const plain = await schedule(request, Number(new URL(admin.url()).searchParams.get('expo')));
  expect(plain.spaces).toEqual([]);
  expect(plain.entries.map((x) => [x.title, chicago(x.start_ts).hm, chicago(x.end_ts).hm, x.fixed])).toEqual([
    ['Check-in', '13:00', '13:30', 1],
    ['Career fair', '13:00', '18:00', 1],
  ]); // lunch (12:00–13:00) isn't within its hours
});

/* ---------- Program Items and their presenters (staff) ---------- */

const ITEM = 'Cardboard prototyping';
const itemEntry = (page) => page.locator('#expo-entries tr[data-kind="item"]', { hasText: ITEM });
const program = async (request) => (await (await request.get(REST + 'expo')).json()).program;

test('staff create a Workshop with presenters, publish it and give it a time', async ({ request }) => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const add = admin.locator('#expo-item-new');
  await add.locator('#expo-item-format').selectOption('workshop');
  await add.locator('#expo-item-title').fill(ITEM);
  await add.locator('#expo-item-descr').fill('Build a chair from one sheet.');
  await add.locator('#expo-item-audience').fill('Industrial Design students');
  await add.locator('#expo-item-capacity').fill('2');
  await submit(admin, add.getByRole('button', { name: 'Add Program Item' }));
  await expect(admin.locator('.notice-success')).toContainText('Added ' + ITEM + '. It’s a draft');
  expect(new URL(admin.url()).searchParams.get('item')).toBeTruthy();

  // presenters: a partner and a faculty member, by email; the same one twice is refused
  for (const [email, name] of [['employer2@acme-e2e.example', 'Emma Ployer'], ['faculty2@illinois.edu', 'Fay Culty']]) {
    await admin.fill('#expo-person-email', email);
    await submit(admin, admin.getByRole('button', { name: 'Add presenter' }));
    await expect(admin.locator('.notice-success')).toContainText('Added ' + name + ' as a presenter.');
  }
  await admin.fill('#expo-person-email', 'EMPLOYER2@acme-e2e.example');
  await submit(admin, admin.getByRole('button', { name: 'Add presenter' }));
  await expect(admin.locator('.notice-error')).toContainText('Emma Ployer is already on this Program Item.');
  await expect(admin.locator('#expo-people tbody tr[data-person]')).toHaveCount(2);
  expect((await program(request)).find((x) => x.title === ITEM)).toBeUndefined(); // a draft isn't public

  // publishing gives it a Schedule Entry with no time yet
  await admin.locator('#expo-item-status').selectOption('published');
  await submit(admin, admin.getByRole('button', { name: 'Save Program Item' }));
  await expect(admin.locator('.notice-success')).toContainText('give it a time and a Space in the Expo Schedule');

  // a published item can't go back to draft, and its format is fixed while it has people
  await admin.locator('#expo-item-status').selectOption('draft');
  await submit(admin, admin.getByRole('button', { name: 'Save Program Item' }));
  await expect(admin.locator('.notice-error')).toContainText('A published item can’t go back to draft. Cancel it instead.');
  await admin.locator('#expo-item-format').selectOption('talk');
  await submit(admin, admin.getByRole('button', { name: 'Save Program Item' }));
  await expect(admin.locator('.notice-error')).toContainText('Remove its people first to change the format.');
  await expect(admin.locator('#expo-item-format')).toHaveValue('workshop');
  await expect(admin.locator('#expo-item-status')).toHaveValue('published');
  const it = admin.locator('#expo-items tbody tr', { hasText: ITEM });
  await expect(it).toContainText('Emma Ployer, Fay Culty');
  await expect(it.locator('.expo-item-when')).toHaveText('No time yet');
  await expect(it.locator('.expo-item-interest')).toHaveText('0 chose · 0 places of 2 · 0 waiting');
  const en = itemEntry(admin);
  await expect(en).toHaveCount(1);
  await expect(en).toContainText('Give it a time.');
  await expect(en.getByRole('button', { name: /^Delete/ })).toHaveCount(0);
  const s = (await schedule(request, PK.id)).entries.find((x) => x.kind === 'item');
  expect(s).toMatchObject({ title: ITEM, start_ts: 0, audience: 'everyone', fixed: 0 });

  // staff give it a time and a Space
  await en.locator('input[name=start]').fill('14:30');
  await en.locator('input[name=end]').fill('15:30');
  await en.locator('select[name=space_id]').selectOption({ label: 'Room 101' });
  await submit(admin, en.getByRole('button', { name: 'Save' }));
  await expect(admin.locator('.notice-success')).toContainText('Saved ' + ITEM + '.');
  await expect(admin.locator('#expo-items tbody tr', { hasText: ITEM }).locator('.expo-item-when')).toHaveText('2:30–3:30 pm · Room 101');

  // a Program Item's entry is for everyone, whatever the form sends
  const aud = itemEntry(admin).locator('select[name=audience]');
  await expect(aud).toBeDisabled();
  await expect(aud).toHaveValue('everyone');
  await aud.evaluate((sel) => { sel.disabled = false; sel.value = 'exhibitors'; });
  await submit(admin, itemEntry(admin).getByRole('button', { name: 'Save' }));
  await expect(admin.locator('.notice-success')).toContainText('Saved ' + ITEM + '.');
  expect((await schedule(request, PK.id)).entries.find((x) => x.kind === 'item').audience).toBe('everyone');
});

test('GET /expo lists the published Workshop with its presenters, and no time or Space', async ({ request }) => {
  const it = (await program(request)).find((x) => x.title === ITEM);
  expect(Object.keys(it).sort()).toEqual(['audience', 'capacity', 'descr', 'format', 'id', 'image', 'left', 'people', 'title']);
  expect(it).toMatchObject({ format: 'workshop', descr: 'Build a chair from one sheet.', audience: 'Industrial Design students', image: '', capacity: 2, left: 2 }); // its places, like a package's
  expect(it.people).toEqual([
    { name: 'Emma Ployer', org: 'Acme Labs', role: 'presenter' },
    { name: 'Fay Culty', org: 'Faculty', role: 'presenter' },
  ]);
  expect(JSON.stringify(it)).not.toMatch(/start|end_ts|space|@/);
});

test('moving its entry emails the presenters', async ({ request }) => {
  await flushQueue(request);
  await clearMail(request);
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const en = itemEntry(admin);
  await en.locator('input[name=start]').fill('15:00');
  await en.locator('input[name=end]').fill('16:00');
  await submit(admin, en.getByRole('button', { name: 'Save' }));
  await expect(admin.locator('.notice-success')).toContainText('Saved ' + ITEM + '.');
  expect((await schedule(request, PK.id)).entries.find((x) => x.kind === 'item').seq).toBe(2);
  await flushQueue(request);
  for (const to of ['employer2@', 'faculty2@']) {
    const m = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: ' + ITEM + ' has moved' && x.to.includes(to));
    expect(m.message).toContain('3:00 – 4:00 pm, Room 101');
    expect(m.message).toContain('It was ');
  }
});

test('moving the Expo to a new date emails the presenters of its Program Items', async ({ request }) => {
  await flushQueue(request);
  await clearMail(request);
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const day = await admin.inputValue('#expo-date');
  await admin.fill('#expo-date', addDays(day, 1));
  await submit(admin, admin.getByRole('button', { name: 'Save details' }));
  await expect(admin.locator('.notice-success, .notice-warning').first()).toContainText('Schedule Entries moved to the new date.');
  await flushQueue(request);
  const m = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: ' + ITEM + ' has moved' && x.to.includes('employer2@'));
  expect(m.message).toContain('The Expo moved to a new date.');
});

test('staff create a Panel: it holds no places, and its Panelists come only from the Panel pool', async ({ request }) => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const add = admin.locator('#expo-item-new');
  await add.locator('#expo-item-format').selectOption('panel');
  await add.locator('#expo-item-title').fill('Careers in design');
  await add.locator('#expo-item-capacity').fill('40'); // only a Workshop holds places
  await add.locator('#expo-item-status').selectOption('published');
  await submit(admin, add.getByRole('button', { name: 'Add Program Item' }));
  await expect(admin.locator('.notice-success')).toContainText('Added Careers in design.');
  await expect(admin.locator('#expo-item-capacity')).toHaveValue('');
  // no confirmed Exhibitor and no alumni or faculty Expo Attendees yet: no one to invite, and never a typed address
  await expect(admin.locator('#expo-panel-none')).toContainText('No one to invite yet.');
  await expect(admin.locator('#expo-person-email')).toHaveCount(0);
  const panel = (await program(request)).find((x) => x.title === 'Careers in design');
  expect(panel.people).toEqual([]);
});

test('cancelling the item emails its presenters and takes it off the Program', async ({ request }) => {
  await clearMail(request);
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await admin.locator('#expo-items tbody tr', { hasText: ITEM }).getByRole('link', { name: /^Edit/ }).click();
  admin.once('dialog', (d) => d.accept());
  await submit(admin, admin.getByRole('button', { name: 'Cancel this Program Item' }));
  await expect(admin.locator('.notice-success')).toContainText('Cancelled ' + ITEM + '.');
  await expect(admin.locator('#expo-items tbody tr', { hasText: ITEM })).toContainText('Cancelled');
  await expect(itemEntry(admin)).toHaveCount(0);
  await flushQueue(request);
  await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: ' + ITEM + ' is cancelled' && x.to.includes('employer2@'));
  expect((await program(request)).find((x) => x.title === ITEM)).toBeUndefined();
  expect((await schedule(request, PK.id)).entries.filter((x) => x.kind === 'item' && x.title === ITEM)).toEqual([]);
});

/* ---------- Program Pitches ---------- */

const PITCH = 'Sketching in public';
const pitchBody = (over = {}) => ({
  format: 'talk',
  title: PITCH,
  descr: 'Why you should draw where people can see.',
  audience: 'First-year students',
  length: 45,
  copresenters: [{ name: 'Cora Presenter', email: 'cora@presenters-e2e.example' }],
  needs: 'A projector',
  ...over,
});
const pitchRow = (page, title) => page.locator('#expo-pitch-list tbody tr', { hasText: title });
const mailBody = async (request, match) => (await waitForMail(request, match)).message;
let emma;
let alum;
let pitchId = 0;

test('who may pitch: a partner with a table and an alum, not a student', async ({ browser, request }) => {
  emma = await signedIn(browser, 'employer2');
  alum = await signedIn(browser, 'alum2');
  const student = await signedIn(browser, 'student');
  // without a Table Registration a partner may not pitch yet
  expect((await api(emma, 'GET', 'expo/me')).body.pitch).toBe('not_pitcher');
  const reg = await api(emma, 'POST', 'expo/registration', { package_id: PK.table, looking: 'UX interns', reps: [{ name: 'Emma Ployer', email: 'employer2@acme-e2e.example' }] });
  expect(reg.status).toBe(201);
  expect((await api(emma, 'GET', 'expo/me')).body.pitch).toBe(''); // pending is enough
  expect((await api(alum, 'GET', 'expo/me')).body.pitch).toBe('');
  expect((await api(student, 'GET', 'expo/me')).body.pitch).toBe('not_pitcher');
  const no = await api(student, 'POST', 'expo/pitches', pitchBody());
  expect(no.status).toBe(403);
  expect(no.body.code).toBe('cic_expo_not_pitcher');
  expect((await request.get(REST + 'expo/pitches')).status()).toBe(401); // signed out
  expect((await api(student, 'GET', 'expo/pitches')).body).toEqual({ pitches: [] });
});

test('a pitch is checked, then received: the pitcher gets a receipt and staff an alert', async ({ request }) => {
  for (const bad of [{ length: '60abc' }, { length: 45.9 }, { length: 50 }, { format: 'panel' }, { title: '' }]) {
    const r = await api(emma, 'POST', 'expo/pitches', pitchBody(bad));
    expect(r.status).toBe(400);
    expect(r.body.code).toBe('cic_expo_invalid');
  }
  expect((await api(emma, 'GET', 'expo/pitches')).body.pitches).toEqual([]);
  await clearMail(request);
  const r = await api(emma, 'POST', 'expo/pitches', pitchBody({ length: '45' }));
  expect(r.status).toBe(201);
  pitchId = r.body.pitch.id;
  expect(r.body.pitch).toMatchObject({ format: 'talk', title: PITCH, length: 45, status: 'submitted', note: '', copresenters: [{ name: 'Cora Presenter', email: 'cora@presenters-e2e.example' }] });
  expect(Object.keys(r.body.pitch).sort()).toEqual(['audience', 'copresenters', 'descr', 'format', 'id', 'length', 'needs', 'note', 'status', 'title', 'withdrawn']);
  const got = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: we got your pitch' && x.to.includes('employer2@'));
  expect(got.message).toContain(PITCH);
  await flushQueue(request); // staff's alert goes through the mail queue
  await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: a new pitch, ' + PITCH && !x.to.includes('employer2@'));
});

test('only the owner sees and changes a pitch', async ({ browser }) => {
  expect((await api(emma, 'GET', 'expo/pitches')).body.pitches.map((x) => x.id)).toEqual([pitchId]);
  expect((await api(alum, 'GET', 'expo/pitches')).body.pitches).toEqual([]);
  const mate = await signedIn(browser, 'employer3'); // same organization, another person
  expect((await api(mate, 'GET', 'expo/pitches')).body.pitches).toEqual([]);
  expect((await api(mate, 'PATCH', 'expo/pitches/' + pitchId, { title: 'Mine now' })).status).toBe(404);
  expect((await api(mate, 'POST', 'expo/pitches/' + pitchId + '/withdraw')).status).toBe(404);
  // not in changes yet: it can't be edited
  const p = await api(emma, 'PATCH', 'expo/pitches/' + pitchId, { title: 'Too early' });
  expect(p.status).toBe(409);
  expect(p.body.code).toBe('cic_expo_bad_move');
});

test('an alum who pitches is signed up to attend', async ({ request }) => {
  expect((await api(alum, 'GET', 'expo/me')).body.attending).toBe(false);
  await clearMail(request);
  const r = await api(alum, 'POST', 'expo/pitches', pitchBody({ format: 'workshop', title: 'Alum workshop', copresenters: [] }));
  expect(r.status).toBe(201);
  const me = (await api(alum, 'GET', 'expo/me')).body;
  expect(me.attending).toBe(true);
  expect(me.attend).toBe('');
  await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: you’re signed up' && x.to.includes('alum2@'));
});

test('staff ask for changes, the pitcher resubmits, staff approve: a draft item with its presenters', async ({ request }) => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await expect(admin.locator('#expo-pitch-list tbody tr[data-pitch]')).toHaveCount(2);
  await expect(pitchRow(admin, PITCH)).toContainText('Waiting for staff');
  await expect(pitchRow(admin, PITCH)).toContainText('Cora Presenter <cora@presenters-e2e.example>');
  await clearMail(request);
  const ask = pitchRow(admin, PITCH).locator('form', { has: admin.getByRole('button', { name: /^Ask for changes/ }) });
  await ask.locator('textarea[name=note]').fill('Could it run 30 minutes?');
  await submit(admin, ask.getByRole('button', { name: /^Ask for changes/ }));
  await expect(admin.locator('.notice-success')).toContainText('Asked for changes to ' + PITCH);
  await expect(pitchRow(admin, PITCH)).toContainText('Changes asked for');
  expect(await mailBody(request, (x) => x.subject === 'Illinois Design Expo: changes to your pitch' && x.to.includes('employer2@'))).toContain('Could it run 30 minutes?');
  const seen = (await api(emma, 'GET', 'expo/pitches')).body.pitches[0];
  expect(seen).toMatchObject({ status: 'changes', note: 'Could it run 30 minutes?' });

  // resubmitted: back with staff, who are alerted again; the note is cleared
  await clearMail(request);
  const re = await api(emma, 'PATCH', 'expo/pitches/' + pitchId, { length: 30 });
  expect(re.status).toBe(200);
  expect(re.body.pitch).toMatchObject({ status: 'submitted', length: 30, note: '', title: PITCH });
  await flushQueue(request); // staff's alert goes through the mail queue
  await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: a new pitch, ' + PITCH && !x.to.includes('employer2@'));

  await clearMail(request);
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await submit(admin, pitchRow(admin, PITCH).getByRole('button', { name: /^Approve/ }));
  await expect(admin.locator('.notice-success')).toContainText('Approved ' + PITCH + '. It’s a draft Program Item now');
  await expect(pitchRow(admin, PITCH)).toContainText('Approved');
  const approved = await mailBody(request, (x) => x.subject === 'Illinois Design Expo: your pitch is approved' && x.to.includes('employer2@'));
  expect(approved).not.toContain('wp-admin');
  expect(approved).toContain('Your co-presenters, Cora Presenter, are down as presenters too.');
  expect((await program(request)).find((x) => x.title === PITCH)).toBeUndefined(); // a draft isn't public

  // the item: a draft Talk, with the pitcher and the co-presenter as presenters
  await pitchRow(admin, PITCH).getByRole('link', { name: /^Open the Program Item/ }).click();
  await expect(admin.locator('#expo-item-status')).toHaveValue('draft');
  await expect(admin.locator('#expo-item-format')).toHaveValue('talk');
  await expect(admin.locator('#expo-item-descr')).toHaveValue('Why you should draw where people can see.');
  await expect(admin.locator('#expo-item-audience')).toHaveValue('First-year students');
  const people = admin.locator('#expo-people tbody tr[data-person]');
  await expect(people).toHaveCount(2);
  await expect(people.nth(0)).toContainText('Emma Ployer');
  await expect(people.nth(1)).toContainText('Cora Presenter');
  // an approved pitch can't be withdrawn or changed any more
  const done = await api(emma, 'POST', 'expo/pitches/' + pitchId + '/withdraw');
  expect(done.status).toBe(409);
});

test('a decline emails the note, and says so when there is none', async ({ request }) => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await clearMail(request);
  const dec = pitchRow(admin, 'Alum workshop').locator('form', { has: admin.getByRole('button', { name: /^Decline/ }) });
  await dec.locator('textarea[name=note]').fill('We already have a Workshop on this.');
  await submit(admin, dec.getByRole('button', { name: /^Decline/ }));
  await expect(admin.locator('.notice-success')).toContainText('Declined Alum workshop.');
  expect(await mailBody(request, (x) => x.subject === 'Illinois Design Expo: about your pitch' && x.to.includes('alum2@'))).toContain('We already have a Workshop on this.');
  expect((await api(alum, 'GET', 'expo/pitches')).body.pitches[0]).toMatchObject({ status: 'declined', note: 'We already have a Workshop on this.' });

  const second = await api(alum, 'POST', 'expo/pitches', pitchBody({ title: 'Second try', copresenters: [] }));
  expect(second.status).toBe(201);
  await clearMail(request);
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await submit(admin, pitchRow(admin, 'Second try').getByRole('button', { name: /^Decline/ }));
  expect(await mailBody(request, (x) => x.subject === 'Illinois Design Expo: about your pitch' && x.to.includes('alum2@'))).toContain('No reason was given.');
  // a declined pitch can't be approved, and can't be withdrawn
  await expect(pitchRow(admin, 'Second try').getByRole('button')).toHaveCount(0);
  expect((await api(alum, 'POST', 'expo/pitches/' + second.body.pitch.id + '/withdraw')).status).toBe(409);
});

test('an owner can withdraw a pitch that is waiting', async () => {
  const r = await api(alum, 'POST', 'expo/pitches', pitchBody({ title: 'Changed my mind', copresenters: [] }));
  expect(r.status).toBe(201);
  const w = await api(alum, 'POST', 'expo/pitches/' + r.body.pitch.id + '/withdraw');
  expect(w.status).toBe(200);
  expect(w.body.pitch).toMatchObject({ status: 'declined', note: '', withdrawn: true });
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await expect(pitchRow(admin, 'Changed my mind')).toContainText('Withdrawn by the pitcher');
  await expect(pitchRow(admin, 'Changed my mind')).not.toContainText('Note:');
  expect((await api(alum, 'GET', 'expo/pitches')).body.pitches.find((x) => x.title === 'Changed my mind').withdrawn).toBe(true);
});

test('after the Pitches close date, a pitch is closed; the date follows the form', async () => {
  const yesterday = chicago(Math.floor(Date.now() / 1000) - 86400).day;
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const start = chicago((await schedule(admin.request, PK.id)).expo.start_ts).day;
  await expect(admin.locator('#expo-pitch-close')).toHaveValue(addDays(start, -30));
  await admin.fill('#expo-pitch-close', yesterday);
  await submit(admin, admin.getByRole('button', { name: 'Save details' }));
  await expect(admin.locator('.notice-success')).toContainText('Pitches now close');
  expect((await api(emma, 'GET', 'expo/me')).body.pitch).toBe('closed');
  const r = await api(emma, 'POST', 'expo/pitches', pitchBody({ title: 'Too late' }));
  expect(r.status).toBe(409);
  expect(r.body.code).toBe('cic_expo_closed');
  expect(r.body.message).toBe('Program Pitches are closed.');
  const pub = (await api(emma, 'GET', 'expo')).body;
  expect(chicago(pub.pitch_close).day).toBe(yesterday); // the public data carries the close date for the form
  const student = await signedIn(admin.context().browser(), 'student');
  expect((await api(student, 'GET', 'expo/me')).body.pitch).toBe('not_pitcher'); // not closed to people who may never pitch
  // a close date on or after the Expo is refused
  await admin.fill('#expo-pitch-close', start);
  await submit(admin, admin.getByRole('button', { name: 'Save details' }));
  await expect(admin.locator('.notice-error')).toContainText('Pitches must close before the Expo.');
  // empty goes back to the default
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await admin.fill('#expo-pitch-close', '');
  await submit(admin, admin.getByRole('button', { name: 'Save details' }));
  await expect(admin.locator('#expo-pitch-close')).toHaveValue(addDays(start, -30));
  expect((await api(emma, 'GET', 'expo/me')).body.pitch).toBe('');
});

/* ---------- Panels and Panelist invitations ---------- */

const PANEL = 'Careers in design';
const INVITE = 'Illinois Design Expo: will you be a Panelist on ' + PANEL + '?';
const REMINDER = 'Illinois Design Expo: a reminder about the Panel ' + PANEL;
/** A link's query as an object: { panel, do, sig }. */
const params = (url) => Object.fromEntries(new URL(url).searchParams);
const look = (request, q) => request.get(REST + 'expo/panel?' + new URLSearchParams(q));
const answer = (request, q) => request.post(REST + 'expo/panel', { data: q });
const inv = {};
let fay;

test('staff invite Panelists from the pool: Representatives of confirmed Exhibitors, alumni and faculty coming', async ({ browser, request }) => {
  // Emma's table gets a Representative with no account, and is confirmed; faculty2 signs up to attend (alum2 already has)
  const reg = (await api(emma, 'GET', 'expo/me')).body.reg;
  const reps = [{ name: 'Emma Ployer', email: 'employer2@acme-e2e.example' }, { name: 'Rhea Rep', email: 'rhea@acme-e2e.example' }];
  expect((await api(emma, 'PATCH', 'expo/registration', { reps })).status).toBe(200);
  expect((await request.post(E2E + 'expo-act?rid=' + reg.id + '&action=confirm')).ok()).toBeTruthy();
  fay = await signedIn(browser, 'faculty2');
  expect((await api(fay, 'POST', 'expo/attend')).status).toBe(201);

  await clearMail(request);
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await admin.locator('#expo-items tbody tr', { hasText: PANEL }).getByRole('link', { name: /^Edit/ }).click();
  const groups = () => admin.locator('#expo-panel-pick optgroup').evaluateAll((gs) => gs.map((g) => [g.label, [...g.querySelectorAll('option')].map((o) => o.textContent)]));
  expect(await groups()).toEqual([
    ['Representatives of Exhibitors', ['Emma Ployer (Acme Labs) · employer2@acme-e2e.example', 'Rhea Rep (Acme Labs) · rhea@acme-e2e.example']],
    ['Alumni Expo Attendees', ['Al Umna · alum2@alum-e2e.example']],
    ['Faculty Expo Attendees', ['Fay Culty · faculty2@illinois.edu']],
  ]);

  // someone not in the pool is refused, whatever the form says
  await admin.locator('#expo-panel-pick').evaluate((sel) => sel.add(new Option('Stranger', 'e:stranger@example.com')));
  await admin.locator('#expo-panel-pick').selectOption('e:stranger@example.com');
  await submit(admin, admin.getByRole('button', { name: 'Invite Panelist' }));
  await expect(admin.locator('.notice-error')).toContainText('Choose someone from the list.');
  await flushQueue(request);
  expect((await mail(request)).filter((x) => x.to.includes('stranger@'))).toEqual([]); // and nobody was invited
  await expect(admin.locator('#expo-panel-pick option', { hasText: 'Stranger' })).toHaveCount(0); // nor added to the pool

  for (const name of ['Rhea Rep', 'Fay Culty', 'Al Umna']) {
    const v = await admin.locator('#expo-panel-pick option', { hasText: name }).getAttribute('value');
    await admin.locator('#expo-panel-pick').selectOption(v);
    await submit(admin, admin.getByRole('button', { name: 'Invite Panelist' }));
    await expect(admin.locator('.notice-success')).toContainText('Invited ' + name + ' to be a Panelist. They’re shown once they accept.');
    await expect(admin.locator('#expo-panel-pick option', { hasText: name })).toHaveCount(0); // on the Panel: out of the pool
    await expect(admin.locator('#expo-people tr', { hasText: name })).toContainText('Invited');
  }
  await submit(admin, admin.locator('#expo-people tr', { hasText: 'Al Umna' }).getByRole('button', { name: /^Make moderator/ }));
  await expect(admin.locator('.notice-success')).toContainText('Al Umna is the moderator.');
  await expect(admin.locator('#expo-people tr', { hasText: 'Al Umna' })).toContainText('Moderator');
  expect((await program(request)).find((x) => x.title === PANEL).people).toEqual([]); // invited, not accepted

  for (const [k, to] of [['rhea', 'rhea@'], ['fay', 'faculty2@'], ['al', 'alum2@']]) {
    const m = await waitForMail(request, (x) => x.subject === INVITE && x.to.includes(to));
    inv[k] = { url: linkIn(m, /do=accept/), accept: params(linkIn(m, /do=accept/)), decline: params(linkIn(m, /do=decline/)), message: m.message };
  }
  expect(inv.rhea.message).toContain('Hi Rhea');
  expect(inv.rhea.url).toMatch(/\/illinois-design-expo\/my-expo\/\?panel=\d+&do=accept&sig=[0-9a-f]{64}$/); // My Expo holds the invitation
  expect(inv.rhea.decline.panel).toBe(inv.rhea.accept.panel);
});

test('an invitation link shows the invitation and changes nothing; a wrong link gets 403', async ({ request }) => {
  const g = await look(request, inv.rhea.accept);
  expect(g.status()).toBe(200);
  expect(g.headers()['cache-control']).toContain('no-store');
  const b = await g.json();
  expect(Object.keys(b).sort()).toEqual(['do', 'expo', 'item', 'name', 'status']);
  expect(b).toMatchObject({ item: { title: PANEL, format: 'panel' }, expo: { title: 'Illinois Design Expo (e2e)', venue: 'Krannert Center' }, name: 'Rhea Rep', status: 'invited', do: 'accept' });
  expect(JSON.stringify(b)).not.toContain('@');
  // the decline link with do=accept, and a changed signature: the same 403, to GET and to POST
  const s = inv.rhea.accept.sig;
  for (const q of [{ ...inv.rhea.decline, do: 'accept' }, { ...inv.rhea.accept, sig: s.slice(0, -1) + (s.endsWith('a') ? 'b' : 'a') }]) {
    for (const r of [await look(request, q), await answer(request, q)]) {
      expect(r.status()).toBe(403);
      expect((await r.json()).code).toBe('cic_expo_panel_bad');
    }
  }
  // the My Expo page the link opens is never cached
  const pg = await request.get(inv.rhea.url);
  expect(pg.headers()['cache-control'] || '').toMatch(/no-cache|no-store/);
  await admin.reload();
  await expect(admin.locator('#expo-people tr', { hasText: 'Rhea Rep' })).toContainText('Invited');
});

test('accepting through the link shows the Panelist on the Program; a second answer gets 409', async ({ browser, request }) => {
  // the emailed link, followed signed out, opens the real My Expo page with the invitation on it, and accepts there
  const ctx = await browser.newContext();
  try {
    const page = await ctx.newPage();
    await page.goto(inv.rhea.url);
    expect(new URL(page.url()).pathname).toBe('/events/illinois-design-expo/my-expo/');
    const box = page.locator('.expo-invite');
    await expect(box).toContainText('Your invitation to be a Panelist');
    await expect(box).toContainText(PANEL);
    await expect(box).toContainText('Rhea Rep');
    await expect(page).not.toHaveURL(/sig=/); // the address loses the link's values
    await box.getByRole('button', { name: 'Accept the invitation' }).click();
    await expect(box).toContainText('You’ve accepted. Thank you for joining the Panel.');
  } finally {
    await ctx.close();
  }
  expect((await program(request)).find((x) => x.title === PANEL).people).toEqual([{ name: 'Rhea Rep', org: 'Acme Labs', role: 'panelist' }]);
  const again = await answer(request, inv.rhea.accept);
  expect(again.status()).toBe(409);
  const a = await again.json();
  expect(a.code).toBe('cic_expo_answered');
  expect(a.data.answer).toBe('accepted');
});

test('a signed-in invitee declines from their account, and staff are alerted', async ({ request }) => {
  const id = Number(inv.fay.accept.panel);
  expect((await api(emma, 'POST', 'expo/panel/mine', { id, do: 'accept' })).status).toBe(404); // not hers
  await clearMail(request);
  const r = await api(fay, 'POST', 'expo/panel/mine', { id, do: 'decline' });
  expect(r.status).toBe(200);
  expect(r.body).toMatchObject({ name: 'Fay Culty', status: 'declined', do: 'decline' });
  const alert = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: Fay Culty declined the Panel ' + PANEL);
  expect(alert.to).not.toContain('faculty2@');
  expect((await program(request)).find((x) => x.title === PANEL).people.map((p) => p.name)).toEqual(['Rhea Rep']);
  // her link now meets the answer she gave
  const late = await answer(request, inv.fay.decline);
  expect(late.status()).toBe(409);
  expect((await late.json()).data.answer).toBe('declined');
});

test('an invitation not answered in 5 days is reminded once, with links that work', async ({ request }) => {
  await flushQueue(request);
  await clearMail(request);
  expect((await request.post(E2E + 'expo-invite-age?id=' + inv.al.accept.panel + '&days=6')).ok()).toBeTruthy();
  await runCron(request, 'cic_expo_daily');
  await flushQueue(request);
  const rem = await waitForMail(request, (x) => x.subject === REMINDER);
  expect(rem.to).toContain('alum2@');
  expect(rem.message).toContain('We haven’t heard back.');
  expect((await mail(request)).filter((x) => x.subject === REMINDER)).toHaveLength(1); // the accepted and declined aren't reminded
  // the aged invitation's old links are void; the reminder's work and change nothing when looked at
  expect((await look(request, inv.al.accept)).status()).toBe(403);
  inv.alRem = params(linkIn(rem, /do=accept/));
  const g = await look(request, inv.alRem);
  expect(g.status()).toBe(200);
  expect((await g.json()).status).toBe('invited');
  // once only
  await clearMail(request);
  await runCron(request, 'cic_expo_daily');
  await flushQueue(request);
  expect((await mail(request)).filter((x) => x.subject === REMINDER)).toEqual([]);
});

test('an answer after the Expo is over gets 409', async ({ request }) => {
  await request.post(E2E + 'expo-end?id=' + PK.id + '&on=1');
  try {
    const r = await answer(request, inv.alRem);
    expect(r.status()).toBe(409);
    expect((await r.json()).code).toBe('cic_expo_over');
  } finally {
    await request.post(E2E + 'expo-end?id=' + PK.id + '&on=0');
  }
  const ok = await answer(request, inv.alRem);
  expect(ok.status()).toBe(200);
  expect((await program(request)).find((x) => x.title === PANEL).people).toEqual([
    { name: 'Al Umna', org: 'Alum', role: 'moderator' },
    { name: 'Rhea Rep', org: 'Acme Labs', role: 'panelist' },
  ]);
});

/* ---------- An Expo made before the Expo Schedule ---------- */

test('the Expo screen gives an Expo with no career fair entry, or no review entry, what a new one gets, once', async ({ request }) => {
  const drop = async (kinds) => {
    const r = await request.post(E2E + 'expo-entries-drop?expo=' + PK.id + '&kinds=' + kinds);
    expect(r.ok()).toBeTruthy();
    return (await r.json()).dropped;
  };
  const kinds = (s) => s.entries.map((x) => x.kind + ':' + x.title).sort();
  const before = await schedule(request, PK.id);
  // other entries are there: only the career fair comes back, at the Expo's hours
  expect(await drop('fair')).toBe(1);
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await admin.reload(); // a second load adds nothing more
  let s = await schedule(request, PK.id);
  expect(kinds(s)).toEqual(kinds(before));
  const fair = s.entries.find((x) => x.kind === 'fair');
  expect([fair.start_ts, fair.end_ts, fair.fixed, fair.audience]).toEqual([Number(s.expo.start_ts), Number(s.expo.end_ts), 1, 'everyone']);

  // no entries at all, as an Expo made before phase 3: Check-in, the career fair, Lunch, and the Review Event's entry at its own times
  expect(await drop('')).toBeGreaterThan(3);
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await admin.reload();
  s = await schedule(request, PK.id);
  const rest = s.entries.filter((x) => x.kind !== 'review').map((x) => x.title);
  expect(rest).toEqual(expect.arrayContaining(['Check-in', 'Career fair']));
  expect(rest.filter((t) => !['Check-in', 'Career fair', 'Lunch'].includes(t))).toEqual([]); // Lunch when it's within the hours
  const REV = await expoReview(request);
  const re = s.entries.filter((x) => x.kind === 'review');
  expect(re).toHaveLength(1);
  expect([re[0].start_ts, re[0].end_ts, re[0].audience, re[0].fixed, re[0].title]).toEqual([Number(REV.start_ts), Number(REV.end_ts), 'reviewers', 1, REV.title]);
  await expect(admin.locator('#expo-entries tbody tr[data-kind="fair"]')).toHaveCount(1);
  await expect(admin.locator('#expo-entries tbody tr[data-kind="review"]')).toHaveCount(1);
});
