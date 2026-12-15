// Site Content › Pathways (IA phase 3): one screen, by major, for the Pathways with their Role Titles and for the
// Industries, in place of the three lists' menu items. Move up and Move down change the public page's order.
const { test, expect } = require('@playwright/test');
const { login } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const SCREEN = '/wp-admin/admin.php?page=cic-pathways';
const state = async (request) => (await request.get(R + 'pathways-state')).json();

/** The public Pathways page's data per major: { gd: { groups: [[name, [Role Titles]], …], industries: [names] }, id: … }. */
async function publicPage(page) {
  await page.goto('/pathways/');
  const all = await page.evaluate(() => window.CI.site.pathways);
  return Object.fromEntries(all.map((m) => [m[5], { groups: m[3], industries: m[4].map((n) => n.replace(/&amp;/g, '&')) }]));
}
const rows = (page) => page.locator('.cic-pw__row');
const names = async (page) => (await rows(page).locator('.cic-pw__name > b').allInnerTexts()).map((t) => t.trim());
const sub = async (page, id) => (await page.locator(`#${id} .wp-submenu a`).allInnerTexts()).map((t) => t.replace(/\s*\d+$/, '').trim());

// leave the site as a new one has it
test.afterAll(async ({ request }) => {
  await request.post(R + 'pathways-old');
  await request.post(R + 'pathways-convert');
});

test('Site Content has one Pathways item, and the three lists open it', async ({ page }) => {
  await login(page, 'admin');
  await page.goto(SCREEN);
  const content = await sub(page, 'toplevel_page_cic-content');
  expect(content).toContain('Pathways');
  expect(content).not.toContain('Role Titles');
  expect(content).not.toContain('Industries');
  expect(content.indexOf('Pathways')).toBe(content.indexOf('Majors') - 1);
  await expect(page.locator('#adminmenu .wp-submenu li.current a')).toHaveText('Pathways');
  await expect(page.locator('#wpbody-content h1')).toHaveText('Pathways');
  await expect(page.locator('body')).toHaveClass(/cic-ui/);
  // the menu's old addresses open the screen; with more in the address the list stays (its Trash, a search)
  for (const [pt, to] of [['ci_pathway', /page=cic-pathways$/], ['ci_role', /page=cic-pathways$/], ['ci_industry', /page=cic-pathways&tab=industries$/]]) {
    await page.goto('/wp-admin/edit.php?post_type=' + pt);
    await expect(page, pt).toHaveURL(to);
  }
  await page.goto('/wp-admin/edit.php?post_type=ci_role&post_status=trash');
  await expect(page).toHaveURL(/edit\.php\?post_type=ci_role&post_status=trash/);
  await expect(page.locator('#adminmenu .wp-submenu li.current a')).toHaveText('Pathways');
  // a Role Title's form is under Pathways too
  await page.goto('/wp-admin/post-new.php?post_type=ci_role');
  await expect(page.locator('#adminmenu li.wp-has-current-submenu > a .wp-menu-name')).toHaveText('Site Content');
  await expect(page.locator('#adminmenu .wp-submenu li.current a')).toHaveText('Pathways');
});

test('each major shows its Pathways in the public page\'s order, with their Role Titles', async ({ page, request }) => {
  await login(page, 'admin');
  const pub = await publicPage(page);
  const s = await state(request);
  for (const [major, label] of [['id', 'Industrial Design'], ['gd', 'Graphic Design']]) {
    await page.goto(major === 'id' ? SCREEN : SCREEN + '&major=gd'); // Industrial Design first, as on the public page
    await expect(page.locator('.cic-pw__majors a[aria-current="page"]')).toHaveText(label);
    await expect(page.locator('.nav-tab-active')).toHaveText('Pathways and Role Titles');
    const groups = pub[major].groups;
    const roleCount = groups.reduce((n, g) => n + g[1].length, 0);
    await expect(page.locator('.cic-pw__count')).toHaveText(`${groups.length} Pathways, ${roleCount} Role Titles for ${label}, in the order the public page shows them.`);
    expect(await names(page)).toEqual(groups.map((g) => g[0]));
    await expect(page.locator('.cic-pw__loose')).toHaveText('Every Role Title is in a Pathway.');
    // the Pathway in both majors says so
    const both = s.pathways.find((p) => p.majors.length === 2);
    await expect(rows(page).filter({ hasText: both.name }).locator('small')).toContainText('· both majors');
    await expect(rows(page).first().getByRole('button', { name: /up$/ })).toBeDisabled();
    await expect(rows(page).last().getByRole('button', { name: /down$/ })).toBeDisabled();
  }
});

test('Show Role Titles opens a Pathway\'s Role Titles, and Add a Role Title here starts one in it', async ({ page, request }) => {
  await login(page, 'admin');
  const pub = await publicPage(page);
  const [name, titles] = pub.gd.groups[0];
  const pid = (await state(request)).pathways.find((p) => p.name === name).id;
  await page.goto(SCREEN + '&major=gd');
  const row = rows(page).first();
  await expect(row.locator('small')).toHaveText(new RegExp('^' + titles.length + ' Role Titles'));
  const toggle = row.getByRole('button', { name: 'Show Role Titles' });
  await expect(toggle).toHaveAttribute('aria-expanded', 'false');
  await expect(row.locator('.cic-pw__roles')).toBeHidden();
  await toggle.click();
  await expect(row.getByRole('button', { name: 'Hide Role Titles' })).toHaveAttribute('aria-expanded', 'true');
  await expect(row.locator('.cic-pw__roles li:not(.cic-pw__add) a')).toHaveText(titles);
  await row.getByRole('link', { name: '+ Add a Role Title here' }).click();
  await expect(page).toHaveURL(new RegExp('post-new\\.php\\?post_type=ci_role&cic_pathway_gd=' + pid + '$'));
  await expect(page.locator('#cic-pathway_gd')).toHaveValue(String(pid));
  await expect(page.locator('#cic-pathway_id')).toHaveValue('0');
});

test('Move up and Move down change the public page\'s order for that major only', async ({ page }) => {
  await login(page, 'admin');
  const before = await publicPage(page);
  const gd = before.gd.groups.map((g) => g[0]);
  await page.goto(SCREEN + '&major=gd');
  await page.getByRole('button', { name: `Move ${gd[1]} up`, exact: true }).click();
  await expect(page).toHaveURL(/page=cic-pathways&major=gd#pw-\d+$/);
  const moved = [gd[1], gd[0], ...gd.slice(2)];
  expect(await names(page)).toEqual(moved);
  let after = await publicPage(page);
  expect(after.gd.groups.map((g) => g[0])).toEqual(moved);
  expect(after.id.groups.map((g) => g[0])).toEqual(before.id.groups.map((g) => g[0])); // the other major is as it was
  await page.goto(SCREEN + '&major=gd');
  await page.getByRole('button', { name: `Move ${gd[1]} down`, exact: true }).click();
  expect(await names(page)).toEqual(gd);
  after = await publicPage(page);
  expect(after.gd.groups).toEqual(before.gd.groups);
  expect(after.id.groups).toEqual(before.id.groups);
});

test('Industries lists the major\'s Industries with their description, majors and page', async ({ page }) => {
  await login(page, 'admin');
  const pub = await publicPage(page);
  await page.goto(SCREEN + '&major=gd&tab=industries');
  await expect(page.locator('.nav-tab-active')).toHaveText('Industries');
  await expect(page.locator('.cic-pw__majors a[aria-current="page"]')).toHaveText('Graphic Design');
  await expect(page.locator('.cic-pw__count')).toHaveText(`${pub.gd.industries.length} Industries for Graphic Design.`);
  const table = page.locator('.cic-pw__table');
  await expect(table.locator('thead th')).toHaveText(['Industry', 'One-line description', 'Majors', 'Page']);
  await expect(table.locator('tbody tr')).toHaveCount(pub.gd.industries.length);
  const both = pub.gd.industries.find((n) => pub.id.industries.includes(n));
  await expect(table.locator('tbody tr', { has: page.getByRole('link', { name: both, exact: true }) }).locator('td').nth(2)).toHaveText('Both');
  // the major switch keeps the tab
  await page.locator('.cic-pw__majors').getByRole('link', { name: 'Industrial Design' }).click();
  await expect(page).toHaveURL(/tab=industries/);
  await expect(page.locator('.cic-pw__count')).toHaveText(`${pub.id.industries.length} Industries for Industrial Design.`);
});

test('a Role Title without a Pathway, and a draft, are named on the screen', async ({ page, request }) => {
  await login(page, 'admin');
  const nonce = await page.evaluate(async () => (await fetch('/wp-admin/admin-ajax.php?action=rest-nonce')).text());
  const made = await (await page.request.post('/wp-json/wp/v2/ci_role', { headers: { 'X-WP-Nonce': nonce }, data: { title: 'Loose role', status: 'draft' } })).json();
  try {
    await page.goto(SCREEN + '&major=gd');
    const loose = page.locator('.cic-pw__loose');
    await expect(loose).toHaveText('Not in a Pathway for Graphic Design yet, so not on the public page: Loose role Draft. Open one to choose its Pathway.');
    await expect(loose.getByRole('link', { name: 'Loose role' })).toHaveAttribute('href', new RegExp('post=' + made.id));
  } finally {
    expect((await page.request.delete('/wp-json/wp/v2/ci_role/' + made.id + '?force=true', { headers: { 'X-WP-Nonce': nonce } })).ok()).toBeTruthy();
  }
  expect((await state(request)).pathways).toHaveLength(20);
});

test('someone who can\'t edit the Pathways sees the screen without Move buttons, and a move they forge is refused', async ({ page, request }) => {
  const order = (await state(request)).pathways.map((p) => p.id + ':' + p.order);
  const pid = (await state(request)).pathways.find((p) => p.majors.includes('gd')).id;
  await login(page, 'contributor');
  await page.goto(SCREEN + '&major=gd');
  await expect(page.locator('#wpbody-content h1')).toHaveText('Pathways');
  await expect(rows(page)).not.toHaveCount(0);
  await expect(page.locator('.cic-pw__move')).toHaveCount(0);
  // a nonce of their own, valid for the action: only the right to edit the Pathway is missing
  const rn = await page.evaluate(async () => (await fetch('/wp-admin/admin-ajax.php?action=rest-nonce')).text());
  const nonce = (await (await page.request.get(R + 'nonce?action=cic_pathway_move', { headers: { 'X-WP-Nonce': rn } })).json()).nonce;
  const r = await page.request.post('/wp-admin/admin-post.php', { form: { action: 'cic_pathway_move', _wpnonce: nonce, id: String(pid), major: 'gd', dir: 'down' }, maxRedirects: 0 });
  expect(r.status()).toBe(403);
  expect((await state(request)).pathways.map((p) => p.id + ':' + p.order)).toEqual(order);
});
