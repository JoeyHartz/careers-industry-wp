#!/usr/bin/env node
/*
 * Builds careers-industry/inc/copy-migration.json: the map the one-time copy migration (inc/copy-migration.php) reads to
 * move saved wording from the old defaults to the new ones (1.55.0).
 *
 * Old defaults: tools/data/site-text-before-copy-2026-12.json, a copy of inc/site-text.json taken before the copy
 * revision changed any default. New defaults: inc/site-text.json as it is now. Every key whose default differs gets
 *   { "old": <old default>, "new": <new default> }
 * and, when there are any, "text": [ [ old, new ], … ], the strings to replace in pages converted to core blocks: each
 * text that changed (a string, or a string inside a list or object, at the same place in both; the items of a list of
 * tiles, objects that each carry a unique t, pair by that t instead, see byHeadline), when the old string is
 * 20 characters or more, occurs once in all the old defaults (or, where it occurs more than once, every occurrence is a
 * changed string moving to the same new one: unique), isn't wording the theme writes into saved pages itself (inTheme),
 * isn't held in its new string and occurs nowhere in the new defaults (so a second run finds nothing). A pair whose old string holds <i> or <em> also gives its italic-free pair, for a page
 * converted while headings drew without italics, and one whose old string holds <br> its flattened pair, for a plain
 * field a converted page saved with the line break as a space (see build).
 * "eyebrows" lists the old defaults of the "› Group" keys ("Partners"): a converted Employers, Community or Alumni page
 * wrote that label first in its eyebrow ("Partners — For employers"), so the site turns the em-dash after it into " · ".
 * Keys only in one of the two files are left out: a key is never renamed. A list of guide steps without k also gets
 * "steps": for each old step, the place of its new step (see STEP_MATCH); the tool stops when one can't be paired.
 * "final" is CI_COPY_FINAL in inc/copy-migration.php (read from it, so there is one flag): only a final map runs on a site
 * (inc/copy-migration.php). Phase 6 of the copy revision set it to true, so this is the release's map; the partial maps
 * earlier phases committed were false and never marked a site migrated. The version is also CI_COPY_VERSION in inc/copy-migration.php, which
 * a migrated site compares instead of reading this file; --check fails when the two differ.
 *
 *   node tools/copy-migration.js          rebuild the file (npm run copy-map)
 *   node tools/copy-migration.js --check  fail if the file is out of date (CI and the release workflow run this)
 *   node tools/copy-migration.js --report print how many pairs the map holds and how many were skipped, and why; writes nothing
 */
'use strict';
const fs = require('fs'), path = require('path');
const ROOT = path.join(__dirname, '..');
const BEFORE = path.join(ROOT, 'tools/data/site-text-before-copy-2026-12.json');
const NOW = path.join(ROOT, 'careers-industry/inc/site-text.json');
const OUT = path.join(ROOT, 'careers-industry/inc/copy-migration.json');
const PHP = path.join(ROOT, 'careers-industry/inc/copy-migration.php');
const VERSION = '2026-12';
/* The release flag lives in the PHP (CI_COPY_FINAL); the map's "final" is read from it, and the tool stops when it can't be read. */
const PHP_SRC = fs.readFileSync(PHP, 'utf8');
const FINAL_FLAG = (PHP_SRC.match(/^const CI_COPY_FINAL = (true|false);/m) || [])[1];
if (FINAL_FLAG === undefined) {
  console.error('CI_COPY_FINAL not found in careers-industry/inc/copy-migration.php: it must be a line "const CI_COPY_FINAL = true;" or "= false;"');
  process.exit(1);
}
const FINAL = FINAL_FLAG === 'true';
const MIN = 20;
/*
 * The wording the theme writes into saved pages itself, not as a default: the built-in pages' descriptions (inc/pages.php,
 * inc/expo-pages.php) and the block patterns (patterns/*.php), read as text. An old string found there is skipped (counted
 * as not unique): replacing it would also rewrite that wording, which isn't a default (the For partners page's intro
 * "Meet Illinois designers in Chicago: …" holds the old Expo heading "Meet Illinois designers").
 */
const THEME_FILES = ['careers-industry/inc/pages.php', 'careers-industry/inc/expo-pages.php']
  .concat(fs.readdirSync(path.join(ROOT, 'careers-industry/patterns')).filter((f) => f.endsWith('.php')).sort().map((f) => 'careers-industry/patterns/' + f));
const THEME_TEXT = THEME_FILES.map((f) => fs.readFileSync(path.join(ROOT, f), 'utf8')).join('\n');
/** Whether the theme writes this string into saved pages itself (THEME_TEXT), as typed or with its entities written out. */
const inTheme = (s) => {
  const plain = s.replace(/&amp;/g, '&').replace(/&#0?39;|&#x27;/g, "'").replace(/&quot;/g, '"');
  return THEME_TEXT.includes(s) || THEME_TEXT.includes(plain);
};
/*
 * Guide steps without a k (the Resume guide's) are paired old to new by their name (n), or by place when the two lists are
 * as long. When a step was renamed in a list whose length changed, or removed, say here what became of it, by old name:
 *   'Resume guide|Steps': { 'Old name': 'New name', 'Removed step': null }   (null: saved copies keep their wording)
 * Without that, the tool stops: a saved step it can't pair would keep the old wording without anyone knowing.
 */
const STEP_MATCH = {};

const defaults = (file) => new Map(JSON.parse(fs.readFileSync(file, 'utf8')).fields.map((f) => [f.k, f.d]));
/** Every string in a default, however deep (an object's keys are not wording). */
const strings = (v, out = []) => {
  if (typeof v === 'string') out.push(v);
  else if (Array.isArray(v)) v.forEach((x) => strings(x, out));
  else if (v && typeof v === 'object') Object.values(v).forEach((x) => strings(x, out));
  return out;
};
/*
 * For two lists whose items are all objects carrying a string t (a tile's headline), with no t twice on either side: for
 * each old item, the place of the new item with the same t (-1 when its t is gone). null otherwise, so the lists pair by
 * place. A list of tiles can be reordered (Community|Work together › Tiles moved Host an intern first), and pairing by
 * place would then cross one tile's wording into another's.
 */
const byHeadline = (a, b) => {
  const ts = (l) => (l.length && l.every((x) => x && typeof x === 'object' && !Array.isArray(x) && typeof x.t === 'string') ? l.map((x) => x.t) : null);
  const ta = ts(a), tb = ts(b);
  if (!ta || !tb || new Set(ta).size !== ta.length || new Set(tb).size !== tb.length) return null;
  return ta.map((t) => tb.indexOf(t));
};
/** The [ old, new ] strings that differ at the same place in two defaults (a list of tiles pairs its items by headline: byHeadline). */
const changed = (a, b, out = []) => {
  if (typeof a === 'string' && typeof b === 'string') { if (a !== b) out.push([a, b]); }
  else if (Array.isArray(a) && Array.isArray(b)) {
    const pair = byHeadline(a, b);
    a.forEach((x, i) => { const j = pair ? pair[i] : i; if (j >= 0 && j < b.length) changed(x, b[j], out); });
  }
  else if (a && b && typeof a === 'object' && typeof b === 'object' && !Array.isArray(a) && !Array.isArray(b)) Object.keys(a).forEach((k) => { if (k in b) changed(a[k], b[k], out); });
  return out;
};
const isStep = (x) => x && typeof x === 'object' && !Array.isArray(x);
/** For a list of steps without k: the new step's place for each old step (null for one removed on purpose). Throws when one can't be paired. */
function pairSteps(key, o, n) {
  if (!/^(Resume|Portfolio) guide\|/.test(key) || !Array.isArray(o) || !Array.isArray(n) || !o.length || !o.every(isStep) || o.some((x) => 'k' in x)) return null;
  const by = STEP_MATCH[key] || {}, out = [], used = new Set();
  o.forEach((x, i) => {
    let j;
    if (x.n !== undefined && Object.prototype.hasOwnProperty.call(by, x.n)) j = by[x.n] === null ? null : n.findIndex((y) => isStep(y) && y.n === by[x.n]);
    else {
      const same = n.map((y, k) => (isStep(y) && x.n !== undefined && y.n === x.n ? k : -1)).filter((k) => k >= 0);
      j = same.length === 1 ? same[0] : !same.length && o.length === n.length && isStep(n[i]) ? i : -1;
    }
    if (j === -1 || (j !== null && used.has(j))) throw new Error(key + ': old step ' + (i + 1) + ' "' + (x.n || '') + '" has no matching new step (renamed or removed while the list changed length): name it in STEP_MATCH in tools/copy-migration.js');
    if (j !== null) used.add(j);
    out.push(j);
  });
  return out;
}
const count = (texts, s) => texts.reduce((n, t) => n + t.split(s).length - 1, 0);
/** The same value, with every object's keys in order, so the file is the same however the defaults were read. */
const sorted = (v) => Array.isArray(v) ? v.map(sorted) : v && typeof v === 'object' ? Object.fromEntries(Object.keys(v).sort().map((k) => [k, sorted(v[k])])) : v;

/** Wording without italic tags (<i>, <em>, with any attributes): their text stays, as ci_text_unitalic() in inc/site-text.php. */
const unitalic = (s) => s.replace(/<\/?(?:i|em)(?:\s[^>]*)?>/gi, '');
/*
 * Wording with a line break as a converted page saves a field that takes plain text (ci_text_plain() in inc/site-text.php,
 * through ci_clean_t()): each <br>, with the spaces and tabs around it, becomes one space, and every other tag is removed
 * with its text kept (<i>, <em>, <b> alike). "The path,<br><i>year by year.</i>" is saved as "The path, year by year.".
 * Entities stay as they are: ci_copy_html() replaces a string without tags as typed and escaped.
 */
const flatten = (s) => s.replace(/[ \t]*<br\s*\/?>[ \t]*/gi, ' ').replace(/<[^>]*>/g, '');
const byOld = (x, y) => (x[0] < y[0] ? -1 : x[0] > y[0] ? 1 : x[1] < y[1] ? -1 : x[1] > y[1] ? 1 : 0);
/*
 * Whether an old string occurs once in the old defaults (texts), or passes the duplicate rule: every occurrence of it is a
 * whole changed string (all: every changed [ old, new ] pair of every key) and all those pairs have the same new string.
 */
const unique = (texts, all, a) => {
  const n = count(texts, a);
  if (n === 1) return true;
  const same = all.filter(([o]) => o === a);
  return same.length === n && same.every(([, b]) => b === same[0][1]);
};
/*
 * The map's fields, and the counts --report prints. A changed pair is skipped, for the first reason that applies, when its
 * old string is under 20 characters, isn't unique (above) or is wording the theme writes into pages itself (inTheme), is
 * held in its new string (ci_copy_pairs() would add to it on every run), or is still somewhere in the new defaults. A pair
 * whose old string holds <i> or <em> also gives an italic-free pair, [ unitalic(old), unitalic(new) ], for a page
 * converted while headings drew without italics: when unitalic(old) is 20 characters or more, differs from old and from
 * unitalic(new), is unique in the unitalic old defaults and occurs nowhere in the new defaults. A pair whose old string
 * holds <br> also gives a flattened pair, [ flatten(old), flatten(new) ], under the same rules among the flattened old
 * defaults. An italic-free or flattened string the theme writes itself (inTheme) is skipped and counted as not unique.
 */
function build() {
  const before = defaults(BEFORE), now = defaults(NOW);
  const oldTexts = [...before.values()].flatMap((d) => strings(d)), newTexts = [...now.values()].flatMap((d) => strings(d));
  const plainOld = oldTexts.map(unitalic), flatOld = oldTexts.map(flatten);
  const keys = [...before.keys()].sort().filter((k) => now.has(k) && JSON.stringify(sorted(before.get(k))) !== JSON.stringify(sorted(now.get(k))));
  const pairsOf = new Map(keys.map((k) => [k, changed(before.get(k), now.get(k))]));
  const all = [...pairsOf.values()].flat();
  const allPlain = all.map(([a, b]) => [unitalic(a), unitalic(b)]), allFlat = all.map(([a, b]) => [flatten(a), flatten(b)]);
  const report = { keys: keys.length, text: 0, italic: 0, flat: 0, short: 0, notUnique: 0, adds: 0, inNew: 0 };
  const fields = {};
  for (const k of keys) {
    const o = before.get(k), n = now.get(k), text = [];
    for (const [a, b] of pairsOf.get(k)) {
      if (a.length < MIN) report.short++;
      else if (!unique(oldTexts, all, a) || inTheme(a)) report.notUnique++;
      else if (b.includes(a)) report.adds++;
      else if (count(newTexts, a) > 0) report.inNew++;
      else { text.push([a, b]); report.text++; }
      const pa = unitalic(a), pb = unitalic(b);
      if (pa !== a && pa.length >= MIN && pa !== pb && !pb.includes(pa) && unique(plainOld, allPlain, pa) && count(newTexts, pa) === 0) {
        if (inTheme(pa)) report.notUnique++; else { text.push([pa, pb]); report.italic++; }
      }
      const fa = flatten(a), fb = flatten(b);
      if (/<br\s*\/?>/i.test(a) && fa.length >= MIN && fa !== fb && !fb.includes(fa) && unique(flatOld, allFlat, fa) && count(newTexts, fa) === 0) {
        if (inTheme(fa)) report.notUnique++; else { text.push([fa, fb]); report.flat++; }
      }
    }
    text.sort(byOld);
    const once = text.filter((p, i) => !i || byOld(p, text[i - 1]) !== 0); // a field holding the same pair twice lists it once
    const steps = pairSteps(k, o, n);
    fields[k] = Object.assign({ old: o, new: n }, steps ? { steps } : {}, once.length ? { text: once } : {});
  }
  // the group labels converted pages wrote first in an eyebrow ("Partners — For employers"): the old "› Group" defaults
  const eyebrows = [...new Set([...before].filter(([k, d]) => / › Group$/.test(k) && typeof d === 'string' && d.trim()).map(([, d]) => d))].sort();
  return { json: JSON.stringify({ version: VERSION, final: FINAL, eyebrows, fields: sorted(fields) }, null, 2) + '\n', report };
}

let out, report;
try { ({ json: out, report } = build()); } catch (e) { console.error(e.message); process.exit(1); }
const php = (PHP_SRC.match(/^const CI_COPY_VERSION = '([^']*)';/m) || [])[1];
if (php !== VERSION) {
  console.error('CI_COPY_VERSION in careers-industry/inc/copy-migration.php is ' + JSON.stringify(php) + ', not the map\'s version ' + JSON.stringify(VERSION) + ': make them the same');
  process.exit(1);
}
if (process.argv.includes('--report')) {
  console.log([
    'changed defaults: ' + report.keys,
    'text pairs: ' + report.text,
    'italic-free pairs: ' + report.italic,
    'flattened pairs: ' + report.flat,
    'skipped, under 20 characters: ' + report.short,
    'skipped, not unique in the old defaults: ' + report.notUnique,
    'skipped, the new text only adds to the old: ' + report.adds,
    'skipped, the old text is still in the new defaults: ' + report.inNew,
  ].join('\n'));
} else if (process.argv.includes('--check')) {
  const have = fs.existsSync(OUT) ? fs.readFileSync(OUT, 'utf8') : '';
  if (have !== out) {
    console.error('careers-industry/inc/copy-migration.json is out of date: run node tools/copy-migration.js (npm run copy-map)');
    process.exit(1);
  }
  console.log('copy-migration.json is current');
} else {
  fs.writeFileSync(OUT, out);
  console.log('Wrote careers-industry/inc/copy-migration.json (' + Object.keys(JSON.parse(out).fields).length + ' changed defaults)');
}
