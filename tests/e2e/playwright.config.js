// End-to-end tests against the real WordPress test site (tests/e2e/docker-compose.yml). See tests/e2e/README.md.
const { defineConfig } = require('@playwright/test');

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
  reporter: process.env.CI ? [['list'], ['html', { open: 'never', outputFolder: '../../e2e-report' }]] : 'list',
  globalSetup: require.resolve('./global-setup.js'),
  globalTeardown: require.resolve('./global-teardown.js'),
  outputDir: '../../e2e-results',
  use: {
    baseURL: process.env.E2E_URL || 'http://localhost:8888',
    viewport: { width: 1280, height: 900 },
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
});
