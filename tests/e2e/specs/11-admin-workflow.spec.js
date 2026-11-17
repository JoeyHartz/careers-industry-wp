// Admin workflow: inquiries have a status, columns and a details box.
const { test, expect } = require('@playwright/test');
const { login } = require('../helpers');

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
