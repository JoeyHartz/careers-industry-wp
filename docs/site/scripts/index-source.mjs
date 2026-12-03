// Builds src/generated/source-index.json: every in-scope file and every named function.
import { execFileSync, spawnSync } from 'node:child_process';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { basename, dirname, extname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { unitHash } from './units/hash.mjs';
import { jsUnits } from './units/js-units.mjs';
import { shUnits } from './units/sh-units.mjs';
import { ymlUnits } from './units/yml-units.mjs';

const here = dirname(fileURLToPath(import.meta.url));
const siteDir = resolve(here, '..');
const defaultRoot = resolve(siteDir, '../..');

const SCOPE_DIRS = ['careers-industry/', 'careers-industry-core/', 'tests/', 'tools/', 'dev/', '.github/workflows/'];
const SCOPE_FILES = new Set([
  'composer.json', 'package.json', '.phpcs.xml.dist', 'VERSION', '.gitignore', '.git-blame-ignore-revs',
]);
const LOCKFILES = new Set(['composer.lock', 'package-lock.json']);

const CODE = { '.php': 'php', '.js': 'js', '.py': 'python', '.sh': 'shell', '.yml': 'yaml', '.yaml': 'yaml' };
const MARKUP = {
  '.html': 'html', '.css': 'css', '.json': 'json', '.xml': 'xml', '.conf': 'text', '.txt': 'text', '.md': 'markdown',
};
const ASSET = {
  '.woff2': 'binary', '.ttf': 'binary', '.png': 'binary', '.jpg': 'binary', '.jpeg': 'binary',
  '.webp': 'binary', '.svg': 'xml', '.ico': 'binary', '.gif': 'binary',
};

export function inScope(path) {
  if (LOCKFILES.has(basename(path))) return false;
  return SCOPE_DIRS.some((d) => path.startsWith(d)) || SCOPE_FILES.has(path);
}

export function classify(path) {
  const ext = extname(path).toLowerCase();
  if (ext in CODE) return { kind: 'code', lang: CODE[ext] };
  if (ext in ASSET) return { kind: 'asset', lang: ASSET[ext] };
  if (ext in MARKUP) return { kind: 'markup', lang: MARKUP[ext] };
  // `.phpcs.xml.dist` is XML; everything else unnamed (VERSION, dotfiles, ...) is plain text markup.
  if (path.endsWith('.xml.dist')) return { kind: 'markup', lang: 'xml' };
  return { kind: 'markup', lang: 'text' };
}

function external(cmd, args, text, path) {
  const r = spawnSync(cmd, args, { input: text, encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 });
  if (r.status !== 0) throw new Error(`Cannot parse ${path}: ${cmd} failed: ${(r.stderr || r.error || '').toString().trim()}`);
  return JSON.parse(r.stdout);
}

function rawUnits(path, text, lang) {
  switch (lang) {
    case 'php': return external('php', [resolve(here, 'units/php-units.php')], text, path);
    case 'python': return external('python3', ['-I', resolve(here, 'units/py-units.py')], text, path);
    case 'js': return jsUnits(text, path);
    case 'shell': return shUnits(text);
    case 'yaml': {
      try {
        return ymlUnits(text);
      } catch (e) {
        throw new Error(`Cannot parse ${path}: ${e.message}`);
      }
    }
    default: return [];
  }
}

function splitLines(text) {
  return text.replace(/\r?\n$/, '').split(/\r?\n/);
}

// Units of one file, with ids, line ranges and hashes. Dispatches on the file extension.
export function listUnits(path, text) {
  const { kind, lang } = classify(path);
  if (kind !== 'code') return [];
  const lines = splitLines(text);
  const seen = new Map();
  return rawUnits(path, text, lang).map((u) => {
    // Two units with one name in one file (e.g. conditional PHP definitions) get a numeric suffix.
    const count = (seen.get(u.name) || 0) + 1;
    seen.set(u.name, count);
    const name = count === 1 ? u.name : `${u.name}~${count}`;
    return {
      id: `${path}#${name}`,
      file: path,
      name,
      kind: u.kind,
      lang,
      start: u.start,
      end: u.end,
      hash: unitHash(lines.slice(u.start - 1, u.end)),
    };
  });
}

export function buildIndex(root = defaultRoot) {
  const listed = execFileSync('git', ['ls-files', '-z'], { cwd: root, encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 });
  const paths = listed.split('\0').filter(Boolean).filter(inScope).sort();
  const files = [];
  const units = [];
  for (const path of paths) {
    const { kind, lang } = classify(path);
    if (lang === 'binary') {
      files.push({ path, kind, lang, lines: 0 });
      continue;
    }
    const text = readFileSync(resolve(root, path), 'utf8');
    files.push({ path, kind, lang, lines: text === '' ? 0 : splitLines(text).length });
    units.push(...listUnits(path, text));
  }
  return { files, units };
}

function main() {
  const argv = process.argv.slice(2);
  const i = argv.indexOf('--root');
  const root = i >= 0 ? resolve(argv[i + 1]) : defaultRoot;
  const index = buildIndex(root);
  const out = resolve(siteDir, 'src/generated/source-index.json');
  mkdirSync(dirname(out), { recursive: true });
  writeFileSync(out, `${JSON.stringify(index, null, 1)}\n`);
  console.log(`source index: ${index.files.length} files, ${index.units.length} units`);
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  try {
    main();
  } catch (e) {
    console.error(e.message);
    process.exit(1);
  }
}
