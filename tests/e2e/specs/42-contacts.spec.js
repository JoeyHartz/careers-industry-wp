// Contacts: staff's record of a person, never public. A Contact is on no public page, feed, sitemap, search or REST
// answer, and only an Administrator given Manage relationships (with the module on) can list or open one. Serial; the
// helper route contact-reset deletes the Contacts and accounts this spec makes, takes Manage relationships from the
// admin and turns the module back on.
const { test, expect } = require('@playwright/test');
const { USERS, login, formLogin, restNonce, mail, clearMail, waitForMail, linkIn } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const LIST = '/wp-admin/edit.php?post_type=ci_contact'; // the WordPress table's address: Organizations › Contacts now
const CONTACTS = '/wp-admin/admin.php?page=cic-orgs&tab=contacts';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';
const SETTINGS = '/wp-admin/admin.php?page=cic-orgs&tab=settings';
const NAME = 'E2E Contact Zebedee';
const TAG = 'e2e-advisory';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'contact-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'contact-reset');
});

/** Tick Manage relationships for the signed-in admin on Settings › Team and access (as spec 41 does). */
async function givePermission(page) {
  await page.goto(PERMS);
  await page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]').check();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
}

/** Opens Organizations › Contacts and waits for its list. */
async function openContacts(page, url = CONTACTS) {
  await page.goto(url);
  await expect(page).toHaveURL(/page=cic-orgs&tab=contacts$/);
  await expect(page.locator('#cic-rel-count')).toHaveText(/^\d+ of \d+ Contacts$/);
}

/** The row of the Contacts list with this name. */
function contactRow(page, name) {
  return page.locator('.cic-rel__row', { has: page.locator('.cic-rel__name', { hasText: name }) });
}

/** The signed-in person can't see Contacts: no menu item, and the list and the Contact's edit screen refuse them. */
async function refused(page, id) {
  await page.goto('/wp-admin/');
  await expect(page.locator('#adminmenu a[href="edit.php?post_type=ci_contact"]')).toHaveCount(0);
  await expect(page.locator('#adminmenu a[href="admin.php?page=cic-orgs&tab=contacts"]')).toHaveCount(0);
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

  // given it: Organizations has Contacts, the WordPress table's address opens it, and the list shows the Contact with its Tag
  await givePermission(page);
  await page.goto('/wp-admin/');
  await expect(page.locator('#adminmenu a[href="admin.php?page=cic-orgs&tab=contacts"]')).toHaveText('Contacts');
  await expect(page.locator('#adminmenu a[href="edit.php?post_type=ci_contact"]')).toHaveCount(0);
  await openContacts(page, LIST);
  await expect(page.locator('.wrap .page-title-action')).toHaveText(['Add Contact', 'Tags']);
  const row = contactRow(page, NAME);
  await expect(row.locator('.cic-rel__tag')).toHaveText([TAG]);
  // the table itself is still there behind the Trash and a search
  await page.goto(LIST + '&s=Zebedee');
  await expect(page.locator(`#post-${id}`)).toContainText(NAME);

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

/** A nonce for a staff form or link, for the person signed in on page (the helper route nonce, as spec 41 forges). */
async function formNonce(page, action) {
  const h = { 'X-WP-Nonce': await restNonce(page) };
  return (await (await page.request.get(R + 'nonce?action=' + action, { headers: h })).json()).nonce;
}

/** Publish or update the Contact on its edit screen. */
async function save(page) {
  // Wait for the save itself, never the address: WordPress drops ?message= from the address once the page loads,
  // so a wait for it can miss a save that happened. A click that lands while WordPress saves the draft in the
  // background sends nothing, so click again only then: a save the server answered is never sent twice.
  const loaded = page.waitForEvent('load', { timeout: 45000 });
  await expect(async () => {
    const sent = page.waitForRequest((r) => r.method() === 'POST' && new URL(r.url()).pathname === '/wp-admin/post.php', { timeout: 8000 });
    await page.locator('#publish').click();
    await sent;
  }).toPass({ timeout: 45000 });
  await loaded;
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
  await expect(page.locator('#cic-contact-f-past')).toHaveText('E2E Org Alpha');
  c = await (await request.get(R + 'contact?id=' + id)).json();
  expect(c.org).toBe(b);
  expect(c.past_orgs).toEqual([a]);

  // the Organization goes to the trash: still chosen in the select, and saving the box keeps it
  await page.request.get(`/wp-admin/post.php?post=${b}&action=trash&_wpnonce=${await formNonce(page, 'trash-post_' + b)}`);
  await page.goto('/wp-admin/post.php?post=' + id + '&action=edit');
  await expect(f(page, 'org').locator('option:checked')).toHaveText('E2E Org Beta (in the trash)');
  await f(page, 'phone').fill('555-0101');
  await save(page);
  await expect(page.locator('.notice-error')).toHaveCount(0);
  c = await (await request.get(R + 'contact?id=' + id)).json();
  expect(c.org).toBe(b);
  expect(c.phone).toBe('555-0101');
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
  // one click, one save: a second save would go through without the bad value and show no refusal
  let saves = 0;
  page.on('request', (r) => { if (r.method() === 'POST' && new URL(r.url()).pathname === '/wp-admin/post.php') saves++; });
  for (const [field, value, text] of cases) {
    await page.goto('/wp-admin/post.php?post=' + mine + '&action=edit');
    await f(page, field).fill(value);
    const before = saves;
    await save(page);
    expect(saves - before, field + ' ' + value).toBe(1);
    await expect(page.locator('.notice-error')).toContainText(text);
    const c = await (await request.get(R + 'contact?id=' + mine)).json();
    expect(c.email).toBe('mine@example.com');
    expect(c.class_year).toBe('');
    expect(c.linkedin).toBe('');
  }
});

// ---------- Connecting a Contact and an account ----------
const ACTIVITY = '/wp-admin/admin.php?page=cic-reports&tab=activity';
const ADA_PASS = 'contact-ada-e2e-Pass1!';
const edit = (id) => `/wp-admin/post.php?post=${id}&action=edit`;
const getContact = async (request, id) => (await request.get(R + 'contact?id=' + id)).json();
const makeContact = async (request, data) => (await (await request.post(R + 'contact-make', { data })).json()).id;
/** An account through the helper (meta first, the role last, so set_user_role runs as approval does). */
async function makeAccount(request, data) {
  const r = await request.post(R + 'contact-account', { data });
  expect(r.ok(), JSON.stringify(data)).toBeTruthy();
  return r.json();
}
let ada = null; // { cid, uid, login }: the Contact and account the first test connects, used by the next two

test('an exact email match connects automatically and staff are told', async ({ page, request }) => {
  await request.post(R + 'contact-reset');
  const cid = await makeContact(request, { name: 'Ada Staff', email: 'E2E.Ada@example.com ', phone: '111', tags: [TAG] });
  await clearMail(request);
  const acct = await makeAccount(request, { email: 'e2e.ada@example.com', name: 'Ada Lovelace', kind: 'alumni', phone: '222', class_year: 2010, program: 'gd', password: ADA_PASS });
  ada = { cid, uid: acct.id, login: acct.login };

  const c = await getContact(request, cid);
  expect(c.user).toBe(acct.id);
  expect(c.connected.how).toBe('email');
  expect(c.connected.by).toBe(0);
  expect(c).toMatchObject({ name: 'Ada Lovelace', email: 'e2e.ada@example.com', phone: '222', class_year: '2010', degree: 'gd' });
  expect(c.tags).toEqual([TAG]); // connecting keeps staff's own fields
  expect(c.kept).toHaveLength(1);
  expect(c.kept[0].values).toEqual({ name: { staff: 'Ada Staff', account: 'Ada Lovelace' }, phone: { staff: '111', account: '222' } });

  await login(page, 'admin');
  await givePermission(page);
  await page.goto(edit(cid));
  await expect(page.locator('#cic-contact-kept')).toContainText('Name: Ada Staff (account: Ada Lovelace)');
  await expect(page.locator('#cic-contact-kept')).toContainText('Phone: 111 (account: 222)');
  await expect(page.locator('#cic-contact-account')).toContainText('by email');

  await openContacts(page);
  const told = page.locator('.notice-info', { hasText: 'Connected by matching email' });
  await expect(told).toContainText('Connected by matching email: Ada Lovelace (e2e.ada@example.com)');
  await Promise.all([page.waitForNavigation(), told.getByRole('button', { name: 'Got it' }).click()]);
  await expect(page.locator('.notice-info', { hasText: 'Connected by matching email' })).toHaveCount(0);

  await page.goto(ACTIVITY + '&act=contact_connected');
  await expect(page.locator('body')).toContainText('Contact connected to an account');
  await expect(page.locator('body')).toContainText('Ada Staff → e2e.ada@example.com (by email)');
});

test('connecting shows the person nothing staff-only', async ({ page, request }) => {
  expect(ada).not.toBeNull();
  USERS.contactAda = [ada.login, ADA_PASS];
  await formLogin(page, 'contactAda'); // ends on their account dashboard
  await page.waitForLoadState('networkidle');
  const seen = [await page.content(), await page.locator('body').innerText()];
  const me = await page.request.get('/wp-json/ci/v1/me', { headers: { 'X-WP-Nonce': await restNonce(page) } });
  expect(me.status()).toBe(200);
  seen.push(await me.text());
  const all = await mail(request);
  seen.push(JSON.stringify(all));
  for (const text of seen) {
    for (const staffOnly of ['Ada Staff', TAG, 'To review']) {
      expect(text).not.toContain(staffOnly);
    }
    // staff's phone as a value of its own (text, an attribute or a JSON string), not digits inside another word or number
    expect(text).not.toMatch(/(^|[\s>"])111([\s<"]|$)/);
  }
  // the mailbox was emptied before the account was made: nothing went to the person because of connecting
  expect(all.filter((m) => JSON.stringify(m.to).includes('e2e.ada@example.com'))).toEqual([]);
});

test("after connecting, profile fields are the account's and read-only", async ({ page, request }) => {
  expect(ada).not.toBeNull();
  await login(page, 'admin');
  await givePermission(page);
  await page.goto(edit(ada.cid));
  await expect(page.locator('#cic-contact')).toContainText('Connected to Ada Lovelace’s account (e2e.ada@example.com). Their name, email, phone, job title, class year and degree come from their account and only they can change them.');
  await expect(page.locator('#title')).toHaveCount(0);
  for (const k of ['email', 'phone', 'title', 'class_year', 'degree']) {
    await expect(f(page, k)).toHaveCount(0);
  }
  await expect(f(page, 'linkedin')).toHaveCount(1);

  // a forged (or stale) form: a new name, phone and class year change nothing; LinkedIn and the city save
  const form = {
    action: 'editpost',
    post_ID: String(ada.cid),
    post_type: 'ci_contact',
    post_title: 'Forged Name',
    _wpnonce: await formNonce(page, 'update-post_' + ada.cid),
    cic_contact_nonce: await formNonce(page, 'cic_contact_save'),
    'cic_contact_f[phone]': '999',
    'cic_contact_f[class_year]': '1999',
    'cic_contact_f[linkedin]': 'https://www.linkedin.com/in/ada',
    'cic_contact_f[city]': 'Urbana',
  };
  expect((await page.request.post('/wp-admin/post.php', { form })).ok()).toBeTruthy();
  let c = await getContact(request, ada.cid);
  expect(c).toMatchObject({ name: 'Ada Lovelace', phone: '222', class_year: '2010', linkedin: 'https://www.linkedin.com/in/ada' });
  expect(c.address.city).toBe('Urbana');

  // the person changes their job title: the Contact follows
  await request.post(R + 'contact-profile', { data: { id: ada.uid, title: 'Head of Design' } });
  c = await getContact(request, ada.cid);
  expect(c.title).toBe('Head of Design');
  await page.goto(edit(ada.cid));
  await expect(page.locator('#cic-contact-f-title')).toHaveText('Head of Design'); // its id isn't the box heading's (h2#cic-contact-title)
});

test('a near match waits for staff to confirm', async ({ page, request }) => {
  await request.post(R + 'contact-reset');
  const cid = await makeContact(request, { name: 'E2E Contact Near', email: 'ada.l@gmail.com' });
  const first = await makeAccount(request, { email: 'adal+work@gmail.com', name: 'Someone Else', kind: 'employer' });
  let c = await getContact(request, cid);
  expect(c.user).toBe(0);
  expect(c.maybe).toEqual([first.id]);

  await login(page, 'admin');
  await givePermission(page);
  await openContacts(page);
  await expect(contactRow(page, 'E2E Contact Near').locator('.cic-rel__chip')).toHaveText(['Account to confirm']);
  await page.goto(LIST + '&s=E2E+Contact+Near');
  await expect(page.locator(`#post-${cid} .column-cic_account`)).toHaveText('To confirm');
  await page.goto(edit(cid));
  const box = page.locator('#cic-contact-account');
  await expect(box).toContainText('Not connected.');
  await expect(box).toContainText('Someone Else (adal+work@gmail.com)');
  await Promise.all([page.waitForNavigation(), box.getByRole('link', { name: 'Not this person' }).click()]);
  c = await getContact(request, cid);
  expect(c.maybe).toEqual([]);
  expect(c.not).toEqual([first.id]);
  // a later profile update (a new email, still near) doesn't bring it back
  await request.post(R + 'contact-profile', { data: { id: first.id, email: 'adal+home@gmail.com' } });
  expect((await getContact(request, cid)).maybe).toEqual([]);

  const second = await makeAccount(request, { email: 'ada.l@outlook.com', name: 'Ada Outlook', kind: 'employer' });
  expect((await getContact(request, cid)).maybe).toEqual([second.id]);
  await page.goto(edit(cid));
  await expect(box).toContainText('Ada Outlook (ada.l@outlook.com)');
  await expect(box).not.toContainText('Someone Else');
  await Promise.all([page.waitForNavigation(), box.getByRole('link', { name: 'Connect' }).click()]);
  await expect(page.locator('.notice-success')).toContainText('Connected to Ada Outlook’s account.');
  c = await getContact(request, cid);
  expect(c.user).toBe(second.id);
  expect(c.connected.how).toBe('confirmed');
  expect(c.connected.by).toBeGreaterThan(0);
  expect(c.maybe).toEqual([]);
  await expect(page.locator('#cic-contact-account')).toContainText('confirmed by staff');
});

test('a student never becomes a Contact', async ({ request }) => {
  await request.post(R + 'contact-reset');
  const cid = await makeContact(request, { name: 'E2E Contact Student', email: 'e2e.stu@example.com' });
  const stu = await makeAccount(request, { email: 'e2e.stu@example.com', name: 'Stu Dent', kind: 'student' });
  let c = await getContact(request, cid);
  expect(c.user).toBe(0);
  expect(c.maybe).toEqual([]);

  const pid = await makeContact(request, { name: 'E2E Contact Pending', email: 'e2e.pend@example.com' });
  await makeAccount(request, { email: 'e2e.pend@example.com', name: 'Pen Ding', kind: 'alumni', status: 'pending', req_role: 'student' });
  c = await getContact(request, pid);
  expect(c.user).toBe(0);
  expect(c.maybe).toEqual([]);

  // the June conversion makes them alumni: now they connect by email
  const conv = await request.post(R + 'contact-convert', { data: { id: stu.id } });
  expect(conv.ok(), await conv.text()).toBeTruthy();
  c = await getContact(request, cid);
  expect(c.user).toBe(stu.id);
  expect(c.connected.how).toBe('email');
});

test('one Contact, one account', async ({ request }) => {
  await request.post(R + 'contact-reset');
  const one = await makeContact(request, { name: 'E2E Contact One', email: 'e2e.one@example.com' });
  const two = await makeContact(request, { name: 'E2E Contact Two', email: 'e2e.two@example.com' });
  const acct = await makeAccount(request, { email: 'e2e.one@example.com', name: 'One Person', kind: 'alumni' });
  expect((await getContact(request, one)).user).toBe(acct.id);

  await request.post(R + 'contact-profile', { data: { id: acct.id, email: 'e2e.two@example.com' } });
  const a = await getContact(request, one);
  const b = await getContact(request, two);
  expect(a.user).toBe(acct.id);
  expect(a.email).toBe('e2e.two@example.com'); // the account's email: the account owns it
  expect(b.user).toBe(0);
  expect(b.maybe).toEqual([]);
  expect(b.email).toBe('e2e.two@example.com');
});

test('deleting the account keeps the Contact', async ({ request }) => {
  await request.post(R + 'contact-reset');
  const cid = await makeContact(request, { name: 'E2E Contact Kept', email: 'e2e.kept@example.com', tags: [TAG] });
  const acct = await makeAccount(request, { email: 'e2e.kept@example.com', name: 'Kept Person', kind: 'alumni', phone: '333' });
  expect((await getContact(request, cid)).user).toBe(acct.id);
  await request.post(R + 'contact-delete-user', { data: { id: acct.id } });
  const c = await getContact(request, cid);
  expect(c.id).toBe(cid);
  expect(c).toMatchObject({ name: 'Kept Person', email: 'e2e.kept@example.com', phone: '333', user: 0 });
  expect(c.connected).toEqual([]);
  expect(c.tags).toEqual([TAG]);
});

test('a Contact in the trash still holds its account', async ({ page, request }) => {
  await request.post(R + 'contact-reset');
  await login(page, 'admin');
  await givePermission(page);
  /** WordPress's Trash and Restore links for a post, with a valid nonce. */
  const postAction = async (id, action) => {
    const r = await page.request.get(`/wp-admin/post.php?post=${id}&action=${action}&_wpnonce=${await formNonce(page, action + '-post_' + id)}`);
    expect(r.ok(), action).toBeTruthy();
  };
  const first = await makeContact(request, { name: 'E2E Contact Trashed', email: 'e2e.trash@example.com' });
  const acct = await makeAccount(request, { email: 'e2e.trash@example.com', name: 'Trash Person', kind: 'alumni' });
  expect((await getContact(request, first)).user).toBe(acct.id);

  // (a) its Contact in the trash, a second Contact with the account's email saved by staff doesn't connect
  await postAction(first, 'trash');
  const second = await makeContact(request, { name: 'E2E Contact Second', email: 'e2e.trash@example.com' });
  await page.goto(edit(second));
  await save(page);
  let c = await getContact(request, second);
  expect(c.user).toBe(0);
  expect(c.maybe).toEqual([]);
  await postAction(first, 'untrash');
  expect((await getContact(request, first)).user).toBe(acct.id);

  // (b) the account deleted while its Contact is in the trash: restored, the Contact is unconnected and editable
  await postAction(first, 'trash');
  await request.post(R + 'contact-delete-user', { data: { id: acct.id } });
  await postAction(first, 'untrash');
  c = await getContact(request, first);
  expect(c).toMatchObject({ name: 'Trash Person', email: 'e2e.trash@example.com', user: 0 });
  expect(c.connected).toEqual([]);
  await page.goto(edit(first));
  await expect(page.locator('#cic-contact-account')).toContainText('Not connected.');
  await expect(f(page, 'phone')).toHaveCount(1);
});

test('invite a Contact, and the account connects by invitation', async ({ page, request }) => {
  await request.post(R + 'contact-reset');
  const email = 'e2e.invitee@example.com';
  const cid = await makeContact(request, { name: 'E2E Contact Invitee', email, class_year: 2019 });
  await login(page, 'admin');
  await givePermission(page);
  await clearMail(request);

  await page.goto(edit(cid));
  const box = page.locator('#cic-contact-account');
  await expect(box).toContainText('Not connected.');
  await box.getByLabel('Invite as').selectOption('alumni');
  await Promise.all([page.waitForNavigation(), box.getByRole('button', { name: 'Invite to sign up' }).click()]);
  await expect(page.locator('.notice-success')).toContainText('Invitation sent to ' + email + '.');
  expect((await getContact(request, cid)).invite).toBeGreaterThan(0);

  // one email went to that address, the invitation, and none mentions the Contact
  const m = await waitForMail(request, (x) => JSON.stringify(x.to).includes(email));
  const all = await mail(request);
  expect(all).toHaveLength(1);
  expect(JSON.stringify(all)).not.toContain('Invitee');

  // the person follows the link and signs up
  const token = new URL(linkIn(m, /invite=/)).searchParams.get('invite');
  const joined = await request.post('/wp-json/ci/v1/auth/join', { data: { role: 'alumni', first: 'Ivy', last: 'Invitee', email, program: 'gd', year: 2019, password: 'contact-invite-e2e-Pass1!', agree: true, invite: token } });
  expect(joined.status(), await joined.text()).toBe(201);
  expect((await getContact(request, cid)).user).toBe(0); // not connected until approved

  // staff approve the account
  expect((await request.post(R + 'contact-join-approve', { data: { email } })).ok()).toBeTruthy();
  const c = await getContact(request, cid);
  expect(c.user).toBeGreaterThan(0);
  expect(c.connected.how).toBe('invitation');
  expect(c).toMatchObject({ name: 'Ivy Invitee', email, class_year: '2019' });

  await page.goto(edit(cid));
  await expect(page.locator('#cic-contact-account')).toContainText('by invitation');
  await expect(page.locator('#cic-contact-account')).not.toContainText('Invite to sign up');
  await page.goto(ACTIVITY + '&act=contact_invited');
  await expect(page.locator('body')).toContainText('Contact invited to sign up');
});

test('a Contact whose email has an account shows no invite form', async ({ page, request }) => {
  await request.post(R + 'contact-reset');
  const email = 'e2e.invitee.has@example.com';
  const cid = await makeContact(request, { name: 'E2E Contact Has Account', email });
  // a pending account holds the address but isn't connectable, so the Contact stays unconnected
  await makeAccount(request, { email, name: 'Has Account', kind: 'alumni', status: 'pending' });
  await login(page, 'admin');
  await givePermission(page);
  await page.goto(edit(cid));
  const box = page.locator('#cic-contact-account');
  await expect(box).toContainText(email + ' has an account.');
  await expect(box.getByRole('button', { name: 'Invite to sign up' })).toHaveCount(0);
});

// ---------- Privacy export and Erasure ----------
const priv = async (request, email, what) => (await request.post(R + 'contact-privacy', { data: { email, what } })).json();
const pairs = (item) => Object.fromEntries(item.data.map((d) => [d.name, d.value]));

test("the export holds the Contact's profile, not staff's record", async ({ request }) => {
  await request.post(R + 'contact-reset');
  const org = (await (await request.post(R + 'contact-org', { data: { title: 'E2E Org Export' } })).json()).id;
  await makeContact(request, { name: 'Zed Staff', email: 'e2e.export@example.com', phone: '555', class_year: '2008', org: String(org), tags: [TAG] });
  await makeAccount(request, { email: 'e2e.export@example.com', name: 'Zed Account', kind: 'alumni', phone: '666', class_year: 2008, program: 'gd' });
  const out = await priv(request, 'e2e.export@example.com', 'export');
  expect(out.done).toBe(true);
  expect(out.data).toHaveLength(1);
  const p = pairs(out.data[0]);
  expect(p).toMatchObject({ Name: 'Zed Account', Email: 'e2e.export@example.com', Phone: '666', 'Class year': '2008', Organization: 'E2E Org Export' });
  const text = JSON.stringify(out);
  expect(text).not.toContain(TAG);
  expect(text).not.toContain('Zed Staff'); // the value to review is staff's record
  expect(text).not.toContain('To review');
  // asked by another email with no Contact: nothing
  expect((await priv(request, 'nobody.e2e@example.com', 'export')).data).toEqual([]);
});

test('an Erasure by email removes the Contact', async ({ page, request }) => {
  await request.post(R + 'contact-reset');
  const gone = await makeContact(request, { name: 'E2E Contact Erasable', email: 'E2E.Erase@example.com' });
  const other = await makeContact(request, { name: 'E2E Contact Untouched', email: 'e2e.other@example.com' });
  const res = await priv(request, 'e2e.erase@example.com', 'erase');
  expect(res.items_removed).toBe(true);
  expect(res.done).toBe(true);
  expect(await getContact(request, gone)).toEqual([]);
  expect((await getContact(request, other)).name).toBe('E2E Contact Untouched');
  expect((await priv(request, 'e2e.erase@example.com', 'erase')).items_removed).toBe(false);

  await login(page, 'admin');
  await givePermission(page);
  await page.goto(ACTIVITY + '&act=contact_erased');
  await expect(page.locator('body')).toContainText('Contact erased');
  await expect(page.locator('body')).not.toContainText('E2E Contact Erasable');
});

test('a Contact in the trash is still the person\'s data', async ({ request }) => {
  await request.post(R + 'contact-reset');
  const cid = await makeContact(request, { name: 'E2E Contact Binned', email: 'e2e.binned@example.com', status: 'trash' });
  expect((await priv(request, 'e2e.binned@example.com', 'export')).data).toHaveLength(1);
  expect((await priv(request, 'e2e.binned@example.com', 'erase')).items_removed).toBe(true);
  expect(await getContact(request, cid)).toEqual([]);
});

test("a connected Contact is erased through its account's email", async ({ request }) => {
  await request.post(R + 'contact-reset');
  const cid = await makeContact(request, { name: 'E2E Contact Linked', email: 'e2e.linked@example.com' });
  const acct = await makeAccount(request, { email: 'e2e.linked@example.com', name: 'Linked Person', kind: 'alumni' });
  expect((await getContact(request, cid)).user).toBe(acct.id);
  // the Contact's own email now differs from the account's
  await request.post(R + 'contact-meta', { data: { id: cid, key: 'cic_contact_email', value: 'e2e.elsewhere@example.com' } });
  const out = await priv(request, 'e2e.linked@example.com', 'export');
  expect(out.data).toHaveLength(1);
  expect(pairs(out.data[0]).Email).toBe('e2e.elsewhere@example.com');
  const res = await priv(request, 'e2e.linked@example.com', 'erase');
  expect(res.items_removed).toBe(true);
  expect(await getContact(request, cid)).toEqual([]);
});
