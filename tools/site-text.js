#!/usr/bin/env node
/*
 * Builds careers-industry/inc/site-text.json: the site's editable wording and its defaults, the list of sections,
 * and which wording each section uses. The block editor's side panels and the page migration read it.
 *
 * The defaults live in the code, next to where they're used:
 *   site.js:  T('Group|Label', 'Default text')   and   TD('Group|Label', [ ...list or object... ], meta)
 *   tour.js:  T('Site tour|Label', 'Default text') (the Site tour's own T(), read the same way)
 *   PHP:      ci_t( 'Group|Label', 'Default text' )
 *   assets/data/pg-examples.json: the portfolio guide's other design types' examples (listed after the Product Design one)
 * The key is also the label people see in the side panel.
 * Renaming a key orphans any edit saved under the old one, so rename with care.
 *
 *   node tools/site-text.js          rebuild the file
 *   node tools/site-text.js --check  fail if the file is out of date (the release workflow runs this)
 */
'use strict';
const fs = require('fs'), path = require('path');
const ROOT = path.join(__dirname, '..');
const OUT = path.join(ROOT, 'careers-industry/inc/site-text.json');
const JS = ['careers-industry/assets/js/site.js', 'careers-industry/assets/js/guides.js', 'careers-industry/assets/js/tour.js'];
const PHP = ['careers-industry/inc/chrome.php', 'careers-industry/inc/pages.php', 'careers-industry/inc/blocks.php'];

/* Read one JS expression starting at i; returns end index (exclusive) at the next top-level ',' or ')'. */
function exprEnd(s, i) {
  let depth = 0;
  for (; i < s.length; i++) {
    const c = s[i];
    if (c === "'" || c === '"' || c === '`') { const q = c; i++; while (i < s.length && s[i] !== q) i += s[i] === '\\' ? 2 : 1; continue; }
    if ('([{'.includes(c)) depth++;
    else if (')]}'.includes(c)) { if (depth === 0) return i; depth--; }
    else if (c === ',' && depth === 0) return i;
  }
  throw new Error('Unclosed call');
}
const evalLit = (src, where) => { try { return Function('"use strict";return (' + src + ');')(); } catch (e) { throw new Error(where + ': not a plain value: ' + src.slice(0, 80)); } };

const fields = [], seen = new Map();
function add(k, d, m, where) {
  if (!/^[^|]+\|.+$/.test(k)) throw new Error(where + ': key needs "Group|Label": ' + k);
  if (seen.has(k)) {
    if (JSON.stringify(seen.get(k)) !== JSON.stringify(d)) throw new Error(where + ': "' + k + '" is used twice with different defaults');
    return;
  }
  seen.set(k, d);
  const f = { k, d }; if (m !== undefined) f.m = m; fields.push(f);
}

/* guides.js is read where the guides used to sit in site.js (its GUIDES note), so the fields keep their order. */
/* The pages' sections (assets/js/sections/*.js, 1.27.0) are read where they used to sit (the SEC_API note), in the
   order inc/sections.php lists them. */
const SOURCES = [];
{
  const site = fs.readFileSync(path.join(ROOT, JS[0]), 'utf8'), guides = fs.readFileSync(path.join(ROOT, JS[1]), 'utf8');
  const at = site.indexOf('/* ================= GUIDES');
  if (at < 0) throw new Error(JS[0] + ': the GUIDES note is missing');
  const sat = site.indexOf("/* The pages' sections live in assets/js/sections/");
  if (sat < 0 || sat > at) throw new Error(JS[0] + ': the sections note is missing');
  const php = fs.readFileSync(path.join(ROOT, 'careers-industry/inc/sections.php'), 'utf8');
  const list = (php.match(/const CI_SECTION_FILES = \[([\s\S]*?)\n\];/) || [])[1];
  if (!list) throw new Error('inc/sections.php: CI_SECTION_FILES is missing');
  const files = [...list.matchAll(/^\t'([a-z-]+)'\s*=>/gm)].map((x) => 'careers-industry/assets/js/sections/' + x[1] + '.js');
  const lines = (s) => s.split('\n').length - 1;
  SOURCES.push([JS[0], site.slice(0, sat), 0]);
  files.forEach((f) => { JS.push(f); SOURCES.push([f, fs.readFileSync(path.join(ROOT, f), 'utf8'), 0]); });
  SOURCES.push([JS[0], site.slice(sat, at), lines(site.slice(0, sat))], [JS[1], guides, 0], [JS[0], site.slice(at), lines(site.slice(0, at))]);
  SOURCES.push([JS[2], fs.readFileSync(path.join(ROOT, JS[2]), 'utf8'), 0]); // the Site tour's wording, after the pages' and the guides'
}
for (const [rel, s, off] of SOURCES) {
  const re = /(^|[^\w$.])(T[DR]?)\(\s*['"]/g; let m; // a key in single or double quotes
  while ((m = re.exec(s))) {
    let i = m.index + m[0].length - 1; const args = [];
    const line = off + s.slice(0, i).split('\n').length, where = rel + ':' + line;
    while (true) { const e = exprEnd(s, i); args.push(s.slice(i, e).trim()); if (s[e] === ')') { re.lastIndex = e; break; } i = e + 1; }
    const k = evalLit(args[0], where), d = evalLit(args[1], where), meta = args[2] ? evalLit(args[2], where) : undefined;
    if (m[2] !== 'TD' && typeof d !== 'string') throw new Error(where + ': T() default must be text');
    add(k, d, meta, where);
  }
}
// the portfolio guide's other examples (1.17.0), in the list right after the Product Design one, where they used to be
{
  const ex = JSON.parse(fs.readFileSync(path.join(ROOT, 'careers-industry/assets/data/pg-examples.json'), 'utf8')).types || [];
  const at = fields.findIndex((f) => f.k === 'Portfolio guide|Product Design example');
  const more = [];
  ex.forEach((x) => { if (seen.has(x.key)) throw new Error('pg-examples.json: "' + x.key + '" is also in the code'); seen.set(x.key, x.ex); more.push({ k: x.key, d: x.ex }); });
  fields.splice(at < 0 ? fields.length : at + 1, 0, ...more);
}
const unq = (x) => x.replace(/\\(['\\])/g, '$1');
for (const rel of PHP) {
  const p = path.join(ROOT, rel); if (!fs.existsSync(p)) continue;
  const s = fs.readFileSync(p, 'utf8');
  const re = /ci_t\(\s*'((?:[^'\\]|\\.)*)'\s*,\s*'((?:[^'\\]|\\.)*)'\s*\)/g; let m;
  while ((m = re.exec(s))) add(unq(m[1]), unq(m[2]), undefined, rel + ':' + s.slice(0, m.index).split('\n').length);
}

/* Sections (each a block in the editor) and the wording each one uses, for page migration. */
const SJ = fs.readFileSync(path.join(ROOT, JS[0]), 'utf8');
const SALL = SOURCES.filter((x) => x[0] !== JS[1]).map((x) => x[1]).join('\n'); // site.js with the section files where they sat
const sections = [...SALL.matchAll(/SECTION\('([a-z-]+\.[a-z-]+)', '((?:[^'\\]|\\.)*)'/g)].map((m) => [m[1], evalLit("'" + m[2] + "'", 'SECTION')]);
const ki = SJ.indexOf('var SEC_KEYS = '); let sectionKeys = {};
if (ki > -1) { const a = ki + 'var SEC_KEYS = '.length; sectionKeys = evalLit(SJ.slice(a, SJ.indexOf('\n  };', a) + 4), 'SEC_KEYS'); }
const json = JSON.stringify({ note: 'Generated by tools/site-text.js from the defaults in the code. Do not edit by hand.', sections, sectionKeys, fields }, null, 1) + '\n';
if (process.argv.includes('--check')) {
  const cur = fs.existsSync(OUT) ? fs.readFileSync(OUT, 'utf8') : '';
  if (cur !== json) { console.error('careers-industry/inc/site-text.json is out of date. Run: node tools/site-text.js'); process.exit(1); }
  console.log('site-text.json is up to date (' + fields.length + ' fields).');
} else { fs.writeFileSync(OUT, json); console.log('Wrote ' + fields.length + ' fields to ' + path.relative(ROOT, OUT)); }
