// Jobs › Application tracking (IA phase 5a): what students are applying to, from their application trackers (user meta
// cic_apps). The helper route sj-seed makes accounts with tracker entries (named "E2E SJ …", deleted by sj-reset);
// jobs-import closes a job by importing the feed without it.
const fs = require('fs');
const path = require('path');
const { test, expect } = require('@playwright/test');
const { login, openTab } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const TRACK = '/wp-admin/admin.php?page=cic-jobs&tab=tracking';
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const FIXTURE = JSON.parse(fs.readFileSync(path.join(__dirname, '../fixtures/postings.json'), 'utf8'));
const [FIRST, SECOND] = FIXTURE;
// the saved key, as the job board and cic_sj_key() build it
const key = (p) => [p.link, p.title, p.company, p.location].join('|');
const NOTE = 'E2E private tracker note';
const STUDIO = 'E2E SJ Track Studio';
const ANA = 'E2E SJ Ana Track';
const BEN = 'E2E SJ Ben Track';
const CAL = 'E2E SJ Cal Track';
const entry = (p, stage, date) => ({ id: 'a' + Math.random().toString(36).slice(2, 8), key: key(p), title: p.title, company: p.company, link: p.link, stage, date, notes: NOTE });
const typed = (title, company, stage, date) => ({ id: 'a' + Math.random().toString(36).slice(2, 8), key: '', title, company, link: '', stage, date, notes: NOTE });

const rows = (page) => page.locator('.cic-track-table tbody tr');
const row = (page, title) => rows(page).filter({ has: page.locator('td:first-child', { hasText: title }) });
const sum = async (page) => (await page.locator('.cic-track-sum li').allInnerTexts()).map((t) => t.replace(/\s+/g, ' ').trim());
const go = async (page, q = '') => {
  await page.goto(TRACK + q);
  await expect(page.locator('.nav-tab-active')).toHaveText('Application tracking');
};

test.beforeAll(async ({ request }) => {
  expect((await request.post(R + 'sj-reset')).ok()).toBeTruthy();
  const seed = await request.post(R + 'sj-seed', {
    data: {
      students: [
        { name: ANA, major: 'id', year: 2027, apps: [entry(FIRST, 'interview', '2026-12-01'), typed('UX Intern', STUDIO, 'applied', '2026-12-02')] },
        { name: BEN, major: 'gd', year: 2026, apps: [entry(FIRST, 'applied', '2026-12-03'), typed('ux  INTERN', ' e2e sj track studio ', 'offer', '2026-12-04'), entry(SECOND, 'closed', '2026-11-20')] },
      ],
      others: [{ kind: 'alumni', name: CAL, program: 'gd', year: 2024, apps: [entry(SECOND, 'saved', '2026-12-05')] }],
    },
  });
  expect(seed.ok(), await seed.text()).toBeTruthy();
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'sj-reset');
});

test('the Jobs menu lists Application tracking before Trends and Settings, for every Administrator', async ({ page }) => {
  await login(page, 'admin'); // an Administrator without Manage relationships
  await page.goto('/wp-admin/admin.php?page=cic-jobs');
  await expect(page.locator('#toplevel_page_cic-jobs .wp-submenu a')).toHaveText(['Active', 'Closed', 'Application tracking', 'Trends', 'Settings']);
  await openTab(page, 'Application tracking');
  await expect(page.locator('#toplevel_page_cic-jobs .wp-submenu li.current a')).toHaveText('Application tracking');
  await expect(page.locator('#wpbody-content h1')).toHaveText('Jobs');
});

test('By job: each job with its board state and stages, typed roles grouped, the students behind a disclosure, never the notes', async ({ page }) => {
  await login(page, 'admin');
  await go(page);
  await expect(page.locator('.cic-track-table thead th')).toHaveText(['Job', 'Company', 'Board', 'Saved', 'Applied', 'Interviewing', 'Offer', 'Closed', 'Students']);
  expect(await sum(page)).toEqual(['3 students tracking', '1 Saved', '2 Applied', '1 Interviewing', '1 Offer', '1 Closed']);

  // the board's job, tracked by two students, the most first
  const first = row(page, FIRST.title);
  await expect(first).toHaveCount(1);
  await expect(rows(page).first()).toContainText(FIRST.title);
  await expect(first.locator('td').nth(2)).toHaveText('Active');
  expect(await first.locator('td').evaluateAll((tds) => tds.slice(3, 8).map((td) => (td.querySelector('[aria-hidden]') ? td.querySelector('[aria-hidden]').textContent + '/' + td.querySelector('.screen-reader-text').textContent : td.innerText.trim())))).toEqual(['–/0', '1', '1', '–/0', '–/0']); // an empty stage shows – and reads 0
  await expect(first.locator('td:first-child a')).toHaveAttribute('href', FIRST.link);
  const who = first.locator('details.cic-track-who');
  await expect(who.locator('summary')).toContainText('2 students');
  await expect(who.locator('li').first()).toBeHidden();
  await who.locator('summary').click();
  await expect(who.locator('li')).toHaveText([
    `${ANA} · Industrial Design · Class of 2027 · Interviewing · Dec 1, 2026`,
    `${BEN} · Graphic Design · Class of 2026 · Applied · Dec 3, 2026`,
  ]);
  await expect(who.getByRole('link', { name: ANA })).toHaveAttribute('href', /user-edit\.php\?user_id=\d+/);

  // the roles typed in by hand, grouped in any letter case and spacing, with no link and no board
  const studio = row(page, 'UX Intern');
  await expect(studio).toHaveCount(1);
  await expect(studio.locator('td').nth(2)).toHaveText('Added by students');
  await expect(studio.locator('td:first-child a')).toHaveCount(0);
  await expect(studio.locator('summary')).toContainText('2 students');

  // the alum is listed, marked Alum
  const second = row(page, SECOND.title);
  await second.locator('summary').click();
  await expect(second.locator('li', { hasText: CAL })).toHaveText(`${CAL} Alum · Graphic Design · Class of 2024 · Saved · Dec 5, 2026`);

  // students' notes are never on the screen
  await expect(page.locator('body')).not.toContainText(NOTE);
});

test('a tracked job that leaves the feed shows as Closed; back in the feed it is Active again', async ({ page, request }) => {
  const r = await request.post(R + 'jobs-import', { data: { postings: FIXTURE.slice(1) } });
  expect(r.ok(), await r.text()).toBeTruthy();
  try {
    await login(page, 'admin');
    await go(page);
    await expect(row(page, FIRST.title).locator('td').nth(2)).toHaveText('Closed');
  } finally {
    expect((await request.post(R + 'jobs-import', { data: { postings: FIXTURE } })).ok()).toBeTruthy();
  }
  await go(page);
  await expect(row(page, FIRST.title).locator('td').nth(2)).toHaveText('Active');
});

test('the search, program and stage filters narrow the jobs and the summary', async ({ page }) => {
  await login(page, 'admin');
  await go(page);
  await page.getByLabel('Role or company').fill('TRACK STUDIO');
  await Promise.all([page.waitForNavigation(), page.locator('.cic-list-search button').click()]);
  await expect(rows(page)).toHaveCount(1);
  expect(await sum(page)).toEqual(['2 students tracking', '0 Saved', '1 Applied', '0 Interviewing', '1 Offer', '0 Closed']);

  await go(page);
  await page.getByLabel('Stage').selectOption('offer');
  await Promise.all([page.waitForNavigation(), page.locator('.cic-jobs-program button').click()]);
  await expect(rows(page)).toHaveCount(1);
  await expect(row(page, 'UX Intern').locator('summary')).toContainText('1 student');

  await go(page, '&program=' + encodeURIComponent('Industrial Design'));
  await expect(page.getByLabel('Program')).toHaveValue('Industrial Design');
  expect(await sum(page)).toEqual(['1 student tracking', '0 Saved', '1 Applied', '1 Interviewing', '0 Offer', '0 Closed']);

  await go(page, '&s=no+such+role+anywhere');
  await expect(page.locator('.cic-jobs-none')).toHaveText('No applications match.');
});

test('By student: each student with their applications and the furthest stage, keeping the filters', async ({ page }) => {
  await login(page, 'admin');
  await go(page, '&s=E2E+SJ+Track+Studio');
  await page.locator('.cic-track-views').getByRole('link', { name: 'By student' }).click();
  await expect(page).toHaveURL(/view=student/);
  await expect(page).toHaveURL(/s=E2E/);
  await expect(page.locator('.cic-track-views a[aria-current="page"]')).toHaveText('By student');
  await expect(page.locator('.cic-track-table tbody td:first-child')).toHaveText([ANA, BEN]);

  await go(page, '&view=student');
  await expect(page.locator('.cic-track-table thead th')).toHaveText(['Student', 'Program', 'Graduation year', 'Applications', 'Furthest stage']);
  const texts = await rows(page).evaluateAll((trs) => trs.map((tr) => [...tr.cells].map((td) => td.innerText.trim())));
  expect(texts).toEqual([
    [ANA, 'Industrial Design', '2027', '2', 'Interviewing'],
    [BEN, 'Graphic Design', '2026', '3', 'Offer'],
    [`${CAL} Alum`, 'Graphic Design', '2024', '1', 'Saved'],
  ]);
});

test('Application tracking is for Administrators only', async ({ page }) => {
  await login(page, 'editor');
  const r = await page.goto(TRACK);
  expect(r.status()).toBe(403);
  await expect(page.locator('.cic-track-table')).toHaveCount(0);
  await expect(page.locator('body')).not.toContainText(ANA);
});

for (const mode of ['light', 'dark']) {
  test(`Application tracking meets WCAG 2 AA, with its lists open (${mode} mode)`, async ({ page }) => {
    await login(page, 'admin');
    await page.emulateMedia({ colorScheme: mode });
    for (const q of ['', '&view=student']) {
      await go(page, q);
      await page.evaluate(() => document.querySelectorAll('details').forEach((d) => { d.open = true; }));
      await page.addScriptTag({ content: AXE });
      const v = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations
        .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ')).join('; ')));
      expect(v, q + ' ' + v.join('\n')).toEqual([]);
    }
  });
}
