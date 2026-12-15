// Accounts: a student's personal email counts only once the link sent to it is used.
const { test, expect } = require('@playwright/test');
const { login, clearMail, waitForMail, linkIn, runCron, watchErrors } = require('../helpers');

// a new address each run: saving the address that's already confirmed sends nothing
const PERSONAL = 'ada.personal.' + Date.now() + '@example.com';

test('a student confirms their personal email', async ({ page, request }) => {
  await clearMail(request);
  const errs = watchErrors(page);
  await login(page, 'student');
  await page.goto('/account/#profile');
  const field = page.locator('#f-personal_email');
  await expect(field).toBeVisible();
  await field.fill(PERSONAL);
  // wait for the save itself: an address left unconfirmed by an earlier run already shows "Not confirmed yet" on load
  const [saved] = await Promise.all([
    page.waitForResponse((r) => r.url().includes('/me/profile') && r.request().method() === 'POST'),
    page.getByRole('button', { name: 'Save profile' }).click(),
  ]);
  expect(saved.ok()).toBeTruthy();
  await expect(page.locator('#ff-personal_email .hint')).toContainText('Not confirmed yet');

  await runCron(request, 'cic_acct_mailq'); // confirmations go out through the mail queue
  const m = await waitForMail(request, (x) => x.to.includes(PERSONAL));
  const link = linkIn(m, /cic_pemail=/);
  await page.goto(link);
  await expect(page.getByText('Confirm your personal email?')).toBeVisible();
  await page.locator('form button').click();
  await page.waitForURL(/m=pemail-ok/);
  await page.goto('/account/#profile');
  await expect(page.locator('#ff-personal_email .hint')).not.toContainText('Not confirmed yet');
  expect(errs).toEqual([]);
});

test('a used confirmation link doesn’t work twice', async ({ page, request }) => {
  const m = await waitForMail(request, (x) => x.to.includes(PERSONAL));
  const r = await request.get(linkIn(m, /cic_pemail=/));
  expect(r.status()).toBe(403);
});
