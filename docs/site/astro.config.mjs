import { defineConfig } from 'astro/config';
import starlight from '@astrojs/starlight';
import starlightLinksValidator from 'starlight-links-validator';
import { satteri } from '@astrojs/markdown-satteri';
import { fnAnchorsPlugin } from './src/lib/fn-anchor.mjs';
import { domainWordsPlugin, domainWordsReload } from './src/lib/domain-words.mjs';
import { voiceGuidePlugin, voiceGuideReload } from './src/lib/voice-guide.mjs';
import { LEARN_PARTS } from './src/lib/sections.mjs';

const group = (label, directory) => ({ label, items: [{ autogenerate: { directory } }] });

export default defineConfig({
  site: 'https://careers-industry-learn.pages.dev',
  // The Playground client (about 570 kB) is its own chunk, loaded only when a reader starts the live site.
  // domainWordsReload, voiceGuideReload: in `npm run dev`, an edit to CONTEXT.md or docs/voice.md remakes its page.
  vite: { build: { chunkSizeWarningLimit: 1024 }, plugins: [domainWordsReload(), voiceGuideReload()] },
  // Each <Function> entry's #fn- anchor, written into the page's source so the links validator can check links to it.
  // The Domain words page's words, from CONTEXT.md, as real headings, so links to them are checked too.
  // The Writing for visitors page's sections and tables, from docs/voice.md, the same way.
  markdown: { processor: satteri({ mdastPlugins: [fnAnchorsPlugin, domainWordsPlugin, voiceGuidePlugin] }) },
  integrations: [
    starlight({
      title: 'Learn the Careers & Industry code',
      customCss: ['./src/styles/tokens.generated.css', './src/styles/brand.css'],
      plugins: [starlightLinksValidator()],
      sidebar: [
        { label: 'Start here', items: [{ slug: 'start-here' }] },
        {
          label: 'Learn',
          items: LEARN_PARTS.map(([label, dir]) => group(label, dir)),
        },
        {
          label: 'Codebase',
          items: [
            { slug: 'codebase', label: 'About Codebase' },
            group('Theme', 'codebase/careers-industry'),
            group('Plugin', 'codebase/careers-industry-core'),
            group('Checking & shipping', 'codebase/checking-and-shipping'),
          ],
        },
        group('Glossary', 'glossary'),
        group('Domain words', 'domain-words'),
        group('Contributing', 'contributing'),
      ],
    }),
  ],
});
