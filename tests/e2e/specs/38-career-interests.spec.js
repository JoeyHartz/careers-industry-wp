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
  await expect(page.locator('#pw-pick')).toHaveText('Select the roles and industries you’re interested in.');
  await expect(page.locator('.pw h2').first()).toHaveText('Graphic Design'); // their own major first
  await expect(page.getByRole('link', { name: 'Also see Industrial Design' })).toBeVisible();
  await tick(page, 'Brand & identity').check();
  await page.locator('.pw').first().locator('.pw-ind').getByRole('checkbox').first().check();
  await expect(page.locator('#pw-pick')).toHaveText('1 Pathway and 1 Industry selected.');
  await expect.poll(async () => (await person(request, 'student')).shown.pathways).toEqual(['Brand & identity']);
  await expect.poll(async () => (await person(request, 'student')).shown.industries.length).toBe(1);
  await page.reload();
  await expect(tick(page, 'Brand & identity')).toBeChecked();
  await expect(page.locator('#pw-pick')).toHaveText('1 Pathway and 1 Industry selected.');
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
    ns.forEach((n) => { document.querySelector('.pw-g h3 input.pw-tick[aria-label="' + n + '"]').click(); });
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
  await box.click(); // not check(): the refused save can untick the box before check() looks, and it then says the click changed nothing
  await expect(box).not.toBeChecked();
  await expect(page.locator('#toast')).toContainText('Try again.');
  await expect(page.locator('#pw-pick')).toHaveText('5 Pathways and 1 Industry selected.');
  await page.unroute('**/ci/v1/me/career-interests');
  expect((await person(request, 'student')).shown.pathways).toHaveLength(5);
});

test('one save that fails among several undoes only its own tick', async ({ page, request }) => {
  await login(page, 'student');
  await page.goto('/pathways/');
  const before = (await person(request, 'student')).shown.pathways;
  expect(before).not.toContain('Environmental & experiential');
  expect(before).not.toContain('Illustration & information');
  // the first of the two saves is answered properly, the second is refused
  let n = 0;
  await page.route('**/ci/v1/me/career-interests', (r) => (++n === 2 ? r.fulfill({ status: 500, contentType: 'application/json', body: '{"message":"Try again."}' }) : r.continue()));
  await page.evaluate(() => {
    ['Environmental & experiential', 'Illustration & information'].forEach((name) => { document.querySelector('.pw-g h3 input.pw-tick[aria-label="' + name + '"]').click(); });
  });
  await expect(page.locator('#toast')).toContainText('Try again.');
  await expect(tick(page, 'Environmental & experiential')).toBeChecked(); // saved, and still shown as saved
  await expect(tick(page, 'Illustration & information')).not.toBeChecked();
  await page.unroute('**/ci/v1/me/career-interests');
  expect((await person(request, 'student')).shown.pathways).toContain('Environmental & experiential');
  expect((await person(request, 'student')).shown.pathways).not.toContain('Illustration & information');
  await tick(page, 'Environmental & experiential').uncheck();
  await expect.poll(async () => (await person(request, 'student')).shown.pathways).toEqual(before);
});

test('a page left open does not undo ticks made somewhere else', async ({ page, request, browser }) => {
  await setPerson(request, { who: 'student', as: 'student', picks: { pathways: ['Brand & identity', 'Type & lettering'], industries: [] } });
  await login(page, 'student');
  await page.goto('/account/#profile'); // this tab knows of two
  const sec = page.locator('.ac-sec', { has: page.getByRole('heading', { name: 'My interests' }) });
  await expect(sec.locator('.ci-chip')).toHaveCount(2);
  // meanwhile, on their phone: two more on the Pathways page
  const ctx = await browser.newContext({ storageState: await page.context().storageState() });
  const phone = await ctx.newPage();
  await phone.goto('/pathways/');
  await tick(phone, 'Editorial & publishing').check();
  await tick(phone, 'Production & print').check();
  await expect.poll(async () => (await person(request, 'student')).shown.pathways.length).toBe(4);
  // back in the first tab, which still shows two: removing one removes one
  await sec.getByRole('button', { name: 'Remove Brand & identity' }).click();
  await expect.poll(async () => (await person(request, 'student')).shown.pathways).toEqual(['Editorial & publishing', 'Type & lettering', 'Production & print']);
  await expect(sec.locator('.ci-chip')).toHaveCount(3); // and the tab catches up with what is saved
  // the other way round: the Pathways page left open, a tick removed in the account
  await sec.getByRole('button', { name: 'Remove Production & print' }).click();
  await expect.poll(async () => (await person(request, 'student')).shown.pathways.length).toBe(2);
  await tick(phone, 'Motion, film & media').check();
  await expect.poll(async () => (await person(request, 'student')).shown.pathways).toEqual(['Editorial & publishing', 'Type & lettering', 'Motion, film & media']);
  await expect(tick(phone, 'Production & print')).not.toBeChecked();
  await expect(phone.locator('#pw-pick')).toHaveText('3 Pathways and 0 Industries selected.');
  await ctx.close();
});

test('a save must say what it changes: a request with nothing in it changes nothing', async ({ page, request }) => {
  await login(page, 'student');
  const before = (await person(request, 'student')).stored;
  expect(before.pathways.length).toBe(3);
  for (const body of [{}, { pathways: [] }, { kind: 'nonsense', id: before.pathways[0], on: false }, { kind: 'pathways', id: 999999, on: true }, { kind: 'pathways', id: (await person(request, 'student')).options.industries[0].id, on: true }]) {
    await save(page, body);
    expect((await person(request, 'student')).stored, JSON.stringify(body)).toEqual(before);
  }
});

test('signed out, the page asks you to sign in; faculty, partners, alumni and staff see no ticks', async ({ page, request }) => {
  await page.context().clearCookies();
  await page.goto('/pathways/');
  // accounts are in preview on the test site: nothing invites a visitor to sign in yet
  await expect(page.locator('.pw').first()).toBeVisible();
  await expect(page.getByText('Sign in to save your interests')).toHaveCount(0);
  await request.post(R + 'ci-live?on=1');
  try {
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
  } finally {
    await request.post(R + 'ci-live?on=0'); // back in preview, even when a check above fails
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

/* ---------- The account: the screen after setting up, and My interests ---------- */

test('after onboarding, a new student is asked once and can save', async ({ page, request }) => {
  const p = await setPerson(request, { who: 'new', as: 'pending-student', major: 'gd', year: new Date().getFullYear() + 2 });
  await signInAs(page, p);
  await page.goto('/account/');
  await expect(page.locator('h1')).toHaveText('What are you interested in?');
  await expect(page.locator('#view')).toContainText('While you wait for approval, tell us what you’re interested in.');
  const f = page.locator('#ac-ci-ask');
  await expect(f.locator('input[name=pathways]:visible')).toHaveCount(10); // Graphic Design's ten
  await expect(f.locator('details')).not.toHaveAttribute('open', '');
  await expect(f.locator('details summary')).toHaveText('Also see Industrial Design');
  await f.getByRole('checkbox', { name: 'Brand & identity' }).check();
  await f.locator('details summary').click();
  await f.getByRole('checkbox', { name: 'Product design' }).check();
  await expect(f.getByRole('checkbox', { name: 'Leadership & independent work' })).toHaveCount(1); // once, with their own major
  await expect(f).not.toContainText(/staff|faculty|partner|Industry Relations/i);
  await f.getByRole('button', { name: 'Save' }).click();
  await expect(page.locator('h1')).toContainText('Thanks');
  const s = await person(request, p.login);
  expect(s.shown.pathways.sort()).toEqual(['Brand & identity', 'Product design']);
  expect(s.asked).toBe(true);
  await page.reload();
  await expect(page.locator('h1')).toContainText('Thanks'); // not asked again
});

test('Skip saves nothing and is not asked again; a major of Other sees both majors open', async ({ page, request }) => {
  const p = await setPerson(request, { who: 'new', as: 'pending-student', major: 'other', year: new Date().getFullYear() + 1 });
  await signInAs(page, p);
  await page.goto('/account/');
  const f = page.locator('#ac-ci-ask');
  await expect(f.locator('details')).toHaveCount(0);
  await expect(f.locator('input[name=pathways]:visible')).toHaveCount(20);
  await expect(f.locator('input[name=industries]:visible')).toHaveCount(48);
  // more than five Pathways: the note, and no limit
  for (const n of ['Product design', 'Visualization', 'CMF & trends', 'Research & strategy', 'Brand & identity']) await f.getByRole('checkbox', { name: n }).check();
  await expect(f).not.toContainText('The fewer you pick');
  await f.getByRole('checkbox', { name: 'Type & lettering' }).check();
  await expect(f).toContainText('The fewer you pick, the more useful this is to the people helping you.');
  await f.getByRole('button', { name: 'Skip' }).click();
  await expect(page.locator('h1')).toContainText('Thanks');
  const s = await person(request, p.login);
  expect(s.stored).toEqual({ pathways: [], industries: [] });
  expect(s.asked).toBe(true);
});

test('"Change my answers" still opens the set-up form once the interests screen is done', async ({ page, request }) => {
  const p = await setPerson(request, { who: 'new', as: 'pending-student', major: 'id', year: new Date().getFullYear() + 1 });
  await signInAs(page, p);
  await page.goto('/account/');
  await expect(page.locator('#ac-ci-ask input[name=pathways]:visible')).toHaveCount(11); // Industrial Design's eleven
  await page.locator('#ac-ci-ask').getByRole('button', { name: 'Skip' }).click();
  await page.getByRole('button', { name: 'Change my answers' }).click();
  await expect(page.locator('#ac-setup')).toBeVisible();
});

test('My interests in the account lists the ticks, removes one, and links to the Pathways page', async ({ page, request }) => {
  await setPerson(request, { who: 'student', as: 'student', picks: { pathways: ['Brand & identity', 'Type & lettering'], industries: [] } });
  await login(page, 'student');
  await page.goto('/account/#profile');
  const sec = page.locator('.ac-sec', { has: page.getByRole('heading', { name: 'My interests' }) });
  await expect(sec.locator('.ci-chip')).toHaveText([/Brand & identity/, /Type & lettering/]);
  await expect(sec.getByRole('link', { name: 'Add more on the Pathways page' })).toHaveAttribute('href', /\/pathways\//);
  await page.fill('#f-about', 'Typed and not saved yet'); // removing a tick must not throw away what's typed in the profile
  await sec.getByRole('button', { name: 'Remove Brand & identity' }).click();
  await expect(sec.locator('.ci-chip')).toHaveText([/Type & lettering/]);
  await expect.poll(async () => (await person(request, 'student')).shown.pathways).toEqual(['Type & lettering']);
  await expect(page.locator('#f-about')).toHaveValue('Typed and not saved yet');
  await sec.getByRole('button', { name: 'Remove Type & lettering' }).click();
  await expect(sec).toContainText('Select the roles and industries you’re interested in.');
  await expect(sec.getByRole('link', { name: 'Choose on the Pathways page' })).toBeVisible();
  // the section sits before sharing, and says nothing about who sees it
  const titles = await page.locator('#ac-body .ac-sec h2').allInnerTexts();
  expect(titles.findIndex((t) => /My interests/.test(t))).toBe(titles.findIndex((t) => /Share your profile/.test(t)) - 1);
  await expect(sec).not.toContainText(/staff|faculty|partner|Industry Relations/i);
});

test('faculty, partners and alumni have no My interests section', async ({ page }) => {
  for (const who of ['faculty2', 'employer2', 'alum2']) {
    await login(page, who);
    await page.goto('/account/#profile');
    await expect(page.locator('#ac-body')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'My interests' }), who).toHaveCount(0);
  }
});

/* ---------- The directory ---------- */

test('the directory shows shared Career Interests and filters by Pathway and Industry', async ({ page, request }) => {
  const ind = (await person(request, 'student')).options.industries[0].name;
  await request.post(R + 'ci-reset');
  await setPerson(request, { who: 'student', as: 'student', picks: { pathways: ['Brand & identity'], industries: [ind] }, share: ['profile', 'career_interests'] });
  await setPerson(request, { who: 'student2', as: 'student', picks: { pathways: ['Brand & identity'], industries: [] }, share: ['profile'] }); // ticked, not shared
  await setPerson(request, { who: 'student3', as: 'student', share: ['profile', 'career_interests'] }); // shared, nothing ticked
  await request.post(R + 'dir-terms?login=faculty2&on=1'); // before signing in: login() lands on /account/, and going to #students from there doesn't reload it
  await login(page, 'faculty2');
  await page.goto('/account/#students');
  const item = (name) => page.locator('#ax-dir .ac-item', { has: page.getByRole('heading', { name }) });
  await expect(item('Ada Student')).toContainText('Pathways: Brand & identity');
  await expect(item('Ada Student')).toContainText('Industries: ' + ind);
  await expect(item('Sam student2')).toBeVisible();
  await expect(item('Sam student2')).not.toContainText('Pathways:');
  await expect(item('Sam student3')).not.toContainText('Pathways:');
  await expect(item('Sam student3')).not.toContainText('Industries:');
  await expect(page.locator('#ac-body')).toContainText('Pathway and Industry find only students who share their interests.');
  await expect(page.locator('#f-dir-pathway option')).toHaveCount(21); // Any, and the twenty
  await page.selectOption('#f-dir-pathway', { label: 'Brand & identity' });
  await expect(page.locator('#ax-dir .ac-item h3')).toHaveText(['Ada Student']); // not student2, who ticked it without sharing
  await page.selectOption('#f-dir-pathway', { label: 'Type & lettering' });
  await expect(page.locator('#ax-dir .ac-item')).toHaveCount(0);
  await page.selectOption('#f-dir-pathway', '');
  await expect(item('Sam student3')).toBeVisible();
  await page.selectOption('#f-dir-industry', { label: ind });
  await expect(page.locator('#ax-dir .ac-item h3')).toHaveText(['Ada Student']);
  await page.selectOption('#f-dir-industry', '');
  await item('Ada Student').getByRole('button', { name: 'Open profile' }).click();
  await expect(page.locator('#ac-modal')).toContainText('Brand & identity');
  await expect(page.locator('#ac-modal dt', { hasText: 'Pathways' })).toHaveCount(1);
  await expect(page.locator('#ac-modal dt', { hasText: 'Industries' })).toHaveCount(1);
});

test('a profile opened for a student who shares no interests has no Pathways or Industries rows', async ({ page }) => {
  await login(page, 'faculty2');
  await page.goto('/account/#students');
  await page.locator('#ax-dir .ac-item', { has: page.getByRole('heading', { name: 'Sam student3' }) }).getByRole('button', { name: 'Open profile' }).click();
  await expect(page.locator('#ac-modal h2')).toHaveText('Sam student3');
  await expect(page.locator('#ac-modal dt', { hasText: 'Pathways' })).toHaveCount(0);
  await expect(page.locator('#ac-modal dt', { hasText: 'Industries' })).toHaveCount(0);
});

test('staff get the same directory: an unshared tick is not found by the filter', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/account/#students');
  await page.selectOption('#f-dir-pathway', { label: 'Brand & identity' });
  await expect(page.locator('#ax-dir .ac-item h3')).toHaveText(['Ada Student']);
});

/* ---------- Staff: the report, the account screen, conversion to alumni, and trashing ---------- */

const acctUrl = (id) => '/wp-admin/admin.php?page=cic-accounts&user=' + id;

test('the Career Interests report counts approved students and past classes, shared or not', async ({ page, request }) => {
  const y = new Date().getFullYear();
  await request.post(R + 'ci-reset');
  await setPerson(request, { who: 'student', as: 'student', major: 'gd', year: y + 1, picks: { pathways: ['Brand & identity'], industries: [] }, share: [] });
  await setPerson(request, { who: 'student2', as: 'student', major: 'gd', year: y + 1, picks: { pathways: ['Brand & identity', 'Type & lettering'], industries: [] }, share: ['career_interests'] });
  await setPerson(request, { who: 'student3', as: 'student', major: 'gd', year: y + 1 });
  await setPerson(request, { who: 'new', as: 'pending-student', major: 'gd', year: y + 1, picks: { pathways: ['Brand & identity'], industries: [] } }); // not approved: left out
  const grad = await setPerson(request, { who: 'new', as: 'student', major: 'gd', year: y - 1, picks: { pathways: ['Type & lettering'], industries: [] } });
  await setPerson(request, { who: grad.login, as: 'alumni' });
  await login(page, 'admin');
  await page.goto('/wp-admin/admin.php?page=cic-reports&tab=reports&r=interests');
  await expect(page.locator('.wrap')).toContainText('every student counts, shared or not');
  const count = (kind, name, year) => page.locator('table.widefat tbody tr').filter({ has: page.locator('td:nth-child(1)', { hasText: new RegExp('^' + kind + '$') }) })
    .filter({ has: page.locator('td:nth-child(2)', { hasText: new RegExp('^' + name.replace(/[&]/g, '\\&') + '$') }) })
    .filter({ has: page.locator('td:nth-child(3)', { hasText: /^Graphic Design$/ }) })
    .filter({ has: page.locator('td:nth-child(4)', { hasText: new RegExp('^' + year + '$') }) }).locator('td:nth-child(5)');
  await expect(count('Pathway', 'Brand & identity', y + 1)).toHaveText('2');
  await expect(count('Pathway', 'Type & lettering', y + 1)).toHaveText('1');
  await expect(count('Pathway', 'Type & lettering', y - 1)).toHaveText('1'); // the class that graduated
  await expect(count('No interests ticked', '', y + 1)).toHaveText('1');
  await expect(count('All students', '', y + 1)).toHaveText('3');
  await expect(count('All students', '', y - 1)).toHaveText('1');
  const dl = page.waitForEvent('download');
  await page.getByRole('link', { name: 'Download CSV' }).click();
  const csv = require('fs').readFileSync(await (await dl).path(), 'utf8');
  expect(csv).toContain('Kind,Name,Major,"Class of",Students');
  expect(csv).toContain('Pathway,"Brand & identity","Graphic Design",' + (y + 1) + ',2');
});

test('after conversion to alumni the ticks are kept for staff only and cannot be changed', async ({ page, request }) => {
  const p = await setPerson(request, { who: 'new', as: 'student', major: 'id', year: new Date().getFullYear(), picks: { pathways: ['Product design'], industries: [] }, share: ['profile', 'career_interests'] });
  const a = await setPerson(request, { who: p.login, as: 'alumni' }); // the login and password the alumnus/alumna now has
  const s = await person(request, a.login);
  expect(s.kind).toBe('alumni');
  expect(s.shown.pathways).toEqual(['Product design']);
  expect(s.share).toEqual([]);
  await signInAs(page, a);
  expect((await save(page, { pathways: [], industries: [] })).status()).toBe(400);
  expect((await person(request, a.login)).shown.pathways).toEqual(['Product design']);
  expect((await me(page)).careerInterests).toBeNull();
  await page.goto('/account/#profile');
  await expect(page.locator('#ac-body')).toBeVisible();
  await expect(page.getByRole('heading', { name: 'My interests' })).toHaveCount(0);
  await page.goto('/pathways/');
  await expect(page.locator('.pw').first()).toBeVisible();
  await expect(page.locator('.pw-tick')).toHaveCount(0);
  await login(page, 'faculty2');
  expect((await page.request.get(REST + 'directory/' + s.id, { headers: { 'X-WP-Nonce': await restNonce(page) } })).status()).toBe(404);
  await login(page, 'admin');
  await page.goto(acctUrl(s.id));
  const row = page.locator('tr', { has: page.locator('th', { hasText: /^Career Interests$/ }) });
  await expect(row).toContainText('Pathways: Product design');
  await expect(row).toContainText('(as a student; kept for staff)');
});

test('the staff account screen shows a student\'s Career Interests and whether they are shared, with nothing to edit', async ({ page, request }) => {
  await login(page, 'admin');
  const row = page.locator('tr', { has: page.locator('th', { hasText: /^Career Interests$/ }) });
  for (const [who, shared] of [['student', '(not shared)'], ['student2', '(shared)']]) {
    await page.goto(acctUrl((await person(request, who)).id));
    await expect(row, who).toContainText('Pathways: Brand & identity');
    await expect(row, who).toContainText(shared);
    await expect(row.locator('input, select, button, textarea, a'), who).toHaveCount(0);
  }
  await page.goto(acctUrl((await person(request, 'student3')).id));
  await expect(row).toContainText('None ticked');
  // faculty and partners have no such row
  await page.goto(acctUrl((await person(request, 'faculty2')).id));
  await expect(page.locator('.wrap h1').first()).toBeVisible();
  await expect(row).toHaveCount(0);
});

test('trashing a Pathway or Industry students ticked asks first, with the number', async ({ page, request }) => {
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const made = await (await page.request.post('/wp-json/wp/v2/ci_pathway', { headers: { 'X-WP-Nonce': nonce }, data: { title: 'Soon gone', status: 'publish' } })).json();
  await setPerson(request, { who: 'student', as: 'student', picks: { pathways: ['Soon gone'], industries: [] } });
  await setPerson(request, { who: 'student2', as: 'student', picks: { pathways: ['Soon gone'], industries: [] } });
  const status = async () => (await (await request.get(R + 'pathways-state')).json()).pathways.find((p) => p.id === made.id).status;
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway&s=Soon');
  let said = '';
  page.once('dialog', (d) => { said = d.message(); d.dismiss(); });
  await page.locator('#post-' + made.id).hover();
  await page.locator('#post-' + made.id + ' .row-actions .trash a').click();
  expect(said).toBe('2 students ticked this as a Career Interest. In the trash it is hidden from their lists and comes back if you restore it. Deleting it permanently removes it from their lists. Move it to the trash?');
  expect(await status()).toBe('publish'); // cancelled
  await page.goto('/wp-admin/post.php?action=edit&post=' + made.id);
  page.once('dialog', (d) => d.accept());
  await page.locator('#delete-action a').click();
  await expect(page).toHaveURL(/edit\.php/);
  expect(await status()).toBe('trash');
  expect((await person(request, 'student')).shown.pathways).toEqual([]);
  expect((await person(request, 'student')).stored.pathways).toEqual([made.id]);
  // an entry nobody ticked is trashed without a question
  const quiet = await (await page.request.post('/wp-json/wp/v2/ci_industry', { headers: { 'X-WP-Nonce': nonce }, data: { title: 'Nobody ticked this', status: 'publish' } })).json();
  await page.goto('/wp-admin/edit.php?post_type=ci_industry&s=Nobody');
  let asked = false;
  page.once('dialog', (d) => { asked = true; d.accept(); });
  await page.locator('#post-' + quiet.id).hover();
  await page.locator('#post-' + quiet.id + ' .row-actions .trash a').click();
  await expect(page.locator('#message')).toBeVisible();
  expect(asked).toBe(false);
  for (const [type, id] of [['ci_pathway', made.id], ['ci_industry', quiet.id]]) await page.request.delete('/wp-json/wp/v2/' + type + '/' + id + '?force=true', { headers: { 'X-WP-Nonce': nonce } });
  expect((await person(request, 'student')).stored.pathways).toEqual([]);
});
