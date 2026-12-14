// Staff tasks: the task record, its repeats and its privacy. Serial; the helper route task-reset deletes every task this
// spec makes (titled "E2E Task …", or about a record relp-reset cleans), the accounts task-staff made, then runs
// relp-reset, which takes Manage relationships from the admin.
const { test, expect } = require('@playwright/test');
const { login, restNonce, day, mail, clearMail, runCron } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'task-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'task-reset');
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

// ---------- The staff routes (ci/v1/rel/tasks…) ----------
const REL = '/wp-json/ci/v1/rel/';

/** A request to a ci/v1/rel/ route as whoever page is signed in as. */
async function rel(page, method, path, data) {
  const opts = { method, headers: { 'X-WP-Nonce': await restNonce(page) }, failOnStatusCode: false };
  if (data !== undefined) opts.data = data;
  return page.request.fetch(REL + path, opts);
}

/** A task route's JSON, after checking the status. */
async function relOk(page, method, path, data, status = 200) {
  const r = await rel(page, method, path, data);
  expect(r.status(), await r.text()).toBe(status);
  return r.json();
}

test('task routes refuse anyone without Manage relationships', async ({ page, request }) => {
  await request.post(R + 'task-reset'); // the earlier tests gave the admin the permission; this takes it away
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json(); // the admin isn't staff now, so it can't own one
  const id = await make(request, { title: 'E2E Task secret route', owner: staff.id });
  const calls = [
    ['GET', 'tasks'],
    ['POST', 'tasks', { title: 'E2E Task nope' }],
    ['POST', 'tasks/' + id, { title: 'E2E Task nope' }],
    ['DELETE', 'tasks/' + id],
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
  expect((await (await request.get(R + 'task-get?id=' + id)).json()).row.title).toBe('E2E Task secret route');
});

test('add, change, finish and delete a task', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const noStaff = await (await request.post(R + 'task-staff', { data: { manage: false } })).json();

  const blank = await rel(page, 'POST', 'tasks', { title: '  ' });
  expect(blank.status()).toBe(400);
  expect((await blank.json()).data.fields.title).toBe('Give the task a title.');
  const stranger = await rel(page, 'POST', 'tasks', { title: 'E2E Task bad owner', owner: noStaff.id });
  expect(stranger.status()).toBe(400);
  expect((await stranger.json()).data.fields.owner).toBe('Choose a staff member with Manage relationships.');
  const odd = await rel(page, 'POST', 'tasks', { title: 'E2E Task odd', repeat_unit: 'year' }); // not a choice
  expect(odd.status()).toBe(400);
  const arr = await rel(page, 'POST', 'tasks', { title: ['E2E Task array'] }); // refused by WordPress, never "Array"
  expect(arr.status()).toBe(400);

  const made = await relOk(page, 'POST', 'tasks', { title: 'E2E Task weekly fortnight', due: day(1), repeat_unit: 'week', repeat_every: 2, notes: 'Bring <b>the packet</b>' }, 201);
  const t = made.task;
  expect(t).toMatchObject({ title: 'E2E Task weekly fortnight', due: day(1), status: 'open', repeatLabel: 'Every 2 weeks', ownerOk: true, notes: 'Bring <b>the packet</b>' });
  expect(t.ownerName).toBeTruthy();
  expect(t.repeat).toEqual({ every: 2, unit: 'week', from: 'due' });

  const changed = await relOk(page, 'POST', 'tasks/' + t.id, { title: 'E2E Task weekly fortnight (renamed)' });
  expect(changed.task.title).toBe('E2E Task weekly fortnight (renamed)');
  expect(changed.next).toBeNull();

  const fin = await relOk(page, 'POST', 'tasks/' + t.id, { status: 'done' });
  expect(fin.task.status).toBe('done');
  expect(fin.next.due > day(0)).toBeTruthy();
  expect(fin.next.status).toBe('open');
  const again = await relOk(page, 'POST', 'tasks/' + t.id, { status: 'done' });
  expect(again.next).toBeNull();
  const list = await relOk(page, 'GET', 'tasks?who=all');
  expect(list.open.filter((x) => x.title.startsWith('E2E Task weekly fortnight'))).toHaveLength(1);

  const bad = await rel(page, 'POST', 'tasks/' + t.id, { status: 'waiting' });
  expect(bad.status()).toBe(400);
  expect((await rel(page, 'POST', 'tasks/999999999', { title: 'E2E Task nothing' })).status()).toBe(404);

  expect(await relOk(page, 'DELETE', 'tasks/' + fin.next.id)).toEqual({ deleted: true });
  expect((await request.get(R + 'task-get?id=' + fin.next.id)).status()).toBe(404);
  const log = await (await request.get(R + 'relp-log?subject=0')).json();
  expect(log.some((l) => l.action === 'task_deleted' && l.detail === 'E2E Task weekly fortnight (renamed)')).toBeTruthy();
  expect((await rel(page, 'DELETE', 'tasks/' + fin.next.id)).status()).toBe(404);

  // a dead Event or Organization is 404
  expect((await rel(page, 'POST', 'tasks', { title: 'E2E Task ghost', org: 999999999 })).status()).toBe(404);
  expect((await rel(page, 'POST', 'tasks', { title: 'E2E Task ghost', event: 999999999 })).status()).toBe(404);
});

test('a panel lists its tasks and the index counts them', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const made = await seed(request, {
    orgs: [{ name: 'E2E Task Panel Org' }],
    contacts: [{ name: 'E2E Task Panel Person', email: 'e2e.task.panel@example.com', org: 0 }],
  });
  const [org] = made.orgs;
  const [contact] = made.contacts;

  const panel = await relOk(page, 'POST', 'tasks', { title: 'E2E Task panel call', due: day(2), org, from: 'org', from_id: org }, 201);
  expect(panel).toMatchObject({ kind: 'org', id: org });
  expect(panel.tasks.map((x) => x.title)).toEqual(['E2E Task panel call']);
  const id = panel.tasks[0].id;
  expect((await relOk(page, 'GET', 'index')).orgs.find((o) => o.id === org).tasks).toBe(1);
  expect((await relOk(page, 'GET', 'index')).contacts.find((c) => c.id === contact).tasks).toBe(0);

  // sent from the Contact's panel but about the Organization: it answers the Organization's panel
  const other = await relOk(page, 'POST', 'tasks', { title: 'E2E Task about the org', org, from: 'contact', from_id: contact }, 201);
  expect(other).toMatchObject({ kind: 'org', id: org });
  const cpanel = await relOk(page, 'POST', 'tasks', { title: 'E2E Task about the person', contact, from: 'contact', from_id: contact }, 201);
  expect(cpanel).toMatchObject({ kind: 'contact', id: contact });
  expect(cpanel.tasks.map((x) => x.title)).toEqual(['E2E Task about the person']);
  expect((await relOk(page, 'GET', 'index')).contacts.find((c) => c.id === contact).tasks).toBe(1);

  // a task about neither record answers its own row, even with a from
  const loose = await relOk(page, 'POST', 'tasks', { title: 'E2E Task about nothing', from: 'org', from_id: org }, 201);
  expect(loose.task.title).toBe('E2E Task about nothing');

  const done = await relOk(page, 'POST', 'tasks/' + id, { status: 'done', from: 'org', from_id: org });
  expect(done.kind).toBe('org');
  expect(done.tasks.find((x) => x.id === id)).toMatchObject({ status: 'done', doneOn: day(0) });
  expect(done.tasks.map((x) => x.status)).toEqual(['open', 'done']); // open first, then done
  expect((await relOk(page, 'GET', 'index')).orgs.find((o) => o.id === org).tasks).toBe(1); // the other one is still open

  const otherId = other.tasks.find((x) => x.title === 'E2E Task about the org').id;
  const gone = await relOk(page, 'DELETE', 'tasks/' + otherId + '?from=org&from_id=' + org);
  expect(gone).toMatchObject({ kind: 'org', id: org });
  expect(gone.tasks.map((x) => x.id)).toEqual([id]);
  expect((await relOk(page, 'GET', 'index')).orgs.find((o) => o.id === org).tasks).toBe(0);
  expect(await relOk(page, 'DELETE', 'tasks/' + id)).toEqual({ deleted: true });
});

test('a staff member who loses the permission keeps their tasks', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  const id = await make(request, { title: 'E2E Task for a leaver', due: day(3), owner: staff.id });
  const before = await relOk(page, 'GET', 'tasks?who=none');
  expect(before.open.map((x) => x.id)).not.toContain(id);

  const role = await request.post(R + 'rel-role', { data: { id: staff.id, role: 'subscriber' } });
  expect((await role.json()).can).toBe(false);

  const none = await relOk(page, 'GET', 'tasks?who=none');
  expect(none.open.find((x) => x.id === id)).toMatchObject({ owner: staff.id, ownerOk: false });
  const all = await relOk(page, 'GET', 'tasks?who=all');
  expect(all.open.map((x) => x.id)).toContain(id);
  const mine = await relOk(page, 'GET', 'tasks');
  expect(mine.open.map((x) => x.id)).not.toContain(id);
  expect((await rel(page, 'GET', 'tasks?who=nobody')).status()).toBe(400);
});

// ---------- Tasks on the side panel and the Open tasks segment ----------
const PAGE = '/wp-admin/admin.php?page=cic-orgs';
const MONTHS = ['Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'];

/** A Y-m-d as the panel's relDate() writes it, year included: "Dec. 9, 2026". */
function ap(ymd) {
  const [y, m, d] = ymd.split('-');
  return MONTHS[m - 1] + ' ' + Number(d) + ', ' + y;
}

/** The panel, after opening a record's address and waiting for its name. */
async function openPanel(page, hash, name) {
  await page.goto(PAGE + hash);
  const panel = page.locator('#cic-rel-panel');
  await expect(panel.locator('#cic-rel-p-name')).toHaveText(name);
  return panel;
}

/** The Tasks fold's rows. */
function taskRows(panel) {
  return panel.locator('[data-fold="tasks"] .cic-rel-p__task');
}

/** The Add task form of the Tasks fold. */
function addForm(panel) {
  return panel.locator('[data-fold="tasks"] [data-form="task"]');
}

test('add, finish and reopen a task from an Organization’s panel', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const {
    orgs: [org],
  } = await seed(request, { orgs: [{ name: 'E2E Task Panel Add Co' }] });
  const panel = await openPanel(page, `#org-${org}`, 'E2E Task Panel Add Co');
  const toggle = panel.locator('[data-fold="tasks"] .cic-rel-p__ft');
  await expect(toggle).toHaveAttribute('aria-expanded', 'false');
  await expect(toggle).toContainText('None open');

  // "Add task" opens the fold and puts the focus in Task
  await panel.locator('.cic-rel-p__acts').getByRole('button', { name: 'Add task' }).click();
  await expect(toggle).toHaveAttribute('aria-expanded', 'true');
  const form = addForm(panel);
  await expect(form.getByLabel('Task', { exact: true })).toBeFocused();
  const me = await page.evaluate(() => window.cicRel.me);
  await expect(form.getByLabel('Assigned to')).toHaveValue(String(me));
  await expect(form.getByLabel('Every')).toBeHidden();
  await expect(form.getByLabel('Counted from')).toBeHidden();

  // a task needs a title
  await form.getByRole('button', { name: 'Add task' }).click();
  await expect(form.locator('[data-name="title"] .cic-rel-p__err')).toHaveText('Give the task a title.');

  await form.getByLabel('Task', { exact: true }).fill('E2E Task panel call');
  await form.getByLabel('Due').fill(day(1));
  await form.getByRole('button', { name: 'Add task' }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Task added.');
  const row = taskRows(panel).filter({ hasText: 'E2E Task panel call' });
  await expect(row.locator('.cic-rel-p__line')).toHaveText('Due tomorrow');
  await expect(row.getByRole('button', { name: 'Mark “E2E Task panel call” done' })).toBeVisible();
  await expect(row).not.toContainText('Assigned to'); // it is mine
  await expect(form.getByLabel('Task', { exact: true })).toHaveValue('');
  await toggle.click(); // closed, the summary shows
  await expect(toggle).toContainText(`1 open, next due ${ap(day(1))}`);
  await toggle.click();

  // a weekly one: Every and Counted from show for Weekly, and finishing it says when the next is due
  await form.getByLabel('Task', { exact: true }).fill('E2E Task weekly packet');
  await form.getByLabel('Due').fill(day(0));
  await form.getByLabel('Repeats').selectOption('week');
  await expect(form.getByLabel('Every')).toBeVisible();
  await expect(form.getByLabel('Counted from')).toBeVisible();
  await form.getByLabel('Repeats').selectOption('month');
  await expect(form.locator('[data-unit]')).toHaveText('months');
  await form.getByLabel('Repeats').selectOption('week');
  await expect(form.locator('[data-unit]')).toHaveText('weeks');
  await form.getByRole('button', { name: 'Add task' }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Task added.');
  const weekly = taskRows(panel).filter({ hasText: 'E2E Task weekly packet' });
  await expect(weekly.locator('.cic-rel-p__line')).toHaveText('Due today Every week');
  await weekly.getByRole('button', { name: /^Mark .* done$/ }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText(`Done. The next one is due ${ap(day(7))}.`);
  await expect(weekly).toHaveCount(2); // the finished one and the next
  await expect(panel.locator('[data-fold="tasks"] h4', { hasText: 'Done in the last 30 days' })).toBeVisible();
  const finished = weekly.filter({ has: page.getByRole('button', { name: 'Reopen' }) });
  await expect(finished.locator('.cic-rel-p__line')).toHaveText(/^Done /);
  await expect(weekly.filter({ hasNot: page.getByRole('button', { name: 'Reopen' }) }).locator('.cic-rel-p__line')).toContainText('Due');

  // reopening moves it back among the open ones, and the next one stays
  await finished.getByRole('button', { name: 'Reopen' }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Reopened.');
  await expect(panel.getByRole('button', { name: 'Reopen' })).toHaveCount(0);
  await expect(weekly).toHaveCount(2);
  await weekly.first().getByRole('button', { name: /^Mark .* done$/ }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Done.'); // finishing it again makes no other next task
  const all = await relOk(page, 'GET', 'tasks?who=all');
  expect(all.open.filter((x) => x.title === 'E2E Task weekly packet')).toHaveLength(1);
});

test('edit and delete a task in place', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  const {
    orgs: [org],
  } = await seed(request, { orgs: [{ name: 'E2E Task Panel Edit Co' }] });
  const id = await make(request, { title: 'E2E Task to edit', due: day(3), org });
  const panel = await openPanel(page, `#org-${org}`, 'E2E Task Panel Edit Co');
  await expect(panel.locator('[data-fold="tasks"] .cic-rel-p__ft')).toHaveAttribute('aria-expanded', 'true'); // one is open
  await taskRows(panel).getByRole('button', { name: 'E2E Task to edit', exact: true }).click();
  const edit = panel.locator('[data-form="task-edit"]');
  await expect(edit.getByLabel('Task', { exact: true })).toBeFocused();
  await expect(edit.getByLabel('Task', { exact: true })).toHaveValue('E2E Task to edit');
  await expect(edit.getByLabel('Due')).toHaveValue(day(3));
  await edit.getByLabel('Task', { exact: true }).fill('E2E Task edited');
  await edit.getByLabel('Assigned to').selectOption(String(staff.id));
  await edit.getByRole('button', { name: 'Save task' }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Saved.');
  const row = taskRows(panel).filter({ hasText: 'E2E Task edited' });
  await expect(row).toContainText(/Assigned to E2E Task Staff/);
  expect((await (await request.get(`${R}task-get?id=${id}`)).json()).row).toMatchObject({ title: 'E2E Task edited', owner: staff.id, org });

  // Cancel leaves it as it was; Delete task asks first, and Cancel on the question keeps it
  await row.getByRole('button', { name: 'E2E Task edited', exact: true }).click();
  await panel.locator('[data-form="task-edit"]').getByLabel('Task', { exact: true }).fill('E2E Task not saved');
  await panel.getByRole('button', { name: 'Cancel' }).click();
  await expect(taskRows(panel).filter({ hasText: 'E2E Task edited' })).toHaveCount(1);
  await taskRows(panel).getByRole('button', { name: 'E2E Task edited', exact: true }).click();
  page.once('dialog', (d) => {
    expect(d.message()).toBe('Delete this task? This can’t be undone.');
    d.dismiss();
  });
  await panel.getByRole('button', { name: 'Delete task' }).click();
  await expect(panel.locator('[data-form="task-edit"]')).toBeVisible();
  expect((await request.get(`${R}task-get?id=${id}`)).status()).toBe(200);
  page.once('dialog', (d) => d.accept());
  await panel.getByRole('button', { name: 'Delete task' }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Deleted.');
  await expect(taskRows(panel)).toHaveCount(0);
  expect((await request.get(`${R}task-get?id=${id}`)).status()).toBe(404);
});

test('log a touchpoint with a follow-up task', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const {
    contacts: [contact],
  } = await seed(request, { contacts: [{ name: 'E2E Task Follow Person', email: 'e2e.task.follow@example.com' }] });
  const panel = await openPanel(page, `#contact-${contact}`, 'E2E Task Follow Person');
  await panel.locator('.cic-rel-p__acts').getByRole('button', { name: 'Log touchpoint' }).click();
  const log = panel.locator('[data-form="log"]');
  await expect(log.getByLabel('Follow-up task')).toBeHidden();
  const toggle = log.getByRole('button', { name: 'Add a follow-up task' });
  await expect(toggle).toHaveAttribute('aria-expanded', 'false');
  await toggle.click();
  await expect(log.getByRole('button', { name: 'No follow-up' })).toHaveAttribute('aria-expanded', 'true');
  await expect(log.getByLabel('Follow-up task')).toBeFocused();
  await log.getByLabel('Due', { exact: true }).fill(day(5));
  // changing their mind clears both
  await log.getByRole('button', { name: 'No follow-up' }).click();
  await expect(log.getByLabel('Follow-up task')).toBeHidden();
  await log.getByRole('button', { name: 'Add a follow-up task' }).click();
  await expect(log.getByLabel('Due', { exact: true })).toHaveValue('');
  await expect(log.getByLabel('Follow-up task')).toHaveValue('');

  // a bad date typed through the request: refused, and no touchpoint is added
  const before = await (await request.get(R + 'imp-count')).json();
  const bad = await rel(page, 'POST', 'touchpoints', { date: day(0), kind: 'call', summary: 'E2E Task refused', contact, from: 'contact', from_id: contact, task_due: '2026-02-30' });
  expect(bad.status()).toBe(400);
  expect((await bad.json()).data.fields.task_due).toBe('Use a date such as 2026-12-07.');
  expect(await (await request.get(R + 'imp-count')).json()).toEqual(before);

  // the title left empty: "Follow up with {name}"
  await log.getByLabel('Due', { exact: true }).fill(day(7));
  await log.getByLabel('What happened').fill('Agreed to a portfolio review.');
  await log.locator('#cic-rel-p-tp-go').click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Touchpoint logged, with a follow-up task.');
  await expect(log.getByLabel('Follow-up task')).toBeHidden();
  const row = taskRows(panel).filter({ hasText: 'Follow up with E2E Task Follow Person' });
  await expect(row).toHaveCount(1);
  await expect(row.locator('.cic-rel-p__line')).toContainText('Due');
  const mine = await relOk(page, 'GET', 'tasks');
  const task = mine.open.find((x) => x.title === 'Follow up with E2E Task Follow Person');
  expect(task).toMatchObject({ due: day(7), contact, owner: await page.evaluate(() => window.cicRel.me) });

  // a title of its own and no date; without a follow-up the line is the old one
  await log.getByRole('button', { name: 'Add a follow-up task' }).click();
  await log.getByLabel('Follow-up task').fill('E2E Task send the rubric');
  await log.getByLabel('What happened').fill('Emailed the rubric.');
  await log.locator('#cic-rel-p-tp-go').click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Touchpoint logged, with a follow-up task.');
  await expect(taskRows(panel).filter({ hasText: 'E2E Task send the rubric' }).locator('.cic-rel-p__line')).toHaveText('No due date');
  await log.getByLabel('What happened').fill('Quick call.');
  await log.locator('#cic-rel-p-tp-go').click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Touchpoint logged.');
});

test('the Open tasks segment', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const { orgs } = await seed(request, { orgs: [{ name: 'E2E Task Seg With' }, { name: 'E2E Task Seg Without' }] });
  await make(request, { title: 'E2E Task segment one', due: day(2), org: orgs[0] });
  await make(request, { title: 'E2E Task segment two', org: orgs[0] });
  await make(request, { title: 'E2E Task segment done', org: orgs[1], status: 'done' });
  await page.goto(PAGE);
  await expect(page.locator('#cic-rel-count')).toContainText(/\d/);
  const seg = page.locator('#cic-rel-bars [data-seg="tasks"]');
  await expect(seg).toHaveText(/^Open tasks \d+$/);
  const n = Number((await seg.locator('.cic-rel__n').innerText()).trim());
  expect(n).toBeGreaterThan(0);
  await seg.click();
  await expect(seg).toHaveAttribute('aria-pressed', 'true');
  await expect(page.locator('#cic-rel-count')).toHaveText(new RegExp(`^${n} of \\d+ Organizations$`));
  const names = await page.locator('.cic-rel__rows .cic-rel__name').allInnerTexts();
  expect(names).toContain('E2E Task Seg With');
  expect(names).not.toContain('E2E Task Seg Without'); // its only task is done
  expect(names).toHaveLength(Math.min(n, 100));
  // finishing its open tasks from the panel takes it out of the segment
  await page.locator('.cic-rel__rows .cic-rel__name', { hasText: 'E2E Task Seg With' }).click();
  const panel = page.locator('#cic-rel-panel');
  await expect(panel.locator('#cic-rel-p-name')).toHaveText('E2E Task Seg With');
  for (const title of ['E2E Task segment one', 'E2E Task segment two']) {
    await taskRows(panel).filter({ hasText: title }).getByRole('button', { name: /^Mark .* done$/ }).click();
    await expect(panel.locator('#cic-rel-p-status')).toHaveText('Done.');
  }
  await panel.getByRole('button', { name: 'Close' }).click();
  await expect(seg).toHaveText(new RegExp(`^Open tasks ${n - 1}$`));
});

test('markup in a task title shows as text', async ({ page, request }) => {
  const dialogs = [];
  page.on('dialog', (d) => {
    dialogs.push(d.message());
    d.dismiss();
  });
  await login(page, 'admin');
  await givePermission(page);
  const {
    orgs: [org],
  } = await seed(request, { orgs: [{ name: 'E2E Task Markup Co' }] });
  const title = 'E2E Task <img src=x onerror=alert(1)>';
  const id = await make(request, { title, due: day(1), org, notes: '<b>bold</b> & "quoted"' });
  const panel = await openPanel(page, `#org-${org}`, 'E2E Task Markup Co');
  const row = taskRows(panel);
  await expect(row.getByRole('button', { name: title, exact: true })).toBeVisible();
  await expect(row).toContainText('<b>bold</b> & "quoted"');
  await expect(panel.locator('img')).toHaveCount(0);
  await expect(panel.locator('b')).toHaveCount(0);
  await row.getByRole('button', { name: title, exact: true }).click();
  await expect(panel.locator('[data-form="task-edit"]').getByLabel('Task', { exact: true })).toHaveValue(title);
  await expect(panel.locator('img')).toHaveCount(0);
  expect(dialogs).toEqual([]);
  expect((await request.get(`${R}task-get?id=${id}`)).status()).toBe(200);
});

test('the Tasks fold at phone width', async ({ page, request }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await login(page, 'admin');
  await givePermission(page);
  const {
    orgs: [org],
  } = await seed(request, { orgs: [{ name: 'E2E Task Phone Co' }] });
  await make(request, { title: 'E2E Task phone one with a rather long title to wrap onto a second line', due: day(-2), org, repeat: { every: 1, unit: 'month', from: 'done' } });
  const panel = await openPanel(page, `#org-${org}`, 'E2E Task Phone Co');
  const row = taskRows(panel);
  await expect(row.locator('.cic-rel-p__chip')).toHaveText('Overdue');
  await expect(row.getByRole('button', { name: /^Mark .* done$/ })).toBeVisible();
  await expect(row.locator('.cic-rel-p__line')).toContainText('Every month, from when it’s done');
  const form = addForm(panel);
  await form.getByLabel('Task', { exact: true }).fill('E2E Task phone two');
  await form.getByLabel('Repeats').selectOption('month');
  await expect(form.getByLabel('Every')).toBeVisible();
  await form.getByRole('button', { name: 'Add task' }).click();
  // a repeat needs a due date
  await expect(form.locator('[data-name="repeat"] .cic-rel-p__err')).toHaveText('A repeating task needs a due date.');
  await form.getByLabel('Due').fill(day(10));
  await form.getByRole('button', { name: 'Add task' }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Task added.');
  const wide = await page.evaluate(() => {
    const out = [];
    if (document.documentElement.scrollWidth > window.innerWidth) out.push('page ' + document.documentElement.scrollWidth);
    const box = document.getElementById('cic-rel-p-scroll');
    if (box.scrollWidth > box.clientWidth) out.push('panel ' + box.scrollWidth);
    document.querySelectorAll('#cic-rel-panel *').forEach((el) => {
      const r = el.getBoundingClientRect();
      if (r.width && r.right > window.innerWidth + 1) out.push(el.tagName + '.' + el.className + ' ' + Math.round(r.right));
    });
    return out;
  });
  expect(wide).toEqual([]);
});

test('a redraw keeps the add form’s repeat fields in step with what was chosen', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const {
    orgs: [org],
  } = await seed(request, { orgs: [{ name: 'E2E Task Redraw Co' }] });
  await make(request, { title: 'E2E Task redraw other', due: day(3), org });
  const panel = await openPanel(page, `#org-${org}`, 'E2E Task Redraw Co');
  await panel.getByRole('button', { name: 'Add task' }).first().click();
  const form = addForm(panel);
  await form.getByLabel('Repeats').selectOption('month');
  await form.getByLabel('Every').fill('3');
  // a redraw: finishing the other task redraws the panel body
  await taskRows(panel).filter({ hasText: 'E2E Task redraw other' }).getByRole('button', { name: /^Mark .* done$/ }).click();
  await expect(panel.locator('#cic-rel-p-status')).toHaveText('Done.');
  await expect(form.getByLabel('Repeats')).toHaveValue('month');
  await expect(form.getByLabel('Every')).toBeVisible();
  await expect(form.getByLabel('Every')).toHaveValue('3');
  await expect(form.locator('[data-unit]')).toHaveText('months');
});

// ---------- My tasks, and the Tasks box on an Event ----------

const TASKS = PAGE + '&tab=tasks';

/** The My tasks panel, after opening the tab at an address and waiting for its heading. */
async function openTasks(page, query = '') {
  await page.goto(TASKS + query);
  const tab = page.locator('#cic-rel-tasks');
  await expect(tab.getByRole('heading', { name: 'My tasks', level: 2 })).toBeVisible();
  await expect(tab.locator('#cic-rel-t-list')).not.toContainText('Loading…');
  return tab;
}

/** Which group a task due n days from today falls in, worked out from today's weekday as the tab does. */
function groupOf(n) {
  const weekday = new Date(day(0) + 'T00:00:00Z').getUTCDay();
  if (n < 0) return 'overdue';
  if (n === 0) return 'today';
  return n <= (7 - weekday) % 7 ? 'week' : 'later';
}

test('My tasks groups what’s due', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  await make(request, { title: 'E2E Task group none' });
  await make(request, { title: 'E2E Task group later', due: day(20) });
  await make(request, { title: 'E2E Task group soon', due: day(3) });
  await make(request, { title: 'E2E Task group today', due: day(0) });
  await make(request, { title: 'E2E Task group yesterday', due: day(-1) });
  await make(request, { title: 'E2E Task group theirs', due: day(1), owner: staff.id });
  const tab = await openTasks(page);
  // My tasks is the third tab of Organizations, after the Organizations list and Contacts
  await expect(page.locator('.nav-tab-active')).toHaveText('My tasks');
  expect(await page.locator('.nav-tab-wrapper .nav-tab').allInnerTexts()).toEqual(['Organizations', 'Contacts', 'My tasks', 'Jobs and proposals', 'Knowledge', 'Saved jobs', 'Import and export', 'Settings']);
  const expected = [
    ['overdue', 'E2E Task group yesterday'],
    ['today', 'E2E Task group today'],
    [groupOf(3), 'E2E Task group soon'],
    ['later', 'E2E Task group later'],
    ['none', 'E2E Task group none'],
  ];
  for (const [group, title] of expected) {
    await expect(tab.locator(`[data-group="${group}"]`).getByText(title, { exact: true }), title + ' under ' + group).toBeVisible();
  }
  // the groups come in order: Overdue, Today, This week, Later, No due date
  const order = ['overdue', 'today', 'week', 'later', 'none'];
  const shown = await tab.locator('[data-group]').evaluateAll((els) => els.map((e) => e.getAttribute('data-group')));
  expect(shown).toEqual(order.filter((g) => shown.includes(g)));
  await expect(tab.locator('[data-group="overdue"] h3')).toHaveText(/^Overdue \d+$/);
  // another person's task isn't under Me, and is under Everyone with who it is assigned to
  await expect(tab.getByText('E2E Task group theirs')).toHaveCount(0);
  await tab.getByLabel('Assigned to', { exact: true }).selectOption('all');
  const theirs = tab.locator('.cic-rel-p__task', { hasText: 'E2E Task group theirs' });
  await expect(theirs).toContainText('Assigned to E2E Task Staff');
  await expect(theirs).not.toContainText('no longer staff');
  // finishing a task from the tab, then reopening it
  await tab.getByLabel('Assigned to', { exact: true }).selectOption('me');
  await tab.getByRole('button', { name: 'Mark “E2E Task group today” done' }).click();
  await expect(tab.locator('#cic-rel-t-status')).toHaveText('Done.');
  await expect(tab.locator('[data-group="today"]').getByText('E2E Task group today', { exact: true })).toHaveCount(0);
  await tab.locator('#cic-rel-t-done summary').click();
  await expect(tab.locator('#cic-rel-t-done').getByText('E2E Task group today')).toBeVisible();
  await tab.locator('#cic-rel-t-done .cic-rel-p__task', { hasText: 'E2E Task group today' }).getByRole('button', { name: 'Reopen' }).click();
  await expect(tab.locator('[data-group="today"]').getByText('E2E Task group today', { exact: true })).toBeVisible();
});

test('My tasks adds, changes and deletes in place', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const tab = await openTasks(page);
  await tab.getByRole('button', { name: 'Add task' }).click();
  const form = tab.locator('[data-form="task"]');
  await expect(form.getByLabel('Event')).toBeVisible();
  await form.getByRole('button', { name: 'Add task' }).click();
  await expect(form.locator('[data-name="title"] .cic-rel-p__err')).toHaveText('Give the task a title.');
  await form.getByLabel('Task', { exact: true }).fill('E2E Task tab add <img src=x onerror=alert(1)>');
  await form.getByLabel('Due').fill(day(2));
  await form.getByLabel('Repeats').selectOption('week');
  await form.getByRole('button', { name: 'Add task' }).click();
  await expect(tab.locator('#cic-rel-t-status')).toHaveText('Task added.');
  const row = tab.locator('.cic-rel-p__task', { hasText: 'E2E Task tab add' });
  await expect(row).toContainText('<img src=x onerror=alert(1)>'); // text, not markup
  await expect(row.locator('img')).toHaveCount(0);
  await expect(row).toContainText('Every week');
  // change it in place
  await row.locator('[data-t="edit"]').click();
  const edit = tab.locator('[data-form="task-edit"]');
  await edit.getByLabel('Task', { exact: true }).fill('E2E Task tab renamed');
  await edit.getByRole('button', { name: 'Save task' }).click();
  await expect(tab.locator('#cic-rel-t-status')).toHaveText('Saved.');
  await expect(tab.locator('.cic-rel-p__task', { hasText: 'E2E Task tab renamed' })).toBeVisible();
  // finishing a repeating task says when the next one is due
  await tab.getByRole('button', { name: 'Mark “E2E Task tab renamed” done' }).click();
  await expect(tab.locator('#cic-rel-t-status')).toHaveText(/^Done\. The next one is due [A-Z][a-z]+\.? \d+(, \d{4})?\.$/);
  // delete the next one, after a confirm
  await tab.locator('#cic-rel-t-list [data-group] .cic-rel-p__task', { hasText: 'E2E Task tab renamed' }).locator('[data-t="edit"]').click();
  page.once('dialog', (d) => {
    expect(d.message()).toBe('Delete this task? This can’t be undone.');
    d.accept();
  });
  await tab.getByRole('button', { name: 'Delete task' }).click();
  await expect(tab.locator('#cic-rel-t-status')).toHaveText('Task deleted.');
  await expect(tab.locator('#cic-rel-t-list [data-group] .cic-rel-p__task', { hasText: 'E2E Task tab renamed' })).toHaveCount(0);
});

test('My tasks says a task is done only after the list is redrawn', async ({ page }) => {
  await login(page, 'admin');
  await givePermission(page);
  const tab = await openTasks(page);
  await tab.getByRole('button', { name: 'Add task' }).click();
  const form = tab.locator('[data-form="task"]');
  await form.getByLabel('Task', { exact: true }).fill('E2E Task redraw first');
  await form.getByLabel('Due').fill(day(2));
  await form.getByRole('button', { name: 'Add task' }).click();
  await expect(tab.locator('#cic-rel-t-status')).toHaveText('Task added.');
  // the list's reload is held after Mark done
  let release;
  const held = new Promise((r) => { release = r; });
  await page.route('**/ci/v1/rel/tasks?**', async (route) => {
    if (route.request().method() === 'GET') await held;
    await route.continue();
  });
  await tab.getByRole('button', { name: 'Mark “E2E Task redraw first” done' }).click();
  await page.waitForTimeout(500);
  await expect(tab.locator('#cic-rel-t-status')).not.toHaveText(/^Done/);
  release();
  await expect(tab.locator('#cic-rel-t-status')).toHaveText('Done.');
  await page.unroute('**/ci/v1/rel/tasks?**');
});

test('add a task for an Event from its edit screen’s link', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const { id: ev } = await (await request.post(R + 'task-event', { data: { title: 'Portfolio night' } })).json();
  const box = async () => {
    await page.goto(`/wp-admin/post.php?post=${ev}&action=edit`);
    await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
    await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
    return page.locator('#cic-tasks');
  };
  let tasks = await box();
  await expect(tasks).not.toContainText('Other tasks'); // the Plan box (phase 7): no tasks about it yet
  const href = await tasks.getByRole('link', { name: 'Add and change tasks in My tasks' }).getAttribute('href');
  expect(href).toMatch(new RegExp(`page=cic-orgs&tab=tasks&event=${ev}$`));
  await page.goto(href);
  const tab = page.locator('#cic-rel-tasks');
  await expect(tab.locator('#cic-rel-t-event')).toContainText('Showing tasks for E2E Task Event Portfolio night');
  await tab.getByRole('button', { name: 'Add task' }).click();
  await expect(tab.getByLabel('Event')).toHaveValue(String(ev));
  await tab.getByLabel('Task', { exact: true }).fill('E2E Task book the room');
  await tab.getByLabel('Due').fill(day(4));
  await tab.locator('[data-form="task"]').getByRole('button', { name: 'Add task' }).click();
  await expect(tab.locator('#cic-rel-t-status')).toHaveText('Task added.');
  const row = tab.locator('.cic-rel-p__task', { hasText: 'E2E Task book the room' });
  await expect(row.getByRole('link', { name: 'E2E Task Event Portfolio night' })).toHaveAttribute('href', new RegExp(`post=${ev}&action=edit`));
  // back on the edit screen the box lists it
  tasks = await box();
  await expect(tasks).toContainText('E2E Task book the room');
  await expect(tasks).toContainText('Assigned to');
  await expect(tasks).not.toContainText('No tasks for this Event yet.');
  // the address's #task-{id} opens that task's edit form
  const id = (await relOk(page, 'GET', 'tasks?who=all&event=' + ev)).open[0].id;
  await page.goto(`${TASKS}&event=${ev}#task-${id}`);
  await expect(page.locator('#cic-rel-tasks [data-form="task-edit"]')).toBeVisible();
  // without Manage relationships the box isn't there
  await request.post(R + 'task-reset');
  const { id: ev2 } = await (await request.post(R + 'task-event', { data: {} })).json();
  await page.goto(`/wp-admin/post.php?post=${ev2}&action=edit`);
  await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
  await expect(page.locator('#cic-tasks')).toHaveCount(0);
});

test('a task whose owner isn’t staff any more is under Needs a new owner', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  await make(request, { title: 'E2E Task orphan', due: day(5), owner: staff.id });
  await request.post(R + 'rel-role', { data: { id: staff.id, role: 'subscriber' } });
  const tab = await openTasks(page);
  await expect(tab.getByText('E2E Task orphan')).toHaveCount(0); // not mine
  await tab.getByLabel('Assigned to', { exact: true }).selectOption('none');
  const row = tab.locator('.cic-rel-p__task', { hasText: 'E2E Task orphan' });
  await expect(row).toContainText('(no longer staff)');
  await row.locator('[data-t="edit"]').click();
  const edit = tab.locator('[data-form="task-edit"]');
  await edit.getByLabel('Assigned to').selectOption(String(await page.evaluate(() => window.cicRel.me)));
  await edit.getByRole('button', { name: 'Save task' }).click();
  await expect(tab.locator('#cic-rel-t-status')).toHaveText('Saved.');
  await expect(tab.locator('[data-form="task-edit"]')).toHaveCount(0); // gone from Needs a new owner
  await expect(tab.getByText('E2E Task orphan')).toHaveCount(0);
  await tab.getByLabel('Assigned to', { exact: true }).selectOption('me');
  await expect(tab.locator('.cic-rel-p__task', { hasText: 'E2E Task orphan' })).toBeVisible();
});

test('a task about a trashed or deleted Event can still be edited from My tasks', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const gone = [];
  for (const [kind, del] of [['trashed', false], ['deleted', true]]) {
    const { id: ev } = await (await request.post(R + 'task-event', { data: { title: 'Gone ' + kind } })).json();
    const title = 'E2E Task about ' + kind + ' Event';
    await make(request, { title, due: day(3), event: ev });
    expect((await request.post(R + 'task-event-trash', { data: { id: ev, delete: del } })).ok()).toBeTruthy();
    gone.push(title);
  }
  const tab = await openTasks(page);
  for (const title of gone) {
    const row = tab.locator('.cic-rel-p__task', { hasText: title });
    await expect(row).toContainText('a deleted Event');
    await expect(row.getByRole('link', { name: 'a deleted Event' })).toHaveCount(0); // no edit link to a gone Event
    await row.locator('[data-t="edit"]').click();
    const edit = tab.locator('[data-form="task-edit"]');
    await edit.getByLabel('Task', { exact: true }).fill(title + ' renamed');
    await edit.getByRole('button', { name: 'Save task' }).click();
    await expect(tab.locator('#cic-rel-t-status')).toHaveText('Saved.');
    await expect(tab.locator('.cic-rel-p__task', { hasText: title + ' renamed' })).toBeVisible();
  }
});

test('the tasks tab at phone width', async ({ page, request }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await login(page, 'admin');
  await givePermission(page);
  await make(request, { title: 'E2E Task phone tab with a rather long title that has to wrap onto several lines', due: day(-2), repeat: { every: 1, unit: 'month', from: 'done' } });
  const tab = await openTasks(page);
  await expect(tab.locator('.cic-rel-p__task', { hasText: 'E2E Task phone tab' }).getByRole('button', { name: /^Mark .* done$/ })).toBeVisible();
  await tab.getByRole('button', { name: 'Add task' }).click();
  await tab.getByLabel('Repeats').selectOption('month');
  await expect(tab.getByLabel('Every')).toBeVisible();
  const wide = await page.evaluate(() => {
    const out = [];
    if (document.documentElement.scrollWidth > window.innerWidth) out.push('page ' + document.documentElement.scrollWidth);
    document.querySelectorAll('#cic-rel-tasks *').forEach((el) => {
      const r = el.getBoundingClientRect();
      if (r.width && r.right > window.innerWidth + 1) out.push(el.tagName + '.' + el.className + ' ' + Math.round(r.right));
    });
    return out;
  });
  expect(wide).toEqual([]);
});

test('a link to #task-{id} opens another person’s task', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  const id = await make(request, { title: 'E2E Task theirs by link', due: day(2), owner: staff.id });
  await page.goto(`${TASKS}#task-${id}`);
  const tab = page.locator('#cic-rel-tasks');
  await expect(tab.locator('[data-form="task-edit"]')).toBeVisible();
  await expect(tab.locator('#cic-rel-t-who')).toHaveValue('all');
  await expect(tab.locator('[data-form="task-edit"]').getByLabel('Task', { exact: true })).toHaveValue('E2E Task theirs by link');
});

// ---------- The Monday email and the overdue email ----------

/** The coming Monday (site time, America/Chicago): { ymd, n days from today, at: a Unix time a few hours into it, so the date holds in either season }. */
function comingMonday() {
  for (let n = 1; n <= 7; n++) {
    const ymd = day(n);
    const [y, m, d] = ymd.split('-').map(Number);
    if (new Date(Date.UTC(y, m - 1, d)).getUTCDay() === 1) return { ymd, n, at: Date.UTC(y, m - 1, d, 13) / 1000 };
  }
}
/** Runs the daily task emails as at a time (now when none), then the mail queue; { weekly, overdue }. */
async function tick(request, at) {
  const r = await request.post(`${R}task-tick${at ? '?at=' + at : ''}`);
  expect(r.ok(), await r.text()).toBeTruthy();
  const out = await r.json();
  await runCron(request, 'cic_acct_mailq');
  return out;
}
const mailsTo = async (request, to) => (await mail(request)).filter((m) => m.to === to);

test('the Monday email goes once, to the assigned person only', async ({ page, request }) => {
  await request.post(R + 'task-reset');
  await login(page, 'admin');
  await givePermission(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  const mon = comingMonday();
  await make(request, { title: 'E2E Task mine this week', due: day(mon.n + 2) });
  await make(request, { title: 'E2E Task mine in three weeks', due: day(mon.n + 21) });
  await make(request, { title: 'E2E Task theirs this week', due: day(mon.n + 3), owner: staff.id });
  await clearMail(request);
  expect((await tick(request, mon.at)).weekly).toBe(2);
  const mine = (await mailsTo(request, 'admin@example.com')).filter((m) => m.subject === 'Your tasks this week');
  const theirs = (await mailsTo(request, staff.email)).filter((m) => m.subject === 'Your tasks this week');
  expect(mine).toHaveLength(1);
  expect(theirs).toHaveLength(1);
  expect(mine[0].message).toContain('E2E Task mine this week');
  expect(mine[0].message).not.toContain('E2E Task theirs this week');
  expect(mine[0].message).not.toContain('three weeks');
  expect(theirs[0].message).toContain('E2E Task theirs this week');
  expect(theirs[0].message).not.toContain('E2E Task mine');
  // the same run again, and the next day: nothing new
  await clearMail(request);
  expect((await tick(request, mon.at)).weekly).toBe(0);
  expect((await tick(request, mon.at + 86400)).weekly).toBe(0);
  expect((await mail(request)).filter((m) => m.subject === 'Your tasks this week')).toHaveLength(0);
});

test('no email for someone who lost the permission', async ({ page, request }) => {
  await request.post(R + 'task-reset');
  await login(page, 'admin');
  await givePermission(page);
  const gone = await (await request.post(R + 'task-staff', { data: {} })).json();
  const mon = comingMonday();
  await make(request, { title: 'E2E Task was theirs', due: day(mon.n + 1), owner: gone.id });
  await make(request, { title: 'E2E Task was theirs and overdue', due: day(-1), owner: gone.id });
  const revoked = await (await request.post(R + 'task-revoke', { data: { id: gone.id } })).json();
  expect(revoked.ok).toBe(true);
  await clearMail(request);
  expect(await tick(request, mon.at)).toEqual({ weekly: 0, overdue: 0 });
  expect(await tick(request)).toEqual({ weekly: 0, overdue: 0 });
  expect(await mailsTo(request, gone.email)).toHaveLength(0);
});

test('the overdue email goes the morning after, once', async ({ page, request }) => {
  await request.post(R + 'task-reset');
  await login(page, 'admin');
  await givePermission(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  const yesterday = await make(request, { title: 'E2E Task due yesterday', due: day(-1), owner: staff.id });
  await make(request, { title: 'E2E Task due ten days ago', due: day(-10), owner: staff.id });
  await clearMail(request);
  expect((await tick(request)).overdue).toBe(1);
  const sent = (await mail(request)).filter((m) => /^Overdue: /.test(m.subject));
  expect(sent.map((m) => m.subject)).toEqual(['Overdue: E2E Task due yesterday']);
  expect(sent[0].to).toBe(staff.email);
  await clearMail(request);
  expect((await tick(request)).overdue).toBe(0);
  expect((await mail(request)).filter((m) => /^Overdue: /.test(m.subject))).toHaveLength(0);
  // a new due date that is missed again sends again
  const moved = await request.post(R + 'task-update', { data: { id: yesterday, due: day(-2) } });
  expect(moved.ok(), await moved.text()).toBeTruthy();
  expect((await tick(request)).overdue).toBe(1);
  expect((await mail(request)).filter((m) => m.subject === 'Overdue: E2E Task due yesterday')).toHaveLength(1);
});

test('markup in a title is escaped in the email', async ({ page, request }) => {
  await request.post(R + 'task-reset');
  await login(page, 'admin');
  await givePermission(page);
  const mon = comingMonday();
  await make(request, { title: 'E2E Task <img src=x onerror=alert(1)>', due: day(mon.n + 1) });
  await clearMail(request);
  await tick(request, mon.at);
  const m = (await mailsTo(request, 'admin@example.com')).find((x) => x.subject === 'Your tasks this week');
  expect(m.message).toContain('&lt;img');
  expect(m.message).not.toContain('<img src=x');
});

test('the module switched off sends nothing', async ({ page, request }) => {
  await request.post(R + 'task-reset');
  await login(page, 'admin');
  await givePermission(page);
  const mon = comingMonday();
  await make(request, { title: 'E2E Task while off', due: day(-1) });
  await make(request, { title: 'E2E Task while off, this week', due: day(mon.n + 1) });
  await request.post(R + 'relp-switch', { data: { on: false } });
  try {
    await clearMail(request);
    expect(await tick(request, mon.at)).toEqual({ weekly: 0, overdue: 0 });
    expect(await mail(request)).toHaveLength(0);
  } finally {
    await request.post(R + 'relp-switch', { data: { on: true } });
  }
});

// ---------- The private calendar link ----------

/** The calendar link shown under My tasks, as the page's field holds it. */
async function feedLink(page) {
  await page.goto(TASKS);
  await expect(page.locator('#cic-rel-feed')).toBeVisible();
  const field = page.locator('#cic-rel-feed-url');
  await expect(field).not.toHaveValue('Loading…');
  return field.inputValue();
}

test('the calendar link works signed out and can be reset', async ({ page, request, playwright }) => {
  await request.post(R + 'task-reset');
  await login(page, 'admin');
  await givePermission(page);
  const other = await (await request.post(R + 'task-staff', { data: {} })).json();
  const due = day(5);
  await make(request, { title: 'E2E Task Call Dana, re: "portfolio"; then', due, notes: 'one\ntwo' });
  await make(request, { title: 'E2E Task finished one', due, status: 'done' });
  await make(request, { title: 'E2E Task someone else', due, owner: other.id });
  await make(request, { title: 'E2E Task no date' });

  await page.goto(TASKS);
  await expect(page.locator('#cic-rel-feed h3')).toHaveText('Your calendar link');
  await expect(page.locator('#cic-rel-feed')).toContainText('Anyone with the link can see your tasks, so keep it to yourself.');
  const link = await feedLink(page);
  expect(link).toMatch(/\?cic_tasks=\d+-[A-Za-z0-9]{32}$/);
  await page.locator('#cic-rel-t-who').selectOption('all');
  await expect(page.locator('#cic-rel-feed')).toBeHidden();
  await page.locator('#cic-rel-t-who').selectOption('me');
  await expect(page.locator('#cic-rel-feed')).toBeVisible();

  const anon = await playwright.request.newContext();
  try {
    const res = await anon.get(link);
    expect(res.status()).toBe(200);
    expect(res.headers()['content-type']).toContain('text/calendar');
    expect(res.headers()['cache-control']).toContain('no-store');
    const body = (await res.text()).replace(/\r\n /g, '');
    expect(body).toContain('SUMMARY:E2E Task Call Dana\\, re: "portfolio"\\; then');
    expect(body).toMatch(/DTSTART;VALUE=DATE:\d{8}/);
    expect(body).toContain('one\\ntwo');
    expect(body).not.toContain('finished one');
    expect(body).not.toContain('someone else');
    expect(body).not.toContain('no date');

    page.once('dialog', (d) => d.accept());
    await page.getByRole('button', { name: 'Reset the link' }).click();
    await expect(page.locator('#cic-rel-feed-say')).toHaveText('Reset. Subscribe to the new link in Outlook.');
    const fresh = await page.locator('#cic-rel-feed-url').inputValue();
    expect(fresh).not.toBe(link);
    expect((await anon.get(link, { failOnStatusCode: false })).status()).toBe(404);
    expect((await anon.get(fresh)).status()).toBe(200);
  } finally {
    await anon.dispose();
  }
});

test('a wrong token, a removed permission or the module off answers 404', async ({ page, request, playwright }) => {
  await request.post(R + 'task-reset');
  await login(page, 'admin');
  await givePermission(page);
  const link = await feedLink(page);
  const anon = await playwright.request.newContext();
  try {
    const bad = link.slice(0, -1) + (link.endsWith('a') ? 'b' : 'a');
    const miss = await anon.get(bad, { failOnStatusCode: false });
    expect(miss.status()).toBe(404);
    expect(await miss.text()).toBe('Not found.');
    expect(miss.headers()['content-type']).toContain('text/plain');
    expect(miss.headers()['cache-control']).toContain('no-store');
    expect((await anon.get(link.replace(/-[A-Za-z0-9]{32}$/, '-short'), { failOnStatusCode: false })).status()).toBe(404);

    await request.post(R + 'relp-switch', { data: { on: false } });
    try {
      expect((await anon.get(link, { failOnStatusCode: false })).status()).toBe(404);
    } finally {
      await request.post(R + 'relp-switch', { data: { on: true } });
    }
    expect((await anon.get(link)).status()).toBe(200);

    // the permission taken away: the same link answers 404
    await page.goto(PERMS);
    await page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]').uncheck();
    await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
    expect((await anon.get(link, { failOnStatusCode: false })).status()).toBe(404);
  } finally {
    await anon.dispose();
  }
});

test('the link is staff-only to make', async ({ page, request }) => {
  await request.post(R + 'task-reset');
  for (const method of ['GET', 'POST']) {
    const out = await request.fetch(REL + 'tasks/feed', { method, failOnStatusCode: false });
    expect(out.status(), method + ' signed out').toBe(401);
  }
  await login(page, 'admin'); // an Administrator, but not given the permission
  for (const method of ['GET', 'POST']) {
    const out = await rel(page, method, 'tasks/feed');
    expect(out.status(), method + ' without the permission').toBe(403);
  }
});
