import { describe, it, expect } from 'vitest';
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { toMarkdown, voiceGuidePath, voiceGuide, voiceGuidePlugin } from '../../src/lib/voice-guide.mjs';
import GithubSlugger from 'github-slugger';

const here = dirname(fileURLToPath(import.meta.url));
const fixture = readFileSync(resolve(here, '../fixtures/voice-guide/voice.md'), 'utf8');

describe('toMarkdown', () => {
  const md = toMarkdown(fixture);

  it('leaves the file title to the page, and keeps its introduction', () => {
    expect(md).not.toMatch(/^# /m);
    expect(md).toContain('How the site speaks.');
  });

  it('keeps the headings, lists and tables', () => {
    expect(md).toContain('## Who is speaking');
    expect(md).toContain('- Never "staff" in text a visitor reads.');
    expect(md).toContain('| Use | Not |\n| --- | --- |\n| Industry Relations | Careers staff |');
  });

  it('keeps code spans and stops a bare "<" being read as a tag', () => {
    expect(toMarkdown('# T\n\nUse `<b>` not <b> here.\n')).toContain('Use `<b>` not &lt;b> here.');
  });

  it('refuses a file with no title or with a second "# " title', () => {
    expect(() => toMarkdown('## A\n\ntext\n')).toThrow(/title/);
    expect(() => toMarkdown('# A\n\n# B\n')).toThrow(/voice.md:3:/);
  });

  it('refuses an empty file', () => {
    expect(() => toMarkdown('# A\n')).toThrow(/empty/);
  });
});

describe('heading ids', () => {
  it('are made the way Astro makes them, so the contents list can use them', () => {
    const slugger = new GithubSlugger();
    const ids = [...toMarkdown(fixture).matchAll(/^## (.*)$/gm)].map((m) => slugger.slug(m[1]));
    expect(ids).toEqual(['who-is-speaking', 'names-to-keep-consistent', 'names-to-keep-consistent-1']);
  });
});

describe('the repository file', () => {
  it('is docs/voice.md and has the sections the page shows', () => {
    expect(voiceGuidePath()).toMatch(/docs[\\/]voice\.md$/);
    expect(voiceGuide()).toContain('## The baseline');
  });
});

describe('voiceGuidePlugin', () => {
  it('replaces a <VoiceGuide /> element with the guide, and leaves other elements alone', () => {
    const calls = [];
    const ctx = { replaceNode: (node, replacement) => calls.push({ node, replacement }) };
    voiceGuidePlugin.mdxJsxFlowElement({ name: 'Other' }, ctx);
    expect(calls).toEqual([]);
    const node = { name: 'VoiceGuide' };
    voiceGuidePlugin.mdxJsxFlowElement(node, ctx);
    expect(calls[0].node).toBe(node);
    expect(calls[0].replacement.raw).toContain('## Who is speaking');
    expect(calls[0].replacement.mdxExpressions).toBe(false);
  });
});
