// The voice guide (how the site speaks to visitors), read from the repository's docs/voice.md.
// Runs at build time only: the Writing for visitors page is made from docs/voice.md each time the site is built, never pasted.
//
// docs/voice.md is ordinary Markdown with one "# " title. The page has its own title, so the title line is left out;
// everything after it (the introduction, the "## " sections, lists and tables) is shown as written.
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { repoRoot, repoFileReload } from './repo-file.mjs';

/** Where the Writing for visitors page lives. */
export const VOICE_GUIDE_PATH = '/contributing/voice/';

/** The absolute path of the repository's docs/voice.md. */
export function voiceGuidePath() {
  return join(repoRoot(), 'docs', 'voice.md');
}

/** docs/voice.md's text. Read again on every call, so a running dev server sees an edit. */
export function voiceGuide() {
  return readFileSync(voiceGuidePath(), 'utf8');
}

// Keeps "<" from being read as a tag, outside `code`.
const escapeText = (s) => s.split(/(`[^`]*`)/).map((part, i) => (i % 2 ? part : part.replaceAll('<', '&lt;'))).join('');

/**
 * The page's body, as Markdown: the file without its "# " title. Throws, naming the file and the line, when the file
 * does not start with a title, has a second one, or has nothing after it, so the page is never quietly wrong.
 * Because the headings are real headings, Astro gives each an id and the page's contents list shows them.
 */
export function toMarkdown(text, file = 'docs/voice.md') {
  const lines = text.replace(/\r\n?/g, '\n').split('\n');
  const fail = (n, message) => {
    throw new Error(`${file}:${n}: ${message}\n  ${lines[n - 1] ?? ''}`);
  };
  const first = lines.findIndex((l) => l.trim() !== '');
  if (first < 0 || !/^#\s+\S/.test(lines[first])) fail(first < 0 ? 1 : first + 1, 'the file must start with a "# " title');
  lines.forEach((l, i) => {
    if (i > first && /^#\s+\S/.test(l)) fail(i + 1, 'a second "# " title; only one is allowed (the page has its own)');
  });
  const body = lines.slice(first + 1).join('\n').trim();
  if (body === '') fail(first + 1, 'the file is empty after its title');
  return `${escapeText(body)}\n`;
}

/**
 * The Markdown plugin (markdown.processor in astro.config.mjs) that puts the guide in the page: it swaps a
 * <VoiceGuide /> element for the file's headings, lists and tables.
 */
export const voiceGuidePlugin = {
  name: 'voice-guide',
  mdxJsxFlowElement(node, ctx) {
    if (node.name !== 'VoiceGuide') return;
    ctx.replaceNode(node, { raw: toMarkdown(voiceGuide()), mdxExpressions: false });
  },
};

/** A Vite plugin for `npm run dev`: an edit to docs/voice.md remakes the Writing for visitors page (repoFileReload). */
export function voiceGuideReload() {
  return repoFileReload('voice-guide-reload', voiceGuidePath, join('contributing', 'voice.mdx'));
}
