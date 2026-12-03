import { describe, it, expect } from 'vitest';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { getUnit, getCode, checkStep, codebasePath } from '../../src/lib/source.mjs';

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
    expect(codebasePath('careers-industry/inc/site-text.json')).toBe('/codebase/careers-industry/inc/site-text/');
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
