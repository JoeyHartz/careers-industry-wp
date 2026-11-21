// Sign-ups for Events created on the site, and what happens to them when staff change or cancel the Event (phase 2).
// Each test makes its own Events through the test helper (the Details box's own save) and writes its sign-up rows with
// /event-signups, so no confirmation email is sent and accounts need no approval.
const { test, expect } = require('@playwright/test');
const { login, mail, clearMail, runCron, ourPhpErrors } = require('../helpers');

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
