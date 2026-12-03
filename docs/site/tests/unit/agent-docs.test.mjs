import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { describe, expect, it } from 'vitest';
import { buildAgentDocs } from '../../scripts/agent-docs.mjs';
import { calledBy, checkFacts, checkNotes } from '../../src/lib/facts.mjs';

const here = dirname(fileURLToPath(import.meta.url));
const script = resolve(here, '../../scripts/agent-docs.mjs');

const index = {
  files: [
    { path: 'a/one.php', kind: 'code', lang: 'php', lines: 10 },
    { path: 'a/two.php', kind: 'code', lang: 'php', lines: 5 },
    { path: 'b/other.php', kind: 'code', lang: 'php', lines: 5 },
  ],
  units: [
    { id: 'a/one.php#alpha', file: 'a/one.php', name: 'alpha', start: 1, end: 3, hash: 'aaaaaaaaaa' },
    { id: 'a/one.php#beta', file: 'a/one.php', name: 'beta', start: 4, end: 6, hash: 'bbbbbbbbbb' },
    { id: 'a/two.php#gamma', file: 'a/two.php', name: 'gamma', start: 1, end: 2, hash: 'cccccccccc' },
    { id: 'b/other.php#delta', file: 'b/other.php', name: 'delta', start: 1, end: 2, hash: 'dddddddddd' },
  ],
};

const onePage = [
  '---', 'title: one.php', 'description: The first file.', 'source: a/one.php', '---', '',
  "import Term from '../x.astro';", '', '## What this file is for', '', 'It holds <Term k="function">functions</Term>.', '',
  '<Function file="a/one.php" name="alpha" hash="aaaaaaaaaa">',
  '<Summary>Saves the [Event](/domain-words/#event) **now**.</Summary>', '', 'Prose.', '</Function>', '',
  '<Function file="a/one.php" name="beta" hash="0000000000">', '<Summary>Old words.</Summary>', '</Function>', '',
].join('\n');
const twoPage = '---\ntitle: two.php\ndescription: The second.\nsource: a/two.php\n---\n\n<Function file="a/two.php" name="gamma" hash="cccccccccc">\n<Summary>Gamma.</Summary>\n</Function>\n';

const rawFacts = {
  'a/one.php': {
    alpha: {
      triggers: [{ kind: 'hook', name: 'save_post', note: 'Events only' }, { kind: 'rest', name: 'POST /cic/v1/x' }],
      calls: ['beta', 'a/two.php#gamma'],
      reads: [{ kind: 'option', name: 'cic_x' }],
      writes: [{ kind: 'post-meta', name: 'cic_y' }],
      sends: [{ kind: 'email', name: 'Booked' }],
      assumes: ['The post exists.'],
    },
  },
  'a/two.php': { gamma: { reads: [{ kind: 'option', name: 'cic_x' }] } },
};
const rawNotes = [
  { id: 'alpha-bug', unit: 'a/one.php#alpha', hash: 'aaaaaaaaaa', kind: 'bug', status: 'open', summary: 'Saves twice.', detail: 'More.\n\nEven more.', found: 'batch 1 (Reviews)' },
  { id: 'gamma-fixed', unit: 'a/two.php#gamma', hash: '0000000000', kind: 'dead-code', status: 'fixed', summary: 'Was unused.', found: 'batch 1 (Reviews)' },
];

const pages = [
  { path: 'codebase/a/one.mdx', text: onePage },
  { path: 'codebase/a/two.mdx', text: twoPage },
];
const reversedKeys = (o) => Object.fromEntries(Object.entries(o).reverse().map(([k, v]) => [k, v && typeof v === 'object' && !Array.isArray(v) ? reversedKeys(v) : v]));

function build({ idx = index, shuffle = false } = {}) {
  const f = checkFacts(shuffle ? reversedKeys(rawFacts) : rawFacts, idx);
  const n = checkNotes(shuffle ? [...rawNotes].reverse() : rawNotes, idx);
  return buildAgentDocs({
    index: idx,
    pages: shuffle ? [...pages].reverse() : pages,
    facts: f.units,
    calledBy: calledBy(f.units),
    notes: n.notes,
  });
}

describe('buildAgentDocs', () => {
  const out = build();

  it('writes a README, the indexes, facts.json and one file per documented source file', () => {
    expect([...out.keys()].sort()).toEqual(['README.md', 'a/one.php.md', 'a/two.php.md', 'callers.md', 'data.md', 'facts.json', 'hooks.md', 'notes.md']);
  });

  it("gives a file's description, purpose and each function with its summary, facts, callers and open notes", () => {
    const md = out.get('a/one.php.md');
    expect(md).toContain('# a/one.php');
    expect(md).toContain('The first file.');
    expect(md).toContain('It holds functions.');
    expect(md).toContain('## `alpha`');
    expect(md).toContain('- Id: `a/one.php#alpha`');
    expect(md).not.toMatch(/Lines|hash `aaaaaaaaaa`/);
    expect(md).toContain('- Page: `/codebase/a/one/#fn-alpha` (`docs/site/src/content/docs/codebase/a/one.mdx`)');
    expect(md).toContain('Saves the Event now.');
    expect(md).toContain('  - hook `save_post`: Events only');
    expect(md).toContain('  - `a/two.php#gamma`');
    expect(md).toContain('  - option `cic_x`');
    expect(md).toContain('  - The post exists.');
    expect(md).toContain('Saves twice.');
    expect(md).not.toContain('Prose.');
  });

  it('marks a function with no facts, derived callers, and facts with no recorded callers', () => {
    const md = out.get('a/one.php.md');
    const beta = md.slice(md.indexOf('## `beta`'));
    expect(beta).not.toContain('0000000000');
    expect(beta).toContain('- Facts: none recorded yet.');
    expect(beta).toContain('- Called by:\n  - `a/one.php#alpha`');
    const alpha = md.slice(md.indexOf('## `alpha`'), md.indexOf('## `beta`'));
    expect(alpha).toContain('- Called by: none recorded (only callers that have facts are listed; grep for the name)');
  });

  it('lists only units with an entry, facts or a note, in the order of the page, with per-file counts', () => {
    const md = out.get('a/one.php.md');
    expect(md).toContain('Documented: 2. With facts: 1.');
    expect(md).not.toMatch(/Functions: |Not documented yet/);
    expect(md.indexOf('## `alpha`')).toBeLessThan(md.indexOf('## `beta`'));
  });

  it('indexes triggers, data and callers', () => {
    expect(out.get('hooks.md')).toContain('## hook\n\n- `save_post`: `a/one.php#alpha` (Events only)');
    expect(out.get('hooks.md')).toContain('## rest\n\n- `POST /cic/v1/x`: `a/one.php#alpha`');
    const data = out.get('data.md');
    expect(data).toContain('### `cic_x`\n\n- Read by: `a/one.php#alpha`, `a/two.php#gamma`');
    expect(data).toContain('### `cic_y`\n\n- Written by: `a/one.php#alpha`');
    expect(out.get('callers.md')).toContain('## `a/two.php#gamma`\n\n- `a/one.php#alpha`');
  });

  it('lists every note by status, fixed ones included', () => {
    const notes = out.get('notes.md');
    expect(notes.indexOf('## Open')).toBeLessThan(notes.indexOf('## Fixed'));
    expect(notes).toContain('`alpha-bug`');
    expect(notes).toContain('`gamma-fixed`');
    expect(out.get('a/two.php.md')).not.toContain('Was unused.');
  });

  it('facts.json has every recorded unit, machine-readable', () => {
    const json = JSON.parse(out.get('facts.json'));
    expect(json.units['a/one.php#alpha']).toMatchObject({ file: 'a/one.php', name: 'alpha', summary: 'Saves the Event now.', calls: ['a/one.php#beta', 'a/two.php#gamma'] });
    expect(json.units['a/one.php#alpha']).not.toHaveProperty('lines');
    expect(json.units['a/one.php#alpha']).not.toHaveProperty('hash');
    expect(json.units['a/one.php#beta'].calledBy).toEqual(['a/one.php#alpha']);
    expect(json.notes.map((n) => n.id)).toEqual(['alpha-bug', 'gamma-fixed']);
    expect(json.notes[1]).not.toHaveProperty('stale');
  });

  it('the README says it is partial and lists the documented files', () => {
    const md = out.get('README.md');
    expect(md).toMatch(/partial/i);
    expect(md).toContain('npm run agents');
    expect(md).toContain('[a/one.php](a/one.php.md)');
    expect(md).not.toContain('b/other.php');
    expect(md).toContain('documents 3 functions');
    expect(md).toContain('npm run coverage');
    expect(md).not.toContain(' of the 4 ');
  });

  it('is the same every time, whatever order the pages, facts and notes come in', () => {
    expect([...build({ shuffle: true })]).toEqual([...out]);
  });

  it('does not change when only the code changes: a documented function edited, or a function added to an undocumented file', () => {
    const changed = {
      files: index.files,
      units: [
        { ...index.units[0], start: 5, end: 9, hash: 'eeeeeeeeee' },
        ...index.units.slice(1),
        { id: 'b/other.php#added', file: 'b/other.php', name: 'added', start: 3, end: 4, hash: 'ffffffffff' },
      ],
    };
    expect([...build({ idx: changed })]).toEqual([...out]);
  });
});

describe('the CLI', () => {
  const site = mkdtempSync(resolve(tmpdir(), 'agents-'));
  mkdirSync(resolve(site, 'src/content/docs/codebase/a'), { recursive: true });
  mkdirSync(resolve(site, 'src/data/facts/a'), { recursive: true });
  writeFileSync(resolve(site, 'src/content/docs/codebase/a/one.mdx'), onePage);
  writeFileSync(resolve(site, 'src/data/facts/a/one.php.json'), JSON.stringify({ alpha: { calls: ['beta'] } }));
  const indexFile = resolve(site, 'index.json');
  writeFileSync(indexFile, JSON.stringify(index));
  const outDir = resolve(site, 'agents');
  const run = (...extra) => {
    try {
      return { code: 0, out: execFileSync('node', [script, '--site', site, '--index', indexFile, '--out', outDir, ...extra], { encoding: 'utf8' }) };
    } catch (e) {
      return { code: e.status, out: String(e.stdout), err: String(e.stderr) };
    }
  };

  it('--check fails while the reference is missing or out of date, and passes once written', () => {
    expect(run('--check').code).toBe(1);
    expect(run().code).toBe(0);
    expect(existsSync(resolve(outDir, 'a/one.php.md'))).toBe(true);
    expect(run('--check').code).toBe(0);
    const lf = readFileSync(resolve(outDir, 'a/one.php.md'), 'utf8');
    writeFileSync(resolve(outDir, 'a/one.php.md'), lf.replace(/\n/g, '\r\n'));
    expect(run('--check').code).toBe(0); // a checkout with CRLF line endings still matches
    writeFileSync(resolve(outDir, 'a/one.php.md'), 'edited by hand');
    writeFileSync(resolve(outDir, 'extra.md'), 'not generated');
    const r = run('--check');
    expect(r.code).toBe(1);
    expect(r.err).toContain('a/one.php.md');
    expect(r.err).toContain('extra.md');
    expect(r.err).toContain('npm run agents');
  });

  it('writing removes files it no longer makes', () => {
    run();
    expect(existsSync(resolve(outDir, 'extra.md'))).toBe(false);
    expect(readFileSync(resolve(outDir, 'a/one.php.md'), 'utf8')).toContain('## `alpha`');
  });
});
