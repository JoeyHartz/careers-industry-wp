// Relationships: the switch on Organizations › Settings and the Manage relationships permission on Settings › Team and access.
// Being an Administrator isn't enough to have it; someone has to tick it. With the switch off the Permissions section
// isn't shown. Serial; the helper route rel-reset puts the switch and the permission back.
const { test, expect } = require('@playwright/test');
const { login, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const SETTINGS = '/wp-admin/admin.php?page=cic-orgs&tab=settings';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';
const ACTIVITY = '/wp-admin/admin.php?page=cic-reports&tab=activity';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'rel-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'rel-reset');
});

test('the switch and the permission', async ({ page, request }) => {
  await login(page, 'admin');

  // the switch starts on
  await page.goto(SETTINGS);
  const sw = page.getByLabel('Turn on relationships');
  await expect(sw).toBeChecked();
  await expect(page.locator('body')).toContainText('Only people given Manage relationships in Settings › Team and access see it.');

  // Manage relationships: the admin is listed, unticked
  await page.goto(PERMS);
  await expect(page.getByRole('heading', { name: 'Manage relationships' })).toBeVisible();
  const box = page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]');
  await expect(box).not.toBeChecked();
  expect((await (await request.get(R + 'rel-state')).json()).managers).toEqual([]);

  // tick and save
  await box.check();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
  const state = await (await request.get(R + 'rel-state')).json();
  expect(state.on).toBe(true);
  expect(state.managers).toContain('admin');
  await page.goto(ACTIVITY);
  await expect(page.locator('body')).toContainText('Manage relationships changed');

  // switch off: the section goes
  await page.goto(SETTINGS);
  await sw.uncheck();
  await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Save' }).click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
  expect((await (await request.get(R + 'rel-state')).json()).on).toBe(false);
  await page.goto(PERMS);
  await expect(page.getByRole('heading', { name: 'Manage relationships' })).toHaveCount(0);
  await page.goto(ACTIVITY);
  await expect(page.locator('body')).toContainText('Relationships module switched');
});

// The Relationship on Organizations: the helper routes write the meta the way the site does, so the hooks run.
const relOrg = async (request, data) => (await (await request.post(R + 'rel-org', { data })).json()).id;
const relOf = async (request, id) => (await request.get(R + 'rel-org?id=' + id)).json();

test('Partner follows the Partnership level', async ({ page, request }) => {
  await request.post(R + 'rel-reset'); // module on, nobody given Manage relationships
  // a new Organization is Engaged; a level makes it Partner, and removing it makes it Engaged again
  const a = await relOrg(request, { name: 'E2E Rel Level' });
  expect(await relOf(request, a)).toEqual({ stored: 'engaged', relationship: 'engaged', level: '' });
  await request.post(R + 'rel-level', { data: { id: a, level: 'Supporter' } });
  expect(await relOf(request, a)).toEqual({ stored: 'partner', relationship: 'partner', level: 'Supporter' });
  await request.post(R + 'rel-level', { data: { id: a, level: '' } });
  expect(await relOf(request, a)).toEqual({ stored: 'engaged', relationship: 'engaged', level: '' });

  // a stored Dormant with a level becomes Partner
  const b = await relOrg(request, { name: 'E2E Rel Dormant Level', relationship: 'dormant', level: 'Program Partner' });
  expect(await relOf(request, b)).toEqual({ stored: 'partner', relationship: 'partner', level: 'Program Partner' });

  // the change is logged; without Manage relationships the log shows the row, not its detail
  await login(page, 'admin');
  await page.goto(ACTIVITY + '&act=org_relationship');
  await expect(page.locator('body')).toContainText('Relationship changed');
  await expect(page.locator('body')).not.toContainText('→ partner');
});

test('a Member joining a Prospect makes it Engaged', async ({ request }) => {
  const p = await relOrg(request, { name: 'E2E Rel Prospect', relationship: 'prospect' });
  expect((await relOf(request, p)).relationship).toBe('prospect');
  expect((await request.post(R + 'rel-link', { data: { id: p } })).ok()).toBeTruthy();
  expect(await relOf(request, p)).toEqual({ stored: 'engaged', relationship: 'engaged', level: '' });

  // a Dormant one stays Dormant
  const d = await relOrg(request, { name: 'E2E Rel Dormant', relationship: 'dormant' });
  expect((await request.post(R + 'rel-link', { data: { id: d } })).ok()).toBeTruthy();
  expect((await relOf(request, d)).relationship).toBe('dormant');
});

test('the upgrade gives every Organization a Relationship once', async ({ request }) => {
  const lvl = await relOrg(request, { name: 'E2E Rel Up Level', level: 'Studio Partner' });
  const none = await relOrg(request, { name: 'E2E Rel Up None' });
  const bin = await relOrg(request, { name: 'E2E Rel Up Trash', status: 'trash' });

  const first = await (await request.post(R + 'rel-upgrade', { data: { ids: [lvl, none, bin] } })).json();
  expect(first.v).toBe(1);
  expect((await relOf(request, lvl)).stored).toBe('partner');
  expect((await relOf(request, none)).stored).toBe('engaged');
  expect((await relOf(request, bin)).stored).toBe('engaged');

  // with the version stored it doesn't run again: one taken away stays empty, and nothing more is logged
  const again = await (await request.post(R + 'rel-upgrade', { data: { ids: [none], again: true } })).json();
  expect(again.v).toBe(1);
  expect(again.logged).toBe(first.logged);
  expect((await relOf(request, none)).stored).toBe('');
  expect((await relOf(request, lvl)).stored).toBe('partner');
});

// The Relationship on the staff screens: the box on the Organization screen and the chip in the Organizations list.
const ORGS = '/wp-admin/admin.php?page=cic-orgs';
const ADD = '/wp-admin/post-new.php?post_type=ci_org';

/** Opens the Organizations list, searches for the name and returns that Organization's row. */
async function listRow(page, name) {
  await page.goto(ORGS);
  await expect(page.locator('#cic-rel-count')).toContainText(/\d/);
  await page.fill('#cic-rel-q', name);
  await expect(page.locator('#cic-rel-count')).toContainText(`for “${name}”`);
  return page.locator('.cic-rel__row', { has: page.locator('.cic-rel__name', { hasText: new RegExp(`^${name}$`) }) });
}

/** Tick Manage relationships for the signed-in admin on Settings › Team and access. */
async function givePermission(page) {
  await page.goto(PERMS);
  await page.locator('input[name="cic_rel_manage[]"]').first().check();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
}

/**
 * Post the Organization edit form as the screen would, with a valid form nonce (made by the helper route nonce) and the
 * Relationship field. relNonce: true sends a valid Relationship nonce, false sends none, a string sends that.
 */
async function postOrgForm(page, id, relationship, relNonce = true, extra = null) {
  const h = { 'X-WP-Nonce': await restNonce(page) };
  const nonce = async (action) => (await (await page.request.get(R + 'nonce?action=' + action, { headers: h })).json()).nonce;
  const form = { action: 'editpost', post_ID: String(id), post_type: 'ci_org', post_title: 'E2E Rel Forged ' + id, _wpnonce: await nonce('update-post_' + id), cic_relationship: relationship };
  if (relNonce === true) form.cic_rel_nonce = await nonce('cic_rel_save');
  else if (relNonce) form.cic_rel_nonce = relNonce;
  if (extra) Object.assign(form, { cic_org_nonce: await nonce('cic_org_save') }, extra); // the main box's nonce and its fields (cic_type, cic_org_level)
  expect((await page.request.post('/wp-admin/post.php', { form })).ok()).toBeTruthy();
}

test('staff with the permission set Relationship', async ({ page, request }) => {
  await request.post(R + 'rel-reset');
  await login(page, 'admin');
  await givePermission(page);

  // Add organization: the select starts at Engaged, and Prospect is stored (the default at priority 20 leaves it)
  await page.goto(ADD);
  await expect(page.locator('#cic-rel')).toBeVisible();
  await expect(page.locator('#cic-rel h2')).toContainText('Relationship');
  const sel = page.locator('select[name="cic_relationship"]');
  await expect(sel).toHaveValue('engaged');
  await expect(sel.locator('option')).toHaveText(['Prospect', 'Engaged', 'Dormant']);
  await expect(page.locator('#cic-rel')).toContainText('Prospects are never shown on the site, even when Listed or In the Strip.');
  await page.fill('#title', 'E2E Rel Added Prospect');
  await sel.selectOption('prospect');
  await Promise.all([page.waitForNavigation(), page.locator('#publish').click()]);
  const id = new URL(page.url()).searchParams.get('post');
  expect(id).toBeTruthy();
  await request.post(R + 'rel-mark', { data: { id: Number(id) } });
  expect(await relOf(request, id)).toEqual({ stored: 'prospect', relationship: 'prospect', level: '' });
  await expect(page.locator('select[name="cic_relationship"]')).toHaveValue('prospect');

  // and moving it on from the edit screen
  await page.locator('select[name="cic_relationship"]').selectOption('dormant');
  await Promise.all([page.waitForNavigation(), page.locator('#publish').click()]);
  expect((await relOf(request, id)).stored).toBe('dormant');

  // the list shows the Relationship segments and each Organization's Relationship
  const added = await listRow(page, 'E2E Rel Added Prospect');
  await expect(page.locator('#cic-rel-bars [aria-label="Relationship"]')).toHaveCount(1);
  await expect(added.locator('.cic-rel__chip').first()).toHaveText('Dormant');

  // one with a Partnership level shows the Partner line and no select
  const lv = await relOrg(request, { name: 'E2E Rel Box Level', level: 'Supporter' });
  await page.goto('/wp-admin/post.php?post=' + lv + '&action=edit');
  await expect(page.locator('#cic-rel')).toContainText('Partner, because it has a Partnership level.');
  await expect(page.locator('select[name="cic_relationship"]')).toHaveCount(0);
  await expect((await listRow(page, 'E2E Rel Box Level')).locator('.cic-rel__chip').first()).toHaveText('Partner');

  // one with a Member has no Prospect option, and says why
  const mem = await relOrg(request, { name: 'E2E Rel Box Member' });
  await request.post(R + 'rel-link', { data: { id: mem } });
  await page.goto('/wp-admin/post.php?post=' + mem + '&action=edit');
  await expect(page.locator('select[name="cic_relationship"] option')).toHaveText(['Engaged', 'Dormant']);
  await expect(page.locator('#cic-rel')).toContainText('It has Members, so it can’t be a Prospect.');

  // someone with the permission sees the detail of the change in the activity log
  await page.goto(ACTIVITY + '&act=org_relationship');
  await expect(page.locator('body')).toContainText('E2E Rel Added Prospect: prospect → dormant'); // the Organization's name is in the detail
});

test('without the permission there is no Relationship', async ({ page, request }) => {
  await request.post(R + 'rel-reset');
  const o = await relOrg(request, { name: 'E2E Rel Hidden', relationship: 'prospect' });
  await login(page, 'admin');

  // an Administrator nobody ticked, then a ticked one with the module off: no box, no chip, and the log row has no detail
  for (const moduleOff of [false, true]) {
    if (moduleOff) {
      await givePermission(page);
      await page.goto(SETTINGS);
      await page.getByLabel('Turn on relationships').uncheck();
      await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Save' }).click()]);
    }
    await page.goto('/wp-admin/post.php?post=' + o + '&action=edit');
    await expect(page.locator('#cic-org')).toBeVisible();
    await expect(page.locator('#cic-rel')).toHaveCount(0);
    await expect(page.locator('select[name="cic_relationship"]')).toHaveCount(0);
    const row = await listRow(page, 'E2E Rel Hidden');
    await expect(row).toHaveCount(1);
    await expect(row.locator('.cic-rel__chip:not(.is-site)')).toHaveCount(0);
    await expect(page.locator('#cic-rel-bars [aria-label="Relationship"]')).toHaveCount(0);
    await page.goto(ACTIVITY + '&act=org_relationship');
    await expect(page.locator('body')).toContainText('Relationship changed');
    await expect(page.locator('body')).not.toContainText('→ ');
  }
  await request.post(R + 'rel-reset');
});

test('forged saves change nothing', async ({ page, request }) => {
  await request.post(R + 'rel-reset');
  const o = await relOrg(request, { name: 'E2E Rel Forged', relationship: 'engaged' });
  const withMember = await relOrg(request, { name: 'E2E Rel Forged Member', relationship: 'engaged' });
  await request.post(R + 'rel-link', { data: { id: withMember } });
  await login(page, 'admin');
  await givePermission(page);
  // Partner can't be chosen; an unknown value and a missing or wrong nonce are ignored
  await postOrgForm(page, o, 'partner');
  expect((await relOf(request, o)).stored).toBe('engaged');
  await postOrgForm(page, o, 'nonsense');
  expect((await relOf(request, o)).stored).toBe('engaged');
  await postOrgForm(page, o, 'dormant', false);
  expect((await relOf(request, o)).stored).toBe('engaged');
  await postOrgForm(page, o, 'dormant', 'abc1234567');
  expect((await relOf(request, o)).stored).toBe('engaged');
  // Prospect can't be chosen for an Organization with a Member
  await postOrgForm(page, withMember, 'prospect');
  expect((await relOf(request, withMember)).stored).toBe('engaged');
  // a valid choice does save (so the posts above are the ones that were refused)
  await postOrgForm(page, o, 'dormant');
  expect((await relOf(request, o)).stored).toBe('dormant');

  // without the permission, a valid nonce and any value change nothing
  await request.post(R + 'rel-reset');
  const p = await relOrg(request, { name: 'E2E Rel Forged Plain', relationship: 'engaged' });
  await postOrgForm(page, p, 'prospect');
  expect((await relOf(request, p)).stored).toBe('engaged');
});

// The Relationship posted together with the main box (nonce, type, Partnership level), as the screen does. The Relationship
// box saves first (priority 5) against the level about to be saved; the level hooks then run as the main box writes it.
test('the Relationship and the Partnership level posted together', async ({ page, request }) => {
  await request.post(R + 'rel-reset');
  await login(page, 'admin');
  await givePermission(page);

  // an employer given a level with Prospect posted: Partner (the level wins)
  const e = await relOrg(request, { name: 'E2E Rel Together Employer', relationship: 'engaged' });
  await postOrgForm(page, e, 'prospect', true, { cic_type: 'employer', cic_org_level: 'Supporter' });
  expect(await relOf(request, e)).toEqual({ stored: 'partner', relationship: 'partner', level: 'Supporter' });

  // the level removed with Dormant posted: the posted choice is judged against the level about to be saved (none), so
  // Dormant is stored first; the level hook then finds no stored Partner to move on, so it ends Dormant, not Engaged
  await postOrgForm(page, e, 'dormant', true, { cic_type: 'employer', cic_org_level: '' });
  expect(await relOf(request, e)).toEqual({ stored: 'dormant', relationship: 'dormant', level: '' });

  // the level removed with nothing chosen (no choice posted): the hook moves Partner to Engaged
  const f = await relOrg(request, { name: 'E2E Rel Together Removed', level: 'Supporter' });
  await postOrgForm(page, f, '', true, { cic_type: 'employer', cic_org_level: '' });
  expect(await relOf(request, f)).toEqual({ stored: 'engaged', relationship: 'engaged', level: '' });

  // a community Organization can't have a level: the posted level is ignored and the choice is stored
  const c = await relOrg(request, { name: 'E2E Rel Together Community', type: 'community', relationship: 'engaged' });
  await postOrgForm(page, c, 'dormant', true, { cic_type: 'community', cic_org_level: 'Supporter' });
  expect(await relOf(request, c)).toEqual({ stored: 'dormant', relationship: 'dormant', level: '' });
});

// Manage relationships goes when someone stops being an Administrator, so becoming one again doesn't restore it.
test('demoting an Administrator takes Manage relationships away', async ({ page, request }) => {
  await request.post(R + 'rel-reset');
  const { id } = await (await request.post(R + 'rel-role', { data: {} })).json();
  expect((await (await request.post(R + 'rel-role', { data: { id, role: 'administrator' } })).json())).toEqual({ manage: '1', can: true }); // still an Administrator: kept
  expect((await (await request.post(R + 'rel-role', { data: { id, role: 'subscriber' } })).json())).toEqual({ manage: '', can: false });
  expect((await (await request.post(R + 'rel-role', { data: { id, role: 'administrator' } })).json())).toEqual({ manage: '', can: false }); // promoted again: not restored
  await login(page, 'admin');
  await page.goto(ACTIVITY + '&act=rel_permission');
  await expect(page.locator('body')).toContainText('taken away');
  await request.post(R + 'rel-reset');
});

// A Prospect is on no public page, whatever Listed and In the Strip say, and shows again once it is Engaged.
test('a Prospect is on no public page', async ({ browser, request }) => {
  await request.post(R + 'rel-reset');
  expect((await request.post(R + 'expo-seed')).ok()).toBeTruthy();
  const expoLink = (await (await request.post(R + 'expo-page')).json()).link;
  const ind = (await (await request.get(R + 'pp-state')).json()).find((x) => x.kind === 'industries');
  const on = await (await request.post(R + 'pp-set', { data: { kind: 'industries', name: ind.name, fields: { page: 1 } } })).json();
  const emp = await relOrg(request, { name: 'E2E Rel Shown Employer', relationship: 'prospect', listed: true, strip: true, industry: ind.id });
  const com = await relOrg(request, { name: 'E2E Rel Shown Community', type: 'community', relationship: 'prospect', listed: true, strip: true });
  await request.post(R + 'rel-reg', { data: { id: emp, rep: 1 } }); // with a Representative presenting in a published Talk
  const ctx = await browser.newContext();
  try {
    const out = await ctx.newPage();
    // Prospect, then Engaged (shown as staff left it), then Prospect again (gone at once)
    for (const value of ['prospect', 'engaged', 'prospect']) {
      // the Organizations start as Prospects, so the first round sets nothing; the Engaged round and the last Prospect round do
      if ('prospect' !== value || 'engaged' === (await relOf(request, emp)).stored) {
        for (const id of [emp, com]) expect((await (await request.post(R + 'rel-set', { data: { id, value } })).json()).changed).toBe(true);
      }
      const shown = 'engaged' === value;
      for (const path of ['/employers/', '/community/', '/', on.url, expoLink]) {
        const body = await (await out.request.get(path)).text();
        expect(body, path).not.toContain('cic_relationship');
        expect(body, path).not.toContain('"relationship"');
        if (!shown) expect(body, path).not.toContain('E2E Rel Shown');
      }
      // the Expo's own data and the site data the pages draw from, and what the pages show
      const expo = JSON.stringify(await (await out.request.get('/wp-json/ci/v1/expo')).json());
      expect(expo).not.toContain('relationship');
      expect(expo.includes('E2E Rel Shown Employer')).toBe(shown);
      // the Program names the Representative's Exhibitor only while it is not a Prospect
      const talk = (JSON.parse(expo).program || []).find((x) => x.title === 'E2E Rel Talk');
      expect(talk.people).toEqual([{ name: 'Rel Rep', org: shown ? 'E2E Rel Shown Employer' : '', role: 'presenter' }]);
      for (const path of ['/employers/', '/']) {
        await out.goto(path);
        const site = JSON.stringify(await out.evaluate(() => (window.CI || {}).site || {}));
        expect(site).not.toContain('relationship');
        expect(site.includes('E2E Rel Shown Employer')).toBe(shown);
        if ('/' === path) expect(site.includes('E2E Rel Shown Community')).toBe(shown); // the home page is sent the strip
      }
      for (const [path, name] of [['/employers/', 'E2E Rel Shown Employer'], ['/community/', 'E2E Rel Shown Community'], [on.url, 'E2E Rel Shown Employer']]) {
        await out.goto(path);
        if (shown) await expect(out.locator('main'), path).toContainText(name);
        else await expect(out.locator('main'), path).not.toContainText('E2E Rel Shown');
      }
    }

    // a Member of another Organization sees no Relationship in their own data
    const m = await ctx.newPage();
    await login(m, 'employer2');
    for (const p of ['me', 'me/org']) {
      const nonce = await restNonce(m);
      expect(await (await m.request.fetch('/wp-json/ci/v1/' + p, { headers: { 'X-WP-Nonce': nonce } })).text(), p).not.toContain('relationship');
    }
  } finally {
    await ctx.close();
    await request.delete(R + 'expo-page');
    await request.post(R + 'pp-reset');
    await request.post(R + 'rel-reset');
  }
});
