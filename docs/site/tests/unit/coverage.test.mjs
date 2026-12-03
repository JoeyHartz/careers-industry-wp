import { execFileSync } from 'node:child_process';
import { mkdtempSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { describe, expect, it } from 'vitest';
import { checkCoverage, parsePage, formatProblems, formatSummary } from '../../scripts/coverage.mjs';
import { stampText } from '../../scripts/stamp.mjs';

const here = dirname(fileURLToPath(import.meta.url));
const fixture = readFileSync(resolve(here, '../fixtures/coverage/page.mdx'), 'utf8');

const index = {
  files: [
    { path: 'a/one.php', kind: 'code', lang: 'php', lines: 10 },
    { path: 'a/two.php', kind: 'code', lang: 'php', lines: 5 },
    { path: 'a/logo.png', kind: 'asset', lang: 'binary', lines: 0 },
  ],
  units: [
    { id: 'a/one.php#alpha', file: 'a/one.php', name: 'alpha', kind: 'function', lang: 'php', start: 1, end: 3, hash: 'aaaaaaaaaa' },
    { id: 'a/one.php#beta', file: 'a/one.php', name: 'beta', kind: 'function', lang: 'php', start: 4, end: 6, hash: 'bbbbbbbbbb' },
    { id: 'a/two.php#gamma', file: 'a/two.php', name: 'gamma', kind: 'function', lang: 'php', start: 1, end: 2, hash: 'cccccccccc' },
  ],
};
const fn = (file, name, hash) => ({ file, name, hash });
const page = (path, source, functions = [], covers = []) => ({ path, source, covers, functions });

describe('checkCoverage', () => {
  const full = [
    page('codebase/one.mdx', 'a/one.php', [fn('a/one.php', 'alpha', 'aaaaaaaaaa'), fn('a/one.php', 'beta', 'bbbbbbbbbb')], ['a/*.png']),
    page('codebase/two.mdx', 'a/two.php', [fn('a/two.php', 'gamma', 'cccccccccc')]),
  ];

  it('is complete when everything is documented', () => {
    const r = checkCoverage(index, full);
    expect(r).toMatchObject({ missingFiles: [], missingUnits: [], orphans: [], stale: [], percent: 100 });
  });

  it('a file with no page is missing', () => {
    const r = checkCoverage(index, [full[0]]);
    expect(r.missingFiles).toEqual(['a/two.php']);
    expect(r.percent).toBeLessThan(100);
  });

  it('a function with no <Function> is missing', () => {
    const r = checkCoverage(index, [page('codebase/one.mdx', 'a/one.php', [fn('a/one.php', 'alpha', 'aaaaaaaaaa')], ['a/*.png']), full[1]]);
    expect(r.missingUnits).toEqual(['a/one.php#beta']);
  });

  it('an asset matched by covers is covered', () => {
    expect(checkCoverage(index, [full[1], page('codebase/one.mdx', 'a/one.php', full[0].functions)]).missingFiles).toEqual(['a/logo.png']);
    expect(checkCoverage(index, full).missingFiles).not.toContain('a/logo.png');
  });

  it('an entry whose function was removed is an orphan', () => {
    const pages = [...full, page('codebase/three.mdx', 'a/one.php', [fn('a/one.php', 'gone', 'dddddddddd')])];
    expect(checkCoverage(index, pages).orphans).toEqual([{ page: 'codebase/three.mdx', id: 'a/one.php#gone' }]);
  });

  it('an entry whose hash differs is stale, naming the page, the file and the function', () => {
    const pages = [page('codebase/one.mdx', 'a/one.php', [fn('a/one.php', 'alpha', 'oldoldoldo'), fn('a/one.php', 'beta', 'bbbbbbbbbb')], ['a/*.png']), full[1]];
    const r = checkCoverage(index, pages);
    expect(r.stale).toEqual([{ page: 'codebase/one.mdx', id: 'a/one.php#alpha', was: 'oldoldoldo', now: 'aaaaaaaaaa' }]);
    expect(formatProblems(r, false).join('\n')).toContain(
      '::warning::stale codebase/one.mdx: a/one.php#alpha changed (was oldoldoldo, now aaaaaaaaaa)',
    );
  });

  it('the same source split across two pages counts once', () => {
    const pages = [
      page('codebase/one-a.mdx', 'a/one.php', [fn('a/one.php', 'alpha', 'aaaaaaaaaa')], ['a/*.png']),
      page('codebase/one-b.mdx', 'a/one.php', [fn('a/one.php', 'beta', 'bbbbbbbbbb')]),
      full[1],
    ];
    const r = checkCoverage(index, pages);
    expect(r.missingFiles).toEqual([]);
    expect(r.missingUnits).toEqual([]);
    expect(r.percent).toBe(100);
  });
});

describe('formatProblems order and the step summary', () => {
  // one orphan, one stale, and everything in two.php missing
  const pages = [page('codebase/one.mdx', 'a/one.php', [fn('a/one.php', 'alpha', 'oldoldoldo'), fn('a/one.php', 'gone', 'x')], ['a/*.png'])];
  const r = checkCoverage(index, pages);

  it('prints orphan and stale before missing, so they survive a cap on annotations', () => {
    const lines = formatProblems(r, false);
    expect(lines[0]).toBe('::warning::orphan codebase/one.mdx: a/one.php#gone no longer exists');
    expect(lines[1]).toBe('::warning::stale codebase/one.mdx: a/one.php#alpha changed (was oldoldoldo, now aaaaaaaaaa)');
    expect(lines.slice(2).every((l) => l.startsWith('::warning::missing '))).toBe(true);
  });

  it('formatSummary gives the percentage, the counts and every orphan and stale line', () => {
    const md = formatSummary(r, false);
    expect(md).toContain(`## Docs coverage: ${r.percent}%`);
    expect(md).toContain('| Missing files | 1 |');
    expect(md).toContain('| Missing functions | 2 |');
    expect(md).toContain('| Orphan | 1 |');
    expect(md).toContain('| Stale | 1 |');
    expect(md).toContain('- orphan codebase/one.mdx: a/one.php#gone no longer exists');
    expect(md).toContain('- stale codebase/one.mdx: a/one.php#alpha changed (was oldoldoldo, now aaaaaaaaaa)');
    expect(md).not.toContain('::warning::');
  });

  it('the CLI appends the summary to $GITHUB_STEP_SUMMARY when it is set', () => {
    const dir = mkdtempSync(resolve(tmpdir(), 'sum-'));
    const file = resolve(dir, 'summary.md');
    writeFileSync(file, 'earlier step\n');
    const r = cliRun(false, [], {}, file);
    expect(r.code).toBe(0);
    const md = readFileSync(file, 'utf8');
    expect(md.startsWith('earlier step\n')).toBe(true);
    expect(md).toContain('## Docs coverage: 0%');
  });

  it('the CLI writes no summary in --report mode', () => {
    const dir = mkdtempSync(resolve(tmpdir(), 'sum-'));
    const file = resolve(dir, 'summary.md');
    writeFileSync(file, '');
    cliRun(false, ['--report'], {}, file);
    expect(readFileSync(file, 'utf8')).toBe('');
  });
});

describe('parsePage', () => {
  it('ignores fenced and inline code and MDX comments, and reads frontmatter', () => {
    const p = parsePage('codebase/page.mdx', fixture);
    expect(p.source).toBe('a/one.php');
    expect(p.functions).toEqual([fn('a/one.php', 'alpha', 'aaaaaaaaaa'), fn('a/one.php', 'beta', 'bbbbbbbbbb')]);
  });
});

const cliRun = (strict, extra = [], pages = {}, summary) => {
    const dir = mkdtempSync(resolve(tmpdir(), 'cov-'));
    mkdirSync(resolve(dir, 'src/generated'), { recursive: true });
    mkdirSync(resolve(dir, 'src/content/docs/codebase'), { recursive: true });
    writeFileSync(resolve(dir, 'src/generated/source-index.json'), JSON.stringify(index));
    writeFileSync(resolve(dir, 'coverage.config.json'), typeof strict === 'string' && strict.startsWith('RAW:') ? strict.slice(4) : JSON.stringify({ strict }));
    for (const [n, t] of Object.entries(pages)) writeFileSync(resolve(dir, 'src/content/docs/codebase', n), t);
    const script = resolve(here, '../../scripts/coverage.mjs');
    try {
      // never the real GitHub step summary of the run these tests are part of
      const env = { ...process.env };
      delete env.GITHUB_STEP_SUMMARY;
      if (summary) env.GITHUB_STEP_SUMMARY = summary;
      const out = execFileSync('node', [script, '--site', dir, ...extra], { encoding: 'utf8', env });
      return { code: 0, out, dir };
    } catch (e) {
      return { code: e.status, out: String(e.stdout), err: String(e.stderr), dir };
    }
};

describe('CLI exit codes', () => {
  const run = cliRun;

  it('strict:false exits 0 with ::warning lines; strict:true exits 1 with ::error lines', () => {
    const soft = run(false);
    expect(soft.code).toBe(0);
    expect(soft.out).toContain('::warning::missing file a/one.php');
    expect(soft.out).toContain('coverage: 0% of');
    const hard = run(true);
    expect(hard.code).toBe(1);
    expect(hard.out).toContain('::error::missing file a/one.php');
  });
});

describe('CLI report mode and errors', () => {
  const run = (...a) => cliRun(...a);
  it('--report exits 0, prints only the summary and writes coverage.json even when strict', () => {
    const r = run(true, ['--report']);
    expect(r.code).toBe(0);
    expect(r.out.trim().split('\n')).toEqual([expect.stringMatching(/^coverage: 0% of/)]);
    expect(JSON.parse(readFileSync(resolve(r.dir, 'src/generated/coverage.json'), 'utf8')).strict).toBe(true);
  });
  it('a non-boolean strict fails with a clear message', () => {
    const r = run('RAW:{"strict":"yes"}');
    expect(r.code).toBe(1);
    expect(r.err).toContain('"strict" must be true or false');
  });
  it('bad frontmatter names the page', () => {
    const r = run(false, [], { 'bad.mdx': '---\ntitle: [oops\n---\n' });
    expect(r.code).toBe(1);
    expect(r.err).toContain('codebase/bad.mdx');
  });
});

describe('stampText', () => {
  it('updates only hash attributes and leaves the rest of the file byte for byte', () => {
    const out = stampText(fixture, index);
    const expected = fixture.replace('hash="aaaaaaaaaa"', 'hash="aaaaaaaaaa"');
    expect(out).toBe(expected); // already current
    const stale = fixture.replace('hash="aaaaaaaaaa"', 'hash="zzzzzzzzzz"').replace('hash="bbbbbbbbbb"', 'hash="yyyyyyyyyy"');
    expect(stampText(stale, index)).toBe(fixture);
  });

  it('leaves fenced and inline examples alone', () => {
    const withIndex = { ...index, units: [{ ...index.units[0], name: 'fenced', id: 'a/one.php#fenced', hash: 'ffffffffff' }, ...index.units] };
    const out = stampText(fixture, withIndex);
    expect(out).toContain('name="fenced" hash="1111111111"');
    expect(out).toContain('name="inline" hash="0000000000"');
  });
});
