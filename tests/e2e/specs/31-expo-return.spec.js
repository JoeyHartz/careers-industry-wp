// Illinois Design Expo, phase 4: Return Invitations and the early window (R11–R13). Last year's Expo had Exhibitors
// (Acme Labs confirmed, Beta Co only pending, Gamma Studio confirmed but with no members left) and Expo Attendees; the
// next one is published 200 days out (expo-next). Staff see who would be invited, grouped, untick someone and send once:
// two Sends at once, or a Send from a stale tab, send nothing more. Suspended and opted-out accounts are never listed or
// emailed. Then the early window: while it's on, only invited organizations can register.
// Serial: later tests rely on what earlier ones make. afterAll puts the accounts back and reseeds the Expo.
const { test, expect } = require('@playwright/test');
const { login, clearMail, mail, runCron, watchErrors, restNonce } = require('../helpers');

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
  const nonce = await restNonce(page);
  const r = await page.request.fetch(REST + path, { method, headers: { 'X-WP-Nonce': nonce }, data: body });
  return { status: r.status(), body: await r.json().catch(() => null) };
}

/** Click something that posts a form, and wait for the screen it goes back to. */
async function submit(page, locator) {
  await Promise.all([page.waitForNavigation(), locator.click()]);
}

/** n calendar days from today in Chicago (not 24-hour steps, which a clock change makes skip or repeat a day), as noon UTC that date. */
const chicagoDay = (n) => {
  const [y, m, d] = new Date().toLocaleDateString('en-CA', { timeZone: TZ }).split('-').map(Number);
  return new Date(Date.UTC(y, m - 1, d + n, 12));
};
/** A date in Chicago, n days from today, as the date fields take it (YYYY-MM-DD). */
const ymd = (n) => chicagoDay(n).toISOString().slice(0, 10);
/** The same day as the site writes it ("November 20"). */
const monthDay = (n) => chicagoDay(n).toLocaleDateString('en-US', { timeZone: 'UTC', month: 'long', day: 'numeric' });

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
  // a retry starts from a clean slate: no opt-out left from an earlier attempt
  for (const who of ['student', 'student2']) await request.post(E2E + 'expo-kind?user=' + who + '&optout=0');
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
  // student2 opts out the way a person does, in the account
  expect(await api(await as(browser, 'student2'), 'POST', 'me/expo-invites', { out: true })).toMatchObject({ status: 200, body: { out: true } });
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
  for (const who of ['student', 'student2']) await request.post(E2E + 'expo-kind?user=' + who + '&optout=0');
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

test('a Send that can’t be recorded sends nothing and claims nothing, so staff can send again', async ({ page, request }) => {
  const state = async () => (await request.get(E2E + 'expo-returns-fail?expo=' + NEXT.id)).json();
  // a row left by a send that died midway, and the second insert of the next request fails
  expect((await (await request.post(E2E + 'expo-returns-fail?expo=' + NEXT.id + '&leftover=faculty2')).json()).rows).toEqual(['faculty2']);
  expect((await request.post(E2E + 'expo-returns-fail?nth=2')).ok()).toBeTruthy();
  try {
    await login(page, 'admin');
    await page.goto(EXPO_ADMIN + '&expo=' + NEXT.id);
    page.on('dialog', (d) => d.accept());
    await submit(page, page.locator('#expo-returns').getByRole('button', { name: /^Send/ }));
    await expect(page.locator('.notice-error')).toContainText('The Return Invitations couldn’t be recorded, so none were sent. Please try again.');
  } finally {
    await request.post(E2E + 'expo-returns-fail?nth=0');
  }
  // nothing recorded (the leftover and the first insert are gone too), nothing claimed, nobody emailed
  expect(await state()).toEqual({ rows: [], sent: 0 });
  await flushQueue(request);
  expect(await invites(request)).toEqual([]);
  // the screen still offers Send, and the warning stays
  await page.goto(EXPO_ADMIN + '&expo=' + NEXT.id);
  await expect(page.locator('#expo-returns').getByRole('button', { name: /^Send/ })).toHaveText('Send 5 Return Invitations');
  await expect(page.locator('#expo-early-warn')).toBeVisible();
  // another leftover for the retry below: faculty2 is unticked there, so it must not count as invited
  expect((await (await request.post(E2E + 'expo-returns-fail?expo=' + NEXT.id + '&leftover=faculty2')).json()).rows).toEqual(['faculty2']);
});

test('Send is refused with another form’s nonce, and to anyone but staff: nothing is recorded or sent', async ({ page, browser, request }) => {
  const state = async () => (await request.get(E2E + 'expo-returns-fail?expo=' + NEXT.id)).json();
  const before = await state(); // the leftover the test before left for the one after
  await login(page, 'admin');
  await page.goto(EXPO_ADMIN + '&expo=' + NEXT.id);
  const f = page.locator('#expo-returns-form');
  const action = await f.getAttribute('action');
  const form = await f.evaluate((el) => Object.fromEntries(new FormData(el))); // one u[] (the last ticked): enough to send if it were let through
  expect(form.cic_expo_do).toBe('returns_send');
  const other = await page.locator('form:has(input[name=cic_expo_do]:not([value=returns_send])) input[name=_wpnonce]').first().inputValue();
  // staff with another form's nonce: check_admin_referer() refuses it (403, expo/admin.php cic_expo_admin_actions())
  expect((await page.request.post(action, { form: { ...form, _wpnonce: other }, maxRedirects: 0 })).status()).toBe(403);
  // a student with the form as sent: not staff (403 before the nonce); to admin-post.php, which the account page's
  // redirect for people who aren't staff leaves alone (accounts/signin.php)
  const ctx = await browser.newContext();
  try {
    const stu = await ctx.newPage();
    await login(stu, 'student');
    expect((await stu.request.post('/wp-admin/admin-post.php', { form, maxRedirects: 0 })).status()).toBe(403);
  } finally {
    await ctx.close();
  }
  expect(await state()).toEqual(before);
  await flushQueue(request);
  expect(await invites(request)).toEqual([]);
});

test('Send: once, to the ticked people only, even from two tabs at once or a stale one', async ({ browser, request, baseURL }) => {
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
  // both Sends wait on the Expo's lock (held here, as a change in progress does; a Send waits up to 10 s,
  // cic_expo_locked()) and go ahead together when it is let go, so they overlap however fast the runner is
  const hold = request.post(E2E + 'expo-hold/' + NEXT.id + '?secs=3');
  await expect.poll(async () => (await (await request.get(E2E + 'expo-hold/' + NEXT.id)).json()).held, { timeout: 5000 }).toBe(true);
  await Promise.all([send(tabs[0]), send(tabs[1])]);
  expect((await (await hold).json()).held).toBe(true);
  // one of the two sent, and the other was told they already had been (cic_expo_return_refusal(), expo/returns.php). Both
  // tabs are the same account, whose notice is one slot (cic_flash(), helpers.php): a notice written while the other tab's is
  // still unread replaces it, so the tabs show both notices or only one of them, but never one twice, and nothing else
  const notes = (await Promise.all([tabs[0], tabs[1]].map((p) => p.locator('.notice-success p, .notice-error p').allTextContents()))).flat().map((t) => t.trim());
  expect(notes.length).toBeGreaterThan(0);
  for (const n of notes) expect(['Sent 4 Return Invitations. They go out over the next few minutes.', 'Return Invitations were already sent.']).toContain(n);
  expect(new Set(notes).size, notes.join(' | ')).toBe(notes.length);
  await send(tabs[2]);
  await expect(tabs[2].locator('.notice-error')).toContainText('Return Invitations were already sent.');

  await flushQueue(request);
  const ms = await invites(request);
  expect(ms.map((m) => m.to).sort()).toEqual(['alum2@alum-e2e.example', 'employer2@acme-e2e.example', 'student3@illinois.edu', 'student@illinois.edu']);
  const to = (who) => ms.find((m) => m.to === who).message;
  // R12: Exhibitors to For partners, students to For students, alumni (and faculty) to the Expo page
  expect(to('employer2@acme-e2e.example')).toContain('Register a table');
  expect(to('employer2@acme-e2e.example')).toContain('href="' + new URL('/events/illinois-design-expo/for-partners/', baseURL).href + '"');
  expect(to('student@illinois.edu')).toContain('Sign up to attend');
  expect(to('student@illinois.edu')).toContain('href="' + new URL('/events/illinois-design-expo/for-students/', baseURL).href + '"');
  expect(to('student3@illinois.edu')).toContain('Sign up to attend');
  expect(to('student3@illinois.edu')).toContain('href="' + new URL('/events/illinois-design-expo/', baseURL).href + '"');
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
  // exactly what went is recorded: not the leftover faculty2 row
  expect((await (await request.get(E2E + 'expo-returns-fail?expo=' + NEXT.id)).json()).rows.sort()).toEqual(['alum2', 'employer2', 'student', 'student3']);
  for (const t of tabs) await t.context().close();
  // a Send later still sends nothing
  await flushQueue(request);
  expect((await invites(request)).length).toBe(4);
});

/** What an opt-out link in an email holds: the person and the signature. */
function optoutParts(msg) {
  const m = msg.message.match(/\?optout=(\d+)(?:&#0?38;|&amp;|&)sig=([0-9a-f]+)/);
  expect(m, 'an opt-out link in ' + msg.to).toBeTruthy();
  return { u: m[1], sig: m[2] };
}

test('the opt-out link in the email works for one click without signing in, and a changed signature is refused', async ({ request }) => {
  const ms = await invites(request);
  const { u, sig } = optoutParts(ms.find((m) => m.to === 'student@illinois.edu'));
  const url = REST + 'expo/optout?u=' + u + '&sig=';
  const get = await request.get(url + sig);
  expect(get.status()).toBe(200);
  expect(get.headers()['cache-control']).toContain('no-store');
  expect(await get.json()).toEqual({ email: 's•••@illinois.edu', out: false });
  expect((await (await request.get(url + sig)).json()).out).toBe(false); // a GET changes nothing
  // a mail client's one-click POST
  const post = await request.post(url + sig, { headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, data: 'List-Unsubscribe=One-Click' });
  expect(post.status()).toBe(200);
  expect(post.headers()['cache-control']).toContain('no-store');
  expect(await post.json()).toEqual({ email: 's•••@illinois.edu', out: true });
  expect((await (await request.get(url + sig)).json()).out).toBe(true);
  // a changed signature, someone else's number, and no signature all get the same 403
  const bad = [url + sig.replace(/.$/, (c) => (c === '0' ? '1' : '0')), REST + 'expo/optout?u=' + (Number(u) + 1) + '&sig=' + sig, REST + 'expo/optout?u=' + u];
  for (const b of bad) {
    for (const method of ['GET', 'POST']) {
      const r = await request.fetch(b, { method });
      expect(r.status(), method + ' ' + b).toBe(403);
      expect((await r.json()).code).toBe('cic_expo_optout_bad');
    }
  }
  // on=1 undoes it, and then it can be done again
  expect((await (await request.post(url + sig + '&on=1')).json()).out).toBe(false);
  expect((await (await request.post(url + sig)).json()).out).toBe(true);
});

test('the account shows the opt-out ticked, unticking turns invitations back on, and a failed save puts the box back', async ({ browser, request }) => {
  const page = await as(browser, 'student');
  expect((await api(page, 'GET', 'me')).body.user.expoInvites).toBe(false); // opted out by the link above
  await page.goto('/account/');
  const sec = page.locator('section:has-text("Illinois Design Expo")').filter({ has: page.getByLabel('Don’t invite me to future Illinois Design Expos') });
  const box = page.getByLabel('Don’t invite me to future Illinois Design Expos');
  await expect(box).toBeChecked();
  await expect(sec).toBeVisible();
  // a save that fails: the box goes back. (click, not uncheck: uncheck insists the box stays unticked, and a
  // failure answered at once can put it back before Playwright looks; the failure is also held a moment)
  await page.route('**/ci/v1/me/expo-invites*', async (r) => { await new Promise((ok) => setTimeout(ok, 300)); await r.abort(); });
  await box.click();
  await expect(box).toBeChecked();
  await page.unroute('**/ci/v1/me/expo-invites*');
  // a save that works
  await box.uncheck();
  await expect(page.locator('#toast')).toContainText('may invite you');
  await expect(box).not.toBeChecked();
  expect((await api(page, 'GET', 'me')).body.user.expoInvites).toBe(true);
  // and the other way
  await box.check();
  await expect(page.locator('#toast')).toContainText('won’t invite');
  expect((await api(page, 'GET', 'me')).body.user.expoInvites).toBe(false);
  const again = await api(page, 'POST', 'me/expo-invites', { out: false });
  expect(again).toMatchObject({ status: 200, body: { out: false } });
  // restored: a signed-in POST with no nonce is refused (the student's own cookies: WordPress treats a REST request with
  // no nonce as signed out), and changes nothing
  expect((await page.request.post(REST + 'me/expo-invites', { data: { out: true } })).status()).toBe(401);
  expect((await api(page, 'GET', 'me')).body.user.expoInvites).toBe(true); // still on, as { out: false } just put it
});

test('the account opt-out is saved once however often it is sent', async ({ browser }) => {
  const page = await as(browser, 'student2');
  expect((await api(page, 'GET', 'me')).body.user.expoInvites).toBe(false);
  const r = await api(page, 'POST', 'me/expo-invites', { out: true }); // doing it twice changes nothing more
  expect(r.body).toEqual({ out: true });
  expect((await api(page, 'POST', 'me/expo-invites', { out: true })).body).toEqual({ out: true });
  expect((await api(page, 'GET', 'me')).body.user.expoInvites).toBe(false);
});

test('on My Expo, the opt-out link shows the masked email; Stop and Undo work, and the address loses the signature', async ({ browser, request }) => {
  const { u, sig } = optoutParts((await invites(request)).find((m) => m.to === 'student@illinois.edu'));
  const out = async () => (await (await request.get(REST + 'expo/optout?u=' + u + '&sig=' + sig)).json()).out;
  expect(await out()).toBe(false); // as the account test left it
  // the test page keeps Table registration for the early-window tests below
  LINK = (await (await request.post(E2E + 'expo-page?features=register,my,panel,optout')).json()).link;
  const url = LINK + (LINK.includes('?') ? '&' : '?') + 'optout=' + u + '&sig=' + sig;
  const page = await (await browser.newContext()).newPage();
  const errs = watchErrors(page);
  await page.goto(url);
  const box = page.locator('[data-ci-sec="expo.optout"]');
  await expect(box.locator('.expo-line')).toHaveText('Stop inviting s•••@illinois.edu to future Illinois Design Expos?');
  await expect.poll(() => [...new URL(page.url()).searchParams.keys()]).toEqual([]);
  // My Expo and Panel invitations draw nothing on an opt-out link
  await expect(page.locator('.expo-my-box')).toBeHidden();
  await expect(page.locator('.expo-pn-box')).toBeHidden();
  await box.getByRole('button', { name: 'Stop inviting me' }).click();
  await expect(box.locator('[role=status]')).toHaveText('Done. You won’t get Return Invitations.');
  expect(await out()).toBe(true);
  // the link again: already out, with Undo
  await page.goto(url);
  await expect(box.locator('[role=status]')).toHaveText('Done. You won’t get Return Invitations.');
  await box.getByRole('button', { name: 'Undo' }).click();
  await expect(box.getByRole('button', { name: 'Stop inviting me' })).toBeVisible();
  await expect(box.locator('[role=status]')).toHaveText('We’ll invite you to future Expos again.');
  expect(await out()).toBe(false);
  // a changed signature: one line
  await page.goto(LINK + (LINK.includes('?') ? '&' : '?') + 'optout=' + u + '&sig=' + sig.replace(/.$/, (c) => (c === '0' ? '1' : '0')));
  await expect(box.locator('.err')).toHaveText('This link doesn’t work. Open the whole link from your email, or change this in your account.');
  await expect(box.getByRole('button')).toHaveCount(0);
  // without a link the feature draws nothing
  await page.goto(LINK);
  await expect(page.locator('.expo-oo-box')).toBeHidden();
  expect(errs).toEqual([]);
  await page.context().close();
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
