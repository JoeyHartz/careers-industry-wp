// Pay on partner-submitted jobs: POST me/jobs requires the pay, its period and the benefits, stores them, and the job
// feed (GET /jobs) gives an approved job's figures beside its pay line. A job made before pay was required keeps its old
// pay line; the external feed's jobs are as they were. In the review queue (Accounts › Needs review) staff edit a pending
// job's pay, period and benefits, checked by the same rules when they approve it. Serial; afterAll deletes the jobs this
// file made.
const { test, expect } = require('@playwright/test');
const { login, restNonce, uniq } = require('../helpers');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';
const REST = '/wp-json/ci/v1/';
const FIXTURE = require('../fixtures/postings.json');

/** A job's fields other than the pay, all filled. */
const job = (title) => ({
  title,
  company: 'Acme Labs',
  location: 'Chicago, IL',
  program: 'Industrial Design',
  type: 'Internship',
  region: 'Chicago area',
  term: 'Summer 2027',
  link: 'https://example.com/apply',
});
/** POST me/jobs as the page's signed-in person, with the REST nonce. Returns { status, body }. */
async function submit(page, data) {
  const r = await page.request.post(REST + 'me/jobs', { headers: { 'X-WP-Nonce': await restNonce(page) }, data });
  return { status: r.status(), body: await r.json().catch(() => null) };
}
/** The public job feed, parsed, and its raw text (to see how numbers are written). */
async function feed(request) {
  const r = await request.get(REST + 'jobs');
  expect(r.ok()).toBeTruthy();
  const text = await r.text();
  return { jobs: JSON.parse(text), text };
}

test.beforeAll(async ({ request }) => {
  await request.delete(R + 'limits'); // the 30-jobs-a-day limit
  await request.post(R + 'job-pay-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'job-pay-reset');
});

test('a job without pay is refused, each missing field named', async ({ page }) => {
  await login(page, 'employer2');
  const none = await submit(page, job('E2E job pay none ' + uniq()));
  expect(none.status).toBe(400);
  expect(none.body.code).toBe('cic_invalid');
  expect(none.body.data.fields).toEqual({
    payMin: 'Add the pay (one figure, or the lowest of a range).',
    payPeriod: 'Choose hourly or yearly.',
    benefits: 'Describe the benefits, or write “None”.',
  });
  const week = await submit(page, { ...job('E2E job pay week ' + uniq()), payMin: '24', payPeriod: 'week', benefits: 'Health' });
  expect(week.status).toBe(400);
  expect(week.body.data.fields).toEqual({ payPeriod: 'Choose hourly or yearly.' });
});

test('a job with pay is stored, and once approved is in the feed with its figures', async ({ page, request }) => {
  await login(page, 'employer2');
  const title = 'E2E job pay range ' + uniq();
  const ok = await submit(page, { ...job(title), payMin: '$24', payMax: '28', payPeriod: 'hour', benefits: '<b>Health</b> & dental' });
  expect(ok.status).toBe(200);
  const mine = ok.body.jobs.find((j) => j.title === title);
  expect(mine).toBeTruthy();
  expect(mine).toMatchObject({ payMin: '24', payMax: '28', payPeriod: 'hour', benefits: 'Health & dental', pay: '$24–28/hr' });
  const done = await request.post(R + 'job-pay-approve', { params: { id: mine.id } }); // marks it for job-pay-reset first
  expect(done.ok()).toBeTruthy();

  const { jobs, text } = await feed(request);
  const live = jobs.find((j) => j.id === 'sub-' + mine.id);
  expect(live).toMatchObject({ source: 'partner', title, pay: '$24–28/hr', pay_min: 24, pay_max: 28, pay_period: 'hour', benefits: 'Health & dental' });
  expect(text).toContain('"pay_min":24,"pay_max":28,'); // whole numbers stay whole in the JSON (not 24.0)
});

test('a job from before pay was required keeps its old pay line, and the external feed is unchanged', async ({ request }) => {
  const title = 'E2E job pay old ' + uniq();
  const made = await request.post(R + 'job-pay-old', { params: { title } });
  expect(made.ok()).toBeTruthy();
  const { id } = await made.json();
  const { jobs } = await feed(request);
  expect(jobs.find((j) => j.id === 'sub-' + id)).toMatchObject({ source: 'partner', title, pay: '$18/hr', pay_min: null, pay_max: null, pay_period: '', benefits: '' });
  for (const f of FIXTURE) {
    const got = jobs.find((j) => j.id === f.id);
    expect(got, 'the external job ' + f.id).toBeTruthy();
    expect(Object.keys(got).sort(), 'the external job ' + f.id + ' keeps its own keys').toEqual(Object.keys(f).sort());
  }
});

const QUEUE = '/wp-admin/admin.php?page=cic-accounts&tab=pending';
/** The review queue's form for the pending job titled title. */
const queued = (page, title) => page.locator('form.cic-sub').filter({ has: page.locator(`input[name=e_title][value="${title}"]`) });

test('staff see a pending job\'s pay in the review queue, and a pay they break is refused', async ({ page, request }) => {
  await login(page, 'employer2');
  const title = 'E2E job pay queue ' + uniq();
  const sent = await submit(page, { ...job(title), payMin: '24', payMax: '28', payPeriod: 'hour', benefits: 'Health' });
  expect(sent.status).toBe(200);

  await login(page, 'admin');
  await page.goto(QUEUE);
  const form = queued(page, title);
  await expect(form.getByLabel('Pay from')).toHaveValue('24');
  await expect(form.getByLabel('Pay to')).toHaveValue('28');
  await expect(form.getByLabel('Paid', { exact: true })).toHaveValue('hour');
  await expect(form.getByLabel('Benefits')).toHaveValue('Health');
  await expect(form.getByLabel('Pay (as submitted)')).toHaveCount(0); // only for a job from before

  await form.getByLabel('Pay from').fill('');
  await form.getByRole('button', { name: 'Approve and post' }).click();
  await expect(page.locator('.notice-error.is-dismissible')).toContainText('Pay from: Add the pay (one figure, or the lowest of a range).');
  await page.goto(QUEUE);
  await expect(queued(page, title).getByLabel('Pay from')).toHaveValue('24'); // still pending, nothing written
  const { jobs } = await feed(request);
  expect(jobs.find((j) => j.title === title)).toBeFalsy();
});

test('staff change the pay and approve it, and the feed has the new pay line', async ({ page, request }) => {
  await login(page, 'employer2');
  const title = 'E2E job pay edit ' + uniq();
  expect((await submit(page, { ...job(title), payMin: '24', payMax: '28', payPeriod: 'hour', benefits: 'Health' })).status).toBe(200);

  await login(page, 'admin');
  await page.goto(QUEUE);
  const form = queued(page, title);
  await form.getByLabel('Pay to').fill('30');
  await form.getByRole('button', { name: 'Approve and post' }).click();
  await expect(page.locator('.notice-success.is-dismissible')).toContainText('Approved.');
  const { jobs } = await feed(request);
  expect(jobs.find((j) => j.title === title)).toMatchObject({ pay: '$24–30/hr', pay_min: 24, pay_max: 30, pay_period: 'hour', benefits: 'Health' });
});

test('a pending job from before shows its pay as submitted and approves with the pay left blank', async ({ page, request }) => {
  const title = 'E2E job pay old pending ' + uniq();
  const made = await request.post(R + 'job-pay-old', { params: { title, status: 'pending' } });
  expect(made.ok()).toBeTruthy();

  await login(page, 'admin');
  await page.goto(QUEUE);
  const form = queued(page, title);
  await expect(form.getByLabel('Pay (as submitted)')).toHaveValue('$18/hr');
  await expect(form.getByLabel('Pay from')).toHaveValue('');
  await expect(form.getByLabel('Benefits')).toHaveValue('');
  await form.getByRole('button', { name: 'Approve and post' }).click();
  await expect(page.locator('.notice-success.is-dismissible')).toContainText('Approved.');
  const { jobs } = await feed(request);
  expect(jobs.find((j) => j.title === title)).toMatchObject({ pay: '$18/hr', pay_min: null, pay_max: null, pay_period: '', benefits: '' });
});

/** The account page's Jobs tab, freshly loaded, with the form open (the "Post a job" action, when jobs already exist). */
async function openForm(page) {
  await page.goto('/account/#jobs');
  const form = page.locator('#ax-job');
  if (!(await form.isVisible().catch(() => false))) await page.locator('[data-ax="job-new"]').click();
  await expect(form).toBeVisible();
  return form;
}
/** Fills the job's fields other than the pay, in the form. */
async function fillJob(form, title) {
  await form.getByLabel('Role').fill(title);
  await form.getByLabel('Best for').selectOption('Industrial Design');
  await form.getByLabel('Kind of job').selectOption('Internship');
  await form.getByLabel('Location').fill('Chicago, IL');
  await form.getByLabel('Region').selectOption('Chicago area');
  await form.getByLabel('Where students apply').fill('https://example.com/apply');
}

test('the job form asks for the pay, and says what is missing before sending anything', async ({ page }) => {
  await login(page, 'employer2');
  const form = await openForm(page);
  await fillJob(form, 'E2E job pay form ' + uniq());
  let posted = 0;
  page.on('request', (r) => { if (r.method() === 'POST' && r.url().includes('me/jobs')) posted++; });
  await form.getByRole('button', { name: /Send for review/ }).click();
  await expect(page.locator('#ff-jb-payMin .err')).toHaveText('Add the pay (one figure, or the lowest of a range).');
  await expect(page.locator('#ff-jb-payPeriod .err')).toHaveText('Choose hourly or yearly.');
  await expect(page.locator('#ff-jb-benefits .err')).toHaveText('Describe the benefits, or write “None”.');
  expect(posted).toBe(0);

  await form.getByLabel('Pay from').fill('abc'); // the server's word on a bad number
  await form.locator('#f-jb-payPeriod').selectOption('hour');
  await form.getByLabel('Benefits').fill('Health');
  await form.getByRole('button', { name: /Send for review/ }).click();
  await expect(page.locator('#ff-jb-payMin .err')).toHaveText('Write the pay as a number, like 24 or 60000.');
  expect(posted).toBe(1);
});

test('a job sent from the form is sent for review, and once approved its card shows the pay and its drawer the benefits as text', async ({ page, request }) => {
  await login(page, 'employer2');
  const title = 'E2E job pay form ok ' + uniq();
  const form = await openForm(page);
  await fillJob(form, title);
  await form.getByLabel('Pay from').fill('24');
  await form.getByLabel('Pay to').fill('28');
  await form.locator('#f-jb-payPeriod').selectOption('hour');
  await form.getByLabel('Benefits').fill('<b>Health</b> & dental');
  await form.getByRole('button', { name: /Send for review/ }).click();
  await expect(page.getByText('Sent for review.')).toBeVisible();

  const me = await (await page.request.get(REST + 'me', { headers: { 'X-WP-Nonce': await restNonce(page) } })).json();
  const id = me.jobs.find((j) => j.title === title).id;
  expect((await request.post(R + 'job-pay-approve', { params: { id } })).ok()).toBeTruthy();

  await page.goto('/jobs/');
  await page.locator('#job-q').fill(title);
  const card = page.locator('article.job').filter({ hasText: title });
  await expect(card).toContainText('$24–28/hr');
  await card.getByRole('button', { name: 'Details' }).click();
  const drawer = page.locator('#drawer-panel');
  await expect(drawer.locator('dt', { hasText: 'BENEFITS' })).toBeVisible();
  await expect(drawer.locator('dd', { hasText: 'dental' })).toHaveText('Health & dental'); // the server stripped the tags; shown as text
  await expect(drawer.locator('dd b')).toHaveCount(0);
  // an internship's credit note links to the Internships for Credit page
  await expect(drawer.getByRole('link', { name: 'Internships for Credit' })).toHaveAttribute('href', /credit/);
});
