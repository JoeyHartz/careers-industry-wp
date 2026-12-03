import { test, expect } from '@playwright/test';

test('home page renders with the site\'s fonts and colours', async ({ page }) => {
  await page.goto('/');
  const font = await page.locator('h1').first().evaluate((el) => getComputedStyle(el).fontFamily);
  expect(font).toContain('Fraunces');
  const accent = await page.evaluate(() => getComputedStyle(document.documentElement).getPropertyValue('--sl-color-accent').trim());
  const probe = await page.evaluate((c) => { const d = document.createElement('i'); d.style.color = c; document.body.append(d); return getComputedStyle(d).color; }, '#c84500');
  const resolved = await page.evaluate(() => { const d = document.createElement('i'); d.style.color = 'var(--sl-color-accent)'; document.body.append(d); return getComputedStyle(d).color; });
  expect(accent).not.toBe('');
  expect(resolved).toBe(probe);
});

test('no horizontal scroll at 375px', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 800 });
  await page.goto('/');
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(375);
});

test.describe('dark mode', () => {
  test.use({ colorScheme: 'dark' });
  test('the page background is not white', async ({ page }) => {
    await page.goto('/');
    const bg = await page.evaluate(() => getComputedStyle(document.body).backgroundColor);
    expect(bg).not.toBe('rgb(255, 255, 255)');
  });
});
