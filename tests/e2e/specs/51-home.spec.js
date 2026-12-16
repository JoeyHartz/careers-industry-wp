// Home (admin redesign step 4): Needs attention, Coming up beside My tasks, and Is everything working?, folded to one line
// when every check works; "Edit the site" and "Recently changed" on Site Content. Serial: the tests share the admin's
// Manage relationships, which task-reset takes away at the end, and the health-ok switch, which each test that sets it
// turns off again.
const fs = require('fs');
const { test, expect } = require('@playwright/test');
const { login, restNonce, day, uniq, ourPhpErrors } = require('../helpers');

const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const HOME = '/wp-admin/admin.php?page=cic-collections';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';

test.afterAll(async ({ request }) => {
  await request.post(R + 'health-ok', { data: { on: false } });
  await request.post(R + 'task-reset'); // the tasks this spec made, and the admin's Manage relationships
});

/** Tick Manage relationships for the signed-in admin on Settings › Administration (as specs 43 and 45 do). */
async function givePermission(page) {
  await page.goto(PERMS);
  await page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]').check();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
}

test('Home: a card per waiting list, Coming up, and every check that isn’t working, with no map of the menu', async ({ page, request }) => {
  await request.post(R + 'task-reset'); // without Manage relationships
  await login(page, 'admin');
  await page.goto(HOME);
  await expect(page.locator('h1')).toHaveText('Home');
  const card = (label) => page.locator('.cic-card', { has: page.locator('b', { hasText: new RegExp('^' + label + '$') }) });
  await expect(card('To review')).toHaveAttribute('href', /page=cic-accounts&tab=pending$/);
  await expect(card('Advising Requests')).toHaveAttribute('href', /page=cic-advising/);
  await expect(card('New Inquiries')).toHaveAttribute('href', /post_type=ci_inquiry&inq_status=new/);
  await expect(page.locator('.cic-card', { hasText: 'Event sign-ups' })).toHaveCount(0); // sign-ups are counted on Coming up
  await expect(page.getByRole('heading', { name: 'Coming up' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'My tasks' })).toHaveCount(0); // Staff tasks need Manage relationships
  // the test site has no SMTP mailer and makes no outside requests, so the updates check fails: the checks show one by one, not folded
  await expect(page.getByRole('heading', { name: 'Is everything working?' })).toBeVisible();
  await expect(page.locator('details.cic-health')).toHaveCount(0);
  const email = page.locator('.cic-home-table tr', { hasText: 'Email' });
  await expect(email.locator('.cic-is-bad')).toContainText('No SMTP plugin found');
  await expect(email.locator('a')).toHaveAttribute('href', /page=cic-settings&tab=email/);
  // the menu shows where things are now, and the site's pages are on Site Content
  for (const gone of ['Where things are', 'Edit the site', 'Recently changed']) {
    await expect(page.getByRole('heading', { name: gone }), gone).toHaveCount(0);
  }
  expect(await ourPhpErrors(request)).toEqual([]);
});

test('Is everything working? is one line while every check works, and opens to each', async ({ page, request }) => {
  await request.post(R + 'health-ok', { data: { on: true } });
  try {
    await login(page, 'admin');
    await page.goto(HOME);
    const fold = page.locator('details.cic-health');
    await expect(fold.locator('summary')).toHaveText('✓ Job board feed, advising calendar, email and updates are all working.');
    await expect(fold).not.toHaveAttribute('open', /.*/);
    await expect(fold.locator('table')).toBeHidden();
    await fold.locator('summary').click();
    await expect(fold.locator('tr')).toHaveCount(4);
    await expect(fold.locator('.cic-is-bad')).toHaveCount(0);
    await expect(fold.locator('tr', { hasText: 'Updates' })).toContainText('latest release 9.9.9');
  } finally {
    await request.post(R + 'health-ok', { data: { on: false } });
  }
});

test('Coming up lists the next Published Events with how many people each has, each opening its own screen', async ({ page, browser, baseURL, request }) => {
  const title = 'Home soon ' + uniq();
  const made = [];
  const event = async (data) => {
    const r = await request.post(R + 'event', { data });
    expect(r.ok(), await r.text()).toBeTruthy();
    const e = await r.json();
    made.push(e.id);
    await request.post(R + 'relp-mark', { data: { id: e.id } }); // so relp-force-delete can take it at the end
    return e;
  };
  try {
    const e = await event({ title, date: day(1), from: '07:00', to: '08:00', loc: 'Room 145', type: 'workshops' });
    await event({ title: title + ' draft', date: day(1), from: '07:30', to: '08:00', type: 'workshops', status: 'draft' });
    // a student signs up, so the Event has one person
    const start = (await (await request.get(R + 'event-signups?id=' + e.id)).json()).start;
    const ctx = await browser.newContext({ baseURL });
    try {
      const u = await ctx.newPage();
      await login(u, 'student');
      const s = await u.request.post('/wp-json/ci/v1/signups', { headers: { 'X-WP-Nonce': await restNonce(u) }, data: { key: e.key, ts: start } });
      expect(s.ok(), await s.text()).toBe(true);
    } finally {
      await ctx.close();
    }
    await login(page, 'admin');
    await page.goto(HOME);
    const row = page.locator('.cic-home-table tbody tr', { hasText: title }).filter({ hasNotText: 'draft' });
    await expect(row).toHaveCount(1);
    await expect(row.locator('td').nth(1)).toContainText('Event');
    await expect(row.locator('td').nth(2)).toHaveText('1');
    await expect(row.locator('td').first()).toContainText('7:00 am');
    await expect(row.locator('a')).toHaveAttribute('href', new RegExp('post\\.php\\?post=' + e.id + '&action=edit'));
    await expect(page.locator('.cic-home-table', { hasText: title + ' draft' })).toHaveCount(0); // a Draft isn't coming up
    await expect(page.locator('.cic-home-more a', { hasText: 'All events' }).first()).toHaveAttribute('href', /page=cic-events$/);
  } finally {
    for (const id of made) { // left behind, they would crowd the Events lists that 07-accessibility and 15-convert check
      const gone = await request.post(R + 'relp-force-delete', { data: { id } });
      expect((await gone.json()).ok, 'Event ' + id + ' deleted').toBe(true);
    }
  }
});

test('My tasks: with Manage relationships, your open Staff tasks overdue or due this week', async ({ page, request }) => {
  await login(page, 'admin');
  await givePermission(page);
  const make = async (data) => {
    const r = await request.post(R + 'task-make', { data });
    expect(r.ok(), await r.text()).toBeTruthy();
  };
  await make({ title: 'E2E Task Home overdue', due: day(-2) });
  await make({ title: 'E2E Task Home today', due: day(0) });
  await make({ title: 'E2E Task Home next month', due: day(30) });
  await make({ title: 'E2E Task Home no date' });
  await page.goto(HOME);
  await expect(page.getByRole('heading', { name: 'My tasks' })).toBeVisible();
  const tasks = page.locator('section[aria-labelledby="cic-home-tasks"]');
  await expect(tasks.locator('tr', { hasText: 'E2E Task Home overdue' }).locator('.cic-pill.is-bad')).toContainText('Overdue since');
  await expect(tasks.locator('tr', { hasText: 'E2E Task Home today' }).locator('.cic-pill.is-warn')).toHaveText('Due today');
  await expect(tasks).not.toContainText('E2E Task Home next month');
  await expect(tasks).not.toContainText('E2E Task Home no date');
  await expect(tasks.locator('.cic-home-more a')).toHaveAttribute('href', /page=cic-orgs&tab=tasks/);
  // the overdue one comes first
  await expect(tasks.locator('tbody tr').first()).toContainText('E2E Task Home overdue');
  expect(await ourPhpErrors(request)).toEqual([]);
});

test('Home with Coming up, My tasks and every check working meets WCAG 2 AA in light and dark mode', async ({ page, request }) => {
  // 07-admin-look checks Home as the test site has it (nothing coming up, no tasks, two checks failing); this is the rest
  await login(page, 'admin');
  await givePermission(page);
  const ev = await (await request.post(R + 'event', { data: { title: 'Home look ' + uniq(), date: day(2), from: '09:00', to: '10:00', type: 'workshops' } })).json();
  await request.post(R + 'relp-mark', { data: { id: ev.id } });
  await request.post(R + 'task-make', { data: { title: 'E2E Task Home look overdue', due: day(-1) } });
  await request.post(R + 'task-make', { data: { title: 'E2E Task Home look soon', due: day(3) } });
  await request.post(R + 'health-ok', { data: { on: true } });
  try {
    const problems = [];
    for (const mode of ['light', 'dark']) {
      await page.emulateMedia({ colorScheme: mode });
      await page.goto(HOME);
      await expect(page.locator('.cic-pill.is-bad').first()).toBeVisible();
      await expect(page.locator('.cic-pill.is-info').first()).toBeVisible();
      await page.locator('details.cic-health summary').click(); // the open table too
      await page.addScriptTag({ content: AXE });
      const v = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations
        .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ')).join('; ')));
      for (const x of v) problems.push(mode + ' ' + x);
    }
    expect(problems, problems.join('\n')).toEqual([]);
  } finally {
    await request.post(R + 'health-ok', { data: { on: false } });
    expect((await (await request.post(R + 'relp-force-delete', { data: { id: ev.id } })).json()).ok).toBe(true);
  }
});

test('Site Content holds Edit the site and Recently changed; an editor’s Home points there', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-content');
  await expect(page.getByRole('heading', { name: 'Edit the site' })).toBeVisible();
  await expect(page.locator('.cic-edit-links a', { hasText: 'Fairs & Events' })).toHaveAttribute('href', /post\.php\?post=\d+&action=edit/);
  await expect(page.locator('.cic-edit-links a', { hasText: 'Emails' })).toHaveAttribute('href', /page=cic-settings&tab=email/);
  await expect(page.getByRole('heading', { name: 'Recently changed' })).toBeVisible();
  await expect(page.locator('table.cic-recent tr').first()).toContainText('ago');
  await login(page, 'editor');
  await page.goto(HOME);
  await expect(page.locator('#wpbody-content .description a', { hasText: 'Site Content' })).toHaveAttribute('href', /page=cic-content/);
  await expect(page.locator('.cic-card')).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'Is everything working?' })).toHaveCount(0);
  expect(await ourPhpErrors(request)).toEqual([]);
});
