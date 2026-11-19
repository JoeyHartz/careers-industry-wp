// Illinois Design Expo, phase 1: the four features on a page built from blocks (Expo date and countdown, Sponsorship
// packages, Table registration, Exhibitors). Each changes with the viewer: signed out sees the details and a sign-in
// button, a partner registers through the form, a student sees neither form nor Register buttons. Serial: the partner's
// registration is checked after it's made.
const { test, expect } = require('@playwright/test');
const { login, watchErrors } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
let PK = {};
let LINK = '';
// A 10x10 PNG (as in 24-expo-registrations).
const PNG_B64 = 'iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAIAAAACUFjqAAAAEklEQVR4nGNQaDiABzGMSmNDAAgTiYE58p90AAAAAElFTkSuQmCC';

async function api(page, method, path, body) {
  const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const r = await page.request.fetch(REST + path, { method, headers: { 'X-WP-Nonce': nonce }, data: body });
  return { status: r.status(), body: await r.json().catch(() => null) };
}

test.beforeAll(async ({ request, browser }) => {
  await request.delete('/wp-json/ci-e2e/v1/limits');
  const r = await request.post('/wp-json/ci-e2e/v1/expo-seed');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();
  LINK = (await (await request.post('/wp-json/ci-e2e/v1/expo-page')).json()).link;
  // Acme Labs registers and staff confirm it, with a table label: it's an Exhibitor
  const page = await (await browser.newContext()).newPage();
  await login(page, 'employer2');
  const reg = await api(page, 'POST', 'expo/registration', { package_id: PK.table, looking: 'Industrial design interns', disciplines: ['id'], website: 'https://acme-labs.example', reps: [{ name: 'Emma Ployer', email: 'employer2@acme-e2e.example' }] });
  expect(reg.status).toBe(201);
  expect((await request.post('/wp-json/ci-e2e/v1/expo-act?rid=' + reg.body.reg.id + '&action=confirm')).ok()).toBeTruthy();
  expect((await request.post('/wp-json/ci-e2e/v1/expo-table?rid=' + reg.body.reg.id + '&tbl=A7')).ok()).toBeTruthy();
  await page.context().close();
});

test.afterAll(async ({ request }) => {
  await request.delete('/wp-json/ci-e2e/v1/expo-page');
});

test('signed out: the date, the packages with a sign-in button, the Exhibitors, and no form or people', async ({ browser, baseURL, request }) => {
  const ctx = await browser.newContext({ baseURL });
  const v = await ctx.newPage();
  const errs = watchErrors(v);
  await v.goto(LINK);
  const when = v.locator('[data-ci-sec="expo.when"]');
  await expect(when.locator('time[datetime]')).toBeVisible();
  expect(await when.locator('time').getAttribute('datetime')).toMatch(/^\d{4}-\d\d-\d\dT/);
  await expect(when).toContainText('Krannert Center');
  await expect(when.locator('.cd [data-u="d"]')).not.toHaveText('0');
  const pk = v.locator('[data-ci-sec="expo.packages"]');
  await expect(pk.locator('.expo-pkg')).toHaveCount(2);
  await expect(pk).toContainText('$500');
  await expect(pk.locator('.expo-pkg:has(.eyebrow:text-is("Table"))').locator('a.expo-signin')).toHaveText(/Sign in to register/);
  expect(await pk.locator('a.expo-signin').first().getAttribute('href')).toContain('to=');
  await expect(pk.locator('[data-action="expo-pick"]')).toHaveCount(0);
  const ex = v.locator('[data-ci-sec="expo.exhibitors"]');
  await expect(ex).toContainText('Acme Labs');
  await expect(ex).toContainText('Industrial design interns');
  await expect(ex.locator('.expo-tbl')).toHaveCount(0);
  await expect(v.locator('.expo-reg')).toBeVisible();
  await expect(v.locator('.expo-reg a.expo-signin')).toBeVisible();
  await expect(v.locator('.expo-reg form')).toHaveCount(0);
  // the page's HTML carries no Representative and no table label
  const html = await (await request.get(LINK)).text();
  for (const s of ['Emma Ployer', 'employer2@acme-e2e.example', '"tbl"', '"reps"']) expect(html).not.toContain(s);
  expect(errs).toEqual([]);
  await ctx.close();
});

test('a partner registers a table through the form and sees it pending', async ({ page }) => {
  const errs = watchErrors(page);
  await login(page, 'employer4');
  await page.goto(LINK);
  const box = page.locator('.expo-reg');
  await expect(box.locator('form')).toBeVisible();
  // the Representative is the signed-in person to start with
  expect(await box.locator('[name="rep-email"]').first().inputValue()).toBe('employer4@beta-e2e.example');
  // the packages' Register button picks that package in the form
  await page.locator('.expo-pkg:has(.eyebrow:text-is("Table"))').locator('[data-action="expo-pick"]').click();
  await expect(box.locator('input[name="package_id"][value="' + PK.table + '"]')).toBeChecked();
  // sending without "looking for" shows the field's error from the server, and the logo isn't stored
  const thumb = async () => (await (await page.request.get('/wp-json/ci-e2e/v1/expo-thumb?org=Beta%20Co&att=0')).json()).thumb;
  const before = await thumb();
  const logo = { name: 'beta.png', mimeType: 'image/png', buffer: Buffer.from(PNG_B64, 'base64') };
  await box.locator('#expo-logo').setInputFiles(logo);
  await box.locator('[type=submit]').click();
  await expect(box.locator('#expo-f-looking .err')).not.toBeEmpty();
  expect(await thumb()).toBe(before);
  // the chosen logo survives the form being drawn again, and can be taken off
  await expect(box.locator('.expo-logo-chosen')).toContainText('Logo chosen: beta.png');
  await box.locator('[data-action="expo-rep-add"]').click();
  await expect(box.locator('.expo-logo-chosen')).toContainText('beta.png');
  await box.locator('[data-action="expo-logo-clear"]').click();
  await expect(box.locator('.expo-logo-chosen')).toHaveCount(0);
  await box.locator('#expo-logo').setInputFiles(logo);
  await expect(box.locator('.expo-logo-chosen')).toContainText('beta.png');
  await box.locator('#expo-looking').fill('Graphic design interns for the summer');
  await expect(box.locator('.expo-count')).toHaveText('37/400');
  await box.locator('input[name="disciplines"][value="gd"]').check();
  await box.locator('[type=submit]').click();
  await expect(box.locator('.expo-sum .expo-chip').first()).toHaveText('Pending');
  expect(await thumb()).not.toBe(before); // stored once the registration was saved
  await expect(box.locator('.expo-sum')).toContainText('Table');
  await expect(box.locator('.expo-sum')).toContainText('Graphic design interns for the summer');
  // the packages offer no Register button once the organization has registered
  await expect(page.locator('[data-action="expo-pick"]')).toHaveCount(0);
  // a reload shows the same registration, from the API
  await page.reload();
  await expect(box.locator('.expo-sum .expo-chip').first()).toHaveText('Pending');
  // not confirmed yet, so not an Exhibitor, and no table labels for it
  await expect(page.locator('[data-ci-sec="expo.exhibitors"]')).not.toContainText('Beta Co');
  await expect(page.locator('.expo-tbl')).toHaveCount(0);
  expect(errs).toEqual([]);
});

test('a partner withdraws a pending registration on the page and registers again', async ({ page }) => {
  const errs = watchErrors(page);
  await login(page, 'employer4');
  await page.goto(LINK);
  const box = page.locator('.expo-reg');
  await expect(box.locator('.expo-sum .expo-chip').first()).toHaveText('Pending');
  page.once('dialog', (d) => d.accept());
  await box.locator('[data-action="expo-withdraw"]').click();
  await expect(box.locator('.expo-sum .expo-chip').first()).toHaveText('Withdrawn');
  await expect(box.locator('[data-action="expo-withdraw"], [data-action="expo-edit"]')).toHaveCount(0);
  await box.locator('[data-action="expo-again"]').click();
  await expect(box.locator('#expo-looking')).toHaveValue('Graphic design interns for the summer');
  await expect(box.locator('[type=submit]')).toHaveText(/Register our table/);
  await box.locator('[type=submit]').click();
  await expect(box.locator('.expo-sum .expo-chip').first()).toHaveText('Pending');
  await expect(box.locator('.expo-saved')).toContainText('we got your registration');
  await expect(box.locator('[data-action="expo-withdraw"]')).toHaveCount(1);
  expect(errs).toEqual([]);
});

test('a confirmed Exhibitor sees the table labels', async ({ page }) => {
  const errs = watchErrors(page);
  await login(page, 'employer3'); // Acme Labs, confirmed
  await page.goto(LINK);
  await expect(page.locator('.expo-sum .expo-chip').first()).toHaveText('Confirmed');
  await expect(page.locator('.expo-sum')).toContainText('A7');
  await expect(page.locator('[data-ci-sec="expo.exhibitors"] .expo-tbl')).toHaveText('Table A7');
  expect(errs).toEqual([]);
});

test('a confirmed registration whose package is no longer offered still saves, keeping its package', async ({ page, request }) => {
  const active = (on) => request.post('/wp-json/ci-e2e/v1/expo-pkg-active?id=' + PK.table + '&on=' + (on ? 1 : 0));
  expect((await active(false)).ok()).toBeTruthy();
  try {
    const errs = watchErrors(page);
    await login(page, 'employer3');
    await page.goto(LINK);
    const box = page.locator('.expo-reg');
    await box.locator('[data-action="expo-edit"]').click();
    const held = box.locator('input[name="package_id"][value="' + PK.table + '"]');
    await expect(held).toBeChecked();
    await expect(held).toBeDisabled();
    await expect(box.locator('.expo-pkg-locked')).toContainText('To change your package, contact us.');
    await box.locator('#expo-looking').fill('Industrial design interns, and a co-op');
    await box.locator('[type=submit]').click();
    await expect(box.locator('.expo-saved')).toHaveText('Saved.');
    await expect(box.locator('.expo-sum')).toContainText('Industrial design interns, and a co-op');
    expect((await api(page, 'GET', 'expo/me')).body.reg).toMatchObject({ status: 'confirmed', package_id: PK.table });
    expect(errs).toEqual([]);
  } finally {
    expect((await active(true)).ok()).toBeTruthy();
  }
});

test('a student sees no registration panel and no Register buttons', async ({ page }) => {
  const errs = watchErrors(page);
  await login(page, 'student');
  await page.goto(LINK);
  await expect(page.locator('[data-ci-sec="expo.packages"] .expo-pkg')).toHaveCount(2);
  await expect(page.locator('[data-ci-sec="expo.exhibitors"]')).toContainText('Acme Labs');
  await expect(page.locator('.expo-reg')).toHaveCount(0);
  await expect(page.locator('[data-action="expo-pick"], a.expo-signin')).toHaveCount(0);
  await expect(page.locator('.expo-tbl')).toHaveCount(0);
  expect(errs).toEqual([]);
});

test('waiting for approval: an alum without employer status sees no panel, a partner is told to wait', async ({ browser, request }) => {
  const pend = async (login, on) => (await request.post('/wp-json/ci-e2e/v1/pending-account?login=' + login + '&on=' + (on ? 1 : 0))).json();
  try {
    expect(await pend('alum2', true)).toEqual({ kind: 'pending', status: 'pending' });
    expect(await pend('employer5', true)).toEqual({ kind: 'pending', status: 'pending' });

    // the alum: /expo/me says not_partner (not "waiting for approval"), so the feature and its heading hide
    const alum = await (await browser.newContext()).newPage();
    const errs = watchErrors(alum);
    await login(alum, 'alum2');
    await alum.goto(LINK);
    await expect(alum.locator('[data-ci-sec="expo.packages"] .expo-pkg')).toHaveCount(2);
    expect((await api(alum, 'GET', 'expo/me')).body.can).toBe('not_partner');
    await expect(alum.locator('.expo-reg')).toHaveCount(0);
    await expect(alum.locator('[data-action="expo-pick"], a.expo-signin')).toHaveCount(0);
    expect(errs).toEqual([]);
    await alum.context().close();

    // the partner (Gamma Studio, asked for an employer account): told the account is waiting, offered no form or button
    const partner = await (await browser.newContext()).newPage();
    await login(partner, 'employer5');
    await partner.goto(LINK);
    expect((await api(partner, 'GET', 'expo/me')).body.can).toBe('inactive');
    await expect(partner.locator('.expo-reg')).toContainText('waiting for approval');
    await expect(partner.locator('.expo-reg form')).toHaveCount(0);
    await expect(partner.locator('[data-action="expo-pick"]')).toHaveCount(0);
    await partner.context().close();
  } finally {
    await pend('alum2', false);
    await pend('employer5', false);
  }
});

test('once the Expo is over, partners change nothing, the page lists no Exhibitors, and staff see it read-only', async ({ browser, request }) => {
  const end = (on) => request.post('/wp-json/ci-e2e/v1/expo-end?id=' + PK.id + '&on=' + (on ? 1 : 0));
  expect((await end(true)).ok()).toBeTruthy();
  try {
    // Beta Co's registration is pending: shown, but with no Edit or Withdraw
    const page = await (await browser.newContext()).newPage();
    const errs = watchErrors(page);
    await login(page, 'employer4');
    await page.goto(LINK);
    const box = page.locator('.expo-reg');
    await expect(box.locator('.expo-sum .expo-chip').first()).toHaveText('Pending');
    await expect(box.locator('[data-action="expo-edit"], [data-action="expo-withdraw"], [data-action="expo-again"]')).toHaveCount(0);
    await expect(page.locator('.expo-ex')).toHaveCount(0);
    await expect(page.locator('.expo-pkg')).toHaveCount(0);
    expect((await api(page, 'GET', 'expo/me')).body.reg).toMatchObject({ status: 'pending', can_edit: false, can_withdraw: false });
    const p = await api(page, 'PATCH', 'expo/registration', { looking: 'Too late' });
    expect(p.status).toBe(409);
    expect(p.body.code).toBe('cic_expo_locked');
    const w = await api(page, 'POST', 'expo/registration/withdraw');
    expect(w.status).toBe(409);
    expect(w.body.code).toBe('cic_expo_over');
    expect((await (await request.get(REST + 'expo')).json()).exhibitors).toEqual([]);
    expect(errs).toEqual([]);
    await page.context().close();

    // Gamma Studio never registered: nothing to register for, and a registration is refused
    const other = await (await browser.newContext()).newPage();
    await login(other, 'employer5');
    const me = other.waitForResponse((r) => r.url().includes('/expo/me'));
    await other.goto(LINK);
    await me;
    await expect(other.locator('.expo-reg')).toHaveCount(0);
    const c = await api(other, 'POST', 'expo/registration', { package_id: PK.table, looking: 'Late', reps: [{ name: 'G', email: 'employer5@gamma-e2e.example' }] });
    expect(c.status).toBe(409);
    expect(c.body.code).toBe('cic_expo_closed');
    await other.context().close();

    // staff: the Expo is read-only, with no status changes offered
    const admin = await (await browser.newContext()).newPage();
    await login(admin, 'admin');
    await admin.goto('/wp-admin/admin.php?page=cic-events&tab=expo&expo=' + PK.id);
    await expect(admin.locator('#expo-over')).toBeVisible();
    await expect(admin.locator('#expo-regs')).toContainText('Beta Co');
    await expect(admin.locator('#expo-regs form.cic-expo-act:has(input[name=act])')).toHaveCount(0);
    await admin.context().close();
  } finally {
    expect((await end(false)).ok()).toBeTruthy();
  }
  const page = await (await browser.newContext()).newPage();
  await login(page, 'employer4');
  expect((await api(page, 'GET', 'expo/me')).body.reg).toMatchObject({ can_edit: true, can_withdraw: true });
  await page.context().close();
});
