// End-to-end tests against the real WordPress test site (tests/e2e/docker-compose.yml). See tests/e2e/README.md.
const { defineConfig } = require('@playwright/test');
const site = require('./site');

module.exports = defineConfig({
  testDir: './specs',
  // the specs share one site (pages, accounts, snapshots), so they run one at a time in a fixed order
  workers: 1,
  fullyParallel: false,
  timeout: 60000,
  expect: { timeout: 10000 },
  retries: process.env.CI ? 1 : 0,
  // a test that passes only on its retry fails the run in CI: the race tests (two requests at once, one winner) fail only
  // now and then when a lock is missing, and a retry would report that as flaky and pass
  failOnFlakyTests: !!process.env.CI,
  reporter: process.env.CI ? [['list'], ['html', { open: 'never', outputFolder: site.report }]] : 'list',
  globalSetup: require.resolve('./global-setup.js'),
  globalTeardown: require.resolve('./global-teardown.js'),
  outputDir: site.results,
  use: {
    baseURL: site.base,
    viewport: { width: 1280, height: 900 },
    // a failed test keeps its trace (every action with the page as it stood, the console and the network), without the
    // film strip of screenshots: recording those for every test took about a fifth of a run, and screenshot (below)
    // still keeps the page as it looked when the test failed
    trace: { mode: 'retain-on-failure', screenshots: false },
    screenshot: 'only-on-failure',
  },
});
