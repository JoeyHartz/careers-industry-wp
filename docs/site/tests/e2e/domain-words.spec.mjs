import { test, expect } from '@playwright/test';

// The Domain words page is made from CONTEXT.md at build time: each word is a heading with its own anchor.
const PAGE = '/domain-words/';

test('each word has a heading with its own anchor, its definition and the words we avoid', async ({ page }) => {
  await page.goto(PAGE);
  const content = page.locator('.sl-markdown-content');
  await expect(content.locator('h3#event')).toHaveText('Event');
  await expect(content.locator('h3#organization')).toHaveText('Organization');
  await expect(content.locator('h3#partner-organization')).toHaveText('Partner Organization');
  await expect(content.locator('h2#events')).toHaveText('Events');
  // The definition and the Avoid line come right after the heading.
  const after = content.locator('h3#event + p, .sl-heading-wrapper:has(h3#event) + p');
  await expect(after).toContainText('One occurrence');
  await expect(content.getByText('Words we avoid for this:').first()).toBeVisible();
});

test('a domain word link on another page lands on its heading', async ({ page }) => {
  await page.goto('/start-here/');
  await page.locator('a[href="/domain-words/#organization"]').first().click();
  await expect(page).toHaveURL(/\/domain-words\/#organization$/);
  await expect(page.locator('[id="organization"]')).toBeInViewport();
});

test('the Domain words page is in the sidebar, after the Glossary', async ({ page }) => {
  await page.goto(PAGE);
  const labels = await page.locator('#starlight__sidebar .top-level > li > details > summary').allInnerTexts();
  const names = labels.map((l) => l.trim());
  expect(names.indexOf('Domain words')).toBe(names.indexOf('Glossary') + 1);
});
