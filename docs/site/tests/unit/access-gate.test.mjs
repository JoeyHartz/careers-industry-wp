import { describe, expect, it } from 'vitest';
import { accessVerdict, checkHosts } from '../../scripts/access-gate.mjs';

const login = 'https://learn-team.cloudflareaccess.com/cdn-cgi/access/login/careers-industry-learn.pages.dev?kid=1';

describe('accessVerdict', () => {
  it('passes a redirect to a cloudflareaccess.com sign-in page', () => {
    for (const status of [301, 302, 303, 307, 308]) expect(accessVerdict(status, login)).toEqual({ ok: true });
  });
  it('refuses a page served without signing in', () => {
    expect(accessVerdict(200, null).ok).toBe(false);
    expect(accessVerdict(200, null).why).toMatch(/answered 200/);
  });
  it('refuses a "not found" (nothing deployed, and no Access in front)', () => {
    expect(accessVerdict(404, null).ok).toBe(false);
  });
  it('refuses a redirect anywhere else', () => {
    expect(accessVerdict(302, 'https://example.com/login').ok).toBe(false);
    expect(accessVerdict(302, 'https://cloudflareaccess.com.example.com/').ok).toBe(false);
    expect(accessVerdict(302, 'https://evilcloudflareaccess.com/').ok).toBe(false);
    expect(accessVerdict(302, 'http://team.cloudflareaccess.com/').ok).toBe(false);
    expect(accessVerdict(302, '/cdn-cgi/access/login').ok).toBe(false);
    expect(accessVerdict(302, null).ok).toBe(false);
  });
});

describe('checkHosts', () => {
  const fake = (answers) => async (url, init) => {
    expect(init.redirect).toBe('manual');
    const a = answers[new URL(url).hostname];
    if (a instanceof Error) throw a;
    return { status: a[0], headers: new Headers(a[1] ? { location: a[1] } : {}) };
  };
  it('passes when every host sends visitors to sign in', async () => {
    const r = await checkHosts(['a.pages.dev', 'x.a.pages.dev'], fake({ 'a.pages.dev': [302, login], 'x.a.pages.dev': [302, login] }));
    expect(r.ok).toBe(true);
  });
  it('fails when any host is open, naming it', async () => {
    const r = await checkHosts(['a.pages.dev', 'x.a.pages.dev'], fake({ 'a.pages.dev': [302, login], 'x.a.pages.dev': [200] }));
    expect(r.ok).toBe(false);
    expect(r.lines.join('\n')).toMatch(/x\.a\.pages\.dev.*answered 200/);
  });
  it('fails closed when a host cannot be reached', async () => {
    const r = await checkHosts(['a.pages.dev'], fake({ 'a.pages.dev': new Error('getaddrinfo ENOTFOUND') }));
    expect(r.ok).toBe(false);
    expect(r.lines.join('\n')).toMatch(/ENOTFOUND/);
  });
  it('fails with no hosts to check', async () => {
    expect((await checkHosts([], fake({}))).ok).toBe(false);
  });
});
