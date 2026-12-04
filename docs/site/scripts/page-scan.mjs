// Shared by coverage.mjs, stamp.mjs and agent-docs.mjs: finds <Function> (and Learn <Walkthrough>) tags in a page, skipping code examples and MDX
// comments, and reads the plain text the agent reference needs (summaries, a page's description and purpose).
import YAML from 'yaml';

// Replaces fenced and inline code with spaces (newlines kept), so offsets still match the original text.
export function maskCode(text) {
  const lines = text.split('\n');
  let fence = null;
  const out = lines.map((line) => {
    if (fence) {
      const close = line.match(/^ {0,3}(`{3,}|~{3,})\s*$/);
      if (close && close[1][0] === fence[0] && close[1].length >= fence.length) fence = null;
      return ' '.repeat(line.length);
    }
    const open = line.match(/^ {0,3}(`{3,}|~{3,})/);
    if (open) {
      fence = open[1];
      return ' '.repeat(line.length);
    }
    return line.replace(/(`+)[^`\n]*?\1/g, (m) => ' '.repeat(m.length));
  });
  return out.join('\n');
}

// Replaces MDX comments, {/* … */}, with spaces (newlines kept). Run on text whose code is already masked, so a
// comment shown inside a code example stays an example.
export function maskComments(text) {
  return text.replace(/\{\s*\/\*[\s\S]*?\*\/\s*\}/g, (m) => m.replace(/[^\n]/g, ' '));
}

// Returns each real <Function ...> opening tag with its attributes and position.
export function findFunctionTags(text) {
  return findTags(text, 'Function');
}

// Returns each real opening tag of the named component (Function, Walkthrough…) with its attributes and position.
export function findTags(text, tagName) {
  const masked = maskComments(maskCode(text));
  const tags = [];
  for (const m of masked.matchAll(new RegExp(`<${tagName}\\s[^>]*>`, 'g'))) {
    const attrs = {};
    for (const a of m[0].matchAll(/(\w+)="([^"]*)"/g)) {
      attrs[a[1]] = { value: a[2], index: m.index + a.index, length: a[0].length };
    }
    tags.push({ index: m.index, text: m[0], attrs });
  }
  return tags;
}

/**
 * MDX as plain text, for the agent reference: a <Term> or a link becomes its words, other tags and bold are dropped,
 * inline code stays in backticks, and runs of white space become one space.
 */
export function plainText(mdx) {
  // Inline code is set aside first, so a tag or a bracket inside it (`<main>`) stays as written.
  const codes = [];
  const masked = mdx.replace(/(`+)([^`]|[^`][\s\S]*?[^`])\1(?!`)/g, (m) => `\u0000${codes.push(m) - 1}\u0000`);
  return masked
    .replace(/<Term\b[^>]*>([\s\S]*?)<\/Term>/g, '$1')
    .replace(/<\/?[A-Za-z][^>]*>/g, ' ')
    .replace(/\{\s*\/\*[\s\S]*?\*\/\s*\}/g, ' ')
    .replace(/\[([^\]]+)\]\([^)]*\)/g, '$1')
    .replace(/\*\*([^*]+)\*\*/g, '$1')
    .replace(/\s+/g, ' ')
    .replace(/ ([.,;:!?)])/g, '$1')
    .trim()
    .replace(/\u0000(\d+)\u0000/g, (_, i) => codes[Number(i)].replace(/\s+/g, ' '));
}

/** Each real <Function> entry: its file, name and hash, the text inside it, and its <Summary> as plain text. */
export function findFunctionBlocks(text) {
  const masked = maskComments(maskCode(text));
  return findFunctionTags(text)
    .filter((t) => t.attrs.file && t.attrs.name)
    .map((t) => {
      const from = t.index + t.text.length;
      const close = masked.indexOf('</Function>', from);
      const body = text.slice(from, close < 0 ? text.length : close);
      const s = /<Summary>([\s\S]*?)<\/Summary>/.exec(body);
      return { file: t.attrs.file.value, name: t.attrs.name.value, hash: t.attrs.hash?.value ?? '', index: t.index, body, summary: s ? plainText(s[1]) : '' };
    });
}

/** A page's title, description and source from its frontmatter, and the first paragraph of "What this file is for". */
export function pageInfo(text) {
  const m = text.match(/^---\r?\n([\s\S]*?)\r?\n---/);
  const data = (m && YAML.parse(m[1])) || {};
  const masked = maskComments(maskCode(text));
  const h = /^## What this file is for\s*$/m.exec(masked);
  let purpose = '';
  if (h) {
    const rest = text.slice(h.index + h[0].length).replace(/^\s*\n/, '');
    const para = rest.split(/\r?\n\s*\r?\n/)[0] ?? '';
    if (!/^\s*(#|<[A-Z]|import )/.test(para)) purpose = plainText(para);
  }
  const str = (v) => (typeof v === 'string' ? v : '');
  return { title: str(data.title), description: str(data.description), source: str(data.source), purpose };
}
