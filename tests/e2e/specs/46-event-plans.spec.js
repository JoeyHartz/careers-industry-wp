// Event plans and templates: tasks about an Expo, with checklists and links. Serial; the helper route plan-reset deletes
// the templates ("E2E Plan …"), Events ("E2E Plan Event …"), Expos ("E2E Plan Expo …") and tasks this spec makes, then
// runs task-reset, which takes Manage relationships from the admin.
const { test, expect } = require('@playwright/test');
const { login, restNonce, mail, clearMail, runCron } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REL = '/wp-json/ci/v1/rel/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';
const EXPO_ADMIN = '/wp-admin/admin.php?page=cic-events&tab=expo';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'plan-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'plan-reset');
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

  // the Relationships app knows the Expos a task can be about
  await page.goto('/wp-admin/admin.php?page=cic-orgs');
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
    ['POST', 'templates/' + id + '/apply'],
    ['POST', 'plans', { template: id, event: 1 }],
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

// ---------- Starting a plan (Task 3) ----------

/** Makes an Event "E2E Plan Event {title}" through plan-event; its ID. */
async function makeEvent(request, data) {
  const r = await request.post(R + 'plan-event', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return (await r.json()).id;
}

/** A template of three steps: 14 days before (assigned to owner), the day before (no owner, checklist A, B) and no date. */
async function threeSteps(request, title, owner, words = {}) {
  return makeTemplate(request, {
    title,
    steps: [
      { title: words.a || 'E2E Plan book the room', offset: -14, owner, notes: 'Ask Facilities for "Room 145" first.', links: [{ url: 'https://example.com/rooms', label: 'Room form' }] },
      { title: words.b || 'E2E Plan print badges', offset: -1, checklist: [words.item || 'A', 'B'] },
      { title: words.c || 'E2E Plan thank everyone' },
    ],
  });
}

/** The signed-in staff member's user ID, as the Relationships app knows it. */
async function me(page) {
  await page.goto('/wp-admin/admin.php?page=cic-orgs');
  return page.evaluate(() => window.cicRel.me);
}

test('starting a plan copies the template’s steps', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const admin = await me(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  const tpl = await threeSteps(request, 'Workshop', staff.id);
  const keys = (await (await request.get(R + 'plan-tpl?id=' + tpl)).json()).steps.map((s) => s.key);
  const ev = await makeEvent(request, { title: 'Workshop', start: '2027-04-10' });

  const out = await relOk(page, 'POST', 'plans', { template: tpl, event: ev }, 201);
  expect(out.tasks.map((t) => [t.title, t.status, t.due, t.event, t.expo, t.org, t.contact, t.owner])).toEqual([
    ['E2E Plan book the room', 'open', '2027-03-27', ev, 0, 0, 0, staff.id],
    ['E2E Plan print badges', 'open', '2027-04-09', ev, 0, 0, 0, admin],
    ['E2E Plan thank everyone', 'open', '', ev, 0, 0, 0, admin],
  ]);
  expect(out.tasks.map((t) => t.plan)).toEqual([
    { template: tpl, templateName: 'E2E Plan Workshop', step: keys[0], offset: -14, check: '', checkLabel: '' },
    { template: tpl, templateName: 'E2E Plan Workshop', step: keys[1], offset: -1, check: '', checkLabel: '' },
    { template: tpl, templateName: 'E2E Plan Workshop', step: keys[2], offset: null, check: '', checkLabel: '' },
  ]);
  expect(out.tasks[1].checklist).toEqual([{ t: 'A', done: false }, { t: 'B', done: false }]);
  expect(out.tasks[0].notes).toBe('Ask Facilities for "Room 145" first.');
  expect(out.tasks[0].links).toEqual([{ url: 'https://example.com/rooms', label: 'Room form' }]);
  expect(out.tasks[2].notes).toBe('');
  expect(out.tasks[2].links).toEqual([]);
  expect(out.tasks.every((t) => !t.auto && t.repeat === null)).toBeTruthy();

  // one plan per Event
  const again = await rel(page, 'POST', 'plans', { template: tpl, event: ev });
  expect(again.status()).toBe(400);
  expect((await again.json()).data.fields.plan).toBe('This Event already has a plan.');
  expect((await relOk(page, 'GET', 'tasks?who=all&event=' + ev)).open).toHaveLength(3);

  // a template or an Event that isn't there
  const noTpl = await rel(page, 'POST', 'plans', { template: 999999, event: ev });
  expect(noTpl.status()).toBe(404);
  const noTplBody = await noTpl.json();
  expect(noTplBody.code).toBe('cic_rel_missing');
  expect(noTplBody.data.fields.template).toBe('That template isn’t there any more.');
  const noEv = await rel(page, 'POST', 'plans', { template: tpl, event: 999999 });
  expect(noEv.status()).toBe(404);
  expect((await noEv.json()).code).toBe('cic_rel_missing');

  // a template with no steps starts nothing
  const empty = await makeTemplate(request, { title: 'empty', steps: [] });
  const ev2 = await makeEvent(request, { title: 'empty', start: '2027-04-10' });
  const none = await rel(page, 'POST', 'plans', { template: empty, event: ev2 });
  expect(none.status()).toBe(400);
  expect((await none.json()).data.fields.template).toBe('This template has no steps yet.');
  expect((await relOk(page, 'GET', 'tasks?who=all&event=' + ev2)).open).toHaveLength(0);
});

/** Opens an Event's editor (new when id is 0) with the boxes showing, as spec 33 does. */
async function eventEditor(page, id = 0) {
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

test('a new Event starts its plan from the Plan box', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const tpl = await threeSteps(request, 'Box', 0);

  await eventEditor(page);
  const box = page.locator('#cic-tasks');
  await expect(box.locator('h2')).toHaveText('Plan');
  await expect(box.getByLabel('Start a plan from a template')).toHaveValue('0');
  await expect(box.locator('#cic-plan-tpl option').first()).toHaveText('No plan');
  await expect(box).toContainText('The steps are added when you save the Event.');
  await page.evaluate(() => wp.data.dispatch('core/editor').editPost({ title: 'E2E Plan Event box' }));
  await page.fill('#cic-ev-date', '2027-04-10');
  await page.fill('#cic-ev-from', '16:00');
  await page.fill('#cic-ev-to', '17:00');
  await box.getByLabel('Start a plan from a template').selectOption(String(tpl));
  await page.locator('.editor-header, .edit-post-header').getByRole('button', { name: 'Save draft' }).click();
  await page.waitForFunction(() => !wp.data.select('core/editor').isSavingPost() && !wp.data.select('core/edit-post').isSavingMetaBoxes());
  const ev = await page.evaluate(() => wp.data.select('core/editor').getCurrentPostId());

  await eventEditor(page, ev);
  await expect(box).toContainText('Plan from E2E Plan Box');
  const steps = box.locator('.cic-plan-steps li');
  await expect(steps).toHaveCount(3);
  await expect(steps.nth(0)).toContainText('E2E Plan book the room');
  await expect(steps.nth(0)).toContainText('Due March 27, 2027. Assigned to');
  await expect(steps.nth(1)).toContainText('Due April 9, 2027');
  await expect(steps.nth(2)).toContainText('E2E Plan thank everyone');
  await expect(steps.nth(2)).toContainText('No due date');
  await expect(box.locator('select')).toHaveCount(0); // one plan per Event
  await expect(box.getByRole('link', { name: 'Change the plan in My tasks' })).toHaveAttribute('href', new RegExp(`tab=tasks&event=${ev}$`));
  expect((await relOk(page, 'GET', 'tasks?who=all&event=' + ev)).open.map((t) => t.title)).toEqual(['E2E Plan book the room', 'E2E Plan print badges', 'E2E Plan thank everyone']);

  // a task about the Event that isn't a step is under Other tasks; saving again adds nothing
  await relOk(page, 'POST', 'tasks', { title: 'E2E Plan call the caterer', event: ev }, 201);
  await eventEditor(page, ev);
  await expect(box.locator('.cic-plan-others li')).toHaveCount(1);
  await expect(box.locator('.cic-plan-others')).toContainText('E2E Plan call the caterer');
  await page.locator('.editor-header, .edit-post-header').getByRole('button', { name: 'Save draft' }).click();
  await page.waitForFunction(() => !wp.data.select('core/editor').isSavingPost() && !wp.data.select('core/edit-post').isSavingMetaBoxes());
  expect((await relOk(page, 'GET', 'tasks?who=all&event=' + ev)).open).toHaveLength(4);

  // an Event with no date: no due dates, and the box says so
  const undated = await makeEvent(request, { title: 'undated', start: '' });
  await relOk(page, 'POST', 'plans', { template: tpl, event: undated }, 201);
  await eventEditor(page, undated);
  await expect(box).toContainText('Due dates are set when the Event has a date.');
  await expect(box.locator('.cic-plan-steps li').nth(0)).toContainText('No due date');

  // a duplicate doesn't copy the plan, and its Plan box preselects the original's template
  const copy = (await (await request.post(R + 'event-duplicate', { data: { id: ev } })).json()).id;
  expect(copy).toBeGreaterThan(0);
  expect((await relOk(page, 'GET', 'tasks?who=all&event=' + copy)).open).toHaveLength(0);
  await eventEditor(page, copy);
  await expect(box.getByLabel('Start a plan from a template')).toHaveValue(String(tpl));
  // choosing "No plan" over the preselect is remembered: the select stays on No plan, and a later save starts nothing
  const saveDraft = async () => {
    await page.evaluate(() => wp.data.dispatch('core/editor').editPost({ excerpt: String(Date.now()) })); // something to save
    await page.locator('.editor-header, .edit-post-header').getByRole('button', { name: 'Save draft' }).click();
    await page.waitForFunction(() => !wp.data.select('core/editor').isSavingPost() && !wp.data.select('core/edit-post').isSavingMetaBoxes());
  };
  await box.getByLabel('Start a plan from a template').selectOption('0');
  await saveDraft();
  await eventEditor(page, copy);
  await expect(box.getByLabel('Start a plan from a template')).toHaveValue('0');
  await saveDraft();
  expect((await relOk(page, 'GET', 'tasks?who=all&event=' + copy)).open).toHaveLength(0);

  // a duplicate preselects the template of the Event it was copied from, even when an earlier Event of the Series has
  // a plan from another template; a copy of that earlier one preselects its template
  const other = await threeSteps(request, 'Box other', 0);
  const early = (await (await request.post(R + 'event-duplicate', { data: { id: ev } })).json()).id;
  expect((await (await request.post(R + 'plan-move', { data: { kind: 'event', id: early, start: '2027-03-01', from: '16:00', to: '17:00' } })).json()).error).toBe('');
  await relOk(page, 'POST', 'plans', { template: other, event: early }, 201);
  const second = (await (await request.post(R + 'event-duplicate', { data: { id: ev } })).json()).id;
  await eventEditor(page, second);
  await expect(box.getByLabel('Start a plan from a template')).toHaveValue(String(tpl));
  const third = (await (await request.post(R + 'event-duplicate', { data: { id: early } })).json()).id;
  await eventEditor(page, third);
  await expect(box.getByLabel('Start a plan from a template')).toHaveValue(String(other));

  // without Manage relationships the box isn't there
  await request.post(R + 'task-reset');
  await eventEditor(page, ev);
  await expect(page.locator('#cic-tasks')).toHaveCount(0);
});

test('an Expo starts its plan', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const tpl = await threeSteps(request, 'Expo steps', 0);

  // from the new Expo form
  await page.goto(EXPO_ADMIN + '&new=1');
  await expect(page.locator('#expo-new-plan option').first()).toHaveText('No plan');
  await page.fill('#expo-title', 'E2E Plan Expo Form');
  await page.fill('#expo-date', '2027-03-11');
  for (const box of await page.locator('input[name="copy"], input[name="copy_schedule"]').all()) await box.uncheck();
  await page.getByLabel('Plan template').selectOption(String(tpl));
  await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Create Expo' }).click()]);
  await expect(page.locator('.notice-success')).toContainText('Created E2E Plan Expo Form.');
  const section = page.locator('#expo-plan');
  await expect(page.locator('#expo-plan-h')).toHaveText('Plan');
  await expect(section).toContainText('Plan from E2E Plan Expo steps');
  await expect(section.locator('.cic-plan-steps li')).toHaveCount(3);
  await expect(section.locator('.cic-plan-steps li').nth(0)).toContainText('Due Feb. 25, 2027');
  await expect(section.locator('button', { hasText: 'Start plan' })).toHaveCount(0);
  const formExpo = Number(new URL(page.url()).searchParams.get('expo'));
  expect((await relOk(page, 'GET', 'tasks?who=all&expo=' + formExpo)).open.map((t) => [t.title, t.due, t.event])).toEqual([
    ['E2E Plan book the room', '2027-02-25', 0],
    ['E2E Plan print badges', '2027-03-10', 0],
    ['E2E Plan thank everyone', '', 0],
  ]);

  // on an Expo made without one, Start plan
  const expo = await makeExpo(request, { title: 'Later', start: '2027-04-08' });
  await page.goto(EXPO_ADMIN + '&expo=' + expo);
  await expect(section.locator('#expo-plan-tpl option[value="0"]')).toHaveCount(0);
  await section.getByLabel('Start a plan from a template').selectOption(String(tpl));
  await Promise.all([page.waitForNavigation(), section.getByRole('button', { name: 'Start plan' }).click()]);
  await expect(page.locator('.notice-success')).toContainText('Plan started from E2E Plan Expo steps.');
  await expect(section.locator('.cic-plan-steps li')).toHaveCount(3);
  await expect(section.locator('.cic-plan-steps li').nth(1)).toContainText('Due April 7, 2027');
  await expect(section.getByRole('link', { name: 'Change the plan in My tasks' })).toHaveAttribute('href', new RegExp(`tab=tasks&expo=${expo}$`));
  const again = await rel(page, 'POST', 'plans', { template: tpl, expo });
  expect(again.status()).toBe(400);
  expect((await again.json()).data.fields.plan).toBe('This Expo already has a plan.');

  // without Manage relationships, no Plan section and no select on the new Expo form
  await request.post(R + 'task-reset');
  await page.goto(EXPO_ADMIN + '&expo=' + expo);
  await expect(page.locator('#expo-plan-h')).toHaveCount(0);
  await expect(page.locator('#expo-plan')).toHaveCount(0);
  await page.goto(EXPO_ADMIN + '&new=1');
  await expect(page.locator('#expo-new-plan')).toHaveCount(0);
});

test('plans are never public', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  // each word is in one place only, so a hit on any of them shows
  const words = { a: 'E2E Plan step platypusquest', b: 'E2E Plan step bilbyharbor', c: 'E2E Plan step dunnartmoss', item: 'E2E Plan item echidnafern' };
  const tpl = await threeSteps(request, 'public check', staff.id, words);
  const ev = await makeEvent(request, { title: 'public check', start: '2027-04-10', status: 'publish', signup: true });
  await relOk(page, 'POST', 'plans', { template: tpl, event: ev }, 201);
  const expo = await makeExpo(request, { title: 'public check', start: '2027-05-06', status: 'published' });
  await relOk(page, 'POST', 'plans', { template: tpl, expo }, 201);
  const secret = [words.a, words.b, words.c, words.item, 'E2E Plan public check'];

  const link = (await (await request.post(R + 'expo-page')).json()).link;
  try {
    for (const url of [`/?post_type=ci_event&p=${ev}`, '/site-calendar.ics', '/?ci_calendar=1', link, '/feed/', '/?s=platypusquest', '/?s=echidnafern', '/wp-json/wp/v2/search?search=platypusquest']) {
      const text = await (await request.get(url)).text();
      for (const w of secret) expect(text, url).not.toContain(w);
    }
    expect(await (await request.get(`/?post_type=ci_event&p=${ev}`)).text()).toContain('E2E Plan Event public check'); // the page itself is there
    expect(await (await request.get('/site-calendar.ics')).text()).toContain('E2E Plan Event public check'); // and the Event is in the calendar
  } finally {
    await request.delete(R + 'expo-page');
  }

  // the Monday email of the week before the Event names each step to its owner only
  const monday = Date.UTC(2027, 3, 5, 13) / 1000; // Monday, April 5, 2027
  await clearMail(request);
  const tick = await request.post(R + 'task-tick?at=' + monday);
  expect(tick.ok(), await tick.text()).toBeTruthy();
  await runCron(request, 'cic_acct_mailq');
  const sent = await mail(request);
  const naming = (w) => [...new Set(sent.filter((m) => (m.message + m.subject).includes(w)).map((m) => m.to))]; // the weekly email and, for an overdue step, the overdue one
  expect(naming(words.a)).toEqual([staff.email]); // due March 27: overdue that week, the staff member's step
  expect(naming(words.b)).toEqual(['admin@example.com']); // due April 9, the admin's
  expect(naming(words.c)).toEqual([]); // no due date
  expect(naming(words.item)).toEqual([]);
});

// ---------- Plans that follow their Event or Expo (Task 4) ----------

/** Moves an Event or Expo to day start ('' for no date) through plan-move, as the Details box or the Expo form saves it; fails on a refusal. */
async function move(request, kind, id, start, more = {}) {
  const r = await request.post(R + 'plan-move', { data: { kind, id, start, ...more } });
  expect(r.ok(), await r.text()).toBeTruthy();
  expect((await r.json()).error).toBe('');
}

/** Every task about an Event or Expo (open, and done in the last 30 days), by title: { title: [status, due, auto] }. */
async function tasksOf(page, kind, id) {
  const list = await relOk(page, 'GET', `tasks?who=all&${kind}=${id}`);
  return Object.fromEntries([...list.open, ...list.done].map((t) => [t.title, [t.status, t.due, t.auto]]));
}

/** Starts the three-step plan on an Event or Expo at 2027-04-10, finishes the -14 step, moves the -1 step to 2027-04-05 and adds an ordinary task due 2027-04-01. */
async function planToMove(page, request, kind, id) {
  const tpl = await threeSteps(request, 'Move ' + kind, 0);
  const out = await relOk(page, 'POST', 'plans', { template: tpl, [kind]: id }, 201);
  await relOk(page, 'POST', 'tasks/' + out.tasks[0].id, { status: 'done' });
  await relOk(page, 'POST', 'tasks/' + out.tasks[1].id, { due: '2027-04-05' });
  await relOk(page, 'POST', 'tasks', { title: 'E2E Plan ordinary task', [kind]: id, due: '2027-04-01' }, 201);
  return tpl;
}

const MOVED = {
  'E2E Plan book the room': ['done', '2027-03-27', false],
  'E2E Plan print badges': ['open', '2027-04-12', false],
  'E2E Plan thank everyone': ['open', '', false],
  'E2E Plan ordinary task': ['open', '2027-04-01', false],
};

test('moving an Event’s date moves its open steps', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const ev = await makeEvent(request, { title: 'Move', start: '2027-04-10' });
  const tpl = await planToMove(page, request, 'event', ev);

  await move(request, 'event', ev, '2027-04-17');
  expect(await tasksOf(page, 'event', ev)).toEqual(MOVED);

  // the same day at another time, a save with no change, and removing the date change nothing
  await move(request, 'event', ev, '2027-04-17', { from: '14:00', to: '16:00' });
  await move(request, 'event', ev, '2027-04-17');
  await move(request, 'event', ev, '');
  expect(await tasksOf(page, 'event', ev)).toEqual(MOVED);

  // an Event with no date: its steps have no due date until it gets one
  const bare = await makeEvent(request, { title: 'No date', start: '' });
  await relOk(page, 'POST', 'plans', { template: tpl, event: bare }, 201);
  expect(Object.values(await tasksOf(page, 'event', bare)).map((t) => t[1])).toEqual(['', '', '']);
  await move(request, 'event', bare, '2027-05-10', { from: '10:00', to: '12:00' });
  expect(await tasksOf(page, 'event', bare)).toEqual({
    'E2E Plan book the room': ['open', '2027-04-26', false],
    'E2E Plan print badges': ['open', '2027-05-09', false],
    'E2E Plan thank everyone': ['open', '', false],
  });
});

test('moving an Expo’s date moves its open steps', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const expo = await makeExpo(request, { title: 'Move', start: '2027-04-10' });
  await planToMove(page, request, 'expo', expo);

  await move(request, 'expo', expo, '2027-04-17');
  expect(await tasksOf(page, 'expo', expo)).toEqual(MOVED);

  await move(request, 'expo', expo, '2027-04-17', { from: '12:00', to: '18:00' });
  await move(request, 'expo', expo, '2027-04-17');
  expect(await tasksOf(page, 'expo', expo)).toEqual(MOVED);
});

test('steps tick themselves', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const tpl = await makeTemplate(request, {
    title: 'Ticks',
    steps: [
      { title: 'E2E Plan open sign-up', offset: -30, check: 'reg_open' },
      { title: 'E2E Plan exhibitors in', check: 'exhibitors' },
      { title: 'E2E Plan reviewers in', check: 'reviewers' },
    ],
  });

  // an Event: publishing it with sign-up on ticks "Registration opens"
  const ev = await makeEvent(request, { title: 'Ticks', start: '2027-04-10', signup: true });
  const steps = (await relOk(page, 'POST', 'plans', { template: tpl, event: ev }, 201)).tasks;
  expect(steps.map((t) => [t.status, t.auto])).toEqual([['open', false], ['open', false], ['open', false]]);
  // a first publish the Details save refuses goes back to Draft, and ticks nothing on the way
  const refused = await request.post(R + 'event', { data: { id: ev, status: 'publish', date: '2027-02-30', end_date: '2027-02-30' } });
  expect(refused.ok(), await refused.text()).toBeTruthy();
  expect((await refused.json()).error).toContain('This Event was not published');
  expect((await tasksOf(page, 'event', ev))['E2E Plan open sign-up']).toEqual(['open', '2027-03-11', false]);
  const pub = await request.post(R + 'event', { data: { id: ev, status: 'publish' } });
  expect(pub.ok(), await pub.text()).toBeTruthy();
  expect((await pub.json()).error).toBe('');
  const ticked = {
    'E2E Plan open sign-up': ['done', '2027-03-11', true],
    'E2E Plan exhibitors in': ['open', '', false],
    'E2E Plan reviewers in': ['open', '', false],
  };
  expect(await tasksOf(page, 'event', ev)).toEqual(ticked);
  await eventEditor(page, ev);
  await expect(page.locator('#cic-tasks .cic-plan-steps li').nth(0)).toContainText('Ticked by the site');
  await expect(page.locator('#cic-tasks .cic-plan-steps li').nth(1)).not.toContainText('Ticked by the site');

  // reopened by staff, it is staff's again until it is checked again (the daily sweep); Exhibitors never tick on an Event
  const reopened = (await relOk(page, 'POST', 'tasks/' + steps[0].id, { status: 'open' })).task;
  expect([reopened.status, reopened.auto]).toEqual(['open', false]);
  const tick = await request.post(R + 'plan-tick');
  expect(tick.ok(), await tick.text()).toBeTruthy();
  expect(await tasksOf(page, 'event', ev)).toEqual(ticked);

  // an Expo: Exhibitors tick once one is confirmed and none is waiting; Reviewers once one is approved
  const expo = await makeExpo(request, { title: 'Ticks', start: '2027-04-10', status: 'published' });
  await relOk(page, 'POST', 'plans', { template: tpl, expo }, 201);
  expect((await tasksOf(page, 'expo', expo))['E2E Plan open sign-up']).toEqual(['done', '2027-03-11', true]); // published: met at start
  const waiting = await (await request.post(R + 'plan-reg', { data: { expo } })).json();
  const sure = await (await request.post(R + 'plan-reg', { data: { expo, status: 'confirmed' } })).json();
  expect([waiting.status, sure.status]).toEqual(['pending', 'confirmed']);
  expect((await tasksOf(page, 'expo', expo))['E2E Plan exhibitors in']).toEqual(['open', '', false]);
  const confirm = await request.post(R + `expo-act?rid=${waiting.id}&action=confirm`);
  expect(confirm.ok(), await confirm.text()).toBeTruthy();
  const after = await relOk(page, 'GET', 'tasks?who=all&expo=' + expo);
  expect(after.done.filter((t) => t.title === 'E2E Plan exhibitors in').map((t) => t.auto)).toEqual([true]); // ticked once
  expect((await tasksOf(page, 'expo', expo))['E2E Plan reviewers in']).toEqual(['open', '', false]);
  const rv = await request.post(R + 'plan-reviewer', { data: { kind: 'expo', id: expo, status: 'approved' } });
  expect(rv.ok(), await rv.text()).toBeTruthy();
  expect((await tasksOf(page, 'expo', expo))['E2E Plan reviewers in']).toEqual(['done', '', true]);
  const once = (await relOk(page, 'GET', 'tasks?who=all&expo=' + expo)).done.filter((t) => t.title === 'E2E Plan reviewers in');
  expect(once.map((t) => t.auto)).toEqual([true]);

  // a second Reviewer approved right after changes nothing: one step, ticked once, its done date as it was
  const rv2 = await request.post(R + 'plan-reviewer', { data: { kind: 'expo', id: expo, status: 'approved' } });
  expect(rv2.ok(), await rv2.text()).toBeTruthy();
  const twice = (await relOk(page, 'GET', 'tasks?who=all&expo=' + expo)).done.filter((t) => t.title === 'E2E Plan reviewers in');
  expect(twice.map((t) => [t.id, t.auto, t.doneOn])).toEqual(once.map((t) => [t.id, true, t.doneOn]));
});

test('moving an Event twice moves its open steps by each real difference', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const ev = await makeEvent(request, { title: 'Twice', start: '2027-04-10' });
  await planToMove(page, request, 'event', ev);

  await move(request, 'event', ev, '2027-04-17'); // +7
  await move(request, 'event', ev, '2027-04-14'); // -3
  expect(await tasksOf(page, 'event', ev)).toEqual({
    'E2E Plan book the room': ['done', '2027-03-27', false],
    'E2E Plan print badges': ['open', '2027-04-09', false], // April 5 + 7 - 3
    'E2E Plan thank everyone': ['open', '', false],
    'E2E Plan ordinary task': ['open', '2027-04-01', false],
  });
});

test('an Event already Published ticks at start', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const tpl = await makeTemplate(request, { title: 'Live', steps: [{ title: 'E2E Plan open sign-up', offset: -30, check: 'reg_open' }, { title: 'E2E Plan reviewers in', check: 'reviewers' }] });
  const ev = await makeEvent(request, { title: 'Live', start: '2027-04-10', status: 'publish', signup: true });
  await relOk(page, 'POST', 'plans', { template: tpl, event: ev }, 201);
  expect(await tasksOf(page, 'event', ev)).toEqual({
    'E2E Plan open sign-up': ['done', '2027-03-11', true],
    'E2E Plan reviewers in': ['open', '', false], // no Review Event: never ticks
  });
});

// ---------- Apply to upcoming Events (Task 5) ----------

/** How many ci_task posts there are, in any status. */
async function taskCount(request) {
  return (await (await request.get(R + 'plan-task-count')).json()).count;
}

/** A task as task-get answers it: { meta, row }. */
async function taskGet(request, id) {
  const r = await request.get(R + 'task-get?id=' + id);
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

let applied = 0; // the template the first Apply test changed, for the second
let appliedEvent = 0; // its first Event (April 10, 2027)

test('Apply changes only open steps', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const counts = [await taskCount(request)];
  const tpl = await threeSteps(request, 'Apply', 0);
  const keys = (await (await request.get(R + 'plan-tpl?id=' + tpl)).json()).steps.map((s) => s.key);
  const first = await makeEvent(request, { title: 'Apply first', start: '2027-04-10' });
  const second = await makeEvent(request, { title: 'Apply second', start: '2027-05-10' });
  const past = await makeEvent(request, { title: 'Apply past', start: '2025-01-10' });
  const plans = {};
  for (const ev of [first, second, past]) {
    plans[ev] = (await relOk(page, 'POST', 'plans', { template: tpl, event: ev }, 201)).tasks.map((t) => t.id);
  }
  counts.push(await taskCount(request));

  // on the first: finish step 1, move step 2's due and tick its checklist item A
  await relOk(page, 'POST', 'tasks/' + plans[first][0], { status: 'done', notes: 'Booked Room 145.' });
  await relOk(page, 'POST', 'tasks/' + plans[first][1], { due: '2027-04-05', checklist: [{ t: 'A', done: true }, { t: 'B', done: false }] });
  const doneBefore = await taskGet(request, plans[first][0]);
  const pastBefore = await Promise.all(plans[past].map((id) => taskGet(request, id)));
  expect((await relOk(page, 'GET', 'templates')).templates.find((t) => t.id === tpl).uses).toBe(2);

  // rename steps 1 and 2, move step 2 to 3 days before, change its checklist, add a step and remove step 3
  await relOk(page, 'POST', 'templates/' + tpl, {
    steps: [
      { key: keys[0], title: 'E2E Plan book the hall', offset: -14, notes: 'Ask Facilities for "Room 145" first.', links: [{ url: 'https://example.com/rooms', label: 'Room form' }] },
      { key: keys[1], title: 'E2E Plan print name badges', offset: -3, checklist: ['A', 'C'] },
      { title: 'E2E Plan order food', offset: -7 },
    ],
  });
  const out = await relOk(page, 'POST', 'templates/' + tpl + '/apply');
  expect(out).toEqual({ events: 2, changed: 3, added: 2 }); // step 2 on the first; steps 1 and 2 on the second
  counts.push(await taskCount(request));

  // the finished step is byte-for-byte as it was
  expect(await taskGet(request, plans[first][0])).toEqual(doneBefore);
  expect(doneBefore.row).toMatchObject({ title: 'E2E Plan book the room', status: 'done', due: '2027-03-27', notes: 'Booked Room 145.' });

  // step 2 has the new title, the due from the new offset (over staff's 2027-04-05) and keeps A ticked
  const badges = (await taskGet(request, plans[first][1])).row;
  expect(badges).toMatchObject({ title: 'E2E Plan print name badges', status: 'open', due: '2027-04-07' });
  expect(badges.plan.offset).toBe(-3);
  expect(badges.checklist).toEqual([{ t: 'A', done: true }, { t: 'C', done: false }]);

  // step 3's tasks stay as they were; the new step was added to both upcoming Events
  for (const ev of [first, second]) {
    const tasks = await tasksOf(page, 'event', ev);
    expect(tasks['E2E Plan thank everyone']).toEqual(['open', '', false]);
    expect(tasks['E2E Plan order food']).toEqual(['open', ev === first ? '2027-04-03' : '2027-05-03', false]);
  }
  expect(await tasksOf(page, 'event', second)).toEqual({
    'E2E Plan book the hall': ['open', '2027-04-26', false],
    'E2E Plan print name badges': ['open', '2027-05-07', false],
    'E2E Plan thank everyone': ['open', '', false],
    'E2E Plan order food': ['open', '2027-05-03', false],
  });
  const food = (await relOk(page, 'GET', 'tasks?who=all&event=' + second)).open.find((t) => t.title === 'E2E Plan order food');
  expect(food.plan).toMatchObject({ template: tpl, offset: -7 });

  // the past Event's plan is unchanged and gained nothing
  expect(await Promise.all(plans[past].map((id) => taskGet(request, id)))).toEqual(pastBefore);
  expect(Object.keys(await tasksOf(page, 'event', past))).toHaveLength(3);

  // logged against 0
  const log = await (await request.get(R + 'relp-log?subject=0')).json();
  expect(log.some((l) => l.action === 'plan_template_applied' && l.label === 'Plan template applied' && l.detail === 'E2E Plan Apply: 2 Events and Expos, 3 steps changed, 2 added')).toBeTruthy();

  // nothing is deleted
  for (let i = 1; i < counts.length; i++) expect(counts[i]).toBeGreaterThanOrEqual(counts[i - 1]);
  applied = tpl;
  appliedEvent = first;
});

test('Apply twice changes nothing the second time', async ({ page, request }) => {
  expect(applied).toBeGreaterThan(0);
  await login(page, 'admin');
  const before = await taskCount(request);
  expect(await relOk(page, 'POST', 'templates/' + applied + '/apply')).toEqual({ events: 2, changed: 0, added: 0 });
  expect(await taskCount(request)).toBe(before);
  const log = await (await request.get(R + 'relp-log?subject=0')).json();
  expect(log[0]).toMatchObject({ action: 'plan_template_applied', detail: 'E2E Plan Apply: 2 Events and Expos, 0 steps changed, 0 added' });

  // no days, no due date: a due date staff set on an open step with no days is taken away by Apply (ruling 10)
  await givePermission(page);
  const steps = (await (await request.get(R + 'plan-tpl?id=' + applied)).json()).steps;
  await relOk(page, 'POST', 'templates/' + applied, { steps: [...steps, { title: 'E2E Plan send thanks' }] });
  expect(await relOk(page, 'POST', 'templates/' + applied + '/apply')).toEqual({ events: 2, changed: 0, added: 2 });
  const thanks = (await relOk(page, 'GET', 'tasks?who=all&event=' + appliedEvent)).open.find((t) => t.title === 'E2E Plan send thanks');
  expect(thanks.due).toBe('');
  await relOk(page, 'POST', 'tasks/' + thanks.id, { due: '2027-04-20' });
  expect(await relOk(page, 'POST', 'templates/' + applied + '/apply')).toEqual({ events: 2, changed: 1, added: 0 });
  expect((await taskGet(request, thanks.id)).row.due).toBe('');
  expect(await relOk(page, 'POST', 'templates/' + applied + '/apply')).toEqual({ events: 2, changed: 0, added: 0 });
  expect(await taskCount(request)).toBe(before + 2);

  // a template that isn't there
  const gone = await rel(page, 'POST', 'templates/999999/apply');
  expect(gone.status()).toBe(404);
  expect((await gone.json()).data.fields.template).toBe('That template isn’t there any more.');
});

test('a step deleted from one plan stays deleted when you Apply', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const tpl = await threeSteps(request, 'Dropped', 0);
  const keys = (await (await request.get(R + 'plan-tpl?id=' + tpl)).json()).steps.map((s) => s.key);
  const ev = await makeEvent(request, { title: 'Dropped', start: '2027-04-10' });
  const other = await makeEvent(request, { title: 'Dropped other', start: '2027-05-10' });
  const tasks = (await relOk(page, 'POST', 'plans', { template: tpl, event: ev }, 201)).tasks;
  await relOk(page, 'POST', 'plans', { template: tpl, event: other }, 201);

  // staff delete step 2 from the first plan, and finish step 3 and then delete it
  await relOk(page, 'DELETE', 'tasks/' + tasks[1].id);
  await relOk(page, 'POST', 'tasks/' + tasks[2].id, { status: 'done' });
  await relOk(page, 'DELETE', 'tasks/' + tasks[2].id);
  expect((await (await request.get(R + 'plan-tpl?id=' + tpl)).json()).dropped).toEqual({ ['event:' + ev]: [keys[1], keys[2]] });
  const before = await taskCount(request);
  expect(await relOk(page, 'POST', 'templates/' + tpl + '/apply')).toEqual({ events: 2, changed: 0, added: 0 });
  expect(await taskCount(request)).toBe(before);
  expect(Object.keys(await tasksOf(page, 'event', ev))).toEqual(['E2E Plan book the room']);
  expect(Object.keys(await tasksOf(page, 'event', other))).toHaveLength(3);

  // changing a deleted step doesn't bring it back; a new step reaches both plans
  const steps = (await (await request.get(R + 'plan-tpl?id=' + tpl)).json()).steps;
  steps[1].title = 'E2E Plan print name badges';
  await relOk(page, 'POST', 'templates/' + tpl, { steps: [...steps, { title: 'E2E Plan send thanks' }] });
  expect(await relOk(page, 'POST', 'templates/' + tpl + '/apply')).toEqual({ events: 2, changed: 1, added: 2 });
  expect(Object.keys(await tasksOf(page, 'event', ev)).sort()).toEqual(['E2E Plan book the room', 'E2E Plan send thanks']);
  expect(Object.keys(await tasksOf(page, 'event', other))).toContain('E2E Plan print name badges');

  // a plan whose steps were all deleted starts again with every step, and forgets what was deleted
  for (const t of (await relOk(page, 'GET', 'tasks?who=all&event=' + ev)).open) await relOk(page, 'DELETE', 'tasks/' + t.id);
  expect((await relOk(page, 'POST', 'plans', { template: tpl, event: ev }, 201)).tasks).toHaveLength(4);
  expect((await (await request.get(R + 'plan-tpl?id=' + tpl)).json()).dropped).toEqual({});
  expect(await relOk(page, 'POST', 'templates/' + tpl + '/apply')).toEqual({ events: 2, changed: 0, added: 0 });
});

// ---- the Plan templates tab, under Events ----

const TAB = '/wp-admin/admin.php?page=cic-events&tab=plans';

/** The templates the routes know, as { id, title, steps, uses }. */
async function templatesNow(page) {
  return (await relOk(page, 'GET', 'templates')).templates;
}

/** Fills step i (0 is the first) of the open editor with the fields given. */
async function fillStep(page, i, f) {
  const set = async (name, v) => { if (v !== undefined) await page.locator(`#cic-rel-pl-${i}-${name}`).fill(v); };
  await set('title', f.title);
  await set('offset', f.offset);
  await set('notes', f.notes);
  await set('checklist', f.checklist);
  await set('links', f.links);
}

test('make a template on the tab', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  await page.goto(TAB);
  await expect(page.locator('.wrap h1')).toHaveText('Events');
  await expect(page.locator('.nav-tab-active')).toHaveText('Plan templates');
  await expect(page.locator('#cic-rel-body')).toBeHidden(); // the Organizations list isn't drawn here
  await expect(page.getByText('No plan templates yet.')).toBeVisible();

  await page.getByRole('button', { name: 'New template' }).click();
  await page.getByLabel('Template name').fill('E2E Plan Tab');
  await fillStep(page, 0, { title: 'E2E Plan tab book the room', offset: '-14', checklist: 'A\n\nB', links: 'https://example.com/rooms Room form' });
  await page.getByRole('button', { name: 'Add step' }).click();
  await fillStep(page, 1, { title: 'E2E Plan tab thank everyone' });
  await expect(page.getByRole('button', { name: 'Apply to upcoming Events' })).toBeDisabled();
  await expect(page.getByText('Save the template first.')).toBeVisible();
  await page.getByRole('button', { name: 'Save template' }).click();
  await expect(page.locator('#cic-rel-pl-status')).toHaveText('Template saved.');
  await expect(page.locator('#cic-rel-pl-list')).toContainText('E2E Plan Tab');
  await expect(page.locator('#cic-rel-pl-list')).toContainText('2 steps · not used by any upcoming Event or Expo');
  await expect(page.getByRole('button', { name: 'Apply to upcoming Events' })).toBeEnabled();

  const saved = (await templatesNow(page)).find((t) => t.title === 'E2E Plan Tab');
  expect(saved.steps.map((s) => [s.title, s.offset, s.owner, s.checklist, s.links, s.check])).toEqual([
    ['E2E Plan tab book the room', -14, 0, ['A', 'B'], [{ url: 'https://example.com/rooms', label: 'Room form' }], ''],
    ['E2E Plan tab thank everyone', null, 0, [], [], ''],
  ]);

  await page.reload();
  await expect(page.locator('#cic-rel-pl-list')).toContainText('2 steps · not used by any upcoming Event or Expo');
  await page.getByRole('button', { name: 'E2E Plan Tab' }).click();
  await expect(page.locator('#cic-rel-pl-0-title')).toHaveValue('E2E Plan tab book the room');
  await expect(page.locator('#cic-rel-pl-0-offset')).toHaveValue('-14');
  await expect(page.locator('#cic-rel-pl-0-checklist')).toHaveValue('A\nB');
  await expect(page.locator('#cic-rel-pl-0-links')).toHaveValue('https://example.com/rooms Room form');
  await expect(page.locator('#cic-rel-pl-1-title')).toHaveValue('E2E Plan tab thank everyone');
});

test('reorder, remove and refuse', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(TAB);
  await page.getByRole('button', { name: 'E2E Plan Tab' }).click();
  await page.locator('.cic-rel-pl__step').first().getByRole('button', { name: 'Move down' }).click();
  await expect(page.locator('#cic-rel-pl-0-title')).toHaveValue('E2E Plan tab thank everyone');
  await expect(page.locator('#cic-rel-pl-1-title')).toHaveValue('E2E Plan tab book the room');
  await expect(page.locator('#cic-rel-pl-1-offset')).toHaveValue('-14');
  await page.locator('.cic-rel-pl__step').first().getByRole('button', { name: 'Remove step' }).click();
  await expect(page.locator('.cic-rel-pl__step')).toHaveCount(1);
  await expect(page.locator('#cic-rel-pl-0-title')).toHaveValue('E2E Plan tab book the room');
  await page.getByRole('button', { name: 'Add step' }).click();
  await page.getByRole('button', { name: 'Save template' }).click();
  await expect(page.locator('#cic-rel-pl-1-title-err')).toHaveText('Give every step a title.');
  await expect(page.locator('#cic-rel-pl-status')).toContainText('Not saved.');
  const now = (await templatesNow(page)).find((t) => t.title === 'E2E Plan Tab');
  expect(now.steps.map((s) => s.title)).toEqual(['E2E Plan tab book the room', 'E2E Plan tab thank everyone']);

  // a refusal about the days sits under that step's field
  await fillStep(page, 1, { title: 'E2E Plan tab last', offset: '1000' });
  await page.getByRole('button', { name: 'Save template' }).click();
  await expect(page.locator('#cic-rel-pl-1-offset-err')).toHaveText('Days from the event must be a whole number from -730 to 730.');
});

test('Apply from the tab', async ({ page, request }) => {
  await login(page, 'admin');
  const tpl = (await templatesNow(page)).find((t) => t.title === 'E2E Plan Tab');
  const ev = await makeEvent(request, { title: 'Tab apply', start: '2027-04-10' });
  await relOk(page, 'POST', 'plans', { template: tpl.id, event: ev }, 201);
  await page.goto(TAB);
  await expect(page.locator('#cic-rel-pl-list')).toContainText('used by 1 upcoming Event or Expo');
  await page.getByRole('button', { name: 'E2E Plan Tab' }).click();
  await expect(page.getByRole('button', { name: 'Apply to upcoming Events' })).toBeEnabled();
  await page.locator('#cic-rel-pl-1-title').fill('E2E Plan tab thank all');
  await expect(page.getByRole('button', { name: 'Apply to upcoming Events' })).toBeDisabled();
  await expect(page.getByText('Save the template first.')).toBeVisible();
  await page.getByRole('button', { name: 'Save template' }).click();
  await expect(page.locator('#cic-rel-pl-status')).toHaveText('Template saved.');
  await expect(page.getByRole('button', { name: 'Apply to upcoming Events' })).toBeEnabled();
  page.once('dialog', (d) => { expect(d.message()).toBe('Change the open steps of 1 upcoming Event or Expo made from this template? Finished steps stay as they are.'); d.accept(); });
  await page.getByRole('button', { name: 'Apply to upcoming Events' }).click();
  await expect(page.locator('#cic-rel-pl-status')).toHaveText('Changed 1 step and added 0 on 1 Event or Expo.');
  const tasks = await tasksOf(page, 'event', ev);
  expect(Object.keys(tasks)).toContain('E2E Plan tab thank all');
});

test('markup in a step shows as text', async ({ page }) => {
  await login(page, 'admin');
  let alerted = false;
  page.on('dialog', (d) => { alerted = true; d.dismiss(); });
  const bad = '<img src=x onerror=alert(1)>';
  await page.goto(TAB);
  await page.getByRole('button', { name: 'New template' }).click();
  await page.getByLabel('Template name').fill('E2E Plan <b>markup</b>');
  await fillStep(page, 0, { title: bad, checklist: bad, notes: bad });
  await page.getByRole('button', { name: 'Save template' }).click();
  await expect(page.locator('#cic-rel-pl-status')).toHaveText('Template saved.');
  await page.reload();
  await expect(page.locator('#cic-rel-pl-list')).toContainText('E2E Plan <b>markup</b>');
  await page.getByRole('button', { name: 'E2E Plan <b>markup</b>' }).click();
  await expect(page.locator('#cic-rel-pl-0-title')).toHaveValue(bad);
  await expect(page.locator('#cic-rel-plans img, #cic-rel-plans b')).toHaveCount(0);
  expect(alerted).toBeFalsy();
});

test('the tab at phone width', async ({ page }) => {
  await login(page, 'admin');
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto(TAB);
  await page.getByRole('button', { name: 'E2E Plan Tab' }).click();
  await page.getByRole('button', { name: 'Add step' }).click();
  await expect(page.locator('#cic-rel-pl-2-title')).toBeVisible();
  await page.locator('#cic-rel-pl-2-title').fill('E2E Plan phone step');
  await expect(page.locator('#cic-rel-pl-2-title')).toHaveValue('E2E Plan phone step');
  const wide = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
  expect(wide).toBeFalsy();
  const box = await page.locator('#cic-rel-pl-2-title').boundingBox();
  expect(box.x + box.width).toBeLessThanOrEqual(390);
});

const TASKS = '/wp-admin/admin.php?page=cic-orgs&tab=tasks';

test('a plan step in My tasks', async ({ page, request }) => {
  await request.post(R + 'plan-reset');
  await login(page, 'admin');
  await givePermission(page);
  const staff = await (await request.post(R + 'task-staff', { data: {} })).json();
  const bad = '<img src=x onerror=alert(1)>';
  const tpl = await threeSteps(request, 'Tasks', staff.id, { item: bad, b: 'E2E Plan print badges ' + bad });
  const ev = await makeEvent(request, { title: 'Tasks', start: '2027-05-10' });
  await relOk(page, 'POST', 'plans', { template: tpl, event: ev }, 201);

  await page.goto(TASKS + '&event=' + ev);
  const first = page.locator('li.cic-rel-p__task', { hasText: 'E2E Plan book the room' });
  await expect(first).toContainText('Step in the E2E Plan Tasks plan');
  const link = first.getByRole('link', { name: 'Room form' });
  await expect(link).toHaveAttribute('target', '_blank');
  await expect(link).toHaveAttribute('rel', 'noopener noreferrer');
  await expect(link).toHaveAttribute('href', 'https://example.com/rooms');

  const badges = page.locator('li.cic-rel-p__task', { hasText: 'E2E Plan print badges' });
  await expect(badges).toContainText(bad);
  await expect(page.locator('#cic-rel-tasks img')).toHaveCount(0);
  await expect(badges.getByLabel(bad, { exact: true })).not.toBeChecked();
  // two ticks in a row, without waiting for the list to be drawn again: both stay
  await badges.getByLabel(bad, { exact: true }).check();
  await badges.getByLabel('B', { exact: true }).check();
  await expect(page.locator('#cic-rel-t-status')).toHaveText('Saved.');
  await page.reload();
  const again = page.locator('li.cic-rel-p__task', { hasText: 'E2E Plan print badges' });
  await expect(again.getByLabel(bad, { exact: true })).toBeChecked();
  await expect(again.getByLabel('B', { exact: true })).toBeChecked();
  await expect(page.locator('#cic-rel-tasks img')).toHaveCount(0);
});

test('a plan step stays with its Event', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const STAYS = 'This step belongs to a plan, so it stays with its Event or Expo.';
  const tpl = await threeSteps(request, 'Stays', 0);
  const ev = await makeEvent(request, { title: 'Stays', start: '2027-05-10' });
  const ev2 = await makeEvent(request, { title: 'Stays other', start: '2027-05-11' });
  const expo = await makeExpo(request, { title: 'Stays', start: '2027-06-04' });
  const step = (await relOk(page, 'POST', 'plans', { template: tpl, event: ev }, 201)).tasks[0];

  // another Event, no Event, or an Expo is refused, and nothing changes
  for (const body of [{ event: ev2 }, { event: 0 }, { expo }]) {
    const r = await rel(page, 'POST', 'tasks/' + step.id, { ...body, title: 'E2E Plan moved' });
    expect(r.status()).toBe(400);
    expect((await r.json()).data.fields[Object.keys(body)[0]]).toBe(STAYS);
  }
  expect((await taskGet(request, step.id)).row).toMatchObject({ title: step.title, event: ev, expo: 0 });
  expect(await tasksOf(page, 'event', ev2)).toEqual({});

  // the same Event and no Expo, sent back with another change, save
  expect((await relOk(page, 'POST', 'tasks/' + step.id, { event: ev, expo: 0, title: 'E2E Plan book the hall' })).task).toMatchObject({ event: ev, title: 'E2E Plan book the hall' });
  // a task that isn't a step still changes Event
  const plain = (await relOk(page, 'POST', 'tasks', { title: 'E2E Plan plain task', event: ev }, 201)).task;
  expect((await relOk(page, 'POST', 'tasks/' + plain.id, { event: ev2 })).task.event).toBe(ev2);

  // in My tasks, a step's Event and Expo can't be changed, and the rest of it saves
  await page.goto(TASKS + '&event=' + ev);
  await page.getByRole('button', { name: 'E2E Plan book the hall', exact: true }).click();
  const form = page.locator('form[data-id="' + step.id + '"]');
  await expect(form.locator('select[name="event"]')).toBeDisabled();
  await expect(form.locator('select[name="expo"]')).toBeDisabled();
  await expect(form).toContainText(STAYS);
  await form.locator('input[name="title"]').fill('E2E Plan book the big hall');
  await form.getByRole('button', { name: 'Save task' }).click();
  await expect(page.locator('#cic-rel-t-status')).toHaveText('Saved.');
  expect((await taskGet(request, step.id)).row).toMatchObject({ title: 'E2E Plan book the big hall', event: ev });
  // an ordinary task's selects stay open
  await page.goto(TASKS + '&event=' + ev2);
  await page.getByRole('button', { name: 'E2E Plan plain task', exact: true }).click();
  await expect(page.locator('form[data-id="' + plain.id + '"] select[name="event"]')).toBeEnabled();
});

test('an Expo’s tasks in My tasks', async ({ page, request }) => {
  await login(page, 'admin');
  const expo = await makeExpo(request, { title: 'Tasks', start: '2027-06-04' });
  const other = await makeExpo(request, { title: 'Tasks other', start: '2027-06-05' });
  await relOk(page, 'POST', 'tasks', { title: 'E2E Plan expo task', expo }, 201);
  await relOk(page, 'POST', 'tasks', { title: 'E2E Plan other expo task', expo: other }, 201);

  await page.goto(TASKS + '&expo=' + expo);
  await expect(page.getByText('Showing tasks for E2E Plan Expo Tasks.')).toBeVisible();
  await expect(page.locator('#cic-rel-t-list')).toContainText('E2E Plan expo task');
  await expect(page.locator('#cic-rel-t-list')).not.toContainText('E2E Plan other expo task');
  await expect(page.locator('#cic-rel-t-list').getByRole('link', { name: 'E2E Plan Expo Tasks' }).first()).toBeVisible();

  await page.getByRole('button', { name: 'Add task' }).click();
  await expect(page.locator('#cic-rel-t-new-expo option:checked')).toHaveText(/E2E Plan Expo Tasks/);
  await page.locator('#cic-rel-t-new-title').fill('E2E Plan added here');
  await page.locator('#cic-rel-t-new-title').press('Enter');
  await expect(page.locator('#cic-rel-t-list')).toContainText('E2E Plan added here');

  await page.getByRole('button', { name: 'Show tasks for every Expo' }).click();
  await expect(page.getByText('Showing tasks for')).toHaveCount(0);
  expect(page.url()).not.toContain('expo=');
});

test('edit a checklist and links in the form', async ({ page }) => {
  await login(page, 'admin');
  const t = (await relOk(page, 'POST', 'tasks', { title: 'E2E Plan form task', checklist: [{ t: 'A', done: true }, 'B'], links: [{ url: 'https://example.com', label: 'Form' }] }, 201)).task;
  await page.goto(TASKS);
  await page.getByRole('button', { name: 'E2E Plan form task', exact: true }).click();
  const box = page.locator('#cic-rel-t-' + t.id + '-checklist');
  await expect(box).toHaveValue('A\nB');
  await box.fill('A\nB\nC');
  await page.locator('#cic-rel-t-' + t.id + '-links').fill('https://example.com Form\nhttps://example.org/two');
  await page.getByRole('button', { name: 'Save task' }).click();
  await expect(page.locator('#cic-rel-t-status')).toHaveText('Saved.');
  const now = (await relOk(page, 'GET', 'tasks?who=all')).open.find((x) => x.id === t.id);
  expect(now.checklist).toEqual([{ t: 'A', done: true }, { t: 'B', done: false }, { t: 'C', done: false }]);
  expect(now.links).toEqual([{ url: 'https://example.com', label: 'Form' }, { url: 'https://example.org/two', label: '' }]);

  await page.getByRole('button', { name: 'E2E Plan form task', exact: true }).click();
  await page.locator('#cic-rel-t-' + t.id + '-links').fill('javascript:alert(1)');
  await page.getByRole('button', { name: 'Save task' }).click();
  await expect(page.locator('[data-name="links"] .cic-rel-p__err')).toHaveText('Use web addresses that start with http:// or https://.');
});
