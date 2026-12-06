// Pay on partner-submitted jobs: POST me/jobs requires the pay, its period and the benefits, stores them, and the job
// feed (GET /jobs) gives an approved job's figures beside its pay line. A job made before pay was required keeps its old
// pay line; the external feed's jobs are as they were. Serial; afterAll deletes the jobs this file made.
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
