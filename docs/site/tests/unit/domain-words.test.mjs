import { describe, it, expect } from 'vitest';
import { readdirSync, readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import {
  parseContext, splitAvoid, domainWords, domainWordList, findDomainWord, domainWordAnchor, domainWordHref, toMarkdown,
} from '../../src/lib/domain-words.mjs';

const here = dirname(fileURLToPath(import.meta.url));
const fixture = readFileSync(resolve(here, '../fixtures/domain-words/context.md'), 'utf8');
const parsed = parseContext(fixture, 'context.md');
const word = (term) => domainWordList(parsed).find((w) => w.term === term);

describe('parseContext on the fixture', () => {
  it('skips the title and the introduction, and says so', () => {
    expect(parsed.skipped.map((s) => s.line)).toEqual([1, 3]);
  });

  it('reads sections, words, definitions and Avoid lines', () => {
    expect(parsed.sections.map((s) => s.title)).toEqual(['Places', 'Room', 'Distinctions']);
    expect(word('Room')).toMatchObject({ line: 7, definition: ['A space with walls.'], avoid: ['area', 'venue (for a big one, or a hall)', 'spot'] });
  });

  it('reads a definition on the same line as the word', () => {
    expect(word('Hall')).toMatchObject({ definition: ['A big Room, on the same line as its name.'], avoid: [] });
  });

  it('joins a definition over two lines, and keeps a second paragraph and its inline Markdown', () => {
    expect(word('Annex').definition).toEqual([
      'A building added on, with a definition that runs over two lines.',
      'It has a second paragraph, with *italic*, **bold** and a [link](https://example.com).',
    ]);
    expect(word('Annex').avoid).toEqual(['wing']);
  });

  it('gives anchors in page order, the way the page headings get them (a repeated name gets -1)', () => {
    expect(parsed.sections.map((s) => s.anchor)).toEqual(['places', 'room-1', 'distinctions']);
    expect(['Room', 'Hall', 'Annex', 'Room List', 'Category'].map((t) => word(t).anchor))
      .toEqual(['room', 'hall', 'annex', 'room-list', 'category']);
  });

  it('reads list items as the section\'s notes, joining a wrapped line', () => {
    expect(parsed.sections[2].notes.map((n) => n.text)).toEqual([
      'A **Room** is not a **Hall**. Rooms have walls; Halls are big.',
      'A **Category** is not a **spare room**, which names no word.',
    ]);
  });
});

describe('parseContext fails loudly, naming the line', () => {
  const fails = (text, message) => expect(() => parseContext(text, 'x.md')).toThrow(message);

  it('on a word with no definition', () => fails('## S\n\n**Lonely**:\n\n**Next**:\nA thing.\n', 'x.md:3: the word "Lonely" has no definition'));
  it('on a word without its colon', () => fails('## S\n\n**Broken**\nA thing.\n', 'x.md:3: this looks like a word'));
  it('on a word without its colon after another word', () => fails('## S\n\n**W**:\nA.\n_Avoid_: x\n\n**Broken**\nB.\n', 'x.md:7: this looks like a word'));
  it('on a word written "**Term:**"', () => fails('## S\n\n**Broken:**\nA thing.\n', 'x.md:3: this looks like a word'));
  it('on an unknown field', () => fails('## S\n\n**W**:\nA thing.\n_Relationships_: many\n', 'x.md:5: an unknown "_Relationships_:" line in "W"'));
  it('on text after the Avoid line', () => fails('## S\n\n**W**:\nA thing.\n_Avoid_: x\nMore.\n', 'x.md:6: text after the "_Avoid_:" line of "W"'));
  it('on an Avoid line that belongs to no word', () => fails('## S\n\n_Avoid_: x\n', 'x.md:3: an "_Avoid_:" line that belongs to no word'));
  it('on text that belongs to no word', () => fails('## S\n\nA stray paragraph.\n', 'x.md:3: text that belongs to no word'));
  it('on a deeper heading', () => fails('## S\n\n### Sub\n', 'x.md:3: a "### " heading'));
  it('on a word defined twice', () => fails('## S\n\n**W**:\nA.\n\n**w**:\nB.\n', 'x.md:6: "w" is defined twice (first on line 3)'));
  it('on an empty section', () => fails('## S\n\n## T\n\n**W**:\nA.\n', 'x.md:1: the section "S" is empty'));
});

describe('looking a word up', () => {
  it('finds a word in any letter case, singular or plural', () => {
    expect(findDomainWord('rooms', parsed).term).toBe('Room');
    expect(findDomainWord('Room lists', parsed).term).toBe('Room List');
    expect(findDomainWord('Categories', parsed).term).toBe('Category');
    expect(findDomainWord('Halls', parsed).term).toBe('Hall');
    expect(findDomainWord('spare room', parsed)).toBeNull();
  });

  it('domainWordAnchor throws for an unknown word, naming it', () => {
    expect(() => domainWordAnchor('Spare room', parsed)).toThrow('Unknown domain word "Spare room"');
  });

  it('splitAvoid keeps commas inside brackets', () => {
    expect(splitAvoid('agenda, run of show (that is the staff printout of it), program (only the Workshops, Talks and Panels)'))
      .toEqual(['agenda', 'run of show (that is the staff printout of it)', 'program (only the Workshops, Talks and Panels)']);
  });
});

describe('the page Markdown', () => {
  const md = toMarkdown(parsed);

  it('makes a heading of each section and each word, with the Avoid words in plain form', () => {
    expect(md).toContain('## Places\n\n### Room\n\nA space with walls.\n\n*Words we avoid for this:* area, venue (for a big one, or a hall), spot');
    expect(md).toContain('### Annex\n\nA building added on');
  });

  it('links a bold word in a note to its heading, and leaves other bold text alone', () => {
    expect(md).toContain('- A [**Room**](#room) is not a [**Hall**](#hall).');
    expect(md).toContain('[**Category**](#category) is not a **spare room**');
  });

  it('keeps "<" from being read as a tag', () => {
    expect(toMarkdown(parseContext('## S\n\n**W**:\nLess than <b> and `<code>`.\n'))).toContain('Less than &lt;b> and `<code>`.');
  });
});

describe('the real CONTEXT.md', () => {
  const real = domainWords();

  it('parses, skipping only its title and introduction', () => {
    expect(real.skipped.map((s) => s.reason)).toEqual(['the title of the file', 'the introduction before the first section']);
    expect(domainWordList(real).length).toBeGreaterThan(40);
  });

  it('has the words the pages link to most, at stable anchors', () => {
    expect(domainWordHref('Event')).toBe('/domain-words/#event');
    expect(domainWordHref('Organization')).toBe('/domain-words/#organization');
    expect(domainWordHref('Partner Organization')).toBe('/domain-words/#partner-organization');
    expect(domainWordHref('Events')).toBe('/domain-words/#event');
    expect(domainWordHref('Review Sessions')).toBe('/domain-words/#review-session');
    expect(domainWordHref('Series')).toBe('/domain-words/#series');
  });

  it('gives every word a different anchor from every section', () => {
    const anchors = [...real.sections.map((s) => s.anchor), ...domainWordList(real).map((w) => w.anchor)];
    expect(new Set(anchors).size).toBe(anchors.length);
  });

  it('every word has a definition', () => {
    for (const w of domainWordList(real)) expect(w.definition.join(' ').length, w.term).toBeGreaterThan(10);
  });
});

describe('the pages', () => {
  it('never link to CONTEXT.md on GitHub (the repository is private): they link to /domain-words/', () => {
    const root = resolve(here, '../../src');
    const hits = readdirSync(root, { recursive: true })
      .filter((f) => /\.(mdx?|astro|mjs|json)$/.test(f))
      .filter((f) => /github\.com\/[^)\s]*\/CONTEXT\.md/.test(readFileSync(resolve(root, f), 'utf8')));
    expect(hits).toEqual([]);
  });
});
