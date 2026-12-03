import { describe, it, expect } from 'vitest';
import { existsSync, readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { getUnit, getCode, checkStep, codebasePath } from '../../src/lib/source.mjs';
import index from '../../src/generated/source-index.json' with { type: 'json' };

const RULES = 'careers-industry-core/inc/events/rules.php';
const repoFile = (p) => readFileSync(fileURLToPath(new URL(`../../../../${p}`, import.meta.url)), 'utf8');

describe('source', () => {
  it("getCode returns cic_event_slug's lines from rules.php", () => {
    const unit = getUnit(RULES, 'cic_event_slug');
    const lines = repoFile(RULES).split('\n');
    const got = getCode(RULES, 'cic_event_slug');
    expect(got.lang).toBe('php');
    expect(got.start).toBe(unit.start);
    expect(got.end).toBe(unit.end);
    expect(got.code).toBe(lines.slice(unit.start - 1, unit.end).join('\n'));
    expect(got.code.startsWith('function cic_event_slug(')).toBe(true);
  });

  it('getCode without a name returns the whole file', () => {
    const got = getCode(RULES);
    expect(got.start).toBe(1);
    expect(got.code).toBe(repoFile(RULES).replace(/\n$/, ''));
  });

  it('getUnit throws naming the id for a missing function', () => {
    expect(() => getUnit(RULES, 'no_such_function')).toThrow(
      `${RULES}#no_such_function is not in the source index (renamed or removed?)`,
    );
    expect(() => getCode(RULES, 'no_such_function')).toThrow(`${RULES}#no_such_function is not in the source index`);
  });

  it('step range validation throws with the message above for lines="1-9999"', () => {
    const unit = getUnit(RULES, 'cic_event_slug');
    const n = unit.end - unit.start + 1;
    expect(() => checkStep(RULES, 'cic_event_slug', '1-9999')).toThrow(
      `Walkthrough ${RULES}#cic_event_slug: step "1-9999" is outside the function's ${n} lines`,
    );
    expect(checkStep(RULES, 'cic_event_slug', '2')).toEqual([2, 2]);
    expect(checkStep(RULES, 'cic_event_slug', `1-${n}`)).toEqual([1, n]);
    expect(() => checkStep(RULES, 'cic_event_slug', '0')).toThrow('is outside the function');
  });
});

describe('codebasePath', () => {
  it('gives the id Starlight gives the page (github-slugger per segment)', () => {
    expect(codebasePath('careers-industry/assets/js/sections/event-pages.js')).toBe('/codebase/careers-industry/assets/js/sections/event-pages/');
    expect(codebasePath('careers-industry/inc/event-page.php')).toBe('/codebase/careers-industry/inc/event-page/');
  });
  it('keeps the extension when another file in the same folder shares the name (site-text.json and site-text.php)', () => {
    expect(codebasePath('careers-industry/inc/site-text.json')).toBe('/codebase/careers-industry/inc/site-text-json/');
    expect(codebasePath('careers-industry/inc/site-text.php')).toBe('/codebase/careers-industry/inc/site-text-php/');
    expect(codebasePath('careers-industry-core/assets/admin.css')).toBe('/codebase/careers-industry-core/assets/admin-css/');
    expect(codebasePath('careers-industry-core/assets/admin.js')).toBe('/codebase/careers-industry-core/assets/admin-js/');
    expect(codebasePath('careers-industry/inc/guide-layout.md')).toBe('/codebase/careers-industry/inc/guide-layout-md/');
    expect(codebasePath('careers-industry/inc/guide-layout.php')).toBe('/codebase/careers-industry/inc/guide-layout-php/');
  });
  it('decides a clash from the list of files it is given (the index by default)', () => {
    expect(codebasePath('a/b.js', ['a/b.js'])).toBe('/codebase/checking-and-shipping/a/b/');
    expect(codebasePath('a/b.js', ['a/b.js', 'a/B.css'])).toBe('/codebase/checking-and-shipping/a/b-js/');
    expect(codebasePath('a/b.js', ['a/b.js', 'c/b.css'])).toBe('/codebase/checking-and-shipping/a/b/');
  });
  it('gives a file named index the page index-<ext>, since <dir>/index belongs to the folder', () => {
    expect(codebasePath('careers-industry/templates/index.html')).toBe('/codebase/careers-industry/templates/index-html/');
    expect(codebasePath('tests/e2e/index.js')).toBe('/codebase/checking-and-shipping/tests/e2e/index-js/');
  });
  it('puts theme and plugin files under /codebase/<path>/', () => {
    expect(codebasePath('careers-industry-core/inc/events/rules.php')).toBe('/codebase/careers-industry-core/inc/events/rules/');
    expect(codebasePath('careers-industry/style.css')).toBe('/codebase/careers-industry/style/');
  });
  it('puts everything else under checking-and-shipping, dropping a leading dot from each segment', () => {
    expect(codebasePath('.github/workflows/ci.yml')).toBe('/codebase/checking-and-shipping/github/workflows/ci/');
    expect(codebasePath('.gitignore')).toBe('/codebase/checking-and-shipping/gitignore/');
    expect(codebasePath('.phpcs.xml.dist')).toBe('/codebase/checking-and-shipping/phpcsxml/');
    expect(codebasePath('tests/e2e/helpers.js')).toBe('/codebase/checking-and-shipping/tests/e2e/helpers/');
    expect(codebasePath('VERSION')).toBe('/codebase/checking-and-shipping/version/');
    expect(codebasePath('tests/e2e/playwright.config.js')).toBe('/codebase/checking-and-shipping/tests/e2e/playwrightconfig/');
  });
});

describe('codebasePath over the real index', () => {
  const paths = index.files.map((f) => f.path);
  const addr = new Map(paths.map((p) => [p, codebasePath(p)]));

  it('gives every file its own address', () => {
    const seen = new Map();
    for (const [p, a] of addr) {
      expect(seen.has(a) ? `${p} and ${seen.get(a)} both get ${a}` : '').toBe('');
      seen.set(a, p);
    }
  });

  it("puts no file at another folder's address unless that folder's overview is overview.mdx", () => {
    const docs = fileURLToPath(new URL('../../src/content/docs/', import.meta.url));
    const folders = new Set(paths.flatMap((p) => p.split('/').slice(0, -1).map((_, i, a) => a.slice(0, i + 1).join('/'))));
    for (const folder of folders) {
      // a folder's address is what its index.mdx would get: the same rule as a file's, with no extension to drop
      const folderAddr = codebasePath(`${folder}/x`, []).replace(/x\/$/, '');
      const clash = paths.find((p) => addr.get(p) === folderAddr);
      if (!clash) continue;
      const page = `${docs}${folderAddr.slice(1)}index.mdx`;
      expect(existsSync(page) ? `${clash} and the folder ${folder} both get ${folderAddr}: use overview.mdx` : '').toBe('');
    }
  });
});
