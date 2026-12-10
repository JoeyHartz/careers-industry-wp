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
 * into characters), each tag a space (a converted page saves a <br> as a space), entities decoded (&#039;, &#8217; and
 * every other numeric one too), whitespace collapsed.
 */
const norm = (s) => String(s)
  .replace(/<!--\s*\/?wp:\S+\s*(\{[\s\S]*?\})?\s*\/?-->/g, (m, j) => {
    try { return j ? ' ' + strings(JSON.parse(j)).join(' \n ') + ' ' : ' '; } catch (e) { return ' '; }
  })
  .replace(/<[^>]*>/g, ' ')
  .replace(/&(#x[0-9a-f]+|#\d+|[a-z]+);/gi, (m, e) => (e[0] === '#'
    ? String.fromCodePoint(/^#x/i.test(e) ? parseInt(e.slice(2), 16) : Number(e.slice(1)))
    : (ENT[e.toLowerCase()] ?? m)))
  .replace(/\s+/g, ' ')
  .trim();
/**
 * The old wording, from the defaults before the copy revision and today's: every string of 20 characters or more in an
 * old default whose key's default changed, normalized, unless its normalized form is still in a new default.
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
      if (s.length >= 20 && n && !inNew.some((x) => x.includes(n))) out.add(n);
    }
  }
  return [...out];
}
/**
 * Old wording the migration can't move on a converted page, each with its reason (a Ruling in the phase 6 report). It is
 * exempt on converted pages only: a page made of sections must lose all of it, unless the entry names the views where
 * it is wording of the page's own (then it is exempt there in both forms).
 */
const SHORT = 'an italic heading: a converted page saves it without the italics, under 20 characters, so the map has no pair for it (plan Ruling 7)';
const KNOWN = [
  { old: 'Mark the dates.', why: SHORT + ' (Home|Dates › Heading)' },
  { old: 'Section by section', why: SHORT + ' (Resume|Section by section › Heading)' },
  { old: 'Get a second look.', why: SHORT + ' (Resume|Get feedback › Promo heading)' },
  {
    old: 'Get a second look',
    why: 'the Resume guide step heading "Get a <i>second look</i>" (guide steps are out of the proof, plan Ruling 5) is also inside "Get a second look." on the converted Resume page; and the Expo Students page writes its own heading "Get a second look" in inc/expo-pages.php, not from a wording default',
    views: ['expo-students'],
  },
  { old: 'Sponsored studios', why: SHORT + ' (Partner with us|Sponsored studios › Heading)' },
  { old: 'Who we work with', why: SHORT + ' (Employers|Partners › Heading, Community|Partners › Heading)' },
  { old: 'Good for both sides', why: SHORT + ' (Community|Good for both sides › Heading)' },
  { old: 'Work together', why: SHORT + ' (Community|Work together › Heading)' },
  { old: 'Where they are now', why: SHORT + ' (Alumni|Where they are now › Heading)' },
  { old: 'The spring fair', why: SHORT + ' (Fairs & events|The spring fair › Heading)' },
  { old: 'Be a reviewer', why: SHORT + ' (Event pages|Portfolio reviews, its heading)' },
  { old: 'Save the season', why: SHORT + ' (Illinois Design Expo|Stay posted › Heading)' },
  {
    old: 'Meet Illinois designers',
    why: 'the Expo heading "Meet Illinois <i>designers</i>" (Illinois Design Expo|Employers › Heading) is also the start of the For partners page\'s own intro, "Meet Illinois designers in Chicago: …" (inc/pages.php), which isn\'t a default; the tool skips an old string the theme writes into pages itself, so a converted Expo page keeps the old heading',
    views: ['expo-partners'],
  },
];
/**
 * Views whose proof pages have nothing for the migration to move: the Expo's Exhibitors page reads one key the map
 * changed, its heading, and that key carries the hand edit.
 */
const NOTHING = ['expo-exhibitors'];
test('every page built from the old defaults shows no old wording after the migration; hand edits stay', async ({ page, request }) => {
  test.setTimeout(240000); // about twenty pages, each twice, each drawn
  const known = new Map(KNOWN.map((k) => [k.old, k.views || []]));
  const OLD = oldStrings();
  for (const k of known.keys()) expect(OLD, 'a KNOWN entry that is old wording').toContain(k);
  // the hand edit goes, where it can, on a field whose old wording the proof doesn't look for (ci-e2e.php)
  const r = await request.post(R + '/proof', { data: { avoid: OLD.filter((s) => !known.has(s)) } });
  expect(r.ok(), await r.text()).toBeTruthy();
  const { pages } = await r.json();
  expect(pages.length).toBeGreaterThan(10);

  // the pages were built from the old wording: the proof covers the old strings found on some page before the run
  const was = pages.map((p) => norm(p.before));
  const present = OLD.filter((s) => was.some((c) => c.includes(s)));
  expect(present.length, 'old strings on some proof page before the migration').toBeGreaterThan(100);
  test.info().annotations.push({ type: 'old strings', description: OLD.length + ' worked out, ' + present.length + ' on some proof page before the migration (the proof\'s coverage), ' + known.size + ' KNOWN on converted pages' });
  test.info().annotations.push({ type: 'proof pages', description: pages.length + ': ' + pages.map((p) => p.view + ' (' + p.form + ')').join(', ') });
  for (const p of pages) {
    const where = p.view + ' (' + p.form + ')';
    expect(p.changes > 0, where + ' had wording to move').toBe(!NOTHING.includes(p.view));
    expect(p.edit, where + ' has a hand edit').not.toBe('');
  }

  const left = [];
  const lost = [];
  const quiet = watchQuiet(page);
  const errs = watchErrors(page);
  for (const p of pages) {
    const where = p.view + ' (' + p.form + ')';
    const check = OLD.filter((s) => !known.has(s) || (p.form === 'sections' && !known.get(s).includes(p.view)));
    const c = norm(p.content);
    for (const s of check) if (c.includes(s)) left.push(where + ', saved: ' + s);
    if (p.edit && !c.includes(p.edit)) lost.push(where);
    await page.goto(p.link);
    await quiet(1500);
    // textContent (hidden text too, and without CSS text-transform), on a copy whose <br>s are spaces: textContent adds
    // none for a <br>, so a drawn "The path,<br>year by year." would never match its old string
    const shown = norm(await page.locator('main').first().evaluate((m) => {
      const c = m.cloneNode(true);
      c.querySelectorAll('br').forEach((br) => br.replaceWith(' '));
      return c.textContent;
    }));
    expect(shown.length, where + ' is drawn').toBeGreaterThan(100);
    for (const s of check) if (shown.includes(s)) left.push(where + ', shown: ' + s);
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
