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

// The Relationship on Organizations: the helper routes write the meta the way the site does, so the hooks run. The rules
// run with the module off too (the test above leaves it off).
const relOrg = async (request, data) => (await (await request.post(R + 'rel-org', { data })).json()).id;
const relOf = async (request, id) => (await request.get(R + 'rel-org?id=' + id)).json();

test('Partner follows the Partnership level', async ({ page, request }) => {
  // a new Organization is Engaged; a level makes it Partner, and removing it makes it Engaged again
  const a = await relOrg(request, { name: 'E2E Rel Level' });
  expect(await relOf(request, a)).toEqual({ stored: 'engaged', relationship: 'engaged', level: '' });
  await request.post(R + 'rel-level', { data: { id: a, level: 'Supporter' } });
  expect(await relOf(request, a)).toEqual({ stored: 'partner', relationship: 'partner', level: 'Supporter' });
  await request.post(R + 'rel-level', { data: { id: a, level: '' } });
  expect(await relOf(request, a)).toEqual({ stored: 'engaged', relationship: 'engaged', level: '' });

  // a stored Dormant with a level becomes Partner
  const b = await relOrg(request, { name: 'E2E Rel Dormant Level', relationship: 'dormant', level: 'Program Partner' });
  expect(await relOf(request, b)).toEqual({ stored: 'partner', relationship: 'partner', level: 'Program Partner' });

  // the change is logged; without Manage relationships (the module is off) the log shows the row, not its detail
  await login(page, 'admin');
  await page.goto(ACTIVITY + '&act=org_relationship');
  await expect(page.locator('body')).toContainText('Relationship changed');
  await expect(page.locator('body')).not.toContainText('→ partner');
});

test('a Member joining a Prospect makes it Engaged', async ({ request }) => {
  const p = await relOrg(request, { name: 'E2E Rel Prospect', relationship: 'prospect' });
  expect((await relOf(request, p)).relationship).toBe('prospect');
  expect((await request.post(R + 'rel-link', { data: { id: p } })).ok()).toBeTruthy();
  expect(await relOf(request, p)).toEqual({ stored: 'engaged', relationship: 'engaged', level: '' });

  // a Dormant one stays Dormant
  const d = await relOrg(request, { name: 'E2E Rel Dormant', relationship: 'dormant' });
  expect((await request.post(R + 'rel-link', { data: { id: d } })).ok()).toBeTruthy();
  expect((await relOf(request, d)).relationship).toBe('dormant');
});

test('the upgrade gives every Organization a Relationship once', async ({ request }) => {
  const lvl = await relOrg(request, { name: 'E2E Rel Up Level', level: 'Studio Partner' });
  const none = await relOrg(request, { name: 'E2E Rel Up None' });
  const bin = await relOrg(request, { name: 'E2E Rel Up Trash', status: 'trash' });

  const first = await (await request.post(R + 'rel-upgrade', { data: { ids: [lvl, none, bin] } })).json();
  expect(first.v).toBe(1);
  expect((await relOf(request, lvl)).stored).toBe('partner');
  expect((await relOf(request, none)).stored).toBe('engaged');
  expect((await relOf(request, bin)).stored).toBe('engaged');

  // with the version stored it doesn't run again: one taken away stays empty, and nothing more is logged
  const again = await (await request.post(R + 'rel-upgrade', { data: { ids: [none], again: true } })).json();
  expect(again.v).toBe(1);
  expect(again.logged).toBe(first.logged);
  expect((await relOf(request, none)).stored).toBe('');
  expect((await relOf(request, lvl)).stored).toBe('partner');
});
