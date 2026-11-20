// Partner Organizations on the public pages: what staff set on the edit screen (details, Partnership level, Listed,
// In the Strip, ticks) and the Ways engaged line. Serial; every test sets its own organization state first.
const { test, expect } = require('@playwright/test');
const path = require('path');
const fs = require('fs');
const { login, clearMail, waitForMail } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const ORGS = ['Beta Co', 'Gamma Studio'];
const R = '/wp-json/ci-e2e/v1/';
const REST = '/wp-json/ci/v1/';

/** A signed-in person in a browser context of their own. */
async function signedIn(browser, who) {
  const page = await (await browser.newContext()).newPage();
  await login(page, who);
  return page;
}
/** Call a ci/v1 route as the page's signed-in person, with the REST nonce. Returns { status, body }. */
async function api(page, method, p, body) {
  const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const r = await page.request.fetch(REST + p, { method, headers: { 'X-WP-Nonce': nonce }, data: body });
  return { status: r.status(), body: await r.json().catch(() => null) };
}
async function postLogo(page, name, type, buffer) {
  const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const r = await page.request.post(REST + 'me/org/logo', { headers: { 'X-WP-Nonce': nonce }, multipart: { logo: { name, mimeType: type, buffer } } });
  return { status: r.status(), body: await r.json().catch(() => null) };
}
/** The Organization tab, freshly loaded (signing in lands on /account/, where a #org visit would not reload). */
async function openOrg(page) {
  await page.goto('/account/#org');
  await page.reload();
}
const LOGO = fs.readFileSync(path.join(__dirname, '..', 'fixtures', 'logo.png'));
/** Staff tick Listed on the organization's edit screen. */
async function staffList(browser, id) {
  const admin = await signedIn(browser, 'admin');
  await admin.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await admin.check('[name="cic_org_listed"]');
  await Promise.all([admin.waitForNavigation(), admin.click('#publish, #save-post')]);
  return admin;
}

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

test('a Member edits their organization’s details and logo, and they show at once', async ({ browser, request }) => {
  const id = await reset(request, 'Beta Co');
  const page = await signedIn(browser, 'employer4');
  const r = await api(page, 'POST', 'me/org', { site: 'https://beta.example.com', loc: 'Urbana, IL', summary: 'Product studio.', majors: ['id'] });
  expect(r.status).toBe(200);
  const up = await postLogo(page, 'logo.png', 'image/png', LOGO);
  expect(up.status).toBe(200);
  expect(up.body.org.details.logo).toContain('/wp-content/uploads/');
  await openOrg(page);
  await expect(page.locator('#f-org-loc')).toHaveValue('Urbana, IL');
  await expect(page.locator('.ax-logo img')).toBeVisible();
  const me = await api(page, 'GET', 'me');
  expect(me.body.org.details).toMatchObject({ site: 'https://beta.example.com', loc: 'Urbana, IL', summary: 'Product studio.', majors: ['id'] });
  expect(me.body.org.canEdit).toBe(true);
  const admin = await signedIn(browser, 'admin');
  await admin.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await expect(admin.locator('[name="cic_pub[loc]"]')).toHaveValue('Urbana, IL');
  await expect(admin.locator('[name="cic_pub[summary]"]')).toHaveValue('Product studio.');
  await expect(admin.locator('#postimagediv img')).toBeVisible();
  // and the Member can take the logo off again
  const rm = await api(page, 'POST', 'me/org/logo', { remove: 1 });
  expect(rm.status).toBe(200);
  expect(rm.body.org.details.logo).toBe('');
});

test('a Member edits the details in the account form', async ({ browser, request }) => {
  await reset(request, 'Beta Co');
  const page = await signedIn(browser, 'employer4');
  await openOrg(page);
  await page.fill('#f-org-loc', 'Chicago, IL');
  await page.fill('#f-org-summary', 'We design.');
  await page.click('#ax-org button[type=submit]');
  await expect(page.locator('#toast')).toContainText('Saved');
  await page.reload();
  await expect(page.locator('#f-org-loc')).toHaveValue('Chicago, IL');
});

test('level, Listed and In the Strip sent by a Member are ignored', async ({ browser, request }) => {
  const id = await reset(request, 'Beta Co');
  const page = await signedIn(browser, 'employer4');
  const r = await api(page, 'POST', 'me/org', { loc: 'Peoria, IL', level: 'Program Partner', listed: true, strip: true, ticks: ['studio'], type: 'community' });
  expect(r.status).toBe(200);
  expect(r.body.org.details).toMatchObject({ loc: 'Peoria, IL', listed: false });
  expect(Object.keys(r.body.org.details)).not.toEqual(expect.arrayContaining(['level']));
  expect(r.body.org.type).toBe('employer');
  const admin = await signedIn(browser, 'admin');
  await admin.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await expect(admin.locator('[name="cic_pub[loc]"]')).toHaveValue('Peoria, IL');
  await expect(admin.locator('[name="cic_org_level"]')).toHaveValue('');
  await expect(admin.locator('[name="cic_org_listed"]')).not.toBeChecked();
  await expect(admin.locator('[name="cic_org_strip"]')).not.toBeChecked();
  await expect(admin.locator('[name="cic_org_ticks[]"][value="studio"]')).not.toBeChecked();
  await expect(admin.locator('[name="cic_type"]')).toHaveValue('employer');
});

test('a removed Member gets 403', async ({ browser, request }) => {
  const gamma = await reset(request, 'Gamma Studio');
  try {
    expect((await request.post(R + 'expo-unlink?login=employer5')).ok()).toBeTruthy();
    const gone = await signedIn(browser, 'employer5');
    const r = await api(gone, 'POST', 'me/org', { loc: 'Nowhere' });
    expect(r.status).toBe(403);
    expect(r.body.code).toBe('cic_org_forbidden');
    expect((await api(gone, 'POST', 'me/org/listing', { ask: 'list' })).status).toBe(403);
    expect((await postLogo(gone, 'logo.png', 'image/png', LOGO)).status).toBe(403);
  } finally {
    expect((await request.post(R + 'expo-relink?login=employer5&org=' + gamma)).ok()).toBeTruthy();
  }
});

test('a .txt logo is refused and the old logo stays', async ({ browser, request }) => {
  await reset(request, 'Beta Co');
  const page = await signedIn(browser, 'employer4');
  const ok = await postLogo(page, 'logo.png', 'image/png', LOGO);
  expect(ok.status).toBe(200);
  const bad = await postLogo(page, 'logo.txt', 'text/plain', Buffer.from('not an image'));
  expect(bad.status).toBe(400);
  const me = await api(page, 'GET', 'me');
  expect(me.body.org.details.logo).toBe(ok.body.org.details.logo);
});

test('asking to be listed waits in the Review queue; approving lists it and emails the Member', async ({ browser, request }) => {
  const id = await reset(request, 'Beta Co');
  await clearMail(request);
  const page = await signedIn(browser, 'employer4');
  const a = await api(page, 'POST', 'me/org/listing', { ask: 'list' });
  expect(a.status).toBe(200);
  expect(a.body.org.details.request).toBeTruthy();
  expect((await api(page, 'POST', 'me/org/listing', { ask: 'list' })).status).toBe(409);
  const staffMail = await waitForMail(request, (m) => /Beta Co/.test(m.subject) && /list/i.test(m.subject));
  expect(staffMail.to).not.toContain('employer4');
  const admin = await signedIn(browser, 'admin');
  await admin.goto('/wp-admin/admin.php?page=cic-accounts');
  const row = admin.locator('tr', { hasText: 'Beta Co', has: admin.locator('button[value=list_approve]') });
  await expect(admin.locator('h2', { hasText: 'Asking to be listed' })).toBeVisible();
  const dash = await api(admin, 'GET', 'me/admin');
  expect(dash.body.queue).toEqual(expect.arrayContaining([expect.objectContaining({ type: 'Listing', name: 'Beta Co', detail: 'Bea Four' })]));
  await clearMail(request);
  await Promise.all([admin.waitForNavigation(), row.locator('button[value=list_approve]').click()]);
  await admin.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await expect(admin.locator('[name="cic_org_listed"]')).toBeChecked();
  await expect(admin.locator('#cic-org-request')).toHaveCount(0);
  const m = await waitForMail(request, (x) => x.to.includes('employer4') && /listed/i.test(x.subject));
  expect(m.message).toContain('Beta Co');
});

test('declining a listing request clears it and emails the Member the note', async ({ browser, request }) => {
  await reset(request, 'Beta Co');
  const page = await signedIn(browser, 'employer4');
  expect((await api(page, 'POST', 'me/org/listing', { ask: 'list' })).status).toBe(200);
  await clearMail(request);
  const admin = await signedIn(browser, 'admin');
  await admin.goto('/wp-admin/admin.php?page=cic-accounts');
  const row = admin.locator('tr', { hasText: 'Beta Co', has: admin.locator('button[value=list_decline]') });
  await row.locator('input[name=note]').fill('Not yet, sorry.');
  await Promise.all([admin.waitForNavigation(), row.locator('button[value=list_decline]').click()]);
  const m = await waitForMail(request, (x) => x.to.includes('employer4'));
  expect(m.message).toContain('Not yet, sorry.');
  const me = await api(page, 'GET', 'me');
  expect(me.body.org.details).toMatchObject({ listed: false, request: null });
  // they can ask again
  expect((await api(page, 'POST', 'me/org/listing', { ask: 'list' })).status).toBe(200);
});

test('ticking Listed on the edit screen while a request waits approves it and emails the Member', async ({ browser, request }) => {
  const id = await reset(request, 'Beta Co');
  const page = await signedIn(browser, 'employer4');
  expect((await api(page, 'POST', 'me/org/listing', { ask: 'list' })).status).toBe(200);
  await clearMail(request);
  await staffList(browser, id);
  await waitForMail(request, (x) => x.to.includes('employer4') && /listed/i.test(x.subject));
  const me = await api(page, 'GET', 'me');
  expect(me.body.org.details).toMatchObject({ listed: true, request: null });
});

test('asking to be removed unlists at once and tells staff', async ({ browser, request }) => {
  const id = await reset(request, 'Beta Co');
  const page = await signedIn(browser, 'employer4');
  expect((await api(page, 'POST', 'me/org/listing', { ask: 'remove' })).status).toBe(409); // not Listed yet
  await staffList(browser, id);
  await clearMail(request);
  await openOrg(page);
  await expect(page.locator('.ax-listing')).toContainText('Listed on the Employers page');
  page.once('dialog', (d) => d.accept());
  await page.click('[data-ax="org-unlist"]');
  await expect(page.locator('.ax-listing')).toContainText('Not listed');
  const m = await waitForMail(request, (x) => /Beta Co/.test(x.subject + x.message) && !x.to.includes('employer4'));
  expect(m.to).toContain('admin@example.com'); // cic_notify_to('accounts') on the e2e site
  expect(m.message).toContain('Beta Co');
  const me = await api(page, 'GET', 'me');
  expect(me.body.org.details.listed).toBe(false);
});
