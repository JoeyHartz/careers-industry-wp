// The facts and code notes as the site shows them: read and checked once per build, strictly (a bad entry, a call to
// a function that doesn't exist, or a note or facts entry whose function is gone stops the build). Function.astro
// asks glance() for each entry's "At a glance" box and Known quirks.
import { join } from 'node:path';
import index from '../generated/source-index.json' with { type: 'json' };
import { loadPages } from '../../scripts/coverage.mjs';
import { glanceFor, loadFactsAndNotes } from './facts.mjs';
import { fnAnchor } from './fn-anchor.mjs';
import { pageUrl } from './page-url.mjs';
import { repoRoot } from './source.mjs';

let cached;

function data() {
  if (cached) return cached;
  const siteDir = join(repoRoot(), 'docs', 'site');
  const loaded = loadFactsAndNotes(siteDir, index, { strict: true });
  // Where each function's entry is: the first Codebase page (by path) that has a <Function> for it.
  const where = new Map();
  for (const page of loadPages(siteDir)) {
    for (const fn of page.functions) {
      const id = `${fn.file}#${fn.name}`;
      if (!where.has(id)) where.set(id, `${pageUrl(`${page.path}`)}#${fnAnchor(fn.name)}`);
    }
  }
  cached = { ...loaded, where };
  return cached;
}

/** The "At a glance" view of file#name (src/lib/facts.mjs, glanceFor), or null when there is nothing to show. */
export function glance(file, name) {
  return glanceFor(`${file}#${name}`, data());
}
