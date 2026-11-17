// Visual parity: screenshots of every site page, compared with a saved baseline. Not part of the regular suite.
//   npx playwright test --config tests/e2e/parity/parity.config.js --update-snapshots   (take the baseline)
//   npx playwright test --config tests/e2e/parity/parity.config.js                      (compare)
// Baselines and diffs go to PARITY_DIR (default e2e-parity/), outside the repository.
const { defineConfig } = require('@playwright/test');
const dir = process.env.PARITY_DIR || 'e2e-parity';
module.exports = defineConfig({
  testDir: '.',
  testMatch: /parity\.spec\.js$/,
  workers: 2,
  timeout: 60000,
  outputDir: dir + '/results',
  snapshotPathTemplate: dir + '/baseline/{arg}{ext}',
  reporter: [['list']],
  use: { baseURL: process.env.E2E_URL || 'http://localhost:8888', trace: 'off' },
  expect: { toHaveScreenshot: { maxDiffPixelRatio: 0.002, animations: 'disabled', caret: 'hide' } },
});
