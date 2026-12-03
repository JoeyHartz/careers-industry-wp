import { test, expect } from '@playwright/test';

// Examples on the Components page: the first Sandbox starts with the real `.chip` rule, the Flow has four
// stages, and the first Quiz has a wrong answer ("Chicago"... see the page) and a right one.
const PAGE = '/contributing/components/';

test.beforeEach(async ({ page }) => {
  await page.goto(PAGE);
});

test('editing the CSS pane changes the preview', async ({ page }) => {
  const box = page.locator('.sandbox').first();
  const frame = box.frameLocator('iframe');
  await box.locator('textarea[data-pane="css"]').fill('h1 { color: rgb(255, 0, 0); }');
  await expect(frame.locator('h1')).toHaveCSS('color', 'rgb(255, 0, 0)');
});

test('Reset restores the starting text', async ({ page }) => {
  const box = page.locator('.sandbox').first();
  const css = box.locator('textarea[data-pane="css"]');
  const start = await css.inputValue();
  expect(start).toContain('.chip');
  await css.fill('h1 { color: rgb(255, 0, 0); }');
  await box.getByRole('button', { name: 'Reset' }).click();
  await expect(css).toHaveValue(start);
});

test('sandbox script cannot read the parent page', async ({ page }) => {
  const box = page.locator('.sandbox').first();
  await box.locator('textarea[data-pane="js"]').fill(
    `try { window.parent.document.title; document.body.dataset.r = 'readable'; } catch (e) { document.body.dataset.r = 'blocked'; }`,
  );
  await expect(box.frameLocator('iframe').locator('body')).toHaveAttribute('data-r', 'blocked');
  await expect(box.locator('iframe')).toHaveAttribute('sandbox', 'allow-scripts');
});

test('Flow Next lights stage 2 and shows its text', async ({ page }) => {
  const flow = page.locator('.flow').first();
  await expect(flow.locator('.flow-box').nth(0)).toHaveAttribute('aria-current', 'step');
  await flow.getByRole('button', { name: 'Next' }).click();
  await expect(flow.locator('.flow-box').nth(1)).toHaveAttribute('aria-current', 'step');
  await expect(flow.locator('.flow-box').nth(0)).not.toHaveAttribute('aria-current', 'step');
  await expect(flow.locator('.flow-stage:visible')).toHaveCount(1);
  await expect(flow.locator('.flow-stage:visible')).toContainText('looks up which page');
  await expect(flow.locator('.flow-status')).toHaveText('Stage 2 of 4: Look up');
});

test('choosing a wrong answer shows its explanation and allows another try', async ({ page }) => {
  const quiz = page.locator('.quiz').first();
  const choices = quiz.locator('.quiz-choice');
  await choices.nth(0).click(); // wrong
  await expect(choices.nth(0)).toHaveAttribute('data-state', 'wrong');
  await expect(quiz.locator('.quiz-why:visible')).toHaveCount(1);
  await expect(choices.nth(0)).toContainText('Not quite');
  await choices.nth(1).click(); // right
  await expect(choices.nth(1)).toHaveAttribute('data-state', 'right');
  await expect(choices.nth(1)).toContainText('Correct');
});

test('several quizzes on a page work independently', async ({ page }) => {
  const quizzes = page.locator('.quiz');
  expect(await quizzes.count()).toBeGreaterThan(1);
  await quizzes.nth(0).locator('.quiz-choice').nth(0).click();
  await expect(quizzes.nth(1).locator('.quiz-choice[data-state]')).toHaveCount(0);
});

for (const scheme of ['light', 'dark']) {
  test(`no horizontal page scroll at 375px (${scheme})`, async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 800 });
    await page.emulateMedia({ colorScheme: scheme });
    await page.goto(PAGE);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
  });
}
