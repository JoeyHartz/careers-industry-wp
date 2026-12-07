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
