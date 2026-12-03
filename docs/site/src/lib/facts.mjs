// The facts block of each function (src/data/facts/) and the code notes (src/data/code-notes.json): their schema,
// reading and checking them against the source index, and the "called by" lists worked out from every "calls".
// Used by Function.astro (through facts-site.mjs), scripts/coverage.mjs, scripts/agent-docs.mjs and stamp-notes.mjs.
// WRITING.md, section 10, says how to fill them in.
import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { join, relative } from 'node:path';
import { z } from 'astro/zod';

/** What makes a function run. */
export const TRIGGER_KINDS = [
  'hook', // a WordPress action: add_action( 'init', … ), register_activation_hook
  'filter', // a WordPress filter: add_filter( 'the_content', … )
  'rest', // a REST route's callback or permission check: "POST /cic/v1/events/(?P<id>\d+)/book"
  'cron', // a WordPress cron event's hook (wp_schedule_event)
  'admin', // an admin screen, menu page, meta box or admin-post.php action (admin_post_cic_…)
  'block', // a block's render callback (register_block_type)
  'shortcode', // add_shortcode
  'ajax', // admin-ajax.php (wp_ajax_…)
  'page-load', // runs as a page is built or a script starts on a page: the page or section it runs on
  'file-load', // runs when its file is loaded or included, at the top level
  'js-event', // a browser event: "click on .ev-book", "submit", "DOMContentLoaded", an observer
  'timer', // setTimeout or setInterval
  'cli', // a command line: "bash tools/build-assets.sh", "python3 tools/patterns.py", WP-CLI, an npm script
  'workflow', // a GitHub Actions trigger: "on: pull_request", "workflow_call", "needs: jobs.checks"
  'test', // a test runner: a Playwright test, a check in dev/checks.php's test list
  'call', // called directly by code that is not a function in the source index: name the FILE (dev/checks.php)
];

/** What a function reads or writes. */
export const DATA_KINDS = [
  'table', // a database table: "wp_cic_rev_sessions"
  'post', // posts of a post type, through WordPress (get_post, WP_Query, wp_insert_post): "ci_event"
  'option', // get_option / update_option: "cic_rev_settings"
  'user-meta', // "cic_rev_role"
  'post-meta', // "cic_ev_old_slugs"
  'transient', // "cic_ev_site"
  'file', // a file on disk: "careers-industry/inc/site-text.json"
  'request', // what the request carries: $_GET, $_POST, a REST parameter, a form field: "id"
  'cookie',
  'session',
  'dom', // the page in the browser: "#events .ev-card"
  'storage', // localStorage or sessionStorage: "cic-expo-me"
  'env', // an environment variable or workflow secret: "GITHUB_TOKEN"
  'global', // a global or static variable: "$wpdb", "window.CIC"
  'other',
];

/** What a function sends out of itself. */
export const SEND_KINDS = [
  'email', // wp_mail: name the email ("Review booked")
  'http', // an outgoing HTTP request (wp_remote_post, fetch): name the address or service
  'redirect', // wp_safe_redirect: where to
  'response', // what a REST route or admin action answers: "200 { ok, event }"
  'header', // a response header: "Cache-Control: no-store"
  'output', // printed HTML or text (echo, a template, stdout)
  'event', // a browser event or WordPress action it fires (do_action, dispatchEvent)
  'log', // a log line or a workflow annotation
  'other',
];

export const NOTE_KINDS = ['bug', 'security', 'text-mismatch', 'comment-mismatch', 'dead-code', 'performance', 'question'];
export const NOTE_STATUSES = ['open', 'intended', 'fixed'];

const text = z.string().trim().min(1);
const named = (kinds) => z.strictObject({ kind: z.enum(kinds), name: text, note: text.optional() });

/** One function's facts. Every field is optional; an empty object means "checked, nothing to record". */
export const fnFactsSchema = z.strictObject({
  triggers: z.array(named(TRIGGER_KINDS)).optional(),
  calls: z.array(text).optional(),
  reads: z.array(named(DATA_KINDS)).optional(),
  writes: z.array(named(DATA_KINDS)).optional(),
  sends: z.array(named(SEND_KINDS)).optional(),
  assumes: z.array(text).optional(),
});

/** One code note. */
export const noteSchema = z.strictObject({
  id: z.string().regex(/^[a-z0-9]+(?:-[a-z0-9]+)*$/, 'a stable slug: lowercase letters, digits and single hyphens'),
  unit: z.string().regex(/^[^#]+#[^#]+$/, 'a unit id, "file#name"'),
  hash: z.string().regex(/^[0-9a-f]{10}$/, "the unit's 10-character hash"),
  kind: z.enum(NOTE_KINDS),
  status: z.enum(NOTE_STATUSES),
  summary: text,
  detail: text.optional(),
  found: text,
});

const FACT_FIELDS = ['triggers', 'calls', 'reads', 'writes', 'sends', 'assumes'];
const factsFile = (source) => `src/data/facts/${source}.json`;
const NOTES_FILE = 'src/data/code-notes.json';
const where = (path) => (path.length ? path.map((p) => (typeof p === 'number' ? `[${p}]` : `.${p}`)).join('').replace(/^\./, '') : '(the whole entry)');
const notInIndex = (id) => `${id} is not in the source index (renamed or removed?)`;

/**
 * Checks every facts entry (raw: { "<source path>": { "<function name>": facts } }) against the schema and the source
 * index. Returns the entries by unit id, with every call as a full unit id; the ids of entries whose function no
 * longer exists (orphans); and every error, each naming the facts file, the function and the field.
 */
export function checkFacts(raw, index) {
  const unitIds = new Set(index.units.map((u) => u.id));
  const filePaths = new Set(index.files.map((f) => f.path));
  const units = new Map();
  const orphans = [];
  const errors = [];
  for (const source of Object.keys(raw).sort()) {
    const entries = raw[source];
    if (!entries || typeof entries !== 'object' || Array.isArray(entries)) {
      errors.push(`${factsFile(source)}: must be an object keyed by function name`);
      continue;
    }
    for (const name of Object.keys(entries).sort()) {
      const id = `${source}#${name}`;
      const at = `${factsFile(source)}: ${name}`;
      const parsed = fnFactsSchema.safeParse(entries[name]);
      if (!parsed.success) {
        for (const issue of parsed.error.issues) errors.push(`${at}: ${where(issue.path)}: ${issue.message}`);
        continue;
      }
      if (!unitIds.has(id)) {
        orphans.push(id);
        continue;
      }
      const facts = {};
      for (const field of FACT_FIELDS) if (parsed.data[field]) facts[field] = parsed.data[field];
      if (facts.calls) {
        const calls = [];
        facts.calls.forEach((c, i) => {
          const target = c.includes('#') ? c : `${source}#${c}`;
          if (!unitIds.has(target)) errors.push(`${at}: calls[${i}]: ${notInIndex(target)}`);
          else if (!calls.includes(target)) calls.push(target);
        });
        facts.calls = calls;
      }
      (facts.triggers ?? []).forEach((t, i) => {
        if (t.kind !== 'call') return;
        if (unitIds.has(t.name)) {
          errors.push(`${at}: triggers[${i}].name: ${t.name} is a function: list ${name} in its calls instead (called by is worked out from calls)`);
        } else if (!filePaths.has(t.name)) {
          errors.push(`${at}: triggers[${i}].name: a "call" trigger names a file in the source index, and ${t.name} is not one`);
        }
      });
      units.set(id, facts);
    }
  }
  return { units, orphans, errors };
}

/** For each unit id, the ids of the units whose facts list it in their calls, sorted. */
export function calledBy(units) {
  const by = new Map();
  for (const [caller, facts] of units) {
    for (const callee of facts.calls ?? []) {
      if (!by.has(callee)) by.set(callee, new Set());
      by.get(callee).add(caller);
    }
  }
  return new Map([...by].map(([id, set]) => [id, [...set].sort()]));
}

/**
 * Checks the code notes against the schema and the source index. Returns the valid notes; the notes whose function
 * changed since the note was written (stale) or no longer exists (orphans); and every error, each naming the note.
 */
export function checkNotes(raw, index) {
  const hashes = new Map(index.units.map((u) => [u.id, u.hash]));
  const notes = [];
  const stale = [];
  const orphans = [];
  const errors = [];
  if (!Array.isArray(raw)) return { notes, stale, orphans, errors: [`${NOTES_FILE}: (the whole file): must be an array of notes`] };
  const seen = new Set();
  raw.forEach((n, i) => {
    const label = typeof n?.id === 'string' && n.id ? n.id : `[${i}]`;
    const parsed = noteSchema.safeParse(n);
    if (!parsed.success) {
      for (const issue of parsed.error.issues) errors.push(`${NOTES_FILE}: ${label}: ${where(issue.path)}: ${issue.message}`);
      return;
    }
    const note = parsed.data;
    if (seen.has(note.id)) {
      errors.push(`${NOTES_FILE}: ${note.id}: two notes have this id`);
      return;
    }
    seen.add(note.id);
    notes.push(note);
    const now = hashes.get(note.unit);
    if (now === undefined) orphans.push({ id: note.id, unit: note.unit });
    else if (now !== note.hash) stale.push({ id: note.id, unit: note.unit, was: note.hash, now });
  });
  return { notes, stale, orphans, errors };
}

/** Every facts file under dir, as { "<source path>": parsed JSON }. A missing folder means no facts yet. */
export function readFactsDir(dir) {
  if (!existsSync(dir)) return {};
  const out = {};
  const walk = (d) => {
    for (const e of readdirSync(d, { withFileTypes: true }).sort((a, b) => a.name.localeCompare(b.name))) {
      const p = join(d, e.name);
      if (e.isDirectory()) walk(p);
      else if (e.name.endsWith('.json')) {
        const source = relative(dir, p).split('\\').join('/').replace(/\.json$/, '');
        try {
          out[source] = JSON.parse(readFileSync(p, 'utf8'));
        } catch (err) {
          throw new Error(`${p}: not valid JSON: ${err.message}`);
        }
      }
    }
  };
  walk(dir);
  return out;
}

/** The code notes file, parsed. A missing file means no notes yet. */
export function readNotes(path) {
  if (!existsSync(path)) return [];
  try {
    return JSON.parse(readFileSync(path, 'utf8'));
  } catch (err) {
    throw new Error(`${path}: not valid JSON: ${err.message}`);
  }
}

/**
 * Reads and checks the facts and notes of the site in siteDir. Throws with every error at once. With strict (the site
 * build and the agent reference), an orphan facts entry or note is an error too; without it (the coverage check),
 * orphans and stale notes are returned for reporting.
 */
export function loadFactsAndNotes(siteDir, index, { strict = false } = {}) {
  const f = checkFacts(readFactsDir(join(siteDir, 'src/data/facts')), index);
  const n = checkNotes(readNotes(join(siteDir, NOTES_FILE)), index);
  const errors = [...f.errors, ...n.errors];
  if (strict) {
    for (const id of f.orphans) errors.push(`${factsFile(id.split('#')[0])}: ${id.split('#')[1]}: ${id} no longer exists: delete the entry or move it to the new name`);
    for (const o of n.orphans) errors.push(`${NOTES_FILE}: ${o.id}: ${o.unit} no longer exists: point the note at the new name, or mark it fixed and point it at the closest function`);
  }
  if (errors.length) throw new Error(`The facts or code notes have ${errors.length} problem(s):\n${errors.join('\n')}`);
  return { facts: f.units, calledBy: calledBy(f.units), notes: n.notes, orphanFacts: f.orphans, orphanNotes: n.orphans, staleNotes: n.stale };
}

const escapeHtml = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

/** A small Markdown subset as HTML, for code notes: `code`, **bold**, [links](/path/), and blank-line paragraphs. */
export function inlineMd(md, { paragraphs = false } = {}) {
  const one = (s) => {
    const codes = [];
    let out = s.replace(/`([^`]+)`/g, (_, c) => `\u0000${codes.push(c) - 1}\u0000`);
    out = escapeHtml(out)
      .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
      .replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, t, u) => `<a href="${u}">${t}</a>`);
    return out.replace(/\u0000(\d+)\u0000/g, (_, i) => `<code>${escapeHtml(codes[Number(i)])}</code>`);
  };
  if (!paragraphs) return one(md);
  return md.split(/\n\s*\n/).map((p) => `<p>${one(p.trim().replace(/\s*\n\s*/g, ' '))}</p>`).join('');
}

/**
 * What a function's "At a glance" box and "Known quirk" notes show: its facts, its calls and callers as
 * { id, name, file, sameFile, href } (href is the documented entry's address, or null), and its open and intended
 * notes. Null when there is nothing to show. data: { facts, calledBy, notes, where: Map<unit id, address> }.
 */
export function glanceFor(id, { facts, calledBy: by, notes, where }) {
  const file = id.split('#')[0];
  const link = (target) => {
    const [f, name] = target.split('#');
    return { id: target, name, file: f, sameFile: f === file, href: where.get(target) ?? null };
  };
  const own = facts.get(id);
  const g = {
    hasFacts: own !== undefined,
    triggers: own?.triggers ?? [],
    calls: (own?.calls ?? []).map(link),
    calledBy: (by.get(id) ?? []).map(link),
    reads: own?.reads ?? [],
    writes: own?.writes ?? [],
    sends: own?.sends ?? [],
    assumes: own?.assumes ?? [],
    quirks: notes.filter((n) => n.unit === id && n.status !== 'fixed'),
  };
  const shown = ['triggers', 'calls', 'calledBy', 'reads', 'writes', 'sends', 'assumes', 'quirks'];
  return shown.some((k) => g[k].length) ? g : null;
}
