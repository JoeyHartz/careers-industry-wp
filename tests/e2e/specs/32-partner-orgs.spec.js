// Partner Organizations on the public pages: what staff set on the edit screen (details, Partnership level, Listed,
// In the Strip, ticks) and the Ways engaged line. Serial; every test sets its own organization state first.
const { test, expect } = require('@playwright/test');
const { login } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const ORGS = ['Beta Co'];
const R = '/wp-json/ci-e2e/v1/';

async function reset(request, name) {
  const r = await request.post(R + 'org-reset', { params: { name } });
  expect(r.ok()).toBeTruthy();
  return (await r.json()).id;
}
async function activity(request, name, what, days) {
  const r = await request.post(R + 'org-activity', { params: { name, what, days_ago: days } });
  expect(r.ok(), await r.text()).toBeTruthy();
}

test.afterAll(async ({ request }) => {
  for (const n of ORGS) await reset(request, n);
});

test("staff set Beta Co's details, level, Listed and In the Strip, and they stay after saving", async ({ page, request }) => {
  const id = await reset(request, 'Beta Co');
  await login(page, 'admin');
  await page.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await page.fill('[name="cic_pub[site]"]', 'https://beta.example.com');
  await page.fill('[name="cic_pub[loc]"]', 'Champaign, IL');
  await page.fill('[name="cic_pub[summary]"]', 'We make things.');
  const ind = page.locator('input[name="cic_pub[industries][]"][type=checkbox]').first();
  const hasInd = (await ind.count()) > 0;
  if (hasInd) await ind.check();
  await page.locator('input[name="cic_pub[majors][]"][type=checkbox]').first().check();
  await page.selectOption('[name="cic_org_level"]', 'Studio Partner');
  await page.check('[name="cic_org_listed"]');
  await page.check('[name="cic_org_strip"]');
  await page.check('[name="cic_org_ticks[]"][value="trip"]');
  await Promise.all([page.waitForNavigation(), page.click('#publish, #save-post')]);
  await page.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await expect(page.locator('[name="cic_pub[site]"]')).toHaveValue('https://beta.example.com');
  await expect(page.locator('[name="cic_pub[loc]"]')).toHaveValue('Champaign, IL');
  await expect(page.locator('[name="cic_pub[summary]"]')).toHaveValue('We make things.');
  if (hasInd) await expect(page.locator('input[name="cic_pub[industries][]"][type=checkbox]').first()).toBeChecked();
  await expect(page.locator('input[name="cic_pub[majors][]"][type=checkbox]').first()).toBeChecked();
  await expect(page.locator('[name="cic_org_level"]')).toHaveValue('Studio Partner');
  await expect(page.locator('[name="cic_org_listed"]')).toBeChecked();
  await expect(page.locator('[name="cic_org_strip"]')).toBeChecked();
  await expect(page.locator('[name="cic_org_ticks[]"][value="trip"]')).toBeChecked();
  await expect(page.locator('[name="cic_org_ticks[]"][value="studio"]')).not.toBeChecked();
  await page.goto('/wp-admin/admin.php?page=cic-accounts&tab=orgs');
  const row = page.locator('tr', { hasText: 'Beta Co' });
  await expect(row).toContainText('Listed');
  await expect(row).toContainText('✓');
});

test('a javascript: website from staff is not saved', async ({ page, request }) => {
  const id = await reset(request, 'Beta Co');
  await login(page, 'admin');
  await page.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await page.fill('[name="cic_pub[site]"]', 'javascript:alert(1)');
  await Promise.all([page.waitForNavigation(), page.click('#publish, #save-post')]);
  await page.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await expect(page.locator('[name="cic_pub[site]"]')).toHaveValue('');
});

test('Ways engaged counts the last two academic years', async ({ page, request }) => {
  const id = await reset(request, 'Beta Co');
  await activity(request, 'Beta Co', 'job', 30);
  await activity(request, 'Beta Co', 'expo', 30);
  await activity(request, 'Beta Co', 'reviewer', 900);
  await login(page, 'admin');
  await page.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await page.check('[name="cic_org_ticks[]"][value="studio"]');
  await Promise.all([page.waitForNavigation(), page.click('#publish, #save-post')]);
  await page.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  const ways = page.locator('#cic-org-ways');
  await expect(ways).toHaveText('Hiring, Illinois Design Expo, Sponsored studio');
  await expect(ways).not.toContainText('Portfolio reviews');
});
