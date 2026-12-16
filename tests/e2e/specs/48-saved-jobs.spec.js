// The saved jobs report: which students saved which postings, by the Organization each posting matches, and the
// employers in the job feed that aren't Organizations yet, which staff can add as Prospects. Staff-only. Serial; the
// helper route sj-reset deletes the Organizations, job submissions and accounts this spec makes ("E2E SJ …", marked
// cic_e2e_sj) and puts the job feed back; sj-feed sets the job feed without a network call; sj-seed makes the records.
const { test, expect } = require('@playwright/test');
const { login, restNonce, openTab } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REL = '/wp-json/ci/v1/rel/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';
const JOBS = '/wp-admin/admin.php?page=cic-jobs';

const KESTREL = 'E2E SJ Kestrel';
const BIRCH = 'E2E SJ Birch';
const CORVID = 'E2E SJ Corvid';
const BLUEBIRD = 'E2E SJ Bluebird';
const MARKUP = '<img src=x onerror=alert(1)>';
const FORMULA = '=HYPERLINK("x")';

/** A posting's saved key, as the job board builds it: link|title|company|location. */
const key = (p) => [p.link, p.title, p.company, p.location].map((v) => v || '').join('|');

// Today's job feed for this spec. Kestrel's two postings match its Organization, one by name and one by its domain
// (jobs.… ends with the Organization's domain); Corvid's and Bluebird's match none.
const F1 = { id: 'e2e-sj-1', title: 'E2E SJ Designer', company: KESTREL, location: 'Remote', link: 'https://e2e-sj-kestrel.example/jobs/1' };
const F2 = { id: 'e2e-sj-2', title: 'E2E SJ Intern', company: 'Kestrel Labs', location: 'Chicago, IL', link: 'https://jobs.e2e-sj-kestrel.example/2' };
const F3 = { id: 'e2e-sj-3', title: 'E2E SJ Corvid role', company: CORVID, location: 'Urbana, IL', link: 'https://www.e2e-sj-corvid.example/jobs/3' };
const F4 = { id: 'e2e-sj-4', title: FORMULA, company: CORVID, location: 'Remote', link: 'https://boards.greenhouse.io/corvid/4' };
const F5 = { id: 'e2e-sj-5', title: 'E2E SJ Unsaved', company: BLUEBIRD, location: '', link: 'https://boards.greenhouse.io/bluebird/5' };
const FEED = [F1, F2, F3, F4, F5];
// Birch's partner job (its Organization from the job submission), and a Birch posting no longer in the feed, its title
// markup
const PARTNER = { title: 'E2E SJ Partner role', company: 'Birch Partner Name', location: 'Peoria, IL', link: 'https://e2e-sj-partner.example/apply', org: 1 };
const OLD = 'https://e2e-sj-birch.example/old|' + MARKUP + '|' + BIRCH + '|Chicago, IL';
const NOKEY = 'job-abc'; // an old-style key: all title, no company, so it matches no Organization

const YEAR = new Date().getFullYear() + 1;
const STUDENTS = [
  { name: 'E2E SJ Student A', major: 'gd', year: YEAR, saved: [key(F1), OLD, key(F3)] },
  { name: 'E2E SJ Student B', major: 'id', year: 0, saved: [key(F1), key(F2), key(F4)] },
  { name: 'E2E SJ Student C', major: '', year: YEAR + 1, saved: [key(F2), key(PARTNER), NOKEY, key(F2)] },
];

let seed;
let base; // the report before the seed: other specs' students may have saved jobs too

/** Tick Manage relationships for the signed-in admin on Settings › Administration (as spec 45 does). */
async function givePermission(page) {
  await page.goto(PERMS);
  await page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]').check();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
}

/** A request to a ci/v1/rel/ route as whoever page is signed in as. */
async function rel(page, method, path, data) {
  const opts = { method, headers: { 'X-WP-Nonce': await restNonce(page) }, failOnStatusCode: false };
  if (data !== undefined) opts.data = data;
  return page.request.fetch(REL + path, opts);
}

async function report(page) {
  const out = await rel(page, 'GET', 'saved');
  expect(out.status(), await out.text()).toBe(200);
  expect(out.headers()['cache-control']).toContain('no-store');
  return out.json();
}

/** The rows of a CSV file (quoted cells, "" inside them, CRLF line endings). */
function parseCsv(text) {
  const rows = [];
  let row = [];
  let cell = '';
  let quoted = false;
  for (let i = 0; i < text.length; i++) {
    const ch = text[i];
    if (quoted) {
      if (ch === '"' && text[i + 1] === '"') {
        cell += '"';
        i++;
      } else if (ch === '"') quoted = false;
      else cell += ch;
    } else if (ch === '"') quoted = true;
    else if (ch === ',') {
      row.push(cell);
      cell = '';
    } else if (ch === '\r' && text[i + 1] === '\n') {
      row.push(cell);
      rows.push(row);
      row = [];
      cell = '';
      i++;
    } else cell += ch;
  }
  if (cell !== '' || row.length) rows.push([...row, cell]);
  return rows;
}

const posting = (title, company, location, live, students) => ({ title, company, location, live, students });

test.beforeAll(async ({ request }) => {
  await request.post(R + 'sj-reset');
  await request.post(R + 'task-reset'); // nobody has Manage relationships
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'sj-reset');
  await request.post(R + 'task-reset'); // takes Manage relationships from the admin again
});

test('the saved jobs routes are for staff with Manage relationships only, and a student still saves jobs', async ({ page, request }) => {
  const calls = [
    ['GET', 'saved'],
    ['GET', 'saved/export'],
    ['POST', 'saved/prospect', { name: CORVID }],
  ];
  for (const [method, path, data] of calls) {
    const out = await request.fetch(REL + path, { method, data, failOnStatusCode: false });
    expect(out.status(), method + ' ' + path + ' signed out').toBe(401);
  }
  await login(page, 'student');
  for (const [method, path, data] of calls) {
    const out = await rel(page, method, path, data);
    expect(out.status(), method + ' ' + path + ' as a student').toBe(403);
  }
  // the student's own saved jobs still work: saved again as they were
  const nonce = await restNonce(page);
  const me = await (await page.request.get('/wp-json/ci/v1/me', { headers: { 'X-WP-Nonce': nonce } })).json();
  expect(Array.isArray(me.saved)).toBe(true);
  const mine = me.saved;
  const saved = await page.request.post('/wp-json/ci/v1/me/saved', { headers: { 'X-WP-Nonce': nonce }, data: { saved: mine } });
  expect(saved.status()).toBe(200);
  expect((await saved.json()).saved).toEqual(mine);

  await login(page, 'admin'); // an Administrator, but not given the permission
  for (const [method, path, data] of calls) {
    const out = await rel(page, method, path, data);
    expect(out.status(), method + ' ' + path + ' without the permission').toBe(403);
    expect((await out.json()).code).toBe('cic_rel_forbidden');
  }
  // without the permission the Jobs menu is Active, Closed, Application tracking, Trends and Settings: no Saved or New prospects (their addresses open
  // Active), and the app doesn't load there
  await page.goto(JOBS);
  await expect(page.locator('#toplevel_page_cic-jobs .wp-submenu a')).toHaveText(['Active', 'Closed', 'Application tracking', 'Trends', 'Settings']);
  await expect(page.locator('.nav-tab-wrapper .nav-tab')).toHaveText(['Active', 'Closed', 'Application tracking', 'Trends', 'Settings']);
  await expect(page.locator('#cic-rel')).toHaveCount(0);
  for (const tab of ['saved', 'prospects']) {
    await page.goto(JOBS + '&tab=' + tab);
    await expect(page.locator('#cic-rel')).toHaveCount(0);
    await expect(page.locator('.nav-tab-active')).toHaveText('Active');
  }
});

test('GET rel/saved counts each student’s saves under the Organization each posting matches', async ({ page, request }) => {
  const feed = await request.post(R + 'sj-feed', { data: { postings: FEED, state: 'ok' } });
  expect(feed.ok(), await feed.text()).toBeTruthy();
  await login(page, 'admin');
  await givePermission(page);
  base = await report(page);

  const r = await request.post(R + 'sj-seed', {
    data: {
      orgs: [
        { name: KESTREL, domains: ['e2e-sj-kestrel.example'], site: '' },
        { name: BIRCH, domains: [], site: 'https://www.e2e-sj-birch.example' },
      ],
      students: STUDENTS,
      others: [
        { kind: 'alumni', saved: [key(F1), NOKEY, key(F5)] },
        { kind: 'faculty', saved: [key(F3), key(F5), key(PARTNER)] },
      ],
      partner: [PARTNER],
    },
  });
  expect(r.ok(), await r.text()).toBeTruthy();
  seed = await r.json();
  const [kestrel, birch] = seed.orgs;
  const [a, b, c] = seed.students;

  const body = await report(page);
  const row = (id) => body.orgs.find((o) => o.id === id);
  const names = (p) => p.students.map((s) => s.name);

  // Kestrel: three students across two postings, one matched by name and one by its domain
  expect(row(kestrel)).toMatchObject({ id: kestrel, name: KESTREL, rel: 'engaged', students: 3 });
  expect(row(kestrel).postings.map((p) => ({ ...p, students: names(p) }))).toEqual([
    posting(F1.title, F1.company, F1.location, true, ['E2E SJ Student A', 'E2E SJ Student B']),
    posting(F2.title, F2.company, F2.location, true, ['E2E SJ Student B', 'E2E SJ Student C']),
  ]);
  // a student row: name, program, year and the account's edit link; never an email
  const ada = row(kestrel).postings[0].students[0];
  expect(Object.keys(ada).sort()).toEqual(['edit', 'id', 'name', 'program', 'year']);
  expect(ada).toMatchObject({ id: a, name: 'E2E SJ Student A', program: 'Graphic Design', year: YEAR });
  expect(ada.edit).toContain('user-edit.php?user_id=' + a);
  expect(row(kestrel).postings[0].students[1]).toMatchObject({ id: b, program: 'Industrial Design', year: 0 });
  expect(JSON.stringify(body)).not.toMatch(/@example\.com/);

  // Birch: the partner job counted on its own Organization, and a posting no longer in the feed, not live
  expect(row(birch)).toMatchObject({ name: BIRCH, students: 2 });
  expect(row(birch).postings.map((p) => ({ ...p, students: names(p) }))).toEqual([
    posting(MARKUP, BIRCH, 'Chicago, IL', false, ['E2E SJ Student A']),
    posting(PARTNER.title, PARTNER.company, PARTNER.location, true, ['E2E SJ Student C']),
  ]);
  expect(row(birch).postings[1].students[0]).toMatchObject({ id: c, program: '', year: YEAR + 1 });

  // Kestrel (3 students) comes before Birch (2)
  expect(body.orgs.findIndex((o) => o.id === kestrel)).toBeLessThan(body.orgs.findIndex((o) => o.id === birch));

  // Corvid's two postings and job-abc match no Organization; the alumni's and the faculty's saves don't count
  expect(body.none.postings).toBe(base.none.postings + 3);
  expect(body.none.students).toBe(base.none.students + 3);
  expect(body.none.companies).toContain(CORVID);
  expect(body.none.companies).not.toContain('');
  expect(body.total).toEqual({ students: base.total.students + 3, postings: base.total.postings + 7 });
  expect(body.feed).toEqual({ state: 'ok', asOf: '' });

  // the employers in the feed that aren't Organizations yet: Corvid (two open postings, saved by two students), Bluebird
  expect(body.employers).toEqual([
    { name: CORVID, domain: 'e2e-sj-corvid.example', open: 2, saves: 2 },
    { name: BLUEBIRD, domain: '', open: 1, saves: 0 },
  ]);

  // a title with markup comes back as the text it is (the screen escapes it)
  expect(JSON.stringify(body)).toContain(JSON.stringify(MARKUP));

  // the Organization's panel has the same numbers
  for (const id of [kestrel, birch]) {
    const panel = await rel(page, 'GET', 'org/' + id);
    expect(panel.status()).toBe(200);
    expect((await panel.json()).saved).toEqual({ students: row(id).students, postings: row(id).postings });
  }
});

test('GET rel/saved answers the feed’s state: stale from its last good copy, failed with partner jobs still counted', async ({ page, request }) => {
  await login(page, 'admin');
  const asOf = Math.floor(Date.now() / 1000) - 2 * 3600;
  expect((await request.post(R + 'sj-feed', { data: { postings: FEED, state: 'stale', time: asOf } })).ok()).toBeTruthy();
  const stale = await report(page);
  expect(stale.feed.state).toBe('stale');
  expect(stale.feed.asOf).toMatch(/^[A-Z][a-z]{2} \d{1,2}, \d{4}, \d{1,2}:\d{2} [ap]m$/);
  expect(stale.orgs.find((o) => o.id === seed.orgs[0]).postings.every((p) => p.live)).toBe(true);

  expect((await request.post(R + 'sj-feed', { data: { postings: [], state: 'failed' } })).ok()).toBeTruthy();
  const failed = await report(page);
  expect(failed.feed).toEqual({ state: 'failed', asOf: '' });
  expect(failed.employers).toEqual([]);
  // the partner job is still live on Birch; Kestrel's postings are still counted, no longer live
  const birch = failed.orgs.find((o) => o.id === seed.orgs[1]);
  expect(birch.postings.find((p) => p.title === PARTNER.title).live).toBe(true);
  expect(failed.orgs.find((o) => o.id === seed.orgs[0]).postings.map((p) => p.live)).toEqual([false, false]);

  expect((await request.post(R + 'sj-feed', { data: { postings: FEED, state: 'ok' } })).ok()).toBeTruthy();
});

test('GET rel/saved/export is one row per saved posting per student, formula-safe, and logged', async ({ page, request }) => {
  await login(page, 'admin');
  const out = await rel(page, 'GET', 'saved/export');
  expect(out.status()).toBe(200);
  expect(out.headers()['cache-control']).toContain('no-store');
  const file = await out.json();
  const today = new Date().toLocaleDateString('en-CA', { timeZone: 'America/Chicago' });
  expect(file.filename).toBe('saved-jobs-' + today + '.csv');
  const rows = parseCsv(file.csv.replace(/^\uFEFF/, ''));
  expect(file.csv.replace(/^\uFEFF/, '').split('\r\n')[0]).toBe('organization,posting,company,location,student,program,class_year,report_date');
  expect(rows.length - 1).toBe(file.rows);
  const mine = rows.filter((r) => r[4].startsWith('E2E SJ Student'));
  // Kestrel 2 + 2, Birch 1 + 1, unmatched 3, in the screen's order
  expect(mine).toEqual([
    [KESTREL, F1.title, KESTREL, 'Remote', 'E2E SJ Student A', 'Graphic Design', String(YEAR), today],
    [KESTREL, F1.title, KESTREL, 'Remote', 'E2E SJ Student B', 'Industrial Design', '', today],
    [KESTREL, F2.title, 'Kestrel Labs', 'Chicago, IL', 'E2E SJ Student B', 'Industrial Design', '', today],
    [KESTREL, F2.title, 'Kestrel Labs', 'Chicago, IL', 'E2E SJ Student C', '', String(YEAR + 1), today],
    [BIRCH, MARKUP, BIRCH, 'Chicago, IL', 'E2E SJ Student A', 'Graphic Design', String(YEAR), today], // markup as text
    [BIRCH, PARTNER.title, PARTNER.company, PARTNER.location, 'E2E SJ Student C', '', String(YEAR + 1), today],
    // unmatched rows have no organization; the formula comes out inert (a ' first)
    ['', "'" + FORMULA, CORVID, 'Remote', 'E2E SJ Student B', 'Industrial Design', '', today],
    ['', F3.title, CORVID, 'Urbana, IL', 'E2E SJ Student A', 'Graphic Design', String(YEAR), today],
    ['', NOKEY, '', '', 'E2E SJ Student C', '', String(YEAR + 1), today],
  ]);
  // unmatched rows come last
  const firstNone = rows.findIndex((r, i) => i > 0 && r[0] === '');
  expect(rows.slice(firstNone).every((r) => r[0] === '')).toBe(true);
  expect(file.csv).not.toMatch(/@example\.com/);

  const log = (await (await request.get(R + 'imp-log?action=saved_export')).json())[0];
  expect(log).toEqual({ action: 'saved_export', detail: file.rows + (1 === file.rows ? ' row' : ' rows'), actor: 'admin' });
});

test('POST rel/saved/prospect adds an employer from the feed as a Prospect, and refuses one already added or gone', async ({ page, request }) => {
  await login(page, 'admin');
  const jobsBefore = await (await request.get('/wp-json/ci/v1/jobs')).json();
  const empBefore = (await (await request.get('/employers/')).text()).split(CORVID).length;
  const out = await rel(page, 'POST', 'saved/prospect', { name: 'e2e sj  CORVID' }); // only a key: the feed's own name is used
  expect(out.status(), await out.text()).toBe(201);
  expect(out.headers()['cache-control']).toContain('no-store');
  const added = await out.json();
  expect(added).toEqual({ id: expect.any(Number), name: CORVID, message: `Added ${CORVID} as a Prospect.` });

  const panel = await (await rel(page, 'GET', 'org/' + added.id)).json();
  expect(panel).toMatchObject({ name: CORVID, type: 'employer', rel: 'prospect', site: 'https://e2e-sj-corvid.example' });
  // Corvid's saves now count on its Organization, and it is no longer an employer to add
  const body = await report(page);
  expect(body.employers.map((e) => e.name)).toEqual([BLUEBIRD]);
  expect(body.orgs.find((o) => o.id === added.id)).toMatchObject({ name: CORVID, rel: 'prospect', students: 2 });
  expect(panel.saved.students).toBe(2);

  const again = await rel(page, 'POST', 'saved/prospect', { name: CORVID });
  expect(again.status()).toBe(400);
  expect(await again.json()).toMatchObject({ message: 'That employer is already an Organization.', data: { status: 400, fields: { name: 'That employer is already an Organization.' } } });

  const gone = await rel(page, 'POST', 'saved/prospect', { name: 'E2E SJ Nobody' });
  expect(gone.status()).toBe(400);
  expect(await gone.json()).toMatchObject({ message: 'That employer isn’t in the job feed any more.', data: { status: 400, fields: { name: 'That employer isn’t in the job feed any more.' } } });

  // the new Prospect is on no public path: the job feed and the Employers page are as they were
  const jobs = await request.get('/wp-json/ci/v1/jobs');
  expect(jobs.ok()).toBeTruthy();
  expect(await jobs.json()).toEqual(jobsBefore);
  const emp = await request.get('/employers/');
  expect(emp.ok()).toBeTruthy();
  expect((await emp.text()).split(CORVID).length).toBe(empBefore);
});

test('POST rel/saved/prospect finds an employer whose name has < or a %xx sequence, and matches it to the cleaned name it stores', async ({ page, request }) => {
  await login(page, 'admin');
  const WREN = 'E2E SJ Wren <Labs> %41 Co';
  const F6 = { id: 'e2e-sj-6', title: 'E2E SJ Wren role', company: WREN, location: '', link: 'https://boards.greenhouse.io/wren/6' };
  expect((await request.post(R + 'sj-feed', { data: { postings: [...FEED, F6], state: 'ok' } })).ok()).toBeTruthy();
  const seeded = await request.post(R + 'sj-seed', { data: { orgs: [], students: [{ name: 'E2E SJ Student W', major: '', year: 0, saved: [key(F6)] }], others: [], partner: [] } });
  expect(seeded.ok(), await seeded.text()).toBeTruthy();
  expect((await report(page)).employers.map((e) => e.name)).toContain(WREN);
  // the name is only a key, keyed as sent: the first Add finds it
  const out = await rel(page, 'POST', 'saved/prospect', { name: WREN });
  expect(out.status(), await out.text()).toBe(201);
  const added = await out.json();
  expect(added).toMatchObject({ name: WREN, message: `Added ${WREN} as a Prospect.` });
  const panel = await (await rel(page, 'GET', 'org/' + added.id)).json();
  expect(panel).toMatchObject({ name: 'E2E SJ Wren Co', type: 'employer', rel: 'prospect' }); // cic_org_create() stores the cleaned name
  expect(panel.saved.students).toBe(1);
  // after a reload the employer is not listed again, its save counts on Wren Co (by its cleaned name key), and a second Add is refused
  const body = await report(page);
  expect(body.employers.map((e) => e.name)).not.toContain(WREN);
  expect(body.orgs.find((o) => o.id === added.id)).toMatchObject({ name: 'E2E SJ Wren Co', students: 1 });
  await openJobs(page, 'prospects');
  await expect(page.locator('#cic-rel-sj-list').getByText(WREN)).toHaveCount(0);
  const again = await rel(page, 'POST', 'saved/prospect', { name: WREN });
  expect(again.status()).toBe(400);
  expect(await again.json()).toMatchObject({ message: 'That employer is already an Organization.' });
  expect((await request.post(R + 'sj-feed', { data: { postings: FEED, state: 'ok' } })).ok()).toBeTruthy();
});

test('POST rel/saved/prospect refuses an employer whose name cleans to nothing, and makes no Organization', async ({ page, request }) => {
  await login(page, 'admin');
  const BARE = '<E2E SJ>'; // only a tag: sanitize_text_field() leaves ''
  const F7 = { id: 'e2e-sj-7', title: 'E2E SJ Bare role', company: BARE, location: '', link: 'https://boards.greenhouse.io/bare/7' };
  expect((await request.post(R + 'sj-feed', { data: { postings: [...FEED, F7], state: 'ok' } })).ok()).toBeTruthy();
  expect((await report(page)).employers.map((e) => e.name)).toContain(BARE); // still grouped and listed
  const before = (await (await rel(page, 'GET', 'index')).json()).orgs.length;
  const MSG = 'That employer’s name has nothing an Organization can keep. Add it from Add organization with a name you choose.';
  for (let i = 0; i < 2; i++) {
    const out = await rel(page, 'POST', 'saved/prospect', { name: BARE });
    expect(out.status(), await out.text()).toBe(400);
    expect(await out.json()).toMatchObject({ message: MSG, data: { status: 400, fields: { name: MSG } } });
  }
  expect((await (await rel(page, 'GET', 'index')).json()).orgs.length).toBe(before);
  expect((await report(page)).employers.map((e) => e.name)).toContain(BARE);
  expect((await request.post(R + 'sj-feed', { data: { postings: FEED, state: 'ok' } })).ok()).toBeTruthy();
});

/* ---------- The Saved jobs tab and the panel's Saved jobs fold ---------- */

const PAGE = '/wp-admin/admin.php?page=cic-orgs';
const today = () => new Date().toLocaleDateString('en-CA', { timeZone: 'America/Chicago' });

/** Puts the site back to this spec's seed: the job feed, Kestrel and Birch, the students, the others and the partner job. */
async function seedScreen(request) {
  expect((await request.post(R + 'sj-reset')).ok()).toBeTruthy();
  expect((await request.post(R + 'sj-feed', { data: { postings: FEED, state: 'ok' } })).ok()).toBeTruthy();
  const r = await request.post(R + 'sj-seed', {
    data: {
      orgs: [
        { name: KESTREL, domains: ['e2e-sj-kestrel.example'], site: '' },
        { name: BIRCH, domains: [], site: 'https://www.e2e-sj-birch.example' },
      ],
      students: STUDENTS,
      others: [{ kind: 'alumni', saved: [key(F1), NOKEY, key(F5)] }],
      partner: [PARTNER],
    },
  });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

/** Opens Jobs › Saved or Jobs › New prospects (tab saved or prospects) and waits for the report. */
async function openJobs(page, tab) {
  await page.goto(JOBS + '&tab=' + tab);
  await expect(page.locator('#cic-rel-sj-count')).not.toHaveText('');
}

/** A Report row, by the Organization's name (or "Not an Organization yet"). */
const sjRow = (page, name) => page.locator('#cic-rel-sj-list .cic-rel-sj__row').filter({ has: page.locator('.cic-rel__line', { hasText: name }) });

test('the Jobs menu is Active, Closed, Saved, New prospects, Application tracking, Trends and Settings, opens on Active, and Saved lists each Organization by students, opening to postings and students', async ({ page, request }) => {
  seed = await seedScreen(request);
  await login(page, 'admin');
  await givePermission(page);
  const body = await report(page);
  const birch = seed.orgs[1];
  const [a] = seed.students;

  await page.goto(PAGE);
  await expect(page.locator('.nav-tab-wrapper .nav-tab')).not.toContainText(['Saved jobs']); // Partners no longer has it
  await page.goto(JOBS);
  await expect(page.locator('#toplevel_page_cic-jobs .wp-submenu a')).toHaveText(['Active', 'Closed', 'Saved', 'New prospects', 'Application tracking', 'Trends', 'Settings']);
  await expect(page.locator('.nav-tab-wrapper .nav-tab')).toHaveText(['Active', 'Closed', 'Saved', 'New prospects', 'Application tracking', 'Trends', 'Settings']);
  await expect(page.locator('.nav-tab-active')).toHaveText('Active'); // the page opens on Active, which the app doesn't draw
  await expect(page.locator('#toplevel_page_cic-jobs .wp-submenu li.current a')).toHaveText('Active');
  await expect(page.locator('#cic-rel')).toHaveCount(0);
  await openTab(page, 'Saved');
  await expect(page).toHaveURL(/page=cic-jobs&tab=saved$/);
  await expect(page.locator('#toplevel_page_cic-jobs .wp-submenu li.current a')).toHaveText('Saved');
  await expect(page.locator('#cic-rel-saved')).toBeVisible();
  await expect(page.locator('#cic-rel-body')).toBeHidden();
  await openTab(page, 'New prospects');
  await expect(page).toHaveURL(/page=cic-jobs&tab=prospects$/);
  await expect(page.locator('#toplevel_page_cic-jobs .wp-submenu li.current a')).toHaveText('New prospects');
  await openTab(page, 'Saved');
  await expect(page).toHaveURL(/page=cic-jobs&tab=saved$/);

  await openJobs(page, 'saved');
  await expect(page.locator('.nav-tab-active')).toHaveText('Saved');
  const n = body.total.students, m = body.total.postings;
  await expect(page.locator('#cic-rel-sj-count')).toHaveText(`${n} ${n === 1 ? 'student' : 'students'} saved ${m} ${m === 1 ? 'posting' : 'postings'}.`);
  await expect(page.locator('#cic-rel-sj-count')).toHaveAttribute('role', 'status');
  await expect(page.locator('[data-sj-seg]')).toHaveCount(0); // each part is a page of its own: no segment buttons
  await expect(page.getByRole('button', { name: 'Export CSV' })).toBeVisible();

  // the first row is the Organization with most students: Kestrel's 3 before Birch's 2
  const rows = page.locator('#cic-rel-sj-list .cic-rel-sj__row');
  await expect(rows.first().locator('.cic-rel__name')).toHaveText(KESTREL);
  await expect(sjRow(page, KESTREL).locator('.cic-rel__sub')).toHaveText('3 students · 2 postings');
  await expect(sjRow(page, BIRCH).locator('.cic-rel__sub')).toHaveText('2 students · 2 postings');
  const names = await rows.locator('.cic-rel__name').allInnerTexts();
  expect(names.indexOf(KESTREL)).toBeLessThan(names.indexOf(BIRCH));

  // Postings and students: a button that opens the postings; a posting opens its students, each a link to the account
  const open = sjRow(page, KESTREL).getByRole('button', { name: 'Postings and students' });
  await expect(open).toHaveAttribute('aria-expanded', 'false');
  await expect(sjRow(page, KESTREL).locator('.cic-rel-sj__postings')).toBeHidden();
  await open.click();
  await expect(open).toHaveAttribute('aria-expanded', 'true');
  const postings = sjRow(page, KESTREL).locator('.cic-rel-sj__postings > li > button');
  await expect(postings).toHaveText([`${F1.title} · 2 students`, `${F2.title} · 2 students`]);
  await expect(postings.first()).toHaveAttribute('aria-expanded', 'false');
  await postings.first().click();
  await expect(postings.first()).toHaveAttribute('aria-expanded', 'true');
  const students = sjRow(page, KESTREL).locator('.cic-rel-sj__students').first().locator('li');
  await expect(students).toHaveText([`E2E SJ Student A Graphic Design, ${YEAR}`, 'E2E SJ Student B Industrial Design']);
  await expect(students.first().getByRole('link', { name: 'E2E SJ Student A' })).toHaveAttribute('href', new RegExp('user-edit\\.php\\?user_id=' + a + '(&|$)'));
  await postings.first().click();
  await expect(postings.first()).toHaveAttribute('aria-expanded', 'false');
  await expect(sjRow(page, KESTREL).locator('.cic-rel-sj__students').first()).toBeHidden();

  // a posting no longer in the job feed says so; Birch's name opens its panel
  await sjRow(page, BIRCH).getByRole('button', { name: 'Postings and students' }).click();
  await expect(sjRow(page, BIRCH).locator('.cic-rel-sj__postings > li > button')).toHaveText([`${MARKUP} (no longer in the job feed) · 1 student`, `${PARTNER.title} · 1 student`]);
  await sjRow(page, BIRCH).locator('.cic-rel__name').click();
  await expect(page).toHaveURL(new RegExp('#org-' + birch + '$'));
  await expect(page.locator('#cic-rel-p-name')).toHaveText(BIRCH);
  await page.keyboard.press('Escape');
  await expect(page.locator('#cic-rel-panel')).toBeHidden();
  await expect(sjRow(page, BIRCH).locator('.cic-rel__name')).toBeFocused();

  // the last row: the postings that match no Organization, a link to New prospects
  const none = rows.last();
  await expect(none.locator('.cic-rel__line')).toHaveText('Not an Organization yet');
  await expect(none.locator('.cic-rel__sub')).toContainText(CORVID);
  await expect(none.locator('.cic-rel-sj__to')).toHaveText('Add them from New prospects.');
  await none.getByRole('link', { name: 'New prospects' }).click();
  await expect(page).toHaveURL(/page=cic-jobs&tab=prospects$/);
  await expect(page.locator('.nav-tab-active')).toHaveText('New prospects');
  await expect(page.locator('#cic-rel-sj-count')).toHaveText('2 employers in the job feed aren’t Organizations yet.');
});

test('the old Saved jobs addresses open Jobs › Saved, and its Not yet Organizations address opens New prospects', async ({ page }) => {
  await login(page, 'admin');
  for (const [from, to] of [
    ['admin.php?page=cic-orgs&tab=saved', /page=cic-jobs&tab=saved$/],
    ['admin.php?page=cic-relationships&tab=saved', /page=cic-jobs&tab=saved$/],
    ['admin.php?page=cic-orgs&tab=saved&seg=employers', /page=cic-jobs&tab=prospects$/],
    ['admin.php?page=cic-relationships&tab=saved&seg=employers', /page=cic-jobs&tab=prospects$/],
  ]) {
    await page.goto('/wp-admin/' + from);
    await expect(page, from).toHaveURL(to);
    await expect(page.locator('#cic-rel-sj-count')).not.toHaveText('');
  }
  await expect(page.locator('#cic-rel-sj-count')).toHaveText('2 employers in the job feed aren’t Organizations yet.');
});

test('Export CSV downloads the report as saved-jobs-{today}.csv', async ({ page }) => {
  await login(page, 'admin');
  await openJobs(page, 'saved');
  const count = await page.locator('#cic-rel-sj-count').textContent();
  const [file] = await Promise.all([page.waitForEvent('download'), page.getByRole('button', { name: 'Export CSV' }).click()]);
  expect(file.suggestedFilename()).toBe('saved-jobs-' + today() + '.csv');
  const text = require('fs').readFileSync(await file.path(), 'utf8').replace(/^﻿/, '');
  const rows = parseCsv(text);
  expect(rows[0]).toEqual(['organization', 'posting', 'company', 'location', 'student', 'program', 'class_year', 'report_date']);
  const mine = rows.filter((r) => r[4].startsWith('E2E SJ Student'));
  expect(mine.length).toBe(9);
  expect(mine[0]).toEqual([KESTREL, F1.title, KESTREL, 'Remote', 'E2E SJ Student A', 'Graphic Design', String(YEAR), today()]);
  // the count line keeps its text, and Export CSV is back on
  await expect(page.locator('#cic-rel-sj-count')).toHaveText(count);
  await expect(page.getByRole('button', { name: 'Export CSV' })).toBeEnabled();

  // a failure says so in the count line
  await page.route('**/ci/v1/rel/saved/export*', (route) => route.fulfill({ status: 500, contentType: 'application/json', body: '{"message":"x"}' }));
  await page.getByRole('button', { name: 'Export CSV' }).click();
  await expect(page.locator('#cic-rel-sj-count')).toHaveText('Couldn’t export. Try again.');
});

test('New prospects: Add as prospect once, the status line takes the focus, Open opens the new Prospect, and a reload drops the row', async ({ page, request }) => {
  await login(page, 'admin');
  await openJobs(page, 'prospects');
  await expect(page.locator('.nav-tab-active')).toHaveText('New prospects');
  await expect(page.locator('#cic-rel-sj-count')).toHaveText('2 employers in the job feed aren’t Organizations yet.');
  await expect(page.locator('.cic-rel-sj__feed')).toBeHidden(); // the feed is ok
  await expect(page.getByRole('button', { name: 'Export CSV' })).toBeHidden();
  const row = page.locator('#cic-rel-sj-list .cic-rel-sj__row').filter({ hasText: CORVID });
  await expect(row.locator('.cic-rel__sub')).toHaveText('2 open postings · 2 saves · e2e-sj-corvid.example');
  await expect(page.locator('#cic-rel-sj-list .cic-rel-sj__row').filter({ hasText: BLUEBIRD }).locator('.cic-rel__sub')).toHaveText('1 open posting · 0 saves');
  const add = row.getByRole('button', { name: 'Add as prospect ' + CORVID });
  await expect(add).toHaveText('Add as prospect ' + CORVID); // the name is screen-reader text inside the button
  expect(await add.locator('.screen-reader-text').textContent()).toBe(' ' + CORVID);

  // a double click sends one request: the button is off while it is out
  let posts = 0;
  page.on('request', (r) => { if (r.method() === 'POST' && r.url().includes('rel/saved/prospect')) posts++; });
  await add.dblclick();
  const said = row.locator('.cic-rel-sj__said');
  await expect(said).toContainText(`Added ${CORVID} as a Prospect.`);
  await expect(said).toBeFocused();
  await expect(row.getByRole('button', { name: /^Add as prospect/ })).toHaveCount(0);
  await expect(page.locator('#cic-rel-sj-count')).toHaveText('1 employer in the job feed isn’t an Organization yet.'); // counted again, the row kept
  await expect(said).toBeFocused();
  expect(posts).toBe(1);
  expect((await report(page)).orgs.filter((o) => o.name === CORVID).length).toBe(1);

  // Open opens the new Prospect's panel
  await said.getByRole('button', { name: 'Open' }).click();
  await expect(page.locator('#cic-rel-p-name')).toHaveText(CORVID);
  await expect(page.locator('#cic-rel-p-rel')).toHaveValue('prospect');
  await page.keyboard.press('Escape');
  await expect(page.locator('#cic-rel-panel')).toBeHidden();

  // a reload drops the row
  await page.reload();
  await expect(page.locator('#cic-rel-sj-count')).toHaveText('1 employer in the job feed isn’t an Organization yet.');
  await expect(page.locator('#cic-rel-sj-list .cic-rel-sj__row').filter({ hasText: CORVID })).toHaveCount(0);

  // a refusal shows its message in the row's status line and the button stays: Bluebird made an Organization meanwhile
  const blue = page.locator('#cic-rel-sj-list .cic-rel-sj__row').filter({ hasText: BLUEBIRD });
  expect((await request.post(R + 'sj-seed', { data: { orgs: [{ name: BLUEBIRD, domains: [], site: '' }] } })).ok()).toBeTruthy();
  await blue.getByRole('button', { name: 'Add as prospect ' + BLUEBIRD }).click();
  await expect(blue.locator('.cic-rel-sj__said')).toHaveText('That employer is already an Organization.');
  await expect(blue.locator('.cic-rel-sj__said')).toBeFocused();
  await expect(blue.getByRole('button', { name: 'Add as prospect ' + BLUEBIRD })).toBeEnabled();
});

test('an Add whose answer comes after another row\'s Add keeps its result in its row, and blocks only its own row', async ({ page, request }) => {
  seed = await seedScreen(request); // Corvid and Bluebird are employers again
  await login(page, 'admin');
  let release;
  const held = new Promise((r) => { release = r; });
  await page.route('**/ci/v1/rel/saved/prospect*', async (route) => {
    if ((route.request().postData() || '').includes(CORVID)) await held; // Corvid's answer waits until Bluebird's is in
    await route.continue();
  });
  await openJobs(page, 'prospects');
  const rowOf = (name) => page.locator('#cic-rel-sj-list .cic-rel-sj__row').filter({ hasText: name });
  await rowOf(CORVID).getByRole('button', { name: 'Add as prospect ' + CORVID }).click();
  await expect(rowOf(CORVID).getByRole('button', { name: 'Add as prospect ' + CORVID })).toBeDisabled();
  await expect(rowOf(CORVID)).toHaveAttribute('aria-busy', 'true');
  // Bluebird's row stays on while Corvid's request is out, and its Add works
  await expect(rowOf(BLUEBIRD).getByRole('button', { name: 'Add as prospect ' + BLUEBIRD })).toBeEnabled();
  await rowOf(BLUEBIRD).getByRole('button', { name: 'Add as prospect ' + BLUEBIRD }).click();
  await expect(rowOf(BLUEBIRD).locator('.cic-rel-sj__said')).toContainText(`Added ${BLUEBIRD} as a Prospect.`);
  await expect(rowOf(CORVID).getByRole('button', { name: 'Add as prospect ' + CORVID })).toBeDisabled(); // still out
  release();
  // the late answer lands in its own row, which takes the focus; Bluebird's result stays
  const said = rowOf(CORVID).locator('.cic-rel-sj__said');
  await expect(said).toContainText(`Added ${CORVID} as a Prospect.`);
  await expect(said).toBeFocused();
  await expect(rowOf(CORVID).getByRole('button', { name: /^Add as prospect/ })).toHaveCount(0);
  await expect(rowOf(CORVID).getByRole('button', { name: 'Open ' + CORVID })).toBeVisible();
  await expect(rowOf(BLUEBIRD).locator('.cic-rel-sj__said')).toContainText(`Added ${BLUEBIRD} as a Prospect.`);
  await expect(page.locator('#cic-rel-sj-count')).toHaveText('Every employer in the job feed is an Organization.');
  await page.unroute('**/ci/v1/rel/saved/prospect*');
  expect((await report(page)).orgs.filter((o) => o.name === CORVID).length).toBe(1);
  seed = await seedScreen(request); // the next tests start from the seed
});

test('the feed line: stale says when the list is from, failed says it is empty and Saved still counts partner jobs', async ({ page, request }) => {
  await login(page, 'admin');
  const asOf = Math.floor(Date.now() / 1000) - 2 * 3600;
  expect((await request.post(R + 'sj-feed', { data: { postings: FEED, state: 'stale', time: asOf } })).ok()).toBeTruthy();
  const stale = await report(page);
  await openJobs(page, 'prospects');
  await expect(page.locator('.cic-rel-sj__feed')).toHaveText('From the job feed as of ' + stale.feed.asOf + '.');

  expect((await request.post(R + 'sj-feed', { data: { postings: [], state: 'failed' } })).ok()).toBeTruthy();
  await page.goto(JOBS + '&tab=prospects'); // the count line stays empty here, so wait for the feed line
  await expect(page.locator('.cic-rel-sj__feed')).toHaveText('The job feed couldn’t be read, so this list is empty for now. The report still counts saved jobs.');
  // the failed line says it all: the count line is empty (never "Every employer … is an Organization.")
  await expect(page.locator('#cic-rel-sj-count')).toHaveText('');
  await expect(page.getByText('Every employer in the job feed is an Organization.')).toHaveCount(0);
  await openJobs(page, 'saved');
  await expect(page.locator('.cic-rel-sj__feed')).toBeHidden();
  await sjRow(page, BIRCH).getByRole('button', { name: 'Postings and students' }).click();
  await expect(sjRow(page, BIRCH).locator('.cic-rel-sj__postings > li > button')).toContainText([`${PARTNER.title} · 1 student`]);
  expect((await request.post(R + 'sj-feed', { data: { postings: FEED, state: 'ok' } })).ok()).toBeTruthy();
});

test('the Organization panel has a Saved jobs fold after Touchpoints, closed, with its postings and students', async ({ page }) => {
  await login(page, 'admin');
  await page.evaluate(() => { try { localStorage.removeItem('cicRelFolds'); } catch (e) { /* none kept */ } });
  await page.goto(PAGE + '#org-' + seed.orgs[0]);
  await expect(page.locator('#cic-rel-p-name')).toHaveText(KESTREL);
  const folds = await page.locator('#cic-rel-panel [data-fold]').evaluateAll((s) => s.map((x) => x.getAttribute('data-fold')));
  expect(folds.indexOf('saved')).toBe(folds.indexOf('touchpoints') + 1);
  const fold = page.locator('#cic-rel-panel [data-fold="saved"]');
  const head = fold.locator('.cic-rel-p__ft');
  await expect(head).toHaveAttribute('aria-expanded', 'false');
  await expect(head.locator('.cic-rel-p__fl')).toHaveText('Saved jobs');
  await expect(head.locator('.cic-rel-p__fs')).toHaveText('3 students, 2 postings');
  await head.click();
  await expect(fold.locator('.cic-rel-p__fb > p').first()).toHaveText('3 students saved 2 of its postings.');
  const postings = fold.locator('.cic-rel-sj__postings > li > button');
  await expect(postings).toHaveText([`${F1.title} · 2 students`, `${F2.title} · 2 students`]);
  await postings.nth(1).click();
  await expect(postings.nth(1)).toHaveAttribute('aria-expanded', 'true');
  await expect(fold.locator('.cic-rel-sj__students').nth(1).locator('li')).toHaveText(['E2E SJ Student B Industrial Design', `E2E SJ Student C ${YEAR + 1}`]);
  await expect(fold.getByRole('link', { name: 'E2E SJ Student C' })).toHaveAttribute('href', new RegExp('user-edit\\.php\\?user_id=' + seed.students[2]));
});

test('markup in a title or a name shows as text in the tab and in the fold', async ({ page }) => {
  await login(page, 'admin');
  let alerted = false;
  page.on('dialog', (d) => { alerted = true; return d.dismiss(); });
  // WordPress strips tags from a display name when it is saved, so a name with markup can't be seeded through it: put one
  // in the answers to check the screen escapes it (the title with markup is a real saved key)
  const named = (s) => ({ ...s, name: MARKUP });
  const swap = (postings) => postings.forEach((p) => { p.students = p.students.map(named); });
  await page.route('**/ci/v1/rel/saved', async (route) => {
    const body = await (await route.fetch()).json();
    body.orgs.forEach((o) => swap(o.postings));
    await route.fulfill({ json: body });
  });
  await page.route('**/ci/v1/rel/org/*', async (route) => {
    const body = await (await route.fetch()).json();
    if (body.saved) swap(body.saved.postings);
    await route.fulfill({ json: body });
  });
  await openJobs(page, 'saved');
  await sjRow(page, BIRCH).getByRole('button', { name: 'Postings and students' }).click();
  const first = sjRow(page, BIRCH).locator('.cic-rel-sj__postings > li > button').first();
  await expect(first).toHaveText(`${MARKUP} (no longer in the job feed) · 1 student`);
  await first.click();
  await expect(sjRow(page, BIRCH).locator('.cic-rel-sj__students a').first()).toHaveText(MARKUP);
  await expect(page.locator('#cic-rel-saved img')).toHaveCount(0);

  await sjRow(page, BIRCH).locator('.cic-rel__name').click();
  const fold = page.locator('#cic-rel-panel [data-fold="saved"]');
  await fold.locator('.cic-rel-p__ft').click();
  const p = fold.locator('.cic-rel-sj__postings > li > button').first();
  await expect(p).toHaveText(`${MARKUP} (no longer in the job feed) · 1 student`);
  await p.click();
  await expect(fold.locator('.cic-rel-sj__students a').first()).toHaveText(MARKUP);
  await expect(page.locator('#cic-rel-panel img')).toHaveCount(0);
  expect(alerted).toBe(false);
});

test('on a phone Saved and New prospects fit 320 px and every button in them is at least 24 by 24 px', async ({ page }) => {
  await login(page, 'admin');
  await page.setViewportSize({ width: 320, height: 800 });
  /** Every visible button in the tab smaller than 24 by 24 px, as its text and size. */
  const small = () => page.locator('#cic-rel-saved button').evaluateAll((bs) => bs.filter((b) => b.offsetParent !== null).map((b) => [b.textContent.trim(), b.getBoundingClientRect()]).filter(([, r]) => r.width < 24 || r.height < 24).map(([t, r]) => t + ' ' + Math.round(r.width) + 'x' + Math.round(r.height)));
  await openJobs(page, 'saved');
  for (const row of await page.locator('#cic-rel-sj-list .cic-rel-sj__toggle').all()) {
    if (await row.isVisible()) await row.click();
  }
  for (const row of await page.locator('#cic-rel-sj-list .cic-rel-sj__postings .cic-rel-sj__toggle').all()) {
    if ((await row.getAttribute('aria-expanded')) === 'false') await row.click();
  }
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
  expect(await small()).toEqual([]);
  await openJobs(page, 'prospects');
  await expect(page.locator('#cic-rel-sj-count')).toContainText('job feed');
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
  expect(await small()).toEqual([]);
});

test('an empty site: no saved jobs, every employer an Organization, and the fold reads None yet', async ({ page, request }) => {
  expect((await request.post(R + 'sj-reset')).ok()).toBeTruthy();
  expect((await request.post(R + 'sj-feed', { data: { postings: [], state: 'ok' } })).ok()).toBeTruthy();
  const r = await request.post(R + 'sj-seed', { data: { orgs: [{ name: KESTREL, domains: [], site: '' }] } });
  expect(r.ok()).toBeTruthy();
  const [kestrel] = (await r.json()).orgs;
  await login(page, 'admin');
  const body = await report(page);
  expect(body.total, 'no student on this site has saved a job').toEqual({ students: 0, postings: 0 });
  await openJobs(page, 'saved');
  await expect(page.locator('#cic-rel-sj-count')).toHaveText('No saved jobs yet.');
  await expect(page.locator('#cic-rel-sj-list .cic-rel-sj__row')).toHaveCount(0);
  await openJobs(page, 'prospects');
  await expect(page.locator('#cic-rel-sj-count')).toHaveText('Every employer in the job feed is an Organization.');

  await page.goto(PAGE + '#org-' + kestrel);
  await expect(page.locator('#cic-rel-p-name')).toHaveText(KESTREL);
  const fold = page.locator('#cic-rel-panel [data-fold="saved"]');
  await expect(fold.locator('.cic-rel-p__fs')).toHaveText('None yet');
  await fold.locator('.cic-rel-p__ft').click();
  await expect(fold.locator('.cic-rel-p__fb')).toHaveText('No student has saved this Organization’s postings yet.');
});

test('a student name with & shows as written in the tab and the export, not as &amp;', async ({ page, request }) => {
  const AMP = 'E2E SJ Tom & Jerry <Co>';
  seed = await seedScreen(request);
  const r = await request.post(R + 'sj-seed', { data: { students: [{ name: AMP, major: '', year: 0, saved: [key(F1)] }] } });
  expect(r.ok(), await r.text()).toBeTruthy();
  await login(page, 'admin');
  // WordPress drops the tag-like <Co> and stores & as &amp;; the report sends it decoded
  const body = await report(page);
  const names = body.orgs.find((o) => o.id === seed.orgs[0]).postings[0].students.map((s) => s.name);
  expect(names).toContain('E2E SJ Tom & Jerry');
  expect(JSON.stringify(body)).not.toContain('&amp;');
  await openJobs(page, 'saved');
  await sjRow(page, KESTREL).getByRole('button', { name: 'Postings and students' }).click();
  await sjRow(page, KESTREL).locator('.cic-rel-sj__postings > li > button').first().click();
  await expect(sjRow(page, KESTREL).getByRole('link', { name: 'E2E SJ Tom & Jerry', exact: true })).toBeVisible();
  const file = await (await rel(page, 'GET', 'saved/export')).json();
  expect(file.csv).toContain('E2E SJ Tom & Jerry');
  expect(file.csv).not.toContain('&amp;');
});
