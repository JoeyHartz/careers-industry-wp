// Portfolio reviews: each Review Event (one date of a calendar event the Events settings send to the Reviews page)
// has its own page under Portfolio Reviews, and a public API that shows no people and no links.
// Serial (one file, later describes may rely on earlier ones): the whole file must pass on a fresh site.
const { test, expect } = require('@playwright/test');
const { runCron, watchErrors } = require('../helpers');

test.describe.configure({ mode: 'serial' });

test.beforeAll(async ({ request }) => {
  // read the calendar now, then sync the Review Events from it (the site's WP-Cron is off in tests)
  await runCron(request, 'cic_ev_refresh');
  await runCron(request, 'cic_rev_hourly');
});

const LIST = '/events/portfolio-reviews/';
// links in the page itself (the menu also links to the Reviews page); a date's address starts with the year
const subLinks = (page) => page.locator('#view a[href*="/events/portfolio-reviews/20"]');

test.describe('Review Event pages', () => {
  test('the reviews page links each date to its own page', async ({ page }) => {
    await page.goto(LIST);
    await expect(subLinks(page).first()).toBeVisible();
    // one in-person date and two virtual ones
    expect(await subLinks(page).count()).toBeGreaterThanOrEqual(3);
  });

  test('a Review Event page shows its details, with no script errors', async ({ page }) => {
    const errs = watchErrors(page);
    await page.goto(LIST);
    const href = await subLinks(page).evaluateAll((as) => as.map((a) => a.getAttribute('href')).find((h) => /portfolio-review-night/.test(h)));
    expect(href).toBeTruthy();
    const res = await page.goto(href);
    expect(res.status()).toBe(200);
    await expect(page.locator('h1')).toContainText('Portfolio Review Night');
    await expect(page.locator('.rev-format')).toHaveText(/In person/);
    await expect(page.locator('.rev-open')).toBeVisible();
    expect(await res.text()).not.toContain('ci-snapshot');
    expect(errs).toEqual([]);
  });

  test('each date of a series has its own page', async ({ page }) => {
    await page.goto(LIST);
    const hrefs = await subLinks(page).evaluateAll((as) => [...new Set(as.map((a) => a.getAttribute('href')).filter((h) => /virtual-portfolio-reviews/.test(h)))]);
    expect(hrefs.length).toBe(2);
    for (const h of hrefs) {
      await page.goto(h);
      await expect(page.locator('.rev-format')).toHaveText(/On Zoom/);
    }
  });

  test('an unknown Review Event is a 404', async ({ page }) => {
    const res = await page.goto('/events/portfolio-reviews/2000-01-01-nothing/');
    expect(res.status()).toBe(404);
  });

  test('the public API hides people and links', async ({ page, request }) => {
    await expect.poll(async () => (await request.get('/wp-json/ci/v1/reviews/nope-nothing')).status()).toBe(404);
    const res = await request.get('/wp-json/ci/v1/reviews/' + (await firstSlug(page)));
    expect(res.status()).toBe(200);
    const body = await res.json();
    expect(body.title).toBe('Portfolio Review Night');
    expect(body.format).toBe('in-person');
    expect(Array.isArray(body.areas)).toBeTruthy();
    expect(body.reviewers).toBeUndefined();
    expect(body.zoom).toBeUndefined();
  });
});

/** The address of the Portfolio Review Night date, from its link on the Reviews page. */
async function firstSlug(page) {
  await page.goto(LIST);
  const href = await subLinks(page).evaluateAll((as) => as.map((a) => a.getAttribute('href')).find((h) => /portfolio-review-night/.test(h)));
  expect(href).toBeTruthy();
  return href.replace(/\/$/, '').split('/').pop();
}
