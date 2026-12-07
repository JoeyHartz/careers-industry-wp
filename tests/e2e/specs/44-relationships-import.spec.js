// Import and export on the Relationships page: Organizations, Contacts and touchpoints as CSV files, for staff with
// Manage relationships only. Serial; the helper route imp-reset deletes every record this spec makes (seeded through
// spec 43's relp-seed, or named "E2E Imp …"), takes Manage relationships from the admin and turns the module back on.
// Spec 42's contact-reset runs too, for the connected Contact the import tests make with its contact-account.
const { test, expect } = require('@playwright/test');
const { login, restNonce, day } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REL = '/wp-json/ci/v1/rel/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=perms';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'imp-reset');
  await request.post(R + 'contact-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'imp-reset');
  await request.post(R + 'contact-reset');
});

/** Tick Manage relationships for the signed-in admin on Settings › Permissions (as spec 43 does). */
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
};
const FILES = { orgs: 'organizations', contacts: 'contacts', touchpoints: 'touchpoints' };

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
    expect(body.data.fields.kind).toBe('Choose what the file holds: Organizations, Contacts or Touchpoints.');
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
  // a draft Contact is on the Relationships page, so it is in the export too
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
