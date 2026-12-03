// The careers office's own words (Event, Partner Organization, Published…), read from the repository's CONTEXT.md.
// Runs at build time only: the Domain words page is made from CONTEXT.md each time the site is built, never pasted.
//
// CONTEXT.md is read as:
//   # Title, and anything before the first "## " heading   skipped: it describes the website, not a word
//   ## Section                                             a group of words
//   **Term**:                                              a word; its definition starts on the next line
//   definition line(s), and further paragraphs             (or on the same line, after the colon)
//   _Avoid_: a, b (note, with commas), c                    optional, last: the words not to use for it
//   - a list item                                          a note in the section (the Distinctions)
// Anything else stops the build, naming the line, so a word is never dropped without anyone noticing.
import { existsSync, readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import GithubSlugger from 'github-slugger';

/** Where the Domain words page lives. Its anchors are made from the headings it shows. */
export const DOMAIN_WORDS_PATH = '/domain-words/';

// The repository root: the folder above the one holding docs/site, found from the working directory (as in source.mjs).
function repoRoot() {
  for (let dir = process.cwd(); ; dir = dirname(dir)) {
    if (existsSync(join(dir, 'docs', 'site', 'package.json'))) return dir;
    if (dirname(dir) === dir) throw new Error(`Cannot find the repository root from ${process.cwd()}`);
  }
}

/** The absolute path of the repository's CONTEXT.md. */
export function contextPath() {
  return join(repoRoot(), 'CONTEXT.md');
}

const ENTRY = /^\*\*([^*]+?)\*\*:\s*(.*)$/;
const FIELD = /^_([^_]+)_:\s*(.*)$/;
const HEADING = /^(#{1,6})\s+(.*?)\s*#*\s*$/;
const ITEM = /^[-*+]\s+(.*)$/;

/** Splits "a, b (c, d), e" at the commas outside brackets: ["a", "b (c, d)", "e"]. */
export function splitAvoid(text) {
  const parts = [];
  let depth = 0;
  let current = '';
  for (const ch of text) {
    if (ch === '(' || ch === '[') depth++;
    if (ch === ')' || ch === ']') depth = Math.max(0, depth - 1);
    if (ch === ',' && depth === 0) {
      parts.push(current);
      current = '';
    } else current += ch;
  }
  parts.push(current);
  return parts.map((p) => p.trim()).filter(Boolean);
}

/**
 * Parses CONTEXT.md's text into its sections and words. Each section and word gets the anchor its heading has on the
 * Domain words page (github-slugger, in page order, the way Astro makes heading ids). Throws, naming the file and the
 * line, on anything it does not recognize. `skipped` lists the lines left out on purpose (the title and its intro).
 */
export function parseContext(text, file = 'CONTEXT.md') {
  const lines = text.replace(/\r\n?/g, '\n').split('\n');
  const fail = (n, message) => {
    throw new Error(`${file}:${n}: ${message}\n  ${lines[n - 1]}`);
  };
  const sections = [];
  const skipped = [];
  const terms = new Map();
  let section = null;
  let entry = null; // the word being read
  let note = null; // the list item being read
  let afterAvoid = false; // the word's _Avoid_ line has been read: nothing more may follow it
  let blank = true; // the previous line was blank (or this is the first line of a block)

  const closeEntry = () => {
    if (entry && entry.definition.length === 0) fail(entry.line, `the word "${entry.term}" has no definition`);
    entry = null;
    afterAvoid = false;
  };

  lines.forEach((raw, i) => {
    const n = i + 1;
    const line = raw.trimEnd();
    if (line.trim() === '') {
      blank = true;
      return;
    }
    const heading = HEADING.exec(line);
    if (heading) {
      closeEntry();
      note = null;
      if (heading[1].length === 1) {
        if (section) fail(n, 'a "# " title after the first section; only "## " sections may follow');
        skipped.push({ line: n, text: line, reason: 'the title of the file' });
      } else if (heading[1].length === 2) {
        section = { title: heading[2], line: n, entries: [], notes: [] };
        sections.push(section);
      } else fail(n, `a "${heading[1]} " heading; only "## " sections are understood`);
      blank = true;
      return;
    }
    if (!section) {
      skipped.push({ line: n, text: line, reason: 'the introduction before the first section' });
      return;
    }

    const start = ENTRY.exec(line);
    if (start) {
      closeEntry();
      note = null;
      const term = start[1].trim();
      const key = term.toLowerCase();
      if (terms.has(key)) fail(n, `"${term}" is defined twice (first on line ${terms.get(key)})`);
      terms.set(key, n);
      entry = { term, line: n, definition: [], avoid: [] };
      if (start[2]) entry.definition.push(start[2]);
      section.entries.push(entry);
      blank = false;
      return;
    }

    const item = ITEM.exec(line);
    if (item && (blank || note)) {
      closeEntry();
      note = { text: item[1], line: n };
      section.notes.push(note);
      blank = false;
      return;
    }

    if (note) {
      // A list item's next line, or a later paragraph of it (indented).
      if (blank && !/^\s/.test(raw)) fail(n, 'text after a list that is neither a word ("**Term**:") nor a list item');
      note.text += (blank ? '\n\n' : ' ') + line.trim();
      blank = false;
      return;
    }

    const field = FIELD.exec(line);
    if (field) {
      if (!entry) fail(n, `an "_${field[1]}_:" line that belongs to no word`);
      if (field[1] !== 'Avoid') fail(n, `an unknown "_${field[1]}_:" line in "${entry.term}"; only "_Avoid_:" is understood`);
      if (afterAvoid) fail(n, `a second "_Avoid_:" line in "${entry.term}"`);
      if (entry.definition.length === 0) fail(n, `"_Avoid_:" before "${entry.term}" has a definition`);
      entry.avoid = splitAvoid(field[2]);
      if (entry.avoid.length === 0) fail(n, `an empty "_Avoid_:" line in "${entry.term}"`);
      afterAvoid = true;
      blank = false;
      return;
    }

    // A paragraph that starts in bold is a word written wrongly ("**Term**" or "**Term:**"), not a definition.
    if ((blank || !entry) && /^\*\*/.test(line)) {
      fail(n, 'this looks like a word, but a word is written "**Term**:" with the colon after the closing "**"');
    }
    if (!entry) fail(n, 'text that belongs to no word: a word starts with "**Term**:"');
    if (afterAvoid) fail(n, `text after the "_Avoid_:" line of "${entry.term}"; "_Avoid_:" must come last`);
    if (blank && entry.definition.length > 0) entry.definition.push(line.trim());
    else if (entry.definition.length === 0) entry.definition.push(line.trim());
    else entry.definition[entry.definition.length - 1] += ` ${line.trim()}`;
    blank = false;
  });
  closeEntry();

  for (const s of sections) {
    if (s.entries.length === 0 && s.notes.length === 0) fail(s.line, `the section "${s.title}" is empty`);
  }

  // The anchors, in the order the page shows the headings: each section, then its words.
  const slugger = new GithubSlugger();
  for (const s of sections) {
    s.anchor = slugger.slug(s.title);
    for (const e of s.entries) e.anchor = slugger.slug(e.term);
  }
  return { sections, skipped };
}

let cache = null;
/** CONTEXT.md, parsed. Read again whenever the file changes, so a running dev server sees an edit. */
export function domainWords() {
  const path = contextPath();
  const text = readFileSync(path, 'utf8');
  if (cache?.text !== text) cache = { text, parsed: parseContext(text) };
  return cache.parsed;
}

/** Every word, in the order CONTEXT.md lists them, with its section's title. */
export function domainWordList(parsed = domainWords()) {
  return parsed.sections.flatMap((s) => s.entries.map((e) => ({ ...e, section: s.title })));
}

// The forms a word may take in a sentence: as written, and its plural or singular ("Events", "Series", "Categories").
function forms(text) {
  const t = text.trim().replace(/\s+/g, ' ').toLowerCase();
  const out = [t];
  if (t.endsWith('ies')) out.push(`${t.slice(0, -3)}y`);
  if (t.endsWith('es')) out.push(t.slice(0, -2));
  if (t.endsWith('s')) out.push(t.slice(0, -1));
  return out;
}

/** The word a piece of text names (any letter case, singular or plural), or null when it names none. */
export function findDomainWord(text, parsed = domainWords()) {
  const words = domainWordList(parsed);
  for (const form of forms(text)) {
    const hit = words.find((w) => w.term.toLowerCase() === form);
    if (hit) return hit;
  }
  return null;
}

/** The anchor of a word on the Domain words page ("Partner Organization" -> "partner-organization"). Throws for an unknown word. */
export function domainWordAnchor(term, parsed = domainWords()) {
  const hit = findDomainWord(term, parsed);
  if (!hit) throw new Error(`Unknown domain word "${term}" (not a word in CONTEXT.md)`);
  return hit.anchor;
}

/** The link to a word on the Domain words page: /domain-words/#event. */
export function domainWordHref(term, parsed = domainWords()) {
  return `${DOMAIN_WORDS_PATH}#${domainWordAnchor(term, parsed)}`;
}

// Keeps "<" from being read as a tag, outside `code`.
const escapeText = (s) => s.split(/(`[^`]*`)/).map((part, i) => (i % 2 ? part : part.replaceAll('<', '&lt;'))).join('');

// **Word** in a note becomes a link to that word's heading, when it names one.
function linkWords(text, parsed) {
  return text.replace(/\*\*([^*]+)\*\*/g, (whole, inner) => {
    const hit = findDomainWord(inner, parsed);
    return hit ? `[**${inner}**](#${hit.anchor})` : whole;
  });
}

/**
 * The Domain words page's body, as Markdown: "## Section", "### Word", its definition, and "Words we avoid for this".
 * Inline Markdown in CONTEXT.md (bold, italic, links) is kept as it is.
 */
export function toMarkdown(parsed = domainWords()) {
  const out = [];
  for (const s of parsed.sections) {
    out.push(`## ${s.title}`);
    for (const e of s.entries) {
      out.push(`### ${e.term}`);
      for (const p of e.definition) out.push(escapeText(p));
      if (e.avoid.length) out.push(`*Words we avoid for this:* ${escapeText(e.avoid.join(', '))}`);
    }
    if (s.notes.length) out.push(s.notes.map((note) => `- ${escapeText(linkWords(note.text, parsed)).replaceAll('\n\n', '\n\n  ')}`).join('\n\n'));
  }
  return `${out.join('\n\n')}\n`;
}

/**
 * The Markdown plugin (markdown.processor in astro.config.mjs) that puts the words in the page: it swaps a
 * <DomainWords /> element for toMarkdown()'s headings and paragraphs. Because they are real headings, Astro gives each
 * an id, the page's contents list shows the sections, and starlight-links-validator checks every #anchor link to them.
 */
export const domainWordsPlugin = {
  name: 'domain-words',
  mdxJsxFlowElement(node, ctx) {
    if (node.name !== 'DomainWords') return;
    ctx.replaceNode(node, { raw: toMarkdown(), mdxExpressions: false });
  },
};

/**
 * A Vite plugin (vite.plugins in astro.config.mjs) for `npm run dev`: CONTEXT.md is outside the site, so the dev server
 * does not watch it. This watches it and, when it changes, tells the server the Domain words page changed, so the page
 * is made again and the browser reloads. `npm run build` reads CONTEXT.md afresh every time and needs nothing.
 */
export function domainWordsReload() {
  return {
    name: 'domain-words-reload',
    apply: 'serve',
    configureServer(server) {
      const context = contextPath();
      const page = join(server.config.root, 'src', 'content', 'docs', 'domain-words', 'index.mdx');
      server.watcher.add(context);
      const remake = () => server.watcher.emit('change', page);
      // An editor or git may replace the file rather than write into it: the old one is removed ("unlink") and a new
      // one written, which the watcher may not report. So after an unlink, watch the path again and, once the new file
      // is there, remake the page.
      server.watcher.on('all', (event, file) => {
        if (file !== context) return;
        if (event === 'change' || event === 'add') remake();
        if (event === 'unlink') {
          server.watcher.add(context);
          setTimeout(() => existsSync(context) && remake(), 200);
        }
      });
    },
  };
}
