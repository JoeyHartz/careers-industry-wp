// The address of a page, from its file's path under src/content/docs: each part through github-slugger's slug, as
// Starlight does, and an index page addressed as its folder.
import { slug } from 'github-slugger';

/** "codebase/careers-industry-core/inc/events/rules.mdx" → "/codebase/careers-industry-core/inc/events/rules/". */
export function pageUrl(pagePath) {
  const segs = pagePath.replace(/\.mdx?$/, '').split('/').map((s) => slug(s));
  if (segs.at(-1) === 'index') segs.pop();
  return segs.length ? `/${segs.join('/')}/` : '/';
}
