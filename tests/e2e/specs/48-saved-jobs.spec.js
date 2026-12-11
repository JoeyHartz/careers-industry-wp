// The saved jobs report: which students saved which postings, by the Organization each posting matches, and the
// employers in the job feed that aren't Organizations yet, which staff can add as Prospects. Staff-only. Serial; the
// helper route sj-reset deletes the Organizations, job submissions and accounts this spec makes ("E2E SJ …", marked
// cic_e2e_sj) and puts the job feed back; sj-feed sets the job feed without a network call; sj-seed makes the records.
const { test, expect } = require('@playwright/test');
const { login, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REL = '/wp-json/ci/v1/rel/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=perms';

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

/** Tick Manage relationships for the signed-in admin on Settings › Permissions (as spec 45 does). */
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
