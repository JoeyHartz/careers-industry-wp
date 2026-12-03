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

function build() {
  const f = checkFacts(rawFacts, index);
  const n = checkNotes(rawNotes, index);
  return buildAgentDocs({
    index,
    pages: [
      { path: 'codebase/a/one.mdx', text: onePage },
      { path: 'codebase/a/two.mdx', text: twoPage },
    ],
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
    expect(md).toContain('- Lines: 1–3');
    expect(md).toContain('- Page: `/codebase/a/one/#fn-alpha` (`docs/site/src/content/docs/codebase/a/one.mdx`)');
    expect(md).toContain('Saves the Event now.');
    expect(md).toContain('  - hook `save_post`: Events only');
    expect(md).toContain('  - `a/two.php#gamma`');
    expect(md).toContain('  - option `cic_x`');
    expect(md).toContain('  - The post exists.');
    expect(md).toContain('Saves twice.');
    expect(md).not.toContain('Prose.');
  });

  it('marks a stale page entry, a function with no facts, and derived callers', () => {
    const md = out.get('a/one.php.md');
    const beta = md.slice(md.indexOf('## `beta`'));
    expect(beta).toContain('page entry was written for hash `0000000000`');
    expect(beta).toContain('- Facts: none recorded yet.');
    expect(beta).toContain('- Called by:\n  - `a/one.php#alpha`');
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
    expect(json.units['a/one.php#alpha']).toMatchObject({ file: 'a/one.php', name: 'alpha', lines: [1, 3], summary: 'Saves the Event now.', calls: ['a/one.php#beta', 'a/two.php#gamma'] });
    expect(json.units['a/one.php#beta'].calledBy).toEqual(['a/one.php#alpha']);
    expect(json.notes.map((n) => n.id)).toEqual(['alpha-bug', 'gamma-fixed']);
    expect(json.notes[1].stale).toBe(true);
  });

  it('the README says it is partial and lists the documented files', () => {
    const md = out.get('README.md');
    expect(md).toMatch(/partial/i);
    expect(md).toContain('npm run agents');
    expect(md).toContain('[a/one.php](a/one.php.md)');
    expect(md).not.toContain('b/other.php');
  });

  it('is the same every time', () => {
    expect([...build()]).toEqual([...out]);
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
