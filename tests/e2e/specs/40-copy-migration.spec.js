// The one-time copy migration (1.55.0, inc/copy-migration.php): wording a page saved that still equals an old default
// moves to the new default, and wording edited by hand stays. The helper route copy-migrate puts a page together (a Text
// section with one field saved as the old default and one edited, and a converted paragraph holding an old string), runs
// the migration with a fixture map, and the page then shows the new default, the edit and the new paragraph text.
// A second run changes nothing. The page is removed at the end.
// The proof (phase 6 of the copy revision): every page of the site built from the old defaults, as sections and as
// converted blocks, shows none of the old wording once the release's map has run, and keeps its hand edit. The old
// wording is worked out here from the two lists of defaults, not from the map, so the map can't prove itself.
const fs = require('fs');
const path = require('path');
const { test, expect } = require('@playwright/test');
const { ourPhpErrors, watchErrors, watchQuiet } = require('../helpers');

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
  await request.delete(R + '/proof');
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

const ROOT = path.join(__dirname, '../../..');
const json = (f) => JSON.parse(fs.readFileSync(path.join(ROOT, f), 'utf8'));
/** Every string in a default (a list or an object's values, at any depth). */
const strings = (v, out = []) => {
  if (typeof v === 'string') out.push(v);
  else if (v && typeof v === 'object') Object.values(v).forEach((x) => strings(x, out));
  return out;
};
const ENT = { amp: '&', lt: '<', gt: '>', quot: '"', rsquo: '\u2019', nbsp: ' ' };
/**
 * Wording as a visitor reads it: a block comment's attributes as their text (JSON.parse turns \u003c-style escapes back
 * into characters), tags removed, entities decoded (&#039;, &#8217; and every other numeric one too), whitespace collapsed.
 */
const norm = (s) => String(s)
  .replace(/<!--\s*\/?wp:\S+\s*(\{[\s\S]*?\})?\s*\/?-->/g, (m, j) => {
    try { return j ? ' ' + strings(JSON.parse(j)).join(' \n ') + ' ' : ' '; } catch (e) { return ' '; }
  })
  .replace(/<[^>]*>/g, '')
  .replace(/&(#x[0-9a-f]+|#\d+|[a-z]+);/gi, (m, e) => (e[0] === '#'
    ? String.fromCodePoint(/^#x/i.test(e) ? parseInt(e.slice(2), 16) : Number(e.slice(1)))
    : (ENT[e.toLowerCase()] ?? m)))
  .replace(/\s+/g, ' ')
  .trim();
/**
 * The old wording, from the defaults before the copy revision and today's: every string in an old default whose key's
 * default changed, normalized, of 20 characters or more as a visitor reads it, unless it's still in a new default. A
 * shorter one may stay on a converted page by design: the map moves only strings of 20 characters or more, and an
 * italic heading such as "Mark the <i>dates.</i>" is saved on a converted page as "Mark the dates.", 15.
 */
function oldStrings() {
  const before = json('tools/data/site-text-before-copy-2026-12.json').fields;
  const now = json('careers-industry/inc/site-text.json').fields;
  const nd = new Map(now.map((f) => [f.k, JSON.stringify(f.d)]));
  const inNew = now.flatMap((f) => strings(f.d)).map(norm);
  const out = new Set();
  for (const f of before) {
    if (nd.get(f.k) === JSON.stringify(f.d)) continue;
    for (const s of strings(f.d)) {
      const n = norm(s);
      if (n.length >= 20 && !inNew.some((x) => x.includes(n))) out.add(n);
    }
  }
  return [...out];
}
/** Old wording the migration can't move, each with its reason (a Ruling in the phase 6 report). */
const KNOWN = [];

test('every page built from the old defaults shows no old wording after the migration; hand edits stay', async ({ page, request }) => {
  test.setTimeout(240000); // about twenty pages, each twice, each drawn
  const known = new Map(KNOWN.map((k) => [k.old, k.why]));
  const all = oldStrings();
  for (const k of known.keys()) expect(all, 'a KNOWN entry that is old wording').toContain(k);
  const OLD = all.filter((s) => !known.has(s));
  const r = await request.post(R + '/proof', { data: {} });
  expect(r.ok(), await r.text()).toBeTruthy();
  const { pages } = await r.json();
  expect(pages.length).toBeGreaterThan(10);
  expect(pages.filter((p) => p.edit).length, 'pages with a hand edit').toBeGreaterThan(10);
  test.info().annotations.push({ type: 'old strings checked', description: String(OLD.length) + ' (and ' + known.size + ' KNOWN)' });
  test.info().annotations.push({ type: 'proof pages', description: pages.length + ': ' + pages.map((p) => p.view + ' (' + p.form + ')').join(', ') });

  const left = [];
  const lost = [];
  const quiet = watchQuiet(page);
  const errs = watchErrors(page);
  for (const p of pages) {
    const where = p.view + ' (' + p.form + ')';
    const c = norm(p.content);
    for (const s of OLD) if (c.includes(s)) left.push(where + ', saved: ' + s);
    if (p.edit && !c.includes(p.edit)) lost.push(where);
    await page.goto(p.link);
    await quiet(1500);
    const shown = norm(await page.locator('main').first().evaluate((m) => m.textContent));
    expect(shown.length, where + ' is drawn').toBeGreaterThan(100);
    for (const s of OLD) if (shown.includes(s)) left.push(where + ', shown: ' + s);
  }
  expect(left, left.join('\n')).toEqual([]);
  expect(lost, 'pages without their hand edit').toEqual([]);
  expect(errs).toEqual([]);

  // a second run finds nothing left to move
  const again = (await (await request.post(R + '/proof', { data: { again: true } })).json()).pages;
  expect(again.map((p) => [p.id, p.changes])).toEqual(pages.map((p) => [p.id, 0]));
  expect(again.map((p) => p.content)).toEqual(pages.map((p) => p.content));
  expect(await ourPhpErrors(request)).toEqual([]);
});
