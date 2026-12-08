// The one-time copy migration (1.55.0, inc/copy-migration.php): wording a page saved that still equals an old default
// moves to the new default, and wording edited by hand stays. The helper route copy-migrate puts a page together (a Text
// section with one field saved as the old default and one edited, and a converted paragraph holding an old string), runs
// the migration with a fixture map, and the page then shows the new default, the edit and the new paragraph text.
// A second run changes nothing. The page is removed at the end.
const { test, expect } = require('@playwright/test');
const { ourPhpErrors, watchErrors } = require('../helpers');

const R = '/wp-json/ci-e2e/v1/copy-migrate';
const OLD_EYEBROW = 'Old eyebrow for the copy migration test';
const OLD_LINE = 'An old sentence that the copy migration test replaces.';
const NEW_LINE = 'The new sentence the copy migration test shows.';
const MAP = {
  version: 'e2e',
  fields: {
    'Text section|Eyebrow': { old: OLD_EYEBROW, new: 'Section' },
    'Text section|Heading': { old: 'A new <i>section</i>', new: 'A newer section' },
    'Copy test|Line': { old: OLD_LINE, new: NEW_LINE, text: [[OLD_LINE, NEW_LINE]] },
  },
};
/** Block attributes as WordPress writes them in a block comment. */
const attrs = (a) => JSON.stringify(a).replace(/--/g, '\\u002d\\u002d').replace(/</g, '\\u003c').replace(/>/g, '\\u003e').replace(/&/g, '\\u0026');
const CONTENT = '<!-- wp:ci/section ' + attrs({ s: 'any.text', t: { 'Text section|Eyebrow': OLD_EYEBROW, 'Text section|Heading': 'Joey’s own heading' } }) + ' /-->\n\n'
  + '<!-- wp:paragraph -->\n<p>' + OLD_LINE + '</p>\n<!-- /wp:paragraph -->';

test.afterAll(async ({ request }) => {
  await request.delete(R);
});

test('saved wording equal to the old default moves to the new one; edited wording stays', async ({ page, request }) => {
  const r = await request.post(R, { data: { map: MAP, content: CONTENT } });
  expect(r.ok()).toBeTruthy();
  const run = await r.json();
  expect(run.changed[run.id], 'the eyebrow key and the paragraph').toBe(2);
  expect(run.content).not.toContain(OLD_EYEBROW);
  expect(run.content).toContain('Joey’s own heading');
  expect(run.content).toContain('<p>' + NEW_LINE + '</p>');

  const errs = watchErrors(page);
  await page.goto(run.link);
  const sec = page.locator('[data-ci-sec="any.text"]');
  await expect(sec).toContainText('Joey’s own heading');
  await expect(sec).toContainText('Section');
  await expect(sec).not.toContainText(OLD_EYEBROW);
  await expect(page.locator('main')).toContainText(NEW_LINE);
  await expect(page.locator('main')).not.toContainText(OLD_LINE);
  expect(errs).toEqual([]);

  // a second run finds nothing left to move
  const again = await (await request.post(R, { data: { map: MAP } })).json();
  expect(again.changed[run.id]).toBeUndefined();
  expect(again.content).toBe(run.content);
  expect(await ourPhpErrors(request)).toEqual([]);
});
