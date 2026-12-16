// Jobs › Trends (IA phase 5b): Skills, Timing and Pay from the job board feed's report files. The test site's GitHub stub
// answers them from fixtures/trends/, the feed's own files of 2026-12-15, so the figures here are the ones the feed's
// public Trends pages showed that day. trends-read reads them (with the stub's switch: '' answers, 'down' fails,
// 'missing' answers 404 for Timing and Pay); trends-reset forgets every copy and puts the feed setting back.
const fs = require('fs');
const path = require('path');
const { test, expect } = require('@playwright/test');
const { login, openTab } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const TRENDS = '/wp-admin/admin.php?page=cic-jobs&tab=trends';
const SETTINGS = '/wp-admin/admin.php?page=cic-jobs&tab=settings';
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const FIX = (f) => JSON.parse(fs.readFileSync(path.join(__dirname, '../fixtures/trends', f), 'utf8'));
const SKILLS = FIX('skills-dashboard.json');
const PAY = FIX('pay.json');

const tiles = async (page) => (await page.locator('.cic-trends-tiles li b').allInnerTexts()).map((t) => t.trim());
const bar = (page, n) => page.locator('.cic-trends-panel').nth(n).locator('.cic-trends-bars dd').first();
const read = async (request, mode = '') => {
  const r = await request.post(R + 'trends-read', { data: { mode } });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
};
const go = async (page, q = '') => {
  await page.goto(TRENDS + q);
  await expect(page.locator('.nav-tab-active')).toHaveText('Trends');
};

test.beforeAll(async ({ request }) => {
  expect((await request.post(R + 'trends-reset')).ok()).toBeTruthy();
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'trends-reset');
  await read(request); // leave the figures in place, as a site that has read them would have
});

test('the Jobs menu lists Trends after Application tracking, for every Administrator; before a read it says so', async ({ page }) => {
  await login(page, 'admin'); // an Administrator without Manage relationships
  await page.goto('/wp-admin/admin.php?page=cic-jobs');
  await expect(page.locator('#toplevel_page_cic-jobs .wp-submenu a')).toHaveText(['Active', 'Closed', 'Application tracking', 'Trends', 'Settings']);
  await openTab(page, 'Trends');
  await expect(page.locator('#toplevel_page_cic-jobs .wp-submenu li.current a')).toHaveText('Trends');
  await expect(page.locator('.cic-trends-views a')).toHaveText(['Skills', 'Timing', 'Pay']);
  await expect(page.locator('.cic-trends-note')).toHaveText('No figures yet. Trends is read after the next job import.');
  await expect(page.locator('.cic-trends-tiles')).toHaveCount(0);
  await page.goto(SETTINGS);
  await expect(page.locator('#cic-jobs-trends')).toContainText('Not read yet. Trends is read after the next job import.');
});

test('Skills: the feed page\'s figures, with where they came from', async ({ page, request }) => {
  const note = await read(request);
  expect(note.ok).toEqual(['skills', 'timing', 'pay']);
  expect(note.base).toBe('https://raw.githubusercontent.com/JoeyHartz/design-job-board-feed/main/');
  await login(page, 'admin');
  await go(page);
  await expect(page.locator('.cic-trends-views a[aria-current="page"]')).toHaveText('Skills');
  await expect(page.locator('.cic-trends-source')).toContainText('Figures as of Dec 15, 2026, from the Design Job Board’s daily report');
  await expect(page.locator('.cic-trends-source')).toContainText('Read from GitHub');
  await expect(page.locator('.cic-trends-source a')).toHaveAttribute('href', /tab=settings/);
  expect(await tiles(page)).toEqual(['579', '62%', '57%', '74%']);
  await expect(page.locator('.cic-trends-tiles li').nth(1)).toContainText('358 of 579');
  await expect(page.locator('.cic-trends-panel h2')).toHaveText(['Most asked-for skills', 'Kinds of skill', 'Month by month', 'Proposed skills']);
  await expect(page.locator('.cic-trends-panel').first().locator('dt')).toHaveCount(15);
  await expect(page.locator('.cic-trends-panel').first().locator('dt').first()).toHaveText('Photoshop');
  await expect(bar(page, 0)).toHaveText('146 25%');
  await expect(page.locator('.cic-trends-panel').nth(1).locator('dt').first()).toHaveText('Software');
  await expect(bar(page, 1)).toHaveText('309 53%');
  await expect(page.locator('.cic-trends-months thead th')).toHaveText(['Skill', 'Oct 2026 (287)', 'Nov 2026 (221)', 'Dec 2026 (71)']);
  await expect(page.locator('.cic-trends-months tbody tr')).toHaveCount(5);
  await expect(page.locator('.cic-trends-months tbody tr').first()).toContainText('Photoshop');
  // every number, behind a disclosure
  const all = page.locator('details summary', { hasText: 'All the numbers' });
  await expect(all).toHaveText('All the numbers: all programs');
  await all.click();
  await expect(page.locator('.cic-trends-table tbody tr').first().locator('td')).toHaveText(['Photoshop', 'Software', '146 of 579', '25%', '31 of 287', '86 of 221', '29 of 71']);
  await expect(page.locator('.cic-trends-panel').last()).toContainText('None right now.');
});

test('the Program and Industry choice narrows every figure and carries across the views', async ({ page }) => {
  const ux = SKILLS.rows.filter((r) => (r[0] >> 2) & 1).length;
  await login(page, 'admin');
  await go(page);
  await page.locator('.cic-trends-seg a', { hasText: 'UI/UX & Digital Product' }).click();
  await expect(page).toHaveURL(/program=UX/);
  await expect(page.locator('.cic-trends-seg a[aria-current]')).toHaveText('UI/UX & Digital Product');
  expect((await tiles(page))[0]).toBe(String(ux));
  await expect(page.locator('.cic-trends-panel').first().locator('p')).toContainText(`out of ${ux}, UI/UX & Digital Product.`);
  // a kind of skill narrows the skills listed, not the kinds
  await page.selectOption('#cic-trends-kind', 'Software');
  await page.locator('.cic-trends-filters button', { hasText: 'Show' }).click();
  await expect(page).toHaveURL(/kind=Software/);
  await expect(page).toHaveURL(/program=UX/);
  await expect(page.locator('.cic-trends-panel').nth(1).locator('dt')).toHaveCount(5);
  // an industry, then on to Pay: the choice comes along, the kind of skill doesn't
  await page.selectOption('#cic-trends-industry', 'transportation');
  await page.locator('.cic-trends-filters button', { hasText: 'Show' }).click();
  await expect(page).toHaveURL(/industry=transportation/);
  await page.locator('.cic-trends-views a', { hasText: 'Pay' }).click();
  await expect(page).toHaveURL(/view=pay/);
  await expect(page).toHaveURL(/program=UX/);
  await expect(page).toHaveURL(/industry=transportation/);
  await expect(page).not.toHaveURL(/kind=/);
  await expect(page.locator('#cic-trends-kind')).toHaveCount(0);
  await expect(page.locator('#cic-trends-industry')).toHaveValue('transportation');
  const n = PAY.rows.filter((r) => (r[0] >> 2) & 1 && r[1] === PAY.industries.findIndex((x) => x.id === 'transportation')).length;
  await expect(page.locator('.cic-trends-panel').last().locator('p')).toContainText('UI/UX & Digital Product, Transportation');
  const stated = await page.locator('.cic-trends-panel').last().locator('dd').allInnerTexts();
  expect(stated.reduce((a, t) => a + Number(t.match(/of (\d+)/)[1]), 0)).toBe(n);
  // All goes back to every program, keeping the industry
  await page.locator('.cic-trends-seg a', { hasText: 'All' }).click();
  await expect(page).not.toHaveURL(/program=/);
  await expect(page).toHaveURL(/industry=transportation/);
});

test('Timing: the feed page\'s figures', async ({ page }) => {
  await login(page, 'admin');
  await go(page, '&view=timing');
  expect(await tiles(page)).toEqual(['355', '18 days', '295']);
  await expect(page.locator('.cic-trends-tiles li').first()).toContainText('96 dated by the employer, 259 by the day the board found them');
  await expect(page.locator('.cic-trends-panel h2')).toHaveText(['When each hiring cycle’s jobs appear', 'How long jobs stay up', 'What’s open now', 'Employers by month']);
  const cycles = page.locator('.cic-trends-grid').first();
  await expect(cycles.locator('tbody th')).toHaveText(['Winter 2027', 'Spring 2027', 'Summer 2027', 'Fall 2027', 'Full-time', 'Rolling', 'Not stated']);
  await expect(cycles.locator('tbody tr').nth(2).locator('td').last()).toHaveText('124');
  const up = page.locator('.cic-trends-panel').nth(1);
  await expect(up.locator('dd').first()).toHaveText('17 18%');
  await expect(up.locator('dt', { hasText: 'Co-op' }).locator('xpath=following-sibling::dd[1]')).toHaveText('too few to say 4 closed jobs');
  await expect(up.locator('dt', { hasText: 'Entry-level' }).locator('xpath=following-sibling::dd[1]')).toHaveText('16.5 days 38 closed jobs');
  const open = page.locator('.cic-trends-panel').nth(2);
  await expect(open.locator('dt').first()).toHaveText('Design studios and agencies');
  await expect(open.locator('dd').first()).toHaveText('47 38 internship, 1 co-op, 8 entry-level');
  const emps = page.locator('.cic-trends-grid').nth(1);
  await expect(emps.locator('tbody tr')).toHaveCount(31);
  await expect(emps.locator('tbody tr').first().locator('th')).toHaveText('SharkNinja');
});

test('Pay: the feed page\'s figures', async ({ page }) => {
  await login(page, 'admin');
  await go(page, '&view=pay');
  expect(await tiles(page)).toEqual(['$25.13/hr', '$70,000', '58%']);
  await expect(page.locator('.cic-trends-tiles li').nth(2)).toContainText('337 of 579 jobs; 246 give a figure that can be compared');
  await expect(page.locator('.cic-trends-panel h2')).toHaveText(['Internships and co-ops: pay per hour', 'Entry-level jobs: pay per year', 'How often pay is stated']);
  const hourly = page.locator('.cic-trends-panel').first();
  await expect(hourly.locator('dt').first()).toHaveText('Under $18');
  await expect(hourly.locator('dd').first()).toHaveText('4 2%');
  await expect(hourly.locator('dt', { hasText: 'Software and digital' }).locator('xpath=following-sibling::dd[1]')).toHaveText('$35.50/hr 32 jobs');
  const yearly = page.locator('.cic-trends-panel').nth(1);
  await expect(yearly.locator('dt', { hasText: 'Graphic Design' }).locator('xpath=following-sibling::dd[1]')).toHaveText('$63,000 28 jobs');
  await expect(page.locator('.cic-trends-panel').last().locator('dd')).toHaveText(['238 of 380 · 63%', '14 of 33 · 42%', '85 of 166 · 51%']);
});

test('a failed read keeps the last good figures and says so, here and in Jobs › Settings', async ({ page, request }) => {
  const note = await read(request, 'down');
  expect(Object.keys(note.failed)).toEqual(['skills', 'timing', 'pay']);
  await login(page, 'admin');
  await go(page);
  await expect(page.locator('.cic-trends-note')).toContainText('Trends couldn’t be read from GitHub');
  await expect(page.locator('.cic-trends-note')).toContainText('These are the figures read');
  expect(await tiles(page)).toEqual(['579', '62%', '57%', '74%']);
  await page.goto(SETTINGS);
  await expect(page.locator('#cic-jobs-trends .cic-is-bad')).toContainText('Couldn’t read Skills, Timing, Pay');
  await expect(page.locator('#cic-jobs-trends')).toContainText('Skills, Timing, Pay, figures as of Dec 15, 2026');
});

test('until the feed publishes Timing and Pay, those views say so and Skills works', async ({ page, request }) => {
  await request.post(R + 'trends-reset');
  const note = await read(request, 'missing');
  expect(note.ok).toEqual(['skills']);
  expect(note.missing).toEqual(['timing', 'pay']);
  await login(page, 'admin');
  await go(page);
  expect(await tiles(page)).toEqual(['579', '62%', '57%', '74%']);
  for (const v of ['timing', 'pay']) {
    await go(page, '&view=' + v);
    await expect(page.locator('.cic-trends-note')).toHaveText('Timing and Pay aren’t available yet. The job board’s feed doesn’t publish them. Skills is up to date.');
    await expect(page.locator('.cic-trends-tiles')).toHaveCount(0);
  }
  await page.goto(SETTINGS);
  await expect(page.locator('#cic-jobs-trends')).toContainText('Timing and Pay aren’t published by the feed yet.');
});

test('Refresh feed now reads Trends at once', async ({ page, request }) => {
  await request.post(R + 'trends-reset');
  await read(request, ''); // the stub answers again (this read is then thrown away below)
  await request.post(R + 'trends-reset');
  await login(page, 'admin');
  await page.goto(SETTINGS);
  await expect(page.locator('#cic-jobs-trends')).toContainText('Not read yet');
  await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Refresh feed now' }).click()]);
  await expect(page).toHaveURL(/page=cic-jobs&tab=settings/);
  await expect(page.locator('.notice-success').first()).toContainText('Trends read.');
  await expect(page.locator('#cic-jobs-trends .cic-is-ok')).toContainText('Read ');
  await expect(page.locator('#cic-jobs-trends')).toContainText('Skills, Timing, Pay, figures as of Dec 15, 2026');
  await go(page, '&view=timing');
  expect(await tiles(page)).toEqual(['355', '18 days', '295']);
});

test('a feed set as a direct link to a JSON file has no Trends, and the screen says so', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto(SETTINGS);
  try {
    await page.fill('#cic-repo', 'https://example.com/e2e-feed.json');
    await page.locator('input[type="submit"][value="Save settings"]').click();
    await expect(page.locator('#cic-repo')).toHaveValue('https://example.com/e2e-feed.json');
    await expect(page.locator('#cic-jobs-trends .cic-is-bad')).toHaveText('✕ Trends needs a GitHub repository: set one above.');
    await go(page);
    await expect(page.locator('.cic-trends-note')).toHaveText('Trends needs a GitHub repository. Jobs › Settings points at a direct link to a file, not a GitHub repository, so there are no reports to read. Set a repository and branch there to see Trends.');
    await expect(page.locator('.cic-trends-tiles')).toHaveCount(0);
  } finally {
    await request.post(R + 'trends-reset'); // the feed setting back to its default
  }
});

test('after the repository or branch changes, the last read and its figures no longer show', async ({ page, request }) => {
  await request.post(R + 'trends-reset');
  await read(request, 'down'); // a failed read of the default repository
  await login(page, 'admin');
  await page.goto(SETTINGS);
  try {
    await page.fill('#cic-branch', 'e2e-other');
    await page.locator('input[type="submit"][value="Save settings"]').click();
    await expect(page.locator('#cic-branch')).toHaveValue('e2e-other');
    await expect(page.locator('#cic-jobs-trends')).toHaveText(/^Not read yet\./);
    for (const v of ['skills', 'timing', 'pay']) {
      await go(page, '&view=' + v);
      await expect(page.locator('.cic-trends-note')).toHaveText('No figures yet. Trends is read after the next job import.');
      await expect(page.locator('.cic-trends-tiles')).toHaveCount(0);
    }
  } finally {
    await request.post(R + 'trends-reset'); // the feed setting back to its default
  }
});

test('Trends is for Administrators only', async ({ page, request }) => {
  await read(request);
  await login(page, 'editor');
  const r = await page.goto(TRENDS);
  expect(r.status()).toBe(403);
  await expect(page.locator('.cic-trends-tiles')).toHaveCount(0);
});

for (const mode of ['light', 'dark']) {
  test(`Trends meets WCAG 2 AA in every view (${mode} mode)`, async ({ page }) => {
    await login(page, 'admin');
    await page.emulateMedia({ colorScheme: mode });
    for (const q of ['', '&view=timing', '&view=pay']) {
      await go(page, q);
      await page.evaluate(() => document.querySelectorAll('details').forEach((d) => { d.open = true; }));
      await page.addScriptTag({ content: AXE });
      const v = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations
        .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ')).join('; ')));
      expect(v, q + ' ' + v.join('\n')).toEqual([]);
    }
  });
}
