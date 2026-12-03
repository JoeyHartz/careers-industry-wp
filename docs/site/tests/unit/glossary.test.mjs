import { describe, it, expect } from 'vitest';
import glossary from '../../src/data/glossary.json' with { type: 'json' };
import { getTerm, refs, renderLong, entries } from '../../src/lib/glossary.mjs';

const MINIMUM = [
  'website', 'web-page', 'browser', 'server', 'request', 'response', 'url', 'html', 'css', 'javascript', 'php', 'json',
  'yaml', 'shell', 'code', 'programming-language', 'file', 'folder', 'repository', 'git', 'commit', 'branch',
  'pull-request', 'function', 'argument', 'return-value', 'variable', 'string', 'number', 'boolean', 'array',
  'condition', 'loop', 'wordpress', 'theme', 'plugin', 'hook', 'action', 'filter', 'database', 'table', 'post',
  'post-type', 'post-meta', 'option', 'block', 'template', 'rest-api', 'rewrite-rule', 'redirect', 'query-variable',
  'escape', 'nonce', 'timestamp', 'time-zone', 'cron', 'email', 'test', 'automated-test', 'ci', 'docker',
];
const keys = Object.keys(glossary);

describe('glossary', () => {
  it('unknown key throws naming it', () => {
    expect(() => getTerm('no-such-term')).toThrow('Unknown glossary term "no-such-term"');
  });

  it('every [[key]] in a long definition exists', () => {
    const bad = keys.flatMap((k) => refs(glossary[k].long).filter((r) => !glossary[r]).map((r) => `${k} -> ${r}`));
    expect(bad).toEqual([]);
  });

  it('every "see" key exists', () => {
    const bad = keys.flatMap((k) => (glossary[k].see ?? []).filter((r) => !glossary[r]).map((r) => `${k} -> ${r}`));
    expect(bad).toEqual([]);
  });

  it('the minimum entries are present', () => {
    expect(MINIMUM.filter((k) => !glossary[k])).toEqual([]);
  });

  it('every entry has a term, a one-sentence short and a long, and a lowercase-hyphenated key', () => {
    for (const k of keys) {
      const e = glossary[k];
      expect(k).toMatch(/^[a-z0-9]+(-[a-z0-9]+)*$/);
      expect(typeof e.term, k).toBe('string');
      expect(e.short, k).toMatch(/^[^.!?]+(\.[^\s.!?][^.!?]*)*[.]$/);
      expect(e.long.length, k).toBeGreaterThan(e.short.length);
    }
  });

  // A tooltip shows one short alone, so a short may not lean on another entry's word. Everyday words are fine,
  // and so are the few places where a word is used in its everyday sense, listed by entry.
  const EVERYDAY = ['website', 'web page', 'browser', 'code', 'file', 'folder', 'email', 'number', 'test', 'WordPress', 'glossary'];
  const EVERYDAY_SENSE = {
    php: ['build'], // "builds each page"
    'post-type': ['post'], // "blog posts"
    template: ['post'], // "a single blog post"
    'pull-request': ['request'], // "a request to bring a set of changes"
    shell: ['command'], // "also called the command line"
  };
  it("no short uses another entry's word, except everyday words", () => {
    const word = (t) => new RegExp(`\\b${t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}(s|es)?\\b`, 'i');
    const bad = keys.flatMap((k) =>
      keys
        .filter((o) => o !== k && !EVERYDAY.includes(glossary[o].term) && !(EVERYDAY_SENSE[k] ?? []).includes(o))
        .filter((o) => word(glossary[o].term).test(glossary[k].short))
        .map((o) => `${k} uses "${glossary[o].term}"`),
    );
    expect(bad).toEqual([]);
  });

  it('no entry says simply, just or obviously', () => {
    const bad = keys.filter((k) => /\b(simply|just|obviously)\b/i.test(`${glossary[k].short} ${glossary[k].long}`));
    expect(bad).toEqual([]);
  });

  it('renderLong links [[key]] and [[key|text]] and escapes the rest', () => {
    const html = renderLong('A <b> [[hook]] and [[function|functions]], `code`.');
    expect(html).toBe(
      'A &lt;b&gt; <a href="/glossary/#hook">hook</a> and <a href="/glossary/#function">functions</a>, <code>code</code>.',
    );
    expect(() => renderLong('[[nope]]')).toThrow('Unknown glossary term "nope"');
  });

  it('entries are sorted A to Z by term', () => {
    const terms = entries().map((e) => e.term.toLowerCase());
    expect(terms).toEqual([...terms].sort((a, b) => a.localeCompare(b)));
    expect(entries()).toHaveLength(keys.length);
  });
});
