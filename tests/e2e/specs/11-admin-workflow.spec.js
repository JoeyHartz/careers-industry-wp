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
