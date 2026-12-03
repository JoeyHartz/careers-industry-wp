import { test, expect } from '@playwright/test';

// The first walkthrough on the Components page steps through cic_event_slug with steps "1", "2" and "3-4".
const PAGE = '/contributing/components/';
const activeLines = (wt) =>
  wt.locator('.ec-line').evaluateAll((lines) => lines.flatMap((l, i) => (l.classList.contains('is-active') ? [i + 1] : [])));

test.beforeEach(async ({ page }) => {
  await page.goto(PAGE);
});

test('choosing step 2 marks exactly its lines', async ({ page }) => {
  const wt = page.locator('.walkthrough').first();
  await wt.locator('.wt-step').nth(1).click();
  expect(await activeLines(wt)).toEqual([2]);
  await expect(wt.locator('.wt-step').nth(1)).toHaveAttribute('aria-current', 'step');
});

test('Next moves to step 3', async ({ page }) => {
  const wt = page.locator('.walkthrough').first();
  await wt.locator('.wt-step').nth(1).click();
  await wt.getByRole('button', { name: 'Next' }).click();
  expect(await activeLines(wt)).toEqual([3, 4]);
  await wt.getByRole('button', { name: 'Back' }).click();
  expect(await activeLines(wt)).toEqual([2]);
});

test('the steps work by keyboard', async ({ page }) => {
  const wt = page.locator('.walkthrough').first();
  await wt.locator('.wt-step .wt-pick').nth(2).focus();
  await page.keyboard.press('Enter');
  expect(await activeLines(wt)).toEqual([3, 4]);
  await wt.locator('.wt-step .wt-pick').nth(1).focus();
  await page.keyboard.press('Space');
  expect(await activeLines(wt)).toEqual([2]);
});

test('each walkthrough on a page keeps its own step', async ({ page }) => {
  const [first, second] = [page.locator('.walkthrough').nth(0), page.locator('.walkthrough').nth(1)];
  await first.locator('.wt-step').nth(2).click();
  await second.locator('.wt-step').nth(1).click();
  expect(await activeLines(first)).toEqual([3, 4]);
  expect(await activeLines(second)).toEqual([2]);
});

test('code shows the file\'s own line numbers', async ({ page }) => {
  const wt = page.locator('.walkthrough').first();
  const reset = await wt.locator('.code-block').evaluate((el) => getComputedStyle(el).counterReset);
  expect(reset).toBe('ln 91');
  await expect(wt.locator('.code-file')).toContainText('careers-industry-core/inc/events/rules.php');
  await expect(wt.locator('.code-file')).toContainText('lines 92–95');
});

test('the Components page has no horizontal scroll at 375px', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 800 });
  await page.goto(PAGE);
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(375);
});
