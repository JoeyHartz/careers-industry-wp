// People the site already knows: after an Expo is over, the people who took part are linked to Contacts (or Contacts are
// made for them, or they are held for staff to link) and logged as touchpoints. Serial; the helper route people-reset
// deletes the Expos, Organizations, Contacts and touchpoints this spec makes ("E2E People …"), and their held and done rows.
const crypto = require('crypto');
const { test, expect } = require('@playwright/test');
const { login, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REL = '/wp-json/ci/v1/rel/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';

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

/** Tick Manage relationships for the signed-in admin on Settings › Team and access (as spec 45 does). */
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

// ---------- The To link list on the Relationships page ----------

const PAGE = '/wp-admin/admin.php?page=cic-relationships';
const AXE = require('fs').readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const DANA = 'e2e.people.dana+rev@example.com';
const DANA_CONTACT = 'e2epeopledana@example.com';
const DANA_NAMESAKE = 'e2e-people-dana-two@elsewhere.example';
const LATER = 'e2e.people.later+rev@example.com';
const LATER_CONTACT = 'e2epeoplelater@example.com';
const BOLD = '<b>E2E People Bold</b>';
const BOLD_EMAIL = 'e2e.people.bold+rep@bold.example';
const BOLD_CONTACT = 'e2epeoplebold@bold.example';

/** relDate() in relationships.js: a Y-m-d as an AP date. */
const apDate = (ymd) => {
  const [y, m, d] = ymd.split('-');
  return ['Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'][m - 1] + ' ' + parseInt(d, 10) + ', ' + y;
};

/** Opens Relationships › Contacts › To link and waits for the list. */
async function openToLink(page) {
  await page.goto(PAGE + '&tab=contacts&seg=tolink');
  await expect(page.locator('#cic-rel-count')).toHaveText(/to link/);
}

/** Every visible button in the list is at least 24 by 24 CSS px (WCAG 2.5.8). */
async function targetsOk(page) {
  const small = await page.locator('#cic-rel-list button:visible, #cic-rel-list summary:visible').evaluateAll((els) => els
    .map((el) => { const r = el.getBoundingClientRect(); return { t: el.textContent.trim(), w: r.width, h: r.height }; })
    .filter((b) => b.w < 24 || b.h < 24));
  expect(small, JSON.stringify(small)).toEqual([]);
}

/** axe's WCAG 2.2 A and AA rules on the list find nothing. */
async function axeOk(page) {
  await page.addScriptTag({ content: AXE });
  const v = await page.evaluate(async () => (await window.axe.run('#cic-rel-list', { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] })).violations
    .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ')).join('; ')));
  expect(v, v.join('\n')).toEqual([]);
}

let list;

test('the To link list: rows under each event, with the suggestions, Compare and the Link buttons', async ({ page, request }) => {
  await request.post(R + 'people-reset');
  const r = await request.post(R + 'people-seed', {
    data: {
      reps: [{ name: BOLD, email: BOLD_EMAIL, org: 'E2E People Gamma' }],
      panelists: [],
      reviewers: [
        { name: 'E2E People Dana', email: DANA, org: ACME, title: 'Art Director' },
        { name: 'E2E People Later', email: LATER, org: '', title: '' },
      ],
      contacts: [
        { name: 'E2E People Dana Lee', email: DANA_CONTACT, org: ACME },
        { name: 'E2E People Dana', email: DANA_NAMESAKE },
        { name: 'E2E People Later Contact', email: LATER_CONTACT },
        { name: 'E2E People Bold Contact', email: BOLD_CONTACT },
      ],
      over: true,
    },
  });
  expect(r.ok(), await r.text()).toBeTruthy();
  list = await r.json();
  const n = await run(request, { kind: 'expo', id: String(list.expo) });
  expect(n).toMatchObject({ held: 3 });

  await page.setViewportSize({ width: 1280, height: 900 });
  await login(page, 'admin');
  await givePermission(page);
  await page.goto(PAGE + '&tab=contacts');
  const seg = page.locator('#cic-rel-bars [data-seg="tolink"]');
  await expect(seg).toHaveText('To link 3');
  await seg.click();
  await expect(page.locator('#cic-rel-count')).toHaveText('3 people to link');

  // grouped under the event's title and date
  const held = (await state(request)).held;
  const day = Object.values(held)[0].day;
  const h = page.locator('#cic-rel-list h2');
  await expect(h).toHaveCount(1);
  await expect(h).toContainText(/^E2E People Expo /);
  await expect(h).toContainText(apDate(day));

  // a row: the person, their role line, Might be: and each suggestion with its why
  const row = page.locator('#cic-rel-list li.cic-rel-pl__person', { hasText: DANA });
  await expect(row.locator('.cic-rel__sub')).toHaveText('Reviewer · ' + ACME);
  await expect(row.getByText('Might be:', { exact: true })).toBeVisible();
  const sugg = row.locator('.cic-rel-pl__sugg li');
  await expect(sugg).toHaveCount(2);
  await expect(sugg.nth(0)).toContainText(DANA_CONTACT);
  await expect(sugg.nth(0)).toContainText('Same email apart from dots or a +tag');
  await expect(sugg.nth(1)).toContainText('Same name');

  // the first suggestion's Link is the primary button; each Link is named with the Contact's email
  const links = row.locator('[data-pl-link]');
  await expect(links.nth(0)).toHaveText(`Link to E2E People Dana Lee (${DANA_CONTACT})`);
  await expect(links.nth(0)).toHaveClass(/button-primary/);
  await expect(links.nth(1)).toHaveText(`Link to E2E People Dana (${DANA_NAMESAKE})`);
  await expect(links.nth(1)).not.toHaveClass(/button-primary/);
  await expect(row.getByRole('button', { name: 'Create a new Contact for E2E People Dana' })).toBeVisible();
  await expect(row.getByRole('button', { name: 'Not now for E2E People Dana' })).toBeVisible();

  // Compare: the person and each suggestion field by field, a match marked " (same)" in words
  await row.locator('summary', { hasText: 'Compare' }).click();
  const table = row.locator('table');
  await expect(table).toBeVisible();
  // each suggestion's column is headed by its name with its email under it, as two suggestions can share a name
  // a comma only screen readers get keeps the name and the email apart in the heading's name
  await expect(table.locator('thead th')).toHaveText(['Reviewer · ' + ACME, 'E2E People Dana Lee, ' + DANA_CONTACT, 'E2E People Dana, ' + DANA_NAMESAKE]);
  await expect(table.locator('thead .cic-rel-pl__mail')).toHaveText([DANA_CONTACT, DANA_NAMESAKE]);
  await expect(table.locator('tbody th')).toHaveText(['Name', 'Email', 'Works at', 'Job title']);
  await expect(table.locator('tbody tr').nth(0).locator('td').nth(2)).toHaveText('E2E People Dana (same)');
  await expect(table.locator('tbody tr').nth(2).locator('td').nth(1)).toHaveText(ACME + ' (same)');
  await expect(table.locator('tbody tr').nth(1).locator('td').nth(1)).toHaveText(DANA_CONTACT);

  // a suggestion's name opens its panel
  await sugg.nth(0).locator('[data-open="contact"]').click();
  await expect(page.locator('#cic-rel-panel')).toBeVisible();
  await expect(page.locator('#cic-rel-p-name')).toHaveText('E2E People Dana Lee');
  await page.keyboard.press('Escape');
  await expect(page.locator('#cic-rel-panel')).toBeHidden();

  // a typed name with markup shows as text
  const bold = page.locator('#cic-rel-list li.cic-rel-pl__person', { hasText: BOLD_EMAIL });
  await expect(bold.locator('.cic-rel-pl__who')).toHaveText(BOLD);
  await expect(page.locator('#cic-rel-list b')).toHaveCount(0);

  await targetsOk(page);
  await axeOk(page);
});

test('Link and Not now answer in the row, move the focus there, and the count drops', async ({ page, request }) => {
  await page.setViewportSize({ width: 1280, height: 900 });
  await login(page, 'admin');
  await openToLink(page);
  await expect(page.locator('#cic-rel-count')).toHaveText('3 people to link');

  const row = page.locator('#cic-rel-list li.cic-rel-pl__person', { hasText: DANA });
  await row.locator('[data-pl-link]').first().click();
  const said = row.locator('[role="status"]');
  await expect(said).toHaveText('Linked to E2E People Dana Lee. Touchpoint logged.');
  await expect(said).toBeFocused();
  await expect(page.locator('#cic-rel-count')).toHaveText('2 people to link');
  await expect(page.locator('#cic-rel-bars [data-seg="tolink"]')).toHaveText('To link 2');
  await expect(row.locator('[data-pl-link]')).toHaveCount(0);
  const s = await state(request);
  expect(s.done[personKey('expo-' + list.expo, DANA)]).toBe(list.contacts[0]);

  const later = page.locator('#cic-rel-list li.cic-rel-pl__person', { hasText: LATER });
  await later.getByRole('button', { name: 'Not now for E2E People Later' }).click();
  await expect(later.locator('[role="status"]')).toHaveText('Not now. E2E People Later comes back after the next run.');
  await expect(later.locator('[role="status"]')).toBeFocused();
  await expect(page.locator('#cic-rel-count')).toHaveText('1 person to link');

  await targetsOk(page);
  await axeOk(page);
});

test('a person whose suggested Contacts are gone still has Create and Not now', async ({ page }) => {
  await login(page, 'admin');
  await page.route('**/ci/v1/rel/people*', async (route) => {
    if (route.request().method() !== 'GET') return route.continue();
    const res = await route.fetch();
    const body = await res.json();
    body.events.forEach((e) => e.people.forEach((p) => { p.sugg = []; }));
    await route.fulfill({ response: res, json: body });
  });
  await openToLink(page);
  const bold = page.locator('#cic-rel-list li.cic-rel-pl__person', { hasText: BOLD_EMAIL });
  await expect(bold.getByText('Might be:', { exact: true })).toHaveCount(0);
  await expect(bold.locator('summary')).toHaveCount(0);
  await expect(bold.getByRole('button', { name: 'Create a new Contact for ' + BOLD })).toBeVisible();
  await expect(bold.getByRole('button', { name: 'Not now for ' + BOLD })).toBeVisible();
});

test('on a phone the list fits 320 px with no sideways scroll, and Create empties it', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await login(page, 'admin');
  await openToLink(page);
  await expect(page.locator('#cic-rel-count')).toHaveText('1 person to link');
  const bold = page.locator('#cic-rel-list li.cic-rel-pl__person', { hasText: BOLD_EMAIL });
  await bold.locator('summary').click();
  await targetsOk(page);
  await axeOk(page);

  await page.setViewportSize({ width: 320, height: 800 });
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
  await targetsOk(page);

  await bold.getByRole('button', { name: 'Create a new Contact for ' + BOLD }).click();
  const said = bold.locator('[role="status"]');
  await expect(said).toHaveText(/^Created a Contact for .*E2E People Bold.*\. Touchpoint logged\.$/);
  await expect(said).toBeFocused();
  await expect(page.locator('#cic-rel-count')).toHaveText('Nobody to link.');
  await expect(page.locator('#cic-rel-bars [data-seg="tolink"]')).toHaveText('To link');
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);

  // opened again with nobody held, the list says so
  await openToLink(page);
  await expect(page.locator('#cic-rel-count')).toHaveText('Nobody to link.');
});

/** Seeds one Reviewer, DANA, at two over Expos, with five Contacts near them (cic_people_sugg() keeps five), and runs both. */
async function seedTwice(request) {
  await request.post(R + 'people-reset');
  const dana = { name: 'E2E People Dana', email: DANA, org: ACME, title: 'Art Director' };
  const near = [{ name: 'E2E People Dana Lee', email: DANA_CONTACT, org: ACME }]
    .concat([1, 2, 3, 4].map((i) => ({ name: 'E2E People Dana', email: `e2e-people-dana-${i}@elsewhere.example` })));
  for (const contacts of [near, []]) {
    const r = await request.post(R + 'people-seed', { data: { reps: [], panelists: [], reviewers: [dana], contacts, over: true } });
    expect(r.ok(), await r.text()).toBeTruthy();
    expect(await run(request, { kind: 'expo', id: String((await r.json()).expo) })).toMatchObject({ held: 1 });
  }
}

/** The accessible name of each button and summary in the list (aria-label, or else the text, screen-reader text included). */
const buttonNames = (page) => page.locator('#cic-rel-list button, #cic-rel-list summary').evaluateAll((els) => els
  .map((el) => el.getAttribute('aria-label') || el.textContent.replace(/\s+/g, ' ').trim()));

test('one person held at two events with five same-name suggestions: no two buttons in the list share a name', async ({ page, request }) => {
  await seedTwice(request);
  await page.setViewportSize({ width: 1280, height: 900 });
  await login(page, 'admin');
  await openToLink(page);
  await expect(page.locator('#cic-rel-count')).toHaveText('2 people to link');
  await expect(page.locator('#cic-rel-list h2')).toHaveCount(2);
  const rows = page.locator('#cic-rel-list li.cic-rel-pl__person');
  await expect(rows).toHaveCount(2);
  for (const i of [0, 1]) {
    await expect(rows.nth(i).locator('.cic-rel-pl__sugg li')).toHaveCount(5);
    // the words shown stay as they are in every row
    await expect(rows.nth(i).locator('[data-pl-link]').nth(1)).toHaveText(/^Link to E2E People Dana \(e2e-people-dana-\d@elsewhere\.example\)$/);
    await expect(rows.nth(i).locator('[data-pl-create]')).toHaveText('Create a new Contact');
  }

  const names = await buttonNames(page);
  expect(names.length).toBe(2 * (5 + 5 + 1 + 2)); // per row: 5 suggestion names, 5 Links, Compare, Create, Not now
  const twice = names.filter((n, i) => names.indexOf(n) !== i);
  expect(twice, twice.join('\n')).toEqual([]);
  // the names say which person at which event, and which Contact
  const title = await page.locator('#cic-rel-list h2').first().evaluate((h) => h.firstChild.textContent.trim());
  expect(names).toContain(`Link to E2E People Dana Lee (${DANA_CONTACT}): E2E People Dana at ${title}`);
  expect(names).toContain(`Create a new Contact for E2E People Dana at ${title}`);
  expect(names).toContain(`E2E People Dana Lee (${DANA_CONTACT}), might be E2E People Dana at ${title}`);
  await axeOk(page);
});

test('on a phone Compare shows one block per suggestion: no sideways scroll at 320 px and no field label broken', async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 800 });
  await login(page, 'admin');
  await openToLink(page);
  const row = page.locator('#cic-rel-list li.cic-rel-pl__person').first();
  await row.locator('summary').click();
  await expect(row.locator('table')).toBeHidden();
  const blocks = row.locator('.cic-rel-pl__block');
  await expect(blocks).toHaveCount(6); // the person, then each of the five suggestions
  await expect(blocks.nth(0)).toBeVisible();
  await expect(blocks.nth(0).locator('.cic-rel-pl__bh')).toHaveText('Reviewer · ' + ACME);
  const lee = blocks.filter({ hasText: DANA_CONTACT });
  await expect(lee.locator('.cic-rel-pl__bh')).toHaveText('E2E People Dana Lee, ' + DANA_CONTACT);
  await expect(lee.locator('dt')).toHaveText(['Name', 'Email', 'Works at', 'Job title']);
  await expect(lee.locator('dd').nth(2)).toHaveText(ACME + ' (same)');
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);

  // every field label sits on one line: its text makes one box, not fragments
  const broken = await row.locator('.cic-rel-pl__pairs dt').evaluateAll((els) => els.filter((el) => {
    const r = document.createRange();
    r.selectNodeContents(el);
    return r.getClientRects().length !== 1 || el.scrollWidth > el.clientWidth;
  }).map((el) => el.textContent));
  expect(broken, broken.join(', ')).toEqual([]);
  await targetsOk(page);
  await axeOk(page);
});

test('a Link or an Erasure between two events of one run is not undone by the next event', async ({ request }) => {
  // the daily run does every event in one request; another request that takes the lock between two of them writes the
  // option rows, and the next event must read them again rather than write back what it read for the first
  await request.post(R + 'people-reset');
  const one = { name: 'E2E People Race One', email: 'e2e.people.race1+x@example.com' };
  const two = { name: 'E2E People Race Two', email: 'e2e.people.race2+z@example.com' };
  // each Expo: one Reviewer held (a Contact near them), and one made a new Contact (so the run writes both rows)
  const seedOne = async (held, contact, made) => {
    const r = await request.post(R + 'people-seed', {
      data: { reps: [], panelists: [], reviewers: [{ ...held, org: '', title: '' }, { name: made.name, email: made.email, org: '', title: '' }], contacts: [{ name: held.name + ' Contact', email: contact }], over: true },
    });
    expect(r.ok(), await r.text()).toBeTruthy();
    return (await r.json()).expo;
  };
  const a = await seedOne(one, 'e2epeoplerace1@example.com', { name: 'E2E People Race New A', email: 'e2e-people-race-a@example.com' });
  const b = await seedOne(two, 'e2epeoplerace2@example.com', { name: 'E2E People Zeta Newcomer', email: 'zeta.newcomer.e2e@people.example.org' });
  const heldOne = personKey('expo-' + a, one.email);
  const linked = `expo-${a}-ffffffffffff`; // a done key another request wrote, as staff's Link does
  const r = await request.post(R + 'people-race', { data: { first: a, then: b, unheld: heldOne, done: linked } });
  expect(r.ok(), await r.text()).toBeTruthy();
  const s = await r.json();
  // the second event did run: it held its person and made its other one a Contact, so it wrote both rows
  expect(s.held[personKey('expo-' + b, two.email)]).toBeTruthy();
  expect(s.done[personKey('expo-' + b, 'zeta.newcomer.e2e@people.example.org')]).toBeGreaterThan(0);
  expect(s.held[heldOne]).toBeUndefined(); // the row the Erasure took stays gone
  expect(s.done[linked]).toBe(1); // the key the Link marked done stays
});

// ---------- Review Focus: two roles, Administrators, and locked fields ----------

/** people-state for these emails. */
async function stateOf(request, emails) {
  const r = await request.get(R + 'people-state?emails=' + encodeURIComponent(emails.join(',')));
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

/** people-seed with what is given, over; the seed's answer. */
async function seedOver(request, data) {
  const r = await request.post(R + 'people-seed', { data: { reps: [], panelists: [], reviewers: [], contacts: [], over: true, ...data } });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

test('one email as a Representative and a Reviewer at one Expo is one person: one Contact, one touchpoint naming both roles', async ({ request }) => {
  await request.post(R + 'people-reset');
  const TWO = 'e2e-people-two-roles@acme.example';
  const x = await seedOver(request, {
    reps: [{ name: 'E2E People Two Roles', email: TWO, org: ACME }],
    reviewers: [{ name: 'E2E People Two Roles', email: TWO.toUpperCase(), org: ACME, title: 'Art Director' }],
  });
  const n = await run(request, { kind: 'expo', id: String(x.expo) });
  expect(n).toMatchObject({ linked: 0, created: 1, held: 0 });
  const s = await stateOf(request, [TWO]);
  const cid = s.contacts[TWO];
  expect(cid).toBeGreaterThan(0);
  const key = personKey('expo-' + x.expo, TWO);
  expect(Object.keys(s.done).filter((k) => !k.startsWith('o:'))).toEqual([key]);
  const mine = s.touchpoints.filter((t) => t.source.startsWith('p:'));
  expect(mine).toHaveLength(1);
  expect(mine[0]).toMatchObject({ source: 'p:' + key, contact: cid, org: 0, kind: 'career_fair' });
  expect(mine[0].summary).toMatch(/^Representative and Reviewer at E2E People Expo .+\.$/);
});

test('an Administrator’s email among the Representatives or the Panelists gets no Contact, no row and no touchpoint', async ({ request }) => {
  await request.post(R + 'people-reset');
  const ADMIN = 'admin@example.com'; // the admin account (tests/e2e/setup.sh)
  // a Contact with the admin's name, so the admin would be held if nothing stopped them
  const asRep = await seedOver(request, { reps: [{ name: 'Admin Example', email: ADMIN, org: ACME }], contacts: [{ name: 'Admin Example', email: 'e2e-people-admin-namesake@example.org' }] });
  const asPanelist = await seedOver(request, { panelists: [{ name: 'Admin Example', email: ADMIN }] });
  const before = (await stateOf(request, [ADMIN])).contacts[ADMIN];
  for (const x of [asRep, asPanelist]) {
    expect(await run(request, { kind: 'expo', id: String(x.expo) }), 'Expo ' + x.expo).toMatchObject({ linked: 0, created: 0, held: 0, skipped: 1 });
  }
  const s = await stateOf(request, [ADMIN]);
  expect(s.contacts[ADMIN]).toBe(before);
  for (const x of [asRep, asPanelist]) {
    const key = personKey('expo-' + x.expo, ADMIN);
    expect(s.held[key]).toBeUndefined();
    expect(s.done[key]).toBeUndefined();
    expect(s.touchpoints.filter((t) => t.source === 'p:' + key)).toHaveLength(0);
  }
});

test('a Contact connected to an account: neither the run nor Link writes a locked field or one already filled', async ({ page, request }) => {
  await request.post(R + 'people-reset');
  const ACCT = 'e2epeopleacct@alum.example';
  const NEARBY = 'e2e.people.acct+rev@alum.example';
  const x = await seedOver(request, {
    reviewers: [
      // the account's email exactly: the run links them to the connected Contact
      { name: 'E2E People Account', email: ACCT, org: ACME, title: 'Art Director' },
      // the same email apart from dots and a +tag: held, with the connected Contact to Link to
      { name: 'E2E People Account Too', email: NEARBY, org: ACME, title: 'Studio Head' },
    ],
    // the second Contact makes the Organization Acme, so what the Reviewers typed names one
    contacts: [{ name: 'E2E People Account', email: ACCT, org: BETA, connect: true }, { name: 'E2E People Elsewhere', email: 'e2e-people-elsewhere@acme.example', org: ACME }],
  });
  const cid = x.contacts[0];
  const contact = async () => (await (await request.get(R + 'contact?id=' + cid)).json());
  const was = await contact();
  expect(was.user).toBeGreaterThan(0);
  expect(was.title).toBe(''); // the account has no job title, and its job title is locked
  expect(was.org).toBe(x.orgs[BETA]); // the account has no Organization, so it isn't locked, but it is filled

  // the run: the Reviewer typed a job title and Acme, and the Contact keeps its empty, locked job title and Beta
  const n = await run(request, { kind: 'expo', id: String(x.expo) });
  expect(n).toMatchObject({ linked: 1, created: 0, held: 1 });
  let now = await contact();
  expect(now.title).toBe('');
  expect(now.org).toBe(x.orgs[BETA]);
  expect((await stateOf(request, [ACCT])).done[personKey('expo-' + x.expo, ACCT)]).toBe(cid);

  // staff Link the Reviewer, who typed a job title, to the same Contact
  await login(page, 'admin');
  await givePermission(page);
  const key = personKey('expo-' + x.expo, NEARBY);
  const held = (await stateOf(request, [NEARBY])).held[key];
  expect(held.sugg.map((g) => g.id)).toContain(cid);
  const out = await rel(page, 'POST', 'people/' + key, { action: 'link', contact: cid });
  expect(out.status(), await out.text()).toBe(200);
  now = await contact();
  expect(now.title).toBe('');
  expect(now.org).toBe(x.orgs[BETA]);
  expect(now.name).toBe('E2E People Account');
});

/** The screen of an Expo, or of a Review Event, as staff open it. */
const EXPO_SCREEN = '/wp-admin/admin.php?page=cic-events&tab=expo&expo=';
const REV_SCREEN = '/wp-admin/admin.php?page=cic-events&tab=reviews&ev=';

test('an Expo screen says what will happen until the Expo is over, with no button', async ({ page, request }) => {
  await request.post(R + 'people-reset');
  const r = await request.post(R + 'people-seed', { data: { reps: [{ name: 'E2E People Rep One', email: REP1, org: ACME }], panelists: [], reviewers: [], contacts: [], over: false } });
  expect(r.ok(), await r.text()).toBeTruthy();
  const { expo } = await r.json();
  await login(page, 'admin');
  await givePermission(page);
  await page.goto(EXPO_SCREEN + expo);
  await expect(page.getByRole('heading', { name: 'People who took part', level: 3 })).toBeVisible();
  await expect(page.locator('#people')).toContainText('Once this event is over, the people who took part are linked to Contacts and logged as touchpoints.');
  await expect(page.getByRole('button', { name: 'Log who took part now' })).toHaveCount(0);
});

test('an over Expo screen counts who is left to link, links to To link, and Log who took part now runs and says so', async ({ page, request }) => {
  await request.post(R + 'people-reset');
  const near = [{ name: 'E2E People Near Contact', email: NEAR_CONTACT }];
  const seeded = await request.post(R + 'people-seed', { data: { reps: [], panelists: [], reviewers: [{ name: 'E2E People Nearby', email: NEAR, org: '', title: '' }], contacts: near, over: true } });
  expect(seeded.ok(), await seeded.text()).toBeTruthy();
  const { expo } = await seeded.json();
  await login(page, 'admin');
  await givePermission(page);
  await page.goto(EXPO_SCREEN + expo);
  await expect(page.locator('#people')).toContainText('Everyone who took part is linked.');
  await expect(page.locator('#people a')).toHaveCount(0);
  await page.getByRole('button', { name: 'Log who took part now' }).click();
  await expect(page.locator('.notice-success')).toHaveText('Logged who took part: 0 linked, 0 new Contacts, 1 to link.');
  await expect(page).toHaveURL(/#people-h$/);
  await expect(page.locator('#people')).toContainText('1 person to link.');
  await expect(page.locator('#people').getByRole('link', { name: 'Link them on the Relationships page' })).toHaveAttribute('href', /page=cic-relationships&tab=contacts&seg=tolink$/);
});

test('Log who took part now while someone else holds the rows says so as an error, not as counts, and runs nothing', async ({ page, request }) => {
  await request.post(R + 'people-reset');
  const { expo } = await (await request.post(R + 'people-seed', { data: { reps: [], panelists: [], reviewers: [{ name: 'E2E People Nearby', email: NEAR, org: '', title: '' }], contacts: [{ name: 'E2E People Near Contact', email: NEAR_CONTACT }], over: true } })).json();
  await login(page, 'admin');
  await givePermission(page);
  await page.goto(EXPO_SCREEN + expo);
  const before = await state(request);
  // the run waits up to 10 seconds for the lock, so the hold outlasts that
  const hold = request.post(R + 'people-hold?secs=14', { timeout: 30000 });
  await expect.poll(async () => (await (await request.get(R + 'people-hold')).json()).held, { timeout: 5000 }).toBe(true);
  await page.getByRole('button', { name: 'Log who took part now' }).click({ timeout: 20000 });
  await expect(page.locator('.notice-error')).toHaveText('Someone else is linking people right now. Try again in a moment.', { timeout: 20000 });
  await expect(page.locator('.notice-success')).toHaveCount(0);
  await expect(page).toHaveURL(/#people-h$/);
  expect((await hold).ok()).toBeTruthy();
  expect(await state(request)).toEqual(before);
});

test('without Manage relationships neither screen has the section, and a valid form post is refused with nothing changed', async ({ page, request }) => {
  await request.post(R + 'people-reset');
  const { expo } = await (await request.post(R + 'people-seed', { data: { reps: [], panelists: [], reviewers: [{ name: 'E2E People Nearby', email: NEAR, org: '', title: '' }], contacts: [{ name: 'E2E People Near Contact', email: NEAR_CONTACT }], over: true } })).json();
  const rev = (await (await request.post(R + 'people-rev')).json()).id;
  await login(page, 'admin');
  await givePermission(page);
  await page.goto(EXPO_SCREEN + expo);
  const nonce = await page.locator('#people input[name="_wpnonce"]').inputValue(); // a real nonce, taken while the permission is held
  await request.post(R + 'task-reset'); // takes Manage relationships from the admin
  for (const url of [EXPO_SCREEN + expo, REV_SCREEN + rev]) {
    await page.goto(url);
    await expect(page.getByRole('heading', { name: 'People who took part' })).toHaveCount(0);
  }
  const before = await state(request);
  const res = await page.request.post('/wp-admin/admin-post.php', { form: { action: 'cic_people_run', cic_people_kind: 'expo', cic_people_id: String(expo), _wpnonce: nonce }, failOnStatusCode: false });
  expect(res.status()).toBe(403);
  expect(await res.text()).toContain('You need Manage relationships for this.');
  expect(await state(request)).toEqual(before);
});

test('a valid form post for an event that is not over, is cancelled, is the Expo’s own Review Event, or is unknown is refused and runs nothing', async ({ page, request }) => {
  await request.post(R + 'people-reset');
  const notOver = await (await request.post(R + 'people-seed', { data: { reps: [], panelists: [], reviewers: [{ name: 'E2E People Nearby', email: NEAR, org: '', title: '' }], contacts: [{ name: 'E2E People Near Contact', email: NEAR_CONTACT }], over: false } })).json();
  const reviewer = [{ name: 'E2E People Nearby', email: NEAR, org: '', title: '' }];
  const over = await (await request.post(R + 'people-seed', { data: { reps: [], panelists: [], reviewers: reviewer, contacts: [], over: true } })).json(); // over, so only its uid says its Review Event isn't staff's to run
  const cancelledExpo = await (await request.post(R + 'people-seed', { data: { reps: [], panelists: [], reviewers: reviewer, contacts: [], over: true, cancel: true } })).json();
  const cancelledRev = (await (await request.post(R + 'people-rev', { data: { cancel: true } })).json()).id;
  await login(page, 'admin');
  await givePermission(page);
  await page.goto(EXPO_SCREEN + over.expo);
  const nonce = await page.locator('#people input[name="_wpnonce"]').inputValue();
  const before = await state(request);
  const refusal = 'This event isn’t over yet, so there is nobody to log.';
  const post = async (kind, id) => {
    const res = await page.request.post('/wp-admin/admin-post.php', { form: { action: 'cic_people_run', cic_people_kind: kind, cic_people_id: String(id), _wpnonce: nonce } });
    const html = await res.text();
    expect(html, kind + ' ' + id).not.toContain('Logged who took part');
    expect(html, kind + ' ' + id).toContain(refusal);
  };
  await post('expo', notOver.expo);
  await post('rev', notOver.review); // the Expo's own Review Event, not over
  await post('rev', over.review); // the Expo's own Review Event, over: refused by its uid alone
  await post('expo', cancelledExpo.expo);
  await post('rev', cancelledRev);
  await post('rev', 'deadbeef');
  await post('expo', 999999999);
  expect(await state(request)).toEqual(before);
  expect((await state(request)).held).toEqual({});
});

test('a past Review Event screen has the same section and button, and a Review Event not over has the waiting sentence', async ({ page, request }) => {
  const rev = (await (await request.post(R + 'people-rev')).json()).id;
  const upcoming = (await (await request.get(R + 'rev-event')).json()).id;
  await login(page, 'admin');
  await givePermission(page);
  await page.goto(REV_SCREEN + upcoming);
  await expect(page.getByRole('heading', { name: 'People who took part', level: 3 })).toBeVisible();
  await expect(page.locator('#people')).toContainText('Once this event is over, the people who took part are linked to Contacts and logged as touchpoints.');
  await expect(page.getByRole('button', { name: 'Log who took part now' })).toHaveCount(0);

  await page.goto(REV_SCREEN + rev);
  await expect(page.locator('#people')).toContainText('Everyone who took part is linked.');
  await page.getByRole('button', { name: 'Log who took part now' }).click();
  await expect(page.locator('.notice-success')).toHaveText('Logged who took part: 0 linked, 0 new Contacts, 0 to link.');
  await expect(page).toHaveURL(/#people-h$/);
});
