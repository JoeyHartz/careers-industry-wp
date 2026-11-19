// Illinois Design Expo, phase 3: Spaces, the Expo Schedule and the run of show. A new Expo starts with three Fixed
// Entries; staff add Spaces and entries and are warned of clashes; moving the Expo moves every entry; the Review Event
// follows its own entry (its "event moved" Session Change); the run of show and the CSV list the day; New Expo copies
// the Spaces and the schedule. Program Items: staff add a Workshop and its presenters, publish it and time it; GET /expo
// shows it without a time or Space; moving it or the Expo emails its presenters; a Panel shows only accepted Panelists;
// cancelling an item emails its presenters and takes it off the Program. Serial: later tests rely on what earlier ones make.
const { test, expect } = require('@playwright/test');
const { login, waitForMail, clearMail, runCron } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
const E2E = '/wp-json/ci-e2e/v1/';
const EXPO_ADMIN = '/wp-admin/admin.php?page=cic-events&tab=expo';
let PK = {};

/** A signed-in person in a browser context of their own. */
async function signedIn(browser, who) {
  const page = await (await browser.newContext()).newPage();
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

  await flushQueue(request);
  const inv = await waitForMail(request, (x) => /^Portfolio review: you[’']re booked with/.test(x.subject) && x.to.includes('student@'));
  expect(inv.message).toContain('moved with the event');
});

test('the run of show lists the entries under their Spaces', async ({ request }) => {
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
});

test('the CSV holds a row for each entry', async ({ request }) => {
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
});

test('GET /expo lists the published Workshop with its presenters, and no time or Space', async ({ request }) => {
  const it = (await program(request)).find((x) => x.title === ITEM);
  expect(Object.keys(it).sort()).toEqual(['audience', 'descr', 'format', 'id', 'image', 'people', 'title']);
  expect(it).toMatchObject({ format: 'workshop', descr: 'Build a chair from one sheet.', audience: 'Industrial Design students', image: '' });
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

test('a Panel shows only accepted Panelists, with one moderator', async ({ request }) => {
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const add = admin.locator('#expo-item-new');
  await add.locator('#expo-item-format').selectOption('panel');
  await add.locator('#expo-item-title').fill('Careers in design');
  await add.locator('#expo-item-capacity').fill('40'); // only a Workshop holds places
  await add.locator('#expo-item-status').selectOption('published');
  await submit(admin, add.getByRole('button', { name: 'Add Program Item' }));
  await expect(admin.locator('.notice-success')).toContainText('Added Careers in design.');
  await expect(admin.locator('#expo-item-capacity')).toHaveValue('');
  await admin.fill('#expo-person-email', 'alum2@alum-e2e.example');
  await admin.locator('#expo-person-pool').selectOption('alumni');
  await submit(admin, admin.getByRole('button', { name: 'Invite Panelist' }));
  await expect(admin.locator('.notice-success')).toContainText('Invited Al Umna to be a Panelist.');
  const p = admin.locator('#expo-people tr', { hasText: 'Al Umna' });
  await expect(p).toContainText('Invited');
  await submit(admin, p.getByRole('button', { name: /^Make moderator/ }));
  await expect(admin.locator('.notice-success')).toContainText('Al Umna is the moderator.');
  await expect(admin.locator('#expo-people tr', { hasText: 'Al Umna' })).toContainText('Moderator');
  const panel = (await program(request)).find((x) => x.title === 'Careers in design');
  expect(panel.people).toEqual([]); // invited, not accepted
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
