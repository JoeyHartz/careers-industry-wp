// Who can see and change what.
const { test, expect } = require('@playwright/test');
const { login } = require('../helpers');

test('Editors can’t read inquiries or partner organizations; Administrators can', async ({ page }) => {
  await login(page, 'editor');
  for (const pt of ['ci_inquiry', 'ci_org']) {
    await page.goto('/wp-admin/edit.php?post_type=' + pt);
    await expect(page.locator('body'), pt).toContainText(/not allowed/i);
  }
  await page.context().clearCookies();
  await login(page, 'admin');
  await page.goto('/wp-admin/edit.php?post_type=ci_inquiry');
  await expect(page.locator('body')).not.toContainText(/not allowed/i);
  await expect(page.locator('h1')).toContainText('Inquiries');
});

test('a Contributor can’t store a javascript: link through the API', async ({ page }) => {
  await login(page, 'contributor');
  await page.goto('/wp-admin/');
  const res = await page.evaluate(async () => {
    const nonce = await (await fetch('/wp-admin/admin-ajax.php?action=rest-nonce', { credentials: 'same-origin' })).text();
    const r = await fetch('/wp-json/wp/v2/ci_employer', {
      method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
      body: JSON.stringify({ title: 'Evil Co', status: 'draft', meta: { ci_website: 'javascript:alert(document.domain)' } }),
    });
    return { status: r.status, body: await r.json() };
  });
  expect(res.status, JSON.stringify(res.body)).toBe(201);
  // what was stored, as an Administrator sees it in the edit screen
  await page.context().clearCookies();
  await login(page, 'admin');
  await page.goto('/wp-admin/post.php?post=' + res.body.id + '&action=edit');
  const stored = await page.locator('[name="cic[website]"]').inputValue();
  expect(stored).not.toMatch(/javascript/i);
});

test('people who can’t post raw HTML can’t store a page snapshot', async ({ page }) => {
  await login(page, 'contributor');
  await page.goto('/wp-admin/');
  const status = await page.evaluate(async () => {
    const nonce = await (await fetch('/wp-admin/admin-ajax.php?action=rest-nonce', { credentials: 'same-origin' })).text();
    const pages = await (await fetch('/wp-json/wp/v2/pages?slug=contact&_fields=id')).json();
    const r = await fetch('/wp-json/ci/v1/snapshot', {
      method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
      body: JSON.stringify({ id: pages[0].id, html: '<script>alert(1)</script>' }),
    });
    return r.status;
  });
  expect(status).toBe(403);
});
