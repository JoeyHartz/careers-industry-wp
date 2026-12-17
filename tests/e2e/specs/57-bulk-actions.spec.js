// Bulk actions on the Organizations list (Partners › Organizations): the row checkboxes, Select all, the Bulk actions
// bar (POST ci/v1/rel/bulk), a row's and the panel's Move to Trash, the notice with Undo (POST ci/v1/rel/untrash), and the
// Trash rules behind them (an Organization with Members isn't moved to the Trash; nothing empties the Trash on its own).
// Serial; the helper route bulk-reset deletes for good everything this spec makes (marked cic_e2e_bulk, the Trash too, so
// no trashed Organization is left for spec 43's header check), takes Manage relationships away and empties the captured
// mail. The search test's Contact comes from spec 42's contact-make, so contact-reset runs too.
const { test, expect } = require('@playwright/test');
const { login, restNonce, mail, clearMail, waitForMail, runCron } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';
const PAGE = '/wp-admin/admin.php?page=cic-orgs';
const AXE = require('fs').readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

test.beforeAll(async ({ request }) => {
  await request.post(R + 'bulk-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'bulk-reset');
  await request.post(R + 'contact-reset');
});

/** Ticks or unticks Manage relationships for the signed-in admin on Settings › Administration (as spec 43 does). */
async function permission(page, on) {
  await page.goto(PERMS);
  const box = page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]');
  if (on) await box.check();
  else await box.uncheck();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
}

/** Makes Organizations through bulk-seed: { ids, members }. */
async function seed(request, data) {
  const r = await request.post(R + 'bulk-seed', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

/** What an Organization holds now: { status, rel, listed, strip, req }. */
async function org(request, id) {
  return (await request.get(R + 'bulk-org?id=' + id)).json();
}

/** Opens the list and searches; waits for the search's count line. */
async function find(page, q) {
  await page.goto(PAGE);
  await expect(page.locator('#cic-rel-count')).toContainText(/\d/);
  await page.fill('#cic-rel-q', q);
  await expect(page.locator('#cic-rel-count')).toContainText(`for “${q}”`);
}

/** An Organization's row in the list, by its exact name. */
function row(page, name) {
  return page.locator('#cic-rel-list li.cic-rel__row[data-kind="orgs"]', { has: page.locator(`.cic-rel__name:text-is("${name}")`) });
}

/** The notice's lines (not its Undo button). */
function lines(page) {
  return page.locator('#cic-rel-notice > p:not(:has([data-undo]))');
}

/** Chooses a Bulk action by its words and presses Apply. */
async function apply(page, label) {
  await page.selectOption('#cic-rel-bulk-action', { label });
  await page.click('#cic-rel-bulk-apply');
}

/** Accepts the next confirm, after checking its question. */
function confirmNext(page, question) {
  page.once('dialog', async (d) => {
    expect(d.type()).toBe('confirm');
    expect(d.message()).toBe(question);
    await d.accept();
  });
}

/** Opens an Organization's panel from its name, and its Details fold (where Move to Trash is). */
async function openPanel(page, name) {
  await row(page, name).locator('.cic-rel__name').click();
  const panel = page.locator('#cic-rel-panel');
  await expect(page.locator('#cic-rel-p-name')).toHaveText(name);
  const t = panel.locator('[data-fold="details"] .cic-rel-p__ft');
  if ((await t.getAttribute('aria-expanded')) !== 'true') await t.click();
  await expect(t).toHaveAttribute('aria-expanded', 'true');
  return panel;
}

/** POST ci/v1/rel/bulk (or another rel/ route) as the signed-in page, with its REST nonce. */
async function bulk(page, body, route = 'rel/bulk') {
  return page.request.post('/wp-json/ci/v1/' + route, { data: body, headers: { 'X-WP-Nonce': await restNonce(page) } });
}

test('Set Relationship to Dormant changes each Organization as one change would, and names the one it skipped', async ({ page, request }) => {
  const { ids } = await seed(request, { orgs: [{ name: 'E2E Bulk Quince A' }, { name: 'E2E Bulk Quince Gold', level: 'Gold' }, { name: 'E2E Bulk Quince C' }] });
  await login(page, 'admin');
  await permission(page, true);
  await find(page, 'E2E Bulk Quince');
  await expect(page.locator('#cic-rel-list .cic-rel__pick')).toHaveCount(3);
  await page.check('#cic-rel-pick-all');
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('3 selected');
  await expect(page.locator('#cic-rel-bulk-every')).toBeHidden(); // every match is drawn
  await apply(page, 'Set Relationship to Dormant');
  await expect(lines(page)).toHaveText(['2 Organizations changed.', '1 not changed: E2E Bulk Quince Gold (is a Partner while it has a Partnership level).']);
  await expect(page.locator('#cic-rel-notice [data-undo]')).toHaveCount(0);
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('0 selected');
  await expect(row(page, 'E2E Bulk Quince A').locator('.cic-rel__chip.is-dormant')).toHaveText('Dormant');
  await expect(row(page, 'E2E Bulk Quince C').locator('.cic-rel__chip.is-dormant')).toHaveText('Dormant');
  await expect(row(page, 'E2E Bulk Quince Gold').locator('.cic-rel__chip.is-partner')).toHaveText('Partner');
  expect((await org(request, ids[0])).rel).toBe('dormant');
  expect((await org(request, ids[1])).rel).toBe('partner');
});

test('Turn Listed on approves a waiting request and emails the Member; an unpublished one is skipped and nobody is emailed', async ({ page, request }) => {
  const { ids } = await seed(request, {
    orgs: [{ name: 'E2E Bulk Wren Pub', members: 1, request: true }, { name: 'E2E Bulk Wren Draft', status: 'draft', members: 1, request: true }],
  });
  const [pub, draft] = ids;
  await clearMail(request);
  await login(page, 'admin');
  await find(page, 'E2E Bulk Wren');
  await page.check(`#cic-rel-pick-orgs-${pub}`);
  await page.check(`#cic-rel-pick-orgs-${draft}`);
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('2 selected');
  await apply(page, 'Turn Listed on');
  await expect(lines(page)).toHaveText(['1 Organization changed.', '1 not changed: E2E Bulk Wren Draft (isn’t published: publish it, then turn Listed on).']);
  expect(await org(request, pub)).toMatchObject({ status: 'publish', listed: true, req: false });
  expect(await org(request, draft)).toMatchObject({ status: 'draft', listed: false, req: true });
  const m = await waitForMail(request, (x) => x.subject === 'E2E Bulk Wren Pub is now listed');
  expect(m.to).toBe(`e2e.bulk.${pub}.1@example.com`);
  expect((await mail(request)).filter((x) => /Wren Draft/.test(x.subject + x.message) || x.to === `e2e.bulk.${draft}.1@example.com`)).toEqual([]);
  await expect(row(page, 'E2E Bulk Wren Pub').locator('.cic-rel__chip.is-site')).toHaveText('Listed');
});

test('Put In the Strip shows its chip', async ({ page, request }) => {
  const { ids } = await seed(request, { orgs: [{ name: 'E2E Bulk Heron' }] });
  await login(page, 'admin');
  await find(page, 'E2E Bulk Heron');
  await page.check(`#cic-rel-pick-orgs-${ids[0]}`);
  await apply(page, 'Put In the Strip');
  await expect(lines(page)).toHaveText(['1 Organization changed.']);
  await expect(row(page, 'E2E Bulk Heron').locator('.cic-rel__chip.is-site')).toHaveText('In the Strip');
  expect((await org(request, ids[0])).strip).toBe(true);
});

test('Move to Trash from a row, from the panel and in bulk, with Undo; an Organization with Members stays', async ({ page, request }) => {
  const { ids } = await seed(request, {
    orgs: [{ name: 'E2E Bulk Ibis Row' }, { name: 'E2E Bulk Ibis Panel' }, { name: 'E2E Bulk Ibis One' }, { name: 'E2E Bulk Ibis Two' }, { name: 'E2E Bulk Ibis Busy', members: 2 }],
  });
  const [rowId, panelId, one, two, busy] = ids;
  await login(page, 'admin');
  await find(page, 'E2E Bulk Ibis');

  // a row's Move to Trash: its name in the question, the notice with Undo takes the focus
  confirmNext(page, 'Move “E2E Bulk Ibis Row” to the Trash? You can restore it from the Trash.');
  // each row's Open and Move to Trash carry its name for screen readers, so no two rows' buttons share a name
  await expect(row(page, 'E2E Bulk Ibis Row').getByRole('button', { name: 'Open E2E Bulk Ibis Row', exact: true })).toHaveText('Open E2E Bulk Ibis Row');
  await expect(row(page, 'E2E Bulk Ibis Row').locator('.cic-rel__acts > button')).toHaveText(['Open E2E Bulk Ibis Row', 'Move to Trash E2E Bulk Ibis Row']);
  await row(page, 'E2E Bulk Ibis Row').getByRole('button', { name: 'Move to Trash E2E Bulk Ibis Row', exact: true }).click();
  await expect(lines(page)).toHaveText(['1 Organization moved to the Trash.']);
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  await expect(row(page, 'E2E Bulk Ibis Row')).toHaveCount(0);
  expect((await org(request, rowId)).status).toBe('trash');
  await page.locator('#cic-rel-notice [data-undo]').click();
  await expect(lines(page)).toHaveText(['1 Organization restored.']);
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  await expect(row(page, 'E2E Bulk Ibis Row')).toHaveCount(1);
  expect((await org(request, rowId)).status).toBe('publish');

  // the panel's: it closes, and the list's notice shows with Undo
  const panel = await openPanel(page, 'E2E Bulk Ibis Panel');
  confirmNext(page, 'Move “E2E Bulk Ibis Panel” to the Trash? You can restore it from the Trash.');
  await panel.locator('[data-p="trash"]').click();
  await expect(panel).toBeHidden();
  await expect(lines(page)).toHaveText(['1 Organization moved to the Trash.']);
  await expect(page.locator('#cic-rel-notice [data-undo]')).toBeVisible();
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  expect((await org(request, panelId)).status).toBe('trash');

  // in bulk: the one with Members is named with the reason, the rest move; Undo brings them back Published
  for (const id of [one, two, busy]) await page.check(`#cic-rel-pick-orgs-${id}`);
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('3 selected');
  confirmNext(page, 'Move 3 Organizations to the Trash? You can restore them from the Trash.');
  await apply(page, 'Move to Trash');
  await expect(lines(page)).toHaveText(['2 Organizations moved to the Trash.', '1 not moved to the Trash: E2E Bulk Ibis Busy (has 2 Members: move or remove them first).']);
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  expect((await org(request, one)).status).toBe('trash');
  expect((await org(request, two)).status).toBe('trash');
  expect((await org(request, busy)).status).toBe('publish');
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('0 selected');
  await page.locator('#cic-rel-notice [data-undo]').click();
  await expect(lines(page)).toHaveText(['2 Organizations restored.']);
  for (const id of [one, two]) expect((await org(request, id)).status).toBe('publish');
  await expect(row(page, 'E2E Bulk Ibis One')).toHaveCount(1);
});

test('the panel says why an Organization with a Member stays, and WordPress’s own Trash link is refused with the reason', async ({ page, request }) => {
  const { ids } = await seed(request, { orgs: [{ name: 'E2E Bulk Lark Member', members: 1 }] });
  await login(page, 'admin');
  await find(page, 'E2E Bulk Lark');
  const panel = await openPanel(page, 'E2E Bulk Lark Member');
  confirmNext(page, 'Move “E2E Bulk Lark Member” to the Trash? You can restore it from the Trash.');
  await panel.locator('[data-p="trash"]').click();
  await expect(page.locator('#cic-rel-p-status')).toHaveText('Not moved to the Trash: has 1 Member: move or remove them first.');
  await expect(panel).toBeVisible();
  await expect(panel.locator('[data-p="trash"]')).toBeFocused();
  await expect(page.locator('#cic-rel-notice')).toBeHidden();
  expect((await org(request, ids[0])).status).toBe('publish');

  // WordPress's Organizations table: its Trash link stops on a page that says why
  await page.goto('/wp-admin/edit.php?post_type=ci_org&s=' + encodeURIComponent('E2E Bulk Lark'));
  const href = await page.locator(`#post-${ids[0]} .row-actions .trash a`).getAttribute('href');
  const res = await page.goto(href);
  expect(res.status()).toBe(409);
  await expect(page.locator('body')).toContainText('Not moved to the Trash: “E2E Bulk Lark Member” has 1 Member: move or remove them first.');
  expect((await org(request, ids[0])).status).toBe('publish');
});

/** Holds every POST ci/v1/rel/bulk until the returned release() is called. */
async function hold(page) {
  let release;
  const gate = new Promise((r) => { release = r; });
  await page.route('**/ci/v1/rel/bulk*', async (route) => {
    await gate;
    await route.continue();
  });
  return release;
}

test('a slow Bulk action shows it is busy, and its answer reaches the list with another panel open', async ({ page, request }) => {
  const { ids } = await seed(request, { orgs: [{ name: 'E2E Bulk Robin A' }, { name: 'E2E Bulk Robin B' }, { name: 'E2E Bulk Robin C' }, { name: 'E2E Bulk Robin D' }] });
  const [a, b, , d] = ids;
  await login(page, 'admin');
  await find(page, 'E2E Bulk Robin');

  // Apply: the spinner beside it, Apply aria-disabled but still focused, the bar aria-busy
  let release = await hold(page);
  await page.check(`#cic-rel-pick-orgs-${a}`);
  await page.check(`#cic-rel-pick-orgs-${b}`);
  confirmNext(page, 'Move 2 Organizations to the Trash? You can restore them from the Trash.');
  await apply(page, 'Move to Trash');
  await expect(page.locator('#cic-rel-bulk')).toHaveAttribute('aria-busy', 'true');
  await expect(page.locator('#cic-rel-bulk-apply')).toHaveAttribute('aria-disabled', 'true');
  await expect(page.locator('#cic-rel-bulk-apply + .spinner.is-active')).toBeVisible();
  await expect(page.locator('#cic-rel-bulk-apply')).toBeFocused();
  await expect(page.locator('#cic-rel-bulk-apply + .spinner')).toHaveText('');
  // another row's panel opened while it runs: the answer still draws the notice with Undo, and the focus stays in the panel
  const panel = await openPanel(page, 'E2E Bulk Robin C');
  release();
  await expect(lines(page)).toHaveText(['2 Organizations moved to the Trash.']);
  await expect(page.locator('#cic-rel-notice [data-undo]')).toHaveCount(1);
  await expect(panel).toBeVisible();
  await expect(page.locator('#cic-rel-p-name')).toHaveText('E2E Bulk Robin C');
  await expect(page.locator('#cic-rel-notice')).not.toBeFocused();
  await expect(page.locator('#cic-rel-bulk')).not.toHaveAttribute('aria-busy', /./);
  await expect(page.locator('#cic-rel-bulk-apply')).not.toHaveAttribute('aria-disabled', /./);
  await expect(page.locator('#cic-rel .spinner')).toHaveCount(0);
  expect((await org(request, a)).status).toBe('trash');
  expect((await org(request, b)).status).toBe('trash');
  await panel.locator('[data-p="close"]').first().click();
  await expect(panel).toBeHidden();
  await page.locator('#cic-rel-notice [data-undo]').click();
  await expect(lines(page)).toHaveText(['2 Organizations restored.']);
  await page.unroute('**/ci/v1/rel/bulk*');

  // the panel's Move to Trash: busy at its button; closed, and another panel opened, before the answer: that one stays open
  release = await hold(page);
  await openPanel(page, 'E2E Bulk Robin D');
  confirmNext(page, 'Move “E2E Bulk Robin D” to the Trash? You can restore it from the Trash.');
  const btn = panel.locator('[data-p="trash"]');
  await btn.click();
  await expect(btn).toHaveAttribute('aria-disabled', 'true');
  await expect(btn).toBeFocused();
  await expect(panel.locator('[data-p="trash"] + .spinner.is-active')).toBeVisible();
  await expect(panel.locator('[aria-busy="true"]:has([data-p="trash"])')).toHaveCount(1);
  await panel.locator('[data-p="close"]').first().click();
  await expect(panel).toBeHidden();
  await openPanel(page, 'E2E Bulk Robin C');
  release();
  await expect(lines(page)).toHaveText(['1 Organization moved to the Trash.']);
  await expect(page.locator('#cic-rel-notice [data-undo]')).toHaveCount(1);
  await expect(panel).toBeVisible();
  await expect(page.locator('#cic-rel-p-name')).toHaveText('E2E Bulk Robin C');
  expect((await org(request, d)).status).toBe('trash');
  await page.unroute('**/ci/v1/rel/bulk*');
});

test('the panel asks about an Organization with no name as (No name)', async ({ page, request }) => {
  const { ids } = await seed(request, { orgs: [{ name: 'E2E Bulk Nameless' }] });
  await login(page, 'admin');
  await find(page, 'E2E Bulk Nameless');
  // the panel's record comes back without a name, as a nameless Organization's does
  await page.route(`**/ci/v1/rel/org/${ids[0]}*`, async (route) => {
    if (route.request().method() !== 'GET') return route.continue();
    const res = await route.fetch();
    await route.fulfill({ response: res, json: { ...(await res.json()), name: '' } });
  });
  await row(page, 'E2E Bulk Nameless').locator('.cic-rel__name').click();
  const panel = page.locator('#cic-rel-panel');
  const t = panel.locator('[data-fold="details"] .cic-rel-p__ft');
  await expect(t).toBeVisible();
  if ((await t.getAttribute('aria-expanded')) !== 'true') await t.click();
  confirmNext(page, 'Move “(No name)” to the Trash? You can restore it from the Trash.');
  await panel.locator('[data-p="trash"]').click();
  await expect(panel).toBeHidden();
  await expect(lines(page)).toHaveText(['1 Organization moved to the Trash.']);
  expect((await org(request, ids[0])).status).toBe('trash');
});

test('the Trash isn’t emptied on its own, and the list links to it', async ({ page, request }) => {
  const { ids } = await seed(request, { orgs: [{ name: 'E2E Bulk Old Moth' }] });
  await login(page, 'admin');
  const r = await bulk(page, { kind: 'org', action: 'trash', ids });
  expect(r.status()).toBe(200);
  expect((await r.json()).changed).toEqual([{ id: ids[0], name: 'E2E Bulk Old Moth' }]);
  expect((await request.post(R + 'bulk-trash-age', { data: { id: ids[0] } })).ok()).toBeTruthy();
  await runCron(request, 'wp_scheduled_delete');
  expect((await org(request, ids[0])).status).toBe('trash');

  await page.goto(PAGE);
  const actions = page.locator('.wrap .page-title-action');
  await expect(actions).toHaveText(['Add Organization', /^Trash \(\d+\)$/]);
  await expect(actions.nth(1)).toHaveAttribute('href', /edit\.php\?post_type=ci_org&post_status=trash$/);
  // the page's Help says how Bulk actions and the Trash work
  await page.click('#contextual-help-link');
  await expect(page.locator('#contextual-help-columns .contextual-help-tabs li')).toHaveText(['Organizations', 'Contacts']);
  await expect(page.locator('#contextual-help-wrap .help-tab-content.active')).toContainText('An Organization with Members can’t be moved to the Trash: move or remove its Members first.');
});

test('150 Organizations: Select all picks the rows drawn, Select all {N} matching picks every one', async ({ page, request }) => {
  await seed(request, { count: 150, prefix: 'E2E Bulk Plover' });
  await login(page, 'admin');
  await find(page, 'E2E Bulk Plover');
  const N = parseInt(await page.locator('#cic-rel-count').innerText(), 10);
  expect(N).toBeGreaterThanOrEqual(150);
  await expect(page.locator('#cic-rel-list .cic-rel__pick')).toHaveCount(100);
  const every = page.locator('#cic-rel-bulk-every');
  await expect(every).toBeHidden();
  await page.check('#cic-rel-pick-all');
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('100 selected');
  await expect(every).toHaveText(`Select all ${N} matching`);
  await every.click();
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText(`${N} selected`);
  await expect(every).toBeHidden();
  // Show more keeps the selection; unticking Select all clears it
  await page.locator('#cic-rel-list [data-more]').click();
  await expect(page.locator('#cic-rel-list .cic-rel__pick')).toHaveCount(N);
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText(`${N} selected`);
  await page.uncheck('#cic-rel-pick-all');
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('0 selected');
});

test('while searching, only the Organization rows have checkboxes', async ({ page, request }) => {
  await seed(request, { orgs: [{ name: 'E2E Bulk Zebra Works' }] });
  expect((await request.post(R + 'contact-make', { data: { name: 'E2E Bulk Zebra Person', email: 'e2e.bulk.zebra@example.com' } })).ok()).toBeTruthy();
  await login(page, 'admin');
  await find(page, 'E2E Bulk Zebra');
  await expect(page.locator('#cic-rel-list li[data-kind="contacts"] .cic-rel__name')).toHaveText(['E2E Bulk Zebra Person']);
  await expect(page.locator('#cic-rel-list li[data-kind="contacts"] .cic-rel__pick')).toHaveCount(0);
  await expect(page.locator('#cic-rel-list li[data-kind="contacts"] [data-trash]')).toHaveCount(0);
  await expect(page.locator('#cic-rel-list .cic-rel__pick')).toHaveCount(1);
  await expect(page.locator('#cic-rel-list li[data-kind="orgs"] .cic-rel__pick')).toHaveAttribute('data-pick', 'orgs');
});

test('Bulk actions by keyboard alone', async ({ page, request }) => {
  const { ids } = await seed(request, { orgs: [{ name: 'E2E Bulk Kestrel A' }, { name: 'E2E Bulk Kestrel B' }] });
  await login(page, 'admin');
  await find(page, 'E2E Bulk Kestrel');
  const focused = () => page.evaluate(() => document.activeElement && document.activeElement.id);

  // Apply with nothing picked, then with nothing chosen: the bar says why, and the focus stays on Apply
  await page.focus('#cic-rel-q');
  for (let i = 0; i < 30 && (await focused()) !== 'cic-rel-bulk-apply'; i++) await page.keyboard.press('Tab');
  expect(await focused()).toBe('cic-rel-bulk-apply');
  await page.keyboard.press('Enter');
  await expect(page.locator('#cic-rel-bulk-msg')).toHaveText('Select at least one row first.');
  expect(await focused()).toBe('cic-rel-bulk-apply');

  // Tab on to the first row's checkbox, Space ticks it
  const box = `cic-rel-pick-orgs-${ids[0]}`;
  for (let i = 0; i < 30 && (await focused()) !== box; i++) await page.keyboard.press('Tab');
  expect(await focused()).toBe(box);
  await page.keyboard.press('Space');
  await expect(page.locator('#' + box)).toBeChecked();
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('1 selected');

  // back to Apply without an action
  for (let i = 0; i < 30 && (await focused()) !== 'cic-rel-bulk-apply'; i++) await page.keyboard.press('Shift+Tab');
  await page.keyboard.press('Enter');
  await expect(page.locator('#cic-rel-bulk-msg')).toHaveText('Choose a bulk action first.');
  expect(await focused()).toBe('cic-rel-bulk-apply');

  // the menu, chosen with the arrow keys; Apply with Enter; the focus lands on the notice
  await page.keyboard.press('Shift+Tab');
  expect(await focused()).toBe('cic-rel-bulk-action');
  for (let i = 0; i < 10 && (await page.inputValue('#cic-rel-bulk-action')) !== 'strip-on'; i++) await page.keyboard.press('ArrowDown');
  expect(await page.inputValue('#cic-rel-bulk-action')).toBe('strip-on');
  await page.keyboard.press('Tab');
  expect(await focused()).toBe('cic-rel-bulk-apply');
  await page.keyboard.press('Enter');
  await expect(lines(page)).toHaveText(['1 Organization changed.']);
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  expect((await org(request, ids[0])).strip).toBe(true);
  expect((await org(request, ids[1])).strip).toBe(false);
});

test('the list with rows picked and a notice showing is accessible, and fits 320px', async ({ page, request }) => {
  const { ids } = await seed(request, { orgs: [{ name: 'E2E Bulk Tern A' }, { name: 'E2E Bulk Tern B' }] });
  await login(page, 'admin');
  await find(page, 'E2E Bulk Tern');
  for (const id of ids) await page.check(`#cic-rel-pick-orgs-${id}`);
  await apply(page, 'Put In the Strip');
  await expect(lines(page)).toHaveText(['2 Organizations changed.']);
  for (const id of ids) await page.check(`#cic-rel-pick-orgs-${id}`);
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('2 selected');

  const axe = async () => {
    await page.addScriptTag({ content: AXE });
    return page.evaluate(async () => (await window.axe.run('#cic-rel', { runOnly: ['wcag2a', 'wcag2aa'] })).violations
      .map((x) => x.id + ': ' + x.nodes.map((n) => n.target.join(' ')).join(', ')));
  };
  expect(await axe()).toEqual([]);

  await page.setViewportSize({ width: 320, height: 800 });
  await expect(page.locator('#cic-rel-bulk')).toBeVisible();
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
  await expect(row(page, 'E2E Bulk Tern A').getByRole('button', { name: 'Move to Trash E2E Bulk Tern A', exact: true })).toHaveCSS('opacity', '1');
  expect(await axe()).toEqual([]);
});

test('an Administrator without Manage relationships: no Relationship actions, Move to Trash works, and a forged Relationship change is refused per record', async ({ page, request }) => {
  const { ids } = await seed(request, { orgs: [{ name: 'E2E Bulk Pika A' }, { name: 'E2E Bulk Pika B' }, { name: 'E2E Bulk Pika C' }] });
  await login(page, 'admin');
  await permission(page, false);
  await find(page, 'E2E Bulk Pika');
  await expect(page.locator('#cic-rel-bulk-action option')).toHaveText(['Bulk actions', 'Turn Listed on', 'Turn Listed off', 'Put In the Strip', 'Take out of the Strip', 'Move to Trash']);

  confirmNext(page, 'Move “E2E Bulk Pika A” to the Trash? You can restore it from the Trash.');
  await row(page, 'E2E Bulk Pika A').getByRole('button', { name: 'Move to Trash E2E Bulk Pika A', exact: true }).click();
  await expect(lines(page)).toHaveText(['1 Organization moved to the Trash.']);
  expect((await org(request, ids[0])).status).toBe('trash');

  const r = await bulk(page, { kind: 'org', action: 'rel', value: 'dormant', ids: [ids[1], ids[2]] });
  expect(r.status()).toBe(200);
  expect(await r.json()).toEqual({
    kind: 'org',
    action: 'rel',
    changed: [],
    same: 0,
    skipped: [{ id: ids[1], name: 'E2E Bulk Pika B', reason: 'you can’t change it' }, { id: ids[2], name: 'E2E Bulk Pika C', reason: 'you can’t change it' }],
  });
  expect((await org(request, ids[1])).rel).toBe('engaged');
  await permission(page, true);
});

test('the routes need a signed-in Administrator and the REST nonce', async ({ page, request }) => {
  const { ids } = await seed(request, { orgs: [{ name: 'E2E Bulk Vole' }] });
  // signed out
  for (const route of ['rel/bulk', 'rel/untrash']) {
    const r = await request.post('/wp-json/ci/v1/' + route, { data: { kind: 'org', action: 'trash', ids } });
    expect(r.status(), route).toBe(401);
  }
  // signed in, without the nonce: WordPress treats the cookie as no one
  await login(page, 'admin');
  for (const route of ['rel/bulk', 'rel/untrash']) {
    const r = await page.request.post('/wp-json/ci/v1/' + route, { data: { kind: 'org', action: 'trash', ids } });
    expect([401, 403], route).toContain(r.status());
  }
  expect((await org(request, ids[0])).status).toBe('publish');
  // with it: the route answers
  const ok = await bulk(page, { kind: 'org', action: 'strip-on', ids });
  expect(ok.status()).toBe(200);
  expect((await ok.json()).changed).toEqual([{ id: ids[0], name: 'E2E Bulk Vole' }]);
});
