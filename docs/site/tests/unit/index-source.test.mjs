import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';
import { describe, expect, it } from 'vitest';
import { listUnits } from '../../scripts/index-source.mjs';
import { unitHash } from '../../scripts/units/hash.mjs';
import { buildIndex } from '../../scripts/index-source.mjs';

const here = dirname(fileURLToPath(import.meta.url));
const fx = (name) => readFileSync(resolve(here, '../fixtures/units', name), 'utf8');
const brief = (units) => units.map((u) => [u.name, u.kind, u.start, u.end]);

describe('listUnits', () => {
  it('php: functions and Class::method with line ranges', () => {
    const units = listUnits('x/sample.php', fx('sample.php'));
    expect(brief(units)).toEqual([
      ['top_level', 'function', 2, 4],
      ['Greeter::hello', 'method', 7, 12],
      ['Greeter::todo', 'method', 14, 14],
      ['Greeter::make', 'method', 16, 18],
      ['after_class', 'function', 25, 27],
    ]);
    expect(units[0].id).toBe('x/sample.php#top_level');
    expect(units[0].file).toBe('x/sample.php');
    expect(units[0].lang).toBe('php');
  });

  it('php: a closure in a variable is not a unit', () => {
    const names = listUnits('s.php', fx('sample.php')).map((u) => u.name);
    expect(names).toHaveLength(5);
    expect(names.some((n) => /closure/.test(n))).toBe(false);
  });

  it('js: nested names are qualified (outer.inner), A.expoMe and object-property functions count, an anonymous callback does not', () => {
    const names = listUnits('s.js', fx('sample.js')).map((u) => u.name);
    expect(names).toContain('a.render');
    expect(names).toContain('b.render');
    expect(names).toContain('A.expoMe');
    expect(names).toContain('run');
    expect(names).toContain('go');
    expect(names).toContain('arrow');
    expect(names).toContain('arrowTop');
    expect(names).toContain('Box.open');
    // two anonymous callbacks (forEach, map) must not appear
    expect(names).toHaveLength(10 + 7);
  });

  it('js: the same name in two scopes gives two ids', () => {
    const text = 'function a(){ function render(){} } function b(){ function render(){} }';
    const ids = listUnits('t.js', text).map((u) => u.id);
    expect(ids).toEqual(['t.js#a', 't.js#a.render', 't.js#b', 't.js#b.render']);
  });

  it('js: object-literal-as-argument properties are not units; named/returned objects are; repeats get ~2', () => {
    const names = listUnits('s.js', fx('sample.js')).map((u) => u.name);
    const view = names.filter((n) => n.startsWith('view'));
    expect(view).toEqual(['view', 'view.inner', 'view.onClick', 'view.onSave']);
    expect(names.filter((n) => n.startsWith('dup'))).toEqual(['dup', 'dup.go', 'dup.go~2']);
  });

  it('js: a parse failure names the file', () => {
    expect(() => listUnits('bad/file.js', 'function (')).toThrow(/bad\/file\.js/);
  });

  it('py: Class.method', () => {
    const units = listUnits('s.py', fx('sample.py'));
    expect(brief(units)).toEqual([
      ['top', 'function', 1, 2],
      ['Thing.method', 'method', 6, 7],
      ['Thing.other', 'method', 9, 11],
    ]);
  });

  it('php: methods and functions named with reserved words are units', () => {
    const units = listUnits('q.php', '<?php\nclass Q { private function match(){} }\nfunction after(){}\n$f = function () {};\n');
    expect(units.map((u) => u.name)).toEqual(['Q::match', 'after']);
  });

  it('yml: malformed YAML fails naming the file', () => {
    expect(() => listUnits('bad/ci.yml', 'jobs:\n  a: [1, 2\n  b: : :\n')).toThrow(/Cannot parse bad\/ci\.yml/);
  });

  it('sh: name() { functions', () => {
    const units = listUnits('s.sh', fx('sample.sh'));
    expect(brief(units)).toEqual([
      ['helper', 'function', 2, 4],
      ['build_it', 'function', 10, 14],
    ]);
  });

  it('yml: jobs.<id> spans from the job key to the line before the next job', () => {
    const units = listUnits('ci.yml', fx('sample.yml'));
    expect(brief(units)).toEqual([
      ['jobs.lint', 'job', 4, 8],
      ['jobs.test', 'job', 9, 12],
    ]);
  });
});

describe('unitHash', () => {
  it('ignores trailing whitespace and is 10 hex characters', () => {
    const a = unitHash(['function x() {  ', '}\t']);
    const b = unitHash(['function x() {', '}']);
    expect(a).toBe(b);
    expect(a).toMatch(/^[0-9a-f]{10}$/);
    expect(unitHash(['other'])).not.toBe(a);
  });
});

describe('scope', () => {
  it('indexes the real repository within scope', () => {
    const index = buildIndex();
    const paths = index.files.map((f) => f.path);
    expect(paths.some((p) => p.startsWith('docs/'))).toBe(false);
    expect(paths.some((p) => /(^|\/)(composer\.lock|package-lock\.json)$/.test(p))).toBe(false);
    expect(index.units.map((u) => u.id)).toContain('careers-industry-core/inc/events/rules.php#cic_event_slug');
    const woff = index.files.filter((f) => f.path.endsWith('.woff2'));
    expect(woff.length).toBeGreaterThan(0);
    expect(woff.every((f) => f.kind === 'asset')).toBe(true);
    const ids = index.units.map((u) => u.id);
    expect(new Set(ids).size).toBe(ids.length);
  });
}, 120000);
