// /llms.txt: the site's title, a one-line summary and a link to every page by section, then the agent reference
// (llmstxt.org). Behind Access like every other page.
import type { APIRoute } from 'astro';
import { getCollection } from 'astro:content';
import { llmsTxt } from '../lib/sections.mjs';
import { agentFiles } from '../lib/agent-files.mjs';

export const GET: APIRoute = async ({ site }) => {
  const pages = (await getCollection('docs')).map((e) => ({ id: e.id, title: e.data.title, description: e.data.description ?? '' }));
  const body = llmsTxt({
    title: 'Learn the Careers & Industry code',
    summary: 'A course that teaches beginners to code using the Careers & Industry WordPress theme and plugin, with a reference page for each file and function.',
    site: String(site ?? '').replace(/\/$/, ''),
    pages,
    agentFiles: agentFiles().map((f) => f.path),
  });
  return new Response(body, { headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
};
