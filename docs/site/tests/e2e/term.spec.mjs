import { test, expect } from '@playwright/test';
import glossary from '../../src/data/glossary.json' with { type: 'json' };

// The Components page's first Term.
const PAGE = '/contributing/components/';
const firstTerm = (page) => page.locator('.term').first();

test('focusing a Term shows its short definition', async ({ page }) => {
  await page.goto(PAGE);
  const term = firstTerm(page);
  const link = term.locator('.term-link');
  const key = await term.getAttribute('data-term');
  const tip = term.getByRole('tooltip');
  await expect(tip).toBeHidden();
  await link.focus();
  await expect(tip).toBeVisible();
  await expect(tip).toHaveText(glossary[key].short);
  await expect(link).toHaveAccessibleDescription(glossary[key].short);
  await page.keyboard.press('Escape');
  await expect(tip).toBeHidden();
});

test('hovering a Term shows its short definition, and leaving hides it', async ({ page }) => {
  await page.goto(PAGE);
  const term = firstTerm(page);
  await term.locator('.term-link').hover();
  await expect(term.getByRole('tooltip')).toBeVisible();
  await page.mouse.move(0, 0);
  await expect(term.getByRole('tooltip')).toBeHidden();
});

test('clicking goes to its glossary anchor', async ({ page }) => {
  await page.goto(PAGE);
  const term = firstTerm(page);
  const key = await term.getAttribute('data-term');
  await term.locator('.term-link').click();
  await expect(page).toHaveURL(new RegExp(`/glossary/#${key}$`));
  await expect(page.locator(`[id="${key}"]`)).toBeInViewport();
  await expect(page.locator(`[id="${key}"]`)).toContainText(glossary[key].term);
});

test('an open tooltip causes no horizontal scroll at 375px', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 800 });
  await page.goto(PAGE);
  const terms = page.locator('.term');
  expect(await terms.count()).toBeGreaterThan(0);
  for (let i = 0; i < Math.min(await terms.count(), 6); i++) {
    await terms.nth(i).locator('.term-link').focus();
    await expect(terms.nth(i).getByRole('tooltip')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(375);
  }
});

test('the glossary lists every entry with an anchor', async ({ page }) => {
  await page.goto('/glossary/');
  for (const key of Object.keys(glossary)) await expect(page.locator(`dt[id="${key}"]`)).toHaveCount(1);
});
