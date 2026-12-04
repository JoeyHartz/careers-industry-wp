# tests/e2e/apache-e2e.conf

One setting for the test site's web server, Apache. Every request gets a new connection, because a test's request sent at the moment Apache closed an idle connection failed with "socket hang up".

When a browser, or a test, sends several requests to one server, it can keep the connection open and send the next request on it. That is called keep-alive. It saves the small cost of opening a new connection each time.

Page: `/codebase/checking-and-shipping/tests/e2e/apache-e2e/` (`docs/site/src/content/docs/codebase/checking-and-shipping/tests/e2e/apache-e2e.mdx`)

Documented: 0. With facts: 0.
