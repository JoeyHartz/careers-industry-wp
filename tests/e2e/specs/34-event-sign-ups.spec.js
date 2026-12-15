// Sign-ups for Events created on the site, and what happens to them when staff change or cancel the Event (phase 2).
// Each test makes its own Events through the test helper (the Details box's own save) and writes its sign-up rows with
// /event-signups, so no confirmation email is sent and accounts need no approval.
const { test, expect } = require('@playwright/test');
const { NOTICE, ERROR_NOTICE, login, mail, clearMail, runCron, ourPhpErrors, watchErrors, restNonce, day, uniq } = require('../helpers');

async function event(request, body) {
  const r = await request.post('/wp-json/ci-e2e/v1/event', { data: body });
  expect(r.ok(), await r.text()).toBeTruthy();
  const e = await r.json();
  expect(e.error).toBe('');
  return e;
}
/** Write sign-up rows for an Event ({ login | user_id, status }), and/or read its rows and whether it is Cancelled. */
async function signups(request, id, rows) {
  const r = rows ? await request.post('/wp-json/ci-e2e/v1/event-signups', { data: { id, rows } }) : await request.get('/wp-json/ci-e2e/v1/event-signups?id=' + id);
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}
const cancel = async (request, id) => (await request.post('/wp-json/ci-e2e/v1/event-cancel', { data: { id } })).json();
const restore = async (request, id) => (await request.post('/wp-json/ci-e2e/v1/event-restore', { data: { id } })).json();
const userId = async (request, login) => (await (await request.get('/wp-json/ci-e2e/v1/user/' + login)).json()).id;
/** Send the queued email now, and return what went out with this subject. */
async function sent(request, subject) {
  await runCron(request, 'cic_acct_mailq');
  return (await mail(request)).filter((m) => m.subject === subject);
}
const listed = async (request) => (await (await request.get('/wp-json/ci/v1/events')).json()).map((e) => e.id);
/** The titles in one view of All events, over every page of it. */
async function titlesIn(page, view, tag) {
  await page.goto('/wp-admin/admin.php?page=cic-events&tab=events&view=' + view);
  const out = [];
  for (;;) {
    out.push(...(await page.locator('table.widefat tbody tr').filter({ hasText: tag }).locator('td:nth-child(2) strong').allInnerTexts()));
    const next = page.locator('.tablenav-pages a', { hasText: 'Next' });
    if (!(await next.count())) break;
    await next.click();
  }
  return out;
}
const P7 = 'People were emailed that this Event is cancelled, so it cannot be restored. Duplicate it to run it again.';
/** An Event's row in All events (the view's pages are walked until it is found). */
async function rowIn(page, view, title) {
  await page.goto('/wp-admin/admin.php?page=cic-events&tab=events&view=' + view);
  for (;;) {
    const row = page.locator('table.widefat tbody tr').filter({ has: page.locator('td:nth-child(2) strong', { hasText: title }) });
    if (await row.count()) return row;
    const next = page.locator('.tablenav-pages a', { hasText: 'Next' });
    expect(await next.count(), title + ' is in ' + view).toBeGreaterThan(0);
    await next.click();
  }
}
/** The emails of the people the staff Sign-ups screen lists for an Event, reached from its row in All events. */
async function staffSees(page, title) {
  await (await rowIn(page, 'upcoming', title)).locator('td:nth-child(5) a').click();
  await expect(page.getByRole('heading', { level: 2, name: title, exact: true })).toBeVisible();
  await expect(page.locator('table.cic-people')).toBeVisible();
  return (await page.locator('table.cic-people tbody tr .description').allInnerTexts()).map((t) => t.split(' · ').pop());
}
/** The titles and times of a student's upcoming sign-ups, as their account's Events tab shows them. */
async function account(page) {
  await page.goto('/account/?at=' + Date.now() + '#events'); // a new load each time: a change of hash alone does not reload
  await expect(page.getByRole('heading', { name: /Your sign-ups/ })).toBeVisible();
  const items = page.locator('.ac-item').filter({ has: page.locator('[data-ac=ev-cancel]') });
  return items.evaluateAll((els) => els.map((el) => ({ title: el.querySelector('h3').textContent, when: el.querySelector('.eyebrow').textContent, loc: (el.querySelector('p.muted') || {}).textContent || '' })));
}
/** "Friday, November 27" for a YYYY-MM-DD, as sign-ups word the day. */
const dayName = (ymd) => new Date(ymd + 'T12:00:00Z').toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', timeZone: 'UTC' });

test.describe('Cancel and restore', () => {
  test('cancel emails everyone who can be emailed, counts every live sign-up, and a second cancel emails nobody', async ({ request }) => {
    const title = 'Cancel me ' + uniq();
    const e = await event(request, { title, date: day(5), from: '16:00', to: '17:00', loc: 'Room 1' });
    // two live sign-ups, one of them from an account deleted since; and someone who had already left
    await signups(request, e.id, [{ login: 'student', status: 'confirmed' }, { user_id: 987654321, status: 'waitlist' }, { login: 'student2', status: 'cancelled' }]);
    await clearMail(request);

    expect(await cancel(request, e.id)).toEqual({ mailed: 2 });
    const s = await signups(request, e.id);
    expect(s.cancelled).toBe(true);
    expect(s.mailed).toBe(2); // every live sign-up, the deleted account's included (the count the screen showed)
    const student = await userId(request, 'student');
    const student2 = await userId(request, 'student2');
    expect(s.rows).toEqual([
      { user_id: student, status: 'closed' },
      { user_id: 987654321, status: 'closed' },
      { user_id: student2, status: 'cancelled' }, // who had left is left alone
    ]);
    const out = await sent(request, 'Cancelled: ' + title);
    expect(out.length).toBe(1); // only the account that still exists
    expect(out[0].to).toBe('student@illinois.edu');
    expect(out[0].message).toContain(title);
    expect(await listed(request)).not.toContain(e.key);

    // pressed again, or the confirmation sent again: nothing changes and nobody is emailed
    await clearMail(request);
    expect(await cancel(request, e.id)).toEqual({ error: 'This Event is already Cancelled.' });
    expect((await signups(request, e.id)).mailed).toBe(2);
    expect(await sent(request, 'Cancelled: ' + title)).toEqual([]);

    // people were emailed, so it cannot be restored
    expect(await restore(request, e.id)).toEqual({ error: P7 });
    expect((await signups(request, e.id)).cancelled).toBe(true);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a GET to the cancel or restore address changes nothing', async ({ page, request }) => {
    const title = 'Not by link ' + uniq();
    const e = await event(request, { title, date: day(6), from: '10:00', to: '11:00' });
    await login(page, 'admin');
    // a real nonce, from the confirmation screen
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=events&cancel=' + e.id);
    await expect(page.getByText('Nobody is signed up, so nobody will be emailed. You can restore the Event afterwards.')).toBeVisible();
    const nonce = await page.locator('form[action*="admin-post.php"] input[name="_wpnonce"]').inputValue();
    const get = await page.request.get(`/wp-admin/admin-post.php?action=cic_event_cancel&id=${e.id}&_wpnonce=${nonce}`, { maxRedirects: 0 });
    expect(get.status()).toBe(405);
    expect((await signups(request, e.id)).cancelled).toBe(false);
    expect(await listed(request)).toContain(e.key);

    // cancelled (nobody signed up), then a GET to restore with its real nonce leaves it Cancelled
    await page.getByRole('button', { name: 'Cancel this Event' }).click();
    await expect(page.getByText('Cancelled. 0 people were emailed.')).toBeVisible();
    const rnonce = await page.locator('table.widefat tbody tr').filter({ hasText: title }).locator('form:has(input[name="action"][value="cic_event_restore"]) input[name="_wpnonce"]').inputValue(); // the row's Restore form (it has a Duplicate form too)
    const rget = await page.request.get(`/wp-admin/admin-post.php?action=cic_event_restore&id=${e.id}&_wpnonce=${rnonce}`, { maxRedirects: 0 });
    expect(rget.status()).toBe(405);
    expect((await signups(request, e.id)).cancelled).toBe(true);
  });

  test('Cancel, Restore and Delete permanently need their own Event\'s nonce, and staff', async ({ page, browser, baseURL, request }) => {
    const e = await event(request, { title: 'Guarded cancel ' + uniq(), date: day(6), from: '10:00', to: '11:00' });
    const other = await event(request, { title: 'Other ' + uniq(), date: day(6), from: '10:00', to: '11:00' });
    // Delete permanently is tried on an Event in the Trash (no records), which staff could delete: so a delete let through would show
    const binned = await event(request, { title: 'Guarded delete ' + uniq(), date: day(6), from: '10:00', to: '11:00' });
    const nonceOf = async (p, act, id) => {
      const rn = await restNonce(p);
      return (await (await p.request.get('/wp-json/ci-e2e/v1/nonce?action=cic_event_' + act + '_' + id, { headers: { 'X-WP-Nonce': rn } })).json()).nonce;
    };
    const target = (act) => (act === 'delete' ? binned : e);
    const post = async (p, act, nonce) => p.request.post('/wp-admin/admin-post.php', { form: { action: 'cic_event_' + act, id: String(target(act).id), _wpnonce: nonce }, maxRedirects: 0 });
    const unchanged = async () => {
      const s = await signups(request, e.id);
      expect(s.gone).toBeFalsy();
      expect(s.cancelled).toBe(false);
      expect(await listed(request)).toContain(e.key);
      expect((await signups(request, binned.id)).gone, 'the Event in the Trash is still there').toBeFalsy();
    };
    // staff with another Event's nonce: the nonce check refuses it (403, events/admin.php check_admin_referer())
    await login(page, 'admin');
    expect((await page.request.delete('/wp-json/wp/v2/ci_event/' + binned.id, { headers: { 'X-WP-Nonce': await restNonce(page) } })).status()).toBe(200); // to the Trash
    for (const act of ['cancel', 'restore', 'delete']) expect((await post(page, act, await nonceOf(page, act, other.id))).status(), act).toBe(403);
    await unchanged();
    // a student, even with a nonce of their own for this Event, is not staff (wp_die, 500)
    const ctx = await browser.newContext({ baseURL });
    const student = await ctx.newPage();
    try {
      await login(student, 'student');
      for (const [act, says] of [['cancel', 'You can’t cancel Events.'], ['restore', 'You can’t restore Events.'], ['delete', 'You can’t delete Events.']]) {
        const r = await post(student, act, await nonceOf(student, act, target(act).id));
        expect(r.status(), act).toBe(500);
        expect(await r.text(), act).toContain(says);
      }
    } finally {
      await ctx.close();
    }
    await unchanged();
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('restoring an Event nobody was told about brings it back to the lists and out of the Cancelled view', async ({ page, request }) => {
    const tag = uniq();
    const title = 'Bring back ' + tag;
    const e = await event(request, { title, date: day(7), from: '12:00', to: '13:00' });
    expect(await cancel(request, e.id)).toEqual({ mailed: 0 });
    expect(await listed(request)).not.toContain(e.key);
    await login(page, 'admin');
    expect(await titlesIn(page, 'cancelled', tag)).toEqual([title]);

    // the Restore button on its row (a POST with its own nonce)
    await page.locator('table.widefat tbody tr').filter({ hasText: title }).getByRole('button', { name: 'Restore' }).click();
    await expect(page.getByText('Restored: ' + title + '.')).toBeVisible();
    const s = await signups(request, e.id);
    expect(s.cancelled).toBe(false);
    expect(s.mailed).toBe(null); // both keys removed, not set to 0
    expect(await listed(request)).toContain(e.key);
    expect(await titlesIn(page, 'cancelled', tag)).toEqual([]);
    expect(await titlesIn(page, 'upcoming', tag)).toEqual([title]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});

test.describe('Leaving Published, and deleting for good', () => {
  const P5 = (n) => (n === 1 ? '1 person is' : n + ' people are') + ' signed up for this Event. Cancel it instead, so they are told.';
  /** A REST request as the signed-in browser (with its nonce): { status, body }. */
  async function rest(page, method, path, data) {
    const nonce = await restNonce(page);
    const r = await page.request.fetch('/wp-json' + path, { method, data, headers: { 'X-WP-Nonce': nonce } });
    return { status: r.status(), body: await r.json() };
  }
  async function openEditor(page, id) {
    await page.goto('/wp-admin/post.php?post=' + id + '&action=edit');
    await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
    await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
  }
  const saved = (page) => page.waitForFunction(() => !wp.data.select('core/editor').isSavingPost() && !wp.data.select('core/edit-post').isSavingMetaBoxes());
  const trashList = (page) => page.goto('/wp-admin/edit.php?post_type=ci_event&post_status=trash');

  test('every door out of Published meets the refusal, and the Event stays Published and serving', async ({ page, request }) => {
    const title = 'Held ' + uniq();
    // a limit of one, so a save that went through would not move the waitlisted person up: the rows stay exactly as seeded
    const e = await event(request, { title, date: day(5), from: '16:00', to: '17:00', loc: 'Room 2', cap: '1' });
    const seeded = (await signups(request, e.id, [{ login: 'student', status: 'confirmed' }, { login: 'student2', status: 'waitlist' }])).all;
    expect(seeded.map((r) => r.status)).toEqual(['confirmed', 'waitlist']);
    await clearMail(request);
    await login(page, 'admin');
    const before = (await rest(page, 'GET', '/wp/v2/ci_event/' + e.id + '?context=edit')).body;
    const future = new Date(Date.now() + 40 * 86400000).toISOString().slice(0, 19);

    // a direct REST request: each status but Published, a future date (scheduling), Move to trash, a permanent delete
    for (const data of [{ status: 'draft' }, { status: 'pending' }, { status: 'private' }, { status: 'future', date: future }, { date: future }]) {
      const r = await rest(page, 'POST', '/wp/v2/ci_event/' + e.id, data);
      expect([r.status, r.body.code, r.body.message], JSON.stringify(data)).toEqual([409, 'cic_event_guard', P5(2)]);
    }
    for (const q of ['', '?force=true']) {
      const r = await rest(page, 'DELETE', '/wp/v2/ci_event/' + e.id + q);
      expect([r.status, r.body.code, r.body.message], 'DELETE' + q).toEqual([409, 'cic_event_guard', P5(2)]);
    }
    // WordPress's own trash and delete links say why, rather than "Error in moving the item to Trash"
    for (const act of ['trash', 'delete']) {
      const r = await page.request.get(`/wp-admin/post.php?post=${e.id}&action=${act}&_wpnonce=x`, { maxRedirects: 0 });
      expect(r.status(), act).toBe(409);
      expect(await r.text()).toContain(P5(2));
    }
    // a save outside REST (wp_update_post, as a form or code does) keeps it Published and records why
    await event(request, { id: e.id, status: 'draft' });
    let now = (await rest(page, 'GET', '/wp/v2/ci_event/' + e.id + '?context=edit')).body;
    expect([now.status, now.cic_refused]).toEqual(['publish', P5(2)]);

    // the block editor: switching to Draft, scheduling by a future date, and Move to trash each show the sentence
    await openEditor(page, e.id);
    // a refused save is not followed by the Details box's save (post.php): nothing of the Event changes
    const boxSaves = [];
    page.on('request', (q) => { if (q.method() === 'POST' && /\/wp-admin\/post\.php/.test(q.url())) boxSaves.push(q.url()); });
    const notice = page.locator(NOTICE + ', .components-snackbar').filter({ hasText: P5(2) });
    await page.evaluate(() => { wp.data.dispatch('core/notices').removeNotice('cic-event-refused'); wp.data.dispatch('core/editor').editPost({ status: 'draft' }); return wp.data.dispatch('core/editor').savePost(); });
    await saved(page);
    await expect(notice.first()).toBeVisible();
    // the editor's own notice of the refused save ("editor-save"; "SAVE_POST_NOTICE_ID" on older WordPress, 6.6 among them)
    await page.evaluate(() => { const n = wp.data.dispatch('core/notices'); n.removeNotice('editor-save'); n.removeNotice('SAVE_POST_NOTICE_ID'); });
    await expect(notice).toHaveCount(0);
    await page.evaluate((d) => { wp.data.dispatch('core/editor').editPost({ status: 'publish', date: d }); return wp.data.dispatch('core/editor').savePost(); }, future);
    await saved(page);
    await expect(notice.first()).toBeVisible();
    await page.evaluate(() => { const n = wp.data.dispatch('core/notices'); n.removeNotice('editor-save'); n.removeNotice('SAVE_POST_NOTICE_ID'); wp.data.dispatch('core/editor').editPost({ status: 'publish', date: null }); });
    await page.evaluate(() => { const d = wp.data.dispatch('core/edit-post'); d && d.openGeneralSidebar && d.openGeneralSidebar('edit-post/document'); });
    const trashBtn = page.getByRole('button', { name: 'Move to trash' }).first();
    const actions = page.locator('.editor-sidebar').getByRole('button', { name: /^Actions$/ }).first();
    await expect(trashBtn.or(actions).first()).toBeVisible();
    if (await trashBtn.isVisible()) await trashBtn.click();
    else {
      await actions.click();
      await page.getByRole('menuitem', { name: /Move to trash/i }).click();
    }
    // older editors stay and show the sentence; newer ones go to All events whatever the answer, which then says it
    const confirm = page.getByRole('dialog').getByRole('button', { name: /^(Move to trash|Trash)$/ });
    const told = page.locator(NOTICE + ', .components-snackbar, .notice').filter({ hasText: P5(2) });
    await Promise.race([told.first().waitFor(), confirm.waitFor().then(() => confirm.click()).catch(() => {})]);
    await expect(told.first()).toBeVisible();
    if (page.url().includes('page=cic-events')) await expect(page.locator('.notice-error').filter({ hasText: `“${title}” was not moved to the Trash. ${P5(2)}` })).toBeVisible();

    expect(boxSaves).toEqual([]);

    // nothing changed: Published, the same date, its page served, still listed, both sign-ups kept
    now = (await rest(page, 'GET', '/wp/v2/ci_event/' + e.id + '?context=edit')).body;
    expect([now.status, now.date_gmt]).toEqual(['publish', before.date_gmt]);
    expect((await request.get(e.url)).status()).toBe(200);
    expect(await listed(request)).toContain(e.key);
    expect((await signups(request, e.id)).all).toEqual(seeded); // the same people, statuses, start and reminders
    await runCron(request, 'cic_acct_mailq');
    expect((await mail(request)).filter((m) => m.subject.includes(title))).toEqual([]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a Past or Cancelled Event can be trashed; deleting it for good asks first, naming its sign-up records, and takes them', async ({ page, request }) => {
    const tag = uniq();
    const past = await event(request, { title: 'Gone by ' + tag, date: day(-2), from: '10:00', to: '11:00' });
    await signups(request, past.id, [{ login: 'student', status: 'confirmed' }]);
    const title = 'Called off ' + tag;
    const off = await event(request, { title, date: day(5), from: '10:00', to: '11:00' });
    await signups(request, off.id, [{ login: 'student', status: 'confirmed' }, { login: 'student2', status: 'waitlist' }, { user_id: 987654321, status: 'cancelled' }]);
    expect(await cancel(request, off.id)).toEqual({ mailed: 2 });
    await login(page, 'admin');
    for (const id of [past.id, off.id]) {
      const r = await rest(page, 'DELETE', '/wp/v2/ci_event/' + id);
      expect([r.status, r.body.status]).toEqual([200, 'trash']);
    }
    for (const e of [past, off]) expect((await request.get(e.url, { maxRedirects: 0 })).status(), e.url).toBe(404); // in the Trash: its address is not found
    const says = `Deleting "${title}" permanently also deletes 3 sign-up records. This cannot be undone.`;
    // a REST permanent delete is sent to the confirmation
    const forced = await rest(page, 'DELETE', '/wp/v2/ci_event/' + off.id + '?force=true');
    expect([forced.status, forced.body.code]).toEqual([409, 'cic_event_guard']);
    expect(forced.body.message).toContain(says);
    expect((await signups(request, off.id)).rows.length).toBe(3);

    // the Trash list's Delete Permanently goes to the confirmation; Keep it keeps it
    await trashList(page);
    const row = page.locator('#the-list tr', { hasText: title });
    await row.hover();
    const del = row.locator('a.submitdelete', { hasText: 'Delete Permanently' });
    expect(await del.getAttribute('href')).toContain('delete=' + off.id);
    await del.click();
    await expect(page.getByText(says)).toBeVisible();
    await page.getByRole('link', { name: 'Keep it' }).click();
    await expect(page.locator('#the-list tr', { hasText: title })).toBeVisible();
    expect((await signups(request, off.id)).rows.length).toBe(3);

    // confirmed: the Event and every one of its sign-up records go
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=events&delete=' + off.id);
    await page.getByRole('button', { name: 'Delete permanently' }).click();
    await expect(page.locator('.notice').filter({ hasText: `Deleted “${title}” permanently, with 3 sign-up records.` })).toBeVisible();
    await expect(page.locator('#the-list tr', { hasText: title })).toHaveCount(0);
    const s = await signups(request, off.id);
    expect([s.gone, s.rows]).toEqual([true, []]);
    // the other Event's records are untouched
    expect((await signups(request, past.id)).rows.length).toBe(1);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('Empty Trash keeps an Event with sign-up records and says so; one without goes as WordPress deletes it', async ({ page, request }) => {
    const tag = uniq();
    const kept = await event(request, { title: 'Keep me ' + tag, date: day(-3), from: '10:00', to: '11:00' });
    await signups(request, kept.id, [{ login: 'student', status: 'confirmed' }]);
    const plain = await event(request, { title: 'Nobody came ' + tag, date: day(8), from: '10:00', to: '11:00' });
    await login(page, 'admin');
    for (const id of [kept.id, plain.id]) expect((await rest(page, 'DELETE', '/wp/v2/ci_event/' + id)).status).toBe(200);

    await trashList(page);
    const plainRow = page.locator('#the-list tr', { hasText: 'Nobody came ' + tag });
    await plainRow.hover();
    expect(await plainRow.locator('a.submitdelete', { hasText: 'Delete Permanently' }).getAttribute('href')).toContain('action=delete'); // WordPress's own
    await page.locator('#delete_all').first().click();
    // the sentence itself: WordPress adds a Dismiss button's text to the notice once its script has run
    await expect(page.locator('.notice > p').filter({ hasText: /^(1 Event with sign-up or review records was kept\. Delete it from its row to confirm\.|\d+ Events with sign-up or review records were kept\. Delete each one from its row to confirm\.)$/ })).toBeVisible();
    await expect(page.locator('#the-list tr', { hasText: 'Keep me ' + tag })).toBeVisible();
    await expect(page.locator('#the-list tr', { hasText: 'Nobody came ' + tag })).toHaveCount(0);
    expect((await rest(page, 'GET', '/wp/v2/ci_event/' + plain.id + '?context=edit')).status).toBe(404);
    expect((await signups(request, kept.id)).rows.length).toBe(1);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a bulk Delete Permanently deletes only Events in the Trash, keeps those with records, and a delete link of one goes to its confirmation', async ({ page, request }) => {
    const tag = uniq();
    const kept = await event(request, { title: 'Bulk keep ' + tag, date: day(-3), from: '10:00', to: '11:00' });
    await signups(request, kept.id, [{ login: 'student', status: 'confirmed' }, { login: 'student2', status: 'cancelled' }]);
    const plain = await event(request, { title: 'Bulk go ' + tag, date: day(9), from: '10:00', to: '11:00' });
    const live = await event(request, { title: 'Bulk live ' + tag, date: day(9), from: '12:00', to: '13:00' });
    await login(page, 'admin');
    for (const id of [kept.id, plain.id]) expect((await rest(page, 'DELETE', '/wp/v2/ci_event/' + id)).status).toBe(200);
    const pg = await rest(page, 'POST', '/wp/v2/pages', { title: 'Not an Event ' + tag, status: 'publish' });
    expect(pg.status).toBe(201);

    // WordPress's delete link for a trashed Event with records lands on the confirmation and deletes nothing
    await page.goto(`/wp-admin/post.php?post=${kept.id}&action=delete&_wpnonce=x`);
    expect(page.url()).toContain('delete=' + kept.id);
    await expect(page.getByText(`Deleting "Bulk keep ${tag}" permanently also deletes 2 sign-up records. This cannot be undone.`)).toBeVisible();
    expect((await signups(request, kept.id)).rows.length).toBe(2);

    // a crafted bulk request carrying a page and a Published Event among the Events: only the trashed ones are touched
    await trashList(page);
    const nonce = await page.locator('#posts-filter input[name="_wpnonce"]').inputValue();
    const ids = [kept.id, pg.body.id, live.id].map((i) => 'post[]=' + i).join('&');
    const crafted = await page.request.get(`/wp-admin/edit.php?post_type=ci_event&post_status=trash&action=delete&${ids}&_wpnonce=${nonce}`);
    // the plugin's own bulk handler answered it (events/lifecycle.php cic_event_kept_says()), not core's loop
    expect(crafted.status()).toBe(200);
    expect(await crafted.text()).toContain('1 Event with sign-up or review records was kept. Delete it from its row to confirm.');
    const pgNow = await rest(page, 'GET', '/wp/v2/pages/' + pg.body.id + '?context=edit');
    expect([pgNow.status, pgNow.body.status]).toEqual([200, 'publish']);
    const liveNow = await rest(page, 'GET', '/wp/v2/ci_event/' + live.id + '?context=edit');
    expect([liveNow.status, liveNow.body.status]).toEqual([200, 'publish']);
    expect((await request.get(live.url)).status()).toBe(200);
    expect((await signups(request, kept.id)).rows.length).toBe(2);
    expect((await rest(page, 'DELETE', '/wp/v2/pages/' + pg.body.id + '?force=true')).status).toBe(200); // tidy

    // the ordinary way: select both in the Trash list and Delete Permanently
    await trashList(page);
    for (const t of ['Bulk keep ' + tag, 'Bulk go ' + tag]) await page.locator('#the-list tr', { hasText: t }).locator('input[type="checkbox"]').check();
    await page.selectOption('#bulk-action-selector-top', 'delete');
    await page.locator('#doaction').click();
    await expect(page.locator('.notice').filter({ hasText: '1 Event with sign-up or review records was kept. Delete it from its row to confirm.' })).toBeVisible();
    await expect(page.locator('#the-list tr', { hasText: 'Bulk keep ' + tag })).toBeVisible();
    await expect(page.locator('#the-list tr', { hasText: 'Bulk go ' + tag })).toHaveCount(0);
    expect((await rest(page, 'GET', '/wp/v2/ci_event/' + plain.id + '?context=edit')).status).toBe(404);
    expect((await signups(request, kept.id)).rows.length).toBe(2);
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});

test.describe('Sign up on the Event page', () => {
  /** A signed-in browser of its own. */
  async function as(browser, baseURL, who) {
    const ctx = await browser.newContext({ baseURL });
    const page = await ctx.newPage();
    await login(page, who);
    return { ctx, page };
  }
  const workshop = (title, more = {}) => ({ title, date: day(4), from: '16:00', to: '17:00', loc: 'Room 145', type: 'workshops', ...more });
  const mount = (page) => page.locator('#view.ci-event [data-ev-signup]');
  const inList = (page, title) => page.locator('#view article.ev', { hasText: title }).first();

  test('a student signs up from the Event\'s page, sees it there, in the list and on the staff Sign-ups screen, and cancels from the page', async ({ browser, baseURL, page, request }) => {
    const title = 'Page sign-up ' + uniq();
    const e = await event(request, workshop(title));
    const u = await as(browser, baseURL, 'student');
    try {
      const errs = watchErrors(u.page);
      await u.page.goto(e.url);
      const btn = mount(u.page).locator('[data-action=ev-signup]');
      await expect(btn).toHaveText('Sign up');
      await expect(btn).toHaveAttribute('aria-pressed', 'false');
      await btn.click();
      await expect(btn).toHaveText('✓ Signed up');
      expect((await signups(request, e.id)).rows.map((r) => r.status)).toEqual(['confirmed']);

      await u.page.reload();
      await expect(btn).toHaveText('✓ Signed up');
      await expect(btn).toHaveAttribute('aria-pressed', 'true');
      await u.page.goto('/events/workshops/');
      await expect(inList(u.page, title).locator('[data-action=ev-signup]')).toHaveText('✓ Signed up');
      await login(page, 'admin');
      expect(await staffSees(page, title)).toEqual(['student@illinois.edu']);

      // cancelling from the page asks first, naming the Event
      await u.page.goto(e.url);
      let asked = '';
      u.page.once('dialog', (d) => { asked = d.message(); d.accept(); });
      await btn.click();
      await expect(btn).toHaveText('Sign up');
      expect(asked).toBe('Cancel your sign-up for ' + title + '?');
      expect((await signups(request, e.id)).rows.map((r) => r.status)).toEqual(['cancelled']);
      await u.page.reload();
      await expect(btn).toHaveText('Sign up');
      expect(errs).toEqual([]);
    } finally {
      await u.ctx.close();
    }
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a signed-out visitor sees what the list shows them, with accounts in preview and on for everyone, and no error', async ({ browser, baseURL, page, request }) => {
    const title = 'Signed out ' + uniq();
    const e = await event(request, workshop(title));
    const errs = watchErrors(page);
    page.on('console', (m) => { if (m.type() === 'error') errs.push(m.text()); });
    const signInLink = (loc) => loc.locator('a', { hasText: 'Sign in to sign up' });

    // accounts in preview (the test site's setting): neither the list nor the page offers anything
    await page.goto('/events/workshops/');
    await expect(inList(page, title)).toBeVisible();
    await expect(inList(page, title).locator('.ev-acts')).toHaveCount(0);
    await page.goto(e.url);
    await expect(page.locator('#view.ci-event h1')).toHaveText(title);
    await expect(mount(page)).toHaveCount(1);
    await expect(mount(page)).toBeEmpty();
    await expect(mount(page)).toBeHidden();

    // accounts on for everyone: both say Sign in to sign up, and come back here after signing in
    const admin = await as(browser, baseURL, 'admin');
    const setLive = async (on) => {
      await admin.page.goto('/wp-admin/admin.php?page=cic-settings&tab=accounts');
      await admin.page.locator('input[name="cic_acct[live]"]').setChecked(on);
      await Promise.all([admin.page.waitForNavigation(), admin.page.locator('form[action="options.php"] [type=submit]').first().click()]);
      await expect(admin.page.locator('input[name="cic_acct[live]"]')).toBeChecked({ checked: on });
    };
    try {
      await setLive(true);
      await page.goto('/events/workshops/');
      await expect(signInLink(inList(page, title))).toHaveCount(1);
      await page.goto(e.url);
      const link = signInLink(mount(page));
      await expect(link).toHaveCount(1);
      await expect(mount(page).locator('> *')).toHaveCount(1);
      expect(new URL(await link.getAttribute('href'), page.url()).searchParams.get('to')).toBe(page.url());
      await expect(mount(page).locator('[data-action=ev-signup]')).toHaveCount(0);
    } finally {
      await setLive(false);
      await admin.ctx.close();
    }
    expect(errs).toEqual([]);
  });

  test('a Cancelled, a Past and a sign-up-off Event\'s page has no button', async ({ browser, baseURL, request }) => {
    const tag = uniq();
    const off = await event(request, workshop('Called off ' + tag));
    expect(await cancel(request, off.id)).toEqual({ mailed: 0 });
    const past = await event(request, workshop('Gone by ' + tag, { date: day(-2) }));
    const closed = await event(request, workshop('No sign-up ' + tag, { signup: '0' }));
    const open = await event(request, workshop('Open ' + tag));
    const u = await as(browser, baseURL, 'student');
    try {
      await u.page.goto(open.url); // the same account sees a button where sign-up is open
      await expect(mount(u.page).locator('[data-action=ev-signup]')).toHaveText('Sign up');
      for (const e of [off, past, closed]) {
        const res = await u.page.goto(e.url);
        expect(res.status(), e.url).toBe(200);
        await expect(u.page.locator('#view.ci-event h1')).toBeVisible();
        await expect(u.page.locator('[data-ev-signup]'), e.url).toHaveCount(0);
        await expect(u.page.locator('[data-action=ev-signup]'), e.url).toHaveCount(0);
      }
    } finally {
      await u.ctx.close();
    }
  });
});

test.describe('Changing an Event people signed up for', () => {
  const MOVE_BUSY = 'The time and place were not changed, because people were signing up for this Event at that moment. Its other details were saved. Save again to change the time or place.';
  /** A signed-in browser of its own. */
  async function as(browser, baseURL, who) {
    const ctx = await browser.newContext({ baseURL });
    const p = await ctx.newPage();
    await login(p, who);
    return { ctx, page: p };
  }
  /** The block editor for an Event, with the Details box showing. */
  async function openDetails(page, id) {
    await page.goto('/wp-admin/post.php?post=' + id + '&action=edit');
    await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getCurrentPostId());
    await page.evaluate(() => { const p = wp.data.dispatch('core/preferences'); p && p.set('core/edit-post', 'welcomeGuide', false); });
    if (!(await page.locator('#cic-ev-date').isVisible())) {
      // newer editors fold the boxes into a pane below the content; its toggle sits under the resize handle, so use the keyboard
      await page.getByRole('button', { name: /Meta Boxes/ }).first().focus();
      await page.keyboard.press('Enter');
    }
    await expect(page.locator('#cic-ev-date')).toBeVisible();
  }
  /** Press Save (or Update) and wait for the editor's save and the Details box's save after it. */
  async function save(page) {
    await page.locator('.editor-header, .edit-post-header').getByRole('button', { name: /^(Update|Save)$/ }).click();
    await page.waitForFunction(() => !wp.data.select('core/editor').isSavingPost() && !wp.data.select('core/edit-post').isSavingMetaBoxes());
  }
  const row = async (request, key) => (await (await request.get('/wp-json/ci/v1/events')).json()).find((x) => x.id === key);
  const workshop = (title, more = {}) => ({ title, date: day(5), from: '16:00', to: '17:00', loc: 'Room 145', type: 'workshops', ...more });

  test('moving the start to another day in the editor tells the person, moves their sign-up and the address', async ({ browser, baseURL, page, request }) => {
    const title = 'Moved ' + uniq();
    const e = await event(request, workshop(title));
    await signups(request, e.id, [{ login: 'student', status: 'confirmed' }]);
    await clearMail(request);
    await login(page, 'admin');
    await openDetails(page, e.id);
    await expect(page.locator('#cic_event_details .notice-info')).toHaveText('1 person is signed up and will be emailed about a change of time or place.');
    await page.fill('#cic-ev-date', day(8));
    await save(page);
    await expect(page.locator(ERROR_NOTICE)).toHaveCount(0);

    // one email (the editor's own save and the Details box's are one change), with the new time and the old
    const out = await sent(request, 'Changed: ' + title);
    expect(out.map((m) => m.to)).toEqual(['student@illinois.edu']);
    const msg = out[0].message;
    expect(msg).toContain(dayName(day(8)));
    expect(msg).toContain('Before:');
    expect(msg.indexOf(dayName(day(8)))).toBeLessThan(msg.indexOf('Before:'));
    expect(msg.indexOf('Before:')).toBeLessThan(msg.indexOf(dayName(day(5))));

    // the Event and its address moved; the old address arrives at the new one
    const now = await row(request, e.key);
    expect(now.date).toBe(day(8));
    expect(now.url).not.toBe(e.url);
    const old = await request.get(e.url, { maxRedirects: 0 });
    expect([old.status(), old.headers().location]).toEqual([301, now.url]);
    expect((await request.get(now.url)).status()).toBe(200);

    // the sign-up moved with it: the student's account shows the new day, and staff still see them
    const u = await as(browser, baseURL, 'student');
    try {
      const mine = (await account(u.page)).filter((s) => s.title === title);
      expect(mine.length).toBe(1);
      expect(mine[0].when).toContain(dayName(day(8)));
    } finally {
      await u.ctx.close();
    }
    expect(await staffSees(page, title)).toEqual(['student@illinois.edu']);
    expect((await signups(request, e.id)).rows.map((r) => r.status)).toEqual(['confirmed']);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a new title emails nobody but shows in the account; a new place emails once, naming the old; the same place re-spaced emails nobody', async ({ browser, baseURL, request }) => {
    const title = 'Renamed ' + uniq();
    const e = await event(request, workshop(title));
    await signups(request, e.id, [{ login: 'student', status: 'confirmed' }]);
    await clearMail(request);
    const renamed = title + ' (new name)';
    await event(request, { id: e.id, title: renamed });
    await runCron(request, 'cic_acct_mailq');
    expect((await mail(request)).filter((m) => m.subject.startsWith('Changed:'))).toEqual([]);
    const u = await as(browser, baseURL, 'student');
    try {
      const mine = (await account(u.page)).filter((s) => s.title.startsWith(title));
      expect(mine.map((s) => s.title)).toEqual([renamed]);

      await event(request, { id: e.id, loc: 'Room 200' });
      const out = await sent(request, 'Changed: ' + renamed);
      expect(out.map((m) => m.to)).toEqual(['student@illinois.edu']);
      expect(out[0].message).toContain('Room 200');
      expect(out[0].message.indexOf('Before:')).toBeLessThan(out[0].message.indexOf('Room 145'));
      expect((await account(u.page)).find((s) => s.title === renamed).loc).toBe('Room 200');

      await clearMail(request);
      await event(request, { id: e.id, loc: '  Room 200 ' });
      expect(await sent(request, 'Changed: ' + renamed)).toEqual([]);
    } finally {
      await u.ctx.close();
    }
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('raising the limit moves the next person off the waitlist and sends them the usual email', async ({ request }) => {
    const title = 'Room for one ' + uniq();
    const e = await event(request, workshop(title, { cap: '1' }));
    await signups(request, e.id, [{ login: 'student', status: 'confirmed' }, { login: 'student2', status: 'waitlist' }]);
    await clearMail(request);
    await event(request, { id: e.id, cap: '2' });
    expect((await signups(request, e.id)).rows.map((r) => r.status)).toEqual(['confirmed', 'confirmed']);
    expect((await sent(request, 'You’re in: ' + title)).map((m) => m.to)).toEqual(['student2@illinois.edu']);
    expect(await sent(request, 'Changed: ' + title)).toEqual([]);
    // lowering it again removes nobody
    await event(request, { id: e.id, cap: '1' });
    expect((await signups(request, e.id)).rows.map((r) => r.status)).toEqual(['confirmed', 'confirmed']);
  });

  test('a full Event puts the next person on the waitlist, and a cancel moves them up and tells them', async ({ browser, baseURL, request }) => {
    const title = 'Full ' + uniq();
    const e = await event(request, workshop(title, { cap: '1' }));
    const start = (await signups(request, e.id)).start;
    const a = await as(browser, baseURL, 'student');
    const b = await as(browser, baseURL, 'student2');
    const signUp = async (u, more = {}) => {
      const r = await u.page.request.post('/wp-json/ci/v1/signups', { headers: { 'X-WP-Nonce': await restNonce(u.page) }, data: { key: e.key, ts: start, ...more } });
      expect(r.ok(), await r.text()).toBe(true);
      return (await r.json()).list.find((x) => x.key === e.key && x.ts === start);
    };
    try {
      await clearMail(request);
      expect((await signUp(a)).status).toBe('confirmed');
      const queued = await signUp(b);
      expect([queued.status, queued.position]).toEqual(['waitlist', 1]);
      expect((await sent(request, 'You’re signed up: ' + title)).map((m) => m.to)).toEqual(['student@illinois.edu']);
      const told = await sent(request, 'Waitlist: ' + title);
      expect(told.map((m) => m.to)).toEqual(['student2@illinois.edu']);
      expect(told[0].message).toContain('you’re number 1 on the waitlist');

      await clearMail(request);
      expect(await signUp(a, { cancel: 1 })).toBeUndefined(); // gone from their list
      expect((await signups(request, e.id)).rows.map((r) => r.status).sort()).toEqual(['cancelled', 'confirmed']);
      expect((await signUp(b, { cancel: 0 })).status).toBe('confirmed'); // signing up again changes nothing
      expect((await sent(request, 'You’re in: ' + title)).map((m) => m.to)).toEqual(['student2@illinois.edu']);
      expect(await sent(request, 'You’re signed up: ' + title)).toEqual([]);
    } finally {
      await signUp(b, { cancel: 1 }).catch(() => {});
      await a.ctx.close();
      await b.ctx.close();
    }
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('turning sign-up off while people are signed up is refused; the form keeps what was typed and the Event keeps sign-up', async ({ page, request }) => {
    const title = 'Keep sign-up ' + uniq();
    const e = await event(request, workshop(title));
    await signups(request, e.id, [{ login: 'student', status: 'confirmed' }]);
    const why = 'People are signed up, so sign-up cannot be turned off. Cancel the Event instead, or leave sign-up on.';
    await login(page, 'admin');
    await openDetails(page, e.id);
    await page.uncheck('input[name="cic_ev[signup]"]');
    await save(page);
    await expect(page.locator(NOTICE).filter({ hasText: why })).toBeVisible();
    expect(await page.evaluate(() => wp.data.select('core/editor').getEditedPostAttribute('status'))).toBe('publish');
    // after a reload: still told, the box shows sign-up unticked as typed (P12), and what is stored still takes sign-ups
    await openDetails(page, e.id);
    await expect(page.locator('#cic_event_details')).toContainText(why);
    await expect(page.locator('input[name="cic_ev[signup]"]')).not.toBeChecked();
    const now = await row(request, e.key);
    expect(now && now.signup).toBe(true);
    expect((await request.get(e.url)).status()).toBe(200);
    expect((await signups(request, e.id)).rows.map((r) => r.status)).toEqual(['confirmed']);
  });

  test('the Details box links to the Event’s own sign-ups, with how many signed up; a Draft has no link', async ({ page, request }) => {
    const title = 'Linked ' + uniq();
    const e = await event(request, workshop(title));
    await signups(request, e.id, [{ login: 'student', status: 'confirmed' }, { login: 'student2', status: 'waitlist' }]);
    await login(page, 'admin');
    await openDetails(page, e.id);
    const link = page.locator('#cic_event_details').getByRole('link', { name: 'Sign-ups and check-in (1 signed up)' });
    await expect(link).toHaveAttribute('href', /page=cic-events&tab=signups&key=[^&]+&ts=\d+$/);
    await page.goto(await link.getAttribute('href'));
    await expect(page.locator('#wpbody-content')).toContainText(title);
    const draft = await event(request, workshop('Linked draft ' + uniq(), { status: 'draft' }));
    await openDetails(page, draft.id);
    await expect(page.locator('#cic_event_details').getByRole('link', { name: /^Sign-ups and check-in/ })).toHaveCount(0);
  });

  test('a change of time or place to a Draft, a Past or a Cancelled Event emails nobody', async ({ request }) => {
    const tag = uniq();
    const draft = await event(request, workshop('Draft ' + tag, { status: 'draft' }));
    const past = await event(request, workshop('Past ' + tag, { date: day(-2) }));
    const off = await event(request, workshop('Off ' + tag));
    for (const e of [draft, past, off]) await signups(request, e.id, [{ login: 'student', status: 'confirmed' }, { login: 'student2', status: 'waitlist' }]);
    expect(await cancel(request, off.id)).toEqual({ mailed: 2 });
    await runCron(request, 'cic_acct_mailq'); // the Cancelled emails go now, before the mail is cleared
    // a live row on the Cancelled Event as well, so only its being Cancelled keeps the email from going
    await signups(request, off.id, [{ login: 'student3', status: 'confirmed' }]);
    await clearMail(request);
    await event(request, { id: draft.id, date: day(9), loc: 'Somewhere else' });
    await event(request, { id: past.id, from: '09:00', to: '10:00', loc: 'Somewhere else' });
    await event(request, { id: off.id, date: day(9), loc: 'Somewhere else' });
    await runCron(request, 'cic_acct_mailq');
    expect((await mail(request)).filter((m) => m.subject.includes(tag))).toEqual([]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('a Past Event people were signed up for cannot be given a date to come, also by way of a Draft; one nobody is signed up for can', async ({ request }) => {
    const tag = uniq();
    const I1 = 'This Event has passed and people were signed up for it. Make a new Event for the new date.';
    const held = await event(request, workshop('Ran before ' + tag, { date: day(-3) }));
    const free = await event(request, workshop('Ran before, nobody now ' + tag, { date: day(-3) }));
    const seeded = (await signups(request, held.id, [{ login: 'student', status: 'confirmed' }, { login: 'student2', status: 'waitlist' }])).all;
    await signups(request, free.id, [{ login: 'student3', status: 'cancelled' }]); // someone who left holds nothing
    await clearMail(request);
    const save = async (body) => (await (await request.post('/wp-json/ci-e2e/v1/event', { data: body })).json()).error;

    // refused: the date, the rows and the lists stay as they were, and nobody is emailed
    expect(await save({ id: held.id, date: day(6), loc: 'Room 9' })).toBe('The Details were not saved: ' + I1 + ' The Event is still Published with the details it had.');
    let s = await signups(request, held.id);
    expect(s.all).toEqual(seeded);
    expect(s.start).toBe(seeded[0].ts);
    expect(await listed(request)).not.toContain(held.key);
    // the same through a Draft (a Past Event may leave Published): the Draft keeps its past date
    expect(await save({ id: held.id, status: 'draft' })).toBe('');
    expect(await save({ id: held.id, date: day(6) })).toBe('The Details were not saved: ' + I1);
    s = await signups(request, held.id);
    expect([s.start, s.all]).toEqual([seeded[0].ts, seeded]);
    // a change on its own past day still goes through
    expect(await save({ id: held.id, date: day(-3), from: '09:00', to: '10:00' })).toBe('');

    // allowed without live sign-ups: it is upcoming again and listed
    expect(await save({ id: free.id, date: day(6) })).toBe('');
    expect(await listed(request)).toContain(free.key);
    expect((await signups(request, free.id)).rows.map((r) => r.status)).toEqual(['cancelled']);

    await runCron(request, 'cic_acct_mailq');
    expect((await mail(request)).filter((m) => m.subject.includes(tag))).toEqual([]);
    expect(await ourPhpErrors(request)).toEqual([]);
  });

  test('when the sign-ups cannot be moved, the time is put back, staff are told and nobody is emailed', async ({ page, request }) => {
    test.setTimeout(120000);
    const title = 'Busy ' + uniq();
    const e = await event(request, workshop(title));
    await signups(request, e.id, [{ login: 'student', status: 'confirmed' }]);
    await clearMail(request);
    // someone is signing up at the Event's start for longer than the save waits for it (twice 10 s)
    const hold = request.post('/wp-json/ci-e2e/v1/event-hold', { data: { id: e.id, seconds: 30 }, timeout: 60000 });
    await expect.poll(async () => (await (await request.get('/wp-json/ci-e2e/v1/event-hold?id=' + e.id)).json()).held).toBe(true);
    const r = await request.post('/wp-json/ci-e2e/v1/event', { data: { id: e.id, date: day(8), loc: 'Room 300', desc: 'Bring a pen.' }, timeout: 60000 });
    expect((await r.json()).error).toBe(MOVE_BUSY);
    expect((await (await hold).json()).held).toBe(true);

    // the time and place it had, at the address it had; the other details saved; the sign-up where it was; nobody emailed
    const now = await row(request, e.key);
    expect([now.date, now.time, now.loc, now.desc, now.url]).toEqual([day(5), '4–5 pm', 'Room 145', 'Bring a pen.', e.url]);
    expect((await request.get(e.url, { maxRedirects: 0 })).status()).toBe(200);
    expect((await signups(request, e.id)).rows.map((r) => r.status)).toEqual(['confirmed']);
    await runCron(request, 'cic_acct_mailq');
    expect((await mail(request)).filter((m) => m.subject.includes(title))).toEqual([]);
    // staff see why in the Details box, with what they typed, and saving again goes through
    await login(page, 'admin');
    await openDetails(page, e.id);
    await expect(page.locator('#cic_event_details .notice-error')).toHaveText(MOVE_BUSY);
    await expect(page.locator('#cic-ev-date')).toHaveValue(day(8));
    await save(page);
    await expect.poll(async () => (await row(request, e.key)).date).toBe(day(8));
    expect((await sent(request, 'Changed: ' + title)).map((m) => m.to)).toEqual(['student@illinois.edu']);
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});

test.describe('Cancelling from All events', () => {
  test('the confirmation names the Event and the people; both are emailed once, the Event leaves the lists and keeps its page', async ({ browser, baseURL, page, request }) => {
    const title = 'Called off from the list ' + uniq();
    const e = await event(request, { title, date: day(6), from: '16:00', to: '17:00', loc: 'Room 145', type: 'workshops' });
    const keptTitle = 'Still on ' + uniq();
    await event(request, { title: keptTitle, date: day(6), from: '18:00', to: '19:00', type: 'workshops' }); // the list's control
    await signups(request, e.id, [{ login: 'student', status: 'confirmed' }, { login: 'student2', status: 'waitlist' }]);
    await clearMail(request);
    await login(page, 'admin');
    await (await rowIn(page, 'upcoming', title)).getByRole('link', { name: 'Cancel', exact: true }).click();
    await expect(page.locator('h2')).toHaveText('Cancel ' + title + '?');
    await expect(page.locator('.cic-tabbody strong').first()).toHaveText(title);
    await expect(page.getByText('Cancelling emails 2 people who are signed up or on the waitlist. This cannot be undone once they are emailed.')).toBeVisible();
    const form = page.locator('form[action*="admin-post.php"]');
    const again = { action: 'cic_event_cancel', id: String(e.id), _wpnonce: await form.locator('input[name="_wpnonce"]').inputValue() };
    await page.getByRole('button', { name: 'Cancel this Event' }).click();
    await expect(page.locator('.notice-success')).toHaveText('Cancelled. 2 people were emailed.');

    const out = await sent(request, 'Cancelled: ' + title);
    expect(out.map((m) => m.to).sort()).toEqual(['student2@illinois.edu', 'student@illinois.edu']);

    // the confirmation sent again: nothing changes, nobody is emailed, and staff are told
    await clearMail(request);
    expect((await page.request.post('/wp-admin/admin-post.php', { form: again, maxRedirects: 0 })).status()).toBe(302); // the notice waits for the next page
    expect(await sent(request, 'Cancelled: ' + title)).toEqual([]);
    expect((await signups(request, e.id)).mailed).toBe(2);
    await page.goto('/wp-admin/admin.php?page=cic-events&tab=events&view=cancelled');
    await expect(page.locator('.notice-error')).toHaveText('This Event is already Cancelled. 2 people were emailed.');

    // All events › Cancelled lists it, with no Restore (people were told)
    const r = await rowIn(page, 'cancelled', title);
    await expect(r.locator('td:nth-child(4)')).toHaveText('Cancelled');
    await expect(r.getByRole('button', { name: 'Restore' })).toHaveCount(0);
    await expect(r.getByRole('link', { name: 'Cancel', exact: true })).toHaveCount(0);

    // its page says Cancelled and offers no sign-up; it is on no list; the student's account no longer lists it
    expect(await listed(request)).not.toContain(e.key);
    const u = await (async () => { const ctx = await browser.newContext({ baseURL }); const p = await ctx.newPage(); await login(p, 'student'); return { ctx, page: p }; })();
    try {
      const res = await u.page.goto(e.url);
      expect(res.status()).toBe(200);
      await expect(u.page.locator('#view .ev-cancelled')).toHaveText('Cancelled');
      await expect(u.page.locator('[data-action=ev-signup]')).toHaveCount(0);
      await u.page.goto('/events/workshops/');
      await expect(u.page.locator('#view article.ev', { hasText: keptTitle }).first()).toBeVisible();
      await expect(u.page.locator('#view article.ev', { hasText: title })).toHaveCount(0);
      expect((await account(u.page)).map((s) => s.title)).not.toContain(title);
    } finally {
      await u.ctx.close();
    }
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});

test.describe('Sign-ups follow the Event itself', () => {
  const workshop = (title, more = {}) => ({ title, date: day(5), from: '16:00', to: '17:00', loc: 'Room 145', type: 'workshops', ...more });

  test('a sign-up is decided by the Event, not by a list cached before it was cancelled or moved', async ({ browser, baseURL, request }) => {
    const tag = uniq();
    const gone = await event(request, workshop('Stale cancel ' + tag));
    const moved = await event(request, workshop('Stale move ' + tag));
    const cache = (await (await request.get('/wp-json/ci-e2e/v1/events-cache')).json()).rows;
    const was = { gone: cache.find((x) => x.id === gone.key), moved: cache.find((x) => x.id === moved.key) };
    expect(was.gone && was.moved).toBeTruthy();
    expect(await cancel(request, gone.id)).toEqual({ mailed: 0 });
    await event(request, { id: moved.id, date: day(6) });
    const start = (await signups(request, moved.id)).start;
    expect(start).not.toBe(was.moved.ts);
    // a page view that began building the list before those saves stores it after them
    await request.post('/wp-json/ci-e2e/v1/events-cache', { data: { rows: cache } });
    expect(await listed(request)).toContain(gone.key);

    const ctx = await browser.newContext({ baseURL });
    const u = await ctx.newPage();
    try {
      await login(u, 'student3');
      const h = { 'X-WP-Nonce': await restNonce(u) };
      const signUp = (key, ts, more = {}) => u.request.post('/wp-json/ci/v1/signups', { headers: h, data: { key, ts, ...more } });
      // the Cancelled Event, and the start the other Event moved from, take nobody
      for (const [key, ts] of [[gone.key, was.gone.ts], [moved.key, was.moved.ts]]) {
        const r = await signUp(key, ts);
        expect([r.status(), (await r.json()).message]).toEqual([404, 'That event isn’t open for sign-up.']);
      }
      expect((await signups(request, gone.id)).rows).toEqual([]);
      expect((await signups(request, moved.id)).rows).toEqual([]);
      // the Event's own start does
      expect((await signUp(moved.key, start)).ok()).toBe(true);
      expect((await signups(request, moved.id)).all.map((r) => [r.status, r.ts])).toEqual([['confirmed', start]]);
      await signUp(moved.key, start, { cancel: 1 });
    } finally {
      await ctx.close();
      await event(request, { id: moved.id }); // a save clears the stale list
    }
    expect(await listed(request)).not.toContain(gone.key);
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});

test.describe('The day before', () => {
  const TEST_EVENT = 'Test event (only you can see this)';
  const workshop = (title, more = {}) => ({ title, date: day(1), from: '16:00', to: '17:00', loc: 'Room 145', type: 'workshops', ...more });
  /** Run the day-before reminder now, with the Accounts "Event reminders" setting on (or off) for the run only. */
  const remind = async (request, on = true) => {
    const r = await request.post('/wp-json/ci-e2e/v1/signup-reminders', { data: { on } });
    expect(r.ok(), await r.text()).toBeTruthy();
    return (await r.json()).was;
  };
  /** Who each subject went to, after sending the queue. */
  async function told(request, subjects) {
    await runCron(request, 'cic_acct_mailq');
    const all = await mail(request);
    return Object.fromEntries(subjects.map((s) => [s, all.filter((m) => m.subject === s).map((m) => m.to).sort()]));
  }

  test('confirmed people of a Published Event at its start are reminded once; a Cancelled or Draft Event and a start it moved from are not', async ({ request }) => {
    const tag = uniq();
    const pub = await event(request, workshop('Tomorrow ' + tag));
    const off = await event(request, workshop('Tomorrow, cancelled ' + tag));
    const draft = await event(request, workshop('Tomorrow, a Draft ' + tag, { status: 'draft' }));
    const moved = await event(request, workshop('Tomorrow, moved ' + tag, { from: '10:00', to: '11:00' }));
    const before = (await signups(request, moved.id)).start;
    expect(await event(request, { id: moved.id, from: '15:00', to: '16:00' })).toBeTruthy(); // nobody signed up yet: nothing moves
    const after = (await signups(request, moved.id)).start;
    expect(after).toBe(before + 5 * 3600);

    await signups(request, pub.id, [{ login: 'student', status: 'confirmed' }, { login: 'student2', status: 'waitlist' }, { login: 'student3', status: 'cancelled' }]);
    expect(await cancel(request, off.id)).toEqual({ mailed: 0 });
    await signups(request, off.id, [{ login: 'student', status: 'confirmed' }]); // a live row all the same
    await signups(request, draft.id, [{ login: 'student', status: 'confirmed' }]);
    // one at the Event's start, and a stray one at the start it moved from
    await signups(request, moved.id, [{ login: 'student2', status: 'confirmed' }, { login: 'student3', status: 'confirmed', ts: before }]);
    const testRow = (status) => request.post('/wp-json/ci-e2e/v1/event-signups', { data: { test: true, rows: [{ login: 'student3', status, ts: before }] } });
    expect((await testRow('confirmed')).ok()).toBe(true);
    const subjects = [pub, off, draft, moved].map((e, i) => 'Tomorrow: ' + ['Tomorrow ', 'Tomorrow, cancelled ', 'Tomorrow, a Draft ', 'Tomorrow, moved '][i] + tag);
    subjects.push('Tomorrow: ' + TEST_EVENT);
    const none = Object.fromEntries(subjects.map((s) => [s, []]));
    try {
      // with the setting off, nobody; and the setting is put back after each run
      await clearMail(request);
      const was = await remind(request, false);
      expect(await told(request, subjects)).toEqual(none);
      expect(await remind(request, true)).toBe(was);
      expect(await told(request, subjects)).toEqual({
        ...none,
        [subjects[0]]: ['student@illinois.edu'],
        [subjects[3]]: ['student2@illinois.edu'],
        [subjects[4]]: ['student3@illinois.edu'],
      });
      // the reminded rows are marked; the others are left as they were (an Event published again still reminds)
      expect((await signups(request, pub.id)).all.map((r) => [r.status, r.reminded])).toEqual([['confirmed', 1], ['waitlist', 0], ['cancelled', 0]]);
      expect((await signups(request, off.id)).all.map((r) => [r.status, r.reminded])).toEqual([['confirmed', 0]]);
      expect((await signups(request, draft.id)).all.map((r) => [r.status, r.reminded])).toEqual([['confirmed', 0]]);
      expect((await signups(request, moved.id)).all.map((r) => [r.ts, r.reminded])).toEqual([[after, 1], [before, 0]]);

      // a second run reminds nobody
      await clearMail(request);
      expect(await remind(request, true)).toBe(was);
      expect(await told(request, subjects)).toEqual(none);
    } finally {
      await testRow('cancelled'); // the test event's row goes, so no account lists it
    }
    expect(await ourPhpErrors(request)).toEqual([]);
  });
});
