// Relationships: the switch on Settings › Relationships and the Manage relationships permission on Settings › Permissions.
// Being an Administrator isn't enough to have it; someone has to tick it. With the switch off the Permissions section
// isn't shown. Serial; the helper route rel-reset puts the switch and the permission back.
const { test, expect } = require('@playwright/test');
const { login } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const SETTINGS = '/wp-admin/admin.php?page=cic-settings&tab=relationships';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=perms';
const ACTIVITY = '/wp-admin/admin.php?page=cic-reports&tab=activity';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'rel-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'rel-reset');
});

test('the switch and the permission', async ({ page, request }) => {
  await login(page, 'admin');

  // the switch starts on
  await page.goto(SETTINGS);
  const sw = page.getByLabel('Turn on relationships');
  await expect(sw).toBeChecked();
  await expect(page.locator('body')).toContainText('Only people given Manage relationships in Permissions see it.');

  // Manage relationships: the admin is listed, unticked
  await page.goto(PERMS);
  await expect(page.getByRole('heading', { name: 'Manage relationships' })).toBeVisible();
  const box = page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]');
  await expect(box).not.toBeChecked();
  expect((await (await request.get(R + 'rel-state')).json()).managers).toEqual([]);

  // tick and save
  await box.check();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
  const state = await (await request.get(R + 'rel-state')).json();
  expect(state.on).toBe(true);
  expect(state.managers).toContain('admin');
  await page.goto(ACTIVITY);
  await expect(page.locator('body')).toContainText('Manage relationships changed');

  // switch off: the section goes
  await page.goto(SETTINGS);
  await sw.uncheck();
  await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Save' }).click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
  expect((await (await request.get(R + 'rel-state')).json()).on).toBe(false);
  await page.goto(PERMS);
  await expect(page.getByRole('heading', { name: 'Manage relationships' })).toHaveCount(0);
  await page.goto(ACTIVITY);
  await expect(page.locator('body')).toContainText('Relationships module switched');
});
