// Security: who can reach which route, cross-site requests, private files, sign-in and two-step verification,
// lockouts, acting on someone's behalf, and hostile text in an Event and the contact form.
const { test, expect, request: pwRequest } = require('@playwright/test');
const { USERS, login, formLogin, clearMail, waitForMail, linkIn, restNonce } = require('../helpers');

const BASE = require('../site').base;
const json = async (r) => { try { return await r.json(); } catch (e) { return {}; } };

/** A signed-in browser's REST nonce (what the site's own scripts send). */
async function nonceFor(page) {
  await page.goto('/wp-admin/');
  return await restNonce(page);
}

test.describe('who can reach which route', () => {
  // routes anyone may call (each still validates what it's sent)
  const PUBLIC = new Set(['/ci/v1', '/ci/v1/jobs', '/ci/v1/events', '/ci/v1/advising', '/ci/v1/advising/request', '/ci/v1/inquiry', '/ci/v1/auth/invite', '/ci/v1/reviews/(?P<slug>[a-z0-9-]+)', '/ci/v1/reviews/(?P<id>[a-f0-9]{32})/reviewers', '/ci/v1/expo']); // the last three: a Review Event's public details, Reviewer sign-up without an account, and the Expo's public details
  const isPublic = (r) => PUBLIC.has(r) || r.startsWith('/ci/v1/auth/');

  test('anonymous visitors are refused everywhere but the public routes', async ({ request }) => {
    const index = await (await request.get('/wp-json/ci/v1')).json();
    const open = [];
    let checked = 0;
    for (const [route, def] of Object.entries(index.routes)) {
      if (isPublic(route)) continue;
      const path = route.replace(/\(\?P<\w+>([^)]+)\)/g, (m, re) => (/\{32\}/.test(re) ? 'a'.repeat(32) : '1')); // an id that fits its pattern, so the route's own permission check is what answers
      for (const m of new Set(def.endpoints.flatMap((e) => e.methods))) {
        const r = await request.fetch('/wp-json' + path, { method: m, data: m === 'GET' ? undefined : {} });
        checked++;
        if (![401, 403].includes(r.status())) open.push(m + ' ' + route + ' → ' + r.status());
      }
    }
    expect(checked, 'routes checked').toBeGreaterThanOrEqual(25);
    expect(open, 'routes an anonymous visitor reached').toEqual([]);
  });

  test('a signed-in browser without the nonce is treated as signed out (no cross-site requests)', async ({ page }) => {
    await login(page, 'student');
    const nonce = await nonceFor(page);
    // the same browser, cookies and all, but without the nonce a cross-site form or script can't read
    for (const [m, path] of [['POST', '/ci/v1/me/profile'], ['POST', '/ci/v1/me/saved'], ['POST', '/ci/v1/me/delete'], ['GET', '/ci/v1/me']]) {
      const r = await page.request.fetch('/wp-json' + path, { method: m, data: m === 'GET' ? undefined : { about: 'csrf' } });
      expect([401, 403], m + ' ' + path + ' without a nonce').toContain(r.status());
    }
    // control: with the nonce it works
    const ok = await page.request.get('/wp-json/ci/v1/me', { headers: { 'X-WP-Nonce': nonce } });
    expect(ok.status()).toBe(200);
  });

  test('a signed-in account can’t change its email or password through WordPress’s users route, but can save its own preferences', async ({ page }) => {
    await login(page, 'student');
    const h = { 'X-WP-Nonce': await nonceFor(page) };
    const before = await (await page.request.get('/wp-json/wp/v2/users/me?context=edit', { headers: h })).json();
    expect(before.email, 'reading /wp/v2/users/me still works').toMatch(/@/);
    const change = { email: 'someone.else.' + Date.now() + '@example.com', password: 'Taken-over-123!' };
    for (const [m, path] of [['POST', '/wp/v2/users/me'], ['PUT', '/wp/v2/users/me'], ['PATCH', '/wp/v2/users/' + before.id], ['POST', '/wp/v2/users/me?_method=PATCH'], ['DELETE', '/wp/v2/users/me?force=true&reassign=1']]) {
      const r = await page.request.fetch('/wp-json' + path, { method: m, headers: h, data: change });
      expect(r.status(), m + ' ' + path).toBe(403);
    }
    // one field beside meta is enough to be refused
    expect((await page.request.post('/wp-json/wp/v2/users/me', { headers: h, data: { meta: {}, email: change.email } })).status()).toBe(403);
    // nor inside a batch request
    await page.request.post('/wp-json/batch/v1', { headers: h, data: { requests: [{ method: 'POST', path: '/wp/v2/users/me', body: change }] } });
    const after = await (await page.request.get('/wp-json/wp/v2/users/me?context=edit', { headers: h })).json();
    expect(after.email).toBe(before.email);
    // and the password is the one it was: it still signs in
    const fresh = await pwRequest.newContext({ baseURL: BASE });
    await fresh.post('/wp-login.php', { form: { log: 'student', pwd: USERS.student[1], testcookie: '1' }, headers: { Cookie: 'wordpress_test_cookie=WP+Cookie+check' } });
    expect(await restNonce(fresh), 'the old password signs in').toMatch(/^[0-9a-f]{10}$/);
    await fresh.dispose();
    // but their own account's meta alone (how the block editor saves its preferences) still saves
    const prefs = await page.request.post('/wp-json/wp/v2/users/me', { headers: h, data: { meta: { persisted_preferences: {} } } });
    expect(prefs.status(), await prefs.text()).toBe(200);
  });

  test('students can’t reach the Administrator, directory, guide-history or snapshot routes', async ({ page, request }) => {
    await login(page, 'student');
    const nonce = await nonceFor(page);
    const h = { 'X-WP-Nonce': nonce };
    const [pf] = await (await request.get('/wp-json/wp/v2/pages?slug=portfolio&_fields=id')).json();
    const checks = [
      ['GET', '/ci/v1/me/admin'],
      ['GET', '/ci/v1/directory'],
      ['GET', '/ci/v1/directory/1'],
      ['GET', '/ci/v1/guide-history/' + pf.id],
      ['POST', '/ci/v1/snapshot', { id: pf.id, html: '<p>x</p>' }],
    ];
    for (const [m, path, data] of checks) {
      const r = await page.request.fetch('/wp-json' + path, { method: m, headers: h, data });
      expect(r.status(), m + ' ' + path).toBe(403); // signed in, so a refused permission is 403 (401 would mean signed out)
    }
  });

  test('a student can’t cancel or move someone else’s advising request', async ({ page, request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    const adv = await (await request.get('/wp-json/ci/v1/advising')).json();
    const open = adv.days.flatMap((d) => d.slots).filter((s) => s.open);
    expect(open.length, 'two open advising times').toBeGreaterThan(1);
    const slot = open[Math.min(3, open.length - 2)];
    const other = open[open.length - 1]; // the move asks for a different open time, so only the ownership check can refuse it
    const made = await request.post('/wp-json/ci/v1/advising/request', { data: { ts: slot.ts, name: 'Someone Else', email: 'someone.else.' + Date.now() + '@illinois.edu', topic: adv.topics ? adv.topics[0] : 'Resume', format: 'in-person' } });
    expect(made.status(), JSON.stringify(await json(made))).toBe(201);
    const { id } = await (await request.get('/wp-json/ci-e2e/v1/latest/ci_adv_request')).json();
    expect(id).toBeGreaterThan(0);

    await login(page, 'student');
    const h = { 'X-WP-Nonce': await nonceFor(page) };
    for (const path of ['/ci/v1/me/advising/cancel', '/ci/v1/me/advising/move']) {
      const r = await page.request.post('/wp-json' + path, { headers: h, data: { id, ts: other.ts } });
      const body = await json(r);
      // someone else's request is answered as one that doesn't exist (cic_me_owns(), accounts/manage.php)
      expect(r.status(), path + ' ' + JSON.stringify(body)).toBe(404);
      expect(body.code, path).toBe('cic_none');
    }
    // and it's still held for its owner, and the move took no new time (only open times are listed: cic_adv_public())
    const after = (await (await request.get('/wp-json/ci/v1/advising')).json()).days.flatMap((d) => d.slots).map((s) => s.ts);
    expect(after).not.toContain(slot.ts);
    expect(after).toContain(other.ts);
  });
});

test.describe('private files', () => {
  test('a resume opens only for its owner, through a signed link, and must be a real PDF', async ({ page }) => {
    await login(page, 'student');
    const h = { 'X-WP-Nonce': await nonceFor(page) };
    const pdf = Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n');

    // an HTML file dressed up as a PDF is refused
    const fake = await page.request.post('/wp-json/ci/v1/me/file', { headers: h, multipart: { slot: 'resume', file: { name: 'resume.pdf', mimeType: 'application/pdf', buffer: Buffer.from('<html><script>alert(1)</script></html>') } } });
    expect(fake.status()).toBeGreaterThanOrEqual(400);

    const up = await page.request.post('/wp-json/ci/v1/me/file', { headers: h, multipart: { slot: 'resume', file: { name: 'resume.pdf', mimeType: 'application/pdf', buffer: pdf } } });
    expect(up.status(), JSON.stringify(await json(up))).toBe(200);
    const me = await (await page.request.get('/wp-json/ci/v1/me', { headers: h })).json();
    const url = me.files && me.files.resume && me.files.resume.url;
    expect(url, 'a signed link to the resume').toBeTruthy();

    // the owner can open it, served as a download-safe PDF
    const own = await page.request.get(url);
    expect(own.status()).toBe(200);
    expect(own.headers()['content-type']).toContain('application/pdf');
    expect(own.headers()['x-content-type-options']).toBe('nosniff');

    // nobody else can, even with the link; and a tampered or stretched link fails
    const anon = await pwRequest.newContext({ baseURL: BASE });
    // signed out: sent to sign in, never the file
    const a = await anon.get(url, { maxRedirects: 0 });
    expect(a.status(), 'anonymous with the link').toBe(302);
    expect(a.headers()['location']).toContain('/sign-in/');
    expect(a.headers()['content-type'] || '').not.toContain('pdf');
    // signed in as someone else: refused
    const other = await pwRequest.newContext({ baseURL: BASE });
    await other.post('/wp-login.php', { form: { log: 'contributor', pwd: 'contrib-e2e-Pass1!', testcookie: '1' }, headers: { Cookie: 'wordpress_test_cookie=WP+Cookie+check' } });
    expect((await other.get(url)).status(), 'another signed-in person with the link').toBe(403);
    await other.dispose();
    // tampered signature
    expect((await page.request.get(url.replace(/([?&]s=)([0-9a-zA-Z_-]{4})/, (m, a2, s4) => a2 + (s4 === 'AAAA' ? 'BBBB' : 'AAAA')))).status(), 'a tampered link').toBe(403);
    expect((await page.request.get(url.replace(/([?&]e=)(\d+)/, (m, a, e) => a + (+e + 86400)))).status(), 'a link with a later expiry').toBe(403);
    await anon.dispose();
  });
});

test.describe('sign-in', () => {
  const PASS = 'Partner-e2e-Pass1!';

  test('a partner signs up, confirms their email and sets up two-step verification', async ({ request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    await clearMail(request);
    const email = 'pat.' + Date.now() + '@acme-e2e.example';
    const join = await request.post('/wp-json/ci/v1/auth/join', { data: { role: 'employer', first: 'Pat', last: 'Partner', email, title: 'Design Lead', org: 'Acme', password: PASS, agree: true } });
    expect(join.status(), JSON.stringify(await json(join))).toBe(201);

    // can't sign in before confirming the email
    let r = await request.post('/wp-json/ci/v1/auth/signin', { data: { email, password: PASS } });
    expect(r.status()).toBe(403);

    const verify = await waitForMail(request, (x) => x.to.includes(email) && /cic_verify=/.test(x.message));
    // opening the link (as a mail scanner does) only asks: the email isn't confirmed until the button is pressed
    const ask = await request.get(linkIn(verify, /cic_verify=/));
    expect(await ask.text()).toContain('Confirm your email?');
    r = await request.post('/wp-json/ci/v1/auth/signin', { data: { email, password: PASS } });
    expect(r.status()).toBe(403);
    await request.post(linkIn(verify, /cic_verify=/));

    r = await request.post('/wp-json/ci/v1/auth/signin', { data: { email, password: PASS } });
    expect(r.status(), JSON.stringify(await json(r))).toBe(200);
    expect((await r.json()).step).toBe('setup');

    // two-step by email: a wrong code fails, the emailed one works
    r = await request.post('/wp-json/ci/v1/auth/setup', { data: { method: 'email' } });
    expect(r.status()).toBe(200);
    const codeMail = await waitForMail(request, (x) => x.to.includes(email) && /\b\d{6}\b/.test(x.message.replace(/<[^>]+>/g, ' ')) && !/cic_verify=/.test(x.message));
    const code = codeMail.message.replace(/<[^>]+>/g, ' ').match(/\b(\d{6})\b/)[1];
    r = await request.post('/wp-json/ci/v1/auth/setup/confirm', { data: { code: code === '000000' ? '111111' : '000000' } });
    expect(r.status()).toBeGreaterThanOrEqual(400);
    r = await request.post('/wp-json/ci/v1/auth/setup/confirm', { data: { code } });
    expect(r.status(), JSON.stringify(await json(r))).toBe(200);

    // signed in, but waiting for review: none of a partner's tools yet
    // (with the REST nonce: without it a signed-in request counts as signed out, and the answer would be a 401)
    const nonce = await restNonce(request);
    const meR = await request.get('/wp-json/ci/v1/me', { headers: { 'X-WP-Nonce': nonce } });
    expect(meR.status(), await meR.text()).toBe(200);
    const me = await meR.json();
    // the Pending role until staff approve (accounts/external.php join; cic_user_kind(), cic_user_status())
    expect(me.user).toMatchObject({ email, kind: 'pending', status: 'pending', requestedRole: 'employer' });
    expect(JSON.stringify(me)).not.toMatch(/"kind":"employer"/);
  });

  test('wrong passwords lock an account, and an unknown email gets the same answers', async ({ request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    const email = 'lock.' + Date.now() + '@acme-e2e.example';
    const join = await request.post('/wp-json/ci/v1/auth/join', { data: { role: 'employer', first: 'Lou', last: 'Lock', email, title: 'Designer', org: 'Acme', password: PASS, agree: true } });
    expect(join.status()).toBe(201);
    const ghost = 'nobody.' + Date.now() + '@acme-e2e.example';
    const tries = async (e) => { const out = []; for (let i = 0; i < 6; i++) out.push((await request.post('/wp-json/ci/v1/auth/signin', { data: { email: e, password: 'Wrong-pass-123!' } })).status()); return out; };
    const real = await tries(email);
    await request.delete('/wp-json/ci-e2e/v1/limits'); // per-connection limit, so the second run isn't cut short by it
    const none = await tries(ghost);
    // unconfirmed accounts answer like wrong passwords until the lock, so both sequences match
    expect(real[5], 'locked after five wrong tries').toBe(429);
    expect(none, 'an unknown email answers exactly like an account').toEqual(real);
  });
});

test.describe('acting on someone’s behalf', () => {
  test('an Administrator acting as a student can’t change their password, two-step, sharing or public listing, agree for them, or delete them', async ({ page, request, browser }) => {
    const { id } = await (await request.get('/wp-json/ci-e2e/v1/user/student')).json();
    await login(page, 'admin');
    await page.goto('/wp-admin/admin.php?page=cic-accounts&user=' + id);
    await page.locator('button[name=cic_actas_start]').click();
    await page.waitForURL(/account/);
    await expect(page.locator('.cic-actas')).toBeVisible();
    const h = { 'X-WP-Nonce': await restNonce(page) };
    for (const path of ['/ci/v1/me/password', '/ci/v1/ME/Password', '/ci/v1/me/2fa', '/ci/v1/me/delete', '/ci/v1/me/share', '/ci/v1/me/public', '/ci/v1/me/agree']) {
      const r = await page.request.post('/wp-json' + path, { headers: h, data: { current: 'x', password: 'New-pass-123!!', confirm: true } });
      expect(r.status(), path).toBe(403);
    }
    // the acting state is the sign-in session itself: no separate cookie to lose, and a GET can't switch back
    expect((await page.context().cookies()).map((c) => c.name)).not.toContain('cic_actas');
    await page.goto('/?cic_switch_back=1');
    await expect(page.locator('.cic-actas')).toBeVisible();
    const acting = await page.context().cookies();
    // switching back (the banner's button) returns to the Administrator
    await Promise.all([page.waitForURL(/page=cic-accounts/), page.locator('.cic-actas button[name=cic_switch_back]').click()]);
    await page.goto('/wp-admin/');
    await expect(page.locator('#wpadminbar')).toContainText('admin');
    // and the acting session is ended, not just left: its cookies no longer sign anyone in
    const ctx = await browser.newContext({ baseURL: BASE });
    await ctx.addCookies(acting);
    const old = await ctx.newPage();
    await old.goto('/wp-admin/');
    await expect(old).toHaveURL(/wp-login/);
    await ctx.close();
  });

  test('acting holds with no cookie but the sign-in: removing a cic_actas cookie mid-session changes nothing', async ({ page, request }) => {
    const { id } = await (await request.get('/wp-json/ci-e2e/v1/user/student')).json();
    await formLogin(page, 'admin'); // a session of its own: acting replaces this context's sign-in, and switching back ends it
    await page.goto('/wp-admin/admin.php?page=cic-accounts&user=' + id);
    await page.locator('button[name=cic_actas_start]').click();
    await page.waitForURL(/account/);
    await expect(page.locator('.cic-actas')).toBeVisible();
    // a cic_actas cookie (as versions before the session was tagged set) is removed, with every other cookie but the
    // sign-in's: the guards read the session's tag (cic_acting_admin(), accounts/actas.php)
    await page.context().addCookies([{ name: 'cic_actas', value: 'x', url: BASE }]);
    await page.context().clearCookies({ name: /^(?!wordpress_)/ });
    expect((await page.context().cookies()).map((c) => c.name).filter((n) => !/^wordpress_/.test(n))).toEqual([]);
    // the banner and its attribution are still there
    await page.goto('/account/');
    await expect(page.locator('.cic-actas')).toContainText('Everything you do is recorded under both your names');
    // and what nobody may do on someone's behalf is still refused
    const h = { 'X-WP-Nonce': await restNonce(page) };
    for (const path of ['/ci/v1/me/password', '/ci/v1/me/2fa', '/ci/v1/me/delete', '/ci/v1/me/share']) {
      const r = await page.request.post('/wp-json' + path, { headers: h, data: { current: 'x', password: 'New-pass-123!!', confirm: true } });
      expect(r.status(), path).toBe(403);
      expect((await json(r)).code, path).toBe('cic_actas');
    }
    // switching back still works, and ends the acting session
    await Promise.all([page.waitForURL(/page=cic-accounts/), page.locator('.cic-actas button[name=cic_switch_back]').click()]);
    await page.goto('/');
    await expect(page.locator('.cic-actas')).toHaveCount(0);
  });
});

test.describe('hostile text', () => {
  test('a script in an Event title shows as text and never runs', async ({ page, request }) => {
    // as an Administrator may save it (raw HTML allowed): the title is kept as typed
    const date = new Date(Date.now() + 2 * 864e5).toLocaleDateString('en-CA', { timeZone: 'America/Chicago' });
    const r = await request.post('/wp-json/ci-e2e/v1/event', { data: { title: 'Open studio </script><script>window.__ciXss=1</script><img src=x id=ci-xss onerror=window.__ciXss=2>', date, from: '12:00', to: '15:00', loc: 'Studio <b id=ci-xss-b>7</b>' /* not a Program Space's name: 29-expo-day looks for those */, desc: 'Drop in.', type: 'workshops' } });
    expect(r.ok()).toBeTruthy();
    const ev = await r.json();
    for (const path of ['/', '/events/', '/events/workshops/', new URL(ev.url).pathname]) {
      await page.goto(path);
      await page.waitForTimeout(800);
      expect(await page.evaluate(() => window.__ciXss), path).toBeUndefined();
      expect(await page.locator('#ci-xss, #ci-xss-b').count(), path + ': markup from the Event became elements').toBe(0);
    }
    // and the title still shows, as text
    await page.goto('/events/');
    await expect(page.locator('body')).toContainText('Open studio </script><script>window.__ciXss=1</script>');
  });

  test('a script in an inquiry never runs when an Administrator reads it', async ({ page, request }) => {
    await request.delete('/wp-json/ci-e2e/v1/limits');
    const name = '<img src=x onerror=window.__inqXss=1>Mal';
    const r = await request.post('/wp-json/ci/v1/inquiry', { data: { name, email: 'mal@evil-e2e.example', org: '<script>window.__inqXss=2</script>', msg: '</textarea><script>window.__inqXss=3</script>', interest: 'Other' } });
    expect(r.status()).toBe(201);
    const { id } = await (await request.get('/wp-json/ci-e2e/v1/latest/ci_inquiry')).json();
    await login(page, 'admin');
    for (const url of ['/wp-admin/edit.php?post_type=ci_inquiry', '/wp-admin/post.php?post=' + id + '&action=edit', '/wp-admin/admin.php?page=cic-collections']) {
      await page.goto(url);
      await page.waitForTimeout(500);
      expect(await page.evaluate(() => window.__inqXss), url).toBeUndefined();
    }
  });
});

test.describe('section wording', () => {
  // plain wording (its original has no markup) can never become markup, however it's encoded; and sections belong on pages
  const payloads = ['&lt;img src=x onerror="window.__ciXss=1"&gt;', '&amp;lt;svg onload="window.__ciXss=2"&amp;gt;', '<img src=x onerror="window.__ciXss=3">'];
  test('encoded markup in plain wording is drawn as text, on pages made of sections and among blocks', async ({ page, browser }) => {
    await login(page, 'admin');
    const h = { 'X-WP-Nonce': await nonceFor(page) };
    const attrs = (t) => JSON.stringify({ s: 'any.text', t }).replace(/--/g, '\\u002d\\u002d').replace(/</g, '\\u003c').replace(/>/g, '\\u003e').replace(/&/g, '\\u0026');
    const sec = (t) => '<!-- wp:ci/section ' + attrs(t) + ' /-->';
    const t = { 'Text section|Eyebrow': payloads[0], 'Text section|Heading': payloads[1], 'Text section|Button label': payloads[2] };
    const made = [];
    try {
      for (const content of [sec(t), '<!-- wp:paragraph -->\n<p>Before</p>\n<!-- /wp:paragraph -->\n\n' + sec(t)]) {
        const r = await page.request.post('/wp-json/wp/v2/pages', { headers: h, data: { title: 'Wording check ' + Date.now(), status: 'publish', content } });
        expect(r.status()).toBe(201);
        made.push(await r.json());
      }
      // a post can't use sections: nothing is drawn from it
      const r = await page.request.post('/wp-json/wp/v2/posts', { headers: h, data: { title: 'Post check ' + Date.now(), status: 'publish', content: '<!-- wp:paragraph -->\n<p>Hi</p>\n<!-- /wp:paragraph -->\n\n' + sec(t) } });
      made.push(Object.assign(await r.json(), { post: true }));
      const ctx = await browser.newContext();
      const v = await ctx.newPage();
      const errors = [];
      v.on('pageerror', (e) => errors.push(e.message));
      for (const p of made) {
        await v.goto(p.link);
        await v.waitForTimeout(600);
        expect(await v.evaluate(() => window.__ciXss || 0), p.link).toBe(0);
        expect(await v.locator('main img[src="x"], main svg[onload]').count(), p.link).toBe(0);
        if (p.post) expect(await v.locator('main .ci-mount').count(), 'no section on a post').toBe(0);
      }
      expect(errors).toEqual([]);
      await ctx.close();
    } finally {
      for (const p of made) await page.request.delete('/wp-json/wp/v2/' + (p.post ? 'posts/' : 'pages/') + p.id + '?force=true', { headers: h });
    }
  });
});
