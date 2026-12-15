// Illinois Design Expo, phase 1: Table Registrations through the ci/v1/expo routes. Each organization has one
// registration per Expo, a limited Sponsorship Package can't be oversold, and only an organization's active members
// see its registration. Serial: later tests rely on the registrations earlier ones make.
const { test, expect } = require('@playwright/test');
const { login, waitForMail, clearMail, runCron, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const REST = '/wp-json/ci/v1/';
let PK = {};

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
async function api(page, method, path, body) {
  const nonce = await restNonce(page);
  const r = await page.request.fetch(REST + path, { method, headers: { 'X-WP-Nonce': nonce }, data: body });
  return { status: r.status(), body: await r.json().catch(() => null) };
}

/**
 * Hold the Expo's lock (as a registration in progress does) until it is held, and return the hold: requests sent now wait
 * on it (up to 10 s, cic_expo_locked()) and go ahead together when it is let go, so they overlap however fast the runner is.
 * Returns { done }, the hold's answer once it lets go (in an object: an async function would wait for a promise it returns).
 */
async function holdExpo(request, secs) {
  const hold = request.post('/wp-json/ci-e2e/v1/expo-hold/' + PK.id + '?secs=' + secs);
  await expect.poll(async () => (await (await request.get('/wp-json/ci-e2e/v1/expo-hold/' + PK.id)).json()).held, { timeout: 5000 }).toBe(true);
  return { done: hold };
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

  test('two members registering at once make one registration', async ({ browser, request }) => {
    const [a, b] = await Promise.all(['employer2', 'employer3'].map((who) => signedIn(browser, who)));
    const body = form(PK.table, 'employer2@acme-e2e.example');
    const hold = await holdExpo(request, 3);
    const [r1, r2] = await Promise.all([api(a, 'POST', 'expo/registration', body), api(b, 'POST', 'expo/registration', body)]);
    expect((await (await hold.done).json()).held).toBe(true);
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

  test('the last limited package goes to one organization', async ({ browser, request }) => {
    const [a, b] = await Promise.all(['employer4', 'employer5'].map((who) => signedIn(browser, who)));
    const hold = await holdExpo(request, 3);
    const [r1, r2] = await Promise.all([
      api(a, 'POST', 'expo/registration', form(PK.sponsor, 'employer4@beta-e2e.example')),
      api(b, 'POST', 'expo/registration', form(PK.sponsor, 'employer5@gamma-e2e.example')),
    ]);
    expect((await (await hold.done).json()).held).toBe(true);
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

  test('an alum whose employer status is revoked loses the registration, though still linked to the organization', async ({ browser, request }) => {
    const set = async (status) => (await (await request.post('/wp-json/ci-e2e/v1/expo-alum-employer?login=alum2&to=employer2&status=' + status)).json()).alum_employer;
    try {
      expect(await set('approved')).toBe(true);
      const page = await signedIn(browser, 'alum2');
      const m = await api(page, 'GET', 'expo/me');
      expect(m.body.can).toBe('');
      expect(m.body.reg).toMatchObject({ status: 'pending', can_edit: true });
      expect(await set('revoked')).toBe(false);
      expect((await api(page, 'GET', 'expo/me')).body).toMatchObject({ can: 'not_partner', org: null, reg: null });
      const p = await api(page, 'PATCH', 'expo/registration', { looking: 'x' });
      expect(p.status).toBe(403);
      expect(p.body.code).toBe('cic_expo_not_partner');
      expect((await api(page, 'POST', 'expo/registration/withdraw')).status).toBe(403);
    } finally {
      await set('off');
    }
    const still = await api(await signedIn(browser, 'employer2'), 'GET', 'expo/me');
    expect(still.body.reg).toMatchObject({ status: 'pending', looking: 'Interaction designers' });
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

  test('a pending registration may change its package', async ({ browser, request }) => {
    const page = await signedIn(browser, 'employer2');
    const to = await api(page, 'PATCH', 'expo/registration', { package_id: PK.sponsor });
    expect(to.status).toBe(200);
    expect(to.body.reg.package.name).toBe('Sponsor');
    expect((await (await request.get(REST + 'expo')).json()).packages.find((p) => p.name === 'Sponsor').left).toBe(0);
    const back = await api(page, 'PATCH', 'expo/registration', { package_id: PK.table });
    expect(back.status).toBe(200);
    expect(back.body.reg.package.name).toBe('Table');
    expect((await (await request.get(REST + 'expo')).json()).packages.find((p) => p.name === 'Sponsor').left).toBe(1);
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

  test('a withdrawn organization registers again: pending, with a fresh receipt', async ({ browser, request }) => {
    const owner = await signedIn(browser, sponsorOwner);
    const email = sponsorOwner === 'employer4' ? 'employer4@beta-e2e.example' : 'employer5@gamma-e2e.example';
    await clearMail(request);
    const r = await api(owner, 'POST', 'expo/registration', { package_id: PK.table, looking: 'Back again', reps: [{ name: 'Second Try', email }] });
    expect(r.status).toBe(201);
    expect(r.body.reg).toMatchObject({ id: withdrawnId, status: 'pending', pay: 'none', tbl: '', note: '', looking: 'Back again', package: { name: 'Table' }, can_edit: true, can_withdraw: true });
    expect(r.body.reg.reps.map((x) => x.name)).toEqual(['Second Try']);
    const m = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: we got your table registration');
    expect(m.to).toContain(email);
    await waitForMail(request, (x) => / registered for a table$/.test(x.subject));
    expect((await api(owner, 'POST', 'expo/registration', form(PK.table, email))).status).toBe(409); // once is enough
    // withdrawn again, so the staff screens below see what they expect
    expect((await api(owner, 'POST', 'expo/registration/withdraw')).body.reg.status).toBe('withdrawn');
  });

  test("after staff decline, the organization can't change its registration", async ({ browser, request }) => {
    const page = await signedIn(browser, 'employer2');
    const me = await api(page, 'GET', 'expo/me');
    await clearMail(request);
    const d = await request.post('/wp-json/ci-e2e/v1/expo-act?rid=' + me.body.reg.id + '&action=decline&note=' + encodeURIComponent('We are full this year.'));
    expect(d.ok()).toBeTruthy();
    await runCron(request, 'cic_acct_mailq'); // the organization's members are emailed through the mail queue
    const m = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: about your table registration' && /employer2@/.test(x.to));
    expect(m.message).toContain('We are full this year.');
    const p = await api(page, 'PATCH', 'expo/registration', { looking: 'Anyone' });
    expect(p.status).toBe(409);
    expect(p.body.code).toBe('cic_expo_locked');
    const again = await api(page, 'GET', 'expo/me');
    expect(again.body.reg).toMatchObject({ status: 'declined', can_edit: false, can_withdraw: false, note: 'We are full this year.', looking: 'Interaction designers' });
    // a declined registration isn't made again by the partner: staff reopen it
    const re = await api(page, 'POST', 'expo/registration', form(PK.table, 'employer2@acme-e2e.example'));
    expect(re.status).toBe(409);
    expect(re.body.code).toBe('cic_expo_exists');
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
  const nonce = await restNonce(page);
  const r = await page.request.post(REST + 'expo/registration/logo', {
    headers: { 'X-WP-Nonce': nonce },
    multipart: { logo: { name, mimeType: type, buffer: bytes } },
  });
  return { status: r.status(), body: await r.json().catch(() => null) };
}

test.describe('logo', () => {
  test('a logo chosen from the Media Library is never deleted when replaced', async ({ browser, request }) => {
    const page = await signedIn(browser, 'employer2');
    const staff = (await (await request.post('/wp-json/ci-e2e/v1/expo-unmarked-thumb?org=Acme%20Labs')).json()).id;
    expect(staff).toBeGreaterThan(0);
    const up = await postLogo(page, 'logo.png', 'image/png', Buffer.from(PNG_B64, 'base64'));
    expect(up.status).toBe(200);
    const st = await (await request.get('/wp-json/ci-e2e/v1/expo-thumb?org=Acme%20Labs&att=' + staff)).json();
    expect(st.exists).toBe(true);
    expect(st.thumb).not.toBe(staff);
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

// Staff, signed in as admin, through Events › Illinois Design Expo in wp-admin.
const EXPO_ADMIN = '/wp-admin/admin.php?page=cic-events&tab=expo';

/** A date string (YYYY-MM-DD) n days after another. */
function addDays(ymd, n) {
  const d = new Date(ymd + 'T12:00:00Z');
  d.setUTCDate(d.getUTCDate() + n);
  return d.toISOString().slice(0, 10);
}

/** Click something that posts a form, and wait for the screen it goes back to. */
async function submit(page, locator) {
  await Promise.all([page.waitForNavigation(), locator.click()]);
}

/** Every email to an Acme Labs member with this subject: both members get one. */
async function bothAcme(request, subject) {
  await runCron(request, 'cic_acct_mailq'); // the organization's members are emailed through the mail queue
  for (const who of ['employer2', 'employer3']) {
    await waitForMail(request, (x) => x.subject === subject && x.to.includes(who + '@acme-e2e.example'));
  }
}

test.describe('staff screens', () => {
  let admin;
  const acme = () => admin.locator('#expo-regs tbody tr', { hasText: 'Acme Labs' });

  test.beforeAll(async ({ browser, request }) => {
    // employer3 was removed from Acme Labs above: put them back so both members get the emails
    expect((await request.post('/wp-json/ci-e2e/v1/expo-relink?login=employer3&to=employer2')).ok()).toBeTruthy();
    admin = await signedIn(browser, 'admin');
  });

  test('staff create an Expo, copying last year’s packages, move its date and add a package', async () => {
    await admin.goto(EXPO_ADMIN);
    const first = admin.locator('#expo-list tbody tr').first();
    await expect(first).toContainText('Illinois Design Expo (e2e)');
    await expect(first).toContainText('Current');
    await admin.getByRole('link', { name: 'New Expo' }).click();
    const copy = admin.getByLabel('Copy Sponsorship Packages from Illinois Design Expo (e2e)');
    await expect(copy).toBeChecked();
    const day = addDays(new Date().toISOString().slice(0, 10), 70);
    await admin.fill('#expo-title', 'Illinois Design Expo (staff e2e)');
    await admin.fill('#expo-date', day);
    await admin.fill('#expo-open', '10:00');
    await admin.fill('#expo-close', '16:00');
    await admin.fill('#expo-venue', 'Siebel Center for Design');
    await submit(admin, admin.getByRole('button', { name: 'Create Expo' }));
    await expect(admin.locator('.notice-success')).toContainText('Copied 2 Sponsorship Packages from Illinois Design Expo (e2e)');
    await expect(admin.locator('h2', { hasText: 'Illinois Design Expo (staff e2e)' })).toBeVisible();
    await expect(admin.locator('#expo-reg-close')).toHaveValue(addDays(day, -21));
    await expect(admin.locator('#expo-open')).toHaveValue('10:00');
    await expect(admin.locator('#expo-close')).toHaveValue('16:00');
    await expect(admin.locator('#expo-venue')).toHaveValue('Siebel Center for Design');

    // a week later: the deadline, still at its default, moves with the date
    await admin.fill('#expo-date', addDays(day, 7));
    await submit(admin, admin.getByRole('button', { name: 'Save details' }));
    await expect(admin.locator('.notice-success')).toContainText('Table registration now closes');
    await expect(admin.locator('#expo-reg-close')).toHaveValue(addDays(day, -14));

    const rows = admin.locator('#expo-packages tbody tr');
    await expect(rows.filter({ has: admin.locator('input[name=name][value="Sponsor"]') })).toContainText('Sold 0 of 1');
    const add = admin.locator('#expo-pkg-new-row');
    await add.locator('input[name=name]').fill('Community');
    await add.locator('input[name=price]').fill('0');
    await add.locator('textarea[name=benefits]').fill('One table');
    await submit(admin, add.getByRole('button', { name: 'Add package' }));
    await expect(admin.locator('.notice-success')).toContainText('Added Community.');
    await expect(rows.filter({ has: admin.locator('input[name=name][value="Community"]') })).toContainText('Sold 0 (no limit)');
  });

  test('an Expo dated in the past by mistake is refused, so it never becomes read-only', async () => {
    const yesterday = addDays(new Date().toISOString().slice(0, 10), -2); // two days back: yesterday in Chicago, whatever the hour
    const passed = 'That date has already passed. Check the year, or mark the Expo past.';
    // a new one: refused, and nothing is created
    await admin.goto(EXPO_ADMIN);
    const before = await admin.locator('#expo-list tbody tr').count();
    await admin.getByRole('link', { name: 'New Expo' }).click();
    await admin.fill('#expo-title', 'Illinois Design Expo (wrong year)');
    await admin.fill('#expo-date', yesterday);
    await submit(admin, admin.getByRole('button', { name: 'Create Expo' }));
    await expect(admin.locator('.notice-error')).toContainText(passed);
    await expect(admin.getByRole('button', { name: 'Create Expo' })).toBeVisible();
    await admin.goto(EXPO_ADMIN);
    await expect(admin.locator('#expo-list tbody tr')).toHaveCount(before);
    await expect(admin.locator('#expo-list')).not.toContainText('wrong year');
    // the seeded one: refused, and it keeps its date and stays editable
    await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
    const date = await admin.inputValue('#expo-date');
    await admin.fill('#expo-date', yesterday);
    await submit(admin, admin.getByRole('button', { name: 'Save details' }));
    await expect(admin.locator('.notice-error')).toContainText(passed);
    await expect(admin.locator('#expo-date')).toHaveValue(date);
    await expect(admin.locator('#expo-over')).toHaveCount(0);
    await expect(admin.getByRole('button', { name: 'Save details' })).toBeVisible();
  });

  test('the dashboard counts the Table Registrations waiting for staff', async () => {
    await admin.goto('/wp-admin/admin.php?page=cic-collections');
    const card = admin.locator('.cic-card', { hasText: 'Table Registrations' });
    await expect(card.locator('.n')).toHaveText('1');
    await expect(card).toContainText('To confirm, or asking to withdraw'); // the count is both (cic_expo_dash())
    await expect(card).toHaveAttribute('href', /page=cic-events&tab=expo&expo=\d+/);
  });

  test('staff reopen and confirm Acme Labs: both members are emailed, and it is listed as an Exhibitor', async ({ browser, request }) => {
    await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
    await expect(acme()).toContainText('Declined');
    await expect(acme()).toContainText('Note: We are full this year.');
    await submit(admin, acme().getByRole('button', { name: /^Reopen/ }));
    await expect(admin.locator('.notice-success')).toContainText('Reopened Acme Labs.');
    await expect(acme()).toContainText('Waiting to confirm');
    await clearMail(request);
    await submit(admin, acme().getByRole('button', { name: /^Confirm/ }));
    await expect(admin.locator('.notice-success')).toContainText('Confirmed Acme Labs.');
    await expect(acme()).toContainText('Confirmed');
    await expect(acme()).toContainText('Emma Ployer <employer2@acme-e2e.example>');
    await bothAcme(request, 'Illinois Design Expo: your table is confirmed');

    const r = await request.get(REST + 'expo');
    const text = await r.text();
    const ex = JSON.parse(text).exhibitors.find((x) => x.org === 'Acme Labs');
    expect(ex).toBeTruthy();
    expect(ex).not.toHaveProperty('tbl');
    expect(text).not.toContain('"reps"');
    expect(text).not.toContain('acme-e2e.example');
    const member = await signedIn(browser, 'employer2');
    expect((await api(member, 'GET', 'expo/me')).body.tables_visible).toBe(true);

    // confirmed: the package is staff's to change now; the other fields still change
    const pk = await api(member, 'PATCH', 'expo/registration', { package_id: PK.sponsor });
    expect(pk.status).toBe(400);
    expect(pk.body.data.fields.package_id).toBe('To change your Sponsorship Package, contact Industry Relations.');
    const ok = await api(member, 'PATCH', 'expo/registration', { package_id: PK.table, looking: 'Interaction designers' });
    expect(ok.status).toBe(200);
    expect(ok.body.reg).toMatchObject({ status: 'confirmed', package: { name: 'Table' } });

    // staff stop offering its package: the form has no package to send, and the registration still saves, unchanged
    expect((await (await request.post('/wp-json/ci-e2e/v1/expo-pkg-active?id=' + PK.table + '&on=0')).json()).active).toBe(0);
    try {
      expect((await (await request.get(REST + 'expo')).json()).packages.map((p) => p.name)).not.toContain('Table');
      const reps = [{ name: 'Emma Ployer', email: 'employer2@acme-e2e.example' }, { name: 'Sam Stand', email: 'sam@acme-e2e.example' }];
      const held = await api(member, 'PATCH', 'expo/registration', { package_id: 0, looking: 'Interaction designers', reps });
      expect(held.status).toBe(200);
      expect(held.body.reg).toMatchObject({ status: 'confirmed', package_id: PK.table, package: { name: 'Table' } });
      expect(held.body.reg.reps.map((x) => x.name)).toEqual(['Emma Ployer', 'Sam Stand']);
      const back = await api(member, 'PATCH', 'expo/registration', { package_id: 0, reps: reps.slice(0, 1) });
      expect(back.status).toBe(200);
      expect(back.body.reg.package_id).toBe(PK.table);
    } finally {
      expect((await (await request.post('/wp-json/ci-e2e/v1/expo-pkg-active?id=' + PK.table + '&on=1')).json()).active).toBe(1);
    }
  });

  test('staff mark Acme Labs invoiced, then paid, and give it table A4', async ({ browser, request }) => {
    await clearMail(request);
    const pay = async (value) => {
      await acme().locator('select[name=pay]').selectOption(value);
      await submit(admin, acme().locator('form:has(select[name=pay]) button'));
    };
    await pay('invoiced');
    await expect(admin.locator('.notice-success')).toContainText('Marked Acme Labs as invoiced.');
    await bothAcme(request, 'Illinois Design Expo: your invoice is on its way');
    await pay('paid');
    await expect(admin.locator('.notice-success')).toContainText('Marked Acme Labs as paid.');
    await bothAcme(request, 'Illinois Design Expo: thank you, we got your payment');
    await acme().locator('input[name=tbl]').fill('A4');
    await submit(admin, acme().locator('form:has(input[name=tbl]) button'));
    await expect(admin.locator('.notice-success')).toContainText('Acme Labs is at table A4.');
    await expect(acme().locator('input[name=tbl]')).toHaveValue('A4');

    // the table label is never public
    const text = await (await request.get(REST + 'expo')).text();
    expect(text).toContain('Acme Labs');
    expect(text).not.toContain('"tbl"');
    expect(text).not.toContain('A4');

    const csv = await admin.request.get(await admin.locator('#expo-csv').getAttribute('href'));
    expect(csv.status()).toBe(200);
    const lines = (await csv.text()).split('\n');
    expect(lines[0]).toContain('Organization,Package,Price,Tables,Status,Payment,Table');
    const row = lines.find((l) => l.startsWith('"Acme Labs"') || l.startsWith('Acme Labs'));
    expect(row).toContain('A4');
    expect(row).toContain('Confirmed');
    expect(row).toContain('Paid');
    expect(row).toContain('Emma Ployer <employer2@acme-e2e.example>');
    // signed out, the CSV is refused
    expect((await request.get(await admin.locator('#expo-csv').getAttribute('href'), { maxRedirects: 0 })).status()).not.toBe(200);
    // nor as a student: staff only (expo/admin.php: wp_die 403 before the nonce), and none of it in the answer
    const stu = await signedIn(browser, 'student');
    const refused = await stu.request.get(await admin.locator('#expo-csv').getAttribute('href'), { maxRedirects: 0 });
    expect(refused.status()).toBe(403);
    expect(await refused.text()).not.toContain('Acme Labs');
    await stu.context().close();
  });

  test('staff decline a registration with a note, which goes in the email', async ({ request }) => {
    await clearMail(request);
    const row = admin.locator('#expo-regs tbody tr', { hasText: 'Waiting to confirm' });
    await expect(row).toHaveCount(1);
    // it isn't confirmed, so it can't be invoiced yet
    await expect(row.locator('select[name=pay]')).toHaveCount(0);
    await expect(row).toContainText('Not invoiced');
    await row.locator('textarea[name=note]').fill('Sponsor places went fast this year.');
    await submit(admin, row.getByRole('button', { name: /^Decline/ }));
    await expect(admin.locator('.notice-success')).toContainText('Declined');
    await runCron(request, 'cic_acct_mailq'); // the organization's members are emailed through the mail queue
    const m = await waitForMail(request, (x) => x.subject === 'Illinois Design Expo: about your table registration');
    expect(m.message).toContain('Sponsor places went fast this year.');
    await submit(admin, admin.locator('#expo-filter a', { hasText: 'Declined' }));
    await expect(admin.locator('#expo-regs tbody tr')).toHaveCount(1);
    await expect(admin.locator('#expo-regs')).toContainText('Note: Sponsor places went fast this year.');
    await expect(admin.locator('#expo-regs')).not.toContainText('Acme Labs');
  });

  test("a confirmed Exhibitor's logo shows on the Expo page without any linking step", async ({ browser, request }) => {
    await admin.goto(EXPO_ADMIN + '&expo=' + PK.id + '&status=confirmed');
    await expect(acme()).toContainText('Confirmed');
    await expect(acme().locator('select[name=entry]')).toHaveCount(0); // no "Partner logo" select
    await expect(admin.locator('#expo-regs')).not.toContainText('Partner logo');
    const member = await signedIn(browser, 'employer2');
    const up = await postLogo(member, 'logo.png', 'image/png', Buffer.from(PNG_B64, 'base64'));
    expect(up.status).toBe(200);
    const ex = (await (await request.get(REST + 'expo')).json()).exhibitors.find((x) => x.org === 'Acme Labs');
    expect(ex.logo).toBe(up.body.logo);
  });

  test('an Expo that is over keeps its details and packages, but payment and tables can still change', async ({ request }) => {
    await admin.goto(EXPO_ADMIN + '&expo=' + PK.id);
    // nonces from the forms while they're still there, to post them after the Expo is over
    const nonce = async (sel) => admin.locator(sel + ' input[name=_wpnonce]').first().getAttribute('value');
    const pkgNonce = await nonce('#expo-pkg-new');
    const actNonce = await nonce('#expo-regs form.cic-expo-act:has(input[name=act][value=reopen])');
    const declined = await admin.locator('#expo-regs form.cic-expo-act:has(input[name=act][value=reopen]) input[name=id]').first().getAttribute('value');
    try {
      await admin.selectOption('#expo-status', 'past');
      await submit(admin, admin.getByRole('button', { name: 'Save details' }));
      await expect(admin.locator('#expo-over')).toContainText('This Expo is over; its details are kept for reports.');
      await expect(admin.locator('#expo-details input, #expo-details select, #expo-details textarea')).toHaveCount(0);
      await expect(admin.getByRole('button', { name: 'Save details' })).toHaveCount(0);
      await expect(admin.locator('#expo-packages input, #expo-packages textarea, #expo-packages button')).toHaveCount(0);
      await expect(admin.locator('#expo-packages')).toContainText('Sponsor');
      await expect(admin.locator('#expo-regs form.cic-expo-act:has(input[name=act])')).toHaveCount(0);
      await expect(acme().locator('select[name=pay]')).toHaveCount(1); // invoicing after the day
      await expect(acme().locator('input[name=tbl]')).toHaveCount(1);

      const post = (form) => admin.request.post(EXPO_ADMIN + '&expo=' + PK.id, { form: { expo: String(PK.id), view: '', ...form } });
      const p = await post({ _wpnonce: pkgNonce, cic_expo_do: 'save_package', id: '0', name: 'Too late', price: '0', tables: '1', qty: '', sort: '9', active: '1' });
      expect(await p.text()).toContain('This Expo is over; its details are kept for reports.');
      const a = await post({ _wpnonce: actNonce, cic_expo_do: 'reg_act', id: declined, act: 'reopen' });
      expect(await a.text()).toContain('This Expo is over; its details are kept for reports.');
      await admin.reload();
      await expect(admin.locator('#expo-packages')).not.toContainText('Too late');
      await expect(admin.locator('#expo-regs tr#expo-reg-' + declined)).toContainText('Declined');

      await acme().locator('input[name=tbl]').fill('B2');
      await submit(admin, acme().locator('form:has(input[name=tbl]) button'));
      await expect(admin.locator('.notice-success')).toContainText('Acme Labs is at table B2.');

      // its day hasn't ended, so staff can undo marking it past
      await submit(admin, admin.getByRole('button', { name: /This Expo isn’t over yet/ }));
      await expect(admin.locator('.notice-success')).toContainText('Set back to published.');
      await expect(admin.locator('#expo-over')).toHaveCount(0);
      await expect(admin.locator('#expo-status')).toHaveValue('published');
      await expect(admin.locator('#expo-pkg-new-row input[name=name]')).toHaveCount(1);
      await expect(admin.getByRole('button', { name: 'Save details' })).toHaveCount(1);
    } finally {
      // if the test stopped before the button, put it back for any later tests
      expect((await request.post('/wp-json/ci-e2e/v1/expo-status?id=' + PK.id + '&status=published')).ok()).toBeTruthy();
    }
  });
});
