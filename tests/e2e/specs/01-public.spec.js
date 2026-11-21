// Every public page of the real site loads and draws its content, with no JavaScript errors.
const { test, expect } = require('@playwright/test');
const { watchErrors } = require('../helpers');

test('the job feed, the Events and advising times come through', async ({ request }) => {
  const jobs = await (await request.get('/wp-json/ci/v1/jobs')).json();
  expect(Array.isArray(jobs) ? jobs.length : (jobs.jobs || []).length).toBeGreaterThan(5);
  // Events are made on the site (here through the test helper, as the Details box saves them)
  const date = new Date(Date.now() + 7 * 864e5).toLocaleDateString('en-CA', { timeZone: 'America/Chicago' });
  const made = await request.post('/wp-json/ci-e2e/v1/event', { data: { title: 'Career Fair', date, from: '10:00', to: '15:00', loc: 'Illini Union' } });
  expect(made.ok()).toBeTruthy();
  const events = await (await request.get('/wp-json/ci/v1/events')).json();
  expect(events.map((e) => e.t)).toContain('Career Fair');
  const adv = await (await request.get('/wp-json/ci/v1/advising')).json();
  expect(JSON.stringify(adv)).toContain('"open"');
});

test('every page draws its content', async ({ page, request }) => {
  const pages = await (await request.get('/wp-json/wp/v2/pages?per_page=100&_fields=link,slug')).json();
  expect(pages.length).toBeGreaterThan(15);
  // the Illinois Design Expo's own pages (1.43.0) are among them
  expect(pages.map((p) => new URL(p.link).pathname)).toEqual(expect.arrayContaining(['/events/illinois-design-expo/exhibitors/', '/events/illinois-design-expo/for-partners/', '/events/illinois-design-expo/for-students/', '/events/illinois-design-expo/program/', '/events/illinois-design-expo/my-expo/']));
  for (const p of pages) {
    const errs = watchErrors(page);
    const res = await page.goto(p.link);
    expect(res.status(), p.slug).toBe(200);
    await expect(page.locator('#view'), p.slug).not.toBeEmpty();
    await page.waitForTimeout(400);
    const text = await page.locator('#view').innerText();
    expect(text.length, p.slug + ' has content').toBeGreaterThan(100);
    expect(errs, p.slug + ' has no script errors').toEqual([]);
  }
});

test('the guides load only where a guide is shown', async ({ page }) => {
  const scripts = async () => page.evaluate(() => [...document.scripts].map((s) => s.src).filter(Boolean).join(' '));
  await page.goto('/resume/');
  expect(await scripts()).toMatch(/guides(\.min)?\.js/);
  await expect(page.locator('#rg')).toBeVisible();
  await page.goto('/jobs/');
  expect(await scripts()).not.toMatch(/guides(\.min)?\.js/);
});
