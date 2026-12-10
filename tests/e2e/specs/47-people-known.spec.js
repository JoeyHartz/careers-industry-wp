// People the site already knows: after an Expo is over, the people who took part are linked to Contacts (or Contacts are
// made for them, or they are held for staff to link) and logged as touchpoints. Serial; the helper route people-reset
// deletes the Expos, Organizations, Contacts and touchpoints this spec makes ("E2E People …"), and their held and done rows.
const crypto = require('crypto');
const { test, expect } = require('@playwright/test');
const { login, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REL = '/wp-json/ci/v1/rel/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=perms';

const ACME = 'E2E People Acme';
const BETA = 'E2E People Beta';
const REP1 = 'e2e-people-rep1@acme.example';
const REP2 = 'e2e-people-rep2@beta.example';
const PANEL = 'e2e-people-pan@example.com';
const REVIEWER = 'e2e-people-rev@example.com';
const NEAR = 'e2e.people.near+expo@example.com';
const NEAR_CONTACT = 'e2epeoplenear@example.com';
const STUDENT = 'student3@illinois.edu'; // a student account (tests/e2e/setup.sh)
const SAM = 'e2e-people-namesake@example.org'; // a Contact with the student's name: near them, so only the student skip keeps them unheld

/** A person's key at an event, as cic_people_key() makes it. */
const personKey = (eventKey, email) => eventKey + '-' + crypto.createHash('md5').update(email.toLowerCase()).digest('hex').slice(0, 12);

async function state(request) {
  const r = await request.get(R + 'people-state?emails=' + encodeURIComponent([REP1, REP2, PANEL, REVIEWER, NEAR, STUDENT].join(',')));
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

async function run(request, data) {
  const r = await request.post(R + 'people-run', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

let seed;
let ev;

test.beforeAll(async ({ request }) => {
  await request.post(R + 'people-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'people-reset');
  await request.post(R + 'task-reset'); // takes Manage relationships from the admin again
});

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

test('after an Expo is over, everyone who took part is linked, created or held, and logged once', async ({ request }) => {
  const r = await request.post(R + 'people-seed', {
    data: {
      reps: [
        { name: 'E2E People Rep One', email: REP1, org: ACME },
        { name: 'E2E People Rep Two', email: REP2, org: BETA },
        { name: 'Sam student3', email: STUDENT, org: BETA },
      ],
      panelists: [{ name: 'E2E People Panelist', email: PANEL }],
      reviewers: [
        { name: 'E2E People Reviewer', email: REVIEWER, org: ACME, title: 'Art Director' },
        { name: 'E2E People Nearby', email: NEAR, org: 'Somewhere Else', title: '' },
      ],
      contacts: [
        { name: 'E2E People Known', email: REP1, org: ACME },
        { name: 'E2E People Near Contact', email: NEAR_CONTACT },
        { name: 'Sam student3', email: SAM },
      ],
      over: true,
    },
  });
  expect(r.ok(), await r.text()).toBeTruthy();
  seed = await r.json();
  ev = 'expo-' + seed.expo;
  const [known, nearContact] = seed.contacts;

  const n = await run(request, { kind: 'expo', id: String(seed.expo) });
  // Rep One is linked; Rep Two, the Panelist and the Reviewer are new Contacts; the near one is held; the student is skipped
  expect(n).toEqual({ linked: 1, created: 3, held: 1, skipped: 1, orgs: 2 });

  const s = await state(request);
  const orgTps = s.touchpoints.filter((t) => t.source.startsWith('o:'));
  // each Exhibitor's Organization has exactly one touchpoint for the Expo, about the Organization alone
  for (const name of [ACME, BETA]) {
    const mine = orgTps.filter((t) => t.org === seed.orgs[name]);
    expect(mine, name).toHaveLength(1);
    expect(mine[0]).toMatchObject({ source: `o:${ev}-${seed.orgs[name]}`, contact: 0, kind: 'career_fair' });
    expect(mine[0].summary).toMatch(/^Exhibitor at E2E People Expo .+\.$/);
    // and its source is a done key, so it is never written again
    expect(s.done[`o:${ev}-${seed.orgs[name]}`]).toBeGreaterThan(0);
  }

  // the Reviewer's new Contact has one touchpoint, a portfolio review, about the Contact only
  const reviewer = s.contacts[REVIEWER];
  expect(reviewer).toBeGreaterThan(0);
  const revTps = s.touchpoints.filter((t) => t.contact === reviewer);
  expect(revTps).toHaveLength(1);
  expect(revTps[0]).toMatchObject({ source: 'p:' + personKey(ev, REVIEWER), org: 0, kind: 'portfolio_review' });
  expect(revTps[0].summary).toMatch(/^Reviewer at E2E People Expo .+\.$/);

  // a Representative whose email is an existing Contact's is linked to it, not made again
  expect(s.contacts[REP1]).toBe(known);
  const repTps = s.touchpoints.filter((t) => t.contact === known);
  expect(repTps).toHaveLength(1);
  expect(repTps[0]).toMatchObject({ source: 'p:' + personKey(ev, REP1), kind: 'career_fair' });
  expect(repTps[0].summary).toMatch(/^Representative at E2E People Expo .+\.$/);
  expect(s.done[personKey(ev, REP1)]).toBe(known);

  // a near match is held with that Contact as its suggestion, and has no touchpoint and no Contact of its own
  const nearKey = personKey(ev, NEAR);
  expect(s.held[nearKey]).toMatchObject({ key: nearKey, event: ev, email: NEAR, name: 'E2E People Nearby', roles: ['reviewer'], sugg: [{ id: nearContact, why: 'Same email apart from dots or a +tag' }] });
  expect(s.touchpoints.filter((t) => t.source === 'p:' + nearKey)).toHaveLength(0);
  expect(s.contacts[NEAR]).toBe(0);
  expect(s.done[nearKey]).toBeUndefined();

  // the student gets nothing: no Contact, no row (though a Contact has their name), no touchpoint, and their name is in
  // no summary
  const stuKey = personKey(ev, STUDENT);
  expect(s.contacts[STUDENT]).toBe(0);
  expect(s.held[stuKey]).toBeUndefined();
  expect(s.done[stuKey]).toBeUndefined();
  expect(s.touchpoints.filter((t) => t.source.includes(stuKey))).toHaveLength(0);
  for (const t of s.touchpoints) expect(t.summary).not.toMatch(/student3|Sam/i);
});

test('a second run of the same Expo changes nothing', async ({ request }) => {
  const before = await state(request);
  const n = await run(request, { kind: 'expo', id: String(seed.expo) });
  expect(n).toMatchObject({ linked: 0, created: 0, held: 1 });
  expect(await state(request)).toEqual(before);
});

test('an Exhibitor touchpoint staff deleted is not written again', async ({ request }) => {
  const src = `o:${ev}-${seed.orgs[ACME]}`;
  const n = await run(request, { kind: 'expo', id: String(seed.expo), drop: src });
  expect(n).toEqual({ linked: 0, created: 0, held: 1, skipped: 5, orgs: 2 }); // done keys count as skipped
  const s = await state(request);
  expect(s.touchpoints.filter((t) => t.source === src)).toHaveLength(0);
  expect(s.done[src]).toBeGreaterThan(0);
  expect(s.touchpoints.filter((t) => t.source === `o:${ev}-${seed.orgs[BETA]}`)).toHaveLength(1);
});

test('an Erasure by a held person’s email removes their held row', async ({ request }) => {
  const nearKey = personKey(ev, NEAR);
  expect((await state(request)).held[nearKey]).toBeTruthy();
  const r = await request.post(R + 'relp-erase', { data: { email: NEAR } });
  expect(r.ok(), await r.text()).toBeTruthy();
  const s = await state(request);
  expect(s.held[nearKey]).toBeUndefined();
  // the rest stays as it was
  expect(s.done[personKey(ev, REP1)]).toBeTruthy();
});

test('the To link routes are for staff with Manage relationships only', async ({ page, request }) => {
  const nearKey = personKey(ev, NEAR);
  const calls = [
    ['GET', 'people'],
    ['POST', 'people/' + nearKey, { action: 'later' }],
  ];
  for (const [method, path, data] of calls) {
    const out = await request.fetch(REL + path, { method, data, failOnStatusCode: false });
    expect(out.status(), method + ' ' + path + ' signed out').toBe(401);
  }
  await login(page, 'admin'); // an Administrator, but not given the permission
  for (const [method, path, data] of calls) {
    const out = await rel(page, method, path, data);
    expect(out.status(), method + ' ' + path + ' without the permission').toBe(403);
    expect((await out.json()).code).toBe('cic_rel_forbidden');
  }
});

test('GET rel/people lists the held person under its event with the suggestion, and rel/index counts them', async ({ page, request }) => {
  await run(request, { kind: 'expo', id: String(seed.expo) }); // the Erasure above took the row; the next run holds it again
  await login(page, 'admin');
  await givePermission(page);
  const nearKey = personKey(ev, NEAR);
  const nearContact = seed.contacts[1];

  const out = await rel(page, 'GET', 'people');
  expect(out.status()).toBe(200);
  expect(out.headers()['cache-control']).toContain('no-store');
  const body = await out.json();
  const event = body.events.find((e) => e.key === ev);
  expect(event).toBeTruthy();
  expect(event.title).toMatch(/^E2E People Expo /);
  expect(event.day).toMatch(/^\d{4}-\d{2}-\d{2}$/);
  const person = event.people.find((p) => p.key === nearKey);
  expect(person).toMatchObject({ name: 'E2E People Nearby', email: NEAR, roles: ['Reviewer'], org: 'Somewhere Else', title: '' });
  expect(person.sugg).toEqual([{ id: nearContact, name: 'E2E People Near Contact', email: NEAR_CONTACT, title: '', orgName: '', why: 'Same email apart from dots or a +tag' }]);

  const index = await (await rel(page, 'GET', 'index')).json();
  expect(index.toLink).toBeGreaterThanOrEqual(1);
});

test('POST rel/people refuses an unknown key, a Contact that is not a suggestion, and an unknown action', async ({ page }) => {
  await login(page, 'admin');
  const nearKey = personKey(ev, NEAR);

  const gone = await rel(page, 'POST', 'people/' + personKey(ev, 'nobody-here@example.com'), { action: 'later' });
  expect(gone.status()).toBe(404);
  expect((await gone.json()).code).toBe('cic_rel_missing');

  const other = seed.contacts[0]; // a Contact, but not this person's suggestion
  const bad = await rel(page, 'POST', 'people/' + nearKey, { action: 'link', contact: other });
  expect(bad.status()).toBe(400);
  const badBody = await bad.json();
  expect(badBody.data.fields.contact).toBe('Contact: choose one from the list.');
  const none = await rel(page, 'POST', 'people/' + nearKey, { action: 'link' });
  expect(none.status()).toBe(400);
  expect((await none.json()).data.fields.contact).toBeTruthy();

  const odd = await rel(page, 'POST', 'people/' + nearKey, { action: 'delete' });
  expect(odd.status()).toBe(400);
  expect((await state(page.request)).held[nearKey]).toBeTruthy(); // nothing changed
});

test('Not now removes the row, and the next run holds the person again', async ({ page, request }) => {
  await login(page, 'admin');
  const nearKey = personKey(ev, NEAR);
  const out = await rel(page, 'POST', 'people/' + nearKey, { action: 'later' });
  expect(out.status(), await out.text()).toBe(200);
  const body = await out.json();
  expect(body).toMatchObject({ done: 'later', contact: 0, name: '' });
  expect(typeof body.toLink).toBe('number');
  expect((await state(request)).held[nearKey]).toBeUndefined();
  expect((await state(request)).done[nearKey]).toBeUndefined();
  const again = await rel(page, 'POST', 'people/' + nearKey, { action: 'later' });
  expect(again.status()).toBe(404);

  await run(request, { kind: 'expo', id: String(seed.expo) });
  expect((await state(request)).held[nearKey]).toBeTruthy();
});

test('Link logs one touchpoint, marks the key done, and keeps the Contact\'s own job title', async ({ page, request }) => {
  await login(page, 'admin');
  const nearKey = personKey(ev, NEAR);
  const nearContact = seed.contacts[1];
  // the Contact already has a job title: Link only fills empty fields
  const set = await rel(page, 'POST', 'contact/' + nearContact, { name: 'E2E People Near Contact', email: NEAR_CONTACT, title: 'Studio Lead' });
  expect(set.status(), await set.text()).toBe(200);

  const out = await rel(page, 'POST', 'people/' + nearKey, { action: 'link', contact: nearContact });
  expect(out.status(), await out.text()).toBe(200);
  const body = await out.json();
  expect(body).toMatchObject({ done: 'linked', contact: nearContact, name: 'E2E People Near Contact' });
  expect(typeof body.toLink).toBe('number');

  const s = await state(request);
  expect(s.held[nearKey]).toBeUndefined();
  expect(s.done[nearKey]).toBe(nearContact);
  const mine = s.touchpoints.filter((t) => t.source === 'p:' + nearKey);
  expect(mine).toHaveLength(1);
  expect(mine[0]).toMatchObject({ contact: nearContact, org: 0, kind: 'portfolio_review' });

  const panel = await (await rel(page, 'GET', 'contact/' + nearContact)).json();
  expect(JSON.stringify(panel)).toContain('Studio Lead');
  expect(JSON.stringify(panel)).not.toContain('Somewhere Else');
});
