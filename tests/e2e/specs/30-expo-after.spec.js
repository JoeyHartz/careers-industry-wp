// Illinois Design Expo, phase 4: cancelling an Expo, and (in later tasks) the day and after it. Staff cancel with a
// button, once: everyone taking part gets one expo_cancelled (Expo Attendees with a METHOD:CANCEL calendar file,
// organizations told about payment), a Reviewer only hears from the Review Event, which is cancelled through its own
// Session Change; an unanswered Panel invitation gets 410; the Expo pages keep showing the cancelled Expo (R17), not
// last year's. Serial: later tests rely on what earlier ones make. The last test reseeds the Expo.
const { test, expect } = require('@playwright/test');
const { login, clearMail, mail, runCron } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
const E2E = '/wp-json/ci-e2e/v1/';
const EXPO_ADMIN = '/wp-admin/admin.php?page=cic-events&tab=expo';
const CANCELLED = /^Illinois Design Expo: Illinois Design Expo \(e2e\) is cancelled$/;
const REV_CANCELLED = 'Portfolio review: Portfolio reviews at Illinois Design Expo (e2e) was cancelled';
const PAYMENT = 'We’ll be in touch about any payment.';
let PK = {};
let INV = null; // alum2's unanswered Panel invitation
let LINK = ''; // the test page holding the features (ci-e2e expo-page, deleted after)
let stale = null; // a staff screen opened before cancelling, its Cancel button still there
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

const flushQueue = (request) => runCron(request, 'cic_acct_mailq');
const cancelMails = async (request) => (await mail(request)).filter((x) => CANCELLED.test(x.subject));
const schedule = async (request) => (await request.get(E2E + 'expo-schedule?expo=' + PK.id)).json();

test.beforeAll(async ({ request, browser }) => {
  await request.delete(E2E + 'limits');
  await flushQueue(request); // what earlier runs left queued isn't this spec's
  await clearMail(request);
  const r = await request.post(E2E + 'expo-seed?schedule=defaults&last_year=1');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();

  // the student attends
  expect((await api(await as(browser, 'student'), 'POST', 'expo/attend')).status).toBe(201);
  // Acme Labs (employer2 and employer3) is confirmed, with a Representative who has no account
  const reg = await api(await as(browser, 'employer2'), 'POST', 'expo/registration', { package_id: PK.table, looking: 'UX interns', reps: [{ name: 'Ray Thirty', email: 'rep30@example.com' }] });
  expect(reg.status, JSON.stringify(reg.body)).toBe(201);
  expect((await request.post(E2E + 'expo-act?rid=' + reg.body.reg.id + '&action=confirm')).ok()).toBeTruthy();
  // a Talk faculty2 presents
  const talk = await request.post(E2E + 'expo-item?' + new URLSearchParams({ format: 'talk', title: 'Design systems at scale', start: '11:00', end: '11:45', space: 'Room 101', presenter: 'faculty2' }));
  expect(talk.ok(), await talk.text()).toBeTruthy();
  // an invitation alum2 hasn't answered
  INV = await (await request.post(E2E + 'expo-invite?' + new URLSearchParams({ login: 'alum2', title: 'Careers in research' }))).json();
  expect(INV.person).toBeGreaterThan(0);
  // the Expo's Review Event: Rae is an approved Reviewer, the student is booked
  const rev = await (await request.post(E2E + 'expo-review?create=1')).json();
  expect(rev).toMatchObject({ uid: 'expo-' + PK.id, status: 'active' });
  expect((await api(await as(browser, 'reviewer'), 'POST', 'reviews/' + rev.id + '/reviewers', { areas: ['Motion'] })).status).toBe(201);
  const rid = (await (await request.get(E2E + 'rev-reviewer?email=reviewer@illinois.edu&event=' + rev.id)).json()).id;
  expect((await (await request.post(E2E + 'rev-approve/' + rid)).json()).ok).toBe(true);
  expect((await (await request.post(E2E + 'rev-session?reviewer=' + rid + '&login=student&slot=' + rev.start_ts)).json()).id).toBeGreaterThan(0);

  LINK = (await (await request.post(E2E + 'expo-page?features=when,status,register,signup,pitch,my,panel')).json()).link;
  await flushQueue(request);
  await clearMail(request);
});

test.afterAll(async ({ request }) => {
  for (const p of Object.values(pages)) await p.context().close();
  if (stale) await stale.context().close();
  await request.delete(E2E + 'expo-page'); // later specs that count pages (01, 15) never see it
  await flushQueue(request); // nothing this spec queued is left for the next
  await clearMail(request);
});

test('staff cancel the Expo: everyone taking part is emailed once, and its portfolio review is cancelled', async ({ browser, page, request }) => {
  stale = await (await browser.newContext()).newPage();
  await login(stale, 'admin');
  await stale.goto(EXPO_ADMIN + '&expo=' + PK.id);

  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  // "Cancelled" isn't a status staff choose; the button is
  await expect(page.locator('#expo-status option[value="cancelled"]')).toHaveCount(0);
  await expect(page.locator('#expo-status option')).toHaveText(['Draft (not on the site)', 'Published', 'Past']);
  const form = page.locator('#expo-cancel');
  await expect(form).toBeVisible();
  let asked = '';
  page.once('dialog', (d) => { asked = d.message(); d.accept(); });
  await submit(page, form.getByRole('button', { name: 'Cancel this Expo' }));
  expect(asked).toBe('Cancel this Expo? Everyone taking part is emailed and its portfolio review is cancelled. This can’t be undone.');
  await expect(page.locator('.notice-success')).toContainText('Illinois Design Expo (e2e) is cancelled.');
  // the screen is read-only now
  await expect(page.locator('#expo-status')).toHaveCount(0);
  await expect(page.locator('#expo-cancel')).toHaveCount(0);
  await expect(page.locator('#expo-cancelled')).toBeVisible();
  await expect(page.locator('#expo-attend-add')).toHaveCount(0);
  // and a new Expo can't be made cancelled either
  await page.goto(EXPO_ADMIN + '&new=1');
  await expect(page.locator('#expo-status option[value="cancelled"]')).toHaveCount(0);

  const s = await schedule(request);
  expect(s.expo.status).toBe('cancelled');
  expect(s.expo.settings.cancelled_at).toBeGreaterThan(0);
  // the Review Event is cancelled through its own Session Change: still one row
  expect(s.reviews).toBe(1);
  expect(await (await request.get(E2E + 'expo-review?expo=' + PK.id)).json()).toMatchObject({ uid: 'expo-' + PK.id, status: 'cancelled' });

  await flushQueue(request);
  const ms = await cancelMails(request);
  expect(ms.map((m) => m.to).sort()).toEqual(['employer2@acme-e2e.example', 'employer3@acme-e2e.example', 'faculty2@illinois.edu', 'rep30@example.com', 'student@illinois.edu']);
  const to = (who) => ms.find((m) => m.to === who);
  for (const who of ['employer2@acme-e2e.example', 'employer3@acme-e2e.example', 'rep30@example.com']) expect(to(who).message).toContain(PAYMENT);
  for (const who of ['student@illinois.edu', 'faculty2@illinois.edu']) expect(to(who).message).not.toContain(PAYMENT);
  // only the Expo Attendee gets the calendar file that takes the day out of their calendar
  const ics = to('student@illinois.edu').attachments.find((a) => /\.ics$/.test(a.name));
  expect(ics.content).toContain('METHOD:CANCEL');
  expect(ics.content).toContain('STATUS:CANCELLED');
  expect(ics.content).toMatch(/SEQUENCE:1\r?\n/);
  expect(to('faculty2@illinois.edu').attachments.filter((a) => /\.ics$/.test(a.name))).toEqual([]);
  // the Reviewer hears only from the Review Event, which also tells the booked student
  expect((await mail(request)).filter((m) => m.to.includes('reviewer@') && CANCELLED.test(m.subject))).toEqual([]);
  for (const who of ['reviewer@illinois.edu', 'student@illinois.edu']) expect((await mail(request)).filter((m) => m.to === who && m.subject === REV_CANCELLED)).toHaveLength(1);
});

test('pressing Cancel again changes nothing and sends nothing', async ({ request }) => {
  const before = (await schedule(request)).expo;
  await clearMail(request);
  stale.once('dialog', (d) => d.accept());
  await submit(stale, stale.locator('#expo-cancel').getByRole('button', { name: 'Cancel this Expo' }));
  await expect(stale.locator('.notice-error')).toContainText('This Expo is already cancelled.');
  const after = (await schedule(request)).expo;
  expect(after).toEqual(before);
  await flushQueue(request);
  expect(await cancelMails(request)).toEqual([]);
});

test('a Panel invitation answered after cancelling gets 410', async ({ request }) => {
  const r = await request.post(REST + 'expo/panel', { data: INV.accept });
  expect(r.status()).toBe(410);
  expect((await r.json()).code).toBe('cic_expo_cancelled');
});

test('the Expo pages show the cancellation, not last year’s Expo, and no forms', async ({ browser, baseURL, request }) => {
  const pub = await (await request.get(REST + 'expo')).json();
  expect(pub).toMatchObject({ id: PK.id, status: 'cancelled' });

  const ctx = await browser.newContext({ baseURL });
  const v = await ctx.newPage();
  await v.goto(LINK);
  const when = v.locator('[data-ci-sec="expo.when"]');
  await expect(when).toContainText('This year’s Expo is cancelled');
  await expect(when.locator('.expo-cd')).toHaveCount(0);
  await expect(v.locator('[data-ci-sec="expo.status"]')).toContainText('This year’s Expo is cancelled');
  await expect(v.locator('body')).not.toContainText('last year');
  await expect(v.locator('.expo-reg a.expo-signin')).toHaveCount(0);
  await expect(v.locator('[data-ci-sec="expo.register"]')).toContainText('The Expo is cancelled, so this is closed.');
  await ctx.close();

  const p = await as(browser, 'student');
  await p.goto(LINK);
  const su = p.locator('[data-ci-sec="expo.signup"]');
  await expect(su).toContainText('The Expo is cancelled, so this is closed.');
  await expect(p.locator('[data-action="expo-attend"], [data-action="expo-unattend"]')).toHaveCount(0);
  await expect(p.locator('[data-ci-sec="expo.my"]')).toContainText('The Expo is cancelled, so this is closed.');
  await expect(p.locator('[data-ci-sec="expo.status"]')).toContainText('This year’s Expo is cancelled');
});

test('a cancelled draft emails no one and never shows on the pages', async ({ browser, page, request }) => {
  const r = await request.post(E2E + 'expo-seed?last_year=1');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();
  expect((await api(await as(browser, 'student2'), 'POST', 'expo/attend')).status).toBe(201);
  expect((await request.post(E2E + 'expo-item?' + new URLSearchParams({ format: 'talk', title: 'Draft talk', presenter: 'faculty2' }))).ok()).toBeTruthy();
  expect((await request.post(E2E + 'expo-status?id=' + PK.id + '&status=draft')).ok()).toBeTruthy();
  await flushQueue(request);
  await clearMail(request);

  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  page.once('dialog', (d) => d.accept());
  await submit(page, page.locator('#expo-cancel').getByRole('button', { name: 'Cancel this Expo' }));
  await expect(page.locator('.notice-success')).toContainText('It was a draft, so no one was emailed.');
  const s = await schedule(request);
  expect(s.expo).toMatchObject({ status: 'cancelled', settings: { cancelled_from: 'draft' } });
  await flushQueue(request);
  expect(await cancelMails(request)).toEqual([]);
  // the pages show last year's Expo, not the cancelled draft
  expect((await (await request.get(REST + 'expo')).json()).title).toBe('Illinois Design Expo (last year)');
});

test('reseed', async ({ request }) => {
  expect((await request.post(E2E + 'expo-seed')).ok()).toBeTruthy();
});
