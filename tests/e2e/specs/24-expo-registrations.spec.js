// Illinois Design Expo, phase 1: Table Registrations through the ci/v1/expo routes. Each organization has one
// registration per Expo, a limited Sponsorship Package can't be oversold, and only an organization's active members
// see its registration. Serial: later tests rely on the registrations earlier ones make.
const { test, expect } = require('@playwright/test');
const { execFileSync } = require('child_process');
const { login, waitForMail, clearMail } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
let PK = {};

/** A signed-in person in a browser context of their own. */
async function signedIn(browser, who) {
  const page = await (await browser.newContext()).newPage();
  await login(page, who);
  return page;
}

/** Call a ci/v1 route as the page's signed-in person, with the REST nonce. Returns { status, body }. */
async function api(page, method, path, body) {
  const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const r = await page.request.fetch(REST + path, { method, headers: { 'X-WP-Nonce': nonce }, data: body });
  return { status: r.status(), body: await r.json().catch(() => null) };
}

const form = (pkg, who) => ({ package_id: pkg, looking: 'UX interns', reps: [{ name: 'Emma Ployer', email: who }] });

test.beforeAll(async ({ request }) => {
  await request.delete('/wp-json/ci-e2e/v1/limits');
  await clearMail(request);
  const r = await request.post('/wp-json/ci-e2e/v1/expo-seed');
  expect(r.ok()).toBeTruthy();
  PK = await r.json();
});

test.describe('storage', () => {
  let winner = '';

  test('two members registering at once make one registration', async ({ browser }) => {
    const [a, b] = await Promise.all(['employer2', 'employer3'].map((who) => signedIn(browser, who)));
    const body = form(PK.table, 'employer2@acme-e2e.example');
    const [r1, r2] = await Promise.all([api(a, 'POST', 'expo/registration', body), api(b, 'POST', 'expo/registration', body)]);
    expect([r1.status, r2.status].sort()).toEqual([201, 409]);
    const lost = r1.status === 409 ? r1 : r2;
    expect(lost.body.code).toBe('cic_expo_exists');
    winner = r1.status === 201 ? 'employer2' : 'employer3';
    expect((r1.status === 201 ? r1 : r2).body.reg).toMatchObject({ status: 'pending', pay: 'none', package: { name: 'Table', price: 500 } });
  });

  test('the one who registered gets a receipt, and staff are alerted', async ({ request }) => {
    // the receipt goes only to the member who registered (whichever of the two won the race)
    const m = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: we got your table registration');
    expect(m.to).toContain(winner + '@acme-e2e.example');
    await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: Acme Labs registered for a table');
  });

  test('the last limited package goes to one organization', async ({ browser }) => {
    const [a, b] = await Promise.all(['employer4', 'employer5'].map((who) => signedIn(browser, who)));
    const [r1, r2] = await Promise.all([
      api(a, 'POST', 'expo/registration', form(PK.sponsor, 'employer4@beta-e2e.example')),
      api(b, 'POST', 'expo/registration', form(PK.sponsor, 'employer5@gamma-e2e.example')),
    ]);
    expect([r1.status, r2.status].sort()).toEqual([201, 400]);
    const lost = r1.status === 400 ? r1 : r2;
    expect(lost.body.code).toBe('cic_expo_invalid');
    expect(lost.body.data.fields.package_id).toBeTruthy();
  });
});

test.describe('REST', () => {
  let sponsorOwner = '';
  let withdrawnId = 0;

  test('anyone sees the Expo and its packages, and no people', async ({ request }) => {
    const r = await request.get(REST + 'expo');
    expect(r.status()).toBe(200);
    const text = await r.text();
    const ex = JSON.parse(text);
    expect(ex.id).toBe(PK.id);
    const by = Object.fromEntries(ex.packages.map((p) => [p.name, p]));
    expect(by.Table).toMatchObject({ price: 500, tables: 1, left: null });
    expect(by.Sponsor).toMatchObject({ price: 2500, tables: 2, left: 0 });
    expect(by.Sponsor.benefits).toEqual(['Two tables', 'Logo on the program']);
    expect(ex.exhibitors).toEqual([]); // nothing confirmed yet
    expect(text).not.toContain('"reps"');
    expect(text).not.toContain('acme-e2e.example');
  });

  test("a student isn't a partner", async ({ browser }) => {
    const page = await signedIn(browser, 'student');
    const r = await api(page, 'GET', 'expo/me');
    expect(r.status).toBe(200);
    expect(r.body).toMatchObject({ can: 'not_partner', org: null, reg: null, tables_visible: false });
  });

  test('every member of the organization sees its registration, and can change it', async ({ browser }) => {
    const [a, b] = await Promise.all(['employer2', 'employer3'].map((who) => signedIn(browser, who)));
    const [m2, m3] = await Promise.all([api(a, 'GET', 'expo/me'), api(b, 'GET', 'expo/me')]);
    for (const m of [m2, m3]) {
      expect(m.status).toBe(200);
      expect(m.body.can).toBe('');
      expect(m.body.org.name).toBe('Acme Labs');
      expect(m.body.reg).toMatchObject({ status: 'pending', can_edit: true, looking: 'UX interns' });
      expect(m.body.tables_visible).toBe(false);
    }
    expect(m3.body.reg.id).toBe(m2.body.reg.id);
    const p = await api(b, 'PATCH', 'expo/registration', { looking: 'Interaction designers', disciplines: ['id', 'nope'] });
    expect(p.status).toBe(200);
    expect(p.body.reg).toMatchObject({ looking: 'Interaction designers', disciplines: ['id'], package: { name: 'Table' } });
    expect(p.body.reg.reps.map((x) => x.email)).toEqual(['employer2@acme-e2e.example']);
    // a sold-out package can't be switched to
    const s = await api(b, 'PATCH', 'expo/registration', { package_id: PK.sponsor });
    expect(s.status).toBe(400);
    expect(s.body.data.fields.package_id).toBeTruthy();
  });

  test('a member removed from the organization loses the registration', async ({ browser, request }) => {
    expect((await request.post('/wp-json/ci-e2e/v1/expo-unlink?login=employer3')).ok()).toBeTruthy();
    const page = await signedIn(browser, 'employer3'); // removing someone signs them out everywhere
    const r = await api(page, 'GET', 'expo/me');
    expect(r.status).toBe(200);
    expect(r.body).toMatchObject({ can: 'inactive', org: null, reg: null });
    expect((await api(page, 'PATCH', 'expo/registration', { looking: 'x' })).status).toBe(403);
    expect((await api(page, 'POST', 'expo/registration/withdraw')).status).toBe(403);
  });

  test('a pending registration withdrawn by the partner frees its place', async ({ browser, request }) => {
    const owner = await (async () => {
      for (const who of ['employer4', 'employer5']) {
        const p = await signedIn(browser, who);
        if ((await api(p, 'GET', 'expo/me')).body.reg) {
          sponsorOwner = who;
          return p;
        }
      }
    })();
    const w = await api(owner, 'POST', 'expo/registration/withdraw');
    expect(w.status).toBe(200);
    withdrawnId = w.body.reg.id;
    expect(w.body.reg).toMatchObject({ status: 'withdrawn', can_edit: false });
    const ex = await (await request.get(REST + 'expo')).json();
    expect(ex.packages.find((p) => p.name === 'Sponsor').left).toBe(1);
    expect((await api(owner, 'POST', 'expo/registration/withdraw')).status).toBe(409); // already withdrawn
  });

  test("staff can't reopen a registration whose package has sold out again", async ({ browser, request }) => {
    const other = await signedIn(browser, sponsorOwner === 'employer4' ? 'employer5' : 'employer4');
    const email = sponsorOwner === 'employer4' ? 'employer5@gamma-e2e.example' : 'employer4@beta-e2e.example';
    expect((await api(other, 'POST', 'expo/registration', form(PK.sponsor, email))).status).toBe(201);
    const r = await request.post('/wp-json/ci-e2e/v1/expo-act?rid=' + withdrawnId + '&action=reopen');
    expect(r.status()).toBe(409);
    expect((await r.json()).code).toBe('cic_expo_sold_out');
    const ex = await (await request.get(REST + 'expo')).json();
    expect(ex.packages.find((p) => p.name === 'Sponsor').left).toBe(0); // still one of one, not two
  });

  test("after staff decline, the organization can't change its registration", async ({ browser, request }) => {
    const page = await signedIn(browser, 'employer2');
    const me = await api(page, 'GET', 'expo/me');
    await clearMail(request);
    const d = await request.post('/wp-json/ci-e2e/v1/expo-act?rid=' + me.body.reg.id + '&action=decline&note=' + encodeURIComponent('We are full this year.'));
    expect(d.ok()).toBeTruthy();
    const m = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: about your table registration' && /employer2@/.test(x.to));
    expect(m.message).toContain('We are full this year.');
    const p = await api(page, 'PATCH', 'expo/registration', { looking: 'Anyone' });
    expect(p.status).toBe(409);
    expect(p.body.code).toBe('cic_expo_locked');
    const again = await api(page, 'GET', 'expo/me');
    expect(again.body.reg).toMatchObject({ status: 'declined', can_edit: false, note: 'We are full this year.', looking: 'Interaction designers' });
  });

  test('signed-out callers get nothing personal', async ({ request }) => {
    expect((await request.get(REST + 'expo/me')).status()).toBe(401);
    expect((await request.post(REST + 'expo/registration', { data: form(PK.table, 'x@example.com') })).status()).toBe(401);
  });
});

// A 10x10 PNG, made once here.
const PNG_B64 = 'iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAIAAAACUFjqAAAAEklEQVR4nGNQaDiABzGMSmNDAAgTiYE58p90AAAAAElFTkSuQmCC';

/** POST a multipart logo as the page's signed-in person. */
async function postLogo(page, name, type, bytes) {
  const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
  const r = await page.request.post(REST + 'expo/registration/logo', {
    headers: { 'X-WP-Nonce': nonce },
    multipart: { logo: { name, mimeType: type, buffer: bytes } },
  });
  return { status: r.status(), body: await r.json().catch(() => null) };
}

/** Run PHP in the e2e site (WP-CLI), for state no route sets. */
function wpEval(php) {
  return execFileSync('docker', ['compose', '-f', 'tests/e2e/docker-compose.yml', 'run', '--rm', '-T', 'cli', 'wp', 'eval', php], { encoding: 'utf8' }).trim();
}

test.describe('logo', () => {
  test("a logo chosen from the Media Library is never deleted when replaced", async ({ browser }) => {
    const page = await signedIn(browser, 'employer2');
    const org = (await api(page, 'GET', 'expo/me')).body.org.id;
    const staff = wpEval(`$a = wp_insert_attachment( [ 'post_title' => 'Staff pick', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ], '', 0 ); update_post_meta( ${org}, '_thumbnail_id', $a ); echo $a;`);
    const up = await postLogo(page, 'logo.png', 'image/png', Buffer.from(PNG_B64, 'base64'));
    expect(up.status).toBe(200);
    expect(wpEval(`echo get_post( ${staff} ) ? 'kept' : 'gone';`)).toBe('kept');
    expect(wpEval(`echo get_post_meta( ${org}, '_thumbnail_id', true ) != ${staff} ? 'replaced' : 'same';`)).toBe('replaced');
  });

  test('a member uploads a real image; anything else is refused', async ({ browser }) => {
    const page = await signedIn(browser, 'employer2');
    const ok = await postLogo(page, 'logo.png', 'image/png', Buffer.from(PNG_B64, 'base64'));
    expect(ok.status).toBe(200);
    expect((await page.request.get(ok.body.logo)).status()).toBe(200);
    const me = await api(page, 'GET', 'expo/me');
    expect(me.body.reg.logo).toBe(ok.body.logo);

    const svg = await postLogo(page, 'x.png', 'image/png', Buffer.from('<svg xmlns="http://www.w3.org/2000/svg"/>'));
    expect(svg.status).toBe(400);
    expect(svg.body.code).toBe('cic_expo_logo_type');

    const big = await postLogo(page, 'big.png', 'image/png', Buffer.alloc(3 * 1024 * 1024));
    expect(big.status).toBe(400);
    expect(big.body.code).toBe('cic_expo_logo_size');

    const none = await api(page, 'POST', 'expo/registration/logo');
    expect(none.status).toBe(400);
    expect(none.body.code).toBe('cic_expo_logo_none');
  });

  test('a student may not upload, and signed-out callers are refused', async ({ browser, request }) => {
    const page = await signedIn(browser, 'student');
    expect((await postLogo(page, 'logo.png', 'image/png', Buffer.from(PNG_B64, 'base64'))).status).toBe(403);
    expect((await request.post(REST + 'expo/registration/logo')).status()).toBe(401);
  });
});
