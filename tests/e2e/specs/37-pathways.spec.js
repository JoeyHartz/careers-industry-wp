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
