// The public forms through the real REST API: inquiries, and advising requests confirmed from the adviser's email.
const { test, expect } = require('@playwright/test');
const { clearMail, waitForMail, linkIn, watchErrors } = require('../helpers');

test('an inquiry reaches Industry Relations', async ({ page, request }) => {
  await clearMail(request);
  const errs = watchErrors(page);
  await page.goto('/contact/?interest=Recruiting');
  await page.fill('#in-name', 'Pat Partner');
  await page.fill('#in-email', 'pat@company.example');
  await page.fill('#in-msg', 'We have two summer roles.');
  await page.click('#inq [type=submit]');
  await expect(page.locator('#view .done h2')).toContainText('Pat');
  const m = await waitForMail(request, (x) => /Inquiry: Recruiting from Pat Partner/.test(x.subject));
  expect(m.message).toContain('We have two summer roles.');
  expect(errs).toEqual([]);
});

test('Community’s “Start a conversation” opens the Contact form with “Other” chosen', async ({ page }) => {
  const errs = watchErrors(page);
  await page.goto('/community/');
  const btn = page.locator('#view .phead .phead-btns button.btn.hot[data-action=inquire]');
  await expect(btn).toHaveCount(1);
  await expect(btn).toHaveAttribute('data-interest', 'Other');
  await expect(btn).toContainText('Start a conversation');
  await btn.click();
  await expect(page).toHaveURL(/\/contact\/\?interest=Other$/);
  await expect(page.locator('#inq [data-action=interest][data-v="Other"]')).toHaveAttribute('aria-pressed', 'true');
  await expect(page.locator('#inq [data-action=interest][aria-pressed=true]')).toHaveCount(1);
  expect(errs).toEqual([]);
});

test('an advising request is held, then confirmed from the adviser’s email', async ({ page, request }) => {
  await clearMail(request);
  const email = 'ada.e2e.' + Date.now() + '@illinois.edu'; // one open request per email, so each run uses its own
  await page.goto('/advising/');
  // the open times load after the page; pick the first one once it's there
  const slot = page.locator('.slot[data-action=slot]:not([disabled])').first();
  await slot.waitFor();
  await slot.click();
  await expect(slot).toHaveAttribute('aria-pressed', 'true');
  await page.fill('#bk-name', 'Ada Student');
  await page.fill('#bk-email', email);
  await page.locator('[data-action=bk-topic]').first().click();
  await page.click('#confirm');
  await expect(page.locator('#view .done h2')).toBeVisible();

  const forAdviser = await waitForMail(request, (x) => /confirm/i.test(x.message) && /cic_adv=confirm/.test(x.message));
  const link = linkIn(forAdviser, /cic_adv=confirm/);
  // opening the link only asks; the button confirms (so mail scanners can't)
  await page.goto(link);
  await expect(page.getByText('Confirm this request?')).toBeVisible();
  await page.locator('form button').click();
  await expect(page.locator('h1')).toContainText('Confirmed');
  await waitForMail(request, (x) => x.to.includes(email) && /Confirmed/.test(x.subject));

  // the time is no longer offered to the next student
  await page.goto(link);
  await expect(page.locator('body')).toContainText(/Already confirmed|already confirmed/);
});

test('a forged advising link is refused', async ({ request }) => {
  const r = await request.get('/?cic_adv=confirm&r=1&s=forged');
  expect(r.status()).toBe(403);
});
