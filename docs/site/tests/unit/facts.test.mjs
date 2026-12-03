import { mkdirSync, mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import {
  TRIGGER_KINDS, DATA_KINDS, SEND_KINDS, NOTE_KINDS, NOTE_STATUSES,
  checkFacts, checkNotes, calledBy, readFactsDir, readNotes, inlineMd, loadFactsAndNotes, glanceFor,
} from '../../src/lib/facts.mjs';

const index = {
  files: [
    { path: 'a/one.php', kind: 'code', lang: 'php', lines: 10 },
    { path: 'a/two.php', kind: 'code', lang: 'php', lines: 5 },
    { path: 'dev/checks.php', kind: 'code', lang: 'php', lines: 5 },
  ],
  units: [
    { id: 'a/one.php#alpha', file: 'a/one.php', name: 'alpha', start: 1, end: 3, hash: 'aaaaaaaaaa' },
    { id: 'a/one.php#beta', file: 'a/one.php', name: 'beta', start: 4, end: 6, hash: 'bbbbbbbbbb' },
    { id: 'a/two.php#gamma', file: 'a/two.php', name: 'gamma', start: 1, end: 2, hash: 'cccccccccc' },
  ],
};

describe('kinds', () => {
  it('lists the kinds the docs describe', () => {
    expect(TRIGGER_KINDS).toEqual(expect.arrayContaining(['hook', 'filter', 'rest', 'cron', 'admin', 'shortcode', 'ajax', 'page-load', 'file-load', 'js-event', 'cli', 'call', 'workflow', 'test']));
    expect(DATA_KINDS).toEqual(expect.arrayContaining(['table', 'option', 'user-meta', 'post-meta', 'transient', 'file', 'request', 'cookie', 'session', 'dom', 'storage', 'global', 'other']));
    expect(SEND_KINDS).toEqual(expect.arrayContaining(['email', 'http', 'redirect', 'response', 'header', 'event', 'log']));
    expect(NOTE_KINDS).toEqual(['bug', 'security', 'text-mismatch', 'comment-mismatch', 'dead-code', 'performance', 'question']);
    expect(NOTE_STATUSES).toEqual(['open', 'intended', 'fixed']);
  });
});

describe('checkFacts', () => {
  it('keys each entry by unit id and resolves bare call names within the same file', () => {
    const r = checkFacts({
      'a/one.php': {
        alpha: { triggers: [{ kind: 'hook', name: 'init' }], calls: ['beta', 'a/two.php#gamma'], writes: [{ kind: 'option', name: 'x', note: 'once' }] },
        beta: {},
      },
    }, index);
    expect(r.errors).toEqual([]);
    expect(r.orphans).toEqual([]);
    expect(r.units.get('a/one.php#alpha').calls).toEqual(['a/one.php#beta', 'a/two.php#gamma']);
    expect(r.units.get('a/one.php#alpha').writes).toEqual([{ kind: 'option', name: 'x', note: 'once' }]);
    expect(r.units.get('a/one.php#beta')).toEqual({});
  });

  it('names the file, the function and the field of a schema error', () => {
    const r = checkFacts({ 'a/one.php': { alpha: { triggers: [{ kind: 'action', name: 'init' }] } } }, index);
    expect(r.errors).toHaveLength(1);
    expect(r.errors[0]).toMatch(/^src\/data\/facts\/a\/one\.php\.json: alpha: triggers\[0\]\.kind: /);
  });

  it('rejects an unknown field', () => {
    const r = checkFacts({ 'a/one.php': { alpha: { calledBy: ['beta'] } } }, index);
    expect(r.errors[0]).toMatch(/a\/one\.php\.json: alpha: .*calledBy/);
  });

  it('fails a call to a function that is not in the source index', () => {
    const r = checkFacts({ 'a/one.php': { alpha: { calls: ['gone', 'a/two.php#nope'] } } }, index);
    expect(r.errors).toEqual([
      'src/data/facts/a/one.php.json: alpha: calls[0]: a/one.php#gone is not in the source index (renamed or removed?)',
      'src/data/facts/a/one.php.json: alpha: calls[1]: a/two.php#nope is not in the source index (renamed or removed?)',
    ]);
  });

  it('a "call" trigger names a file in the source index, never a function', () => {
    expect(checkFacts({ 'a/one.php': { alpha: { triggers: [{ kind: 'call', name: 'dev/checks.php' }] } } }, index).errors).toEqual([]);
    const r = checkFacts({ 'a/one.php': { alpha: { triggers: [{ kind: 'call', name: 'a/two.php#gamma' }] } } }, index);
    expect(r.errors[0]).toMatch(/alpha: triggers\[0\]\.name: .*list .* in its calls/);
  });

  it('an entry whose function is gone is an orphan, not an error', () => {
    const r = checkFacts({ 'a/one.php': { gone: {} }, 'b/none.php': { x: {} } }, index);
    expect(r.errors).toEqual([]);
    expect(r.orphans).toEqual(['a/one.php#gone', 'b/none.php#x']);
    expect(r.units.size).toBe(0);
  });
});

describe('calledBy', () => {
  it('is worked out from every calls list, sorted, without repeats', () => {
    const { units } = checkFacts({
      'a/one.php': { alpha: { calls: ['beta', 'beta'] } },
      'a/two.php': { gamma: { calls: ['a/one.php#beta'] } },
    }, index);
    const by = calledBy(units);
    expect(by.get('a/one.php#beta')).toEqual(['a/one.php#alpha', 'a/two.php#gamma']);
    expect(by.get('a/one.php#alpha')).toBeUndefined();
  });
});

const note = (over = {}) => ({
  id: 'alpha-off-by-one', unit: 'a/one.php#alpha', hash: 'aaaaaaaaaa', kind: 'bug', status: 'open',
  summary: 'It counts one too many.', found: 'batch 1 (Reviews)', ...over,
});

describe('checkNotes', () => {
  it('accepts a valid note', () => {
    const r = checkNotes([note()], index);
    expect(r).toMatchObject({ errors: [], orphans: [], stale: [] });
    expect(r.notes).toHaveLength(1);
  });

  it('names the note and the field of a schema error', () => {
    const r = checkNotes([note({ status: 'done' })], index);
    expect(r.errors[0]).toMatch(/^src\/data\/code-notes\.json: alpha-off-by-one: status: /);
  });

  it('wants a stable slug for an id, and no two notes with one id', () => {
    expect(checkNotes([note({ id: 'Not A Slug' })], index).errors[0]).toMatch(/id/);
    expect(checkNotes([note(), note()], index).errors).toEqual(['src/data/code-notes.json: alpha-off-by-one: two notes have this id']);
  });

  it('reports a note whose function changed as stale, and one whose function is gone as an orphan', () => {
    const r = checkNotes([note({ hash: '0000000000' }), note({ id: 'gone-one', unit: 'a/one.php#gone' })], index);
    expect(r.errors).toEqual([]);
    expect(r.stale).toEqual([{ id: 'alpha-off-by-one', unit: 'a/one.php#alpha', was: '0000000000', now: 'aaaaaaaaaa' }]);
    expect(r.orphans).toEqual([{ id: 'gone-one', unit: 'a/one.php#gone' }]);
  });

  it('wants the whole list to be an array', () => {
    expect(checkNotes({}, index).errors[0]).toMatch(/code-notes\.json: .*array/);
  });
});

describe('reading from disk', () => {
  const dir = mkdtempSync(join(tmpdir(), 'facts-'));
  mkdirSync(join(dir, 'facts/a'), { recursive: true });
  writeFileSync(join(dir, 'facts/a/one.php.json'), JSON.stringify({ alpha: { calls: ['beta'] } }));
  writeFileSync(join(dir, 'facts/README.txt'), 'not json, ignored');

  it('readFactsDir maps each JSON file to its source path', () => {
    expect(readFactsDir(join(dir, 'facts'))).toEqual({ 'a/one.php': { alpha: { calls: ['beta'] } } });
  });

  it('a missing folder or notes file means none yet', () => {
    expect(readFactsDir(join(dir, 'nope'))).toEqual({});
    expect(readNotes(join(dir, 'nope.json'))).toEqual([]);
  });

  it('a file that is not JSON fails, naming it', () => {
    const bad = mkdtempSync(join(tmpdir(), 'facts-'));
    writeFileSync(join(bad, 'x.php.json'), '{ nope');
    expect(() => readFactsDir(bad)).toThrow(/x\.php\.json/);
  });

  it('loadFactsAndNotes throws every error at once, and orphans too when strict', () => {
    const site = mkdtempSync(join(tmpdir(), 'site-'));
    mkdirSync(join(site, 'src/data/facts/a'), { recursive: true });
    writeFileSync(join(site, 'src/data/facts/a/one.php.json'), JSON.stringify({ alpha: { calls: ['zzz'] }, gone: {} }));
    expect(() => loadFactsAndNotes(site, index)).toThrow(/calls\[0\]: a\/one\.php#zzz/);
    writeFileSync(join(site, 'src/data/facts/a/one.php.json'), JSON.stringify({ alpha: {}, gone: {} }));
    expect(loadFactsAndNotes(site, index).orphanFacts).toEqual(['a/one.php#gone']);
    expect(() => loadFactsAndNotes(site, index, { strict: true })).toThrow(/a\/one\.php#gone .*no longer exists/);
  });
});

describe('inlineMd', () => {
  it('escapes HTML and renders code, bold and links', () => {
    expect(inlineMd('Use `a<b>` and **this** [here](/x/).')).toBe('Use <code>a&lt;b&gt;</code> and <strong>this</strong> <a href="/x/">here</a>.');
  });
  it('makes paragraphs from blank lines when asked', () => {
    expect(inlineMd('One.\n\nTwo.', { paragraphs: true })).toBe('<p>One.</p><p>Two.</p>');
  });
});

describe('glanceFor', () => {
  const { units } = checkFacts({
    'a/one.php': { alpha: { triggers: [{ kind: 'hook', name: 'init' }], calls: ['beta', 'a/two.php#gamma'], assumes: ['x is set'] } },
  }, index);
  const data = {
    facts: units,
    calledBy: calledBy(units),
    notes: [note(), note({ id: 'fixed-one', status: 'fixed' }), note({ id: 'beta-q', unit: 'a/one.php#beta', kind: 'question', status: 'intended' })],
    where: new Map([['a/one.php#beta', '/codebase/a/one/#fn-beta']]),
  };

  it("gives a function's facts, its calls as links where documented, and its open or intended notes", () => {
    const g = glanceFor('a/one.php#alpha', data);
    expect(g.triggers).toEqual([{ kind: 'hook', name: 'init' }]);
    expect(g.calls).toEqual([
      { id: 'a/one.php#beta', name: 'beta', file: 'a/one.php', sameFile: true, href: '/codebase/a/one/#fn-beta' },
      { id: 'a/two.php#gamma', name: 'gamma', file: 'a/two.php', sameFile: false, href: null },
    ]);
    expect(g.calledBy).toEqual([]);
    expect(g.assumes).toEqual(['x is set']);
    expect(g.quirks.map((n) => n.id)).toEqual(['alpha-off-by-one']);
  });

  it('a function with only callers or a note still gets them', () => {
    const g = glanceFor('a/one.php#beta', data);
    expect(g.calledBy.map((c) => c.id)).toEqual(['a/one.php#alpha']);
    expect(g.quirks.map((n) => n.id)).toEqual(['beta-q']);
    expect(g.hasFacts).toBe(false);
  });

  it('is null when there is nothing to show', () => {
    expect(glanceFor('a/one.php#delta', data)).toBeNull();
  });
});
