// Who books and sends what: students book career advising; signed in, students and faculty can't send or see inquiries or book meetings, and faculty can't book advising either; employer partners,
// community partners and alumni send inquiries and book meetings (the advising booker, on the inquiry page), not advising.
const { test, expect } = require('@playwright/test');
const { login, clearMail, waitForMail, linkIn, watchErrors, restNonce } = require('../helpers');

/** A signed-in browser's REST nonce (what the site's own scripts send). */
async function nonceFor(page) {
  await page.goto('/');
  return await restNonce(page);
}
const post = (page, nonce, path, data) => page.request.post('/wp-json/ci/v1/' + path, { headers: { 'X-WP-Nonce': nonce }, data });
async function openSlots(request, type) {
  const d = await (await request.get('/wp-json/ci/v1/advising' + (type ? '?type=' + type : ''))).json();
  const slots = d.days.flatMap((x) => x.slots);
  // the refusals here come before any check of the time (advising.php, the advising/request route): when none is open
  // (late in the week, say), a time a week ahead stands in
  return { d, slots, ts: slots.length ? slots[0].ts : Math.floor(Date.now() / 3600000) * 3600 + 7 * 86400 };
}

test('a student gets no inquiry form and can’t book a meeting', async ({ page }) => {
  const errs = watchErrors(page);
  await login(page, 'student');
  await page.goto('/contact/');
  await expect(page.getByText('Inquiries are for partners and alumni')).toBeVisible();
  await expect(page.locator('#inq')).toHaveCount(0);
  await expect(page.locator('#bk-times')).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'Book a meeting' })).toHaveCount(0); // the meeting section draws nothing
  const nonce = await nonceFor(page);
  expect((await post(page, nonce, 'inquiry', { name: 'Ada Student', email: 'student@illinois.edu', interest: 'Other', msg: 'Hi' })).status()).toBe(403);
  const { ts } = await openSlots(page.request, 'meeting');
  expect((await post(page, nonce, 'advising/request', { type: 'meeting', ts, name: 'Ada Student', email: 'student@illinois.edu', topic: 'Other', format: 'in-person' })).status()).toBe(403);
  const me = await (await page.request.get('/wp-json/ci/v1/me', { headers: { 'X-WP-Nonce': nonce } })).json();
  expect(me.inquiries).toEqual([]);
  expect(me.tabs).toContainEqual(['advising', 'Advising']);
  expect(errs).toEqual([]);
});

test('faculty get neither the inquiry form, meetings nor career advising', async ({ page }) => {
  const errs = watchErrors(page);
  await login(page, 'faculty2');
  await page.goto('/advising/');
  await expect(page.getByText('Career advising is for students')).toBeVisible();
  await expect(page.locator('#bk-form')).toHaveCount(0);
  {
    const n = await nonceFor(page);
    const adv = await openSlots(page.request);
    expect((await post(page, n, 'advising/request', { ts: adv.ts, name: 'Fay Culty', email: 'faculty2@illinois.edu', topic: adv.d.topics[0], format: 'in-person' })).status()).toBe(403);
  }
  await page.goto('/contact/');
  await expect(page.getByText('Inquiries are for partners and alumni')).toBeVisible();
  await expect(page.locator('#inq')).toHaveCount(0);
  await expect(page.locator('#bk-times')).toHaveCount(0);
  const nonce = await nonceFor(page);
  expect((await post(page, nonce, 'inquiry', { name: 'Fay Culty', email: 'faculty2@illinois.edu', interest: 'Other', msg: 'Hi' })).status()).toBe(403);
  const { ts } = await openSlots(page.request, 'meeting');
  expect((await post(page, nonce, 'advising/request', { type: 'meeting', ts, name: 'Fay Culty', email: 'faculty2@illinois.edu', topic: 'Other', format: 'in-person' })).status()).toBe(403);
  const me = await (await page.request.get('/wp-json/ci/v1/me', { headers: { 'X-WP-Nonce': nonce } })).json();
  expect(me.inquiries).toEqual([]);
  expect(me.tabs.map((t) => t[0])).not.toContain('advising');
  expect(errs).toEqual([]);
});

for (const who of ['employer2', 'alum2']) {
  test(`${who === 'alum2' ? 'an alum' : 'an employer partner'} books a meeting on the inquiry page, not career advising`, async ({ page, request }) => {
    const errs = watchErrors(page);
    await login(page, who);
    // career advising points them to meetings, and the server refuses it
    await page.goto('/advising/');
    await expect(page.locator('#bk-form')).toHaveCount(0);
    await expect(page.getByRole('link', { name: /Book a meeting/ })).toBeVisible();
    const nonce = await nonceFor(page);
    const adv = await openSlots(page.request);
    expect((await post(page, nonce, 'advising/request', { ts: adv.ts, name: 'X', email: 'x' + Date.now() + '@illinois.edu', topic: adv.d.topics[0], format: 'in-person' })).status()).toBe(403);

    // the inquiry page has the inquiry form and the meeting booker
    await clearMail(request);
    await page.goto('/contact/');
    await expect(page.locator('#inq')).toBeVisible();
    await expect(page.locator('#bk-times[data-type=meeting] .slot').first()).toBeVisible();
    // its own numbered section after Write to us, not part of the inquiry form's
    const meet = page.locator('[data-sec="contact.meeting"]');
    await expect(meet.locator('h2')).toContainText('Book a meeting');
    await expect(meet.locator('#bk-times')).toHaveCount(1);
    await expect(page.locator('[data-sec="contact.form"] #bk-times')).toHaveCount(0);
    if (who === 'employer2') await expect(page.locator('#bk-org')).toHaveValue('Acme Labs');
    await page.locator('#bk-times .slot').nth(who === 'alum2' ? 3 : 1).click();
    await page.locator('[data-action=bk-topic]', { hasText: 'Sponsored studio project' }).click();
    await page.locator('#bk-form [type=submit]').click();
    await expect(page.locator('#meeting.done h2')).toContainText('sent');
    await expect(page.locator('#inq')).toBeVisible(); // the inquiry form stays

    // Industry Relations gets a meeting request and confirms it from the email
    const m = await waitForMail(request, (x) => /^Meeting request: /.test(x.subject));
    await waitForMail(request, (x) => x.subject === 'We got your meeting request');
    await page.goto(linkIn(m, /cic_adv=confirm/));
    await page.locator('button', { hasText: 'Confirm' }).click();
    await expect(page.locator('h1')).toHaveText('Confirmed');
    await waitForMail(request, (x) => /^Confirmed: meeting/.test(x.subject));

    // their account lists it as a meeting, next to their inquiries
    await page.goto('/account/#advising');
    await expect(page.locator('#ac-body')).toContainText('Your meetings');
    await expect(page.locator('#ac-body')).toContainText('Your inquiries');
    await expect(page.locator('#ac-body')).not.toContainText('Career advising');
    expect(errs).toEqual([]);
  });
}

test('signed out, meetings need an account; inquiries and advising stay open', async ({ request }) => {
  const { ts } = await openSlots(request, 'meeting');
  expect((await request.post('/wp-json/ci/v1/advising/request', { data: { type: 'meeting', ts, name: 'X', email: 'x@company.example', topic: 'Other', format: 'in-person' } })).status()).toBe(401);
  const r = await request.post('/wp-json/ci/v1/inquiry', { data: { name: 'Sig Nedout', email: 'sig@company.example', interest: 'Other', msg: 'Hello' } });
  expect(r.status()).toBe(201);
});
