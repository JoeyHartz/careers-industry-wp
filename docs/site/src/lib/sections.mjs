// The site's sections, in sidebar order: astro.config.mjs builds the sidebar from them, and /llms.txt lists every
// page under them.

/** Learn's parts: [sidebar label, folder under src/content/docs]. */
export const LEARN_PARTS = [
  ['Part 0: Foundations', 'learn/00-foundations'],
  ['Part 1: HTML & CSS', 'learn/01-html-and-css'],
  ['Part 2: JavaScript', 'learn/02-javascript'],
  ['Part 3: PHP basics', 'learn/03-php-basics'],
  ['Part 4: WordPress', 'learn/04-wordpress'],
  ["Part 5: How this site's features work", 'learn/05-features'],
  ['Part 6: Checking & shipping', 'learn/06-checking-and-shipping'],
];

/** Every section a page can be in: [heading, folder (a page id equal to it or under it belongs to it)]. */
export const SECTIONS = [
  ['Home', 'index'],
  ['Start here', 'start-here'],
  ...LEARN_PARTS.map(([label, dir]) => [`Learn: ${label}`, dir]),
  ['Codebase: Theme', 'codebase/careers-industry'],
  ['Codebase: Plugin', 'codebase/careers-industry-core'],
  ['Codebase: Checking & shipping', 'codebase/checking-and-shipping'],
  ['Codebase', 'codebase'],
  ['Glossary', 'glossary'],
  ['Domain words', 'domain-words'],
  ['Contributing', 'contributing'],
];

/** The heading of the section a page id belongs to (the longest folder that matches), or "Other". */
export function sectionOf(id) {
  let best = null;
  for (const [label, dir] of SECTIONS) {
    if ((id === dir || id.startsWith(`${dir}/`)) && (!best || dir.length > best[1].length)) best = [label, dir];
  }
  return best ? best[0] : 'Other';
}

/**
 * /llms.txt: the site's title, a one-line summary, and a link to every page, grouped by section in sidebar order, then
 * the agent reference. pages: [{ id, title, description }]; site: the site's address, with no trailing slash.
 */
export function llmsTxt({ title, summary, site, pages, agentFiles }) {
  const groups = new Map([...SECTIONS.map(([label]) => [label, []]), ['Other', []]]);
  for (const p of [...pages].sort((a, b) => (a.id < b.id ? -1 : a.id > b.id ? 1 : 0))) groups.get(sectionOf(p.id)).push(p);
  const lines = [`# ${title}`, '', `> ${summary}`];
  for (const [label, list] of groups) {
    if (!list.length) continue;
    lines.push('', `## ${label}`, '');
    for (const p of list) lines.push(`- [${p.title}](${site}/${p.id && p.id !== 'index' ? `${p.id}/` : ''})${p.description ? `: ${p.description}` : ''}`);
  }
  if (agentFiles.length) {
    lines.push('', '## Agent reference', '', 'Plain Markdown, generated from the pages, the facts of each function and the code notes. Start with README.md.', '');
    for (const f of agentFiles) lines.push(`- [${f}](${site}/agents/${f})`);
  }
  return `${lines.join('\n')}\n`;
}
