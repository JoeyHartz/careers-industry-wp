// Staff tasks: the task record, its repeats and its privacy. Serial; the helper route task-reset deletes every task this
// spec makes (titled "E2E Task …", or about a record relp-reset cleans), the accounts task-staff made, then runs
// relp-reset, which takes Manage relationships from the admin.
const { test, expect } = require('@playwright/test');
const { login, day } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=perms';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'task-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'task-reset');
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

/** Makes a task through task-make; its ID. */
async function make(request, data) {
  const r = await request.post(R + 'task-make', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return (await r.json()).id;
}

test('finishing a repeating task creates the next one once', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const made = await seed(request, { orgs: [{ name: 'E2E Task Repeat Org' }] });
  const org = made.orgs[0];
  const id = await make(request, { title: 'E2E Task weekly check-in', due: day(-21), repeat: { every: 1, unit: 'week', from: 'due' }, org });

  // finished, reopened and finished again, three times over: one next task
  const done = await request.post(R + 'task-done', { data: { id, times: 3, reopen: true } });
  expect(done.ok(), await done.text()).toBeTruthy();
  const { next } = await done.json();
  expect(next).toHaveLength(1);

  const first = await (await request.get(`${R}task-get?id=${id}`)).json();
  const copy = await (await request.get(`${R}task-get?id=${next[0]}`)).json();
  expect(first.row.status).toBe('done');
  expect(first.row.next).toBe(next[0]);
  expect(copy.row).toMatchObject({ title: 'E2E Task weekly check-in', owner: first.row.owner, org, status: 'open', repeatLabel: 'Every week' });
  expect(copy.row.due > day(0)).toBeTruthy();
  expect(copy.row.due <= day(7)).toBeTruthy();
  expect(Number(copy.meta.cic_task_series)).toBe(id);
  expect(copy.meta.cic_task_repeat).toEqual({ every: 1, unit: 'week', from: 'due', day: Number(day(-21).slice(8)) });
});

test('re-saving a task that repeats on the 31st keeps the 31st', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const id = await make(request, { title: 'E2E Task month end', due: '2099-01-31', repeat: { every: 1, unit: 'month', from: 'due' } });
  const done = await request.post(R + 'task-done', { data: { id } });
  expect(done.ok(), await done.text()).toBeTruthy();
  const [feb] = (await done.json()).next;
  const spawned = await (await request.get(`${R}task-get?id=${feb}`)).json();
  expect(spawned.row.due).toBe('2099-02-28');
  expect(spawned.meta.cic_task_repeat.day).toBe(31);

  // saved again with the same due date and repeat, as the edit form sends them
  const saved = await request.post(R + 'task-update', { data: { id: feb, due: '2099-02-28', repeat_unit: 'month', repeat_every: '1', repeat_from: 'due' } });
  expect(saved.ok(), await saved.text()).toBeTruthy();
  const after = await (await request.get(`${R}task-get?id=${feb}`)).json();
  expect(after.meta.cic_task_repeat).toEqual({ every: 1, unit: 'month', from: 'due', day: 31 });
  expect(after.row.due).toBe('2099-02-28');
});

test('two finishes at the same moment make one next task', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const id = await make(request, { title: 'E2E Task race', due: day(-3), repeat: { every: 1, unit: 'week', from: 'due' } });
  const both = await Promise.all([request.post(R + 'task-done', { data: { id } }), request.post(R + 'task-done', { data: { id } })]);
  for (const r of both) expect(r.ok(), await r.text()).toBeTruthy();

  const check = await request.post(R + 'task-done', { data: { id } }); // already done: makes nothing, lists the series
  const { next } = await check.json();
  expect(next).toHaveLength(1);
  expect((await (await request.get(`${R}task-get?id=${id}`)).json()).row.next).toBe(next[0]);
});

test('a task is never public', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const made = await seed(request, { orgs: [{ name: 'E2E Task Secret Org' }] });
  // the search word is in the title alone, so a hit on the title shows too, not only one on the notes
  const id = await make(request, { title: 'E2E Task secret quokkaplume', notes: 'E2E Task secret notes', org: made.orgs[0] });

  for (const url of ['/?s=quokkaplume', '/?post_type=ci_task', '/feed/', '/feed/?post_type=ci_task', `/?p=${id}`, `/?post_type=ci_task&p=${id}`]) {
    const text = await (await request.get(url)).text();
    expect(text, url).not.toContain('E2E Task secret quokkaplume');
    expect(text, url).not.toContain('E2E Task secret notes');
  }
  expect(await (await request.get('/wp-json/wp/v2/search?search=quokkaplume')).json()).toEqual([]);
  expect((await request.get('/wp-json/wp/v2/ci_task')).status()).toBe(404);
  expect((await request.get('/wp-sitemap-posts-ci_task-1.xml')).status()).toBe(404);
});

test('an Erasure of a Contact deletes the tasks about it', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const made = await seed(request, {
    orgs: [{ name: 'E2E Task Erase Org' }],
    contacts: [{ name: 'E2E Task Erase Person', email: 'e2e.task.erase@example.com', org: 0 }],
  });
  const [org] = made.orgs;
  const [contact] = made.contacts;
  const aboutContact = await make(request, { title: 'E2E Task call Erin', contact });
  const aboutBoth = await make(request, { title: 'E2E Task visit with Erin', org, contact });
  const orgOnly = await make(request, { title: 'E2E Task send the packet', org });

  const erased = await request.post(R + 'task-erase', { data: { email: 'e2e.task.erase@example.com' } });
  expect(erased.ok(), await erased.text()).toBeTruthy();
  expect((await erased.json()).items_removed).toBe(true);

  expect((await request.get(`${R}task-get?id=${aboutContact}`)).status()).toBe(404);
  expect((await request.get(`${R}task-get?id=${aboutBoth}`)).status()).toBe(404);
  const kept = await request.get(`${R}task-get?id=${orgOnly}`);
  expect(kept.status()).toBe(200);
  expect((await kept.json()).row).toMatchObject({ title: 'E2E Task send the packet', org, contact: 0 });
});

test('deleting a Contact for good deletes the tasks about it alone', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const made = await seed(request, {
    orgs: [{ name: 'E2E Task Delete Org' }],
    contacts: [{ name: 'E2E Task Delete Person', email: 'e2e.task.delete@example.com', org: 0 }],
  });
  const [org] = made.orgs;
  const ev = await request.post('/wp-json/ci-e2e/v1/event', { data: { title: 'E2E Task Delete Event', date: day(30), from: '10:00', to: '11:00' } });
  expect(ev.ok(), await ev.text()).toBeTruthy();
  const event = (await ev.json()).id;
  await request.post(R + 'relp-mark', { data: { id: event } }); // so relp-force-delete takes it at the end
  const [contact] = made.contacts;
  const alone = await make(request, { title: 'E2E Task call Dana', contact });
  const withOrg = await make(request, { title: 'E2E Task visit with Dana', org, contact });
  const withEvent = await make(request, { title: 'E2E Task thank Dana', event, contact });

  const gone = await request.post(R + 'relp-force-delete', { data: { id: contact } });
  expect(gone.ok(), await gone.text()).toBeTruthy();

  expect((await request.get(`${R}task-get?id=${alone}`)).status()).toBe(404);
  for (const [id, more] of [[withOrg, { org }], [withEvent, { event }]]) {
    const kept = await request.get(`${R}task-get?id=${id}`);
    expect(kept.status()).toBe(200);
    expect((await kept.json()).row).toMatchObject({ contact, contactName: 'a deleted Contact', ...more });
  }
  expect((await request.post(R + 'relp-force-delete', { data: { id: event } })).ok()).toBeTruthy();
});
