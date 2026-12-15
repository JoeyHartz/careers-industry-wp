// Organizations › Import and export: Organizations, Contacts, touchpoints and staff tasks as CSV files, for
// staff with Manage relationships only. Serial; the helper route imp-reset deletes every record this spec makes (seeded
// through spec 43's relp-seed, or named "E2E Imp …"), takes Manage relationships from the admin and turns the module back
// on. Spec 42's contact-reset runs too, for the connected Contact the import tests make with its contact-account, and
// spec 45's task-reset, for the tasks ("E2E Task …"), Events and staff accounts the staff task tests make. The plan
// template steps tests clean with spec 46's plan-reset.
const { test, expect } = require('@playwright/test');
const { login, restNonce, day, openTab } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REL = '/wp-json/ci/v1/rel/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'task-reset');
  await request.post(R + 'imp-reset');
  await request.post(R + 'contact-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'task-reset');
  await request.post(R + 'imp-reset');
  await request.post(R + 'contact-reset');
});

/** Tick Manage relationships for the signed-in admin on Settings › Team and access (as spec 43 does). */
async function givePermission(page) {
  await page.goto(PERMS);
  await page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]').check();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
}

/** Seeds records through relp-seed; the IDs it made. */
async function seed(request, data) {
  const r = await request.post(R + 'relp-seed', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

/** A request to a ci/v1/rel/ route as whoever page is signed in as. */
async function rel(page, method, path, data) {
  const opts = { method, headers: { 'X-WP-Nonce': await restNonce(page) }, failOnStatusCode: false };
  if (data !== undefined) opts.data = data;
  return page.request.fetch(REL + path, opts);
}

/** An export of kind as the signed-in admin (who has Manage relationships): the answer's JSON. */
async function exportKind(page, kind) {
  const r = await rel(page, 'GET', 'export?kind=' + kind);
  expect(r.status(), await r.text()).toBe(200);
  expect(r.headers()['cache-control']).toContain('no-store, private');
  return r.json();
}

/** The rows of a CSV file's text (after its byte-order mark): quoted cells may hold commas, quotes and line breaks. */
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

const COLUMNS = {
  orgs: ['id', 'name', 'type', 'relationship', 'website', 'location', 'domains'],
  contacts: ['id', 'name', 'email', 'phone', 'linkedin', 'title', 'organization', 'past_organizations', 'tags', 'alumni', 'class_year', 'degree', 'street', 'city', 'region', 'postcode', 'country'],
  touchpoints: ['id', 'date', 'kind', 'summary', 'organization', 'contact'],
  tasks: ['id', 'title', 'due', 'assigned_to', 'status', 'repeat', 'notes', 'event', 'organization', 'contact'],
  steps: ['id', 'template', 'title', 'days_from_event', 'assigned_to', 'notes', 'checklist', 'links', 'ticks_when'],
};
const FILES = { orgs: 'organizations', contacts: 'contacts', touchpoints: 'touchpoints', tasks: 'staff-tasks', steps: 'plan-template-steps' };

test('export refuses anyone without Manage relationships', async ({ page, request }) => {
  await seed(request, { orgs: [{ name: 'E2E Imp Secret Org' }] });

  const out = await request.get(REL + 'export?kind=orgs', { failOnStatusCode: false });
  expect(out.status()).toBe(401);
  expect(await out.text()).not.toContain('E2E Imp Secret Org');

  await login(page, 'admin');
  const before = await rel(page, 'GET', 'export?kind=orgs');
  expect(before.status()).toBe(403);
  const text = await before.text();
  expect(JSON.parse(text).code).toBe('cic_rel_forbidden');
  expect(text).not.toContain('E2E Imp Secret Org');

  await givePermission(page);
  const logBefore = await (await request.get(R + 'imp-log?action=rel_export')).json();
  for (const q of ['export?kind=nope', 'export']) {
    const bad = await rel(page, 'GET', q);
    expect(bad.status(), q).toBe(400);
    const body = await bad.json();
    expect(body.message).toBe('Not exported. Check the fields marked below.');
    expect(body.data.fields.kind).toBe('Choose what the file holds: Organizations, Contacts, Touchpoints, Staff tasks or Plan template steps.');
  }
  // a refused kind exports nothing, so it logs nothing
  expect(await (await request.get(R + 'imp-log?action=rel_export')).json()).toEqual(logBefore);
});

test('an export has the template\'s columns and one row per record', async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [
      { name: 'E2E Imp Quokka Ltd', domains: ['quokka.test'], loc: 'Urbana, IL', site: 'https://quokka.test', rel: 'engaged' },
      { name: 'E2E Imp Wombat Co', type: 'community', rel: 'prospect' },
      { name: 'E2E Imp Binned Org', trash: 1 },
    ],
    contacts: [
      { name: 'E2E Imp Dana', email: 'dana@quokka.test', org: 0, class_year: '2019', degree: 'gd', tags: ['Advisory committee', 'E2E Imp tag'], phone: '+1 217-555-0100' },
      { name: 'E2E Imp Nomail', org: 2 },
      { name: 'E2E Imp Binned Person', email: 'binned@quokka.test', trash: 1 },
      { name: 'E2E Imp Draft Person', email: 'draft@quokka.test', status: 'draft' },
    ],
    touchpoints: [
      { org: 0, contact: 0, date: '', kind: 'meeting', summary: 'E2E Imp lunch' },
      { contact: 1, date: day(-3), kind: 'studio_visit', summary: 'E2E Imp visit, with "quotes"' },
    ],
  });
  const [quokka, wombat, binnedOrg] = made.orgs;
  const [dana, nomail, binnedPerson, draft] = made.contacts;
  const [lunch, visit] = made.touchpoints;

  await login(page, 'admin');
  await givePermission(page);
  const counts = await (await request.get(R + 'imp-count')).json();

  const files = {};
  for (const kind of ['orgs', 'contacts', 'touchpoints']) {
    const out = await exportKind(page, kind);
    expect(out.kind).toBe(kind);
    expect(out.filename).toBe(`${FILES[kind]}-${day(0)}.csv`);
    expect(out.csv.startsWith('﻿')).toBe(true);
    expect(out.csv.endsWith('\r\n')).toBe(true);
    const text = out.csv.slice(1);
    expect(text.split('\r\n')[0]).toBe(COLUMNS[kind].join(','));
    const rows = parseCsv(text);
    expect(out.rows).toBe(rows.length - 1);
    // one row per record, by id, in ascending order, each with every column
    const ids = rows.slice(1).map((r) => Number(r[0]));
    expect(ids).toEqual([...ids].sort((a, b) => a - b));
    for (const r of rows) expect(r.length).toBe(COLUMNS[kind].length);
    files[kind] = Object.fromEntries(rows.slice(1).map((r) => [Number(r[0]), r]));
  }
  // the Trash is never exported, and nothing was added or changed by exporting
  expect(files.orgs[binnedOrg]).toBeUndefined();
  expect(files.contacts[binnedPerson]).toBeUndefined();
  expect(await (await request.get(R + 'imp-count')).json()).toEqual(counts);

  expect(files.orgs[quokka]).toEqual([String(quokka), 'E2E Imp Quokka Ltd', 'employer', 'Engaged', 'https://quokka.test', 'Urbana, IL', 'quokka.test']);
  expect(files.orgs[wombat]).toEqual([String(wombat), 'E2E Imp Wombat Co', 'community', 'Prospect', '', '', '']);
  expect(files.contacts[dana]).toEqual([
    String(dana), 'E2E Imp Dana', 'dana@quokka.test', "'+1 217-555-0100", '', '', 'E2E Imp Quokka Ltd', '',
    'Advisory committee; E2E Imp tag', 'yes', '2019', 'gd', '', '', '', '', '',
  ]);
  // a draft Contact is in Organizations › Contacts, so it is in the export too
  expect(files.contacts[draft]).toEqual([String(draft), 'E2E Imp Draft Person', 'draft@quokka.test', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
  expect(files.contacts[nomail]).toEqual([String(nomail), 'E2E Imp Nomail', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']);
  expect(files.touchpoints[lunch]).toEqual([String(lunch), day(0), 'Meeting', 'E2E Imp lunch', 'E2E Imp Quokka Ltd', 'dana@quokka.test']);
  // a Contact with no email is named; the Organization in the Trash is left out
  expect(files.touchpoints[visit]).toEqual([String(visit), day(-3), 'Studio visit', 'E2E Imp visit, with "quotes"', '', 'E2E Imp Nomail']);

  // each export is logged, staff-only, by the admin
  const log = (await (await request.get(R + 'imp-log?action=rel_export')).json()).slice(0, 3);
  expect(log.map((l) => l.detail.replace(/\d+/, 'n'))).toEqual(['Touchpoints: n rows', 'Contacts: n rows', 'Organizations: n rows']);
  expect(log[1].detail).toBe(`Contacts: ${Object.keys(files.contacts).length} rows`);
  expect(log.every((l) => l.actor === 'admin')).toBe(true);
});

test('a formula or markup in a name comes out inert', async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [{ name: '=HYPERLINK("x") E2E Imp' }, { name: 'E2E Imp Markup', raw_name: 'E2E Imp <img src=x onerror=alert(1)>' }],
  });
  const [formula, markup] = made.orgs;
  await login(page, 'admin');
  await givePermission(page);
  const out = await exportKind(page, 'orgs');
  expect(out.csv).toContain(`\r\n${formula},"'=HYPERLINK(""x"") E2E Imp",employer,`);
  expect(out.csv).toContain(`\r\n${markup},"E2E Imp <img src=x onerror=alert(1)>",employer,`);
  expect(out.csv).not.toContain('&lt;img');
});

// ---------- the import: preview, then import ----------

/** Rows written back as a CSV file's text: every cell quoted, CRLF line endings. */
function toCsv(rows) {
  return rows.map((r) => r.map((c) => '"' + String(c).replace(/"/g, '""') + '"').join(',')).join('\r\n') + '\r\n';
}

/** How many Organizations, Contacts and touchpoints there are, the Trash included. */
async function count(request) {
  return (await request.get(R + 'imp-count')).json();
}

/** The preview of a file as the signed-in admin: the plan. */
async function preview(page, kind, csv, overwrite = 0) {
  const r = await rel(page, 'POST', 'import/preview', { kind, csv, overwrite });
  expect(r.status(), await r.text()).toBe(200);
  expect(r.headers()['cache-control']).toContain('no-store, private');
  return r.json();
}

/** A preview, then the import with its token: [ plan, result ]. */
async function importFile(page, kind, csv, overwrite = 0, name = 'file.csv') {
  const plan = await preview(page, kind, csv, overwrite);
  const r = await rel(page, 'POST', 'import', { kind, csv, overwrite, token: plan.token, name });
  expect(r.status(), await r.text()).toBe(200);
  const result = await r.json();
  expect(result.logged).toBe(true);
  return [plan, result];
}

/** A plan's row by its spreadsheet row number. */
const rowAt = (plan, n) => plan.rows.find((r) => r.row === n);

/** A record's panel as the signed-in admin. */
async function panel(page, on, id) {
  const r = await rel(page, 'GET', on + '/' + id);
  expect(r.status(), await r.text()).toBe(200);
  return r.json();
}

/** The export of kind, cut down to the header and the records whose name (a touchpoint's summary) starts "E2E Imp". */
async function exportOurs(page, kind) {
  const rows = parseCsv((await exportKind(page, kind)).csv.slice(1));
  const at = kind === 'touchpoints' ? 3 : 1;
  return toCsv([rows[0], ...rows.slice(1).filter((r) => r[at].startsWith('E2E Imp'))]);
}

/** A form body (application/x-www-form-urlencoded) with each value's bytes as they are, so a Windows-1252 file arrives unchanged. */
function formBody(fields) {
  const pct = (buf) => [...buf].map((b) => (/[A-Za-z0-9_.~-]/.test(String.fromCharCode(b)) ? String.fromCharCode(b) : '%' + b.toString(16).toUpperCase().padStart(2, '0'))).join('');
  return Object.entries(fields).map(([k, v]) => k + '=' + pct(Buffer.isBuffer(v) ? v : Buffer.from(String(v)))).join('&');
}

/** A route of the import as a form post, with the bytes of a file as they are. */
async function relForm(page, path, fields) {
  return page.request.fetch(REL + path, {
    method: 'POST',
    headers: { 'X-WP-Nonce': await restNonce(page), 'Content-Type': 'application/x-www-form-urlencoded' },
    data: formBody(fields),
    failOnStatusCode: false,
  });
}

test('preview and import refuse anyone without Manage relationships', async ({ page, request }) => {
  await request.post(R + 'imp-reset');
  const csv = 'name\r\nE2E Imp Refused Org\r\n';
  const before = await count(request);
  for (const path of ['import/preview', 'import']) {
    const out = await request.post(REL + path, { data: { kind: 'orgs', csv, overwrite: 0, token: 'x', name: 'a.csv' }, failOnStatusCode: false });
    expect(out.status(), path).toBe(401);
  }
  await login(page, 'admin');
  for (const path of ['import/preview', 'import']) {
    const out = await rel(page, 'POST', path, { kind: 'orgs', csv, overwrite: 0, token: 'x', name: 'a.csv' });
    expect(out.status(), path).toBe(403);
    expect((await out.json()).code).toBe('cic_rel_forbidden');
  }
  await givePermission(page);
  for (const path of ['import/preview', 'import']) {
    for (const kind of ['nope', undefined]) {
      const bad = await rel(page, 'POST', path, { kind, csv, overwrite: 0, token: 'x', name: 'a.csv' });
      expect(bad.status(), path + ' ' + kind).toBe(400);
      const body = await bad.json();
      expect(body.message).toBe('Not imported. Check the fields marked below.');
      expect(body.data.fields.kind).toBe('Choose what the file holds: Organizations, Contacts, Touchpoints, Staff tasks or Plan template steps.');
    }
  }
  // a file the import can't use is refused under fields.csv
  const files = [
    ['', "That file can't be read as CSV. Save it as CSV UTF-8 and try again."],
    ['website\r\nhttps://x.test\r\n', 'The file has no name column. Start from the template, which has every column.'],
    ['name\r\n' + Array.from({ length: 2001 }, (_, i) => 'E2E Imp Many ' + i).join('\r\n'), 'That file is too big. Split it into files of 2,000 rows or fewer.'],
  ];
  for (const [text, msg] of files) {
    const bad = await rel(page, 'POST', 'import/preview', { kind: 'orgs', csv: text, overwrite: 0 });
    expect(bad.status()).toBe(400);
    expect((await bad.json()).data.fields.csv).toBe(msg);
  }
  expect(await count(request)).toEqual(before);
});

test('an exported file re-imports with zero changes', async ({ page, request }) => {
  await request.post(R + 'imp-reset');
  await request.post(R + 'contact-reset');
  await seed(request, {
    orgs: [
      { name: 'E2E Imp Quokka Ltd', domains: ['quokka.test'], loc: 'Urbana, IL', site: 'https://quokka.test', rel: 'engaged' },
      { name: 'E2E Imp Wombat Co', type: 'community', rel: 'prospect' },
      { name: 'E2E Imp Binned Org', trash: 1 },
      { name: 'E2E Imp Smith, Jones' },
    ],
    contacts: [
      { name: 'E2E Imp Dana', email: 'dana@quokka.test', org: 0, class_year: '2019', degree: 'gd', tags: ['Advisory committee', 'E2E Imp Gifts & donations'], phone: '+1 217-555-0100' },
      { name: 'E2E Imp Nomail', org: 2 },
      { name: 'E2E Imp Binned Person', email: 'binned@quokka.test', trash: 1 },
      { name: 'E2E Imp Draft Person', email: 'draft@quokka.test', status: 'draft' },
      { name: 'E2E Imp Staff Name', email: 'e2e.imp.conn@example.com', phone: '111' },
      { name: 'E2E Imp No Email', title: 'Mentor' },
    ],
    touchpoints: [
      { org: 0, contact: 0, date: '', kind: 'meeting', summary: 'E2E Imp lunch' },
      { contact: 1, date: day(-3), kind: 'studio_visit', summary: 'E2E Imp visit, with "quotes"' },
      { contact: 5, date: day(-1), kind: 'mentoring', summary: 'E2E Imp mentoring\non two lines' },
    ],
  });
  // connected: the account owns the name, email, phone, class year and degree
  const acct = await request.post(R + 'contact-account', { data: { email: 'e2e.imp.conn@example.com', name: 'E2E Imp Connected', kind: 'alumni', phone: '222', class_year: 2010, program: 'gd' } });
  expect(acct.ok()).toBeTruthy();

  await login(page, 'admin');
  await givePermission(page);
  const before = await count(request);
  for (const kind of ['orgs', 'contacts', 'touchpoints']) {
    const csv = await exportOurs(page, kind);
    expect(csv).toContain('E2E Imp');
    if (kind === 'contacts') {
      expect(csv).toContain('E2E Imp Connected');
      expect(csv).toContain('E2E Imp Gifts & donations'); // WordPress stores the tag as &amp;; the cell is as typed
    }
    const plan = await preview(page, kind, csv);
    expect(plan.counts, kind + ': ' + JSON.stringify(plan.rows.filter((r) => r.status !== 'skipped'))).toEqual({ added: 0, updated: 0, skipped: plan.rows.length, problems: 0 });
    expect(plan.rows.every((r) => r.matched === 'id' && r.changes.length === 0 && r.kept.length === 0)).toBe(true);
    // the same file with Overwrite changes nothing either
    expect((await preview(page, kind, csv, 1)).counts.updated).toBe(0);
    // and the whole export, everything on the site
    const all = await preview(page, kind, (await exportKind(page, kind)).csv);
    expect(all.counts.added, kind).toBe(0);
    expect(all.counts.updated, kind).toBe(0);
  }
  // a hand-typed tag with & matches the stored one
  const dana = 'name,email,tags\r\nE2E Imp Dana,dana@quokka.test,E2E Imp Gifts & donations; advisory committee\r\n';
  expect((await preview(page, 'contacts', dana, 1)).rows[0]).toMatchObject({ status: 'skipped', matched: 'email', changes: [] });
  expect(await count(request)).toEqual(before);
});

test('a new file adds records, and the same file again changes nothing', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const files = {
    orgs: toCsv([
      ['name', 'type', 'relationship', 'website', 'location', 'domains'],
      ['E2E Imp New One', '', '', '', 'Champaign, IL', 'newone.test'],
      ['E2E Imp New Two', 'community', 'Engaged', 'newtwo.test', '', ''],
      ['E2E Imp New Three, Partners', '', '', '', '', ''],
    ]),
    contacts: toCsv([
      ['name', 'email', 'organization', 'past_organizations', 'tags', 'alumni', 'class_year', 'degree'],
      ['E2E Imp New Alum', 'e2e.imp.alum@example.com', 'E2E Imp New One', 'E2E Imp New Three, Partners; e2e imp new two', 'E2E Imp Board & panel, E2E Imp Mentor', 'yes', '2010', 'Graphic Design'],
      ['E2E Imp New Pat', 'E2E.Imp.Pat@Example.com', '', '', '', '', '', ''],
    ]),
    touchpoints: toCsv([
      ['date', 'kind', 'summary', 'organization', 'contact'],
      [day(-1), 'meeting', 'E2E Imp new lunch', 'E2E Imp New One', 'e2e.imp.alum@example.com'],
      [day(-2), 'Studio Visit', 'E2E Imp new visit', '', 'e2e.imp.pat@example.com'],
    ]),
  };
  const grew = { orgs: 3, contacts: 2, touchpoints: 2 };
  const made = {};
  for (const kind of ['orgs', 'contacts', 'touchpoints']) {
    const before = await count(request);
    const [plan, result] = await importFile(page, kind, files[kind]);
    expect(plan.counts, JSON.stringify(plan.rows)).toEqual({ added: grew[kind], updated: 0, skipped: 0, problems: 0 });
    expect(plan.rows.every((r) => r.status === 'added' && r.id === 0 && r.matched === '')).toBe(true);
    expect(result.counts).toEqual(plan.counts);
    expect(result.rows.every((r) => r.id > 0)).toBe(true);
    made[kind] = result.rows.map((r) => r.id);
    const after = await count(request);
    expect(after[kind]).toBe(before[kind] + grew[kind]);
    // the same file again: every row found and skipped
    const [again] = await importFile(page, kind, files[kind]);
    expect(again.counts, JSON.stringify(again.rows)).toEqual({ added: 0, updated: 0, skipped: grew[kind], problems: 0 });
    expect(await count(request)).toEqual(after);
  }
  const [one, two, three] = made.orgs;
  expect(await panel(page, 'org', one)).toMatchObject({ name: 'E2E Imp New One', type: 'employer', rel: 'prospect', loc: 'Champaign, IL', domains: ['newone.test'] });
  expect(await panel(page, 'org', two)).toMatchObject({ type: 'community', rel: 'engaged', site: 'https://newtwo.test' });
  expect(await panel(page, 'org', three)).toMatchObject({ name: 'E2E Imp New Three, Partners', rel: 'prospect' });
  const alum = await panel(page, 'contact', made.contacts[0]);
  expect(alum).toMatchObject({ name: 'E2E Imp New Alum', email: 'e2e.imp.alum@example.com', org: one, classYear: '2010', degree: 'gd' });
  expect(alum.pastOrgs.map((o) => o.id)).toEqual([three, two]);
  expect([...alum.tags].sort()).toEqual(['E2E Imp Board & panel', 'E2E Imp Mentor'].sort()); // sent decoded: stored as &amp;
  const pat = await panel(page, 'contact', made.contacts[1]);
  expect(pat.email).toBe('e2e.imp.pat@example.com');
  expect(pat.touchpoints).toHaveLength(1);
  expect(pat.touchpoints[0]).toMatchObject({ date: day(-2), kind: 'studio_visit', summary: 'E2E Imp new visit', org: 0 }); // nothing filled in from the Contact
  // a new Organization is a Prospect, so none is on the Employers page
  await page.goto('/employers/');
  await expect(page.locator('body')).not.toContainText('E2E Imp New');
});

test('fill empty fields, or overwrite', async ({ page, request }) => {
  const { orgs } = await seed(request, { orgs: [{ name: 'E2E Imp Fill Co', site: 'https://old.test', rel: 'engaged' }] });
  const [id] = orgs;
  await login(page, 'admin');
  await givePermission(page);
  const csv = toCsv([['id', 'name', 'website', 'location'], [id, 'E2E Imp Fill Co', 'https://new.test', 'Urbana, IL']]);
  const [plan] = await importFile(page, 'orgs', csv, 0);
  expect(plan.rows[0]).toMatchObject({ status: 'updated', matched: 'id', changes: [{ column: 'location', from: '', to: 'Urbana, IL' }], kept: ['website'] });
  expect(await panel(page, 'org', id)).toMatchObject({ site: 'https://old.test', loc: 'Urbana, IL' });

  const [over] = await importFile(page, 'orgs', csv, 1);
  expect(over.overwrite).toBe(true);
  expect(over.rows[0]).toMatchObject({ status: 'updated', changes: [{ column: 'website', from: 'https://old.test', to: 'https://new.test' }], kept: [] });
  expect(await panel(page, 'org', id)).toMatchObject({ site: 'https://new.test', loc: 'Urbana, IL' });
});

test('empty cells and missing columns never clear a value', async ({ page, request }) => {
  const { contacts } = await seed(request, {
    contacts: [
      { name: 'E2E Imp Keep A', email: 'e2e.imp.keepa@example.com', phone: '217-555-0101', title: 'Old A', class_year: '2015', tags: ['E2E Imp keep'] },
      { name: 'E2E Imp Keep B', email: 'e2e.imp.keepb@example.com', phone: '217-555-0102', title: 'Old B' },
    ],
  });
  await login(page, 'admin');
  await givePermission(page);
  // the name column is required in every Contacts file; its empty cells change nothing on a Contact the row matches
  const csv = toCsv([['name', 'email', 'title'], ['', 'e2e.imp.keepa@example.com', 'New A'], ['', 'e2e.imp.keepb@example.com', 'New B']]);
  const [plan] = await importFile(page, 'contacts', csv, 1);
  expect(plan.counts).toEqual({ added: 0, updated: 2, skipped: 0, problems: 0 });
  expect(plan.rows.map((r) => r.changes)).toEqual([[{ column: 'title', from: 'Old A', to: 'New A' }], [{ column: 'title', from: 'Old B', to: 'New B' }]]);
  expect(await panel(page, 'contact', contacts[0])).toMatchObject({ name: 'E2E Imp Keep A', title: 'New A', phone: '217-555-0101', classYear: '2015', tags: ['E2E Imp keep'] });
  expect(await panel(page, 'contact', contacts[1])).toMatchObject({ name: 'E2E Imp Keep B', title: 'New B', phone: '217-555-0102' });
});

test('matching: id, domain, name, email', async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Imp Match Org', domains: ['match.test'] }, { name: 'E2E Imp Name Org' }, { name: 'E2E Imp Gone Org', trash: 1 }],
    contacts: [{ name: 'E2E Imp Caps', email: 'e2e.imp.caps@example.com' }, { name: 'E2E Imp Plain' }, { name: 'E2E Imp Binned Holder', email: 'e2e.imp.binned@example.com', trash: 1 }],
  });
  const [matchOrg, nameOrg, goneOrg] = made.orgs;
  const [caps, plain] = made.contacts;
  await login(page, 'admin');
  await givePermission(page);
  const orgs = await preview(page, 'orgs', toCsv([
    ['id', 'name', 'location', 'domains'],
    ['', 'E2E Imp Other Name', 'Peoria, IL', 'match.test'],
    ['', '  e2e imp   NAME org ', '', ''],
    ['999999999', 'E2E Imp Ghost', '', ''],
    [goneOrg, 'E2E Imp Gone Org', '', ''],
    [caps, 'E2E Imp Caps', '', ''],
    ['', 'E2E Imp Name Org', '', 'match.test'],
  ]));
  expect(rowAt(orgs, 2)).toMatchObject({ status: 'updated', id: matchOrg, matched: 'domain', name: 'E2E Imp Match Org', changes: [{ column: 'location', from: '', to: 'Peoria, IL' }], kept: ['name'] });
  expect(rowAt(orgs, 3)).toMatchObject({ status: 'skipped', id: nameOrg, matched: 'name' });
  expect(rowAt(orgs, 4)).toMatchObject({ status: 'problem', problems: ['No Organization has id 999999999 here. Leave id empty to add it.'] });
  // never the Trash, and never a record of another kind
  expect(rowAt(orgs, 5)).toMatchObject({ status: 'problem', problems: [`No Organization has id ${goneOrg} here. Leave id empty to add it.`] });
  expect(rowAt(orgs, 6)).toMatchObject({ status: 'problem', problems: [`No Organization has id ${caps} here. Leave id empty to add it.`] });
  // a domain on one Organization and a name on another
  expect(rowAt(orgs, 7).status).toBe('problem');
  expect(rowAt(orgs, 7).problems).toContain('Its domain matches E2E Imp Match Org, but its name matches another Organization. Add the id from an export to choose one.');

  const contacts = await preview(page, 'contacts', toCsv([
    ['id', 'name', 'email'],
    ['', 'E2E Imp Caps', 'E2E.IMP.CAPS@Example.COM'],
    ['', 'e2e imp plain', ''],
    [plain, 'E2E Imp Plain', ''],
    ['', 'E2E Imp Binned Again', 'e2e.imp.binned@example.com'],
  ]));
  expect(rowAt(contacts, 2)).toMatchObject({ status: 'skipped', id: caps, matched: 'email' });
  expect(rowAt(contacts, 3)).toMatchObject({ status: 'skipped', id: plain, matched: 'name' });
  expect(rowAt(contacts, 4)).toMatchObject({ status: 'problem', id: plain, matched: 'id', problems: ['Same Contact as row 3.'] });
  // a Contact in the Trash is never matched, and still holds its email
  expect(rowAt(contacts, 5)).toMatchObject({ status: 'problem', id: 0, problems: ['Email: the Contact E2E Imp Binned Holder already has this email.'] });
});

test('problems block their row only', async ({ page, request }) => {
  await seed(request, { orgs: [{ name: 'E2E Imp Twin' }, { name: 'E2E Imp Twin' }] });
  await login(page, 'admin');
  await givePermission(page);
  const year = Number(day(0).slice(0, 4));

  let before = await count(request);
  const [orgs, orgsDone] = await importFile(page, 'orgs', toCsv([
    ['name', 'relationship'],
    ['E2E Imp Twin', ''],
    ['E2E Imp Partner Try', 'Partner'],
    ['E2E Imp Fine Org', ''],
  ]));
  expect(rowAt(orgs, 2).problems).toEqual(['"E2E Imp Twin" matches 2 Organizations by name. Add the id from an export to choose one.']);
  expect(rowAt(orgs, 3).problems).toEqual(['Partner comes from a Partnership level. Use Prospect, Engaged or Dormant.']);
  expect(rowAt(orgs, 4).status).toBe('added');
  expect(orgsDone.counts).toEqual({ added: 1, updated: 0, skipped: 0, problems: 2 });
  expect((await count(request)).orgs).toBe(before.orgs + 1);

  before = await count(request);
  const [contacts, contactsDone] = await importFile(page, 'contacts', toCsv([
    ['name', 'email', 'alumni', 'class_year', 'organization'],
    ['E2E Imp Prob Alum', 'e2e.imp.p1@example.com', 'yes', '', ''],
    ['E2E Imp Prob Future', 'e2e.imp.p2@example.com', '', String(year + 1), ''],
    ['E2E Imp Prob Dup', 'e2e.imp.p3@example.com', '', '', ''],
    ['E2E Imp Prob Dup Again', 'E2E.imp.p3@example.com', '', '', ''],
    ['E2E Imp Prob Shared', 'e2e.imp.p4@example.com', '', '', 'E2E Imp Twin'],
    ['E2E Imp Prob Nowhere', 'e2e.imp.p6@example.com', '', '', 'E2E Imp Nowhere'],
    ['E2E Imp Prob Maybe', 'e2e.imp.p7@example.com', 'maybe', '', ''],
    ['E2E Imp Prob Fine', 'e2e.imp.p5@example.com', '', '', 'E2E Imp Fine Org'],
  ]));
  expect(rowAt(contacts, 2).problems).toEqual(['Alumni rows need a class year.']);
  expect(rowAt(contacts, 3).problems).toEqual([`Class year: use a year no later than ${year}. Current students can’t be Contacts.`]);
  expect(rowAt(contacts, 4).status).toBe('added');
  expect(rowAt(contacts, 5).problems).toEqual(['Same Contact as row 4.']);
  expect(rowAt(contacts, 6).problems).toEqual(['"E2E Imp Twin" matches 2 Organizations. Use one that\'s unique.']);
  expect(rowAt(contacts, 7).problems).toEqual(['No Organization named "E2E Imp Nowhere" here. Import it first, or fix the name.']);
  expect(rowAt(contacts, 8).problems).toEqual(['alumni: use yes or no.']);
  expect(rowAt(contacts, 9).status).toBe('added');
  expect(contactsDone.counts).toEqual({ added: 2, updated: 0, skipped: 0, problems: 6 });
  expect((await count(request)).contacts).toBe(before.contacts + 2);

  before = await count(request);
  const [tps, tpsDone] = await importFile(page, 'touchpoints', toCsv([
    ['date', 'kind', 'summary', 'organization', 'contact'],
    ['', 'meeting', 'E2E Imp no date', 'E2E Imp Fine Org', ''],
    [day(0), 'call', 'E2E Imp about nobody', '', ''],
    [day(0), 'call', 'E2E Imp unknown contact', '', 'e2e.imp.nobody@example.com'],
    [day(0), 'call', 'E2E Imp dated', 'E2E Imp Fine Org', 'e2e.imp.p5@example.com'],
    [day(0), 'call', 'E2E Imp dated', 'E2E Imp Fine Org', 'e2e.imp.p5@example.com'],
  ]));
  expect(rowAt(tps, 2).problems).toEqual(["Use the touchpoint's date, such as 2026-12-07."]);
  expect(rowAt(tps, 3).problems).toEqual(['Choose an Organization or a Contact for this.']);
  expect(rowAt(tps, 4).problems).toEqual(['No Contact with the email e2e.imp.nobody@example.com here. Import it first, or fix the email.']);
  expect(rowAt(tps, 5)).toMatchObject({ status: 'added', name: day(0) + ' · Call' });
  expect(rowAt(tps, 6).problems).toEqual(['Same touchpoint as row 5.']);
  expect(tpsDone.counts).toEqual({ added: 1, updated: 0, skipped: 0, problems: 4 });
  expect((await count(request)).touchpoints).toBe(before.touchpoints + 1);
});

test('a connected Contact keeps the account\'s values', async ({ page, request }) => {
  await seed(request, { contacts: [{ name: 'E2E Imp Conn Staff', email: 'e2e.imp.conn2@example.com', phone: '333' }] });
  const acct = await request.post(R + 'contact-account', { data: { email: 'e2e.imp.conn2@example.com', name: 'E2E Imp Connected Too', kind: 'alumni', phone: '444', class_year: 2012, program: 'id' } });
  expect(acct.ok()).toBeTruthy();
  await login(page, 'admin');
  await givePermission(page);
  const csv = toCsv([['name', 'email', 'phone'], ['E2E Imp Renamed', 'e2e.imp.conn2@example.com', '555']]);
  const [plan, result] = await importFile(page, 'contacts', csv, 1);
  expect(plan.rows[0]).toMatchObject({ status: 'skipped', matched: 'email', name: 'E2E Imp Connected Too', changes: [] });
  expect([...plan.rows[0].kept].sort()).toEqual(['name', 'phone']);
  expect(result.counts.skipped).toBe(1);
  expect(await panel(page, 'contact', plan.rows[0].id)).toMatchObject({ name: 'E2E Imp Connected Too', phone: '444' });
});

test('an Excel file reads as written', async ({ page }) => {
  await login(page, 'admin');
  await givePermission(page);
  // Windows-1252 (é and ñ are one byte each), semicolons, CRLF, no byte-order mark, a guarded phone number
  const contacts = Buffer.from("name;email;phone;title\r\nE2E Imp José;e2e.imp.jose@example.com;'+1 217-555-0199;Diseñador\r\n", 'latin1');
  const first = await relForm(page, 'import/preview', { kind: 'contacts', overwrite: 0, csv: contacts });
  expect(first.status(), await first.text()).toBe(200);
  const plan = await first.json();
  expect(plan.notes).toContain("The file wasn't saved as UTF-8, so it was read as Windows-1252. Check accented letters in the preview.");
  expect(plan.rows[0]).toMatchObject({ status: 'added', name: 'E2E Imp José' });
  const done = await relForm(page, 'import', { kind: 'contacts', overwrite: 0, csv: contacts, token: plan.token, name: 'excel.csv' });
  expect(done.status(), await done.text()).toBe(200);
  const cid = (await done.json()).rows[0].id;
  expect(await panel(page, 'contact', cid)).toMatchObject({ name: 'E2E Imp José', phone: '+1 217-555-0199', title: 'Diseñador' });

  const [y, m, d] = day(0).split('-').map(Number);
  const tps = Buffer.from(`date;kind;summary;contact\r\n${m}/${d}/${y};Call;"E2E Imp José called\r\nabout the fair";e2e.imp.jose@example.com\r\n`, 'latin1');
  const tp = await (await relForm(page, 'import/preview', { kind: 'touchpoints', overwrite: 0, csv: tps })).json();
  expect(tp.rows[0], JSON.stringify(tp)).toMatchObject({ status: 'added', name: day(0) + ' · Call' });
  expect((await relForm(page, 'import', { kind: 'touchpoints', overwrite: 0, csv: tps, token: tp.token, name: 'excel.csv' })).status()).toBe(200);
  const logged = (await panel(page, 'contact', cid)).touchpoints;
  expect(logged).toHaveLength(1);
  expect(logged[0]).toMatchObject({ date: day(0), kind: 'call', summary: 'E2E Imp José called\nabout the fair' });
});

test('an import never deletes', async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Imp Stay One', loc: 'Here' }, { name: 'E2E Imp Stay Two' }],
    contacts: [{ name: 'E2E Imp Stay Person', email: 'e2e.imp.stay@example.com', org: 0, tags: ['E2E Imp stay'] }, { name: 'E2E Imp Stay Other' }],
    touchpoints: [{ org: 0, date: day(-1), kind: 'call', summary: 'E2E Imp stay call' }, { org: 1, date: day(-1), kind: 'email', summary: 'E2E Imp stay email' }],
  });
  await login(page, 'admin');
  await givePermission(page);
  // a file that leaves out most records, and gives the one it has with every other cell empty, imported with Overwrite
  const files = {
    orgs: toCsv([['id', 'name', 'location', 'domains'], [made.orgs[0], 'E2E Imp Stay One', '', '']]),
    contacts: toCsv([['id', 'name', 'organization', 'tags'], [made.contacts[0], 'E2E Imp Stay Person', '', '']]),
    touchpoints: toCsv([['id', 'date', 'kind', 'summary'], [made.touchpoints[0], day(-1), 'call', 'E2E Imp stay call']]),
  };
  for (const kind of ['orgs', 'contacts', 'touchpoints']) {
    const before = await count(request);
    const [, result] = await importFile(page, kind, files[kind], 1);
    expect(result.counts, kind + JSON.stringify(result.rows)).toEqual({ added: 0, updated: 0, skipped: 1, problems: 0 });
    const after = await count(request);
    expect(after[kind]).toBeGreaterThanOrEqual(before[kind]);
  }
  for (const id of made.orgs) expect((await rel(page, 'GET', 'org/' + id)).status()).toBe(200);
  for (const id of made.contacts) expect((await rel(page, 'GET', 'contact/' + id)).status()).toBe(200);
  expect(await panel(page, 'org', made.orgs[0])).toMatchObject({ loc: 'Here' });
  const person = await panel(page, 'contact', made.contacts[0]);
  expect(person).toMatchObject({ org: made.orgs[0], tags: ['E2E Imp stay'] });
  expect((await panel(page, 'org', made.orgs[0])).touchpoints.map((t) => t.id)).toEqual([made.touchpoints[0]]);
  expect((await panel(page, 'org', made.orgs[1])).touchpoints.map((t) => t.id)).toEqual([made.touchpoints[1]]);
});

test('a changed site refuses a stale preview', async ({ page, request }) => {
  const { orgs } = await seed(request, { orgs: [{ name: 'E2E Imp Stale Co', site: 'https://old.test', rel: 'engaged' }] });
  const [id] = orgs;
  await login(page, 'admin');
  await givePermission(page);
  const csv = toCsv([['id', 'name', 'website'], [id, 'E2E Imp Stale Co', 'https://new.test']]);
  const plan = await preview(page, 'orgs', csv, 1);
  expect(plan.rows[0].status).toBe('updated');
  const changed = await rel(page, 'POST', 'org/' + id, { site: 'https://changed.test' });
  expect(changed.status(), await changed.text()).toBe(200);
  const logBefore = await (await request.get(R + 'imp-log?action=rel_import')).json();
  const out = await rel(page, 'POST', 'import', { kind: 'orgs', csv, overwrite: 1, token: plan.token, name: 'stale.csv' });
  expect(out.status()).toBe(409);
  const body = await out.json();
  expect(body.code).toBe('cic_rel_import_changed');
  expect(body.message).toBe('Something changed since the preview. Check the new preview, then import.');
  expect(out.headers()['cache-control']).toContain('no-store, private');
  expect(await panel(page, 'org', id)).toMatchObject({ site: 'https://changed.test' });
  expect(await (await request.get(R + 'imp-log?action=rel_import')).json()).toEqual(logBefore);
});

test('each import is logged', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const csv = toCsv([['name', 'email'], ['E2E Imp Logged One', 'e2e.imp.log1@example.com'], ['E2E Imp Logged Two', 'e2e.imp.log2@example.com']]);
  await importFile(page, 'contacts', csv, 0, 'contacts.csv');
  const [log] = await (await request.get(R + 'imp-log?action=rel_import')).json();
  expect(log).toMatchObject({ action: 'rel_import', detail: 'Contacts, contacts.csv: 2 added, 0 updated, 0 skipped, 0 with problems', actor: 'admin' });
  await importFile(page, 'contacts', csv, 1, 'contacts.csv');
  const [again] = await (await request.get(R + 'imp-log?action=rel_import')).json();
  expect(again.detail).toBe('Contacts, contacts.csv: 0 added, 0 updated, 2 skipped, 0 with problems, overwriting');
});

test('filling one address field keeps the rest of the address', async ({ page, request }) => {
  const { contacts } = await seed(request, { contacts: [{ name: 'E2E Imp Addr', email: 'e2e.imp.addr@example.com' }] });
  const [cid] = contacts;
  await login(page, 'admin');
  await givePermission(page);
  const street = await rel(page, 'POST', 'contact/' + cid, { street: '1 Main St', region: 'IL' });
  expect(street.status(), await street.text()).toBe(200);
  const csv = toCsv([['name', 'email', 'city'], ['', 'e2e.imp.addr@example.com', 'Urbana']]);
  const [plan] = await importFile(page, 'contacts', csv);
  expect(plan.rows[0]).toMatchObject({ status: 'updated', changes: [{ column: 'city', from: '', to: 'Urbana' }] });
  expect((await panel(page, 'contact', cid)).address).toEqual({ street: '1 Main St', city: 'Urbana', region: 'IL', postcode: '', country: '' });
  const [again] = await importFile(page, 'contacts', csv, 1);
  expect(again.rows[0].status).toBe('skipped');
});

test('a new Organization moves the old one into the past Organizations, as the preview shows', async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Imp Past A' }, { name: 'E2E Imp Past B' }, { name: 'E2E Imp Past C' }],
    contacts: [
      { name: 'E2E Imp Mover One', email: 'e2e.imp.move1@example.com', org: 2 },
      { name: 'E2E Imp Mover Two', email: 'e2e.imp.move2@example.com', org: 2 },
      { name: 'E2E Imp Mover Three', email: 'e2e.imp.move3@example.com', org: 2 },
    ],
  });
  const [a, b, c] = made.orgs;
  await login(page, 'admin');
  await givePermission(page);
  for (const cid of made.contacts) {
    const moved = await rel(page, 'POST', 'contact/' + cid, { org: a }); // now at A, and C is a past Organization
    expect(moved.status(), await moved.text()).toBe(200);
    expect((await panel(page, 'contact', cid)).pastOrgs.map((o) => o.id)).toEqual([c]);
  }
  const head = ['name', 'email', 'organization', 'past_organizations'];
  // Overwrite, with the past Organizations given: the file's list is the one kept
  const one = toCsv([head, ['', 'e2e.imp.move1@example.com', 'E2E Imp Past B', 'E2E Imp Past C']]);
  const [p1] = await importFile(page, 'contacts', one, 1);
  expect(p1.rows[0]).toMatchObject({ status: 'updated', changes: [{ column: 'organization', from: 'E2E Imp Past A', to: 'E2E Imp Past B' }] });
  expect(await panel(page, 'contact', made.contacts[0])).toMatchObject({ org: b, pastOrgs: [{ id: c }] });
  expect((await importFile(page, 'contacts', one, 1))[0].rows[0].status).toBe('skipped');
  // Overwrite, with no past Organizations: the save's own list, shown in the preview
  const two = toCsv([head, ['', 'e2e.imp.move2@example.com', 'E2E Imp Past B', '']]);
  const [p2] = await importFile(page, 'contacts', two, 1);
  expect(p2.rows[0].changes).toEqual([
    { column: 'organization', from: 'E2E Imp Past A', to: 'E2E Imp Past B' },
    { column: 'past_organizations', from: 'E2E Imp Past C', to: 'E2E Imp Past A; E2E Imp Past C' },
  ]);
  expect((await panel(page, 'contact', made.contacts[1])).pastOrgs.map((o) => o.id)).toEqual([a, c]);
  expect((await importFile(page, 'contacts', two, 1))[0].rows[0].status).toBe('skipped');
  // without Overwrite the Organization is kept, so nothing changes
  const three = toCsv([head, ['', 'e2e.imp.move3@example.com', 'E2E Imp Past B', 'E2E Imp Past C']]);
  const [p3] = await importFile(page, 'contacts', three);
  expect(p3.rows[0]).toMatchObject({ status: 'skipped', kept: ['organization'] });
  expect(await panel(page, 'contact', made.contacts[2])).toMatchObject({ org: a, pastOrgs: [{ id: c }] });
});

test('a name WordPress stored with &amp; round-trips and resolves', async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Imp Smith Sons', raw_name: 'E2E Imp Smith &amp; Sons' }],
    contacts: [{ name: 'E2E Imp Jo', raw_name: 'E2E Imp Jo &amp; Co' }],
  });
  const [oid] = made.orgs;
  await login(page, 'admin');
  await givePermission(page);
  const orgs = await exportOurs(page, 'orgs');
  expect(orgs).toContain('"E2E Imp Smith & Sons"');
  expect((await preview(page, 'orgs', orgs, 1)).counts).toMatchObject({ updated: 0, problems: 0 });
  const contacts = await exportOurs(page, 'contacts');
  expect(contacts).toContain('"E2E Imp Jo & Co"');
  expect((await preview(page, 'contacts', contacts, 1)).counts).toMatchObject({ updated: 0, problems: 0 });
  // typed with & or as WordPress stores it, the name finds the Organization
  const typed = toCsv([['name', 'email', 'organization'], ['E2E Imp Amp One', 'e2e.imp.amp1@example.com', 'E2E Imp Smith & Sons'], ['E2E Imp Amp Two', 'e2e.imp.amp2@example.com', 'E2E Imp Smith &amp; Sons']]);
  const [plan, done] = await importFile(page, 'contacts', typed);
  expect(plan.counts, JSON.stringify(plan.rows)).toMatchObject({ added: 2, problems: 0 });
  expect((await panel(page, 'contact', done.rows[0].id)).org).toBe(oid);
  const named = toCsv([['id', 'name'], [oid, 'E2E Imp Smith & Sons']]);
  expect((await preview(page, 'orgs', named, 1)).rows[0]).toMatchObject({ status: 'skipped', changes: [] });
  const tps = toCsv([['date', 'kind', 'summary', 'organization', 'contact'], [day(-1), 'call', 'E2E Imp amp call', 'E2E Imp Smith & Sons', 'E2E Imp Jo & Co']]);
  const [tp] = await importFile(page, 'touchpoints', tps);
  expect(tp.rows[0].status, JSON.stringify(tp.rows[0])).toBe('added');
  expect((await preview(page, 'touchpoints', await exportOurs(page, 'touchpoints'))).counts).toMatchObject({ added: 0, problems: 0 });
});

test('a name two records share round-trips on the row about the record, and nowhere new', async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Imp Dup' }, { name: 'E2E Imp Dup' }],
    contacts: [
      { name: 'E2E Imp Dup Person', email: 'e2e.imp.dup@example.com', org: 1 },
      { name: 'E2E Imp Same Name' },
      { name: 'E2E Imp Same Name', email: 'e2e.imp.same@example.com' },
    ],
    touchpoints: [
      { org: 0, contact: 0, date: day(-2), kind: 'meeting', summary: 'E2E Imp dup meeting' },
      { contact: 1, date: day(-2), kind: 'call', summary: 'E2E Imp same name call' },
    ],
  });
  const [dupA, dupB] = made.orgs;
  const [person, noEmail] = made.contacts;
  await login(page, 'admin');
  await givePermission(page);
  // at the first E2E Imp Dup now, so the second is a past Organization: both cells name "E2E Imp Dup"
  const moved = await rel(page, 'POST', 'contact/' + person, { org: dupA });
  expect(moved.status(), await moved.text()).toBe(200);
  expect(await panel(page, 'contact', person)).toMatchObject({ org: dupA, pastOrgs: [{ id: dupB }] });
  const before = await count(request);
  for (const kind of ['orgs', 'contacts', 'touchpoints']) {
    const csv = await exportOurs(page, kind);
    expect(csv).toContain('E2E Imp Dup');
    for (const overwrite of [0, 1]) {
      const [plan, done] = await importFile(page, kind, csv, overwrite);
      const bad = JSON.stringify(plan.rows.filter((r) => r.status !== 'skipped'));
      expect(plan.counts, kind + ' ' + overwrite + ': ' + bad).toMatchObject({ added: 0, updated: 0, problems: 0 });
      expect(done.counts, kind + ' ' + overwrite).toMatchObject({ added: 0, updated: 0, problems: 0 });
    }
  }
  expect(await count(request)).toEqual(before);
  expect(await panel(page, 'contact', person)).toMatchObject({ org: dupA, pastOrgs: [{ id: dupB }] });
  // a touchpoint file without ids: the same touchpoint is found, whichever E2E Imp Dup it names
  const tpHead = ['date', 'kind', 'summary', 'organization', 'contact'];
  const same = toCsv([tpHead, [day(-2), 'Meeting', 'E2E Imp dup meeting', 'E2E Imp Dup', 'e2e.imp.dup@example.com']]);
  expect((await preview(page, 'touchpoints', same)).rows[0]).toMatchObject({ status: 'skipped', matched: 'same', problems: [] });
  // a Contact's name in a touchpoint is looked up among the Contacts with no email
  const named = toCsv([tpHead, [day(-1), 'Call', 'E2E Imp a new call', '', 'E2E Imp Same Name']]);
  const [tp] = await importFile(page, 'touchpoints', named);
  expect(tp.rows[0], JSON.stringify(tp.rows[0])).toMatchObject({ status: 'added', problems: [] });
  const list = await (await request.get(R + 'relp-list?on=contact&id=' + noEmail)).json();
  expect(list.touchpoints.map((t) => t.summary)).toContain('E2E Imp a new call');
  const byName = toCsv([tpHead, [day(-1), 'Call', 'E2E Imp another call', '', 'E2E Imp Dup Person']]);
  expect((await preview(page, 'touchpoints', byName)).rows[0].problems).toEqual(['"E2E Imp Dup Person" has an email here. Use their email to name them.']);
  // a shared name still can't name a record for a new reference
  const fresh = toCsv([['name', 'email', 'organization', 'past_organizations'], ['E2E Imp Dup Newcomer', 'e2e.imp.dup.new@example.com', 'E2E Imp Dup', ''], ['E2E Imp Dup Newcomer Two', 'e2e.imp.dup.new2@example.com', '', 'E2E Imp Dup']]);
  const plan = await preview(page, 'contacts', fresh);
  expect(plan.counts).toMatchObject({ added: 0, problems: 2 });
  for (const row of plan.rows) expect(row.problems).toContain('"E2E Imp Dup" matches 2 Organizations. Use one that\'s unique.');
  // and an existing Contact's row naming it where the record doesn't already have it is a problem too
  const other = toCsv([['id', 'name', 'organization'], [noEmail, 'E2E Imp Same Name', 'E2E Imp Dup']]);
  expect((await preview(page, 'contacts', other)).rows[0].status).toBe('problem');
});

test('a name or tag with < or a typed &amp; is the same on every import', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const orgs = toCsv([['name', 'website'], ['E2E Imp Less A < B', 'https://less.test'], ['E2E Imp Lit Smith &amp; Sons', 'https://lit.test']]);
  const contacts = toCsv([['name', 'email', 'tags'], ['E2E Imp Less Jo < Al', 'e2e.imp.less@example.com', 'E2E Imp x<y; E2E Imp R &amp; D']]);
  const [po] = await importFile(page, 'orgs', orgs, 1);
  expect(po.counts, JSON.stringify(po.rows)).toMatchObject({ added: 2, problems: 0 });
  expect(po.rows.map((r) => r.name)).toEqual(['E2E Imp Less A < B', 'E2E Imp Lit Smith & Sons']);
  const [pc] = await importFile(page, 'contacts', contacts, 1);
  expect(pc.counts, JSON.stringify(pc.rows)).toMatchObject({ added: 1, problems: 0 });
  const before = await count(request);
  for (const overwrite of [0, 1]) {
    for (const [kind, file] of [['orgs', orgs], ['contacts', contacts]]) {
      for (const csv of [file, await exportOurs(page, kind)]) {
        const plan = await preview(page, kind, csv, overwrite);
        expect(plan.counts, kind + ' ' + overwrite + ': ' + JSON.stringify(plan.rows.filter((r) => r.status !== 'skipped'))).toMatchObject({ added: 0, updated: 0, problems: 0 });
      }
    }
  }
  const exported = await exportOurs(page, 'contacts');
  expect(exported).toContain('E2E Imp Less Jo < Al');
  expect(exported).toContain('E2E Imp x<y');
  expect(await count(request)).toEqual(before);
});

test('a student\'s email is a problem, and no Contact is made or given it', async ({ page, request }) => {
  const stu = await request.post(R + 'contact-account', { data: { email: 'e2e.imp.stu@example.com', name: 'E2E Imp Stu Dent', kind: 'student' } });
  expect(stu.ok(), await stu.text()).toBeTruthy();
  const { contacts } = await seed(request, { contacts: [{ name: 'E2E Imp Stu Nomail' }] });
  await login(page, 'admin');
  await givePermission(page);
  const before = await count(request);
  const csv = toCsv([['id', 'name', 'email'], ['', 'E2E Imp Stu New', 'E2E.IMP.STU@example.com'], [contacts[0], 'E2E Imp Stu Nomail', 'e2e.imp.stu@example.com']]);
  const [plan, done] = await importFile(page, 'contacts', csv, 1);
  for (const row of plan.rows) {
    expect(row.status, JSON.stringify(row)).toBe('problem');
    expect(row.problems.join(' ')).toContain('belongs to a student account. Current students can’t be Contacts.');
  }
  expect(done.counts).toEqual({ added: 0, updated: 0, skipped: 0, problems: 2 });
  expect(await count(request)).toEqual(before);
  expect((await panel(page, 'contact', contacts[0])).email).toBe('');
});

// ---------- the Import and export tab ----------

const IO_PAGE = '/wp-admin/admin.php?page=cic-orgs&tab=io';
const fs = require('fs');

/** Opens the Import and export tab as the signed-in admin and waits for it to draw. */
async function openIo(page) {
  await page.goto(IO_PAGE);
  await expect(page.locator('.nav-tab-active')).toHaveText('Import and export');
  await expect(page.locator('#cic-rel-io')).toBeVisible();
  await expect(page.locator('#cic-rel-body')).toBeHidden();
  await expect(page.locator('#cic-io-preview')).toBeVisible();
}

/** Chooses a kind and a file (text as UTF-8 unless it is a Buffer) on the tab. */
async function chooseFile(page, kind, csv, name = 'screen.csv') {
  await page.selectOption('#cic-io-kind', kind);
  await page.setInputFiles('#cic-io-file', { name, mimeType: 'text/csv', buffer: Buffer.isBuffer(csv) ? csv : Buffer.from(csv, 'utf8') });
}

test('the tab shows each kind\'s columns and a template', async ({ page }) => {
  await login(page, 'admin');
  await givePermission(page);
  await openIo(page);
  await expect(page.locator('#cic-rel-io h2')).toHaveText(['Import', 'Export']);
  await page.selectOption('#cic-io-kind', 'contacts');
  const rows = page.locator('#cic-io-cols .cic-rel__guide tbody tr');
  await expect(rows).toHaveCount(COLUMNS.contacts.length);
  for (const [i, name] of COLUMNS.contacts.entries()) await expect(rows.nth(i).locator('td').first().locator('code')).toHaveText(name);
  await expect(rows.nth(1).locator('td').first()).toContainText('(required)');
  await expect(rows.nth(2).locator('td').first()).not.toContainText('(required)');
  await expect(rows.nth(2)).toContainText('Their email. Used to match the Contact.');
  const [download] = await Promise.all([page.waitForEvent('download'), page.getByRole('button', { name: 'Download the template' }).click()]);
  expect(download.suggestedFilename()).toBe('contacts-template.csv');
  const text = fs.readFileSync(await download.path(), 'utf8');
  expect(text).toBe('﻿' + COLUMNS.contacts.join(',') + '\r\n');
  // a kind whose name has a space gets a hyphen in the file name
  await page.selectOption('#cic-io-kind', 'tasks');
  await expect(rows).toHaveCount(COLUMNS.tasks.length);
  await expect(rows.nth(1).locator('td').first()).toContainText('(required)');
  const [tasks] = await Promise.all([page.waitForEvent('download'), page.getByRole('button', { name: 'Download the template' }).click()]);
  expect(tasks.suggestedFilename()).toBe('staff-tasks-template.csv');
});

test('preview, then import, from the screen', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  await openIo(page);
  const csv = toCsv([['name', 'email'], ['E2E Imp Screen One', 'e2e.imp.screen1@example.com'], ['E2E Imp Screen Two', 'e2e.imp.screen2@example.com']]);
  await chooseFile(page, 'contacts', csv, 'people.csv');
  await expect(page.locator('#cic-io-count[role="status"]')).toBeEmpty();
  await page.getByRole('button', { name: 'Preview' }).click();
  await expect(page.locator('#cic-io-out [role="status"]')).toHaveText('2 to add, 0 to update, 0 to skip, 0 with problems');
  // the counts line is the one live region, there before the preview, and focus moves to it
  await expect(page.locator('#cic-rel-io [role="status"]')).toHaveCount(1);
  await expect(page.locator('#cic-io-count')).toBeFocused();
  const table = page.locator('#cic-io-out .cic-rel__plan');
  await expect(table).toContainText('E2E Imp Screen One');
  await expect(table).toContainText('E2E Imp Screen Two');
  const before = await (await request.get(R + 'imp-count')).json();
  await page.getByRole('button', { name: 'Import 2 changes' }).click();
  await expect(page.locator('#cic-io-out [role="status"]')).toHaveText('2 added, 0 updated, 0 skipped, 0 with problems. Logged in the activity log.');
  await expect(page.locator('#cic-io-count')).toBeFocused();
  expect((await (await request.get(R + 'imp-count')).json()).contacts).toBe(before.contacts + 2);
  const [log] = await (await request.get(R + 'imp-log?action=rel_import')).json();
  expect(log.detail).toBe('Contacts, people.csv: 2 added, 0 updated, 0 skipped, 0 with problems');
  // the lists show the new records
  await openTab(page, 'Contacts');
  await page.locator('#cic-rel-q').fill('E2E Imp Screen Two');
  await expect(page.locator('#cic-rel-list .cic-rel__name', { hasText: 'E2E Imp Screen Two' })).toBeVisible();
  // the same file again: nothing to import, and the skipped rows are behind a button
  await openTab(page, 'Import and export');
  await expect(page.locator('#cic-io-preview')).toBeVisible();
  await chooseFile(page, 'contacts', csv, 'people.csv');
  await page.getByRole('button', { name: 'Preview' }).click();
  await expect(page.locator('#cic-io-out [role="status"]')).toHaveText('0 to add, 0 to update, 2 to skip, 0 with problems');
  await expect(page.getByRole('button', { name: 'Import 0 changes' })).toBeDisabled();
  await expect(page.locator('#cic-io-out')).toContainText('Nothing to import.');
  await expect(page.locator('#cic-io-out .cic-rel__plan')).toHaveCount(0);
  await page.getByRole('button', { name: 'Show the 2 skipped rows' }).click();
  await expect(page.locator('#cic-io-out .cic-rel__plan tbody tr')).toHaveCount(2);
});

test('the screen shows refusals beside the inputs, and problems', async ({ page }) => {
  await login(page, 'admin');
  await givePermission(page);
  await openIo(page);
  await page.getByRole('button', { name: 'Preview' }).click();
  await expect(page.locator('#cic-io-file-err')).toHaveText('Choose a CSV file.');
  await chooseFile(page, 'contacts', 'email\r\nx@example.com\r\n');
  await page.getByRole('button', { name: 'Preview' }).click();
  await expect(page.locator('#cic-io-file-err')).toContainText('name');
  await chooseFile(page, 'contacts', toCsv([['name', 'email'], ['E2E Imp Bad Mail', 'not-an-email']]));
  await page.getByRole('button', { name: 'Preview' }).click();
  await expect(page.locator('#cic-io-out [role="status"]')).toHaveText('0 to add, 0 to update, 0 to skip, 1 with problems');
  await expect(page.locator('#cic-io-out .cic-rel__bad')).toHaveCount(1);
  await page.getByRole('button', { name: 'Cancel' }).click();
  await expect(page.locator('#cic-io-out')).toBeEmpty();
});

test('a changed site runs the preview again on the screen', async ({ page, request }) => {
  const { orgs } = await seed(request, { orgs: [{ name: 'E2E Imp Screen Stale', site: 'https://old.test', rel: 'engaged' }] });
  await login(page, 'admin');
  await givePermission(page);
  await openIo(page);
  await chooseFile(page, 'orgs', toCsv([['id', 'name', 'website'], [orgs[0], 'E2E Imp Screen Stale', 'https://new.test']]), 'stale.csv');
  await page.locator('#cic-io-over').check();
  await page.getByRole('button', { name: 'Preview' }).click();
  await expect(page.locator('#cic-io-out .cic-rel__plan')).toContainText('website: https://old.test → https://new.test');
  const changed = await rel(page, 'POST', 'org/' + orgs[0], { site: 'https://changed.test' });
  expect(changed.status()).toBe(200);
  await page.getByRole('button', { name: 'Import 1 change' }).click();
  await expect(page.locator('#cic-io-out .notice')).toHaveText('Something changed since the preview. Check the new preview, then import.');
  await expect(page.locator('#cic-io-out .cic-rel__plan')).toContainText('website: https://changed.test → https://new.test');
  expect(await panel(page, 'org', orgs[0])).toMatchObject({ site: 'https://changed.test' });
});

test('markup in a file shows as text', async ({ page, request }) => {
  // the import cleans a name it writes, so the markup comes from a record already stored with it (as the export test seeds one), and from a cell it keeps as written
  const name = 'E2E Imp Markup Screen <img src=x onerror=alert(1)>';
  const { orgs } = await seed(request, { orgs: [{ name: 'E2E Imp Markup Screen', raw_name: name }] });
  await login(page, 'admin');
  await givePermission(page);
  await openIo(page);
  let dialog = false;
  page.on('dialog', async (d) => {
    dialog = true;
    await d.dismiss();
  });
  await chooseFile(page, 'orgs', toCsv([['id', 'name', 'website'], [orgs[0], name, 'https://example.com'], ['', 'E2E Imp <b>Bold</b> <img src=y onerror=alert(2)>', '<img src=z onerror=alert(3)>']]));
  await page.getByRole('button', { name: 'Preview' }).click();
  const table = page.locator('#cic-io-out .cic-rel__plan');
  await expect(table).toContainText(name);
  await expect(page.locator('#cic-rel-io img, #cic-rel-io b')).toHaveCount(0);
  expect(dialog).toBe(false);
});

test('a Windows-1252 file is read, and the preview says so once', async ({ page }) => {
  await login(page, 'admin');
  await givePermission(page);
  await openIo(page);
  const file = Buffer.from('name;email\r\nE2E Imp Zoë;e2e.imp.zoe.screen@example.com\r\n', 'latin1');
  await chooseFile(page, 'contacts', file, 'excel.csv');
  await page.getByRole('button', { name: 'Preview' }).click();
  const note = "The file wasn't saved as UTF-8, so it was read as Windows-1252. Check accented letters in the preview.";
  await expect(page.locator('#cic-io-out .cic-rel__note')).toHaveText([note]);
  await expect(page.locator('#cic-io-out .cic-rel__plan')).toContainText('E2E Imp Zoë');
  await page.getByRole('button', { name: 'Import 1 change' }).click();
  await expect(page.locator('#cic-io-out [role="status"]')).toHaveText('1 added, 0 updated, 0 skipped, 0 with problems. Logged in the activity log.');
  await openTab(page, 'Contacts');
  await page.locator('#cic-rel-q').fill('E2E Imp Zoë');
  await expect(page.locator('#cic-rel-list .cic-rel__name', { hasText: 'E2E Imp Zoë' })).toBeVisible();
});

test('export from the screen downloads a CSV', async ({ page }) => {
  await login(page, 'admin');
  await givePermission(page);
  await openIo(page);
  for (const [kind, button] of [['orgs', 'Export Organizations'], ['contacts', 'Export Contacts'], ['touchpoints', 'Export touchpoints'], ['tasks', 'Export staff tasks'], ['steps', 'Export plan template steps']]) {
    const [download] = await Promise.all([page.waitForEvent('download'), page.getByRole('button', { name: button }).click()]);
    expect(download.suggestedFilename()).toBe(FILES[kind] + '-' + day(0) + '.csv');
    const text = fs.readFileSync(await download.path(), 'utf8');
    expect(text.replace(/^﻿/, '').split('\r\n')[0]).toBe(COLUMNS[kind].join(','));
  }
});

test('the tab works at phone width', async ({ page }) => {
  await login(page, 'admin');
  await givePermission(page);
  await page.setViewportSize({ width: 390, height: 844 });
  await openIo(page);
  for (const sel of ['#cic-io-kind', '#cic-io-file', '#cic-io-preview', '[data-export="orgs"]']) {
    const box = await page.locator(sel).boundingBox();
    expect(box.x, sel).toBeGreaterThanOrEqual(0);
    expect(box.x + box.width, sel).toBeLessThanOrEqual(390);
  }
  await chooseFile(page, 'contacts', toCsv([['name', 'email', 'phone', 'title'], ['E2E Imp Phone One', 'e2e.imp.phone1@example.com', '+1 217-555-0101', 'Designer with a long title that needs room']]));
  await page.getByRole('button', { name: 'Preview' }).click();
  await expect(page.locator('#cic-io-out .cic-rel__plan')).toContainText('E2E Imp Phone One');
  const wide = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
  expect(wide).toBe(false);
  const box = await page.locator('#cic-io-out .cic-rel__scroll').boundingBox();
  expect(box.x + box.width).toBeLessThanOrEqual(390);
  await expect(page.getByRole('button', { name: 'Import 1 change' })).toBeVisible();
});

// ---------- Staff tasks (phase 6) ----------

/** Makes a task through spec 45's task-make; its ID. */
async function makeTask(request, data) {
  const r = await request.post(R + 'task-make', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return (await r.json()).id;
}

/** A task's stored meta and row, through spec 45's task-get. */
async function getTask(request, id) {
  return (await request.get(`${R}task-get?id=${id}`)).json();
}

/** Exports staff tasks and checks the file name and header: [ a CSV file of only this spec's tasks ("E2E Task …"), their rows by id, how many tasks the whole export has ]. */
async function exportTasks(page) {
  const out = await exportKind(page, 'tasks');
  expect(out.filename).toBe(`staff-tasks-${day(0)}.csv`);
  const rows = parseCsv(out.csv.slice(1));
  expect(rows[0]).toEqual(COLUMNS.tasks);
  const ours = rows.slice(1).filter((r) => r[1].startsWith('E2E Task'));
  return [toCsv([rows[0], ...ours]), Object.fromEntries(ours.map((r) => [Number(r[0]), r])), rows.length - 1];
}

test('staff tasks export and re-import with zero changes', async ({ page, request }) => {
  await request.post(R + 'task-reset');
  await request.post(R + 'imp-reset');
  const made = await seed(request, {
    orgs: [{ name: 'E2E Imp Task Org' }],
    contacts: [{ name: 'E2E Imp Task Person', email: 'e2e.imp.task@example.com', org: 0 }, { name: 'E2E Imp Task Nomail' }],
  });
  const [org] = made.orgs;
  const [person, nomail] = made.contacts;
  const event = (await (await request.post(R + 'task-event', { data: { title: 'Import & Export' } })).json()).id;
  await login(page, 'admin');
  await givePermission(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();

  const repeating = await makeTask(request, { title: 'E2E Task Imp repeating', due: day(3), repeat: { every: 2, unit: 'week', from: 'due' }, notes: 'Call Dana, re: "portfolio"; then\nfollow up' });
  const done = await makeTask(request, { title: 'E2E Task Imp done', due: day(-2), status: 'done' });
  const about = await makeTask(request, { title: 'E2E Task Imp about', due: day(10), repeat: { every: 3, unit: 'month', from: 'done' }, event, org, contact: person });
  const plain = await makeTask(request, { title: 'E2E Task Imp no due <b>bold</b>', contact: nomail, owner: staff.id });
  // the owner stops being staff: the task stays theirs, and their email still round-trips
  expect((await (await request.post(R + 'task-revoke', { data: { id: staff.id } })).json()).ok).toBe(true);

  const [csv, rows, total] = await exportTasks(page);
  expect(Object.keys(rows).map(Number).sort((a, b) => a - b)).toEqual([repeating, done, about, plain]);
  expect(rows[repeating]).toEqual([String(repeating), 'E2E Task Imp repeating', day(3), 'admin@example.com', 'open', 'every 2 weeks', 'Call Dana, re: "portfolio"; then\nfollow up', '', '', '']);
  expect(rows[done]).toEqual([String(done), 'E2E Task Imp done', day(-2), 'admin@example.com', 'done', '', '', '', '', '']);
  expect(rows[about]).toEqual([String(about), 'E2E Task Imp about', day(10), 'admin@example.com', 'open', 'every 3 months from completion', '', 'E2E Task Event Import & Export', 'E2E Imp Task Org', 'e2e.imp.task@example.com']);
  expect(rows[plain]).toEqual([String(plain), 'E2E Task Imp no due <b>bold</b>', '', staff.email, 'open', '', '', '', '', 'E2E Imp Task Nomail']);
  const log = (await (await request.get(R + 'imp-log?action=rel_export')).json())[0];
  expect(log.detail).toBe(`Staff tasks: ${total} rows`);

  const before = (await getTask(request, done)).meta;
  for (const overwrite of [0, 1]) {
    const plan = await preview(page, 'tasks', csv, overwrite);
    expect(plan.counts, JSON.stringify(plan.rows.filter((r) => r.status !== 'skipped'))).toEqual({ added: 0, updated: 0, skipped: 4, problems: 0 });
    expect(plan.rows.every((r) => r.matched === 'id' && r.changes.length === 0 && r.kept.length === 0)).toBe(true);
  }
  // without the id column, each row is the same task (title, due date, Event, Organization and Contact), in any case
  const noIds = toCsv(parseCsv(csv.replace(/E2E Task Imp about/, 'e2e task imp ABOUT')).map((r) => r.slice(1)));
  const same = await preview(page, 'tasks', noIds, 1);
  expect(same.counts, JSON.stringify(same.rows)).toEqual({ added: 0, updated: 0, skipped: 4, problems: 0 });
  expect(same.rows.map((r) => [r.matched, r.id])).toEqual([[ 'same', repeating ], [ 'same', done ], [ 'same', about ], [ 'same', plain ]]);
  // the whole export, everything on the site, adds and changes nothing; and nothing was written
  const all = await preview(page, 'tasks', (await exportKind(page, 'tasks')).csv, 1);
  expect([all.counts.added, all.counts.updated]).toEqual([0, 0]);
  expect((await getTask(request, done)).meta).toEqual(before);
});

test('a tasks file adds tasks, and the same file again changes nothing', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  const file = toCsv([
    ['title', 'due', 'assigned_to', 'status', 'repeat', 'notes'],
    ['E2E Task Imp new plain', '', '', '', '', 'Bring the <script>alert(1)</script> list'],
    ['E2E Task Imp new repeat', day(5), staff.email.toUpperCase(), '', 'Every 2 Weeks', ''],
    ['E2E Task Imp new done', day(-1), '', 'Done', 'every month', ''],
  ]);
  const [plan, result] = await importFile(page, 'tasks', file);
  expect(plan.counts, JSON.stringify(plan.rows)).toEqual({ added: 3, updated: 0, skipped: 0, problems: 0 });
  expect(result.counts).toEqual(plan.counts);
  const [plainId, repeatId, doneId] = result.rows.map((r) => r.id);
  expect(result.rows.every((r) => r.id > 0)).toBe(true);

  const admin = (await getTask(request, plainId)).row.owner;
  const plain = await getTask(request, plainId);
  expect(plain.row).toMatchObject({ title: 'E2E Task Imp new plain', due: '', status: 'open', notes: 'Bring the <script>alert(1)</script> list', repeat: null });
  expect(plain.row.ownerName).not.toBe('A former staff member');
  const repeat = await getTask(request, repeatId);
  expect(repeat.row).toMatchObject({ due: day(5), owner: staff.id, status: 'open', repeat: { every: 2, unit: 'week', from: 'due' } });
  const finished = await getTask(request, doneId);
  expect(finished.row).toMatchObject({ status: 'done', doneOn: day(0), owner: admin, repeat: { every: 1, unit: 'month', from: 'due' } });
  // an imported row marked done is history: no next task
  expect(finished.meta.cic_task_next).toBeUndefined();
  expect(finished.row.next).toBe(0);

  // the same file again: every row is the same task, and skipped
  const [again] = await importFile(page, 'tasks', file);
  expect(again.counts, JSON.stringify(again.rows)).toEqual({ added: 0, updated: 0, skipped: 3, problems: 0 });
  expect(again.rows.map((r) => r.matched)).toEqual(['same', 'same', 'same']);
  const [, rows] = await exportTasks(page);
  expect(Object.values(rows).filter((r) => r[1] === 'E2E Task Imp new done')).toHaveLength(1);

  // finishing a repeating task from a file needs Overwrite, and still makes no next task; none takes the repeat off
  const finish = toCsv([['id', 'title', 'status', 'repeat'], [String(repeatId), '', 'done', ''], [String(doneId), '', '', 'none']]);
  const kept = await preview(page, 'tasks', finish);
  expect(kept.counts).toEqual({ added: 0, updated: 0, skipped: 2, problems: 0 });
  expect(kept.rows.map((r) => r.kept)).toEqual([['status'], ['repeat']]);
  const [over, done] = await importFile(page, 'tasks', finish, 1);
  expect(over.rows.map((r) => r.changes)).toEqual([[{ column: 'status', from: 'open', to: 'done' }], [{ column: 'repeat', from: 'every month', to: 'none' }]]);
  expect(done.counts).toEqual({ added: 0, updated: 2, skipped: 0, problems: 0 });
  const nowDone = await getTask(request, repeatId);
  expect(nowDone.row).toMatchObject({ status: 'done', doneOn: day(0), next: 0 });
  expect(nowDone.meta.cic_task_next).toBeUndefined();
  expect((await getTask(request, doneId)).row.repeat).toBeNull();
  expect((await importFile(page, 'tasks', finish, 1))[0].counts.skipped).toBe(2);
});

test('a repeat in a row with no due cell is judged against the task\'s due date', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const id = await makeTask(request, { title: 'E2E Task Imp repeat only', due: day(4) });

  // the task doesn't repeat, so a repeat fills without Overwrite
  const fill = toCsv([['id', 'title', 'repeat'], [String(id), '', 'every 2 weeks']]);
  const [plan, result] = await importFile(page, 'tasks', fill);
  expect(plan.rows[0].changes, JSON.stringify(plan.rows)).toEqual([{ column: 'repeat', from: '', to: 'every 2 weeks' }]);
  expect(plan.rows[0].problems).toEqual([]);
  expect(result.counts).toEqual({ added: 0, updated: 1, skipped: 0, problems: 0 });
  expect((await getTask(request, id)).row).toMatchObject({ due: day(4), repeat: { every: 2, unit: 'week', from: 'due' } });

  // now it repeats: a different repeat is kept without Overwrite, and replaces it with Overwrite
  const change = toCsv([['id', 'title', 'repeat'], [String(id), '', 'every month from completion']]);
  const kept = await preview(page, 'tasks', change);
  expect(kept.counts).toEqual({ added: 0, updated: 0, skipped: 1, problems: 0 });
  expect(kept.rows[0].kept).toEqual(['repeat']);
  const [over, done] = await importFile(page, 'tasks', change, 1);
  expect(over.rows[0].changes).toEqual([{ column: 'repeat', from: 'every 2 weeks', to: 'every month from completion' }]);
  expect(done.counts).toEqual({ added: 0, updated: 1, skipped: 0, problems: 0 });
  expect((await getTask(request, id)).row.repeat).toEqual({ every: 1, unit: 'month', from: 'done' });

  // a task with no due date still can't repeat
  const undated = await makeTask(request, { title: 'E2E Task Imp repeat undated' });
  const refused = await preview(page, 'tasks', toCsv([['id', 'title', 'repeat'], [String(undated), '', 'every week']]));
  expect(refused.rows[0].problems).toEqual(['A repeating task needs a due date.']);
});

test('a task row\'s problems', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const outsider = await (await request.post(R + 'task-staff', { data: { manage: false } })).json();
  const [, , totalBefore] = await exportTasks(page);
  const file = toCsv([
    ['title', 'due', 'assigned_to', 'status', 'repeat', 'event'],
    ['E2E Task Imp not staff', '', outsider.email, '', '', ''],
    ['E2E Task Imp no due', '', '', '', 'every 2 weeks', ''],
    ['E2E Task Imp no event', '', '', '', '', 'E2E Task Event Nowhere'],
    ['E2E Task Imp fortnightly', day(3), '', '', 'fortnightly', ''],
    ['E2E Task Imp finished', '', '', 'finished', '', ''],
    ['E2E Task Imp too often', day(3), '', '', 'every 60 weeks', ''],
    ['', day(3), '', '', '', ''],
    ['E2E Task Imp fine', '', '', '', '', ''],
  ]);
  const [plan, result] = await importFile(page, 'tasks', file);
  expect(plan.counts).toEqual({ added: 1, updated: 0, skipped: 0, problems: 7 });
  expect(plan.rows.map((r) => r.problems)).toEqual([
    [`assigned_to: ${outsider.email} isn't a staff account with Manage relationships.`],
    ['A repeating task needs a due date.'],
    ['No Event named "E2E Task Event Nowhere" here. Use its exact title.'],
    ['repeat: use every 2 weeks, every month, or none.'],
    ['status: use open or done.'],
    ['Repeat every 1 to 52 weeks or months.'],
    ['Give the task a title.'],
    [],
  ]);
  expect(result.counts).toEqual(plan.counts);
  const [, rows, totalAfter] = await exportTasks(page);
  expect(totalAfter).toBe(totalBefore + 1);
  expect(Object.values(rows).map((r) => r[1])).toContain('E2E Task Imp fine');
  expect(Object.values(rows).map((r) => r[1])).not.toContain('E2E Task Imp not staff');
  // an Event two Events share is a problem too, and an id that isn't a task
  await request.post(R + 'task-event', { data: { title: 'Twin' } });
  await request.post(R + 'task-event', { data: { title: 'Twin' } });
  const twin = await preview(page, 'tasks', toCsv([['id', 'title', 'event'], ['', 'E2E Task Imp twin', 'e2e task event twin'], ['999999999', 'E2E Task Imp gone', '']]));
  expect(twin.rows.map((r) => r.problems)).toEqual([
    ['"e2e task event twin" matches 2 Events. Use one that\'s unique.'],
    ['No task has id 999999999 here. Leave id empty to add it.'],
  ]);
});

// Plan template steps (phase 7): a Plan template's steps, one to a row, so templates can move from another system.
// Templates are named "E2E Plan …" and made through spec 46's plan-tpl; spec 46's plan-reset deletes them (and runs
// task-reset, for the staff accounts).
test.describe('plan template steps', () => {
  test.beforeAll(async ({ request }) => {
    await request.post(R + 'plan-reset');
  });
  test.afterAll(async ({ request }) => {
    await request.post(R + 'plan-reset');
  });

  /** A template through plan-tpl ("E2E Plan {title}"): its ID. */
  async function makeTemplate(request, title, steps) {
    const r = await request.post(R + 'plan-tpl', { data: { title, steps } });
    expect(r.ok(), await r.text()).toBeTruthy();
    return (await r.json()).id;
  }

  /** A template as cic_plan_template() reads it. */
  async function getTemplate(request, id) {
    const r = await request.get(`${R}plan-tpl?id=${id}`);
    expect(r.ok(), await r.text()).toBeTruthy();
    return r.json();
  }

  test('a tasks file can\'t move a plan step to another Event', async ({ page, request }) => {
    await login(page, 'admin');
    await givePermission(page);
    const tpl = await makeTemplate(request, 'Stays', [{ title: 'E2E Plan imp step', offset: -3 }]);
    const ev = (await (await request.post(R + 'plan-event', { data: { title: 'Imp stays', start: '2027-04-10' } })).json()).id;
    await request.post(R + 'plan-event', { data: { title: 'Imp stays other', start: '2027-04-11' } });
    const started = await rel(page, 'POST', 'plans', { template: tpl, event: ev });
    expect(started.status(), await started.text()).toBe(201);
    const step = (await started.json()).tasks[0].id;
    const elsewhere = toCsv([['id', 'title', 'event'], [String(step), '', 'E2E Plan Event Imp stays other']]);
    // with Overwrite, another Event is a problem; without, it is kept, as for any filled cell
    const moved = await preview(page, 'tasks', elsewhere, 1);
    expect(moved.rows[0].problems).toEqual(['This step belongs to a plan, so it stays with its Event or Expo.']);
    expect(moved.counts).toMatchObject({ updated: 0, problems: 1 });
    const kept = await preview(page, 'tasks', elsewhere);
    expect(kept.rows[0]).toMatchObject({ problems: [], kept: ['event'] });
    // its own Event is no change at all
    const same = await preview(page, 'tasks', toCsv([['id', 'title', 'event'], [String(step), '', 'E2E Plan Event Imp stays']]), 1);
    expect(same.rows[0]).toMatchObject({ problems: [], changes: [] });
    expect((await getTask(request, step)).row.event).toBe(ev);
  });

  /** Exports plan template steps: [ a CSV file of the steps of the templates named in names (in the export's order), all rows ]. */
  async function exportSteps(page, names) {
    const out = await exportKind(page, 'steps');
    expect(out.filename).toBe(`${FILES.steps}-${day(0)}.csv`);
    const rows = parseCsv(out.csv.slice(1));
    expect(rows[0]).toEqual(COLUMNS.steps);
    for (const r of rows) expect(r.length).toBe(COLUMNS.steps.length);
    return [toCsv([rows[0], ...rows.slice(1).filter((r) => names.includes(r[1]))]), rows.slice(1)];
  }

  test('plan template steps round-trip', async ({ page, request }) => {
    await login(page, 'admin');
    await givePermission(page);
    const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
    const id = await makeTemplate(request, 'Round', [
      { title: 'Book the room, early', offset: -14, owner: staff.id, notes: 'Ask for "the big one"\nand chairs', checklist: ['Call facilities', 'Confirm <b>AV</b>'], links: [{ url: 'https://example.com/rooms', label: 'Room form' }], check: 'reg_open' },
      { title: '=SUM(1) send reminders', offset: 0, links: [{ url: 'https://example.com/list', label: '' }] },
      { title: 'Thank the hosts' },
    ]);
    const before = await getTemplate(request, id);
    expect(before.steps).toHaveLength(3);
    const ids = before.steps.map((s) => `${id}-${s.key}`);

    const [csv, all] = await exportSteps(page, ['E2E Plan Round']);
    const ours = parseCsv(csv).slice(1);
    // one row per step, in the template's order, every value in the form an import takes (formulas made safe, numbers not)
    expect(ours).toEqual([
      [ids[0], 'E2E Plan Round', 'Book the room, early', '-14', staff.email, 'Ask for "the big one"\nand chairs', 'Call facilities; Confirm <b>AV</b>', 'https://example.com/rooms Room form', 'Registration opens'],
      [ids[1], 'E2E Plan Round', "'=SUM(1) send reminders", '0', '', '', '', 'https://example.com/list', ''],
      [ids[2], 'E2E Plan Round', 'Thank the hosts', '', '', '', '', '', ''],
    ]);
    // templates come by name
    const names = all.map((r) => r[1].toLowerCase());
    expect(names).toEqual([...names].sort());
    const log = (await (await request.get(R + 'imp-log?action=rel_export')).json())[0];
    expect(log.detail).toBe(`Plan template steps: ${all.length} rows`);

    for (const overwrite of [0, 1]) {
      const plan = await preview(page, 'steps', csv, overwrite);
      expect(plan.counts, JSON.stringify(plan.rows)).toEqual({ added: 0, updated: 0, skipped: 3, problems: 0 });
      expect(plan.rows.map((r) => [r.matched, r.id, r.changes.length, r.kept.length])).toEqual(ids.map((i) => ['id', i, 0, 0]));
    }
    // importing it, twice, changes nothing
    for (let i = 0; i < 2; i++) {
      const [plan, result] = await importFile(page, 'steps', csv, 1);
      expect(plan.counts).toEqual({ added: 0, updated: 0, skipped: 3, problems: 0 });
      expect(result.counts).toEqual(plan.counts);
      expect(await getTemplate(request, id)).toEqual(before);
    }
    // without ids each row is the step with its template's name and title, in any case
    const noIds = toCsv(parseCsv(csv.replace(/Thank the hosts/, 'THANK  the hosts')).map((r) => r.slice(1)));
    const same = await preview(page, 'steps', noIds, 1);
    expect(same.counts, JSON.stringify(same.rows)).toEqual({ added: 0, updated: 0, skipped: 3, problems: 0 });
    expect(same.rows.map((r) => [r.matched, r.id])).toEqual(ids.map((i) => ['name', i]));
    // the whole export, every template on the site, adds and changes nothing
    const whole = await preview(page, 'steps', (await exportKind(page, 'steps')).csv, 1);
    expect([whole.counts.added, whole.counts.updated, whole.counts.problems]).toEqual([0, 0, 0]);
    expect(await getTemplate(request, id)).toEqual(before);
  });

  test('importing steps makes a template', async ({ page, request }) => {
    await login(page, 'admin');
    await givePermission(page);
    const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
    const head = ['template', 'title', 'days_from_event', 'assigned_to', 'notes', 'checklist', 'links', 'ticks_when'];
    const file = toCsv([
      head,
      ['E2E Plan Imported', 'Book the room', '-30', '', '', 'Call facilities; Confirm AV', 'https://example.com/rooms Room form; https://example.com/av', 'Registration opens'],
      ['e2e plan  IMPORTED', 'Send reminders', '-2', staff.email.toUpperCase(), 'Use the list', '', '', 'reviewers'],
      ['E2E Plan Imported', 'Half a day', '2.5', '', '', '', '', ''],
    ]);
    const [plan, result] = await importFile(page, 'steps', file);
    expect(plan.counts, JSON.stringify(plan.rows)).toEqual({ added: 2, updated: 0, skipped: 0, problems: 1 });
    expect(plan.rows.map((r) => r.problems)).toEqual([[], [], ['days_from_event: use a whole number from -730 to 730, such as -14.']]);
    expect(result.counts).toEqual(plan.counts);
    const [first, second] = result.rows.map((r) => r.id);
    const tpl = Number(first.split('-')[0]);
    expect(Number(second.split('-')[0])).toBe(tpl);

    // one template, with both steps in file order; the row with a problem wasn't written
    const made = await getTemplate(request, tpl);
    expect(made.title).toBe('E2E Plan Imported');
    expect(made.steps.map((s) => `${tpl}-${s.key}`)).toEqual([first, second]);
    expect(made.steps).toEqual([
      { key: made.steps[0].key, title: 'Book the room', offset: -30, owner: 0, notes: '', checklist: ['Call facilities', 'Confirm AV'], links: [{ url: 'https://example.com/rooms', label: 'Room form' }, { url: 'https://example.com/av', label: '' }], check: 'reg_open' },
      { key: made.steps[1].key, title: 'Send reminders', offset: -2, owner: staff.id, notes: 'Use the list', checklist: [], links: [], check: 'reviewers' },
    ]);
    const [, all] = await exportSteps(page, []);
    expect(all.filter((r) => r[1] === 'E2E Plan Imported')).toHaveLength(2);

    // the same file again: both steps are found by template and title, and nothing is added
    const [again] = await importFile(page, 'steps', file);
    expect(again.counts).toEqual({ added: 0, updated: 0, skipped: 2, problems: 1 });
    expect(again.rows.slice(0, 2).map((r) => [r.matched, r.id])).toEqual([['name', first], ['name', second]]);
    expect(await getTemplate(request, tpl)).toEqual(made);

    // a fixed row adds the step at the end; a different value fills nothing without Overwrite, and replaces it with it
    const more = toCsv([head, ['E2E Plan Imported', 'Half a day', '3', '', '', '', '', ''], ['E2E Plan Imported', 'Send reminders', '-5', '', '', 'Print the list', '', '']]);
    const kept = await preview(page, 'steps', more);
    expect(kept.rows.map((r) => [r.status, r.kept])).toEqual([['added', []], ['updated', ['days_from_event']]]);
    expect(kept.rows[1].changes).toEqual([{ column: 'checklist', from: '', to: 'Print the list' }]);
    const [over, done] = await importFile(page, 'steps', more, 1);
    expect(over.rows[1].changes).toEqual([{ column: 'days_from_event', from: '-2', to: '-5' }, { column: 'checklist', from: '', to: 'Print the list' }]);
    expect(done.counts).toEqual({ added: 1, updated: 1, skipped: 0, problems: 0 });
    const after = await getTemplate(request, tpl);
    expect(after.steps.map((s) => [s.title, s.offset, s.checklist, s.owner])).toEqual([
      ['Book the room', -30, ['Call facilities', 'Confirm AV'], 0],
      ['Send reminders', -5, ['Print the list'], staff.id],
      ['Half a day', 3, [], 0],
    ]);
    expect(after.steps.slice(0, 2).map((s) => s.key)).toEqual(made.steps.map((s) => s.key));
  });

  test('a step row\'s problems', async ({ page, request }) => {
    await login(page, 'admin');
    await givePermission(page);
    const outsider = await (await request.post(R + 'task-staff', { data: { manage: false } })).json();
    const id = await makeTemplate(request, 'Problems', [{ title: 'Only step' }]);
    await makeTemplate(request, 'Elsewhere', [{ title: 'Its own step' }]);
    const before = await getTemplate(request, id);
    const key = before.steps[0].key;
    const file = toCsv([
      ['id', 'template', 'title', 'assigned_to', 'links', 'ticks_when'],
      ['', 'E2E Plan Problems', 'Not staff', outsider.email, '', ''],
      ['', 'E2E Plan Problems', 'Bad link', '', 'javascript:alert(1) Click', ''],
      ['', 'E2E Plan Problems', 'Bad check', '', '', 'When it rains'],
      ['', 'E2E Plan Problems', '', '', '', ''],
      ['', '', 'No template', '', '', ''],
      [`${id}-zzzzzzzz`, '', 'Gone', '', '', ''],
      [`${id}-${key}`, 'E2E Plan Elsewhere', '', '', '', ''],
    ]);
    const [plan, result] = await importFile(page, 'steps', file, 1);
    expect(plan.counts).toEqual({ added: 0, updated: 0, skipped: 0, problems: 7 });
    expect(plan.rows.map((r) => r.problems)).toEqual([
      [`assigned_to: ${outsider.email} isn't a staff account with Manage relationships.`],
      ['links: use web addresses that start with http:// or https://.'],
      ['ticks_when: use Registration opens, Exhibitors are confirmed or Reviewers are confirmed, or leave it empty.'],
      ['Give the step a title.'],
      ['template: name the template the step is in.'],
      [`No step has id ${id}-zzzzzzzz here. Leave id empty to add it.`],
      ['template: this step is in "E2E Plan Problems". A step can\'t move to another template.'],
    ]);
    expect(result.counts).toEqual(plan.counts);
    expect(await getTemplate(request, id)).toEqual(before);
  });

  test('a template keeps a step owner who left staff', async ({ page, request }) => {
    await login(page, 'admin');
    await givePermission(page);
    const gone = await (await request.post(R + 'task-staff', { data: {} })).json();
    const id = await makeTemplate(request, 'Former', [{ title: 'Theirs', owner: gone.id }, { title: 'Open', notes: 'Before' }]);
    expect((await (await request.post(R + 'task-revoke', { data: { id: gone.id } })).json()).ok).toBe(true);
    try {
      const before = await getTemplate(request, id);
      // the export re-imports unchanged, the former owner's email included
      const [csv] = await exportSteps(page, ['E2E Plan Former']);
      expect(parseCsv(csv)[1][4]).toBe(gone.email);
      expect((await preview(page, 'steps', csv, 1)).counts).toEqual({ added: 0, updated: 0, skipped: 2, problems: 0 });
      // (a) a steps file adds a step to the template
      const file = toCsv([['template', 'title', 'notes'], ['E2E Plan Former', 'Added', 'From a file']]);
      const [plan, result] = await importFile(page, 'steps', file);
      expect(plan.counts, JSON.stringify(plan.rows)).toEqual({ added: 1, updated: 0, skipped: 0, problems: 0 });
      expect(result.counts, JSON.stringify(result.rows)).toEqual(plan.counts);
      const added = await getTemplate(request, id);
      expect(added.steps.map((s) => [s.title, s.owner])).toEqual([['Theirs', gone.id], ['Open', 0], ['Added', 0]]);
      // (b) the template route saves another step's notes, keeping the owner
      const steps = added.steps.map((s) => (s.title === 'Open' ? { ...s, notes: 'After' } : s));
      const r = await rel(page, 'POST', 'templates/' + id, { steps });
      expect(r.status(), await r.text()).toBe(200);
      const saved = await getTemplate(request, id);
      expect(saved.steps.map((s) => [s.key, s.owner, s.notes])).toEqual(added.steps.map((s) => [s.key, s.owner, s.title === 'Open' ? 'After' : s.notes]));
      expect(saved.steps[0].key).toBe(before.steps[0].key);
      // a new step or a changed owner still has to be staff
      const bad = await rel(page, 'POST', 'templates/' + id, { steps: [...saved.steps, { title: 'Also theirs', owner: gone.id }] });
      expect(bad.status()).toBe(400);
      expect((await bad.json()).data.fields.steps).toBe('Choose a staff member with Manage relationships.');
      const moved = await rel(page, 'POST', 'templates/' + id, { steps: saved.steps.map((s) => (s.title === 'Open' ? { ...s, owner: gone.id } : s)) });
      expect(moved.status()).toBe(400);
      expect(await getTemplate(request, id)).toEqual(saved);
    } finally {
      expect((await (await request.post(R + 'task-revoke', { data: { id: gone.id, manage: true } })).json()).ok).toBe(true);
    }
  });

  test('a template has at most 100 steps, in the preview too', async ({ page, request }) => {
    await login(page, 'admin');
    await givePermission(page);
    const id = await makeTemplate(request, 'Full', Array.from({ length: 98 }, (_, i) => ({ title: `Step ${i + 1}` })));
    const file = toCsv([['template', 'title'], ['E2E Plan Full', 'Step 99'], ['E2E Plan Full', 'Step 100'], ['E2E Plan Full', 'Step 101'], ['E2E Plan Full', 'Step 1']]);
    const [plan, result] = await importFile(page, 'steps', file);
    expect(plan.rows.map((r) => [r.status, r.problems])).toEqual([
      ['added', []],
      ['added', []],
      ['problem', ['A template can have at most 100 steps.']],
      ['skipped', []],
    ]);
    expect(result.counts).toEqual(plan.counts);
    expect((await getTemplate(request, id)).steps).toHaveLength(100);
  });

  test('a step row\'s name keeps every character', async ({ page }) => {
    await login(page, 'admin');
    await givePermission(page);
    const plan = await preview(page, 'steps', toCsv([['template', 'title'], ['E2E Plan Menú', ''], ['', 'Café'], ['E2E Plan Menú', 'Déjà vu']]));
    expect(plan.rows.map((r) => r.name)).toEqual(['E2E Plan Menú', 'Café', 'E2E Plan Menú › Déjà vu']);
  });
});
