// /agents/<path>: a copy of each file of the agent reference (docs/agents/ at the top of the repository), so an agent
// that can sign in reads the same plain Markdown as one working in the repository. Behind Access like every page.
import type { APIRoute, GetStaticPaths } from 'astro';
import { agentFiles } from '../../lib/agent-files.mjs';

export const getStaticPaths: GetStaticPaths = () => agentFiles().map((f) => ({ params: { path: f.path }, props: { text: f.text } }));

export const GET: APIRoute = ({ params, props }) => {
  const type = String(params.path).endsWith('.json') ? 'application/json' : 'text/markdown';
  return new Response(props.text as string, { headers: { 'Content-Type': `${type}; charset=utf-8` } });
};
