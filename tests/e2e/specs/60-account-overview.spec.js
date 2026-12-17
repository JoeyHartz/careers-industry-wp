// The account page's Overview for an Administrator (account dashboard phase 1): WordPress Home's Needs attention, Coming
// up and My tasks, drawn from the same data (GET ci/v1/me/admin), so the two pages show the same tiles, rows and links.
// Serial: the tests share the admin's Manage relationships, which task-reset takes away at the start and the end.
const fs = require('fs');
const { test, expect } = require('@playwright/test');
const { login, restNonce, day, uniq, ourPhpErrors } = require('../helpers');

const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const HOME = '/wp-admin/admin.php?page=cic-collections';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';

test.afterAll(async ({ request }) => {
  await request.post(R + 'task-reset'); // the tasks this spec made, and the admin's Manage relationships
});

/** Tick Manage relationships for the signed-in admin on Settings › Administration (as 51-home does). */
async function givePermission(page) {
  await page.goto(PERMS);
  await page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]').check();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
}

/** Open the account page and wait for the dashboard's data and the Overview drawn from it. */
async function openOverview(page) {
  const data = page.waitForResponse((x) => decodeURIComponent(x.url()).includes('ci/v1/me/admin'));
  await page.goto('/account/');
  expect((await data).ok()).toBe(true);
  await expect(page.locator('#ac-attn')).toBeVisible();
}

/**
 * Put employer5 waiting for approval (on) or approve it again (off), as 59-profile-photos does: one item in To review, so
 * its tile has something waiting.
 */
async function pending(request, on) {
  const r = await request.post(R + 'pending-account?login=employer5&on=' + (on ? 1 : 0));
  expect(r.ok(), await r.text()).toBeTruthy();
  expect((await r.json()).status).toBe(on ? 'pending' : 'approved');
}

/** Text of each element, trimmed. */
const texts = async (loc) => (await loc.allInnerTexts()).map((t) => t.trim());

test('Needs attention: the same tiles as Home, in the same order with the same numbers, each opening its tab or list', async ({ page, request }) => {
  await request.post(R + 'task-reset'); // without Manage relationships
  await pending(request, true);
  try {
    await login(page, 'admin');
    await page.goto(HOME);
    const homeCards = page.locator('.cic-card');
    await expect(homeCards.first()).toBeVisible();
    const labels = await texts(homeCards.locator('b'));
    const numbers = await texts(homeCards.locator('.n'));
    expect(labels.slice(0, 3)).toEqual(['To review', 'Advising Requests', 'New Inquiries']);
    expect(Number(numbers[0]), 'To review on Home').toBeGreaterThan(0); // employer5 is waiting

    await openOverview(page);
    const attn = page.getByRole('region', { name: 'Needs attention' });
    await expect(attn).toHaveAttribute('id', 'ac-attn');
    await expect(attn.getByRole('heading', { name: 'Needs attention' })).toHaveCount(1);
    const tiles = attn.locator('.ac-stat');
    expect(await texts(tiles.locator('b'))).toEqual(labels);
    expect(await texts(tiles.locator('.v'))).toEqual(numbers);
    const tile = (label) => tiles.filter({ has: page.locator('b', { hasText: new RegExp('^' + label + '$') }) });
    await expect(tile('To review')).toHaveAttribute('href', /#review$/);
    await expect(tile('Advising Requests')).toHaveAttribute('href', /#advising$/);
    await expect(tile('New Inquiries')).toHaveAttribute('href', /#advising$/);
    await expect(tile('To review')).toHaveClass(/\bis-due\b/); // something waiting: the orange edge
    await expect(tile('To review').locator('.v')).toHaveText(numbers[0]);
    for (let i = 0; i < labels.length; i++) {
      const t = tiles.nth(i);
      if (Number(numbers[i]) > 0) await expect(t, labels[i]).toHaveClass(/\bis-due\b/);
      else await expect(t, labels[i]).not.toHaveClass(/\bis-due\b/);
    }
    // My tasks needs Manage relationships: not drawn, and the route sends none
    await expect(page.getByRole('heading', { name: 'My tasks' })).toHaveCount(0);
    const nonce = await restNonce(page);
    const sent = await page.evaluate(async (n) => {
      const r = await fetch('/wp-json/ci/v1/me/admin', { headers: { 'X-WP-Nonce': n }, credentials: 'same-origin' });
      return { status: r.status, body: await r.json() };
    }, nonce);
    expect(sent.status).toBe(200);
    expect(sent.body.tasks).toBeNull();
    // the old four totals and This week are gone
    await expect(page.getByRole('heading', { name: 'This week' })).toHaveCount(0);
    await expect(page.locator('.ac-stat', { hasText: 'Event sign-ups' })).toHaveCount(0);
    expect(await ourPhpErrors(request)).toEqual([]);
  } finally {
    await pending(request, false);
  }
});

test('Coming up: the same rows as Home, each opening its own screen, with Home’s day and time', async ({ page, request }) => {
  const title = 'Account soon ' + uniq() + ' & <i>co</i>';
  let id = 0;
  try {
    const r = await request.post(R + 'event', { data: { title, date: day(1), from: '07:00', to: '08:00', loc: 'Room 145', type: 'workshops' } });
    expect(r.ok(), await r.text()).toBeTruthy();
    id = (await r.json()).id;
    await request.post(R + 'relp-mark', { data: { id } }); // so relp-force-delete can take it at the end
    await login(page, 'admin');
    await page.goto(HOME);
    const home = await texts(page.locator('section[aria-labelledby="cic-home-soon"] .cic-home-table tbody tr td:nth-child(2) a b'));
    expect(home).toContain(title);

    await openOverview(page);
    const coming = page.locator('#ac-coming');
    await expect(coming.getByRole('heading', { name: 'Coming up' })).toBeVisible();
    expect(await texts(coming.locator('.ac-item h3 a'))).toEqual(home);
    const row = coming.locator('.ac-item').filter({ has: page.getByRole('link', { name: title, exact: true }) });
    await expect(row).toHaveCount(1);
    await expect(row.locator('h3 a')).toHaveText(title); // the name's markup shows as text
    await expect(row.locator('h3 i')).toHaveCount(0);
    await expect(row.locator('h3 a')).toHaveAttribute('href', new RegExp('post\\.php\\?post=' + id + '&action=edit$'));
    await expect(row.locator('.meta b')).toContainText('7:00 am');
    await expect(row.locator('.meta')).toContainText('Event');
    await expect(row.locator('p.muted')).toHaveText('0 people'); // it takes sign-ups, and has none yet
    await expect(coming.getByRole('link', { name: 'All events' })).toHaveAttribute('href', /page=cic-events$/);
    expect(await ourPhpErrors(request)).toEqual([]);
  } finally {
    if (id) { // left behind, it would crowd the Events lists that 07-accessibility and 15-convert check
      const gone = await request.post(R + 'relp-force-delete', { data: { id } });
      expect((await gone.json()).ok, 'Event ' + id + ' deleted').toBe(true);
    }
  }
});

test('My tasks: with Manage relationships, the same six tasks as Home, each opening its row in Partners › Tasks; WCAG 2.2 AA', async ({ page, request }) => {
  await request.post(R + 'task-reset');
  await login(page, 'admin');
  await givePermission(page);
  const make = async (t, due) => {
    const r = await request.post(R + 'task-make', { data: { title: 'E2E Task Account ' + t, due } });
    expect(r.ok(), await r.text()).toBeTruthy();
    return (await r.json()).id;
  };
  const ids = {};
  ids.overdue = await make('overdue', day(-2));
  ids.today = await make('today', day(0));
  for (const [n, d] of [[1, 1], [2, 2], [3, 3], [5, 5], [6, 5]]) ids['soon ' + n] = await make('soon ' + n, day(d));
  ids['soon 4'] = await make('soon 4 Q&A "prep" <b>bold</b>', day(4)); // shown as typed: decoded by the route, escaped once by account.js
  ids.later = await make('next month', day(30));

  await page.goto(HOME);
  const homeTasks = page.locator('section[aria-labelledby="cic-home-tasks"]');
  const home = await texts(homeTasks.locator('tbody tr td:first-child b'));
  expect(home).toHaveLength(6);
  expect(home[0]).toBe('E2E Task Account overdue');
  await expect(homeTasks.locator('.cic-home-more a')).toHaveText('All my tasks (8 due)');

  await openOverview(page);
  const tasks = page.locator('#ac-tasks');
  await expect(tasks.getByRole('heading', { name: 'My tasks' })).toBeVisible();
  const rows = tasks.locator('.ac-item');
  await expect(rows).toHaveCount(6);
  expect(await texts(rows.locator('h3 a'))).toEqual(home);
  const odd = rows.nth(5).locator('h3 a');
  await expect(odd).toContainText('E2E Task Account soon 4 Q&A "prep"');
  await expect(odd).not.toContainText('&amp;');
  await expect(odd).not.toContainText('&#038;');
  await expect(odd.locator('b')).toHaveCount(0); // markup in a title is text, never drawn
  const row = (t) => rows.filter({ has: page.getByRole('link', { name: 'E2E Task Account ' + t, exact: true }) });
  await expect(row('overdue').locator('.ac-pill')).toHaveClass(/\bpending\b/);
  await expect(row('overdue').locator('.ac-pill')).toHaveText(/^Overdue since/i);
  await expect(row('today').locator('.ac-pill')).toHaveClass(/\bconfirmed\b/);
  await expect(row('today').locator('.ac-pill')).toHaveText(/^Due today$/i);
  await expect(row('soon 1').locator('.ac-pill')).toHaveClass(/\bclosed\b/);
  await expect(tasks).not.toContainText('E2E Task Account next month');
  for (const t of ['overdue', 'today', 'soon 1', 'soon 2', 'soon 3']) {
    await expect(row(t).locator('h3 a'), t).toHaveAttribute('href', new RegExp('page=cic-orgs&tab=tasks#task-' + ids[t] + '$'));
  }
  await expect(odd).toHaveAttribute('href', new RegExp('page=cic-orgs&tab=tasks#task-' + ids['soon 4'] + '$'));
  await expect(tasks.getByRole('link', { name: 'All my tasks (8 due)' })).toHaveAttribute('href', /page=cic-orgs&tab=tasks/);

  // the overdue task's link opens Partners › Tasks with its row
  await Promise.all([page.waitForNavigation(), row('overdue').locator('h3 a').click()]);
  await expect(page).toHaveURL(new RegExp('page=cic-orgs&tab=tasks#task-' + ids.overdue + '$'));
  await expect(page.locator('#task-' + ids.overdue)).toBeAttached(); // the hash opens the task's form on its row
  await expect(page.locator('#task-' + ids.overdue + ' input[name="title"]')).toHaveValue('E2E Task Account overdue');

  // the Overview with every list filled and a tile with something waiting, in light and dark mode
  await pending(request, true);
  const problems = [];
  try {
    for (const mode of ['light', 'dark']) {
      await page.emulateMedia({ colorScheme: mode });
      await openOverview(page);
      await expect(page.locator('#ac-tasks .ac-item').first()).toBeVisible();
      await expect(page.locator('#ac-attn .ac-stat.is-due').first()).toBeVisible();
      await page.evaluate(() => Promise.all(document.getAnimations().map((a) => a.finished))); // the sections fade in
      await page.addScriptTag({ content: AXE });
      const v = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] })).violations
        .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ')).join('; ')));
      for (const x of v) problems.push(mode + ' ' + x);
    }
  } finally {
    await pending(request, false);
  }
  expect(problems, problems.join('\n')).toEqual([]);
  expect(await ourPhpErrors(request)).toEqual([]);
});
