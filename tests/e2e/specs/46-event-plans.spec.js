// Event plans and templates: tasks about an Expo, with checklists and links. Serial; the helper route plan-reset deletes
// the templates ("E2E Plan …"), Events ("E2E Plan Event …"), Expos ("E2E Plan Expo …") and tasks this spec makes, then
// runs task-reset, which takes Manage relationships from the admin.
const { test, expect } = require('@playwright/test');
const { login, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REL = '/wp-json/ci/v1/rel/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=perms';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'plan-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'plan-reset');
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

/** Makes an Expo through plan-expo; its ID. */
async function makeExpo(request, data) {
  const r = await request.post(R + 'plan-expo', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return (await r.json()).id;
}

test('a task can be about an Expo, with a checklist and links', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const expo = await makeExpo(request, { title: 'Spring', start: '2027-03-04' });
  const other = await makeExpo(request, { title: 'Other', start: '2027-04-08' });

  const made = await relOk(page, 'POST', 'tasks', { title: 'E2E Plan book the hall', expo, checklist: ['A', 'B'], links: [{ url: 'https://example.com', label: 'Form' }] }, 201);
  const t = made.task;
  expect(t).toMatchObject({ expo, expoName: 'E2E Plan Expo Spring', expoDate: '2027-03-04', auto: false, plan: null });
  expect(t.expoEdit).toContain('expo=' + expo);
  expect(t.checklist).toEqual([{ t: 'A', done: false }, { t: 'B', done: false }]);
  expect(t.links).toEqual([{ url: 'https://example.com', label: 'Form' }]);

  // ticking an item saves
  const ticked = await relOk(page, 'POST', 'tasks/' + t.id, { checklist: [{ t: 'A', done: true }, { t: 'B', done: false }] });
  expect(ticked.task.checklist).toEqual([{ t: 'A', done: true }, { t: 'B', done: false }]);

  // an item's text is kept as written, backslash and markup included
  const odd = await relOk(page, 'POST', 'tasks/' + t.id, { checklist: ['C:\\temp <b>x</b>', { t: 'A', done: true }, { t: 'B', done: false }] });
  expect(odd.task.checklist[0]).toEqual({ t: 'C:\\temp <b>x</b>', done: false });

  // a link that isn't a web address is refused, and nothing changes
  const bad = await rel(page, 'POST', 'tasks/' + t.id, { links: [{ url: 'javascript:alert(1)' }] });
  expect(bad.status()).toBe(400);
  expect((await bad.json()).data.fields.links).toBe('Use web addresses that start with http:// or https://.');

  // the list filters by Expo
  const kept = await relOk(page, 'GET', 'tasks?who=all&expo=' + expo);
  expect(kept.open.map((x) => x.id)).toEqual([t.id]);
  expect(kept.open[0].links).toEqual([{ url: 'https://example.com', label: 'Form' }]);
  const none = await relOk(page, 'GET', 'tasks?who=all&expo=' + other);
  expect(none.open.map((x) => x.id)).not.toContain(t.id);

  // emptying the checklist and links removes them
  const emptied = await relOk(page, 'POST', 'tasks/' + t.id, { checklist: [], links: [] });
  expect(emptied.task.checklist).toEqual([]);
  expect(emptied.task.links).toEqual([]);

  // an Expo that isn't there is refused, on adding and on moving a task to it
  const gone = await rel(page, 'POST', 'tasks', { title: 'E2E Plan nowhere', expo: 999999 });
  expect(gone.status()).toBe(404);
  expect((await gone.json()).code).toBe('cic_rel_missing');
  const moved = await rel(page, 'POST', 'tasks/' + t.id, { expo: 999999 });
  expect(moved.status()).toBe(404);
  expect((await moved.json()).code).toBe('cic_rel_missing');

  // the Relationships page knows the Expos a task can be about
  await page.goto('/wp-admin/admin.php?page=cic-relationships');
  const expos = await page.evaluate(() => window.cicRel.expos);
  expect(expos).toEqual(expect.arrayContaining([{ id: expo, title: 'E2E Plan Expo Spring', date: '2027-03-04' }]));
});

/** Makes a Plan template "E2E Plan {title}" through plan-tpl; its ID. */
async function makeTemplate(request, data) {
  const r = await request.post(R + 'plan-tpl', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return (await r.json()).id;
}

test('template routes refuse anyone without Manage relationships', async ({ page, request }) => {
  await request.post(R + 'task-reset'); // the earlier test gave the admin the permission; this takes it away
  const id = await makeTemplate(request, { title: 'secret route', steps: [{ title: 'E2E Plan step' }] });
  const calls = [
    ['GET', 'templates'],
    ['POST', 'templates', { title: 'E2E Plan nope', steps: [] }],
    ['POST', 'templates/' + id, { title: 'E2E Plan nope' }],
    ['DELETE', 'templates/' + id],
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
  expect((await (await request.get(R + 'plan-tpl?id=' + id)).json()).title).toBe('E2E Plan secret route');
});

test('make, change and delete a template', async ({ page, request }) => {
  await request.post(R + 'plan-reset'); // no template from an earlier test in the list
  await login(page, 'admin');
  await givePermission(page);

  const nameless = await rel(page, 'POST', 'templates', { title: '  ', steps: [] });
  expect(nameless.status()).toBe(400);
  expect((await nameless.json()).data.fields.title).toBe('Give the template a name.');
  const badLink = await rel(page, 'POST', 'templates', { title: 'E2E Plan bad link', steps: [{ title: 'Form', links: [{ url: 'javascript:alert(1)' }] }] });
  expect(badLink.status()).toBe(400);
  expect((await badLink.json()).data.fields.steps).toBe('Use web addresses that start with http:// or https://.');
  const badDays = await rel(page, 'POST', 'templates', { title: 'E2E Plan bad days', steps: [{ title: 'A', offset: '1.5' }, { title: '' }] });
  expect(badDays.status()).toBe(400);
  expect((await badDays.json()).data.fields.steps).toBe('Days from the event must be a whole number from -730 to 730. Give every step a title.');
  const forged = await rel(page, 'POST', 'templates', { title: ['E2E Plan array'], steps: [] }); // refused by WordPress, never "Array"
  expect(forged.status()).toBe(400);

  const made = await relOk(page, 'POST', 'templates', {
    title: 'E2E Plan Workshop',
    steps: [
      { title: 'Book room', offset: '-14', checklist: 'Call\n\nConfirm', links: 'https://a.example/f Room form' },
      { title: 'Send <img src=x onerror=alert(1)> invite', offset: -7, check: 'reg_open', notes: 'Use the "short" list' },
      { title: 'Thank the speakers', offset: null, check: 'nope' },
    ],
  }, 201);
  const t = made.template;
  expect(t).toMatchObject({ title: 'E2E Plan Workshop', uses: 0 });
  expect(t.steps).toHaveLength(3);
  expect(t.steps[0]).toMatchObject({ title: 'Book room', offset: -14, owner: 0, checklist: ['Call', 'Confirm'], links: [{ url: 'https://a.example/f', label: 'Room form' }], check: '' });
  expect(t.steps[1]).toMatchObject({ title: 'Send <img src=x onerror=alert(1)> invite', offset: -7, check: 'reg_open', notes: 'Use the "short" list' });
  expect(t.steps[2]).toMatchObject({ offset: null, check: '' });
  for (const s of t.steps) expect(s.key).toMatch(/^[a-z0-9]{8}$/);

  // a second save that reorders the steps keeps their keys
  const keys = t.steps.map((s) => s.key);
  const reordered = await relOk(page, 'POST', 'templates/' + t.id, { steps: [t.steps[2], t.steps[0], t.steps[1]] });
  expect(reordered.template.steps.map((s) => s.key)).toEqual([keys[2], keys[0], keys[1]]);
  expect(reordered.template.title).toBe('E2E Plan Workshop');
  const renamed = await relOk(page, 'POST', 'templates/' + t.id, { title: 'E2E Plan Workshop (renamed)' });
  expect(renamed.template.title).toBe('E2E Plan Workshop (renamed)');
  expect(renamed.template.steps.map((s) => s.key)).toEqual([keys[2], keys[0], keys[1]]);

  // a step owner without the permission is refused, and nothing changes; staff are taken
  const noStaff = await (await request.post(R + 'task-staff', { data: { manage: false } })).json();
  const stranger = await rel(page, 'POST', 'templates/' + t.id, { steps: [{ title: 'Owned', owner: noStaff.id }] });
  expect(stranger.status()).toBe(400);
  expect((await stranger.json()).data.fields.steps).toBe('Choose a staff member with Manage relationships.');
  expect((await (await request.get(R + 'plan-tpl?id=' + t.id)).json()).steps).toHaveLength(3);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  const owned = await relOk(page, 'POST', 'templates/' + t.id, { steps: [...renamed.template.steps, { title: 'Owned', owner: staff.id }] });
  expect(owned.template.steps).toHaveLength(4);
  expect(owned.template.steps[3].owner).toBe(staff.id);

  // the list is by name
  const other = await relOk(page, 'POST', 'templates', { title: 'E2E Plan Alpha', steps: [] }, 201);
  const list = (await relOk(page, 'GET', 'templates')).templates.filter((x) => x.title.startsWith('E2E Plan'));
  expect(list.map((x) => x.title)).toEqual(['E2E Plan Alpha', 'E2E Plan Workshop (renamed)']);
  expect(list[1]).toMatchObject({ id: t.id, uses: 0 });
  expect(list[1].steps).toHaveLength(4);

  // deleting is logged; then the template is 404
  expect(await relOk(page, 'DELETE', 'templates/' + t.id)).toEqual({ deleted: true });
  expect((await request.get(R + 'plan-tpl?id=' + t.id)).status()).toBe(404);
  const log = await (await request.get(R + 'relp-log?subject=0')).json();
  expect(log.some((l) => l.action === 'plan_template_deleted' && l.label === 'Plan template deleted' && l.detail === 'E2E Plan Workshop (renamed)')).toBeTruthy();
  expect((await rel(page, 'DELETE', 'templates/' + t.id)).status()).toBe(404);
  expect((await rel(page, 'POST', 'templates/' + t.id, { title: 'E2E Plan ghost' })).status()).toBe(404);
  expect(await relOk(page, 'DELETE', 'templates/' + other.template.id)).toEqual({ deleted: true });
});

test('templates are never public', async ({ request }) => {
  // each search word is in one place only (the name, a step's title, a checklist item), so a hit on any of them shows
  const id = await makeTemplate(request, { title: 'secret wombatquill', steps: [{ title: 'E2E Plan step numbatglade', checklist: ['E2E Plan item quollmarsh'] }] });
  for (const url of ['/?s=wombatquill', '/?s=numbatglade', '/?s=quollmarsh', '/?post_type=ci_plan_tpl', '/feed/', '/feed/?post_type=ci_plan_tpl', `/?p=${id}`, `/?post_type=ci_plan_tpl&p=${id}`]) {
    const text = await (await request.get(url)).text();
    expect(text, url).not.toContain('E2E Plan secret wombatquill');
    expect(text, url).not.toContain('E2E Plan step numbatglade');
    expect(text, url).not.toContain('E2E Plan item quollmarsh');
  }
  expect(await (await request.get('/wp-json/wp/v2/search?search=wombatquill')).json()).toEqual([]);
  expect(await (await request.get('/wp-json/wp/v2/search?search=numbatglade')).json()).toEqual([]);
  expect((await request.get('/wp-json/wp/v2/ci_plan_tpl')).status()).toBe(404);
  expect((await request.get('/wp-sitemap-posts-ci_plan_tpl-1.xml')).status()).toBe(404);
});
