import { defineConfig } from 'astro/config';
import starlight from '@astrojs/starlight';
import starlightLinksValidator from 'starlight-links-validator';
import { satteri } from '@astrojs/markdown-satteri';
import { fnAnchorsPlugin } from './src/lib/fn-anchor.mjs';
import { domainWordsPlugin, domainWordsReload } from './src/lib/domain-words.mjs';

const group = (label, directory) => ({ label, items: [{ autogenerate: { directory } }] });

export default defineConfig({
  site: 'https://careers-industry-learn.pages.dev',
  // The Playground client (about 570 kB) is its own chunk, loaded only when a reader starts the live site.
  // domainWordsReload: in `npm run dev`, an edit to CONTEXT.md remakes the Domain words page.
  vite: { build: { chunkSizeWarningLimit: 1024 }, plugins: [domainWordsReload()] },
  // Each <Function> entry's #fn- anchor, written into the page's source so the links validator can check links to it.
  // The Domain words page's words, from CONTEXT.md, as real headings, so links to them are checked too.
  markdown: { processor: satteri({ mdastPlugins: [fnAnchorsPlugin, domainWordsPlugin] }) },
  integrations: [
    starlight({
      title: 'Learn the Careers & Industry code',
      customCss: ['./src/styles/tokens.generated.css', './src/styles/brand.css'],
      plugins: [starlightLinksValidator()],
      sidebar: [
        { label: 'Start here', items: [{ slug: 'start-here' }] },
        {
          label: 'Learn',
          items: [
            group('Part 0: Foundations', 'learn/00-foundations'),
            group('Part 1: HTML & CSS', 'learn/01-html-and-css'),
            group('Part 2: JavaScript', 'learn/02-javascript'),
            group('Part 3: PHP basics', 'learn/03-php-basics'),
            group('Part 4: WordPress', 'learn/04-wordpress'),
            group("Part 5: How this site's features work", 'learn/05-features'),
            group('Part 6: Checking & shipping', 'learn/06-checking-and-shipping'),
          ],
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
