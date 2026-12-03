import { test, expect } from '@playwright/test';

// The fixture: cic_event_slug has a facts entry (src/data/facts/careers-industry-core/inc/events/rules.php.json) and one
// open code note (src/data/code-notes.json). cic_event_clean, on the same page, has facts but no note. Every documented
// function now has facts, so the "nothing to show" case is checked in tests/unit/facts.test.mjs (glanceFor).
const PAGE = '/codebase/careers-industry-core/inc/events/rules/';

test("a function's At a glance box is closed until opened, then lists its facts", async ({ page }) => {
  await page.goto(PAGE);
  const entry = page.locator('section.fn-entry', { has: page.locator('#fn-cic_event_slug') });
  const glance = entry.locator('details.fn-glance');
  await expect(glance).toHaveCount(1);
  await expect(glance.locator('dl')).toBeHidden();
  await glance.getByText('At a glance').click();
  await expect(glance.locator('dt', { hasText: 'Runs when' })).toBeVisible();
  await expect(glance.locator('dd').first()).toContainText('dev/checks.php');
  await expect(glance.locator('dt', { hasText: 'Assumes' })).toBeVisible();
});

test("a function's Known quirk shows under its heading", async ({ page }) => {
  await page.goto(PAGE);
  const entry = page.locator('section.fn-entry', { has: page.locator('#fn-cic_event_slug') });
  const quirk = entry.getByRole('complementary', { name: 'Known quirk' });
  await expect(quirk).toBeVisible();
  await expect(quirk).toHaveAttribute('data-note', 'event-slug-check-expects-stand-in-output');
  await expect(quirk).toContainText('window-x1clinic-2027-02-09');
});

test('a function with facts and no notes shows its At a glance box and no Known quirk', async ({ page }) => {
  await page.goto(PAGE);
  const entry = page.locator('section.fn-entry', { has: page.locator('#fn-cic_event_clean') });
  await expect(entry.locator('.fn-glance')).toHaveCount(1);
  await expect(entry.locator('.fn-quirk')).toHaveCount(0);
});

test('/llms.txt links every section and the agent reference', async ({ request }) => {
  const res = await request.get('/llms.txt');
  expect(res.ok()).toBe(true);
  const text = await res.text();
  expect(text).toMatch(/^# Learn the Careers & Industry code\n\n> /);
  expect(text).toContain('## Codebase: Plugin');
  expect(text).toContain('/codebase/careers-industry-core/inc/events/rules/)');
  expect(text).toContain('/agents/careers-industry-core/inc/events/rules.php.md)');
});

test("a file's agent reference is served as plain Markdown", async ({ request }) => {
  const res = await request.get('/agents/careers-industry-core/inc/events/rules.php.md');
  expect(res.ok()).toBe(true);
  const text = await res.text();
  expect(text).toContain('# careers-industry-core/inc/events/rules.php');
  expect(text).toContain('## `cic_event_slug`');
});
