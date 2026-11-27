// Which test site a run uses, and where its results go. One site is the usual case: http://localhost:8888, results in
// e2e-results and (in CI) the report in e2e-report. A second site runs beside it under another docker compose project
// and port (COMPOSE_PROJECT_NAME and E2E_PORT, see docker-compose.yml), so two runs can share a computer: with
// E2E_PORT=8889 the address is http://localhost:8889 and the folders are e2e-results-8889 and e2e-report-8889.
// E2E_URL names a site anywhere else.
const path = require('path');

const port = process.env.E2E_PORT || '8888';
const suffix = port === '8888' ? '' : '-' + port;
const root = path.join(__dirname, '..', '..');

module.exports = {
  base: process.env.E2E_URL || 'http://localhost:' + port,
  results: path.join(root, 'e2e-results' + suffix),
  report: path.join(root, 'e2e-report' + suffix),
};
