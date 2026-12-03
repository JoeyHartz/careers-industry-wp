import { defineConfig } from 'astro/config';
import starlight from '@astrojs/starlight';
import starlightLinksValidator from 'starlight-links-validator';

const group = (label, directory) => ({ label, items: [{ autogenerate: { directory } }] });

export default defineConfig({
  site: 'https://careers-industry-learn.pages.dev',
  // The Playground client (about 570 kB) is its own chunk, loaded only when a reader starts the live site.
  vite: { build: { chunkSizeWarningLimit: 1024 } },
  integrations: [
    starlight({
      title: 'Learn the Careers & Industry code',
      customCss: ['./src/styles/tokens.generated.css', './src/styles/brand.css'],
      plugins: [starlightLinksValidator()],
      sidebar: [
        { label: 'Start here', items: [{ slug: 'index' }] },
        {
          label: 'Learn',
          items: [
            group('Part 0: Foundations', 'learn/00-foundations'),
            group('Part 1', 'learn/01-part-1'),
            group('Part 2', 'learn/02-part-2'),
            group('Part 3', 'learn/03-part-3'),
            group('Part 4', 'learn/04-part-4'),
            group('Part 5', 'learn/05-part-5'),
            group('Part 6', 'learn/06-part-6'),
          ],
        },
        {
          label: 'Codebase',
          items: [
            group('Theme', 'codebase/careers-industry'),
            group('Plugin', 'codebase/careers-industry-core'),
            group('Checking & shipping', 'codebase/checking-and-shipping'),
          ],
        },
        group('Glossary', 'glossary'),
        group('Contributing', 'contributing'),
      ],
    }),
  ],
});
