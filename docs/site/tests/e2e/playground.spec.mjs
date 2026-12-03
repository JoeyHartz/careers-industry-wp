import { test, expect } from '@playwright/test';
import { PLAYGROUND_HOSTS } from '../../src/lib/playground-hosts.mjs';

// The Playground example on the Components page. playground.wordpress.net is never reached from these tests: every
// request to it is stubbed, so they pass offline and say nothing about whether the real Playground starts.
const PAGE = '/contributing/components/';
const REMOTE = /^https:\/\/playground\.wordpress\.net\//;

test('nothing loads before the button is pressed', async ({ page }) => {
  const asked = [];
  page.on('request', (r) => {
    if (REMOTE.test(r.url()) || r.url().includes('/playground/')) asked.push(r.url());
  });
  await page.route(REMOTE, (route) => route.abort());
  await page.goto(PAGE);
  const box = page.locator('.playground').first();
  await expect(box.getByRole('button', { name: 'Start the real site in your browser' })).toBeVisible();
  await page.waitForLoadState('networkidle');
  await expect(box.locator('iframe')).toHaveCount(0);
  expect(asked).toEqual([]);
});

test('a missing zip shows the "couldn\'t be downloaded" message', async ({ page }) => {
  await page.route(REMOTE, (route) => route.abort());
  await page.route('**/playground/careers-industry.zip', (route) => route.fulfill({ status: 404, body: 'Not found' }));
  await page.goto(PAGE);
  const box = page.locator('.playground').first();
  await box.getByRole('button', { name: 'Start the real site in your browser' }).click();
  await expect(box.locator('.pg-status')).toHaveText(
    "The live site couldn't start here (it couldn't be downloaded). Everything it would show is explained in the pages above.",
  );
  await expect(box.locator('iframe')).toHaveCount(0);
});

test('an unreachable Playground shows the "unreachable" message', async ({ page }) => {
  await page.route(REMOTE, (route) => route.abort('internetdisconnected'));
  await page.goto(PAGE);
  const box = page.locator('.playground').first();
  await box.getByRole('button', { name: 'Start the real site in your browser' }).click();
  await expect(box.locator('.pg-status')).toHaveText(
    "The live site couldn't start here (Playground is unreachable). Everything it would show is explained in the pages above.",
    { timeout: 15000 },
  );
  await expect(box.locator('iframe')).toHaveCount(0);
});

test('the caption says the code runs only in your browser', async ({ page }) => {
  await page.goto(PAGE);
  await expect(page.locator('.playground').first().locator('.pg-caption')).toContainText('only in your browser');
});

test('the caption names every host Playground contacts', async ({ page }) => {
  await page.goto(PAGE);
  const caption = page.locator('.playground').first().locator('.pg-caption');
  for (const { host } of PLAYGROUND_HOSTS) await expect(caption).toContainText(host);
});

// The one check against the real playground.wordpress.net, run by hand: PLAYGROUND_LIVE=1 npx playwright test playground
test('the real Playground starts on Events with the three demo Events', async ({ page }) => {
  test.skip(!process.env.PLAYGROUND_LIVE, 'needs playground.wordpress.net; set PLAYGROUND_LIVE=1 to run it');
  test.setTimeout(300000);
  const hosts = new Set();
  page.context().on('request', (r) => hosts.add(new URL(r.url()).host));
  await page.goto(PAGE);
  const box = page.locator('.playground').first();
  await box.getByRole('button', { name: 'Start the real site in your browser' }).click();
  await expect(box).toHaveAttribute('data-state', /running|failed/, { timeout: 280000 });
  await expect(box.locator('.pg-status')).not.toContainText("couldn't start");
  const site = () => page.frames().find((f) => /\/events\/$/.test(new URL(f.url()).pathname));
  await expect.poll(() => Boolean(site()), { timeout: 60000 }).toBe(true);
  const text = site().locator('body');
  await expect(text).toContainText('Portfolio Review Workshop', { timeout: 60000 });
  // The past and cancelled Events leave the lists, so open their pages, next to the upcoming one's.
  const frame = site();
  const details = await frame.locator('a', { hasText: 'Details' }).first().getAttribute('href');
  const day = (n) => new Date(Date.now() + n * 864e5).toLocaleDateString('en-CA', { timeZone: 'America/Chicago' });
  const near = (slug) => new URL(details.replace(/[^/]+\/?$/, `${slug}/`), frame.url()).href;
  await frame.goto(near(`resume-clinic-${day(-14)}`));
  await expect(frame.locator('h1')).toHaveText('Resume Clinic');
  await expect(frame.locator('.ev-notice')).toHaveText('This event has passed.');
  await frame.goto(near(`alumni-panel-${day(21)}`));
  await expect(frame.locator('h1')).toHaveText('Alumni Panel');
  await expect(frame.locator('.ev-notice')).toHaveText('Cancelled');
  console.log('hosts asked:', [...hosts].sort().join(', '));
  // the caption promises these are the only other hosts: the docs site's own aside, every host asked must be listed
  const own = new URL(page.url()).host;
  const named = PLAYGROUND_HOSTS.map((h) => h.host);
  expect([...hosts].filter((h) => h !== own && !named.includes(h))).toEqual([]);
});
