// Jobs stored in WordPress (IA phase 4): each posting in the job feed is a stored job, the board reads them, and
// Jobs › Active and Jobs › Closed list them. The helper route sj-reset puts the feed back as setup.sh left it (the
// fixture, imported); jobs-import imports a feed without clearing what's stored; jobs-list reads the stored jobs.
const fs = require('fs');
const path = require('path');
const { test, expect } = require('@playwright/test');
const { login, openTab } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const JOBS = '/wp-admin/admin.php?page=cic-jobs';
const FIXTURE = JSON.parse(fs.readFileSync(path.join(__dirname, '../fixtures/postings.json'), 'utf8'));
const [FIRST] = FIXTURE;

/** The board's jobs from the feed (partner jobs other specs approved left out). */
const board = async (request) => (await (await request.get('/wp-json/ci/v1/jobs')).json()).filter((j) => j.source !== 'partner');
const list = async (request) => (await request.get(R + 'jobs-list')).json();
// each job's title, without the link's "(opens in a new tab)" for screen readers
const titles = async (page) => (await page.locator('.cic-jobs-table tbody td:first-child b').allInnerTexts()).map((t) => t.replace(/\s*\(opens in a new tab\)$/, '').trim());
const today = () => new Date().toLocaleDateString('en-CA', { timeZone: 'America/Chicago' });
const imported = async (request, postings) => {
  const r = await request.post(R + 'jobs-import', { data: { postings } });
  expect(r.ok(), await r.text()).toBeTruthy();
  return (await r.json()).note;
};

test.beforeAll(async ({ request }) => {
  expect((await request.post(R + 'sj-reset')).ok()).toBeTruthy();
});
// leave the feed as a new site has it
test.afterAll(async ({ request }) => {
  await request.post(R + 'sj-reset');
});

test('the board shows the feed’s postings, stored as Active jobs, in the feed’s order and shape', async ({ request }) => {
  expect(await board(request)).toEqual(FIXTURE);
  const stored = await list(request);
  expect(stored.map((j) => j.title)).toEqual(FIXTURE.map((p) => p.title));
  expect(stored.every((j) => j.state === 'active' && !j.hidden && !j.closed)).toBe(true);
  // the same feed again changes nothing
  expect(await imported(request, FIXTURE)).toMatchObject({ added: 0, updated: 0, closed: 0, reopened: 0, active: FIXTURE.length });
  // a posting's text is stored as the feed gave it, backslashes, quotes and & included, so reading it again changes nothing
  const odd = [FIXTURE[0], FIXTURE[1], { ...FIXTURE[2], note: 'C:\\jobs\\ "Design" & <Build>' }, ...FIXTURE.slice(3)];
  expect(await imported(request, odd)).toMatchObject({ updated: 1 });
  expect(await imported(request, odd)).toMatchObject({ updated: 0 });
  expect(await board(request)).toEqual(odd);
  expect(await imported(request, FIXTURE)).toMatchObject({ updated: 1 });
});

test('a posting gone from the feed closes and leaves the board; back in the feed it is Active again', async ({ page, request }) => {
  expect(await imported(request, FIXTURE.slice(1))).toMatchObject({ added: 0, closed: 1, active: FIXTURE.length - 1 });
  expect(await board(request)).toEqual(FIXTURE.slice(1));
  const gone = (await list(request)).find((j) => j.title === FIRST.title);
  expect(gone.state).toBe('closed');

  await login(page, 'admin');
  await page.goto(JOBS + '&tab=closed');
  await expect(page.locator('.nav-tab-active')).toHaveText('Closed');
  await expect(page.locator('#toplevel_page_cic-jobs .wp-submenu li.current a')).toHaveText('Closed');
  expect(await titles(page)).toEqual([FIRST.title]);
  const row = page.locator('.cic-jobs-table tbody tr').first();
  await expect(row.locator('td').nth(7)).toHaveText(today()); // the Closed column
  await expect(page.locator('.cic-jobs-table thead th')).toHaveText(['Job', 'Company', 'Program', 'Type', 'Location', 'Found', 'Apply by', 'Closed', 'Saved by']);
  await openTab(page, 'Active');
  expect(await titles(page)).not.toContain(FIRST.title);

  // an empty feed closes nothing
  expect(await imported(request, [])).toBeNull();
  expect((await list(request)).filter((j) => j.state === 'active')).toHaveLength(FIXTURE.length - 1);

  // a changed posting is updated where it is; the one that came back is Active, with no closing date
  const changed = { ...FIXTURE[1], pay: '$30/hr' };
  expect(await imported(request, [FIXTURE[0], changed, ...FIXTURE.slice(2)])).toMatchObject({ added: 0, updated: 1, closed: 0, reopened: 1, active: FIXTURE.length });
  expect(await board(request)).toEqual([FIXTURE[0], changed, ...FIXTURE.slice(2)]);
  const back = (await list(request)).find((j) => j.title === FIRST.title);
  expect(back).toMatchObject({ state: 'active', closed: 0 });
  await page.goto(JOBS + '&tab=closed');
  await expect(page.locator('.cic-jobs-none')).toHaveText('No closed jobs yet. A job moves here when it leaves the feed.');
  expect(await imported(request, FIXTURE)).toMatchObject({ updated: 1 });
});

test('Jobs › Active lists every job on the board, with a search and a program filter', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(JOBS);
  await expect(page.locator('#wpbody-content h1')).toHaveText('Jobs');
  await expect(page.locator('.nav-tab-active')).toHaveText('Active');
  await expect(page.locator('.cic-jobs-table thead th')).toHaveText(['Job', 'Company', 'Program', 'Type', 'Location', 'Found', 'Apply by', 'Saved by', 'Board']);
  const all = await titles(page);
  for (const p of FIXTURE) expect(all).toContain(p.title);
  // the title links to the posting, in a new tab
  const link = page.locator('.cic-jobs-table tbody td:first-child a').filter({ hasText: FIRST.title }).first();
  await expect(link).toHaveAttribute('href', FIRST.link);
  await expect(link).toHaveAttribute('target', '_blank');

  // every job on the board, partner jobs first, as the screen lists them
  const shown = (await (await page.request.get('/wp-json/ci/v1/jobs')).json());
  const word = FIRST.company.toLowerCase();
  await page.getByLabel('Title, company or location').fill(FIRST.company.toUpperCase());
  await Promise.all([page.waitForNavigation(), page.locator('.cic-list-search button').click()]);
  expect(await titles(page)).toEqual(shown.filter((p) => [p.title, p.company, p.location].join(' ').toLowerCase().includes(word)).map((p) => p.title));

  await page.goto(JOBS);
  await page.getByLabel('Program').selectOption('UI/UX & Digital Product');
  await Promise.all([page.waitForNavigation(), page.locator('.cic-jobs-program button').click()]);
  const ux = shown.filter((p) => p.program === 'UI/UX & Digital Product').map((p) => p.title);
  expect(await titles(page)).toEqual(ux);
  await expect(page.locator('.cic-pager')).toHaveText(`${ux.length} items`);

  await page.goto(JOBS + '&s=no+such+job+anywhere');
  await expect(page.locator('.cic-jobs-none')).toHaveText('No jobs match.');
});

test('Hide from the board keeps a job Active but off the board, until Show on the board', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto(JOBS + '&s=' + encodeURIComponent(FIRST.title));
  await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: `Hide ${FIRST.title} from the board`, exact: true }).click()]);
  await expect(page.locator('.notice-success').first()).toContainText(`${FIRST.title} is hidden from the job board.`);
  await expect(page.locator('.cic-jobs-table tbody tr', { hasText: FIRST.title }).filter({ has: page.getByRole('button', { name: `Show ${FIRST.title} on the board` }) }).locator('.cic-pill')).toHaveText('Hidden from the board');
  expect((await board(request)).map((j) => j.title)).not.toContain(FIRST.title);
  expect((await list(request)).find((j) => j.title === FIRST.title)).toMatchObject({ state: 'active', hidden: true });
  // an import keeps it hidden
  await imported(request, FIXTURE);
  expect((await board(request)).map((j) => j.title)).not.toContain(FIRST.title);

  await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: `Show ${FIRST.title} on the board`, exact: true }).click()]);
  await expect(page.locator('.notice-success').first()).toContainText(`${FIRST.title} is on the job board again.`);
  expect(await board(request)).toEqual(FIXTURE);
});

test('Jobs › Settings shows the last import, and Refresh feed now says what it changed', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(JOBS + '&tab=settings');
  await expect(page.locator('#cic-jobs-import')).toContainText(`${FIXTURE.length} active:`);
  await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Refresh feed now' }).click()]);
  await expect(page.locator('.notice-success').first()).toContainText(`Feed refreshed: ${FIXTURE.length} postings loaded. ${FIXTURE.length} active: 0 added, 0 updated, 0 closed, 0 back. Trends read.`);
  await expect(page).toHaveURL(/page=cic-jobs&tab=settings/); // back on Jobs › Settings, not the Dashboard
});

test('the stored jobs are for Administrators only: no screen, form or route for anyone else', async ({ page, request }) => {
  await login(page, 'editor');
  const r = await page.goto(JOBS);
  expect(r.status()).toBe(403);
  await page.goto(JOBS + '&tab=closed');
  await expect(page.locator('.cic-jobs-table')).toHaveCount(0);
  // the records have no public pages or REST route of their own
  expect((await request.get('/wp-json/wp/v2/ci_job')).status()).toBe(404);
  const id = (await list(request))[0].id;
  expect((await request.get('/?p=' + id)).status()).toBe(404);
  // and Hide refuses anyone but an Administrator
  const hide = await page.evaluate(async (jid) => {
    const body = new URLSearchParams({ action: 'cic_job_hide', id: String(jid), hide: '1', _wpnonce: 'x' });
    return (await fetch('/wp-admin/admin-post.php', { method: 'POST', body })).status;
  }, id);
  expect(hide).toBe(403);
  expect((await list(request))[0].hidden).toBe(false);
});
