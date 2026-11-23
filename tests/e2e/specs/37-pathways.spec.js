// Pathways: a Pathway is its own record (step 1 of docs/superpowers/specs/2026-11-23-pathways-career-interests-design.md).
// The labels typed on each Role Title are converted once on upgrade, a new site is seeded with Pathways, and the Pathways
// page shows what it showed before.
const { test, expect } = require('@playwright/test');
const { login, watchErrors, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const SEED = require('../../../careers-industry-core/data/pathways.json');
// What the Pathways page shows for Industrial Design on a seeded site: a Role Title in both majors takes its position
// from Graphic Design (first in the seed file), so Leadership is second, not last as the file lists it.
const ID_ORDER = ['Product design', 'Leadership & independent work', 'Digital & interaction', 'Research & strategy', 'Visualization', 'Spaces & experiences', 'Soft goods & footwear', 'CMF & trends', 'Engineering & manufacturing', 'Transportation & mobility', 'Medical, health & accessibility'];

/** The Pathways page's groups per major, as the page was given them: { gd: [[name, [Role Titles]], …], id: […] }. */
async function pageGroups(page) {
  await page.goto('/pathways/');
  const all = await page.evaluate(() => window.CI.site.pathways);
  return Object.fromEntries(all.map((m) => [m[5], m[3]]));
}
const state = async (request) => (await request.get(R + 'pathways-state')).json();
const roleId = async (request, title) => (await state(request)).roles[title].post;
const pathwayId = async (request, name) => (await state(request)).pathways.find((p) => p.name === name).id;

// leave the site as a new one has it: every Role Title published, the 20 Pathways
test.afterAll(async ({ request }) => {
  await request.post(R + 'pathways-old');
  await request.post(R + 'pathways-convert');
});

test('a new site has the 20 Pathways and the Pathways page shows the shipped groups', async ({ page, request }) => {
  const s = await state(request);
  expect(s.pathways).toHaveLength(20);
  expect(s.pathways.filter((p) => p.majors.length === 2).map((p) => p.name)).toEqual(['Leadership & independent work']);
  expect(s.pathways.every((p) => p.status === 'publish')).toBeTruthy();
  const g = await pageGroups(page);
  expect(g.gd.map((x) => x[0])).toEqual(SEED.find((m) => m.major === 'gd').groups.map((x) => x.area));
  expect(g.id.map((x) => x[0])).toEqual(ID_ORDER);
  expect(Object.values(s.roles).every((r) => r.area_gd === '' && r.area_id === '')).toBeTruthy();
});

test('the upgrade turns labels into Pathways and the Pathways page is unchanged', async ({ page, request }) => {
  const before = await pageGroups(page);
  const old = await (await request.post(R + 'pathways-old')).json();
  expect(old.pathways).toBe(0); // the labels are back and no Pathway is left
  expect(old.roles).toBe(128);
  await page.goto('/pathways/'); // any request runs the conversion
  const s = await state(request);
  expect(s.v).toBe('1');
  expect(s.pathways).toHaveLength(20);
  expect(s.similar).toEqual([]);
  expect(await pageGroups(page)).toEqual(before);
  const errs = watchErrors(page);
  await page.goto('/employers/'); // "Who you'll meet" reads the same data
  await expect(page.locator('#view [data-sec]').first()).toBeAttached();
  expect(errs).toEqual([]);
});

test('labels that differ in capitals or spacing become one Pathway; a typo is listed for staff', async ({ request }) => {
  await request.post(R + 'pathways-old', { data: { labels: { 'Brand strategist': { gd: ' brand  &  IDENTITY ' }, 'Type designer': { gd: 'Type & letterng' } } } });
  const r = await (await request.post(R + 'pathways-convert')).json();
  expect(r.done).toBe(true);
  const s = await state(request);
  expect(s.roles['Brand strategist'].gd).toBe('Brand & identity');
  expect(s.pathways).toHaveLength(21);
  expect(s.similar).toEqual([['Type & letterng', 'Type & lettering']]); // in the Pathways' order: the mistyped one is that group's first Role Title's
});

test('a Role Title in draft or in the trash is converted too', async ({ request }) => {
  await request.post(R + 'pathways-old', { data: { status: { 'Book designer': 'draft', 'Magazine designer': 'trash' } } });
  await request.post(R + 'pathways-convert');
  const s = await state(request);
  expect(s.roles['Book designer'].status).toBe('draft');
  expect(s.roles['Magazine designer'].status).toBe('trash');
  for (const t of ['Book designer', 'Magazine designer']) {
    expect(s.roles[t].gd, t).toBe('Editorial & publishing');
    expect(s.roles[t].area_gd, t).toBe('');
  }
});

test('running the conversion again, or twice at once, changes nothing', async ({ request }) => {
  await request.post(R + 'pathways-old');
  const [a, b] = await Promise.all([request.post(R + 'pathways-convert'), request.post(R + 'pathways-convert')]);
  expect(a.ok() && b.ok()).toBeTruthy();
  await request.post(R + 'pathways-convert');
  const s = await state(request);
  expect(s.pathways).toHaveLength(20);
  expect(new Set(s.pathways.map((p) => p.name)).size).toBe(20);
  expect(Object.values(s.roles).every((r) => r.area_gd === '' && r.area_id === '')).toBeTruthy();
});

test('a Role Title in both majors has the Major of each Pathway it points at', async ({ request }) => {
  const s = await state(request);
  expect(s.roles['UX designer'].majors.sort()).toEqual(['gd', 'id']);
  expect(s.roles['UX designer'].gd).toBe('Digital, UI/UX & product');
  expect(s.roles['UX designer'].id).toBe('Digital & interaction');
  expect(s.roles['Type designer'].majors).toEqual(['gd']);
});

/* ---------- Role Titles pick their Pathway ---------- */

test('the Role Title screen offers each major\'s Pathways and saving sets the Major', async ({ page, request }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/post.php?action=edit&post=' + (await roleId(request, 'Type designer')));
  await expect(page.locator('label[for="cic-pathway_id"]')).toHaveText('Pathway for Industrial Design');
  await expect(page.locator('label[for="cic-pathway_gd"]')).toHaveText('Pathway for Graphic Design');
  await expect(page.locator('#cic-pathway_gd option:checked')).toHaveText('Type & lettering');
  await expect(page.locator('#cic-pathway_id option:checked')).toHaveText('—');
  const gd = await page.locator('#cic-pathway_gd option').allInnerTexts();
  expect(gd).toContain('Type & lettering');
  expect(gd).not.toContain('Product design');
  expect(gd).toContain('Leadership & independent work');
  expect(await page.locator('#cic-pathway_id option').allInnerTexts()).toContain('Leadership & independent work');
  await page.selectOption('#cic-pathway_id', { label: 'Visualization' });
  await page.locator('#publish').click();
  await expect(page.locator('#message')).toBeVisible();
  const s = await state(request);
  expect(s.roles['Type designer'].id).toBe('Visualization');
  expect(s.roles['Type designer'].gd).toBe('Type & lettering');
  expect(s.roles['Type designer'].majors.sort()).toEqual(['gd', 'id']);
  const g = await pageGroups(page);
  expect(g.id.find((x) => x[0] === 'Visualization')[1]).toContain('Type designer');
});

test('a Pathway that is not one, or is of the other major, is saved as none', async ({ page, request }) => {
  // the collections' fields aren't in the REST API (no custom-fields support), so a wrong value can only come from a
  // changed edit form: put the value in the list and save
  await login(page, 'admin');
  const rid = await roleId(request, 'Book designer');
  const save = async (value, label) => {
    await page.goto('/wp-admin/post.php?action=edit&post=' + rid);
    if (value) {
      await page.evaluate((v) => {
        const o = document.createElement('option');
        o.value = v;
        o.textContent = 'forged';
        document.querySelector('#cic-pathway_gd').appendChild(o);
      }, String(value));
      await page.selectOption('#cic-pathway_gd', String(value));
    } else {
      await page.selectOption('#cic-pathway_gd', { label });
    }
    await page.locator('#publish').click();
    await expect(page.locator('#message')).toBeVisible();
    return (await state(request)).roles['Book designer'];
  };
  let r = await save(await pathwayId(request, 'Product design')); // an Industrial Design Pathway in the Graphic Design field
  expect(r.gd).toBeNull();
  expect(r.majors).toEqual([]);
  expect((await save(rid)).gd).toBeNull(); // a Role Title's own ID
  expect((await save(999999)).gd).toBeNull(); // nothing at all
  r = await save(0, 'Editorial & publishing');
  expect(r.gd).toBe('Editorial & publishing');
  expect(r.majors).toEqual(['gd']);
});

test('a Pathway set to draft, or with its major unticked, leaves its Role Titles off the page without an error', async ({ page, request }) => {
  await login(page, 'admin');
  const nonce = await restNonce(page);
  const pid = await pathwayId(request, 'Type & lettering');
  const set = async (data) => expect((await page.request.post('/wp-json/wp/v2/ci_pathway/' + pid, { headers: { 'X-WP-Nonce': nonce }, data })).ok()).toBeTruthy();
  const names = async () => (await pageGroups(page)).gd.map((x) => x[0]);
  const errs = watchErrors(page);
  await set({ status: 'draft' });
  expect(await names()).not.toContain('Type & lettering');
  await set({ status: 'publish' });
  expect(await names()).toContain('Type & lettering');
  const majors = await (await page.request.get('/wp-json/wp/v2/ci_major?per_page=100')).json();
  await set({ ci_major: [] });
  expect(await names()).not.toContain('Type & lettering');
  await set({ ci_major: [majors.find((m) => m.slug === 'gd').id] });
  expect(await names()).toContain('Type & lettering');
  await expect(page.locator('#view [data-sec]').first()).toBeAttached();
  expect(errs).toEqual([]);
});

test('the lists show Pathway names and counts', async ({ page }) => {
  await login(page, 'admin');
  await page.goto('/wp-admin/edit.php?post_type=ci_role&s=Brand+designer');
  await expect(page.locator('td.column-ci_pathway_gd').first()).toHaveText('Brand & identity');
  await expect(page.locator('td.column-ci_pathway_id').first()).toHaveText('');
  await page.goto('/wp-admin/edit.php?post_type=ci_pathway&s=Brand');
  await expect(page.locator('td.column-cic_role_count').first()).toHaveText('7');
});
