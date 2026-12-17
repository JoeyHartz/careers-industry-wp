// The account page's tabs for an Administrator (account dashboard phase 2): Recent inquiries on Advising & inquiries lists
// the New ones first, oldest first, with a New pill and Home's New Inquiries number; To review's partner labels read
// "Employer Partner"; an Event whose sign-ups were all cancelled leaves Event sign-ups. Serial: the tests share the
// inquiries this spec makes, which inq-reset removes at the start and the end.
const { test, expect } = require('@playwright/test');
const { login, day, uniq, ourPhpErrors } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const HOME = '/wp-admin/admin.php?page=cic-collections';

test.beforeAll(async ({ request }) => {
  await request.post(R + 'inq-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'inq-reset'); // the inquiries this spec made
});

/** Open the account page on a tab and wait for the dashboard's data. */
async function openTab(page, tab) {
  const data = page.waitForResponse((x) => decodeURIComponent(x.url()).includes('ci/v1/me/admin'));
  await page.goto('/account/#' + tab);
  expect((await data).ok()).toBe(true);
}

/** Make a test inquiry; returns its id. */
async function inquiry(request, title, status, ago) {
  const r = await request.post(R + 'inq-make', { data: { title: 'E2E Inquiry Account ' + title, status, ago } });
  expect(r.ok(), await r.text()).toBeTruthy();
  return (await r.json()).id;
}

test('Recent inquiries: New ones first, oldest first, each with a New pill, under Home’s New Inquiries number', async ({ page, request }) => {
  const ids = {
    oldest: await inquiry(request, 'oldest', 'new', 400),
    middle: await inquiry(request, 'middle & "quoted" <b>bold</b>', 'new', 300),
    newest: await inquiry(request, 'newest', 'new', 200),
    answered: await inquiry(request, 'answered', 'replied', -1), // dated tomorrow, so it is the newest answered one on any site
  };
  await login(page, 'admin');
  await page.goto(HOME);
  const card = page.locator('.cic-card', { has: page.locator('b', { hasText: /^New Inquiries$/ }) });
  const n = Number((await card.locator('.n').innerText()).trim());
  expect(n, 'New Inquiries on Home').toBeGreaterThanOrEqual(3);

  await openTab(page, 'advising');
  const sec = page.locator('section.ac-sec', { has: page.getByRole('heading', { name: 'Recent inquiries' }) });
  await expect(sec.locator('> p.muted').first()).toHaveText(n + ' not answered yet. Replies go by email; these open the full message.');
  const rows = sec.locator('.ac-item');
  const titles = (await rows.locator('h3').allInnerTexts()).map((t) => t.trim());
  expect(titles.slice(0, 3)).toEqual(['E2E Inquiry Account oldest', 'E2E Inquiry Account middle & "quoted" <b>bold</b>', 'E2E Inquiry Account newest']);
  await expect(rows.nth(1).locator('h3 b')).toHaveCount(0); // the title's markup shows as text

  // every row with a New pill comes before every row without one
  const pills = [];
  for (let i = 0; i < titles.length; i++) pills.push(await rows.nth(i).locator('.ac-pill.pending', { hasText: /^New$/ }).count());
  expect(pills.slice(0, 3)).toEqual([1, 1, 1]);
  expect(pills.join('')).toMatch(/^1*0*$/);
  expect(pills.filter(Boolean).length).toBe(Math.min(n, 8));

  if (n < 8) { // on a fresh site there are fewer than 8 New inquiries, so answered ones fill the list, newest first
    const answered = rows.filter({ has: page.locator('h3', { hasText: /^E2E Inquiry Account answered$/ }) });
    await expect(answered).toHaveCount(1);
    await expect(answered.locator('.ac-pill')).toHaveCount(0);
    expect(titles.indexOf('E2E Inquiry Account answered')).toBe(n); // the newest answered one comes straight after the New ones
  }

  const open = sec.getByRole('link', { name: 'Open E2E Inquiry Account middle & "quoted" <b>bold</b>', exact: true });
  await expect(open).toHaveText('Open');
  await expect(open).toHaveAttribute('href', new RegExp('post\\.php\\?post=' + ids.middle + '&action=edit$'));
  expect(await ourPhpErrors(request)).toEqual([]);
});

test('To review: a new Employer Partner account reads "Employer Partner", with a capital P', async ({ page, request }) => {
  const on = await request.post(R + 'pending-account?login=employer5&on=1');
  expect(on.ok(), await on.text()).toBeTruthy();
  try {
    await login(page, 'admin');
    await openTab(page, 'review');
    const row = page.locator('.ac-item', { has: page.locator('h3', { hasText: /^Gus Five$/ }) });
    await expect(row).toHaveCount(1);
    await expect(row.locator('p.muted')).toHaveText(/^Employer Partner · /);
  } finally {
    await request.post(R + 'pending-account?login=employer5&on=0');
  }
});

test('Event sign-ups: an Event whose sign-ups were all cancelled is left out; one with someone waiting stays', async ({ page, request }) => {
  const made = [];
  try {
    const event = async (title) => {
      const r = await request.post(R + 'event', { data: { title, date: day(3), from: '10:00', to: '11:00', loc: 'Room 145', type: 'workshops' } });
      expect(r.ok(), await r.text()).toBeTruthy();
      const id = (await r.json()).id;
      made.push(id);
      await request.post(R + 'relp-mark', { data: { id } }); // so relp-force-delete can take it at the end
      return id;
    };
    const gone = 'Account cancelled ' + uniq();
    const live = 'Account live ' + uniq();
    const signups = async (id, rows) => expect((await request.post(R + 'event-signups', { data: { id, rows } })).ok()).toBeTruthy();
    await signups(await event(gone), [{ login: 'student', status: 'cancelled' }]);
    await signups(await event(live), [{ login: 'student2', status: 'waitlist' }, { login: 'student', status: 'cancelled' }]);

    await login(page, 'admin');
    await openTab(page, 'events');
    const sec = page.locator('section.ac-sec', { has: page.getByRole('heading', { name: 'Event sign-ups' }) });
    const liveRow = sec.locator('.ac-item', { has: page.locator('h3', { hasText: live }) });
    await expect(liveRow).toHaveCount(1);
    await expect(liveRow.locator('p.muted')).toHaveText('0 signed up · 1 on the waitlist');
    await expect(sec.locator('h3', { hasText: gone })).toHaveCount(0);
    expect(await ourPhpErrors(request)).toEqual([]);
  } finally {
    for (const id of made) { // left behind, they would crowd the Events lists that 07-accessibility and 15-convert check
      const r = await request.post(R + 'relp-force-delete', { data: { id } });
      expect((await r.json()).ok, 'Event ' + id + ' deleted').toBe(true);
    }
  }
});
