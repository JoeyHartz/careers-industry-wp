#!/usr/bin/env node
/*
 * Removes local variables that a section renderer never reads, from every SECTION('page.id', …, function () { … })
 * in careers-industry/assets/js/site.js and assets/js/sections/*.js (where the pages' sections live since 1.27.0). Many renderers once carried copies of their siblings' locals (each credit
 * section built the facts, checks, steps and FAQ markup, then returned only one), which cost bytes and work on
 * every draw. Run after editing renderers:
 *
 *   npm ci && node tools/prune-sections.js        (writes the files, lists what it removed)
 *   node tools/prune-sections.js --check          (exit 1 if anything would be removed; CI runs this)
 *
 * Only `var` declarations directly in a renderer's body are touched, and only when nothing else in that body reads
 * them (repeated until nothing more goes, since one removal can leave another unused).
 */
const fs = require('fs');
const path = require('path');
const acorn = require('acorn');
const walk = require('acorn-walk');

const JS = path.join(__dirname, '..', 'careers-industry', 'assets', 'js');
const SECS = path.join(JS, 'sections');
const FILES = [path.join(JS, 'site.js')].concat(
  fs.readdirSync(SECS).filter((f) => f.endsWith('.js') && !f.endsWith('.min.js')).sort().map((f) => path.join(SECS, f))
);
const check = process.argv.includes('--check');
const removed = [];
let found = 0; // renderers seen, so a check that finds none fails instead of passing vacuously

for (const FILE of FILES) {
  let src = fs.readFileSync(FILE, 'utf8');
  const rel = path.relative(path.join(__dirname, '..'), FILE);

  for (let pass = 0; pass < 10; pass++) {
    const ast = acorn.parse(src, { ecmaVersion: 2020 });
    const cuts = []; // [start, end, text]
    walk.full(ast, (n) => {
      if (n.type !== 'CallExpression' || n.callee.type !== 'Identifier' || n.callee.name !== 'SECTION') return;
      const fn = n.arguments[2];
      if (!fn || fn.type !== 'FunctionExpression') return;
      if (pass === 0) found++;
      const reads = (name, except) => {
        let c = 0;
        walk.full(fn.body, (x) => { if (x.type === 'Identifier' && x.name === name && !(x.start >= except.start && x.end <= except.end)) c++; });
        return c;
      };
      for (const st of fn.body.body) {
        if (st.type !== 'VariableDeclaration') continue;
        const keep = st.declarations.filter((d) => d.id.type !== 'Identifier' || reads(d.id.name, d.id) > 0);
        if (keep.length === st.declarations.length) continue;
        st.declarations.filter((d) => !keep.includes(d)).forEach((d) => removed.push(rel + ': ' + d.id.name));
        if (!keep.length) {
          // the whole statement, with the line it sits on
          let a = st.start, b = st.end;
          while (a > 0 && (src[a - 1] === ' ' || src[a - 1] === '\t')) a--;
          if (src[b] === '\n') b++;
          cuts.push([a, b, '']);
        } else {
          cuts.push([st.start, st.end, st.kind + ' ' + keep.map((d) => src.slice(d.start, d.end)).join(', ') + ';']);
        }
      }
    });
    if (!cuts.length) break;
    cuts.sort((x, y) => y[0] - x[0]).forEach(([a, b, t]) => { src = src.slice(0, a) + t + src.slice(b); });
  }
  if (!check) fs.writeFileSync(FILE, src);
}

if (found < 60) { console.error('Found only ' + found + ' section renderers in ' + FILES.length + ' files: has their layout changed?'); process.exit(1); }
if (check) {
  if (removed.length) { console.error('Unused locals in section renderers: ' + removed.join(', ') + '\nRun: node tools/prune-sections.js'); process.exit(1); }
  console.log('Section renderers (' + found + ' in ' + FILES.length + ' files) have no unused locals.');
} else {
  console.log('Removed ' + removed.length + ' unused locals: ' + removed.join(', '));
}
