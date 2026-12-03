// Usage: node scripts/agent-docs.mjs [--check]   (npm run agents, npm run agents -- --check)
// Writes the agent reference, docs/agents/ at the top of the repository: a compact Markdown file per documented source
// file (summaries, facts, callers and code notes, none of the teaching prose), indexes of triggers, data, callers and
// notes, and facts.json. With --check, writes nothing and fails when the committed copy differs from what it would
// write. The output is sorted and has no dates, so the same inputs always give the same files.
// Options for tests: --site <docs/site folder>, --index <source-index.json> (default: built afresh), --out <folder>.
import { existsSync, mkdirSync, readdirSync, readFileSync, rmdirSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join, relative, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { loadFactsAndNotes } from '../src/lib/facts.mjs';
import { fnAnchor } from '../src/lib/fn-anchor.mjs';
import { pageUrl } from '../src/lib/page-url.mjs';
import { readCodebasePages } from './coverage.mjs';
import { buildIndex } from './index-source.mjs';
import { findFunctionBlocks, pageInfo } from './page-scan.mjs';

const here = dirname(fileURLToPath(import.meta.url));
const FIELDS = ['triggers', 'calls', 'reads', 'writes', 'sends', 'assumes'];
const STATUS_ORDER = ['open', 'intended', 'fixed'];
const STATUS_LABEL = { open: 'Open', intended: 'Intended (kept on purpose)', fixed: 'Fixed' };
const cmp = (a, b) => (a < b ? -1 : a > b ? 1 : 0);
const code = (s) => `\`${s}\``;
const named = (it) => `${it.kind} ${code(it.name)}${it.note ? `: ${it.note}` : ''}`;
const sublist = (label, items) => (items.length ? [`- ${label}:`, ...items.map((i) => `  - ${i}`)] : []);
const indent = (text, pad) => text.split('\n').map((l) => (l ? pad + l : l)).join('\n');

/**
 * Every file of the agent reference, as a Map of path (inside docs/agents/) → text.
 * input: { index, pages: [{ path, text }], facts: Map, calledBy: Map, notes: [] } (facts and notes already checked).
 */
export function buildAgentDocs({ index, pages, facts, calledBy, notes }) {
  const unitsById = new Map(index.units.map((u) => [u.id, u]));
  const filesInIndex = new Set(index.files.map((f) => f.path));

  // The page entry of each function (the first page, by path, that has one), in page then tag order, and each file's
  // own page. Nothing here reads a unit's lines or hash: the output changes only when pages, facts or notes do.
  const entries = new Map();
  const filePages = new Map();
  for (const page of [...pages].sort((a, b) => cmp(a.path, b.path))) {
    const info = pageInfo(page.text);
    if (info.source && !filePages.has(info.source)) filePages.set(info.source, { ...info, path: page.path });
    for (const b of findFunctionBlocks(page.text)) {
      const id = `${b.file}#${b.name}`;
      if (!entries.has(id) && unitsById.has(id)) {
        entries.set(id, { page: page.path, url: `${pageUrl(page.path)}#${fnAnchor(b.name)}`, hash: b.hash, summary: b.summary });
      }
    }
  }

  const notesByUnit = new Map();
  for (const n of notes) {
    if (!notesByUnit.has(n.unit)) notesByUnit.set(n.unit, []);
    notesByUnit.get(n.unit).push(n);
  }
  const fileOf = (id) => id.split('#')[0];
  const documentedFiles = [
    ...new Set([...filePages.keys(), ...[...entries.keys()].map(fileOf), ...[...facts.keys()].map(fileOf), ...notes.map((n) => fileOf(n.unit))]),
  ].filter((f) => filesInIndex.has(f)).sort(cmp);

  const out = new Map();

  // One file per documented source file.
  const noteLine = (n) => `- **${n.kind}, ${n.status}** (${code(n.id)}, found ${n.found}): ${n.summary}${n.detail ? `\n\n${indent(n.detail, '  ')}` : ''}`;
  // The units a file lists: those with a page entry, in page order, then those with only facts or notes, by name.
  const entryOrder = [...entries.keys()];
  const listed = (file) => {
    const ids = new Set([...entryOrder, ...[...facts.keys()].sort(cmp), ...notes.map((n) => n.unit).sort(cmp)]);
    return [...ids].filter((id) => fileOf(id) === file && unitsById.has(id));
  };
  for (const file of documentedFiles) {
    const fp = filePages.get(file);
    const ids = listed(file);
    const documented = ids.filter((id) => entries.has(id)).length;
    const withFacts = ids.filter((id) => facts.has(id)).length;
    const lines = [`# ${file}`, ''];
    if (fp?.description) lines.push(fp.description, '');
    if (fp?.purpose) lines.push(fp.purpose, '');
    if (fp) lines.push(`Page: ${code(pageUrl(fp.path))} (${code(`docs/site/src/content/docs/${fp.path}`)})`, '');
    lines.push(`Documented: ${documented}. With facts: ${withFacts}.`);
    for (const id of ids) {
      const e = entries.get(id);
      const f = facts.get(id);
      const by = calledBy.get(id) ?? [];
      const open = (notesByUnit.get(id) ?? []).filter((n) => n.status !== 'fixed');
      lines.push('', `## ${code(id.split('#')[1])}`, '', `- Id: ${code(id)}`);
      if (e) lines.push(`- Page: ${code(e.url)} (${code(`docs/site/src/content/docs/${e.page}`)})`);
      else lines.push('- Page: not documented yet.');
      if (e?.summary) lines.push('', e.summary, '');
      else lines.push('');
      if (f) {
        lines.push(
          ...sublist('Runs when', (f.triggers ?? []).map(named)),
          ...sublist('Calls', (f.calls ?? []).map(code)),
        );
      }
      if (by.length) lines.push(...sublist('Called by', by.map(code)));
      else if (f) lines.push('- Called by: none recorded (only callers that have facts are listed; grep for the name)');
      if (f) {
        lines.push(
          ...sublist('Reads', (f.reads ?? []).map(named)),
          ...sublist('Writes', (f.writes ?? []).map(named)),
          ...sublist('Sends', (f.sends ?? []).map(named)),
          ...sublist('Assumes', f.assumes ?? []),
        );
        if (!FIELDS.some((k) => f[k]?.length)) lines.push('- Facts: checked, nothing to record.');
      } else lines.push('- Facts: none recorded yet.');
      if (open.length) lines.push('', 'Known quirks:', '', ...open.map(noteLine));
      while (lines.at(-1) === '') lines.pop();
    }
    out.set(`${file}.md`, `${lines.join('\n')}\n`);
  }

  // Triggers by kind, then name.
  const triggers = new Map();
  for (const [id, f] of facts) {
    for (const t of f.triggers ?? []) {
      if (!triggers.has(t.kind)) triggers.set(t.kind, []);
      triggers.get(t.kind).push({ name: t.name, id, note: t.note });
    }
  }
  const hooks = [
    '# Triggers',
    '',
    'What makes each function run, from the facts: WordPress hooks and filters, REST routes, cron events, admin actions, browser events, command lines, workflows and the rest. By kind, then name. Only functions with facts are here (see README.md).',
  ];
  for (const kind of [...triggers.keys()].sort(cmp)) {
    const rows = triggers.get(kind).sort((a, b) => cmp(a.name, b.name) || cmp(a.id, b.id));
    hooks.push('', `## ${kind}`, '', ...rows.map((r) => `- ${code(r.name)}: ${code(r.id)}${r.note ? ` (${r.note})` : ''}`));
  }
  out.set('hooks.md', `${hooks.join('\n')}\n`);

  // Data by kind, then name: who reads it and who writes it.
  const data = new Map();
  const touch = (kind, name) => {
    const key = `${kind}\u0000${name}`;
    if (!data.has(key)) data.set(key, { kind, name, reads: new Set(), writes: new Set() });
    return data.get(key);
  };
  for (const [id, f] of facts) {
    for (const r of f.reads ?? []) touch(r.kind, r.name).reads.add(id);
    for (const w of f.writes ?? []) touch(w.kind, w.name).writes.add(id);
  }
  const dataMd = [
    '# Data',
    '',
    'The tables, options, meta, transients, files, request fields and other data the documented functions read and write, from the facts. By kind, then name. Only functions with facts are here (see README.md).',
  ];
  let lastKind = '';
  for (const d of [...data.values()].sort((a, b) => cmp(a.kind, b.kind) || cmp(a.name, b.name))) {
    if (d.kind !== lastKind) dataMd.push('', `## ${d.kind}`);
    lastKind = d.kind;
    dataMd.push('', `### ${code(d.name)}`, '');
    if (d.reads.size) dataMd.push(`- Read by: ${[...d.reads].sort(cmp).map(code).join(', ')}`);
    if (d.writes.size) dataMd.push(`- Written by: ${[...d.writes].sort(cmp).map(code).join(', ')}`);
  }
  out.set('data.md', `${dataMd.join('\n')}\n`);

  // Callers.
  const callers = [
    '# Callers',
    '',
    'For each function another function calls, who calls it. Worked out from the "calls" in the facts, so a caller with no facts yet is missing here (see README.md).',
  ];
  for (const id of [...calledBy.keys()].sort(cmp)) callers.push('', `## ${code(id)}`, '', ...calledBy.get(id).map((c) => `- ${code(c)}`));
  out.set('callers.md', `${callers.join('\n')}\n`);

  // Notes.
  const notesMd = [
    '# Code notes',
    '',
    'Possible bugs, comments or words that disagree with the code, dead code and other findings, from `docs/site/src/data/code-notes.json`. By status, then file. This list holds no hashes: to see which notes the code has changed under since they were written, run `cd docs/site && npm run index && npm run coverage`.',
  ];
  for (const status of STATUS_ORDER) {
    const group = notes.filter((n) => n.status === status);
    notesMd.push('', `## ${STATUS_LABEL[status]}`, '');
    if (!group.length) {
      notesMd.push('None.');
      continue;
    }
    let lastFile = '';
    for (const n of group.sort((a, b) => cmp(fileOf(a.unit), fileOf(b.unit)) || cmp(a.unit, b.unit) || cmp(a.id, b.id))) {
      if (fileOf(n.unit) !== lastFile) {
        if (lastFile) notesMd.push('');
        notesMd.push(`### ${fileOf(n.unit)}`, '');
      }
      lastFile = fileOf(n.unit);
      notesMd.push(noteLine(n).replace(/^- /, `- ${code(n.unit.split('#')[1])}, `));
    }
  }
  out.set('notes.md', `${notesMd.join('\n')}\n`);

  // facts.json: every unit with a page entry, facts, callers or notes.
  const recorded = [...new Set([...entries.keys(), ...facts.keys(), ...calledBy.keys(), ...notesByUnit.keys()])].filter((id) => unitsById.has(id)).sort(cmp);
  const units = {};
  for (const id of recorded) {
    const e = entries.get(id);
    const f = facts.get(id);
    const entry = { file: fileOf(id), name: id.split('#')[1] };
    if (e) Object.assign(entry, { page: e.url, pageHash: e.hash, summary: e.summary });
    entry.hasFacts = Boolean(f);
    for (const k of FIELDS) if (f?.[k]?.length) entry[k] = f[k];
    if (calledBy.get(id)?.length) entry.calledBy = calledBy.get(id);
    units[id] = entry;
  }
  const allNotes = [...notes].sort((a, b) => cmp(a.id, b.id));
  out.set('facts.json', `${JSON.stringify({ units, notes: allNotes }, null, 1)}\n`);

  // README.
  const readme = [
    '# Agent reference',
    '',
    'A compact reference to the code in this repository, for coding agents. It is made from the Learn site in `docs/site/`: the summary of each function its pages document, the facts recorded for it (what makes it run, what it calls, reads, writes and sends, and what it assumes), who calls it, and the code notes about it. It has none of the teaching prose: for that, read the page each entry names.',
    '',
    '## How it is made',
    '',
    'Generated by `cd docs/site && npm run agents` (`scripts/agent-docs.mjs`) from the pages under `docs/site/src/content/docs/codebase/`, the facts in `docs/site/src/data/facts/` and the notes in `docs/site/src/data/code-notes.json`. Do not edit these files by hand: edit those sources and run the command again. CI runs `npm run agents -- --check` and fails when this copy is out of date, so run it after changing pages, facts or notes. It holds no line numbers or hashes of the code, so a code change alone leaves it as it is; to see which entries, facts and notes a code change made stale, run `cd docs/site && npm run index && npm run coverage`.',
    '',
    '## Coverage is partial',
    '',
    `The site documents ${entries.size} functions, and ${facts.size} ${facts.size === 1 ? 'has' : 'have'} facts; \`npm run coverage\` in \`docs/site\` gives the totals and the stale entries. A function missing here is not documented yet: it does not mean nothing calls it or that it does nothing. "Called by" is worked out from the callers' facts, so it lists only callers that have facts. Always confirm with the code (grep) before relying on an absence.`,
    '',
    '## How to look things up',
    '',
    '- A file: open `<path of the source file>.md` here, for example `careers-industry-core/inc/events/rules.php.md`.',
    '- A function: search for `#<name>` here, or open its file. Each entry gives its id, the page that explains it, its summary, facts, callers and known quirks. Find its lines with grep; \`npm run coverage\` says whether its entry is stale.',
    '- A hook, filter, REST route, cron event, admin action, browser event or command: `hooks.md`.',
    '- A table, option, meta key, transient or other stored data: `data.md`.',
    '- Who calls a function: `callers.md`.',
    '- Possible bugs and other findings: `notes.md` (open, intended and fixed).',
    '- Everything, machine-readable: `facts.json`.',
    '',
    '## Documented files',
    '',
    ...documentedFiles.map((f) => `- [${f}](${f}.md)`),
  ];
  out.set('README.md', `${readme.join('\n')}\n`);

  return new Map([...out].sort((a, b) => cmp(a[0], b[0])));
}

function listFiles(dir) {
  if (!existsSync(dir)) return [];
  return readdirSync(dir, { withFileTypes: true }).flatMap((e) => {
    const p = join(dir, e.name);
    return e.isDirectory() ? listFiles(p) : [p];
  });
}

function removeEmptyDirs(dir, root) {
  for (const e of readdirSync(dir, { withFileTypes: true })) if (e.isDirectory()) removeEmptyDirs(join(dir, e.name), root);
  if (dir !== root && readdirSync(dir).length === 0) rmdirSync(dir);
}

function main() {
  const argv = process.argv.slice(2);
  const opt = (name) => {
    const i = argv.indexOf(name);
    return i >= 0 ? resolve(argv[i + 1]) : undefined;
  };
  const siteDir = opt('--site') ?? resolve(here, '..');
  const outDir = opt('--out') ?? resolve(siteDir, '../agents');
  const indexFile = opt('--index');
  const index = indexFile ? JSON.parse(readFileSync(indexFile, 'utf8')) : buildIndex();
  const loaded = loadFactsAndNotes(siteDir, index, { strict: true });
  const files = buildAgentDocs({ index, pages: readCodebasePages(siteDir), ...loaded });
  const existing = new Set(listFiles(outDir).map((p) => relative(outDir, p).split('\\').join('/')));
  const shown = relative(process.cwd(), outDir) || '.';

  if (argv.includes('--check')) {
    const problems = [];
    for (const [path, text] of files) {
      if (!existing.has(path)) problems.push(`missing ${path}`);
      else if (readFileSync(join(outDir, path), 'utf8').replace(/\r\n/g, '\n') !== text) problems.push(`out of date ${path}`);
    }
    for (const path of existing) if (!files.has(path)) problems.push(`not generated (delete it) ${path}`);
    if (problems.length) {
      console.error(`The agent reference in ${shown} is out of date:\n${problems.map((p) => `  ${p}`).join('\n')}\nRun \`cd docs/site && npm run agents\` and commit the result.`);
      process.exit(1);
    }
    console.log(`agent reference: ${files.size} files, up to date`);
    return;
  }

  for (const [path, text] of files) {
    const p = join(outDir, path);
    mkdirSync(dirname(p), { recursive: true });
    if (!existing.has(path) || readFileSync(p, 'utf8') !== text) writeFileSync(p, text);
  }
  for (const path of existing) if (!files.has(path)) rmSync(join(outDir, path));
  if (existsSync(outDir)) removeEmptyDirs(outDir, outDir);
  console.log(`agent reference: wrote ${files.size} files to ${shown}`);
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  try {
    main();
  } catch (e) {
    console.error(e.message);
    process.exit(1);
  }
}
