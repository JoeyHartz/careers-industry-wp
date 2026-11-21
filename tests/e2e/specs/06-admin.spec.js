// Every Careers & Industry admin screen opens without errors (PHP notices are caught by the debug-log check at the end).
const { test, expect } = require('@playwright/test');
const { login, ourPhpErrors } = require('../helpers');

const SCREENS = [
  'admin.php?page=cic-collections',
  'admin.php?page=cic-accounts',
  'admin.php?page=cic-advising',
  'admin.php?page=cic-events',
  'admin.php?page=cic-events&tab=events&view=all',
  'admin.php?page=cic-events&tab=events&view=past',
  'admin.php?page=cic-events&tab=events&view=drafts&type=workshops',
  'edit.php?post_type=ci_event&post_status=trash',
  'admin.php?page=cic-events&tab=reviews',
  'admin.php?page=cic-reports',
  'admin.php?page=cic-settings&tab=review-areas',
  'admin.php?page=cic-settings&tab=review-survey',
  'admin.php?page=cic-settings',
  'admin.php?page=cic-content',
  'themes.php?page=ci-snapshots',
  'edit.php?post_type=ci_inquiry',
  'admin.php?page=cic-accounts&tab=orgs&move=1',
  'edit.php?post_type=page',
  'index.php',
];

test('every admin screen opens', async ({ page, request }) => {
  await login(page, 'admin');
  for (const s of SCREENS) {
    const r = await page.goto('/wp-admin/' + s);
    expect(r.status(), s).toBe(200);
    await expect(page.locator('body'), s).not.toContainText(/critical error|Fatal error|not allowed to access/i);
    await expect(page.locator('#wpbody-content'), s).toBeVisible();
  }
  expect(await ourPhpErrors(request)).toEqual([]);
});

test('the admin screens’ tabs open too', async ({ page }) => {
  await login(page, 'admin');
  for (const s of ['admin.php?page=cic-settings', 'admin.php?page=cic-accounts', 'admin.php?page=cic-events', 'admin.php?page=cic-reports']) {
    await page.goto('/wp-admin/' + s);
    const tabs = await page.locator('.nav-tab-wrapper a.nav-tab').evaluateAll((as) => as.map((a) => a.href));
    for (const href of tabs) {
      const r = await page.goto(href);
      expect(r.status(), href).toBe(200);
      await expect(page.locator('body'), href).not.toContainText(/critical error|Fatal error/i);
    }
  }
});

test('the Portfolio reviews tabs are listed, with no PHP errors', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-events');
  await expect(page.locator('.nav-tab-wrapper a.nav-tab', { hasText: 'Portfolio reviews' })).toBeVisible();
  await page.goto('/wp-admin/admin.php?page=cic-settings');
  await expect(page.locator('.nav-tab-wrapper a.nav-tab', { hasText: 'Expertise Areas' })).toBeVisible();
  await expect(page.locator('.nav-tab-wrapper a.nav-tab', { hasText: 'Session Survey' })).toBeVisible();
  await page.goto('/wp-admin/admin.php?page=cic-events&tab=reviews');
  await expect(page.locator('#rev-events')).toBeVisible();
  expect(await ourPhpErrors(request)).toEqual([]);
});
