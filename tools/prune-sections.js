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
 * them (repeated until nothing more goes, since one removal can leave another unused). Writing a local is not reading
 * it: `x = …`, `x[k] = (x[k] || 0) + 1` and the like feed only x, and a property named x is not x. A write-only local
 * goes with the statements in the body that do nothing but write it (`x = …;`, `if (…) x = …;`, a `….forEach()` whose
 * callback only writes it). A local is kept when its initializer, or a value written to it, is a call (`var x = f();`):
 * the call may matter for what else it does. Each removal is listed; read them before committing.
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

/** The identifier a write lands on: x for x, x[k] and x.a.b. */
function root(t) { while (t.type === 'MemberExpression') t = t.object; return t.type === 'Identifier' ? t.name : null; }
/** A write to name: an assignment or update whose target is name or a member of it. */
function writes(n, name) {
  return (n.type === 'AssignmentExpression' && root(n.left) === name) || (n.type === 'UpdateExpression' && root(n.argument) === name);
}
/** How often the body reads name: not as a property name, an object key, or inside a write to name (its target or the value it is fed). */
function reads(body, name, except) {
  let c = 0;
  walk.fullAncestor(body, (x, _s, anc) => {
    if (x.type !== 'Identifier' || x.name !== name || (x.start >= except.start && x.end <= except.end)) return;
    const p = anc[anc.length - 2];
    if (p && p.type === 'MemberExpression' && p.property === x && !p.computed) return;
    if (p && (p.type === 'Property' || p.type === 'MethodDefinition') && p.key === x && !p.computed && !p.shorthand) return;
    if (anc.some((a) => writes(a, name))) return;
    c++;
  });
  return c;
}
/** Whether a statement does nothing but write name: x = …;  if (…) x = …;  { … }  ….forEach(function (…) { … }), with no call but in the values written. */
function onlyWrites(st, name) {
  const calls = (n) => { let c = false; if (n) walk.full(n, (x) => { if (x.type === 'CallExpression' || x.type === 'NewExpression') c = true; }); return c; };
  if (st.type === 'BlockStatement') return st.body.length > 0 && st.body.every((x) => onlyWrites(x, name));
  if (st.type === 'IfStatement') return !st.alternate && !calls(st.test) && onlyWrites(st.consequent, name);
  if (st.type !== 'ExpressionStatement') return false;
  const e = st.expression;
  if (writes(e, name)) return !calls(e.type === 'AssignmentExpression' ? e.left : e.argument);
  if (e.type === 'CallExpression' && e.callee.type === 'MemberExpression' && !e.callee.computed && e.callee.property.name === 'forEach' && !calls(e.callee.object) && e.arguments.length === 1) {
    const f = e.arguments[0];
    return (f.type === 'FunctionExpression' || f.type === 'ArrowFunctionExpression') && f.body.type === 'BlockStatement' && onlyWrites(f.body, name);
  }
  return false;
}
const mentions = (n, name) => { let c = false; walk.full(n, (x) => { if (x.type === 'Identifier' && x.name === name) c = true; }); return c; };
/** The statements directly in the body, other than the declaration, that mention name. */
function writesOf(body, name) { return body.body.filter((st) => st.type !== 'VariableDeclaration' || !st.declarations.some((d) => d.id.type === 'Identifier' && d.id.name === name)).filter((st) => mentions(st, name)); }
const isCall = (n) => n && (n.type === 'CallExpression' || n.type === 'NewExpression');
/** A local can go when nothing reads it, its initializer is not a call, and every other statement that mentions it only writes it (and never with a call's value). */
function removable(body, d) {
  const name = d.id.name;
  if (isCall(d.init) || reads(body, name, d.id) > 0) return false;
  const ws = writesOf(body, name);
  if (!ws.every((w) => onlyWrites(w, name))) return false;
  let fedByCall = false;
  ws.forEach((w) => walk.full(w, (x) => { if (x.type === 'AssignmentExpression' && root(x.left) === name && isCall(x.right)) fedByCall = true; }));
  return !fedByCall;
}

for (const FILE of FILES) {
  let src = fs.readFileSync(FILE, 'utf8');
  const rel = path.relative(path.join(__dirname, '..'), FILE);

  for (let pass = 0; pass < 10; pass++) {
    const ast = acorn.parse(src, { ecmaVersion: 2020 });
    const cuts = []; // [start, end, text]
    const line = (st) => { // the whole statement, with the line it sits on when nothing else is on it
      let a = st.start, b = st.end;
      while (a > 0 && (src[a - 1] === ' ' || src[a - 1] === '\t')) a--;
      if (src[b] === '\n') b++;
      return [a, b, ''];
    };
    walk.full(ast, (n) => {
      if (n.type !== 'CallExpression' || n.callee.type !== 'Identifier' || n.callee.name !== 'SECTION') return;
      const fn = n.arguments[2];
      if (!fn || fn.type !== 'FunctionExpression') return;
      if (pass === 0) found++;
      const local = (st) => st.declarations.filter((d) => d.id.type === 'Identifier').map((d) => d.id.name);
      const keep = (st) => st.declarations.filter((d) => d.id.type !== 'Identifier' || !removable(fn.body, d));
      for (const st of fn.body.body) {
        if (st.type !== 'VariableDeclaration' || !local(st).length) continue;
        const kept = keep(st);
        if (kept.length === st.declarations.length) continue;
        st.declarations.filter((d) => !kept.includes(d)).forEach((d) => {
          removed.push(rel + ': ' + d.id.name);
          writesOf(fn.body, d.id.name).forEach((w) => { removed.push(rel + ':   with ' + src.slice(w.start, w.end).slice(0, 90).replace(/\s+/g, ' ') + (w.end - w.start > 90 ? '…' : '')); cuts.push(line(w)); });
        });
        if (!kept.length) {
          cuts.push(line(st));
        } else {
          cuts.push([st.start, st.end, st.kind + ' ' + kept.map((d) => src.slice(d.start, d.end)).join(', ') + ';']);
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
  if (removed.length) { console.error('Unused locals in section renderers:\n  ' + removed.join('\n  ') + '\nRun: node tools/prune-sections.js'); process.exit(1); }
  console.log('Section renderers (' + found + ' in ' + FILES.length + ' files) have no unused locals.');
} else {
  console.log('Removed ' + removed.filter((r) => !r.includes(':   with ')).length + ' unused locals:\n  ' + removed.join('\n  '));
}
