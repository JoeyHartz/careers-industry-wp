// Profile photos: every Approved account can add one photo, shown on its own account page and header button, and to nobody else.
const fs = require('fs');
const path = require('path');
const { test, expect } = require('@playwright/test');
const { login, restNonce, watchErrors } = require('../helpers');

const LOGO = path.join(__dirname, '..', 'fixtures', 'logo.png');

// Upload through the profile tab's Upload photo button, and wait for the account to be drawn again.
async function upload(page) {
  await page.goto('/account/#profile');
  await expect(page.getByRole('heading', { name: 'Your photo' })).toBeVisible();
  const [saved] = await Promise.all([
    page.waitForResponse((r) => r.url().includes('/me/photo') && r.request().method() === 'POST'),
    page.locator('#up-photo').setInputFiles(LOGO),
  ]);
  expect(saved.ok()).toBeTruthy();
  await expect(page.getByRole('button', { name: 'Remove' })).toBeVisible();
}

async function remove(page) {
  page.once('dialog', (d) => d.accept());
  await page.getByRole('button', { name: 'Remove' }).click();
  await expect(page.locator('label[for=up-photo]')).toHaveText('Upload photo');
}

test('a student adds a photo, sees it on their account, and removes it', async ({ page, browser }) => {
  const errs = watchErrors(page);
  await login(page, 'student3');
  await upload(page);

  // the initials become the photo at the top of the account page and on the header's account button: at once, on the
  // profile tab, and after a reload on any other tab, when the theme draws the button
  const hero = page.locator('.ac-hero .who img.ac-av');
  const btn = page.locator('.acct-btn img.ac-av');
  await expect(hero).toBeVisible();
  await expect(btn).toBeVisible();
  await page.goto('/account/');
  await expect(hero).toBeVisible();
  await expect(btn).toBeVisible();
  const src = await hero.getAttribute('src');
  expect(await btn.getAttribute('src')).toBe(src);
  await expect(btn).toHaveAttribute('alt', ''); // the button's label already names them
  await page.goto('/jobs/');
  await expect(btn).toBeVisible();

  // the photo is served to its owner, cropped square and re-saved as a JPEG
  const own = await page.request.get(src);
  expect(own.status()).toBe(200);
  expect(own.headers()['content-type']).toBe('image/jpeg');
  expect(own.headers()['cache-control']).toContain('no-store');

  // and to nobody else: not another student, not someone signed out
  const other = await browser.newPage();
  await login(other, 'student2');
  expect((await other.request.get(src)).status()).toBe(404);
  await other.context().clearCookies();
  expect((await other.request.get(src)).status()).toBe(404);
  await other.close();

  await page.goto('/account/#profile');
  await remove(page);
  await expect(page.locator('.ac-hero .who img')).toHaveCount(0);
  await expect(page.locator('.ac-hero .who .ac-av')).toBeVisible();
  await expect(page.locator('.acct-btn img')).toHaveCount(0);
  await expect(page.locator('.acct-btn span.ac-av')).toHaveText('SS');
  expect((await page.request.get(src)).status()).toBe(404);
  expect(errs).toEqual([]);
});

test('faculty and partners can add a photo too', async ({ page }) => {
  for (const who of ['faculty2', 'employer3']) {
    await login(page, who);
    await upload(page);
    await expect(page.locator('.ac-hero .who img.ac-av')).toBeVisible();
    await remove(page);
  }
});

test('an account waiting for approval can’t add a photo', async ({ page, request }) => {
  const pend = async (on) => (await request.post('/wp-json/ci-e2e/v1/pending-account?login=employer5&on=' + (on ? 1 : 0))).json();
  expect((await pend(true)).status).toBe('pending');
  try {
    await login(page, 'employer5');
    const r = await page.request.post('/wp-json/ci/v1/me/photo', {
      headers: { 'X-WP-Nonce': await restNonce(page) },
      multipart: { file: { name: 'logo.png', mimeType: 'image/png', buffer: fs.readFileSync(LOGO) } },
    });
    expect(r.status()).toBe(400);
    expect((await r.json()).message).toBe('You can add a photo once Industry Relations approves your account.');
  } finally {
    expect((await pend(false)).status).toBe('approved');
  }
});
