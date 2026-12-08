// What the pages made from a repository file at build time share (Domain words from CONTEXT.md, Writing for visitors
// from docs/voice.md): finding the repository root, and reloading the page in `npm run dev` when the file changes.
import { existsSync } from 'node:fs';
import { dirname, join } from 'node:path';

/** The repository root: the folder above the one holding docs/site, found from the working directory (as in source.mjs). */
export function repoRoot() {
  for (let dir = process.cwd(); ; dir = dirname(dir)) {
    if (existsSync(join(dir, 'docs', 'site', 'package.json'))) return dir;
    if (dirname(dir) === dir) throw new Error(`Cannot find the repository root from ${process.cwd()}`);
  }
}

/**
 * A Vite plugin (vite.plugins in astro.config.mjs) for `npm run dev`. The file is outside the site, so the dev server
 * does not watch it. This watches `file` and, when it changes, tells the server that `pagePath` (relative to
 * src/content/docs) changed, so the page is made again and the browser reloads. `npm run build` reads the file afresh
 * every time and needs nothing.
 */
export function repoFileReload(name, file, pagePath) {
  return {
    name,
    apply: 'serve',
    configureServer(server) {
      const page = join(server.config.root, 'src', 'content', 'docs', pagePath);
      server.watcher.add(file());
      const remake = () => server.watcher.emit('change', page);
      // An editor or git may replace the file rather than write into it: the old one is removed ("unlink") and a new
      // one written, which the watcher may not report. So after an unlink, watch the path again and, once the new file
      // is there, remake the page.
      server.watcher.on('all', (event, changed) => {
        if (changed !== file()) return;
        if (event === 'change' || event === 'add') remake();
        if (event === 'unlink') {
          server.watcher.add(file());
          setTimeout(() => existsSync(file()) && remake(), 200);
        }
      });
    },
  };
}
