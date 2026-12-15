// Organizations on the public pages: what staff set on the edit screen (details, Partnership level, Listed,
// In the Strip, ticks) and the Ways engaged line. Serial; every test sets its own organization state first.
const { test, expect } = require('@playwright/test');
const path = require('path');
const fs = require('fs');
const { login, clearMail, waitForMail, watchErrors, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const ORGS = ['Acme Labs', 'Beta Co', 'Gamma Studio'];
const R = '/wp-json/ci-e2e/v1/';
const REST = '/wp-json/ci/v1/';

/** Every browser context this file opens, closed after its last test (a context left open lives as long as the worker). */
const contexts = [];
async function newContext(browser) {
  const ctx = await browser.newContext();
  contexts.push(ctx);
  return ctx;
}
test.afterAll(async () => {
  for (const ctx of contexts.splice(0)) await ctx.close();
});
/** A signed-in person in a browser context of their own. */
async function signedIn(browser, who) {
  const page = await (await newContext(browser)).newPage();
  await login(page, who);
  return page;
}
/** Call a ci/v1 route as the page's signed-in person, with the REST nonce. Returns { status, body }. */
async function api(page, method, p, body) {
  const nonce = await restNonce(page);
  const r = await page.request.fetch(REST + p, { method, headers: { 'X-WP-Nonce': nonce }, data: body });
  return { status: r.status(), body: await r.json().catch(() => null) };
}
async function postLogo(page, name, type, buffer) {
  const nonce = await restNonce(page);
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
  expect((await request.post(R + 'legacy-clean')).ok()).toBeTruthy(); // the orgs the move made, Acme Labs' domains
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
  await expect(ind, 'an Industry to tick: the plugin seeds them on activation (seed.php)').toHaveCount(1);
  await ind.check();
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
  await expect(page.locator('input[name="cic_pub[industries][]"][type=checkbox]').first()).toBeChecked();
  await expect(page.locator('input[name="cic_pub[majors][]"][type=checkbox]').first()).toBeChecked();
  await expect(page.locator('[name="cic_org_level"]')).toHaveValue('Studio Partner');
  await expect(page.locator('[name="cic_org_listed"]')).toBeChecked();
  await expect(page.locator('[name="cic_org_strip"]')).toBeChecked();
  await expect(page.locator('[name="cic_org_ticks[]"][value="trip"]')).toBeChecked();
  await expect(page.locator('[name="cic_org_ticks[]"][value="studio"]')).not.toBeChecked();
  // the Organizations list shows how it is on the site
  await page.goto('/wp-admin/admin.php?page=cic-orgs');
  const row = page.locator('.cic-rel__row', { has: page.locator('.cic-rel__name', { hasText: /^Beta Co$/ }) });
  await expect(row.locator('.cic-rel__chip.is-site')).toHaveText(['Listed', 'In the Strip']);
});

test('a javascript: website from staff is not saved, the saved one stays, and staff are told', async ({ page, request }) => {
  const id = await reset(request, 'Beta Co');
  await login(page, 'admin');
  const save = async (site) => {
    await page.goto(`/wp-admin/post.php?post=${id}&action=edit`);
    await page.fill('[name="cic_pub[site]"]', site);
    await Promise.all([page.waitForNavigation(), page.click('#publish, #save-post')]);
  };
  await save('javascript:alert(1)'); // nothing saved before: it stays empty
  await expect(page.locator('.notice-error', { hasText: 'Website not saved' })).toBeVisible();
  await expect(page.locator('[name="cic_pub[site]"]')).toHaveValue('');
  await save('https://beta.example.com');
  await save('javascript:alert(1)');
  await expect(page.locator('.notice-error', { hasText: 'Website not saved' })).toBeVisible();
  await page.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await expect(page.locator('[name="cic_pub[site]"]')).toHaveValue('https://beta.example.com');
});

test('a website typed without https:// is saved with it, by staff and by a Member', async ({ browser, page, request }) => {
  const id = await reset(request, 'Beta Co');
  await login(page, 'admin');
  await page.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await page.fill('[name="cic_pub[site]"]', 'beta.example.com');
  await Promise.all([page.waitForNavigation(), page.click('#publish, #save-post')]);
  await expect(page.locator('[name="cic_pub[site]"]')).toHaveValue('https://beta.example.com');
  const member = await signedIn(browser, 'employer4');
  const r = await api(member, 'POST', 'me/org', { site: 'www.beta-two.example/about' });
  expect(r.status).toBe(200);
  expect(r.body.org.details.site).toBe('https://www.beta-two.example/about');
  expect((await api(member, 'POST', 'me/org', { site: 'javascript:alert(1)' })).status).toBe(400);
  expect((await api(member, 'GET', 'me')).body.org.details.site).toBe('https://www.beta-two.example/about'); // kept
  await member.context().close();
  await reset(request, 'Beta Co');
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
    const meta = async () => (await request.get(R + 'org-meta', { params: { name: 'Gamma Studio' } })).json();
    const before = await meta();
    const r = await api(gone, 'POST', 'me/org', { loc: 'Nowhere' });
    expect(r.status).toBe(403);
    expect(r.body.code).toBe('cic_org_forbidden');
    expect((await api(gone, 'POST', 'me/org/listing', { ask: 'list' })).status).toBe(403);
    expect((await postLogo(gone, 'logo.png', 'image/png', LOGO)).status).toBe(403);
    expect(await meta()).toEqual(before); // nothing changed: no new place, no request to be listed, the same logo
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

test('asking to be listed waits in Needs review; approving lists it and emails the Member', async ({ browser, request }) => {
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
  await admin.goto('/wp-admin/admin.php?page=cic-accounts&tab=pending');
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
  await admin.goto('/wp-admin/admin.php?page=cic-accounts&tab=pending');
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

/* ---------- the public pages read Organizations ---------- */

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
  // staff can't save one: the save leaves the website out
  const admin = await signedIn(browser, 'admin');
  await admin.goto(`/wp-admin/post.php?post=${beta}&action=edit`);
  await admin.fill('[name="cic_pub[site]"]', 'javascript:alert(1)');
  await Promise.all([admin.waitForNavigation(), admin.click('#publish, #save-post')]);
  expect((await (await request.get(R + 'org-meta', { params: { name: 'Beta Co' } })).json()).cic_org_site || []).toEqual([]);
  // one that is in the site data all the same (saved some other way): the theme draws the card with no link
  try {
    expect((await (await request.post(R + 'org-site', { params: { name: 'Beta Co', site: 'javascript:alert(1)' } })).json()).site).toBe('javascript:alert(1)');
    await page.goto('/employers/');
    const card = page.locator('.pt-card', { hasText: 'Beta Co' });
    await expect(card).toBeVisible();
    expect(await page.evaluate(() => ((window.CI.site || {}).employers || []).find((e) => e.name === 'Beta Co').url)).toBe('javascript:alert(1)');
    expect(await card.evaluate((el) => el.tagName)).toBe('DIV');
    expect(await page.locator('[href^="javascript:" i], [src^="javascript:" i], [action^="javascript:" i]').count()).toBe(0);
  } finally {
    await request.post(R + 'org-site', { params: { name: 'Beta Co', site: '' } });
  }
});

test('an alum who is a Member shows the organization’s name, and can’t change it', async ({ browser, request }) => {
  const acme = await reset(request, 'Acme Labs');
  const alum = await signedIn(browser, 'alum2');
  const pr = await api(alum, 'POST', 'me/profile', { program: 'id', year: '2020', title: 'Designer', company: 'Own Co' });
  expect(pr.status, JSON.stringify(pr.body)).toBe(200);
  const nonce = await restNonce(alum);
  const ph = await alum.request.post(REST + 'me/photo', { headers: { 'X-WP-Nonce': nonce }, multipart: { file: { name: 'a.png', mimeType: 'image/png', buffer: LOGO } } });
  expect(ph.ok(), await ph.text()).toBeTruthy();
  const pub = await api(alum, 'POST', 'me/public', { on: true, title: true });
  expect(pub.status, JSON.stringify(pub.body)).toBe(200);
  try {
    await request.post(R + 'expo-alum-employer', { params: { login: 'alum2', status: 'approved', to: 'employer2' } });
    const pg = await (await newContext(browser)).newPage();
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

test('a draft made outside the edit screen (as Quick Edit does) takes the card off at once', async ({ browser, request, page }) => {
  const beta = await reset(request, 'Beta Co');
  await staffSet(browser, beta, { listed: true });
  try {
    await page.goto('/employers/');
    expect(await cardNames(page)).toContain('Beta Co'); // the site data is cached now
    expect((await request.post(R + 'org-status', { params: { name: 'Beta Co', status: 'draft', quiet: 1 } })).ok()).toBeTruthy();
    await page.goto('/employers/');
    await expect(page.locator('main')).toBeVisible();
    expect(await cardNames(page)).not.toContain('Beta Co');
    expect((await request.post(R + 'org-status', { params: { name: 'Beta Co', status: 'publish', quiet: 1 } })).ok()).toBeTruthy();
    await page.goto('/employers/');
    expect(await cardNames(page)).toContain('Beta Co');
  } finally {
    await request.post(R + 'org-status', { params: { name: 'Beta Co', status: 'publish' } });
    await reset(request, 'Beta Co');
  }
});

test('an Exhibitor’s Expo logo shows on the Employers page at once', async ({ browser, request, page }) => {
  const beta = await reset(request, 'Beta Co');
  await staffSet(browser, beta, { listed: true });
  expect((await request.post(R + 'expo-seed')).ok()).toBeTruthy();
  try {
    await page.goto('/employers/');
    const card = page.locator('.pt-card', { hasText: 'Beta Co' });
    await expect(card.locator('.pt-mono')).toBeVisible(); // initials, no logo yet; the site data is cached now
    const emp = await signedIn(browser, 'employer4');
    const nonce = await restNonce(emp);
    const up = await emp.request.post(REST + 'expo/registration/logo', { headers: { 'X-WP-Nonce': nonce }, multipart: { logo: { name: 'logo.png', mimeType: 'image/png', buffer: LOGO } } });
    expect(up.status(), await up.text()).toBe(200);
    await emp.context().close();
    await page.goto('/employers/');
    await expect(card.locator('.pt-logo img')).toHaveAttribute('src', /\/wp-content\/uploads\//);
  } finally {
    await reset(request, 'Beta Co');
  }
});

/* ---------- Site data cached by the plugin before 1.47.0 ---------- */

test('site data cached before the update is rebuilt, and the home and Pathways pages draw', async ({ page, request }) => {
  try {
    const old = await request.post(R + 'site-data-old');
    expect(old.ok(), await old.text()).toBeTruthy();
    for (const path of ['/', '/pathways/', '/employers/']) {
      const errs = watchErrors(page);
      await page.goto(path);
      await expect(page.locator('#view')).not.toBeEmpty();
      await expect(page.locator('#view [data-sec]').first()).toBeAttached();
      await page.waitForTimeout(300);
      expect(errs, path).toEqual([]);
      if (path === '/') expect(await page.evaluate(() => Array.isArray(window.CI.site.strip))).toBe(true); // a fresh build, not the old cache (the strip is sent where the marquee is drawn)
    }
  } finally {
    await request.post(R + 'site-data-old', { params: { clear: 1 } });
  }
});

test('the pages draw even from site data that has no strip and no Ways engaged', async ({ page, request }) => {
  try {
    const old = await request.post(R + 'site-data-old', { params: { stamped: 1 } });
    expect(old.ok(), await old.text()).toBeTruthy();
    expect((await old.json()).employers).toBeGreaterThan(0);
    for (const path of ['/', '/pathways/', '/employers/']) {
      const errs = watchErrors(page);
      await page.goto(path);
      await expect(page.locator('#view')).not.toBeEmpty();
      await expect(page.locator('#view [data-sec]').first()).toBeAttached();
      await page.waitForTimeout(300);
      expect(errs, path).toEqual([]);
      if (path === '/') expect(await page.evaluate(() => window.CI.site.strip)).toBeUndefined(); // the old data was what drew (on the home page, which is sent the strip)
    }
    await expect(page.locator('.pt-card').first()).toBeVisible();
  } finally {
    await request.post(R + 'site-data-old', { params: { clear: 1 } });
  }
});

/* ---------- Deciding requests to be listed ---------- */

test('Enter in the note never approves a request to be listed', async ({ browser, request }) => {
  const id = await reset(request, 'Beta Co');
  const page = await signedIn(browser, 'employer4');
  expect((await api(page, 'POST', 'me/org/listing', { ask: 'list' })).status).toBe(200);
  const admin = await signedIn(browser, 'admin');
  await admin.goto('/wp-admin/admin.php?page=cic-accounts&tab=pending');
  const row = admin.locator('tr', { hasText: 'Beta Co', has: admin.locator('button[value=list_approve]') });
  // a form sent by Enter starts its request at once, however slowly the site answers: none may start
  const sent = [];
  admin.on('request', (r) => { if (r.isNavigationRequest() && r.method() === 'POST') sent.push(r.url()); });
  await row.locator('input[name=note]').fill('Please add a summary first');
  await row.locator('input[name=note]').press('Enter');
  await admin.waitForTimeout(1500);
  expect(sent).toEqual([]);
  expect((await api(page, 'GET', 'me')).body.org.details).toMatchObject({ listed: false, request: expect.anything() });
  await admin.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  const box = admin.locator('#cic-org-request');
  await box.locator('input[name=note]').fill('Not yet');
  await box.locator('input[name=note]').press('Enter');
  await admin.waitForTimeout(1500);
  expect(sent).toEqual([]);
  expect(admin.url()).toContain(`post=${id}`);
  expect((await api(page, 'GET', 'me')).body.org.details).toMatchObject({ listed: false, request: expect.anything() });
  await reset(request, 'Beta Co');
});

test('a Member who leaves takes their waiting request with them', async ({ browser, request }) => {
  const gamma = await reset(request, 'Gamma Studio');
  try {
    const page = await signedIn(browser, 'employer5');
    expect((await api(page, 'POST', 'me/org/listing', { ask: 'list' })).status).toBe(200);
    expect((await (await request.get(R + 'org-request', { params: { name: 'Gamma Studio' } })).json()).req).toBeTruthy();
    expect((await request.post(R + 'expo-unlink?login=employer5')).ok()).toBeTruthy();
    expect((await (await request.get(R + 'org-request', { params: { name: 'Gamma Studio' } })).json()).req).toBeNull();
  } finally {
    expect((await request.post(R + 'expo-relink?login=employer5&org=' + gamma)).ok()).toBeTruthy();
    await reset(request, 'Gamma Studio');
  }
});

test('a request for an organization that isn’t published can’t be approved until it is', async ({ browser, request }) => {
  const id = await reset(request, 'Beta Co');
  const page = await signedIn(browser, 'employer4');
  expect((await api(page, 'POST', 'me/org/listing', { ask: 'list' })).status).toBe(200);
  try {
    expect((await request.post(R + 'org-status', { params: { name: 'Beta Co', status: 'draft' } })).ok()).toBeTruthy();
    await clearMail(request);
    const admin = await signedIn(browser, 'admin');
    await admin.goto('/wp-admin/admin.php?page=cic-accounts&tab=pending');
    const row = admin.locator('tr', { hasText: 'Beta Co', has: admin.locator('button[value=list_approve]') });
    await expect(row.locator('.cic-unpublished')).toContainText('Not published');
    await Promise.all([admin.waitForNavigation(), row.locator('button[value=list_approve]').click()]);
    await expect(admin.locator('.notice-error', { hasText: 'isn’t published' })).toContainText('The request is still waiting');
    expect((await api(page, 'GET', 'me')).body.org.details).toMatchObject({ listed: false, request: expect.anything() });
    await admin.goto(`/wp-admin/post.php?post=${id}&action=edit`);
    await expect(admin.locator('#cic-org-request .cic-unpublished')).toContainText('isn’t published');
    // ticking Listed and saving the draft doesn't approve it either
    await admin.check('[name="cic_org_listed"]');
    await Promise.all([admin.waitForNavigation(), admin.click('#save-post')]);
    await expect(admin.locator('.notice-warning', { hasText: 'Not Listed' })).toBeVisible();
    expect((await api(page, 'GET', 'me')).body.org.details).toMatchObject({ listed: false, request: expect.anything() });
    const sent = await (await request.get(R + 'mail')).json();
    expect(JSON.stringify(sent)).not.toMatch(/is now listed/i);
  } finally {
    await request.post(R + 'org-status', { params: { name: 'Beta Co', status: 'publish' } });
    await reset(request, 'Beta Co');
  }
});

/* ---------- Moving the old Employers, Community Partners and Alumni lists, once ---------- */
const MOVE = '/wp-admin/admin.php?page=cic-orgs&move=1';
/** Old entries as raw posts (an Employers "acme labs" and "Wilson Sporting Goods", a Community "Food Bank", two alumni). */
async function legacySeed(request, params) {
  const r = await request.post(R + 'legacy-seed', { params });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}
async function orgIds(request, name) {
  return (await (await request.get(R + 'org-find', { params: { name } })).json()).ids;
}
async function latest(request, type) {
  return (await (await request.get(R + 'latest/' + type)).json()).id;
}
const moveButton = (page) => page.getByRole('button', { name: 'Move', exact: true });

test('the move proposes matches, staff correct one, and every entry lands once', async ({ browser, request }) => {
  const acme = await reset(request, 'Acme Labs');
  const beta = await reset(request, 'Beta Co');
  const admin = await signedIn(browser, 'admin');
  // Acme Labs has a website of its own, which the entry's must not replace
  await admin.goto(`/wp-admin/post.php?post=${acme}&action=edit`);
  await admin.fill('[name="cic_pub[site]"]', 'https://acme-labs.example');
  await Promise.all([admin.waitForNavigation(), admin.click('#publish, #save-post')]);
  const ids = await legacySeed(request);

  await admin.goto('/wp-admin/admin.php?page=cic-orgs');
  await expect(admin.locator('.notice', { hasText: 'old Employers' }).locator(`a[href*="move=1"]`)).toBeVisible();
  await admin.goto(MOVE);
  await expect(admin.locator(`select[name="to[${ids.acme}]"]`)).toHaveValue(String(acme));
  await expect(admin.locator(`select[name="to[${ids.food}]"]`)).toHaveValue('new');
  await expect(admin.locator(`select[name="to[${ids.food}]"] option`, { hasText: 'Beta Co' })).toHaveCount(0); // employers aren't offered for a community entry
  await admin.selectOption(`select[name="to[${ids.wilson}]"]`, String(beta));
  await expect(admin.locator('#cic-move-form')).toContainText('2 alumni entries');
  await admin.check('[name="alumni_ok"]');
  await Promise.all([admin.waitForNavigation(), moveButton(admin).click()]);
  await expect(admin.locator('.notice-success')).toContainText('Moved 3 organizations; removed 2 alumni entries.');

  await admin.goto(`/wp-admin/post.php?post=${acme}&action=edit`);
  await expect(admin.locator('[name="cic_org_level"]')).toHaveValue('Studio Partner');
  await expect(admin.locator('[name="cic_org_listed"]')).toBeChecked();
  await expect(admin.locator('[name="cic_org_strip"]')).toBeChecked();
  await expect(admin.locator('[name="cic_org_ticks[]"][value="studio"]')).toBeChecked();
  await expect(admin.locator('[name="cic_pub[site]"]')).toHaveValue('https://acme-labs.example');
  await expect(admin.locator('[name="cic_pub[loc]"]')).toHaveValue('Champaign, IL'); // empty before: filled from the entry
  await admin.goto(`/wp-admin/post.php?post=${beta}&action=edit`);
  await expect(admin.locator('[name="cic_org_listed"]')).toBeChecked();
  const food = await orgIds(request, 'Food Bank');
  expect(food).toHaveLength(1);
  await admin.goto(`/wp-admin/post.php?post=${food[0]}&action=edit`);
  await expect(admin.locator('[name="cic_org_listed"]')).not.toBeChecked();
  await expect(admin.locator('[name="cic_pub[focus]"]')).toHaveValue('Food access');
  expect(await latest(request, 'ci_alumni')).toBe(0);
  expect(await latest(request, 'ci_employer')).toBe(0);
  expect(await latest(request, 'ci_community')).toBe(0);
  // done: no more notice, and the screen says so
  await admin.goto('/wp-admin/admin.php?page=cic-orgs');
  await expect(admin.locator('.notice', { hasText: 'old Employers' })).toHaveCount(0);
  await admin.goto(MOVE);
  await expect(moveButton(admin)).toHaveCount(0);
});

// two runs at once, one winner: a retry would hide a missing lock, and there is no hold helper for this one
test.describe('Moving twice', () => {
  test.describe.configure({ retries: 0 });
  test('moving twice does nothing the second time', async ({ browser, request }) => {
    const beta = await reset(request, 'Beta Co');
    const ids = await legacySeed(request);
    expect(await orgIds(request, 'Food Bank')).toHaveLength(0);
    const admin = await signedIn(browser, 'admin');
    await admin.goto(MOVE);
    await admin.selectOption(`select[name="to[${ids.wilson}]"]`, String(beta)); // not the seeded Wilson Sporting Goods
    await admin.check('[name="alumni_ok"]');
    const form = await admin.locator('#cic-move-form').evaluate((f) => Object.fromEntries(new FormData(f)));
    const post = () => admin.request.post(MOVE, { form, maxRedirects: 0 });
    const rs = await Promise.all([post(), post()]);
    expect(rs.map((r) => r.status())).toEqual([302, 302]);
    expect(await orgIds(request, 'Food Bank')).toHaveLength(1);
    expect(await latest(request, 'ci_community')).toBe(0);
  });
});

test('legacy-clean puts back every organization a move touched', async ({ browser, request }) => {
  const meta = async (name) => (await request.get(R + 'org-meta', { params: { name } })).json();
  await legacySeed(request);
  const before = await meta('Wilson Sporting Goods');
  const admin = await signedIn(browser, 'admin');
  await admin.goto(MOVE);
  await admin.check('[name="alumni_ok"]');
  await Promise.all([admin.waitForNavigation(), moveButton(admin).click()]); // the default picks: the seeded Wilson gets the entry
  await expect(admin.locator('.notice-success')).toContainText('Moved 3 organizations');
  expect(await meta('Wilson Sporting Goods')).not.toEqual(before); // its website and level came from the entry
  expect((await request.post(R + 'legacy-clean')).ok()).toBeTruthy();
  expect(await meta('Wilson Sporting Goods')).toEqual(before);
});

test('the Move button needs the alumni box when alumni entries exist', async ({ browser, request }) => {
  await legacySeed(request);
  const admin = await signedIn(browser, 'admin');
  await admin.goto(MOVE);
  await expect(admin.locator('[name="alumni_ok"]')).toHaveAttribute('required', '');
  // sent without it all the same: refused, nothing moved
  await admin.locator('[name="alumni_ok"]').evaluate((e) => e.removeAttribute('required'));
  await Promise.all([admin.waitForNavigation(), moveButton(admin).click()]);
  await expect(admin.locator('.notice-error')).toContainText('downloaded the alumni list');
  expect(await latest(request, 'ci_alumni')).toBeGreaterThan(0);
  expect(await latest(request, 'ci_employer')).toBeGreaterThan(0);
  expect(await orgIds(request, 'Food Bank')).toHaveLength(0);
  await expect(moveButton(admin)).toHaveCount(1);
});

test('the alumni CSV has its header and both entries', async ({ browser, request }) => {
  await legacySeed(request);
  const admin = await signedIn(browser, 'admin');
  await admin.goto(MOVE);
  const href = await admin.getByRole('link', { name: 'Download the alumni list (CSV)' }).getAttribute('href');
  const r = await admin.request.get(href);
  expect(r.status()).toBe(200);
  expect(r.headers()['content-type']).toContain('text/csv');
  const lines = (await r.text()).trim().split(/\r?\n/);
  expect(lines[0].replace(/"/g, '')).toBe('Name,Program,Class year,Title,Company,Ways involved,Status');
  expect(lines).toHaveLength(3);
  const pat = lines.find((l) => l.includes('Pat Legacy'));
  expect(pat).toContain('Industrial Design');
  expect(pat).toContain('2019');
  expect(pat).toContain('Mentoring, Portfolio reviews');
  expect(pat).toMatch(/Published$/);
  const dana = lines.find((l) => l.includes('Dana Legacy'));
  expect(dana).toContain(`'=HYPERLINK`); // a formula is defused
  expect(dana).toMatch(/Draft$/);
  // the link needs its nonce, and an Administrator
  expect((await admin.request.get(href.replace(/_wpnonce=[^&]+/, '_wpnonce=bad'))).status()).toBe(403);
  const ed = await signedIn(browser, 'editor');
  // an Editor is refused before the nonce (accounts/org-move.php: wp_die 403), with none of the rows
  const refused = await ed.request.get(href);
  expect(refused.status()).toBe(403);
  expect(refused.headers()['content-type'] || '').not.toContain('text/csv');
  expect(await refused.text()).not.toContain('Pat Legacy');
});

test('staff are told on the Dashboard and Careers & Industry screens until the old lists are moved', async ({ browser, request }) => {
  await legacySeed(request);
  try {
    const admin = await signedIn(browser, 'admin');
    for (const path of ['/wp-admin/', '/wp-admin/admin.php?page=cic-collections', '/wp-admin/admin.php?page=cic-accounts', '/wp-admin/admin.php?page=cic-content']) {
      await admin.goto(path);
      const n = admin.locator('#cic-move-notice');
      await expect(n, path).toContainText('won’t show the entries in the old Employers, Community Partners and Alumni lists');
      await expect(n.locator('a[href*="move=1"]'), path).toBeVisible();
    }
    await expect(admin.locator('#wpbody-content table.widefat .cic-move-pending')).toContainText('aren’t on the public pages until they’re moved');
    await admin.goto(MOVE);
    await expect(admin.locator('#cic-move-notice')).toHaveCount(0); // not on the move screen itself
    await admin.check('[name="alumni_ok"]');
    await Promise.all([admin.waitForNavigation(), moveButton(admin).click()]);
    await expect(admin.locator('.notice-success')).toContainText('Moved 3 organizations');
    await admin.goto('/wp-admin/');
    await expect(admin.locator('#cic-move-notice')).toHaveCount(0);
    await admin.goto('/wp-admin/admin.php?page=cic-content');
    await expect(admin.locator('.cic-move-pending')).toHaveCount(0);
  } finally {
    expect((await request.post(R + 'legacy-clean')).ok()).toBeTruthy();
  }
});

test('the move screen flags what an entry loses, and the entries CSV has every field in full', async ({ browser, request }) => {
  await legacySeed(request, { long: 1 });
  try {
    const admin = await signedIn(browser, 'admin');
    await admin.goto(MOVE);
    const row = admin.locator('#cic-move-orgs tr', { hasText: 'Food Bank' });
    await expect(row.locator('.cic-move-cut')).toContainText('Summary cut to 300 characters (it has 400)');
    await expect(admin.locator('#cic-move-orgs tr', { hasText: 'Wilson Sporting Goods' }).locator('.cic-move-cut')).toHaveCount(0);
    const href = await admin.getByRole('link', { name: 'Download the Employers and Community entries (CSV)' }).getAttribute('href');
    const r = await admin.request.get(href);
    expect(r.status()).toBe(200);
    expect(r.headers()['content-type']).toContain('text/csv');
    const text = await r.text();
    const lines = text.trim().split(/\r?\n/);
    expect(lines[0].replace(/"/g, '')).toBe('Name,List,Status,Website,Location,Summary,Focus area,Semesters active,Partnership level,In the old strip,Ways engaged,Industries,Majors,Logo');
    expect(lines).toHaveLength(4);
    const food = lines.find((l) => l.includes('Food Bank'));
    expect(food).toContain('ENDS-HERE'); // the whole 400-character summary
    expect(food).toContain('Community Partners');
    expect(lines.find((l) => l.startsWith('"acme labs"') || l.startsWith('acme labs'))).toContain('Studio Partner');
    expect((await admin.request.get(href.replace(/_wpnonce=[^&]+/, '_wpnonce=bad'))).status()).toBe(403);
    const ed = await signedIn(browser, 'editor');
    // an Editor is refused before the nonce (accounts/org-move.php: wp_die 403), with none of the rows
    const refused = await ed.request.get(href);
    expect(refused.status()).toBe(403);
    expect(refused.headers()['content-type'] || '').not.toContain('text/csv');
    expect(await refused.text()).not.toContain('Food Bank');
  } finally {
    expect((await request.post(R + 'legacy-clean')).ok()).toBeTruthy();
  }
});

test('after the move, the Employers, Community and Alumni page snapshots are out of date', async ({ browser, request }) => {
  const SNAP = R + 'snap-fake';
  const views = 'employers,community,alumni';
  await legacySeed(request);
  try {
    expect(await (await request.post(SNAP, { params: { views } })).json()).toEqual({ employers: 'fresh', community: 'fresh', alumni: 'fresh' });
    const admin = await signedIn(browser, 'admin');
    await admin.goto(MOVE);
    await admin.check('[name="alumni_ok"]');
    await Promise.all([admin.waitForNavigation(), moveButton(admin).click()]);
    await expect(admin.locator('.notice-success')).toContainText('Site Content › Page snapshots');
    expect(await (await request.get(SNAP, { params: { views } })).json()).toEqual({ employers: 'stale', community: 'stale', alumni: 'stale' });
    const pub = await (await newContext(browser)).newPage();
    const html = await (await pub.request.get('/employers/')).text();
    expect(html).not.toContain('Old cards'); // a stale snapshot isn't printed
  } finally {
    await request.post(SNAP, { params: { views, restore: 1 } });
    expect((await request.post(R + 'legacy-clean')).ok()).toBeTruthy();
  }
});

test('Site Content no longer lists Employers, Community Partners or Alumni', async ({ browser, request }) => {
  expect((await request.post(R + 'legacy-clean')).ok()).toBeTruthy(); // no move pending: its note names the old lists
  const admin = await signedIn(browser, 'admin');
  await admin.goto('/wp-admin/admin.php?page=cic-content');
  const table = admin.locator('#wpbody-content table.cic-collections'); // Collections, not Recently changed
  await expect(table).toContainText('Featured portfolios');
  for (const t of ['Employers', 'Community Partners', 'Alumni']) await expect(table).not.toContainText(t);
  await expect(table.getByRole('link', { name: 'Organizations' })).toHaveAttribute('href', /page=cic-orgs$/);
  await expect(table).toContainText('Logos and details are managed in Partners');
  for (const pt of ['ci_employer', 'ci_community', 'ci_alumni']) await expect(admin.locator(`#adminmenu a[href*="post_type=${pt}"]`)).toHaveCount(0);
  await expect(admin.locator('#wpbody-content .description').first()).not.toContainText(/partner logos|alumni cards/i);
});
