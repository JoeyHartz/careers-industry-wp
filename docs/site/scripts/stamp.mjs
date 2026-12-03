// Usage: node scripts/stamp.mjs <page.mdx>...
// Rewrites each <Function> tag's hash to the function's current hash. Run it after you have
// checked that the page's prose still matches the code.
import { readFileSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { buildIndex } from './index-source.mjs';
import { findFunctionTags } from './page-scan.mjs';

export function stampText(text, index) {
  const hashes = new Map(index.units.map((u) => [u.id, u.hash]));
  const edits = [];
  for (const tag of findFunctionTags(text)) {
    const { file, name, hash } = tag.attrs;
    if (!file || !name || !hash) continue;
    const now = hashes.get(`${file.value}#${name.value}`);
    if (now && now !== hash.value) edits.push({ at: hash.index, from: hash.length, to: `hash="${now}"` });
  }
  let out = text;
  for (const e of edits.sort((a, b) => b.at - a.at)) out = out.slice(0, e.at) + e.to + out.slice(e.at + e.from);
  return out;
}

function main() {
  const pages = process.argv.slice(2);
  if (pages.length === 0) {
    console.error('usage: node scripts/stamp.mjs <page.mdx>...');
    process.exit(1);
  }
  const index = buildIndex();
  for (const p of pages) {
    const before = readFileSync(p, 'utf8');
    const after = stampText(before, index);
    if (after !== before) writeFileSync(p, after);
    console.log(`${after === before ? 'unchanged' : 'stamped'} ${p}`);
  }
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) main();
