// Bulk actions on the Contacts list (Partners › Contacts): the row checkboxes, the Bulk actions bar with its second select
// (Add tag and Remove tag take a Tag, Set Organization an Organization), a row's and the panel's Move to Trash, and the
// notice with Undo, through POST ci/v1/rel/bulk and ci/v1/rel/untrash with kind contact. A change follows the same rules
// as changing one Contact: a Contact connected to an account keeps the Organization its account gives it.
// Serial. Its Contacts, Organizations and accounts come from spec 42's helpers (contact-make, contact-org, contact-account;
// an account is given an Organization with spec 41's rel-link, and its Contact follows); contact-reset deletes them all
// (the Trash too), takes Manage relationships away and runs before and after, with contact-bulk-tags, which deletes the
// e2e-cbulk- Tags a Contact no longer holds.
const { test, expect } = require('@playwright/test');
const { login, runCron } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';
const CONTACTS = '/wp-admin/admin.php?page=cic-orgs&tab=contacts';
const ORGS = '/wp-admin/admin.php?page=cic-orgs';
const AXE = require('fs').readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

async function reset(request) {
  await request.post(R + 'contact-reset');
  await request.post(R + 'contact-bulk-tags');
}
test.beforeAll(async ({ request }) => {
  await reset(request);
});
test.afterAll(async ({ request }) => {
  await reset(request);
});

/** Selects or clears Manage relationships for the signed-in admin on Settings › Administration (as spec 57 does). */
async function permission(page, on) {
  await page.goto(PERMS);
  const box = page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]');
  if (on) await box.check();
  else await box.uncheck();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
}

/** A Contact through spec 42's contact-make: its id. */
async function make(request, data) {
  const r = await request.post(R + 'contact-make', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return (await r.json()).id;
}

/** A published Organization through spec 42's contact-org (contact-reset deletes it): its id. */
async function makeOrg(request, title) {
  const r = await request.post(R + 'contact-org', { data: { title } });
  expect(r.ok(), await r.text()).toBeTruthy();
  return (await r.json()).id;
}

/** What a Contact holds now (cic_contact_get()). */
async function contact(request, id) {
  return (await request.get(R + 'contact?id=' + id)).json();
}

/** A Contact's post status. */
async function status(request, id) {
  return (await (await request.get(R + 'contact-bulk-status?id=' + id)).json()).status;
}

/** Opens Partners › Contacts and searches; waits for the search's count line. */
async function find(page, q) {
  await page.goto(CONTACTS);
  await expect(page.locator('#cic-rel-count')).toHaveText(/^\d+ of \d+ Contacts$/);
  await page.fill('#cic-rel-q', q);
  await expect(page.locator('#cic-rel-count')).toContainText(`for “${q}”`);
}

/** A Contact's row in the list, by its exact name. */
function row(page, name) {
  return page.locator('#cic-rel-list li.cic-rel__row[data-kind="contacts"]', { has: page.locator(`.cic-rel__name:text-is("${name}")`) });
}

/** The notice's lines (not its Undo button). */
function lines(page) {
  return page.locator('#cic-rel-notice > p:not(:has([data-undo]))');
}

/** Selects a Contact's checkbox. */
async function pick(page, id) {
  await page.check(`#cic-rel-pick-contacts-${id}`);
}

/** Chooses a Bulk action by its words, and its Tag or Organization by its words when given. */
async function choose(page, label, value) {
  await page.selectOption('#cic-rel-bulk-action', { label });
  if (value === undefined) return;
  await expect(page.locator('.cic-rel__bulk-val')).toBeVisible();
  await page.selectOption('#cic-rel-bulk-value', { label: value });
}

/** Chooses a Bulk action (and its Tag or Organization) and presses Apply. */
async function apply(page, label, value) {
  await choose(page, label, value);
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

/** Opens a Contact's panel from its name, and its Details fold (where Past organizations and Move to Trash are). */
async function openPanel(page, name) {
  await row(page, name).locator('.cic-rel__name').click();
  const panel = page.locator('#cic-rel-panel');
  await expect(page.locator('#cic-rel-p-name')).toHaveText(name);
  const t = panel.locator('[data-fold="details"] .cic-rel-p__ft');
  if ((await t.getAttribute('aria-expanded')) !== 'true') await t.click();
  await expect(t).toHaveAttribute('aria-expanded', 'true');
  return panel;
}

/** Closes the side panel. */
async function closePanel(page) {
  const panel = page.locator('#cic-rel-panel');
  await panel.locator('[data-p="close"]').first().click();
  await expect(panel).toBeHidden();
}

/** The Contacts tab's Trash count in the header (0 when the header has no Trash link). */
async function trashCount(page) {
  await page.goto(CONTACTS);
  const t = page.locator('.wrap .page-title-action', { hasText: /^Trash \(\d+\)$/ });
  if (!(await t.count())) return 0;
  await expect(t).toHaveAttribute('href', /edit\.php\?post_type=ci_contact&post_status=trash$/);
  return parseInt((await t.innerText()).replace(/\D/g, ''), 10);
}

/** POST ci/v1/rel/bulk as the signed-in page, with the REST nonce the open page was given (cicRel.nonce). */
async function bulk(page, body) {
  const nonce = await page.evaluate(() => window.cicRel.nonce);
  return page.request.post('/wp-json/ci/v1/rel/bulk', { data: body, headers: { 'X-WP-Nonce': nonce } });
}

test('Add tag and Remove tag change each Contact as the panel would; a Contact that already has the tag is unchanged', async ({ page, request }) => {
  await make(request, { name: 'E2E Contact Bulk Holder', tags: ['e2e-cbulk-a'] }); // the Tag exists, so it is offered
  const ids = [];
  for (const n of ['A', 'B', 'C']) ids.push(await make(request, { name: 'E2E Contact Bulk Tag ' + n, email: `e2e.cbulk.tag.${n.toLowerCase()}@example.com` }));
  await login(page, 'admin');
  await permission(page, true);
  await find(page, 'E2E Contact Bulk Tag');
  await expect(page.locator('#cic-rel-list .cic-rel__pick')).toHaveCount(3);
  await expect(page.locator('#cic-rel-bulk-action option')).toHaveText(['Bulk actions', 'Add tag', 'Remove tag', 'Set Organization', 'Move to Trash']);
  await expect(page.locator('.cic-rel__bulk-val')).toBeHidden();

  // Add tag: the second select is labelled Tag, starts with no Tag chosen, and the Tag is chosen from it
  await page.check('#cic-rel-pick-all');
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('3 selected');
  await choose(page, 'Add tag');
  await expect(page.locator('#cic-rel-bulk-value')).toHaveValue('');
  await choose(page, 'Add tag', 'e2e-cbulk-a');
  await expect(page.locator('label[for="cic-rel-bulk-value"]')).toHaveText('Tag');
  await page.click('#cic-rel-bulk-apply');
  await expect(lines(page)).toHaveText(['3 Contacts changed.']);
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  await expect(page.locator('#cic-rel-notice [data-undo]')).toHaveCount(0);
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('0 selected');
  for (const n of ['A', 'B', 'C']) await expect(row(page, 'E2E Contact Bulk Tag ' + n).locator('.cic-rel__tag')).toHaveText(['e2e-cbulk-a']);
  for (const id of ids) expect((await contact(request, id)).tags).toEqual(['e2e-cbulk-a']);

  // Remove tag from one
  await pick(page, ids[1]);
  await apply(page, 'Remove tag', 'e2e-cbulk-a');
  await expect(lines(page)).toHaveText(['1 Contact changed.']);
  await expect(row(page, 'E2E Contact Bulk Tag B').locator('.cic-rel__tag')).toHaveCount(0);
  expect((await contact(request, ids[1])).tags).toEqual([]);
  expect((await contact(request, ids[0])).tags).toEqual(['e2e-cbulk-a']);

  // Add tag again to one that has it
  await pick(page, ids[0]);
  await apply(page, 'Add tag', 'e2e-cbulk-a');
  await expect(lines(page)).toHaveText(['Nothing changed.']);
  expect((await contact(request, ids[0])).tags).toEqual(['e2e-cbulk-a']);
});

test('Set Organization moves each Contact and keeps the one it had under Past organizations; a Contact connected to an account keeps its account’s', async ({ page, request }) => {
  await reset(request);
  const alpha = await makeOrg(request, 'E2E Contact Bulk Org Alpha');
  const beta = await makeOrg(request, 'E2E Contact Bulk Org Beta');
  const gamma = await makeOrg(request, 'E2E Contact Bulk Org Gamma');
  const one = await make(request, { name: 'E2E Contact Bulk Move One', email: 'e2e.cbulk.move1@example.com', org: String(alpha) });
  const two = await make(request, { name: 'E2E Contact Bulk Move Two', email: 'e2e.cbulk.move2@example.com', org: String(alpha) });
  // a Contact connected to an account by its email; the account's Organization (Alpha) becomes the Contact's
  const linked = await make(request, { name: 'E2E Contact Bulk Move Linked', email: 'e2e.cbulk.linked@example.com' });
  const acct = await request.post(R + 'contact-account', { data: { email: 'e2e.cbulk.linked@example.com', name: 'E2E Contact Bulk Move Linked', kind: 'employer' } });
  expect(acct.ok(), await acct.text()).toBeTruthy();
  const { id: uid, login: user } = await acct.json();
  expect((await request.post(R + 'rel-link', { data: { id: alpha, user } })).ok()).toBeTruthy();
  expect(await contact(request, linked)).toMatchObject({ user: uid, org: alpha });

  await login(page, 'admin');
  await permission(page, true);
  await find(page, 'E2E Contact Bulk Move');
  await pick(page, one);
  await pick(page, two);
  await choose(page, 'Set Organization', 'E2E Contact Bulk Org Beta');
  await expect(page.locator('label[for="cic-rel-bulk-value"]')).toHaveText('Organization');
  await expect(page.locator('#cic-rel-bulk-value option').first()).toHaveText('No Organization');
  await page.click('#cic-rel-bulk-apply');
  await expect(lines(page)).toHaveText(['2 Contacts changed.']);
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  for (const n of ['One', 'Two']) await expect(row(page, 'E2E Contact Bulk Move ' + n).locator('.cic-rel__sub')).toHaveText('E2E Contact Bulk Org Beta');
  for (const id of [one, two]) expect(await contact(request, id)).toMatchObject({ org: beta, past_orgs: [alpha] });
  const panel = await openPanel(page, 'E2E Contact Bulk Move One');
  await expect(panel.locator('.cic-rel-p__past li')).toHaveText(['E2E Contact Bulk Org Alpha']);
  await closePanel(page);

  // with the connected Contact in the selection: it is named with the reason, and keeps its account's Organization
  for (const id of [one, two, linked]) await pick(page, id);
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('3 selected');
  await apply(page, 'Set Organization', 'E2E Contact Bulk Org Gamma');
  await expect(lines(page)).toHaveText(['2 Contacts changed.', '1 not changed: E2E Contact Bulk Move Linked (its Organization comes from its account).']);
  for (const id of [one, two]) expect(await contact(request, id)).toMatchObject({ org: gamma, past_orgs: [beta, alpha] }) // the most recent first;
  expect(await contact(request, linked)).toMatchObject({ user: uid, org: alpha, past_orgs: [] });
  await expect(row(page, 'E2E Contact Bulk Move Linked').locator('.cic-rel__sub')).toHaveText('E2E Contact Bulk Org Alpha');

  // No Organization clears it
  await pick(page, one);
  await pick(page, two);
  await apply(page, 'Set Organization', 'No Organization');
  await expect(lines(page)).toHaveText(['2 Contacts changed.']);
  for (const id of [one, two]) expect((await contact(request, id)).org).toBe(0);
  await expect(row(page, 'E2E Contact Bulk Move One').locator('.cic-rel__sub')).toHaveCount(0);
});

test('Apply with Set Organization or Add tag and nothing chosen in the second select asks for one and changes nothing', async ({ page, request }) => {
  await reset(request);
  const org = await makeOrg(request, 'E2E Contact Bulk Org Unchosen');
  await make(request, { name: 'E2E Contact Bulk Unchosen Holder', tags: ['e2e-cbulk-unchosen'] }); // the Tag exists, so it is offered
  const one = await make(request, { name: 'E2E Contact Bulk Unchosen One', org: String(org) });
  const two = await make(request, { name: 'E2E Contact Bulk Unchosen Two' });
  await login(page, 'admin');
  await permission(page, true);
  await find(page, 'E2E Contact Bulk Unchosen');
  await pick(page, one);
  await pick(page, two);
  const sent = [];
  page.on('request', (r) => { if (r.url().includes('/ci/v1/rel/bulk')) sent.push(r.url()); });

  // Set Organization: the Organization select shows nothing chosen (No Organization is an option, not the default)
  await choose(page, 'Set Organization');
  await expect(page.locator('.cic-rel__bulk-val')).toBeVisible();
  await expect(page.locator('#cic-rel-bulk-value')).toHaveValue('');
  await expect(page.locator('#cic-rel-bulk-value')).toHaveJSProperty('selectedIndex', -1);
  await expect(page.locator('#cic-rel-bulk-value option').first()).toHaveText('No Organization');
  await page.click('#cic-rel-bulk-apply');
  await expect(page.locator('#cic-rel-bulk-msg')).toHaveText('Choose an Organization first.');
  await expect(page.locator('#cic-rel-bulk-apply')).toBeFocused();
  await expect(page.locator('#cic-rel-notice')).toBeHidden();
  // choosing an Organization clears the message
  await page.selectOption('#cic-rel-bulk-value', { label: 'No Organization' });
  await expect(page.locator('#cic-rel-bulk-msg')).toHaveText('');

  // Add tag: the Tag select shows nothing chosen either
  await choose(page, 'Add tag');
  await expect(page.locator('#cic-rel-bulk-value')).toHaveValue('');
  await page.click('#cic-rel-bulk-apply');
  await expect(page.locator('#cic-rel-bulk-msg')).toHaveText('Choose a Tag first.');
  await expect(page.locator('#cic-rel-bulk-apply')).toBeFocused();

  expect(sent).toEqual([]);
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('2 selected');
  expect(await contact(request, one)).toMatchObject({ org, tags: [] });
  expect(await contact(request, two)).toMatchObject({ org: 0, tags: [] });
});

test('the Organization chosen stays chosen when the last tagged Contact leaves and the bar is drawn again', async ({ page, request }) => {
  await reset(request);
  const org = await makeOrg(request, 'E2E Contact Bulk Org Kept');
  const tagged = await make(request, { name: 'E2E Contact Bulk Keep Tagged', tags: ['e2e-cbulk-only'] });
  const one = await make(request, { name: 'E2E Contact Bulk Keep One' });
  const two = await make(request, { name: 'E2E Contact Bulk Keep Two' });
  await login(page, 'admin');
  await permission(page, true);
  // the bug needs the index to lose its last Tag, but other specs' Contacts on a shared site may hold Tags: the index the
  // page loads keeps only this spec's e2e-cbulk- Tags, so trashing the one tagged Contact always leaves it with none
  await page.route('**/ci/v1/rel/index*', async (route) => {
    if (route.request().method() !== 'GET') return route.continue();
    const res = await route.fetch();
    const d = await res.json();
    await route.fulfill({ response: res, json: { ...d, tags: (d.tags || []).filter((t) => String(t).startsWith('e2e-cbulk-')) } });
  });
  await find(page, 'E2E Contact Bulk Keep');
  expect(await page.evaluate(() => window.cicRel.data.tags), 'the index offers only this spec’s one Tag').toEqual(['e2e-cbulk-only']);
  await pick(page, one);
  await pick(page, two);
  await choose(page, 'Set Organization', 'E2E Contact Bulk Org Kept');

  confirmNext(page, 'Move “E2E Contact Bulk Keep Tagged” to the Trash? You can restore it from the Trash.');
  await row(page, 'E2E Contact Bulk Keep Tagged').getByRole('button', { name: 'Move to Trash E2E Contact Bulk Keep Tagged', exact: true }).click();
  await expect(lines(page)).toHaveText(['1 Contact moved to the Trash.']);
  await expect(row(page, 'E2E Contact Bulk Keep Tagged')).toHaveCount(0);
  // no Tags now: the menu has no Add tag or Remove tag, and Set Organization and its Organization are still chosen
  await expect(page.locator('#cic-rel-bulk-action option')).toHaveText(['Bulk actions', 'Set Organization', 'Move to Trash']);
  expect(await page.evaluate(() => window.cicRel.data.tags)).toEqual([]);
  await expect(page.locator('#cic-rel-bulk-action')).toHaveValue('set-org');
  await expect(page.locator('#cic-rel-bulk-value')).toHaveValue(String(org));
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('2 selected');

  await page.click('#cic-rel-bulk-apply');
  await expect(lines(page)).toHaveText(['2 Contacts changed.']);
  for (const id of [one, two]) expect((await contact(request, id)).org).toBe(org);
  expect(await status(request, tagged)).toBe('trash');
});

test('while searching on the Contacts tab, only the Contact rows have checkboxes and row actions', async ({ page, request }) => {
  await makeOrg(request, 'E2E Contact Bulk Search Works');
  await make(request, { name: 'E2E Contact Bulk Search Person', email: 'e2e.cbulk.search@example.com' });
  await login(page, 'admin');
  await permission(page, true);
  await find(page, 'E2E Contact Bulk Search');
  await expect(page.locator('#cic-rel-list li[data-kind="orgs"] .cic-rel__name')).toHaveText(['E2E Contact Bulk Search Works']);
  await expect(page.locator('#cic-rel-list li[data-kind="orgs"] .cic-rel__pick')).toHaveCount(0);
  await expect(page.locator('#cic-rel-list li[data-kind="orgs"] [data-trash]')).toHaveCount(0);
  await expect(page.locator('#cic-rel-list li[data-kind="contacts"] .cic-rel__name')).toHaveText(['E2E Contact Bulk Search Person']);
  await expect(page.locator('#cic-rel-list .cic-rel__pick')).toHaveCount(1);
  await expect(page.locator('#cic-rel-list li[data-kind="contacts"] .cic-rel__pick')).toHaveAttribute('data-pick', 'contacts');
  await expect(page.locator('#cic-rel-list li[data-kind="contacts"] [data-trash]')).toHaveAttribute('data-trash', 'contacts');
  await expect(page.locator('#cic-rel-bulk')).toBeVisible();
});

test('Move to Trash from a row, from the panel and in bulk, with Undo; the header counts the Trash, which isn’t emptied on its own', async ({ page, request }) => {
  await reset(request);
  const rowId = await make(request, { name: 'E2E Contact Bulk Trash Row' });
  const panelId = await make(request, { name: 'E2E Contact Bulk Trash Panel' });
  const one = await make(request, { name: 'E2E Contact Bulk Trash One' });
  const two = await make(request, { name: 'E2E Contact Bulk Trash Two' });
  await login(page, 'admin');
  await permission(page, true);
  const before = await trashCount(page);
  await find(page, 'E2E Contact Bulk Trash');

  // a row's: Open and Move to Trash carry its name for screen readers; the notice with Undo takes the focus
  await expect(row(page, 'E2E Contact Bulk Trash Row').locator('.cic-rel__acts > button')).toHaveText(['Open E2E Contact Bulk Trash Row', 'Move to Trash E2E Contact Bulk Trash Row']);
  confirmNext(page, 'Move “E2E Contact Bulk Trash Row” to the Trash? You can restore it from the Trash.');
  await row(page, 'E2E Contact Bulk Trash Row').getByRole('button', { name: 'Move to Trash E2E Contact Bulk Trash Row', exact: true }).click();
  await expect(lines(page)).toHaveText(['1 Contact moved to the Trash.']);
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  await expect(row(page, 'E2E Contact Bulk Trash Row')).toHaveCount(0);
  expect(await status(request, rowId)).toBe('trash');
  await page.locator('#cic-rel-notice [data-undo]').click();
  await expect(lines(page)).toHaveText(['1 Contact restored.']);
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  await expect(row(page, 'E2E Contact Bulk Trash Row')).toHaveCount(1);
  expect(await status(request, rowId)).toBe('publish');

  // the panel's: it closes, and the list's notice shows with Undo
  const panel = await openPanel(page, 'E2E Contact Bulk Trash Panel');
  confirmNext(page, 'Move “E2E Contact Bulk Trash Panel” to the Trash? You can restore it from the Trash.');
  await panel.locator('[data-p="trash"]').click();
  await expect(panel).toBeHidden();
  await expect(lines(page)).toHaveText(['1 Contact moved to the Trash.']);
  await expect(page.locator('#cic-rel-notice [data-undo]')).toBeVisible();
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  expect(await status(request, panelId)).toBe('trash');

  // in bulk: both move; the header counts them; Undo brings them back Published
  await pick(page, one);
  await pick(page, two);
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('2 selected');
  confirmNext(page, 'Move 2 Contacts to the Trash? You can restore them from the Trash.');
  await apply(page, 'Move to Trash');
  await expect(lines(page)).toHaveText(['2 Contacts moved to the Trash.']);
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('0 selected');
  for (const id of [one, two]) expect(await status(request, id)).toBe('trash');
  const other = await page.context().newPage(); // this page keeps its Undo
  expect(await trashCount(other)).toBe(before + 3);
  await page.locator('#cic-rel-notice [data-undo]').click();
  await expect(lines(page)).toHaveText(['2 Contacts restored.']);
  for (const id of [one, two]) expect(await status(request, id)).toBe('publish');
  await expect(row(page, 'E2E Contact Bulk Trash One')).toHaveCount(1);
  await expect(row(page, 'E2E Contact Bulk Trash Two')).toHaveCount(1);
  expect(await trashCount(other)).toBe(before + 1);
  await other.close();

  // WordPress's daily emptying of the Trash leaves a Contact trashed 40 days ago
  expect((await request.post(R + 'bulk-trash-age', { data: { id: panelId } })).ok()).toBeTruthy();
  await runCron(request, 'wp_scheduled_delete');
  expect(await status(request, panelId)).toBe('trash');
});

test('Add tag with a Tag whose name has an & uses that Tag, making no new one', async ({ page, request }) => {
  await reset(request);
  await make(request, { name: 'E2E Contact Bulk Amp Holder', tags: ['e2e-cbulk-A & B'] });
  const id = await make(request, { name: 'E2E Contact Bulk Amp Target' });
  const tags = async () => (await (await request.get(R + 'contact-bulk-tags')).json()).tags;
  const was = await tags();
  expect(was).toHaveLength(1);
  await login(page, 'admin');
  await permission(page, true);
  await find(page, 'E2E Contact Bulk Amp');
  await pick(page, id);
  await apply(page, 'Add tag', 'e2e-cbulk-A & B');
  await expect(lines(page)).toHaveText(['1 Contact changed.']);
  await expect(row(page, 'E2E Contact Bulk Amp Target').locator('.cic-rel__tag')).toHaveText(['e2e-cbulk-A & B']);
  expect(await tags()).toEqual(was);
  expect((await contact(request, id)).tags).toEqual([was[0].name]);
});

test('Bulk actions by keyboard alone: select a Contact, choose Set Organization and its Organization, Apply', async ({ page, request }) => {
  await reset(request);
  const org = await makeOrg(request, 'E2E Contact Bulk Org Keys');
  const a = await make(request, { name: 'E2E Contact Bulk Key A' });
  const b = await make(request, { name: 'E2E Contact Bulk Key B' });
  await login(page, 'admin');
  await permission(page, true);
  await find(page, 'E2E Contact Bulk Key');
  const focused = () => page.evaluate(() => document.activeElement && document.activeElement.id);

  // Tab to the first Contact's checkbox; Space selects it
  const box = `cic-rel-pick-contacts-${a}`;
  await page.focus('#cic-rel-q');
  for (let i = 0; i < 40 && (await focused()) !== box; i++) await page.keyboard.press('Tab');
  expect(await focused()).toBe(box);
  await page.keyboard.press('Space');
  await expect(page.locator('#' + box)).toBeChecked();
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('1 selected');

  // back to Bulk actions; Set Organization with the arrow keys; Tab to the Organization select, choose with the arrow keys
  for (let i = 0; i < 40 && (await focused()) !== 'cic-rel-bulk-action'; i++) await page.keyboard.press('Shift+Tab');
  expect(await focused()).toBe('cic-rel-bulk-action');
  for (let i = 0; i < 10 && (await page.inputValue('#cic-rel-bulk-action')) !== 'set-org'; i++) await page.keyboard.press('ArrowDown');
  expect(await page.inputValue('#cic-rel-bulk-action')).toBe('set-org');
  await page.keyboard.press('Tab');
  expect(await focused()).toBe('cic-rel-bulk-value');
  const n = await page.locator('#cic-rel-bulk-value option').count();
  for (let i = 0; i < n && (await page.inputValue('#cic-rel-bulk-value')) !== String(org); i++) await page.keyboard.press('ArrowDown');
  expect(await page.inputValue('#cic-rel-bulk-value')).toBe(String(org));

  // Apply with Enter: the focus lands on the notice
  await page.keyboard.press('Tab');
  expect(await focused()).toBe('cic-rel-bulk-apply');
  await page.keyboard.press('Enter');
  await expect(lines(page)).toHaveText(['1 Contact changed.']);
  await expect(page.locator('#cic-rel-notice')).toBeFocused();
  expect((await contact(request, a)).org).toBe(org);
  expect((await contact(request, b)).org).toBe(0);
});

test('the list with Contacts picked, Set Organization chosen and a notice showing is accessible, and fits 320px, even with a long Organization name chosen', async ({ page, request }) => {
  await reset(request);
  await makeOrg(request, 'E2E Contact Bulk Org Axe');
  // a select is as wide as its longest option: a 170-character Organization name must not push the bar past 320px
  const LONG = ('E2E Contact Bulk Org Axe Long ' + 'Industrial Design Partners '.repeat(6)).slice(0, 170);
  expect(LONG).toHaveLength(170);
  await makeOrg(request, LONG);
  const ids = [await make(request, { name: 'E2E Contact Bulk Axe A', tags: ['e2e-cbulk-axe'] }), await make(request, { name: 'E2E Contact Bulk Axe B' })];
  await login(page, 'admin');
  await permission(page, true);
  await find(page, 'E2E Contact Bulk Axe');
  for (const id of ids) await pick(page, id);
  await apply(page, 'Set Organization', 'E2E Contact Bulk Org Axe');
  await expect(lines(page)).toHaveText(['2 Contacts changed.']);
  for (const id of ids) await pick(page, id);
  await choose(page, 'Set Organization', 'No Organization');
  await expect(page.locator('#cic-rel-bulk-n')).toHaveText('2 selected');
  await expect(page.locator('#cic-rel-notice')).toBeVisible();
  await expect(lines(page)).toHaveText(['2 Contacts changed.']);

  const axe = async () => {
    await page.addScriptTag({ content: AXE });
    return page.evaluate(async () => (await window.axe.run('#cic-rel', { runOnly: ['wcag2a', 'wcag2aa'] })).violations
      .map((x) => x.id + ': ' + x.nodes.map((n) => n.target.join(' ')).join(', ')));
  };
  expect(await axe()).toEqual([]);

  await page.setViewportSize({ width: 320, height: 800 });
  await expect(page.locator('#cic-rel-bulk-value')).toBeVisible();
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
  await expect(row(page, 'E2E Contact Bulk Axe A').getByRole('button', { name: 'Move to Trash E2E Contact Bulk Axe A', exact: true })).toHaveCSS('opacity', '1');
  expect(await axe()).toEqual([]);

  // the long Organization chosen: both selects stay inside the bar, nothing scrolls sideways, and Apply is on screen
  await page.selectOption('#cic-rel-bulk-value', { label: LONG });
  await expect(page.locator('#cic-rel-bulk-value')).toHaveValue(/^\d+$/);
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
  for (const s of ['#cic-rel-bulk-action', '#cic-rel-bulk-value']) {
    const box = await page.locator(s).boundingBox();
    expect(box.x + box.width, s).toBeLessThanOrEqual(320);
  }
  await page.locator('#cic-rel-bulk-apply').scrollIntoViewIfNeeded();
  await expect(page.locator('#cic-rel-bulk-apply')).toBeInViewport({ ratio: 1 });

  // the Organizations list with that Organization in it fits 320px too
  await page.goto(ORGS);
  await expect(page.locator('#cic-rel-count')).toHaveText(/^\d+ of \d+ Organizations/);
  await page.fill('#cic-rel-q', 'E2E Contact Bulk Org Axe Long');
  await expect(page.locator('#cic-rel-count')).toContainText('for “E2E Contact Bulk Org Axe Long”');
  await page.check('#cic-rel-pick-all');
  await page.selectOption('#cic-rel-bulk-action', { label: 'Take out of the Strip' });
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
  await page.locator('#cic-rel-bulk-apply').scrollIntoViewIfNeeded();
  await expect(page.locator('#cic-rel-bulk-apply')).toBeInViewport({ ratio: 1 });
});

test('an Administrator without Manage relationships: a forged Contact Bulk action skips every Contact', async ({ page, request }) => {
  await reset(request);
  const org = await makeOrg(request, 'E2E Contact Bulk Org Forged');
  const ids = [await make(request, { name: 'E2E Contact Bulk Forged A', tags: ['e2e-cbulk-forged'] }), await make(request, { name: 'E2E Contact Bulk Forged B' })];
  await login(page, 'admin');
  await permission(page, false);
  await page.goto(ORGS); // the Contacts tab isn't theirs; the Organizations page is
  await expect(page.locator('#cic-rel-count')).toContainText(/\d/);
  const skipped = [{ id: ids[0], name: 'E2E Contact Bulk Forged A', reason: 'you can’t change it' }, { id: ids[1], name: 'E2E Contact Bulk Forged B', reason: 'you can’t change it' }];
  for (const [action, value] of [['tag-add', 'e2e-cbulk-forged'], ['tag-remove', 'e2e-cbulk-forged'], ['tag-add', 'e2e-cbulk-no-such-tag'], ['set-org', String(org)], ['trash', undefined]]) {
    const r = await bulk(page, { kind: 'contact', action, ids, ...(value === undefined ? {} : { value }) });
    expect(r.status(), action + ' ' + value).toBe(200);
    expect(await r.json(), action + ' ' + value).toEqual({ kind: 'contact', action, changed: [], same: 0, skipped });
  }
  const a = await contact(request, ids[0]);
  expect(a).toMatchObject({ org: 0, tags: ['e2e-cbulk-forged'] });
  expect((await contact(request, ids[1])).tags).toEqual([]);
  for (const id of ids) expect(await status(request, id)).toBe('publish');
});

test('Partners has a Contacts help tab that explains Bulk actions and the Trash', async ({ page }) => {
  await login(page, 'admin');
  await permission(page, true);
  await page.goto(CONTACTS);
  await page.click('#contextual-help-link');
  await expect(page.locator('#contextual-help-columns .contextual-help-tabs li')).toHaveText(['Organizations', 'Contacts']);
  await page.locator('#contextual-help-columns .contextual-help-tabs li', { hasText: 'Contacts' }).locator('a').click();
  const tab = page.locator('#contextual-help-wrap .help-tab-content.active');
  await expect(tab).toContainText('add or remove a tag, set their Organization, or move them to the Trash.');
  await expect(tab).toContainText('a Contact connected to an account keeps the Organization its account gives it');
  await expect(tab).toContainText('The Trash isn’t emptied on its own.');
});
