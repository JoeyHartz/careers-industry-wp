// The Organizations list and its pages (the Relationships app): touchpoints and notes, staff's record of what happened with an Organization or a Contact,
// never public. Serial; the helper route relp-reset deletes every record this spec makes (marked cic_e2e_relp) and every
// touchpoint and note about them, takes Manage relationships from the admin and turns the module back on. The connected
// Contact test uses spec 42's contact-make and contact-account, and the Member spec 41's rel-link, so their resets run too.
const { test, expect } = require('@playwright/test');
const { login, restNonce, day } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'relp-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'relp-reset');
  await request.post(R + 'contact-reset');
  await request.post(R + 'rel-reset');
});

/** Tick Manage relationships for the signed-in admin on Settings › Administration (as spec 42 does). */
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

test('touchpoints and notes are on no public page', async ({ page, request }) => {
  const SUMMARY = 'Zanzibar quokka lunch';
  const NOTE = 'Zanzibar quokka note';
  await seed(request, {
    orgs: [{ name: 'E2E Relp Quokka Ltd' }],
    touchpoints: [{ org: 0, date: '', kind: 'meeting', summary: SUMMARY }],
    notes: [{ org: 0, text: NOTE }],
  });

  // signed out: no page, feed, sitemap or search has them
  for (const url of ['/?s=Zanzibar', '/?post_type=ci_touchpoint', '/?post_type=ci_rel_note', '/feed/?post_type=ci_touchpoint', '/feed/?post_type=ci_rel_note', '/wp-sitemap.xml']) {
    const text = await (await request.get(url)).text();
    expect(text, url).not.toContain(SUMMARY);
    expect(text, url).not.toContain(NOTE);
    // the search page repeats the word searched for, so there only the whole text is looked for
    if (!url.startsWith('/?s=')) expect(text, url).not.toContain('Zanzibar');
  }
  for (const url of ['/wp-sitemap-posts-ci_touchpoint-1.xml', '/wp-sitemap-posts-ci_rel_note-1.xml']) {
    expect((await request.get(url)).status(), url).toBe(404);
  }
  expect((await request.get('/wp-json/wp/v2/ci_touchpoint')).status()).toBe(404);
  expect((await request.get('/wp-json/wp/v2/ci_rel_note')).status()).toBe(404);
  expect(await (await request.get('/wp-json/wp/v2/search?search=Zanzibar')).json()).toEqual([]);

  // a student's own data doesn't have them
  await login(page, 'student');
  const me = await page.request.get('/wp-json/ci/v1/me', { headers: { 'X-WP-Nonce': await restNonce(page) } });
  expect(me.status()).toBe(200);
  expect(await me.text()).not.toContain('Zanzibar');
});

// staff's text as written: markup, an email in angle brackets, a less-than sign, an ampersand and %xx all stay; CRLF becomes LF
const AS_WRITTEN = 'Emailed Dana <dana@acme.com>: budget under <5k, AT&T & a%20b';
const NOTE_SENT = 'The studio is moving\r\n<b>soon</b>';
const NOTE_KEPT = 'The studio is moving\n<b>soon</b>';

test("an Erasure of a Contact removes its touchpoints and notes, and keeps the Organization's other ones", async ({ request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Relp Erase Org' }],
    contacts: [{ name: 'E2E Relp Erin', email: 'e2e.relp.erase@example.com', org: 0 }],
    touchpoints: [
      { org: 0, contact: 0, date: '', kind: 'call', summary: 'Called Erin about the fair' },
      { org: 0, date: '', kind: 'email', summary: AS_WRITTEN },
    ],
    notes: [{ contact: 0, text: 'Erin prefers mornings' }, { org: 0, text: NOTE_SENT }],
  });
  const [oid] = made.orgs;
  const [cid] = made.contacts;
  const [both, orgOnly] = made.touchpoints;

  // before: the Contact's touchpoint shows on both, and a touchpoint given the Organization only stays on it
  let org = await (await request.get(`${R}relp-list?on=org&id=${oid}`)).json();
  expect(org.touchpoints.map((t) => t.id).sort()).toEqual([both, orgOnly].sort());
  const contact = await (await request.get(`${R}relp-list?on=contact&id=${cid}`)).json();
  expect(contact.touchpoints.map((t) => t.id)).toEqual([both]);
  expect(contact.notes.map((n) => n.text)).toEqual(['Erin prefers mornings']);
  expect(org.notes.map((n) => n.text)).toEqual([NOTE_KEPT]);

  const erased = await request.post(R + 'relp-erase', { data: { email: 'e2e.relp.erase@example.com' } });
  expect(erased.ok()).toBeTruthy();
  expect((await erased.json()).items_removed).toBe(true);

  org = await (await request.get(`${R}relp-list?on=org&id=${oid}`)).json();
  expect(org.touchpoints.map((t) => t.id)).toEqual([orgOnly]);
  expect(org.touchpoints[0].summary).toBe(AS_WRITTEN);
  expect(org.notes.map((n) => n.text)).toEqual([NOTE_KEPT]);
  const after = await (await request.get(`${R}relp-list?on=contact&id=${cid}`)).json();
  expect(after).toEqual({ touchpoints: [], notes: [] });
});

test("deleting a Contact for good deletes its own touchpoints and notes, and keeps the Organization's", async ({ request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Relp Gone Org' }],
    contacts: [{ name: 'E2E Relp Gone Person', email: 'e2e.relp.gone@example.com' }],
    touchpoints: [
      { contact: 0, date: '', kind: 'call', summary: 'E2E Relp only about the person' },
      { org: 0, contact: 0, date: '', kind: 'meeting', summary: 'E2E Relp about both' },
    ],
    notes: [{ contact: 0, text: 'E2E Relp note about the person' }, { org: 0, contact: 0, text: 'E2E Relp note about both' }],
  });
  const [oid] = made.orgs;
  const [cid] = made.contacts;
  const [alone, both] = made.touchpoints;
  const before = await (await request.get(`${R}relp-list?on=contact&id=${cid}`)).json();
  expect(before.touchpoints.map((t) => t.id).sort()).toEqual([alone, both].sort());
  expect(before.notes).toHaveLength(2);

  const gone = await request.post(R + 'relp-force-delete', { data: { id: cid } });
  expect(await gone.json()).toEqual({ ok: true });

  // the ones about the Contact alone are gone; nothing can find them any more
  expect(await (await request.get(`${R}relp-list?on=contact&id=${cid}`)).json()).toEqual({
    touchpoints: [expect.objectContaining({ id: both })],
    notes: [expect.objectContaining({ text: 'E2E Relp note about both' })],
  });
  // the Organization keeps its touchpoint and note, naming "a deleted Contact"
  const org = await (await request.get(`${R}relp-list?on=org&id=${oid}`)).json();
  expect(org.touchpoints.map((t) => [t.id, t.contactName])).toEqual([[both, 'a deleted Contact']]);
  expect(org.notes.map((n) => n.text)).toEqual(['E2E Relp note about both']);
  // one contact_deleted row stands for them
  const log = await (await request.get(`${R}relp-log?subject=${cid}`)).json();
  expect(log[0]).toMatchObject({ action: 'contact_deleted', detail: 'E2E Relp Gone Person' });
  expect(log.filter((x) => /^(touchpoint|note)_deleted$/.test(x.action))).toEqual([]);
});

// ---------- The staff routes (ci/v1/rel/…) ----------
const REL = '/wp-json/ci/v1/rel/';

/** A request to a ci/v1/rel/ route as whoever page is signed in as. */
async function rel(page, method, path, data) {
  const opts = { method, headers: { 'X-WP-Nonce': await restNonce(page) }, failOnStatusCode: false };
  if (data !== undefined) opts.data = data;
  return page.request.fetch(REL + path, opts);
}

test('the relationship routes refuse anyone without Manage relationships; an Administrator reads the list and an Organization without them', async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Relp Secret Org' }],
    contacts: [{ name: 'E2E Relp Secret Person', email: 'e2e.relp.secret@example.com', org: 0 }],
    touchpoints: [{ org: 0, date: '', kind: 'call', summary: 'Secret call summary' }],
    notes: [{ org: 0, text: 'Secret note text' }],
  });
  const [oid] = made.orgs;
  const [tid] = made.touchpoints;
  const reads = [
    ['GET', 'index'],
    ['GET', `org/${oid}`],
  ];
  const writes = [
    ['POST', 'touchpoints', { org: oid, kind: 'call', summary: 'Should not save' }],
    ['DELETE', `touchpoints/${tid}`],
    ['POST', 'notes', { org: oid, text: 'Should not save' }],
  ];
  const secrets = ['E2E Relp Secret', 'Secret call summary', 'Secret note text', 'e2e.relp.secret'];
  const refuse = async (who, call, status, code, routes = [...reads, ...writes]) => {
    for (const [method, path, data] of routes) {
      const r = await call(method, path, data);
      const text = await r.text();
      expect(r.status(), `${who} ${method} ${path}`).toBe(status);
      expect(JSON.parse(text).code, `${who} ${method} ${path}`).toBe(code);
      for (const s of secrets) expect(text, `${who} ${method} ${path}`).not.toContain(s);
    }
  };

  await refuse('signed out', (method, path, data) => request.fetch(REL + path, { method, data, failOnStatusCode: false }), 401, 'rest_forbidden');
  for (const who of ['student', 'editor']) {
    await login(page, who);
    await refuse(who, (m, p, d) => rel(page, m, p, d), 403, 'cic_rel_forbidden');
  }
  // an Administrator without it reads the Organizations list and an Organization's page, with nothing about relationships
  const plain = async (who) => {
    await refuse(who, (m, p, d) => rel(page, m, p, d), 403, 'cic_rel_forbidden', writes);
    const index = await rel(page, 'GET', 'index');
    expect(index.status(), who).toBe(200);
    const d = await index.json();
    expect(d.full, who).toBe(false);
    expect(d.contacts, who).toEqual([]);
    const row = d.orgs.find((o) => o.id === oid);
    expect(Object.keys(row).sort(), who).toEqual(['domains', 'find', 'id', 'jobs', 'listed', 'loc', 'members', 'name', 'props', 'site', 'strip', 'type']);
    const org = await rel(page, 'GET', `org/${oid}`);
    expect(org.status(), who).toBe(200);
    const text = await org.text();
    const o = JSON.parse(text);
    expect(o).toMatchObject({ kind: 'org', id: oid, name: 'E2E Relp Secret Org', full: false });
    for (const k of ['rel', 'level', 'contacts', 'touchpoints', 'notes', 'tasks', 'last', 'saved', 'knowledge']) expect(o, `${who} ${k}`).not.toHaveProperty(k);
    for (const s of ['Secret call summary', 'Secret note text', 'e2e.relp.secret', 'E2E Relp Secret Person']) expect(text, who).not.toContain(s);
  };
  await login(page, 'admin');
  await plain('the admin without it');
  await givePermission(page);
  const full = await (await rel(page, 'GET', `org/${oid}`)).json();
  expect(full).toMatchObject({ full: true, notes: [{ text: 'Secret note text' }] });
  await request.post(R + 'relp-switch', { data: { on: 0 } });
  await plain('the module off');
  await request.post(R + 'relp-switch', { data: { on: 1 } });

  // nothing was saved or deleted by any of them
  const after = await (await request.get(`${R}relp-list?on=org&id=${oid}`)).json();
  expect(after.touchpoints.map((t) => t.id)).toEqual([tid]);
  expect(after.notes.map((n) => n.text)).toEqual(['Secret note text']);

  // answers and errors alike are never cached; a record that isn't there is a 404
  const ok = await rel(page, 'GET', `org/${oid}`);
  expect(ok.headers()['cache-control']).toContain('no-store, private');
  const missing = await rel(page, 'GET', 'org/999999999');
  expect(missing.status()).toBe(404);
  expect(await missing.json()).toMatchObject({ code: 'cic_rel_missing', message: 'That record isn’t there any more.' });
  expect(missing.headers()['cache-control']).toContain('no-store, private');
  expect((await rel(page, 'GET', `contact/${oid}`)).status()).toBe(404); // an Organization's ID isn't a Contact
});

let acme = null; // { oid, prospect, dana }: made by the index test, used by the ones after it

test('the index finds Organizations and Contacts', async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [
      { name: 'E2E Relp Acme Studio', rel: 'engaged', domains: ['relpacme.test'], loc: 'Chicago, IL' },
      { name: 'E2E Relp Prospect Co', rel: 'prospect' },
    ],
    contacts: [{ name: 'E2E Relp Dana Lee', email: 'dana@relpacme.test', title: 'Design director', org: 0, class_year: '2019', degree: 'gd', tags: ['E2E Relp mentor'] }],
    touchpoints: [{ contact: 0, date: day(-100), kind: 'studio_visit', summary: 'Visited the studio' }],
  });
  acme = { oid: made.orgs[0], prospect: made.orgs[1], dana: made.contacts[0] };
  await login(page, 'admin');
  await givePermission(page);
  const r = await rel(page, 'GET', 'index');
  expect(r.status()).toBe(200);
  expect(r.headers()['cache-control']).toContain('no-store, private');
  const idx = await r.json();
  const a = idx.orgs.find((o) => o.id === acme.oid);
  expect(a).toMatchObject({ name: 'E2E Relp Acme Studio', type: 'employer', rel: 'engaged', level: '', loc: 'Chicago, IL', site: '', domains: ['relpacme.test'], last: day(-100), contacts: 1, members: 0 });
  expect(a.find).toContain('e2e relp acme studio relpacme.test');
  expect(a.find).toContain('dana@relpacme.test');
  expect(a.find).toContain('design director');
  expect(idx.orgs.find((o) => o.id === acme.prospect)).toMatchObject({ name: 'E2E Relp Prospect Co', rel: 'prospect', last: '', contacts: 0, members: 0 });
  const d = idx.contacts.find((c) => c.id === acme.dana);
  expect(d).toMatchObject({ name: 'E2E Relp Dana Lee', email: 'dana@relpacme.test', title: 'Design director', org: acme.oid, orgName: 'E2E Relp Acme Studio', classYear: '2019', degree: 'gd', tags: ['E2E Relp mentor'], connected: false, last: day(-100) });
  expect(d.find).toBe('e2e relp dana lee dana@relpacme.test design director e2e relp acme studio 2019 e2e relp mentor');
  expect(idx.tags).toContain('E2E Relp mentor');
  expect(idx.years).toContain('2019');
  const ys = idx.years.map(Number);
  expect(ys).toEqual([...ys].sort((x, y) => y - x));
});

test('logging and deleting a touchpoint', async ({ page, request }) => {
  await login(page, 'admin');
  // from Dana's panel, the Contact only: it is about Acme too, and shows on both panels
  const r = await rel(page, 'POST', 'touchpoints', { contact: acme.dana, org: 0, kind: 'call', date: '', summary: '  Talked about <b>spring</b> internships  ', from: 'contact', from_id: acme.dana });
  expect(r.status(), await r.text()).toBe(201);
  const panel = await r.json();
  expect(panel).toMatchObject({ kind: 'contact', id: acme.dana, last: day(0) });
  const tp = panel.touchpoints[0];
  expect(tp).toMatchObject({ date: day(0), kind: 'call', kindLabel: 'Call', summary: 'Talked about <b>spring</b> internships', org: acme.oid, orgName: 'E2E Relp Acme Studio', contact: acme.dana, contactName: 'E2E Relp Dana Lee' });
  const org = await (await rel(page, 'GET', `org/${acme.oid}`)).json();
  expect(org.touchpoints[0].id).toBe(tp.id);
  expect(org.last).toBe(day(0));

  // refusals: each its field's text, and nothing saved
  const count = async () => (await (await request.get(`${R}relp-list?on=contact&id=${acme.dana}`)).json()).touchpoints.length;
  const before = await count();
  for (const [body, field, msg] of [
    [{ kind: 'call', summary: '   ' }, 'summary', 'Add a line about what happened.'],
    [{ kind: 'call', summary: 'Later', date: day(1) }, 'date', 'Date: use a date no later than today.'],
    [{ kind: 'call', summary: 'Old', date: '1949-12-31' }, 'date', 'Date: use a real date.'],
    [{ kind: 'nope', summary: 'Hi' }, 'kind', 'Type: choose one from the list.'],
  ]) {
    const bad = await rel(page, 'POST', 'touchpoints', { ...body, contact: acme.dana, from: 'contact', from_id: acme.dana });
    expect(bad.status(), JSON.stringify(body)).toBe(400);
    expect((await bad.json()).data.fields[field]).toBe(msg);
  }
  const none = await rel(page, 'POST', 'touchpoints', { kind: 'call', summary: 'About no one' });
  expect(none.status()).toBe(400);
  const noneBody = await none.json();
  expect(noneBody.message).toBe('Choose an Organization or a Contact for this.');
  expect(noneBody.data.fields.org).toBe('Choose an Organization or a Contact for this.');
  expect((await rel(page, 'POST', 'touchpoints', { contact: acme.dana, kind: ['call'], summary: 'Forged' })).status()).toBe(400);
  expect(await count()).toBe(before);

  // a Contact with no Organization: on the Contact only
  const solo = (await seed(request, { contacts: [{ name: 'E2E Relp Solo', email: 'e2e.relp.solo@example.com' }] })).contacts[0];
  const s = await rel(page, 'POST', 'touchpoints', { contact: solo, kind: 'email', summary: 'Said hello', from: 'contact', from_id: solo });
  expect(s.status()).toBe(201);
  const sp = await s.json();
  expect(sp.touchpoints).toHaveLength(1);
  expect(sp.touchpoints[0]).toMatchObject({ org: 0, orgName: '', contact: solo });

  // a record that's gone (in the Trash) is 404 for a touchpoint and a note; a Contact whose Organization is in the
  // Trash gets its touchpoint on the Contact only
  const gone = await seed(request, {
    orgs: [{ name: 'E2E Relp Gone Co', trash: 1 }],
    contacts: [
      { name: 'E2E Relp Gone', email: 'e2e.relp.gone@example.com', trash: 1 },
      { name: 'E2E Relp Left', email: 'e2e.relp.left@example.com', org: 0 },
    ],
  });
  const [goneC, leftC] = gone.contacts;
  for (const [path, body] of [
    ['touchpoints', { contact: goneC, kind: 'call', summary: 'Too late', from: 'contact', from_id: goneC }],
    ['notes', { contact: goneC, text: 'Too late', from: 'contact', from_id: goneC }],
    ['touchpoints', { org: gone.orgs[0], kind: 'call', summary: 'Too late', from: 'org', from_id: gone.orgs[0] }],
    ['notes', { org: gone.orgs[0], contact: leftC, text: 'Too late', from: 'contact', from_id: leftC }],
  ]) {
    const res = await rel(page, 'POST', path, body);
    expect(res.status(), `${path} ${JSON.stringify(body)}`).toBe(404);
    expect((await res.json()).code).toBe('cic_rel_missing');
  }
  const left = await rel(page, 'POST', 'touchpoints', { contact: leftC, kind: 'email', summary: 'Still here', from: 'contact', from_id: leftC });
  expect(left.status()).toBe(201);
  expect((await left.json()).touchpoints[0]).toMatchObject({ org: 0, orgName: '', contact: leftC, summary: 'Still here' });

  // deleting: gone from both panels, and logged against the Organization
  const del = await rel(page, 'DELETE', `touchpoints/${tp.id}`);
  expect(del.status()).toBe(200);
  expect(await del.json()).toEqual({ deleted: true });
  expect((await (await rel(page, 'GET', `contact/${acme.dana}`)).json()).touchpoints.map((t) => t.id)).not.toContain(tp.id);
  expect((await (await rel(page, 'GET', `org/${acme.oid}`)).json()).touchpoints.map((t) => t.id)).not.toContain(tp.id);
  const log = await (await request.get(`${R}relp-log?subject=${acme.oid}`)).json();
  expect(log[0]).toMatchObject({ action: 'touchpoint_deleted', label: 'Touchpoint deleted', detail: `Call, ${day(0)}` });
  expect((await rel(page, 'DELETE', `touchpoints/${tp.id}`)).status()).toBe(404);
});

test('notes are added, edited and deleted', async ({ page, request }) => {
  await login(page, 'admin');
  // from Dana's panel: on the Contact only, though Dana has an Organization
  const r = await rel(page, 'POST', 'notes', { contact: acme.dana, org: 0, text: 'Prefers email <after 3pm>', from: 'contact', from_id: acme.dana });
  expect(r.status(), await r.text()).toBe(201);
  const note = (await r.json()).notes[0];
  expect(note).toMatchObject({ text: 'Prefers email <after 3pm>', at: day(0), edited: false, org: 0, contact: acme.dana });
  expect((await (await rel(page, 'GET', `org/${acme.oid}`)).json()).notes.map((n) => n.id)).not.toContain(note.id);
  const blank = await rel(page, 'POST', 'notes', { contact: acme.dana, text: '  ' });
  expect(blank.status()).toBe(400);
  expect((await blank.json()).data.fields.text).toBe('Write the note first.');

  await page.waitForTimeout(1100); // edited is a modified time later than the written one, to the second
  const e = await rel(page, 'POST', `notes/${note.id}`, { text: 'Prefers email after 4pm' });
  expect(e.status(), await e.text()).toBe(200);
  expect((await e.json()).note).toMatchObject({ id: note.id, text: 'Prefers email after 4pm', edited: true, contact: acme.dana });
  const empty = await rel(page, 'POST', `notes/${note.id}`, { text: '' });
  expect(empty.status()).toBe(400);
  expect((await empty.json()).data.fields.text).toBe('Write the note first.');

  expect(await (await rel(page, 'DELETE', `notes/${note.id}`)).json()).toEqual({ deleted: true });
  expect((await (await request.get(`${R}relp-list?on=contact&id=${acme.dana}`)).json()).notes.map((n) => n.id)).not.toContain(note.id);
  const log = await (await request.get(`${R}relp-log?subject=${acme.dana}`)).json();
  expect(log[0]).toMatchObject({ action: 'note_deleted', label: 'Note deleted', detail: '' });
  expect((await rel(page, 'POST', `notes/${note.id}`, { text: 'Back?' })).status()).toBe(404);
});

test('editing an Organization from the panel', async ({ page, request }) => {
  const oid = (await seed(request, { orgs: [{ name: 'E2E Relp Edit Co', rel: 'engaged', listed: 1, strip: 1 }] })).orgs[0];
  const was = await (await request.get(`${R}relp-org?id=${oid}`)).json();
  await login(page, 'admin');
  const r = await rel(page, 'POST', `org/${oid}`, { name: 'E2E Relp Edit Studio', loc: 'Urbana, IL', site: 'editstudio.test', domains: 'relpedit.test\nwww.relpedit2.test, gmail.com' });
  expect(r.status(), await r.text()).toBe(200);
  expect(await r.json()).toMatchObject({ kind: 'org', id: oid, name: 'E2E Relp Edit Studio', loc: 'Urbana, IL', site: 'https://editstudio.test', domains: ['relpedit.test', 'relpedit2.test'] });

  // a refusal saves nothing, the other fields included
  const site = await rel(page, 'POST', `org/${oid}`, { name: 'E2E Relp Nope', site: 'not a site' });
  expect(site.status()).toBe(400);
  expect((await site.json()).data.fields.site).toBe('Enter a web address such as https://example.com');
  expect((await rel(page, 'POST', `org/${oid}`, { name: '  ' })).status()).toBe(400);
  const partner = await rel(page, 'POST', `org/${oid}`, { relationship: 'partner' });
  expect(partner.status()).toBe(400);
  expect((await partner.json()).data.fields.relationship).toBe('Relationship: choose Prospect, Engaged or Dormant.');
  expect((await rel(page, 'POST', `org/${oid}`, { relationship: ['dormant'] })).status()).toBe(400);
  expect((await (await request.get(`${R}relp-org?id=${oid}`)).json()).name).toBe('E2E Relp Edit Studio');

  // with a Member it can't be a Prospect, refused with the Relationship box's text
  expect((await request.post(R + 'rel-link', { data: { id: oid } })).ok()).toBeTruthy();
  const prospect = await rel(page, 'POST', `org/${oid}`, { relationship: 'prospect' });
  expect(prospect.status()).toBe(400);
  expect((await prospect.json()).data.fields.relationship).toBe('It has Members, so it can’t be a Prospect.');
  expect((await (await rel(page, 'GET', `org/${oid}`)).json()).members).toHaveLength(1);

  const dormant = await rel(page, 'POST', `org/${oid}`, { relationship: 'dormant' });
  expect(dormant.status()).toBe(200);
  expect((await dormant.json()).rel).toBe('dormant');
  const log = await (await request.get(`${R}relp-log?subject=${oid}`)).json();
  expect(log[0]).toMatchObject({ action: 'org_relationship', detail: 'E2E Relp Edit Studio: engaged → dormant' });

  // what stays on the edit screen is as it was
  const now = await (await request.get(`${R}relp-org?id=${oid}`)).json();
  expect({ listed: now.listed, strip: now.strip, level: now.level, type: now.type }).toEqual({ listed: was.listed, strip: was.strip, level: was.level, type: was.type });
  expect(now.listed).not.toBe('');
  expect(now.strip).toBe('1');
});

test("a connected Contact's account fields can't be edited from the panel", async ({ page, request }) => {
  await request.post(R + 'contact-reset');
  const cid = (await (await request.post(R + 'contact-make', { data: { name: 'E2E Contact Relp Staff', email: 'e2e.relp.conn@example.com' } })).json()).id;
  const acct = await request.post(R + 'contact-account', { data: { email: 'e2e.relp.conn@example.com', name: 'E2E Relp Connie', kind: 'alumni', phone: '555-0100', class_year: 2012, program: 'gd', title: 'Art director' } });
  expect(acct.ok()).toBeTruthy();
  await login(page, 'admin');
  await givePermission(page);
  let panel = await (await rel(page, 'GET', `contact/${cid}`)).json();
  expect(panel.account).toMatchObject({ name: 'E2E Relp Connie', email: 'e2e.relp.conn@example.com', how: 'email', at: day(0) });
  expect(panel.locked).toEqual(expect.arrayContaining(['name', 'email', 'phone', 'title', 'class_year', 'degree']));
  expect(panel.kept).toEqual([{ at: day(0), field: 'Name', staff: 'E2E Contact Relp Staff', account: 'E2E Relp Connie' }]);

  const r = await rel(page, 'POST', `contact/${cid}`, { name: 'Forged Name', email: 'forged@example.com', phone: '1', title: 'Forged', class_year: '2001', linkedin: 'https://www.linkedin.com/in/connie', tags: 'E2E Relp alum, E2E Relp mentor , ', city: 'Peoria' });
  expect(r.status(), await r.text()).toBe(200);
  panel = await r.json();
  expect(panel).toMatchObject({ name: 'E2E Relp Connie', email: 'e2e.relp.conn@example.com', phone: '555-0100', title: 'Art director', classYear: '2012', linkedin: 'https://www.linkedin.com/in/connie' });
  expect([...panel.tags].sort()).toEqual(['E2E Relp alum', 'E2E Relp mentor']);
  expect(panel.address.city).toBe('Peoria');
  expect(await (await request.get(R + 'contact?id=' + cid)).json()).toMatchObject({ name: 'E2E Relp Connie', email: 'e2e.relp.conn@example.com', phone: '555-0100', class_year: '2012' });
});

test('creating a Contact from the panel', async ({ page, request }) => {
  await login(page, 'admin');
  const r = await rel(page, 'POST', 'contacts', { name: 'E2E Relp Newt', email: 'E2E.Relp.Newt@example.com', org: acme.oid, title: 'Producer' });
  expect(r.status(), await r.text()).toBe(201);
  const made = await r.json();
  await request.post(R + 'relp-mark', { data: { id: made.id } });
  expect(made.panel).toMatchObject({ kind: 'contact', id: made.id, name: 'E2E Relp Newt', email: 'e2e.relp.newt@example.com', org: acme.oid, orgName: 'E2E Relp Acme Studio', locked: [], account: null });
  expect((await (await rel(page, 'GET', `org/${acme.oid}`)).json()).contacts.map((c) => c.id)).toContain(made.id);

  // phase 3's refusals, under their fields, and nothing made
  const year = Number(day(0).slice(0, 4));
  for (const [body, field, msg] of [
    [{ name: 'E2E Relp Student', email: 'student@illinois.edu' }, 'email', 'Email: student@illinois.edu belongs to a student account. Current students can’t be Contacts.'],
    [{ name: 'E2E Relp Young', class_year: String(year + 1) }, 'class_year', `Class year: use a year no later than ${year}. Current students can’t be Contacts.`],
    [{ name: 'E2E Relp Twin', email: 'e2e.relp.newt@example.com' }, 'email', 'Email: the Contact E2E Relp Newt already has this email.'],
    [{ email: 'e2e.relp.noname@example.com' }, 'name', 'Name: add a name.'],
  ]) {
    const bad = await rel(page, 'POST', 'contacts', body);
    expect(bad.status(), JSON.stringify(body)).toBe(400);
    expect((await bad.json()).data.fields[field]).toBe(msg);
  }
  const idx = await (await rel(page, 'GET', 'index')).json();
  expect(idx.contacts.filter((c) => /E2E Relp (Student|Young|Twin)/.test(c.name))).toEqual([]);

  // Remove from the Organization: org 0, and Acme moves to past organizations
  const rm = await rel(page, 'POST', `contact/${made.id}`, { org: 0 });
  expect(rm.status()).toBe(200);
  expect(await rm.json()).toMatchObject({ org: 0, orgName: '', pastOrgs: [{ id: acme.oid, name: 'E2E Relp Acme Studio' }] });
  expect((await rel(page, 'GET', 'contact/999999999')).status()).toBe(404);
});

// ---------- The Organizations list: lists and search ----------
const PAGE = '/wp-admin/admin.php?page=cic-orgs';
const AXE = require('fs').readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

/** Untick Manage relationships for the signed-in admin on Settings › Administration. */
async function takePermission(page) {
  await page.goto(PERMS);
  await page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]').uncheck();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
}

/** Opens the page and waits for its lists. */
async function openPage(page, query = '') {
  await page.goto(PAGE + query);
  await expect(page.locator('#cic-rel-count')).toContainText(/\d/);
}

/** Types a search and waits for its count line. */
async function search(page, q) {
  await page.fill('#cic-rel-q', q);
  await expect(page.locator('#cic-rel-count')).toContainText(`for “${q.trim()}”`);
}

/** The names in one heading's list while searching (Organizations or Contacts). */
function namesUnder(page, heading) {
  return page.locator(`h2.cic-rel__h:text-is("${heading}") + ul .cic-rel__name`).allInnerTexts();
}

/** The names of the rows the list shows. */
function listed(page) {
  return page.locator('#cic-rel-list .cic-rel__name').allInnerTexts();
}

test('every Administrator sees the Organizations list; Manage relationships adds Contacts and its other tabs', async ({ page }) => {
  await login(page, 'admin');
  await takePermission(page);
  const menu = () => page.locator('#toplevel_page_cic-orgs .wp-submenu a').evaluateAll((as) => as.map((a) => a.textContent.trim()));
  // how many Organizations WordPress's own table counts in the Trash (an earlier test here left one there)
  await page.goto('/wp-admin/edit.php?post_type=ci_org');
  const count = page.locator('.subsubsub .trash .count');
  const inTrash = (await count.count()) ? parseInt((await count.innerText()).replace(/\D/g, ''), 10) : 0;
  await page.goto('/wp-admin/');
  expect(await menu()).toEqual(['Organizations', 'Proposals', 'Settings']);
  await openPage(page);
  await expect(page.locator('.wrap h1')).toHaveText('Partners');
  // Add Organization, and Trash ({n}) while the Trash holds any
  await expect(page.locator('.wrap .page-title-action')).toHaveText(inTrash ? ['Add Organization', `Trash (${inTrash})`] : ['Add Organization']);
  await expect(page.locator('.nav-tab-wrapper .nav-tab')).toHaveText(['Organizations', 'Proposals', 'Settings']);
  await expect(page.locator('#cic-rel-q')).toHaveAttribute('placeholder', 'Search Organizations by name, email domain or member');
  // the list without relationship data: listing segments, no Contacts
  await expect(page.locator('#cic-rel-bars [data-seg]')).toHaveText([/^All \d+$/, /^Listed \d+$/, /^Asked to be listed \d+$/]);
  await expect(page.locator('#cic-rel-bars [aria-label="Listing"] [aria-pressed="true"]')).toHaveText(/^All/);
  await search(page, 'relpacme.test');
  expect(await namesUnder(page, 'Organizations')).toEqual(['E2E Relp Acme Studio']);
  await expect(page.locator('h2.cic-rel__h:text-is("Contacts")')).toHaveCount(0);
  // a relationship tab's address shows the list instead
  await openPage(page, '&tab=contacts');
  await expect(page.locator('.nav-tab-active')).toHaveText('Organizations');
  await expect(page.locator('#cic-rel-bars [data-seg]')).toHaveCount(3);

  await givePermission(page);
  expect(await menu()).toEqual(['Organizations', 'Contacts', 'Tasks', 'Proposals', 'Import and export', 'Settings']);
  await openPage(page);
  await expect(page.locator('#cic-rel-q')).toHaveAttribute('placeholder', 'Search Organizations and Contacts by name, email or employer');
  await expect(page.locator('#cic-rel [role="tab"], #cic-rel [role="tablist"], #cic-rel h1')).toHaveCount(0); // the menu and the tab row above are the tabs
  await expect(page.locator('.nav-tab-wrapper .nav-tab')).toHaveText(['Organizations', 'Contacts', 'Tasks', 'Proposals', 'Import and export', 'Settings']);
  // only the count line, the Bulk actions count and the Bulk actions notice are announced; the list is not read again on each keystroke
  await expect(page.locator('#cic-rel-count')).toHaveAttribute('role', 'status');
  expect(await page.locator('#cic-rel [aria-live], #cic-rel [role="status"]').evaluateAll((els) => els.map((e) => e.id || e.firstElementChild.id)))
    .toEqual(['cic-rel-bulk-n', 'cic-rel-notice', 'cic-rel-count']);
  await expect(page.locator('#cic-rel-list')).not.toHaveAttribute('aria-live', /.*/);
});

test('one search finds Organizations and Contacts by name, email or employer', async ({ page }) => {
  await login(page, 'admin');
  await openPage(page);
  await search(page, 'relpacme.test');
  expect(await namesUnder(page, 'Organizations')).toEqual(['E2E Relp Acme Studio']);
  expect(await namesUnder(page, 'Contacts')).toEqual(['E2E Relp Dana Lee']);
  await expect(page.locator('#cic-rel-count')).toHaveText('2 matches for “relpacme.test”');

  for (const q of ['Dana Lee', 'lee dana', '  DANA@relpACME ']) {
    await search(page, q);
    expect(await namesUnder(page, 'Contacts'), q).toEqual(['E2E Relp Dana Lee']);
  }
  // the employer's name finds the Organization and, under Contacts, the people who work there
  await search(page, 'E2E Relp Acme');
  expect(await namesUnder(page, 'Organizations')).toEqual(['E2E Relp Acme Studio']);
  expect(await namesUnder(page, 'Contacts')).toContain('E2E Relp Dana Lee');
  // a search ignores the tab, segments and filters, and the segment bar shows as inactive
  await expect(page.locator('#cic-rel-bars')).toHaveClass(/is-idle/);

  await search(page, 'zzzz-nothing');
  await expect(page.locator('#cic-rel-count')).toHaveText('0 matches for “zzzz-nothing”');
  await expect(page.locator('#cic-rel-list')).toHaveText('No Organization or Contact matches that search. Check the spelling, or search by email or employer.');

  // a name opens its panel's address
  await search(page, 'Dana Lee');
  await page.locator('.cic-rel__name', { hasText: 'E2E Relp Dana Lee' }).click();
  await expect(page).toHaveURL(new RegExp(`#contact-${acme.dana}$`));
  await expect(page.locator('#cic-rel-p-name')).toHaveText('E2E Relp Dana Lee'); // the address changes before the panel opens: wait for it
  await page.keyboard.press('Escape'); // the panel is modal: closed, the list can be used again
  await page.locator('#cic-rel-list .cic-rel__link', { hasText: 'E2E Relp Acme Studio' }).click();
  await expect(page).toHaveURL(new RegExp(`#org-${acme.oid}$`));
});

test('segments and filters', async ({ page, request }) => {
  await seed(request, { contacts: [{ name: 'E2E Relp Sam Ortiz', email: 'e2e.relp.sam@example.com', class_year: '2008', degree: 'id', tags: ['E2E Relp judge'] }] });
  await login(page, 'admin');
  await openPage(page);
  const segs = page.locator('#cic-rel-bars [data-seg]');
  await expect(segs).toHaveText([/^Active \d+$/, /^Partners \d+$/, /^Prospects \d+$/, /^Quiet 90\+ days \d+$/, /^Open tasks \d+$/, /^Dormant \d+$/, /^All \d+$/]);
  await expect(page.locator('#cic-rel-bars [aria-label="Relationship"] [aria-pressed="true"]')).toHaveText(/^Active/);
  await expect(page.locator('#cic-rel-bars [data-type]')).toHaveText(['All types', 'Employers', 'Community']);
  const where = {};
  for (const label of ['Active', 'Partners', 'Prospects', 'Quiet 90+ days', 'Open tasks', 'Dormant', 'All']) {
    const b = page.locator(`#cic-rel-bars [data-seg]:has-text("${label}")`).first();
    await b.click();
    await expect(b).toHaveAttribute('aria-pressed', 'true');
    const n = Number((await b.locator('.cic-rel__n').innerText()).trim());
    await expect(page.locator('#cic-rel-count')).toHaveText(new RegExp(`^${n} of \\d+ Organizations$`));
    expect(await page.locator('.cic-rel__rows > li').count(), label).toBe(Math.min(n, 100));
    where[label] = await listed(page);
  }
  expect(where.Active).toContain('E2E Relp Acme Studio');
  expect(where['Quiet 90+ days']).toContain('E2E Relp Acme Studio');
  for (const label of ['Active', 'Partners', 'Quiet 90+ days', 'Dormant']) expect(where[label], label).not.toContain('E2E Relp Prospect Co');
  expect(where.Prospects).toContain('E2E Relp Prospect Co');
  expect(where.All).toContain('E2E Relp Prospect Co');
  // Acme's row: Employer and its location, Engaged, quiet, one Contact, the last touchpoint
  await page.locator('[data-seg="active"]').click();
  const row = page.locator('.cic-rel__row', { has: page.locator('.cic-rel__name', { hasText: 'E2E Relp Acme Studio' }) });
  await expect(row.locator('.cic-rel__sub')).toHaveText('Employer · Chicago, IL');
  await expect(row.locator('.cic-rel__chip')).toHaveText(['Engaged', '90+ days quiet']);
  await expect(row.locator('.cic-rel__side')).toContainText('1 Contact');
  await expect(row.locator('.cic-rel__last')).toHaveText('Last touchpoint 3 months ago');
  // the type filter
  await page.locator('[data-type="community"]').click();
  await expect(page.locator('[data-type="community"]')).toHaveAttribute('aria-pressed', 'true');
  expect(await listed(page)).not.toContain('E2E Relp Acme Studio');
  await page.locator('[data-type="all"]').click();

  // Contacts, its own menu item: the tag and class year narrow the list
  await page.locator('.nav-tab-wrapper .nav-tab', { hasText: 'Contacts' }).click();
  await expect(page).toHaveURL(/page=cic-orgs&tab=contacts$/);
  await expect(page.locator('#cic-rel-bars [aria-label="Contacts"] [data-seg]')).toHaveText([/^All \d+$/, /^Alumni \d+$/, /^With an account \d+$/, /^To link( \d+)?\s*$/]);
  await expect(page.locator('#cic-rel-count')).toHaveText(/^\d+ of \d+ Contacts$/);
  const dana = page.locator('.cic-rel__row', { has: page.locator('.cic-rel__name', { hasText: 'E2E Relp Dana Lee' }) });
  await expect(dana.locator('.cic-rel__class')).toHaveText('GD ’19');
  await expect(dana.locator('.cic-rel__sub')).toHaveText('Design director at E2E Relp Acme Studio');
  await expect(dana.locator('.cic-rel__tag')).toHaveText(['E2E Relp mentor']);
  await page.selectOption('#cic-rel-tag', 'E2E Relp mentor');
  expect(await listed(page)).toContain('E2E Relp Dana Lee');
  expect(await listed(page)).not.toContain('E2E Relp Sam Ortiz');
  await page.selectOption('#cic-rel-tag', '');
  await page.selectOption('#cic-rel-year', '2008');
  expect(await listed(page)).toContain('E2E Relp Sam Ortiz');
  expect(await listed(page)).not.toContain('E2E Relp Dana Lee');
  await page.locator('[data-seg="alumni"]').click();
  expect(await listed(page)).toContain('E2E Relp Sam Ortiz');
  await page.locator('[data-seg="account"]').click();
  expect(await listed(page)).not.toContain('E2E Relp Sam Ortiz');
  // the Contacts tab has its own actions next to the title
  await expect(page.locator('.nav-tab-active')).toHaveText('Contacts');
  await expect(page.locator('.wrap .page-title-action').first()).toHaveText('Add Contact');
});

test('an Organization’s page and its Members’ account pages link to each other, for an Administrator without Manage relationships', async ({ page, request }) => {
  const { orgs: [oid] } = await seed(request, { orgs: [{ name: 'E2E Relp Linked Co', rel: 'engaged', domains: ['relplinked.test'] }] });
  const { user } = await (await request.post(R + 'rel-link', { data: { id: oid, ext: 1 } })).json(); // a throwaway partner Member; rel-reset deletes it
  await login(page, 'admin');
  await takePermission(page);
  await page.goto(PAGE + '#org-' + oid);
  const panel = page.locator('#cic-rel-panel');
  await expect(page.locator('#cic-rel-p-name')).toHaveText('E2E Relp Linked Co');
  // the plain page: Members, Proposals, Events and Details; nothing about the relationship
  const folds = await panel.locator('[data-fold]').evaluateAll((s) => s.map((x) => x.getAttribute('data-fold')));
  expect(folds).toEqual(['members', 'subs', 'events', 'details']);
  // the folds with nothing in them start closed
  for (const f of ['subs', 'details']) {
    const t = panel.locator(`[data-fold="${f}"] .cic-rel-p__ft`);
    if ((await t.getAttribute('aria-expanded')) !== 'true') await t.click();
  }
  await expect(panel.locator('[data-fold="subs"]')).toContainText('Nothing submitted for the job board or as a proposal yet.');
  await expect(panel.locator('[data-fold="subs"]').getByRole('link', { name: 'See them in Proposals' })).toHaveAttribute('href', new RegExp(`page=cic-orgs&tab=subs&org=${oid}$`));
  await expect(panel.getByRole('link', { name: 'Edit details' })).toHaveAttribute('href', new RegExp(`post=${oid}&action=edit`));
  // a Member opens their account's page, which links back to the Organization
  const member = panel.locator('[data-fold="members"] a').first();
  await expect(member).toHaveText(user);
  await Promise.all([page.waitForNavigation(), member.click()]);
  await expect(page).toHaveURL(/page=cic-accounts&user=\d+/);
  const back = page.locator('#wpbody-content').getByRole('link', { name: 'E2E Relp Linked Co' });
  await expect(back).toHaveAttribute('href', new RegExp(`page=cic-orgs#org-${oid}$`));
  await Promise.all([page.waitForNavigation(), back.click()]);
  await expect(page.locator('#cic-rel-p-name')).toHaveText('E2E Relp Linked Co');
  // Proposals, narrowed to the Organization, says so and offers every Organization's
  await page.goto(`/wp-admin/admin.php?page=cic-orgs&tab=subs&org=${oid}`);
  await expect(page.locator('.nav-tab-active')).toHaveText('Proposals');
  await expect(page.locator('#wpbody-content')).toContainText('From E2E Relp Linked Co only.');
  await expect(page.getByRole('link', { name: 'Show every Organization’s' })).toHaveAttribute('href', /page=cic-orgs&tab=subs$/);
  await givePermission(page); // the tests after this one need Manage relationships
});

test('markup in names shows as text', async ({ page, request }) => {
  const NAME = 'E2E Relp <img src=x onerror=window.__x=1>';
  await seed(request, { orgs: [{ name: 'E2E Relp Markup', raw_name: NAME, rel: 'engaged' }] });
  await login(page, 'admin');
  await openPage(page);
  await search(page, 'onerror');
  await expect(page.locator('#cic-rel-list .cic-rel__name')).toHaveText([NAME]);
  await expect(page.locator('#cic-rel-list img')).toHaveCount(0);
  await page.waitForTimeout(300);
  expect(await page.evaluate(() => window.__x)).toBeUndefined();

  // WCAG 2 A and AA on the page itself
  await search(page, 'E2E Relp');
  await page.addScriptTag({ content: AXE });
  const v = await page.evaluate(async () => (await window.axe.run('#cic-rel', { runOnly: ['wcag2a', 'wcag2aa'] })).violations
    .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ')).join('; ')));
  expect(v, v.join('\n')).toEqual([]);
});

test('a phone can search and scroll the segments', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 800 });
  await login(page, 'admin');
  await openPage(page);
  const box = await page.locator('#cic-rel-q').boundingBox();
  expect(box.width).toBeGreaterThan(375 - 48);
  expect(await page.locator('#cic-rel-q').evaluate((el) => getComputedStyle(el).fontSize)).toBe('16px');
  expect(await page.locator('.cic-rel__segs').evaluate((el) => el.scrollWidth > el.clientWidth)).toBe(true);
  const wide = await page.evaluate(() => {
    const out = [];
    if (document.documentElement.scrollWidth > window.innerWidth) out.push('page ' + document.documentElement.scrollWidth);
    document.querySelectorAll('#cic-rel *').forEach((el) => {
      if (el.closest('.cic-rel__segs') && !el.matches('.cic-rel__segs')) return; // the segments scroll inside their bar
      const r = el.getBoundingClientRect();
      if (r.width && r.right > window.innerWidth + 1) out.push(el.tagName + '.' + el.className + ' ' + Math.round(r.right));
    });
    return out;
  });
  expect(wide).toEqual([]);
  await search(page, 'relpacme.test');
  expect(await namesUnder(page, 'Contacts')).toEqual(['E2E Relp Dana Lee']);
});

// ---------- The side panel ----------
const MK = '<img src=x onerror=window.__y=1>';

/** The panel, after opening a record's address and waiting for its name. */
async function openPanel(page, hash, name) {
  await openPage(page, hash);
  const panel = page.locator('#cic-rel-panel');
  await expect(panel.locator('#cic-rel-p-name')).toHaveText(name);
  return panel;
}

/** A fold's toggle button, by its key (log, touchpoints, notes, contacts, members, details). */
function foldButton(panel, key) {
  return panel.locator(`[data-fold="${key}"] .cic-rel-p__ft`);
}

/** Opens a fold when it is closed. */
async function openFold(panel, key) {
  const b = foldButton(panel, key);
  if ((await b.getAttribute('aria-expanded')) !== 'true') await b.click();
  await expect(b).toHaveAttribute('aria-expanded', 'true');
}

/** The AP date of today, as the panel writes it. */
function apToday() {
  const [y, m, d] = day(0).split('-');
  return ['Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'][m - 1] + ' ' + Number(d) + ', ' + y;
}

test('log a touchpoint without leaving the panel', async ({ page, request }) => {
  await login(page, 'admin');
  await openPage(page);
  const row = page.locator('#cic-rel-list .cic-rel__row', { has: page.locator('.cic-rel__name', { hasText: 'E2E Relp Acme Studio' }) });
  await expect(row).toContainText('90+ days quiet');
  await row.locator('.cic-rel__name').click();
  const panel = page.locator('#cic-rel-panel');
  await expect(panel).toBeVisible();
  await expect(page).toHaveURL(new RegExp(`#org-${acme.oid}$`));
  await expect(panel).toHaveAttribute('role', 'dialog');
  await expect(panel).toHaveAttribute('aria-modal', 'true');
  await expect(panel.locator('#cic-rel-p-name')).toHaveText('E2E Relp Acme Studio');
  await expect(panel.locator('#cic-rel-p-name')).toBeFocused();
  await expect(panel.locator('.cic-rel-p__kind')).toHaveText('Organization');
  await expect(panel.locator('.cic-rel-p__sub')).toHaveText('Employer · Chicago, IL');
  await expect(panel.getByLabel('Relationship')).toHaveValue('engaged');
  await expect(panel.locator('[data-fold="contacts"] .cic-rel__name')).toHaveText(['E2E Relp Dana Lee']);
  await expect(panel.locator('.cic-rel-p__last')).toHaveText('Last touchpoint 3 months ago');
  await expect(foldButton(panel, 'log')).toHaveAttribute('aria-expanded', 'false');
  await expect(foldButton(panel, 'log')).toContainText('Date, type, what happened');

  // "Log touchpoint" opens the fold and puts the focus in "What happened"
  await panel.locator('.cic-rel-p__acts').getByRole('button', { name: 'Log touchpoint' }).click();
  await expect(foldButton(panel, 'log')).toHaveAttribute('aria-expanded', 'true');
  const what = panel.getByLabel('What happened', { exact: true });
  await expect(what).toBeFocused();
  await expect(what).toHaveAttribute('placeholder', 'Talked through spring internship needs.');
  await expect(panel.getByLabel('Date', { exact: true })).toHaveValue(day(0));
  await expect(panel.getByLabel('Type', { exact: true }).locator('option').first()).toHaveText('Email');

  // empty: the field says so and nothing is logged
  const count = async () => (await (await request.get(`${R}relp-list?on=org&id=${acme.oid}`)).json()).touchpoints.length;
  const before = await count();
  await panel.locator('#cic-rel-p-tp-go').click();
  await expect(panel.locator('#cic-rel-p-tp-summary-err')).toHaveText('Add a line about what happened.');
  await expect(what).toHaveAttribute('aria-invalid', 'true');
  await expect(what).toHaveAttribute('aria-describedby', /cic-rel-p-tp-summary-err/);
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Not saved. Check the fields marked below.');
  expect(await count()).toBe(before);

  await panel.getByLabel('Type', { exact: true }).selectOption('call');
  await panel.getByLabel('With', { exact: true }).selectOption({ label: 'E2E Relp Dana Lee' });
  await what.fill('Talked about spring internships.');
  await panel.locator('#cic-rel-p-tp-go').click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Touchpoint logged.');
  await expect(foldButton(panel, 'touchpoints')).toHaveAttribute('aria-expanded', 'true');
  const first = panel.locator('.cic-rel-p__tp').first();
  await expect(first.locator('.cic-rel-p__line')).toHaveText('Call with E2E Relp Dana Lee');
  await expect(first.locator('.cic-rel-p__text')).toHaveText('Talked about spring internships.');
  await expect(first.locator('.cic-rel-p__date')).toHaveText(apToday());
  await expect(first.locator('.cic-rel-p__by')).toHaveText(/^Logged by .+/);
  await expect(what).toHaveValue('');
  await expect(what).not.toHaveAttribute('aria-invalid', /.*/);
  await expect(panel.locator('.cic-rel-p__last')).toHaveText('Last touchpoint today');
  expect(await count()).toBe(before + 1);
  // on Dana too, and the list behind follows
  expect((await (await request.get(`${R}relp-list?on=contact&id=${acme.dana}`)).json()).touchpoints[0].summary).toBe('Talked about spring internships.');
  await expect(row.locator('.cic-rel__last')).toHaveText('Last touchpoint today');
  await expect(row).not.toContainText('90+ days quiet');
});

test('notes, and deleting with a confirm', async ({ page }) => {
  await login(page, 'admin');
  const panel = await openPanel(page, `#org-${acme.oid}`, 'E2E Relp Acme Studio');
  await panel.locator('.cic-rel-p__acts').getByRole('button', { name: 'Add note' }).click();
  const box = panel.getByLabel('New note', { exact: true });
  await expect(box).toBeFocused();
  await panel.locator('#cic-rel-p-note-go').click();
  await expect(panel.locator('#cic-rel-p-note-err')).toHaveText('Write the note first.');
  await box.fill('E2E Relp wants two interns.');
  await panel.locator('#cic-rel-p-note-go').click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Saved.');
  await expect(box).toHaveValue('');
  const note = panel.locator('.cic-rel-p__note', { hasText: 'E2E Relp wants two interns.' });
  await expect(note.locator('.cic-rel-p__by')).toHaveText(new RegExp(`, ${apToday().replace('.', '\\.')}$`));
  await expect(foldButton(panel, 'notes')).toContainText('Notes');

  // edit in place (a second later, so it reads as edited)
  await page.waitForTimeout(1100);
  await note.getByRole('button', { name: 'Edit' }).click();
  const edit = panel.locator('form[data-form="note-edit"] textarea');
  await expect(edit).toBeFocused();
  await expect(edit).toHaveValue('E2E Relp wants two interns.');
  await edit.fill('E2E Relp wants three interns.');
  await panel.getByRole('button', { name: 'Save note' }).click();
  const changed = panel.locator('.cic-rel-p__note', { hasText: 'E2E Relp wants three interns.' });
  await expect(changed.locator('.cic-rel-p__by')).toHaveText(/, edited$/);
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Saved.');

  // a second note, deleted from the top: the focus goes to the next row's Delete
  await box.fill('E2E Relp second note.');
  await panel.locator('#cic-rel-p-note-go').click();
  const second = panel.locator('.cic-rel-p__note', { hasText: 'E2E Relp second note.' });
  await expect(second).toHaveCount(1);
  page.once('dialog', (d) => d.accept());
  await second.getByRole('button', { name: 'Delete' }).click();
  await expect(second).toHaveCount(0);
  await expect(changed.getByRole('button', { name: 'Delete' })).toBeFocused();

  // dismissing the confirm keeps it; accepting deletes it
  let asked = '';
  page.once('dialog', (d) => { asked = d.message(); d.dismiss(); });
  await changed.getByRole('button', { name: 'Delete' }).click();
  expect(asked).toBe('Delete this note? This can’t be undone.');
  await expect(changed).toHaveCount(1);
  page.once('dialog', (d) => d.accept());
  await changed.getByRole('button', { name: 'Delete' }).click();
  await expect(changed).toHaveCount(0);
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Deleted.');
  // the focus stays in the panel: another note's Delete, or the Notes fold's button
  expect(await page.evaluate(() => {
    const a = document.activeElement;
    return !!a && !!a.closest('#cic-rel-panel') && (a.getAttribute('data-p') === 'n-del' || !!a.closest('[data-fold="notes"] .cic-rel-p__fh'));
  })).toBe(true);
});

test('deleting a touchpoint keeps the focus in the panel', async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Relp Focus Co' }],
    touchpoints: [
      { org: 0, date: day(-9), kind: 'email', summary: 'E2E Relp older.' },
      { org: 0, date: day(-2), kind: 'call', summary: 'E2E Relp newer.' }
    ]
  });
  await login(page, 'admin');
  const panel = await openPanel(page, `#org-${made.orgs[0]}`, 'E2E Relp Focus Co');
  await openFold(panel, 'touchpoints');
  const tps = panel.locator('.cic-rel-p__tp');
  await expect(tps).toHaveCount(2);
  // the top row: the focus goes to the next row's Delete
  page.once('dialog', (d) => d.accept());
  await tps.first().getByRole('button', { name: 'Delete' }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Deleted.');
  await expect(tps).toHaveCount(1);
  await expect(tps.first().getByRole('button', { name: 'Delete' })).toBeFocused();
  // the last row: the focus goes to the fold's button
  page.once('dialog', (d) => d.accept());
  await tps.first().getByRole('button', { name: 'Delete' }).click();
  await expect(panel.locator('[data-fold="touchpoints"] .cic-rel-p__empty')).toHaveText('Nothing logged yet.');
  await expect(foldButton(panel, 'touchpoints')).toBeFocused();
  expect(await page.evaluate(() => document.activeElement.getAttribute('aria-controls'))).toBe('cic-rel-p-f-touchpoints');
});

test('a save on a record trashed while its panel is open says it is gone', async ({ page, request }) => {
  const made = await seed(request, { orgs: [{ name: 'E2E Relp Vanishing Co' }] });
  await login(page, 'admin');
  const panel = await openPanel(page, `#org-${made.orgs[0]}`, 'E2E Relp Vanishing Co');
  // someone else moves it to the Trash
  const t = await request.post(R + 'relp-trash', { data: { id: made.orgs[0] } });
  expect(await t.json()).toEqual({ ok: true });
  await panel.locator('.cic-rel-p__acts').getByRole('button', { name: 'Log touchpoint' }).click();
  await panel.getByLabel('What happened', { exact: true }).fill('E2E Relp after the Trash.');
  await panel.locator('#cic-rel-p-tp-go').click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('That record isn’t there any more.');
  await expect(panel.locator('#cic-rel-p-name')).toHaveText('That record isn’t there any more.');
  await expect(panel.locator('#cic-rel-p-name')).toBeFocused();
  await expect(panel.locator('[data-fold]')).toHaveCount(0);
  expect((await (await request.get(`${R}relp-list?on=org&id=${made.orgs[0]}`)).json()).touchpoints).toHaveLength(0);
  // it still closes as usual
  await page.keyboard.press('Escape');
  await expect(panel).toBeHidden();
});

test('links and keyboard', async ({ page }) => {
  await login(page, 'admin');
  // a link to a Contact opens its panel; its Organization opens that one's
  const panel = await openPanel(page, `#contact-${acme.dana}`, 'E2E Relp Dana Lee');
  await expect(panel.locator('.cic-rel-p__kind')).toHaveText('Contact');
  await expect(panel.locator('.cic-rel-p__sub')).toHaveText('GD ’19 · Design director at E2E Relp Acme Studio');
  await expect(panel.getByLabel('What happened', { exact: true })).toHaveAttribute('placeholder', 'Agreed to do a portfolio review in March.');
  await expect(panel.locator('.cic-rel-p__tp').first().locator('.cic-rel-p__line')).toHaveText('Call at E2E Relp Acme Studio');
  await panel.locator('a.cic-rel-p__org').click();
  await expect(panel.locator('#cic-rel-p-name')).toHaveText('E2E Relp Acme Studio');
  await expect(page).toHaveURL(new RegExp(`#org-${acme.oid}$`));
  // Escape closes, takes the record off the address and puts the focus on its row
  await page.keyboard.press('Escape');
  await expect(panel).toBeHidden();
  expect(new URL(page.url()).hash).toBe('');
  const acmeRow = page.locator(`#cic-rel-list .cic-rel__name[data-open="org"][data-id="${acme.oid}"]`);
  await expect(acmeRow).toBeFocused();

  // opened from the row: the folds staff open stay open next time
  await acmeRow.click();
  await expect(panel.locator('#cic-rel-p-name')).toHaveText('E2E Relp Acme Studio');
  await expect(foldButton(panel, 'members')).toHaveAttribute('aria-expanded', 'false');
  await expect(foldButton(panel, 'members')).toContainText('None');
  await foldButton(panel, 'members').click();
  await expect(panel.locator('[data-fold="members"] .cic-rel-p__empty')).toHaveText('No one has signed up from this Organization yet.');
  await foldButton(panel, 'contacts').click(); // closed by hand
  // Tab stays in the panel
  for (let i = 0; i < 40; i++) await page.keyboard.press('Tab');
  expect(await page.evaluate(() => document.getElementById('cic-rel-panel').contains(document.activeElement))).toBe(true);

  // WCAG 2 A and AA on the open panel
  await openFold(panel, 'details');
  await page.addScriptTag({ content: AXE });
  const v = await page.evaluate(async () => (await window.axe.run('#cic-rel-panel', { runOnly: ['wcag2a', 'wcag2aa'] })).violations
    .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ')).join('; ')));
  expect(v, v.join('\n')).toEqual([]);

  await panel.getByRole('button', { name: 'Close' }).click();
  await expect(panel).toBeHidden();
  await expect(acmeRow).toBeFocused();
  expect(await page.evaluate(() => JSON.parse(localStorage.getItem('cicRelFolds')))).toMatchObject({ 'org:members': true, 'org:contacts': false });
  await openPage(page);
  await page.locator(`#cic-rel-list .cic-rel__name[data-open="org"][data-id="${acme.oid}"]`).click();
  await expect(foldButton(panel, 'members')).toHaveAttribute('aria-expanded', 'true');
  await expect(foldButton(panel, 'contacts')).toHaveAttribute('aria-expanded', 'false');
  await expect(foldButton(panel, 'contacts')).toContainText('E2E Relp Dana Lee');
  await page.evaluate(() => localStorage.removeItem('cicRelFolds'));
  // a record that isn't there says so
  await openPanel(page, '#org-999999999', 'That record isn’t there any more.');
});

test('edit details and Contacts in place', async ({ page, request }) => {
  await login(page, 'admin');
  const panel = await openPanel(page, `#org-${acme.oid}`, 'E2E Relp Acme Studio');
  await openFold(panel, 'details');
  await expect(foldButton(panel, 'details')).toContainText('Details');
  const name = panel.getByLabel('Name', { exact: true });
  await expect(panel.getByLabel('Email domains')).toHaveValue('relpacme.test');
  await expect(panel.locator('#cic-rel-p-d-domains-help')).toHaveText('One per line. People who sign up with these get matched to this Organization.');
  await expect(panel.getByRole('link', { name: 'Open the full edit screen' })).toHaveAttribute('href', new RegExp(`post\\.php\\?post=${acme.oid}&action=edit`));
  // a refused save: the message under the field, and nothing saved
  await name.fill('');
  await panel.getByRole('button', { name: 'Save details' }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Not saved. Check the fields marked below.');
  await expect(panel.locator('#cic-rel-p-d-name-err')).not.toBeEmpty();
  await expect(name).toHaveAttribute('aria-invalid', 'true');
  expect((await (await request.get(`${R}relp-org?id=${acme.oid}`)).json()).name).toBe('E2E Relp Acme Studio');
  await name.fill('E2E Relp Acme Studio');
  await panel.getByLabel('Location', { exact: true }).fill('Evanston, IL');
  await panel.getByRole('button', { name: 'Save details' }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Saved.');
  await expect(panel.locator('.cic-rel-p__sub')).toHaveText('Employer · Evanston, IL');
  await expect(name).not.toHaveAttribute('aria-invalid', /.*/);
  // the Relationship saves on change
  await panel.getByLabel('Relationship').selectOption('dormant');
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Saved.');
  expect(await (await request.get(`${R}relp-org?id=${acme.oid}`)).json()).toMatchObject({ rel: 'dormant', loc: 'Evanston, IL' });

  // a Contact edited in place
  const contacts = panel.locator('[data-fold="contacts"]');
  await openFold(panel, 'contacts');
  await contacts.locator('.cic-rel-p__person', { hasText: 'E2E Relp Dana Lee' }).getByRole('button', { name: 'Edit' }).click();
  await expect(contacts.getByLabel('Name', { exact: true })).toBeFocused();
  await contacts.getByLabel('Job title', { exact: true }).fill('Head of design');
  await contacts.getByRole('button', { name: 'Save contact' }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Saved.');
  await expect(contacts.locator('.cic-rel-p__person', { hasText: 'E2E Relp Dana Lee' })).toContainText('Head of design');

  // "Add a contact" makes one at this Organization; only one form is open at a time
  await contacts.getByRole('button', { name: 'Add a contact' }).click();
  await expect(contacts.locator('form')).toHaveCount(1);
  await contacts.getByLabel('Name', { exact: true }).fill('E2E Relp Sam Ortiz');
  await contacts.getByLabel('Email', { exact: true }).fill('e2e.relp.sam.acme@example.com');
  await contacts.getByRole('button', { name: 'Add contact' }).click();
  const sam = contacts.locator('.cic-rel-p__person', { hasText: 'E2E Relp Sam Ortiz' });
  await expect(sam).toContainText('e2e.relp.sam.acme@example.com');
  const made = (await (await rel(page, 'GET', 'index')).json()).contacts.find((c) => c.email === 'e2e.relp.sam.acme@example.com');
  await request.post(R + 'relp-mark', { data: { id: made.id } });
  expect(made.org).toBe(acme.oid);

  // Remove: after the confirm, it moves to the Contact's past organizations
  let asked = '';
  page.once('dialog', (d) => { asked = d.message(); d.accept(); });
  await sam.getByRole('button', { name: 'Remove' }).click();
  await expect(sam).toHaveCount(0);
  expect(asked).toBe('Remove E2E Relp Sam Ortiz from E2E Relp Acme Studio? They stay a Contact, with E2E Relp Acme Studio under past organizations.');
  const samPanel = await openPanel(page, `#contact-${made.id}`, 'E2E Relp Sam Ortiz');
  await openFold(samPanel, 'details');
  await expect(samPanel.locator('.cic-rel-p__past')).toContainText('E2E Relp Acme Studio');
  await expect(samPanel.getByLabel('Organization', { exact: true })).toHaveValue('0');

  // a Partner: the Relationship can't be changed here
  const pid = (await seed(request, { orgs: [{ name: 'E2E Relp Partner Co', level: 'Gold', rel: 'partner' }] })).orgs[0];
  const p = await openPanel(page, `#org-${pid}`, 'E2E Relp Partner Co');
  await expect(p.getByLabel('Relationship')).toBeDisabled();
  await expect(p.getByLabel('Relationship')).toHaveValue('partner');
  await expect(p.locator('#cic-rel-p-rel-help')).toHaveText('Partner while it has a Partnership level (Gold).');
  // Acme back to Engaged for the specs after
  await rel(page, 'POST', `org/${acme.oid}`, { relationship: 'engaged' });
});

test("a connected Contact's panel shows account fields read-only", async ({ page, request }) => {
  await request.post(R + 'contact-reset');
  const cid = (await (await request.post(R + 'contact-make', { data: { name: 'E2E Contact Relp Staff', email: 'e2e.relp.conn@example.com' } })).json()).id;
  expect((await request.post(R + 'contact-account', { data: { email: 'e2e.relp.conn@example.com', name: 'E2E Relp Connie', kind: 'alumni', phone: '555-0100', class_year: 2012, program: 'gd', title: 'Art director' } })).ok()).toBeTruthy();
  await login(page, 'admin');
  await givePermission(page); // contact-reset takes Manage relationships away
  const panel = await openPanel(page, `#contact-${cid}`, 'E2E Relp Connie');
  // the values kept when it connected, at the top of Notes
  await expect(panel.locator('.cic-rel-p__kept')).toContainText('These were the Contact’s details when it connected to the account, where they differed:');
  await expect(panel.locator('.cic-rel-p__kept li')).toHaveText([`${apToday()}: Name: E2E Contact Relp Staff (account: E2E Relp Connie)`]);
  await openFold(panel, 'details');
  await expect(panel.locator('.cic-rel-p__note-box')).toHaveText('Connected to E2E Relp Connie’s account (e2e.relp.conn@example.com). Their name, email, phone, job title, class year and degree come from their account and only they can change them.');
  for (const k of ['name', 'email', 'phone', 'title', 'class-year', 'degree']) await expect(panel.locator(`#cic-rel-p-d-${k}`), k).toHaveCount(0);
  await expect(panel.locator('.is-locked', { hasText: 'Class year' })).toContainText('2012');
  await expect(panel.locator('.is-locked', { hasText: 'Degree' })).toContainText('Graphic Design');
  await panel.getByLabel('LinkedIn').fill('https://www.linkedin.com/in/connie-e2e');
  await panel.getByLabel('Tags', { exact: true }).fill('E2E Relp alum, E2E Relp judge');
  await panel.getByRole('button', { name: 'Save details' }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Saved.');
  const got = await (await rel(page, 'GET', `contact/${cid}`)).json();
  expect(got).toMatchObject({ name: 'E2E Relp Connie', linkedin: 'https://www.linkedin.com/in/connie-e2e', classYear: '2012' });
  expect([...got.tags].sort()).toEqual(['E2E Relp alum', 'E2E Relp judge']);
});

test('markup in a summary and a note shows as text', async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Relp Markup Org', raw_name: 'E2E Relp Org ' + MK, rel: 'engaged' }],
    contacts: [{ name: 'E2E Relp Markup Person', raw_name: 'E2E Relp Person ' + MK, raw_tag: 'E2E Relp tag ' + MK, org: 0 }],
    touchpoints: [{ contact: 0, date: '', kind: 'meeting', summary: 'Summary ' + MK + ' </script>' }],
    notes: [{ contact: 0, text: 'Note ' + MK }],
  });
  await login(page, 'admin');
  const panel = await openPanel(page, `#contact-${made.contacts[0]}`, 'E2E Relp Person ' + MK);
  await expect(panel.locator('.cic-rel-p__sub')).toHaveText('E2E Relp Org ' + MK);
  await expect(panel.locator('.cic-rel-p__tp .cic-rel-p__line')).toHaveText('Meeting at E2E Relp Org ' + MK);
  await expect(panel.locator('.cic-rel-p__tp .cic-rel-p__text')).toHaveText('Summary ' + MK + ' </script>');
  await expect(panel.locator('.cic-rel-p__note .cic-rel-p__text')).toHaveText('Note ' + MK);
  await openFold(panel, 'details');
  await expect(panel.getByLabel('Tags', { exact: true })).toHaveValue('E2E Relp tag ' + MK);
  await panel.locator('a.cic-rel-p__org').click();
  await expect(panel.locator('#cic-rel-p-name')).toHaveText('E2E Relp Org ' + MK);
  await expect(panel.locator('.cic-rel-p__tp .cic-rel-p__line')).toHaveText('Meeting with E2E Relp Person ' + MK);
  await expect(panel.locator('[data-fold="contacts"] .cic-rel__name')).toHaveText(['E2E Relp Person ' + MK]);
  await openFold(panel, 'log');
  await expect(panel.getByLabel('With', { exact: true }).locator('option').nth(1)).toHaveText('E2E Relp Person ' + MK);
  // the Contact's row in the list, with its tag
  await page.keyboard.press('Escape');
  await search(page, 'relp person onerror');
  expect(await namesUnder(page, 'Contacts')).toEqual(['E2E Relp Person ' + MK]);
  await expect(page.locator('h2.cic-rel__h:text-is("Contacts") + ul .cic-rel__tag')).toHaveText(['E2E Relp tag ' + MK]);
  await expect(page.locator('#cic-rel img')).toHaveCount(0);
  await page.waitForTimeout(300);
  expect(await page.evaluate(() => window.__y)).toBeUndefined();
});

test("a Contact's panel opened from the address lists every Organization once the index arrives", async ({ page, request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Relp Late Alpha' }, { name: 'E2E Relp Late Beta' }, { name: 'E2E Relp Late Gamma' }],
    contacts: [{ name: 'E2E Relp Late Person', email: 'e2e.relp.late@example.com', org: 1 }],
  });
  await login(page, 'admin');
  // the index is held until the panel has drawn
  let release;
  const held = new Promise((r) => { release = r; });
  await page.route('**/ci/v1/rel/index**', async (route) => { await held; await route.continue(); });
  await page.goto(PAGE + `#contact-${made.contacts[0]}`);
  const panel = page.locator('#cic-rel-panel');
  await expect(panel.locator('#cic-rel-p-name')).toHaveText('E2E Relp Late Person');
  await openFold(panel, 'details');
  const orgSelect = panel.getByLabel('Organization', { exact: true });
  await expect(orgSelect.locator('option')).toHaveText(['None', 'E2E Relp Late Beta']);
  await panel.getByLabel('City', { exact: true }).fill('E2E Relp typed city');
  await panel.getByLabel('City', { exact: true }).focus();
  release();
  await expect(page.locator('#cic-rel-count')).toContainText(/\d/);
  // every Organization is in the select now; what was typed, the choice and the focus stay
  const names = await orgSelect.locator('option').allInnerTexts();
  for (const n of ['E2E Relp Late Alpha', 'E2E Relp Late Beta', 'E2E Relp Late Gamma']) expect(names).toContain(n);
  await expect(orgSelect).toHaveValue(String(made.orgs[1]));
  await expect(panel.getByLabel('City', { exact: true })).toHaveValue('E2E Relp typed city');
  await expect(panel.getByLabel('City', { exact: true })).toBeFocused();
  await page.unroute('**/ci/v1/rel/index**');
  // closing now asks, as the city is typed and not saved
  page.once('dialog', (d) => d.accept());
  await page.keyboard.press('Escape');
  await expect(panel).toBeHidden();
});

test('closing with something typed asks first', async ({ page }) => {
  await login(page, 'admin');
  const panel = await openPanel(page, `#org-${acme.oid}`, 'E2E Relp Acme Studio');
  await panel.locator('.cic-rel-p__acts').getByRole('button', { name: 'Log touchpoint' }).click();
  const what = panel.getByLabel('What happened', { exact: true });
  await what.fill('E2E Relp half a thought');
  // Escape, then Cancel: still open, with the text and the focus
  let asked = '';
  page.once('dialog', (d) => { asked = d.message(); d.dismiss(); });
  await page.keyboard.press('Escape');
  await expect.poll(() => asked).toBe('Close without saving? What you typed will be lost.');
  await expect(panel).toBeVisible();
  await expect(what).toHaveValue('E2E Relp half a thought');
  await expect(what).toBeFocused();
  // the scrim asks too
  asked = '';
  page.once('dialog', (d) => { asked = d.message(); d.dismiss(); });
  await page.locator('#cic-rel-scrim').click({ position: { x: 20, y: 300 } });
  await expect.poll(() => asked).toBe('Close without saving? What you typed will be lost.');
  await expect(panel).toBeVisible();
  // Escape, then OK: closed
  page.once('dialog', (d) => d.accept());
  await page.keyboard.press('Escape');
  await expect(panel).toBeHidden();
  // the Close button with something typed: OK closes
  await openPanel(page, `#org-${acme.oid}`, 'E2E Relp Acme Studio');
  await panel.locator('.cic-rel-p__acts').getByRole('button', { name: 'Add note' }).click();
  await panel.getByLabel('New note', { exact: true }).fill('E2E Relp unsent note');
  asked = '';
  page.once('dialog', (d) => { asked = d.message(); d.accept(); });
  await panel.getByRole('button', { name: 'Close' }).click();
  await expect(panel).toBeHidden();
  expect(asked).toBe('Close without saving? What you typed will be lost.');
  // nothing typed: Escape closes without asking
  await openPanel(page, `#org-${acme.oid}`, 'E2E Relp Acme Studio');
  asked = '';
  page.once('dialog', (d) => { asked = d.message(); d.dismiss(); });
  await page.keyboard.press('Escape');
  await expect(panel).toBeHidden();
  expect(asked).toBe('');
  page.removeAllListeners('dialog');
});

test('the Relationship select is off while it saves', async ({ page, request }) => {
  const made = await seed(request, { orgs: [{ name: 'E2E Relp Slow Save Co', rel: 'engaged' }] });
  await login(page, 'admin');
  const panel = await openPanel(page, `#org-${made.orgs[0]}`, 'E2E Relp Slow Save Co');
  let release;
  const held = new Promise((r) => { release = r; });
  await page.route(`**/ci/v1/rel/org/${made.orgs[0]}`, async (route) => {
    if (route.request().method() === 'POST') await held;
    await route.continue();
  });
  const select = panel.getByLabel('Relationship');
  await select.selectOption('dormant');
  await expect(select).toBeDisabled();
  release();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Saved.');
  await expect(select).toBeEnabled();
  await expect(select).toHaveValue('dormant');
  await expect(select).toBeFocused();
  await page.unroute(`**/ci/v1/rel/org/${made.orgs[0]}`);
});

test('the panel works on a phone', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 800 });
  await login(page, 'admin');
  const panel = await openPanel(page, `#org-${acme.oid}`, 'E2E Relp Acme Studio');
  // once it has slid in, it is the viewport's width
  await expect.poll(async () => { const b = await panel.boundingBox(); return [Math.round(b.x), Math.round(b.width)]; }).toEqual([0, 375]);
  const close = await panel.getByRole('button', { name: 'Close' }).boundingBox();
  expect(close.width).toBeGreaterThanOrEqual(44);
  expect(close.height).toBeGreaterThanOrEqual(44);
  // the top bar stays in view while the panel scrolls to Details
  await openFold(panel, 'details');
  await panel.getByRole('button', { name: 'Save details' }).scrollIntoViewIfNeeded();
  expect(await panel.locator('#cic-rel-p-scroll').evaluate((el) => el.scrollTop)).toBeGreaterThan(0);
  const bar = await panel.locator('.cic-rel-p__bar').boundingBox();
  expect(Math.round(bar.y)).toBe(0);
  expect(await panel.getByLabel('Location', { exact: true }).evaluate((el) => getComputedStyle(el).fontSize)).toBe('16px');
  const wide = await page.evaluate(() => [...document.querySelectorAll('#cic-rel-panel *')].filter((el) => {
    const r = el.getBoundingClientRect();
    return r.width && r.right > window.innerWidth + 1;
  }).map((el) => el.tagName + '.' + el.className));
  expect(wide).toEqual([]);
  // and a touchpoint can be logged
  await panel.locator('.cic-rel-p__acts').getByRole('button', { name: 'Log touchpoint' }).click();
  await panel.getByLabel('What happened', { exact: true }).fill('Texted about the portfolio review.');
  await panel.locator('#cic-rel-p-tp-go').click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Touchpoint logged.');
  await expect(panel.locator('.cic-rel-p__tp').first()).toContainText('Texted about the portfolio review.');
});
