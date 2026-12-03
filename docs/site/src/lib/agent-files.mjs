// The files of the agent reference (docs/agents/, made by scripts/agent-docs.mjs), for the site to serve under /agents/.
import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { join, relative } from 'node:path';
import { repoRoot } from './source.mjs';

/** Every Markdown and JSON file in docs/agents/ (what the generator writes), sorted, as { path, text }. None when missing. */
export function agentFiles(dir = join(repoRoot(), 'docs', 'agents')) {
  if (!existsSync(dir)) return [];
  const walk = (d) => readdirSync(d, { withFileTypes: true }).flatMap((e) => (e.isDirectory() ? walk(join(d, e.name)) : [join(d, e.name)]));
  return walk(dir)
    .filter((p) => /\.(md|json)$/.test(p))
    .map((p) => ({ path: relative(dir, p).split('\\').join('/'), text: readFileSync(p, 'utf8') }))
    .sort((a, b) => (a.path < b.path ? -1 : 1));
}
