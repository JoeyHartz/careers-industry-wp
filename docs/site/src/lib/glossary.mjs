// Reads the glossary (src/data/glossary.json) for <Term> and the Glossary page. Runs at build time only.
import glossary from '../data/glossary.json' with { type: 'json' };

const REF = /\[\[([^\]|]+)(?:\|([^\]]+))?\]\]/g;

/** The entry for key. Throws naming the key when the glossary has no such entry, so the build stops. */
export function getTerm(key) {
  if (!Object.hasOwn(glossary, key)) throw new Error(`Unknown glossary term "${key}"`);
  return glossary[key];
}

/** The keys a text refers to with [[key]] or [[key|text]], in order. */
export function refs(text) {
  return [...text.matchAll(REF)].map((m) => m[1]);
}

const escape = (s) => s.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');

/**
 * A long definition as HTML: [[key]] becomes a link to that entry (its term as written, or the text after "|"),
 * `code` becomes <code>, and everything else is escaped.
 */
export function renderLong(text) {
  return escape(text)
    .replace(REF, (_, key, label) => `<a href="/glossary/#${key}">${label ?? getTerm(key).term}</a>`)
    .replace(/`([^`]+)`/g, '<code>$1</code>');
}

/** Every entry with its key, sorted A to Z by term. */
export function entries() {
  return Object.entries(glossary)
    .map(([key, e]) => ({ key, ...e }))
    .sort((a, b) => a.term.toLowerCase().localeCompare(b.term.toLowerCase()));
}

let tips = 0;
/** A new id for a Term's tooltip, unique across the whole build (a component's own frontmatter runs afresh each time). */
export function tipId(key) {
  return `term-tip-${key}-${++tips}`;
}
