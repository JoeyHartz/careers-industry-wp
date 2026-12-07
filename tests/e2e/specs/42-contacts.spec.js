// Contacts: staff's record of a person, never public. A Contact is on no public page, feed, sitemap, search or REST
// answer, and only an Administrator given Manage relationships (with the module on) can list or open one. Serial; the
// helper route contact-reset deletes the Contacts this spec makes, takes Manage relationships from the admin and turns
// the module back on.
const { test, expect } = require('@playwright/test');
const { login, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const LIST = '/wp-admin/edit.php?post_type=ci_contact';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=perms';
const SETTINGS = '/wp-admin/admin.php?page=cic-settings&tab=relationships';
const NAME = 'E2E Contact Zebedee';
const TAG = 'e2e-advisory';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'contact-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'contact-reset');
});

/** Tick Manage relationships for the signed-in admin on Settings › Permissions (as spec 41 does). */
async function givePermission(page) {
  await page.goto(PERMS);
  await page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]').check();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
}

/** The signed-in person can't see Contacts: no menu item, and the list and the Contact's edit screen refuse them. */
async function refused(page, id) {
  await page.goto('/wp-admin/');
  await expect(page.locator('#adminmenu a[href="edit.php?post_type=ci_contact"]')).toHaveCount(0);
  for (const url of [LIST, `/wp-admin/post.php?post=${id}&action=edit`]) {
    await page.goto(url);
    await expect(page.locator('body')).toContainText('Sorry, you are not allowed');
    await expect(page.locator('body')).not.toContainText('Zebedee');
  }
}

test('a Contact is on no public page and only staff with Manage relationships see it', async ({ page, request }) => {
  const made = await request.post(R + 'contact-make', { data: { name: NAME, email: 'zebedee@example.com', tags: [TAG] } });
  expect(made.ok()).toBeTruthy();
  const { id } = await made.json();
  const c = await (await request.get(R + 'contact?id=' + id)).json();
  expect(c.name).toBe(NAME);
  expect(c.email).toBe('zebedee@example.com');
  expect(c.tags).toEqual([TAG]);

  // signed out: no page, feed, sitemap, search or REST answer has it
  for (const url of ['/?s=Zebedee', '/?post_type=ci_contact', '/?ci_contact_tag=' + TAG, '/feed/?post_type=ci_contact', '/wp-sitemap.xml']) {
    const r = await request.get(url);
    expect(await r.text(), url).not.toContain(NAME); // the search page repeats the word searched for, so the whole name
  }
  expect(await (await request.get('/wp-sitemap.xml')).text()).not.toContain('ci_contact');
  for (const url of ['/wp-sitemap-posts-ci_contact-1.xml', '/wp-sitemap-taxonomies-ci_contact_tag-1.xml']) {
    const r = await request.get(url);
    expect(await r.text(), url).not.toContain('Zebedee');
    expect(r.status(), url).toBe(404);
  }
  expect((await request.get('/wp-json/wp/v2/ci_contact')).status()).toBe(404);
  const search = await request.get('/wp-json/wp/v2/search?search=Zebedee');
  expect(await search.json()).toEqual([]);

  // a student: not on the Alumni page
  await login(page, 'student');
  await page.goto('/alumni/');
  await expect(page.locator('body')).not.toContainText('Zebedee');

  // an Administrator without Manage relationships: the directory answers them (cic_dir_viewer lets an Administrator
  // in) but holds no Contact, and the Contacts screens refuse them
  await login(page, 'admin');
  const dir = await page.request.get('/wp-json/ci/v1/directory', { headers: { 'X-WP-Nonce': await restNonce(page) } });
  expect(dir.status()).toBe(200);
  expect(await dir.text()).not.toContain('Zebedee');
  await refused(page, id);

  // given it: the menu has Contacts, and the list shows the Contact with its Tag
  await givePermission(page);
  await page.goto('/wp-admin/');
  await expect(page.locator('#adminmenu a[href="edit.php?post_type=ci_contact"]')).toHaveText('Contacts');
  await page.goto(LIST);
  const row = page.locator(`#post-${id}`);
  await expect(row).toContainText(NAME);
  await expect(row).toContainText(TAG);

  // with the module off it is refused again
  await page.goto(SETTINGS);
  await page.getByLabel('Turn on relationships').uncheck();
  await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Save' }).click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
  await refused(page, id);

  // an Editor is refused (the module back on)
  await request.post(R + 'contact-reset');
  const again = await (await request.post(R + 'contact-make', { data: { name: NAME, tags: [TAG] } })).json();
  await login(page, 'editor');
  await refused(page, again.id);
});

const ADD = '/wp-admin/post-new.php?post_type=ci_contact';
const f = (page, k) => page.locator('[name="cic_contact_f[' + k + ']"]');

/** Publish or update the Contact on its edit screen. */
async function save(page) {
  await Promise.all([page.waitForNavigation(), page.locator('#publish').click()]);
}

test('staff add and edit a Contact', async ({ page, request }) => {
  await request.post(R + 'contact-reset');
  const a = (await (await request.post(R + 'contact-org', { data: { title: 'E2E Org Alpha' } })).json()).id;
  const b = (await (await request.post(R + 'contact-org', { data: { title: 'E2E Org Beta' } })).json()).id;
  await login(page, 'admin');
  await givePermission(page);
  await page.goto(ADD);
  await page.fill('#title', NAME);
  await f(page, 'email').fill(' Zebedee@Example.COM ');
  await f(page, 'phone').fill('555-0100');
  await f(page, 'linkedin').fill('https://www.linkedin.com/in/zebedee');
  await f(page, 'title').fill('Art Director');
  await f(page, 'org').selectOption(String(a));
  await f(page, 'class_year').fill('2010');
  await f(page, 'degree').selectOption('gd');
  await f(page, 'street').fill('1 Main St');
  await f(page, 'city').fill('Urbana');
  await f(page, 'region').fill('IL');
  await f(page, 'postcode').fill('61801');
  await f(page, 'country').fill('USA');
  await page.fill('#new-tag-ci_contact_tag', TAG);
  await page.locator('input.tagadd').click();
  await save(page);
  const id = Number(new URL(page.url()).searchParams.get('post'));
  expect(id).toBeGreaterThan(0);
  let c = await (await request.get(R + 'contact?id=' + id)).json();
  expect(c).toMatchObject({ name: NAME, email: 'zebedee@example.com', phone: '555-0100', linkedin: 'https://www.linkedin.com/in/zebedee', title: 'Art Director', org: a, class_year: '2010', degree: 'gd' });
  expect(c.address).toEqual({ street: '1 Main St', city: 'Urbana', region: 'IL', postcode: '61801', country: 'USA' });
  expect(c.tags).toEqual([TAG]);

  await f(page, 'org').selectOption(String(b));
  await save(page);
  await expect(page.locator('#cic-contact-past')).toHaveText('E2E Org Alpha');
  c = await (await request.get(R + 'contact?id=' + id)).json();
  expect(c.org).toBe(b);
  expect(c.past_orgs).toEqual([a]);
});

test("the screen refuses a future class year, a bad LinkedIn, a duplicate email and a student's email", async ({ page, request }) => {
  await request.post(R + 'contact-make', { data: { name: 'E2E Contact Other', email: 'other@example.com' } });
  const mine = (await (await request.post(R + 'contact-make', { data: { name: NAME, email: 'mine@example.com' } })).json()).id;
  await login(page, 'admin');
  await givePermission(page);
  const now = new Date().getFullYear();
  const cases = [
    ['class_year', String(now + 1), 'Class year: use a year no later than ' + now + '. Current students can’t be Contacts.'],
    ['linkedin', 'https://example.com/in/x', 'LinkedIn: use a linkedin.com address.'],
    ['email', 'OTHER@example.com', 'Email: the Contact E2E Contact Other already has this email.'],
    ['email', 'student@illinois.edu', 'Email: student@illinois.edu belongs to a student account. Current students can’t be Contacts.'],
  ];
  for (const [field, value, text] of cases) {
    await page.goto('/wp-admin/post.php?post=' + mine + '&action=edit');
    await f(page, field).fill(value);
    await save(page);
    await expect(page.locator('.notice-error')).toContainText(text);
    const c = await (await request.get(R + 'contact?id=' + mine)).json();
    expect(c.email).toBe('mine@example.com');
    expect(c.class_year).toBe('');
    expect(c.linkedin).toBe('');
  }
});
