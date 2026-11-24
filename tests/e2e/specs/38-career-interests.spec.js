// Career Interests (step 2 of docs/superpowers/specs/2026-11-23-pathways-career-interests-design.md): students tick the
// Pathways and Industries they want to go into; staff see every student's; faculty, partners and alumni only when the
// student shares them.
const { test, expect } = require('@playwright/test');
const { login, watchErrors, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REST = '/wp-json/ci/v1/';

/** What the site holds for one person: { id, kind, stored, shown (names), asked, share, options }. */
const person = async (request, who) => (await request.get(R + 'ci-person?who=' + encodeURIComponent(who))).json();
/** Make or change a person the way the tests need (see the ci-person route). */
const setPerson = async (request, data) => (await request.post(R + 'ci-person', { data })).json();
/** Sign a throwaway account in through the sign-in form: { login, password } from ci-person. */
async function signInAs(page, p) {
  await page.context().clearCookies({ name: /^wordpress_(?!test_cookie)/ });
  await page.goto('/wp-login.php');
  await page.fill('#user_login', p.login);
  await page.fill('#user_pass', p.password);
  await Promise.all([page.waitForNavigation(), page.click('#wp-submit')]);
  await expect(page.locator('#login_error')).toHaveCount(0);
}
const me = async (page) => (await page.request.get(REST + 'me', { headers: { 'X-WP-Nonce': await restNonce(page) } })).json();
const save = async (page, body) => page.request.post(REST + 'me/career-interests', { headers: { 'X-WP-Nonce': await restNonce(page) }, data: body });

test.beforeAll(async ({ request }) => {
  await request.post(R + 'ci-reset');
});
// leave the fixture students with nothing ticked and nothing shared, no throwaway accounts, and the 20 Pathways
test.afterAll(async ({ request }) => {
  await request.post(R + 'ci-reset');
  await request.post(R + 'pathways-old');
  await request.post(R + 'pathways-convert');
});

/* ---------- Storing and reading ---------- */

test('a student saves Career Interests and reads them back', async ({ page, request }) => {
  await login(page, 'student');
  const d = await me(page);
  expect(d.careerInterests).toEqual({ pathways: [], industries: [], asked: false, canEdit: true });
  expect(d.ciOptions.pathways).toHaveLength(20);
  expect(d.ciOptions.industries).toHaveLength(48);
  const brand = d.ciOptions.pathways.find((p) => p.name === 'Brand & identity');
  expect(brand.majors).toEqual(['gd']);
  const type = d.ciOptions.pathways.find((p) => p.name === 'Type & lettering');
  const ind = d.ciOptions.industries[0];
  const r = await save(page, { pathways: [type.id, brand.id, brand.id, 999999, ind.id], industries: [ind.id, brand.id] });
  expect(r.ok(), await r.text()).toBeTruthy();
  expect((await r.json()).careerInterests.pathways).toEqual([brand.id, type.id]); // page order, once each, nothing that isn't a Pathway
  expect((await person(request, 'student')).shown).toEqual({ pathways: ['Brand & identity', 'Type & lettering'], industries: [ind.name] });
});

test('only students can save: faculty, partners, alumni and staff are refused', async ({ page }) => {
  for (const who of ['faculty2', 'employer2', 'alum2', 'admin']) {
    await login(page, who);
    const r = await save(page, { pathways: [], industries: [] });
    expect(r.status(), who).toBe(400);
    expect((await r.json()).message, who).toBe('Career interests are for student accounts.');
    const d = await me(page);
    expect(d.careerInterests, who).toBeNull();
    expect(d.ciOptions.pathways, who).toHaveLength(20);
  }
});

test('a student awaiting approval can save; a declined or suspended account cannot', async ({ page, request }) => {
  const first = (await person(request, 'student')).options.pathways[0].id;
  for (const [as, ok] of [['pending-student', true], ['declined', false], ['suspended', false]]) {
    const p = await setPerson(request, { who: 'new', as, major: 'gd', year: new Date().getFullYear() + 1 });
    await signInAs(page, p);
    const r = await save(page, { pathways: [first], industries: [] });
    expect(r.ok(), as).toBe(ok);
    expect((await person(request, p.login)).stored.pathways, as).toEqual(ok ? [first] : []);
  }
});

test('a Pathway set to draft or trashed hides the tick, restoring brings it back, deleting removes it', async ({ page, request }) => {
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const made = await (await page.request.post('/wp-json/wp/v2/ci_pathway', { headers: { 'X-WP-Nonce': nonce }, data: { title: 'Passing fancy', status: 'publish' } })).json();
  await setPerson(request, { who: 'student', as: 'student', picks: { pathways: ['Brand & identity', 'Passing fancy'], industries: [] } });
  const set = async (data) => expect((await page.request.post('/wp-json/wp/v2/ci_pathway/' + made.id, { headers: { 'X-WP-Nonce': nonce }, data })).ok()).toBeTruthy();
  await set({ status: 'draft' });
  expect((await person(request, 'student')).shown.pathways).toEqual(['Brand & identity']);
  await set({ status: 'publish' });
  expect((await person(request, 'student')).shown.pathways).toEqual(['Brand & identity', 'Passing fancy']);
  await page.request.delete('/wp-json/wp/v2/ci_pathway/' + made.id, { headers: { 'X-WP-Nonce': nonce } }); // to the trash
  let s = await person(request, 'student');
  expect(s.shown.pathways).toEqual(['Brand & identity']);
  expect(s.stored.pathways).toContain(made.id); // kept while it can still be restored
  // a save while it is in the trash doesn't drop the tick for it
  await login(page, 'student');
  expect((await save(page, { pathways: s.stored.pathways.filter((x) => x !== made.id), industries: [] })).ok()).toBeTruthy();
  expect((await person(request, 'student')).stored.pathways).toContain(made.id);
  await login(page, 'admin');
  expect((await page.request.delete('/wp-json/wp/v2/ci_pathway/' + made.id + '?force=true', { headers: { 'X-WP-Nonce': await restNonce(page) } })).ok()).toBeTruthy();
  s = await person(request, 'student');
  expect(s.stored.pathways).not.toContain(made.id);
  expect(s.shown.pathways).toEqual(['Brand & identity']);
});

test('the Pathways page is given what a picker needs, and a signed-in student their ticks', async ({ page }) => {
  await page.context().clearCookies();
  await page.goto('/pathways/');
  expect(await page.evaluate(() => [window.CI.site.pathwayPick.pathways.length, window.CI.site.pathwayPick.industries.length, window.CI.me || null])).toEqual([20, 48, null]);
  await login(page, 'student');
  await page.goto('/pathways/');
  expect(await page.evaluate(() => window.CI.me.careerInterests.pathways.length)).toBe(1);
  await login(page, 'faculty2');
  await page.goto('/pathways/');
  expect(await page.evaluate(() => window.CI.me.careerInterests)).toBeNull();
});

/* ---------- Sharing ---------- */

test('Career Interests reach faculty, partners and alumni only when the student shares them', async ({ page, request }) => {
  await setPerson(request, { who: 'student2', as: 'student', picks: { pathways: ['Type & lettering'], industries: [] }, share: ['profile'] });
  const id = (await person(request, 'student2')).id;
  const cards = async (who) => {
    await login(page, who);
    await request.post(R + 'dir-terms?login=' + who + '&on=1');
    const h = { 'X-WP-Nonce': await restNonce(page) };
    const list = await (await page.request.get(REST + 'directory', { headers: h })).json();
    return [list.find((c) => c.id === id), await (await page.request.get(REST + 'directory/' + id, { headers: h })).json()];
  };
  for (const who of ['faculty2', 'employer2', 'alum2', 'admin']) {
    for (const c of await cards(who)) {
      expect(c.name, who).toBe('Sam student2');
      for (const k of ['pathways', 'industries', 'pathwayIds', 'industryIds']) expect(c, who + ' ' + k).not.toHaveProperty(k);
    }
  }
  await setPerson(request, { who: 'student2', as: 'student', share: ['profile', 'career_interests'] });
  for (const who of ['faculty2', 'employer2', 'alum2']) {
    for (const c of await cards(who)) {
      expect(c.pathways, who).toEqual(['Type & lettering']);
      expect(c.industries, who).toEqual([]);
      expect(c.pathwayIds, who).toHaveLength(1);
      expect(c.industryIds, who).toEqual([]);
    }
  }
});

test('the student turns the fifth sharing item on from their profile, and it is recorded', async ({ page, request }) => {
  await login(page, 'student3');
  await page.goto('/account/#profile');
  const box = page.locator('#ac-share input[name=share][value=career_interests]');
  await expect(box).not.toBeChecked(); // off to start
  await expect(page.locator('#ac-share label:has(input[value=career_interests])')).toHaveText('My career interests');
  await expect(page.locator('#ac-share input[name=share]')).toHaveCount(5);
  await box.check();
  await page.locator('#ac-share button[type=submit]').click();
  await expect.poll(async () => (await person(request, 'student3')).share).toEqual(['career_interests']);
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-accounts&user=' + (await person(request, 'student3')).id);
  await expect(page.locator('tr', { hasText: 'Sharing' }).first()).toContainText('My career interests');
  await expect(page.locator('tr', { hasText: 'Consent record' })).toContainText('career_interests');
  await expect(page.locator('tr', { hasText: 'Consent record' })).toContainText('wording 2026-11-24');
});

test('someone already sharing does not start sharing Career Interests', async ({ page, request }) => {
  await setPerson(request, { who: 'student', as: 'student', share: ['resume', 'profile'] });
  await login(page, 'student');
  await page.goto('/account/#profile');
  await expect(page.locator('#ac-share input[name=share][value=profile]')).toBeChecked();
  await expect(page.locator('#ac-share input[name=share][value=career_interests]')).not.toBeChecked();
  expect((await person(request, 'student')).share).toEqual(['resume', 'profile']);
});

test('Profiles and sharing counts students sharing their interests', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-reports&tab=reports&r=sharing');
  const heads = await page.locator('table.widefat thead th').allInnerTexts();
  expect(heads.indexOf('Sharing interests')).toBe(heads.indexOf('Sharing') + 1);
  // student2 and student3 share their interests (both Graphic Design or unset in the fixtures: one row or two)
  const col = heads.indexOf('Sharing interests');
  const n = await page.locator('table.widefat tbody tr').evaluateAll((rows, c) => rows.reduce((t, r) => t + (parseInt(r.children[c].textContent, 10) || 0), 0), col);
  expect(n).toBe(2);
});

/* ---------- Ticking on the Pathways page ---------- */

const tick = (page, name) => page.getByRole('checkbox', { name, exact: true });

test('a student ticks Pathways and Industries on the Pathways page and they are saved', async ({ page, request }) => {
  await request.post(R + 'ci-reset');
  await setPerson(request, { who: 'student', as: 'student', major: 'gd' });
  await login(page, 'student');
  const errs = watchErrors(page);
  await page.goto('/pathways/');
  await expect(page.locator('#pw-pick')).toHaveText('Tick the Pathways and Industries you’re interested in.');
  await expect(page.locator('.pw h2').first()).toHaveText('Graphic Design'); // their own major first
  await expect(page.getByRole('link', { name: 'Also see Industrial Design' })).toBeVisible();
  await tick(page, 'Brand & identity').check();
  await page.locator('.pw').first().locator('.pw-ind').getByRole('checkbox').first().check();
  await expect(page.locator('#pw-pick')).toHaveText('1 Pathway and 1 Industry ticked.');
  await expect.poll(async () => (await person(request, 'student')).shown.pathways).toEqual(['Brand & identity']);
  await expect.poll(async () => (await person(request, 'student')).shown.industries.length).toBe(1);
  await page.reload();
  await expect(tick(page, 'Brand & identity')).toBeChecked();
  await expect(page.locator('#pw-pick')).toHaveText('1 Pathway and 1 Industry ticked.');
  await tick(page, 'Brand & identity').uncheck();
  await expect.poll(async () => (await person(request, 'student')).shown.pathways).toEqual([]);
  expect(errs).toEqual([]);
});

test('a Pathway under both majors is one tick', async ({ page, request }) => {
  await login(page, 'student');
  await page.goto('/pathways/');
  const both = tick(page, 'Leadership & independent work');
  await expect(both).toHaveCount(2);
  await both.first().check();
  await expect(both.nth(1)).toBeChecked();
  await expect.poll(async () => (await person(request, 'student')).stored.pathways.length).toBe(1);
  await both.nth(1).uncheck();
  await expect(both.first()).not.toBeChecked();
  await expect.poll(async () => (await person(request, 'student')).stored.pathways.length).toBe(0);
});

test('quick ticks in a row are all saved', async ({ page, request }) => {
  await login(page, 'student');
  await page.goto('/pathways/');
  const names = ['Brand & identity', 'Advertising & marketing', 'Editorial & publishing', 'Type & lettering', 'Motion, film & media', 'Production & print'];
  await page.evaluate((ns) => {
    ns.forEach((n) => { [...document.querySelectorAll('.pw-g h3 label')].find((l) => l.textContent.trim() === n).querySelector('input').click(); });
  }, names);
  await expect.poll(async () => (await person(request, 'student')).shown.pathways.length).toBe(6);
  await expect(page.locator('#pw-pick')).toContainText('The fewer you pick, the more useful this is to the people helping you.'); // more than 5 Pathways
  await tick(page, 'Production & print').uncheck();
  await expect(page.locator('#pw-pick')).not.toContainText('The fewer you pick');
  await expect.poll(async () => (await person(request, 'student')).shown.pathways.length).toBe(5);
});

test('a save that fails puts the box back and says so', async ({ page, request }) => {
  await login(page, 'student');
  await page.goto('/pathways/');
  await page.route('**/ci/v1/me/career-interests', (r) => r.fulfill({ status: 500, contentType: 'application/json', body: '{"message":"Try again."}' }));
  const box = tick(page, 'Illustration & information');
  await box.check();
  await expect(box).not.toBeChecked();
  await expect(page.locator('#toast')).toContainText('Try again.');
  await expect(page.locator('#pw-pick')).toHaveText('5 Pathways and 1 Industry ticked.');
  await page.unroute('**/ci/v1/me/career-interests');
  expect((await person(request, 'student')).shown.pathways).toHaveLength(5);
});

test('signed out, the page asks you to sign in; faculty, partners, alumni and staff see no ticks', async ({ page }) => {
  await page.context().clearCookies();
  await page.goto('/pathways/');
  await expect(page.getByRole('link', { name: 'Sign in to save your interests' })).toHaveAttribute('href', /to=.*pathways/);
  await expect(page.locator('.pw-tick')).toHaveCount(0);
  await expect(page.locator('.pw h2').first()).toHaveText('Industrial Design'); // the page's own order
  for (const who of ['faculty2', 'employer2', 'alum2', 'admin']) {
    await login(page, who);
    await page.goto('/pathways/');
    await expect(page.locator('.pw').first(), who).toBeVisible();
    await expect(page.locator('.pw-tick'), who).toHaveCount(0);
    await expect(page.locator('#pw-pick'), who).toHaveCount(0);
    await expect(page.getByText('Sign in to save your interests'), who).toHaveCount(0);
  }
});

test('the role search still filters with the tick boxes there', async ({ page }) => {
  await login(page, 'student');
  await page.goto('/pathways/');
  await page.fill('#pw-q', 'packaging');
  await expect(page.locator('.pw-g li:visible').first()).toContainText(/packaging/i);
  await expect(page.locator('#pw-count')).toContainText('match');
  await page.fill('#pw-q', 'zzzz');
  await expect(page.locator('#pw-empty')).toBeVisible();
});

test('the Pathways page with a student\'s tick boxes meets WCAG 2 AA, in both themes', async ({ page }) => {
  const AXE = require('fs').readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
  await login(page, 'student');
  for (const theme of ['light', 'dark']) {
    await page.addInitScript((t) => { try { localStorage.setItem('ci-theme', JSON.stringify(t)); } catch (e) { /* no storage */ } }, theme);
    await page.goto('/pathways/');
    await page.waitForTimeout(1200);
    await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); } window.scrollTo(0, 0); });
    await page.waitForTimeout(900);
    await expect(page.locator('.pw-tick').first()).toBeVisible();
    await page.addScriptTag({ content: AXE });
    const v = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations
      .map((x) => x.id + ': ' + x.nodes.slice(0, 3).map((n) => n.target.join(' ') + ' (' + ((n.any[0] || n.all[0] || {}).message || '').slice(0, 110) + ')').join('; ')));
    expect(v, theme + '\n' + v.join('\n')).toEqual([]);
  }
});
