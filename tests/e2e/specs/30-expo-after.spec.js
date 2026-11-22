// Illinois Design Expo, phase 4: cancelling an Expo, check-in and the report, and (in later tasks) the rest of the day and
// after it. Staff cancel with a button, once: everyone taking part gets one expo_cancelled (Expo Attendees with a
// METHOD:CANCEL calendar file, organizations told about payment), a Reviewer only hears from the Review Event, which is
// cancelled through its own Session Change; an unanswered Panel invitation gets 410; the Expo pages keep showing the
// cancelled Expo (R17), not last year's. Then, on a fresh Expo, check-in (R4: refused before the day; expo-day moves the
// day to today) and the report (R16). Then the Expo Survey's questions (R10), and the hourly job (expo-tick): the
// day-before email (R1), the Expo Survey (R5–R7, R9) and its reminder, each sent once even when two runs overlap.
// Serial: later tests rely on what earlier ones make. The last test reseeds the Expo.
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const { login, clearMail, mail, runCron, watchErrors } = require('../helpers');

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
  // its Expo Survey questions are read-only too: a cancelled Expo sends no survey
  await expect(page.locator('#expo-survey form')).toHaveCount(0);
  await expect(page.locator('#expo-survey-sent')).toContainText('No survey is sent.');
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

// ---------- Check-in and the report (R4, R16) ----------

const CLOSED = 'Check-in opens on the Expo’s day and closes when the Expo Survey is sent.';
const TALK = '=Type at scale'; // a title a spreadsheet would read as a formula
const checkinUrl = () => EXPO_ADMIN + '&expo=' + PK.id + '&checkin=1';
const findRow = (page, text) => page.locator('tr[data-find]', { hasText: text });
let dayMoved = false;

test('check-in: a fresh Expo with two students, two confirmed tables and a Talk student3 chose', async ({ browser, request }) => {
  const r = await request.post(E2E + 'expo-seed?schedule=defaults');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();
  for (const who of ['student2', 'student3']) expect((await api(await as(browser, who), 'POST', 'expo/attend')).status).toBe(201);
  const talk = await request.post(E2E + 'expo-item?' + new URLSearchParams({ format: 'talk', title: TALK, start: '11:00', end: '11:45', space: 'Room 101' }));
  expect(talk.ok(), await talk.text()).toBeTruthy();
  const chose = await api(await as(browser, 'student3'), 'POST', 'expo/choose', { item: (await talk.json()).id });
  expect(chose.status, JSON.stringify(chose.body)).toBe(200);
  for (const [who, email] of [['employer2', 'employer2@acme-e2e.example'], ['employer4', 'employer4@beta-e2e.example']]) {
    const reg = await api(await as(browser, who), 'POST', 'expo/registration', { package_id: PK.table, looking: 'UX interns', reps: [{ name: 'Rep ' + who, email }] });
    expect(reg.status, JSON.stringify(reg.body)).toBe(201);
    expect((await request.post(E2E + 'expo-act?rid=' + reg.body.reg.id + '&action=confirm')).ok()).toBeTruthy();
  }
  await flushQueue(request);
  await clearMail(request);
});

test('before the Expo’s day, Check in is refused, and there is no report yet', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await expect(page.locator('#expo-report')).toHaveCount(0);
  await submit(page, page.getByRole('link', { name: 'Check-in', exact: true }));
  await expect(page).toHaveURL(/checkin=1/);
  await expect(page.locator('#expo-checkin h2')).toContainText('0 of 2 checked in · 0 of 2 tables arrived');
  await submit(page, findRow(page, 'student2').getByRole('button', { name: /^Check in/ }));
  await expect(page.locator('.notice-error')).toContainText(CLOSED);
  await expect(findRow(page, 'student2')).not.toContainText('✓');
});

test('on the day, at phone width: find, Check in keeps the search, Undo clears it', async ({ browser, baseURL, request }) => {
  const d = await request.post(E2E + 'expo-day?id=' + PK.id + '&on=1');
  expect(d.ok(), await d.text()).toBeTruthy();
  dayMoved = true;
  const ctx = await browser.newContext({ baseURL, viewport: { width: 390, height: 844 } });
  const page = await ctx.newPage();
  await login(page, 'admin');
  await page.goto(checkinUrl());
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
  const find = page.locator('#expo-find');
  await expect(find).toHaveAttribute('type', 'search');
  expect(await find.evaluate((el) => getComputedStyle(el).fontSize)).toBe('16px');
  await find.fill('student2');
  await expect(page.locator('tr[data-find]:visible')).toHaveCount(1);
  await submit(page, findRow(page, 'student2').getByRole('button', { name: /^Check in/ }));
  await expect(page).toHaveURL(/[?&]q=student2/);
  await expect(find).toHaveValue('student2');
  await expect(page.locator('tr[data-find]:visible')).toHaveCount(1);
  const row = findRow(page, 'student2');
  await expect(row).toContainText(/✓ \d{1,2}:\d\d [ap]m/);
  await expect(page.locator('#expo-checkin h2')).toContainText('1 of 2 checked in');
  await submit(page, row.getByRole('button', { name: /^Undo/ }));
  await expect(findRow(page, 'student2')).not.toContainText('✓');
  await expect(page.locator('#expo-checkin h2')).toContainText('0 of 2 checked in');
  // and in again, for the report
  await submit(page, findRow(page, 'student2').getByRole('button', { name: /^Check in/ }));
  await expect(findRow(page, 'student2')).toContainText('✓');
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
  await ctx.close();
});

test('marking a table arrived, and the CSVs say who checked in and which tables arrived', async ({ page, browser }) => {
  await login(page, 'admin');
  await page.goto(checkinUrl());
  await page.locator('#expo-find').fill('Acme');
  const row = findRow(page, 'Acme Labs');
  await submit(page, row.getByRole('button', { name: /^Arrived/ }));
  await expect(findRow(page, 'Acme Labs')).toContainText('✓');
  await expect(findRow(page, 'Acme Labs').getByRole('button', { name: /^Undo/ })).toBeVisible();
  await expect(page.locator('#expo-checkin h2')).toContainText('1 of 2 checked in · 1 of 2 tables arrived');

  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const regs = await (await page.request.get(await page.locator('#expo-csv').getAttribute('href'))).text();
  const rl = regs.slice(1).trim().split('\n');
  expect(rl[0]).toMatch(/,Arrived\r?$/);
  expect(rl.find((l) => l.includes('Acme Labs'))).toMatch(/,"\d{4}-\d\d-\d\d \d\d:\d\d"\r?$/);
  expect(rl.find((l) => l.includes('Beta Co'))).toMatch(/,\r?$/);
  const att = await (await page.request.get(await page.locator('#expo-attend-csv').getAttribute('href'))).text();
  const al = att.slice(1).trim().split('\n');
  expect(al[0]).toMatch(/,"Checked in"\r?$/);
  expect(al.find((l) => l.includes('student2@'))).toMatch(/,"\d{4}-\d\d-\d\d \d\d:\d\d"\r?$/);
  expect(al.find((l) => l.includes('student3@'))).toMatch(/,\r?$/);
  // neither CSV opens for a student: staff only (expo/admin.php: wp_die 403 before the nonce), and none of it in the answer
  const stu = await as(browser, 'student');
  for (const id of ['#expo-csv', '#expo-attend-csv']) {
    const refused = await stu.request.get(await page.locator(id).getAttribute('href'), { maxRedirects: 0 });
    expect(refused.status(), id).toBe(403);
    expect(await refused.text(), id).not.toContain('student2@');
    expect(await refused.text(), id).not.toContain('Acme Labs');
  }
});

test('Add and check in: a walk-in is added and checked in', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(checkinUrl());
  await page.locator('#expo-checkin-email').fill('alum2@alum-e2e.example');
  await submit(page, page.getByRole('button', { name: 'Add and check in' }));
  await expect(page.locator('.notice-success')).toContainText('Al Umna');
  await expect(findRow(page, 'Al Umna')).toContainText('✓');
  await expect(page.locator('#expo-checkin h2')).toContainText('2 of 3 checked in');
});

test('the report: groups, interest against check-ins, tables that didn’t arrive', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const rep = page.locator('#expo-report');
  await expect(rep).toContainText('Students 2 / 1');
  await expect(rep).toContainText('Alumni 1 / 1');
  await expect(rep.locator('#expo-report-absent')).toContainText('Beta Co');
  await expect(rep.locator('#expo-report-absent')).not.toContainText('Acme Labs');
  const talk = rep.locator('#expo-report-items tr', { hasText: TALK });
  await expect(talk.locator('td')).toHaveText(['Talk', '1', '0']);
});

test('the report CSV: four columns, and formulas are defused', async ({ page, request, browser }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const href = await page.locator('#expo-report-csv').getAttribute('href');
  const res = await page.request.get(href);
  expect(res.status()).toBe(200);
  const text = await res.text();
  expect(text.charCodeAt(0)).toBe(0xfeff);
  const lines = text.slice(1).trim().split('\n').map((l) => l.replace(/\r$/, ''));
  expect(lines[0]).toBe('Section,Label,Count,"Checked in"');
  expect(lines).toContain('Attendees,Students,2,1');
  expect(lines).toContain('Interest,"\'' + TALK + '",1,0');
  expect(lines.some((l) => l.startsWith('"Not arrived","Beta Co"'))).toBe(true);
  // signed out, it's refused
  expect((await request.get(href, { maxRedirects: 0 })).status()).not.toBe(200);
  // nor as a student: staff only (expo/day.php: wp_die 403 before the nonce), and none of it in the answer
  const stu = await as(browser, 'student');
  const refused = await stu.request.get(href, { maxRedirects: 0 });
  expect(refused.status()).toBe(403);
  expect(await refused.text()).not.toContain('Beta Co');
});

test('put the Expo’s day back and reseed', async ({ request }) => {
  if (dayMoved) expect((await request.post(E2E + 'expo-day?id=' + PK.id + '&on=0')).ok()).toBeTruthy();
  await flushQueue(request);
  expect((await request.post(E2E + 'expo-seed')).ok()).toBeTruthy();
});

// ---------- Expo Survey questions (R10) ----------

const SURVEY_ADMIN = EXPO_ADMIN + '&survey=1';
const DEFAULTS = [
  'How useful was the Expo for you?',
  'Did you talk with an Exhibitor about a job or internship?',
  'How well prepared were the students you met?',
  'Would your organization come back next year?',
  'How well did presenting at the Expo work for you?',
  'What should we change next year?',
];
const NEW_Q = 'Which meal did you like best?';
const RATE = 'Ask people to rate each Program Item on their My Expo';
let NEW_EXPO = 0;
const labels = (page) => page.locator('[data-cic-survey] [data-sv="label"]').evaluateAll((els) => els.map((e) => e.value));
const surveyOf = async (request, id) => (await (await request.get(E2E + 'expo-schedule?expo=' + id)).json()).expo.settings;

test('the global editor shows the six starting questions, linked from the Expo list', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN);
  await submit(page, page.getByRole('link', { name: 'Expo Survey questions' }));
  await expect(page).toHaveURL(/survey=1/);
  expect(await labels(page)).toEqual(DEFAULTS);
  const first = page.locator('[data-cic-sv-row]').first();
  await expect(first.locator('input[name$="[groups][]"]')).toHaveCount(5);
  await expect(first.locator('input[name$="[groups][]"]:checked')).toHaveCount(3); // student, faculty, alumni
  await expect(page.locator('#cic-sv-new')).toHaveCount(1);
});

test('a choice question with one choice is refused and the edit is kept; with two it saves', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto(SURVEY_ADMIN);
  const add = async (opts) => {
    await page.locator('[data-cic-sv-add]').click();
    const row = page.locator('[data-cic-sv-row]').last();
    await expect(row.locator('input[name$="[groups][]"]:checked')).toHaveCount(5); // the new-question template has all five ticked
    await row.locator('[data-sv="label"]').fill(NEW_Q);
    await row.locator('[data-sv="type"]').selectOption('choice');
    for (const g of ['student', 'faculty', 'alumni', 'presenter']) await row.locator('input[value="' + g + '"]').uncheck();
    await row.locator('[data-sv="options"]').fill(opts);
  };
  await add('Lunch');
  await submit(page, page.getByRole('button', { name: 'Save survey' }));
  await expect(page.locator('.notice-error')).toContainText('needs 2 to 10 choices');
  // nothing saved, and the edit is still on the screen
  expect((await labels(page)).at(-1)).toBe(NEW_Q);
  const row = page.locator('[data-cic-sv-row]').last();
  await expect(row.locator('[data-sv="type"]')).toHaveValue('choice');
  await expect(row.locator('[data-sv="options"]')).toHaveValue('Lunch');
  await expect(row.locator('input[name$="[groups][]"]:checked')).toHaveCount(1);
  await expect(row.locator('input[value="exhibitor"]')).toBeChecked();
  await page.goto(SURVEY_ADMIN);
  expect(await labels(page)).toEqual(DEFAULTS);
  // with two choices it saves
  await add('Lunch\nCoffee');
  await submit(page, page.getByRole('button', { name: 'Save survey' }));
  await expect(page.locator('.notice-success')).toContainText('Saved. 7 questions.');
  expect(await labels(page)).toEqual([...DEFAULTS, NEW_Q]);
  await expect(page.locator('[data-cic-sv-row]').last().locator('[data-sv="options"]')).toHaveValue('Lunch\nCoffee');
});

test('a new Expo copies the list, including the new question; editing its list leaves the global one alone', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&new=1');
  await page.locator('#expo-title').fill('Illinois Design Expo (survey e2e)');
  await page.locator('#expo-date').fill(new Date(Date.now() + 200 * 86400000).toISOString().slice(0, 10));
  await submit(page, page.getByRole('button', { name: 'Create Expo' }));
  NEW_EXPO = Number(new URL(page.url()).searchParams.get('expo'));
  expect(NEW_EXPO).toBeGreaterThan(0);
  const s = await surveyOf(request, NEW_EXPO);
  expect(s.survey_rate).toBe(true);
  expect(s.survey.map((q) => q.label)).toEqual([...DEFAULTS, NEW_Q]);
  expect(s.survey.at(-1)).toMatchObject({ type: 'choice', groups: ['exhibitor'], options: ['Lunch', 'Coffee'] });

  const form = page.locator('#expo-survey form[data-cic-survey]');
  await expect(form).toBeVisible();
  expect(await labels(page)).toEqual([...DEFAULTS, NEW_Q]);
  // delete the new question here
  page.once('dialog', (d) => d.accept());
  await page.locator('[data-cic-sv-row]').last().locator('[data-cic-sv-del]').click();
  await submit(page, form.getByRole('button', { name: 'Save survey' }));
  await expect(page.locator('.notice-success')).toContainText('Saved. 6 questions.');
  expect((await surveyOf(request, NEW_EXPO)).survey.map((q) => q.label)).toEqual(DEFAULTS);
  // the global list still has it
  await page.goto(SURVEY_ADMIN);
  expect(await labels(page)).toEqual([...DEFAULTS, NEW_Q]);
});

test('unticking the rating checkbox saves survey_rate false', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + NEW_EXPO);
  const box = page.getByLabel(RATE);
  await expect(box).toBeChecked();
  await box.uncheck();
  await submit(page, page.locator('#expo-survey').getByRole('button', { name: 'Save survey' }));
  await expect(page.locator('.notice-success')).toContainText('Saved.');
  expect((await surveyOf(request, NEW_EXPO)).survey_rate).toBe(false);
  await expect(page.getByLabel(RATE)).not.toBeChecked();
});

test('once the survey has gone out, the per-Expo editor is read-only and a forced save is refused', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + NEW_EXPO); // the form is open in this page...
  await expect(page.locator('#expo-survey form[data-cic-survey]')).toBeVisible();
  const r = await request.post(E2E + 'expo-survey-age?id=' + NEW_EXPO + '&sent=1'); // ...when the survey goes out
  expect(r.ok(), await r.text()).toBeTruthy();
  expect((await surveyOf(request, NEW_EXPO)).survey_sent).toBeGreaterThan(0);
  await page.locator('[data-cic-sv-row]').first().locator('[data-sv="label"]').fill('Changed after sending');
  await submit(page, page.locator('#expo-survey').getByRole('button', { name: 'Save survey' }));
  await expect(page.locator('.notice-error')).toContainText('The survey has gone out; its questions can’t change now.');
  expect((await surveyOf(request, NEW_EXPO)).survey.map((q) => q.label)).toEqual(DEFAULTS);
  // a fresh screen is read-only: the questions are listed, nothing to edit
  await page.goto(EXPO_ADMIN + '&expo=' + NEW_EXPO);
  await expect(page.locator('#expo-survey form')).toHaveCount(0);
  await expect(page.locator('#expo-survey')).toContainText(DEFAULTS[0]);
  await expect(page.locator('#expo-survey-sent')).toContainText('The survey has gone out');
  // the global editor still works, and its changes don't reach this Expo
  await page.goto(SURVEY_ADMIN);
  await expect(page.locator('[data-cic-survey]')).toBeVisible();
});

test('reseed: the Expo and the global questions are as the spec found them', async ({ page, request }) => {
  await login(page, 'admin');
  expect((await request.post(E2E + 'expo-seed')).ok()).toBeTruthy();
  await page.goto(SURVEY_ADMIN);
  expect(await labels(page)).toEqual(DEFAULTS);
});

// ---------- The day before, the Expo Survey and its reminder (R1, R5–R7, R9) ----------

const DAY_BEFORE = 'Illinois Design Expo: see you tomorrow';
const SURVEY = 'Illinois Design Expo: how did it go?';
const SURVEY_REMIND = 'Illinois Design Expo: a minute for our survey?';
const ALUM2 = 'alum2@alum-e2e.example';
const tick = async (request, at) => {
  const r = await request.post(E2E + 'expo-tick' + (at ? '?at=' + at : ''));
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
};
const sum = (rs, k) => rs.reduce((n, r) => n + r[k], 0);
const mailsOf = async (request, subject) => (await mail(request)).filter((m) => m.subject === subject);
const surveyRows = async (request) => (await (await request.get(E2E + 'expo-surveys?expo=' + PK.id)).json()).rows;
/** 09:00 Chicago on the calendar day before $start, plus $mins minutes. */
function dayBefore(start, mins) {
  let t = start - 25 * 3600;
  const hour = () => Number(new Intl.DateTimeFormat('en-US', { timeZone: 'America/Chicago', hour: 'numeric', hourCycle: 'h23' }).format(new Date(t * 1000)));
  t += (9 - hour()) * 3600;
  return t + mins * 60;
}
let TALK_ID = 0;
let WORKSHOP_ID = 0;
let ALUM_TALK = 0;
let ended = false;

test('the day before and the survey: a fresh Expo with Attendees, two confirmed tables, presenters and a Reviewer', async ({ browser, request }) => {
  const r = await request.post(E2E + 'expo-seed?schedule=defaults');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();
  for (const who of ['student', 'student2', 'student3', 'alum2']) {
    const a = await api(await as(browser, who), 'POST', 'expo/attend');
    expect(a.status, who + ' ' + JSON.stringify(a.body)).toBe(201);
  }
  // the student chooses a Talk, and is waitlisted for a one-place Workshop student3 took first
  TALK_ID = (await (await request.post(E2E + 'expo-item?' + new URLSearchParams({ format: 'talk', title: 'Type in motion', start: '11:00', end: '11:45', space: 'Room 101', presenter: 'faculty2' }))).json()).id;
  WORKSHOP_ID = (await (await request.post(E2E + 'expo-item?' + new URLSearchParams({ format: 'workshop', title: 'Paper prototyping', capacity: '1', start: '13:00', end: '14:00', space: 'Room 102' }))).json()).id;
  ALUM_TALK = (await (await request.post(E2E + 'expo-item?' + new URLSearchParams({ format: 'talk', title: 'From studio to startup', start: '14:00', end: '14:45', space: 'Room 101', presenter: 'alum2' }))).json()).id;
  expect((await api(await as(browser, 'student3'), 'POST', 'expo/choose', { item: WORKSHOP_ID })).status).toBe(200);
  for (const item of [TALK_ID, WORKSHOP_ID]) expect((await api(await as(browser, 'student'), 'POST', 'expo/choose', { item })).status).toBe(200);
  // Acme Labs: Ray (no account) and alum2, under their address in capitals; Beta Co: a Representative whose table won't arrive
  for (const [who, reps] of [['employer2', [{ name: 'Ray Thirty', email: 'rep30@example.com' }, { name: 'Al Umna', email: ALUM2.toUpperCase() }]], ['employer4', [{ name: 'Rita Forty', email: 'rep40@example.com' }]]]) {
    const reg = await api(await as(browser, who), 'POST', 'expo/registration', { package_id: PK.table, looking: 'UX interns', reps });
    expect(reg.status, JSON.stringify(reg.body)).toBe(201);
    expect((await request.post(E2E + 'expo-act?rid=' + reg.body.reg.id + '&action=confirm')).ok()).toBeTruthy();
  }
  // the Review Event, with Rae approved: a Reviewer hears from the Review Event, never from these
  const rev = await (await request.post(E2E + 'expo-review?create=1')).json();
  expect((await api(await as(browser, 'reviewer'), 'POST', 'reviews/' + rev.id + '/reviewers', { areas: ['Motion'] })).status).toBe(201);
  const rid = (await (await request.get(E2E + 'rev-reviewer?email=reviewer@illinois.edu&event=' + rev.id)).json()).id;
  expect((await (await request.post(E2E + 'rev-approve/' + rid)).json()).ok).toBe(true);
  await flushQueue(request);
  await clearMail(request);
});

test('the day before: nothing at 8:59 Chicago; at 9:05 two runs at once, one email each with the day’s calendar file', async ({ request }) => {
  const start = (await schedule(request)).expo.start_ts;
  expect(await tick(request, dayBefore(start, -1))).toEqual({ day_before: 0, survey: 0, reminder: 0 });
  expect((await schedule(request)).expo.settings.day_before_sent).toBeUndefined();
  // both runs find the milestone unset, then wait on the Expo's lock (held here) to claim it, so they overlap
  const hold = request.post(E2E + 'expo-hold/' + PK.id + '?secs=3');
  await expect.poll(async () => (await (await request.get(E2E + 'expo-hold/' + PK.id)).json()).held, { timeout: 5000 }).toBe(true);
  const both = await Promise.all([tick(request, dayBefore(start, 5)), tick(request, dayBefore(start, 5))]);
  expect((await (await hold).json()).held).toBe(true);
  expect(sum(both, 'day_before')).toBe(1);
  expect(sum(both, 'survey') + sum(both, 'reminder')).toBe(0);
  expect((await schedule(request)).expo.settings.day_before_sent).toBe(dayBefore(start, 5));
  await flushQueue(request);
  const ms = await mailsOf(request, DAY_BEFORE);
  // Expo Attendees, Representatives and presenters; not the Reviewer, nor members of the registered organizations
  expect(ms.map((m) => m.to).sort()).toEqual([ALUM2, 'faculty2@illinois.edu', 'rep30@example.com', 'rep40@example.com', 'student2@illinois.edu', 'student3@illinois.edu', 'student@illinois.edu']);
  for (const m of ms) expect(m.attachments.filter((a) => /\.ics$/.test(a.name)), m.to).toHaveLength(1);
  const ics = (who) => ms.find((m) => m.to === who).attachments.find((a) => /\.ics$/.test(a.name)).content;
  expect(ics('student@illinois.edu')).toContain('METHOD:PUBLISH');
  expect(ics('student@illinois.edu')).toContain('SUMMARY:Type in motion');
  expect(ics('faculty2@illinois.edu')).toContain('SUMMARY:Type in motion');
  expect(ics(ALUM2)).toContain('SUMMARY:From studio to startup');
  // the Representative's day is the career fair, and their email links to their own page
  expect(ics('rep30@example.com')).toContain('SUMMARY:Career fair');
  const rep = ms.find((m) => m.to === 'rep30@example.com').message;
  expect(rep).toMatch(/\?rep=\d+&(amp;|#038;)?t=[A-Za-z0-9]{32}/);
  expect(ms.find((m) => m.to === 'student@illinois.edu').message).not.toContain('?rep=');
  // alum2 attends, presents and is a Representative: one email with their My Expo and their Representative link
  const alum = ms.find((m) => m.to === ALUM2).message;
  expect(alum).toContain('/my-expo/');
  expect(alum).toMatch(/\?rep=\d+&(amp;|#038;)?t=[A-Za-z0-9]{32}/);
  expect(alum).toContain('Your table, as a Representative');
  expect(rep).not.toContain('Your table, as a Representative'); // their only link is already their page
});

test('the day before: two ticks at once at 9:10 send nothing more', async ({ request }) => {
  const start = (await schedule(request)).expo.start_ts;
  await clearMail(request);
  const rs = await Promise.all([tick(request, dayBefore(start, 10)), tick(request, dayBefore(start, 10))]);
  expect(sum(rs, 'day_before')).toBe(0);
  await flushQueue(request);
  expect(await mailsOf(request, DAY_BEFORE)).toEqual([]);
});

test('saving the details takes the Expo’s lock, and keeps the day-before milestone; a tick after it sends nothing', async ({ page, request }) => {
  const sent = (await schedule(request)).expo.settings.day_before_sent;
  expect(sent).toBeGreaterThan(0);
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  // while something else holds the Expo's lock (longer than a save waits), Save details is refused, not written over it
  // 20 s: the save waits 10 s for the lock (cic_expo_locked()), so it is refused however long it takes to reach it
  const hold = request.post(E2E + 'expo-hold/' + PK.id + '?secs=20');
  await expect.poll(async () => (await (await request.get(E2E + 'expo-hold/' + PK.id)).json()).held, { timeout: 5000 }).toBe(true);
  await submit(page, page.getByRole('button', { name: 'Save details' }));
  await expect(page.locator('.notice-error')).toContainText('Someone else is changing this Expo right now');
  expect((await (await hold).json()).held).toBe(true);
  await submit(page, page.getByRole('button', { name: 'Save details' }));
  await expect(page.locator('.notice-success')).toContainText('Saved.');
  expect((await schedule(request)).expo.settings.day_before_sent).toBe(sent);
  await clearMail(request);
  const start = (await schedule(request)).expo.start_ts;
  expect(await tick(request, dayBefore(start, 15))).toEqual({ day_before: 0, survey: 0, reminder: 0 });
  await flushQueue(request);
  expect(await mailsOf(request, DAY_BEFORE)).toEqual([]);
});

test('moving the Expo to a later day clears the day-before milestone, so the new day gets its email; moving it back keeps it', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  const day = await page.inputValue('#expo-date');
  const later = new Date(day + 'T12:00:00Z');
  later.setUTCDate(later.getUTCDate() + 7);
  await page.fill('#expo-date', later.toISOString().slice(0, 10));
  await submit(page, page.getByRole('button', { name: 'Save details' }));
  await expect(page.locator('.notice-success, .notice-warning')).toContainText('Saved.');
  const moved = (await schedule(request)).expo;
  expect(moved.settings.day_before_sent || 0).toBe(0);
  await flushQueue(request);
  await clearMail(request);
  expect(await tick(request, dayBefore(moved.start_ts, 5))).toEqual({ day_before: 1, survey: 0, reminder: 0 });
  await flushQueue(request);
  // the same people as on the first day (the 9:05 test above): one email each
  expect((await mailsOf(request, DAY_BEFORE)).map((m) => m.to).sort()).toEqual([ALUM2, 'faculty2@illinois.edu', 'rep30@example.com', 'rep40@example.com', 'student2@illinois.edu', 'student3@illinois.edu', 'student@illinois.edu']);
  // back to the first day (an earlier one): the milestone stays, and nothing more is sent
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await page.fill('#expo-date', day);
  await submit(page, page.getByRole('button', { name: 'Save details' }));
  await expect(page.locator('.notice-success, .notice-warning')).toContainText('Saved.');
  expect((await schedule(request)).expo.settings.day_before_sent).toBe(dayBefore(moved.start_ts, 5));
  await flushQueue(request);
  await clearMail(request);
});

test('on the day: the student and alum2 check in, Acme Labs’ table arrives', async ({ page, request }) => {
  expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=1')).ok()).toBeTruthy(); // its day is today
  ended = true;
  await login(page, 'admin');
  await page.goto(checkinUrl());
  for (const who of ['student@illinois.edu', ALUM2]) {
    await submit(page, findRow(page, who).getByRole('button', { name: /^Check in/ }));
    await expect(findRow(page, who)).toContainText('✓');
  }
  await submit(page, findRow(page, 'Acme Labs').getByRole('button', { name: /^Arrived/ }));
  await expect(page.locator('#expo-checkin h2')).toContainText('2 of 4 checked in · 1 of 2 tables arrived');
  // the Expo Survey section says when it goes out: 9:00 the day after
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await expect(page.locator('#expo-survey-status')).toHaveText(/^Goes out \w{3}, \w{3} \d{1,2} 9:00 am$/);
});

test('the survey: a row that can’t be written claims nothing and leaves no rows; the next tick retries', async ({ request }) => {
  expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=1&days_ago=2')).ok()).toBeTruthy();
  await clearMail(request);
  expect((await request.post(E2E + 'expo-surveys?fail=2')).ok()).toBeTruthy();
  try {
    expect((await tick(request)).survey).toBe(0);
  } finally {
    expect((await request.post(E2E + 'expo-surveys?fail=0')).ok()).toBeTruthy();
  }
  expect((await schedule(request)).expo.settings.survey_sent).toBeUndefined();
  expect(await surveyRows(request)).toEqual([]);
  await flushQueue(request);
  expect(await mailsOf(request, SURVEY)).toEqual([]);
});

test('the survey: two ticks at once, two days after; one email each to who was there', async ({ request }) => {
  expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=1&days_ago=2')).ok()).toBeTruthy();
  await clearMail(request);
  // both runs find the survey unsent, then wait on the Expo's lock (held here) to claim it, so they overlap
  const hold = request.post(E2E + 'expo-hold/' + PK.id + '?secs=3');
  await expect.poll(async () => (await (await request.get(E2E + 'expo-hold/' + PK.id)).json()).held, { timeout: 5000 }).toBe(true);
  const rs = await Promise.all([tick(request), tick(request)]);
  expect((await (await hold).json()).held).toBe(true);
  expect(sum(rs, 'survey')).toBe(1);
  expect(sum(rs, 'day_before')).toBe(0);
  const s = (await schedule(request)).expo.settings;
  expect(s.survey_sent).toBeGreaterThan(0);
  // the questions are frozen: the Expo keeps its own copy
  expect(s.survey.map((q) => q.id)).toEqual(['useful', 'met', 'students', 'return', 'presenting', 'better']);
  await flushQueue(request);
  const ms = await mailsOf(request, SURVEY);
  // not student2 (signed up, didn't check in), Beta Co's Representative (table didn't arrive), the Reviewer, or faculty2
  // (presenting, not checked in)
  expect(ms.map((m) => m.to).sort()).toEqual([ALUM2, 'rep30@example.com', 'student@illinois.edu']);
  const rows = await surveyRows(request);
  expect(rows).toHaveLength(3);
  for (const m of ms) {
    const row = rows.find((x) => x.email === m.to);
    expect(m.message).toMatch(new RegExp('\\?survey=' + row.id + '&(amp;|#038;)?sig=[0-9a-f]{64}'));
    expect(m.message).toMatch(/open until \w+day, \w+ \d+/);
  }
});

test('one person in several groups: alum2 gets one survey, as alumni, exhibitor and presenter', async ({ request }) => {
  const rows = await surveyRows(request);
  const alum = rows.find((x) => x.email === ALUM2);
  expect(alum.grps).toBe('alumni,exhibitor,presenter');
  expect(alum.user_id).toBeGreaterThan(0);
  expect(alum.items).toEqual([]); // their own Talk isn't theirs to rate
  expect(rows.find((x) => x.email === 'rep30@example.com')).toMatchObject({ grps: 'exhibitor', user_id: 0, items: [] });
});

test('items: the student rates the Talk they chose, not the Workshop they were waitlisted for', async ({ request }) => {
  const st = (await surveyRows(request)).find((x) => x.email === 'student@illinois.edu');
  expect(st.grps).toBe('student');
  expect(st.items).toEqual([TALK_ID]);
});

test('the reminder: three days on, once, only to those who haven’t answered', async ({ request }) => {
  await clearMail(request);
  expect(sum([await tick(request)], 'reminder')).toBe(0); // not yet
  const rows = await surveyRows(request);
  const answered = rows.find((x) => x.email === 'rep30@example.com');
  expect((await request.post(E2E + 'expo-surveys?answered=' + answered.id)).ok()).toBeTruthy();
  expect((await request.post(E2E + 'expo-survey-age?id=' + PK.id + '&days=3')).ok()).toBeTruthy();
  expect(await tick(request)).toEqual({ day_before: 0, survey: 0, reminder: 1 });
  expect(await tick(request)).toEqual({ day_before: 0, survey: 0, reminder: 0 });
  await flushQueue(request);
  const ms = await mailsOf(request, SURVEY_REMIND);
  expect(ms.map((m) => m.to).sort()).toEqual([ALUM2, 'student@illinois.edu']);
  const st = (await surveyRows(request)).find((x) => x.email === 'student@illinois.edu');
  expect(ms.find((m) => m.to === 'student@illinois.edu').message).toMatch(new RegExp('\\?survey=' + st.id + '&(amp;|#038;)?sig='));
  expect(st.reminded).toBeTruthy();
  expect(await mailsOf(request, SURVEY)).toEqual([]);
});

// ---------- Answering the Expo Survey, results and presenters' averages (R6, R8, R9) ----------

const surveyData = async (request) => (await (await request.get(E2E + 'expo-surveys?expo=' + PK.id)).json());
const rowOf = async (request, email) => (await surveyRows(request)).find((x) => x.email === email);
const surveyUrl = (id, sig) => REST + 'expo/survey?' + new URLSearchParams({ survey: String(id), sig });
const answersOf = async (request, sid) => (await surveyData(request)).answers.filter((a) => a.survey_id === sid);
const RATERS = ['rater1@example.com', 'rater2@example.com'];

test('the survey link: the student sees their questions and the Talk to rate, never cached', async ({ request }) => {
  const st = await rowOf(request, 'student@illinois.edu');
  const r = await request.get(surveyUrl(st.id, st.sig));
  expect(r.status(), await r.text()).toBe(200);
  expect(r.headers()['cache-control']).toContain('no-store');
  const b = await r.json();
  expect(b).toMatchObject({ expo: 'Illinois Design Expo (e2e)', done: false, closed: false });
  expect(b.questions.map((q) => q.id)).toEqual(['useful', 'met', 'better']);
  expect(b.questions[0]).toEqual({ id: 'useful', type: 'rating', label: 'How useful was the Expo for you?', options: [], required: true });
  expect(b.items).toEqual([{ id: TALK_ID, title: 'Type in motion', format: 'talk' }]);
});

test('a changed id or signature gets the same 403; the 31st bad try in an hour gets 429', async ({ request }) => {
  await request.delete(E2E + 'limits');
  const st = await rowOf(request, 'student@illinois.edu');
  const alum = await rowOf(request, ALUM2);
  const bad = [surveyUrl(alum.id, st.sig), surveyUrl(st.id, st.sig.replace(/^./, (c) => (c === 'a' ? 'b' : 'a'))), surveyUrl(999999, st.sig), REST + 'expo/survey'];
  for (let i = 0; i < 30; i++) {
    const r = i % 2 ? await request.post(bad[i % bad.length], { data: { answers: { useful: '5' } } }) : await request.get(bad[i % bad.length]);
    expect(r.status(), 'try ' + (i + 1)).toBe(403);
    expect(r.headers()['cache-control']).toContain('no-store');
    expect((await r.json()).code).toBe('cic_expo_survey_bad');
  }
  const r = await request.get(bad[0]);
  expect(r.status()).toBe(429);
  // a genuine link still works
  expect((await request.get(surveyUrl(st.id, st.sig))).status()).toBe(200);
  expect(await answersOf(request, alum.id)).toEqual([]);
  await request.delete(E2E + 'limits');
});

test('a required question left out gets 400 with the field, and stores nothing', async ({ request }) => {
  const st = await rowOf(request, 'student@illinois.edu');
  const r = await request.post(surveyUrl(st.id, st.sig), { data: { answers: { met: 'yes' }, ratings: { [TALK_ID]: 4 } } });
  expect(r.status()).toBe(400);
  const b = await r.json();
  expect(Object.keys(b.data.fields)).toEqual(['useful']);
  expect(await answersOf(request, st.id)).toEqual([]);
});

test('a full answer is stored with its wording, ratings only for the row’s own items; a second answer gets 409', async ({ request }) => {
  const st = await rowOf(request, 'student@illinois.edu');
  const body = { answers: { useful: '4', met: 'yes', better: 'More time for portfolios', students: '5' }, ratings: { [TALK_ID]: 4, [ALUM_TALK]: 5, [WORKSHOP_ID]: 3 } };
  const r = await request.post(surveyUrl(st.id, st.sig), { data: body });
  expect(r.status(), await r.text()).toBe(200);
  expect(r.headers()['cache-control']).toContain('no-store');
  expect(await r.json()).toMatchObject({ done: true, questions: [], items: [] });
  const as1 = await answersOf(request, st.id);
  expect(as1.map((a) => [a.q_id, a.q_type, a.item_id, a.value])).toEqual([['useful', 'rating', 0, '4'], ['met', 'yesno', 0, 'yes'], ['better', 'long', 0, 'More time for portfolios'], ['item', 'rating', TALK_ID, '4']]);
  expect(as1[0].q_label).toBe('How useful was the Expo for you?');
  expect(as1[3].q_label).toBe('Type in motion');
  expect((await rowOf(request, 'student@illinois.edu')).answered).toBeTruthy();

  const again = await request.post(surveyUrl(st.id, st.sig), { data: { answers: { useful: '1' }, ratings: { [TALK_ID]: 1 } } });
  expect(again.status()).toBe(409);
  expect((await again.json()).code).toBe('cic_expo_survey_done');
  expect(await answersOf(request, st.id)).toEqual(as1);
  // the link still opens, and says it's done
  expect(await (await request.get(surveyUrl(st.id, st.sig))).json()).toMatchObject({ done: true });
});

test('alum2’s link: alumni, exhibitor and presenter questions, each once, and no item to rate', async ({ request }) => {
  const alum = await rowOf(request, ALUM2);
  const b = await (await request.get(surveyUrl(alum.id, alum.sig))).json();
  expect(b.questions.map((q) => q.id)).toEqual(['useful', 'students', 'return', 'presenting', 'better']);
  expect(b.items).toEqual([]);
});

test('faculty2 sees the Talk’s average only from three ratings', async ({ browser, request }) => {
  const f2 = await as(browser, 'faculty2');
  const rate = async (email, useful, stars, failFirst = false) => {
    const id = (await (await request.post(E2E + 'expo-surveys?' + new URLSearchParams({ expo: String(PK.id), make: email, items: String(TALK_ID) }))).json()).id;
    const row = await rowOf(request, email);
    expect(row.id).toBe(id);
    const send = () => request.post(surveyUrl(id, row.sig), { data: { answers: { useful }, ratings: { [TALK_ID]: stars } } });
    if (failFirst) {
      // the second insert (the rating) fails: the first is undone too, the row stays unanswered, and sending again works
      expect((await request.post(E2E + 'expo-survey-fail?nth=2')).ok()).toBeTruthy();
      try {
        const bad = await send();
        expect(bad.status()).toBe(500);
        expect(bad.headers()['cache-control']).toContain('no-store');
        expect((await bad.json()).code).toBe('cic_expo_survey_failed');
      } finally {
        await request.post(E2E + 'expo-survey-fail?nth=0');
      }
      expect(await answersOf(request, id)).toEqual([]);
      expect((await rowOf(request, email)).answered).toBeNull();
    }
    const r = await send();
    expect(r.status(), await r.text()).toBe(200);
  };
  const ratings = async () => {
    const r = await api(f2, 'GET', 'expo/survey/ratings');
    expect(r.status, JSON.stringify(r.body)).toBe(200);
    return r.body.items;
  };
  expect(await ratings()).toEqual([{ id: TALK_ID, title: 'Type in motion', format: 'talk', count: 1, average: null }]);
  await rate(RATERS[0], '5', 4);
  expect(await ratings()).toEqual([{ id: TALK_ID, title: 'Type in motion', format: 'talk', count: 2, average: null }]);
  await rate(RATERS[1], '3', 5, true);
  expect(await ratings()).toEqual([{ id: TALK_ID, title: 'Type in motion', format: 'talk', count: 3, average: 4.3 }]);
  // someone who presents nothing has nothing to see; signed out, nothing at all
  expect((await api(await as(browser, 'student'), 'GET', 'expo/survey/ratings')).body.items).toEqual([]);
  expect((await request.get(REST + 'expo/survey/ratings')).status()).toBe(401);
});

test('30 days after sending, the link takes no more answers (410)', async ({ request }) => {
  expect((await request.post(E2E + 'expo-survey-age?id=' + PK.id + '&days=31')).ok()).toBeTruthy();
  const alum = await rowOf(request, ALUM2);
  const r = await request.post(surveyUrl(alum.id, alum.sig), { data: { answers: { useful: '5', students: '4', return: 'yes' } } });
  expect(r.status()).toBe(410);
  expect((await r.json()).code).toBe('cic_expo_survey_closed');
  expect(await answersOf(request, alum.id)).toEqual([]);
  expect(await (await request.get(surveyUrl(alum.id, alum.sig))).json()).toMatchObject({ done: false, closed: true, questions: [] });
});

test('staff see the counts, each question’s summary, the item ratings and every answer; the CSV has a row per answer', async ({ page, browser, request }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await expect(page.locator('#expo-survey-status')).toHaveText(/^Sent \w{3}, \w{3} \d{1,2} to 5 · 4 answered · reminder \w{3}, \w{3} \d{1,2}$/);
  const q = (label) => page.locator('#expo-survey-questions tr', { hasText: label });
  await expect(q('How useful was the Expo for you?')).toContainText('3 answers');
  await expect(q('How useful was the Expo for you?')).toContainText('Average 4');
  await expect(q('Did you talk with an Exhibitor')).toContainText('Yes 1 · No 0');
  await expect(q('What should we change next year?')).toContainText('1 answer');
  await expect(page.locator('#expo-survey-items tr', { hasText: 'Type in motion' })).toContainText('3');
  await expect(page.locator('#expo-survey-items tr', { hasText: 'Type in motion' })).toContainText('4.3');
  await expect(page.locator('#expo-survey-answers tbody tr')).toHaveCount(8);
  await expect(page.locator('#expo-survey-answers')).toContainText('More time for portfolios');

  const href = await page.locator('#expo-survey-csv').getAttribute('href');
  const r = await page.request.get(href.replace(/&#0?38;|&amp;/g, '&'));
  expect(r.status()).toBe(200);
  expect(r.headers()['content-type']).toContain('text/csv');
  const text = (await r.body()).toString('utf8');
  expect(text.charCodeAt(0)).toBe(0xfeff);
  const lines = text.slice(1).trim().split(/\r?\n/);
  expect(lines[0]).toBe('Name,Email,Groups,Question,"Program Item",Answer,"Answered at"');
  expect(lines).toHaveLength(9);
  expect(lines.filter((l) => l.includes('Type in motion'))).toHaveLength(3);
  expect(lines.find((l) => l.startsWith('"Rater rater1"') || l.startsWith('Rater rater1'))).toContain('rater1@example.com');
  // signed out, and as a student, it's refused: staff only (expo/survey.php: wp_die 403 before the nonce)
  expect((await request.get(href.replace(/&#0?38;|&amp;/g, '&'), { maxRedirects: 0 })).status()).not.toBe(200);
  const stu = await as(browser, 'student');
  const refused = await stu.request.get(href.replace(/&#0?38;|&amp;/g, '&'), { maxRedirects: 0 });
  expect(refused.status()).toBe(403);
  expect(await refused.text()).not.toContain('rater1@example.com');
});

// ---------- The Expo Survey on My Expo (R15): the link's page, and a presenter's averages ----------

/** WCAG 2 A/AA problems in the page's main area. */
async function axe(page) {
  await page.addScriptTag({ content: AXE });
  return page.evaluate(async () => (await window.axe.run('main', { runOnly: ['wcag2a', 'wcag2aa'] })).violations
    .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')));
}

/** A page address with these query values added. */
const withQuery = (link, q) => link + (link.includes('?') ? '&' : '?') + new URLSearchParams(q).toString();

test('on My Expo, the student’s link shows the Expo Survey and not My Expo; answering it says thank you, and the address loses the signature', async ({ browser, request }) => {
  // open again (the 410 test aged it), and the student's answers from the tests above taken back
  expect((await request.post(E2E + 'expo-survey-age?id=' + PK.id + '&days=-31')).ok()).toBeTruthy();
  const st = await rowOf(request, 'student@illinois.edu');
  expect((await (await request.post(E2E + 'expo-surveys?unanswer=' + st.id)).json()).updated).toBe(1);
  LINK = (await (await request.post(E2E + 'expo-page?features=my,panel,survey')).json()).link;
  // the form passes axe in light and dark (opening the link changes nothing)
  for (const colorScheme of ['light', 'dark']) {
    const ctx = await browser.newContext({ colorScheme });
    const v = await ctx.newPage();
    await v.goto(withQuery(LINK, { survey: String(st.id), sig: st.sig }));
    await expect(v.locator('[data-ci-sec="expo.survey"] form')).toBeVisible();
    expect(await axe(v), 'survey (' + colorScheme + ')').toEqual([]);
    await ctx.close();
  }
  const p = await as(browser, 'student');
  const errs = watchErrors(p);
  await p.goto(withQuery(LINK, { survey: String(st.id), sig: st.sig }));
  const sv = p.locator('[data-ci-sec="expo.survey"]');
  await expect(sv.locator('.expo-sv-hi')).toHaveText('Hi ' + st.name + ', a few questions about Illinois Design Expo (e2e)');
  // My Expo and Panel invitations draw nothing on a survey link
  await expect(p.locator('.expo-my-box')).toBeHidden();
  await expect(p.locator('.expo-pn-box')).toBeHidden();
  expect(await p.locator('.expo-my-box').innerHTML()).toBe('');
  // the link's values are gone from the address once the survey is loaded
  await expect.poll(() => [...new URL(p.url()).searchParams.keys()]).toEqual([]);
  // the Session Survey's markup and wording: required, Yes and No, the rating hint
  const q = (name) => sv.locator('fieldset.rev-sq', { has: p.locator('legend', { hasText: name }) });
  await expect(q('How useful was the Expo for you?').locator('legend')).toContainText('(required)');
  await expect(q('How useful was the Expo for you?')).toContainText('1 is low and 5 is high.');
  await expect(q('How useful was the Expo for you?').locator('.rev-opts input[type=radio]')).toHaveCount(5);
  await expect(q('Did you talk with an Exhibitor').locator('.rev-opts label')).toHaveText(['Yes', 'No']);
  // what they went to, to rate
  await expect(sv).toContainText('Rate what you went to');
  await expect(q('Type in motion').locator('.rev-opts input[type=radio]')).toHaveCount(5);
  // a required question left out: its error, and what was typed stays
  await sv.locator('textarea').fill('More time for portfolios');
  await q('Did you talk with an Exhibitor').getByLabel('Yes').check();
  await sv.getByRole('button', { name: 'Send answers' }).click();
  await expect(q('How useful was the Expo for you?').locator('.err')).toHaveText('Please answer this one.');
  await expect(sv.locator('textarea')).toHaveValue('More time for portfolios');
  await expect(q('Did you talk with an Exhibitor').getByLabel('Yes')).toBeChecked();
  expect(await answersOf(request, st.id)).toEqual([]);
  await q('How useful was the Expo for you?').getByLabel('4', { exact: true }).check();
  await q('Type in motion').getByLabel('4', { exact: true }).check();
  await sv.getByRole('button', { name: 'Send answers' }).click();
  await expect(sv.locator('[role=status]')).toHaveText('Thank you. Your answers are in.');
  const as1 = await answersOf(request, st.id);
  expect(as1.map((a) => [a.q_id, a.item_id, a.value])).toEqual([['useful', 0, '4'], ['met', 0, 'yes'], ['better', 0, 'More time for portfolios'], ['item', TALK_ID, '4']]);
  // the same link again: already answered
  await p.goto(withQuery(LINK, { survey: String(st.id), sig: st.sig }));
  await expect(sv).toContainText('You’ve already sent your answers. Thank you.');
  await expect(sv.locator('form')).toHaveCount(0);
  // a changed signature: the bad-link line
  await p.goto(withQuery(LINK, { survey: String(st.id), sig: st.sig.replace(/^./, (c) => (c === 'a' ? 'b' : 'a')) }));
  await expect(sv.locator('.err')).toHaveText('This survey link doesn’t work. Open the whole link from your email, or ask Careers staff for help.');
  await expect(p.locator('.expo-my-box')).toBeHidden();
  expect(errs).toEqual([]);
});

test('on My Expo, a presenter sees how people rated what they presented; nobody else does', async ({ browser }) => {
  const f2 = await as(browser, 'faculty2');
  const errs = watchErrors(f2);
  await f2.goto(LINK);
  const sv = f2.locator('[data-ci-sec="expo.survey"]');
  await expect(sv).toContainText('How people rated what you presented');
  await expect(sv.locator('.expo-rating', { hasText: 'Type in motion' })).toContainText('4.3 average from 3 ratings');
  await expect(f2.locator('.expo-my-box')).toBeVisible(); // no link: My Expo draws as usual
  // alum2's Talk has no ratings yet
  const a = await as(browser, 'alum2');
  await a.goto(LINK);
  await expect(a.locator('[data-ci-sec="expo.survey"] .expo-rating', { hasText: 'From studio to startup' })).toContainText('Not enough ratings yet');
  // the student presents nothing
  const s = await as(browser, 'student');
  await s.goto(LINK);
  await expect(s.locator('.expo-my-box')).toBeVisible();
  await expect(s.locator('.expo-sv-box')).toBeHidden();
  expect(errs).toEqual([]);
});

test('on My Expo, a link more than 30 days after sending says the survey has closed', async ({ browser, request }) => {
  expect((await request.post(E2E + 'expo-survey-age?id=' + PK.id + '&days=31')).ok()).toBeTruthy();
  const alum = await rowOf(request, ALUM2);
  const p = await (await browser.newContext()).newPage();
  const errs = watchErrors(p);
  await p.goto(withQuery(LINK, { survey: String(alum.id), sig: alum.sig }));
  await expect(p.locator('[data-ci-sec="expo.survey"]')).toContainText('This survey has closed.');
  await expect(p.locator('[data-ci-sec="expo.survey"] form')).toHaveCount(0);
  expect(errs).toEqual([]);
  await p.context().close();
});

test('an Expo that ended eight days ago is never surveyed', async ({ browser, page, request }) => {
  if (ended) expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=0')).ok()).toBeTruthy();
  ended = false;
  const r = await request.post(E2E + 'expo-seed');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();
  expect((await api(await as(browser, 'student'), 'POST', 'expo/attend')).status).toBe(201);
  // the student checks in on the day, so a survey would have someone to go to
  expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=1')).ok()).toBeTruthy();
  ended = true;
  await login(page, 'admin');
  await page.goto(checkinUrl());
  await submit(page, findRow(page, 'student@illinois.edu').getByRole('button', { name: /^Check in/ }));
  await expect(findRow(page, 'student@illinois.edu')).toContainText('✓');
  expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=1&days_ago=9')).ok()).toBeTruthy();
  await clearMail(request);
  expect(await tick(request)).toEqual({ day_before: 0, survey: 0, reminder: 0 });
  expect((await schedule(request)).expo.settings.survey_sent).toBeUndefined();
  expect(await surveyRows(request)).toEqual([]);
  await flushQueue(request);
  expect((await mail(request)).filter((m) => m.subject.startsWith('Illinois Design Expo'))).toEqual([]);
});

test('an Expo that is over but whose survey never went out keeps its questions editable', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + PK.id);
  await expect(page.locator('#expo-over')).toBeVisible();
  await expect(page.locator('#expo-survey form[data-cic-survey]')).toBeVisible();
  await expect(page.locator('#expo-survey-sent')).toHaveCount(0);
});

test('a cancelled Expo gets none of the three emails, even when each is due', async ({ browser, page, request }) => {
  if (ended) expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=0')).ok()).toBeTruthy();
  ended = false;
  const r = await request.post(E2E + 'expo-seed');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();
  expect((await api(await as(browser, 'student'), 'POST', 'expo/attend')).status).toBe(201);
  const start = (await schedule(request)).expo.start_ts;
  // checked in on the day, while it was still on
  expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=1')).ok()).toBeTruthy();
  ended = true;
  await login(page, 'admin');
  await page.goto(checkinUrl());
  await submit(page, findRow(page, 'student@illinois.edu').getByRole('button', { name: /^Check in/ }));
  await expect(findRow(page, 'student@illinois.edu')).toContainText('✓');
  expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=0')).ok()).toBeTruthy();
  ended = false;
  expect((await request.post(E2E + 'expo-status?id=' + PK.id + '&status=cancelled')).ok()).toBeTruthy();
  await flushQueue(request);
  await clearMail(request);
  // the day before
  expect(await tick(request, dayBefore(start, 5))).toEqual({ day_before: 0, survey: 0, reminder: 0 });
  // two days after
  expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=1&days_ago=2')).ok()).toBeTruthy();
  ended = true;
  expect(await tick(request)).toEqual({ day_before: 0, survey: 0, reminder: 0 });
  expect(await surveyRows(request)).toEqual([]);
  // three days after a survey had gone out
  expect((await request.post(E2E + 'expo-survey-age?id=' + PK.id + '&sent=1&days=3')).ok()).toBeTruthy();
  expect(await tick(request)).toEqual({ day_before: 0, survey: 0, reminder: 0 });
  const s = (await schedule(request)).expo.settings;
  expect(s.day_before_sent).toBeUndefined();
  expect(s.survey_reminded).toBeUndefined();
  await flushQueue(request);
  expect((await mail(request)).filter((m) => m.subject.startsWith('Illinois Design Expo'))).toEqual([]);
});

test('put the Expo back and reseed', async ({ request }) => {
  if (ended) expect((await request.post(E2E + 'expo-end?id=' + PK.id + '&on=0')).ok()).toBeTruthy();
  await flushQueue(request);
  expect((await request.post(E2E + 'expo-seed')).ok()).toBeTruthy();
});
