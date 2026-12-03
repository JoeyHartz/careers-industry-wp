// Reads the real repository code the docs show, using the source index (scripts/index-source.mjs).
// Runs at build time only: in Astro components and in unit tests.
import { existsSync, readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { slug } from 'github-slugger';
import index from '../generated/source-index.json' with { type: 'json' };

const units = new Map(index.units.map((u) => [u.id, u]));
const files = new Map(index.files.map((f) => [f.path, f]));

// The repo root: the folder above the one holding docs/site. Found from the working directory, because
// Astro bundles this module into dist/ where import.meta.url no longer points at src/.
export function repoRoot() {
  for (let dir = process.cwd(); ; dir = dirname(dir)) {
    if (existsSync(join(dir, 'docs', 'site', 'package.json'))) return dir;
    if (dirname(dir) === dir) throw new Error(`Cannot find the repository root from ${process.cwd()}`);
  }
}

const missing = (id) => new Error(`${id} is not in the source index (renamed or removed?)`);

/** The index entry for file#name. Throws when the index has no such unit. */
export function getUnit(file, name) {
  const unit = units.get(`${file}#${name}`);
  if (!unit) throw missing(`${file}#${name}`);
  return unit;
}

/** The code of file#name, or of the whole file when name is left out, with its 1-based start and end lines. */
export function getCode(file, name) {
  const entry = files.get(file);
  if (!entry) throw missing(name ? `${file}#${name}` : file);
  const { start, end } = name ? getUnit(file, name) : { start: 1, end: entry.lines };
  if (entry.lang === 'binary') throw new Error(`${file} is a binary file and has no code to show`);
  const lines = readFileSync(join(repoRoot(), file), 'utf8').split('\n');
  return { code: lines.slice(start - 1, end).join('\n'), lang: entry.lang, start, end };
}

/** Checks a walkthrough step's lines ("3" or "2-5", counted from 1 at the unit's first line) and returns [from, to]. */
export function checkStep(file, name, lines) {
  const unit = getUnit(file, name);
  const n = unit.end - unit.start + 1;
  const m = /^\s*(\d+)\s*(?:[-–]\s*(\d+)\s*)?$/.exec(String(lines ?? ''));
  const from = m ? Number(m[1]) : NaN;
  const to = m ? Number(m[2] ?? m[1]) : NaN;
  if (!(from >= 1 && to >= from && to <= n)) {
    throw new Error(`Walkthrough ${file}#${name}: step "${lines}" is outside the function's ${n} lines`);
  }
  return [from, to];
}

/** The anchor of a Function entry (defined with the remark plugin that writes it into the page's source). */
export { fnAnchor } from './fn-anchor.mjs';

const PACKAGES = ['careers-industry/', 'careers-industry-core/'];

/**
 * The Codebase page address for a file: the id Starlight gives the page that explains it. The page's own path is the
 * file's path without its extension, under codebase/ for theme and plugin files and under codebase/checking-and-shipping/
 * for everything else, with a leading dot dropped from each segment (.github/workflows/ci.yml →
 * checking-and-shipping/github/workflows/ci.mdx). Astro passes each segment through github-slugger's slug (lowercase,
 * dots and most punctuation removed), so that is done here too. A folder's own overview page is <dir>/index.mdx, which
 * Astro addresses as <dir>/, so a file whose name slugs to "index" gets the page <dir>/index-<ext>.mdx instead
 * (templates/index.html → templates/index-html/). Likewise, when another file in the same folder has the same name once
 * its extension is dropped (admin.css and admin.js), each keeps its extension: assets/admin-css/ and assets/admin-js/.
 * `paths` is the list of files to check that against: every file in the source index unless given.
 */
const indexPaths = index.files.map((f) => f.path);
const stem = (name) => slug(name.replace(/(.)\.[^./]+$/, '$1').replace(/^\./, ''));

export function codebasePath(file, paths = indexPaths) {
  const name = file.split('/').pop();
  const dir = file.slice(0, file.length - name.length);
  const ext = /.\.([^./]+)$/.exec(name)?.[1];
  const segs = file.replace(/(.)\.[^./]+$/, '$1').split('/').map((seg) => slug(seg.replace(/^\./, '')));
  const shared = paths.some((p) => p !== file && p.startsWith(dir) && !p.slice(dir.length).includes('/') && stem(p.slice(dir.length)) === segs.at(-1));
  if (segs.at(-1) === 'index') segs[segs.length - 1] = ext ? `index-${slug(ext)}` : 'index-file';
  else if (shared && ext) segs[segs.length - 1] += `-${slug(ext)}`;
  const base = PACKAGES.some((p) => file.startsWith(p)) ? 'codebase' : 'codebase/checking-and-shipping';
  return `/${base}/${segs.join('/')}/`;
}
