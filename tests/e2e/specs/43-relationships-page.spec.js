// The Relationships page: touchpoints and notes, staff's record of what happened with an Organization or a Contact,
// never public. Serial; the helper route relp-reset deletes every record this spec makes (marked cic_e2e_relp) and every
// touchpoint and note about them, takes Manage relationships from the admin and turns the module back on.
const { test, expect } = require('@playwright/test');
const { login, restNonce } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=perms';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'relp-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'relp-reset');
});

/** Tick Manage relationships for the signed-in admin on Settings › Permissions (as spec 42 does). */
async function givePermission(page) {
  await page.goto(PERMS);
  await page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]').check();
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  await expect(page.locator('.notice-success')).toContainText('Saved.');
}

/** Seeds records through relp-seed; the IDs it made. */
async function seed(request, data) {
  const r = await request.post(R + 'relp-seed', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

test('touchpoints and notes are on no public page', async ({ page, request }) => {
  const SUMMARY = 'Zanzibar quokka lunch';
  const NOTE = 'Zanzibar quokka note';
  await seed(request, {
    orgs: [{ name: 'E2E Relp Quokka Ltd' }],
    touchpoints: [{ org: 0, date: '', kind: 'meeting', summary: SUMMARY }],
    notes: [{ org: 0, text: NOTE }],
  });

  // signed out: no page, feed, sitemap or search has them
  for (const url of ['/?s=Zanzibar', '/?post_type=ci_touchpoint', '/?post_type=ci_rel_note', '/feed/?post_type=ci_touchpoint', '/feed/?post_type=ci_rel_note', '/wp-sitemap.xml']) {
    const text = await (await request.get(url)).text();
    expect(text, url).not.toContain(SUMMARY);
    expect(text, url).not.toContain(NOTE);
    // the search page repeats the word searched for, so there only the whole text is looked for
    if (!url.startsWith('/?s=')) expect(text, url).not.toContain('Zanzibar');
  }
  for (const url of ['/wp-sitemap-posts-ci_touchpoint-1.xml', '/wp-sitemap-posts-ci_rel_note-1.xml']) {
    expect((await request.get(url)).status(), url).toBe(404);
  }
  expect((await request.get('/wp-json/wp/v2/ci_touchpoint')).status()).toBe(404);
  expect((await request.get('/wp-json/wp/v2/ci_rel_note')).status()).toBe(404);
  expect(await (await request.get('/wp-json/wp/v2/search?search=Zanzibar')).json()).toEqual([]);

  // a student's own data doesn't have them
  await login(page, 'student');
  const me = await page.request.get('/wp-json/ci/v1/me', { headers: { 'X-WP-Nonce': await restNonce(page) } });
  expect(me.status()).toBe(200);
  expect(await me.text()).not.toContain('Zanzibar');
});

// staff's text as written: markup, an email in angle brackets, a less-than sign, an ampersand and %xx all stay; CRLF becomes LF
const AS_WRITTEN = 'Emailed Dana <dana@acme.com>: budget under <5k, AT&T & a%20b';
const NOTE_SENT = 'The studio is moving\r\n<b>soon</b>';
const NOTE_KEPT = 'The studio is moving\n<b>soon</b>';

test("an Erasure of a Contact removes its touchpoints and notes, and keeps the Organization's other ones", async ({ request }) => {
  const made = await seed(request, {
    orgs: [{ name: 'E2E Relp Erase Org' }],
    contacts: [{ name: 'E2E Relp Erin', email: 'e2e.relp.erase@example.com', org: 0 }],
    touchpoints: [
      { org: 0, contact: 0, date: '', kind: 'call', summary: 'Called Erin about the fair' },
      { org: 0, date: '', kind: 'email', summary: AS_WRITTEN },
    ],
    notes: [{ contact: 0, text: 'Erin prefers mornings' }, { org: 0, text: NOTE_SENT }],
  });
  const [oid] = made.orgs;
  const [cid] = made.contacts;
  const [both, orgOnly] = made.touchpoints;

  // before: the Contact's touchpoint shows on both, and a touchpoint given the Organization only stays on it
  let org = await (await request.get(`${R}relp-list?on=org&id=${oid}`)).json();
  expect(org.touchpoints.map((t) => t.id).sort()).toEqual([both, orgOnly].sort());
  const contact = await (await request.get(`${R}relp-list?on=contact&id=${cid}`)).json();
  expect(contact.touchpoints.map((t) => t.id)).toEqual([both]);
  expect(contact.notes.map((n) => n.text)).toEqual(['Erin prefers mornings']);
  expect(org.notes.map((n) => n.text)).toEqual([NOTE_KEPT]);

  const erased = await request.post(R + 'relp-erase', { data: { email: 'e2e.relp.erase@example.com' } });
  expect(erased.ok()).toBeTruthy();
  expect((await erased.json()).items_removed).toBe(true);

  org = await (await request.get(`${R}relp-list?on=org&id=${oid}`)).json();
  expect(org.touchpoints.map((t) => t.id)).toEqual([orgOnly]);
  expect(org.touchpoints[0].summary).toBe(AS_WRITTEN);
  expect(org.notes.map((n) => n.text)).toEqual([NOTE_KEPT]);
  const after = await (await request.get(`${R}relp-list?on=contact&id=${cid}`)).json();
  expect(after).toEqual({ touchpoints: [], notes: [] });
});
