import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';

// The dark --paper value, read from the theme's own tokens file, so the test never holds a copy of it.
const TOKENS = readFileSync(new URL('../../../../careers-industry/assets/css/tokens.css', import.meta.url), 'utf8');
const DARK_PAPER = /:root\[data-theme="dark"\] \{[^}]*--paper: (#[0-9a-f]{6});/.exec(TOKENS)[1];

test('home page renders with the site\'s fonts and colours', async ({ page }) => {
  await page.goto('/');
  // check() is also true when no Fraunces face exists at all, so the face itself must be there and loaded.
  const loaded = await page.evaluate(async () => {
    await document.fonts.ready;
    const face = [...document.fonts].some((f) => f.family.replace(/"/g, '') === 'Fraunces' && f.status === 'loaded');
    return face && document.fonts.check('1em Fraunces');
  });
  expect(loaded).toBe(true);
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
  test('the page background is the dark --paper colour', async ({ page }) => {
    await page.goto('/');
    const bg = await page.evaluate(() => getComputedStyle(document.body).backgroundColor);
    const probe = await page.evaluate((c) => { const d = document.createElement('i'); d.style.color = c; document.body.append(d); return getComputedStyle(d).color; }, DARK_PAPER);
    expect(bg).toBe(probe);
  });
});
