import { test, expect } from '@playwright/test';

// The Writing for visitors page is made from docs/voice.md at build time: its sections are headings, its tables are tables.
const PAGE = '/contributing/voice/';

test('the page shows the guide as headings with anchors, and not the file title twice', async ({ page }) => {
  await page.goto(PAGE);
  const content = page.locator('.sl-markdown-content');
  await expect(page.locator('h1')).toHaveText('Writing for visitors');
  await expect(content.locator('h2#who-is-speaking')).toHaveText('Who is speaking');
  await expect(content.locator('h2#the-baseline')).toHaveText('The baseline');
  await expect(content.locator('h2#standing-wording')).toHaveText('Standing wording');
  await expect(content.getByText('Voice and tone', { exact: true })).toHaveCount(0);
});

test('the guide\'s tables are tables', async ({ page }) => {
  await page.goto(PAGE);
  const content = page.locator('.sl-markdown-content');
  const names = content.locator('table', { hasText: 'Careers staff' }).first();
  await expect(names.locator('th').first()).toHaveText('Use');
  await expect(names).toContainText('Industry Relations & Careers');
  await expect(content.locator('table', { hasText: 'Main action' }).first().locator('th').first()).toHaveText('Audience');
});

test('the contents list links to the guide\'s sections', async ({ page }) => {
  await page.goto(PAGE);
  await page.locator('starlight-toc a[href="#examples"]').first().click();
  await expect(page).toHaveURL(/\/contributing\/voice\/#examples$/);
});

test('the page is in the Contributing sidebar group', async ({ page }) => {
  await page.goto(PAGE);
  await expect(page.locator('#starlight__sidebar a[href="/contributing/voice/"]')).toHaveText('Writing for visitors');
});
