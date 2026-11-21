// Sign-ups for Events created on the site, and what happens to them when staff change or cancel the Event (phase 2).
// Each test makes its own Events through the test helper (the Details box's own save) and writes its sign-up rows with
// /event-signups, so no confirmation email is sent and accounts need no approval.
const { test, expect } = require('@playwright/test');
const { login, mail, clearMail, runCron, ourPhpErrors, watchErrors } = require('../helpers');

/** A date n days from today, in Chicago, as YYYY-MM-DD. */
const day = (n) => {
  const [y, m, d] = new Date().toLocaleDateString('en-CA', { timeZone: 'America/Chicago' }).split('-').map(Number);
  return new Date(Date.UTC(y, m - 1, d + n)).toISOString().slice(0, 10);
};
const uniq = () => Date.now().toString(36) + Math.random().toString(36).slice(2, 6);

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
    const rnonce = await page.locator('table.widefat tbody tr').filter({ hasText: title }).locator('input[name="_wpnonce"]').inputValue();
    const rget = await page.request.get(`/wp-admin/admin-post.php?action=cic_event_restore&id=${e.id}&_wpnonce=${rnonce}`, { maxRedirects: 0 });
    expect(rget.status()).toBe(405);
    expect((await signups(request, e.id)).cancelled).toBe(true);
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
    const nonce = (await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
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
    const e = await event(request, { title, date: day(5), from: '16:00', to: '17:00', loc: 'Room 2' });
    await signups(request, e.id, [{ login: 'student', status: 'confirmed' }, { login: 'student2', status: 'waitlist' }]);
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
    const notice = page.locator('.components-notice, .components-snackbar').filter({ hasText: P5(2) });
    await page.evaluate(() => { wp.data.dispatch('core/notices').removeNotice('cic-event-refused'); wp.data.dispatch('core/editor').editPost({ status: 'draft' }); return wp.data.dispatch('core/editor').savePost(); });
    await saved(page);
    await expect(notice.first()).toBeVisible();
    await page.evaluate(() => wp.data.dispatch('core/notices').removeNotice('editor-save'));
    await expect(notice).toHaveCount(0);
    await page.evaluate((d) => { wp.data.dispatch('core/editor').editPost({ status: 'publish', date: d }); return wp.data.dispatch('core/editor').savePost(); }, future);
    await saved(page);
    await expect(notice.first()).toBeVisible();
    await page.evaluate(() => { wp.data.dispatch('core/notices').removeNotice('editor-save'); wp.data.dispatch('core/editor').editPost({ status: 'publish', date: null }); });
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
    const told = page.locator('.components-notice, .components-snackbar, .notice').filter({ hasText: P5(2) });
    await Promise.race([told.first().waitFor(), confirm.waitFor().then(() => confirm.click()).catch(() => {})]);
    await expect(told.first()).toBeVisible();
    if (page.url().includes('page=cic-events')) await expect(page.locator('.notice-error').filter({ hasText: `“${title}” was not moved to the Trash. ${P5(2)}` })).toBeVisible();

    expect(boxSaves).toEqual([]);

    // nothing changed: Published, the same date, its page served, still listed, both sign-ups kept
    now = (await rest(page, 'GET', '/wp/v2/ci_event/' + e.id + '?context=edit')).body;
    expect([now.status, now.date_gmt]).toEqual(['publish', before.date_gmt]);
    expect((await request.get(e.url)).status()).toBe(200);
    expect(await listed(request)).toContain(e.key);
    const rows = (await signups(request, e.id)).rows; // (no limit: the save outside REST moved the waitlisted person up, P4)
    expect(rows.length).toBe(2);
    expect(rows.every((r) => ['confirmed', 'waitlist'].includes(r.status))).toBe(true);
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
    await expect(page.locator('.notice').filter({ hasText: /^(1 Event with sign-up records was kept\. Delete it from its row to confirm\.|\d+ Events with sign-up records were kept\. Delete each one from its row to confirm\.)$/ })).toBeVisible();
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
    await page.request.get(`/wp-admin/edit.php?post_type=ci_event&post_status=trash&action=delete&${ids}&_wpnonce=${nonce}`);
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
    await expect(page.locator('.notice').filter({ hasText: '1 Event with sign-up records was kept. Delete it from its row to confirm.' })).toBeVisible();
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

  test('a student signs up from the Event\'s page, sees it there and in the list, and cancels from the page', async ({ browser, baseURL, request }) => {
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
