// After the specs: any PHP notice, warning or error from the theme or plugin fails the run.
const { request } = require('@playwright/test');

module.exports = async () => {
  const ctx = await request.newContext({ baseURL: process.env.E2E_URL || 'http://localhost:8888' });
  let log;
  try {
    ({ log } = await (await ctx.get('/wp-json/ci-e2e/v1/debug-log')).json());
  } finally {
    await ctx.dispose();
  }
  const ours = log.split('\n').filter((l) => /careers-industry|ci-e2e|PHP (Fatal|Parse)/.test(l));
  // a teardown that throws fails the run (Playwright sets its own exit code from the tests, so process.exitCode can't)
  if (ours.length) throw new Error('PHP problems from the theme or plugin during the tests:\n' + ours.join('\n'));
};
