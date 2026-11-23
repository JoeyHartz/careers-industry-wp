// Before the specs: the test site must be up (npm run e2e:start), and its debug log starts empty. Then each fixture user
// signs in once, and login() (helpers.js) reuses that sign-in instead of the form.
const { request, chromium } = require('@playwright/test');
const { saveLogins } = require('./helpers');

module.exports = async () => {
  const base = process.env.E2E_URL || 'http://localhost:8888';
  const ctx = await request.newContext({ baseURL: base });
  const r = await ctx.get('/wp-json/ci-e2e/v1/mail').catch(() => null);
  if (!r || !r.ok()) throw new Error('The test site isn’t running at ' + base + '. Start it with: npm run e2e:start');
  await ctx.delete('/wp-json/ci-e2e/v1/debug-log');
  await ctx.delete('/wp-json/ci-e2e/v1/limits'); // the site's rate limits would otherwise stop repeat runs within the hour
  await ctx.dispose();
  const browser = await chromium.launch();
  try {
    await saveLogins(browser, base);
  } finally {
    await browser.close();
  }
};
