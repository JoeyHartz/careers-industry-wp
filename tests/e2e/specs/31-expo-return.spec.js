// Illinois Design Expo, phase 4: Return Invitations and the early window (R11–R13). Last year's Expo had Exhibitors
// (Acme Labs confirmed, Beta Co only pending, Gamma Studio confirmed but with no members left) and Expo Attendees; the
// next one is published 200 days out (expo-next). Staff see who would be invited, grouped, untick someone and send once:
// two Sends at once, or a Send from a stale tab, send nothing more. Suspended and opted-out accounts are never listed or
// emailed. Then the early window: while it's on, only invited organizations can register.
// Serial: later tests rely on what earlier ones make. afterAll puts the accounts back and reseeds the Expo.
const { test, expect } = require('@playwright/test');
const { login, clearMail, mail, runCron } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
const E2E = '/wp-json/ci-e2e/v1/';
const EXPO_ADMIN = '/wp-admin/admin.php?page=cic-events&tab=expo';
const SUBJECT = 'You’re invited to Illinois Design Expo (next)';
const TZ = 'America/Chicago';
let PK = {}; // the seeded Expo (last year's, once expo-next has run)
let NEXT = {}; // the new Expo
let GAMMA = 0; // Gamma Studio, whose only member is unlinked
let LINK = '';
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

/** A date in Chicago, n days from today, as the date fields take it (YYYY-MM-DD). */
const ymd = (n) => new Date(Date.now() + n * 86400000).toLocaleDateString('en-CA', { timeZone: TZ });
/** The same day as the site writes it ("November 20"). */
const monthDay = (n) => new Date(Date.now() + n * 86400000).toLocaleDateString('en-US', { timeZone: TZ, month: 'long', day: 'numeric' });

const flushQueue = (request) => runCron(request, 'cic_acct_mailq');
const invites = async (request) => (await mail(request)).filter((x) => x.subject === SUBJECT);
const reg = (pkg, name, email) => ({ package_id: pkg, looking: 'Designers', reps: [{ name, email }] });

/** Staff set the early window in the details form. Returns the screen. */
async function setEarly(page, from, to) {
  await page.goto(EXPO_ADMIN + '&expo=' + NEXT.id);
  await page.fill('#expo-early-from', from);
  await page.fill('#expo-early-to', to);
  await submit(page, page.locator('#expo-save').getByRole('button', { name: 'Save details' }));
  return page;
}

test.beforeAll(async ({ request, browser }) => {
  await request.delete(E2E + 'limits');
  await flushQueue(request); // what earlier runs left queued isn't this spec's
  await clearMail(request);
  const r = await request.post(E2E + 'expo-seed');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();

  // last year's Expo Attendees: student2 opts out below
  for (const who of ['student', 'student2', 'student3', 'faculty2', 'alum2']) {
    const a = await api(await as(browser, who), 'POST', 'expo/attend');
    expect(a.status, who + ' ' + JSON.stringify(a.body)).toBe(201);
  }
  // Acme Labs (employer2, and employer3, suspended below) was a confirmed Exhibitor; Beta Co (employer4) only pending
  const acme = await api(await as(browser, 'employer2'), 'POST', 'expo/registration', reg(PK.table, 'Emma Ployer', 'employer2@acme-e2e.example'));
  expect(acme.status, JSON.stringify(acme.body)).toBe(201);
  expect((await request.post(E2E + 'expo-act?rid=' + acme.body.reg.id + '&action=confirm')).ok()).toBeTruthy();
  expect((await api(await as(browser, 'employer4'), 'POST', 'expo/registration', reg(PK.table, 'Bea Four', 'employer4@beta-e2e.example'))).status).toBe(201);
  // Gamma Studio was confirmed too, then its only member left
  const e5 = await as(browser, 'employer5');
  GAMMA = (await api(e5, 'GET', 'expo/me')).body.org.id;
  const gamma = await api(e5, 'POST', 'expo/registration', reg(PK.table, 'Gil Gamma', 'gil@gamma-e2e.example'));
  expect(gamma.status, JSON.stringify(gamma.body)).toBe(201);
  expect((await request.post(E2E + 'expo-act?rid=' + gamma.body.reg.id + '&action=confirm')).ok()).toBeTruthy();
  expect((await request.post(E2E + 'expo-unlink?login=employer5')).ok()).toBeTruthy();

  // a year on: student3 is an alum now, employer3 is suspended, student2 opted out
  expect(await (await request.post(E2E + 'expo-kind?user=student3&kind=alumni')).json()).toMatchObject({ kind: 'alumni', status: 'approved' });
  expect(await (await request.post(E2E + 'expo-kind?user=employer3&kind=suspended')).json()).toMatchObject({ status: 'suspended' });
  expect((await request.post(E2E + 'expo-kind?user=student2&optout=1')).ok()).toBeTruthy();
  const n = await request.post(E2E + 'expo-next?id=' + PK.id);
  expect(n.ok(), await n.text()).toBeTruthy();
  NEXT = await n.json();
  expect(NEXT.table).toBeGreaterThan(0);

  LINK = (await (await request.post(E2E + 'expo-page?features=register')).json()).link;
  await flushQueue(request);
  await clearMail(request);
});

test.afterAll(async ({ request }) => {
  for (const p of Object.values(pages)) await p.context().close();
  await request.delete(E2E + 'expo-page');
  await request.post(E2E + 'expo-kind?user=student3&kind=');
  await request.post(E2E + 'expo-kind?user=employer3&kind=');
  await request.post(E2E + 'expo-kind?user=student2&optout=0');
  if (GAMMA) await request.post(E2E + 'expo-relink?login=employer5&org=' + GAMMA);
  await request.post(E2E + 'expo-seed');
  await flushQueue(request); // nothing this spec queued is left for the next
  await clearMail(request);
});

test('staff see who gets a Return Invitation, grouped, and the organizations with no members left', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + NEXT.id);
  const box = page.locator('#expo-returns');
  await expect(box).toContainText('From Illinois Design Expo (e2e)');
  const names = (grp) => box.locator('[data-grp="' + grp + '"] label.cic-ret__who');
  // employer2 for Acme Labs: not the suspended employer3, not Beta Co's employer4 (its registration was only pending)
  await expect(names('exhibitor')).toHaveText([/Emma Ployer.*Acme Labs/]);
  await expect(names('student')).toHaveText([/Ada Student/]);
  await expect(names('faculty')).toHaveText([/Fay Culty/]);
  // student3 attended as a student and is an alum now; student2 opted out
  await expect(names('alumni')).toHaveText([/Al Umna/, /Sam student3/]);
  await expect(box).not.toContainText('Eli Three');
  await expect(box).not.toContainText('Bea Four');
  await expect(box).not.toContainText('student2');
  // every box ticked, each group with its own Tick all / none
  await expect(box.locator('input[name="u[]"]:checked')).toHaveCount(5);
  await expect(box.getByRole('button', { name: 'Tick all / none' })).toHaveCount(4);
  await box.locator('[data-grp="alumni"]').getByRole('button', { name: 'Tick all / none' }).click();
  await expect(box.locator('[data-grp="alumni"] input:checked')).toHaveCount(0);
  await expect(box.getByRole('button', { name: /^Send \d+ Return Invitations?$/ })).toHaveText('Send 3 Return Invitations');
  await box.locator('[data-grp="alumni"]').getByRole('button', { name: 'Tick all / none' }).click();
  await expect(box.getByRole('button', { name: /^Send \d+ Return Invitations?$/ })).toHaveText('Send 5 Return Invitations');
  // Gamma Studio: last year's Representatives and a link to the organization
  const empty = page.locator('#expo-returns-empty');
  await expect(empty).toContainText('Organizations with no members left');
  await expect(empty).toContainText('Gamma Studio');
  await expect(empty).toContainText('Gil Gamma (gil@gamma-e2e.example)');
  await expect(empty.getByRole('link', { name: 'Gamma Studio' })).toHaveAttribute('href', new RegExp('post\\.php\\?post=' + GAMMA + '&action=edit'));
  await expect(page.locator('#expo-early-warn')).toHaveCount(0); // no early window yet
});

test('the early window: both dates or neither, before the registration deadline; staff are warned while nothing is sent', async ({ page }) => {
  await login(page, 'admin');
  await setEarly(page, ymd(0), '');
  await expect(page.locator('.notice-error')).toContainText('Give both dates for invited organizations only, or neither.');
  await setEarly(page, ymd(1), ymd(0));
  await expect(page.locator('.notice-error')).toContainText('Invited organizations only must end after it starts.');
  await setEarly(page, ymd(0), ymd(190));
  await expect(page.locator('.notice-error')).toContainText('Invited organizations only must end by the table registration deadline.');
  await setEarly(page, ymd(0), ymd(1));
  await expect(page.locator('.notice-success')).toBeVisible();
  await expect(page.locator('#expo-early-from')).toHaveValue(ymd(0));
  await expect(page.locator('#expo-early-to')).toHaveValue(ymd(1));
  await expect(page.locator('#expo-early-warn')).toContainText('no Return Invitations have been sent');
});

test('Send: once, to the ticked people only, even from two tabs at once or a stale one', async ({ browser, request }) => {
  const tabs = [];
  for (let i = 0; i < 3; i++) {
    const p = await (await browser.newContext()).newPage();
    await login(p, 'admin');
    await p.goto(EXPO_ADMIN + '&expo=' + NEXT.id);
    p.on('dialog', (d) => d.accept());
    await p.locator('#expo-returns').getByLabel(/Fay Culty/).uncheck(); // faculty2 is left out
    await expect(p.locator('#expo-returns').getByRole('button', { name: /^Send/ })).toHaveText('Send 4 Return Invitations');
    tabs.push(p);
  }
  const send = (p) => submit(p, p.locator('#expo-returns').getByRole('button', { name: /^Send/ }));
  await Promise.all([send(tabs[0]), send(tabs[1])]);
  await send(tabs[2]);
  await expect(tabs[2].locator('.notice-error')).toContainText('Return Invitations were already sent.');

  await flushQueue(request);
  const ms = await invites(request);
  expect(ms.map((m) => m.to).sort()).toEqual(['alum2@alum-e2e.example', 'employer2@acme-e2e.example', 'student3@illinois.edu', 'student@illinois.edu']);
  const to = (who) => ms.find((m) => m.to === who).message;
  // R12: Exhibitors to For partners, students to For students, alumni (and faculty) to the Expo page
  expect(to('employer2@acme-e2e.example')).toContain('Register a table');
  expect(to('employer2@acme-e2e.example')).toContain('href="http://localhost:8888/events/illinois-design-expo/for-partners/"');
  expect(to('student@illinois.edu')).toContain('Sign up to attend');
  expect(to('student@illinois.edu')).toContain('href="http://localhost:8888/events/illinois-design-expo/for-students/"');
  expect(to('student3@illinois.edu')).toContain('Sign up to attend');
  expect(to('student3@illinois.edu')).toContain('href="http://localhost:8888/events/illinois-design-expo/"');
  for (const m of ms) {
    expect(m.message).toContain('Don’t invite me to future Expos:');
    expect(m.message).toContain('?optout=');
  }

  // the screen shows what went, with no button
  const p = tabs[0];
  await p.goto(EXPO_ADMIN + '&expo=' + NEXT.id);
  await expect(p.locator('#expo-returns')).toContainText(/Sent \w{3} \d{1,2}, \d{4}: 1 Exhibitor, 1 student, 0 faculty, 2 alumni/);
  await expect(p.locator('#expo-returns').getByRole('button', { name: /^Send/ })).toHaveCount(0);
  await expect(p.locator('#expo-early-warn')).toHaveCount(0); // sent now
  for (const t of tabs) await t.context().close();
  // a Send later still sends nothing
  await flushQueue(request);
  expect((await invites(request)).length).toBe(4);
});

test('while the early window is on, only invited organizations can register', async ({ browser }) => {
  const e4 = await as(browser, 'employer4');
  const me = (await api(e4, 'GET', 'expo/me')).body;
  expect(me.can).toBe('early');
  expect(me.early_to).toBeGreaterThan(Date.now() / 1000);
  const early = 'Until ' + monthDay(1) + ', only organizations we invited can register. Everyone can register from then.';
  const no = await api(e4, 'POST', 'expo/registration', reg(NEXT.table, 'Bea Four', 'employer4@beta-e2e.example'));
  expect(no.status).toBe(403);
  expect(no.body.code).toBe('cic_expo_early');
  expect(no.body.message).toBe(early);
  // the register feature says so, with the contact link
  await e4.goto(LINK);
  const box = e4.locator('.expo-reg-box');
  await expect(box).toContainText(early);
  await expect(box.locator('a.expo-contact')).toBeVisible();
  await expect(box.locator('form')).toHaveCount(0);
  // Acme Labs was invited
  const e2 = await as(browser, 'employer2');
  expect((await api(e2, 'GET', 'expo/me')).body.can).toBe('');
  const yes = await api(e2, 'POST', 'expo/registration', reg(NEXT.table, 'Emma Ployer', 'employer2@acme-e2e.example'));
  expect(yes.status, JSON.stringify(yes.body)).toBe(201);
});

test('once the early window ends, everyone can register', async ({ page, browser }) => {
  await login(page, 'admin');
  await setEarly(page, ymd(-2), ymd(0));
  await expect(page.locator('.notice-success')).toBeVisible();
  const e4 = await as(browser, 'employer4');
  expect((await api(e4, 'GET', 'expo/me')).body.can).toBe('');
  const r = await api(e4, 'POST', 'expo/registration', reg(NEXT.table, 'Bea Four', 'employer4@beta-e2e.example'));
  expect(r.status, JSON.stringify(r.body)).toBe(201);
});
