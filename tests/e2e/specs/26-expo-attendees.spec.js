// Illinois Design Expo, phase 2: Expo Attendees. Approved students, faculty and alumni sign up to attend with one click
// (POST /expo/attend) and get a confirmation with the Expo day's calendar file; they can cancel; after the sign-up
// deadline only staff can add them. Serial: later tests rely on the sign-ups earlier ones make.
const { test, expect } = require('@playwright/test');
const { login, waitForMail, clearMail } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
const EXPO_ADMIN = '/wp-admin/admin.php?page=cic-events&tab=expo';
let PK = {};

/** A signed-in person in a browser context of their own. */
async function signedIn(browser, who) {
  const page = await (await browser.newContext()).newPage();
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

test('staff see counts and the CSV', async ({ page, request }) => {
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
