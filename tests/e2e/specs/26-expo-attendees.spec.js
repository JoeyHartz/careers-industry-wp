// Illinois Design Expo, phase 2: Expo Attendees. Approved students, faculty and alumni sign up to attend with one click
// (POST /expo/attend) and get a confirmation with the Expo day's calendar file; they can cancel; after the sign-up
// deadline only staff can add them. Serial: later tests rely on the sign-ups earlier ones make.
const { test, expect } = require('@playwright/test');
const { login, waitForMail, clearMail, mail, runCron, linkIn } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
const EXPO_ADMIN = '/wp-admin/admin.php?page=cic-events&tab=expo';
const E2E = '/wp-json/ci-e2e/v1/';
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

/** Call a ci/v1 route as the page's signed-in person, with the REST nonce. Returns { status, body, cache }. */
async function api(page, method, path, body) {
  const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const r = await page.request.fetch(REST + path, { method, headers: { 'X-WP-Nonce': nonce }, data: body });
  return { status: r.status(), body: await r.json().catch(() => null), cache: r.headers()['cache-control'] || '' };
}

/** A fresh published Expo 40 days out; ?signup_close=past closes sign-up an hour ago. */
async function seed(request, query = '') {
  await request.delete('/wp-json/ci-e2e/v1/limits');
  const r = await request.post('/wp-json/ci-e2e/v1/expo-seed' + query);
  expect(r.ok()).toBeTruthy();
  PK = await r.json();
}

/** Click something that posts a form, and wait for the screen it goes back to. */
async function submit(page, locator) {
  await Promise.all([page.waitForNavigation(), locator.click()]);
}

const SIGNED_UP = /^Illinois Design Expo: you[’']re signed up$/;

test.beforeAll(async ({ request }) => {
  await clearMail(request);
  await seed(request);
});

test('a student signs up and gets the confirmation with a calendar file', async ({ page, request }) => {
  await login(page, 'student');
  const before = await api(page, 'GET', 'expo/me');
  expect(before.body).toMatchObject({ attend: '', attending: false, attending_since: null });

  const r = await api(page, 'POST', 'expo/attend');
  expect(r.status).toBe(201);
  expect(r.body.attending).toBe(true);
  expect(r.cache).toContain('no-store');

  const m = await waitForMail(request, (x) => SIGNED_UP.test(x.subject) && x.to.includes('student@'));
  expect(m.attachments.map((a) => a.name).join(' ')).toMatch(/\.ics/);
  const ics = m.attachments.find((a) => /\.ics$/.test(a.name)).content;
  expect(ics).toContain('UID:expo-' + PK.id + '@');
  expect(ics).toContain('SEQUENCE:0');
  expect(ics).toContain('SUMMARY:Illinois Design Expo (e2e)');
  expect(ics).toContain('LOCATION:Krannert Center\\, 500 S Goodwin Ave\\, Urbana');
  expect(m.message).toContain('Krannert Center');

  const me = (await api(page, 'GET', 'expo/me')).body;
  expect(me.attending).toBe(true);
  expect(me.attend).toBe('');
  expect(Date.parse(me.attending_since)).toBeGreaterThan(Date.now() - 10 * 60 * 1000);

  // the public data says when sign-up closes and carries no people
  const pub = await (await request.get(REST + 'expo')).json();
  expect(pub.signup_close).toBeGreaterThan(Math.floor(Date.now() / 1000));
  expect(pub.review).toBeNull();
  expect(JSON.stringify(pub)).not.toContain('Ada');
});

test('signing up twice keeps one sign-up', async ({ browser }) => {
  const r = await api(await signedIn(browser, 'student'), 'POST', 'expo/attend');
  expect(r.status).toBe(409);
  expect(r.body.code).toBe('cic_expo_already');
  expect(r.body.message).toBe('You’re already signed up.');

  const page = await signedIn(browser, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await expect(page.locator('#expo-attend-counts')).toContainText('Students 1');
  await expect(page.locator('#expo-attendees tbody tr', { hasText: 'Ada Student' })).toHaveCount(1);
});

test('faculty and alumni can sign up; partners and staff cannot', async ({ browser }) => {
  for (const who of ['faculty2', 'alum2']) {
    const p = await signedIn(browser, who);
    expect((await api(p, 'POST', 'expo/attend')).status).toBe(201);
  }
  for (const who of ['employer2', 'admin']) {
    const p = await signedIn(browser, who);
    expect((await api(p, 'GET', 'expo/me')).body.attend).toBe('not_attendee');
    const r = await api(p, 'POST', 'expo/attend');
    expect(r.status).toBe(403);
    expect(r.body.code).toBe('cic_expo_not_attendee');
    expect(r.body.message).toBe('The Expo sign-up is for students, faculty and alumni.');
  }
});

test('staff see counts and the CSV', async ({ page, request, browser }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const counts = page.locator('#expo-attend-counts');
  await expect(counts).toContainText('Students 1');
  await expect(counts).toContainText('Faculty 1');
  await expect(counts).toContainText('Alumni 1');
  const row = page.locator('#expo-attendees tbody tr', { hasText: 'Al Umna' });
  await expect(row).toContainText('Alumni');
  await expect(row).toContainText('Signed up');

  const href = await page.locator('#expo-attend-csv').getAttribute('href');
  const csv = await page.request.get(href);
  expect(csv.status()).toBe(200);
  const text = await csv.text();
  expect(text.charCodeAt(0)).toBe(0xfeff);
  const lines = text.slice(1).trim().split('\n');
  expect(lines[0]).toContain('Name,Email,Group,Source');
  expect(text).toContain('"Ada Student",student@illinois.edu,Students,"Signed up"');
  expect(text).toContain('Fay Culty');
  // signed out, the CSV is refused
  expect((await request.get(href, { maxRedirects: 0 })).status()).not.toBe(200);
  // nor as a student: staff only (expo/admin.php: wp_die 403 before the nonce), and none of it in the answer
  const stu = await signedIn(browser, 'student2');
  const refused = await stu.request.get(href, { maxRedirects: 0 });
  expect(refused.status()).toBe(403);
  expect(await refused.text()).not.toContain('Fay Culty');
  await stu.context().close();
});

test('cancelling a sign-up', async ({ page, request }) => {
  await login(page, 'student');
  const r = await api(page, 'DELETE', 'expo/attend');
  expect(r.status).toBe(200);
  expect(r.body).toMatchObject({ attending: false, attending_since: null });
  expect(r.cache).toContain('no-store');
  await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: your sign-up is cancelled' && x.to.includes('student@'));
  const me = (await api(page, 'GET', 'expo/me')).body;
  expect(me).toMatchObject({ attend: '', attending: false, attending_since: null });
  const again = await api(page, 'DELETE', 'expo/attend');
  expect(again.status).toBe(409);
  expect(again.body.code).toBe('cic_expo_not_attending');
});

test('once the Expo has ended a sign-up can no longer be cancelled', async ({ page, request }) => {
  await login(page, 'student');
  expect((await api(page, 'POST', 'expo/attend')).status).toBe(201);
  expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=1&days_ago=1')).ok()).toBeTruthy();
  try {
    const r = await api(page, 'DELETE', 'expo/attend');
    expect(r.status).toBe(409);
    expect(r.body.code).toBe('cic_expo_over');
    expect(r.body.message).toBe('This Expo is over.');
    expect((await api(page, 'GET', 'expo/me')).body.attending).toBe(true);
  } finally {
    expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=0')).ok()).toBeTruthy();
  }
  expect((await api(page, 'DELETE', 'expo/attend')).status).toBe(200);
});

test('after the sign-up deadline a student cannot sign up but staff can add them', async ({ browser, request }) => {
  await seed(request, '?signup_close=past');
  await clearMail(request);
  const stu = await signedIn(browser, 'student2');
  expect((await api(stu, 'GET', 'expo/me')).body.attend).toBe('closed');
  const r = await api(stu, 'POST', 'expo/attend');
  expect(r.status).toBe(409);
  expect(r.body.code).toBe('cic_expo_closed');
  expect(r.body.message).toBe('Sign-up has closed. Contact us and we’ll add you.');

  const page = await signedIn(browser, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const add = async (email) => {
    await page.fill('#expo-attend-email', email);
    await submit(page, page.locator('#expo-attend-add button'));
  };
  await add('nobody-e2e@example.com');
  await expect(page.locator('.notice-error')).toContainText('No account uses nobody-e2e@example.com');
  await add('employer2@acme-e2e.example');
  await expect(page.locator('.notice-error')).toContainText('only students, faculty and alumni can attend');
  await add('student2@illinois.edu');
  await expect(page.locator('.notice-success')).toContainText('Added Sam student2 as an Expo Attendee');
  await expect(page.locator('#expo-attendees tbody tr', { hasText: 'Sam student2' })).toHaveCount(1);
  await expect(page.locator('#expo-attend-counts')).toContainText('Students 1');
  await waitForMail(request, (x) => SIGNED_UP.test(x.subject) && x.to.includes('student2@'));
  await add('student2@illinois.edu');
  await expect(page.locator('.notice-error')).toContainText('Sam student2 is already an Expo Attendee');
  expect((await api(stu, 'GET', 'expo/me')).body).toMatchObject({ attend: '', attending: true });
});

test('the sign-up deadline must be before the Expo, and a new date bumps the calendar file', async ({ browser, request }) => {
  await seed(request);
  await clearMail(request);
  const page = await signedIn(browser, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const day = await page.inputValue('#expo-date');
  const prev = new Date(day + 'T12:00:00Z');
  prev.setUTCDate(prev.getUTCDate() - 1);
  await expect(page.locator('#expo-signup-close')).toHaveValue(prev.toISOString().slice(0, 10));

  await page.fill('#expo-signup-close', day);
  await submit(page, page.getByRole('button', { name: 'Save details' }));
  await expect(page.locator('.notice-error')).toContainText('Attendee sign-up must close before the Expo.');

  // move the Expo a week: the sign-up deadline (left at its default) moves with it, and the calendar file's SEQUENCE goes up
  const next = new Date(day + 'T12:00:00Z');
  next.setUTCDate(next.getUTCDate() + 7);
  await page.fill('#expo-date', next.toISOString().slice(0, 10));
  await submit(page, page.getByRole('button', { name: 'Save details' }));
  await expect(page.locator('.notice-success')).toContainText('Attendee sign-up now closes');
  next.setUTCDate(next.getUTCDate() - 1);
  await expect(page.locator('#expo-signup-close')).toHaveValue(next.toISOString().slice(0, 10));

  expect((await api(await signedIn(browser, 'student3'), 'POST', 'expo/attend')).status).toBe(201);
  const m = await waitForMail(request, (x) => SIGNED_UP.test(x.subject) && x.to.includes('student3@'));
  expect(m.attachments.find((a) => /\.ics$/.test(a.name)).content).toContain('SEQUENCE:1');
});

// ---- The Expo's own portfolio Review Event (ADR 0001, amended 2026-11-18) ----

const REVIEW_TITLE = 'Portfolio reviews at Illinois Design Expo (e2e)';
let REV = null; // the Expo's Review Event as stored
let RID = 0; // Rae Viewer's sign-up to it
let SID = 0; // the student's Review Session there
const expoReview = async (request, expo) => (await request.get(E2E + 'expo-review' + (expo ? '?expo=' + expo : ''))).json();
const revCounts = async (request, id) => (await request.get(E2E + 'rev-counts?event=' + id)).json();
/** Send what the mail queue holds (Review Session emails and the Expo's "new date" emails go through it). */
const flushQueue = (request) => runCron(request, 'cic_acct_mailq');

test("staff create the Expo's portfolio review and the hourly run leaves it alone", async ({ page, request }) => {
  await seed(request);
  await flushQueue(request); // what earlier runs left queued isn't this test's
  await clearMail(request);
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await expect(page.locator('#expo-review')).toContainText('Portfolio review: not set up');
  await submit(page, page.getByRole('button', { name: 'Create the Expo’s portfolio review' }));
  await expect(page.locator('.notice-success')).toContainText('Created ' + REVIEW_TITLE);
  await expect(page.locator('#expo-review a')).toHaveText(REVIEW_TITLE);

  REV = await expoReview(request);
  expect(REV).toMatchObject({ uid: 'expo-' + PK.id, status: 'active', title: REVIEW_TITLE, loc: 'Krannert Center', descr: 'Meet the designers.', zoom: '' });
  const pub = await (await request.get(REST + 'expo')).json();
  expect(Number(REV.start_ts)).toBe(pub.start);
  expect(Number(REV.end_ts)).toBe(pub.end);
  expect(pub.review).toEqual({ url: expect.stringContaining('/events/portfolio-reviews/' + REV.slug + '/'), title: REVIEW_TITLE });

  // the hourly run (twice) leaves it alone: still active, and no staff alert
  await runCron(request, 'cic_rev_hourly');
  await runCron(request, 'cic_rev_hourly');
  await flushQueue(request);
  const after = await expoReview(request);
  expect(after).toMatchObject({ id: REV.id, status: 'active' });
  expect((await mail(request)).filter((x) => /staff alert/.test(x.subject) && x.subject.includes(REVIEW_TITLE)).map((x) => x.subject)).toEqual([]);
});

test('its page works and a booking signs the student up', async ({ browser, request }) => {
  // Rae signs up as a Reviewer, is approved and offers two times
  const rae = await signedIn(browser, 'reviewer');
  expect((await api(rae, 'POST', 'reviews/' + REV.id + '/reviewers', { areas: ['Motion'] })).status).toBe(201);
  RID = (await (await request.get(E2E + 'rev-reviewer?email=reviewer@illinois.edu&event=' + REV.id)).json()).id;
  expect(RID).toBeGreaterThan(0);
  expect((await (await request.post(E2E + 'rev-approve/' + RID)).json()).ok).toBe(true);
  const grid = (await api(rae, 'GET', 'reviews/' + REV.slug)).body.mine.grid;
  expect(grid.length).toBeGreaterThan(2);
  expect((await api(rae, 'PATCH', 'reviews/reviewer/' + RID, { slots: [grid[0].ts, grid[1].ts] })).status).toBe(200);
  await request.post(E2E + 'expo-review?book_days=60'); // the Expo is 40 days out: open booking now

  // the student opens its page and books; that signs them up to attend the Expo
  const stu = await signedIn(browser, 'student');
  const res = await stu.goto(new URL((await (await request.get(REST + 'expo')).json()).review.url).pathname);
  expect(res.status()).toBe(200);
  await expect(stu.locator('h1')).toContainText(REVIEW_TITLE);
  expect((await api(stu, 'GET', 'expo/me')).body.attending).toBe(false);
  await clearMail(request);
  const b = await api(stu, 'POST', 'reviews/' + REV.id + '/book', { reviewer: RID, slot: grid[0].ts, areas: ['Motion'], note: 'Packaging case study', url: 'https://example.com/portfolio', pdf: false });
  expect(b.status, JSON.stringify(b.body)).toBe(200);
  SID = b.body.id;
  expect((await api(stu, 'GET', 'expo/me')).body).toMatchObject({ attend: '', attending: true });
  await waitForMail(request, (x) => SIGNED_UP.test(x.subject) && x.to.includes('student@'));

  const admin = await signedIn(browser, 'admin');
  await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await expect(admin.locator('#expo-attendees tbody tr', { hasText: 'Ada Student' })).toContainText('Booked a Review Session');
});

test('moving the Expo moves the review and its bookings', async ({ page, request }) => {
  await clearMail(request);
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const day = await page.inputValue('#expo-date');
  const next = new Date(day + 'T12:00:00Z');
  next.setUTCDate(next.getUTCDate() + 1);
  await page.fill('#expo-date', next.toISOString().slice(0, 10));
  await submit(page, page.getByRole('button', { name: 'Save details' }));
  await expect(page.locator('.notice-success')).toContainText('Saved.');

  // the same Review Event (by uid and address), now on the new day: a new date gives it a new id (ADR 0001)
  const pub = await (await request.get(REST + 'expo')).json();
  const now = await expoReview(request);
  expect(now).toMatchObject({ uid: 'expo-' + PK.id, slug: REV.slug, status: 'active', new_start: '0' });
  expect(Number(now.start_ts)).toBe(pub.start);
  expect(Number(now.end_ts)).toBe(pub.end);
  expect(now.id).not.toBe(REV.id);
  expect(await revCounts(request, REV.id)).toMatchObject({ events: 0, reviewers: 0, sessions: 0 });
  expect(await revCounts(request, now.id)).toMatchObject({ events: 1, reviewers: 1, sessions: 1 });
  REV = now;

  // the student's review moved with it: an updated invite; and every Expo Attendee gets the new day's calendar file
  await flushQueue(request);
  const inv = await waitForMail(request, (x) => /^Portfolio review: you[’']re booked with/.test(x.subject) && x.to.includes('student@'));
  expect(inv.message).toContain('moved with the event');
  const moved = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: new date or time' && x.to.includes('student@'));
  const ics = moved.attachments.find((a) => /\.ics$/.test(a.name)).content;
  expect(ics).toContain('UID:expo-' + PK.id + '@');
  expect(ics).toContain('SEQUENCE:1');
  expect(ics).toContain('METHOD:REQUEST');
});

test('a busy review keeps the move, and staff shift it from Portfolio reviews', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const day = await page.inputValue('#expo-date');
  const prev = new Date(day + 'T12:00:00Z');
  prev.setUTCDate(prev.getUTCDate() - 1);
  await page.fill('#expo-date', prev.toISOString().slice(0, 10));
  // someone else is changing the Review Event (a booking in progress holds its lock) while staff save: held well past the save's wait, so a slow run can't outlast it
  const hold = request.post(E2E + 'rev-hold/' + REV.id + '?secs=20');
  await expect.poll(async () => (await (await request.get(E2E + 'rev-hold/' + REV.id)).json()).held, { timeout: 5000 }).toBe(true);
  await submit(page, page.getByRole('button', { name: 'Save details' }));
  await expect(page.locator('.notice-warning')).toContainText('couldn’t move with it yet');
  expect((await (await hold).json()).held).toBe(true);
  const pub = await (await request.get(REST + 'expo')).json();
  const flagged = await expoReview(request);
  expect(flagged).toMatchObject({ id: REV.id, status: 'moved' });
  expect(Number(flagged.new_start)).toBe(pub.start);
  expect(pub.review).not.toBeNull(); // still listed while it waits

  await page.goto('/wp-admin/admin.php?page=cic-events&tab=reviews&ev=' + REV.id);
  await expect(page.locator('#rev-alert')).toContainText('The Expo moved');
  await submit(page, page.locator('#rev-alert button', { hasText: 'Shift every time' }));
  const now = await expoReview(request);
  expect(now).toMatchObject({ uid: 'expo-' + PK.id, status: 'active', slug: REV.slug });
  expect(Number(now.start_ts)).toBe(pub.start);
  expect(await revCounts(request, now.id)).toMatchObject({ events: 1, sessions: 1 });
  REV = now;
});

test("cancelling the sign-up cancels the student's Review Session", async ({ browser, request }) => {
  await clearMail(request);
  const stu = await signedIn(browser, 'student');
  expect((await api(stu, 'GET', 'reviews/' + REV.slug)).body.sessions).toHaveLength(1);
  const del = await api(stu, 'DELETE', 'expo/attend');
  expect(del.status).toBe(200);
  expect(del.body.review_kept).toBeNull();
  expect((await api(stu, 'GET', 'reviews/' + REV.slug)).body.sessions).toHaveLength(0);
  await flushQueue(request);
  await waitForMail(request, (x) => x.subject === 'Portfolio review: Ada Student cancelled' && x.to.includes('reviewer@'));
});

test('a busy Review Event is not "too late": the review stays booked and the wording is neutral', async ({ browser, request }) => {
  const stu = await signedIn(browser, 'student');
  expect((await api(stu, 'POST', 'expo/attend')).status).toBe(201);
  expect((await (await request.post(E2E + 'rev-session?reviewer=' + RID + '&login=student&slot=' + REV.start_ts)).json()).id).toBeGreaterThan(0);
  await clearMail(request);
  // someone else is changing the Review Event for longer than the two tries wait
  const hold = request.post(E2E + 'rev-hold/' + REV.id + '?secs=20');
  await expect.poll(async () => (await (await request.get(E2E + 'rev-hold/' + REV.id)).json()).held, { timeout: 5000 }).toBe(true);
  const r = await api(stu, 'DELETE', 'expo/attend');
  expect(r.status).toBe(200);
  expect(r.body.review_kept.when).toMatch(/ · /);
  expect((await (await hold).json()).held).toBe(true);
  expect((await api(stu, 'GET', 'reviews/' + REV.slug)).body.sessions).toHaveLength(1);
  const m = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: your sign-up is cancelled' && x.to.includes('student@'));
  expect(m.message).toContain('Your portfolio review at ' + r.body.review_kept.when + ' couldn’t be cancelled online right now — please write to Industry Relations.');
  expect(m.message).not.toContain('too late');
  const staff = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: Ada Student’s portfolio review is still booked');
  expect(staff.message).toContain('couldn’t be cancelled (the review was busy)');
  expect(staff.message).not.toContain('too late');
  // once it isn't busy, cancelling again takes the review with it
  expect((await api(stu, 'POST', 'expo/attend')).status).toBe(201);
  const again = await api(stu, 'DELETE', 'expo/attend');
  expect(again.body.review_kept).toBeNull();
  expect((await api(stu, 'GET', 'reviews/' + REV.slug)).body.sessions).toHaveLength(0);
});

test('a review too close to cancel online stays booked, and the student and staff are told', async ({ browser, request }) => {
  const stu = await signedIn(browser, 'student');
  expect((await api(stu, 'POST', 'expo/attend')).status).toBe(201);
  expect((await (await request.post(E2E + 'rev-session?reviewer=' + RID + '&login=student&slot=' + REV.start_ts)).json()).id).toBeGreaterThan(0);
  await request.post(E2E + 'expo-review?close_hours=2000'); // booking has closed: too late for a student to cancel online
  await clearMail(request);
  const r = await api(stu, 'DELETE', 'expo/attend');
  expect(r.status).toBe(200);
  expect(r.body.attending).toBe(false);
  expect(r.body.review_kept.when).toMatch(/ · /);
  expect((await api(stu, 'GET', 'reviews/' + REV.slug)).body.sessions).toHaveLength(1);
  const m = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: your sign-up is cancelled' && x.to.includes('student@'));
  expect(m.message).toContain('Your portfolio review at ' + r.body.review_kept.when + ' is still booked');
  await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: Ada Student’s portfolio review is still booked');
});

test('cancelling the Expo cancels its review', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  page.once('dialog', (d) => d.accept());
  await submit(page, page.getByRole('button', { name: 'Cancel this Expo' }));
  await expect(page.locator('.notice-success')).toContainText('is cancelled.');
  expect(await expoReview(request, PK.id)).toMatchObject({ uid: 'expo-' + PK.id, status: 'cancelled' });
  await expect(page.locator('#expo-review')).toContainText('(cancelled)');
  expect((await page.goto('/events/portfolio-reviews/' + REV.slug + '/')).status()).toBe(404);
});

// ---- Attending students, shown to Exhibitors and to attending faculty and alumni ----

test.describe('attending students', () => {
  let ada = 0;
  const terms = (request, login, on) => request.post(E2E + 'dir-terms?login=' + login + '&on=' + on);
  const shares = (page, items) => api(page, 'POST', 'me/share', { items });

  test.beforeAll(async ({ browser, request }) => {
    await seed(request);
    for (const who of ['employer2', 'employer3', 'employer4', 'faculty2', 'alum2']) await terms(request, who, 0);
    await terms(request, 'employer2', 1);
    await terms(request, 'faculty2', 1);
    // Ada shares her profile, Sam shares nothing, Sue isn't attending
    expect((await shares(await signedIn(browser, 'student'), ['profile'])).status).toBe(200);
    expect((await shares(await signedIn(browser, 'student2'), [])).status).toBe(200);
    expect((await shares(await signedIn(browser, 'student3'), ['profile'])).status).toBe(200);
    for (const who of ['student', 'student2', 'faculty2', 'alum2']) {
      expect((await api(await signedIn(browser, who), 'POST', 'expo/attend')).status).toBe(201);
    }
    // Acme (employer2, employer3) is confirmed; Beta (employer4) is pending
    const reg = async (who, email) => (await api(await signedIn(browser, who), 'POST', 'expo/registration', { package_id: PK.table, looking: 'UX interns', reps: [{ name: 'Emma Ployer', email }] }));
    const acme = await reg('employer2', 'employer2@acme-e2e.example');
    expect(acme.status).toBe(201);
    expect((await reg('employer4', 'employer4@beta-e2e.example')).status).toBe(201);
    expect((await request.post(E2E + 'expo-act?rid=' + acme.body.reg.id + '&action=confirm')).ok()).toBeTruthy();
  });

  test('a confirmed Exhibitor who agreed to the terms sees only attending students who share', async ({ browser }) => {
    const p = await signedIn(browser, 'employer2');
    const me = (await api(p, 'GET', 'expo/me')).body;
    expect(me.students).toBe('');
    expect(me.exhibitor).toBe(true);
    expect(me.tables_visible).toBe(true);
    const r = await api(p, 'GET', 'expo/attendees');
    expect(r.status).toBe(200);
    expect(r.cache).toContain('no-store');
    expect(r.body.students.map((c) => c.name)).toEqual(['Ada Student']);
    expect(r.body.students[0].shares).toEqual(['profile']);
    expect(JSON.stringify(r.body)).not.toMatch(/Sam student2|Sue|count|total/i);
    ada = r.body.students[0].id;
  });

  test('a pending registration, no terms, and students are turned away', async ({ browser }) => {
    const pending = await signedIn(browser, 'employer4');
    const pme = (await api(pending, 'GET', 'expo/me')).body;
    expect(pme.students).toBe('cic_expo_dir_not_yours');
    expect(pme.exhibitor).toBe(false); // an Exhibitor only once confirmed
    expect(pme.tables_visible).toBe(false);
    const a = await api(pending, 'GET', 'expo/attendees');
    expect(a.status).toBe(403);
    expect(a.body.code).toBe('cic_expo_dir_not_yours');
    expect(a.body.message).toBe('Attending students are shown to confirmed Exhibitors and to faculty and alumni who are attending.');

    const noTerms = await signedIn(browser, 'employer3'); // Acme's other member, who hasn't agreed
    expect((await api(noTerms, 'GET', 'expo/me')).body.students).toBe('cic_expo_dir_terms');
    const t = await api(noTerms, 'GET', 'expo/attendees');
    expect(t.status).toBe(403);
    expect(t.body.code).toBe('cic_expo_dir_terms');
    expect(t.body.message).toBe('Agree to the student information terms first.');
    expect(t.body.data.terms_url).toMatch(/#students$/);

    const stu = await signedIn(browser, 'student');
    expect((await api(stu, 'GET', 'expo/me')).body.students).toBe('cic_expo_dir_not_yours');
    expect((await api(stu, 'GET', 'expo/attendees')).status).toBe(403);
  });

  test('a member of a confirmed Exhibitor whose own permissions leave out the directory is told why', async ({ browser }) => {
    // staff switch "See the student directory" off for employer3 alone (Acme's other member), on their account page
    const admin = await signedIn(browser, 'admin');
    const nonce = (await (await admin.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
    const hdr = { 'X-WP-Nonce': nonce };
    const id = (await (await admin.request.get('/wp-json/wp/v2/users?search=employer3&context=edit', { headers: hdr })).json()).find((u) => u.slug === 'employer3').id;
    const setDir = async (v) => {
      await admin.goto('/wp-admin/admin.php?page=cic-accounts&user=' + id);
      const form = admin.locator('form', { has: admin.locator('select[name="over[directory]"]') });
      await form.locator('select[name="over[directory]"]').selectOption(v);
      await submit(admin, form.getByRole('button', { name: 'Save permissions' }));
    };
    let pg = null;
    await setDir('deny');
    try {
      const p = await signedIn(browser, 'employer3');
      const me = (await api(p, 'GET', 'expo/me')).body;
      expect(me.exhibitor).toBe(true); // still an Exhibitor: only the directory is off
      expect(me.students).toBe('cic_expo_dir_perm');
      const r = await api(p, 'GET', 'expo/attendees');
      expect(r.status).toBe(403);
      expect(r.body.code).toBe('cic_expo_dir_perm');
      expect(r.body.message).toBe('Your account can’t see student profiles. Ask Industry Relations.');
      // a page with the attending students feature shows them the explanation, and no students
      const made = await admin.request.post('/wp-json/wp/v2/pages', { headers: hdr, data: { title: 'ci-e2e expo-perm ' + Date.now(), status: 'publish', content: '<!-- wp:ci/section {"s":"expo.attendees","c":true} /-->' } });
      expect(made.status()).toBe(201);
      pg = await made.json();
      await p.goto(pg.link);
      const box = p.locator('[data-ci-sec="expo.attendees"]');
      await expect(box).toContainText('Your account can’t see student profiles. Ask Industry Relations.');
      await expect(box.locator('.expo-att')).toHaveCount(0);
      await p.context().close();
    } finally {
      if (pg) await admin.request.delete('/wp-json/wp/v2/pages/' + pg.id + '?force=true', { headers: hdr });
      await setDir('');
      await admin.context().close();
    }
  });

  test('attending faculty see students; attending alumni need the terms; staff see them', async ({ browser, request }) => {
    const fac = await api(await signedIn(browser, 'faculty2'), 'GET', 'expo/attendees');
    expect(fac.status).toBe(200);
    expect(fac.body.students.map((c) => c.name)).toEqual(['Ada Student']);
    // an alum has the directory permission but hasn't agreed to the terms
    const alum = await api(await signedIn(browser, 'alum2'), 'GET', 'expo/attendees');
    expect(alum.status).toBe(403);
    expect(alum.body.code).toBe('cic_expo_dir_terms');
    const staff = await api(await signedIn(browser, 'admin'), 'GET', 'expo/attendees');
    expect(staff.status).toBe(200);
    expect(staff.body.students.map((c) => c.name)).toEqual(['Ada Student']);
    // faculty who cancel their sign-up lose it
    const f = await signedIn(browser, 'faculty2');
    expect((await api(f, 'DELETE', 'expo/attend')).status).toBe(200);
    expect((await api(f, 'GET', 'expo/attendees')).body.code).toBe('cic_expo_dir_not_yours');
  });

  test('attending students are shown until 30 days after the Expo; staff always see them', async ({ browser, request }) => {
    const p = await signedIn(browser, 'employer2');
    const end = async (days) => (await request.post(E2E + 'expo-end?id=' + PK.id + '&on=1&days_ago=' + days)).ok();
    expect(await end(29)).toBeTruthy();
    expect((await api(p, 'GET', 'expo/attendees')).status).toBe(200);
    expect(await end(31)).toBeTruthy();
    const r = await api(p, 'GET', 'expo/attendees');
    expect(r.status).toBe(403);
    expect(r.body.code).toBe('cic_expo_dir_over');
    expect(r.body.message).toBe('Attending students are shown until 30 days after the Expo.');
    expect((await api(await signedIn(browser, 'admin'), 'GET', 'expo/attendees')).status).toBe(200);
    expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=0')).ok()).toBeTruthy();
    expect((await api(p, 'GET', 'expo/attendees')).status).toBe(200);
  });

  test('opening a profile is logged as Student profile viewed', async ({ browser }) => {
    const p = await signedIn(browser, 'employer2');
    const r = await api(p, 'GET', 'directory/' + ada);
    expect(r.status).toBe(200);
    expect(r.body.name).toBe('Ada Student');
    const admin = await signedIn(browser, 'admin');
    await admin.goto('/wp-admin/admin.php?page=cic-accounts&user=' + ada);
    await expect(admin.locator('table', { hasText: 'Student profile viewed' }).first()).toContainText('Viewed by');
  });
});

test('adding an Expo Attendee to a draft Expo says to publish it first', async ({ page, request }) => {
  await seed(request);
  await request.post(E2E + 'expo-status?id=' + PK.id + '&status=draft');
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await expect(page.locator('#expo-review')).toHaveText('Publish the Expo to set up its portfolio review.');
  await page.fill('#expo-attend-email', 'student2@illinois.edu');
  await submit(page, page.locator('#expo-attend-add button'));
  await expect(page.locator('.notice-error')).toContainText('Publish the Expo before adding Expo Attendees.');
});

// ---- Representatives get a link to their table ----

test.describe('Representative links', () => {
  let rid = 0;
  let link = '';

  test.beforeAll(async ({ request }) => {
    await clearMail(request);
    await seed(request);
  });

  test('confirming mails a Representative with no account a link to their table', async ({ browser, request }) => {
    const p = await signedIn(browser, 'employer4');
    const r = await api(p, 'POST', 'expo/registration', {
      package_id: PK.table,
      looking: 'UX interns',
      reps: [{ name: 'Nora Nobody', email: 'nora.nobody@rep-e2e.example' }],
    });
    expect(r.status).toBe(201);
    rid = r.body.reg.id;
    await runCron(request, 'cic_acct_mailq'); // what is queued goes out first, or "nothing" proves nothing
    expect((await mail(request)).filter((x) => x.to.includes('nora.nobody@'))).toEqual([]); // nothing before it is confirmed
    expect((await request.post(E2E + 'expo-act?rid=' + rid + '&action=confirm')).ok()).toBeTruthy();
    await runCron(request, 'cic_acct_mailq'); // a Representative's link goes through the mail queue
    const m = await waitForMail(request, (x) => /^Illinois Design Expo: your table at /.test(x.subject) && x.to.includes('nora.nobody@'));
    link = linkIn(m, /[?&]rep=\d+&t=\w{32}$/);
    expect(m.message).toMatch(/create an account/i);
    expect(linkIn(m, /\/join\//)).toBeTruthy();
    expect(link).toMatch(/\/illinois-design-expo\/\?rep=\d+&t=[A-Za-z0-9]{32}$/);
  });

  test('the link shows their table and the Expo, and nothing about people', async ({ request }) => {
    expect((await request.post(E2E + 'expo-table?rid=' + rid + '&tbl=B7')).ok()).toBeTruthy();
    const r = await request.get(REST + 'expo/rep?' + link.split('?')[1]);
    expect(r.status()).toBe(200);
    expect(r.headers()['cache-control']).toContain('no-store');
    const b = await r.json();
    expect(b).toMatchObject({ name: 'Nora Nobody', org: 'Beta Co', status: 'confirmed', table: 'B7' });
    expect(Object.keys(b).sort()).toEqual(['expo', 'my', 'name', 'org', 'status', 'table']);
    expect(Object.keys(b.expo).sort()).toEqual(['address', 'end', 'start', 'title', 'venue']);
    for (const k of ['email', 'reps', 'students', 'token']) expect(JSON.stringify(b)).not.toContain('"' + k + '"');
    // the Expo page itself is never cached when it carries ?rep=
    const pg = await request.get(link);
    expect(pg.headers()['cache-control'] || '').toMatch(/no-cache|no-store/);
  });

  test('a changed token, a missing token and someone else’s id get 403', async ({ request }) => {
    const q = link.split('?')[1];
    const t = q.match(/t=(\w+)/)[1];
    const bad = t.slice(0, -1) + (t.endsWith('a') ? 'b' : 'a');
    for (const u of [q.replace(t, bad), q.replace(/&t=\w+/, ''), 'rep=999999&t=' + t]) {
      const r = await request.get(REST + 'expo/rep?' + u);
      expect(r.status()).toBe(403);
      expect((await r.json()).code).toBe('cic_expo_rep_bad');
    }
  });

  test('a Representative added while confirmed is mailed once; the others are not mailed again', async ({ browser, request }) => {
    await clearMail(request);
    const p = await signedIn(browser, 'employer4');
    const r = await api(p, 'PATCH', 'expo/registration', {
      reps: [
        { name: 'Nora Nobody', email: 'nora.nobody@rep-e2e.example' },
        { name: 'Newt Newcomer', email: 'newt@rep-e2e.example' },
      ],
    });
    expect(r.status).toBe(200); // PATCH expo/registration answers 200 (expo/rest.php)
    await runCron(request, 'cic_acct_mailq'); // a Representative's link goes through the mail queue
    await waitForMail(request, (x) => /^Illinois Design Expo: your table at /.test(x.subject) && x.to.includes('newt@'));
    expect((await mail(request)).filter((x) => /your table at/.test(x.subject) && x.to.includes('nora.nobody@'))).toEqual([]);
  });

  test('while a withdrawal waits they are not an Exhibitor, the link still works, and a Representative added meanwhile is mailed once it is refused', async ({ browser, request }) => {
    await clearMail(request);
    const p = await signedIn(browser, 'employer4');
    expect((await api(p, 'POST', 'expo/registration/withdraw')).status).toBe(200); // expo/rest.php
    const me = (await api(p, 'GET', 'expo/me')).body;
    expect(me.reg.status).toBe('withdraw_req');
    expect(me.exhibitor).toBe(false); // an Exhibitor is confirmed: the same rule as the Exhibitors list
    expect(me.tables_visible).toBe(false);
    expect(me.students).toBe('cic_expo_dir_not_yours');
    expect((await request.get(REST + 'expo/rep?' + link.split('?')[1])).status()).toBe(200); // a request to withdraw: still theirs
    const r = await api(p, 'PATCH', 'expo/registration', {
      reps: [
        { name: 'Nora Nobody', email: 'nora.nobody@rep-e2e.example' },
        { name: 'Newt Newcomer', email: 'newt@rep-e2e.example' },
        { name: 'Wren Waiting', email: 'wren@rep-e2e.example' },
      ],
    });
    expect(r.status).toBe(200); // PATCH expo/registration answers 200 (expo/rest.php)
    await runCron(request, 'cic_acct_mailq'); // what is queued goes out first, or "nothing" proves nothing
    expect((await mail(request)).filter((x) => x.to.includes('wren@'))).toEqual([]); // not while it waits
    expect((await request.post(E2E + 'expo-act?rid=' + rid + '&action=refuse_withdraw&note=Please+stay')).ok()).toBeTruthy();
    await runCron(request, 'cic_acct_mailq'); // a Representative's link goes through the mail queue
    await waitForMail(request, (x) => /^Illinois Design Expo: your table at /.test(x.subject) && x.to.includes('wren@'));
    expect((await mail(request)).filter((x) => /your table at/.test(x.subject) && /nora\.nobody@|newt@/.test(x.to))).toEqual([]);
    expect((await api(p, 'GET', 'expo/me')).body.exhibitor).toBe(true);
  });

  test('after a withdrawal is approved the link gets 403', async ({ browser, request }) => {
    const p = await signedIn(browser, 'employer4');
    expect((await api(p, 'POST', 'expo/registration/withdraw')).status).toBe(200); // expo/rest.php
    expect((await request.get(REST + 'expo/rep?' + link.split('?')[1])).status()).toBe(200); // a request to withdraw: still theirs
    expect((await request.post(E2E + 'expo-act?rid=' + rid + '&action=approve_withdraw')).ok()).toBeTruthy();
    const r = await request.get(REST + 'expo/rep?' + link.split('?')[1]);
    expect(r.status()).toBe(403);
  });
});
