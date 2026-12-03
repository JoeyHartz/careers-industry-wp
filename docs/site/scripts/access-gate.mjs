// Refuses a deploy unless Cloudflare Access already guards the site: the docs site is private, and it carries the
// theme and plugin zips. Run by .github/workflows/docs.yml just before `wrangler pages deploy`, with the hosts to check:
//   node scripts/access-gate.mjs careers-industry-learn.pages.dev [branch.careers-industry-learn.pages.dev]
// Each host must answer its home page with a redirect to a sign-in page on <team>.cloudflareaccess.com. Anything else
// (the site itself, "not found", an error, no answer) stops the deploy. Access answers before Pages does, so this works
// on the very first deploy too, and for a preview address nothing has been deployed to yet, as long as the Access
// application lists that hostname (DEPLOY.md, step 4).
import { fileURLToPath } from 'node:url';
import { resolve } from 'node:path';

const REDIRECTS = new Set([301, 302, 303, 307, 308]);

/** Whether one answer (status code and Location header) is Access asking the visitor to sign in. */
export function accessVerdict(status, location) {
  if (!REDIRECTS.has(status)) return { ok: false, why: `answered ${status} instead of sending visitors to sign in` };
  let url;
  try {
    url = new URL(location ?? '');
  } catch {
    return { ok: false, why: `answered ${status} with no full Location to sign in at (${location ?? 'none'})` };
  }
  if (url.protocol !== 'https:' || !url.hostname.endsWith('.cloudflareaccess.com')) {
    return { ok: false, why: `redirects to ${url.origin}, not to a cloudflareaccess.com sign-in page` };
  }
  return { ok: true };
}

/** Asks each host for its home page without following redirects. ok only when every host passes. */
export async function checkHosts(hosts, fetchImpl = fetch) {
  const lines = [];
  let ok = hosts.length > 0;
  if (!ok) lines.push('no hosts to check');
  for (const host of hosts) {
    let v;
    try {
      const res = await fetchImpl(`https://${host}/`, { redirect: 'manual', signal: AbortSignal.timeout(20000) });
      v = accessVerdict(res.status, res.headers.get('location'));
    } catch (e) {
      v = { ok: false, why: `could not be reached (${e.cause?.code ?? e.message})` };
    }
    lines.push(v.ok ? `${host}: sends visitors to sign in (Cloudflare Access)` : `${host}: ${v.why}`);
    ok &&= v.ok;
  }
  return { ok, lines };
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  const { ok, lines } = await checkHosts(process.argv.slice(2));
  for (const line of lines) console.log(line);
  if (!ok) {
    console.log(
      '::error::Not deploying: Cloudflare Access does not guard every address above, so the private site would be public. Finish step 4 of docs/site/DEPLOY.md.',
    );
    process.exit(1);
  }
}
