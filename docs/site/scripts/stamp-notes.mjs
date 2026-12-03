// Usage: node scripts/stamp-notes.mjs <note-id>...   (npm run stamp-notes -- <note-id>...)
// Sets each named code note's hash (src/data/code-notes.json) to its function's current hash. Run it only after you
// have read the function again and checked that the note is still true (or changed its status or words to match).
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { buildIndex } from './index-source.mjs';

const here = dirname(fileURLToPath(import.meta.url));

/** The notes with the named ones' hashes refreshed, a line of output per id, whether any changed, and whether any id failed. */
export function stampNotes(notes, ids, index) {
  const hashes = new Map(index.units.map((u) => [u.id, u.hash]));
  const out = notes.map((n) => ({ ...n }));
  const lines = [];
  let failed = false;
  let changed = false;
  for (const id of ids) {
    const note = out.find((n) => n.id === id);
    if (!note) {
      lines.push(`unknown note ${id}`);
      failed = true;
      continue;
    }
    const now = hashes.get(note.unit);
    if (!now) {
      lines.push(`cannot stamp ${id}: ${note.unit} is not in the source index (renamed or removed?)`);
      failed = true;
    } else if (now === note.hash) lines.push(`unchanged ${id} (${note.unit})`);
    else {
      note.hash = now;
      changed = true;
      lines.push(`stamped ${id} (${note.unit})`);
    }
  }
  return { notes: out, lines, changed, failed };
}

function main() {
  const ids = process.argv.slice(2);
  if (ids.length === 0) {
    console.error('usage: node scripts/stamp-notes.mjs <note-id>...');
    process.exit(1);
  }
  const file = resolve(here, '../src/data/code-notes.json');
  const r = stampNotes(JSON.parse(readFileSync(file, 'utf8')), ids, buildIndex());
  if (r.changed) writeFileSync(file, `${JSON.stringify(r.notes, null, 1)}\n`);
  for (const l of r.lines) console.log(l);
  if (r.failed) process.exit(1);
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) main();
