# tests/e2e/setup.sh

Sets up the end-to-end test site from scratch. It installs WordPress, turns on the theme and plugin, points the feeds at the test fixtures, adds the test people and Partner Organizations, and empties the caught email and the debug log.

The first time `docker-compose.yml` starts the test site's containers, the site is an empty WordPress, not yet installed. This shell script makes it the site the end-to-end tests expect: installed, with this repository's theme and plugin turned on, and one account of each kind.

Page: `/codebase/checking-and-shipping/tests/e2e/setup/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/setup.mdx`)

Documented: 0. With facts: 0.
