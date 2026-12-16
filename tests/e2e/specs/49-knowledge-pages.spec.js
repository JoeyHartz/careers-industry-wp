// Knowledge pages: the School's how-tos, policies and Event wrap-ups, linked to Events, Expos and Organizations.
// Staff-only. This spec covers the routes, every door a page could leak through, the lists on the Event and Expo
// screens, the Knowledge menu and the Organization panel's Knowledge pages fold. Serial; the helper route kp-reset deletes the pages this spec makes ("E2E KP …", marked cic_e2e_kp), then
// runs plan-reset, which deletes the Events and Expos plan-event and plan-expo made, the Organizations relp-seed made,
// turns the module back on and takes Manage relationships from the admin.
const { test, expect } = require('@playwright/test');
const { login, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REL = '/wp-json/ci/v1/rel/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';
const EXPO_ADMIN = '/wp-admin/admin.php?page=cic-events&tab=expo';
const PAGE = '/wp-admin/admin.php?page=cic-orgs';
const KNOW = '/wp-admin/admin.php?page=cic-knowledge'; // Knowledge is a menu of its own (2026-12-15)
const KNOW_MENU = '#adminmenu a.menu-top[href$="page=cic-knowledge"]';
const PARTNERS_MENU = '#adminmenu a.menu-top[href$="page=cic-orgs"]';
const LEAD = 'Not saved. Check the fields marked below.';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'kp-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'kp-reset');
});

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

/** Opens an Event's editor (id 0: Events › Add New) with the boxes showing, as spec 46 does. */
async function eventEditor(page, id) {
  await page.goto(id ? `/wp-admin/post.php?post=${id}&action=edit` : '/wp-admin/post-new.php?post_type=ci_event');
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
  // no Knowledge menu for them; its address is refused, and an old Knowledge link opens Partners instead
  await page.goto('/wp-admin/');
  await expect(page.locator(KNOW_MENU)).toHaveCount(0);
  expect((await page.goto(KNOW)).status()).toBe(404); // WordPress refuses a menu page it didn't register for this person
  await expect(page.locator('body')).toContainText('The requested page does not exist.');
  await expect(page.locator('body')).not.toContainText(TITLE);
  const old = await page.goto(`/wp-admin/admin.php?page=cic-orgs&tab=knowledge&kp_org=5`);
  expect(old.url()).toMatch(/page=cic-orgs&kp_org=5$/);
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
    rev: 0,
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
  expect(changed.page.rev).toBe(1);
  // a save from a form opened before that change is refused, and changes nothing; one from the current version saves
  const stale = await rel(page, 'POST', `knowledge/${id}`, { title: 'E2E KP Stale', rev: 0 });
  expect(stale.status(), await stale.text()).toBe(409);
  expect((await stale.json()).message).toBe('Not saved: someone else saved this page while you were editing. Copy what you typed, then reload to see their version.');
  expect((await (await request.get(R + 'kp-get?id=' + id)).json()).title).toBe('E2E KP Made again');
  expect((await relOk(page, 'POST', `knowledge/${id}`, { title: 'E2E KP Made again', rev: 1 })).page.rev).toBe(2);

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
  await expect(box.getByRole('link', { name: TITLE })).toHaveAttribute('href', new RegExp(`page=cic-knowledge#kn-${id}$`));
  await expect(box.getByRole('link', { name: 'Add a page' })).toHaveAttribute('href', new RegExp(`page=cic-knowledge&kp_event=${event}$`));
  await expect(box.locator('b')).toHaveCount(0);
  await eventEditor(page, empty);
  await expect(box).toContainText('No knowledge pages about this Event yet.');
  await expect(box.getByRole('link', { name: 'Add a page' })).toHaveAttribute('href', new RegExp(`page=cic-knowledge&kp_event=${empty}$`));

  await page.goto(EXPO_ADMIN + '&expo=' + expo);
  const section = page.locator('#expo-knowledge');
  await expect(page.locator('#expo-knowledge-h')).toHaveText('Knowledge pages');
  await expect(section.getByRole('link', { name: TITLE })).toHaveAttribute('href', new RegExp(`page=cic-knowledge#kn-${id}$`));
  await expect(section.getByRole('link', { name: 'Add a page' })).toHaveAttribute('href', new RegExp(`page=cic-knowledge&kp_expo=${expo}$`));
  await expect(section.locator('b')).toHaveCount(0);
  await page.goto(EXPO_ADMIN + '&expo=' + emptyExpo);
  await expect(section).toContainText('No knowledge pages about this Expo yet.');

  // a new Event (still an auto-draft) has no Add a page: the tab's pickers can't list it until it's saved
  await eventEditor(page, 0);
  await expect(box).toContainText('No knowledge pages about this Event yet.');
  await expect(box.getByRole('link', { name: 'Add a page' })).toHaveCount(0);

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

/** The signed-in staff member's display name, as a page's "Updated … by" line has it. */
async function myName(page) {
  return (await (await page.request.get('/wp-json/wp/v2/users/me', { headers: { 'X-WP-Nonce': await restNonce(page) } })).json()).name;
}

/** Opens the Knowledge menu (address extra appended to its own) and waits for the list or the view to be drawn. */
async function openTab(page, extra = '') {
  await page.goto(KNOW + extra);
  await expect(page.locator('#wpbody-content .wrap h1')).toHaveText('Knowledge');
  await expect(page.locator('.nav-tab-wrapper')).toHaveCount(0); // one screen: no tab row
  return page.locator('#cic-rel-knowledge');
}

test('the Knowledge menu lists the pages by kind, searches as staff type, and opens a page in place of the list', async ({ page, request }) => {
  await request.post(R + 'kp-reset');
  await login(page, 'admin');
  await givePermission(page);
  const me = await myName(page);
  const [acme] = (await helper(request, 'relp-seed', { orgs: [{ name: 'E2E KP Acme Labs' }] })).orgs;
  const event = await makeEvent(request, { title: 'KP Spring', start: '2027-03-04' });
  const [dock, , spring] = await seed(request, [
    { title: 'E2E KP Dock how-to', kind: 'howto', text: 'Book the loading dock early.', orgs: String(acme), at: '2026-03-01' },
    { title: 'E2E KP Gifts', kind: 'policy', text: 'The gift limit is $50.', at: '2026-02-01' },
    { title: 'E2E KP Spring wrap-up', kind: 'wrapup', text: '## Next time\n- Book the dock\n- Open early\n\nSee https://example.edu/a.', events: String(event), at: '2026-04-01' },
    { title: 'E2E KP Older how-to', kind: 'howto', text: 'Nothing here.', at: '2025-01-01' },
  ]);

  // an old Knowledge address (the tab of Organizations, then of Partners) opens the Knowledge menu, keeping the rest
  const moved = await page.goto(`/wp-admin/admin.php?page=cic-orgs&tab=knowledge&kp_org=${acme}`);
  expect(moved.url()).toMatch(new RegExp(`page=cic-knowledge&kp_org=${acme}$`)); // the server's answer, before the tab drops kp_org
  const tab = await openTab(page);
  const count = tab.locator('#cic-rel-kp-count');
  const titles = tab.locator('#cic-rel-kp-list .cic-rel__name');
  await expect(count).toHaveText('4 knowledge pages.');
  await expect(tab.getByLabel('Search knowledge pages by title, text, Event or Organization')).toHaveAttribute('placeholder', 'Search knowledge pages by title, text, Event or Organization');
  await expect(tab.locator('[data-kp-seg]')).toHaveText(['All 4', 'How-to 2', 'Policy 1', 'Event wrap-up 1']);
  await expect(tab.locator('[data-kp-seg="all"]')).toHaveAttribute('aria-pressed', 'true');
  // newest Updated first; each row its title, kind, links and "Updated … by …"
  await expect(titles).toHaveText(['E2E KP Spring wrap-up', 'E2E KP Dock how-to', 'E2E KP Gifts', 'E2E KP Older how-to']);
  const row = tab.locator('.cic-rel__row', { has: page.getByRole('button', { name: 'E2E KP Spring wrap-up' }) });
  await expect(row.locator('.cic-rel__chip')).toHaveText('Event wrap-up');
  await expect(row.locator('.cic-rel__sub')).toHaveText('E2E Plan Event KP Spring');
  await expect(row.locator('.cic-rel__side')).toHaveText(`Updated April 1, 2026 by ${me}`);

  // a segment filters, and says so
  await tab.locator('[data-kp-seg="policy"]').click();
  await expect(tab.locator('[data-kp-seg="policy"]')).toHaveAttribute('aria-pressed', 'true');
  await expect(tab.locator('[data-kp-seg="all"]')).toHaveAttribute('aria-pressed', 'false');
  await expect(titles).toHaveText(['E2E KP Gifts']);
  await expect(count).toHaveText('1 knowledge page.');
  await tab.locator('[data-kp-seg="all"]').click();

  // the search narrows as staff type, over the title, the text and the linked names; segments still filter
  const q = tab.getByLabel('Search knowledge pages by title, text, Event or Organization');
  await q.pressSequentially('dock');
  await expect(count).toHaveText('2 pages match “dock”.');
  await expect(titles).toHaveText(['E2E KP Spring wrap-up', 'E2E KP Dock how-to']);
  await tab.locator('[data-kp-seg="howto"]').click();
  await expect(titles).toHaveText(['E2E KP Dock how-to']);
  await expect(count).toHaveText('1 page matches “dock”.');
  await tab.locator('[data-kp-seg="all"]').click();
  await q.fill('acme DOCK');
  await expect(count).toHaveText('1 page matches “acme DOCK”.');
  await expect(titles).toHaveText(['E2E KP Dock how-to']);
  await q.fill('zebra');
  await expect(count).toHaveText('0 pages match “zebra”.');
  await expect(tab.locator('#cic-rel-kp-list')).toHaveText('No knowledge pages match.');
  await q.fill('');
  await expect(count).toHaveText('4 knowledge pages.');

  // opening a row shows the page in place of the list, its heading focused and #kn-{id} in the address
  await tab.getByRole('button', { name: 'E2E KP Spring wrap-up' }).click();
  const heading = tab.locator('#cic-rel-kp-title');
  await expect(heading).toHaveText('E2E KP Spring wrap-up');
  await expect(heading).toBeFocused();
  await expect(page).toHaveURL(new RegExp(`page=cic-knowledge#kn-${spring}$`));
  await expect(tab.locator('#cic-rel-kp-list')).toBeHidden();
  const text = tab.locator('.cic-rel-kp__text');
  await expect(text.locator('h3')).toHaveText('Next time');
  await expect(text.locator('li')).toHaveText(['Book the dock', 'Open early']);
  await expect(text.getByRole('link', { name: 'https://example.edu/a' })).toHaveAttribute('rel', 'noopener noreferrer');
  await expect(tab.locator('.cic-rel-kp__links li')).toHaveText(['Event: E2E Plan Event KP Spring']);
  // a reload opens it again
  await page.reload();
  await expect(heading).toHaveText('E2E KP Spring wrap-up');
  await expect(heading).toBeFocused();
  // back returns to the list, the focus on that row, which is marked current
  await tab.getByRole('button', { name: 'All knowledge pages' }).click();
  const back = tab.getByRole('button', { name: 'E2E KP Spring wrap-up' });
  await expect(back).toBeFocused();
  await expect(back).toHaveAttribute('aria-current', 'true');
  await expect(page).not.toHaveURL(/#kn-/);
  // a page linked to nothing says so
  await tab.getByRole('button', { name: 'E2E KP Gifts' }).click();
  await expect(tab.locator('.cic-rel-kp__page')).toContainText('Not linked to an Event, Expo or Organization.');
  await tab.getByRole('button', { name: 'All knowledge pages' }).click();
  await expect(tab.getByRole('button', { name: 'E2E KP Gifts' })).toHaveAttribute('aria-current', 'true');
  await expect(tab.getByRole('button', { name: 'E2E KP Spring wrap-up' })).not.toHaveAttribute('aria-current', /.*/);
  expect(dock).toBeGreaterThan(0);
  // Tasks has its own &event in the address: going from there to Knowledge shows the list, not Add a page
  await page.goto(PAGE + '&tab=tasks&event=' + event);
  await Promise.all([page.waitForNavigation(), page.locator(KNOW_MENU).click()]);
  await expect(page).toHaveURL(/page=cic-knowledge$/);
  await expect(count).toHaveText('4 knowledge pages.');
  await expect(tab.locator('[data-kp-form]')).toHaveCount(0);
  // ... nor with &event in the address: the Knowledge menu reads only its own &kp_event
  await page.goto(KNOW + '&event=' + event + '#kn-' + spring);
  await expect(tab.locator('#cic-rel-kp-title')).toHaveText('E2E KP Spring wrap-up');
  await expect(tab.locator('[data-kp-form]')).toHaveCount(0);
  await expect(page).toHaveURL(new RegExp(`[?&]event=${event}[&#]`));
  // and Tasks still shows the Event's tasks when staff go back to it
  await page.goto(PAGE + '&tab=tasks&event=' + event);
  await expect(page.locator('#cic-rel-t-event')).toContainText('Showing tasks for ');
  await expect(page).toHaveURL(new RegExp(`tab=tasks&event=${event}$`));
});

test('staff add a page, see a refusal without losing what they typed, edit it to link an Organization, and its panel lists it', async ({ page, request }) => {
  await request.post(R + 'kp-reset');
  await login(page, 'admin');
  await givePermission(page);
  const [acme] = (await helper(request, 'relp-seed', { orgs: [{ name: 'E2E KP Acme Labs' }] })).orgs;
  const tab = await openTab(page);
  await expect(tab.locator('#cic-rel-kp-list')).toHaveText('No knowledge pages yet.');
  await tab.getByRole('button', { name: 'Add a page' }).click();
  const heading = tab.locator('#cic-rel-kp-title');
  await expect(heading).toHaveText('Add a page');
  const title = tab.getByLabel('Title', { exact: true });
  await expect(title).toBeFocused();
  await expect(tab.locator('[data-name="text"] .cic-rel-p__help')).toHaveText('A blank line starts a new paragraph. Start a line with ## for a heading, or - for a list. Web addresses become links.');
  await tab.getByLabel('Text', { exact: true }).fill('Keep this text.');
  const status = tab.locator('#cic-rel-kp-status');
  const statusHandle = await status.elementHandle();

  // an empty title: the refusal under Title, the focus there, the text kept
  await tab.getByRole('button', { name: 'Save page' }).click();
  await expect(tab.locator('[data-name="title"] .cic-rel-p__err')).toHaveText('Title: give the page a title.');
  await expect(title).toBeFocused();
  await expect(title).toHaveAttribute('aria-invalid', 'true');
  await expect(status).toHaveText('Not saved. Check the fields marked below.');
  await expect(tab.getByLabel('Text', { exact: true })).toHaveValue('Keep this text.');

  // saved: the page, its heading focused, "Saved." in the status region that was there before
  await title.fill('E2E KP Made in the tab');
  await tab.getByLabel('Kind', { exact: true }).selectOption({ label: 'Policy' });
  await tab.getByRole('button', { name: 'Save page' }).click();
  await expect(heading).toHaveText('E2E KP Made in the tab');
  await expect(heading).toBeFocused();
  await expect(status).toHaveText('Saved.');
  expect(await page.evaluate((s) => s.isConnected && s === document.getElementById('cic-rel-kp-status') && s.textContent, statusHandle)).toBe('Saved.');
  await expect(page).toHaveURL(/#kn-\d+$/);
  const id = Number(/#kn-(\d+)$/.exec(page.url())[1]);
  await expect(tab.locator('.cic-rel-kp__page .cic-rel__chip')).toHaveText('Policy');
  await expect(tab.locator('.cic-rel-kp__text')).toHaveText('Keep this text.');

  // Edit: add the Organization through its picker
  await tab.getByRole('button', { name: 'Edit', exact: true }).click();
  await expect(heading).toHaveText('Edit E2E KP Made in the tab');
  const orgs = tab.locator('[data-name="orgs"]');
  await expect(orgs.locator('select option').first()).toHaveText('Choose…');
  await orgs.locator('select').selectOption({ label: 'E2E KP Acme Labs' });
  await orgs.getByRole('button', { name: 'Add', exact: true }).click();
  await expect(orgs.locator('.cic-rel-kp__chip')).toHaveText(['E2E KP Acme Labs Remove']);
  await expect(orgs.getByRole('button', { name: 'Remove E2E KP Acme Labs' })).toBeVisible();
  await expect(orgs.locator('select option', { hasText: 'E2E KP Acme Labs' })).toHaveCount(0);
  await tab.getByRole('button', { name: 'Save page' }).click();
  await expect(status).toHaveText('Saved.');
  await expect(tab.locator('.cic-rel-kp__links li')).toHaveText(['Organization: E2E KP Acme Labs']);

  // the Organization's panel has the Knowledge pages fold, open, with the page; its link opens the page
  await tab.locator('.cic-rel-kp__links').getByRole('button', { name: 'E2E KP Acme Labs' }).click();
  const fold = page.locator('#cic-rel-panel [data-fold="knowledge"]');
  await expect(fold.locator('.cic-rel-p__fl')).toHaveText('Knowledge pages');
  await expect(fold.locator('.cic-rel-p__ft')).toHaveAttribute('aria-expanded', 'true');
  const folds = await page.locator('#cic-rel-panel [data-fold]').evaluateAll((s) => s.map((x) => x.getAttribute('data-fold')));
  expect(folds.indexOf('knowledge')).toBe(folds.indexOf('notes') + 1);
  const link = fold.getByRole('link', { name: 'E2E KP Made in the tab' });
  await expect(link).toHaveAttribute('href', new RegExp(`page=cic-knowledge#kn-${id}$`));
  await expect(fold.locator('.cic-rel-p__muted')).toHaveText(/^Policy, updated .+ by .+$/);
  await expect(fold.getByRole('link', { name: 'Add a page' })).toHaveAttribute('href', new RegExp(`page=cic-knowledge&kp_org=${acme}$`));
  await link.click();
  await expect(page.locator('#cic-rel-panel')).toBeHidden();
  await expect(heading).toHaveText('E2E KP Made in the tab');
  await expect(page).toHaveURL(new RegExp(`#kn-${id}$`));
  // closing the panel opened from Linked to puts the page's #kn-{id} back in the address
  await tab.locator('.cic-rel-kp__links').getByRole('button', { name: 'E2E KP Acme Labs' }).click();
  await expect(page).toHaveURL(new RegExp(`#org-${acme}$`));
  // the address changes first and the panel opens on the hashchange that follows: wait for it, open and loaded, as spec 43 does
  await expect(page.locator('#cic-rel-panel #cic-rel-p-name')).toHaveText('E2E KP Acme Labs');
  await expect(page.locator('#cic-rel-panel #cic-rel-p-name')).toBeFocused();
  await page.keyboard.press('Escape');
  await expect(page.locator('#cic-rel-panel')).toBeHidden();
  await expect(page).toHaveURL(new RegExp(`page=cic-knowledge#kn-${id}$`));
  await expect(tab.locator('.cic-rel-kp__links').getByRole('button', { name: 'E2E KP Acme Labs' })).toBeFocused();
  await page.reload();
  await expect(heading).toHaveText('E2E KP Made in the tab');
  // and from the Organizations tab, a full load of the page's address
  await page.goto(PAGE + '#org-' + acme);
  await page.locator('#cic-rel-panel [data-fold="knowledge"]').getByRole('link', { name: 'E2E KP Made in the tab' }).click();
  await expect(heading).toHaveText('E2E KP Made in the tab');

  // &kp_org={id} opens Add a page with that Organization chosen
  await openTab(page, '&kp_org=' + acme);
  await expect(heading).toHaveText('Add a page');
  await expect(tab.locator('[data-name="orgs"] .cic-rel-kp__chip')).toHaveText(['E2E KP Acme Labs Remove']);
  await expect(page).not.toHaveURL(/[?&]kp_org=/);

  // leaving with typed changes asks first: Cancel keeps the form, OK leaves it
  await tab.getByLabel('Title', { exact: true }).fill('E2E KP Not kept');
  const asked = [];
  page.once('dialog', (d) => { asked.push(d.message()); d.dismiss(); });
  await tab.getByRole('button', { name: 'Cancel' }).click();
  await expect(heading).toHaveText('Add a page');
  // the menus are links that load a new page: leaving the page asks with the browser's own question, and staying keeps it
  page.once('dialog', (d) => { asked.push(d.type()); d.dismiss(); });
  await page.locator(PARTNERS_MENU).click();
  await expect.poll(() => asked.length).toBe(2);
  await expect(page).toHaveURL(/page=cic-knowledge/);
  // choosing the Knowledge menu itself would load it afresh: it asks too, and staying keeps what was typed
  page.once('dialog', (d) => { asked.push(d.type()); d.dismiss(); });
  await page.locator(KNOW_MENU).click();
  await expect.poll(() => asked.length).toBe(3);
  await expect(heading).toHaveText('Add a page');
  await expect(tab.getByLabel('Title', { exact: true })).toHaveValue('E2E KP Not kept');
  page.once('dialog', (d) => { asked.push(d.message()); d.accept(); });
  await tab.getByRole('button', { name: 'All knowledge pages' }).click();
  await expect(tab.getByRole('button', { name: 'Add a page' })).toBeVisible();
  const LEAVE = 'Leave without saving? What you typed will be lost.';
  expect(asked).toEqual([LEAVE, 'beforeunload', 'beforeunload', LEAVE]);
  // nothing typed: the menus leave without asking
  await Promise.all([page.waitForNavigation(), page.locator(PARTNERS_MENU).click()]);
  expect(asked).toHaveLength(4);
  await openTab(page);
  await expect(tab.locator('#cic-rel-kp-list .cic-rel__name')).toHaveText(['E2E KP Made in the tab']);
});

test('Delete asks first, then the list says the page is gone', async ({ page, request }) => {
  await request.post(R + 'kp-reset');
  await login(page, 'admin');
  await givePermission(page);
  const [id] = await seed(request, [{ title: 'E2E KP Delete me', kind: 'howto', text: 'x' }, { title: 'E2E KP Stays', kind: 'howto', text: 'y' }]);
  const tab = await openTab(page, '#kn-' + id);
  await expect(tab.locator('#cic-rel-kp-title')).toHaveText('E2E KP Delete me');
  const asked = [];
  page.once('dialog', (d) => { asked.push(d.message()); d.dismiss(); });
  await tab.getByRole('button', { name: 'Delete', exact: true }).click();
  await expect(tab.locator('#cic-rel-kp-title')).toHaveText('E2E KP Delete me');
  page.once('dialog', (d) => { asked.push(d.message()); d.accept(); });
  await tab.getByRole('button', { name: 'Delete', exact: true }).click();
  await expect(tab.locator('#cic-rel-kp-count')).toHaveText('Page deleted.');
  await expect(tab.getByRole('button', { name: 'Add a page' })).toBeFocused();
  await expect(tab.locator('#cic-rel-kp-list .cic-rel__name')).toHaveText(['E2E KP Stays']);
  expect(asked).toEqual(Array(2).fill('Delete “E2E KP Delete me”? This can’t be undone.'));
  expect((await request.get(R + 'kp-get?id=' + id, { failOnStatusCode: false })).status()).toBe(404);
});

test('a page deleted behind the tab: Save and Delete say so and keep the focus, and the list drops it', async ({ page, request }) => {
  await request.post(R + 'kp-reset');
  await login(page, 'admin');
  await givePermission(page);
  const [a, b] = await seed(request, [{ title: 'E2E KP Gone A', kind: 'howto', text: 'x' }, { title: 'E2E KP Gone B', kind: 'howto', text: 'y' }]);
  const ev = await makeEvent(request, { title: 'KP Gone link', start: '2027-06-01' });
  const count = page.locator('#cic-rel-kp-count');

  // an Event linked in the form and put in the Trash before Save: the same 404, but the page is still there and still listed
  let tab = await openTab(page, '#kn-' + b);
  const heading = tab.locator('#cic-rel-kp-title');
  await expect(heading).toHaveText('E2E KP Gone B');
  await tab.getByRole('button', { name: 'Edit', exact: true }).click();
  const events = tab.locator('[data-name="events"]');
  await events.locator('select').selectOption(String(ev));
  await events.getByRole('button', { name: 'Add', exact: true }).click();
  await helper(request, 'task-event-trash', { id: ev });
  await tab.getByRole('button', { name: 'Save page' }).click();
  await expect(tab.locator('#cic-rel-kp-status')).toHaveText('That record isn’t there any more.');
  await expect(tab.getByRole('button', { name: 'Save page' })).toBeFocused();
  await expect(count).toHaveText('2 knowledge pages.'); // loaded again, both still there
  page.once('dialog', (d) => d.accept());
  await tab.getByRole('button', { name: 'Cancel' }).click();
  await expect(heading).toHaveText('E2E KP Gone B');
  await tab.getByRole('button', { name: 'All knowledge pages' }).click();
  await expect(tab.locator('#cic-rel-kp-list .cic-rel__name')).toHaveCount(2);

  // the page itself deleted before Save
  tab = await openTab(page, '#kn-' + a);
  await expect(heading).toHaveText('E2E KP Gone A');
  await tab.getByRole('button', { name: 'Edit', exact: true }).click();
  await expect(heading).toHaveText('Edit E2E KP Gone A');
  await relOk(page, 'DELETE', 'knowledge/' + a);
  const save = tab.getByRole('button', { name: 'Save page' });
  await save.click();
  await expect(tab.locator('#cic-rel-kp-status')).toHaveText('That record isn’t there any more.');
  await expect(save).toBeFocused();
  await expect(tab.getByLabel('Title', { exact: true })).toHaveValue('E2E KP Gone A');
  await expect(count).toHaveText('1 knowledge page.'); // loaded again, without it
  // All knowledge pages: the gone page has no row to take the focus, so Add a page does
  await tab.getByRole('button', { name: 'All knowledge pages' }).click();
  await expect(tab.locator('#cic-rel-kp-list .cic-rel__name')).toHaveText(['E2E KP Gone B']);
  await expect(tab.getByRole('button', { name: 'Add a page' })).toBeFocused();

  // Delete on a page already gone: the list, saying so, with the focus on Add a page
  await tab.getByRole('button', { name: 'E2E KP Gone B' }).click();
  await expect(heading).toHaveText('E2E KP Gone B');
  await relOk(page, 'DELETE', 'knowledge/' + b);
  page.once('dialog', (d) => d.accept());
  await tab.getByRole('button', { name: 'Delete', exact: true }).click();
  await expect(tab.locator('#cic-rel-kp-count')).toHaveText('That page isn’t there any more.');
  await expect(tab.getByRole('button', { name: 'Add a page' })).toBeFocused();
  await expect(tab.locator('#cic-rel-kp-list')).toHaveText('No knowledge pages yet.');
});

test('a Cancelled Expo is in the picker, marked, and Add a page from its screen opens with it chosen', async ({ page, request }) => {
  await request.post(R + 'kp-reset');
  await login(page, 'admin');
  await givePermission(page);
  const expo = await makeExpo(request, { title: 'KP Called off', start: '2027-05-06', status: 'cancelled' });
  await page.goto(EXPO_ADMIN + '&expo=' + expo);
  const add = page.locator('#expo-knowledge').getByRole('link', { name: 'Add a page' });
  await expect(add).toHaveAttribute('href', new RegExp(`page=cic-knowledge&kp_expo=${expo}$`));
  await add.click();
  const tab = page.locator('#cic-rel-knowledge');
  await expect(tab.locator('#cic-rel-kp-title')).toHaveText('Add a page');
  const expos = tab.locator('[data-name="expos"]');
  await expect(expos.locator('.cic-rel-kp__chip')).toHaveText([/^E2E Plan Expo KP Called off \(cancelled\), .+ Remove$/]);
  await expect(tab.getByLabel('Kind', { exact: true })).toHaveValue('wrapup');
  // taken off, it can be chosen again
  await expos.getByRole('button', { name: /^Remove E2E Plan Expo KP Called off/ }).click();
  await expect(expos.locator('.cic-rel-kp__chip')).toHaveCount(0);
  await expos.locator('select').selectOption(String(expo));
  await expos.getByRole('button', { name: 'Add', exact: true }).click();
  await expect(expos.locator('.cic-rel-kp__chip')).toHaveText([/^E2E Plan Expo KP Called off \(cancelled\)/]);
});

test('a title or text with markup shows as typed, and nothing in it runs', async ({ page, request }) => {
  await request.post(R + 'kp-reset');
  await login(page, 'admin');
  await givePermission(page);
  const TITLE = 'E2E KP <img src=x onerror=alert(1)> &amp; co';
  const [id] = await seed(request, [{ title: TITLE, kind: 'howto', text: '<img src=x onerror=alert(2)>\n## <b>Head</b>\njavascript:alert(3)' }]);
  const dialogs = [];
  page.on('dialog', (d) => { dialogs.push(d.message()); d.dismiss(); });
  const tab = await openTab(page);
  await expect(tab.getByRole('button', { name: TITLE })).toBeVisible();
  await tab.getByRole('button', { name: TITLE }).click();
  await expect(tab.locator('#cic-rel-kp-title')).toHaveText(TITLE);
  await expect(tab.locator('.cic-rel-kp__text')).toContainText('<img src=x onerror=alert(2)>');
  await expect(tab.locator('.cic-rel-kp__text h3')).toHaveText('<b>Head</b>');
  await expect(tab.locator('.cic-rel-kp__text a')).toHaveCount(0);
  await tab.getByRole('button', { name: 'Edit', exact: true }).click();
  await expect(tab.locator('#cic-rel-kp-title')).toHaveText('Edit ' + TITLE);
  await expect(tab.getByLabel('Title', { exact: true })).toHaveValue(TITLE);
  expect(await page.locator('#cic-rel img, #cic-rel b').count()).toBe(0);
  expect(dialogs).toEqual([]);
  expect(id).toBeGreaterThan(0);
});

test('at 320 px the list, the page and the form fit with no sideways scroll', async ({ page, request }) => {
  await request.post(R + 'kp-reset');
  await login(page, 'admin');
  await givePermission(page);
  const [acme] = (await helper(request, 'relp-seed', { orgs: [{ name: 'E2E KP An Organization With A Rather Long Name Indeed' }] })).orgs;
  const event = await makeEvent(request, { title: 'KP A Long Event Name For A Narrow Screen', start: '2027-03-04' });
  const [id] = await seed(request, [{
    title: 'E2E KP A long title that has to wrap on a phone screen without scrolling',
    kind: 'wrapup',
    text: '## Notes\n- See https://example.edu/a/very/long/address/that/goes/on/and/on/and/on/for/a/while\n\nAveryveryveryverylongwordwithoutanyspacesatallinit',
    events: String(event),
    orgs: String(acme),
  }]);
  await page.setViewportSize({ width: 320, height: 800 });
  const width = () => page.evaluate(() => document.documentElement.scrollWidth);
  const tab = await openTab(page);
  await expect(tab.locator('#cic-rel-kp-count')).toHaveText('1 knowledge page.');
  expect(await width()).toBeLessThanOrEqual(320);
  await tab.locator('#cic-rel-kp-list .cic-rel__name').first().click();
  await expect(tab.locator('#cic-rel-kp-title')).toBeVisible();
  expect(await width()).toBeLessThanOrEqual(320);
  await tab.getByRole('button', { name: 'Edit', exact: true }).click();
  await expect(tab.getByLabel('Title', { exact: true })).toBeVisible();
  expect(await width()).toBeLessThanOrEqual(320);
  expect(id).toBeGreaterThan(0);
});
