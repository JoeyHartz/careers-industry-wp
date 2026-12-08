#!/usr/bin/env node
/*
 * Builds careers-industry/inc/copy-migration.json: the map the one-time copy migration (inc/copy-migration.php) reads to
 * move saved wording from the old defaults to the new ones (1.55.0).
 *
 * Old defaults: tools/data/site-text-before-copy-2026-12.json, a copy of inc/site-text.json taken before the copy
 * revision changed any default. New defaults: inc/site-text.json as it is now. Every key whose default differs gets
 *   { "old": <old default>, "new": <new default> }
 * and, when there are any, "text": [ [ old, new ], … ], the strings to replace in pages converted to core blocks: each
 * text that changed (a string, or a string inside a list or object, at the same place in both), when the old string is
 * 20 characters or more, occurs once in all the old defaults and nowhere in the new ones (so a second run finds nothing).
 * Keys only in one of the two files are left out: a key is never renamed.
 *
 *   node tools/copy-migration.js          rebuild the file (npm run copy-map)
 *   node tools/copy-migration.js --check  fail if the file is out of date (CI and the release workflow run this)
 */
'use strict';
const fs = require('fs'), path = require('path');
const ROOT = path.join(__dirname, '..');
const BEFORE = path.join(ROOT, 'tools/data/site-text-before-copy-2026-12.json');
const NOW = path.join(ROOT, 'careers-industry/inc/site-text.json');
const OUT = path.join(ROOT, 'careers-industry/inc/copy-migration.json');
const VERSION = '2026-12';
const MIN = 20;

const defaults = (file) => new Map(JSON.parse(fs.readFileSync(file, 'utf8')).fields.map((f) => [f.k, f.d]));
/** Every string in a default, however deep (an object's keys are not wording). */
const strings = (v, out = []) => {
  if (typeof v === 'string') out.push(v);
  else if (Array.isArray(v)) v.forEach((x) => strings(x, out));
  else if (v && typeof v === 'object') Object.values(v).forEach((x) => strings(x, out));
  return out;
};
/** The [ old, new ] strings that differ at the same place in two defaults. */
const changed = (a, b, out = []) => {
  if (typeof a === 'string' && typeof b === 'string') { if (a !== b) out.push([a, b]); }
  else if (Array.isArray(a) && Array.isArray(b)) a.forEach((x, i) => { if (i < b.length) changed(x, b[i], out); });
  else if (a && b && typeof a === 'object' && typeof b === 'object' && !Array.isArray(a) && !Array.isArray(b)) Object.keys(a).forEach((k) => { if (k in b) changed(a[k], b[k], out); });
  return out;
};
const count = (texts, s) => texts.reduce((n, t) => n + t.split(s).length - 1, 0);
/** The same value, with every object's keys in order, so the file is the same however the defaults were read. */
const sorted = (v) => Array.isArray(v) ? v.map(sorted) : v && typeof v === 'object' ? Object.fromEntries(Object.keys(v).sort().map((k) => [k, sorted(v[k])])) : v;

function build() {
  const before = defaults(BEFORE), now = defaults(NOW);
  const oldTexts = [...before.values()].flatMap((d) => strings(d)), newTexts = [...now.values()].flatMap((d) => strings(d));
  const fields = {};
  for (const k of [...before.keys()].sort()) {
    if (!now.has(k)) continue;
    const o = before.get(k), n = now.get(k);
    if (JSON.stringify(sorted(o)) === JSON.stringify(sorted(n))) continue;
    const text = changed(o, n).filter(([a]) => a.length >= MIN && count(oldTexts, a) === 1 && count(newTexts, a) === 0)
      .sort((x, y) => (x[0] < y[0] ? -1 : x[0] > y[0] ? 1 : 0));
    fields[k] = Object.assign({ old: o, new: n }, text.length ? { text } : {});
  }
  return JSON.stringify({ version: VERSION, fields: sorted(fields) }, null, 2) + '\n';
}

const out = build();
if (process.argv.includes('--check')) {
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
