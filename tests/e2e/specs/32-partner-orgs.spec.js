// Partner Organizations on the public pages: what staff set on the edit screen (details, Partnership level, Listed,
// In the Strip, ticks) and the Ways engaged line. Serial; every test sets its own organization state first.
const { test, expect } = require('@playwright/test');
const path = require('path');
const fs = require('fs');
const { login, clearMail, waitForMail } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const ORGS = ['Acme Labs', 'Beta Co', 'Gamma Studio'];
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

/* ---------- the public pages read Partner Organizations ---------- */

/** Staff set an organization's public state on its edit screen: { level, listed, strip, ticks }. */
async function staffSet(browser, id, o) {
  const admin = await signedIn(browser, 'admin');
  await admin.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await admin.selectOption('[name="cic_org_level"]', o.level || '');
  await (o.listed ? admin.check('[name="cic_org_listed"]') : admin.uncheck('[name="cic_org_listed"]'));
  await (o.strip ? admin.check('[name="cic_org_strip"]') : admin.uncheck('[name="cic_org_strip"]'));
  for (const t of ['studio', 'trip']) await (((o.ticks || []).includes(t)) ? admin.check(`[name="cic_org_ticks[]"][value="${t}"]`) : admin.uncheck(`[name="cic_org_ticks[]"][value="${t}"]`));
  await Promise.all([admin.waitForNavigation(), admin.click('#publish, #save-post')]);
  await admin.context().close();
}
const cardNames = (page) => page.locator('.pt-card b').allInnerTexts().then((a) => a.map((s) => s.replace(/\s*↗\s*$/, '').trim()));

test('only Listed organizations show, strongest level first', async ({ browser, request, page }) => {
  const gamma = await reset(request, 'Gamma Studio');
  const beta = await reset(request, 'Beta Co');
  const acme = await reset(request, 'Acme Labs');
  await staffSet(browser, gamma, { level: 'Program Partner', listed: true, ticks: ['trip'] });
  await staffSet(browser, beta, { listed: true });
  await staffSet(browser, acme, { strip: true });
  await page.goto('/employers/');
  await expect(page.locator('.pt-card').first()).toBeVisible();
  const names = await cardNames(page);
  expect(names.filter((n) => ['Gamma Studio', 'Beta Co', 'Acme Labs'].includes(n))).toEqual(['Gamma Studio', 'Beta Co']);
  const card = page.locator('.pt-card', { hasText: 'Gamma Studio' });
  await expect(card).toContainText('Program Partner');
  await expect(card.locator('.pt-ways')).toContainText('Field trip');
});

test('the strip lists In the Strip organizations, Listed or not', async ({ browser, request, page }) => {
  const acme = await reset(request, 'Acme Labs');
  await staffSet(browser, acme, { strip: true });
  await page.goto('/');
  await expect(page.locator('.marquee').first()).toHaveAttribute('aria-label', /Acme Labs/);
  await page.goto('/employers/');
  expect(await cardNames(page)).not.toContain('Acme Labs');
});

test('the Employers page never draws a javascript: link', async ({ browser, request, page }) => {
  const beta = await reset(request, 'Beta Co');
  await staffSet(browser, beta, { listed: true });
  const admin = await signedIn(browser, 'admin');
  await admin.goto(`/wp-admin/post.php?post=${beta}&action=edit`);
  await admin.fill('[name="cic_pub[site]"]', 'javascript:alert(1)');
  await Promise.all([admin.waitForNavigation(), admin.click('#publish, #save-post')]);
  await page.goto('/employers/');
  await expect(page.locator('.pt-card', { hasText: 'Beta Co' })).toBeVisible();
  expect(await page.content()).not.toContain('javascript:');
});

test('an alum who is a Member shows the organization’s name, and can’t change it', async ({ browser, request }) => {
  const acme = await reset(request, 'Acme Labs');
  const alum = await signedIn(browser, 'alum2');
  const pr = await api(alum, 'POST', 'me/profile', { program: 'id', year: '2020', title: 'Designer', company: 'Own Co' });
  expect(pr.status, JSON.stringify(pr.body)).toBe(200);
  const nonce = (await (await alum.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const ph = await alum.request.post(REST + 'me/photo', { headers: { 'X-WP-Nonce': nonce }, multipart: { file: { name: 'a.png', mimeType: 'image/png', buffer: LOGO } } });
  expect(ph.ok(), await ph.text()).toBeTruthy();
  const pub = await api(alum, 'POST', 'me/public', { on: true, title: true });
  expect(pub.status, JSON.stringify(pub.body)).toBe(200);
  try {
    await request.post(R + 'expo-alum-employer', { params: { login: 'alum2', status: 'approved', to: 'employer2' } });
    const pg = await (await browser.newContext()).newPage();
    await pg.goto('/alumni/');
    await expect(pg.locator('.pt-card', { hasText: 'Designer' })).toContainText('Acme Labs');
    await alum.goto('/account/#profile');
    await alum.reload();
    const f = alum.locator('#f-pf-company');
    await expect(f).toHaveAttribute('readonly', '');
    await expect(alum.locator('#ff-pf-company')).toContainText('Set by your organization');
    expect((await api(alum, 'POST', 'me/profile', { company: 'Other' })).status).toBe(200);
    await pg.goto('/alumni/');
    await expect(pg.locator('.pt-card', { hasText: 'Designer' })).toContainText('Acme Labs');
    await expect(pg.locator('.pt-card', { hasText: 'Designer' })).not.toContainText('Other');
  } finally {
    await request.post(R + 'expo-alum-employer', { params: { login: 'alum2', status: 'off' } });
    await api(alum, 'POST', 'me/public', { on: false });
    await alum.request.post(REST + 'me/photo', { headers: { 'X-WP-Nonce': nonce }, data: { remove: 1 } });
    await reset(request, 'Acme Labs');
  }
});

test('confirming a registration for an org that isn’t Listed suggests listing it', async ({ browser, request }) => {
  const beta = await reset(request, 'Beta Co');
  const seed = await request.post(R + 'expo-seed');
  expect(seed.ok()).toBeTruthy();
  const PK = await seed.json();
  const emp = await signedIn(browser, 'employer4');
  const reg = await api(emp, 'POST', 'expo/registration', { package_id: PK.table, looking: 'UX interns', reps: [{ name: 'Em Ployer', email: 'employer4@beta-e2e.example' }] });
  expect(reg.status, JSON.stringify(reg.body)).toBe(201);
  const admin = await signedIn(browser, 'admin');
  await admin.goto('/wp-admin/admin.php?page=cic-events&tab=expo&expo=' + PK.id);
  const row = admin.locator('#expo-regs tbody tr', { hasText: 'Beta Co' });
  await Promise.all([admin.waitForNavigation(), row.getByRole('button', { name: /^Confirm/ }).click()]);
  const n = admin.locator('.notice-success');
  await expect(n).toContainText('Confirmed Beta Co.');
  await expect(n).toContainText(/isn['’]t Listed/);
  await expect(n.locator(`a[href*="post=${beta}"]`)).toHaveText('List it');
});

test('a draft organization that is Listed and In the Strip does not go public', async ({ browser, request, page }) => {
  const beta = await reset(request, 'Beta Co');
  await staffSet(browser, beta, { listed: true, strip: true });
  try {
    expect((await request.post(R + 'org-status', { params: { name: 'Beta Co', status: 'draft' } })).ok()).toBeTruthy();
    await page.goto('/employers/');
    await expect(page.locator('main')).toBeVisible();
    expect(await cardNames(page)).not.toContain('Beta Co');
    await page.goto('/');
    expect(await page.evaluate(() => (window.CI && window.CI.site ? window.CI.site.strip : null) || [])).not.toContain('Beta Co');
    expect((await page.locator('.marquee').evaluateAll((els) => els.map((e) => e.getAttribute('aria-label')).join('|')))).not.toContain('Beta Co');
  } finally {
    await request.post(R + 'org-status', { params: { name: 'Beta Co', status: 'publish' } });
    await reset(request, 'Beta Co');
  }
});
