# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: tests/e2e/specs/43-relationships-page.spec.js >> touchpoints and notes are on no public page
- Location: tests/e2e/specs/43-relationships-page.spec.js:37:1

# Error details

```
TypeError: apiRequestContext.post: Invalid URL
```

```
TypeError: apiRequestContext.post: Invalid URL
```

# Test source

```ts
  1   | // The Relationships page: touchpoints and notes, staff's record of what happened with an Organization or a Contact,
  2   | // never public. Serial; the helper route relp-reset deletes every record this spec makes (marked cic_e2e_relp) and every
  3   | // touchpoint and note about them, takes Manage relationships from the admin and turns the module back on. The connected
  4   | // Contact test uses spec 42's contact-make and contact-account, and the Member spec 41's rel-link, so their resets run too.
  5   | const { test, expect } = require('@playwright/test');
  6   | const { login, restNonce, day } = require('../helpers');
  7   | 
  8   | test.describe.configure({ mode: 'serial' });
  9   | 
  10  | const R = '/wp-json/ci-e2e/v1/';
  11  | const PERMS = '/wp-admin/admin.php?page=cic-settings&tab=team';
  12  | 
  13  | test.beforeAll(async ({ request }) => {
  14  |   await request.post(R + 'relp-reset');
  15  | });
  16  | test.afterAll(async ({ request }) => {
> 17  |   await request.post(R + 'relp-reset');
      |                 ^ TypeError: apiRequestContext.post: Invalid URL
  18  |   await request.post(R + 'contact-reset');
  19  |   await request.post(R + 'rel-reset');
  20  | });
  21  | 
  22  | /** Tick Manage relationships for the signed-in admin on Settings › Team and access (as spec 42 does). */
  23  | async function givePermission(page) {
  24  |   await page.goto(PERMS);
  25  |   await page.locator('li:has-text("admin@example.com") input[name="cic_rel_manage[]"]').check();
  26  |   await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name="cic_rel_perm_do"]) button').click()]);
  27  |   await expect(page.locator('.notice-success')).toContainText('Saved.');
  28  | }
  29  | 
  30  | /** Seeds records through relp-seed; the IDs it made. */
  31  | async function seed(request, data) {
  32  |   const r = await request.post(R + 'relp-seed', { data });
  33  |   expect(r.ok(), await r.text()).toBeTruthy();
  34  |   return r.json();
  35  | }
  36  | 
  37  | test('touchpoints and notes are on no public page', async ({ page, request }) => {
  38  |   const SUMMARY = 'Zanzibar quokka lunch';
  39  |   const NOTE = 'Zanzibar quokka note';
  40  |   await seed(request, {
  41  |     orgs: [{ name: 'E2E Relp Quokka Ltd' }],
  42  |     touchpoints: [{ org: 0, date: '', kind: 'meeting', summary: SUMMARY }],
  43  |     notes: [{ org: 0, text: NOTE }],
  44  |   });
  45  | 
  46  |   // signed out: no page, feed, sitemap or search has them
  47  |   for (const url of ['/?s=Zanzibar', '/?post_type=ci_touchpoint', '/?post_type=ci_rel_note', '/feed/?post_type=ci_touchpoint', '/feed/?post_type=ci_rel_note', '/wp-sitemap.xml']) {
  48  |     const text = await (await request.get(url)).text();
  49  |     expect(text, url).not.toContain(SUMMARY);
  50  |     expect(text, url).not.toContain(NOTE);
  51  |     // the search page repeats the word searched for, so there only the whole text is looked for
  52  |     if (!url.startsWith('/?s=')) expect(text, url).not.toContain('Zanzibar');
  53  |   }
  54  |   for (const url of ['/wp-sitemap-posts-ci_touchpoint-1.xml', '/wp-sitemap-posts-ci_rel_note-1.xml']) {
  55  |     expect((await request.get(url)).status(), url).toBe(404);
  56  |   }
  57  |   expect((await request.get('/wp-json/wp/v2/ci_touchpoint')).status()).toBe(404);
  58  |   expect((await request.get('/wp-json/wp/v2/ci_rel_note')).status()).toBe(404);
  59  |   expect(await (await request.get('/wp-json/wp/v2/search?search=Zanzibar')).json()).toEqual([]);
  60  | 
  61  |   // a student's own data doesn't have them
  62  |   await login(page, 'student');
  63  |   const me = await page.request.get('/wp-json/ci/v1/me', { headers: { 'X-WP-Nonce': await restNonce(page) } });
  64  |   expect(me.status()).toBe(200);
  65  |   expect(await me.text()).not.toContain('Zanzibar');
  66  | });
  67  | 
  68  | // staff's text as written: markup, an email in angle brackets, a less-than sign, an ampersand and %xx all stay; CRLF becomes LF
  69  | const AS_WRITTEN = 'Emailed Dana <dana@acme.com>: budget under <5k, AT&T & a%20b';
  70  | const NOTE_SENT = 'The studio is moving\r\n<b>soon</b>';
  71  | const NOTE_KEPT = 'The studio is moving\n<b>soon</b>';
  72  | 
  73  | test("an Erasure of a Contact removes its touchpoints and notes, and keeps the Organization's other ones", async ({ request }) => {
  74  |   const made = await seed(request, {
  75  |     orgs: [{ name: 'E2E Relp Erase Org' }],
  76  |     contacts: [{ name: 'E2E Relp Erin', email: 'e2e.relp.erase@example.com', org: 0 }],
  77  |     touchpoints: [
  78  |       { org: 0, contact: 0, date: '', kind: 'call', summary: 'Called Erin about the fair' },
  79  |       { org: 0, date: '', kind: 'email', summary: AS_WRITTEN },
  80  |     ],
  81  |     notes: [{ contact: 0, text: 'Erin prefers mornings' }, { org: 0, text: NOTE_SENT }],
  82  |   });
  83  |   const [oid] = made.orgs;
  84  |   const [cid] = made.contacts;
  85  |   const [both, orgOnly] = made.touchpoints;
  86  | 
  87  |   // before: the Contact's touchpoint shows on both, and a touchpoint given the Organization only stays on it
  88  |   let org = await (await request.get(`${R}relp-list?on=org&id=${oid}`)).json();
  89  |   expect(org.touchpoints.map((t) => t.id).sort()).toEqual([both, orgOnly].sort());
  90  |   const contact = await (await request.get(`${R}relp-list?on=contact&id=${cid}`)).json();
  91  |   expect(contact.touchpoints.map((t) => t.id)).toEqual([both]);
  92  |   expect(contact.notes.map((n) => n.text)).toEqual(['Erin prefers mornings']);
  93  |   expect(org.notes.map((n) => n.text)).toEqual([NOTE_KEPT]);
  94  | 
  95  |   const erased = await request.post(R + 'relp-erase', { data: { email: 'e2e.relp.erase@example.com' } });
  96  |   expect(erased.ok()).toBeTruthy();
  97  |   expect((await erased.json()).items_removed).toBe(true);
  98  | 
  99  |   org = await (await request.get(`${R}relp-list?on=org&id=${oid}`)).json();
  100 |   expect(org.touchpoints.map((t) => t.id)).toEqual([orgOnly]);
  101 |   expect(org.touchpoints[0].summary).toBe(AS_WRITTEN);
  102 |   expect(org.notes.map((n) => n.text)).toEqual([NOTE_KEPT]);
  103 |   const after = await (await request.get(`${R}relp-list?on=contact&id=${cid}`)).json();
  104 |   expect(after).toEqual({ touchpoints: [], notes: [] });
  105 | });
  106 | 
  107 | test("deleting a Contact for good deletes its own touchpoints and notes, and keeps the Organization's", async ({ request }) => {
  108 |   const made = await seed(request, {
  109 |     orgs: [{ name: 'E2E Relp Gone Org' }],
  110 |     contacts: [{ name: 'E2E Relp Gone Person', email: 'e2e.relp.gone@example.com' }],
  111 |     touchpoints: [
  112 |       { contact: 0, date: '', kind: 'call', summary: 'E2E Relp only about the person' },
  113 |       { org: 0, contact: 0, date: '', kind: 'meeting', summary: 'E2E Relp about both' },
  114 |     ],
  115 |     notes: [{ contact: 0, text: 'E2E Relp note about the person' }, { org: 0, contact: 0, text: 'E2E Relp note about both' }],
  116 |   });
  117 |   const [oid] = made.orgs;
```