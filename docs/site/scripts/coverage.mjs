// Compares the source index with what the pages under src/content/docs/codebase/ document, checks that the
// walkthroughs in the Learn pages (src/content/docs/learn/) still match the functions they quote, and parses every
// page as MDX, so a page that would stop the build fails here in seconds.
import { appendFileSync, mkdirSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, relative, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { mdxToMdast } from 'satteri';
import YAML from 'yaml';
import { loadFactsAndNotes } from '../src/lib/facts.mjs';
import { findFunctionTags, findTags } from './page-scan.mjs';

const here = dirname(fileURLToPath(import.meta.url));

// A small glob matcher: ** crosses folders, * and ? stay inside one folder.
export function globToRegExp(glob) {
  let re = '';
  for (let i = 0; i < glob.length; i++) {
    const c = glob[i];
    if (c === '*') {
      if (glob[i + 1] === '*') {
        i++;
        if (glob[i + 1] === '/') {
          i++;
          re += '(?:.*/)?';
        } else re += '.*';
      } else re += '[^/]*';
    } else if (c === '?') re += '[^/]';
    else re += c.replace(/[.+^${}()|[\]\\]/g, '\\$&');
  }
  return new RegExp(`^${re}$`);
}

export function parsePage(path, text) {
  let data = {};
  const m = text.match(/^---\r?\n([\s\S]*?)\r?\n---/);
  if (m) {
    try {
      data = YAML.parse(m[1]) ?? {};
    } catch (e) {
      throw new Error(`${path}: frontmatter is not valid YAML: ${e.message}`);
    }
  }
  const functions = findFunctionTags(text)
    .filter((t) => t.attrs.file && t.attrs.name)
    .map((t) => ({ file: t.attrs.file.value, name: t.attrs.name.value, hash: t.attrs.hash?.value ?? '' }));
  return {
    path,
    source: typeof data.source === 'string' ? data.source : undefined,
    covers: Array.isArray(data.covers) ? data.covers.map(String) : [],
    functions,
  };
}

export function checkCoverage(index, pages) {
  const sources = new Set(pages.map((p) => p.source).filter(Boolean));
  const coverRes = pages.flatMap((p) => p.covers.map(globToRegExp));
  const fileCovered = (f) => (f.kind === 'asset' ? coverRes.some((re) => re.test(f.path)) : sources.has(f.path));
  const unitsById = new Map(index.units.map((u) => [u.id, u]));
  const documented = new Set();
  const orphans = [];
  const stale = [];
  for (const p of pages) {
    for (const fn of p.functions) {
      const id = `${fn.file}#${fn.name}`;
      const unit = unitsById.get(id);
      if (!unit) orphans.push({ page: p.path, id });
      else {
        documented.add(id);
        if (unit.hash !== fn.hash) stale.push({ page: p.path, id, was: fn.hash, now: unit.hash });
      }
    }
    if (p.source && !index.files.some((f) => f.path === p.source)) {
      orphans.push({ page: p.path, id: p.source, file: true });
    }
  }
  const missingFiles = index.files.filter((f) => !fileCovered(f)).map((f) => f.path);
  const missingUnits = index.units.filter((u) => !documented.has(u.id)).map((u) => u.id);
  const total = index.files.length + index.units.length;
  const done = total - missingFiles.length - missingUnits.length;
  const percent = total === 0 ? 100 : Math.floor((done / total) * 100);
  return { missingFiles, missingUnits, orphans, stale, percent, total, covered: done, fileCovered, documented };
}

/**
 * The Learn pages' walkthroughs: each <Walkthrough file name hash> under learn/ quotes a function line by line, so it
 * goes stale when the function changes, as a Codebase entry does. They never count toward the percentage. Returns the
 * stale and orphan walkthroughs, in the shape checkCoverage uses; a walkthrough with no hash yet counts as stale.
 * A stale walkthrough is only a warning (main keeps it apart as staleLearn), so a code change needn't rewrite a lesson;
 * an orphan fails strict mode like any orphan, since its function is gone.
 */
export function checkLearn(index, learnPages) {
  const unitsById = new Map(index.units.map((u) => [u.id, u]));
  const stale = [];
  const orphans = [];
  for (const p of learnPages) {
    for (const t of findTags(p.text, 'Walkthrough')) {
      if (!t.attrs.file || !t.attrs.name) continue;
      const id = `${t.attrs.file.value}#${t.attrs.name.value}`;
      const unit = unitsById.get(id);
      const hash = t.attrs.hash?.value ?? '';
      if (!unit) orphans.push({ page: p.path, id });
      else if (unit.hash !== hash) stale.push({ page: p.path, id, was: hash || '(none)', now: unit.hash });
    }
  }
  return { stale, orphans };
}

/**
 * The facts and code-notes problems. They never count toward the percentage; only a stale note fails strict mode.
 * noFacts: a documented function with no facts entry. The rest come from loadFactsAndNotes (src/lib/facts.mjs).
 */
export function checkExtras(r, { facts, orphanFacts, orphanNotes, staleNotes }) {
  const noFacts = [...r.documented].filter((id) => !facts.has(id)).sort();
  return { noFacts, orphanFacts, orphanNotes, staleNotes };
}

/**
 * Parses each page with the MDX parser the build uses, and returns { page, message } for each one it can't parse,
 * such as a bare "<b>" in prose that MDX reads as a tag left open. Code and comments are MDX's own business.
 */
export function checkMdx(pages) {
  const problems = [];
  for (const p of pages) {
    try {
      mdxToMdast(p.text);
    } catch (e) {
      problems.push({ page: p.path, message: String(e.message).split('\n')[0] });
    }
  }
  return problems;
}

const badMdxLine = (b) => `bad-mdx ${b.page}: ${b.message} (put a literal tag in backticks)`;
const orphanLine = (o) => `orphan ${o.page}: ${o.id} no longer exists`;
const staleLine = (s) => `stale ${s.page}: ${s.id} changed (was ${s.was}, now ${s.now})`;
const staleNoteLine = (n) => `stale-note ${n.id}: ${n.unit} changed since the note was written (was ${n.was}, now ${n.now})`;
const orphanNoteLine = (n) => `orphan-note ${n.id}: ${n.unit} no longer exists`;
const orphanFactsLine = (id) => `orphan-facts ${id} no longer exists (src/data/facts/${id.split('#')[0]}.json)`;
const extraLines = (r) => [
  ...(r.orphanNotes ?? []).map(orphanNoteLine),
  ...(r.orphanFacts ?? []).map(orphanFactsLine),
];

// Orphan, stale and stale notes first: they are few and need action, while missing runs to thousands of lines, and
// GitHub shows only the first few annotations of a step. Then orphan facts or notes, which are warnings even when
// strict (the build itself stops on them), and no-facts last.
export function formatProblems(r, strict) {
  const tag = strict ? '::error::' : '::warning::';
  return [
    ...(r.badMdx ?? []).map((b) => `::error::${badMdxLine(b)}`),
    ...r.orphans.map((o) => tag + orphanLine(o)),
    ...r.stale.map((s) => tag + staleLine(s)),
    ...(r.staleLearn ?? []).map((s) => `::warning::${staleLine(s)}`),
    ...(r.staleNotes ?? []).map((n) => tag + staleNoteLine(n)),
    ...extraLines(r).map((l) => `::warning::${l}`),
    ...r.missingFiles.map((p) => `${tag}missing file ${p}`),
    ...r.missingUnits.map((id) => `${tag}missing ${id}`),
    ...(r.noFacts ?? []).map((id) => `::warning::no-facts ${id}`),
  ];
}

// The problems that fail the check when strict: everything but no-facts, stale Learn walkthroughs and the orphan facts
// and notes (the build stops on those). A stale note fails it, so a change that fixes or moves a code note's problem updates the note too.
// A page MDX can't parse fails it strict or not, as it fails the build.
const strictProblems = (r) =>
  r.orphans.length + r.stale.length + (r.staleNotes ?? []).length + r.missingFiles.length + r.missingUnits.length;

// A short Markdown summary for the GitHub run's summary page: the counts, and every orphan and stale entry.
export function formatSummary(r, strict) {
  const lines = [
    `## Docs coverage: ${r.percent}%`,
    '',
    `${r.covered} of ${r.total} files and functions are documented.${strict ? '' : ' Problems are warnings for now (strict is off).'}`,
    '',
    '| Problem | Count |',
    '|---|---|',
    `| Missing files | ${r.missingFiles.length} |`,
    `| Missing functions | ${r.missingUnits.length} |`,
    `| Orphan | ${r.orphans.length} |`,
    `| Stale | ${r.stale.length} |`,
    `| Stale walkthrough (warning) | ${(r.staleLearn ?? []).length} |`,
    `| No facts | ${(r.noFacts ?? []).length} |`,
    `| Stale note | ${(r.staleNotes ?? []).length} |`,
    `| Orphan note | ${(r.orphanNotes ?? []).length} |`,
    `| Orphan facts | ${(r.orphanFacts ?? []).length} |`,
    `| Bad MDX | ${(r.badMdx ?? []).length} |`,
  ];
  const listed = [...(r.badMdx ?? []).map(badMdxLine), ...r.orphans.map(orphanLine), ...r.stale.map(staleLine), ...(r.staleLearn ?? []).map(staleLine), ...(r.staleNotes ?? []).map(staleNoteLine), ...extraLines(r)];
  if (listed.length) lines.push('', ...listed.map((l) => `- ${l}`));
  return `${lines.join('\n')}\n`;
}

// Counts per top-level folder, for the Contributing > Coverage page.
export function byFolder(index, r) {
  const rows = new Map();
  const row = (path) => {
    const folder = path.includes('/') ? path.split('/')[0] : '(root files)';
    if (!rows.has(folder)) rows.set(folder, { folder, filesCovered: 0, filesTotal: 0, functionsCovered: 0, functionsTotal: 0, stale: 0 });
    return rows.get(folder);
  };
  for (const f of index.files) {
    const x = row(f.path);
    x.filesTotal++;
    if (r.fileCovered(f)) x.filesCovered++;
  }
  for (const u of index.units) {
    const x = row(u.file);
    x.functionsTotal++;
    if (r.documented.has(u.id)) x.functionsCovered++;
  }
  for (const s of r.stale) row(s.id.split('#')[0]).stale++;
  return [...rows.values()].sort((a, b) => a.folder.localeCompare(b.folder));
}

function walk(dir) {
  return readdirSync(dir, { withFileTypes: true }).flatMap((e) => {
    const p = join(dir, e.name);
    if (e.isDirectory()) return walk(p);
    return /\.mdx?$/.test(e.name) ? [p] : [];
  });
}

/** Every page under src/content/docs/<folder>/, sorted, as { path (from src/content/docs), text }. */
function readPages(siteDir, folder) {
  const docs = resolve(siteDir, 'src/content/docs');
  let files = [];
  try {
    files = walk(resolve(docs, folder));
  } catch (e) {
    if (e.code !== 'ENOENT') throw e; // no such folder yet is fine
  }
  return files.sort().map((f) => ({ path: relative(docs, f).split('\\').join('/'), text: readFileSync(f, 'utf8') }));
}

/** Every page under src/content/docs/codebase/, sorted, as { path (from src/content/docs), text }. */
export function readCodebasePages(siteDir) {
  return readPages(siteDir, 'codebase');
}

/** Every page under src/content/docs/learn/, sorted, as { path (from src/content/docs), text }. */
export function readLearnPages(siteDir) {
  return readPages(siteDir, 'learn');
}

export function loadPages(siteDir) {
  return readCodebasePages(siteDir).map((p) => parsePage(p.path, p.text));
}

function main() {
  const argv = process.argv.slice(2);
  const i = argv.indexOf('--site');
  const siteDir = i >= 0 ? resolve(argv[i + 1]) : resolve(here, '..');
  const index = JSON.parse(readFileSync(resolve(siteDir, 'src/generated/source-index.json'), 'utf8'));
  const report = argv.includes('--report');
  const { strict } = JSON.parse(readFileSync(resolve(siteDir, 'coverage.config.json'), 'utf8'));
  if (typeof strict !== 'boolean') {
    throw new Error('coverage.config.json: "strict" must be true or false');
  }
  const base = checkCoverage(index, loadPages(siteDir));
  const learn = checkLearn(index, readLearnPages(siteDir));
  base.orphans.push(...learn.orphans);
  const r = { ...base, staleLearn: learn.stale, ...checkExtras(base, loadFactsAndNotes(siteDir, index)), badMdx: checkMdx(readPages(siteDir, '')) };
  const problems = formatProblems(r, strict);
  if (!report) for (const line of problems) console.log(line);
  console.log(`coverage: ${r.percent}% of ${r.total} files and functions`);
  const out = resolve(siteDir, 'src/generated/coverage.json');
  mkdirSync(dirname(out), { recursive: true });
  writeFileSync(
    out,
    `${JSON.stringify({
      percent: r.percent,
      total: r.total,
      covered: r.covered,
      strict,
      facts: { noFacts: r.noFacts.length, staleNotes: r.staleNotes.length, orphanNotes: r.orphanNotes.length, orphanFacts: r.orphanFacts.length },
      folders: byFolder(index, r),
    }, null, 1)}\n`,
  );
  if (!report && process.env.GITHUB_STEP_SUMMARY) appendFileSync(process.env.GITHUB_STEP_SUMMARY, formatSummary(r, strict));
  if (!report && ((strict && strictProblems(r) > 0) || r.badMdx.length > 0)) process.exit(1);
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  try {
    main();
  } catch (e) {
    console.error(e.message);
    process.exit(1);
  }
}
