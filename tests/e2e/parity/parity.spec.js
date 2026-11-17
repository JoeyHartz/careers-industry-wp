// Every site page, light and dark, desktop and phone: does it look the same as the baseline?
const { test, expect } = require('@playwright/test');

const VIEWS = ['home', 'jobs', 'credit', 'portfolio', 'resume', 'advising', 'pathways', 'partners', 'employers', 'community', 'alumni', 'contact', 'events', 'workshops', 'speakers', 'exhibitions', 'reviews', 'field-trips', 'expo'];
const SIZES = { desktop: { width: 1280, height: 900 }, phone: { width: 390, height: 844 } };

for (const view of VIEWS) {
  for (const [size, vp] of Object.entries(SIZES)) {
    for (const theme of ['light', 'dark']) {
      test(`${view} ${size} ${theme}`, async ({ page, request }) => {
        const { id } = await (await request.get('/wp-json/ci-e2e/v1/page/' + view)).json();
        await page.setViewportSize(vp);
        await page.addInitScript((t) => { try { localStorage.setItem('ci-theme', JSON.stringify(t)); } catch (e) {} }, theme);
        await page.goto('/?page_id=' + id);
        await page.waitForLoadState('networkidle');
        // show every scroll-revealed block, stop the countdown, and settle fonts
        await page.addStyleTag({ content: '[data-reveal].pending{opacity:1!important;transform:none!important} *{transition:none!important;animation:none!important}' });
        await page.evaluate(() => document.fonts && document.fonts.ready);
        await page.waitForTimeout(400);
        await expect(page).toHaveScreenshot(`${view}-${size}-${theme}.png`, {
          fullPage: true,
          mask: [page.locator('#cd, .cd, #hj-n, .marquee, #progress, .ts-box, #job-list, #job-pager, .typing')],
        });
      });
    }
  }
}
