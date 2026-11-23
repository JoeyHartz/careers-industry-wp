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
 * callback only writes it).
 *
 * Kept, because removing it could drop something else: a local whose initializer or any value written to it
 * contains a call anywhere in it (`var x = f();`, `x = a ? f() : '';`, `'' + A.track()`), other than the calls in
 * PURE, which only compute text from their arguments (the wording and escaping helpers, and array and string methods
 * that return a new value); and one whose initializer or written value also writes another name (`c = y = …`).
 * --check and write mode decide alike (the same prune()), and --check first runs SELF_TEST, the cases above.
 * Each removal is listed; read them before committing.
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
// calls that only compute a value from their arguments: called bare (esc(x)) or as a member (A.esc(x), list.map(fn))
const PURE = new Set(['T', 'TD', 'TR', 'esc', 'attr', 'art', 'map', 'join', 'filter', 'slice', 'concat', 'replace', 'toLowerCase', 'toUpperCase', 'trim', 'padStart', 'String']);

/** The identifier a write lands on: x for x, x[k] and x.a.b. */
function root(t) { while (t.type === 'MemberExpression') t = t.object; return t.type === 'Identifier' ? t.name : null; }
/** A write to name: an assignment or update whose target is name or a member of it. */
function writes(n, name) {
  return (n.type === 'AssignmentExpression' && root(n.left) === name) || (n.type === 'UpdateExpression' && root(n.argument) === name);
}
/** Whether an expression could do more than compute a value: a call outside PURE, a `new`, or a write to any name. */
function effects(n) {
  let e = false;
  if (n) walk.full(n, (x) => {
    if (x.type === 'NewExpression' || x.type === 'AssignmentExpression' || x.type === 'UpdateExpression') e = true;
    if (x.type === 'CallExpression') {
      const c = x.callee, nm = c.type === 'Identifier' ? c.name : c.type === 'MemberExpression' && !c.computed ? c.property.name : '';
      if (!PURE.has(nm)) e = true;
    }
  });
  return e;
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
/** Whether a statement does nothing but write name: x = …;  if (…) x = …;  { … }  ….forEach(function (…) { … }); no value written may have effects(). */
function onlyWrites(st, name) {
  if (st.type === 'BlockStatement') return st.body.length > 0 && st.body.every((x) => onlyWrites(x, name));
  if (st.type === 'IfStatement') return !st.alternate && !effects(st.test) && onlyWrites(st.consequent, name);
  if (st.type !== 'ExpressionStatement') return false;
  const e = st.expression;
  if (writes(e, name)) {
    const target = e.type === 'AssignmentExpression' ? e.left : e.argument;
    return !effects(target.type === 'MemberExpression' ? target : null) && !effects(e.type === 'AssignmentExpression' ? e.right : null);
  }
  if (e.type === 'CallExpression' && e.callee.type === 'MemberExpression' && !e.callee.computed && e.callee.property.name === 'forEach' && !effects(e.callee.object) && e.arguments.length === 1) {
    const f = e.arguments[0];
    return (f.type === 'FunctionExpression' || f.type === 'ArrowFunctionExpression') && f.body.type === 'BlockStatement' && onlyWrites(f.body, name);
  }
  return false;
}
const mentions = (n, name) => { let c = false; walk.full(n, (x) => { if (x.type === 'Identifier' && x.name === name) c = true; }); return c; };
/** The statements directly in the body, other than the declaration, that mention name. */
function writesOf(body, name) { return body.body.filter((st) => st.type !== 'VariableDeclaration' || !st.declarations.some((d) => d.id.type === 'Identifier' && d.id.name === name)).filter((st) => mentions(st, name)); }
/** A local can go when nothing reads it, its initializer has no effects(), and every other statement that mentions it only writes it. */
function removable(body, d) {
  const name = d.id.name;
  return !effects(d.init) && reads(body, name, d.id) === 0 && writesOf(body, name).every((w) => onlyWrites(w, name));
}

/** One file's source with its renderers' unused locals removed: { src, removed, found }. */
function prune(src, rel) {
  const removed = [];
  let found = 0; // renderers seen, so a check that finds none fails instead of passing vacuously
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
      for (const st of fn.body.body) {
        if (st.type !== 'VariableDeclaration') continue;
        const kept = st.declarations.filter((d) => d.id.type !== 'Identifier' || !removable(fn.body, d));
        if (kept.length === st.declarations.length) continue;
        st.declarations.filter((d) => !kept.includes(d)).forEach((d) => {
          removed.push(rel + ': ' + d.id.name);
          writesOf(fn.body, d.id.name).forEach((w) => { removed.push(rel + ':   with ' + src.slice(w.start, w.end).slice(0, 90).replace(/\s+/g, ' ') + (w.end - w.start > 90 ? '…' : '')); cuts.push(line(w)); });
        });
        cuts.push(kept.length ? [st.start, st.end, st.kind + ' ' + kept.map((d) => src.slice(d.start, d.end)).join(', ') + ';'] : line(st));
      }
    });
    if (!cuts.length) break;
    cuts.sort((x, y) => y[0] - x[0]).forEach(([a, b, t]) => { src = src.slice(0, a) + t + src.slice(b); });
  }
  return { src, removed, found };
}

// what is kept and what goes, run before every --check
const SELF_TEST = `SECTION('t.a', 'T', function () {
  var a = '' + A.track('a');
  var b = ''; b = A.ok ? A.track('b') : '';
  var c, y; c = y = A.track('c');
  var g = 0; g = A.n.push(1);
  var e = 0; A.log(function () { e = 1; });
  var k = { k: 1 };
  var d = 1; d += 1;
  var f = 0; f++;
  var h = {}; A.L.forEach(function (x) { h[x] = (h[x] || 0) + 1; });
  var s = ''; if (A.on) s = '<p>' + esc(T('t|x', 'X')) + A.L.map(function (x) { return esc(x); }).join('') + '</p>';
  return y + k.k;
});`;
function selfTest() {
  const out = prune(SELF_TEST, 'self-test').removed.filter((r) => !r.includes(':   with ')).map((r) => r.split(': ')[1]).sort().join(',');
  if (out !== 'd,f,h,s') { console.error('prune-sections.js self-test: removed ' + (out || 'nothing') + ', expected d,f,h,s'); process.exit(1); }
}

if (check) selfTest();
const removed = [];
let found = 0;
for (const FILE of FILES) {
  const rel = path.relative(path.join(__dirname, '..'), FILE);
  const r = prune(fs.readFileSync(FILE, 'utf8'), rel);
  removed.push(...r.removed); found += r.found;
  if (!check && r.removed.length) fs.writeFileSync(FILE, r.src);
}

if (found < 60) { console.error('Found only ' + found + ' section renderers in ' + FILES.length + ' files: has their layout changed?'); process.exit(1); }
if (check) {
  if (removed.length) { console.error('Unused locals in section renderers:\n  ' + removed.join('\n  ') + '\nRun: node tools/prune-sections.js'); process.exit(1); }
  console.log('Section renderers (' + found + ' in ' + FILES.length + ' files) have no unused locals.');
} else {
  console.log('Removed ' + removed.filter((r) => !r.includes(':   with ')).length + ' unused locals' + (removed.length ? ':\n  ' + removed.join('\n  ') : '.'));
}
