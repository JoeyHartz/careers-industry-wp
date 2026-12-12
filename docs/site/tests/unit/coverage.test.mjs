import { execFileSync } from 'node:child_process';
import { mkdtempSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { describe, expect, it } from 'vitest';
import { checkCoverage, checkExtras, checkLearn, checkMdx, parsePage, formatProblems, formatSummary } from '../../scripts/coverage.mjs';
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

describe('facts and code notes (warnings only)', () => {
  // alpha is documented and has facts; beta is documented without; gamma is not documented at all
  const pages = [page('codebase/one.mdx', 'a/one.php', [fn('a/one.php', 'alpha', 'aaaaaaaaaa'), fn('a/one.php', 'beta', 'bbbbbbbbbb')], ['a/*.png'])];
  const extras = {
    facts: new Map([['a/one.php#alpha', {}]]),
    orphanFacts: ['a/one.php#gone'],
    orphanNotes: [{ id: 'old-note', unit: 'a/two.php#removed' }],
    staleNotes: [{ id: 'moved-note', unit: 'a/one.php#alpha', was: '0000000000', now: 'aaaaaaaaaa' }],
  };
  const base = checkCoverage(index, pages);
  const r = { ...base, ...checkExtras(base, extras) };

  it('a documented function with no facts entry is no-facts; an undocumented one is only missing', () => {
    expect(r.noFacts).toEqual(['a/one.php#beta']);
  });

  it('prints stale notes (an error when strict) and orphans (always warnings) before missing, and no-facts last', () => {
    for (const strict of [false, true]) {
      const lines = formatProblems(r, strict);
      expect(lines.slice(0, 3)).toEqual([
        `${strict ? '::error::' : '::warning::'}stale-note moved-note: a/one.php#alpha changed since the note was written (was 0000000000, now aaaaaaaaaa)`,
        '::warning::orphan-note old-note: a/two.php#removed no longer exists',
        '::warning::orphan-facts a/one.php#gone no longer exists (src/data/facts/a/one.php.json)',
      ]);
      expect(lines.at(-1)).toBe('::warning::no-facts a/one.php#beta');
    }
  });

  it('does not change the percentage', () => {
    expect(r.percent).toBe(base.percent);
  });

  it('formatSummary counts them and lists the stale notes and orphans', () => {
    const md = formatSummary(r, false);
    expect(md).toContain('| No facts | 1 |');
    expect(md).toContain('| Stale note | 1 |');
    expect(md).toContain('| Orphan note | 1 |');
    expect(md).toContain('| Orphan facts | 1 |');
    expect(md).toContain('- stale-note moved-note: a/one.php#alpha changed since the note was written');
    expect(md).toContain('- orphan-facts a/one.php#gone no longer exists');
  });

  it('the CLI reports them, writes their counts to coverage.json, and strict fails on a stale note', () => {
    const full = {
      'one.mdx': '---\nsource: a/one.php\ncovers: ["a/*.png"]\n---\n<Function file="a/one.php" name="alpha" hash="aaaaaaaaaa">\n</Function>\n<Function file="a/one.php" name="beta" hash="bbbbbbbbbb">\n</Function>\n',
      'two.mdx': '---\nsource: a/two.php\n---\n<Function file="a/two.php" name="gamma" hash="cccccccccc">\n</Function>\n',
    };
    const res = cliRun(true, [], full, undefined, {
      'src/data/facts/a/one.php.json': JSON.stringify({ alpha: {}, gamma: {} }),
      'src/data/code-notes.json': JSON.stringify([{ id: 'n1', unit: 'a/one.php#alpha', hash: '0000000000', kind: 'bug', status: 'open', summary: 'S.', found: 'test' }]),
    });
    expect(res.code).toBe(1);
    expect(res.out).toContain('::error::stale-note n1');
    expect(res.out).toContain('::warning::orphan-facts a/one.php#gamma');
    expect(res.out).toContain('::warning::no-facts a/one.php#beta');
    const json = JSON.parse(readFileSync(resolve(res.dir, 'src/generated/coverage.json'), 'utf8'));
    expect(json.percent).toBe(100);
    expect(json.facts).toEqual({ noFacts: 2, staleNotes: 1, orphanNotes: 0, orphanFacts: 1 });
  });

  it('the CLI fails on a facts schema error, naming the file, function and field', () => {
    const res = cliRun(false, [], {}, undefined, { 'src/data/facts/a/one.php.json': JSON.stringify({ alpha: { reads: [{ kind: 'db', name: 'x' }] } }) });
    expect(res.code).toBe(1);
    expect(res.err).toContain('src/data/facts/a/one.php.json: alpha: reads[0].kind');
  });
});

describe('parsePage', () => {
  it('ignores fenced and inline code and MDX comments, and reads frontmatter', () => {
    const p = parsePage('codebase/page.mdx', fixture);
    expect(p.source).toBe('a/one.php');
    expect(p.functions).toEqual([fn('a/one.php', 'alpha', 'aaaaaaaaaa'), fn('a/one.php', 'beta', 'bbbbbbbbbb')]);
  });
});

const cliRun = (strict, extra = [], pages = {}, summary, files = {}) => {
    const dir = mkdtempSync(resolve(tmpdir(), 'cov-'));
    for (const [n, t] of Object.entries(files)) {
      mkdirSync(dirname(resolve(dir, n)), { recursive: true });
      writeFileSync(resolve(dir, n), t);
    }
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
  it('a page MDX can\'t parse fails, strict or not, naming the page and the line', () => {
    // pull request #74: a quoted "<b>" in a Step's prose read as an open tag and stopped the Learn site build
    const page = '---\ntitle: T\n---\n\n<Step>\nKeeps the words, instead of showing "<b>". A tag with attributes is escaped.\n</Step>\n';
    const r = run(false, [], { 'tag.mdx': page });
    expect(r.code).toBe(1);
    expect(r.out).toMatch(/::error::bad-mdx codebase\/tag\.mdx: 6:\d+: .*`<b>`/);
    const fixed = run(false, [], { 'tag.mdx': page.replace('"<b>"', '`<b>`') });
    expect(fixed.out).not.toContain('bad-mdx');
  });
  it('bad frontmatter names the page', () => {
    const r = run(false, [], { 'bad.mdx': '---\ntitle: [oops\n---\n' });
    expect(r.code).toBe(1);
    expect(r.err).toContain('codebase/bad.mdx');
  });
});

describe('checkMdx', () => {
  it('lists each page MDX can\'t parse with the parser\'s message, and passes tags, terms, comments and code', () => {
    const ok = { path: 'codebase/ok.mdx', text: '---\ntitle: T\n---\n\nA <Term id="x">word</Term>, <span slot="why">why</span> {/* note */} and `<b>`.\n' };
    const bad = { path: 'learn/bad.mdx', text: '# T\n\nShows <i>, not the word.\n' };
    const problems = checkMdx([ok, bad]);
    expect(problems.map((p) => p.page)).toEqual(['learn/bad.mdx']);
    expect(problems[0].message).toMatch(/^3:/);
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

describe('checkLearn', () => {
  const learn = (text) => [{ path: 'learn/01.mdx', text }];

  it('is clean when every walkthrough carries its function\'s hash', () => {
    const r = checkLearn(index, learn('<Walkthrough file="a/one.php" name="alpha" hash="aaaaaaaaaa">\n</Walkthrough>'));
    expect(r).toEqual({ stale: [], orphans: [] });
  });

  it('a walkthrough whose function changed, or that has no hash yet, is stale', () => {
    const r = checkLearn(index, learn('<Walkthrough file="a/one.php" name="alpha" hash="0000000000">\n<Walkthrough file="a/two.php" name="gamma">'));
    expect(r.stale).toEqual([
      { page: 'learn/01.mdx', id: 'a/one.php#alpha', was: '0000000000', now: 'aaaaaaaaaa' },
      { page: 'learn/01.mdx', id: 'a/two.php#gamma', was: '(none)', now: 'cccccccccc' },
    ]);
  });

  it('a walkthrough of a function that no longer exists is an orphan; one in a code example is ignored', () => {
    const r = checkLearn(index, learn('<Walkthrough file="a/one.php" name="gone" hash="x">\n`<Walkthrough file="a/one.php" name="alpha">`'));
    expect(r).toEqual({ stale: [], orphans: [{ page: 'learn/01.mdx', id: 'a/one.php#gone' }] });
  });
});

describe('stampText on Learn walkthroughs', () => {
  const text = '<Walkthrough file="a/one.php" name="alpha">\n<Walkthrough file="a/two.php" name="gamma" hash="0000000000">';

  it('adds a missing hash and refreshes an old one', () => {
    expect(stampText(text, index, { walkthroughs: true })).toBe(
      '<Walkthrough file="a/one.php" name="alpha" hash="aaaaaaaaaa">\n<Walkthrough file="a/two.php" name="gamma" hash="cccccccccc">',
    );
  });

  it('leaves walkthroughs alone unless asked (a Codebase walkthrough is covered by its Function\'s hash)', () => {
    expect(stampText(text, index)).toBe(text);
  });
});

describe('stale Learn walkthroughs', () => {
  const r = {
    orphans: [], stale: [], missingFiles: [], missingUnits: [], noFacts: [], staleNotes: [], badMdx: [],
    staleLearn: [{ page: 'learn/01.mdx', id: 'a/one.php#alpha', was: '0000000000', now: 'aaaaaaaaaa' }],
  };
  it('are warnings even when strict, and the summary counts them apart', () => {
    const lines = formatProblems(r, true);
    expect(lines).toHaveLength(1);
    expect(lines[0]).toMatch(/^::warning::.*a\/one\.php#alpha/);
    expect(formatSummary(r, true)).toContain('| Stale walkthrough (warning) | 1 |');
  });
  it('the CLI warns on a stale walkthrough and still fails on an orphan one', () => {
    const page = '<Walkthrough file="a/one.php" name="alpha" hash="0000000000">\n</Walkthrough>\n<Walkthrough file="a/one.php" name="gone" hash="x">\n</Walkthrough>\n';
    const out = cliRun(true, [], {}, undefined, { 'src/content/docs/learn/01.mdx': page }).out;
    expect(out).toMatch(/::warning::.*a\/one\.php#alpha/);
    expect(out).toMatch(/::error::.*a\/one\.php#gone/);
  });
});
