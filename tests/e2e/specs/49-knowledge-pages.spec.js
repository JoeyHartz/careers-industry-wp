// Knowledge pages: the School's how-tos, policies and Event wrap-ups, linked to Events, Expos and Organizations.
// Staff-only. This spec covers the routes, every door a page could leak through, and the lists on the Event and Expo
// screens. Serial; the helper route kp-reset deletes the pages this spec makes ("E2E KP …", marked cic_e2e_kp), then
// runs plan-reset, which deletes the Events and Expos plan-event and plan-expo made, the Organizations relp-seed made,
// turns the module back on and takes Manage relationships from the admin.
const { test, expect } = require('@playwright/test');
const { login, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REL = '/wp-json/ci/v1/rel/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=perms';
const EXPO_ADMIN = '/wp-admin/admin.php?page=cic-events&tab=expo';
const LEAD = 'Not saved. Check the fields marked below.';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'kp-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'kp-reset');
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

/** A rel route's JSON, after checking the status. */
async function relOk(page, method, path, data, status = 200) {
  const r = await rel(page, method, path, data);
  expect(r.status(), await r.text()).toBe(status);
  return r.json();
}

/** A helper route's JSON, after checking it worked. */
async function helper(request, path, data) {
  const r = await request.post(R + path, { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

const seed = async (request, pages) => (await helper(request, 'kp-seed', { pages })).ids;
const makeEvent = async (request, data) => (await helper(request, 'plan-event', data)).id;
const makeExpo = async (request, data) => (await helper(request, 'plan-expo', data)).id;

/** Opens an Event's editor with the boxes showing, as spec 46 does. */
async function eventEditor(page, id) {
  await page.goto(`/wp-admin/post.php?post=${id}&action=edit`);
  await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
  await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
  const date = page.locator('#cic-ev-date');
  if (!(await date.isVisible())) {
    const toggle = page.getByRole('button', { name: /Meta Boxes/ }).first();
    await toggle.focus();
    await page.keyboard.press('Enter');
  }
  await expect(date).toBeVisible();
}

const uniq = () => Math.random().toString(36).slice(2, 8);

test('no door shows a page signed out, to a student or to an Administrator without Manage relationships', async ({ page, request }) => {
  const u = uniq();
  const TITLE = `E2E KP Door ${u}`;
  const FIND = `wombatfind${u}`; // searched for: a search page repeats it, so it isn't what the checks look for
  const SECRET = `quokkasecret${u}`; // only in the page's text
  const [id] = await seed(request, [{ title: TITLE, kind: 'policy', text: `Ask about ${FIND} first.\n\n${SECRET} is the code.` }]);
  const doors = [
    `/?p=${id}`,
    `/?post_type=ci_knowledge&p=${id}`,
    `/?s=${FIND}`,
    `/?s=${FIND}&feed=rss2`,
    '/feed/',
    `/wp-json/wp/v2/search?search=${FIND}`,
    '/wp-json/wp/v2/types',
    '/wp-sitemap.xml',
    '/wp-json/ci/v1/rel/knowledge',
    `/wp-admin/post.php?post=${id}&action=edit`,
    '/wp-admin/edit.php?post_type=ci_knowledge',
  ];
  /** Every door as one person: no title, no word of the text, and the staff route refused with status. */
  const tryDoors = async (ctx, who, nonce, status) => {
    for (const door of doors) {
      const headers = nonce && door.startsWith('/wp-json/') ? { 'X-WP-Nonce': nonce } : {};
      const res = await ctx.get(door, { headers, failOnStatusCode: false });
      const body = await res.text();
      expect(body, `${door} ${who}`).not.toContain(TITLE);
      expect(body, `${door} ${who}`).not.toContain(SECRET);
      expect(body, `${door} ${who}`).not.toContain(`kn-${id}`);
      if (door === '/wp-json/wp/v2/types') expect(body, who).not.toContain('ci_knowledge');
      if (door === '/wp-json/ci/v1/rel/knowledge') expect(res.status(), `${door} ${who}`).toBe(status);
    }
  };
  await tryDoors(request, 'signed out', '', 401);
  await login(page, 'student');
  await tryDoors(page.request, 'as a student', await restNonce(page), 403);
  await login(page, 'admin'); // kp-reset took Manage relationships away
  await tryDoors(page.request, 'as an Administrator without Manage relationships', await restNonce(page), 403);
  // the staff routes' other methods are refused too
  for (const [method, path, data] of [['POST', 'knowledge', { title: 'E2E KP x', kind: 'howto' }], ['POST', `knowledge/${id}`, { title: 'E2E KP x' }], ['DELETE', `knowledge/${id}`]]) {
    expect((await request.fetch(REL + path, { method, data, failOnStatusCode: false })).status(), `${method} ${path} signed out`).toBe(401);
    const out = await rel(page, method, path, data);
    expect(out.status(), `${method} ${path} without the permission`).toBe(403);
    expect((await out.json()).code).toBe('cic_rel_forbidden');
  }
  const kept = await (await request.get(R + 'kp-get?id=' + id)).json();
  expect(kept).toMatchObject({ status: 'private', type: 'ci_knowledge', title: TITLE });
});

test('staff list, add, change and delete knowledge pages through the routes', async ({ page, request }) => {
  await request.post(R + 'kp-reset');
  await login(page, 'admin');
  await givePermission(page);
  const me = await (await page.request.get('/wp-json/wp/v2/users/me', { headers: { 'X-WP-Nonce': await restNonce(page) } })).json();
  const orgs = (await helper(request, 'relp-seed', { orgs: [{ name: 'E2E KP Acme Labs' }, { name: 'E2E KP Gone Co', trash: true }] })).orgs;
  const [acme, goneOrg] = orgs;
  const event = await makeEvent(request, { title: 'KP Spring', start: '2027-03-04', status: 'publish' });
  const later = await makeEvent(request, { title: 'KP Later', start: '2027-05-06' });
  const expo = await makeExpo(request, { title: 'KP Fair', start: '2027-04-08' });

  // the list: every page, newest Updated first, in the row shape
  const [older, newer] = await seed(request, [
    { title: 'E2E KP Older', kind: 'howto', text: 'Book the dock.', events: String(event), expos: String(expo), orgs: String(acme), at: '2026-01-05' },
    { title: 'E2E KP Newer', kind: 'wrapup', text: '', at: '2026-02-05' },
  ]);
  const list = await rel(page, 'GET', 'knowledge');
  expect(list.status(), await list.text()).toBe(200);
  expect(list.headers()['cache-control']).toContain('no-store');
  const pages = (await list.json()).pages.filter((p) => [older, newer].includes(p.id));
  expect(pages.map((p) => p.id)).toEqual([newer, older]);
  expect(pages[1]).toEqual({
    id: older,
    title: 'E2E KP Older',
    kind: 'howto',
    text: 'Book the dock.',
    events: [{ id: event, title: 'E2E Plan Event KP Spring', date: '2027-03-04' }],
    expos: [{ id: expo, title: 'E2E Plan Expo KP Fair', date: '2027-04-08' }],
    orgs: [{ id: acme, name: 'E2E KP Acme Labs' }],
    at: '2026-01-05',
    by: me.name,
  });
  expect(pages[0]).toMatchObject({ kind: 'wrapup', events: [], expos: [], orgs: [], at: '2026-02-05' });

  // add: 201, stored private, the signed-in staff member its author and last editor
  const made = await relOk(page, 'POST', 'knowledge', { title: 'E2E KP Made', kind: 'policy', text: 'Line one', events: String(event), expos: '', orgs: '' }, 201);
  const id = made.page.id;
  expect(made.page).toMatchObject({ title: 'E2E KP Made', kind: 'policy', text: 'Line one', events: [{ id: event }], expos: [], orgs: [], by: me.name });
  const stored = await (await request.get(R + 'kp-get?id=' + id)).json();
  expect(stored).toMatchObject({ status: 'private', type: 'ci_knowledge', author: me.id });
  expect(stored.meta).toEqual({ cic_kp_kind: ['policy'], cic_kp_by: [String(me.id)], cic_kp_event: [String(event)] });

  // change: only what was sent changes
  const changed = await relOk(page, 'POST', `knowledge/${id}`, { title: 'E2E KP Made again', orgs: String(acme) });
  expect(changed.page).toMatchObject({ id, title: 'E2E KP Made again', kind: 'policy', text: 'Line one', events: [{ id: event }], orgs: [{ id: acme, name: 'E2E KP Acme Labs' }] });

  // refusals: each field's message under data.fields, nothing saved
  const bad = await rel(page, 'POST', 'knowledge', {
    title: '   ',
    kind: 'faq',
    text: 'x'.repeat(50001),
    events: Array.from({ length: 51 }, (_, i) => i + 1).join(','),
    expos: Array.from({ length: 51 }, (_, i) => i + 1).join(','),
    orgs: Array.from({ length: 51 }, (_, i) => i + 1).join(','),
  });
  expect(bad.status()).toBe(400);
  const badBody = await bad.json();
  expect(badBody.message).toBe(LEAD);
  expect(badBody.data.fields).toEqual({
    title: 'Title: give the page a title.',
    kind: 'Kind: choose How-to, Policy or Event wrap-up.',
    text: 'Text: keep it under 50,000 characters.',
    events: 'Events: choose at most 50.',
    expos: 'Expos: choose at most 50.',
    orgs: 'Organizations: choose at most 50.',
  });
  const badEdit = await rel(page, 'POST', `knowledge/${id}`, { title: '' });
  expect(badEdit.status()).toBe(400);
  expect((await badEdit.json()).data.fields).toEqual({ title: 'Title: give the page a title.' });

  // a new link to an Organization in the Trash is 404, and nothing changes
  const trashed = await rel(page, 'POST', `knowledge/${id}`, { title: 'E2E KP not this', orgs: `${acme},${goneOrg}` });
  expect(trashed.status()).toBe(404);
  expect((await trashed.json()).code).toBe('cic_rel_missing');
  expect((await relOk(page, 'GET', 'knowledge')).pages.find((p) => p.id === id)).toMatchObject({ title: 'E2E KP Made again', orgs: [{ id: acme }] });
  expect((await rel(page, 'POST', 'knowledge/999999999', { title: 'E2E KP x' })).status()).toBe(404);

  // a linked Event put in the Trash afterwards: gone, and the page still saves with the link kept
  const wrap = (await relOk(page, 'POST', 'knowledge', { title: 'E2E KP Wrap-up', kind: 'wrapup', events: `${later},${event}` }, 201)).page.id;
  await helper(request, 'task-event-trash', { id: later });
  const gone = (await relOk(page, 'GET', 'knowledge')).pages.find((p) => p.id === wrap);
  expect(gone.events).toEqual([{ id: later, title: '', date: '', gone: true }, { id: event, title: 'E2E Plan Event KP Spring', date: '2027-03-04' }]);
  const kept = await relOk(page, 'POST', `knowledge/${wrap}`, { title: 'E2E KP Wrap-up edited', events: `${later},${event}`, orgs: String(acme) });
  expect(kept.page.title).toBe('E2E KP Wrap-up edited');
  expect(kept.page.events.map((e) => [e.id, !!e.gone])).toEqual([[later, true], [event, false]]);
  expect(kept.page.orgs).toEqual([{ id: acme, name: 'E2E KP Acme Labs' }]);

  // the Organization's panel lists its pages as short rows
  const panel = await relOk(page, 'GET', `org/${acme}`);
  expect(panel.knowledge.map((p) => p.id).sort()).toEqual([older, id, wrap].sort());
  expect(panel.knowledge.find((p) => p.id === id)).toEqual({ id, title: 'E2E KP Made again', kind: 'policy', at: changed.page.at, by: me.name });

  // delete: { deleted: id }, logged with the title, then 404
  expect(await relOk(page, 'DELETE', `knowledge/${id}`)).toEqual({ deleted: id });
  const log = await (await request.get(R + 'imp-log?action=knowledge_deleted')).json();
  expect(log[0]).toEqual({ action: 'knowledge_deleted', detail: 'E2E KP Made again', actor: 'admin' });
  expect((await (await request.get(R + 'kp-get?id=' + id, { failOnStatusCode: false })).status())).toBe(404);
  expect((await relOk(page, 'GET', 'knowledge')).pages.find((p) => p.id === id)).toBeUndefined();
  const again = await rel(page, 'DELETE', `knowledge/${id}`);
  expect(again.status()).toBe(404);
  expect((await again.json()).code).toBe('cic_rel_missing');
});

test('the Event and Expo screens list their pages for staff only, and not with the module off', async ({ page, request }) => {
  await request.post(R + 'kp-reset');
  await login(page, 'admin');
  await givePermission(page);
  const event = await makeEvent(request, { title: 'KP Box', start: '2027-03-04' });
  const empty = await makeEvent(request, { title: 'KP Empty', start: '2027-03-05' });
  const expo = await makeExpo(request, { title: 'KP Box', start: '2027-04-08' });
  const emptyExpo = await makeExpo(request, { title: 'KP Empty', start: '2027-04-09' });
  const TITLE = 'E2E KP Box <b>bold</b> &amp; & more'; // shown as typed: the tag as text, &amp; not turned into &
  const [id] = await seed(request, [{ title: TITLE, kind: 'wrapup', text: 'x', events: String(event), expos: String(expo) }]);

  await eventEditor(page, event);
  const box = page.locator('#cic-knowledge');
  await expect(box.locator('h2')).toHaveText('Knowledge pages');
  await expect(box.getByRole('link', { name: TITLE })).toHaveAttribute('href', new RegExp(`page=cic-relationships&tab=knowledge#kn-${id}$`));
  await expect(box.getByRole('link', { name: 'Add a page' })).toHaveAttribute('href', new RegExp(`page=cic-relationships&tab=knowledge&event=${event}$`));
  await expect(box.locator('b')).toHaveCount(0);
  await eventEditor(page, empty);
  await expect(box).toContainText('No knowledge pages about this Event yet.');
  await expect(box.getByRole('link', { name: 'Add a page' })).toHaveAttribute('href', new RegExp(`tab=knowledge&event=${empty}$`));

  await page.goto(EXPO_ADMIN + '&expo=' + expo);
  const section = page.locator('#expo-knowledge');
  await expect(page.locator('#expo-knowledge-h')).toHaveText('Knowledge pages');
  await expect(section.getByRole('link', { name: TITLE })).toHaveAttribute('href', new RegExp(`page=cic-relationships&tab=knowledge#kn-${id}$`));
  await expect(section.getByRole('link', { name: 'Add a page' })).toHaveAttribute('href', new RegExp(`tab=knowledge&expo=${expo}$`));
  await expect(section.locator('b')).toHaveCount(0);
  await page.goto(EXPO_ADMIN + '&expo=' + emptyExpo);
  await expect(section).toContainText('No knowledge pages about this Expo yet.');

  // the module switched off: no box, no section, no title
  await helper(request, 'relp-switch', { on: false });
  try {
    await eventEditor(page, event);
    await expect(page.locator('#cic-knowledge')).toHaveCount(0);
    await page.goto(EXPO_ADMIN + '&expo=' + expo);
    await expect(page.locator('#expo-knowledge-h')).toHaveCount(0);
    await expect(page.locator('#expo-knowledge')).toHaveCount(0);
    expect(await page.content()).not.toContain(`kn-${id}`);
  } finally {
    await helper(request, 'relp-switch', { on: true });
  }

  // an Administrator without Manage relationships: the same
  await request.post(R + 'task-reset');
  await eventEditor(page, event);
  await expect(page.locator('#cic-knowledge')).toHaveCount(0);
  expect(await page.content()).not.toContain(`kn-${id}`);
  await page.goto(EXPO_ADMIN + '&expo=' + expo);
  await expect(page.locator('#expo-knowledge-h')).toHaveCount(0);
  await expect(page.locator('#expo-knowledge')).toHaveCount(0);
  expect(await page.content()).not.toContain(`kn-${id}`);
});
