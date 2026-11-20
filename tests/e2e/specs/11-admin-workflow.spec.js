// Admin workflow: inquiries have a status, columns and a details box.
const { test, expect } = require('@playwright/test');
const { login, clearMail, waitForMail, linkIn, runCron } = require('../helpers');

test.beforeEach(async ({ request }) => { await request.delete('/wp-json/ci-e2e/v1/limits'); });

test('inquiries show who wrote and about what, and can be marked replied', async ({ page, request }) => {
  const name = 'Iris Inquiry ' + Date.now();
  const r = await request.post('/wp-json/ci/v1/inquiry', { data: { name, email: 'iris@acme-e2e.example', org: 'Acme Labs', msg: 'We’d like to sponsor a studio.', interest: 'Other' } });
  expect(r.status()).toBe(201);
  await login(page, 'admin');
  await page.goto('/wp-admin/edit.php?post_type=ci_inquiry');
  const row = page.locator('#the-list tr', { hasText: name });
  await expect(row.locator('.column-ci_from')).toContainText('Acme Labs');
  await expect(row.locator('.column-ci_status')).toHaveText('New');
  await expect(page.locator('#adminmenu a[href="edit.php?post_type=ci_inquiry"] .awaiting-mod')).toBeVisible();
  // mark it replied from the row
  await row.hover();
  await row.locator('a', { hasText: 'Mark replied' }).click();
  await expect(page.locator('#the-list tr', { hasText: name }).locator('.column-ci_status')).toHaveText('Replied');
  // the New filter no longer lists it; Replied does
  await page.locator('.subsubsub a', { hasText: 'New' }).click();
  await expect(page.locator('#the-list tr', { hasText: name })).toHaveCount(0);
  await page.locator('.subsubsub a', { hasText: 'Replied' }).click();
  await expect(page.locator('#the-list tr', { hasText: name })).toHaveCount(1);
  // one inquiry: details instead of raw text, with a reply button
  await page.locator('#the-list tr', { hasText: name }).locator('a.row-title').click();
  await expect(page.locator('#cic-inq')).toContainText('We’d like to sponsor a studio.');
  await expect(page.locator('#cic-inq a.button', { hasText: 'Reply by email' })).toHaveAttribute('href', /^mailto:iris@acme-e2e\.example/);
  await expect(page.locator('#wp-content-wrap')).toHaveCount(0);
});

test('an action in wp-admin reports once, and refreshing the page doesn’t repeat it', async ({ page, request }) => {
  const adv = await (await request.get('/wp-json/ci/v1/advising')).json();
  const slot = adv.days.flatMap((d) => d.slots).filter((s) => s.open)[7];
  const name = 'Rae Refresh ' + Date.now();
  expect((await request.post('/wp-json/ci/v1/advising/request', { data: { ts: slot.ts, name, email: 'rae.' + Date.now() + '@illinois.edu', topic: 'Resume', format: 'in-person' } })).status()).toBe(201);
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-advising');
  const row = page.locator('tr', { hasText: name });
  await row.locator('button[name=cic_adv_act][value=confirm]').click();
  await expect(page.locator('.notice-success', { hasText: 'Request confirmed' })).toBeVisible();
  // the page we landed on was loaded with GET: a reload shows no notice and sends nothing again
  await clearMailFor(request);
  await page.reload();
  await expect(page.locator('.notice-success', { hasText: 'Request confirmed' })).toHaveCount(0);
  expect((await (await request.get('/wp-json/ci-e2e/v1/mail')).json()).length).toBe(0);
});
async function clearMailFor(request) { await request.delete('/wp-json/ci-e2e/v1/mail'); }

test('weekly advising hours are set with time pickers and saved in the same format', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-settings&tab=advising');
  const day = (n) => page.locator('input[name="cic_adv[hours][' + n + ']"]').locator('xpath=..');
  // Monday's saved hours show as two ranges
  await expect(day(1).locator('.cic-hr')).toHaveCount(2);
  await expect(day(1).locator('.cic-hr .a').first()).toHaveValue('09:00');
  // Saturday: closed, then one range added
  await expect(day(6).locator('.cic-hr')).toHaveCount(0);
  await day(6).locator('button', { hasText: 'Add a range' }).click();
  await day(6).locator('.cic-hr .a').fill('10:00');
  await day(6).locator('.cic-hr .b').fill('11:30');
  await page.locator('form:has(input[name="cic_adv[hours][6]"]) [type=submit]').first().click();
  await expect(page.locator('.notice-success').first()).toBeVisible();
  await expect(page.locator('input[name="cic_adv[hours][6]"]')).toHaveValue('10:00-11:30');
  // and closed again
  await day(6).locator('.cic-hr button', { hasText: 'Remove' }).click();
  await page.locator('form:has(input[name="cic_adv[hours][6]"]) [type=submit]').first().click();
  await expect(page.locator('input[name="cic_adv[hours][6]"]')).toHaveValue('');
});

/** A partner who signed up, confirmed their email and set up two-step verification: waiting for review. */
async function readyPartner(request, first, org) {
  const pass = 'Partner-e2e-Pass1!', email = first.toLowerCase() + '.' + Date.now() + '@' + org.toLowerCase() + '-e2e.example';
  expect((await request.post('/wp-json/ci/v1/auth/join', { data: { role: 'employer', first, last: 'Bulk', email, title: 'Lead', org, password: pass, agree: true } })).status()).toBe(201);
  await request.get(linkIn(await waitForMail(request, (x) => x.to.includes(email) && /cic_verify=/.test(x.message)), /cic_verify=/));
  await request.post('/wp-json/ci/v1/auth/signin', { data: { email, password: pass } });
  await request.post('/wp-json/ci/v1/auth/setup', { data: { method: 'email' } });
  const m = await waitForMail(request, (x) => x.to.includes(email) && /\b\d{6}\b/.test(x.subject) && !/cic_verify=/.test(x.message));
  expect((await request.post('/wp-json/ci/v1/auth/setup/confirm', { data: { code: m.subject.match(/\b(\d{6})\b/)[1] } })).status()).toBe(200);
  await request.post('/wp-json/ci/v1/auth/signout').catch(() => {});
  return email;
}

test('several partners are approved at once, each with the choices on their row', async ({ page, browser, baseURL }) => {
  await clearMail(page.request);
  const emails = [];
  for (const [first, org] of [['Bea', 'Bulkco'], ['Cy', 'Batchworks']]) {
    const ctx = await browser.newContext({ baseURL });
    emails.push(await readyPartner(ctx.request, first, org));
    await ctx.close();
  }
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-accounts');
  for (const e of emails) await page.locator('tr', { hasText: e }).locator('.cic-pick-ext').check();
  page.once('dialog', (d) => d.accept());
  await page.locator('#cic-bulk-ext button[value=approve]').click();
  await expect(page.locator('.notice-success')).toContainText('2 accounts approved');
  for (const e of emails) {
    const m = await waitForMail(page.request, (x) => x.to.includes(e) && /approved/i.test(x.subject));
    expect(m.message).toContain('employer partner');
  }
});

test('advising requests can be filtered and searched', async ({ page, request }) => {
  const adv = await (await request.get('/wp-json/ci/v1/advising')).json();
  const slot = adv.days.flatMap((d) => d.slots).filter((s) => s.open)[9];
  const name = 'Sol Search ' + Date.now();
  expect((await request.post('/wp-json/ci/v1/advising/request', { data: { ts: slot.ts, name, email: 'sol.' + Date.now() + '@illinois.edu', topic: 'Resume', format: 'in-person' } })).status()).toBe(201);
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-advising');
  await page.locator('.cic-filters a', { hasText: 'Waiting for you' }).click();
  await expect(page.locator('tr', { hasText: name })).toHaveCount(1);
  await page.fill('#cic-ls', 'Sol Search');
  await page.locator('.cic-list-search button').click();
  await expect(page.locator('tr', { hasText: name })).toHaveCount(1);
  expect(await page.locator('table.widefat tbody tr').count()).toBeLessThanOrEqual(2);
  await page.fill('#cic-ls', 'nobody-matches-this');
  await page.locator('.cic-list-search button').click();
  await expect(page.locator('text=No requests match.')).toBeVisible();
});

test('the upcoming events list can be narrowed without losing anything on save', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-events&tab=calendar');
  const all = await page.locator('.cic-ev-row').count();
  expect(all).toBeGreaterThan(2);
  await page.fill('#cic-ev-q', 'career fair');
  await expect(page.locator('.cic-ev-row:not([hidden])')).toHaveCount(1);
  await page.fill('#cic-ev-q', '');
  await page.check('#cic-ev-c');
  expect(await page.locator('.cic-ev-row:not([hidden])').count()).toBeLessThan(all);
  // hidden rows are still in the form
  expect(await page.locator('.cic-ev-row[hidden] select').count()).toBeGreaterThan(0);
});

test('Expertise Areas are edited in Settings, and the page reports once', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-settings&tab=review-areas');
  const box = page.locator('#rev-areas');
  const before = await box.inputValue();
  expect(before).toContain('Packaging');
  try {
    await box.fill(before + '\nLettering\n  Lettering  \n<b>Bold</b>');
    await page.getByRole('button', { name: 'Save areas' }).click();
    await expect(page.locator('.notice-success')).toContainText('Saved');
    // the same name twice is kept once, and markup is plain text
    const now = (await page.locator('#rev-areas').inputValue()).split('\n');
    expect(now.filter((x) => x === 'Lettering')).toHaveLength(1);
    expect(now).toContain('Bold');
    expect(now.join('\n')).not.toContain('<b>');
    // a refresh doesn't repeat the message
    await page.reload();
    await expect(page.locator('.notice-success')).toHaveCount(0);
  } finally {
    await page.goto('/wp-admin/admin.php?page=cic-settings&tab=review-areas');
    await page.locator('#rev-areas').fill(before);
    await page.getByRole('button', { name: 'Save areas' }).click();
    await expect(page.locator('.notice-success')).toContainText('Saved');
  }
});

test('the dashboard shows Review Events that need a look', async ({ page, request }) => {
  // make the test Review Events and run the hourly tasks (the site's WP-Cron is off in tests)
  await request.post('/wp-json/ci-e2e/v1/rev-seed');
  await runCron(request, 'cic_rev_hourly');
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-collections');
  const card = page.locator('.cic-card', { hasText: 'Portfolio reviews' });
  await expect(card).toBeVisible();
  await expect(card).toHaveAttribute('href', /page=cic-events&tab=reviews/);
});
