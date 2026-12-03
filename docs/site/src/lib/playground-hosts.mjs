// Every host besides this site that the Playground demo makes the reader's browser contact, in the order the caption
// names them. The Playground component's caption lists them, and the live Playground test fails when the real
// Playground asks a host that is not here (tests/e2e/playground.spec.mjs).
export const PLAYGROUND_HOSTS = [
  { host: 'playground.wordpress.net', what: 'Playground itself' },
  { host: 'wpsandbox.wordpress.net', what: 'the page Playground runs the site in' },
  { host: 'api.wordpress.org', what: 'WordPress' },
  { host: 'raw.githubusercontent.com', what: 'a part WordPress needs to run in a browser, from GitHub' },
];
